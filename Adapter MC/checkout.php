<?php
require_once 'config/config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'checkout.php';
    redirect('auth/login.php');
}

// Check if this is a direct product purchase
$direct_product_id = (int)($_GET['product_id'] ?? 0);
$cart_items = [];

if ($direct_product_id) {
    // Direct product purchase
    $stmt = $pdo->prepare("
        SELECT id as product_id, title, price, discount_price, screenshots, 1 as quantity
        FROM products 
        WHERE id = ? AND status = 'active'
    ");
    $stmt->execute([$direct_product_id]);
    $product = $stmt->fetch();
    
    if ($product) {
        $cart_items = [$product];
    } else {
        redirect('products.php');
    }
} else {
    // Get cart items
    $stmt = $pdo->prepare("
        SELECT c.*, p.title, p.price, p.discount_price, p.screenshots
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ? AND p.status = 'active'
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_items = $stmt->fetchAll();

    // Redirect if cart is empty
    if (empty($cart_items)) {
        redirect('products.php');
    }
}

// Calculate totals
$subtotal = 0;
foreach ($cart_items as &$item) {
    $item['screenshots'] = json_decode($item['screenshots'], true);
    $item['image'] = $item['screenshots'][0] ?? 'assets/images/placeholder.jpg';
    $item['current_price'] = $item['discount_price'] ?: $item['price'];
    $item['item_total'] = $item['current_price'] * $item['quantity'];
    $subtotal += $item['item_total'];
}

$tax_rate = floatval(getSetting('tax_rate', 13)) / 100;
$tax_amount = $subtotal * $tax_rate;
$total = $subtotal + $tax_amount;

// Get user info
$user = getCurrentUser();

// Get payment settings
$esewa_phone = getSetting('esewa_phone', '');
$esewa_qr_path = getSetting('esewa_qr_path', '');
$esewa_instructions = getSetting('esewa_instructions', 'Please send payment to the eSewa number below and upload the screenshot.');
$upi_qr_path = getSetting('upi_qr_path', '');
$upi_instructions = getSetting('upi_instructions', 'Send payment to the UPI ID below and upload the screenshot.');

// Process order if form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'] ?? '';
    $billing_name = sanitizeInput($_POST['billing_name']);
    $billing_email = sanitizeInput($_POST['billing_email']);
    $billing_phone = sanitizeInput($_POST['billing_phone']);
    $minecraft_username = sanitizeInput($_POST['minecraft_username']);
    
    if (empty($payment_method) || empty($billing_name) || empty($billing_email) || empty($minecraft_username)) {
        $error = 'Please fill in all required fields including Minecraft username';
    } elseif (empty($_FILES['payment_screenshot']['name'])) {
        $error = 'Payment screenshot is required for all transactions';
    } elseif ($_FILES['payment_screenshot']['error'] !== UPLOAD_ERR_OK) {
        $upload_errors = [
            UPLOAD_ERR_INI_SIZE => 'File is too large (exceeds server limit)',
            UPLOAD_ERR_FORM_SIZE => 'File is too large',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk'
        ];
        $error = $upload_errors[$_FILES['payment_screenshot']['error']] ?? 'File upload failed';
    } elseif ($_FILES['payment_screenshot']['size'] > 10 * 1024 * 1024) { // 10MB limit
        $error = 'File size too large. Please upload an image smaller than 10MB';
    } else {
        // Validate file type by extension (more reliable than MIME type)
        $file_extension = strtolower(pathinfo($_FILES['payment_screenshot']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($file_extension, $allowed_extensions)) {
            $error = 'Invalid file type. Please upload a valid image file (JPG, PNG, GIF, WEBP)';
        }
    }
    
    if (!isset($error)) {
        // Generate order number
        $order_number = 'ORD-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        try {
            $pdo->beginTransaction();
            
            // Handle payment screenshot upload (guaranteed to exist due to validation above)
            $upload_dir = 'uploads/payments/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['payment_screenshot']['name'], PATHINFO_EXTENSION));
            $new_filename = 'payment_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (!move_uploaded_file($_FILES['payment_screenshot']['tmp_name'], $upload_path)) {
                throw new Exception('Failed to save payment screenshot. Please try again.');
            }
            
            $screenshot_path = $upload_path;
            
            // Create order
            $stmt = $pdo->prepare("
                INSERT INTO orders (user_id, order_number, subtotal, tax_amount, total_amount, minecraft_username, payment_method, payment_screenshot, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$_SESSION['user_id'], $order_number, $subtotal, $tax_amount, $total, $minecraft_username, $payment_method, $screenshot_path]);
            $order_id = $pdo->lastInsertId();
            
            // Add order items
            foreach ($cart_items as $item) {
                $stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, quantity, price)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['current_price']]);
            }
            
            // Clear cart only if not a direct purchase
            if (!$direct_product_id) {
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
            }
            
            $pdo->commit();
            
            // Redirect to payment or success page
            redirect("order-success.php?order={$order_number}");
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Order processing failed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?php echo SITE_URL; ?>">
                <i class="fas fa-cube me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <div class="navbar-nav ms-auto">
                <span class="navbar-text">
                    <i class="fas fa-user me-1"></i><?php echo $user['name']; ?>
                </span>
            </div>
        </div>
    </nav>

    <!-- Checkout Content -->
    <section class="py-5" style="margin-top: 76px;">
        <div class="container">
            <!-- Progress Steps -->
            <div class="row mb-5">
                <div class="col-12">
                    <div class="checkout-progress">
                        <div class="d-flex justify-content-between">
                            <div class="step completed">
                                <div class="step-circle">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <span>Cart</span>
                            </div>
                            <div class="step active">
                                <div class="step-circle">
                                    <i class="fas fa-credit-card"></i>
                                </div>
                                <span>Checkout</span>
                            </div>
                            <div class="step">
                                <div class="step-circle">
                                    <i class="fas fa-check"></i>
                                </div>
                                <span>Complete</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Important Notice -->
            <div class="alert alert-warning">
                <i class="fas fa-camera me-2"></i>
                <strong>Important:</strong> Payment screenshot/receipt upload is mandatory for all transactions. 
                Please ensure you upload a clear image of your payment confirmation after making the payment.
            </div>

            <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="needs-validation" enctype="multipart/form-data" novalidate>
                <div class="row">
                    <!-- Billing Information -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-user me-2"></i>Billing Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="billing_name" class="form-label">Full Name *</label>
                                        <input type="text" class="form-control" id="billing_name" name="billing_name" 
                                               value="<?php echo $user['name']; ?>" required>
                                        <div class="invalid-feedback">Please enter your full name.</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="billing_email" class="form-label">Email Address *</label>
                                        <input type="email" class="form-control" id="billing_email" name="billing_email" 
                                               value="<?php echo $user['email']; ?>" required>
                                        <div class="invalid-feedback">Please enter a valid email address.</div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="billing_phone" class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" id="billing_phone" name="billing_phone" 
                                               value="<?php echo $user['phone'] ?? ''; ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="minecraft_username" class="form-label">
                                            <i class="fas fa-cube me-1"></i>Minecraft Username *
                                        </label>
                                        <input type="text" class="form-control" id="minecraft_username" name="minecraft_username" 
                                               placeholder="Enter your Minecraft in-game name" required>
                                        <div class="form-text text-primary">
                                            <i class="fas fa-info-circle me-1"></i>
                                            <strong>Required:</strong> Your exact Minecraft username for product delivery
                                        </div>
                                        <div class="invalid-feedback">Please enter your Minecraft username.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Method -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-credit-card me-2"></i>Payment Method</h5>
                            </div>
                            <div class="card-body">
                                <div class="payment-methods">
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="radio" name="payment_method" id="esewa" value="esewa" required>
                                        <label class="form-check-label d-flex align-items-center" for="esewa">
                                            <img src="https://esewa.com.np/common/images/esewa_logo.png" alt="eSewa" class="me-2" style="height: 30px;">
                                            eSewa Digital Wallet
                                        </label>
                                        <div class="esewa-details mt-3" id="esewa-details" style="display: none;">
                                            <div class="alert alert-info">
                                                <h6><i class="fas fa-info-circle me-2"></i>eSewa Payment Instructions</h6>
                                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($esewa_instructions)); ?></p>
                                                
                                                <?php if ($esewa_phone): ?>
                                                <div class="mb-3">
                                                    <strong>eSewa Number:</strong>
                                                    <div class="input-group mt-1">
                                                        <input type="text" class="form-control" value="<?php echo $esewa_phone; ?>" readonly>
                                                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('<?php echo $esewa_phone; ?>')">
                                                            <i class="fas fa-copy"></i> Copy
                                                        </button>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <?php if ($esewa_qr_path): ?>
                                                <div class="mb-3">
                                                    <strong>QR Code:</strong>
                                                    <div class="text-center mt-2">
                                                        <img src="<?php echo $esewa_qr_path; ?>" class="img-fluid border rounded" style="max-width: 200px;" alt="eSewa QR Code">
                                                        <br><small class="text-muted">Scan this QR code with your eSewa app</small>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <div class="mb-3">
                                                    <strong>Amount to Pay:</strong>
                                                    <div class="input-group mt-1">
                                                        <span class="input-group-text">Rs.</span>
                                                        <input type="text" class="form-control fw-bold text-primary" value="<?php echo number_format($total, 2); ?>" readonly>
                                                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('<?php echo $total; ?>')">
                                                            <i class="fas fa-copy"></i> Copy
                                                        </button>
                                                    </div>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="esewa_screenshot" class="form-label">
                                                        <strong>Upload Payment Screenshot: <span class="text-danger">*</span></strong>
                                                    </label>
                                                    <input type="file" class="form-control" id="esewa_screenshot" name="payment_screenshot" accept="image/*" disabled>
                                                    <div class="form-text text-danger">
                                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                                        <strong>Required:</strong> Upload a screenshot of your successful eSewa payment
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="radio" name="payment_method" id="upi" value="upi" required>
                                        <label class="form-check-label d-flex align-items-center" for="upi">
                                            <i class="fas fa-mobile-alt fa-2x text-success me-2"></i>
                                            UPI Payment
                                        </label>
                                        <div class="upi-details mt-3" id="upi-details" style="display: none;">
                                            <div class="alert alert-info">
                                                <h6><i class="fas fa-info-circle me-2"></i>UPI Payment Instructions</h6>
                                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($upi_instructions)); ?></p>
                                                
                                                <div class="mb-3">
                                                    <strong>UPI ID:</strong>
                                                    <div class="input-group mt-1">
                                                        <input type="text" class="form-control" value="<?php echo getSetting('upi_id', 'merchant@upi'); ?>" readonly>
                                                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('<?php echo getSetting('upi_id', 'merchant@upi'); ?>')">
                                                            <i class="fas fa-copy"></i> Copy
                                                        </button>
                                                    </div>
                                                </div>
                                                
                                                <?php if ($upi_qr_path): ?>
                                                <div class="mb-3">
                                                    <strong>UPI QR Code:</strong>
                                                    <div class="text-center mt-2">
                                                        <img src="<?php echo $upi_qr_path; ?>" class="img-fluid border rounded" style="max-width: 200px;" alt="UPI QR Code">
                                                        <br><small class="text-muted">Scan this QR code with your UPI app</small>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <div class="mb-3">
                                                    <strong>Amount to Pay:</strong>
                                                    <div class="input-group mt-1">
                                                        <span class="input-group-text">Rs.</span>
                                                        <input type="text" class="form-control fw-bold text-primary" value="<?php echo number_format($total, 2); ?>" readonly>
                                                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('<?php echo $total; ?>')">
                                                            <i class="fas fa-copy"></i> Copy
                                                        </button>
                                                    </div>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="upi_screenshot" class="form-label">
                                                        <strong>Upload Payment Screenshot: <span class="text-danger">*</span></strong>
                                                    </label>
                                                    <input type="file" class="form-control" id="upi_screenshot" name="payment_screenshot" accept="image/*" disabled>
                                                    <div class="form-text text-danger">
                                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                                        <strong>Required:</strong> Upload a screenshot of your successful UPI payment
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                </div>
                            </div>
                        </div>

                        <!-- Terms and Conditions -->
                        <div class="card mt-4">
                            <div class="card-body">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="terms" required>
                                    <label class="form-check-label" for="terms">
                                        I agree to the <a href="terms.php" target="_blank">Terms of Service</a> 
                                        and <a href="privacy.php" target="_blank">Privacy Policy</a> *
                                    </label>
                                    <div class="invalid-feedback">You must accept the terms and conditions.</div>
                                </div>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" id="newsletter">
                                    <label class="form-check-label" for="newsletter">
                                        Subscribe to our newsletter for updates and exclusive offers
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="col-md-6">
                        <div class="card order-summary-card sticky-top" style="top: 100px;">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-shopping-cart me-2 text-primary"></i>Order Summary</h5>
                            </div>
                            <div class="card-body">
                                <!-- Order Items -->
                                <div class="order-items mb-3">
                                    <?php foreach ($cart_items as $item): ?>
                                    <div class="d-flex align-items-center mb-2 pb-2 border-bottom">
                                        <img src="<?php echo $item['image']; ?>" class="me-2 rounded" style="width: 50px; height: 50px; object-fit: cover;" alt="<?php echo $item['title']; ?>">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-0 small"><?php echo $item['title']; ?></h6>
                                            <small class="text-muted">Qty: <?php echo $item['quantity']; ?></small>
                                        </div>
                                        <div class="text-end">
                                            <span class="fw-bold">Rs. <?php echo number_format($item['item_total'], 2); ?></span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Totals -->
                                <div class="order-totals order-total">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Subtotal:</span>
                                        <span>Rs. <?php echo number_format($subtotal, 2); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Tax (<?php echo getSetting('tax_rate', 13); ?>%):</span>
                                        <span>Rs. <?php echo number_format($tax_amount, 2); ?></span>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between mb-3">
                                        <strong>Total:</strong>
                                        <strong class="text-primary h5">Rs. <?php echo number_format($total, 2); ?></strong>
                                    </div>
                                </div>

                                <!-- Place Order Button -->
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn place-order-btn btn-lg">
                                        <i class="fas fa-lock me-2"></i>Place Order
                                    </button>
                                    <a href="products.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Back to Products
                                    </a>
                                </div>

                                <!-- Security Info -->
                                <div class="mt-3 text-center">
                                    <small class="text-muted">
                                        <i class="fas fa-shield-alt me-1"></i>256-bit SSL encryption
                                        <br><i class="fas fa-download me-1"></i>Instant download after payment
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();
    </script>

    <style>
        body {
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 50%, #16213e 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #ffffff;
        }

        .checkout-progress {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0.02) 100%);
            backdrop-filter: blur(15px);
            border-radius: 15px;
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .step-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            color: #94a3b8;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.5rem;
            font-size: 1.2rem;
            border: 2px solid rgba(255, 255, 255, 0.1);
        }

        .step.completed .step-circle {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border-color: #3b82f6;
        }

        .step.active .step-circle {
            background: linear-gradient(135deg, #60a5fa 0%, #3b82f6 100%);
            color: white;
            border-color: #60a5fa;
        }

        .step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 25px;
            left: 60%;
            right: -40%;
            height: 2px;
            background: rgba(255, 255, 255, 0.1);
            z-index: -1;
        }

        .step.completed:not(:last-child)::after {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
        }

        .step.active:not(:last-child)::after {
            background: linear-gradient(135deg, #60a5fa 0%, #93c5fd 100%);
        }

        .card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0.02) 100%);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            color: #ffffff;
        }

        .card-header {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.05) 0%, rgba(96, 165, 250, 0.05) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px 20px 0 0 !important;
            color: #ffffff;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #ffffff;
            border-radius: 10px;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: #3b82f6;
            color: #ffffff;
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
        }

        .form-control::placeholder {
            color: #94a3b8;
        }

        .form-label {
            color: #ffffff;
            font-weight: 600;
        }

        .form-text {
            color: #94a3b8;
        }

        .form-check-label {
            color: #ffffff;
        }

        .alert {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #ffffff;
            border-radius: 15px;
        }

        .alert-warning {
            background: rgba(245, 158, 11, 0.1);
            border-color: rgba(245, 158, 11, 0.3);
            color: #fbbf24;
        }

        .alert-info {
            background: rgba(59, 130, 246, 0.1);
            border-color: rgba(59, 130, 246, 0.3);
            color: #60a5fa;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            border-color: rgba(239, 68, 68, 0.3);
            color: #f87171;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            border-color: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            border-color: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            border-color: #3b82f6;
            color: white;
        }

        .btn-success:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            border-color: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
        }

        .btn-outline-secondary {
            border-color: rgba(255, 255, 255, 0.2);
            color: #ffffff;
            background: rgba(255, 255, 255, 0.05);
        }

        .btn-outline-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.3);
            color: #ffffff;
            transform: translateY(-2px);
        }

        .navbar {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0.02) 100%) !important;
            backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .payment-methods .form-check {
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.02);
        }

        .payment-methods .form-check:hover {
            border-color: #3b82f6;
            background: rgba(59, 130, 246, 0.05);
        }

        .payment-methods .form-check-input:checked + .form-check-label {
            color: #60a5fa;
            font-weight: 600;
        }

        .payment-methods .form-check-input:checked {
            background-color: #3b82f6;
            border-color: #3b82f6;
        }

        .input-group-text {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }

        .text-muted {
            color: #94a3b8 !important;
        }

        .text-primary {
            color: #60a5fa !important;
        }

        .text-danger {
            color: #f87171 !important;
        }

        .fw-bold {
            color: #ffffff;
        }

        .h5 {
            color: #ffffff;
        }

        .small {
            color: #94a3b8;
        }

        /* Enhanced premium styling */
        .checkout-progress {
            position: relative;
            overflow: hidden;
        }

        .checkout-progress::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(59, 130, 246, 0.1), transparent);
            animation: shimmer 3s ease-in-out infinite;
        }

        /* Premium glow effects */
        @keyframes premiumGlow {
            0%, 100% {
                box-shadow: 0 0 20px rgba(59, 130, 246, 0.3);
            }
            50% {
                box-shadow: 0 0 40px rgba(59, 130, 246, 0.5);
            }
        }

        .checkout-progress {
            animation: premiumGlow 4s ease-in-out infinite;
        }

        .card:hover {
            transform: translateY(-5px);
            border-color: rgba(59, 130, 246, 0.2);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.4);
        }

        .form-control {
            transition: all 0.3s ease;
        }

        .form-control:focus {
            transform: translateY(-2px);
        }

        .payment-methods .form-check {
            transition: all 0.4s ease;
        }

        .payment-methods .form-check:hover {
            transform: translateX(5px);
        }

        /* Order Summary Enhancements */
        .order-summary-card {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(96, 165, 250, 0.05) 100%);
            border: 2px solid rgba(59, 130, 246, 0.2) !important;
            box-shadow: 0 15px 35px rgba(59, 130, 246, 0.15);
            position: relative;
        }

        .order-summary-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #3b82f6 0%, #60a5fa 50%, #93c5fd 100%);
            border-radius: 20px 20px 0 0;
        }

        .order-summary-card .card-header {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(96, 165, 250, 0.1) 100%);
            border-bottom: 1px solid rgba(59, 130, 246, 0.2);
            position: relative;
            z-index: 2;
        }

        .order-summary-card .card-body {
            position: relative;
            z-index: 2;
        }

        .order-total {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(96, 165, 250, 0.05) 100%);
            border: 1px solid rgba(59, 130, 246, 0.2);
            border-radius: 12px;
            padding: 15px;
            margin: 15px 0;
        }

        .order-total .d-flex {
            margin-bottom: 8px;
        }

        .order-total hr {
            border-color: rgba(59, 130, 246, 0.3);
            margin: 10px 0;
        }

        .order-total .text-primary {
            color: #60a5fa !important;
            font-weight: 800;
            text-shadow: 0 0 10px rgba(96, 165, 250, 0.5);
        }

        .place-order-btn {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: none;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            padding: 12px 24px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
            transition: all 0.3s ease;
        }

        .place-order-btn:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(16, 185, 129, 0.4);
        }

        /* Security badge styling */
        .mt-3 small {
            background: rgba(59, 130, 246, 0.1);
            padding: 8px 12px;
            border-radius: 20px;
            border: 1px solid rgba(59, 130, 246, 0.2);
        }

        @media (max-width: 768px) {
            .checkout-progress {
                padding: 1rem;
                background: linear-gradient(135deg, rgba(255, 255, 255, 0.08) 0%, rgba(255, 255, 255, 0.04) 100%);
            }

            .step-circle {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }

            .step span {
                font-size: 0.8rem;
            }

            /* On mobile, make Order Summary full width and remove sticky positioning */
            .order-summary-card {
                position: static !important;
                margin-top: 2rem;
            }

            .place-order-btn {
                font-size: 1rem;
                padding: 10px 20px;
            }
        }
    </style>

    <script>
        // Show/hide payment method details
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // Hide all payment details and disable file inputs
                document.querySelectorAll('.esewa-details, .upi-details').forEach(detail => {
                    detail.style.display = 'none';
                });
                
                // Disable all file inputs first
                document.querySelectorAll('input[name="payment_screenshot"]').forEach(input => {
                    input.required = false;
                    input.disabled = true;
                });
                
                // Show selected payment details and enable corresponding file input
                if (this.value === 'esewa') {
                    document.getElementById('esewa-details').style.display = 'block';
                    document.getElementById('esewa_screenshot').required = true;
                    document.getElementById('esewa_screenshot').disabled = false;
                } else if (this.value === 'upi') {
                    document.getElementById('upi-details').style.display = 'block';
                    document.getElementById('upi_screenshot').required = true;
                    document.getElementById('upi_screenshot').disabled = false;
                }
            });
        });

        // Copy to clipboard function
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                // Show success message
                const toast = document.createElement('div');
                toast.className = 'toast align-items-center text-white bg-success border-0 position-fixed';
                toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
                toast.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-check me-2"></i>Copied to clipboard!
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                `;
                document.body.appendChild(toast);
                
                const bsToast = new bootstrap.Toast(toast);
                bsToast.show();
                
                // Remove toast after it's hidden
                toast.addEventListener('hidden.bs.toast', () => {
                    document.body.removeChild(toast);
                });
            }).catch(function(err) {
                console.error('Could not copy text: ', err);
                alert('Copied: ' + text);
            });
        }

        // Custom form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form.needs-validation');
            
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                event.stopPropagation();
                
                let isValid = true;
                let errorMessage = '';
                
                // Check if payment method is selected
                const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
                if (!paymentMethod) {
                    isValid = false;
                    errorMessage = 'Please select a payment method';
                } else {
                    // Check if corresponding screenshot is uploaded
                    const activeFileInput = document.querySelector('input[name="payment_screenshot"]:not([disabled])');
                    if (!activeFileInput || !activeFileInput.files || activeFileInput.files.length === 0) {
                        isValid = false;
                        errorMessage = 'Payment screenshot is required for all transactions';
                    }
                }
                
                // Check other required fields
                const requiredFields = ['billing_name', 'billing_email', 'minecraft_username'];
                for (let fieldName of requiredFields) {
                    const field = document.querySelector(`input[name="${fieldName}"]`);
                    if (!field.value.trim()) {
                        isValid = false;
                        errorMessage = fieldName === 'minecraft_username' ? 
                            'Please enter your Minecraft username' : 
                            'Please fill in all required fields';
                        break;
                    }
                }
                
                // Check terms checkbox
                const termsCheckbox = document.getElementById('terms');
                if (!termsCheckbox.checked) {
                    isValid = false;
                    errorMessage = 'You must accept the terms and conditions';
                }
                
                if (isValid) {
                    // Show loading state
                    const submitBtn = event.target.querySelector('button[type="submit"]');
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
                    submitBtn.disabled = true;
                    
                    // Remove any existing error alerts
                    const existingAlert = document.querySelector('.checkout-error-alert');
                    if (existingAlert) {
                        existingAlert.remove();
                    }
                    
                    // Submit the form
                    form.submit();
                } else {
                    // Show error message
                    let alertDiv = document.querySelector('.checkout-error-alert');
                    if (!alertDiv) {
                        alertDiv = document.createElement('div');
                        alertDiv.className = 'alert alert-danger checkout-error-alert';
                        form.insertBefore(alertDiv, form.firstChild);
                    }
                    alertDiv.innerHTML = `<i class="fas fa-exclamation-circle me-2"></i>${errorMessage}`;
                    alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                
                this.classList.add('was-validated');
            });
        });
    </script>
</body>
</html>
