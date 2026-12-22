<?php
declare(strict_types=1);

function admin_route(string $path): never
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';

    if ($path === '/setup') admin_setup($post);
    if ($path === '/login') admin_login($post);
    $admin = !empty($_SESSION['admin']) ? row('SELECT * FROM admins WHERE id = ?', [$_SESSION['admin']]) : null;
    // Signing in again is needed after a password change on another device.
    if (!$admin || !hash_equals(substr($admin['pass_hash'], -16), (string) ($_SESSION['admin_mark'] ?? ''))) {
        unset($_SESSION['admin']);
        redirect('/admin/login');
    }
    if ($path === '/logout' && $post) {
        unset($_SESSION['admin'], $_SESSION['admin_mark']);
        session_regenerate_id(true);
        redirect('/admin/login');
    }

    $m = [];
    match (true) {
        $path === '/' => admin_home(),
        $path === '/orders' => admin_orders(),
        $path === '/orders.csv' => admin_orders_csv(),
        (bool) preg_match('~^/orders/(\d+)$~', $path, $m) => $post ? admin_order_save((int) $m[1]) : admin_order((int) $m[1]),
        $path === '/products' => $post ? admin_prices_save() : admin_products(),
        $path === '/products/new' => $post ? admin_product_save(0) : admin_product(0),
        (bool) preg_match('~^/products/(\d+)$~', $path, $m) => $post ? admin_product_save((int) $m[1]) : admin_product((int) $m[1]),
        $path === '/categories' => $post ? admin_categories_save() : admin_view('categories', 'Categories', ['categories' => rows('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS n FROM categories c ORDER BY sort, id')]),
        $path === '/website' => $post ? admin_website_save() : admin_view('website', 'Website'),
        $path === '/account' => $post ? admin_account_save($admin) : admin_view('account', 'Account', ['admin' => $admin]),
        default => not_found(),
    };
}

function admin_view(string $template, string $title, array $vars = []): never
{
    view("admin/$template", $vars + ['title' => $title], 'admin/layout');
}

/* ---------- signing in ---------- */

function sign_in(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['admin'] = $id;
    $_SESSION['admin_mark'] = substr((string) val('SELECT pass_hash FROM admins WHERE id = ?', [$id]), -16);
}

/** One-time page for choosing the first login. Needs the key from config.php, and closes once an admin exists. */
function admin_setup(bool $post): never
{
    $key = (string) config('setup_key');
    $given = $post ? post('key') : query('key');
    if (val('SELECT COUNT(*) FROM admins')) redirect('/admin/login');
    if (strlen($key) < 20 || !hash_equals($key, $given)) not_found();
    $error = '';
    if ($post) {
        $user = one_line(post('username', 60));
        $pass = (string) ($_POST['password'] ?? '');
        $error = strlen($user) < 3 ? 'Choose a username with at least 3 letters.' : password_problem($pass, (string) ($_POST['password2'] ?? ''));
        if (!$error) {
            sign_in(insert('admins', ['username' => $user, 'pass_hash' => password_hash($pass, PASSWORD_DEFAULT), 'created_at' => now()]));
            flash('Your login is ready. Welcome!');
            redirect('/admin');
        }
    }
    view('admin/setup', ['title' => 'Create your login', 'error' => $error, 'key' => $given], 'admin/bare');
}
function password_problem(string $a, string $b): string
{
    if (strlen($a) < 10) return 'Use a password with at least 10 characters.';
    return $a === $b ? '' : 'The two passwords are different.';
}

