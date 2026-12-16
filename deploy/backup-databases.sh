#!/usr/bin/env bash
#
# backup-databases.sh - stage a consistent dump of EVERY database the deployed
# instance holds, for the homelab's existing nightly restic run.
#
# WHY THIS EXISTS (crm-goz)
#   The `sijilna-db-data` volume is the only copy of the databases, and it is
#   never copied directly: a live InnoDB directory copied file-by-file is not a
#   backup. The nightly restic run (`/opt/homelab/homelab-backup.sh`, outside
#   this repository) stages `/opt/sijilna` plus a dump of the ONE database the
#   homelab script names. Any other database in the same MySQL container - a
#   second client database added beside the first, whichever topology is later
#   chosen for per-client instances - was inside no backup at all, silently.
#
# WHAT THIS DOES
#   * Discovers every non-system schema in the instance's db container
#     (`SHOW DATABASES` minus mysql / information_schema / performance_schema /
#     sys), or takes an explicit list from SIJILNA_BACKUP_DATABASES. An empty
#     result is a FAILURE, not an empty backup.
#   * Dumps each database inside the container with mysqldump
#     --single-transaction --quick --routines --triggers --events
#     --set-gtid-purged=OFF --databases: a consistent InnoDB snapshot with no
#     table locks, keeping the objects a plain data dump drops, and naming the
#     schema so an import needs no hand-written CREATE DATABASE.
#   * Validates each dump before promoting it (non-empty, and mysqldump's
#     `-- Dump completed` trailer, which is written last): a truncated dump is
#     deleted, never staged. Promotion is atomic (.part, then rename) at mode
#     0600, beside a `<database>.manifest` carrying sha256, byte size, table
#     count and the row counts of the tables that matter, read immediately
#     before the dump - the numbers a restore rehearsal must reproduce.
#   * The root password comes from the container's own environment through
#     MYSQL_PWD and is never printed, logged or put in argv.
#
# LOUD, NOT SILENT
#   The previous behaviour - no dump at 03:00, snapshot still exits 0 - is
#   gone. A stopped container, no discoverable database, a refused system
#   database, or any database whose dump fails makes this script exit
#   non-zero with a `FAIL` line on stderr, so the restic run that calls it
#   fails and alerts instead of snapshotting a tree with no SQL in it. One
#   database failing does not stop the others being dumped; the run still
#   fails at the end.
#
# This script EXTENDS the pre-existing restic set; it does not replace it. It
# only stages files under SIJILNA_STAGING_DIR. The homelab script adds that
# directory to the backup set it already snapshots - see "Backups" in
# deploy/README.md for the one-line wiring and the operator steps that remain
# on the homelab itself.
#
# Usage:
#   bash deploy/backup-databases.sh            dump every database to staging
#   bash deploy/backup-databases.sh --list     print the databases it would dump
#   bash deploy/backup-databases.sh --help
#
# Environment overrides:
#   SIJILNA_DB_CONTAINER       db container to dump from   [sijilna-db]
#   SIJILNA_STAGING_DIR        where dumps are staged      [/var/lib/homelab-staging/sijilna-databases]
#   SIJILNA_BACKUP_DATABASES   explicit space/comma separated list instead of discovery
#
# Exit status: 0 only when every named database was dumped, validated and
# manifested. The last line of a successful run is `backup-databases: OK ...`.
#
set -euo pipefail

DB_CONTAINER="${SIJILNA_DB_CONTAINER:-sijilna-db}"
STAGING_DIR="${SIJILNA_STAGING_DIR:-/var/lib/homelab-staging/sijilna-databases}"
EXPLICIT_DATABASES="${SIJILNA_BACKUP_DATABASES:-}"

# The tables whose row counts a restore must reproduce. The same list
# scripts/backup-db.sh and scripts/restore-rehearsal.sh record, so the two
# backup paths describe a dump the same way.
COUNT_TABLES='leads persons organizations products quotes quote_items activities emails users'
SYSTEM_DATABASES=' mysql information_schema performance_schema sys '

MODE='backup'
while (($# > 0)); do
    case "$1" in
        --list) MODE='list'; shift ;;
        -h | --help)
            awk 'NR > 1 { if ($0 !~ /^#/) exit; print }' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
            exit 0
            ;;
        *) printf 'backup-databases: unknown option %s (try --help)\n' "$1" >&2; exit 2 ;;
    esac
done

log()  { printf 'backup-databases: %s\n' "$*"; }
warn() { printf 'backup-databases: WARN: %s\n' "$*" >&2; }
die()  { printf 'backup-databases: FAIL: %s\n' "$*" >&2; exit 1; }

