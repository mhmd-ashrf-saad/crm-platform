#!/usr/bin/env bash
#
# Read-only deliverability DNS check: the runnable form of step 8 in
# docs/ops/email-deliverability.md. It resolves the instance's public DNS
# records (SPF, DKIM, DMARC, MX) and reports pass/fail per record. It needs
# no credentials, writes nothing, and never prints secret-adjacent values:
# provider ownership TXT records (for example Brevo's brevo-code) and DKIM
# public key material are counted/characterised, never echoed.
#
# A green run proves the records are published as expected. It does NOT
# prove inbox placement: that is the seed matrix + Authentication-Results
# filing in the runbook, which needs seed inboxes an operator can read.
# DMARC ramp stage is likewise not decided here: --expect-dmarc-policy only
# compares the published p= value against the stage the operator has
# approved after a rua review.
#
# Usage:
#   scripts/check-deliverability-dns.sh <domain> [options]
#
#   --expect-spf-include <token>   SPF mechanism that must be present,
#                                  e.g. include:spf.brevo.com (repeatable)
#   --dkim-selector <name>         DKIM selector to verify, e.g. brevo1
#                                  (repeatable; delegated CNAME and
#                                  app-side TXT shapes are both accepted)
#   --expect-dmarc-policy <value>  none | quarantine | reject
#   -h, --help                     this text
#
# Example (vendor instance shape, measured 2026-10-23):
#   scripts/check-deliverability-dns.sh mohamedlabs.com \
#     --expect-spf-include include:_spf.mx.cloudflare.net \
#     --expect-spf-include include:spf.brevo.com \
#     --dkim-selector brevo1 --dkim-selector brevo2 \
#     --expect-dmarc-policy none
#
# Exit status:
#   0  every requested check passed
#   1  at least one check failed
#   2  usage error, or dig is unavailable
#
# DIG_BIN overrides the dig executable (default: dig). It exists so tests
# and offline mirrors can answer from fixtures instead of the network.

set -u

DIG_BIN="${DIG_BIN:-dig}"
DOMAIN=""
EXPECT_DMARC=""
SPF_INCLUDES=()
DKIM_SELECTORS=()

usage_error() {
    printf 'check-deliverability-dns: %s\n' "$1" >&2
    printf 'Run with --help for usage.\n' >&2
    exit 2
}

while [ $# -gt 0 ]; do
    case "$1" in
        -h|--help)
            sed -n '2,43p' "$0" | sed 's/^# \{0,1\}//'
            exit 0
            ;;
        --expect-spf-include)
            [ $# -ge 2 ] || usage_error "--expect-spf-include needs a value"
            SPF_INCLUDES+=("$2")
            shift 2
            ;;
        --dkim-selector)
            [ $# -ge 2 ] || usage_error "--dkim-selector needs a value"
            DKIM_SELECTORS+=("$2")
            shift 2
            ;;
        --expect-dmarc-policy)
            [ $# -ge 2 ] || usage_error "--expect-dmarc-policy needs a value"
            case "$2" in
                none|quarantine|reject) ;;
                *) usage_error "--expect-dmarc-policy must be none, quarantine or reject" ;;
            esac
            EXPECT_DMARC="$2"
            shift 2
            ;;
        --*)
            usage_error "unknown option: $1"
            ;;
        *)
            [ -z "$DOMAIN" ] || usage_error "exactly one domain may be given"
            DOMAIN="$1"
            shift
            ;;
    esac
done

[ -n "$DOMAIN" ] || usage_error "a sending domain is required"
DOMAIN="${DOMAIN%.}"
case "$DOMAIN" in
    *[!A-Za-z0-9.-]*|.*|*..*|*-.*|.*-*)
        usage_error "not a plausible domain name: $DOMAIN"
        ;;
esac

command -v "$DIG_BIN" >/dev/null 2>&1 || usage_error "dig not found (looked for: $DIG_BIN)"

FAILURES=0

pass() { printf 'PASS %s\n' "$1"; }
fail() {
    printf 'FAIL %s\n' "$1"
    FAILURES=$((FAILURES + 1))
}
info() { printf 'INFO %s\n' "$1"; }

# dig +short for one name/type pair. Arguments after the type are dig
# options only, so the name is always the last argument.
lookup() {
    # $1 = type, $2 = name
    "$DIG_BIN" +short +time=5 +tries=2 "$1" "$2" 2>/dev/null
}

printf 'Checking deliverability DNS for %s\n' "$DOMAIN"

# --- SPF: exactly one v=spf1 TXT, expected includes, closing qualifier. ---
SPF_LINES="$(lookup TXT "$DOMAIN" | grep 'v=spf1' || true)"
SPF_COUNT="$(printf '%s\n' "$SPF_LINES" | grep -c . || true)"
if [ -z "$SPF_LINES" ]; then
    SPF_COUNT=0
fi

if [ "$SPF_COUNT" -eq 1 ]; then
    pass "SPF: exactly one v=spf1 record"
else
    fail "SPF: expected exactly one v=spf1 record, found $SPF_COUNT"
fi

# The flattened record (quotes removed) is what token checks run against.
SPF_FLAT="$(printf '%s' "$SPF_LINES" | tr -d '" \t')"

