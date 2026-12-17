<div class="sidebar">
    <style>
        /* CSS pour le sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 60px; /* largeur initiale lorsque cachée */
            height: 100%;
            background-color: #2c3e50;
            overflow-x: hidden;
            transition: width 0.3s ease; /* transition pour l'animation */
            z-index: 100;
        }

        /* Largeur lorsque la sidebar est affichée */
        .sidebar.expanded {
            width: 250px; /* largeur complète */
        }

        /* Styles pour les liens du sidebar */
        .sidebar .sidebar-container {
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar.expanded .sidebar-container {
            opacity: 1; /* montre le contenu lorsque la sidebar est étendue */
        }

        .sidebar a {
            padding: 10px 15px;
            text-decoration: none;
            font-size: 18px;
            color: white;
            display: block;
            transition: 0.3s;
        }

        .sidebar a:hover {
            background-color: #1abc9c;
        }
    </style>

    <div class="sidebar-container">
        <div class="sidebar-logo">
            <div class="peers flex flex-nowrap">
                <div class="peer ">
                    <a class="sidebar-link" href="#">
                        <div class="peers1 flex">
                            <div class="peer1">  
                                <div class="logo">
                                    <img class="admin-logo" src="images/Logo-header.png" alt="ShopMeex administration" width="110" height="41">
                                </div>
                            </div>
                            <div class="title flex">
                                <h5 class="logo-text">Adminator</h5>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="peer2">
                    <div class="mobile-toggle">
                        <a href="#">
                            <i class="ti-arrow-circle-left "></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <ul class="sidebar-menu scrollable pos-r ps ps--active-y">
            <li class="nav-item mT-30 active">
                <a class="sidebar-link" href="admin.php">
                    <span class="icon-holder">
                        <i class="c-blue-500 ti-home"></i> 
                    </span>
                    <span class="title">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="sidebar-link" href="admin.php">
                    <span class="icon-holder">
                        <i class="c-brown-500 ti-email"></i> 
                    </span>
                    <span class="title">Email</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="user.php" class="sidebar-link">
                    <span class="icon-holder">
                        <i class="c-brown-500 ti-user"></i> 
                    </span>
                    <span class="title">Users</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="product.php" class="sidebar-link">
                    <span class="icon-holder">
                        <i class="c-brown-500 ti-shopping-cart-full"></i> 
                    </span>
                    <span class="title">Products</span>
                </a>
            </li>
			<li class="nav-item">
                <a href="reviews.php" class="sidebar-link">
                    <span class="icon-holder"><i class="c-brown-500 ti-comment-alt"></i></span>
                    <span class="title">Avis publics</span>
                </a>
            </li>
			<li class="nav-item">
                <a href="admin.php" class="sidebar-link">
                    <span class="icon-holder">
                        <i class="c-brown-500 ti-shopping-cart-full"></i> 
                    </span>
                    <span class="title">Charts</span>
                </a>
            </li>
			
			<li class="nav-item">
    						<a class="sidebar-link" href="#">
    							<span class="icon-holder">
    								<i class="c-deep-orange-500 ti-calendar"></i> 
    							</span>
    							<span class="title">Calendar</span>
    						</a>
    					</li>
    					<li class="nav-item">
    						<a class="sidebar-link" href="#">
    							<span class="icon-holder">
    								<i class="c-deep-purple-500 ti-comment-alt"></i> 
    							</span>
    							<span class="title">Chat</span>
    						</a>
    					</li>
    					
    					<li class="nav-item">
    						<a class="sidebar-link" href="#">
    							<span class="icon-holder">
    								<i class="c-light-blue-500 ti-pencil">
    								</i> 
    							</span>
    							<span class="title">Forms
    							</span>
    						</a>
    					</li>
                        <li class="nav-item dropdown">
    						<a class="sidebar-link" href="#">
    							<span class="icon-holder">
    								<i class="c-pink-500 ti-palette">
    								</i> 
    							</span>
    							<span class="title">UI Elements</span>
    						</a>
    					</li>
    					<li class="nav-item dropdown">
    						<a class="dropdown-toggle" onClick="drop-data-links">
    							<span class="icon-holder">
    								<i class="c-orange-500 ti-layout-list-thumb">
    									
    								</i> 
    							</span>
    							<span class="title">Tables</span> 
    							<span class="arrow">
    								<i class="ti-angle-right"></i>
    							</span>
    						</a>
    						
    					</li>
    					

            <!-- Ajoutez d'autres éléments de menu ici -->
        </ul>
    </div>
</div>

<script>
    document.addEventListener('mousemove', function(e) {
        let sidebar = document.querySelector('.sidebar');
        
        // Vérifier si la souris est proche du sidebar (dans un rayon de 50px)
        if (e.clientX < 50) {
            sidebar.classList.add('expanded');  // étendre la sidebar
        } else {
            sidebar.classList.remove('expanded');   // réduire la sidebar
        }
    });
</script>
