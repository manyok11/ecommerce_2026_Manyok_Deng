# AFRIX Security Review

**Review date:** 2026-12-05  
**Scope:** PHP 8.2.4 and MySQL/PDO application source in this project, plus the local development instance at `http://localhost:8081/`.  
**References:** OWASP Top 10:2025, OWASP ASVS 5.0.0, and PCI DSS v4.0.1.

This is a source-code review and local test report, not a penetration-test certification or PCI DSS assessment. Hosting, production database grants, reverse-proxy/TLS configuration, firewall/WAF, backups, operating-system encryption, and operational alerting were not available for verification.

## Executive Summary

The application now has strong foundational controls for password storage, staff MFA, CSRF, server-side authorization, order ownership, input/output handling, uploads, and hosted payment verification. The standalone unit tests, PHP syntax checks, JavaScript syntax checks, and HTTP smoke tests pass.

The application is **not ready to claim production security or PCI DSS compliance**. The local configuration is development-only, production deployment controls have not been verified, the CSP still permits inline styles, no automated dependency scanning or alerting is configured, and end-to-end MFA/payment/IDOR scenarios still need testing with controlled accounts and orders.

## Findings

### High: Production deployment is not verified

**Location:** [app/config.sample.php](file:///Users/nyokgai/Downloads/E-Commerce/Final_Project/afri-select/afri-select/app/config.sample.php#L1-L13), [app/bootstrap.php](file:///Users/nyokgai/Downloads/E-Commerce/Final_Project/afri-select/afri-select/app/bootstrap.php#L8-L33), [app/config.php](file:///Users/nyokgai/Downloads/E-Commerce/Final_Project/afri-select/afri-select/app/config.php#L1-L23)

The sample configuration defaults to `APP_ENV=development`; the current local configuration also uses development mode, HTTP, a local setup key, a root database account with an empty password, and demo payments. If those settings are copied or carried into a live deployment, error details may be exposed, the session cookie may not be Secure, HTTPS may not be enforced, and payment is not real. Production bootstrap checks reject several missing secrets, but they do not prove that the web server, database grants, or reverse proxy are secure.

**Fix:** Before public deployment, set `APP_ENV=production`, an HTTPS `SITE_URL`, strong environment-managed database credentials and `MFA_ENCRYPTION_KEY`, and Paystack production configuration. Use a dedicated least-privilege DB account, configure TLS at the origin/reverse proxy, confirm HSTS reaches browsers, and remove `public/setup.php` after first-admin creation. Never deploy the current local `app/config.php`.

### Medium: Content Security Policy permits inline styles

**Location:** [app/security.php](file:///Users/nyokgai/Downloads/E-Commerce/Final_Project/afri-select/afri-select/app/security.php#L28-L37)

`style-src 'unsafe-inline'` weakens the browser’s protection if an HTML injection bug is introduced. The policy blocks inline scripts, which is helpful, but is not fully strict.

**Fix:** Move inline `style` attributes and style blocks into the existing stylesheet, then remove `unsafe-inline`. If inline styles are essential, use a carefully implemented nonce or hashes and test all pages.

### Medium: Dependency and runtime supply-chain checks are absent

**Location:** Repository configuration; no Composer lock file, dependency manifest, or automated dependency scan is present.

There is no repeatable record of PHP/runtime versions for deployment and no automated alert for vulnerable dependencies or runtime updates. The application currently avoids third-party PHP packages, which reduces but does not remove runtime and deployment supply-chain risk.

**Fix:** Pin and record the deployed PHP version and extensions, add an automated vulnerability/dependency check to the deployment process, and review PHP/MySQL security updates on a defined schedule.

### Medium: Security logging has no alerting or verified retention

**Location:** [app/security.php](file:///Users/nyokgai/Downloads/E-Commerce/Final_Project/afri-select/afri-select/app/security.php#L94-L117), [app/notify.php](file:///Users/nyokgai/Downloads/E-Commerce/Final_Project/afri-select/afri-select/app/notify.php#L3-L13)

Authentication failures, access denials, MFA events, and payment events are logged, and notification bodies are omitted from log-only delivery. No central log collection, alert rules, retention policy, or log access controls were available to verify.

**Fix:** Protect logs from public access, set retention and access policies, centralize important events, and alert on repeated login/MFA failures, admin changes, payment anomalies, and access denials. Do not include credentials, reset tokens, recovery codes, card data, or provider secrets.

### Low: Reset-account responses may differ in timing

**Location:** [public/forgot.php](file:///Users/nyokgai/Downloads/E-Commerce/Final_Project/afri-select/afri-select/public/forgot.php#L5-L23)

The visible response is the same for existing and unknown addresses. Processing a real account also creates a token and invokes the configured mail/log driver, so response timing may still offer an account-enumeration signal.

**Fix:** Prefer asynchronous reset-email delivery from a queue so the web response does not perform account-dependent work. Keep both response text and status identical, and continue rate limiting.

### Verification gap: Sensitive flows are not fully integration-tested

The checked-in automated tests do not yet exercise authenticated customer-to-customer order IDOR, tampered role/price submissions, a complete staff MFA enrollment/login/recovery flow, concurrent stock/payment requests, production Secure-cookie/HSTS behavior, or a real Paystack webhook. These are required before treating the corresponding controls as fully verified.

## Standards Checklist

Statuses describe this code review and local test evidence only. “Done” means the control is implemented in the reviewed application code; it does not mean that the deployment is certified.

| Control | OWASP Top 10:2025 | ASVS 5.0.0 area | PCI DSS v4.0.1 | Status |
|---|---|---|---|---|
| bcrypt password hashing with per-password salt; long passwords; 12-character minimum | A04 Cryptographic Failures; A07 Authentication Failures | V2 Authentication; V6 Stored Cryptography | 8.3, 8.6 | Done |
| Breached-password screening; fails closed if the screening service is unavailable | A07 Authentication Failures | V2 Authentication | 8.3 | Done |
| Required staff/admin TOTP MFA; optional customer MFA; hashed one-use recovery codes | A07 Authentication Failures | V2 Authentication | 8.4 | Partial: code and unit checks exist; browser enrollment/login not exercised end-to-end |
| Login, reset, reauthentication, and MFA throttling; generic visible login/reset responses | A07 Authentication Failures; A10 Mishandling Exceptional Conditions | V2 Authentication; V7 Error Handling and Logging | 8.3, 10.2 | Partial: timing side channel and distributed alert behavior remain |
| Single-use, expiring, hashed reset token; token sent in URL fragment and submitted by POST | A07 Authentication Failures; A04 Cryptographic Failures | V2 Authentication; V3 Session Management | 8.3 | Partial: code and query-string rejection smoke-tested; email/browser journey not tested |
| Session ID rotation, idle/absolute timeout, invalidation after password change/logout | A07 Authentication Failures | V3 Session Management | 8.2, 8.3 | Partial: local HTTP cannot verify production Secure cookies or TLS behavior |
| Secure/HttpOnly/SameSite cookies and HTTPS redirect/HSTS in production | A02 Security Misconfiguration; A04 Cryptographic Failures | V3 Session Management; V9 Communications | 4.2 | Partial: production server and TLS termination not tested |
| Server-side RBAC and admin route checks | A01 Broken Access Control | V4 Access Control | 7.2, 7.3, 8.2 | Done in reviewed route code; role-tampering integration test pending |
| Order/address ownership checks and private guest-order tokens | A01 Broken Access Control | V4 Access Control | 7.2 | Partial: reviewed in source; authenticated IDOR test with two users/orders pending |
| Server-side prices, discount, stock, and total calculation | A01 Broken Access Control; A06 Insecure Design | V4 Access Control; V11 Business Logic | 6.2, 6.5 | Partial: source uses DB values and row locks; tampered-price/concurrency test pending |
| PDO prepared statements; bounded dynamic SQL values | A05 Injection | V5 Validation, Sanitization and Encoding; V13 API and Web Service | 6.2 | Done in reviewed query paths; automated SQLi search smoke test passes |
| Server-side input validation, output escaping, malformed/oversized input handling | A05 Injection; A10 Mishandling Exceptional Conditions | V5 Validation, Sanitization and Encoding | 6.2 | Partial: common flows tested; not every field/route has a dedicated test |
| CSP, frame protection, MIME sniffing protection, referrer policy | A02 Security Misconfiguration; A05 Injection | V14 Configuration; V5 Validation, Sanitization and Encoding | 2.2, 6.4 | Partial: headers present and smoke-tested; CSP allows inline styles |
| File type/size/image checks, random names, storage outside web root, controlled serving | A05 Injection; A02 Security Misconfiguration | V12 Files and Resources | 6.2, 6.4 | Done for new uploads; production filesystem and legacy images need deployment review |
| CSRF tokens on state-changing POST routes; logout is POST-only | A01 Broken Access Control; A06 Insecure Design | V4 Access Control; V3 Session Management | 6.2 | Done in reviewed paths; missing-token smoke test passes |
| Hosted Paystack checkout; no application card form or card storage | A04 Cryptographic Failures; A06 Insecure Design | V8 Data Protection; V9 Communications | 3.2, 3.3, 4.2 | Partial: integration code exists; live provider and PCI scope are not validated |
| Webhook signature verification and provider-side payment verification | A08 Software or Data Integrity Failures | V11 Business Logic; V13 API and Web Service | 6.4, 10.2 | Partial: code reviewed; real signed webhook test pending |
| Payment/stock locking and duplicate-submission controls | A06 Insecure Design; A08 Software or Data Integrity Failures | V11 Business Logic | 6.5, 10.2 | Partial: transactions and idempotency guards exist; concurrency/race tests pending |
| MFA-secret encryption and sensitive-data minimization | A04 Cryptographic Failures | V6 Stored Cryptography; V8 Data Protection | 3.5, 3.6 | Partial: MFA secrets encrypted; database/disk encryption and data inventory are deployment/business responsibilities |
| CORS policy | A02 Security Misconfiguration | V13 API and Web Service; V14 Configuration | 6.4 | Partial: no cross-origin API is intended and no permissive CORS headers were observed; explicit allow-list policy is not documented |
| Firewall, WAF, database least privilege, production debug/version settings | A02 Security Misconfiguration | V14 Configuration; V9 Communications | 1, 2, 6 | Missing / unverified outside this application |
| Dependency pinning/scanning and runtime update process | A03 Software Supply Chain Failures | V14 Configuration | 6.3, 6.4 | Missing |
| Security event logging, protected logs, retention, and alerts | A09 Security Logging and Alerting Failures | V7 Error Handling and Logging | 10.2, 10.4, 10.5, 12.10 | Partial: event logging exists; central monitoring, alerts, and retention are not configured |

## Test Results

| Test | Result |
|---|---|
| `tests/security_unit.php` | PASS: 21 checks, including amount parsing, malformed input, escaping, redirect checks, password hashing/prehash, TOTP vectors/replay, Base32, MFA encryption/tampering |
| PHP syntax checks across `app`, `public`, `sql`, and `tests` | PASS |
| JavaScript syntax checks for reset token, app, and extras scripts | PASS |
| `tests/security_http.sh` against `http://localhost:8081/` | PASS: 18 smoke checks, including SQLi/XSS search payloads, oversized search, path traversal, admin redirect, CSRF rejection, reset-token query rejection, security headers, webhook method, and unknown callback |
| Browser-based reset/MFA flow | NOT RUN |
| Authenticated IDOR, role/price tampering, payment webhook, and concurrency tests | NOT RUN |
| Production HTTPS/HSTS, firewall/WAF, DB grants, and PCI assessment | NOT RUN |

Run the local checks:

```sh
/Applications/XAMPP/xamppfiles/bin/php tests/security_unit.php
bash tests/security_http.sh
```

The HTTP tests default to `http://localhost:8081`. Set `AFRIX_BASE_URL` to use another local instance.

### Manual tampering tests to complete

Use a disposable local database and two customer accounts, never production data.

1. Sign in as customer A, note one of A’s order references, then request customer B’s order using B’s reference and any guessed/tampered numeric ID. It must not show B’s details.
2. Submit account registration with an extra `role=admin` field. The resulting account must still be a customer and must receive 403/denied access to `/admin/`.
3. Change cart/checkout form values for product ID, unit price, discount, and total. The created order must use the current database product price, validated discount, and server-calculated total.
4. Submit the same checkout twice and send duplicate valid payment callbacks/webhooks. There must be one order/stock decrement and one receipt; an authentic second charge must be flagged for review/refund.
5. Complete staff first-login MFA enrollment, sign out/in, verify a valid TOTP, reject a replayed TOTP, consume a recovery code once, and reject reuse.
6. Verify that password reset works from the email fragment, expires, and cannot be reused. Confirm that unknown and known emails display the same response.
7. Try uploads with a renamed script, invalid image bytes, oversized image, and traversal name; all must be rejected or return 404.

## OWASP ZAP Against the Local Copy

1. Run the local PHP app against a disposable local database:

   ```sh
   /Applications/XAMPP/xamppfiles/bin/php -S localhost:8081 -t public
   ```

2. Install OWASP ZAP Desktop and use **Quick Start → Manual Explore** with `http://localhost:8081/`. Browse the storefront and authenticated pages using test accounts.
3. Start with a passive baseline scan. With Docker on macOS, make a temporary output folder outside the project and run:

   ```sh
   mkdir -p /tmp/afrix-zap
   docker run --rm -t -v /tmp/afrix-zap:/zap/wrk/:rw \
     ghcr.io/zaproxy/zaproxy:stable zap-baseline.py \
     -t http://host.docker.internal:8081 \
     -r afrix-zap-baseline.html
   ```

   If the PHP server is unreachable from Docker, bind the local server to an interface reachable by Docker and allow only local development traffic through the host firewall. Do not expose the development server to a public network.
4. Review every alert manually; ZAP can report false positives and does not prove authorization or payment correctness. Configure a ZAP context and authentication for protected routes.
5. Only after backing up disposable test data, run an active scan against the local target. It sends attack payloads and may create or alter records:

   ```sh
   docker run --rm -t -v /tmp/afrix-zap:/zap/wrk/:rw \
     ghcr.io/zaproxy/zaproxy:stable zap-full-scan.py \
     -t http://host.docker.internal:8081 \
     -r afrix-zap-full.html
   ```

Never point an active scan at the live AFRI General Trading site or another system without written authorization.

## Submission Summary

AFRIX is a PHP/MySQL e-commerce application with implemented application-layer controls for authentication, staff MFA, session handling, access control, CSRF, input/output handling, private image uploads, and hosted payment verification. Automated local unit and HTTP smoke tests pass. Significant production controls and end-to-end security scenarios remain to be verified, including deployment TLS and database restrictions, dependency scanning, alerting, authenticated IDOR/tampering tests, MFA enrollment, and payment concurrency. Therefore, this review does not claim OWASP ASVS verification or PCI DSS compliance; a formal assessment and production-environment review are still required.