function admin_login(bool $post): never
{
    if (!empty($_SESSION['admin']) && !$post) redirect('/admin');
    $error = '';
    if ($post) {
        if (too_many('login', 8, 15)) {
            $error = 'Too many tries. Please wait 15 minutes.';
        } else {
            $a = row('SELECT * FROM admins WHERE username = ?', [one_line(post('username', 60))]);
            $ok = password_verify((string) ($_POST['password'] ?? ''), $a['pass_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            if ($a && $ok) {
                sign_in((int) $a['id']);
                redirect('/admin');
            }
            record_attempt('login');
            $error = 'That username and password don’t match.';
        }
    }
    view('admin/login', ['title' => 'Sign in', 'error' => $error], 'admin/bare');
}

function admin_account_save(array $admin): never
{
    if (!password_verify((string) ($_POST['current'] ?? ''), $admin['pass_hash'])) {
        flash('Your current password was not right, so nothing changed.', 'bad');
    } elseif ($problem = password_problem((string) ($_POST['password'] ?? ''), (string) ($_POST['password2'] ?? ''))) {
        flash($problem, 'bad');
    } else {
        update('admins', (int) $admin['id'], ['pass_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT)]);
        sign_in((int) $admin['id']);
        flash('Password changed. Other devices have been signed out.');
    }
    redirect('/admin/account');
}

/* ---------- orders ---------- */

function admin_home(): never
{
    $month = date('Y-m-01 00:00:00');
    admin_view('home', 'Today', [
        'waiting' => rows("SELECT * FROM orders WHERE payment_status = 'pending' AND status <> 'cancelled' ORDER BY id DESC LIMIT 8"),
        'waitingCount' => (int) val("SELECT COUNT(*) FROM orders WHERE payment_status = 'pending' AND status <> 'cancelled'"),
        'toMake' => rows("SELECT * FROM orders WHERE payment_status = 'paid' AND status IN ('new','making') ORDER BY id LIMIT 8"),
        'toMakeCount' => (int) val("SELECT COUNT(*) FROM orders WHERE payment_status = 'paid' AND status IN ('new','making')"),
        'paidMonth' => (int) val("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status = 'paid' AND status <> 'cancelled' AND created_at >= ?", [$month]),
        'ordersMonth' => (int) val('SELECT COUNT(*) FROM orders WHERE created_at >= ?', [$month]),
        'lowStock' => rows("SELECT id, name, stock FROM products WHERE stock IS NOT NULL AND stock < 3 AND status = 'live' ORDER BY stock, name"),
    ]);
}

const ORDER_FILTERS = [
    'all' => ['All', '1'],
    'unpaid' => ['Payment pending', "payment_status = 'pending' AND status <> 'cancelled'"],
    'make' => ['Paid, to make', "payment_status = 'paid' AND status IN ('new','making')"],
    'shipped' => ['Shipped', "status = 'shipped'"],
    'delivered' => ['Delivered', "status = 'delivered'"],
    'cancelled' => ['Cancelled', "status = 'cancelled'"],
];

function admin_orders(): never
{
    $filter = isset(ORDER_FILTERS[query('show')]) ? query('show') : 'all';
    $search = query('q');
    $where = ORDER_FILTERS[$filter][1];
    $args = [];
    if ($search !== '') {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $where .= ' AND (number LIKE ? OR name LIKE ? OR phone LIKE ? OR city LIKE ?)';
        $args = [$like, $like, $like, $like];
    }
    $per = 40;
    $total = (int) val("SELECT COUNT(*) FROM orders WHERE $where", $args);
    $pages = max(1, (int) ceil($total / $per));
    $page = min($pages, max(1, (int) query('page')));
    $offset = ($page - 1) * $per;
    admin_view('orders', 'Orders', ['orders' => rows("SELECT *, (SELECT SUM(qty) FROM order_items i WHERE i.order_id = orders.id) AS pieces FROM orders WHERE $where ORDER BY id DESC LIMIT $per OFFSET $offset", $args),
        'filter' => $filter, 'search' => $search, 'total' => $total, 'page' => $page, 'pages' => $pages]);
}

function admin_order(int $id): never
{
    $o = row('SELECT * FROM orders WHERE id = ?', [$id]) ?? not_found();
    admin_view('order', "Order {$o['number']}", ['o' => $o, 'items' => order_items($id)]);
}

function admin_order_save(int $id): never
{
    $o = row('SELECT * FROM orders WHERE id = ?', [$id]) ?? not_found();
    $new = [];
    if (isset(PAYMENT_STATUSES[post('payment_status')])) $new['payment_status'] = post('payment_status');
    if (isset(ORDER_STATUSES[post('status')])) $new['status'] = post('status');
    if (isset($_POST['shipping'])) {
        $s = preg_replace('/\D/', '', post('shipping', 6));
        $new['shipping'] = $s === '' ? null : (int) $s;
        $new['total'] = (int) $o['subtotal'] + (int) $s;
    }
    foreach (['courier' => 80, 'tracking' => 120] as $k => $max) if (isset($_POST[$k])) $new[$k] = one_line(post($k, $max));
    if (isset($_POST['admin_note'])) $new['admin_note'] = post('admin_note', 2000);
    if ($new) {
        db()->beginTransaction();
        if (isset($new['status'])) sync_stock($o, $new['status']);
        update('orders', $id, $new + ['updated_at' => now()]);
        db()->commit();
        flash("Order {$o['number']} saved.");
    }
    redirect("/admin/orders/$id");
}

function admin_orders_csv(): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mrida-orders-' . date('Y-m-d') . '.csv"');
    $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'$v" : $v; // keeps Excel from running text as a formula
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, ['Order', 'Date', 'Name', 'Phone', 'Email', 'Address', 'City', 'State', 'PIN', 'Items', 'Items total', 'Shipping', 'Total', 'Payment', 'Status', 'Courier', 'Tracking'], ',', '"', '');
    foreach (rows('SELECT * FROM orders ORDER BY id DESC') as $o) {
        $items = implode('; ', array_map(fn($i) => $i['name'] . ($i['variant'] !== '' ? " ({$i['variant']})" : '') . " x{$i['qty']}", order_items((int) $o['id'])));
        fputcsv($f, array_map($safe, [$o['number'], $o['created_at'], $o['name'], $o['phone'], $o['email'], $o['address'], $o['city'], $o['state'], $o['pincode'], $items,
            $o['subtotal'], $o['shipping'] ?? '', $o['total'], PAYMENT_STATUSES[$o['payment_status']], ORDER_STATUSES[$o['status']], $o['courier'], $o['tracking']]), ',', '"', '');
    }
    exit;
}

/* ---------- products ---------- */

function admin_products(): never
{
    $search = query('q');
    $where = '1';
    $args = [];
    if ($search !== '') {
        $where = 'p.name LIKE ?';
        $args[] = '%' . addcslashes($search, '%_\\') . '%';
    }
    admin_view('products', 'Products', ['products' => products($where, $args, "p.status = 'hidden', p.sort, p.id DESC", 1000), 'search' => $search]);
}

/** Saves the quick-edit list: price, live/hidden and home page pick for many products at once. */
function admin_prices_save(): never
{
    $changed = 0;
    $skipped = [];
    foreach ((array) ($_POST['price'] ?? []) as $id => $price) {
        $p = row('SELECT * FROM products WHERE id = ?', [(int) $id]);
        if (!$p) continue;
        $price = (int) preg_replace('/\D/', '', is_string($price) ? $price : '');
        if ($price < 1 || $price > 1000000) {
            $skipped[] = $p['name'];
            continue;
        }
        $new = ['price' => $price, 'status' => isset($_POST['live'][$id]) ? 'live' : 'hidden', 'featured' => (int) isset($_POST['featured'][$id])];
        if ($new['price'] !== (int) $p['price'] || $new['status'] !== $p['status'] || $new['featured'] !== (int) $p['featured']) {
            update('products', (int) $id, $new + ['updated_at' => now()]);
            $changed++;
        }
    }
    flash($changed ? "$changed " . ($changed === 1 ? 'product' : 'products') . ' updated.' : 'Nothing had changed.');
    if ($skipped) flash('These need a price above ₹0: ' . implode(', ', $skipped), 'bad');
    redirect(back_path());
}

function admin_product(int $id, ?array $draft = null): never
{
    $p = $id ? row('SELECT * FROM products WHERE id = ?', [$id]) ?? not_found() : [
        'id' => 0, 'slug' => '', 'category_id' => null, 'name' => '', 'short' => '', 'description' => '', 'details' => '', 'price' => '', 'compare_price' => null,
        'stock' => null, 'colours' => '', 'option_label' => 'Colour', 'status' => 'live', 'featured' => 0];
    admin_view('product', $id ? $p['name'] : 'Add a product', [
        'p' => $draft ? array_merge($p, $draft) : $p,
        'images' => $id ? rows('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort, id', [$id]) : [],
        'variants' => $id ? rows('SELECT * FROM variants WHERE product_id = ? ORDER BY sort, id', [$id]) : [],
        'categories' => rows('SELECT id, name FROM categories ORDER BY sort, id'),
    ]);
}

function admin_product_save(int $id): never
{
    $p = $id ? row('SELECT * FROM products WHERE id = ?', [$id]) ?? not_found() : null;
    if (post('do') === 'delete' && $id) {
        $paths = array_column(rows('SELECT path FROM product_images WHERE product_id = ?', [$id]), 'path');
        $used = array_column(rows("SELECT DISTINCT image FROM order_items WHERE image <> ''"), 'image'); // past orders keep their photo
        db()->beginTransaction();
        foreach (['variants', 'product_images'] as $t) q("DELETE FROM $t WHERE product_id = ?", [$id]);
        q('DELETE FROM products WHERE id = ?', [$id]);
        db()->commit();
        array_map('delete_photo', array_diff($paths, $used));
        flash("{$p['name']} was deleted.");
        redirect('/admin/products');
    }

    $number = fn(string $k): ?int => ($d = preg_replace('/\D/', '', post($k, 9))) === '' ? null : (int) $d;
    $new = [
        'name' => one_line(post('name', 150)), 'short' => one_line(post('short', 255)),
        'description' => post('description', 5000), 'details' => post('details', 3000),
        'price' => $number('price') ?? 0, 'compare_price' => $number('compare_price') ?: null,
        'stock' => post('stock_mode') === 'count' ? ($number('stock') ?? 0) : null,
        'category_id' => val('SELECT id FROM categories WHERE id = ?', [(int) post('category_id')]) ?: null,
        'colours' => implode(',', array_intersect(array_keys(COLOURS), (array) ($_POST['colours'] ?? []))),
        'option_label' => one_line(post('option_label', 40)) ?: 'Colour',
        'status' => isset($_POST['live']) ? 'live' : 'hidden', 'featured' => (int) isset($_POST['featured']),
        'updated_at' => now(),
    ];
    if ($new['name'] === '' || $new['price'] < 1 || $new['price'] > 1000000) {
        flash($new['name'] === '' ? 'Give the product a name.' : 'Enter a price above ₹0.', 'bad');
        http_response_code(422);
        admin_product($id, $new);
    }

    // Photos are processed before anything is saved, so a bad file can't leave a half-saved product.
    $uploads = [];
    $failed = [];
    foreach ((array) ($_FILES['photos']['error'] ?? []) as $i => $err) {
        if ($err === UPLOAD_ERR_NO_FILE) continue;
        try {
            if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['photos']['tmp_name'][$i])) throw new RuntimeException('It did not upload completely.');
            $uploads[] = store_photo($_FILES['photos']['tmp_name'][$i]);
        } catch (RuntimeException $e) {
            $failed[] = basename((string) $_FILES['photos']['name'][$i]) . ': ' . $e->getMessage();
        }
    }

    db()->beginTransaction();
    if ($id) {
        if ($new['name'] !== $p['name'] && post('new_link') === '1') $new['slug'] = unique_slug('products', $new['name'], $id);
        update('products', $id, $new);
    } else {
        $first = (int) val('SELECT COALESCE(MIN(sort), 0) FROM products') - 1; // newest first
        $id = insert('products', $new + ['slug' => unique_slug('products', $new['name']), 'sort' => $first, 'created_at' => now()]);
    }

    $mine = array_column(rows('SELECT id, path FROM product_images WHERE product_id = ?', [$id]), 'path', 'id');
    $remove = array_intersect(array_map('intval', (array) ($_POST['remove_photo'] ?? [])), array_keys($mine));
    $sort = 0;
    foreach (array_unique(array_map('intval', (array) ($_POST['photo_order'] ?? []))) as $pid) {
        if (isset($mine[$pid]) && !in_array($pid, $remove, true)) update('product_images', $pid, ['sort' => ++$sort]);
    }
    $trash = [];
    foreach ($remove as $pid) {
        q('DELETE FROM product_images WHERE id = ?', [$pid]);
        q('UPDATE variants SET image_id = NULL WHERE image_id = ?', [$pid]);
        if (!val('SELECT COUNT(*) FROM order_items WHERE image = ?', [$mine[$pid]])) $trash[] = $mine[$pid];
    }
    $sort = (int) val('SELECT COALESCE(MAX(sort), 0) FROM product_images WHERE product_id = ?', [$id]);
    foreach ($uploads as $path) insert('product_images', ['product_id' => $id, 'path' => $path, 'sort' => ++$sort]);

    $keep = [];
    $valid = array_map('intval', array_column(rows('SELECT id FROM product_images WHERE product_id = ?', [$id]), 'id'));
    foreach (array_values((array) ($_POST['variant'] ?? [])) as $n => $v) {
        if (!is_array($v)) continue;
        $name = mb_substr(one_line((string) ($v['name'] ?? '')), 0, 80);
        if ($name === '') continue;
        $price = (int) preg_replace('/\D/', '', (string) ($v['price'] ?? ''));
        $image = (int) ($v['image_id'] ?? 0);
        $data = ['name' => $name, 'price' => $price > 0 ? min($price, 1000000) : null, 'image_id' => in_array($image, $valid, true) ? $image : null, 'available' => (int) isset($v['available']), 'sort' => $n];
        $vid = (int) ($v['id'] ?? 0);
        if ($vid && val('SELECT id FROM variants WHERE id = ? AND product_id = ?', [$vid, $id])) {
            update('variants', $vid, $data);
        } else {
            $vid = insert('variants', $data + ['product_id' => $id]);
        }
        $keep[] = $vid;
    }
    q('DELETE FROM variants WHERE product_id = ?' . ($keep ? ' AND id NOT IN (' . implode(',', $keep) . ')' : ''), [$id]);
    db()->commit();

    array_map('delete_photo', $trash);
    flash("{$new['name']} saved." . ($new['status'] === 'hidden' ? ' It is hidden from the shop.' : ''));
    foreach ($failed as $f) flash("A photo was not added. $f", 'bad');
    redirect("/admin/products/$id");
}

