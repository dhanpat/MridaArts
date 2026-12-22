<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const PAYMENT_STATUSES = ['pending' => 'Payment pending', 'paid' => 'Paid', 'refunded' => 'Refunded'];
const ORDER_STATUSES = ['new' => 'New', 'making' => 'Being made', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];
const COLOURS = [
    'pink' => '#e0287d', 'red' => '#c9202b', 'orange' => '#f07a1a', 'yellow' => '#f2b705', 'green' => '#3f9b3a',
    'blue' => '#1f4fa8', 'purple' => '#6b2fa0', 'white' => '#ffffff', 'black' => '#1c1c1c',
    'multicolour' => 'conic-gradient(#e0287d,#f07a1a,#f2b705,#3f9b3a,#1f4fa8,#6b2fa0,#e0287d)',
];
const STATES = ['Andaman and Nicobar Islands', 'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chandigarh', 'Chhattisgarh', 'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jammu and Kashmir', 'Jharkhand', 'Karnataka', 'Kerala', 'Ladakh', 'Lakshadweep', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Puducherry', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal'];

date_default_timezone_set('Asia/Kolkata');

/* ---------- configuration (kept outside the web root and outside Git) ---------- */

function config(?string $key = null): mixed
{
    static $config = null;
    if ($config === null) {
        $file = getenv('MRIDA_CONFIG') ?: dirname(realpath(ROOT)) . '/mrida-data/config.php';
        if (!is_file($file)) {
            throw new RuntimeException('Missing configuration file. See README.md.');
        }
        $config = require $file;
    }
    return $key === null ? $config : ($config[$key] ?? null);
}

/* ---------- database ---------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $pdo = new PDO($c['dsn'], $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        try {
            $pdo->query("SELECT v FROM settings WHERE k = 'installed'")->fetch() ?: install($pdo);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') { // table not found
                throw $e;
            }
            install($pdo);
        }
    }
    return $pdo;
}

/** First run: creates the tables and loads the starting catalogue. */
function install(PDO $pdo): void
{
    $pdo->query("SELECT GET_LOCK('mrida_install', 30)")->fetch();
    try {
        foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/schema.sql')))) as $sql) {
            $pdo->exec($sql);
        }
        if (!$pdo->query("SELECT v FROM settings WHERE k = 'installed'")->fetch()) {
            require __DIR__ . '/seed.php';
            seed($pdo);
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('mrida_install')")->fetch();
    }
}

function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}
function rows(string $sql, array $args = []): array { return q($sql, $args)->fetchAll(); }
function row(string $sql, array $args = []): ?array { return q($sql, $args)->fetch() ?: null; }
function val(string $sql, array $args = []): mixed { return q($sql, $args)->fetchColumn(); }

function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    q("INSERT INTO `$table` (`" . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($data));
    return (int) db()->lastInsertId();
}
function update(string $table, int $id, array $data): void
{
    $set = implode(',', array_map(fn($c) => "`$c` = ?", array_keys($data)));
    q("UPDATE `$table` SET $set WHERE id = ?", [...array_values($data), $id]);
}

function setting(string $key, ?string $value = null): string
{
    static $all = null;
    db();
    $all ??= array_column(rows('SELECT k, v FROM settings'), 'v', 'k');
    if ($value !== null) {
        q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$key, $value]);
        $all[$key] = $value;
    }
    return (string) ($all[$key] ?? '');
}

function now(): string { return date('Y-m-d H:i:s'); }

/* ---------- output ---------- */

