<?php
include 'includes/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    exit('Demande invalide.');
}

$userId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$suspend = filter_input(INPUT_POST, 'suspend', FILTER_VALIDATE_INT);

if (!$userId || !in_array($suspend, [0, 1], true) || $userId === (int)$admin['id']) {
    $_SESSION['error'] = 'Action non autorisée.';
    header('Location: user.php');
    exit();
}

$conn = $pdo->open();
try {
    $stmt = $conn->prepare('UPDATE users SET is_suspended = :suspended WHERE id = :id AND type <> 1');
    $stmt->execute(['suspended' => $suspend, 'id' => $userId]);
    $_SESSION['success'] = $suspend ? 'Le compte a été suspendu.' : 'Le compte a été réactivé.';
} catch (PDOException $e) {
    error_log($e->getMessage());
    $_SESSION['error'] = 'Migration requise : appliquez database/migrations/002_algeria_marketplace.sql avant la modération.';
}
$pdo->close();
header('Location: user.php');
exit();
?>
