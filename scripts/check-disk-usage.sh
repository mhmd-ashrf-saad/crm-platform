#!/usr/bin/env bash
#
# Sijilna CRM -- disk-usage threshold check (bead crm-2aw).
#
# Every instance keeps its uploads, generated files, rotated application logs
# and its database on one disk, and nothing watched that disk before it filled:
# a full disk surfaces as MySQL errors and failed writes, not as a warning an
# operator can act on in time. This check prints one line per watched path and,
# when a path's usage reaches the threshold, sends one Telegram alert through
# the homelab's existing bot credentials and exits non-zero, so the systemd
# unit/timer that runs it (scripts/systemd/sijilna-disk-check.{service,timer})
# shows the breach in `systemctl --user status` and the journal.
#
# USAGE
#   scripts/check-disk-usage.sh [--threshold PERCENT] [--path PATH]... [--dry-run]
#
# ENVIRONMENT (every value overridable; flags win over the environment)
#   DISK_WARN_PERCENT             alert at or above this usage percent [85]
#   DISK_CHECK_PATHS              space-separated paths to watch          [/]
#   DISK_ALERT_ENV                file holding TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID
#                                 (same shape as deploy.sh's alert env)
#                                 [/opt/homelab/backup.env]
#   DISK_ALERT_COOLDOWN_SECONDS   minimum seconds between two alerts for the
#                                 same breached path                     [86400]
#   DISK_ALERT_STATE_FILE         last-alert epoch/key file, one line per path
#                                 [${XDG_STATE_HOME:-~/.local/state}/sijilna-disk-alerts]
#
# EXIT CODES
#   0  every watched path is below the threshold
#   1  at least one watched path is at or above the threshold (an alert was
#      sent, suppressed by the cooldown, or skipped for missing credentials --
#      the printed line says which)
#   2  usage error: a bad threshold or a path that cannot be measured. A disk
#      check that cannot read its disk must never look like a pass.
#
# --dry-run measures and reports exactly what a real run would, but sends no
# alert and reads/writes no state file. It is how the threshold alert is proved
# without sending a message: `--threshold 0 --dry-run` always breaches.
#
# Bash (arrays), like scripts/backup-db.sh's sibling scripts. It never prints a
# credential: the token reaches curl over stdin (-K -), exactly as deploy.sh's
# alert() does, so it appears in no argv and no log line.
set -uo pipefail

THRESHOLD="${DISK_WARN_PERCENT:-85}"
PATHS_TEXT="${DISK_CHECK_PATHS:-/}"
ALERT_ENV="${DISK_ALERT_ENV:-/opt/homelab/backup.env}"
COOLDOWN="${DISK_ALERT_COOLDOWN_SECONDS:-86400}"
STATE_FILE="${DISK_ALERT_STATE_FILE:-${XDG_STATE_HOME:-$HOME/.local/state}/sijilna-disk-alerts}"
DRY_RUN=0
declare -a PATHS=()

usage() {
    cat <<'USAGE'
usage: check-disk-usage.sh [--threshold PERCENT] [--path PATH]... [--dry-run]

  --threshold N   alert at or above N percent used (0-100, default 85)
  --path PATH     watch PATH instead of DISK_CHECK_PATHS / (repeatable)
  --dry-run       report only: send no alert, touch no state file
  --help          this text

exit: 0 below threshold, 1 at/above threshold, 2 usage or unreadable path
USAGE
}

