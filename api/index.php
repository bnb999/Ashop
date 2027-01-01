<?php
/**
 * API Ashop v1 — point d'entrée unique : api/index.php?r=<route>
 * Exemple : GET api/index.php?r=products&q=iphone&page=1
 * Authentification : en-tête "Authorization: Bearer <token>" (token renvoyé par auth/login).
 */
require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../includes/images.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/wallet.php';
require_once __DIR__ . '/../includes/profile.php';
require_once __DIR__ . '/../includes/product_edit.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/order.php';

$db = api_db();
api_install($db);

$route = trim((string) ($_GET['r'] ?? ''), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function api_routes(): array
{
    return [
    'GET health' => fn() => api_ok(['status' => 'ok', 'time' => date('c')]),
    'POST auth/register' => 'h_register',
    'POST auth/login' => 'h_login',
    'POST auth/logout' => 'h_logout',
    'GET me' => 'h_me',
    'POST me' => 'h_update_me',
    'GET categories' => 'h_categories',
    'GET products' => 'h_products',
    'GET product' => 'h_product',
    'GET my/products' => 'h_my_products',
    'POST my/products' => 'h_create_product',
    'POST my/product' => 'h_edit_product',
    'POST my/product/delete' => 'h_delete_product',
    'GET my/sales' => 'h_my_sales',
    'GET my/orders' => 'h_my_orders',
    'POST my/orders' => 'h_create_order',
    'GET wilayas' => 'h_wilayas',
    'GET my/wallet' => 'h_wallet',
    'GET chat/threads' => 'h_chat_threads',
    'GET chat/messages' => 'h_chat_messages',
    'POST chat/messages' => 'h_chat_send',
    'GET sync' => 'h_sync',
    ];
}


// ---------------------------------------------------------------- Auth

function h_register(PDO $db): void
{
    $in = api_input();
    $email = strtolower(api_str($in, 'email', 190));
    $password = (string) ($in['password'] ?? '');
    $first = clean_label(api_str($in, 'firstname', 80));
    $last = clean_label(api_str($in, 'lastname', 80));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) api_fail(422, 'validation', 'Adresse e-mail invalide.');
    if (strlen($password) < 8) api_fail(422, 'validation', 'Le mot de passe doit contenir au moins 8 caractères.');
    if ($first === '' || $last === '') api_fail(422, 'validation', 'Prénom et nom sont obligatoires.');

    $exists = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $exists->execute([$email]);
    if ($exists->fetch()) api_fail(409, 'email_taken', 'Cette adresse e-mail est déjà utilisée.');

    $username = preg_replace('/[^a-z0-9]/', '', strtolower(strstr($email, '@', true))) . random_int(1000, 9999);
    $db->prepare("INSERT INTO users (username, email, password, type, firstname, lastname, email_verified, phone_verified)
        VALUES (?, ?, ?, 3, ?, ?, 0, 1)")
        ->execute([$username, $email, pw_hash($db, $password), $first, $last]);
    $id = (int) $db->lastInsertId();
    $user = $db->prepare('SELECT * FROM users WHERE id = ?');
    $user->execute([$id]);
    api_ok(issue_token($db, $user->fetch(), (string) ($in['device'] ?? 'app')), 201);
}

function h_login(PDO $db): void
{
    $in = api_input();
    $login = api_str($in, 'login', 190);
    $password = (string) ($in['password'] ?? '');
    $ipHash = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', otp_secret_for_api());

    // Anti force brute : trop d'échecs récents depuis la même adresse => on refuse.
    $cnt = $db->prepare('SELECT COUNT(*) FROM api_login_attempts WHERE ip_hash = ? AND created_at > (NOW() - INTERVAL ' . API_LOGIN_WINDOW_MIN . ' MINUTE)');
    $cnt->execute([$ipHash]);
    if ((int) $cnt->fetchColumn() >= API_LOGIN_MAX_FAILS) {
        api_fail(429, 'too_many_attempts', 'Trop de tentatives. Réessayez dans quelques minutes.');
    }

    $stmt = $db->prepare('SELECT * FROM users WHERE (email = ? OR username = ?) LIMIT 1');
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();
    if (!$user || !pw_verify($password, $user['password'])) {
        $db->prepare('INSERT INTO api_login_attempts (ip_hash) VALUES (?)')->execute([$ipHash]);
        api_fail(401, 'bad_credentials', 'Identifiant ou mot de passe incorrect.');
    }
    if ((int) $user['is_suspended'] === 1) api_fail(403, 'suspended', 'Ce compte est suspendu.');
    if ((int) $user['type'] === 1) api_fail(403, 'admin_only', 'Les administrateurs utilisent le tableau de bord web.');
    pw_upgrade($db, $user['id'], $password, $user['password']);

    api_ok(issue_token($db, $user, (string) ($in['device'] ?? 'app')));
}

function h_logout(PDO $db): void
{
    $db->prepare('DELETE FROM api_tokens WHERE token_hash = ?')->execute([hash('sha256', (string) api_bearer())]);
    api_ok(['logged_out' => true]);
}

function h_me(PDO $db): void
{
    api_ok(api_user_public(api_auth($db)));
}

function h_update_me(PDO $db): void
{
    $me = api_auth($db);
    $in = array_filter(api_input(), 'is_scalar');
    $r = profile_update($db, (int) $me['id'], $in);
    if ($r['error'] !== '') api_fail(422, 'validation', $r['error']);
    $u = $db->prepare('SELECT * FROM users WHERE id = ?');
    $u->execute([(int) $me['id']]);
    api_ok(api_user_public($u->fetch()));
}

function issue_token(PDO $db, array $user, string $device): array
{
    $token = bin2hex(random_bytes(32));
    $db->prepare('INSERT INTO api_tokens (user_id, token_hash, device_name, expires_at) VALUES (?, ?, ?, NOW() + INTERVAL ' . API_TOKEN_DAYS . ' DAY)')
        ->execute([(int) $user['id'], hash('sha256', $token), mb_substr($device, 0, 100)]);
    return ['token' => $token, 'expires_in_days' => API_TOKEN_DAYS, 'user' => api_user_public($user)];
}

/** Même secret que la vérification OTP, sans charger la session du site. */
function otp_secret_for_api(): string
{
    $cfg = require __DIR__ . '/../config/otp.php';
    return (string) $cfg['secret'];
}

// ---------------------------------------------------------------- Catalogue (public)

function h_categories(PDO $db): void
{
    $rows = $db->query('SELECT id, name FROM category ORDER BY name')->fetchAll();
    api_ok(array_map(fn($r) => ['id' => (int) $r['id'], 'name' => $r['name']], $rows));
}

function product_row(array $p): array
{
    return [
        'id' => (int) $p['id'],
        'name' => $p['name'],
        'price' => (float) $p['price'],
        'currency' => 'DZD',
        'quantity' => (int) $p['quantity'],
        'category_id' => (int) $p['category_id'],
        'category' => $p['category_name'] ?? null,
        'slug' => $p['slug'],
        'owner_id' => $p['owner_id'] !== null ? (int) $p['owner_id'] : null,
        'seller' => $p['seller_name'] ?? null,
        'photos' => array_values(array_filter([api_photo_url($p['photo'] ?? null), api_photo_url($p['photo1'] ?? null), api_photo_url($p['photo2'] ?? null)])),
        'published_at' => $p['publication_date'] ?? null,
    ];
}

const PRODUCT_SELECT = 'SELECT p.id, p.name, p.price, p.quantity, p.slug, p.owner_id, p.category_id, p.photo, p.photo1, p.photo2, p.publication_date,
    c.name AS category_name, u.username AS seller_name
    FROM products p
    LEFT JOIN category c ON c.id = p.category_id
    LEFT JOIN users u ON u.id = p.owner_id';

function h_products(PDO $db): void
{
    $q = trim((string) ($_GET['q'] ?? ''));
    $cat = (int) ($_GET['category'] ?? 0);
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $per = min(50, max(1, (int) ($_GET['per_page'] ?? 20)));
    $where = ['1=1'];
    $args = [];
    if ($q !== '') { $where[] = 'p.name LIKE ?'; $args[] = '%' . $q . '%'; }
    if ($cat > 0) { $where[] = 'p.category_id = ?'; $args[] = $cat; }
    $sql = PRODUCT_SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY p.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per);
    $stmt = $db->prepare($sql);
    $stmt->execute($args);
    api_ok(array_map('product_row', $stmt->fetchAll()), 200);
}