now_ms() { date +%s%3N; }
since_ms() {
    local elapsed=$(( $(now_ms) - $1 ))
    # A clock step backwards mid-run must not print a negative duration.
    ((elapsed < 0)) && elapsed=0
    printf '%d.%03ds' $((elapsed / 1000)) $((elapsed % 1000))
}

# --------------------------------------------------------------- resolution
ROOT_PW=''
resolve_root_password() {
    local envs
    envs="$(docker inspect -f '{{range .Config.Env}}{{println .}}{{end}}' \
        "$DB_CONTAINER" 2>/dev/null)" || envs=''
    ROOT_PW="$(printf '%s\n' "$envs" | sed -n 's/^MYSQL_ROOT_PASSWORD=//p' | head -n 1)"
    [ -n "$ROOT_PW" ] || die "could not read MYSQL_ROOT_PASSWORD from container '$DB_CONTAINER' - refusing to dump without it"
}

require_running() {
    local state
    state="$(docker inspect -f '{{.State.Running}}' "$DB_CONTAINER" 2>/dev/null || echo missing)"
    [ "$state" = 'true' ] || die "container '$DB_CONTAINER' is not running (state: $state) - no dump was taken, and this run FAILS rather than staging an empty backup"
}

# mysql as root inside the container. </dev/null is load-bearing: this runs
# inside loops fed by process substitution, and `docker exec -i` forwards
# stdin, so without it the dump would drain the remaining database names
# (measured on scripts/backup-db.sh: only the first database was dumped).
root_mysql() {
    MYSQL_PWD="$ROOT_PW" docker exec -e MYSQL_PWD -i "$DB_CONTAINER" \
        mysql -uroot -N -B "$@" </dev/null
}

validate_db_name() {
    local name="$1"
    [ -n "$name" ] || die "a database name is empty - discovery or SIJILNA_BACKUP_DATABASES produced a blank entry"
    case "$SYSTEM_DATABASES" in
        *" $name "*) die "'$name' is a MySQL system database, not an instance database - refusing to stage it as client data" ;;
    esac
    case "$name" in
        *[!A-Za-z0-9_-]*)
            die "database name '$name' contains characters outside [A-Za-z0-9_-] - it cannot be a staging filename" ;;
    esac
}

# Every database this run dumps, one per line: the explicit list when set,
# otherwise every non-system schema the container holds. Discovery is the
# point of the script - a database nobody listed is still backed up.
target_databases() {
    if [ -n "$EXPLICIT_DATABASES" ]; then
        printf '%s\n' "$EXPLICIT_DATABASES" | tr ',' ' ' | tr -s ' ' '\n' | grep -v '^$' || true
        return 0
    fi
    local db
    root_mysql -e 'SHOW DATABASES' | while IFS= read -r db; do
        case "$SYSTEM_DATABASES" in
            *" $db "*) ;;
            *) printf '%s\n' "$db" ;;
        esac
    done
}