for include in "${SPF_INCLUDES[@]:-}"; do
    [ -n "$include" ] || continue
    case "$SPF_FLAT" in
        *"$include"*) pass "SPF: $include present" ;;
        *) fail "SPF: expected mechanism missing: $include" ;;
    esac
done

if [ "$SPF_COUNT" -eq 1 ]; then
    case "$SPF_FLAT" in
        *'~all'|*'-all'|*'+all'|*'?'all)
            pass "SPF: record ends with a qualifier"
            ;;
        *)
            fail "SPF: record has no closing qualifier (~all/-all/+all/?all)"
            ;;
    esac
fi

# --- DMARC: one v=DMARC1 record, a policy, a rua destination. ---
DMARC_LINES="$(lookup TXT "_dmarc.$DOMAIN" | grep 'v=DMARC1' || true)"
DMARC_FLAT="$(printf '%s' "$DMARC_LINES" | tr -d '" \t\n')"
DMARC_COUNT=0
if [ -n "$DMARC_LINES" ]; then
    DMARC_COUNT="$(printf '%s\n' "$DMARC_LINES" | grep -c .)"
fi

if [ "$DMARC_COUNT" -ne 1 ]; then
    fail "DMARC: expected exactly one v=DMARC1 record at _dmarc.$DOMAIN, found $DMARC_COUNT"
else
    pass "DMARC: exactly one v=DMARC1 record"
    POLICY=""
    case "$DMARC_FLAT" in
        *'p=none;'*|*'p=none'*) POLICY="none" ;;
        *'p=quarantine;'*|*'p=quarantine'*) POLICY="quarantine" ;;
        *'p=reject;'*|*'p=reject'*) POLICY="reject" ;;
    esac
    if [ -z "$POLICY" ]; then
        fail "DMARC: no recognised p= value (none/quarantine/reject)"
    else
        info "DMARC: published policy is p=$POLICY"
        if [ -n "$EXPECT_DMARC" ]; then
            if [ "$POLICY" = "$EXPECT_DMARC" ]; then
                pass "DMARC: p=$POLICY matches the expected stage"
            else
                fail "DMARC: p=$POLICY does not match expected p=$EXPECT_DMARC (ramp only after a rua review)"
            fi
        fi
    fi
    case "$DMARC_FLAT" in
        *'rua=mailto:'*) pass "DMARC: rua destination present" ;;
        *) fail "DMARC: no rua= destination; aggregate reports would go nowhere" ;;
    esac
fi

# --- DKIM: per selector, delegated CNAME or app-side TXT, live key. ---
for selector in "${DKIM_SELECTORS[@]:-}"; do
    [ -n "$selector" ] || continue
    NAME="$selector._domainkey.$DOMAIN"
    CNAME_TARGET="$(lookup CNAME "$NAME" | head -n 1)"
    CNAME_TARGET="${CNAME_TARGET%.}"
    DKIM_FLAT=""
    PATH_KIND=""
    # Only the line(s) carrying p= are the key record: dig also prints any
    # CNAME hop (Brevo delegates through a second CNAME) on its own line.
    # The version tag is not required: Brevo's delegated TXT is a bare
    # k=rsa;p=... record with no v=DKIM1, as measured on the vendor
    # instance. A live key is a long p= value beside k=rsa or v=DKIM1.
    if [ -n "$CNAME_TARGET" ]; then
        PATH_KIND="provider delegation via $CNAME_TARGET"
        DKIM_FLAT="$(lookup TXT "$CNAME_TARGET" | grep 'p=' | tr -d '" \t\n')"
    else
        PATH_KIND="app-side TXT at $NAME"
        DKIM_FLAT="$(lookup TXT "$NAME" | grep 'p=' | tr -d '" \t\n')"
    fi

    case "$DKIM_FLAT" in
        *p=*)
            case "$DKIM_FLAT" in
                *'v=DKIM1'*|*'k=rsa'*) ;;
                *)
                    fail "DKIM $selector ($PATH_KIND): key record has neither v=DKIM1 nor k=rsa"
                    continue
                    ;;
            esac
            ;;
        *)
            fail "DKIM $selector ($PATH_KIND): no DKIM key record (no p=) found"
            continue
            ;;
    esac

    # Extract the p= value without printing it: a revoked key is an empty p=.
    KEY_TAIL="${DKIM_FLAT#*p=}"
    KEY_VALUE="${KEY_TAIL%%;*}"
    if [ "${#KEY_VALUE}" -lt 20 ]; then
        fail "DKIM $selector ($PATH_KIND): key is missing or revoked (empty/short p=)"
    else
        pass "DKIM $selector ($PATH_KIND): live key present (p= is ${#KEY_VALUE} chars, value not printed)"
    fi
done

# --- MX: informational only; a change here is deliberate, not a failure. ---
MX_LINES="$(lookup MX "$DOMAIN")"
if [ -n "$MX_LINES" ]; then
    while IFS= read -r mx; do
        [ -n "$mx" ] || continue
        info "MX: $mx"
    done <<EOF
$MX_LINES
EOF
else
    info "MX: no MX record published"
fi

if [ "$FAILURES" -eq 0 ]; then
    printf 'RESULT: PASS (all requested checks passed; inbox placement still needs the seed matrix)\n'
    exit 0
fi

printf 'RESULT: FAIL (%s check(s) failed)\n' "$FAILURES"
exit 1
