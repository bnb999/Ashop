<?php
    include 'includes/session.php';

 try {          
        // 1. Produits les plus vus (par ordre croissant du compteur ou selon votre logique)
        $stmt = $db->query("SELECT * FROM products ORDER BY counter ASC LIMIT 6");
        $TopViewedProducts = $stmt->fetchAll();

        // 2. Meilleures ventes (Meilleurs produits vendus - DESC)
        $stmt = $db->query("SELECT * FROM products ORDER BY sold_cmp ASC LIMIT 6");
        $TopSellingProducts = $stmt->fetchAll();

        // 3. Articles en Vedette / Aléatoires (Correction de ORDER BY RAND())
        $stmt = $db->query("SELECT * FROM products ORDER BY RAND() LIMIT 6");
        $TopOnProducts = $stmt->fetchAll();

        // 4. Nouveautés (Basé sur la date de vue ou date de publication)
        $stmt = $db->query("SELECT p.*, COALESCE(AVG(r.rating), 0) AS average_rating, COUNT(r.id) AS review_count
                    FROM products p LEFT JOIN review r ON r.product_id = p.id
                    GROUP BY p.id ORDER BY p.date_view DESC LIMIT 12");
        $NewProducts = $stmt->fetchAll();

        // 5. NOUVEAU TYPE : Les produits les mieux notés par les utilisateurs
        $stmt = $db->query("SELECT * FROM products ORDER BY total_rating DESC LIMIT 6");
        $TopRatedProducts = $stmt->fetchAll();

        // The local coupons table has no product_id/end_time columns yet.
        $PromoProducts = [];

        // 7. Récupération des catégories pour le menu
        $stmt = $db->query("SELECT * FROM category");
        $categories = $stmt->fetchAll();

    }
    catch(PDOException $e) {
        echo "There is some problem in connection: " . $e->getMessage();
    }
?>

<!DOCTYPE html>
	<html>
		<head>
			<title>shopmeextest Online Store</title>
			<?php include 'includes/header.php'; ?>

    <!-- End Header -->

			<!-- Start Main -->

			<main>
				<section class="section-main">
					<div class="container">
						<div class="wrapper">
							<div class="owl-carousel banner-slides owl-theme">
								<div>
									<img src="images/banners/slide2.jpg">
									<span class="new">New</span>
								</div>
								<div>
									<img src="images/banners/slide6.jpg">
									<span class="hot">Hot</span>
								</div>
								<div>
									<img src="images/banners/slide1.jpg">
									<span class="new">New</span>
								</div>
								<div>
									<img src="images/banners/2.jpg">
									<span class="hot">Hot</span>
								</div>
							</div>
						</div>
					</div>
				</section>

				<section class="section-features">
					<div class="container">
						<article class="card-features">
							<div class="wrapper">
								<div class="col-1">
									<div class="article-show">
										<span><i class="fa fa-user"></i></span>
										<h3>Customer Support</h3>
									
									</div>
								</div>
					
								<div class="col-1">
									<div class="article-show">
										<span><i class="fa fa-star white"></i></span>
										<h3>Five Star Quality</h3>
									
									</div>
								</div>

								<div class="col-1">
									<div class="article-show">
										<span><i class="fa fa-truck white"></i></span>
										<h3>Express Delivery</h3>
										
									</div>
								</div>

								<div class="col-1">
									<div class="article-show">
										<span><i class="fa fa-dollar-sign"></i></span>
										<h3>Reasonable Prices</h3>
									
									</div>
								</div>
							</div>
						</article>
					</div>
				</section>

				<section class="trending-area">
					<div class="container">
						<div class="wrapper">
							<div class="row">
								<div class="col-12">
									<div class="section-title">
										<h2>Trending Products</h2>
										<p style="font-size: 14px;"></p>
									</div>
								</div>
							</div>
							<div class="row">
								<div class="col-12">
									<div class="products-info">
										<div class="main-nav">
											<ul class="nav-tabs" id="myTab" role="tablist">

												
												<?php 
												foreach ($categories as $row ){
												echo 	
												'<li class="nav-item">
													<a class="nav-link " data-toggle="tab" href="#'.$row["name"].'" role="tab" aria-selected="false">'.$row["name"].'</a>
            
												</li>';}
											   ?>
											</ul>
										</div>
										<div class="tab-content">
											<?php 

											foreach($categories as $row_ ){



											echo "<div class='tab-panel active fade show'
											 id='".$row_['name']."'>


												<div class='container'>
													<div class='wrapper'>";

        $stmt=$db->prepare("SELECT p.*, COALESCE(AVG(r.rating), 0) AS average_rating, COUNT(r.id) AS review_count
            FROM products p LEFT JOIN review r ON r.product_id = p.id
            WHERE p.category_id=:catid GROUP BY p.id ORDER BY p.date_view DESC LIMIT 8");
        $stmt->execute(['catid'=>$row_['id']]);
        $products= $stmt->fetchAll(); 
														
			foreach($products as $row) {
                      echo "<div class='tab-col'>
                            <div class='single-product'>
                                <div class='product-img'>
                                    <a href='product.php?product=".$row['slug']."'>
                                        <img src='images/items/".$row['photo']."'>
                                        <img class='hover-default' src='images/items/".$row['photo']."'>
                                    </a>
                                    <div class='button-head'>
                                        <div class='product-action'>
                                        <a href='product.php?product=".$row['slug']."'>
                                            <i class='ti-eye'></i>
                                            <span>Quick View</span>
                                        </a>


                                            <a   rel=".$row['id']." class='add_to_wishlist'  href='#'  >
                                               <i class='ti-heart' ></i>
                                                <span>Add To Wishlist</span>
                                            </a>




                                            <a href='product.php?product=".$row['slug']."'>
                                                <i class='ti-bar-chart-alt'></i>
                                                <span>Add To Compare</span>
                                            </a>
                                        </div>











                                        <div class='product-action-2'>
                                 

                           
            
                       
                        <a href='product.php?product=".$row['slug']."' rel=".$row['id']." class='add_to_c' title='Add To Cart'>Add To Cart<i class='fa fa-shopping-cart'></i></a>
           





                            </div>









                                    </div>
                                </div>
                                <div class='product-content'>
                                    <h3>
                                    <a href='product.php?product=".$row['slug']."'>".$row['name']."</a>
                                                                    </h3>
                                    <div class='product-price-rating'>
                                        <span title='Price'> دج ".number_format($row['price'], 2)." </span>
                                        <ul title='Rating'>
                                            <li class='stars-active' style='width:".(round((float)$row['average_rating'], 1) * 20)."%'>";

                                            for ($i=1;$i<=5;$i++){
                                                echo "<i class='fa fa-star'></i>\n";
                                            }
                                                

                                            echo "</li>
                                            <li>
                                                <i class='fa fa-star'></i>
                                                <i class='fa fa-star'></i>
                                                <i class='fa fa-star'></i>
                                                <i class='fa fa-star'></i>
                                                <i class='fa fa-star'></i>
                                            </li>
                                        </ul>
                                        <small>".number_format((float)$row['average_rating'], 1)."/5 (".(int)$row['review_count']." avis)</small>
                                    </div>
                                </div>
                            </div>
                        </div>" ;  }	
														
													
						echo "</div>
							</div>
							</div>";}
								$db=null; ?>

													
										





										
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</section>

				<section class="top-sales">
					<div class="container">
						<div class="wrapper">
							<div class="col-20">
								<div class="row-title">
									<div class="shop-section-title">
										<h1>On Sale (random)</h1>
									</div>
								</div>
								
								<?php 
                                foreach($TopOnProducts as $row)
                                echo "<div class='single-list'>
                                    <div class='row'>
                                        <div class='product-pic'>
                                            <div class='img-list'>
                                                <img src='images/items/".$row['photo']."' >
                                                <a href='product.php?product=".$row['slug']."' class='buy'><i class='fa fa-shopping-bag'></i></a>
                                            </div>
                                        </div>
                                        <div class='product-cont'>
                                            <div class='content'>
                                                <h3 class='title'>".$row['name']."</h3>
                                                <div>
                                                    <p class='discounting-price' title='Discounting Price'> دج ".number_format($row['price'], 2)."</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>" ;
                                ?>
								

							</div>





							<div class="col-20">
								<div class="row-title">
									<div class="shop-section-title">
										<h1>Best Selling</h1>
									</div>
								</div>
								<?php 
                                foreach($TopSellingProducts as $row)
                                echo "<div class='single-list'>
                                    <div class='row'>
                                        <div class='product-pic'>
                                            <div class='img-list'>
                                                <img src='images/items/".$row['photo']."' >
                                                <a href='product.php?product=".$row['slug']."' class='buy'><i class='fa fa-shopping-bag'></i></a>
                                            </div>
                                        </div>
                                        <div class='product-cont'>
                                            <div class='content'>
                                                <h3 class='title'>".$row['name']."</h3>
                                                <div>
                                                    <p class='discounting-price' title='Discounting Price'> دج ".number_format($row['price'], 2)."</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>" ;
                                ?>
								
								
							</div>












							<div class="col-20">
								<div class="row-title">
									<div class="shop-section-title">
										<h1>Top Viewed</h1>
									</div>
								</div>
								
							<?php 
                                foreach($TopViewedProducts as $row)
								echo "<div class='single-list'>
									<div class='row'>
										<div class='product-pic'>
											<div class='img-list'>
												<img src='images/items/".$row['photo']."' >
												<a href='product.php?product=".$row['slug']."' class='buy'><i class='fa fa-shopping-bag'></i></a>
											</div>
										</div>
										<div class='product-cont'>
											<div class='content'>
												<h3 class='title'>".$row['name']."</h3>
												<div>
													<p class='discounting-price' title='Discounting Price'> دج ".number_format($row['price'], 2)."</p>
												</div>
											</div>
										</div>
									</div>
								</div>" ;
                                ?>


							</div>
















						</div>
					</div>
				</section>
				<section class="product-on-promotion">
                    <div class="container">
                        <div class="wrapper">
                            <div class="row">
                                <div class="col-12">
                                    <div class="section-title">
                                        <h2>Product On promotion</h2>
                                        <p style="font-size: 14px;">We Keep You Updated To Discover Our Lastest Products.</p>
                                    </div>
                                    <ul class="nav-tabs flex" id="myTabpromotion" role="tablist">
                                        <li class="nav-item">
								            <a class="nav-link " data-toggle="tab" href="#Digital Goods" role="tab" aria-selected="false">Digital                                                     Goods</a>
								        </li>
                                        <li class="nav-item">
                                            <a class="nav-link " data-toggle="tab" href="#Clothes" role="tab" ariaselected="false">Clothes</a>
                                        </li>
                                        <li class="nav-item">
								            <a class="nav-link " data-toggle="tab" href="#Health and Care" role="tab" aria-selected="false">Health and                                             Care</a>
								        </li>
								        <li class="nav-item">
								            <a class="nav-link " data-toggle="tab" href="#Home Interior" role="tab" aria-selected="false">Home                                                     Interior</a>
								        </li>
								        <li class="nav-item">
								            <a class="nav-link " data-toggle="tab" href="#Toys and Games" role="tab" aria-selected="false">Toys and                                                     Games</a>
								        </li>											
                                    </ul>

                                </div>
                            </div>
                            <div class="productarea">
                                <div class="container">
                                    <div class="wrapper flex">
                                        
                                        <div class="product">
                                          <div class="container">
                                           <h5 class="productprice">
                                               <del>دج255</del>
                                               155دج
                                           </h5>
                                           <div class="product-hover">
                                               
                                           </div>
                                            <img src="images/items/12.jpg">
                                            <div class="product-hover-tools">
                                                    <a href="#" class="view" data-toggle="tooltip" title="" data-original-title="ViewProduct">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                            <a href="#" class="cart" data-toggle="tooltip" title="" data-original-title="Add to Cart">
                                                <i class="fa fa-shopping-cart"></i>
                                            </a>
                                            <a href="#" class="heart view " data-toggle="tooltip" title="" data-original-title="Add to Cart">
                                                <i class="fa fa-heart"></i>
                                            </a>
                                            
                                            </div>
                                            <div class="product-detail">
                                                 <h5 class="product-title">PRODUCT TITLE</h5>
                                                <p class="product-category">CATEGORY</p>
                                            </div>
                                        </div>
                                       
                                        </div> <div class="product">
                                          <div class="container">
                                           <h5 class="productprice">
                                               <del>دج255</del>
                                               155 دج
                                           </h5>
                                           <div class="product-hover">
                                               
                                           </div>
                                            <img src="images/items/9.jpg">
                                            <div class="product-hover-tools">
                                                    <a href="#" class="view" data-toggle="tooltip" title="" data-original-title="ViewProduct">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                            <a href="#" class="cart" data-toggle="tooltip" title="" data-original-title="Add to Cart">
                                                <i class="fa fa-shopping-cart"></i>
                                            </a>
                                            <a href="#" class="heart view " data-toggle="tooltip" title="" data-original-title="Add to Cart">
                                                <i class="fa fa-heart"></i>
                                            </a>
                                            
                                            </div>
                                            <div class="product-detail">
                                                 <h5 class="product-title">PRODUCT TITLE</h5>
                                                <p class="product-category">CATEGORY</p>
                                            </div>
                                        </div>
                                       
                                        </div> <div class="product">
                                          <div class="container">
                                           <h5 class="productprice">
                                               <del>دج255</del>
                                               155 دج
                                           </h5>
                                           <div class="product-hover">
                                               
                                           </div>
                                            <img src="images/items/12.jpg">
                                            <div class="product-hover-tools">
                                                    <a href="#" class="view" data-toggle="tooltip" title="" data-original-title="ViewProduct">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                            <a href="#" class="cart" data-toggle="tooltip" title="" data-original-title="Add to Cart">
                                                <i class="fa fa-shopping-cart"></i>
                                            </a>
                                            <a href="#" class="heart view " data-toggle="tooltip" title="" data-original-title="Add to Cart">
                                                <i class="fa fa-heart"></i>
                                            </a>
                                            
                                            </div>
                                            <div class="product-detail">
                                                 <h5 class="product-title">PRODUCT TITLE</h5>
                                                <p class="product-category">CATEGORY</p>
                                            </div>
                                        </div>
                                       
                                        </div> <div class="product">
                                          <div class="container">
                                           <h5 class="productprice">
                                               <del>دج255</del>
                                               155 دج 
                                           </h5>
                                           <div class="product-hover">
                                               
                                           </div>
                                            <img src="images/items/12.jpg">
                                            <div class="product-hover-tools">
                                                    <a href="#" class="view" data-toggle="tooltip" title="" data-original-title="ViewProduct">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                            <a href="#" class="cart" data-toggle="tooltip" title="" data-original-title="Add to Cart">
                                                <i class="fa fa-shopping-cart"></i>
                                            </a>
                                            <a href="#" class="heart view " data-toggle="tooltip" title="" data-original-title="Add to Cart">
                                                <i class="fa fa-heart"></i>
                                            </a>
                                            
                                            </div>
                                            <div class="product-detail">
                                                 <h5 class="product-title">PRODUCT TITLE</h5>
                                                <p class="product-category">CATEGORY</p>
                                            </div>
                                        </div>
                                       
                                        </div>
                                    
                                        
                                       
                                       
                                        
                                        <div class="product">
                                          <div class="container">
                                           <h5 class="productprice">
                                               <del>دج255</del>
                                               155 دج
                                           </h5>
                                           <div class="product-hover">
                                               
                                           </div>
                                            <img src="images/items/12.jpg">
                                            <div class="product-hover-tools">
                                                    <a href="#" class="view" data-toggle="tooltip" title="" data-original-title="ViewProduct">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                            <a href="#" class="cart" data-toggle="tooltip" title="" data-original-title="Add to Cart">
                                                <i class="fa fa-shopping-cart"></i>
                                            </a>
                                            <a href="#" class="heart view " data-toggle="tooltip" title="" data-original-title="Add to Cart">
                                                <i class="fa fa-heart"></i>
                                            </a>
                                            
                                            </div>
                                            <div class="product-detail">
                                                 <h5 class="product-title">PRODUCT TITLE</h5>
                                                <p class="product-category">CATEGORY</p>
                                            </div>
                                        </div>
                                       
                                        </div>
                                        
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
				    
				</section>

				<section class="new-products">
					<div class="container">
						<div class="wrapper">
							<div class="row">
								<div class="col-12">
									<div class="section-title">
										<h2>New Products</h2>
										<p style="font-size: 14px;">We Keep You Updated To Discover Our Lastest Products.</p>
									</div>
								</div>
							</div>
							<div class="owl-carousel nouv-prod owl-theme">
								<div class="tab-content">
									<div class="tab-panel active fade show newpro">
										<div class="container">
											<div class="wrapper">



											<?php 	
					foreach($NewProducts as $row) {
                      echo "<div class='tab-col'>
                            <div class='single-product'>
                                <div class='product-img'>
                                    <a href='product.php?product=".$row['slug']."'>
                                        <img src='images/items/".$row['photo']."'>
                                        <img class='hover-default' src='images/items/".$row['photo']."'>
                                    </a>
                                    <div class='button-head'>
                                        <div class='product-action'>
                                            <a href='#'>
                                                <i class='ti-eye'></i>
                                                <span>Quick View</span>
                                            </a>


                                            <a   rel=".$row['id']." class='add_to_wishlist'  href='#'  >
                                               <i class='ti-heart' ></i>
                                                <span>Add To Wishlist</span>
                                            </a>




                                            <a href='#'>
                                                <i class='ti-bar-chart-alt'></i>
                                                <span>Add To Compare</span>
                                            </a>
                                        </div>











                                        <div class='product-action-2'>
                                 

                           
            
                       
                        <a href='#' rel=".$row['id']." class='add_to_c' title='Add To Cart'>Add To Cart<i class='fa fa-shopping-cart'></i></a>
           





                            </div>









                                    </div>
                                </div>
                                <div class='product-content'>
                                    <h3>
                                    <a href='product.php?product=".$row['slug']."'>".$row['name']."</a>
                                                                    </h3>
                                    <div class='product-price-rating'>
                                        <span title='Price'> دج ".number_format($row['price'], 2)."</span>
                                        <ul title='Rating'>
                                            <li class='stars-active' style='width:".(round((float)$row['average_rating'], 1) * 20)."%'>";

                                            for ($i=1;$i<=5;$i++){
                                                echo "<i class='fa fa-star'></i>\n";
                                            }
                                                

                                            echo "</li>
                                            <li>
                                                <i class='fa fa-star'></i>
                                                <i class='fa fa-star'></i>
                                                <i class='fa fa-star'></i>
                                                <i class='fa fa-star'></i>
                                                <i class='fa fa-star'></i>
                                            </li>
                                        </ul>
                                        <small>".number_format((float)$row['average_rating'], 1)."/5 (".(int)$row['review_count']." avis)</small>
                                    </div>
                                </div>
                            </div>
                        </div>" ;  }
                        ?>
												
												
												
												
												
												</div>
											</div>
										</div>
									</div>
							</div>
						</div>
					</div>
				</section>

				<section class="day-deal">
					<div class="container">
						<div class="wrapper">
							<div class="col-30">
								<div class="img-deal">
									<img src="images/items/Robe.png">
								</div>
							</div>
							<div class="col-30 col-31">
								<div class="row">
									<div class="content">
										<p class="small-title">Deal of day</p>
										<h3 class="title">Beautiful dress for women</h3>
										<p class="text">A dress (also known as a frock or a gown) is a garment traditionally worn by women or girls consisting of a skirt with an attached bodice (or a matching bodice giving the effect of a one-piece garment).[1] It consists of a top piece that covers the torso and hangs down over the legs. A dress can be any one-piece garment containing a skirt of any length, and can be formal or casual..</p>
										<h1 class="price">DA1200 <s>DA1890</s></h1>
										<div class="coming-time">
											<div class="countsdown clearfix" data-countdown="2021/03/07"><div class="cdown"><span class="days"><strong>359</strong><p>Days.</p></span></div><div class="cdown"><span class="hour"><strong> 7</strong><p>Hours.</p></span></div> <div class="cdown"><span class="minutes"><strong>31</strong> <p>MINUTES.</p></span></div><div class="cdown"><span class="second"><strong> 49</strong><p>SECONDS.</p></span></div></div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</section>

				<section class="section-blog">
					<div class="container">
						<div class="wrapper">
							<div class="row">
								<div class="col-12">
									<div class="section-title">
										<h2>From Our Blog</h2>
										<p style="font-size: 14px;"></p>
									</div>
								</div>
							</div>
							<div class="posts-row">
								<div class="col-25">
									<div class="single-shop-blog">
										<img src="images/items/post.jpg" title="Blog-Post Image" alt="Blog-Post Image">
										<div class="content-post">
											<p class="date">15 July , 2021. Monday</p>
											<a href="#" class="title">Sed adipiscing ornare.</a>
											<p class="post-description">Find all the information you need to ensure your experience.</p>
											<a href="#" class="more-btn">Continue Reading</a>
											<div>
												<i class="ti-heart">72</i>
												<i class="ti-comment-alt">29</i>
											</div>
										</div>
									</div>
								</div>
								<div class="col-25">
									<div class="single-shop-blog">
										<img src="images/items/post.jpg" title="Blog-Post Image" alt="Blog-Post Image">
										<div class="content-post">
											<p class="date">15 July , 2021. Monday</p>
											<a href="#" class="title">Sed adipiscing ornare.</a>
											<p class="post-description">Find all the information you need to ensure your experience.</p>
											<a href="#" class="more-btn">Continue Reading</a>
											<div>
												<i class="ti-heart">72</i>
												<i class="ti-comment-alt">29</i>
											</div>
										</div>
									</div>
								</div>
								<div class="col-25">
									<div class="single-shop-blog">
										<img src="images/items/post.jpg" title="Blog-Post Image" alt="Blog-Post Image">
										<div class="content-post">
											<p class="date">15 July , 2021. Monday</p>
											<a href="#" class="title">Sed adipiscing ornare.</a>
											<p class="post-description">Find all the information you need to ensure your experience.</p>
											<a href="#" class="more-btn">Continue Reading</a>
											<div>
												<i class="ti-heart">72</i>
												<i class="ti-comment-alt">29</i>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</section>
			</main>

			<!-- End Main -->

		<?php  include 'includes/footer.php'; 
                 ?>
                
			<script src="js/jquery-3.4.1.min.js"></script>
			<script src="js/owl.carousel.min.js"></script>
			<script src="js/TweenMax.min.js"></script>
			<script src="js/jquery.nice-select.js"></script>
			<script src="js/jquery.countdown.min.js"></script>
			<script src="js/custom.js"></script>
			<script src="https://kit.fontawesome.com/5d49be4ed0.js" crossorigin="anonymous"></script>
            <script>
                xulnav = $('#main-header .categories-list .container ul > li');
                xulnav.each(function(){
                    $(this).hover(function() {
                        $(this).children().each(function(e){
                            if($(this).hasClass('cmohul')){
                                $(this).addClass('showsouscat');                           
                                $(this).removeClass('hide');                           
                            }
                        });
                    },function() {
                        $(this).children().each(function(e){
                            if($(this).hasClass('cmohul')){
                                $(this).addClass('hide');                          
                                $(this).removeClass('showsouscat');                           
                            }
                        });
                    }
                    );
                });
                 xulnav = $('.section-main .side-cat .menu-category  li');
                xulnav.each(function(){
                    $(this).hover(function() {
                        $(this).children().each(function(e){
                            if($(this).hasClass('cmohul')){
                                $(this).addClass('showsouscat');                           
                                $(this).removeClass('hide');                           
                            }
                        });
                    },function() {
                        $(this).children().each(function(e){
                            if($(this).hasClass('cmohul')){
                                $(this).addClass('hide');                           
                                $(this).removeClass('showsouscat');                           
                            }
                        });
                    }
                    );
                });
            </script>
		</body>
         <?php include 'includes/script.php'; ?>
</html>
