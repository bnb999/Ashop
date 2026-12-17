<?php
include 'includes/session.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    exit('Demande invalide.');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['error'] = 'Avis invalide.';
} else {
    $conn = $pdo->open();
    try {
        $stmt = $conn->prepare('DELETE FROM review WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $_SESSION['success'] = 'Avis supprimé.';
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $_SESSION['error'] = 'Impossible de supprimer cet avis.';
    }
    $pdo->close();
}
header('Location: reviews.php');
exit();
?>
