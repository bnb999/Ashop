<?php
/** Tables et colonnes attendues par le site. La réparation ajoute uniquement ce qui manque. */
function schema_definition()
{
    return [
        'users' => ['id' => null, 'username' => "VARCHAR(100) DEFAULT ''", 'email' => "VARCHAR(190) DEFAULT ''", 'password' => "VARCHAR(255) DEFAULT ''",
            'type' => 'INT NOT NULL DEFAULT 3', 'firstname' => "VARCHAR(80) DEFAULT ''", 'lastname' => "VARCHAR(80) DEFAULT ''", 'address' => "VARCHAR(200) DEFAULT ''",
            'contact_info' => "VARCHAR(40) DEFAULT ''", 'gender' => "VARCHAR(10) DEFAULT ''", 'photo' => "VARCHAR(200) DEFAULT ''", 'picture' => "VARCHAR(200) DEFAULT ''",
            'is_suspended' => 'TINYINT(1) NOT NULL DEFAULT 0', 'wilaya_code' => 'CHAR(2) DEFAULT NULL',
            'email_verified' => 'TINYINT(1) NOT NULL DEFAULT 1', 'phone_verified' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'postal' => "VARCHAR(20) DEFAULT ''", 'address2' => "VARCHAR(200) DEFAULT ''", 'city' => "VARCHAR(80) DEFAULT ''", 'state' => "VARCHAR(80) DEFAULT ''", 'country' => "VARCHAR(80) DEFAULT ''"],
        'category' => ['id' => null, 'name' => 'VARCHAR(100)'],
        'products' => ['id' => null, 'category_id' => 'INT DEFAULT 0', 'name' => 'VARCHAR(150)', 'description' => 'TEXT', 'price' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
            'slug' => 'VARCHAR(190)', 'owner_id' => 'INT DEFAULT NULL', 'quantity' => 'INT NOT NULL DEFAULT 1', 'photo' => "VARCHAR(200) DEFAULT ''",
            'photo1' => 'VARCHAR(200) DEFAULT NULL', 'photo2' => 'VARCHAR(200) DEFAULT NULL',
            'weight' => "VARCHAR(40) DEFAULT ''", 'dimensions' => "VARCHAR(60) DEFAULT ''", 'colors' => "VARCHAR(100) DEFAULT ''", 'model' => "VARCHAR(100) DEFAULT ''",
            'date_view' => 'DATE DEFAULT NULL', 'counter' => 'INT NOT NULL DEFAULT 0', 'sold_cmp' => 'INT NOT NULL DEFAULT 0', 'total_rating' => 'INT NOT NULL DEFAULT 0',
            'publication_date' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'],
        'cart' => ['id' => null, 'user_id' => 'INT NOT NULL', 'product_id' => 'INT NOT NULL', 'quantity' => 'INT NOT NULL DEFAULT 1'],
        'orders' => ['id' => null, 'user_id' => 'INT NOT NULL', 'product_id' => 'INT NOT NULL', 'quantity' => 'INT NOT NULL DEFAULT 1'],
        'wishlist' => ['id' => null, 'user_id' => 'INT NOT NULL', 'product_id' => 'INT NOT NULL'],
        'coupons' => ['id' => null, 'coupon_code' => 'VARCHAR(40) NOT NULL', 'discount' => 'DECIMAL(5,2) NOT NULL DEFAULT 0', 'product_id' => 'INT NOT NULL',
            'usage_limit' => 'INT NOT NULL DEFAULT 1', 'time_used' => 'INT NOT NULL DEFAULT 0', 'start_time' => 'DATETIME DEFAULT NULL', 'end_time' => 'DATETIME DEFAULT NULL'],
        'signups' => ['id' => null, 'signup_email_address' => 'VARCHAR(190) NOT NULL', 'signup_date' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
            'token' => 'CHAR(32) DEFAULT NULL', 'confirmed' => 'TINYINT(1) NOT NULL DEFAULT 0', 'last_product_id' => 'INT NOT NULL DEFAULT 0', 'last_sent_at' => 'DATETIME DEFAULT NULL'],
        'review' => ['id' => null, 'product_id' => 'INT', 'user_id' => 'INT', 'rating' => 'INT NOT NULL DEFAULT 5', 'comment' => 'TEXT', 'date' => 'DATETIME DEFAULT CURRENT_TIMESTAMP'],
        'placed_orders' => ['order_id' => null, 'order_name' => "VARCHAR(150) DEFAULT ''", 'order_email' => "VARCHAR(190) DEFAULT ''", 'order_status' => 'INT NOT NULL DEFAULT 1',
            'coupon_used' => 'VARCHAR(40) DEFAULT NULL', 'order_notes' => 'TEXT', 'payment_method' => 'VARCHAR(40) DEFAULT NULL', 'order_date' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
            'buyer_id' => 'INT DEFAULT NULL', 'billing_wilaya_code' => 'CHAR(2) DEFAULT NULL', 'delivery_method' => "VARCHAR(32) NOT NULL DEFAULT 'yalidine_manual'",
            'yalidine_tracking_code' => 'VARCHAR(100) DEFAULT NULL', 'subtotal_amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
            'commission_amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0', 'currency' => "CHAR(3) NOT NULL DEFAULT 'DZD'",
            'stock_reserved' => 'TINYINT(1) NOT NULL DEFAULT 0'],
        'orders_items' => ['order_id' => 'INT NOT NULL DEFAULT 0', 'product_id' => 'INT NOT NULL DEFAULT 0', 'quantity' => 'INT NOT NULL DEFAULT 1', 'usedcoupon_code' => 'VARCHAR(40) DEFAULT NULL',
            'unit_price' => 'DECIMAL(12,2) DEFAULT NULL', 'commission_percent' => 'DECIMAL(5,2) NOT NULL DEFAULT 5.00', 'commission_amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0'],
        'contact' => ['id' => null, 'name' => 'VARCHAR(100)', 'subject' => 'VARCHAR(150)', 'email' => 'VARCHAR(190)', 'phone' => 'VARCHAR(40)', 'message' => 'TEXT',
            'is_read' => 'TINYINT(1) NOT NULL DEFAULT 0', 'created_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP'],
        'marketplace_settings' => ['setting_key' => 'VARCHAR(64) NOT NULL PRIMARY KEY', 'setting_value' => 'VARCHAR(255) NOT NULL'],
        'otp_codes' => ['id' => null, 'user_id' => 'INT NOT NULL', 'channel' => 'VARCHAR(10) NOT NULL', 'target' => "VARCHAR(190) NOT NULL DEFAULT ''",
            'code_hash' => 'CHAR(64) NOT NULL', 'attempts' => 'INT NOT NULL DEFAULT 0', 'expires_at' => 'DATETIME NOT NULL', 'used_at' => 'DATETIME DEFAULT NULL',
            'created_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP'],
        'password_resets' => ['token_hash' => 'CHAR(64) NOT NULL PRIMARY KEY', 'email' => 'VARCHAR(255) NOT NULL', 'expires_at' => 'DATETIME NOT NULL'],
        'wallet_transactions' => ['id' => null, 'user_id' => 'INT NOT NULL', 'kind' => 'VARCHAR(10) NOT NULL', 'amount' => 'DECIMAL(12,2) NOT NULL',
            'method' => 'VARCHAR(30) NOT NULL', 'reference' => "VARCHAR(100) NOT NULL DEFAULT ''", 'receipt' => 'VARCHAR(100) DEFAULT NULL', 'order_id' => 'INT DEFAULT NULL',
            'status' => "VARCHAR(10) NOT NULL DEFAULT 'pending'", 'created_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'processed_at' => 'DATETIME DEFAULT NULL'],
        'chat_messages' => ['id' => null, 'product_id' => 'INT NOT NULL', 'sender_id' => 'INT NOT NULL', 'receiver_id' => 'INT NOT NULL', 'body' => 'TEXT NOT NULL',
            'created_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'read_at' => 'DATETIME DEFAULT NULL'],
    ];
}
/** null dans la définition = identifiant auto-incrémenté. */
function schema_columns(PDO $db, $table)
{
    try { return array_map('strtolower', $db->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN)); }
    catch (PDOException $e) { return []; }
}
function schema_missing(PDO $db)
{
    $missing = [];
    foreach (schema_definition() as $table => $cols) {
        $have = schema_columns($db, $table);
        $need = array_values(array_diff(array_keys($cols), $have));
        if ($need) $missing[$table] = ['new' => !$have, 'columns' => $need];
    }
    return $missing;
}
/** Index des colonnes les plus recherchées : pages plus rapides quand la base grossit. */
function schema_indexes(PDO $db)
{
    $wanted = [
        'products' => ['owner_id', 'category_id', 'slug'],
        'orders_items' => ['order_id', 'product_id'],
        'placed_orders' => ['buyer_id'],
        'wallet_transactions' => ['user_id'],
        'cart' => ['user_id'],
        'users' => ['email'],
    ];
    foreach ($wanted as $table => $columns) {
        try {
            // Déjà indexée (en première position d'un index) : on ne crée pas de doublon.
            $have = [];
            foreach ($db->query("SHOW INDEX FROM `$table`")->fetchAll(PDO::FETCH_ASSOC) as $i) {
                if ((int) $i['Seq_in_index'] === 1) $have[] = $i['Column_name'];
            }
            foreach (array_diff($columns, $have) as $c) $db->exec("ALTER TABLE `$table` ADD INDEX `idx_$c` (`$c`)");
        } catch (PDOException $e) {
            error_log("index $table : " . $e->getMessage()); // colonne TEXT ou table absente : sans gravité
        }
    }
}

function schema_repair(PDO $db)
{
    $errors = [];
    $def = schema_definition();
    foreach (schema_missing($db) as $table => $info) {
        $parts = [];
        foreach ($info['columns'] as $c) {
            $type = $def[$table][$c] ?? 'INT AUTO_INCREMENT PRIMARY KEY';
            $parts[$c] = "`$c` $type";
        }
        try {
            if ($info['new']) $db->exec("CREATE TABLE `$table` (" . implode(', ', $parts) . ') DEFAULT CHARSET=utf8mb4');
            else foreach ($parts as $p) $db->exec("ALTER TABLE `$table` ADD COLUMN $p");
        } catch (PDOException $e) {
            $errors[] = "$table : " . $e->getMessage();
        }
    }
    try {
        $db->exec("INSERT IGNORE INTO marketplace_settings VALUES ('commission_percent','5'),('currency','DZD'),('country','DZ')");
    } catch (PDOException $e) {
        $errors[] = $e->getMessage();
    }
    schema_indexes($db);
    try {
        require_once __DIR__ . '/sanitize.php';
        clean_database($db);
    } catch (PDOException $e) {
        $errors[] = $e->getMessage();
    }
    return $errors;
}
