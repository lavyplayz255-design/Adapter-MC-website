<?php
require_once __DIR__ . '/../config/config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Set content type to JSON
header('Content-Type: application/json');

// Check if admin is logged in
if (!isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
        exit;
    }

    $product_id = (int)($input['product_id'] ?? 0);
    $type = $input['type'] ?? ''; // 'screenshot' or 'product_file'
    $index = (int)($input['index'] ?? -1);

    // Validate input
    if ($product_id <= 0 || !in_array($type, ['screenshot', 'product_file']) || $index < 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid input parameters']);
        exit;
    }

    // Get product data
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }

    $updated = false;
    $file_path_to_delete = null;

    if ($type === 'screenshot') {
        // Handle screenshot removal
        $screenshots = json_decode($product['screenshots'], true) ?: [];

        if (isset($screenshots[$index])) {
            $file_path_to_delete = '../' . $screenshots[$index];
            unset($screenshots[$index]);
            $screenshots = array_values($screenshots); // Re-index array

            // Update database
            $stmt = $pdo->prepare("UPDATE products SET screenshots = ? WHERE id = ?");
            $stmt->execute([json_encode($screenshots), $product_id]);
            $updated = true;
        }
    } elseif ($type === 'product_file') {
        // Handle product file removal
        $product_files = json_decode($product['product_files'], true) ?: [];

        if (isset($product_files[$index])) {
            $file_path_to_delete = '../' . $product_files[$index]['path'];
            unset($product_files[$index]);
            $product_files = array_values($product_files); // Re-index array

            // Update database
            $stmt = $pdo->prepare("UPDATE products SET product_files = ? WHERE id = ?");
            $stmt->execute([json_encode($product_files), $product_id]);
            $updated = true;
        }
    }

    if ($updated) {
        // Optionally delete the actual file from filesystem
        if ($file_path_to_delete && file_exists($file_path_to_delete)) {
            if (!unlink($file_path_to_delete)) {
                error_log('Failed to delete file: ' . $file_path_to_delete);
                // Don't fail the whole operation if file deletion fails
            }
        }

        echo json_encode(['success' => true, 'message' => ucfirst($type) . ' removed successfully']);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => ucfirst($type) . ' not found']);
    }

} catch (Exception $e) {
    error_log('File removal error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>
