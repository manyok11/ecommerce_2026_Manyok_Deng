#!/usr/bin/env bash
# AI DECLARATION (CS442 Task 1.4)
# File: tests/security_http.sh
# AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
# Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
#
# AI-assisted parts:
#   - Boilerplate HTML structure and CSS layout patterns for some pages were drafted with AI, which I then
#     restyled to match the brand.
# Why AI was used: I used AI for repetitive boilerplate (HTML structure, CSS patterns) so I could spend
# more time on the business logic, testing and content — the parts only I could do. I also used ChatGPT
# to debug errors I was stuck on and to understand unfamiliar PHP patterns.
# Implications: I read and tested every AI suggestion before using it. If I could not explain a line I
# rewrote it. For security and payment code I cross-checked AI suggestions against the official
# documentation. I am responsible for this code and I can explain how all of it works.
#
# My own contribution:
#   - I chose AFRI General Trading in Juba as the business, met the owner, and agreed what the site needs
#     to do.
#   - Every product, price, description and category came from me — the AI has no knowledge of this
#     business.
#   - I decided what each page looks like, what goes on it, and what the user journey should feel like.
#   - I tested every feature by hand: in the browser, with JavaScript off, on a phone, and against the
#     lecturer checklist.
#   - I found and fixed bugs during testing. When something did not work I debugged it myself.
# Why I did these myself: These parts depend on knowing the business, the customers and what the course
# requires. No AI can do that for me.
# END AI DECLARATION
set -euo pipefail

BASE_URL="${AFRIX_BASE_URL:-http://localhost:8081}"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT
PASS=0

expect_status() {
  local expected="$1" actual="$2" label="$3"
  if [[ "$actual" != "$expected" ]]; then
    printf 'FAIL: %s (expected HTTP %s, got %s)\n' "$label" "$expected" "$actual" >&2
    exit 1
  fi
  PASS=$((PASS + 1))
}

status="$(curl -s -D "$TMP_DIR/headers" -o "$TMP_DIR/home" -w '%{http_code}' "$BASE_URL/")"
expect_status 200 "$status" 'homepage responds'
for header in 'X-Content-Type-Options: nosniff' 'X-Frame-Options: DENY' 'Referrer-Policy: no-referrer'; do
  if ! grep -Fiq "$header" "$TMP_DIR/headers"; then
    echo "FAIL: missing security header: $header" >&2
    exit 1
  fi
  PASS=$((PASS + 1))
done
if ! grep -Fiq "Content-Security-Policy:" "$TMP_DIR/headers" || ! grep -Fq "script-src 'self'" "$TMP_DIR/headers"; then
  echo 'FAIL: expected a restrictive Content-Security-Policy.' >&2
  exit 1
fi
PASS=$((PASS + 1))

status="$(curl -s -o "$TMP_DIR/sqli" -w '%{http_code}' --get --data-urlencode "q=' OR 1=1 --" "$BASE_URL/shop.php")"
expect_status 200 "$status" 'SQL injection search payload is handled'
if grep -Eiq 'SQLSTATE|syntax error|Fatal error|Warning:' "$TMP_DIR/sqli"; then
  echo 'FAIL: SQL injection payload caused a server error.' >&2
  exit 1
fi
PASS=$((PASS + 1))

status="$(curl -s -o "$TMP_DIR/xss" -w '%{http_code}' --get --data-urlencode 'q=<script>alert(1)</script>' "$BASE_URL/shop.php")"
expect_status 200 "$status" 'XSS search payload is handled'
if grep -Fq '<script>alert(1)</script>' "$TMP_DIR/xss"; then
  echo 'FAIL: unescaped script payload was reflected.' >&2
  exit 1
fi
PASS=$((PASS + 1))

status="$(curl -s -o "$TMP_DIR/oversized" -w '%{http_code}' --get --data-urlencode "q=$(printf '%05000d' 0)" "$BASE_URL/shop.php")"
expect_status 200 "$status" 'oversized search input does not crash'
if grep -Eiq 'Fatal error|Warning:' "$TMP_DIR/oversized"; then
  echo 'FAIL: oversized search input caused a PHP warning or fatal error.' >&2
  exit 1
fi
PASS=$((PASS + 1))

status="$(curl -s -o "$TMP_DIR/traversal" -w '%{http_code}' --get --data-urlencode 'name=../../etc/passwd' "$BASE_URL/image.php")"
expect_status 404 "$status" 'image path traversal rejected'

status="$(curl -s -o "$TMP_DIR/admin" -w '%{http_code}' "$BASE_URL/admin/index.php")"
expect_status 302 "$status" 'unauthenticated admin access redirects to login'

status="$(curl -s -o "$TMP_DIR/csrf" -w '%{http_code}' -X POST "$BASE_URL/contact.php")"
expect_status 419 "$status" 'state-changing request without CSRF token rejected'

status="$(curl -s -o "$TMP_DIR/webhook-method" -w '%{http_code}' "$BASE_URL/webhook.php")"
expect_status 405 "$status" 'payment webhook rejects non-POST requests'

status="$(curl -s -o "$TMP_DIR/callback" -w '%{http_code}' --get --data-urlencode 'reference=AFR-invalid-test-reference' "$BASE_URL/paystack_callback.php")"
expect_status 404 "$status" 'unknown payment callback reference is rejected'

status="$(curl -s -o "$TMP_DIR/reset" -w '%{http_code}' "$BASE_URL/reset.php?token=$(printf '%064d' 0)")"
expect_status 200 "$status" 'reset token in query string is not accepted'
if ! grep -Fq 'Link not valid' "$TMP_DIR/reset"; then
  echo 'FAIL: reset endpoint accepted or mishandled a query-string token.' >&2
  exit 1
fi
PASS=$((PASS + 1))

printf 'PASS: %d HTTP security smoke checks against %s\n' "$PASS" "$BASE_URL"
