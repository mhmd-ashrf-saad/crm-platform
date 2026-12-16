#!/usr/bin/env bash
#
# Sijilna CRM -- credential-free readiness check for the deploy live proofs
# (crm-tgt, covering crm-zg9 / crm-gp6 / crm-hlt / crm-frj / crm-251).
#
# WHAT THIS PROVES (and what it does not)
#   Proves the four mechanisms the live proofs exercise are present in this
#   checkout: (1) deploy-tag.yml serialises wakes per sha and excludes its
#   own checker jobs by name, actions-app only; (2) deploy.sh gates on the
#   parsed nginx -T digest and rolls back + alerts on mismatch; (3)
#   deploy/docker/nginx.conf is classified non-image in deploy.sh and
#   .dockerignore, so an nginx-only tag skips the build; (4) nginx answers
#   an exact-match /healthz without PHP-FPM and the web service healthchecks
#   it. It does NOT push, tag, deploy, or touch the homelab: the three live
#   proofs are operator steps in deploy/live-proofs.md, recorded here as
#   SKIP, and --require-live turns those SKIP into a failure.
#
# WHAT IT NEVER DOES
#   * git push, gh, docker, curl, or any network call
#   * write anything except the report file named with --report
#
# Bash and not POSIX sh, matching deploy/deploy.sh.
set -uo pipefail

PROGRAM="${0##*/}"
REQUIRE_LIVE=0
REPORT_FILE=""

PASS_COUNT=0
FAIL_COUNT=0
SKIP_COUNT=0
REPORT_LINES=()

usage() {
    cat <<'USAGE'
usage: live-proofs.sh [--require-live] [--report FILE] [--help]

Credential-free readiness checks for the deploy live proofs
(deploy/live-proofs.md). Writes nothing but the optional report file.
The live proofs themselves are operator steps and always SKIP here;
--require-live fails while they have not been run.

  --require-live  fail when any live proof is still outstanding
  --report FILE   also write the report to FILE
  --help          this text
USAGE
}

while (($# > 0)); do
    case "$1" in
        --require-live) REQUIRE_LIVE=1 ;;
        --report)
            shift
            [ "$#" -gt 0 ] || { printf '%s: --report needs a file\n' "$PROGRAM" >&2; exit 2; }
            REPORT_FILE="$1"
            ;;
        -h | --help) usage; exit 0 ;;
        *) printf '%s: unknown argument: %s\n' "$PROGRAM" "$1" >&2; usage >&2; exit 2 ;;
    esac
    shift
done

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

record() {
    local status="$1" name="$2" detail="${3:-}"
    REPORT_LINES+=("[$status] $name${detail:+ -- $detail}")
    case "$status" in
        PASS) PASS_COUNT=$((PASS_COUNT + 1)) ;;
        FAIL) FAIL_COUNT=$((FAIL_COUNT + 1)) ;;
        SKIP) SKIP_COUNT=$((SKIP_COUNT + 1)) ;;
    esac
    printf '[%s] %s%s\n' "$status" "$name" "${detail:+ -- $detail}"
}

check_contains() {
    # check_contains FILE FIXED-STRING NAME
    if grep -Fq -- "$2" "$ROOT/$1" 2>/dev/null; then
        record PASS "$3"
    else
        record FAIL "$3" "$1 does not contain: $2"
    fi
}

printf 'deploy live proofs (credential-free readiness) for crm-tgt\n'

# --- 0. shell syntax ---------------------------------------------------------
for script in deploy/deploy.sh deploy/live-proofs.sh; do
    if bash -n "$ROOT/$script" 2>/dev/null; then
        record PASS "bash -n $script"
    else
        record FAIL "bash -n $script"
    fi
done

# --- 1. crm-zg9/gp6: tag gate cannot deadlock on its own runs ----------------
check_contains ".github/workflows/deploy-tag.yml" \
    'group: deploy-tag-${{ github.event.workflow_run.head_sha }}' \
    "deploy-tag wakes serialise per sha (crm-zg9)"