function h_product(PDO $db): void
{
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $db->prepare(PRODUCT_SELECT . ' WHERE p.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if (!$p) api_fail(404, 'not_found', 'Annonce introuvable.');
    $out = product_row($p);
    $d = $db->prepare('SELECT description FROM products WHERE id = ?');
    $d->execute([$id]);
    $out['description'] = api_text($d->fetchColumn() ?: '');
    $rev = $db->prepare('SELECT COALESCE(AVG(rating), 0) AS avg, COUNT(*) AS n FROM review WHERE product_id = ?');
    $rev->execute([$id]);
    $r = $rev->fetch();
    $out['rating'] = ['average' => round((float) $r['avg'], 1), 'count' => (int) $r['n']];
    api_ok($out);
}

// ---------------------------------------------------------------- Espace vendeur / acheteur

function h_my_products(PDO $db): void
{
    $me = api_auth($db);
    $stmt = $db->prepare(PRODUCT_SELECT . ' WHERE p.owner_id = ? ORDER BY p.id DESC LIMIT 100');
    $stmt->execute([(int) $me['id']]);
    $edits = product_edit_states($db, (int) $me['id']);
    api_ok(array_map(function ($p) use ($edits) {
        $edit = $edits[(int) $p['id']] ?? null;
        return product_row($p) + [
            'edit_status' => $edit['status'] ?? null,
            'edit_reason' => $edit['reason'] ?? '',
        ];
    }, $stmt->fetchAll()));
}

function h_edit_product(PDO $db): void
{
    $me = api_auth($db);
    $in = array_filter(api_input(), 'is_scalar');
    $r = product_edit_submit($db, (int) ($in['id'] ?? 0), (int) $me['id'], $in, $_FILES);
    if ($r['error'] !== '') api_fail($r['error'] === 'Annonce introuvable.' ? 404 : 422, 'validation', $r['error']);
    api_ok(['pending' => $r['pending']]);
}

function h_delete_product(PDO $db): void
{
    $me = api_auth($db);
    $result = product_remove($db, (int) (api_input()['id'] ?? 0), (int) $me['id']);
    if ($result === null) api_fail(404, 'not_found', 'Annonce introuvable.');
    api_ok(['result' => $result]);
}

function h_create_product(PDO $db): void
{
    $me = api_auth($db);
    if ((int) $me['type'] === 1) api_fail(403, 'admin_only', 'Les administrateurs utilisent le tableau de bord web.');
    $in = api_input();
    $name = clean_label(api_str($in, 'name', 150));
    $desc = api_str($in, 'description', 5000);
    $price = (float) ($in['price'] ?? 0);
    $qty = (int) ($in['quantity'] ?? 1);
    $cat = (int) ($in['category_id'] ?? 0);
    if (mb_strlen($name) < 3) api_fail(422, 'validation', 'Le titre doit contenir au moins 3 caractères.');
    if ($price <= 0 || $price > 100000000) api_fail(422, 'validation', 'Prix invalide.');
    if ($qty < 1 || $qty > 999) api_fail(422, 'validation', 'Quantité invalide.');
    $c = $db->prepare('SELECT id FROM category WHERE id = ?');
    $c->execute([$cat]);
    if (!$c->fetch()) api_fail(422, 'validation', 'Catégorie invalide.');

    // Photos : champ multipart "photos[]" (1 à 3 images, 5 Mo max chacune)
    $photos = [];
    $files = $_FILES['photos'] ?? ['name' => []];
    foreach ((array) $files['name'] as $i => $_n) {
        $one = ['name' => $files['name'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
        if ($saved = square_image($one, __DIR__ . '/../images/items')) $photos[] = $saved;
        if (count($photos) === 3) break;
    }
    if (!$photos) api_fail(422, 'validation', 'Ajoutez au moins une photo (JPG, PNG ou WEBP, 5 Mo maximum).');

    $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: 'annonce')) . '-' . bin2hex(random_bytes(3));
    $db->prepare('INSERT INTO products (category_id, name, description, price, slug, owner_id, quantity, photo, photo1, photo2,
        weight, dimensions, colors, model, date_view, counter, sold_cmp, total_rating, publication_date)
        VALUES (?,?,?,?,?,?,?,?,?,?, "N/A", "N/A", "", "", CURDATE(), 0, 0, 0, NOW())')
        ->execute([$cat, $name, htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'), $price, $slug, (int) $me['id'], $qty,
            $photos[0], $photos[1] ?? null, $photos[2] ?? null]);
    $id = (int) $db->lastInsertId();
    // Un acheteur qui publie devient acheteur + vendeur.
    $db->prepare('UPDATE users SET type = 4 WHERE id = ? AND type = 3')->execute([(int) $me['id']]);
    $stmt = $db->prepare(PRODUCT_SELECT . ' WHERE p.id = ?');
    $stmt->execute([$id]);
    api_ok(product_row($stmt->fetch()), 201);
}

function h_my_sales(PDO $db): void
{
    $me = api_auth($db);
    $stmt = $db->prepare('SELECT oi.order_id, oi.product_id, oi.quantity, oi.unit_price, oi.commission_amount,
            p.name AS product_name, po.order_status, po.order_date, po.currency
        FROM orders_items oi
        JOIN products p ON p.id = oi.product_id
        JOIN placed_orders po ON po.order_id = oi.order_id
        WHERE p.owner_id = ? ORDER BY oi.order_id DESC LIMIT 100');
    $stmt->execute([(int) $me['id']]);
    api_ok(array_map(fn($r) => [
        'order_id' => (int) $r['order_id'],
        'product_id' => (int) $r['product_id'],
        'product' => $r['product_name'],
        'quantity' => (int) $r['quantity'],
        'unit_price' => (float) $r['unit_price'],
        'commission' => (float) $r['commission_amount'],
        'status' => order_status_label((int) $r['order_status']),
        'date' => $r['order_date'],
        'currency' => $r['currency'],
    ], $stmt->fetchAll()));
}

function h_my_orders(PDO $db): void
{
    $me = api_auth($db);
    $stmt = $db->prepare('SELECT order_id, order_status, order_date, subtotal_amount, currency, delivery_method, yalidine_tracking_code
        FROM placed_orders WHERE buyer_id = ? ORDER BY order_id DESC LIMIT 100');
    $stmt->execute([(int) $me['id']]);
    $orders = $stmt->fetchAll();
    $out = [];
    foreach ($orders as $o) {
        $items = $db->prepare('SELECT oi.product_id, oi.quantity, oi.unit_price, p.name FROM orders_items oi
            LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?');
        $items->execute([(int) $o['order_id']]);
        $out[] = [
            'order_id' => (int) $o['order_id'],
            'status' => order_status_label((int) $o['order_status']),
            'date' => $o['order_date'],
            'total' => (float) $o['subtotal_amount'],
            'currency' => $o['currency'],
            'delivery' => $o['delivery_method'],
            'tracking' => $o['yalidine_tracking_code'],
            'items' => array_map(fn($i) => [
                'product_id' => (int) $i['product_id'], 'name' => $i['name'],
                'quantity' => (int) $i['quantity'], 'unit_price' => (float) $i['unit_price'],
            ], $items->fetchAll()),
        ];
    }
    api_ok($out);
}

function h_create_order(PDO $db): void
{
    $me = api_auth($db);
    if ((int) $me['type'] === 1) api_fail(403, 'admin_only', 'Les administrateurs utilisent le tableau de bord web.');
    $in = array_filter(api_input(), 'is_scalar');
    try {
        $id = order_create($db, $me, (int) ($in['product_id'] ?? 0), $in['quantity'] ?? 1,
            (string) ($in['payment'] ?? 'cod'), (string) ($in['delivery'] ?? 'yalidine_manual'), (string) ($in['notes'] ?? ''));
    } catch (OrderError | StockError | WalletError $e) {
        api_fail(422, 'validation', $e->getMessage());
    }
    api_ok(['order_id' => $id], 201);
}

function h_wilayas(PDO $db): void
{
    $out = [];
    foreach (algeria_wilayas() as $code => $name) $out[] = ['code' => str_pad((string) $code, 2, '0', STR_PAD_LEFT), 'name' => $name];
    api_ok($out);
}

/** Statuts de commande du site : 1 en attente, 2 échouée, 3 remboursée, 4 terminée. */
function order_status_label(int $s): string
{
    return [1 => 'pending', 2 => 'failed', 3 => 'refunded', 4 => 'completed'][$s] ?? 'unknown';
}

function h_wallet(PDO $db): void
{
    $me = api_auth($db);
    $stmt = $db->prepare('SELECT id, kind, amount, method, status, created_at, processed_at FROM wallet_transactions
        WHERE user_id = ? ORDER BY id DESC LIMIT 100');
    $stmt->execute([(int) $me['id']]);
    api_ok([
        'balance' => wallet_balance($db, (int) $me['id']),
        'pending_balance' => wallet_pending_balance($db, (int) $me['id']),
        'currency' => 'DZD',
        'transactions' => array_map(fn($t) => [
            'id' => (int) $t['id'], 'kind' => $t['kind'], 'amount' => (float) $t['amount'],
            'method' => $t['method'], 'status' => $t['status'], 'created_at' => $t['created_at'], 'processed_at' => $t['processed_at'],
        ], $stmt->fetchAll()),
    ]);
}

// ---------------------------------------------------------------- Chat acheteur / vendeur

function h_chat_threads(PDO $db): void
{
    $me = (int) api_auth($db)['id'];
    // PDO sans émulation : chaque marqueur nommé doit être unique.
    $stmt = $db->prepare('SELECT m.product_id, IF(m.sender_id = :me1, m.receiver_id, m.sender_id) AS other_id, MAX(m.id) AS last_id,
            p.name AS product_name, COUNT(IF(m.receiver_id = :me2 AND m.read_at IS NULL, 1, NULL)) AS unread
        FROM chat_messages m JOIN products p ON p.id = m.product_id
        WHERE m.sender_id = :me3 OR m.receiver_id = :me4
        GROUP BY m.product_id, other_id, p.name
        ORDER BY last_id DESC LIMIT 50');
    $stmt->execute(['me1' => $me, 'me2' => $me, 'me3' => $me, 'me4' => $me]);
    $rows = $stmt->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $last = $db->prepare('SELECT sender_id, body, created_at FROM chat_messages WHERE id = ?');
        $last->execute([(int) $r['last_id']]);
        $m = $last->fetch();
        $who = $db->prepare('SELECT username FROM users WHERE id = ?');
        $who->execute([(int) $r['other_id']]);
        $out[] = [
            'product_id' => (int) $r['product_id'],
            'product' => $r['product_name'],
            'with_user_id' => (int) $r['other_id'],
            'with_username' => $who->fetchColumn() ?: null,
            'last_message' => $m['body'],
            'last_at' => $m['created_at'],
            'last_from_me' => (int) $m['sender_id'] === $me,
            'unread' => (int) $r['unread'],
        ];
    }
    api_ok($out);
}

function h_chat_messages(PDO $db): void
{
    $me = (int) api_auth($db)['id'];
    $product = (int) ($_GET['product_id'] ?? 0);
    $with = (int) ($_GET['with'] ?? 0);
    $sinceId = (int) ($_GET['since_id'] ?? 0);
    $stmt = $db->prepare('SELECT id, sender_id, receiver_id, body, created_at, read_at FROM chat_messages
        WHERE product_id = ? AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) AND id > ?
        ORDER BY id LIMIT 200');
    $stmt->execute([$product, $me, $with, $with, $me, $sinceId]);
    $rows = $stmt->fetchAll();
    // Marquer comme lus les messages reçus
    $db->prepare('UPDATE chat_messages SET read_at = NOW() WHERE product_id = ? AND sender_id = ? AND receiver_id = ? AND read_at IS NULL')
        ->execute([$product, $with, $me]);
    api_ok(array_map(fn($m) => [
        'id' => (int) $m['id'], 'from_me' => (int) $m['sender_id'] === $me,
        'body' => $m['body'], 'created_at' => $m['created_at'], 'read' => $m['read_at'] !== null,
    ], $rows));
}

function h_chat_send(PDO $db): void
{
    $me = (int) api_auth($db)['id'];
    $in = api_input();
    $product = (int) ($in['product_id'] ?? 0);
    $with = (int) ($in['to'] ?? 0);
    $body = api_str($in, 'body', 2000);
    if ($body === '') api_fail(422, 'validation', 'Message vide.');
    if ($with === $me) api_fail(422, 'validation', 'Destinataire invalide.');
    $p = $db->prepare('SELECT owner_id FROM products WHERE id = ?');
    $p->execute([$product]);
    $owner = $p->fetchColumn();
    if ($owner === false) api_fail(404, 'not_found', 'Annonce introuvable.');
    // Une conversation relie toujours le vendeur de l'annonce et un autre utilisateur.
    if ((int) $owner !== $me && (int) $owner !== $with) api_fail(403, 'forbidden', 'Conversation non autorisée.');
    $db->prepare('INSERT INTO chat_messages (product_id, sender_id, receiver_id, body) VALUES (?, ?, ?, ?)')
        ->execute([$product, $me, $with, $body]);
    $id = (int) $db->lastInsertId();
    $at = $db->prepare('SELECT created_at FROM chat_messages WHERE id = ?');
    $at->execute([$id]);
    api_ok(['id' => $id, 'created_at' => $at->fetchColumn()], 201);
}

// ---------------------------------------------------------------- Synchronisation temps réel (polling)

/**
 * GET sync?since=AAAA-MM-JJ HH:MM:SS
 * Renvoie ce qui a changé depuis "since" (annonces, messages, portefeuille).
 * L'application garde "cursor" et le renvoie au prochain appel (toutes les 5 à 10 secondes).
 * Les dates viennent du serveur : pas de problème d'horloge du téléphone.
 */
function h_sync(PDO $db): void
{
    $now = $db->query('SELECT NOW()')->fetchColumn();
    $since = api_datetime($_GET['since'] ?? null) ?? $db->query('SELECT NOW() - INTERVAL 5 MINUTE')->fetchColumn();

    $pstmt = $db->prepare(PRODUCT_SELECT . ' WHERE p.publication_date > ? ORDER BY p.publication_date LIMIT 100');
    $pstmt->execute([$since]);
    $out = ['cursor' => $now, 'products' => array_map('product_row', $pstmt->fetchAll()), 'messages' => [], 'wallet' => []];

    $me = api_bearer() ? (int) api_auth($db)['id'] : 0;
    if ($me) {
        $m = $db->prepare('SELECT id, product_id, sender_id, receiver_id, body, created_at FROM chat_messages
            WHERE (sender_id = ? OR receiver_id = ?) AND created_at > ? ORDER BY id LIMIT 100');
        $m->execute([$me, $me, $since]);
        $out['messages'] = array_map(fn($r) => [
            'id' => (int) $r['id'], 'product_id' => (int) $r['product_id'],
            'from_me' => (int) $r['sender_id'] === $me, 'body' => $r['body'], 'created_at' => $r['created_at'],
        ], $m->fetchAll());

        $w = $db->prepare('SELECT id, kind, amount, status, created_at, processed_at FROM wallet_transactions
            WHERE user_id = ? AND (created_at > ? OR processed_at > ?) ORDER BY id LIMIT 100');
        $w->execute([$me, $since, $since]);
        $out['wallet'] = array_map(fn($t) => [
            'id' => (int) $t['id'], 'kind' => $t['kind'], 'amount' => (float) $t['amount'], 'status' => $t['status'],
        ], $w->fetchAll());
        $out['balance'] = wallet_balance($db, $me);
    }
    api_ok($out);
}

// Le routage est exécuté en dernier : toutes les constantes et fonctions sont alors définies.
$routes = api_routes();
$key = $method . ' ' . $route;
if (!isset($routes[$key])) {
    api_fail(404, 'not_found', 'Route inconnue.');
}
$routes[$key]($db);
