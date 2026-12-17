<?php
include 'includes/session.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$file = $_FILES['photo'] ?? null;
if (!$id || !$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
    $_SESSION['error'] = 'Choisissez une image valide (5 Mo maximum).';
    header('Location: product.php');
    exit();
}

$info = @getimagesize($file['tmp_name']);
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$mime = $info['mime'] ?? '';
if (!isset($extensions[$mime])) {
    $_SESSION['error'] = 'Formats autorisés : JPG, PNG ou WEBP.';
    header('Location: product.php');
    exit();
}

$conn = $pdo->open();
try {
    $stmt = $conn->prepare('SELECT slug FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $slug = $stmt->fetchColumn();
    if (!$slug) {
        throw new RuntimeException('Produit introuvable.');
    }

    $filename = preg_replace('/[^a-zA-Z0-9_-]/', '', $slug) . '_' . bin2hex(random_bytes(5)) . '.' . $extensions[$mime];
    $target = dirname(__DIR__) . '/images/items/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('Impossible d’enregistrer la photo.');
    }

    $stmt = $conn->prepare('UPDATE products SET photo = :photo WHERE id = :id');
    $stmt->execute(['photo' => $filename, 'id' => $id]);
    $_SESSION['success'] = 'Photo du produit mise à jour.';
} catch (Throwable $e) {
    error_log($e->getMessage());
    $_SESSION['error'] = 'La photo n’a pas pu être mise à jour.';
}
$pdo->close();
header('Location: product.php');
exit();
?>
