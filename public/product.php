<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/product.php  (page: Product page)
 * AI contribution: 25% generated or assisted by AI  |  75% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - The image gallery thumbnail switcher and the specs table layout were drafted with AI.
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
 *   - I decided to show warranty, installation availability and compatible accessories — these came from
 *     talking to the business owner.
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
$slug = clean_text($_GET['s'] ?? '', 220);
$p = db_one("SELECT p.*, b.name brand_name, c.name cat_name FROM products p LEFT JOIN brands b ON b.id=p.brand_id LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.status='active'", [$slug]);
if (!$p) { http_response_code(404); page_header('Not found'); echo '<div class="card panel"><h1>Product not found</h1><a class="btn btn-primary" href="' . e(url('shop.php')) . '">Back to shop</a></div>'; page_footer(); exit; }

// Submit a review (registered customers with a completed order for this product only)
if (is_post() && ($_POST['action'] ?? '') === 'review') {
    csrf_verify();
    $u = current_user();
    $back = 'product.php?s=' . rawurlencode($p['slug']) . '#reviews';
    if (!$u) { flash('info', 'Please sign in to review a product you bought.'); redirect('login.php?next=' . rawurlencode('product.php?s=' . $p['slug'])); }
    $rating = (int)($_POST['rating'] ?? 0); $title = clean_line($_POST['title'] ?? '', 100); $body = clean_text($_POST['body'] ?? '', 1000);
    if (!review_eligible($u['id'], $p['id'])) flash('error', 'Only customers with a completed order for this product can review it.');
    elseif ($rating < 1 || $rating > 5 || !valid_free_text($title, 3, 100) || !valid_free_text($body, 10, 1000)) flash('error', 'Choose a rating, add a title and write at least 10 characters.');
    else {
        try {
            $status = cfg('reviews_require_approval', true) ? 'pending' : 'published';
            db_exec('INSERT INTO reviews (product_id,user_id,rating,title,body,status) VALUES (?,?,?,?,?,?)', [$p['id'], $u['id'], $rating, $title, $body, $status]);
            flash('success', $status === 'pending' ? 'Thank you! Your review will appear after approval.' : 'Thank you! Your review is now live.');
        } catch (PDOException $ex) { flash('error', 'You have already reviewed this product.'); }
    }
    redirect($back);
}