/* ---------- categories, website ---------- */

function admin_categories_save(): never
{
    $do = post('do');
    if ($do === 'add') {
        $name = one_line(post('name', 100));
        if ($name === '') {
            flash('Give the category a name.', 'bad');
        } else {
            insert('categories', ['name' => $name, 'slug' => unique_slug('categories', $name), 'blurb' => one_line(post('blurb')), 'sort' => (int) val('SELECT COALESCE(MAX(sort),0)+1 FROM categories')]);
            flash("$name added. It appears in the shop once it has a product.");
        }
    } elseif ($do === 'delete') {
        $id = (int) post('id');
        q('UPDATE products SET category_id = NULL WHERE category_id = ?', [$id]);
        q('DELETE FROM categories WHERE id = ?', [$id]);
        flash('Category deleted. Its products are still in “Shop all”.');
    } elseif ($do === 'save') {
        foreach ((array) ($_POST['cat'] ?? []) as $id => $c) {
            $name = mb_substr(one_line((string) ($c['name'] ?? '')), 0, 100);
            if ($name !== '') update('categories', (int) $id, ['name' => $name, 'blurb' => mb_substr(one_line((string) ($c['blurb'] ?? '')), 0, 255), 'sort' => (int) ($c['sort'] ?? 0)]);
        }
        flash('Categories saved.');
    }
    redirect('/admin/categories');
}

