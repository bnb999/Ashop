<?php
include 'includes/session.php';
header('Content-Type: application/json; charset=utf-8');

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$output = ['list' => '', 'count' => 0, 'average' => 0];

if ($productId === false || $productId === null || $productId < 1) {
    http_response_code(400);
    $output['message'] = 'Produit invalide.';
} else {
    try {
        $userColumns = $db->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $avatarColumn = in_array('picture', $userColumns, true) ? 'picture' : 'photo';
        $sql = 'SELECT r.rating, r.comment, r.date, u.firstname, u.lastname, u.' . $avatarColumn . ' AS user_photo
            FROM review r LEFT JOIN users u ON r.user_id = u.id
            WHERE r.product_id = :product_id ORDER BY r.id DESC';
        $stmt = $db->prepare($sql);
        $stmt->execute(['product_id' => $productId]);
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $output['count'] = count($reviews);

        $summary = $db->prepare('SELECT COALESCE(AVG(rating), 0) FROM review WHERE product_id = :product_id');
        $summary->execute(['product_id' => $productId]);
        $output['average'] = round((float) $summary->fetchColumn(), 1);

        $escape = static function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        foreach ($reviews as $review) {
            $rating = max(1, min(5, (int) $review['rating']));
            $percent = $rating * 20;
            $author = trim(($review['firstname'] ?? '') . ' ' . ($review['lastname'] ?? ''));
            if ($author === '') {
                $author = 'Client';
            }
            $picture = !empty($review['user_photo']) ? basename($review['user_photo']) : 'avatar-profile.jpg';
            $date = (string) $review['date'];
            $dateTime = strtotime($date);

            $output['list'] .= "<li class='review-item'><div class='comment_container'>"
                . "<img alt='' src='images/users/" . $escape($picture) . "' class='avatar avatar-60 photo' height='60' width='60'>"
                . "<div class='comment-text'><div class='star-rating' aria-label='Note " . $rating . " sur 5'>"
                . "<span style='width:" . $percent . "%'><span class='rating-number'>" . $rating . "</span> sur 5</span></div>"
                . "<p class='meta'><strong class='review__author'>" . $escape($author) . "</strong> – "
                . "<time class='review__published-date' datetime='" . $escape($dateTime ? date('c', $dateTime) : $date) . "'>" . $escape($date) . "</time></p>"
                . "<div class='description'><p>" . nl2br($escape($review['comment'])) . "</p></div></div></div></li>";
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);
        $output['message'] = 'Impossible de charger les avis pour le moment.';
    }
}

$db = null;
echo json_encode($output, JSON_INVALID_UTF8_SUBSTITUTE);
?>