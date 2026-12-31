<?php

    include 'includes/session.php';
    require_once 'includes/marketplace.php';
    require_once 'includes/wallet.php';
    wallet_install($db);
    $wilayas = algeria_wilayas();
    $selectedWilayaCode = '';
    $commissionPercent = get_marketplace_commission($db);
    $marketplaceMigrationReady = false;
    try {
        $userColumns = $db->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $orderColumns = $db->query('SHOW COLUMNS FROM placed_orders')->fetchAll(PDO::FETCH_COLUMN);
        $itemColumns = $db->query('SHOW COLUMNS FROM orders_items')->fetchAll(PDO::FETCH_COLUMN);
        $marketplaceMigrationReady = in_array('wilaya_code', $userColumns, true)
            && in_array('buyer_id', $orderColumns, true)
            && in_array('unit_price', $itemColumns, true);
    } catch (PDOException $e) {
        error_log($e->getMessage());
    }

    if(!isset($_SESSION['id'])){
        header('Location: customer/login.php');
        exit();
    }

    $subTotal = 0;
    $stmt = $db->prepare("SELECT COUNT(*) AS numrows FROM cart WHERE user_id=:user_id");
    $stmt->execute(['user_id'=>$user['id']]);
    $cartCount = $stmt->fetch();
    $subtotalQuery = $db->prepare('SELECT COALESCE(SUM(p.price * c.quantity), 0) FROM cart c JOIN products p ON p.id = c.product_id WHERE c.user_id = :user_id');
    $subtotalQuery->execute(['user_id' => $user['id']]);
    $subTotal = (float)$subtotalQuery->fetchColumn();

    if ($cartCount['numrows'] < 1) {
        header('Location: cart.php');
        exit();
    }
    $prodEditErrors = '';
    
    $fname = $lname = $email = $phoneNumber = $adr_1 = $adr_2 = $city = $zipCode = $state = $country = '';
    if(isset($_SESSION['id']) && isset($_SESSION['cart'])) {
		$stmt = $db->query("SELECT * FROM users WHERE id='" . $_SESSION['id'] . "'");
        $results = $stmt->fetch(PDO::FETCH_ASSOC);
        if($results) {
            $fname = $results['firstname'];
            $lname = $results['lastname'];
            $email = $results['email'];
            $phoneNumber = $results['contact_info'];
            $zipCode = $results['postal'];
            $adr_1 = $results['address'];
            $adr_2 = $results['address2'];
            $city = $results['city'];
            $zipCode = $results['postal'];
            $state = $results['state'];
            $country = $results['country'];
            if (!empty($results['wilaya_code']) && isset($wilayas[$results['wilaya_code']])) {
                $selectedWilayaCode = $results['wilaya_code'];
            } else {
                $selectedWilayaCode = '';
                foreach ($wilayas as $wilayaCode => $wilayaName) {
                    if (strcasecmp(trim($state), $wilayaName) === 0) {
                        $selectedWilayaCode = $wilayaCode;
                        break;
                    }
                }
            }
        }
    } else if(isset($_SESSION['id']) && !isset($_SESSION['cart'])) {
        header('Location: cart.php');
        exit();
    }
    else {
        header('Location: customer/login.php');
        exit();
    }
    
    if(isset($_SESSION['id']) && isset($_SESSION['cart']) && isset($_POST['submitted'])) {

        // Validate Email
            $stmtt=$db->prepare('SELECT id, email, password from users where email=?');
            $stmtt->bindValue(1, $_POST['email']);
            $stmtt->execute();
            $count = $stmtt->rowCount();

            $cpt = 0;

            if ($count > 0) {
                foreach ($stmtt as $row)
                {
                    if ($row['id'] != $_SESSION['id'])
                    {
                        $cpt += 1;
                    } else {
                        $cpt += 0;
                    }
                }
                if ($cpt != 0)
                {
                    $prodEditErrors .= "<div class='errors' role='alert'><strong>Email</strong>&nbsp;you have entered is already taken by another user!</div>";
                }
                else
                {
                    $prodEditErrors = "";
                }
            }

            if (empty($prodEditErrors) && $cpt == 0) {
                try
                    {
                        require_once __DIR__ . '/includes/stock.php';
                        stock_install($db);
                        // Lectures à jour (solde du portefeuille) pendant la commande.
                        $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
                        $db->beginTransaction();
                        $lines = stock_reserve_cart($db, $_SESSION['id']);
                        $subTotal = 0;
                        foreach ($lines as $l) $subTotal += (float)$l['price'] * (int)$l['quantity'];
                        $_POST['fname'] = trim($_POST['fname']);
                        $_POST['lname'] = trim($_POST['lname']);
                        $_POST['phone_num'] = str_replace(' ', '',$_POST['phone_num']);

                        require_once __DIR__ . '/includes/account_guard.php';
                        // L'e-mail du compte ne change pas ici : seulement dans le profil, avec le mot de passe.
                        otp_guard_changes($db, $_SESSION['id'], $user['email'], $_POST['phone_num']);
                        // Update Profile Informations After Checkout...
                        $sql = $db->prepare("UPDATE users SET firstname=?, lastname=?, contact_info=?, address=?, country=?, state=?, address2=?, city=?, postal=? WHERE id=?");
                        $sql->bindValue(1, $_POST['fname']);
                        $sql->bindValue(2, $_POST['lname']);
                        $sql->bindValue(3, $_POST['phone_num']);
                        $sql->bindValue(4, $_POST['address-1']);
                        $sql->bindValue(5, $_POST['country_name']);
                        $selectedWilayaCode = $_POST['state-province'] ?? '';
                        if (!isset($wilayas[$selectedWilayaCode])) {
                            throw new RuntimeException('Veuillez sélectionner une wilaya algérienne.');
                        }
                        $sql->bindValue(6, $wilayas[$selectedWilayaCode]);
                        $sql->bindValue(7, $_POST['address-2']);
                        $sql->bindValue(8, $_POST['town']);
                        $sql->bindValue(9, $_POST['zip-code']);
                        $sql->bindValue(10, $_SESSION['id']);
                        $sql->execute();
                        unset($sql);
                        if ($marketplaceMigrationReady) {
                            $saveWilaya = $db->prepare('UPDATE users SET wilaya_code = :code WHERE id = :id');
                            $saveWilaya->execute(['code' => $selectedWilayaCode, 'id' => $_SESSION['id']]);
                        }

                        if (isset($_POST['order_notes']) && !empty($_POST['order_notes'])) {
                            $orderNotes = $_POST['order_notes'];
                        } else {
                            $orderNotes = '';
                        }

                        $payMethod = ($_POST['pay_meth'] ?? '') === 'wallet' && $marketplaceMigrationReady ? 'wallet' : 'cash on delivery';
                        $deliveryMethod = ($_POST['delivery_method'] ?? '') === 'pickup' ? 'pickup' : 'yalidine_manual';
                        $couponFlag = (!empty($_SESSION['cart']['used_coupons']) && count($_SESSION['cart']['used_coupons']) > 0) ? '1' : '-1';
                        $commissionAmount = round($subTotal * $commissionPercent / 100, 2);

                        if ($marketplaceMigrationReady) {
                            $stmt = $db->prepare('INSERT INTO placed_orders (order_name, order_email, order_status, coupon_used, order_notes, payment_method, buyer_id, billing_wilaya_code, delivery_method, subtotal_amount, commission_amount, currency) VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                            $stmt->execute([$_SESSION['username'], $_SESSION['email'], $couponFlag, $orderNotes, $payMethod, $_SESSION['id'], $selectedWilayaCode, $deliveryMethod, $subTotal, $commissionAmount, 'DZD']);
                        } else {
                            $stmt = $db->prepare('INSERT INTO placed_orders (order_name, order_email, order_status, coupon_used, order_notes, payment_method) VALUES (?, ?, 1, ?, ?, ?)');
                            $stmt->execute([$_SESSION['username'], $_SESSION['email'], $couponFlag, $orderNotes, $payMethod]);
                        }
                        $orderId = (int)$db->lastInsertId();

                        $db->prepare('UPDATE placed_orders SET stock_reserved = 1 WHERE order_id = ?')->execute([$orderId]);

                        foreach($lines as $key) {
                            $unitPrice = (float)$key['price'];
                            $lineCommission = round($unitPrice * (int)$key['quantity'] * $commissionPercent / 100, 2);
                            if ($marketplaceMigrationReady) {
                                $sql_3 = $db->prepare('INSERT INTO orders_items(order_id, product_id, quantity, usedcoupon_code, unit_price, commission_percent, commission_amount) VALUES (?, ?, ?, ?, ?, ?, ?)');
                            } else {
                                $sql_3 = $db->prepare('INSERT INTO orders_items(order_id, product_id, quantity, usedcoupon_code) VALUES (?, ?, ?, ?)');
                            }
                            $sql_3->bindValue(1, $orderId);
                            $sql_3->bindValue(2, $key['product_id']);
                            $sql_3->bindValue(3, $key['quantity']);
                            
                            if (isset($_SESSION['cart']['used_coupons']) && count($_SESSION['cart']['used_coupons']) > 0) {
                                $usedCoupon = '';
                                for ($i=0; $i < count($_SESSION['cart']['used_coupons']); $i++) { 
                                    $usedCoupon = $_SESSION['cart']['used_coupons'][$i];
                                    $sql = $db->prepare('SELECT * FROM coupons LEFT JOIN (SELECT product_id AS prodIdent, user_id, quantity FROM cart) AS cart ON coupons.product_id = cart.prodIdent LEFT JOIN (SELECT id AS product_ident, price FROM products) AS products ON coupons.product_id = products.product_ident WHERE products.product_ident = cart.prodIdent AND user_id=:userID AND coupon_code=:couponCode AND product_id =:identifier');
                                    if ($sql->execute(['userID'=>$_SESSION['id'], 'couponCode'=>$usedCoupon, 'identifier'=>$key['product_id']])) {
                                        try {
                                            $results = $sql->fetchAll(PDO::FETCH_ASSOC);
                                            if ($results) {
                                                $sql_3->bindValue(4, $usedCoupon);
                                            } else {
                                                $sql_3->bindValue(4, '-1');
                                            }
                                        } catch (PDOException $e) {
                                            echo "Error: " . $e->getMessage();
                                        }
                                    }
                                }
                            } else {
                                $sql_3->bindValue(4, '-1');
                            }
                            if ($marketplaceMigrationReady) {
                                $sql_3->bindValue(5, $unitPrice);
                                $sql_3->bindValue(6, $commissionPercent);
                                $sql_3->bindValue(7, $lineCommission);
                            }
                            $sql_3->execute();
                        }
                        if ($payMethod === 'wallet') wallet_pay_order($db, $orderId, $_SESSION['id']);
                        $_SESSION['totalAmount'] = $subTotal;
                        $sql_4 = $db->prepare("DELETE FROM cart WHERE user_id=:ident");
                        $sql_4->bindParam(':ident', $_SESSION['id'], PDO::PARAM_STR);
                        $sql_4->execute();
                        $db->commit();
                        header('Location: place_order.php');
                        exit();
                    }
                    catch(Throwable $e)
                    {
                        if ($db->inTransaction()) {
                            $db->rollBack();
                        }
                        if ($e instanceof StockError) {
                            $_SESSION['stock_error'] = $e->getMessage();
                            $_SESSION['cart'] = $_SESSION['cart'] ?? [];
                            header('Location: cart.php');
                            exit();
                        }
                        if ($e instanceof WalletError) {
                            $prodEditErrors .= "<div class='errors' role='alert'>" . htmlspecialchars($e->getMessage()) . "</div>";
                        } else {
                            error_log($e->getMessage());
                            $prodEditErrors .= "<div class='errors' role='alert'>La commande n'a pas pu être enregistrée. Réessayez.</div>";
                        }
                    }
            }
    }
?>


<!DOCTYPE html>
<html>

<head>
    <title>Checkout | shopmeextest Online Store</title>
    <?php include'includes/header.php' ?>
    <!-- End Header -->

    <!-- Start Cart -->

    <div class="breadcrumbs">
        <div class="container">
            <div class="wrapper">
                <div class="col-35">
                    <div class="bread-inner">
                        <ul class="bread-list">
                            <li><a href="index.php">Home<i class="ti-arrow-right"></i></a></li>
                            <li class="active"><a href="checkout.php">Checkout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="checkout">
        <div class="container">
            <div class="wrapper">
                <div class="section-title">
                    <h2>Make Your Checkout Here</h2>
                    <p style="font-size: 14px;">Please register in order to checkout more quickly</p>
                </div>
                <div class="notices">
                    <?php echo $prodEditErrors; ?>
                </div>
<!--                 <div class="noticesGroup">
                    <ul class="list-errors" role="alert">
                        <li data-id="billing_error"><strong>Billing First name</strong> is a required field.</li>
                        <li data-id="billing_error"><strong>Billing Last name</strong> is a required field.</li>
                        <li data-id="billing_error"><strong>Billing Country / Region</strong> is a required field.</li>
                        <li data-id="billing_error"><strong>Billing Street Address</strong> is a required field.</li>
                        <li data-id="billing_error"><strong>Billing Town / City</strong> is a required field.</li>
                        <li data-id="billing_error"><strong>Billing State</strong> is a required field.</li>
                        <li data-id="billing_error"><strong>Billing ZIP</strong> is a required field.</li>
                        <li data-id="billing_error"><strong>Billing Phone</strong> is a required field.</li>
                    </ul>
                </div> -->
                <form method="POST" style="display:flex;flex-wrap:wrap">
                    <div class="col-40">
                        <div class="form-main">
                            <div class="form-title">
                                <h3>Billing Details</h3>
                                <p>Your profile will be updated with the entered informations after checkout.</p>
                            </div>
                            <div class="row">
                                <div class="col-401">
                                    <div class="form-group">
                                        <label for="fname">First Name <span>*</span></label>
                                        <input id="fname" name="fname" type="text" placeholder="" value="<?php echo $fname; ?>" required>
                                    </div>
                                </div>
                                <div class="col-401">
                                    <div class="form-group">
                                        <label for="lname">Last Name <span>*</span></label>
                                        <input name="lname" type="text" placeholder="" id="lname" value="<?php echo $lname; ?>" required>
                                    </div>
                                </div>
                                <div class="col-401">
                                    <div class="form-group">
                                        <label for="mail">Email Address <span>*</span></label>
                                        <input id="mail" name="email" type="email" readonly placeholder="" value="<?php echo $email; ?>" required>
                                        <p class="error"></p>
                                    </div>
                                </div>
                                <div class="col-401">
                                    <div class="form-group">
                                        <label for="phone_num">Phone Number <span>*</span></label>
                                        <input id="phone_num" name="phone_num" type="tel" placeholder="" value="<?php echo $phoneNumber; ?>" required>
                                        <p class="error"></p>
                                    </div>
                                </div>
                                <div class="col-401">
                                    <div class="form-group">
                                        <label for="country-display">Pays <span>*</span></label>
                                        <input type="hidden" name="country_name" value="DZ">
                                        <span class="country-fixed" id="country-display">Algérie — livraison nationale uniquement</span>
                                    </div>
                                </div>
                                <div class="col-401">
                                    <div class="form-group">
                                        <label for="state-province">Wilaya<span>*</span></label>
                                        <select name="state-province" id="state-province">
                                            <option value="">Choisir une wilaya</option>
                                            <?php foreach ($wilayas as $code => $name): ?>
                                                <option value="<?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ((string)($selectedWilayaCode ?? '') === (string)$code) ? 'selected' : ''; ?>><?php echo htmlspecialchars($code . ' — ' . $name, ENT_QUOTES, 'UTF-8'); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-401">
                                    <div class="form-group">
                                        <label for="adr-1">Address Line 1 <span>*</span></label>
                                        <input id="adr-1" name="address-1" type="text" placeholder="House number and Street name" value="<?php echo $adr_1; ?>" required>
                                    </div>
                                </div>
                                <div class="col-401">
                                    <div class="form-group">
                                        <label for="adr-2">Address Line 2</label>
                                        <input id="adr-2" name="address-2" type="text" placeholder="Apartment, suite, unit etc. (optional)" value="<?php echo $adr_2; ?>">
                                    </div>
                                </div>
                                <div class="col-401">
                                    <div class="form-group">
                                        <label for="town">Town / City <span>*</span></label>
                                        <input id="town" name="town" type="text" placeholder="" value="<?php echo $city; ?>" required>
                                    </div>
                                </div>
                                <div class="col-401">
                                    <div class="form-group">
                                        <label for="zip-code">Postal Code <span>*</span></label>
                                        <input id="zip-code" name="zip-code" type="text" placeholder="" value="<?php echo $zipCode; ?>" required>
                                    </div>
                                </div>
                                <?php
                                    $hideInputs = '';
                                    if (isset($_SESSION['id'])) {
                                        $hideInputs = 'invisible';
                                    } else {
                                        $hideInputs = '';
                                    }
                                    
                                ?>
                                <div class="col-401 full <?php echo $hideInputs; ?>">
                                    <div class="form-group">
                                        <input id="cbox" type="checkbox">
                                        <label for="cbox" id="cbox-pass">Create an account?</label>
                                    </div>
                                </div>
                                <div class="col-401 inphidden <?php echo $hideInputs; ?>">
                                    <div class="form-group">
                                        <label for="motpass">Create account password<span>*</span></label>
                                        <input id="motpass" name="motpass" type="password" placeholder="">
                                    </div>
                                </div>
                                <div class="form-title" style="margin-top:2rem;">
                                    <h3>Additional Informations</h3>
                                </div>
                                <div class="col-15">
                                    <div class="form-group message">
                                        <label for="order_notes">Order Notes (Optional)</label>
                                        <textarea id="order_notes" name="order_notes" placeholder="Notes about your order, e.g. special notes for delivery."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-41">
                        <div class="order-details">
                            <!-- Order Widget -->
                            <div class="single-widget">
                                <h2>Your Order</h2>
                                <div class="content">
                                    <ul>
                                        <li>Product<span>SubTotal</span></li>
                                        <?php if(isset($_SESSION['id'])) {
                            				try {
                            					$stmt = $db->prepare("SELECT *, cart.quantity AS cq , cart.id As cartid FROM cart LEFT JOIN products ON products.id=cart.product_id WHERE user_id=:user_id");
                            					$stmt->execute(['user_id'=>$user['id']]);
                            					foreach($stmt as $row) { ?>
                                                    <li class="cart_item">
                                                        <?php echo ucwords($row['name']);?>&nbsp;
                                                        <strong>×&nbsp;<?php echo $row['cq'];?></strong>
                                                        <span> دج <?php echo $row['price']*$row['cq']?>.00</span>
                                                    </li>
                                                <?php }
                                    		} catch(PDOException $e){
                                    				echo "Error: " . $e->getMessage();
                                    		}
                                    	}?>
                                    	<li>SubTotal<span> دج <?php echo number_format((float)$subTotal, 2, '.', ''); ?></span></li>
                                    	<li>Discount<span> دج <?php echo number_format((float)0, 2, '.', ''); ?></span></li>
                                        <li>Total<span> دج <?php echo number_format((float)$subTotal, 2, '.', ''); ?></span></li>                                    </ul>
                                </div>
                            </div>
                            <!--/ End Order Widget -->
                            <!-- Order Widget -->
                            <div class="single-widget">
                                <h2>Payments</h2>
                                <div class="content">
                                    <div class="checkbox">
                                        <label><input type="radio" name="pay_meth" value="cash on delivery" checked> Paiement à la livraison</label>
                                    </div>
                                    <?php $walletBalance = wallet_balance($db, $_SESSION['id']); ?>
                                    <div class="checkbox">
                                        <label><input type="radio" name="pay_meth" value="wallet"<?= $walletBalance < $subTotal ? ' disabled' : '' ?>> Mon portefeuille (solde : <?= number_format($walletBalance, 2, ',', ' ') ?> DA)</label>
                                        <?php if ($walletBalance < $subTotal): ?><small><a href="wallet.php">Ajouter de l’argent</a></small><?php endif; ?>
                                    </div>
                                    <div class="checkbox payment-coming-soon">
                                        <label><input type="checkbox" disabled> Carte Edahabia — bientôt disponible après activation du prestataire de paiement.</label>
                                    </div>
                                </div>
                            </div>
                            <div class="single-widget">
                                <h2>Livraison</h2>
                                <div class="content">
                                    <label for="delivery-method">Mode d’expédition</label>
                                    <select name="delivery_method" id="delivery-method">
                                        <option value="yalidine_manual">Yalidine — suivi saisi par l’administration</option>
                                        <option value="pickup">Remise en main propre</option>
                                    </select>
                                    <small>L’API Yalidine sera activée dès que les accès marchands seront configurés.</small>
                                </div>
                            </div>
                            <!--/ End Order Widget -->
                            <!-- Payment Method Widget -->
                            <!-- Button Widget -->
                            <div class="single-widget get-button">
                                <div class="content">
                                    <div class="button">
                                        <input type="submit" name="submitted" class="btn" value="Place Order" style="border:none;cursor:pointer;">
                                    </div>
                                </div>
                            </div>
                            <!--/ End Button Widget -->
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- End Cart -->

    <!-- Start NewsLetter -->

    <div class="newsletter-area">
        <div class="container">
            <div class="wrapper">
                <div class="newsletter-image">
                    <img src="images/banners/slide4.jpg">
                </div>

                <div class="newsletter-form">
                    <label for="mailing">Subscribe our newsletter</label>
                    <form id="newsletter" method="post" action="subscribe.php"></form><input type="email" id="mailing" form="newsletter" required name="email" placeholder="Enter Your E-mail...">
                    <button type="submit" name="subscribe" form="newsletter">
                        <i class="fa fa-envelope"></i>
                        <span>Subscribe</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- End NewsLetter -->

    <!-- Start Footer -->

    <footer id="main-footer">
        <div class="container">
            <section class="footer-sections">
                <div class="wrapper">
                    <div class="about-shopmx">
                        <div class="row">
                            <div class="logo">
                                <a href="index.php">
                                    <img src="images/Logo-header.png">
                                </a>
                            </div>
                            <p class="text">Praesent dapibus, neque id cursus ucibus, tortor neque egestas augue, magna eros eu erat. Aliquam erat volutpat. Nam dui mi, tincidunt quis, accumsan porttitor, facilisis luctus, metus.</p>
                            <p class="call">Got Question? Call us 24/7<span><a href="tel:123456789">+0123 456 789</a></span></p>
                        </div>
                    </div>
                    <aside>
                        <h3>Help</h3>
                        <ul>
                            <li><a href="#"><i class="fa fa-envelope"></i>Contact Us</a></li>
                            <li><a href="#"><i class="fas fa-money-check"></i>Money Refund</a></li>
                            <li><a href="#"><i class="fas fa-info-circle"></i>Order Status</a></li>
                            <li><a href="#"><i class="fa fa-shopping-bag"></i>Shipping Info</a></li>
                            <li><a href="#"><i class="fa fa-share"></i>Open Dispute</a></li>
                        </ul>
                    </aside>
                    <aside>
                        <h3>Account</h3>
                        <ul>
                            <li><a href="#"><i class="fa fa-user-circle"></i>User Login</a></li>
                            <li><a href="#"><i class="fa fa-user-plus"></i>User Register</a></li>
                            <li><a href="#"><i class="fa fa-cog"></i>Account Settings</a></li>
                            <li><a href="#"><i class="fa fa-cart-plus"></i>My Orders</a></li>
                        </ul>
                    </aside>
                    <aside>
                        <h3>Social Media</h3>
                        <ul class="social-media">
                            <li>
                            <li><a href="#"><i class="fab fa-facebook"></i>Facebook</a></li>
                            <li><a href="#"><i class="fab fa-twitter"></i>Twitter</a></li>
                            <li><a href="#"><i class="fab fa-instagram"></i>Instagram</a></li>
                            <li><a href="#"><i class="fa fa-phone"></i>N° Phone</a></li>
                        </ul>
                    </aside>
                </div>
            </section>
        </div>
        <div class="copyrights-payments">
            <div class="container">
                <p class="rights">&copy; <a href="#"><span class="span-1">A</span><span class="span-2">shop</span></a>, All Rights Reserved. &reg;</p>
                <div class="payments-bg">
                    <img src="images/payment.png">
                </div>
            </div>
        </div>
    </footer>

    <!-- End Footer -->

    <div class="gototop">
        <a href="#" class="gotop"><i class="fa fa-arrow-up"></i></a>
    </div>

    <script src="js/jquery-3.4.1.min.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/TweenMax.min.js"></script>
    <script src="js/jquery.nice-select.js"></script>
    <script src="js/jquery.countdown.min.js"></script>
    <script src="js/custom.js"></script>
    <script src="https://kit.fontawesome.com/5d49be4ed0.js" crossorigin="anonymous"></script>

    <?php include 'includes/script.php'; ?>

</body>

</html>