$specs = db_all('SELECT spec_key,spec_value FROM product_specs WHERE product_id=? ORDER BY sort_order,id', [$p['id']]);
$acc = db_all("SELECT a.*, b.name brand_name FROM product_compat pc JOIN products a ON a.id=pc.accessory_id LEFT JOIN brands b ON b.id=a.brand_id WHERE pc.product_id=? AND a.status='active'", [$p['id']]);
$fits = db_all("SELECT a.name, a.slug FROM product_compat pc JOIN products a ON a.id=pc.product_id WHERE pc.accessory_id=? AND a.status='active'", [$p['id']]);
$related = db_all("SELECT p2.*, b.name brand_name FROM products p2 LEFT JOIN brands b ON b.id=p2.brand_id WHERE p2.status='active' AND p2.category_id<=>? AND p2.id<>? ORDER BY p2.id DESC LIMIT 4", [$p['category_id'], $p['id']]);
$gallery = product_gallery($p['id'], $p['image']);
$reviews = db_all("SELECT r.*, u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? AND r.status='published' ORDER BY r.id DESC LIMIT 50", [$p['id']]);
$rt = all_ratings()[(int)$p['id']] ?? null;
$me = current_user(); $canReview = false; $myReview = null;
if ($me) { $myReview = db_one('SELECT status FROM reviews WHERE product_id=? AND user_id=?', [$p['id'], $me['id']]); $canReview = !$myReview && review_eligible($me['id'], $p['id']); }
$mainSrc = $gallery ? product_img($gallery[0]) : asset('img/placeholder.svg');
$ogDesc = $p['short_desc'] ? $p['short_desc'] . ' — ' . cfg('business_name') . ', Juba.' : '';
$ogImg = $gallery ? abs_url('image.php?name=' . rawurlencode($gallery[0])) : '';
page_header($p['name'], 'shop', $ogDesc, $ogImg); ?>
<p class="hint"><a href="<?= e(url('shop.php')) ?>">Shop</a><?php if ($p['cat_name']): ?> / <a href="<?= e(url('shop.php?cat=' . (int)$p['category_id'])) ?>"><?= e($p['cat_name']) ?></a><?php endif; ?></p>
<div class="detail">
  <div class="gallery">
    <div class="big"><img id="mainImage" src="<?= e($mainSrc) ?>" alt="<?= e($p['name']) ?>" width="800" height="600"></div>
    <?php if (count($gallery) > 1): ?><div class="thumbs"><?php foreach ($gallery as $i => $g): ?><button type="button" class="<?= $i === 0 ? 'on' : '' ?>" data-src="<?= e(product_img($g)) ?>" data-alt="<?= e($p['name'] . ' - image ' . ($i + 1)) ?>" aria-label="Show image <?= $i + 1 ?>"><img src="<?= e(product_img($g)) ?>" alt="" width="72" height="56"></button><?php endforeach; ?></div><?php endif; ?>
  </div>
  <div>
    <?php if ($p['brand_name']): ?><span class="eyebrow"><?= e($p['brand_name']) ?></span><?php endif; ?>
    <h1><?= e($p['name']) ?></h1>
    <?php if ($rt): ?><p><a href="#reviews" style="text-decoration:none"><?= stars_html($rt['avg'], $rt['n']) ?></a></p><?php endif; ?>
    <p><?= e($p['short_desc']) ?></p>
    <p><strong class="price" style="font-size:1.8rem"><?= e(money($p['price_cents'])) ?></strong> <?= $p['stock'] < 1 ? badge('Out of stock', 'bad') : ($p['stock'] <= 5 ? badge('Only ' . (int)$p['stock'] . ' left', 'warn') : badge('In stock', 'ok')) ?></p>
    <?php if ($p['stock'] > 0): ?>
    <form method="post" action="<?= e(url('cart.php')) ?>" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
      <input type="hidden" name="back" value="<?= e('product.php?s=' . $p['slug']) ?>">
      <div><label for="qty">Quantity</label><input class="qty" id="qty" type="number" name="qty" min="1" max="<?= (int)min(20, $p['stock']) ?>" value="1"></div>
      <button class="btn btn-primary" type="submit" style="margin-top:1.4rem"><?= icon('cart') ?> Add to cart</button></form>
    <?php endif; ?>
    <form method="post" action="<?= e(url('compare.php')) ?>" style="margin-top:.6rem"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= icon('compare') ?> Add to compare</button></form>
    <div style="margin-top:1rem">
      <div class="infobox"><?= icon('shield') ?><div><b>Warranty:</b> <?= $p['warranty_months'] > 0 ? (int)$p['warranty_months'] . ' months' : 'No warranty listed for this item' ?></div></div>
      <div class="infobox"><?= icon('truck') ?><div><b>Delivery or collection:</b> choose at checkout. Delivery <?= (int)cfg('delivery_fee_cents') > 0 ? 'costs ' . e(money(cfg('delivery_fee_cents'))) . ((int)cfg('free_delivery_over_cents') > 0 ? ' (free over ' . e(money(cfg('free_delivery_over_cents'))) . ')' : '') : 'is free' ?>. Collection: <?= e(cfg('collection_address')) ?>.</div></div>
      <?php if ($p['installation_available']): ?><div class="infobox"><?= icon('check') ?><div><b>Installation available.</b> Ask the store to confirm any installation charge for your order.</div></div><?php endif; ?>
    </div>
  </div>
