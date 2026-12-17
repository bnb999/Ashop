<?php
	include 'includes/session.php';
	include 'includes/slugify.php';

	if(isset($_POST['add'])){
		$name = $_POST['name'];
		$slug = slugify($name);
		$category = $_POST['category'];
		$price = $_POST['price'];
		$description = $_POST['description'];
		$filename = $_FILES['photo']['name'] ?? '';
		if (!is_numeric($price) || (float)$price < 0 || trim($name) === '') {
			$_SESSION['error'] = 'Nom et prix DZD valides requis.';
			header('location: product.php');
			exit();
		}

		$conn = $pdo->open();

		$stmt = $conn->prepare("SELECT *, COUNT(*) AS numrows FROM products WHERE slug=:slug");
		$stmt->execute(['slug'=>$slug]);
		$row = $stmt->fetch();

		if($row['numrows'] > 0){
			$_SESSION['error'] = 'Product already exist';
		}
		else{
			if(!empty($filename)){
				$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
				$imageInfo = @getimagesize($_FILES['photo']['tmp_name']);
				$mime = $imageInfo['mime'] ?? '';
				if (!isset($allowed[$mime]) || $_FILES['photo']['size'] > 5 * 1024 * 1024) {
					$_SESSION['error'] = 'Photo invalide (JPG, PNG ou WEBP, 5 Mo maximum).';
					$pdo->close();
					header('location: product.php');
					exit();
				}
				$new_filename = $slug.'_'.bin2hex(random_bytes(5)).'.'.$allowed[$mime];
				if (!move_uploaded_file($_FILES['photo']['tmp_name'], '../images/items/'.$new_filename)) {
					$_SESSION['error'] = 'Impossible d’enregistrer la photo.';
					$pdo->close();
					header('location: product.php');
					exit();
				}
			}
			else{
				$new_filename = '';
			}

			try{
				$stmt = $conn->prepare("INSERT INTO products (category_id, name, description, slug, price, photo) VALUES (:category, :name, :description, :slug, :price, :photo)");
				$stmt->execute(['category'=>$category, 'name'=>$name, 'description'=>$description, 'slug'=>$slug, 'price'=>$price, 'photo'=>$new_filename]);
				$_SESSION['success'] = 'User added successfully';

			}
			catch(PDOException $e){
				$_SESSION['error'] = $e->getMessage();
			}
		}

		$pdo->close();
	}
	else{
		$_SESSION['error'] = 'Fill up product form first';
	}

	header('location: product.php');

?>