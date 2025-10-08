<?php
require_once '../config/config.php';

// Redirect to admin login if not logged in as admin
if (!isAdmin()) {
    redirect('admin/login.php');
}

$admin = getCurrentAdmin();
$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_general') {
        try {
            $settings = [
                'site_name' => sanitizeInput($_POST['site_name']),
                'currency' => sanitizeInput($_POST['currency']),
                'tax_rate' => (float)$_POST['tax_rate'],
                'items_per_page' => (int)$_POST['items_per_page'],
                'allow_guest_checkout' => isset($_POST['allow_guest_checkout']) ? '1' : '0',
                'auto_approve_orders' => isset($_POST['auto_approve_orders']) ? '1' : '0'
            ];
            
            foreach ($settings as $key => $value) {
                setSetting($key, $value);
            }
            
            $success = 'General settings updated successfully';
        } catch (Exception $e) {
            $error = 'Failed to update general settings';
        }
    } elseif ($action === 'update_payment') {
        try {
            $payment_settings = [
                'esewa_merchant_id' => sanitizeInput($_POST['esewa_merchant_id']),
                'esewa_phone' => sanitizeInput($_POST['esewa_phone']),
                'esewa_instructions' => sanitizeInput($_POST['esewa_instructions']),
                'upi_id' => sanitizeInput($_POST['upi_id']),
                'upi_instructions' => sanitizeInput($_POST['upi_instructions']),
                'bank_name' => sanitizeInput($_POST['bank_name']),
                'bank_account' => sanitizeInput($_POST['bank_account']),
                'bank_account_name' => sanitizeInput($_POST['bank_account_name'])
            ];
            
            // Handle eSewa QR code upload
            if (!empty($_FILES['esewa_qr_code']['name'])) {
                $upload_dir = '../uploads/settings/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = pathinfo($_FILES['esewa_qr_code']['name'], PATHINFO_EXTENSION);
                $new_filename = 'esewa_qr_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['esewa_qr_code']['tmp_name'], $upload_path)) {
                    $payment_settings['esewa_qr_path'] = 'uploads/settings/' . $new_filename;
                }
            }
            
            // Handle UPI QR code upload
            if (!empty($_FILES['upi_qr_code']['name'])) {
                $upload_dir = '../uploads/settings/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = pathinfo($_FILES['upi_qr_code']['name'], PATHINFO_EXTENSION);
                $new_filename = 'upi_qr_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['upi_qr_code']['tmp_name'], $upload_path)) {
                    $payment_settings['upi_qr_path'] = 'uploads/settings/' . $new_filename;
                }
            }
            
            foreach ($payment_settings as $key => $value) {
                setSetting($key, $value);
            }
            
            $success = 'Payment settings updated successfully';
        } catch (Exception $e) {
            $error = 'Failed to update payment settings';
        }
    } elseif ($action === 'update_email') {
        try {
            $email_settings = [
                'email_from' => sanitizeInput($_POST['email_from']),
                'email_from_name' => sanitizeInput($_POST['email_from_name']),
                'smtp_host' => sanitizeInput($_POST['smtp_host']),
                'smtp_port' => sanitizeInput($_POST['smtp_port']),
                'smtp_username' => sanitizeInput($_POST['smtp_username']),
                'smtp_password' => sanitizeInput($_POST['smtp_password']),
                'smtp_encryption' => sanitizeInput($_POST['smtp_encryption'])
            ];
            
            foreach ($email_settings as $key => $value) {
                setSetting($key, $value);
            }
            
            $success = 'Email settings updated successfully';
        } catch (Exception $e) {
            $error = 'Failed to update email settings';
        }
    }
    
    // Handle Google OAuth settings
    if ($_POST['action'] === 'update_oauth') {
        try {
            $oauth_settings = [
                'google_client_id' => sanitizeInput($_POST['google_client_id']),
                'google_client_secret' => sanitizeInput($_POST['google_client_secret'])
            ];
            
            foreach ($oauth_settings as $key => $value) {
                setSetting($key, $value);
            }
            
            $success = 'Google OAuth settings updated successfully';
        } catch (Exception $e) {
            $error = 'Failed to update Google OAuth settings';
        }
    }
}

