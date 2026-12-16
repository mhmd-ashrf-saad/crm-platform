#!/usr/bin/env bash
#
# restore-rehearsal-volume.sh - restore staged dumps into a SCRATCH VOLUME and
# prove the restore reproduces the data (crm-goz).
#
# A backup nobody has restored is a hypothesis. This rehearsal takes the dumps
# `deploy/backup-databases.sh` staged for the nightly restic run, starts a
# throwaway MySQL container on its own throwaway volume, imports every dump
# into it, and compares the table count and the tracked row counts against the
# manifest recorded at dump time. It then removes the container and the volume
# (unless --keep is given). It reads nothing from the live container: the
# manifests are the "before", so the rehearsal proves the staged files alone
# are sufficient to rebuild the instance's databases.
#
# WHAT IT NEVER DOES
#   * It never touches the live database container or volume. The scratch
#     names must contain "rehearsal" and must not equal the live container or
#     volume, and the script refuses to start if either already exists - it
#     will not adopt, empty or delete something it did not create.
#   * It publishes no port. The scratch MySQL is reachable only through
#     `docker exec`, exactly like the live stack.
#   * It never imports a dump whose sha256 disagrees with its manifest.
#
# Usage:
#   bash deploy/restore-rehearsal-volume.sh            rehearse everything staged
#   bash deploy/restore-rehearsal-volume.sh --keep     leave scratch container+volume
#   bash deploy/restore-rehearsal-volume.sh --help
#
# Environment overrides:
#   SIJILNA_STAGING_DIR        where the staged dumps live   [/var/lib/homelab-staging/sijilna-databases]
#   SIJILNA_SCRATCH_CONTAINER  scratch MySQL container name  [sijilna-restore-rehearsal-db]
#   SIJILNA_SCRATCH_VOLUME     scratch volume name           [sijilna-restore-rehearsal-data]
#   SIJILNA_MYSQL_IMAGE        scratch MySQL image            [mysql:8.4 - must match deploy/docker-compose.yml]
#
# Exit status: 0 only when every staged dump verified, imported, and reproduced
# its manifest's table and row counts. Timings (start, import, count) are
# printed; the last line of a successful run is `rehearsal: OK ...`.
#
set -euo pipefail

STAGING_DIR="${SIJILNA_STAGING_DIR:-/var/lib/homelab-staging/sijilna-databases}"
SCRATCH_CONTAINER="${SIJILNA_SCRATCH_CONTAINER:-sijilna-restore-rehearsal-db}"
SCRATCH_VOLUME="${SIJILNA_SCRATCH_VOLUME:-sijilna-restore-rehearsal-data}"
MYSQL_IMAGE="${SIJILNA_MYSQL_IMAGE:-mysql:8.4}"
LIVE_CONTAINER='sijilna-db'
LIVE_VOLUME='sijilna-db-data'

COUNT_TABLES='leads persons organizations products quotes quote_items activities emails users'

KEEP=0
while (($# > 0)); do
    case "$1" in
        --keep) KEEP=1; shift ;;
        -h | --help)
            awk 'NR > 1 { if ($0 !~ /^#/) exit; print }' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
            exit 0
            ;;
        *) printf 'rehearsal: unknown option %s (try --help)\n' "$1" >&2; exit 2 ;;
    esac
done

log()  { printf 'rehearsal: %s\n' "$*"; }
warn() { printf 'rehearsal: WARN: %s\n' "$*" >&2; }
die()  { printf 'rehearsal: FAIL: %s\n' "$*" >&2; exit 1; }

now_ms() { date +%s%3N; }
since_ms() {
    local elapsed=$(( $(now_ms) - $1 ))
    ((elapsed < 0)) && elapsed=0
    printf '%d.%03ds' $((elapsed / 1000)) $((elapsed % 1000))
}

# --------------------------------------------------------------- guards first
# Staging is validated before docker is touched at all: a missing or corrupt
# staged set fails here, having created nothing.
[ -d "$STAGING_DIR" ] || die "no staging directory at $STAGING_DIR - run: bash deploy/backup-databases.sh"

