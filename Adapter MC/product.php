<?php
require_once 'config/config.php';

$product_id = intval($_GET['id'] ?? 0);

if (!$product_id) {
    redirect('products.php');
}

// Get product details
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ? AND p.status = 'active'
");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('products.php');
}

// Update view count
$stmt = $pdo->prepare("UPDATE products SET views_count = views_count + 1 WHERE id = ?");
$stmt->execute([$product_id]);

// Get related products
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.category_id = ? AND p.id != ? AND p.status = 'active'
    ORDER BY RAND() 
    LIMIT 4
");
$stmt->execute([$product['category_id'], $product_id]);
$related_products = $stmt->fetchAll();

$screenshots = json_decode($product['screenshots'], true) ?: [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['title']; ?> - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 50%, #16213e 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #ffffff;
            overflow-x: hidden;
        }
        
        .navbar {
            background: rgba(0, 0, 0, 0.9) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .main-content {
            margin-top: 80px;
            padding: 40px 0;
        }
        
        .product-hero {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 25px;
            padding: 40px;
            margin-bottom: 40px;
            backdrop-filter: blur(15px);
            animation: fadeInUp 1s ease-out;
            position: relative;
            overflow: hidden;
        }
        
        .product-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(0, 255, 136, 0.1), transparent);
            animation: shimmer 3s ease-in-out infinite;
            pointer-events: none;
        }
        
        .product-gallery {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            background: rgba(0, 0, 0, 0.3);
            animation: fadeInLeft 1s ease-out 0.2s both;
        }
        
        .main-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            transition: transform 0.5s ease;
            cursor: zoom-in;
        }
        
        .main-image:hover {
            transform: scale(1.05);
        }
        
        .thumbnail-gallery {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .thumbnail:hover, .thumbnail.active {
            border-color: #00ff88;
            transform: scale(1.1);
        }
        
        .product-info {
            animation: fadeInRight 1s ease-out 0.4s both;
        }
        
        .product-title {
            font-size: 2.5rem;
            font-weight: 900;
            background: linear-gradient(45deg, #00ff88, #00ccff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 20px;
            line-height: 1.2;
        }
        
        .product-category {
            display: inline-block;
            background: linear-gradient(45deg, #ff6b6b, #ff8e53);
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: bold;
            margin-bottom: 20px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .product-category:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 107, 107, 0.3);
            color: white;
        }
        
        .product-description {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #cccccc;
            margin-bottom: 30px;
        }
        
        .price-section {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .price-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 255, 136, 0.1), transparent);
            animation: priceShimmer 2s ease-in-out infinite;
        }
        
        .current-price {
            font-size: 2.5rem;
            font-weight: bold;
            color: #00ff88;
            display: block;
        }
        
        .original-price {
            font-size: 1.2rem;
            color: #999;
            text-decoration: line-through;
            margin-left: 15px;
        }
        
        .discount-badge {
            position: absolute;
            top: -10px;
            right: 20px;
            background: linear-gradient(45deg, #ff6b6b, #ff8e53);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: bold;
            font-size: 0.9rem;
            animation: pulse 2s ease-in-out infinite;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .btn-buy-now {
            background: linear-gradient(45deg, #00ff88, #00ccff);
            border: none;
            color: #000;
            font-weight: bold;
            padding: 15px 40px;
            border-radius: 30px;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            flex: 1;
            position: relative;
            overflow: hidden;
        }
        
        .btn-buy-now:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(0, 255, 136, 0.4);
            color: #000;
        }
        
        .btn-buy-now::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .btn-buy-now:hover::before {
            left: 100%;
        }
        
        .btn-support {
            background: linear-gradient(45deg, #5865F2, #7289DA);
            border: none;
            color: white;
            padding: 15px 25px;
            border-radius: 30px;
            transition: all 0.3s ease;
        }
        
        .btn-support:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(88, 101, 242, 0.4);
            color: white;
        }
        
        .product-features {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            animation: fadeInUp 1s ease-out 0.6s both;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }
        
        .feature-item:last-child {
            border-bottom: none;
        }
        
        .feature-item:hover {
            background: rgba(0, 255, 136, 0.1);
            border-radius: 10px;
            padding-left: 20px;
        }
        
        .feature-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(45deg, #00ccff, #00ff88);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            color: #000;
            font-size: 1.2rem;
        }
        
        .related-products {
            animation: fadeInUp 1s ease-out 0.8s both;
        }
        
        .related-title {
            font-size: 2rem;
            font-weight: bold;
            background: linear-gradient(45deg, #00ff88, #00ccff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .related-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 0;
            overflow: hidden;
            transition: all 0.4s ease;
            height: 100%;
        }
        
        .related-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0, 255, 136, 0.2);
            border-color: rgba(0, 255, 136, 0.3);
        }
        
        .related-image {
            height: 200px;
            overflow: hidden;
        }
        
        .related-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        
        .related-card:hover .related-image img {
            transform: scale(1.1);
        }
        
        .related-info {
            padding: 20px;
        }
        
        .related-title-text {
            color: #ffffff;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .related-price {
            color: #00ff88;
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes shimmer {
            0% {
                transform: translateX(-100%);
            }
            100% {
                transform: translateX(100%);
            }
        }
        
        @keyframes priceShimmer {
            0%, 100% {
                left: -100%;
            }
            50% {
                left: 100%;
            }
        }
        
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }
        
        .floating-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }
        
        .particle {
            position: absolute;
            background: rgba(0, 255, 136, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
                opacity: 0.1;
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
                opacity: 0.3;
            }
        }
        
        @media (max-width: 768px) {
            .product-title {
                font-size: 2rem;
            }
            
            .current-price {
                font-size: 2rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .product-hero {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?php echo SITE_URL; ?>">
                <i class="fas fa-cube me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if(isLoggedIn()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo getCurrentUser()['name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="orders.php"><i class="fas fa-box me-2"></i>My Orders</a></li>
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-edit me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="auth/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm ms-2" href="auth/signup.php">Sign Up</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Floating Particles -->
    <div class="floating-particles">
        <div class="particle" style="left: 10%; top: 20%; width: 4px; height: 4px; animation-delay: 0s;"></div>
        <div class="particle" style="left: 20%; top: 80%; width: 6px; height: 6px; animation-delay: 1s;"></div>
        <div class="particle" style="left: 60%; top: 30%; width: 3px; height: 3px; animation-delay: 2s;"></div>
        <div class="particle" style="left: 80%; top: 70%; width: 5px; height: 5px; animation-delay: 3s;"></div>
        <div class="particle" style="left: 30%; top: 10%; width: 4px; height: 4px; animation-delay: 4s;"></div>
        <div class="particle" style="left: 70%; top: 90%; width: 3px; height: 3px; animation-delay: 5s;"></div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <!-- Product Hero Section -->
            <div class="product-hero">
                <div class="row">
                    <!-- Product Gallery -->
                    <div class="col-lg-6 mb-4">
                        <div class="product-gallery">
                            <?php if (!empty($screenshots)): ?>
                            <img src="<?php echo $screenshots[0]; ?>" class="main-image" id="mainImage" alt="<?php echo $product['title']; ?>">
                            <?php if (count($screenshots) > 1): ?>
                            <div class="thumbnail-gallery">
                                <?php foreach($screenshots as $index => $screenshot): ?>
                                <img src="<?php echo $screenshot; ?>" class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" 
                                     onclick="changeMainImage('<?php echo $screenshot; ?>', this)" alt="Screenshot <?php echo $index + 1; ?>">
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            <?php else: ?>
                            <img src="assets/images/placeholder.jpg" class="main-image" alt="<?php echo $product['title']; ?>">
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Product Info -->
                    <div class="col-lg-6">
                        <div class="product-info">
                            <a href="products.php?category=<?php echo $product['category_slug']; ?>" class="product-category">
                                <?php echo $product['category_name']; ?>
                            </a>
                            
                            <h1 class="product-title"><?php echo $product['title']; ?></h1>
                            
                            <div class="product-description">
                                <?php echo nl2br($product['description']); ?>
                            </div>
                            
                            <div class="price-section">
                                <?php if ($product['discount_price']): ?>
                                    <span class="discount-badge">
                                        <?php echo round((($product['price'] - $product['discount_price']) / $product['price']) * 100); ?>% OFF
                                    </span>
                                    <span class="current-price">Rs. <?php echo number_format($product['discount_price'], 2); ?></span>
                                    <span class="original-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                                <?php else: ?>
                                    <span class="current-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="action-buttons">
                                <button class="btn btn-buy-now" onclick="buyNow(<?php echo $product['id']; ?>)">
                                    <i class="fas fa-bolt me-2"></i>Buy Now
                                </button>
                                <a href="support.php" class="btn btn-support">
                                    <i class="fab fa-discord me-2"></i>Support
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Product Features -->
            <div class="product-features">
                <h3 class="text-white mb-4">
                    <i class="fas fa-star me-2"></i>Product Features
                </h3>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div>
                        <h5 class="text-white mb-1">Secure Purchase</h5>
                        <p class="text-muted mb-0">Safe and encrypted transactions</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <div>
                        <h5 class="text-white mb-1">24/7 Support</h5>
                        <p class="text-muted mb-0">Get help whenever you need it</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-sync-alt"></i>
                    </div>
                    <div>
                        <h5 class="text-white mb-1">Regular Updates</h5>
                        <p class="text-muted mb-0">Stay up-to-date with latest features</p>
                    </div>
                </div>
            </div>

            <!-- Related Products -->
            <?php if (!empty($related_products)): ?>
            <div class="related-products">
                <h2 class="related-title">You Might Also Like</h2>
                <div class="row">
                    <?php foreach($related_products as $related): ?>
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="related-card">
                            <div class="related-image">
                                <?php 
                                $related_screenshots = json_decode($related['screenshots'], true);
                                $related_image = $related_screenshots[0] ?? 'assets/images/placeholder.jpg';
                                ?>
                                <img src="<?php echo $related_image; ?>" alt="<?php echo $related['title']; ?>">
                            </div>
                            <div class="related-info">
                                <h5 class="related-title-text"><?php echo $related['title']; ?></h5>
                                <div class="related-price">
                                    <?php if ($related['discount_price']): ?>
                                        Rs. <?php echo number_format($related['discount_price'], 2); ?>
                                    <?php else: ?>
                                        Rs. <?php echo number_format($related['price'], 2); ?>
                                    <?php endif; ?>
                                </div>
                                <a href="product.php?id=<?php echo $related['id']; ?>" class="btn btn-primary btn-sm mt-2">
                                    <i class="fas fa-eye me-1"></i>View
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function changeMainImage(src, thumbnail) {
            document.getElementById('mainImage').src = src;
            
            // Remove active class from all thumbnails
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
            });
            
            // Add active class to clicked thumbnail
            thumbnail.classList.add('active');
        }
        
        function buyNow(productId) {
            // Redirect directly to checkout with product ID
            window.location.href = 'checkout.php?product_id=' + productId;
        }
        
        // Add floating animation to particles
        document.addEventListener('DOMContentLoaded', function() {
            const particles = document.querySelectorAll('.particle');
            particles.forEach((particle, index) => {
                particle.style.animationDelay = (index * 0.5) + 's';
            });
        });
    </script>
</body>
</html>
