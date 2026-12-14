<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/mfa.php  (page: Two-step sign-in)
 * AI contribution: 35% generated or assisted by AI  |  65% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The TOTP algorithm (HMAC-SHA1, counter-based 6-digit codes, drift window) was drafted with AI —
 *     this is a standard (RFC 6238) that I learned through implementing it.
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
 *   - I set up Google Authenticator, enrolled my own admin account and tested MFA login and recovery codes
 *     personally.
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
header('Cache-Control: no-store, private');
$error = '';
$codesToShow = null;

if (!empty($_GET['recovery']) && !empty($_SESSION['mfa_recovery_display'])) {
    $me = current_user();
    if ($me && in_array($me['role'], ['customer', 'staff', 'admin'], true)) {
        $codesToShow = $_SESSION['mfa_recovery_display'];
        unset($_SESSION['mfa_recovery_display']);
    }
}

$pendingId = (int)($_SESSION['mfa_pending_uid'] ?? 0);
$pending = $pendingId ? db_one('SELECT id,email,role,status,mfa_enabled,mfa_secret_enc,mfa_last_counter FROM users WHERE id=?', [$pendingId]) : null;
$privileged = $pending && in_array($pending['role'], ['staff', 'admin'], true);
$pendingAllowed = $pending && $pending['status'] === 'active'
    && ($privileged || ($pending['role'] === 'customer' && ((int)$pending['mfa_enabled'] === 1 || ($_SESSION['mfa_setup_mode'] ?? '') === 'optional')));
if (!$codesToShow && !$pendingAllowed) {
    $me = current_user();
    if ($me && in_array($me['role'], ['staff', 'admin'], true)) redirect('admin/index.php');
    redirect('login.php');
}

if (!$codesToShow && is_post()) {
    csrf_verify();
    $key = 'mfa:' . $pendingId . ':' . hash('sha256', client_ip());
    if (!throttle_allowed($key, 5, 15)) {
        $error = 'Too many verification attempts. Please wait before trying again.';
    } else {
        throttle_hit($key);
        $code = is_string($_POST['code'] ?? null) ? trim($_POST['code']) : '';
        if ((int)$pending['mfa_enabled'] === 1) {
            $secret = mfa_decrypt_secret($pending['mfa_secret_enc']);
            $counter = $secret === null ? null : mfa_totp_counter(mfa_base32_encode($secret), $code, null, (int)$pending['mfa_last_counter']);
            $totpOk = $counter !== null && db_exec(
                'UPDATE users SET mfa_last_counter=? WHERE id=? AND mfa_last_counter=?',
                [$counter, $pendingId, (int)$pending['mfa_last_counter']]
            ) === 1;
            $valid = $totpOk || mfa_recovery_code_consume($pendingId, $code);
            if ($valid) {
                throttle_clear($key);
                $next = safe_next($_SESSION['mfa_pending_next'] ?? 'admin/index.php', 'admin/index.php');
                unset($_SESSION['mfa_pending_uid'], $_SESSION['mfa_pending_at'], $_SESSION['mfa_pending_next'], $_SESSION['mfa_setup_secret']);
                login_user($pendingId, $privileged);
                flash('success', 'Verified. You are signed in.');
                try { audit('mfa_login_success', 'user:' . $pendingId, 'TOTP or recovery code'); } catch (Throwable $e) {}
                redirect($next);
            }
            try { audit('mfa_login_failure', 'user:' . $pendingId, 'invalid or replayed one-time code'); } catch (Throwable $e) {}
            $error = 'The verification code is not valid. Try again or use an unused recovery code.';
        } else {
            $secret = (string)($_SESSION['mfa_setup_secret'] ?? '');
            $counter = $secret !== '' ? mfa_totp_counter($secret, $code) : null;
            if ($counter === null) {
                try { audit('mfa_enrollment_failure', 'user:' . $pendingId, 'invalid enrollment code'); } catch (Throwable $e) {}
                $error = 'The verification code is not valid. Check your authenticator and try again.';
            } else {
                $pdo = pdo(); $pdo->beginTransaction();
                try {
                    if (db_exec('UPDATE users SET mfa_enabled=1,mfa_secret_enc=?,mfa_last_counter=?,session_version=session_version+1 WHERE id=? AND mfa_enabled=0',
                        [mfa_encrypt_secret(mfa_base32_decode($secret)), $counter, $pendingId]) !== 1) throw new RuntimeException('MFA_ENROLLMENT_RACE');
                    $recoveryCodes = mfa_recovery_codes_create($pendingId);
                    $pdo->commit();
                    throttle_clear($key);
                    unset($_SESSION['mfa_pending_uid'], $_SESSION['mfa_pending_at'], $_SESSION['mfa_pending_next'], $_SESSION['mfa_setup_secret']);
                    $_SESSION['mfa_recovery_display'] = $recoveryCodes;
                    login_user($pendingId, $privileged);
                flash('success', 'Verified. You are signed in.');
                    try { audit('mfa_enrolled', 'user:' . $pendingId, 'TOTP enabled; recovery codes generated'); } catch (Throwable $e) {}
                    redirect('mfa.php?recovery=1');
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $error = 'MFA setup could not be completed. Please try again.';
                }
            }
        }
    }
}

