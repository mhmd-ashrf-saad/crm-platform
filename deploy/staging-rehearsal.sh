#!/usr/bin/env bash
#
# Sijilna CRM -- credential-free staging rehearsal checks (crm-4jh).
#
# WHAT THIS PROVES (and what it does not)
#   Proves the documented staging identity (project sijilna-test, hostname
#   crm-test.mohamedlabs.com, loopback 3103) resolves: both deploy scripts
#   parse, provision-instance.sh --dry-run accepts the identity and finds no
#   collision with the running host, and docker compose renders the staging
#   stack with the same four services under a fully separate identity.
#   When a staging stack is actually provisioned it also probes its loopback
#   health endpoints. It does NOT provision staging, add DNS or a tunnel
#   rule, send mail, or run a migration -- those are operator steps listed in
#   deploy/staging.md. A run whose live probes SKIP has not rehearsed a
#   release; --require-live turns that SKIP into a failure.
#
# WHAT IT NEVER DOES
#   * docker compose up/down, build, prune, or any volume operation
#   * write anything except the report file named with --report, and a
#     temporary env file in a mktemp directory that is removed on exit
#   * read a real .env or print a secret: the compose render uses dummy
#     values in the temp file, and the provision dry run passes the caller's
#     SIJILNA_ADMIN_* through or a fixed dummy string. The dummy is safe only
#     because --dry-run writes and starts nothing (provision-instance.sh
#     guarantees that); never pass it to a real provision run.
#
# Bash and not POSIX sh, matching deploy/deploy.sh.
set -uo pipefail

PROGRAM="${0##*/}"
REQUIRE_LIVE=0
IDENTITY_ONLY=0
REPORT_FILE=""

STAGING_HOSTNAME="${STAGING_HOSTNAME:-crm-test.mohamedlabs.com}"
STAGING_DIR="${STAGING_DIR:-/opt/sijilna-test/app}"
STAGING_PROJECT="${STAGING_PROJECT:-sijilna-test}"
STAGING_PORT="${STAGING_PORT:-3103}"
STAGING_DB_NAME="${STAGING_DB_NAME:-sijilna_test}"
STAGING_DB_USER="${STAGING_DB_USER:-sijilna_test}"

# The production identity is the compose file's defaults with every key
# absent. Kept here so the identity comparison is stated in one place.
PROD_PROJECT="sijilna"
PROD_PORT="3102"
PROD_HOSTNAME="crm.mohamedlabs.com"

PASS_COUNT=0
FAIL_COUNT=0
SKIP_COUNT=0
REPORT_LINES=()

usage() {
    cat <<'USAGE'
usage: staging-rehearsal.sh [--require-live] [--identity] [--report FILE] [--help]

Credential-free rehearsal checks for the staging instance (deploy/staging.md).
Writes and starts nothing; the optional report file is the only output file.

  (no argument)   syntax checks, provision --dry-run, compose render for the
                  staging identity, and loopback probes (SKIP when staging
                  is not provisioned yet)
  --require-live  fail when the live loopback probes fail or skip
  --identity      print the resolved staging and production identities, exit
  --report FILE   also write the report to FILE
  --help          this text

Staging identity overrides (environment): STAGING_HOSTNAME, STAGING_DIR,
STAGING_PROJECT, STAGING_PORT, STAGING_DB_NAME, STAGING_DB_USER.
SIJILNA_ADMIN_EMAIL / SIJILNA_ADMIN_PASSWORD are passed through to the
provision dry run when set; otherwise a dummy pair is used, which is safe
only because a dry run writes and starts nothing.
USAGE
}

while (($# > 0)); do
    case "$1" in
        --require-live) REQUIRE_LIVE=1 ;;
        --identity) IDENTITY_ONLY=1 ;;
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

print_identity() {
    cat <<IDENTITY
staging (identity from deploy/.env keys, defaults shown):
  hostname        $STAGING_HOSTNAME
  checkout        $STAGING_DIR
  project         $STAGING_PROJECT
  containers      $STAGING_PROJECT-db $STAGING_PROJECT-app $STAGING_PROJECT-worker $STAGING_PROJECT-web
  image           $STAGING_PROJECT-app:latest
  data volume     $STAGING_PROJECT-db-data
  loopback port   127.0.0.1:$STAGING_PORT
  database        $STAGING_DB_NAME (user $STAGING_DB_USER)
production (compose defaults, keys absent):
  hostname        $PROD_HOSTNAME
  project         $PROD_PROJECT
  loopback port   127.0.0.1:$PROD_PORT
IDENTITY
}

