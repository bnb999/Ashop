<?php
include 'includes/session.php';
header('Content-Type: application/json; charset=utf-8');

$output = ['error' => true, 'message' => 'Impossible de publier cet avis.'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    $output['message'] = 'Méthode non autorisée.';
} elseif (!isset($_SESSION['id'], $user['id'])) {
    http_response_code(401);
    $output['message'] = 'Connectez-vous pour publier un avis.';
} else {
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $productId = filter_input(INPUT_POST, 'prodid', FILTER_VALIDATE_INT);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating === false || $rating === null || $rating < 1 || $rating > 5) {
        $output['message'] = 'Choisissez une note entre 1 et 5 étoiles.';
    } elseif ($productId === false || $productId === null || $productId < 1) {
        $output['message'] = 'Produit invalide.';
    } elseif ($comment === '' || strlen($comment) > 5000) {
        $output['message'] = 'Le commentaire est obligatoire et ne doit pas dépasser 5 000 caractères.';
    } else {
        try {
            $stmt = $db->prepare('SELECT id FROM products WHERE id = :id');
            $stmt->execute(['id' => $productId]);
            if (!$stmt->fetchColumn()) {
                $output['message'] = 'Produit introuvable.';
            } else {
                $stmt = $db->prepare('SELECT id FROM review WHERE product_id = :product_id AND user_id = :user_id');
                $stmt->execute(['product_id' => $productId, 'user_id' => $user['id']]);
                if ($stmt->fetchColumn()) {
                    $output['message'] = 'Vous avez déjà publié un avis pour ce produit.';
                } else {
                    $stmt = $db->prepare('INSERT INTO review (rating, comment, user_id, date, product_id) VALUES (:rating, :comment, :user_id, :date, :product_id)');
                    $stmt->execute([
                        'rating' => $rating,
                        'comment' => $comment,
                        'user_id' => $user['id'],
                        'date' => date('Y-m-d H:i:s'),
                        'product_id' => $productId,
                    ]);
                    $output = ['error' => false, 'message' => 'Votre avis a été publié.'];
                }
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            $output['message'] = 'Une erreur est survenue pendant la publication de votre avis.';
        }
    }
}

$db = null;
echo json_encode($output, JSON_INVALID_UTF8_SUBSTITUTE);
?>