function e(mixed $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** ₹ with Indian digit grouping: 125000 → ₹1,25,000 */
function rupees(int|string|null $n): string
{
    $n = (string) (int) $n;
    $last = substr($n, -3);
    $rest = substr($n, 0, -3);
    return '₹' . ($rest !== '' ? preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',' : '') . $last;
}

/** Plain text from the admin → paragraphs, and "- " lines → a list. */
function prose(string $text): string
{
    $html = '';
    foreach (preg_split('/\R{2,}/', trim($text)) as $block) {
        $lines = array_filter(array_map('trim', preg_split('/\R/', $block)), 'strlen');
        if (!$lines) continue;
        if (count(array_filter($lines, fn($l) => str_starts_with($l, '- '))) === count($lines)) {
            $html .= '<ul>' . implode('', array_map(fn($l) => '<li>' . e(substr($l, 2)) . '</li>', $lines)) . '</ul>';
        } elseif (count($lines) === 1 && str_starts_with(reset($lines), '# ')) {
            $html .= '<h2>' . e(substr(reset($lines), 2)) . '</h2>';
        } else {
            $html .= '<p>' . implode('<br>', array_map('e', $lines)) . '</p>';
        }
    }
    return $html;
}

function asset(string $path): string
{
    return "/assets/$path?v=" . (@filemtime(ROOT . "/assets/$path") ?: 1);
}
function img(?string $path, int $size = 600): string
{
    if (!$path) return '/assets/no-photo.svg';
    return (str_starts_with($path, 'assets/') ? "/$path" : "/media/$path") . "-$size.webp";
}
function base_url(): string { return rtrim((string) config('base_url'), '/'); }

function whatsapp(string $phone, string $text = ''): string
{
    $digits = preg_replace('/\D/', '', $phone);
    if (strlen($digits) === 10) $digits = "91$digits";
    return "https://wa.me/$digits" . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}
function shop_whatsapp(string $text = ''): string { return whatsapp(setting('whatsapp'), $text); }

function view(string $template, array $vars = [], ?string $layout = 'store/layout'): never
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require ROOT . "/views/$template.php";
    $content = ob_get_clean();
    if ($layout) {
        require ROOT . "/views/$layout.php";
    } else {
        echo $content;
    }
    exit;
}
function partial(string $template, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require ROOT . "/views/$template.php";
}
function redirect(string $to): never { header("Location: $to", true, 303); exit; }
function json(array $data): never { header('Content-Type: application/json'); echo json_encode($data); exit; }
function not_found(): never
{
    http_response_code(404);
    view('store/404', ['title' => 'Page not found']);
}

/* ---------- requests, sessions, safety ---------- */

function start_session(): void
{
    $dir = config('data_dir') . '/sessions';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $https = str_starts_with(base_url(), 'https');
    ini_set('session.gc_maxlifetime', (string) (14 * 86400));
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '200');
    ini_set('session.use_strict_mode', '1');
    session_save_path($dir);
    session_name('mrida');
    session_set_cookie_params(['lifetime' => 14 * 86400, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(20)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function check_csrf(): void
{
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('Those photos were too large to upload together. Try fewer at a time.', 'bad');
        redirect(back_path());
    }
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrf(), $_POST['csrf'])) {
        flash('That page had been open a long time, so nothing was saved. Please try again.', 'bad');
        redirect(back_path());
    }
}
function back_path(): string
{
    $p = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''));
    $path = $p['path'] ?? '/';
    if (!str_starts_with($path, '/') || str_starts_with($path, '//')) return '/';
    return $path . (isset($p['query']) ? '?' . $p['query'] : '');
}
function flash(string $msg, string $kind = 'good'): void { $_SESSION['flash'][] = [$kind, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function post(string $key, int $max = 255): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim(str_replace("\0", '', $v)), 0, $max) : '';
}
function query(string $key, int $max = 100): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}
function one_line(string $s): string { return trim(preg_replace('/\s+/u', ' ', $s)); }

/** Returns the 10-digit Indian mobile number, or null when it isn't one. */
function mobile(string $s): ?string
{
    $d = preg_replace('/\D/', '', $s);
    if (strlen($d) === 12 && str_starts_with($d, '91')) $d = substr($d, 2);
    if (strlen($d) === 11 && $d[0] === '0') $d = substr($d, 1);
    return preg_match('/^[6-9]\d{9}$/', $d) ? $d : null;
}
function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $s), '-'));
    return $s !== '' ? substr($s, 0, 90) : 'item';
}
function unique_slug(string $table, string $name, int $ignore = 0): string
{
    $base = slugify($name);
    for ($s = $base, $i = 2; val("SELECT id FROM `$table` WHERE slug = ? AND id <> ?", [$s, $ignore]); $i++) $s = "$base-$i";
    return $s;
}

