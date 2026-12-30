<?php
	require_once __DIR__ . '/../../includes/sanitize.php';
	clean_post();
	require_once __DIR__ . '/../../includes/ui.php';
	include 'includes/connect.php';
	session_start();
require_once __DIR__ . '/../../includes/visits.php';
visit_track($db);



	if(isset($_SESSION['id'])){
	

		try{
			$stmt = $db->prepare("SELECT * FROM users WHERE id=:id");
			$stmt->execute(['id'=>$_SESSION['id']]);
			$user = $stmt->fetch();
			if (!$user || (isset($user['is_suspended']) && (int)$user['is_suspended'] === 1)) {
				session_unset();
				session_destroy();
				$user = null;
			}
		}
		catch(PDOException $e){
			echo "There is some problem in connection: " . $e->getMessage();
		}
	}
?>
	