if [ "$IDENTITY_ONLY" -eq 1 ]; then
    print_identity
    exit 0
fi

printf 'staging rehearsal (credential-free) for %s on 127.0.0.1:%s\n' "$STAGING_HOSTNAME" "$STAGING_PORT"
print_identity

# --- 1. shell syntax -------------------------------------------------------
for script in deploy/provision-instance.sh deploy/deploy.sh deploy/docker/entrypoint.sh deploy/staging-rehearsal.sh; do
    if bash -n "$ROOT/$script" 2>/dev/null; then
        record PASS "bash -n $script"
    else
        record FAIL "bash -n $script"
    fi
done

# --- 2. provision dry run ---------------------------------------------------
# resolve_identity() in provision-instance.sh derives container, image and
# volume names from the project, so the staging project name is the identity.
if command -v docker >/dev/null 2>&1; then
    set +e
    dry_run_output="$(
        env -u COMPOSE_PROJECT_NAME \
            SIJILNA_INSTANCE_HOSTNAME="$STAGING_HOSTNAME" \
            SIJILNA_INSTANCE_DIR="$STAGING_DIR" \
            SIJILNA_PROJECT="$STAGING_PROJECT" \
            SIJILNA_WEB_PORT="$STAGING_PORT" \
            SIJILNA_DB_NAME="$STAGING_DB_NAME" \
            SIJILNA_DB_USER="$STAGING_DB_USER" \
            SIJILNA_ADMIN_EMAIL="${SIJILNA_ADMIN_EMAIL:-admin@client.test}" \
            SIJILNA_ADMIN_PASSWORD="${SIJILNA_ADMIN_PASSWORD:-staging-rehearsal-dry-run-dummy}" \
            bash "$ROOT/deploy/provision-instance.sh" --dry-run 2>&1
    )"
    dry_run_status=$?
    set -e 2>/dev/null || true
    # `set -o pipefail` above plus the explicit status capture keeps a dry-run
    # refusal visible instead of aborting the rehearsal report.
    set +e
    if [ "$dry_run_status" -eq 0 ] \
        && printf '%s' "$dry_run_output" | grep -q "project '$STAGING_PROJECT' owns its container names"; then
        record PASS "provision-instance.sh --dry-run accepts the staging identity" \
            "nothing was written, cloned or started"
    else
        record FAIL "provision-instance.sh --dry-run accepts the staging identity" \
            "exit $dry_run_status; see report detail"
        REPORT_LINES+=("$dry_run_output")
    fi
else
    record SKIP "provision-instance.sh --dry-run" "docker is not available on this host"
fi

# --- 3. compose render under the staging identity ---------------------------
# Dummy values only: this proves identity interpolation, and the temp env file
# is deleted by the trap. The render must show staging names and none of the
# production container names.
if command -v docker >/dev/null 2>&1; then
    TMP_DIR="$(mktemp -d)"
    trap 'rm -rf "$TMP_DIR"' EXIT
    # Compose validates that each service's env_file exists, and in a fresh
    # checkout deploy/.env (a gitignored symlink) may not. Render against a
    # temp mirror of the deploy layout with dummy env files instead of
    # creating deploy/.env in the real checkout.
    mkdir -p "$TMP_DIR/deploy/docker" "$TMP_DIR/storage"
    cp "$ROOT/deploy/docker-compose.yml" "$TMP_DIR/deploy/docker-compose.yml"
    [ -f "$ROOT/deploy/docker/nginx.conf" ] && cp "$ROOT/deploy/docker/nginx.conf" "$TMP_DIR/deploy/docker/nginx.conf"
    cat > "$TMP_DIR/staging.env" <<EOF
