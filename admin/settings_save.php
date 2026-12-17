<?php
include 'includes/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    exit('Demande invalide.');
}

$commission = filter_input(INPUT_POST, 'commission_percent', FILTER_VALIDATE_FLOAT);
if ($commission === false || $commission === null || $commission < 0 || $commission > 30) {
    $_SESSION['error'] = 'La commission doit être comprise entre 0 et 30 %.';
} else {
    $conn = $pdo->open();
    try {
        $stmt = $conn->prepare("INSERT INTO marketplace_settings (setting_key, setting_value)
            VALUES ('commission_percent', :value)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute(['value' => number_format($commission, 2, '.', '')]);
        $_SESSION['success'] = 'Commission mise à jour. Elle sera appliquée aux nouvelles commandes.';
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $_SESSION['error'] = 'Appliquez d’abord la migration 002_algeria_marketplace.sql.';
    }
    $pdo->close();
}

header('Location: admin.php');
exit();
?>
