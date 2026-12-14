<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/admin/notifications.php  (page: Notifications)
 * AI contribution: 18% generated or assisted by AI  |  82% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Notification log table drafted with AI.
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
 *   - I chose to log every email and SMS attempt so the business can check if a receipt was sent.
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
require __DIR__ . '/../../app/bootstrap.php';
require_role(['admin']);

$rows = db_all('SELECT n.*, o.order_ref FROM notifications n LEFT JOIN orders o ON o.id=n.order_id ORDER BY n.id DESC LIMIT 200');
admin_header('Notifications', 'notes'); ?>
<p class="hint">Email and SMS sent by the system. Status <b>logged</b> means the driver is set to "log" (nothing was actually sent). Change drivers in <code>app/config.php</code>.</p>
<div class="table-wrap card"><table class="table"><thead><tr><th>When</th><th>Channel</th><th>To</th><th>Subject</th><th>Order</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $n): ?><tr><td><?= e(substr($n['created_at'], 0, 16)) ?></td><td><?= e($n['channel']) ?></td><td><?= e($n['recipient']) ?></td><td><?= e($n['subject']) ?></td><td><?= e($n['order_ref']) ?></td><td><?= badge($n['status'], $n['status'] === 'sent' ? 'ok' : ($n['status'] === 'failed' ? 'bad' : 'neutral')) ?><?= $n['error'] ? '<br><small class="hint">' . e($n['error']) . '</small>' : '' ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6">Nothing yet.</td></tr><?php endif; ?></tbody></table></div>
<?php admin_footer();
