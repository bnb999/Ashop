<?php
include 'includes/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    exit('Demande invalide.');
}

$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$status = filter_input(INPUT_POST, 'order_status', FILTER_VALIDATE_INT);
$tracking = trim($_POST['yalidine_tracking_code'] ?? '');
if (!$orderId || !in_array($status, [1, 2, 3, 4], true) || strlen($tracking) > 100) {
    $_SESSION['error'] = 'Informations de commande invalides.';
    header('Location: orders.php');
    exit();
}

$conn = $pdo->open();
try {
    require_once __DIR__ . '/../includes/stock.php';
    stock_set_status($conn, $orderId, $status);
    $stmt = $conn->prepare('UPDATE placed_orders SET yalidine_tracking_code = :tracking WHERE order_id = :id');
    $stmt->execute(['tracking' => $tracking !== '' ? $tracking : null, 'id' => $orderId]);
    $_SESSION['success'] = 'Commande et suivi mis à jour.';
} catch (StockError | WalletError $e) {
    $_SESSION['error'] = $e->getMessage();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $_SESSION['error'] = 'Appliquez la migration 002 avant de modifier le suivi Yalidine.';
}
$pdo->close();
header('Location: orders.php');
exit();
?>
