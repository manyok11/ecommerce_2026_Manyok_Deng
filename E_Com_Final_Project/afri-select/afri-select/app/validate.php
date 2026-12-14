<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: app/validate.php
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
// Input validation rules used by both HTML form attributes (field_attrs) and server-side checks.
const FIELD_RULES = [
    'person_name' => ['min' => 2, 'max' => 120, 'pattern' => "[\\p{L}\\p{M}][\\p{L}\\p{M}' .\\-]{1,119}",
        'title' => 'Use letters only: spaces, hyphens (-), apostrophes (\') and full stops are allowed. Example: Mary Deng'],
    'city'        => ['min' => 2, 'max' => 100, 'pattern' => "[\\p{L}\\p{M}][\\p{L}\\p{M}' .\\-]{1,99}",
        'title' => 'Use letters only, for example Juba'],
    'address'     => ['min' => 5, 'max' => 190, 'pattern' => "[\\p{L}\\p{M}0-9 ,.'#\\/\\-]{5,190}",
        'title' => 'Street, building or landmark: letters, numbers, spaces and , . - / # only. Example: Plot 12, Hai Cinema'],
    'label'       => ['min' => 2, 'max' => 40, 'pattern' => "[\\p{L}\\p{M}0-9 '\\-]{2,40}",
        'title' => 'A short name such as Home or Office'],
    'phone'       => ['min' => 7, 'max' => 20, 'pattern' => "\\+?[0-9 \\(\\)\\-]{7,20}",
        'title' => 'Digits only, optionally starting with +. Example: +211 925 706 610'],
    'email'       => ['min' => 6, 'max' => 190, 'pattern' => null,
        'title' => 'An email address such as name@example.com'],
    'order_ref'   => ['min' => 17, 'max' => 30, 'pattern' => "[Aa][Ff][Rr]-[0-9]{6}-[A-Za-z0-9]{6,20}",
        'title' => 'Your order reference, for example AFR-261203-ABC123'],
    'discount'    => ['min' => 3, 'max' => 30, 'pattern' => "[A-Za-z0-9_\\-]{3,30}",
        'title' => '3 to 30 letters, numbers, - or _ (no spaces)'],
    'sku'         => ['min' => 2, 'max' => 60, 'pattern' => "[A-Za-z0-9_.\\/\\-]{2,60}",
        'title' => 'Letters, numbers, - _ . / only (no spaces)'],
    'title'       => ['min' => 3, 'max' => 100, 'pattern' => null, 'title' => 'A short title of 3 to 100 characters'],
    'message'     => ['min' => 10, 'max' => 3000, 'pattern' => null, 'title' => 'At least 10 characters'],
];

// Outputs HTML attributes for a form field (pattern, minlength, maxlength, title, required).
function field_attrs($kind, $required = true, $extra = []) {
    $r = FIELD_RULES[$kind];
    $a = ['minlength' => $r['min'], 'maxlength' => $r['max'], 'title' => $r['title']] + $extra;
    if ($r['pattern']) $a['pattern'] = $r['pattern'];
    $out = $required ? ' required' : '';
    foreach ($a as $k => $v) $out .= ' ' . $k . '="' . e((string)$v) . '"';
    return $out . ' data-rule="' . e($kind) . '"';
}

// Trims and collapses whitespace for single-line fields.
function clean_line($s, $max = 190) {
    return mb_substr(trim((string)preg_replace('/\s+/u', ' ', clean_text($s, $max * 2))), 0, $max, 'UTF-8');
}

// Checks length and pattern for a named field rule.
function field_ok($kind, $value) {
    $r = FIELD_RULES[$kind];
    if (!is_string($value)) return false;
    $len = mb_strlen($value, 'UTF-8');
    if ($len < $r['min'] || $len > $r['max']) return false;
    if ($r['pattern'] && !preg_match('~^(?:' . $r['pattern'] . ')$~u', $value)) return false;
    return true;
}
function valid_person_name($s) { return field_ok('person_name', $s) && preg_match_all('/\p{L}/u', $s) >= 2; }
function valid_city($s) { return field_ok('city', $s); }
function valid_address($s) { return field_ok('address', $s) && preg_match('/\p{L}/u', $s); }
function valid_email_address($s) {
    return is_string($s) && mb_strlen($s) <= 190 && filter_var($s, FILTER_VALIDATE_EMAIL) !== false
        && preg_match('/@[^@]+\.[a-z]{2,}$/i', $s);   // require a real domain ending, e.g. ".com"
}
// Free text (messages, reviews): checks length and that there are real words in it.
function valid_free_text($s, $min, $max) {
    $len = mb_strlen((string)$s, 'UTF-8');
    return $len >= $min && $len <= $max && preg_match_all('/[\p{L}\p{N}]/u', (string)$s) >= min($min, 3);
}
