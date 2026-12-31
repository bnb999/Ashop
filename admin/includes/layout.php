<?php
/** Mise en page et fonctions communes du panneau admin. Inclure après session.php. */
require_once __DIR__ . '/../../includes/marketplace.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_field() { return '<input type="hidden" name="csrf_token" value="' . h($_SESSION['csrf_token']) . '">'; }

/** Toute modification passe par POST avec un jeton CSRF. */
function require_csrf()
{
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        exit('Demande invalide. Rechargez la page.');
    }
}
function flash($type, $msg) { $_SESSION['flash'][] = [$type, $msg]; }
function redirect($url) { header('Location: ' . $url); exit; }
function db() { static $c; if (!$c) { global $pdo; $c = $pdo->open(); } return $c; }
function rows($sql, $args = []) { $s = db()->prepare($sql); $s->execute($args); return $s->fetchAll(PDO::FETCH_ASSOC); }
function val($sql, $args = []) { $s = db()->prepare($sql); $s->execute($args); return $s->fetchColumn(); }
function columns($table)
{
    static $cache = [];
    if (!isset($cache[$table])) {
        try { $cache[$table] = db()->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN); }
        catch (PDOException $e) { $cache[$table] = []; }
    }
    return $cache[$table];
}
function has_column($table, $col) { return in_array($col, columns($table), true); }

/** Enregistre une image envoyée ; retourne le nom du fichier, ou null si invalide. */
function save_image($file, $dir)
{
    if (empty($file['tmp_name']) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) return null;
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !isset($ext[$info['mime']])) return null;
    $name = bin2hex(random_bytes(10)) . '.' . $ext[$info['mime']];
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    return move_uploaded_file($file['tmp_name'], "$dir/$name") ? $name : null;
}
function avatar_url($u)
{
    if (!empty($u['picture']) && is_file(__DIR__ . '/../../images/users/' . $u['picture'])) return '../images/users/' . rawurlencode($u['picture']);
    if (!empty($u['photo']) && is_file(__DIR__ . '/../../images/' . $u['photo'])) return '../images/' . rawurlencode($u['photo']);
    return '../images/profile.jpg';
}
function stars($avg)
{
    $p = max(0, min(100, (float)$avg * 20));
    return '<span class="stars" title="' . h(number_format((float)$avg, 1)) . ' / 5">★★★★★<span style="width:' . $p . '%">★★★★★</span></span>';
}

function admin_header($title, $active)
{
    global $admin;
    $unread = 0;
    if (has_column('contact', 'is_read')) $unread = (int)val('SELECT COUNT(*) FROM contact WHERE is_read = 0');
    $waiting = columns('product_edits') ? (int)val("SELECT COUNT(*) FROM product_edits WHERE status = 'pending'") : 0;
    $menu = [
        'admin' => ['admin.php', 'ti-dashboard', 'Tableau de bord'],
        'users' => ['user.php', 'ti-user', 'Utilisateurs'],
        'products' => ['product.php', 'ti-package', 'Produits'],
        'edits' => ['product_edits.php', 'ti-check-box', 'Modifications'],
        'categories' => ['category.php', 'ti-layout-grid2', 'Catégories'],
        'orders' => ['orders.php', 'ti-shopping-cart', 'Commandes'],
        'reviews' => ['reviews.php', 'ti-star', 'Avis'],
        'wallet' => ['wallet.php', 'ti-wallet', 'Portefeuilles'],
        'messages' => ['messages.php', 'ti-email', 'Messages'],
        'visitors' => ['visitors.php', 'ti-world', 'Visiteurs'],
    ];
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($title) . ' · Admin</title><link rel="icon" href="../images/favicon.png">';
    echo '<link rel="stylesheet" href="../FontAwesome/css/themify.css"><link rel="stylesheet" href="css/theme.css"></head><body>';
    echo '<aside class="side" id="side"><a class="brand" href="admin.php"><img src="../images/Logo.png" alt="Logo"></a><nav>';
    foreach ($menu as $key => $m) {
        echo '<a href="' . $m[0] . '"' . ($key === $active ? ' class="on" aria-current="page"' : '') . '><i class="' . $m[1] . '"></i><span>' . $m[2] . '</span>';
        if ($key === 'messages' && $unread) echo '<b class="badge">' . $unread . '</b>';
        if ($key === 'edits' && $waiting) echo '<b class="badge">' . $waiting . '</b>';
        echo '</a>';
    }
    echo '<a href="../index.php"><i class="ti-home"></i><span>Voir le site</span></a><a href="../logout.php"><i class="ti-power-off"></i><span>Déconnexion</span></a></nav></aside>';
    echo '<div class="main"><header class="top"><button type="button" class="burger" id="burger" aria-label="Menu"><i class="ti-menu"></i></button><h1>' . h($title) . '</h1>';
    echo '<div class="me"><img src="' . h(avatar_url($admin)) . '" alt=""><span>' . h(trim($admin['firstname'] . ' ' . $admin['lastname'])) . '</span></div></header><main>';
    foreach ($_SESSION['flash'] ?? [] as $f) echo '<div class="flash ' . h($f[0]) . '">' . h($f[1]) . '</div>';
    // Compatibilité avec les anciens messages des autres scripts.
    foreach (['success' => 'ok', 'error' => 'err'] as $k => $c) {
        if (!empty($_SESSION[$k])) { echo '<div class="flash ' . $c . '">' . h($_SESSION[$k]) . '</div>'; unset($_SESSION[$k]); }
    }
    unset($_SESSION['flash']);
}
function admin_footer() { echo '</main></div><script src="js/panel.js"></script></body></html>'; }
