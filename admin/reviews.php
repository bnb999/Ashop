<?php
include 'includes/session.php';
include 'includes/header-admin.php';
$conn = $pdo->open();
$reviews = [];
try {
    $stmt = $conn->query('SELECT r.id, r.rating, r.comment, r.date, p.name AS product_name, u.firstname, u.lastname, u.email
        FROM review r LEFT JOIN products p ON p.id = r.product_id
        LEFT JOIN users u ON u.id = r.user_id ORDER BY r.date DESC');
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
}
$pdo->close();
?>
<div>
    <?php include 'includes/sidebar.php'; ?>
    <div class="content">
        <?php include 'includes/topbar.php'; ?>
        <main class="main-content">
            <h1>Modération des avis</h1>
            <?php if (!empty($_SESSION['success'])): ?><div class="market-notice"><?php echo htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success']); ?></div><?php endif; ?>
            <div class="market-table-wrap">
                <table class="market-table">
                    <thead><tr><th>Produit</th><th>Auteur</th><th>Note</th><th>Commentaire public</th><th>Date</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($reviews as $review): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($review['product_name'] ?? 'Produit supprimé', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars(trim(($review['firstname'] ?? '') . ' ' . ($review['lastname'] ?? '')) . ' · ' . ($review['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo (int)$review['rating']; ?>/5</td>
                            <td><?php echo nl2br(htmlspecialchars($review['comment'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')); ?></td>
                            <td><?php echo htmlspecialchars($review['date'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><form method="post" action="review_delete.php" onsubmit="return confirm('Supprimer définitivement cet avis ?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="id" value="<?php echo (int)$review['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                            </form></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$reviews): ?><tr><td colspan="6">Aucun avis enregistré.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
</body>
</html>
