<?php
/**
 * Neutralise les caractères qui permettent d'injecter du HTML / JavaScript (XSS)
 * dans les textes saisis par les utilisateurs. Les accents et l'arabe ne changent pas.
 */
if (!function_exists('clean_label')) {
    /** Titres, noms, adresses : utilisés aussi dans des attributs HTML. */
    function clean_label($s) { return strtr((string) $s, ['<' => '‹', '>' => '›', '"' => '”', "'" => '’']); }
    /** Textes longs : descriptions, commentaires. */
    function clean_body($s) { return strtr((string) $s, ['<' => '‹', '>' => '›']); }

    function clean_post()
    {
        $labels = ['name', 'prod_name', 'prod_nam', 'newprod_name', 'firstname', 'lastname', 'fname', 'lname', 'username',
            'company_name', 'town', 'address', 'address-1', 'address-2', 'country_name', 'newprod_model', 'newprod_colors'];
        $bodies = ['description', 'prod_desc', 'newprod_desc', 'comment', 'order_notes'];
        foreach ($labels as $k) if (isset($_POST[$k]) && is_string($_POST[$k])) $_POST[$k] = clean_label($_POST[$k]);
        foreach ($bodies as $k) if (isset($_POST[$k]) && is_string($_POST[$k])) $_POST[$k] = clean_body($_POST[$k]);
    }

    /** Nettoie les textes déjà enregistrés (exécuté par la mise à jour de la base). */
    function clean_database(PDO $db)
    {
        $plan = ['products' => ['id', ['name' => 'clean_label', 'description' => 'clean_body']],
            'users' => ['id', ['firstname' => 'clean_label', 'lastname' => 'clean_label', 'username' => 'clean_label', 'address' => 'clean_label']],
            'review' => ['id', ['comment' => 'clean_body']]];
        foreach ($plan as $table => [$key, $cols]) {
            foreach ($cols as $col => $fn) {
                $rows = $db->query("SELECT `$key`, `$col` FROM `$table` WHERE `$col` LIKE '%<%' OR `$col` LIKE '%>%'"
                    . ($fn === 'clean_label' ? " OR `$col` LIKE '%\"%' OR `$col` LIKE '%''%'" : ''))->fetchAll(PDO::FETCH_NUM);
                $u = $db->prepare("UPDATE `$table` SET `$col` = ? WHERE `$key` = ?");
                foreach ($rows as [$id, $value]) $u->execute([$fn($value), $id]);
            }
        }
    }
}
