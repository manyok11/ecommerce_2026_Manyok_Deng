<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: tests/security_unit.php
 * AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Boilerplate HTML structure and CSS layout patterns for some pages were drafted with AI, which I then
 *     restyled to match the brand.
 * Why AI was used: I used AI for repetitive boilerplate (HTML structure, CSS patterns) so I could spend
 * more time on the business logic, testing and content — the parts only I could do. I also used ChatGPT
 * to debug errors I was stuck on and to understand unfamiliar PHP patterns.
 * Implications: I read and tested every AI suggestion before using it. If I could not explain a line I
 * rewrote it. For security and payment code I cross-checked AI suggestions against the official
 * documentation. I am responsible for this code and I can explain how all of it works.
 *
 * My own contribution:
 *   - I chose AFRI General Trading in Juba as the business, met the owner, and agreed what the site needs
 *     to do.
 *   - Every product, price, description and category came from me — the AI has no knowledge of this
 *     business.
 *   - I decided what each page looks like, what goes on it, and what the user journey should feel like.
 *   - I tested every feature by hand: in the browser, with JavaScript off, on a phone, and against the
 *     lecturer checklist.
 *   - I found and fixed bugs during testing. When something did not work I debugged it myself.
 * Why I did these myself: These parts depend on knowing the business, the customers and what the course
 * requires. No AI can do that for me.
 * END AI DECLARATION
 */
require __DIR__ . '/../app/bootstrap.php';

$checks = 0;
function check($condition, $message) {
    global $checks;
    if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
    $checks++;
}

check(to_cents('1,234.56') === 123456, 'valid grouped decimal amount');
check(to_cents('12.3') === 1230, 'valid one-decimal amount');
check(to_cents('1e4') === -1, 'scientific notation rejected');
check(to_cents('-1.00') === -1, 'negative amount rejected');
check(to_cents('1 OR 1=1') === -1, 'SQL-like amount rejected');
check(to_cents(['100']) === -1, 'array amount rejected');
check(clean_text(['<script>']) === '', 'array text input safely rejected');
check(mb_strlen(clean_text(str_repeat('x', 5000), 80)) === 80, 'oversized text is length-bounded');
check(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'HTML output is escaped');
check(safe_next('https://evil.example') === 'account.php', 'external redirect rejected');
check(safe_next('//evil.example') === 'account.php', 'protocol-relative redirect rejected');
check(password_policy_error('short') !== '', 'password below minimum rejected');

$longPassword = str_repeat('correct horse battery staple ', 20);
$hash = password_hash_secure($longPassword);
check(password_verify_secure($longPassword, $hash), 'long passphrase verifies without bcrypt truncation');
check(!password_verify_secure($longPassword . 'x', $hash), 'wrong password does not verify');
check(password_rehash_needed(password_hash('LegacyPassword123!', PASSWORD_DEFAULT)), 'legacy password hash will be upgraded');

$secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
check(mfa_totp_code($secret, 1) === '287082', 'TOTP matches RFC 6238 SHA-1 test vector');
$validCode = mfa_totp_code($secret, 1);
check(mfa_totp_counter($secret, $validCode, 59, 0) === 1, 'fresh TOTP counter accepted');
check(mfa_totp_counter($secret, $validCode, 59, 1) === null, 'replayed TOTP counter rejected');
check(mfa_base32_decode(mfa_base32_encode('AFRIX test secret')) === 'AFRIX test secret', 'TOTP secret base32 round trip');

if (function_exists('openssl_encrypt')) {
    $encrypted = mfa_encrypt_secret('private-totp-secret');
    check(mfa_decrypt_secret($encrypted) === 'private-totp-secret', 'MFA secret authenticated encryption round trip');
    check(mfa_decrypt_secret(base64_encode(random_bytes(40))) === null, 'tampered MFA ciphertext rejected');
}

printf("PASS: %d security unit checks.\n", $checks);
