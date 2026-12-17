<?php
	include 'includes/session.php';
	$token = (string)($_GET['token'] ?? '');
	$email = '';
	try {
		$q = $db->prepare('SELECT email FROM password_resets WHERE token_hash = ? AND expires_at > NOW()');
		$q->execute([hash('sha256', $token)]);
		$email = (string)$q->fetchColumn();
	} catch (PDOException $e) {
		error_log($e->getMessage());
	}
	if ($token === '' || $email === '') {
		http_response_code(403);
		exit('Lien invalide ou expiré. <a href="forgotpass.php">Demander un nouveau lien</a>');
	}
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$password = $_POST['password'] ?? '';
		if (strlen($password) < 8) {
			$msg = 'Le mot de passe doit contenir au moins 8 caractères.';
		} elseif ($password !== ($_POST['confirmpassword'] ?? '')) {
			$msg = 'Les mots de passe ne correspondent pas.';
		} else {
			// Format attendu par la page de connexion actuelle.
			$hash = sha1(filter_var($password . '^%r8yuyg', FILTER_SANITIZE_STRING));
			$db->prepare('UPDATE users SET password = ? WHERE email = ?')->execute([$hash, $email]);
			$db->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
			header('Location: login.php');
			exit();
		}
	}
	$email = htmlspecialchars($email, ENT_QUOTES);
?>
<!DOCTYPE html>
	<html>
		<head>
			<title>Reset Password | ShopMeex Online Store</title>
			<?php include 'includes/header.php'; ?>

			<!-- End Header -->

			<!-- Start Account -->

			<div class="breadcrumbs">
				<div class="container">
					<div class="wrapper">
						<div class="col-35">
							<div class="bread-inner">
							    <ul class="bread-list">
							            <li><a href="../index.php">Home<i class="ti-arrow-right"></i></a></li>
							        <li class="active"><a href="login.php">Sign In<i class="ti-arrow-right"></i></a></li>
							        <li class="active"><a href="forgotpass.php">Forget Password<i class="ti-arrow-right"></i></a></li>
									<li class="active"><a href="reset.php">Reset Password</a></li>
									
									
							    </ul>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div class="my-account">
				<div class="container">
					<div class="wrapper">
						<div class="section-title">
							<h2>My Account</h2>
							<p style="font-size: 14px;">There are many variations of passages of Lorem Ipsum available, but the majority have suffered lebmid alteration in some ledmid form</p>
						</div>
						<div class="row">
							<div class="col-50">
								<div class="title-box">
									<h2>Reset Password</h2>
								</div>
								<form action="" method="post">
									<div class="form-group">
										<label for="email">E-mail<span>*</span></label>
										<input name="email" type="text" placeholder="E-mail" value="<?php echo $email; ?>" id="email" required pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$" readonly>
									</div>
									<div class="form-group">
										<label for="password">Password<span>*</span></label>
										<input name="password" type="password" placeholder="Password" id="password"  required>
									</div>
									<div class="form-group">
										<label for="password">ConfirmPassword<span>*</span></label>
										<input name="confirmpassword" type="password" placeholder="Password"id="password"  required>
									</div>
								    <p class="error-form"><?php if(isset($msg)) echo $msg; ?></p>

									
									<div class="clearfix"></div>
									<div class="form-group">
										<button name="submit" type="submit" class="btn">Reset Password</button>
									</div>
									
								</form>

							</div>
							
									
								
							
						</div>
					</div>
				</div>
			</div>
			

			<!-- End Account -->
			<?php include 'includes/footer.php'; ?>
			<div class="gototop">
				<a href="#" class="gotop"><i class="fa fa-arrow-up"></i></a>
			</div>

			<script src="../js/jquery-3.4.1.min.js"></script>
			<script src="../js/owl.carousel.min.js"></script>
			<script src="../js/TweenMax.min.js"></script>
			<script src="../js/jquery.nice-select.js"></script>
			<script src="../js/jquery.countdown.min.js"></script>
			<script src="../js/custom.js"></script>
			<script src="https://kit.fontawesome.com/5d49be4ed0.js" crossorigin="anonymous"></script>
		</body>

</html>