function admin_website_save(): never
{
    $phone = mobile(post('whatsapp', 20));
    if ($phone) setting('whatsapp', $phone);
    else flash('The WhatsApp number was not changed. It needs to be a 10-digit Indian mobile number.', 'bad');

    $email = post('notify_email', 150);
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL)) setting('notify_email', $email);
    else flash('The email was not changed. Please check the address.', 'bad');

    foreach (['announcement' => 160, 'hero_title' => 120, 'hero_text' => 250, 'lead_time' => 40] as $k => $max) setting($k, one_line(post($k, $max)));
    setting('instagram', preg_replace('/[^A-Za-z0-9._]/', '', basename(rtrim(post('instagram', 100), '/'))));
    foreach (['shipping_fee', 'free_shipping_over'] as $k) setting($k, preg_replace('/\D/', '', post($k, 6)));
    foreach (['page_about', 'page_shipping', 'page_returns', 'page_privacy'] as $k) setting($k, post($k, 10000));

    if (($_FILES['hero']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            if ($_FILES['hero']['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('It did not upload completely.');
            $old = setting('hero_image');
            setting('hero_image', store_photo($_FILES['hero']['tmp_name']));
            delete_photo($old);
        } catch (RuntimeException $e) {
            flash('The home page photo was not changed. ' . $e->getMessage(), 'bad');
        }
    }
    flash('Website saved.');
    redirect('/admin/website');
}