SIJILNA_PROJECT=$STAGING_PROJECT
SIJILNA_DB_CONTAINER=$STAGING_PROJECT-db
SIJILNA_APP_CONTAINER=$STAGING_PROJECT-app
SIJILNA_WEB_CONTAINER=$STAGING_PROJECT-web
SIJILNA_IMAGE=$STAGING_PROJECT-app
SIJILNA_DB_VOLUME=$STAGING_PROJECT-db-data
SIJILNA_WEB_PORT=$STAGING_PORT
DB_DATABASE=$STAGING_DB_NAME
DB_USERNAME=$STAGING_DB_USER
DB_PASSWORD=rehearsal-dummy
DB_ROOT_PASSWORD=rehearsal-dummy
EOF
    cp "$TMP_DIR/staging.env" "$TMP_DIR/.env"
    cp "$TMP_DIR/staging.env" "$TMP_DIR/deploy/.env"
    set +e
    compose_output="$(
        env -u COMPOSE_PROJECT_NAME \
            docker compose -p "$STAGING_PROJECT" --env-file "$TMP_DIR/staging.env" \
                -f "$TMP_DIR/deploy/docker-compose.yml" config 2>&1
    )"
    compose_status=$?
    set +e
    if [ "$compose_status" -eq 0 ] \
        && printf '%s' "$compose_output" | grep -q "container_name: $STAGING_PROJECT-db" \
        && printf '%s' "$compose_output" | grep -q "$STAGING_PORT" \
        && printf '%s' "$compose_output" | grep -q "image: $STAGING_PROJECT-app:latest" \
        && printf '%s' "$compose_output" | grep -q "name: $STAGING_PROJECT-db-data" \
        && ! printf '%s' "$compose_output" | grep -q "container_name: sijilna-db$"; then
        record PASS "docker compose config renders the staging identity" \
            "same services, separate project, containers, image, volume and port"
    else
        record FAIL "docker compose config renders the staging identity" \
            "exit $compose_status; see report detail"
        REPORT_LINES+=("$compose_output")
    fi
else
    record SKIP "docker compose config render" "docker is not available on this host"
fi

# --- 4. live loopback probes (only when staging is provisioned) -------------
probe() {
    local path="$1" code
    # curl prints 000 itself on a connect failure and then exits non-zero, so
    # a `|| printf 000` fallback would double it into 000000.
    code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 3 "http://127.0.0.1:$STAGING_PORT$path" 2>/dev/null)" || true
    [ -n "$code" ] || code="000"
    printf '%s' "$code"
}
if command -v curl >/dev/null 2>&1; then
    login_code="$(probe /admin/login)"
    up_code="$(probe /up)"
    if [ "$login_code" = "000" ]; then
        record SKIP "live staging probes" \
            "127.0.0.1:$STAGING_PORT does not answer; staging is not provisioned (operator step, deploy/staging.md)"
    elif [ "$login_code" = "200" ]; then
        record PASS "live staging /admin/login" "HTTP $login_code"
    else
        record FAIL "live staging /admin/login" "HTTP $login_code"
    fi
    if [ "$up_code" = "000" ]; then
        : # already recorded by the /admin/login probe above
    elif [ "$up_code" = "200" ]; then
        record PASS "live staging /up" "HTTP $up_code"
    else
        record FAIL "live staging /up" "HTTP $up_code"
    fi
else
    record SKIP "live staging probes" "curl is not available on this host"
fi

# --- summary -----------------------------------------------------------------
if [ "$REQUIRE_LIVE" -eq 1 ] && [ "$SKIP_COUNT" -gt 0 ]; then
    record FAIL "--require-live with skipped checks" "$SKIP_COUNT check(s) skipped"
fi

printf '\nstaging rehearsal: %s passed, %s failed, %s skipped\n' "$PASS_COUNT" "$FAIL_COUNT" "$SKIP_COUNT"
printf '%s\n' "A SKIP on the live probes means staging is not provisioned yet; see deploy/staging.md for the operator steps."

if [ -n "$REPORT_FILE" ]; then
    {
        printf 'staging rehearsal for %s (127.0.0.1:%s)\n' "$STAGING_HOSTNAME" "$STAGING_PORT"
        print_identity
        printf '%s\n' "${REPORT_LINES[@]}"
        printf '\nstaging rehearsal: %s passed, %s failed, %s skipped\n' "$PASS_COUNT" "$FAIL_COUNT" "$SKIP_COUNT"
    } > "$REPORT_FILE"
fi

[ "$FAIL_COUNT" -eq 0 ]
