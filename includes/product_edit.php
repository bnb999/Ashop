<?php
/**
 * Modification d'une annonce par son vendeur.
 * Titre, description, prix, catégorie et photos restent « en attente » jusqu'à la validation
 * de l'équipe ; l'annonce en ligne ne change pas entre-temps.
 * La quantité (stock) s'applique tout de suite : elle bouge à chaque vente.
 */
require_once __DIR__ . '/sanitize.php';
require_once __DIR__ . '/images.php';

const PRODUCT_EDIT_FIELDS = ['name', 'description', 'price', 'category_id', 'photo', 'photo1', 'photo2'];

/** À appeler hors transaction (CREATE TABLE valide la transaction en cours). */
function product_edit_install(PDO $db)
{
    static $done = false;
    if ($done) return;
    $db->exec("CREATE TABLE IF NOT EXISTS product_edits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        user_id INT NOT NULL,
        name VARCHAR(200) NOT NULL,
        description TEXT,
        price DECIMAL(12,2) NOT NULL,
        category_id INT NOT NULL,
        photo VARCHAR(200) DEFAULT NULL,
        photo1 VARCHAR(200) DEFAULT NULL,
        photo2 VARCHAR(200) DEFAULT NULL,
        status VARCHAR(10) NOT NULL DEFAULT 'pending',
        reason VARCHAR(300) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        processed_at DATETIME DEFAULT NULL,
        INDEX (product_id), INDEX (user_id), INDEX (status)
    ) DEFAULT CHARSET=utf8mb4");
    $done = true;
}

/** L'annonce si elle appartient à cet utilisateur, sinon null. */
function product_owned(PDO $db, $productId, $userId)
{
    $q = $db->prepare('SELECT * FROM products WHERE id = ? AND owner_id = ?');
    $q->execute([(int) $productId, (int) $userId]);
    return $q->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Dernière demande (en attente ou refusée) de chaque annonce du vendeur : [id annonce => ligne]. */
function product_edit_states(PDO $db, $userId)
{
    product_edit_install($db);
    $q = $db->prepare("SELECT * FROM product_edits WHERE user_id = ? AND status <> 'approved' ORDER BY id");
    $q->execute([(int) $userId]);
    $out = [];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) $out[(int) $row['product_id']] = $row;
    return $out;
}

/**
 * @param array $in    champs saisis (name, description en texte brut, price, category_id, quantity,
 *                     quantity_before, remove_photo1, remove_photo2) ; les absents ne changent pas
 * @param array $files nouvelles photos, indexées par 'photo', 'photo1', 'photo2' (format $_FILES)
 * @return array ['error' => texte ou '', 'pending' => bool]
 */
