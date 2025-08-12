<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized access");
}

// Get order details
if (isset($_POST['order_number'])) {
    $order_number = $_POST['order_number'];
    
    $stmt = $conn->prepare("SELECT * FROM orders WHERE order_number = ?");
    $stmt->bind_param("s", $order_number);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result->fetch_assoc();
    
    if (!$order) {
        die("Order not found");
    }
    
    // Create image
    $width = 800;
    $height = 600;
    $image = imagecreatetruecolor($width, $height);
    
    // Colors
    $white = imagecolorallocate($image, 255, 255, 255);
    $black = imagecolorallocate($image, 0, 0, 0);
    $red = imagecolorallocate($image, 255, 77, 77); // Light red for the header and footer
    $blue = imagecolorallocate($image, 77, 77, 255); // Light blue for important text like "Total"
    $gray = imagecolorallocate($image, 211, 211, 211); // Light gray for borders
    
    // Fill background
    imagefill($image, 0, 0, $white);
    
    // Add border
    imagerectangle($image, 0, 0, $width-1, $height-1, $gray);
    
    // Add header background
    $header_height = 80;
    imagefilledrectangle($image, 0, 0, $width, $header_height, $red);
    
    // Add text
    $font_path = realpath(dirname(__FILE__)) . '/arial.ttf'; // Make sure this font exists in your directory
    $use_ttf = file_exists($font_path);
    
    // Header
    if ($use_ttf) {
        imagettftext($image, 36, 0, 50, 50, $white, $font_path, "Kushi Fitness");
        imagettftext($image, 18, 0, 50, 90, $white, $font_path, "Order Receipt");
    } else {
        imagestring($image, 5, 50, 40, "Kushi Fitness", $red);
        imagestring($image, 3, 50, 70, "Order Receipt", $white);
    }
    
    // Order details
    $order_date = date('M j, Y h:i A', strtotime($order['created_at']));
    
    $y = 120;
    if ($use_ttf) {
        imagettftext($image, 14, 0, 50, $y, $black, $font_path, "Order Number: " . $order['order_number']);
        imagettftext($image, 14, 0, 50, $y + 30, $black, $font_path, "Customer: " . $order['customer_name']);
        imagettftext($image, 14, 0, 50, $y + 60, $black, $font_path, "Date: " . $order_date);
    } else {
        imagestring($image, 2, 50, $y, "Order Number: " . $order['order_number'], $black);
        imagestring($image, 2, 50, $y + 20, "Customer: " . $order['customer_name'], $black);
        imagestring($image, 2, 50, $y + 40, "Date: " . $order_date, $black);
    }
    
    // Products header with blue
    $y += 90;
    if ($use_ttf) {
        imagettftext($image, 14, 0, 50, $y, $blue, $font_path, "Product");
        imagettftext($image, 14, 0, 400, $y, $blue, $font_path, "Qty");
        imagettftext($image, 14, 0, 500, $y, $blue, $font_path, "Price");
    } else {
        imagestring($image, 2, 50, $y, "Product", $blue);
        imagestring($image, 2, 400, $y, "Qty", $blue);
        imagestring($image, 2, 500, $y, "Price", $blue);
    }
    
    // Products
    $products = json_decode($order['product_details'], true);
    $y += 30;
    $total = 0;
    
    foreach ($products as $product) {
        $subtotal = $product['price'] * $product['quantity'];
        $total += $subtotal;
        
        if ($use_ttf) {
            imagettftext($image, 12, 0, 50, $y, $black, $font_path, $product['name']);
            imagettftext($image, 12, 0, 400, $y, $black, $font_path, $product['quantity']);
            imagettftext($image, 12, 0, 500, $y, $black, $font_path, "$" . number_format($product['price'], 2));
        } else {
            imagestring($image, 2, 50, $y-10, $product['name'], $black);
            imagestring($image, 2, 400, $y-10, $product['quantity'], $black);
            imagestring($image, 2, 500, $y-10, "$" . number_format($product['price'], 2), $black);
        }
        
        $y += 30;
    }
    
    // Total with a bold blue color
    $y += 20;
    if ($use_ttf) {
        imagettftext($image, 16, 0, 400, $y, $blue, $font_path, "Total:");
        imagettftext($image, 16, 0, 500, $y, $blue, $font_path, "$" . number_format($total, 2));
    } else {
        imagestring($image, 3, 400, $y, "Total:", $blue);
        imagestring($image, 3, 500, $y, "$" . number_format($total, 2), $blue);
    }
    
    // Footer
    $y += 40;
    if ($use_ttf) {
        imagettftext($image, 10, 0, 50, $height - 40, $gray, $font_path, "Thank you for shopping with Kushi Fitness!");
    } else {
        imagestring($image, 1, 50, $height - 40, "Thank you for shopping with Kushi Fitness!", $gray);
    }
    
    // Output image
    header('Content-Type: image/png');
    header('Content-Disposition: attachment; filename="receipt_' . $order_number . '.png"');
    imagepng($image);
    imagedestroy($image);
    exit();
} else {
    die("Invalid request");
}
?>
