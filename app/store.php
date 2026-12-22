<?php
declare(strict_types=1);

function store_route(string $path): never
{
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    $parts = explode('/', trim($path, '/'));
    match (true) {
        $path === '/' => home_page(),
        $path === '/shop' => shop_page(null),
        $parts[0] === 'shop' && count($parts) === 2 => shop_page($parts[1]),
        $parts[0] === 'product' && count($parts) === 2 => product_page($parts[1]),
        $path === '/bag' => $post ? bag_action() : view('store/bag', ['title' => 'Your bag', 'bag' => bag()]),
        $path === '/checkout' => $post ? place_order() : checkout_page(),
        $parts[0] === 'order' && count($parts) === 2 => order_page($parts[1]),
        $path === '/track' => track_page($post),
        $parts[0] === 'page' && count($parts) === 2 => info_page($parts[1]),
        $path === '/sitemap.xml' => sitemap(),
        default => not_found(),
    };
}

function categories(): array
{
    return rows("SELECT c.*, COUNT(p.id) AS n,
        (SELECT i.path FROM products p2 JOIN product_images i ON i.product_id = p2.id WHERE p2.category_id = c.id AND p2.status = 'live' ORDER BY p2.sort, p2.id DESC, i.sort, i.id LIMIT 1) AS image
        FROM categories c JOIN products p ON p.category_id = c.id AND p.status = 'live' GROUP BY c.id ORDER BY c.sort, c.id");
}

function home_page(): never
{
    view('store/home', [
        'title' => 'Mrida Arts | Handmade boho hair accessories, parandi and braid clips',
        'featured' => products("p.status = 'live' AND p.featured = 1", [], 'p.sort, p.id DESC', 8),
        'categories' => categories(),
        'canonical' => '/',
    ]);
}

function shop_page(?string $slug): never
{
    $category = $slug === null ? null : row('SELECT * FROM categories WHERE slug = ?', [$slug]);
    if ($slug !== null && !$category) not_found();

    $where = "p.status = 'live'";
    $args = [];
    if ($category) {
        $where .= ' AND p.category_id = ?';
        $args[] = $category['id'];
    }
    $colour = query('colour');
    if (isset(COLOURS[$colour])) {
        $where .= ' AND FIND_IN_SET(?, p.colours)';
        $args[] = $colour;
    } else {
        $colour = '';
    }
    $search = query('q', 60);
    foreach (preg_split('/\s+/', $search, 6, PREG_SPLIT_NO_EMPTY) as $word) {
        $where .= " AND CONCAT_WS(' ', p.name, p.short, p.description, p.colours, c.name) LIKE ?";
        $args[] = '%' . addcslashes($word, '%_\\') . '%';
    }
    $sorts = ['' => 'p.featured DESC, p.sort, p.id DESC', 'new' => 'p.id DESC', 'low' => 'p.price, p.sort', 'high' => 'p.price DESC, p.sort'];
    $sort = isset($sorts[query('sort')]) ? query('sort') : '';
    $heading = $category['name'] ?? ($search !== '' ? "Results for “{$search}”" : 'All handmade pieces');
    view('store/shop', [
        'title' => ($category['name'] ?? 'Shop all') . ' | Mrida Arts',
        'description' => $category['blurb'] ?? null,
        'heading' => $heading,
        'category' => $category,
        'categories' => categories(),
        'products' => products($where, $args, $sorts[$sort]),
        'colour' => $colour, 'search' => $search, 'sort' => $sort,
        'canonical' => $category ? "/shop/{$category['slug']}" : '/shop',
    ]);
}

function product_page(string $slug): never
{
    $p = row('SELECT p.*, c.name AS category, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.slug = ?', [$slug]);
    if (!$p || ($p['status'] !== 'live' && empty($_SESSION['admin']))) not_found();
    $images = rows('SELECT id, path FROM product_images WHERE product_id = ? ORDER BY sort, id', [$p['id']]);
    view('store/product', [
        'title' => "{$p['name']} | Mrida Arts",
        'description' => $p['short'],
        'p' => $p,
        'images' => $images,
        'variants' => rows('SELECT * FROM variants WHERE product_id = ? AND available = 1 ORDER BY sort, id', [$p['id']]),
        'related' => products("p.status = 'live' AND p.id <> ?", [$p['id']], 'p.category_id = ' . (int) $p['category_id'] . ' DESC, p.featured DESC, p.sort', 4),
        'canonical' => "/product/{$p['slug']}",
        'og_image' => $images ? img($images[0]['path'], 1200) : null,
    ]);
}

function bag_action(): never
{
    $do = post('do');
    $_SESSION['bag'] ??= [];
    if ($do === 'add') {
        $p = row("SELECT * FROM products WHERE id = ? AND status = 'live'", [(int) post('product')]);
        if (!$p || sold_out($p)) {
            $error = 'Sorry, this piece has just sold out.';
        } else {
            $hasOptions = (bool) val('SELECT COUNT(*) FROM variants WHERE product_id = ? AND available = 1', [$p['id']]);
            $variant = $hasOptions ? (int) val('SELECT id FROM variants WHERE id = ? AND product_id = ? AND available = 1', [(int) post('variant'), $p['id']]) : 0;
            if ($hasOptions && !$variant) {
                $error = 'Please choose a ' . mb_strtolower($p['option_label']) . ' first.';
            } elseif (count($_SESSION['bag']) >= 40) {
                $error = 'Your bag is full. For larger orders, message us on WhatsApp.';
            } else {
                $note = one_line(post('note', 300));
                $key = substr(md5("{$p['id']}|$variant|$note"), 0, 12);
                $qty = min(max(1, (int) post('qty') ?: 1) + ($_SESSION['bag'][$key]['qty'] ?? 0), max_qty($p));
                $_SESSION['bag'][$key] = ['product' => (int) $p['id'], 'variant' => $variant, 'qty' => $qty, 'note' => $note];
            }
        }
        if (isset($_SERVER['HTTP_X_FETCH'])) {
            json(isset($error) ? ['error' => $error] : ['count' => bag_count(), 'message' => "{$p['name']} is in your bag"]);
        }
        if (isset($error)) {
            flash($error, 'bad');
            redirect(back_path());
        }
        redirect(post('then') === 'checkout' ? '/checkout' : '/bag');
    }
    $key = post('key');
    if (isset($_SESSION['bag'][$key])) {
        $qty = $do === 'remove' ? 0 : (int) post('qty');
        if ($qty < 1) {
            unset($_SESSION['bag'][$key]);
        } else {
            $p = row('SELECT stock FROM products WHERE id = ?', [$_SESSION['bag'][$key]['product']]);
            $_SESSION['bag'][$key]['qty'] = min($qty, $p ? max_qty($p) : 1);
        }
    }
    redirect('/bag');
}
function max_qty(array $p): int { return $p['stock'] === null ? 20 : max(1, min(20, (int) $p['stock'])); }

function checkout_page(array $old = [], array $errors = []): never
{
    $bag = bag();
    if (!$bag['lines']) redirect('/bag');
    if ($errors) http_response_code(422);
    view('store/checkout', ['title' => 'Checkout', 'bag' => $bag, 'old' => $old, 'errors' => $errors, 'shipping' => shipping_for($bag['subtotal'])]);
}

function place_order(): never
{
    $in = [];
    foreach (['name' => 100, 'phone' => 20, 'email' => 150, 'city' => 100, 'state' => 60, 'pincode' => 10] as $k => $max) $in[$k] = one_line(post($k, $max));
    $in['address'] = post('address', 500);
    $in['note'] = post('note', 500);

    $errors = [];
    if (mb_strlen($in['name']) < 2) $errors['name'] = 'Enter your full name.';
    $phone = mobile($in['phone']);
    if (!$phone) $errors['phone'] = 'Enter a 10-digit Indian mobile number.';
    if ($in['email'] !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Check this email address, or leave it empty.';
    if (mb_strlen($in['address']) < 8) $errors['address'] = 'Enter your house number, street and area.';
    if ($in['city'] === '') $errors['city'] = 'Enter your city or town.';
    if (!in_array($in['state'], STATES, true)) $errors['state'] = 'Choose your state.';
    $pin = preg_replace('/\D/', '', $in['pincode']);
    if (!preg_match('/^[1-9]\d{5}$/', $pin)) $errors['pincode'] = 'Enter a 6-digit PIN code.';
    if (post('website') !== '') redirect('/'); // hidden field that only bots fill in
    if ($errors) checkout_page($in, $errors);
    if (too_many('order', 30, 60)) {
        flash('Too many orders came from this connection. Please send your order on WhatsApp instead.', 'bad');
        checkout_page($in, []);
    }

    $before = $_SESSION['bag'] ?? [];
    $bag = bag();
    if (!$bag['lines'] || $before != ($_SESSION['bag'] ?? [])) redirect('/bag'); // something sold out: let them look first

    $shipping = shipping_for($bag['subtotal']);
    $token = bin2hex(random_bytes(16));
    db()->beginTransaction();
    try {
        $needed = [];
        foreach ($bag['lines'] as $l) $needed[$l['product_id']] = ($needed[$l['product_id']] ?? 0) + $l['qty'];
        ksort($needed);
        foreach ($needed as $id => $qty) {
            $left = val('SELECT stock FROM products WHERE id = ? FOR UPDATE', [$id]);
            if ($left !== null && $left !== false && (int) $left < $qty) {
                db()->rollBack();
                $name = val('SELECT name FROM products WHERE id = ?', [$id]);
                flash("Only $left left of $name. Please change the quantity.", 'bad');
                redirect('/bag');
            }
            q('UPDATE products SET stock = stock - ? WHERE id = ? AND stock IS NOT NULL', [$qty, $id]);
        }
        $id = insert('orders', ['number' => '', 'token' => $token, 'phone' => $phone, 'pincode' => $pin, 'subtotal' => $bag['subtotal'], 'shipping' => $shipping,
            'total' => $bag['subtotal'] + (int) $shipping, 'admin_note' => '', 'created_at' => now(), 'updated_at' => now()]
            + array_intersect_key($in, array_flip(['name', 'email', 'address', 'city', 'state', 'note'])));
        update('orders', $id, ['number' => 'MA' . (1000 + $id)]);
        foreach ($bag['lines'] as $l) {
            insert('order_items', ['order_id' => $id, 'product_id' => $l['product_id'], 'name' => $l['name'], 'variant' => $l['variant'],
                'image' => (string) $l['image'], 'note' => $l['note'], 'price' => $l['price'], 'qty' => $l['qty']]);
        }
        record_attempt('order');
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
    $_SESSION['bag'] = [];
    $_SESSION['just_ordered'] = $token;
    notify_shop($id);
    redirect("/order/$token");
}

/** Optional email to the shop, if an address is set in the admin. */
function notify_shop(int $id): void
{
    $to = setting('notify_email');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return;
    $o = row('SELECT * FROM orders WHERE id = ?', [$id]);
    $host = parse_url(base_url(), PHP_URL_HOST);
    @mail($to, "New order {$o['number']}: " . rupees($o['total']), str_replace('*', '', order_message($o)) . "\n\nManage it: " . base_url() . "/admin/orders/$id",
        "From: Mrida Arts <orders@$host>\r\nContent-Type: text/plain; charset=UTF-8");
}

function order_page(string $token): never
{
    $o = preg_match('/^[a-f0-9]{32}$/', $token) ? row('SELECT * FROM orders WHERE token = ?', [$token]) : null;
    if (!$o) not_found();
    $new = ($_SESSION['just_ordered'] ?? '') === $token;
    unset($_SESSION['just_ordered']);
    view('store/order', ['title' => "Order {$o['number']}", 'o' => $o, 'items' => order_items((int) $o['id']), 'new' => $new, 'noindex' => true]);
}

function track_page(bool $post): never
{
    $error = '';
    if ($post) {
        if (too_many('track', 15, 15)) {
            $error = 'Too many tries. Please wait 15 minutes, or message us on WhatsApp.';
        } else {
            $number = 'MA' . preg_replace('/\D/', '', post('number', 20));
            $o = row('SELECT token FROM orders WHERE number = ? AND phone = ?', [$number, mobile(post('phone', 20)) ?? '']);
            if ($o) redirect("/order/{$o['token']}");
            record_attempt('track');
            $error = 'We could not find that order. Check the order number and use the phone number you ordered with.';
        }
    }
    view('store/track', ['title' => 'Track your order', 'error' => $error, 'canonical' => '/track']);
}

function info_page(string $key): never
{
    $pages = ['about' => 'About Mrida Arts', 'shipping' => 'Ordering & shipping', 'returns' => 'Returns & changes', 'privacy' => 'Privacy'];
    if (!isset($pages[$key])) not_found();
    view('store/page', ['title' => "{$pages[$key]} | Mrida Arts", 'heading' => $pages[$key], 'body' => setting("page_$key"), 'canonical' => "/page/$key"]);
}

function sitemap(): never
{
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    $urls = ['/', '/shop', '/page/about', '/page/shipping', '/page/returns'];
    foreach (categories() as $c) $urls[] = "/shop/{$c['slug']}";
    foreach (rows("SELECT slug FROM products WHERE status = 'live'") as $p) $urls[] = "/product/{$p['slug']}";
    foreach ($urls as $u) echo '<url><loc>' . e(base_url() . $u) . '</loc></url>';
    echo '</urlset>';
    exit;
}