declare -a MANIFESTS=()
for m in "$STAGING_DIR"/*.manifest; do
    [ -e "$m" ] || continue
    MANIFESTS+=("$m")
done
[ "${#MANIFESTS[@]}" -gt 0 ] || die "no manifests in $STAGING_DIR - nothing staged to rehearse; run: bash deploy/backup-databases.sh"

case "$SCRATCH_CONTAINER" in
    *rehearsal*) ;;
    *) die "the scratch container name '$SCRATCH_CONTAINER' does not contain 'rehearsal' - it must be impossible to mistake for a real container" ;;
esac
case "$SCRATCH_VOLUME" in
    *rehearsal*) ;;
    *) die "the scratch volume name '$SCRATCH_VOLUME' does not contain 'rehearsal' - it must be impossible to mistake for a real volume" ;;
esac
[ "$SCRATCH_CONTAINER" != "$LIVE_CONTAINER" ] || die "the scratch container equals the live container '$LIVE_CONTAINER'"
[ "$SCRATCH_VOLUME" != "$LIVE_VOLUME" ] || die "the scratch volume equals the live volume '$LIVE_VOLUME'"

manifest_value() { sed -nE "s/^$1=(.*)$/\1/p" "$2" | tail -n 1; }

# Every staged dump must verify BEFORE anything is created.
declare -a DATABASES=()
for m in "${MANIFESTS[@]}"; do
    db="$(manifest_value database "$m")"
    file="$(manifest_value file "$m")"
    sha="$(manifest_value sha256 "$m")"
    if [ -z "$db" ] || [ -z "$file" ] || [ -z "$sha" ]; then
        die "$m does not record database/file/sha256 - refusing to rehearse an undescribed dump"
    fi
    case "$file" in
        */*) die "$m names file '$file' with a path - a manifest names a file in the staging directory, nothing else" ;;
    esac
    [ -s "$STAGING_DIR/$file" ] || die "$STAGING_DIR/$file is missing or empty - the staged set is incomplete"
    actual="$(sha256sum "$STAGING_DIR/$file" | cut -d' ' -f1)"
    [ "$actual" = "$sha" ] || die "sha256 mismatch for $file: staged ${actual:0:16}... != manifest ${sha:0:16}... - do not restore this file"
    DATABASES+=("$db")
done
log "staged set verified: ${#DATABASES[@]} database(s): ${DATABASES[*]}"

command -v docker >/dev/null 2>&1 || die "docker is not on PATH"
if docker container inspect "$SCRATCH_CONTAINER" >/dev/null 2>&1; then
    die "container '$SCRATCH_CONTAINER' already exists - refusing to touch a container this rehearsal did not create (remove it yourself, or set SIJILNA_SCRATCH_CONTAINER)"
fi
if docker volume inspect "$SCRATCH_VOLUME" >/dev/null 2>&1; then
    die "volume '$SCRATCH_VOLUME' already exists - refusing to touch a volume this rehearsal did not create (remove it yourself, or set SIJILNA_SCRATCH_VOLUME)"
fi

# --------------------------------------------------------------- scratch MySQL
CREATED_CONTAINER=0
CREATED_VOLUME=0
SCRATCH_PW=''
cleanup() {
    if [ "$KEEP" -eq 1 ]; then
        return 0
    fi
    if [ "$CREATED_CONTAINER" -eq 1 ]; then
        docker rm -f "$SCRATCH_CONTAINER" >/dev/null 2>&1 || true
    fi
    if [ "$CREATED_VOLUME" -eq 1 ]; then
        docker volume rm "$SCRATCH_VOLUME" >/dev/null 2>&1 || true
    fi
}
trap cleanup EXIT

SCRATCH_PW="$(openssl rand -hex 24)" || die "could not generate the scratch root password"
export SCRATCH_PW

t_start="$(now_ms)"
docker volume create "$SCRATCH_VOLUME" >/dev/null || die "could not create scratch volume '$SCRATCH_VOLUME'"
CREATED_VOLUME=1
docker run -d --name "$SCRATCH_CONTAINER" \
    -e MYSQL_ROOT_PASSWORD="$SCRATCH_PW" \
    -v "$SCRATCH_VOLUME:/var/lib/mysql" \
    "$MYSQL_IMAGE" >/dev/null || die "could not start scratch MySQL from image '$MYSQL_IMAGE'"
CREATED_CONTAINER=1

