<?php
	include 'includes/session.php';

	if(isset($_POST['edit'])){
		$id = $_POST['id'];
		$firstname = $_POST['firstname'];
		$lastname = $_POST['lastname'];
		$email = $_POST['email'];
		$address = $_POST['address'];
		$contact = $_POST['contact'];
		$type = filter_input(INPUT_POST, 'type', FILTER_VALIDATE_INT);
		if (!in_array($type, [2, 3, 4], true)) {
			$type = 3;
		}

		$conn = $pdo->open();
		try{
			$stmt = $conn->prepare("UPDATE users SET email=:email, firstname=:firstname, lastname=:lastname, address=:address, contact_info=:contact, type=:type WHERE id=:id AND type <> 1");
			$stmt->execute(['email'=>$email, 'firstname'=>$firstname, 'lastname'=>$lastname, 'address'=>$address, 'contact'=>$contact, 'type'=>$type, 'id'=>$id]);
			$_SESSION['success'] = 'User updated successfully';

		}
		catch(PDOException $e){
			$_SESSION['error'] = $e->getMessage();
		}
		

		$pdo->close();
	}
	else{
		$_SESSION['error'] = 'Fill up edit user form first';
	}

	header('location: user.php');

?>