# --------------------------------------------------------------- SQL helpers
# $1 = database. Prints "table<TAB>count" for each COUNT_TABLE present in it.
read_counts() {
    local db="$1" existing t q='' in_list=''
    for t in $COUNT_TABLES; do in_list="${in_list}${in_list:+,}'$t'"; done
    existing="$(root_mysql -e "SELECT table_name FROM information_schema.tables WHERE table_schema = '$db' AND table_name IN ($in_list)" 2>/dev/null)" || existing=''
    for t in $COUNT_TABLES; do
        case "
$existing
" in
            *"
$t
"*) q="${q}${q:+ UNION ALL }SELECT '$t', COUNT(*) FROM \`$db\`.\`$t\`" ;;
        esac
    done
    [ -n "$q" ] || return 0
    root_mysql -e "$q" 2>/dev/null
}

table_count() {
    root_mysql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$1'" 2>/dev/null
}

# --------------------------------------------------------------- the dump
# $1 = database. Runs in a subshell from the caller, so die() below fails only
# this database; the caller counts the failure and fails the run.
dump_one() {
    local db="$1" out tmp manifest manifest_tmp
    validate_db_name "$db"
    out="$STAGING_DIR/$db.sql"
    tmp="$STAGING_DIR/.$db.sql.part"
    manifest="$STAGING_DIR/$db.manifest"
    manifest_tmp="$STAGING_DIR/.$db.manifest.part"

    local tables_before counts_before counts_after counts_stable='yes'
    tables_before="$(table_count "$db")" || die "could not count tables in '$db'"
    if [ -z "$tables_before" ] || [ "$tables_before" = '0' ]; then
        die "'$db' reports ${tables_before:-no} tables - that is not a database to stage"
    fi
    counts_before="$(read_counts "$db")" || die "could not read row counts from '$db' - refusing a manifest that cannot describe the dump"

    local t_start t_dump
    t_start="$(now_ms)"
    rm -f "$tmp"
    if ! MYSQL_PWD="$ROOT_PW" docker exec -e MYSQL_PWD -i "$DB_CONTAINER" \
        mysqldump --single-transaction --quick --routines --triggers --events \
            --set-gtid-purged=OFF --databases "$db" \
        </dev/null >"$tmp" 2>/dev/null; then
        rm -f "$tmp"
        die "mysqldump failed inside $DB_CONTAINER for database '$db'"
    fi
    # mysqldump writes the trailer LAST, after every object, so its absence
    # means a truncated dump even when the exit status was 0 (container killed
    # mid-stream, disk full). `grep -c` rather than `grep -q`: -q exits on the
    # first match and the upstream tail then takes SIGPIPE, which pipefail
    # turns into a failure of a pipeline that actually found the trailer.
    local trailer bytes sha
    trailer="$(tail -n 5 "$tmp" 2>/dev/null | grep -c '^-- Dump completed' || true)"
    if [ "$trailer" -lt 1 ]; then
        rm -f "$tmp"
        die "the dump of '$db' carries no '-- Dump completed' trailer - it was truncated, nothing was staged"
    fi
    bytes="$(stat -c %s "$tmp" 2>/dev/null || echo 0)"
    if [ "$bytes" -eq 0 ]; then
        rm -f "$tmp"
        die "the dump of '$db' is empty - nothing was staged"
    fi
    sha="$(sha256sum "$tmp" | cut -d' ' -f1)"
    counts_after="$(read_counts "$db" || true)"
    t_dump="$(since_ms "$t_start")"
    if [ "$counts_before" != "$counts_after" ]; then
        counts_stable='no'
        warn "row counts in '$db' changed while it was dumped (the instance was writing). The manifest records the values read immediately BEFORE the dump and marks counts_stable=no; a rehearsal against it may legitimately disagree."
    fi

    chmod 600 "$tmp" 2>/dev/null || true
    {
        printf 'manifest_version=1\n'
        printf 'created_at=%s\n' "$(date -u +%Y-%m-%dT%H:%M:%SZ)"
        printf 'database=%s\n' "$db"
        printf 'file=%s\n' "$(basename "$out")"
        printf 'sha256=%s\n' "$sha"
        printf 'bytes=%s\n' "$bytes"
        printf 'tables=%s\n' "$tables_before"
        printf 'counts_stable=%s\n' "$counts_stable"
        printf 'dump_duration=%s\n' "$t_dump"
        printf '%s\n' "$counts_before" | while IFS=$'\t' read -r t n; do
            [ -n "${t:-}" ] && printf 'rows_%s=%s\n' "$t" "$n"
        done
    } >"$manifest_tmp"
    chmod 600 "$manifest_tmp" 2>/dev/null || true

    mv -f "$tmp" "$out" || die "could not promote the dump of '$db' into $STAGING_DIR"
    mv -f "$manifest_tmp" "$manifest" || die "could not write the manifest for '$db'"
    log "dumped '$db' -> $out (${bytes} bytes, sha256 ${sha:0:16}..., $tables_before tables, counts_stable=$counts_stable, taken in $t_dump)"
}

# --------------------------------------------------------------- main
require_running
resolve_root_password

declare -a DATABASES=()
while IFS= read -r db; do
    [ -n "$db" ] || continue
    DATABASES+=("$db")
done < <(target_databases)

[ "${#DATABASES[@]}" -gt 0 ] \
    || die "no database to dump: discovery in '$DB_CONTAINER' found no non-system schema. This run FAILS rather than staging an empty backup - is this the right container, and is the instance up?"

if [ "$MODE" = 'list' ]; then
    printf '%s\n' "${DATABASES[@]}"
    log "list: ${#DATABASES[@]} database(s) would be dumped from '$DB_CONTAINER'"
    exit 0
fi

# Validate every name BEFORE dumping any of them: a refused name is a loud
# failure, and discovering it halfway through would leave a half-staged set.
for db in "${DATABASES[@]}"; do
    validate_db_name "$db"
done

mkdir -p "$STAGING_DIR" || die "could not create staging directory $STAGING_DIR"
chmod 700 "$STAGING_DIR" 2>/dev/null || true

failures=0
for db in "${DATABASES[@]}"; do
    if ! ( dump_one "$db" ); then
        failures=$((failures + 1))
        warn "dump for database '$db' failed - continuing with the remaining databases"
    fi
done

[ "$failures" -eq 0 ] \
    || die "$failures of ${#DATABASES[@]} database dump(s) failed - the staged set is INCOMPLETE; do not treat tonight's snapshot as a complete backup"

log "OK ${#DATABASES[@]} database(s) staged in $STAGING_DIR: ${DATABASES[*]}"