function product_edit_submit(PDO $db, $productId, $userId, array $in, array $files = [])
{
    product_edit_install($db);
    $fail = fn($msg) => ['error' => $msg, 'pending' => false];
    $product = product_owned($db, $productId, $userId);
    if (!$product) return $fail('Annonce introuvable.');

    $state = product_edit_states($db, $userId)[(int) $productId] ?? null;
    $waiting = $state && $state['status'] === 'pending';
    // On repart de la demande en attente pour ne pas perdre les changements déjà envoyés.
    $new = [];
    foreach (PRODUCT_EDIT_FIELDS as $f) $new[$f] = ($waiting ? $state[$f] : $product[$f]) ?: null;

    if (isset($in['name'])) {
        $new['name'] = clean_label(mb_substr(trim((string) $in['name']), 0, 150, 'UTF-8'));
        if (mb_strlen($new['name']) < 3) return $fail('Le titre doit contenir au moins 3 caractères.');
    }
    if (isset($in['description'])) {
        $text = clean_body(mb_substr(trim((string) $in['description']), 0, 5000, 'UTF-8'));
        if ($text === '') return $fail('La description est obligatoire.');
        // Même texte qu'avant : on garde la valeur enregistrée pour ne pas créer de faux changement.
        $plain = fn($s) => trim(str_replace("\r", '', html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($plain($text) !== $plain($new['description'])) $new['description'] = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
    if (isset($in['price'])) {
        $price = str_replace([' ', ','], ['', '.'], (string) $in['price']);
        if (!is_numeric($price) || $price <= 0 || $price > 100000000) return $fail('Prix invalide.');
        $new['price'] = $price;
    }
    if (isset($in['category_id'])) {
        $c = $db->prepare('SELECT id FROM category WHERE id = ?');
        $c->execute([(int) $in['category_id']]);
        if (!$c->fetch()) return $fail('Catégorie invalide.');
        $new['category_id'] = (int) $in['category_id'];
    }
    $qty = null;
    if (isset($in['quantity'])) {
        $qty = filter_var($in['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]);
        if ($qty === false) return $fail('Quantité invalide (0 à 999).');
        // Valeur non touchée dans le formulaire : on n'écrase pas une vente faite entre-temps.
        if (isset($in['quantity_before']) && (int) $in['quantity_before'] === $qty) $qty = null;
    }
    foreach (['photo1', 'photo2'] as $slot) {
        if (!empty($in["remove_$slot"])) $new[$slot] = null;
    }
    foreach (['photo', 'photo1', 'photo2'] as $slot) {
        if (empty($files[$slot]['tmp_name'])) continue;
        $saved = square_image($files[$slot], __DIR__ . '/../images/items');
        if (!$saved) return $fail('Photo invalide (JPG, PNG ou WEBP, 5 Mo maximum).');
        $new[$slot] = $saved;
    }

    if ($qty !== null) {
        $db->prepare('UPDATE products SET quantity = ? WHERE id = ?')->execute([$qty, (int) $productId]);
    }

    $changed = false;
    foreach (PRODUCT_EDIT_FIELDS as $f) {
        $old = (string) $product[$f];
        if ($f === 'price' ? (float) $old !== (float) $new[$f] : $old !== (string) $new[$f]) $changed = true;
    }
    // Une nouvelle demande remplace la précédente (en attente ou refusée).
    $db->prepare("DELETE FROM product_edits WHERE product_id = ? AND status <> 'approved'")->execute([(int) $productId]);
    if (!$changed) return ['error' => '', 'pending' => false];

    $values = [(int) $productId, (int) $userId];
    foreach (PRODUCT_EDIT_FIELDS as $f) $values[] = $new[$f];
    $db->prepare('INSERT INTO product_edits (product_id, user_id, ' . implode(', ', PRODUCT_EDIT_FIELDS) . ')
        VALUES (?,?,?,?,?,?,?,?,?)')->execute($values);
    return ['error' => '', 'pending' => true];
}

/**
 * Décision de l'équipe. Retourne false si la demande n'est plus en attente
 * (déjà traitée, ou remplacée par le vendeur entre-temps).
 */
function product_edit_decide(PDO $db, $editId, $approve, $reason = '')
{
    product_edit_install($db);
    $db->beginTransaction();
    try {
        $q = $db->prepare("SELECT * FROM product_edits WHERE id = ? AND status = 'pending' FOR UPDATE");
        $q->execute([(int) $editId]);
        $edit = $q->fetch(PDO::FETCH_ASSOC);
        if (!$edit) {
            $db->rollBack();
            return false;
        }
        if ($approve) {
            $set = implode(', ', array_map(fn($f) => "$f = ?", PRODUCT_EDIT_FIELDS));
            $values = array_map(fn($f) => $edit[$f], PRODUCT_EDIT_FIELDS);
            $values[] = (int) $edit['product_id'];
            $db->prepare("UPDATE products SET $set WHERE id = ?")->execute($values);
        }
        $db->prepare('UPDATE product_edits SET status = ?, reason = ?, processed_at = NOW() WHERE id = ?')
            ->execute([$approve ? 'approved' : 'rejected', mb_substr(clean_label(trim((string) $reason)), 0, 300), (int) $editId]);
        $db->commit();
        return true;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

/** Suppression par le vendeur : une annonce déjà commandée est seulement retirée de la vente. */
function product_remove(PDO $db, $productId, $userId)
{
    product_edit_install($db);
    if (!product_owned($db, $productId, $userId)) return null;
    $db->prepare('DELETE FROM product_edits WHERE product_id = ?')->execute([(int) $productId]);
    $db->prepare('DELETE FROM cart WHERE product_id = ?')->execute([(int) $productId]);
    $q = $db->prepare('SELECT COUNT(*) FROM orders_items WHERE product_id = ?');
    $q->execute([(int) $productId]);
    if ($q->fetchColumn()) {
        $db->prepare('UPDATE products SET quantity = 0 WHERE id = ?')->execute([(int) $productId]);
        return 'withdrawn';
    }
    $db->prepare('DELETE FROM products WHERE id = ?')->execute([(int) $productId]);
    return 'deleted';
}
