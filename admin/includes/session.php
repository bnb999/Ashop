<?php
	include 'connn.php';
	session_start();

	if(!isset($_SESSION['admin']) || trim($_SESSION['admin']) == ''){
	      header('location: ../index.php');
		exit();
	}

	$conn = $pdo->open();

	$stmt = $conn->prepare("SELECT * FROM users WHERE id=:id");
	$stmt->execute(['id'=>$_SESSION['admin']]);
	$admin = $stmt->fetch();

	$pdo->close();

	if(!$admin || (int)$admin['type'] !== 1 || (isset($admin['is_suspended']) && (int)$admin['is_suspended'] === 1)){
		session_unset();
		session_destroy();
		header('location: ../index.php');
		exit();
	}
	$_SESSION['id'] = (int)$admin['id'];
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}

?>