<?php
/**
 * Langues (français, arabe, anglais) et barre d'actions.
 * La page est traduite à la sortie : les textes connus de lang.php sont remplacés.
 */
if (!defined('UI_LOADED')) {
    define('UI_LOADED', true);
    $uiLang = $_GET['lang'] ?? ($_COOKIE['lang'] ?? 'fr');
    if (!in_array($uiLang, ['fr', 'ar', 'en'], true)) $uiLang = 'fr';
    if (isset($_GET['lang']) && !headers_sent()) setcookie('lang', $uiLang, time() + 31536000, '/');

    function ui_key($text)
    {
        return mb_strtolower(trim(preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    }
    function ui_translate($html, $lang)
    {
        static $map = [];
        if (!isset($map[$lang])) {
            $col = ['fr' => 0, 'ar' => 1, 'en' => 2][$lang];
            foreach (require __DIR__ . '/lang.php' as $row) {
                foreach ($row as $variant) $map[$lang][ui_key($variant)] = $row[$col];
            }
        }
        $dict = $map[$lang];
        $tr = static function ($text) use ($dict) {
            $key = ui_key($text);
            if ($key === '' || !isset($dict[$key])) return $text;
            preg_match('/^(\s*).*?(\s*)$/su', $text, $m);
            return ($m[1] ?? '') . htmlspecialchars($dict[$key], ENT_NOQUOTES, 'UTF-8') . ($m[2] ?? '');
        };
        // Scripts, styles, zones de saisie et contenus des utilisateurs (data-raw) restent intacts.
        $parts = preg_split('~(<script\b.*?</script>|<style\b.*?</style>|<textarea\b.*?</textarea>|<(\w+)[^>]*\bdata-raw\b[^>]*>.*?</\2>|<[^>]+>)~isu', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) return $html;
        $out = ''; $n = count($parts);
        for ($i = 0; $i < $n; $i++) {
            $part = $parts[$i];
            if ($part === '') continue;
            if ($part[0] !== '<') {
                // Le groupe capturé (nom de balise data-raw) suit son bloc : on l'ignore.
                if ($i > 0 && preg_match('~^<' . preg_quote($part, '~') . '\b[^>]*\bdata-raw\b~iu', $parts[$i - 1] ?? '')) continue;
                $out .= $tr($part);
                continue;
            }
            if (!preg_match('~^<(script|style|textarea)\b|\bdata-raw\b~i', $part)) {
                $attrs = preg_match('~^<input\b[^>]*type=["\']?(submit|button)~i', $part) ? 'placeholder|value|data-display' : 'placeholder|data-display';
                $part = preg_replace_callback('~\b(' . $attrs . ')=(["\'])(.*?)\2~su', fn($m) => $m[1] . '=' . $m[2] . str_replace(['"', "'"], ['&quot;', '&#39;'], $tr($m[3])) . $m[2], $part);
            }
            $out .= $part;
        }
        return $out;
    }
    function ui_bar($lang)
    {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $admin = (bool)preg_match('~/admin/[^/]*$~i', $script);
        $up = preg_match('~/(admin|customer)/[^/]*$~i', $script) ? '../' : '';
        $query = $_GET;
        $html = '<div class="ui-bar">';
        if (!$admin) {
            foreach (['vendre.php' => 'Déposer une annonce', 'chat.php' => 'Messages', 'wallet.php' => 'Portefeuille'] as $href => $label) {
                $html .= '<a href="' . $up . $href . '">' . $label . '</a>';
            }
        }
        foreach (['fr' => 'FR', 'ar' => 'ع', 'en' => 'EN'] as $code => $label) {
            $query['lang'] = $code;
            $html .= '<a class="ui-lang' . ($code === $lang ? ' on' : '') . '" data-raw href="?' . htmlspecialchars(http_build_query($query), ENT_QUOTES) . '">' . $label . '</a>';
        }
        return $html . '</div><style>.ui-bar{position:fixed;z-index:9999;inset-inline-end:10px;bottom:10px;display:flex;flex-wrap:wrap;justify-content:flex-end;gap:5px;max-width:calc(100vw - 20px);background:#0d0d0f;padding:6px;border-radius:14px;box-shadow:0 4px 18px #0004;direction:ltr}'
            . '.ui-bar a{color:#fff!important;text-decoration:none;font:600 13px/1 Poppins,Tahoma,sans-serif;padding:9px 11px;border-radius:9px}.ui-bar a:first-child:not(.ui-lang),.ui-bar a.on{background:#ffc400;color:#111!important}body{padding-bottom:64px}</style>';
    }
    ob_start(static function ($html) use ($uiLang) {
        // Les réponses AJAX (sans </body>) ne sont pas modifiées.
        if (stripos($html, '</body>') === false) return $html;
        $pos = strripos($html, '</body>');
        $html = substr($html, 0, $pos) . ui_bar($uiLang) . substr($html, $pos);
        $html = ui_translate($html, $uiLang);
        $dir = $uiLang === 'ar' ? 'rtl' : 'ltr';
        return preg_replace_callback('~<html\b[^>]*>~i', fn($m) => '<html lang="' . $uiLang . '" dir="' . $dir . '">', $html, 1);
    });
}