while (($# > 0)); do
    case "$1" in
        --threshold)
            (($# >= 2)) || { printf 'check-disk: --threshold needs a value\n' >&2; exit 2; }
            THRESHOLD="$2"; shift 2 ;;
        --path)
            (($# >= 2)) || { printf 'check-disk: --path needs a value\n' >&2; exit 2; }
            PATHS+=("$2"); shift 2 ;;
        --dry-run) DRY_RUN=1; shift ;;
        -h | --help) usage; exit 0 ;;
        *) printf 'check-disk: unknown argument: %s\n' "$1" >&2; usage >&2; exit 2 ;;
    esac
done

if ((${#PATHS[@]} == 0)); then
    # Deliberately unquoted: DISK_CHECK_PATHS is a space-separated list.
    # shellcheck disable=SC2206
    PATHS=($PATHS_TEXT)
fi

fail_usage() {
    printf 'check-disk: %s\n' "$*" >&2
    exit 2
}

[[ "$THRESHOLD" =~ ^[0-9]+$ ]] || fail_usage "threshold must be an integer percent, got '${THRESHOLD}'"
((THRESHOLD >= 0 && THRESHOLD <= 100)) || fail_usage "threshold must be between 0 and 100, got ${THRESHOLD}"
[[ "$COOLDOWN" =~ ^[0-9]+$ ]] || fail_usage "DISK_ALERT_COOLDOWN_SECONDS must be an integer, got '${COOLDOWN}'"
((${#PATHS[@]} > 0)) || fail_usage "no paths to check (DISK_CHECK_PATHS is empty)"

HOSTNAME_SHORT="$(hostname 2>/dev/null || printf 'unknown-host')"

# Whether `key` was alerted within the cooldown. The state file holds one
# "<epoch> <key>" line per breached path, appended by record_alert(); keeping
# a line per path (instead of deploy.sh's single last-alert line) matters here
# because two paths can breach in the same hour and each earns its own alert,
# while the hourly timer must not repeat either one until the cooldown passes.
key_recently_alerted() {
    local key="$1" now="$2" epoch line_key
    [[ -r "$STATE_FILE" ]] || return 1
    while read -r epoch line_key; do
        [[ "$line_key" == "$key" && "$epoch" =~ ^[0-9]+$ ]] || continue
        ((now - epoch < COOLDOWN)) && return 0
    done <"$STATE_FILE"
    return 1
}

record_alert() {
    local key="$1" now="$2" dir
    dir="$(dirname -- "$STATE_FILE")"
    mkdir -p "$dir" 2>/dev/null || return 0
    # Prune lines already past the cooldown so the file cannot grow one line
    # per breach forever; a failed rewrite must never mask the breach itself.
    if [[ -r "$STATE_FILE" ]]; then
        if awk -v now="$now" -v cooldown="$COOLDOWN" \
            '$1 ~ /^[0-9]+$/ && (now - $1 < cooldown)' "$STATE_FILE" \
            >"$STATE_FILE.tmp" 2>/dev/null; then
            mv "$STATE_FILE.tmp" "$STATE_FILE" 2>/dev/null || true
        fi
    fi
    printf '%s %s\n' "$now" "$key" >>"$STATE_FILE" 2>/dev/null || true
}

# One alert attempt for one breached path. Always returns 0: a failed alert
# must not mask the breach (the exit code already reports it) or stop the
# remaining paths from being measured and reported.
send_alert() {
    local key="$1" message="$2" now rc=0 body
    now="$(date +%s)"

    if ((DRY_RUN)); then
        printf 'alert: dry-run, would send for %s: %s\n' "$key" "$message"
        return 0
    fi

    if key_recently_alerted "$key" "$now"; then
        printf 'alert: suppressed for %s, same path alerted within %ss\n' "$key" "$COOLDOWN"
        return 0
    fi

    if [[ ! -r "$ALERT_ENV" ]]; then
        printf 'alert: SKIPPED for %s - %s is not readable, no Telegram credentials\n' "$key" "$ALERT_ENV"
        return 0
    fi
    # Deliberately NOT `set -a` and sourced without export, for deploy.sh's
    # reason: an exported token would sit in every child's environment.
    # shellcheck disable=SC1090
    if ! . "$ALERT_ENV" 2>/dev/null; then
        printf 'alert: SKIPPED for %s - could not read %s\n' "$key" "$ALERT_ENV"
        return 0
    fi
    if [[ -z "${TELEGRAM_BOT_TOKEN:-}" || -z "${TELEGRAM_CHAT_ID:-}" ]]; then
        printf 'alert: SKIPPED for %s - no Telegram credentials in %s; stderr has the reason\n' "$key" "$ALERT_ENV"
        return 0
    fi

    record_alert "$key" "$now"

    body="$(curl -sS --max-time 20 -K - 2>&1 <<CURL_CONF
url = "https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/sendMessage"
data-urlencode = "chat_id=${TELEGRAM_CHAT_ID}"
data-urlencode = "text=${message}"
CURL_CONF
)" || rc=$?
    # The response body can echo request data; it carries no credential here,
    # but it is cut short rather than trusted into the journal whole.
    printf 'alert: sent for %s (curl_rc=%s, response: %s)\n' \
        "$key" "$rc" "$(printf '%s' "$body" | tr -d '\n' | cut -c1-200)"
    return 0
}

status=0
for path in "${PATHS[@]}"; do
    if [[ ! -e "$path" ]]; then
        printf 'check-disk: cannot measure %s: no such file or directory\n' "$path" >&2
        status=2
        continue
    fi

    # df -P keeps one line per filesystem (no wrapped filesystem names), and
    # the second line's 4th field is the use percent, 3rd the space available.
    line="$(df -P -- "$path" 2>/dev/null | awk 'NR == 2')"
    if [[ -z "$line" ]]; then
        printf 'check-disk: cannot measure %s: df failed\n' "$path" >&2
        status=2
        continue
    fi
    read -r _fs _blocks _used available pct_text _mount <<<"$line"
    pct="${pct_text%\%}"
    if [[ ! "$pct" =~ ^[0-9]+$ ]]; then
        printf 'check-disk: cannot measure %s: unexpected df output %s\n' "$path" "$line" >&2
        status=2
        continue
    fi

    if ((pct >= THRESHOLD)); then
        printf 'DISK ALERT: %s is %s%% used (%s KiB available), threshold %s%%\n' \
            "$path" "$pct" "$available" "$THRESHOLD" >&2
        send_alert "$path" \
            "$(printf 'Sijilna CRM disk alert on %s at %s: %s is %s%% used (%s KiB available), threshold %s%%' \
                "$HOSTNAME_SHORT" "$(date -Is)" "$path" "$pct" "$available" "$THRESHOLD")"
        # A usage error elsewhere still wins: it means a path went unmeasured.
        ((status == 0)) && status=1
    else
        printf 'disk: %s is %s%% used (%s KiB available), threshold %s%%\n' \
            "$path" "$pct" "$available" "$THRESHOLD"
    fi
done

exit "$status"
