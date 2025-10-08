<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Setup - Adapter MC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h2>🔧 Admin Setup</h2>
                    </div>
                    <div class="card-body">
                        <?php
                        require_once 'config/config.php';

                        // Generate password hash for admin123
                        $password = 'admin123';
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                        echo "<p><strong>Setting up admin account...</strong></p>";

                        try {
                            // First, let's check if the admins table exists
                            $stmt = $pdo->query("SHOW TABLES LIKE 'admins'");
                            if (!$stmt->fetch()) {
                                echo "<div class='alert alert-danger'>❌ Admins table doesn't exist. Please run the database schema first.</div>";
                                exit;
                            }

                            // Check if admin exists
                            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = 'admin@adaptermc.com'");
                            $stmt->execute();
                            $admin = $stmt->fetch();
                            
                            if ($admin) {
                                // Update existing admin
                                $stmt = $pdo->prepare("UPDATE admins SET password = ?, status = 'active' WHERE email = 'admin@adaptermc.com'");
                                $stmt->execute([$hashed_password]);
                                echo "<div class='alert alert-success'>✅ Admin password updated successfully!</div>";
                            } else {
                                // Create new admin
                                $stmt = $pdo->prepare("INSERT INTO admins (name, email, password, role, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                                $stmt->execute(['Super Admin', 'admin@adaptermc.com', $hashed_password, 'super_admin', 'active']);
                                echo "<div class='alert alert-success'>✅ Admin user created successfully!</div>";
                            }
                            
                            // Verify the admin can login
                            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = 'admin@adaptermc.com'");
                            $stmt->execute();
                            $admin = $stmt->fetch();
                            
                            if ($admin && password_verify('admin123', $admin['password'])) {
                                echo "<div class='alert alert-success'>✅ Password verification successful!</div>";
                                echo "<div class='card mt-3'>";
                                echo "<div class='card-header'><strong>Admin Login Details</strong></div>";
                                echo "<div class='card-body'>";
                                echo "<ul class='list-unstyled'>";
                                echo "<li><strong>Email:</strong> <code>admin@adaptermc.com</code></li>";
                                echo "<li><strong>Password:</strong> <code>admin123</code></li>";
                                echo "<li><strong>Status:</strong> <span class='badge bg-success'>" . $admin['status'] . "</span></li>";
                                echo "<li><strong>Role:</strong> <span class='badge bg-primary'>" . $admin['role'] . "</span></li>";
                                echo "</ul>";
                                echo "</div>";
                                echo "</div>";
                            } else {
                                echo "<div class='alert alert-danger'>❌ Password verification failed!</div>";
                                echo "<p>Debug info:</p>";
                                echo "<pre>";
                                echo "Admin found: " . ($admin ? 'Yes' : 'No') . "\n";
                                if ($admin) {
                                    echo "Admin ID: " . $admin['id'] . "\n";
                                    echo "Admin Email: " . $admin['email'] . "\n";
                                    echo "Admin Status: " . $admin['status'] . "\n";
                                    echo "Password Hash: " . substr($admin['password'], 0, 20) . "...\n";
                                    echo "Password Verify: " . (password_verify('admin123', $admin['password']) ? 'Success' : 'Failed') . "\n";
                                }
                                echo "</pre>";
                            }
                            
                        } catch (PDOException $e) {
                            echo "<div class='alert alert-danger'>❌ Database error: " . $e->getMessage() . "</div>";
                        }
                        ?>
                        
                        <hr>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="admin/login.php" class="btn btn-primary">Go to Admin Login</a>
                            <a href="index.php" class="btn btn-secondary">Go to Homepage</a>
                        </div>
                        
                        <div class="alert alert-warning mt-3">
                            <strong>Security Note:</strong> Please delete this file (setup-admin.php) after use!
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