/** True when this visitor has already done $kind at least $max times in $minutes. */
function too_many(string $kind, int $max, int $minutes): bool
{
    q('DELETE FROM attempts WHERE at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    return val('SELECT COUNT(*) FROM attempts WHERE kind = ? AND ip = ? AND at > ?', [$kind, client_ip(), date('Y-m-d H:i:s', time() - $minutes * 60)]) >= $max;
}
function record_attempt(string $kind): void { insert('attempts', ['kind' => $kind, 'ip' => client_ip(), 'at' => now()]); }
function client_ip(): string { return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

/* ---------- photos ---------- */

/** Re-encodes an uploaded photo to two WebP sizes; returns its stored name. */
function store_photo(string $tmp): string
{
    $info = @getimagesize($tmp);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        throw new RuntimeException('Photos need to be JPG, PNG or WebP files.');
    }
    if ($info[0] * $info[1] > 60_000_000) {
        throw new RuntimeException('That photo is too large. Please use one under 60 megapixels.');
    }
    ini_set('memory_limit', '768M');
    $src = imagecreatefromstring(file_get_contents($tmp));
    if (!$src) throw new RuntimeException('That photo could not be read.');
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $turn = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($tmp)['Orientation'] ?? 0] ?? 0;
        if ($turn) $src = imagerotate($src, $turn, 0);
    }
    $dir = config('data_dir') . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(8));
    [$w, $h] = [imagesx($src), imagesy($src)];
    foreach ([1200 => 80, 600 => 76] as $size => $quality) {
        $k = min(1, $size / $w);
        $out = imagecreatetruecolor(max(1, (int) round($w * $k)), max(1, (int) round($h * $k)));
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $src, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
        if (!imagewebp($out, "$dir/$name-$size.webp", $quality)) throw new RuntimeException('The photo could not be saved.');
    }
    return $name;
}
function delete_photo(string $path): void
{
    if (preg_match('/^[a-f0-9]{16}$/', $path)) {
        foreach ([1200, 600] as $s) @unlink(config('data_dir') . "/uploads/$path-$s.webp");
    }
}
function serve_photo(string $file): never
{
    $path = config('data_dir') . "/uploads/$file";
    if (!preg_match('/^[a-f0-9]{16}-(1200|600)\.webp$/', $file) || !is_file($path)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: image/webp');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: public, max-age=31536000, immutable');
    readfile($path);
    exit;
}

/* ---------- catalogue ---------- */

