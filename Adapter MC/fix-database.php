<?php
require_once 'config/config.php';

echo "<h2>Database Fix</h2>";

try {
    // Add the missing product_files column
    echo "Checking product_files column...<br>";
    try {
        $pdo->exec("ALTER TABLE products ADD COLUMN product_files JSON AFTER screenshots");
        echo "✅ Added product_files column<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "✅ product_files column already exists<br>";
        } else {
            echo "❌ Error adding product_files column: " . $e->getMessage() . "<br>";
        }
    }
    
    // Update status enum
    echo "Updating status enum...<br>";
    try {
        $pdo->exec("ALTER TABLE products MODIFY COLUMN status ENUM('active', 'inactive', 'draft', 'deleted') DEFAULT 'active'");
        echo "✅ Updated status enum<br>";
    } catch (PDOException $e) {
        echo "❌ Error updating status enum: " . $e->getMessage() . "<br>";
    }
    
    // Update categories
    echo "Updating categories...<br>";
    $pdo->exec("DELETE FROM categories");
    $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->execute(['Ranks', 'ranks', 'Premium ranks and privileges for your server']);
    $stmt->execute(['Coins', 'coins', 'In-game currency and virtual coins']);
    echo "✅ Updated categories<br>";
    
    // Add payment_screenshot column to orders table
    echo "Adding payment_screenshot column...<br>";
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN payment_screenshot VARCHAR(255) AFTER transaction_id");
        echo "✅ Added payment_screenshot column<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "✅ payment_screenshot column already exists<br>";
        } else {
            echo "❌ Error adding payment_screenshot column: " . $e->getMessage() . "<br>";
        }
    }
    
    echo "<br><strong style='color: green;'>✅ Database fixed successfully!</strong><br>";
    echo "<a href='admin/products.php'>Go to Products</a> | <a href='admin/add-product.php'>Add Product</a>";
    
} catch (PDOException $e) {
    echo "<strong style='color: red;'>❌ Error: " . $e->getMessage() . "</strong>";
}
?>