</div>
<div class="grid g2 section">
  <section class="card panel"><h2>Description</h2><p><?= nl2br(e($p['description'] ?: 'No description provided.')) ?></p></section>
  <section class="card panel"><h2>Specifications</h2><?php if ($specs): ?><table class="specs"><?php foreach ($specs as $s): ?><tr><th><?= e($s['spec_key']) ?></th><td><?= e($s['spec_value']) ?></td></tr><?php endforeach; ?></table><?php else: ?><p>No specifications listed.</p><?php endif; ?></section>
</div>
<?php if ($acc): ?><section class="section"><div class="card panel verified"><span class="eyebrow">Verified by <?= e(cfg('business_name')) ?></span><h2>Compatible accessories</h2>
  <p class="hint">These accessories were checked and approved by the store for this product.</p>
  <div class="products"><?php foreach ($acc as $a) product_card($a); ?></div></div></section><?php endif; ?>
<?php if ($fits): ?><section class="section"><div class="card panel verified"><h2>Works with</h2><p><?php foreach ($fits as $f): ?><a class="chip" href="<?= e(url('product.php?s=' . rawurlencode($f['slug']))) ?>"><?= e($f['name']) ?></a> <?php endforeach; ?></p></div></section><?php endif; ?>
<section class="section" id="reviews"><div class="card panel">
  <div class="row between"><h2>Customer reviews</h2><?php if ($rt): ?><div><b><?= e($rt['avg']) ?></b> <?= stars_html($rt['avg'], $rt['n']) ?></div><?php endif; ?></div>
  <?php if (!$reviews): ?><p>No reviews yet.</p><?php endif; ?>
  <?php foreach ($reviews as $r): ?><div class="review"><?= stars_html($r['rating']) ?> <?= badge('Verified purchase', 'ok') ?><h4><?= e($r['title']) ?></h4><p style="margin:.2rem 0"><?= nl2br(e($r['body'])) ?></p>
    <small class="hint"><?= e(explode(' ', $r['name'])[0]) ?> &middot; <?= e(substr($r['created_at'], 0, 10)) ?></small>
    <?php if ($r['staff_reply']): ?><div class="reply"><b><?= e(cfg('business_name')) ?> replied:</b> <?= e($r['staff_reply']) ?></div><?php endif; ?></div><?php endforeach; ?>
  <hr style="border:0;border-top:1px solid var(--border);margin:1rem 0">
  <?php if ($myReview): ?><p class="hint">Your review is <?= e($myReview['status']) ?>.</p>
  <?php elseif ($canReview): ?>
    <h3>Write a review</h3>
    <form method="post" data-validate><?= csrf_field() ?><input type="hidden" name="action" value="review">
      <div class="field"><label id="rl">Your rating</label><div class="rating-input" role="radiogroup" aria-labelledby="rl">
        <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" required><label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">&#9733;</label><?php endfor; ?></div></div>
      <div class="field"><label for="rt">Title</label><input id="rt" name="title" type="text" minlength="3" maxlength="100" required placeholder="e.g. Great picture quality"></div>
      <div class="field"><label for="rb">Your review</label><textarea id="rb" name="body" minlength="10" maxlength="1000" required placeholder="What did you like or dislike? At least 10 characters."></textarea></div>
      <button class="btn btn-primary" type="submit" data-loading="Submitting...">Submit review</button>
    </form>
  <?php elseif ($me): ?><p class="hint">Reviews are open to customers who have a completed order for this product.</p>
  <?php else: ?><p class="hint"><a href="<?= e(url('login.php?next=' . rawurlencode('product.php?s=' . $p['slug']))) ?>">Sign in</a> to review a product you bought.</p><?php endif; ?>
</div></section>
<?php if ($related): ?><section class="section"><h2>You may also like</h2><div class="products"><?php foreach ($related as $r) product_card($r); ?></div></section><?php endif; ?>
<?php page_footer();