check_contains ".github/workflows/deploy-tag.yml" \
    "cancel-in-progress: false" \
    "deploy-tag serialisation never cancels a wake (crm-zg9)"
check_contains ".github/workflows/deploy-tag.yml" \
    '.name != "Tag the commit as deployable"' \
    "deploy-tag excludes sibling tag runs by name (crm-gp6)"
check_contains ".github/workflows/deploy-tag.yml" \
    '(.app.name // "") != "GitHub Actions"' \
    "name exclusion is guarded to the GitHub Actions app (crm-gp6)"

# --- 2. crm-hlt: parsed-config digest gate fails closed ----------------------
check_contains "deploy/deploy.sh" "parsed_conf_digest()" \
    "deploy.sh computes the running web container parsed digest (crm-hlt)"
check_contains "deploy/deploy.sh" "expected_parsed_conf_digest()" \
    "deploy.sh computes the expected parsed digest from this tag (crm-hlt)"
check_contains "deploy/deploy.sh" \
    "if ! assert_web_conf_served; then" \
    "a parsed-digest mismatch fails the deploy into rollback (crm-hlt)"
check_contains "deploy/deploy.sh" "fail_and_roll_back" \
    "gate failure takes the rollback + alert path (crm-hlt)"

# --- 3. crm-251: nginx-only tags skip the image build ------------------------
check_contains "deploy/deploy.sh" "'deploy/docker/nginx.conf'" \
    "nginx.conf is a non-image glob in deploy.sh (crm-251)"
check_contains ".dockerignore" "deploy/docker/nginx.conf" \
    "nginx.conf is dockerignored, so the build context agrees (crm-251)"
if grep -Eq "NON_IMAGE_GLOBS=\([^)]*composer\.(lock|json)" "$ROOT/deploy/deploy.sh"; then
    record FAIL "composer files stay image inputs (crm-251)" \
        "composer.json/composer.lock found inside NON_IMAGE_GLOBS"
else
    record PASS "composer files stay image inputs (crm-251)"
fi

# --- 4. crm-frj: nginx-only healthcheck --------------------------------------
check_contains "deploy/docker/nginx.conf" "location = /healthz" \
    "nginx answers exact-match /healthz without PHP-FPM (crm-frj)"
check_contains "deploy/docker-compose.yml" "http://127.0.0.1/healthz" \
    "web healthcheck probes /healthz (crm-frj)"

# --- live proofs: operator steps, never simulated as done --------------------
record SKIP "live proof 1 (crm-zg9/gp6): simultaneous workflows, one tag, no rerun" \
    "operator push step in deploy/live-proofs.md"
record SKIP "live proof 2 (crm-hlt): parsed-digest mismatch drill fails closed" \
    "operator homelab step in deploy/live-proofs.md"
record SKIP "live proof 3 (crm-frj/251): nginx-only deploy, build skipped, /healthz in-container" \
    "operator homelab step in deploy/live-proofs.md"

# --- summary -----------------------------------------------------------------
if [ "$REQUIRE_LIVE" -eq 1 ] && [ "$SKIP_COUNT" -gt 0 ]; then
    record FAIL "--require-live with outstanding live proofs" "$SKIP_COUNT proof(s) still operator steps"
fi

printf '\nlive-proofs readiness: %s passed, %s failed, %s skipped\n' "$PASS_COUNT" "$FAIL_COUNT" "$SKIP_COUNT"
printf '%s\n' "A SKIP means that live proof has not run yet; see deploy/live-proofs.md for the operator steps."

if [ -n "$REPORT_FILE" ]; then
    {
        printf 'deploy live proofs readiness (crm-tgt)\n'
        printf '%s\n' "${REPORT_LINES[@]}"
        printf '\nlive-proofs readiness: %s passed, %s failed, %s skipped\n' "$PASS_COUNT" "$FAIL_COUNT" "$SKIP_COUNT"
    } > "$REPORT_FILE"
fi

[ "$FAIL_COUNT" -eq 0 ]