/** Product cards: each product with its first two photos and number of options. */
function products(string $where = '1', array $args = [], string $order = 'p.sort, p.id DESC', int $limit = 200): array
{
    return rows("SELECT p.*, c.name AS category, c.slug AS category_slug,
        (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY i.sort, i.id LIMIT 1) AS image,
        (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY i.sort, i.id LIMIT 1 OFFSET 1) AS image2,
        (SELECT COUNT(*) FROM variants v WHERE v.product_id = p.id AND v.available = 1) AS options,
        (SELECT MIN(COALESCE(v.price, p.price)) FROM variants v WHERE v.product_id = p.id AND v.available = 1) AS from_price,
        (SELECT MAX(COALESCE(v.price, p.price)) FROM variants v WHERE v.product_id = p.id AND v.available = 1) AS to_price
        FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $where ORDER BY $order LIMIT $limit", $args);
}
function sold_out(array $p): bool { return $p['stock'] !== null && (int) $p['stock'] < 1; }

/** The bag with live names, prices and stock. Lines that can't be bought any more are dropped. */
function bag(): array
{
    $lines = [];
    $total = $count = 0;
    foreach ($_SESSION['bag'] ?? [] as $key => $l) {
        $p = row("SELECT * FROM products WHERE id = ? AND status = 'live'", [$l['product']]);
        $v = $l['variant'] ? row('SELECT v.*, i.path FROM variants v LEFT JOIN product_images i ON i.id = v.image_id WHERE v.id = ? AND v.product_id = ? AND v.available = 1', [$l['variant'], $l['product']]) : null;
        if (!$p || sold_out($p) || ($l['variant'] && !$v)) {
            unset($_SESSION['bag'][$key]);
            flash(($p['name'] ?? 'An item') . ' is no longer available, so we took it out of your bag.', 'bad');
            continue;
        }
        $price = (int) ($v['price'] ?? $p['price']);
        $qty = $l['qty'];
        $lines[$key] = ['key' => $key, 'product_id' => (int) $p['id'], 'slug' => $p['slug'], 'name' => $p['name'], 'variant' => $v['name'] ?? '', 'note' => $l['note'],
            'image' => $v['path'] ?? val('SELECT path FROM product_images WHERE product_id = ? ORDER BY sort, id LIMIT 1', [$p['id']]) ?: null,
            'price' => $price, 'qty' => $qty, 'stock' => $p['stock']];
        $total += $price * $qty;
        $count += $qty;
    }
    return ['lines' => $lines, 'subtotal' => $total, 'count' => $count];
}
function bag_count(): int { return array_sum(array_column($_SESSION['bag'] ?? [], 'qty')); }

/** Rupees, or null when postage is agreed on WhatsApp. */
function shipping_for(int $subtotal): ?int
{
    $fee = setting('shipping_fee');
    if ($fee === '') return null;
    $free = setting('free_shipping_over');
    return $free !== '' && $subtotal >= (int) $free ? 0 : (int) $fee;
}

/* ---------- orders ---------- */

function order_items(int $id): array { return rows('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$id]); }

/** The message the customer sends to the shop. */
function order_message(array $o): string
{
    $t = "Hi Mrida Arts! I've placed order *{$o['number']}* on your website.\n\n";
    foreach (order_items((int) $o['id']) as $i) {
        $t .= "• {$i['name']}" . ($i['variant'] !== '' ? " – {$i['variant']}" : '') . " × {$i['qty']} = " . rupees($i['price'] * $i['qty']) . "\n";
        if ($i['note'] !== '') $t .= "   Note: {$i['note']}\n";
    }
    $t .= "\nItems: " . rupees($o['subtotal']);
    $t .= "\nShipping: " . ($o['shipping'] === null ? 'please confirm' : ((int) $o['shipping'] ? rupees($o['shipping']) : 'Free'));
    $t .= "\n*Total: " . rupees($o['total']) . ($o['shipping'] === null ? ' + shipping' : '') . "*\n";
    $t .= "\nDeliver to:\n{$o['name']}\n{$o['address']}\n{$o['city']}, {$o['state']} – {$o['pincode']}\nPhone: {$o['phone']}\n";
    if ($o['note'] !== '') $t .= "Order note: {$o['note']}\n";
    return $t . "\nPlease share the payment QR code.\n" . base_url() . "/order/{$o['token']}";
}

/** Puts tracked stock back when an order is cancelled, and takes it again if it is reopened. */
function sync_stock(array $order, string $newStatus): void
{
    $hold = $newStatus !== 'cancelled';
    if ($hold === (bool) $order['stock_held']) return;
    foreach (order_items((int) $order['id']) as $i) {
        if ($i['product_id']) {
            q('UPDATE products SET stock = GREATEST(0, stock ' . ($hold ? '-' : '+') . ' ?) WHERE id = ? AND stock IS NOT NULL', [$i['qty'], $i['product_id']]);
        }
    }
    update('orders', (int) $order['id'], ['stock_held' => (int) $hold]);
}
