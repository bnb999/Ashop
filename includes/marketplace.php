<?php
/** Shared marketplace helpers. Include after a PDO connection is available. */
if (!function_exists('format_dzd')) {
    function format_dzd($amount)
    {
        return number_format((float) $amount, 2, ',', ' ') . ' دج';
    }
}

if (!function_exists('get_marketplace_commission')) {
    function get_marketplace_commission(PDO $db)
    {
        try {
            $stmt = $db->prepare("SELECT setting_value FROM marketplace_settings WHERE setting_key = 'commission_percent' LIMIT 1");
            $stmt->execute();
            $value = $stmt->fetchColumn();
            if ($value !== false && is_numeric($value)) {
                return max(0, min(30, (float) $value));
            }
        } catch (PDOException $e) {
            // Older local databases can run in read-only compatibility mode until migrations are applied.
        }
        return 5.0;
    }
}

if (!function_exists('algeria_wilayas')) {
    function algeria_wilayas()
    {
        static $wilayas;
        if ($wilayas === null) {
            $wilayas = require __DIR__ . '/algeria_wilayas.php';
        }
        return $wilayas;
    }
}