scratch_mysql() {
    MYSQL_PWD="$SCRATCH_PW" docker exec -e MYSQL_PWD -i "$SCRATCH_CONTAINER" \
        mysql -uroot -N -B "$@" </dev/null
}

log "scratch MySQL starting on volume '$SCRATCH_VOLUME' (image $MYSQL_IMAGE, no published port)"
READY=0
for _ in $(seq 1 90); do
    if scratch_mysql -e 'SELECT 1' >/dev/null 2>&1; then
        READY=1
        break
    fi
    sleep 2
done
[ "$READY" -eq 1 ] || die "scratch MySQL did not answer within 180s - see: docker logs $SCRATCH_CONTAINER"
t_ready="$(since_ms "$t_start")"
log "scratch MySQL ready in $t_ready"

tables_of() {
    scratch_mysql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$1'" 2>/dev/null
}

# $1 = database. Prints "table<TAB>count" for the COUNT_TABLES present in it.
counts_of() {
    local db="$1" existing t q='' in_list=''
    for t in $COUNT_TABLES; do in_list="${in_list}${in_list:+,}'$t'"; done
    existing="$(scratch_mysql -e "SELECT table_name FROM information_schema.tables WHERE table_schema = '$db' AND table_name IN ($in_list)" 2>/dev/null)" || existing=''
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
    scratch_mysql -e "$q" 2>/dev/null
}

# --------------------------------------------------------------- import + compare
failures=0
t_import_start="$(now_ms)"
for m in "${MANIFESTS[@]}"; do
    db="$(manifest_value database "$m")"
    file="$(manifest_value file "$m")"
    stable="$(manifest_value counts_stable "$m")"
    [ "$stable" = 'yes' ] || warn "'$db' was dumped with counts_stable=$stable (writes during the dump) - a count mismatch below may be the dump's, not the restore's"

    log "importing $file into scratch database '$db'"
    if ! MYSQL_PWD="$SCRATCH_PW" docker exec -e MYSQL_PWD -i "$SCRATCH_CONTAINER" \
        mysql -uroot <"$STAGING_DIR/$file"; then
        warn "import of '$db' failed"
        failures=$((failures + 1))
        continue
    fi

    want_tables="$(manifest_value tables "$m")"
    got_tables="$(tables_of "$db" || true)"
    if [ "$got_tables" = "$want_tables" ]; then
        log "count   '$db' tables: restored $got_tables == manifest $want_tables PASS"
    else
        warn "'$db' tables: restored ${got_tables:-?} != manifest ${want_tables:-?} FAIL"
        failures=$((failures + 1))
    fi

    declared_tables=''
    while IFS= read -r line; do
        case "$line" in
            rows_*=*)
                t="${line#rows_}"; t="${t%%=*}"
                declared_tables+="$t "
                ;;
        esac
    done <"$m"

    declare -A RESTORED=()
    while IFS=$'\t' read -r t n; do
        [ -n "${t:-}" ] && RESTORED["$t"]="$n"
    done < <(counts_of "$db" || true)

    for t in $declared_tables; do
        want="$(manifest_value "rows_$t" "$m")"
        got="${RESTORED[$t]:-missing}"
        if [ "$got" = "$want" ]; then
            log "count   '$db.$t': restored $got == manifest $want PASS"
        else
            warn "'$db.$t': restored $got != manifest $want FAIL"
            failures=$((failures + 1))
        fi
    done
    unset RESTORED
done
t_import="$(since_ms "$t_import_start")"

[ "$failures" -eq 0 ] || die "$failures check(s) failed - the restore does NOT reproduce the staged data; do not trust tonight's snapshot until this passes"

log "timings start $t_ready, import+counts $t_import"
if [ "$KEEP" -eq 1 ]; then
    log "keep: leaving container '$SCRATCH_CONTAINER' and volume '$SCRATCH_VOLUME' in place; remove them with: docker rm -f $SCRATCH_CONTAINER && docker volume rm $SCRATCH_VOLUME"
    trap - EXIT
    log "OK databases=${DATABASES[*]} tables+rows match manifests (scratch kept)"
else
    log "OK databases=${DATABASES[*]} tables+rows match manifests (scratch removed by cleanup)"
fi
