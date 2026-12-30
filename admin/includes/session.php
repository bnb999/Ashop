<?php
	require_once __DIR__ . '/../../includes/sanitize.php';
	clean_post();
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

	// Base incomplète : on propose la réparation au lieu d'une erreur SQL.
	require_once __DIR__ . '/../../includes/schema.php';
	require_once __DIR__ . '/../../includes/ui.php';
	if (basename($_SERVER['SCRIPT_NAME']) !== 'setup.php' && schema_missing($conn)) {
		header('location: setup.php');
		exit();
	}
?>