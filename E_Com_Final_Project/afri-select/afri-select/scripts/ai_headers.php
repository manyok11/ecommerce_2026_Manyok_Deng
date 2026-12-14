<?php
/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: scripts/ai_headers.php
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
/*
 * Writes the AI declaration (CS442 Task 1.4) at the top of every source file.
 * The wording and percentages come from app/ai_declaration.php. After editing that file, run:
 *     php scripts/ai_headers.php
 * Running it again replaces the old header, so it is safe to run as often as needed.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
define('APP_ROOT', $root);
require $root . '/app/ai_declaration.php';

const START = 'AI DECLARATION (CS442 Task 1.4)';
const END   = 'END AI DECLARATION';

function wrap_lines($text, $prefix, $width = 104) {
    $out = [];
    $next = str_repeat(' ', strlen($prefix));   // continuation lines line up under the text, without another bullet
    foreach (explode("\n", wordwrap($text, $width - strlen($prefix), "\n", true)) as $i => $l) $out[] = rtrim(($i ? $next : $prefix) . $l);
    return $out;
}

function declaration_lines($rel) {
    // Pages get their page-specific details; other files get the overall declaration.
    $page = null;
    if (preg_match('~^public/(admin/)?([A-Za-z0-9_\-]+\.php)$~', $rel, $m)) {
        $_SERVER['SCRIPT_NAME'] = '/' . $m[1] . $m[2];
        $page = ai_decl_pages()[$m[1] . $m[2]] ?? null;
    } else {
        $_SERVER['SCRIPT_NAME'] = '/none.php';
    }
    $d = ai_decl_for_current_page();
    $L = [START, 'File: ' . $rel . ($page ? '  (page: ' . $page['title'] . ')' : ''),
          'AI contribution: ' . $d['ai'] . '% generated or assisted by AI  |  ' . $d['mine'] . '% completed independently by me',
          'Tool: ' . AI_DECL_TOOL, '', 'AI-assisted parts:'];
    foreach ($d['ai_parts'] as $p) $L = array_merge($L, wrap_lines($p, '  - '));
    $L = array_merge($L, wrap_lines('Why AI was used: ' . $d['ai_why'], ''), wrap_lines('Implications: ' . $d['ai_implications'], ''), ['', 'My own contribution:']);
    foreach ($d['mine_parts'] as $p) $L = array_merge($L, wrap_lines($p, '  - '));
    $L = array_merge($L, wrap_lines('Why I did these myself: ' . $d['mine_why'], ''), [END]);
    return array_map(fn($l) => str_replace(['*/', '?>'], ['* /', '? >'], $l), $L);   // never break out of the comment
}

function header_block($rel) {
    $lines = declaration_lines($rel);
    $ext = pathinfo($rel, PATHINFO_EXTENSION);
    if ($ext === 'sql') return implode("\n", array_map(fn($l) => rtrim('-- ' . $l), $lines)) . "\n";
    if ($ext === 'sh' || $ext === 'py') return implode("\n", array_map(fn($l) => rtrim('# ' . $l), $lines)) . "\n";
    return "/*\n" . implode("\n", array_map(fn($l) => rtrim(' * ' . $l), $lines)) . "\n */\n";
}

function strip_old($s) {
    // New-style block written by this script.
    $s = preg_replace('~^(?:/\*\n(?: \*[^\n]*\n)*? \* ' . preg_quote(START, '~') . '.*?' . preg_quote(END, '~') . '\n \*/\n|(?:(?:--|#) ' . preg_quote(START, '~') . '\n)(?:(?:--|#)[^\n]*\n)*?(?:--|#) ' . preg_quote(END, '~') . '\n)~ms', '', $s, 1);
    // Earlier one-line headers.
    $s = preg_replace('~^(?://|--|#) AI use \(CS442 Task 1\.4\)[^\n]*\n~m', '', $s, 1);
    $s = preg_replace('~^/\* AI use \(CS442 Task 1\.4\)[^\n]*\*/\n~m', '', $s, 1);
    $s = preg_replace('~^<\?php /\* AI use \(CS442 Task 1\.4\).*?\*/ \?>\n~', '', $s, 1);
    return $s;
}

$files = [];
foreach (['app', 'public', 'scripts', 'tests', 'sql'] as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = substr($f->getPathname(), strlen($root) + 1);
        if (!preg_match('~\.(php|js|css|sql|sh|py)$~', $rel) || $rel === 'app/config.php') continue;
        $files[] = $rel;
    }
}
sort($files);
$n = 0;
foreach ($files as $rel) {
    $path = $root . '/' . $rel;
    $s = strip_old(file_get_contents($path));
    $block = header_block($rel);
    $ext = pathinfo($rel, PATHINFO_EXTENSION);
    if ($ext === 'php') {
        if (strncmp($s, '<?php', 5) === 0) { $i = strpos($s, "\n") + 1; $s = substr($s, 0, $i) . $block . substr($s, $i); }
        else $s = "<?php\n" . $block . "?>\n" . $s;
    } elseif (($ext === 'sh' || $ext === 'py') && strncmp($s, '#!', 2) === 0) {
        $i = strpos($s, "\n") + 1; $s = substr($s, 0, $i) . $block . substr($s, $i);
    } else {
        $s = $block . $s;
    }
    file_put_contents($path, $s);
    $n++;
}
echo "AI declaration written to $n files (" . AI_DECL_AI_PERCENT . "% AI / " . (100 - AI_DECL_AI_PERCENT) . "% independent).\n";