page_header('Two-factor security', 'account'); ?>
<?php if ($codesToShow): ?>
  <section class="card panel auth mfa-panel"><span class="eyebrow">Save these now</span><h1>Recovery codes</h1>
  <p>Each code works once if you lose access to your authenticator. Store them somewhere private. They will not be shown again.</p>
  <div class="mfa-recovery-codes"><?php foreach ($codesToShow as $code): ?><code><?= e($code) ?></code><?php endforeach; ?></div>
  <a class="btn btn-primary btn-block" href="<?= e(url($me['role'] === 'customer' ? 'account.php?tab=security' : 'admin/index.php')) ?>">Continue</a></section>
<?php elseif (!$pending['mfa_enabled']): ?>
  <?php
  if (empty($_SESSION['mfa_setup_secret'])) $_SESSION['mfa_setup_secret'] = mfa_base32_encode(random_bytes(20));
  $setupSecret = $_SESSION['mfa_setup_secret'];
  $keyReady = mfa_encryption_key() !== null && function_exists('openssl_encrypt');
  ?>
  <section class="card panel auth mfa-panel"><span class="eyebrow"><?= $privileged ? 'Required for staff and administrators' : 'Optional customer security' ?></span><h1>Set up two-factor authentication</h1>
  <p>Add this account to an authenticator app, then enter its current six-digit code. The secret is encrypted at rest; only its protected version is stored.</p>
  <?php if (!$keyReady): ?><div class="flash flash-error">Two-step verification is temporarily unavailable. Please contact the site administrator.</div><?php endif; ?>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <?php $otpauth = 'otpauth://totp/' . rawurlencode('AFRIX:' . $pending['email']) . '?secret=' . rawurlencode($setupSecret) . '&issuer=AFRIX&digits=6&period=30'; ?>
  <ol class="mfa-steps"><li>Open Google Authenticator or Microsoft Authenticator and choose <b>Add</b> &rarr; <b>Enter a setup key</b>.</li><li>Type the key below (spaces do not matter), choose <b>Time based</b>, and save.</li><li>Enter the 6-digit code the app shows.</li></ol>
  <div class="mfa-secret"><small>Setup key</small><code><?= e(trim(chunk_split($setupSecret, 4, ' '))) ?></code><small>Account: <?= e($pending['email']) ?> · Issuer: AFRIX</small></div>
  <p class="mfa-onphone">On this phone? <a href="<?= e($otpauth) ?>">Add to my authenticator app</a></p>
  <form method="post"><?= csrf_field() ?><div class="field"><label for="code">Authenticator code</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></div><button class="btn btn-primary btn-block" type="submit" <?= !$keyReady ? 'disabled' : '' ?>>Enable MFA</button></form>
  </section>
<?php else: ?>
  <section class="card panel auth mfa-panel"><span class="eyebrow">Protected sign-in</span><h1>Verify it’s you</h1>
  <p>Enter the six-digit code from your authenticator app or one unused recovery code.</p>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?><div class="field"><label for="code">Authenticator or recovery code</label><input id="code" name="code" type="text" inputmode="text" autocomplete="one-time-code" maxlength="20" required></div><button class="btn btn-primary btn-block" type="submit">Verify and sign in</button></form>
  </section>
<?php endif; ?>
<?php page_footer();