// Get current settings
$current_settings = [];
$stmt = $pdo->prepare("SELECT setting_key, setting_value FROM settings");
$stmt->execute();
while ($row = $stmt->fetch()) {
    $current_settings[$row['setting_key']] = $row['setting_value'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - <?php echo SITE_NAME; ?> Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Admin Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-cog me-2"></i><?php echo SITE_NAME; ?> Admin
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">
                            <i class="fas fa-box me-1"></i>Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="orders.php">
                            <i class="fas fa-shopping-bag me-1"></i>Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users me-1"></i>Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="settings.php">
                            <i class="fas fa-cogs me-1"></i>Settings
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php" target="_blank">
                            <i class="fas fa-external-link-alt me-1"></i>View Site
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo $admin['name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-edit me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Settings Content -->
    <div class="container-fluid" style="margin-top: 76px;">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">System Settings</h1>
                </div>

                <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Settings Navigation -->
                    <div class="col-lg-3 mb-4">
                        <div class="list-group">
                            <a href="#general" class="list-group-item list-group-item-action active" data-bs-toggle="pill">
                                <i class="fas fa-cog me-2"></i>General Settings
                            </a>
                            <a href="#payment" class="list-group-item list-group-item-action" data-bs-toggle="pill">
                                <i class="fas fa-credit-card me-2"></i>Payment Gateways
                            </a>
                            <a href="#email" class="list-group-item list-group-item-action" data-bs-toggle="pill">
                                <i class="fas fa-envelope me-2"></i>Email Settings
                            </a>
                            <a href="#oauth" class="list-group-item list-group-item-action" data-bs-toggle="pill">
                                <i class="fab fa-google me-2"></i>Google OAuth
                            </a>
                            <a href="#security" class="list-group-item list-group-item-action" data-bs-toggle="pill">
                                <i class="fas fa-shield-alt me-2"></i>Security
                            </a>
                            <a href="#backup" class="list-group-item list-group-item-action" data-bs-toggle="pill">
                                <i class="fas fa-database me-2"></i>Backup & Restore
                            </a>
                        </div>
                    </div>

                    <!-- Settings Content -->
                    <div class="col-lg-9">
                        <div class="tab-content">
                            <!-- General Settings -->
                            <div class="tab-pane fade show active" id="general">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">General Settings</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="update_general">
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="site_name" class="form-label">Site Name</label>
                                                    <input type="text" class="form-control" id="site_name" name="site_name" 
                                                           value="<?php echo htmlspecialchars($current_settings['site_name'] ?? 'Adapter MC'); ?>" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="currency" class="form-label">Currency</label>
                                                    <select class="form-select" id="currency" name="currency">
                                                        <option value="NPR" <?php echo ($current_settings['currency'] ?? 'NPR') === 'NPR' ? 'selected' : ''; ?>>NPR (Nepalese Rupee)</option>
                                                        <option value="USD" <?php echo ($current_settings['currency'] ?? 'NPR') === 'USD' ? 'selected' : ''; ?>>USD (US Dollar)</option>
                                                        <option value="EUR" <?php echo ($current_settings['currency'] ?? 'NPR') === 'EUR' ? 'selected' : ''; ?>>EUR (Euro)</option>
                                                        <option value="INR" <?php echo ($current_settings['currency'] ?? 'NPR') === 'INR' ? 'selected' : ''; ?>>INR (Indian Rupee)</option>
                                                    </select>
                                                </div>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="tax_rate" class="form-label">Tax Rate (%)</label>
                                                    <input type="number" class="form-control" id="tax_rate" name="tax_rate" 
                                                           value="<?php echo $current_settings['tax_rate'] ?? '13'; ?>" step="0.01" min="0" max="100">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="items_per_page" class="form-label">Items Per Page</label>
                                                    <select class="form-select" id="items_per_page" name="items_per_page">
                                                        <option value="12" <?php echo ($current_settings['items_per_page'] ?? '12') === '12' ? 'selected' : ''; ?>>12</option>
                                                        <option value="24" <?php echo ($current_settings['items_per_page'] ?? '12') === '24' ? 'selected' : ''; ?>>24</option>
                                                        <option value="36" <?php echo ($current_settings['items_per_page'] ?? '12') === '36' ? 'selected' : ''; ?>>36</option>
                                                        <option value="48" <?php echo ($current_settings['items_per_page'] ?? '12') === '48' ? 'selected' : ''; ?>>48</option>
                                                    </select>
                                                </div>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="allow_guest_checkout" name="allow_guest_checkout" 
                                                               <?php echo ($current_settings['allow_guest_checkout'] ?? '0') === '1' ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="allow_guest_checkout">
                                                            Allow Guest Checkout
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="auto_approve_orders" name="auto_approve_orders" 
                                                               <?php echo ($current_settings['auto_approve_orders'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="auto_approve_orders">
                                                            Auto Approve Orders
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Save General Settings
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Settings -->
                            <div class="tab-pane fade" id="payment">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Payment Gateway Settings</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST" enctype="multipart/form-data">
                                            <input type="hidden" name="action" value="update_payment">
                                            
                                            <h6 class="mb-3">eSewa Configuration</h6>
                                            <div class="mb-3">
                                                <label for="esewa_merchant_id" class="form-label">eSewa Merchant ID</label>
                                                <input type="text" class="form-control" id="esewa_merchant_id" name="esewa_merchant_id" 
                                                       value="<?php echo htmlspecialchars($current_settings['esewa_merchant_id'] ?? ''); ?>">
                                                <div class="form-text">Your eSewa merchant ID for payment processing</div>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="esewa_phone" class="form-label">eSewa Phone Number</label>
                                                    <input type="text" class="form-control" id="esewa_phone" name="esewa_phone" 
                                                           value="<?php echo htmlspecialchars($current_settings['esewa_phone'] ?? ''); ?>" 
                                                           placeholder="98XXXXXXXX">
                                                    <div class="form-text">Phone number for eSewa payments</div>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="esewa_qr_code" class="form-label">eSewa QR Code</label>
                                                    <input type="file" class="form-control" id="esewa_qr_code" name="esewa_qr_code" accept="image/*">
                                                    <div class="form-text">Upload QR code image for eSewa payments</div>
                                                    <?php if (!empty($current_settings['esewa_qr_path'])): ?>
                                                    <div class="mt-2">
                                                        <img src="../<?php echo $current_settings['esewa_qr_path']; ?>" class="img-thumbnail" style="max-width: 100px;">
                                                        <small class="text-muted d-block">Current QR Code</small>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="esewa_instructions" class="form-label">Payment Instructions</label>
                                                <textarea class="form-control" id="esewa_instructions" name="esewa_instructions" rows="3" 
                                                          placeholder="Enter instructions for customers on how to make eSewa payments..."><?php echo htmlspecialchars($current_settings['esewa_instructions'] ?? ''); ?></textarea>
                                                <div class="form-text">Instructions shown to customers during eSewa payment</div>
                                            </div>
                                            
                                            <hr>
                                            
                                            <h6 class="mb-3">UPI Configuration</h6>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="upi_id" class="form-label">UPI ID</label>
                                                    <input type="text" class="form-control" id="upi_id" name="upi_id" 
                                                           value="<?php echo htmlspecialchars($current_settings['upi_id'] ?? ''); ?>" 
                                                           placeholder="merchant@upi">
                                                    <div class="form-text">Your UPI ID for receiving payments</div>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="upi_qr_code" class="form-label">UPI QR Code</label>
                                                    <input type="file" class="form-control" id="upi_qr_code" name="upi_qr_code" accept="image/*">
                                                    <div class="form-text">Upload QR code image for UPI payments</div>
                                                    <?php if (!empty($current_settings['upi_qr_path'])): ?>
                                                    <div class="mt-2">
                                                        <img src="../<?php echo $current_settings['upi_qr_path']; ?>" class="img-thumbnail" style="max-width: 100px;">
                                                        <small class="text-muted d-block">Current UPI QR Code</small>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="upi_instructions" class="form-label">UPI Payment Instructions</label>
                                                <textarea class="form-control" id="upi_instructions" name="upi_instructions" rows="3" 
                                                          placeholder="Enter instructions for customers on how to make UPI payments..."><?php echo htmlspecialchars($current_settings['upi_instructions'] ?? ''); ?></textarea>
                                                <div class="form-text">Instructions shown to customers during UPI payment</div>
                                            </div>
                                            
                                            <hr>
                                            
                                            <h6 class="mb-3">Bank Transfer Configuration</h6>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="bank_name" class="form-label">Bank Name</label>
                                                    <input type="text" class="form-control" id="bank_name" name="bank_name" 
                                                           value="<?php echo htmlspecialchars($current_settings['bank_name'] ?? ''); ?>" 
                                                           placeholder="e.g., Nepal Bank Limited">
                                                    <div class="form-text">Name of your bank</div>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="bank_account" class="form-label">Account Number</label>
                                                    <input type="text" class="form-control" id="bank_account" name="bank_account" 
                                                           value="<?php echo htmlspecialchars($current_settings['bank_account'] ?? ''); ?>" 
                                                           placeholder="XXXX-XXXX-XXXX">
                                                    <div class="form-text">Your bank account number</div>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="bank_account_name" class="form-label">Account Holder Name</label>
                                                <input type="text" class="form-control" id="bank_account_name" name="bank_account_name" 
                                                       value="<?php echo htmlspecialchars($current_settings['bank_account_name'] ?? ''); ?>" 
                                                       placeholder="Account holder name">
                                                <div class="form-text">Name on the bank account</div>
                                            </div>
                                            
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Save Payment Settings
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Email Settings -->
                            <div class="tab-pane fade" id="email">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Email Configuration</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="update_email">
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="email_from" class="form-label">From Email</label>
                                                    <input type="email" class="form-control" id="email_from" name="email_from" 
                                                           value="<?php echo htmlspecialchars($current_settings['email_from'] ?? 'noreply@adaptermc.com'); ?>">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="email_from_name" class="form-label">From Name</label>
                                                    <input type="text" class="form-control" id="email_from_name" name="email_from_name" 
                                                           value="<?php echo htmlspecialchars($current_settings['email_from_name'] ?? 'Adapter MC'); ?>">
                                                </div>
                                            </div>
                                            
                                            <h6 class="mb-3">SMTP Configuration</h6>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="smtp_host" class="form-label">SMTP Host</label>
                                                    <input type="text" class="form-control" id="smtp_host" name="smtp_host" 
                                                           value="<?php echo htmlspecialchars($current_settings['smtp_host'] ?? ''); ?>" 
                                                           placeholder="smtp.gmail.com">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="smtp_port" class="form-label">SMTP Port</label>
                                                    <input type="number" class="form-control" id="smtp_port" name="smtp_port" 
                                                           value="<?php echo htmlspecialchars($current_settings['smtp_port'] ?? '587'); ?>">
                                                </div>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="smtp_username" class="form-label">SMTP Username</label>
                                                    <input type="text" class="form-control" id="smtp_username" name="smtp_username" 
                                                           value="<?php echo htmlspecialchars($current_settings['smtp_username'] ?? ''); ?>">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="smtp_password" class="form-label">SMTP Password</label>
                                                    <input type="password" class="form-control" id="smtp_password" name="smtp_password" 
                                                           value="<?php echo htmlspecialchars($current_settings['smtp_password'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="smtp_encryption" class="form-label">SMTP Encryption</label>
                                                <select class="form-select" id="smtp_encryption" name="smtp_encryption">
                                                    <option value="tls" <?php echo ($current_settings['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                                    <option value="ssl" <?php echo ($current_settings['smtp_encryption'] ?? 'tls') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                                    <option value="none" <?php echo ($current_settings['smtp_encryption'] ?? 'tls') === 'none' ? 'selected' : ''; ?>>None</option>
                                                </select>
                                            </div>
                                            
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Save Email Settings
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary ms-2" onclick="testEmail()">
                                                <i class="fas fa-paper-plane me-2"></i>Test Email
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Google OAuth Settings -->
                            <div class="tab-pane fade" id="oauth">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Google OAuth Configuration</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="alert alert-info">
                                            <i class="fab fa-google me-2"></i>
                                            <strong>Setup Instructions:</strong>
                                            <ol class="mb-0 mt-2">
                                                <li>Go to <a href="https://console.developers.google.com/" target="_blank">Google Cloud Console</a></li>
                                                <li>Create a new project or select existing one</li>
                                                <li>Enable Google+ API</li>
                                                <li>Create OAuth 2.0 credentials</li>
                                                <li>Set authorized redirect URI to: <code><?php echo SITE_URL; ?>/auth/login.php</code></li>
                                                <li>Copy Client ID and Client Secret below</li>
                                            </ol>
                                        </div>
                                        
                                        <form method="POST">
                                            <input type="hidden" name="action" value="update_oauth">
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="google_client_id" class="form-label">Google Client ID</label>
                                                    <input type="text" class="form-control" id="google_client_id" name="google_client_id" 
                                                           value="<?php echo htmlspecialchars($current_settings['google_client_id'] ?? ''); ?>" 
                                                           placeholder="123456789-abcdef.apps.googleusercontent.com">
                                                    <div class="form-text">Your Google OAuth Client ID</div>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="google_client_secret" class="form-label">Google Client Secret</label>
                                                    <input type="password" class="form-control" id="google_client_secret" name="google_client_secret" 
                                                           value="<?php echo htmlspecialchars($current_settings['google_client_secret'] ?? ''); ?>" 
                                                           placeholder="Enter your client secret">
                                                    <div class="form-text">Your Google OAuth Client Secret</div>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <div class="alert alert-warning">
                                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                                    <strong>Current Status:</strong>
                                                    <?php if (!empty($current_settings['google_client_id']) && $current_settings['google_client_id'] !== 'your-google-client-id.apps.googleusercontent.com'): ?>
                                                        <span class="text-success">✅ Google Login is configured and active</span>
                                                    <?php else: ?>
                                                        <span class="text-warning">⚠️ Google Login is not configured</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Save OAuth Settings
                                            </button>
                                            <button type="button" class="btn btn-outline-info ms-2" onclick="testGoogleOAuth()">
                                                <i class="fab fa-google me-2"></i>Test Google Login
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Security Settings -->
                            <div class="tab-pane fade" id="security">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Security Settings</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Security features will be implemented in the next phase.
                                        </div>
                                        
                                        <h6>Planned Security Features:</h6>
                                        <ul>
                                            <li>Two-Factor Authentication</li>
                                            <li>Login Attempt Limits</li>
                                            <li>IP Whitelisting</li>
                                            <li>Session Timeout Settings</li>
                                            <li>Password Policy Configuration</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Backup Settings -->
                            <div class="tab-pane fade" id="backup">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Backup & Restore</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Backup and restore functionality will be implemented in the next phase.
                                        </div>
                                        
                                        <h6>Planned Backup Features:</h6>
                                        <ul>
                                            <li>Automated Database Backups</li>
                                            <li>File System Backups</li>
                                            <li>Scheduled Backup Jobs</li>
                                            <li>Cloud Storage Integration</li>
                                            <li>One-Click Restore</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function testEmail() {
            alert('Test email functionality coming soon!');
        }
        
        function testGoogleOAuth() {
            const clientId = document.getElementById('google_client_id').value;
            if (!clientId || clientId === 'your-google-client-id.apps.googleusercontent.com') {
                alert('Please configure Google Client ID first!');
                return;
            }
            
            // Open Google OAuth test in new window
            const testUrl = '../auth/login.php';
            window.open(testUrl, '_blank', 'width=500,height=600');
        }
    </script>
</body>
</html>
