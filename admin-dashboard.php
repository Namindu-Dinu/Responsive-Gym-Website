<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

require_once 'config.php';

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Initialize variables
$current_page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$success_message = '';
$error_message = '';

// Handle form submissions for each section
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add Class
    if (isset($_POST['add_class'])) {
        $class_name = trim($_POST['class_name']);
        $trainer_name = trim($_POST['trainer_name']);
        $class_date = trim($_POST['class_date']);
        $class_time = trim($_POST['class_time']);
        $class_category = trim($_POST['class_category']);

        $stmt = $conn->prepare("INSERT INTO classes (class_name, trainer_name, class_date, class_time, class_category) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $class_name, $trainer_name, $class_date, $class_time, $class_category);

        if ($stmt->execute()) {
            $success_message = "Class added successfully!";
        } else {
            $error_message = "Failed to add class. Please try again.";
        }
    }
    
    // Delete Class
    if (isset($_POST['delete_class'])) {
        $class_id = $_POST['class_id'];
        $stmt = $conn->prepare("DELETE FROM classes WHERE id = ?");
        $stmt->bind_param("i", $class_id);
        
        if ($stmt->execute()) {
            $success_message = "Class deleted successfully!";
        } else {
            $error_message = "Failed to delete class. Please try again.";
        }
    }
    
    // Add Product
    if (isset($_POST['add_product'])) {
        $product_name = trim($_POST['product_name']);
        $quantity = trim($_POST['quantity']);
        $price = trim($_POST['price']);
        $category = trim($_POST['category']);
        $description = trim($_POST['description']);
        
        // Handle file upload
        $image_path = '';
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = uniqid() . '_' . basename($_FILES['product_image']['name']);
            $target_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_path)) {
                $image_path = $target_path;
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO products (product_name, quantity, price, category, description, image_path) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sidsss", $product_name, $quantity, $price, $category, $description, $image_path);
        
        if ($stmt->execute()) {
            $success_message = "Product added successfully!";
        } else {
            $error_message = "Failed to add product. Please try again.";
        }
    }
    
    // Delete Product
    if (isset($_POST['delete_product'])) {
        $product_id = $_POST['product_id'];
        
        // First get image path to delete the file
        $stmt = $conn->prepare("SELECT image_path FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        
        if ($product && !empty($product['image_path']) && file_exists($product['image_path'])) {
            unlink($product['image_path']);
        }
        
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        
        if ($stmt->execute()) {
            $success_message = "Product deleted successfully!";
        } else {
            $error_message = "Failed to delete product. Please try again.";
        }
    }
    
    // Delete User
    if (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        
        // Don't allow deleting the current admin user
        if ($user_id == $_SESSION['user_id']) {
            $error_message = "You cannot delete your own account while logged in.";
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $success_message = "User deleted successfully!";
            } else {
                $error_message = "Failed to delete user. Please try again.";
            }
        }
    }
    
    // Update Order Status
    if (isset($_POST['update_order_status'])) {
        $order_id = $_POST['order_id'];
        $order_status = $_POST['order_status'];
        
        $stmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
        $stmt->bind_param("si", $order_status, $order_id);
        
        if ($stmt->execute()) {
            $success_message = "Order status updated successfully!";
        } else {
            $error_message = "Failed to update order status. Please try again.";
        }
    }
    
    // Delete Order
    if (isset($_POST['delete_order'])) {
        $order_id = $_POST['order_id'];
        
        $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        
        if ($stmt->execute()) {
            $success_message = "Order deleted successfully!";
        } else {
            $error_message = "Failed to delete order. Please try again.";
        }
    }
    
    // Delete Feedback
    if (isset($_POST['delete_feedback'])) {
        $feedback_id = $_POST['feedback_id'];
        
        $stmt = $conn->prepare("DELETE FROM feedback WHERE id = ?");
        $stmt->bind_param("i", $feedback_id);
        
        if ($stmt->execute()) {
            $success_message = "Feedback deleted successfully!";
        } else {
            $error_message = "Failed to delete feedback. Please try again.";
        }
    }
    
    // Add Trainer
    if (isset($_POST['add_trainer'])) {
        $trainer_name = trim($_POST['trainer_name']);
        $experience_years = trim($_POST['experience_years']);
        $about = trim($_POST['about']);
        
        // Handle file upload
        $image_path = '';
        if (isset($_FILES['trainer_image']) && $_FILES['trainer_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/trainers/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = uniqid() . '_' . basename($_FILES['trainer_image']['name']);
            $target_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['trainer_image']['tmp_name'], $target_path)) {
                $image_path = $target_path;
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO trainers (trainer_name, experience_years, about, image_path) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siss", $trainer_name, $experience_years, $about, $image_path);
        
        if ($stmt->execute()) {
            $success_message = "Trainer added successfully!";
        } else {
            $error_message = "Failed to add trainer. Please try again.";
        }
    }
    
    // Delete Trainer
    if (isset($_POST['delete_trainer'])) {
        $trainer_id = $_POST['trainer_id'];
        
        // First get image path to delete the file
        $stmt = $conn->prepare("SELECT image_path FROM trainers WHERE id = ?");
        $stmt->bind_param("i", $trainer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $trainer = $result->fetch_assoc();
        
        if ($trainer && !empty($trainer['image_path']) && file_exists($trainer['image_path'])) {
            unlink($trainer['image_path']);
        }
        
        $stmt = $conn->prepare("DELETE FROM trainers WHERE id = ?");
        $stmt->bind_param("i", $trainer_id);
        
        if ($stmt->execute()) {
            $success_message = "Trainer deleted successfully!";
        } else {
            $error_message = "Failed to delete trainer. Please try again.";
        }
    }
}

// Fetch data for each section
$classes = [];
$products = [];
$users = [];
$orders = [];
$feedback = [];
$trainers = [];

// Fetch classes
$result = $conn->query("SELECT * FROM classes ORDER BY class_date DESC, class_time DESC");
if ($result) {
    $classes = $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch products
$result = $conn->query("SELECT * FROM products ORDER BY created_at DESC");
if ($result) {
    $products = $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch users (excluding current admin)
$result = $conn->query("SELECT id, full_name, email, user_type, created_at FROM users WHERE id != {$_SESSION['user_id']} ORDER BY created_at DESC");
if ($result) {
    $users = $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch orders
$result = $conn->query("SELECT * FROM orders ORDER BY created_at DESC");
if ($result) {
    $orders = $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch feedback
$result = $conn->query("SELECT * FROM feedback ORDER BY created_at DESC");
if ($result) {
    $feedback = $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch trainers
$result = $conn->query("SELECT * FROM trainers ORDER BY created_at DESC");
if ($result) {
    $trainers = $result->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kushi Fitness - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
        :root {
            --primary: #ff6b6b;
            --secondary: #4ecdc4;
            --dark: #292f36;
            --light: #f7fff7;
            --accent: #ff9f1c;
            --sidebar-width: 250px;
            --header-height: 70px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: var(--dark);
            overflow-x: hidden;
            height: 100vh;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--dark);
            color: white;
            position: fixed;
            height: 100vh;
            transition: var(--transition);
            z-index: 100;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            transform: translateX(0);
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h3 {
            color: var(--primary);
            font-size: 22px;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.7);
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .sidebar-menu li {
            list-style: none;
            margin-bottom: 5px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: var(--transition);
            font-size: 15px;
        }

        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .sidebar-menu a i {
            margin-right: 10px;
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        .sidebar-menu a.active {
            border-left: 4px solid var(--primary);
            padding-left: 16px;
        }

        .sidebar-menu a.logout {
            color: var(--primary);
        }

        .sidebar-menu a.logout:hover {
            background: rgba(255, 107, 107, 0.1);
        }

        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: var(--transition);
        }

        /* Header Styles */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
            height: var(--header-height);
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .header-left h2 {
            color: var(--dark);
            font-size: 24px;
            font-weight: 600;
        }

        .header-right {
            display: flex;
            align-items: center;
        }

        .user-profile {
            display: flex;
            align-items: center;
            cursor: pointer;
            position: relative;
        }

        .user-profile img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
            object-fit: cover;
        }

        .user-profile .user-info h4 {
            font-size: 14px;
            margin-bottom: 3px;
        }

        .user-profile .user-info p {
            font-size: 12px;
            color: #777;
        }

        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            width: 200px;
            border-radius: 5px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            padding: 10px 0;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            z-index: 20;
        }

        .user-profile:hover .user-dropdown {
            opacity: 1;
            visibility: visible;
        }

        .user-dropdown a {
            display: block;
            padding: 10px 20px;
            color: var(--dark);
            text-decoration: none;
            transition: var(--transition);
            font-size: 14px;
        }

        .user-dropdown a:hover {
            background: #f5f7fa;
            color: var(--primary);
        }

        .user-dropdown a i {
            margin-right: 10px;
        }

        /* Content Styles */
        .content {
            padding: 30px;
            animation: fadeIn 0.5s ease;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-header h2 {
            color: var(--dark);
            font-size: 28px;
            font-weight: 600;
        }

        .page-header .breadcrumb {
            display: flex;
            align-items: center;
            font-size: 14px;
            color: #777;
        }

        .page-header .breadcrumb a {
            color: var(--primary);
            text-decoration: none;
            margin: 0 5px;
        }

        .page-header .breadcrumb a:first-child {
            margin-left: 0;
        }

        .page-header .breadcrumb a.active {
            color: var(--dark);
            pointer-events: none;
        }

        /* Card Styles */
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            overflow: hidden;
            transition: var(--transition);
        }

        .card:hover {
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            transform: translateY(-5px);
        }

        .card-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
        }

        .card-header .card-tools a {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            display: flex;
            align-items: center;
        }

        .card-header .card-tools a i {
            margin-right: 5px;
        }

        .card-body {
            padding: 20px;
        }

        /* Dashboard Stats */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 24px;
        }

        .stat-icon.users {
            background: rgba(78, 205, 196, 0.1);
            color: var(--secondary);
        }

        .stat-icon.classes {
            background: rgba(255, 107, 107, 0.1);
            color: var(--primary);
        }

        .stat-icon.products {
            background: rgba(255, 159, 28, 0.1);
            color: var(--accent);
        }

        .stat-icon.orders {
            background: rgba(41, 47, 54, 0.1);
            color: var(--dark);
        }

        .stat-info h3 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .stat-info p {
            font-size: 14px;
            color: #777;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: var(--transition);
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.2);
            outline: none;
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }

        .form-col {
            flex: 1;
            padding: 0 10px;
            min-width: 250px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn i {
            margin-right: 8px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: #ff5252;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }

        .btn-secondary {
            background: var(--secondary);
            color: white;
        }

        .btn-secondary:hover {
            background: #3dbeb6;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 205, 196, 0.3);
        }

        .btn-danger {
            background: #ff4757;
            color: white;
        }

        .btn-danger:hover {
            background: #ff2d3f;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 71, 87, 0.3);
        }

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .table th {
            background: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            font-size: 14px;
            border-bottom: 2px solid #eee;
        }

        .table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            vertical-align: middle;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .table tr:hover td {
            background: #f8f9fa;
        }

        .table .actions {
            display: flex;
            gap: 5px;
            align-items: center;
        }

        .table form {
            display: flex;
            align-items: center;
            gap: 5px;
            margin: 0;
        }

        .table .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .table .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status.preparing {
            background: #fff3e0;
            color: #e65100;
        }

        .status.packing {
            background: #e3f2fd;
            color: #1565c0;
        }

        .status.delivery {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .status.way {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .status.delivered {
            background: #e0f7fa;
            color: #00838f;
        }

        /* Alert Styles */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            animation: fadeIn 0.5s ease;
        }

        .alert i {
            margin-right: 10px;
            font-size: 18px;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }

        .alert-danger {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #c62828;
        }

        /* Image Styles */
        .img-thumbnail {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid #eee;
        }

        /* Select Styles */
        .select-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: var(--transition);
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 15px;
        }

        .select-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.2);
            outline: none;
        }

        /* File Upload Styles */
        .file-upload {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }

        .file-upload-btn {
            width: 100%;
            padding: 12px 15px;
            border: 1px dashed #ddd;
            border-radius: 8px;
            background: #f8f9fa;
            color: #777;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .file-upload-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .file-upload-input {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-upload-preview {
            margin-top: 10px;
            display: none;
        }

        .file-upload-preview img {
            max-width: 100px;
            max-height: 100px;
            border-radius: 5px;
            border: 1px solid #eee;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Responsive styles */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-menu-btn {
                display: block;
            }
        }

        @media (max-width: 768px) {
            .form-col {
                flex: 100%;
                margin-bottom: 15px;
            }
            
            .header {
                padding: 0 15px;
            }
            
            .content {
                padding: 20px 15px;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .page-header .breadcrumb {
                margin-top: 10px;
            }
        }

        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: var(--dark);
            font-size: 20px;
            cursor: pointer;
            margin-right: 15px;
        }

        /* Dashboard Welcome Animation */
        .welcome-animation {
            animation: welcomeAnimation 1.5s ease;
        }

        @keyframes welcomeAnimation {
            0% {
                opacity: 0;
                transform: translateY(20px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Dashboard Chart Container */
        .chart-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            height: 350px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
        }

        .empty-state i {
            font-size: 60px;
            color: #ddd;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            color: #777;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #999;
            margin-bottom: 20px;
        }

    </style>

</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>Kushi Fitness</h3>
                <p>Admin Dashboard</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="?page=dashboard" class="<?php echo $current_page == 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="?page=classes" class="<?php echo $current_page == 'classes' ? 'active' : ''; ?>"><i class="fas fa-dumbbell"></i> Classes</a></li>
                <li><a href="?page=products" class="<?php echo $current_page == 'products' ? 'active' : ''; ?>"><i class="fas fa-shopping-bag"></i> Products</a></li>
                <li><a href="?page=users" class="<?php echo $current_page == 'users' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="?page=orders" class="<?php echo $current_page == 'orders' ? 'active' : ''; ?>"><i class="fas fa-shopping-cart"></i> Orders</a></li>
                <li><a href="?page=feedback" class="<?php echo $current_page == 'feedback' ? 'active' : ''; ?>"><i class="fas fa-comment-alt"></i> Feedback</a></li>
                <li><a href="?page=trainers" class="<?php echo $current_page == 'trainers' ? 'active' : ''; ?>"><i class="fas fa-user-tie"></i> Trainers</a></li>
                <li><a href="?logout" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <button class="mobile-menu-btn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="header-left">
                    <h2><?php echo ucfirst($current_page); ?></h2>
                </div>
                <div class="header-right">
                    <div class="user-profile">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name']); ?>&background=ff6b6b&color=fff" alt="User">
                        <div class="user-info">
                            <h4><?php echo $_SESSION['user_name']; ?></h4>
                            <p>Admin</p>
                        </div>
                        <div class="user-dropdown">
                            <a href="#"><i class="fas fa-user"></i> Profile</a>
                            <a href="#"><i class="fas fa-cog"></i> Settings</a>
                            <a href="?logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content">
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Dashboard Page -->
                <?php if ($current_page == 'dashboard'): ?>
                    <div class="page-header">
                        <h2 class="welcome-animation">Welcome, <?php echo $_SESSION['user_name']; ?></h2>
                        <div class="breadcrumb">
                            <a href="?page=dashboard">Home</a>
                            <a href="#" class="active">Dashboard</a>
                        </div>
                    </div>
                    
                    <div class="stats-container">
                        <div class="stat-card">
                            <div class="stat-icon users">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo count($users); ?></h3>
                                <p>Total Users</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon classes">
                                <i class="fas fa-dumbbell"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo count($classes); ?></h3>
                                <p>Total Classes</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon products">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo count($products); ?></h3>
                                <p>Total Products</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon orders">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo count($orders); ?></h3>
                                <p>Total Orders</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="chart-container">
                                <h3>Recent Users</h3>
                                <canvas id="usersChart"></canvas>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="chart-container">
                                <h3>Recent Orders</h3>
                                <canvas id="ordersChart"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Recent Activities</h3>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Activity</th>
                                            <th>Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>You logged in to the system</td>
                                            <td>Just now</td>
                                        </tr>
                                        <tr>
                                            <td>New order #ORD-1234 placed</td>
                                            <td>5 minutes ago</td>
                                        </tr>
                                        <tr>
                                            <td>New user registered</td>
                                            <td>10 minutes ago</td>
                                        </tr>
                                        <tr>
                                            <td>New class "Morning Yoga" added</td>
                                            <td>1 hour ago</td>
                                        </tr>
                                        <tr>
                                            <td>New product "Protein Shake" added</td>
                                            <td>2 hours ago</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                
                <!-- Classes Page -->
                <?php elseif ($current_page == 'classes'): ?>
                    <div class="page-header">
                        <h2>Classes</h2>
                        <div class="breadcrumb">
                            <a href="?page=dashboard">Home</a>
                            <a href="#" class="active">Classes</a>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Add New Class</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-row">
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="class_name">Class Name</label>
                                            <input type="text" id="class_name" name="class_name" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="trainer_name">Trainer Name</label>
                                            <input type="text" id="trainer_name" name="trainer_name" class="form-control" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="class_date">Date</label>
                                            <input type="date" id="class_date" name="class_date" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="class_time">Time</label>
                                            <input type="time" id="class_time" name="class_time" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="class_category">Category</label>
                                            <select id="class_category" name="class_category" class="select-control" required>
                                                <option value="">Select Category</option>
                                                <option value="Cardio">Cardio</option>
                                                <option value="Strength Training">Strength Training</option>
                                                <option value="Yoga">Yoga</option>
                                                <option value="Cross Fit">Cross Fit</option>
                                                <option value="Stretching">Stretching</option>
                                                <option value="Core">Core</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" name="add_class" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add Class
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Class Schedule</h3>
                        </div>
                        <div class="card-body">
                            <?php if (empty($classes)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-dumbbell"></i>
                                    <h3>No Classes Found</h3>
                                    <p>There are no classes scheduled yet. Add a new class to get started.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Class Name</th>
                                                <th>Trainer</th>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Category</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($classes as $class): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($class['trainer_name']); ?></td>
                                                    <td><?php echo date('M j, Y', strtotime($class['class_date'])); ?></td>
                                                    <td><?php echo date('h:i A', strtotime($class['class_time'])); ?></td>
                                                    <td><?php echo htmlspecialchars($class['class_category']); ?></td>
                                                    <td class="actions">
                                                        <form method="POST" action="" style="display: inline;">
                                                            <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">
                                                            <button type="submit" name="delete_class" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this class?');">
                                                                <i class="fas fa-trash"></i> Delete
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                
                <!-- Products Page -->
                <?php elseif ($current_page == 'products'): ?>
                    <div class="page-header">
                        <h2>Products</h2>
                        <div class="breadcrumb">
                            <a href="?page=dashboard">Home</a>
                            <a href="#" class="active">Products</a>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Add New Product</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="form-row">
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="product_name">Product Name</label>
                                            <input type="text" id="product_name" name="product_name" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="quantity">Quantity</label>
                                            <input type="number" id="quantity" name="quantity" class="form-control" min="1" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="price">Price</label>
                                            <input type="number" id="price" name="price" class="form-control" min="0" step="0.01" required>
                                        </div>
                                    </div>
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="category">Category</label>
                                            <input type="text" id="category" name="category" class="form-control" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="description">Description</label>
                                    <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label>Product Image</label>
                                    <div class="file-upload">
                                        <div class="file-upload-btn">
                                            <i class="fas fa-cloud-upload-alt"></i> Choose Image
                                            <input type="file" class="file-upload-input" name="product_image" accept="image/*">
                                        </div>
                                        <div class="file-upload-preview"></div>
                                    </div>
                                </div>
                                
                                <button type="submit" name="add_product" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add Product
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Product List</h3>
                        </div>
                        <div class="card-body">
                            <?php if (empty($products)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-shopping-bag"></i>
                                    <h3>No Products Found</h3>
                                    <p>There are no products added yet. Add a new product to get started.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Image</th>
                                                <th>Name</th>
                                                <th>Quantity</th>
                                                <th>Price</th>
                                                <th>Category</th>
                                                <th>Description</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($products as $product): ?>
                                                <tr>
                                                    <td>
                                                        <?php if (!empty($product['image_path'])): ?>
                                                            <img src="<?php echo $product['image_path']; ?>" class="img-thumbnail" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                                                        <?php else: ?>
                                                            <div class="img-thumbnail" style="display: flex; align-items: center; justify-content: center; background: #f5f5f5;">
                                                                <i class="fas fa-image" style="font-size: 20px; color: #ddd;"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                                    <td><?php echo $product['quantity']; ?></td>
                                                    <td>$<?php echo number_format($product['price'], 2); ?></td>
                                                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                                                    <td><?php echo !empty($product['description']) ? htmlspecialchars(substr($product['description'], 0, 50)) . (strlen($product['description']) > 50 ? '...' : '') : 'N/A'; ?></td>
                                                    <td class="actions">
                                                        <form method="POST" action="" style="display: inline;">
                                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                            <button type="submit" name="delete_product" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this product?');">
                                                                <i class="fas fa-trash"></i> Delete
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                
                <!-- Users Page -->
                <?php elseif ($current_page == 'users'): ?>
                    <div class="page-header">
                        <h2>Users</h2>
                        <div class="breadcrumb">
                            <a href="?page=dashboard">Home</a>
                            <a href="#" class="active">Users</a>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>User List</h3>
                        </div>
                        <div class="card-body">
                            <?php if (empty($users)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-users"></i>
                                    <h3>No Users Found</h3>
                                    <p>There are no users registered yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Full Name</th>
                                                <th>Email</th>
                                                <th>User Type</th>
                                                <th>Created At</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($users as $user): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                    <td><?php echo ucfirst($user['user_type']); ?></td>
                                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                                    <td class="actions">
                                                        <form method="POST" action="" style="display: inline;">
                                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                            <button type="submit" name="delete_user" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this user?');">
                                                                <i class="fas fa-trash"></i> Delete
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                
                <!-- Orders Page -->
                <?php elseif ($current_page == 'orders'): ?>
                    <div class="page-header">
                        <h2>Orders</h2>
                        <div class="breadcrumb">
                            <a href="?page=dashboard">Home</a>
                            <a href="#" class="active">Orders</a>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Order List</h3>
                        </div>
                        <div class="card-body">
                            <?php if (empty($orders)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-shopping-cart"></i>
                                    <h3>No Orders Found</h3>
                                    <p>There are no orders placed yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Order #</th>
                                                <th>Products</th>
                                                <th>Customer</th>
                                                <th>Address</th>
                                                <th>Mobile</th>
                                                <th>Total</th>
                                                <th>Payment</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($orders as $order): 
                                                $products = json_decode($order['product_details'], true);
                                                $product_list = [];
                                                
                                                if (is_array($products)) {
                                                    foreach ($products as $product) {
                                                        $product_list[] = htmlspecialchars($product['name']) . ' (x' . $product['quantity'] . ')';
                                                    }
                                                }
                                            ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                                    <td><?php echo !empty($product_list) ? implode(', ', $product_list) : 'N/A'; ?></td>
                                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                                    <td><?php echo htmlspecialchars(substr($order['address'], 0, 20)) . (strlen($order['address']) > 20 ? '...' : ''); ?></td>
                                                    <td><?php echo htmlspecialchars($order['mobile']); ?></td>
                                                    <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                                    <td><?php echo htmlspecialchars($order['payment_method']); ?></td>
<td class="actions">
    <form method="POST" action="" style="display: inline-block; margin-right: 5px;">
        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
        <select name="order_status" class="select-control" style="width: 150px; margin-right: 5px;">
            <option value="Order preparing" <?= $order['order_status'] == 'Order preparing' ? 'selected' : '' ?>>Preparing</option>
            <option value="Order packing" <?= $order['order_status'] == 'Order packing' ? 'selected' : '' ?>>Packing</option>
            <option value="Out for delivery" <?= $order['order_status'] == 'Out for delivery' ? 'selected' : '' ?>>Out for delivery</option>
            <option value="On the way to address" <?= $order['order_status'] == 'On the way to address' ? 'selected' : '' ?>>On the way</option>
            <option value="Delivered" <?= $order['order_status'] == 'Delivered' ? 'selected' : '' ?>>Delivered</option>
        </select>
        <button type="submit" name="update_order_status" class="btn btn-primary btn-sm">
            <i class="fas fa-save"></i> Update
        </button>
    </form>
    
    <form method="POST" action="" style="display: inline-block;">
        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
        <button type="submit" name="delete_order" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?');">
            <i class="fas fa-trash"></i> Delete
        </button>
    </form>
</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                <!-- Feedback Page -->
                <?php elseif ($current_page == 'feedback'): ?>
                    <div class="page-header">
                        <h2>Feedback</h2>
                        <div class="breadcrumb">
                            <a href="?page=dashboard">Home</a>
                            <a href="#" class="active">Feedback</a>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Customer Feedback</h3>
                        </div>
                        <div class="card-body">
                            <?php if (empty($feedback)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-comment-alt"></i>
                                    <h3>No Feedback Found</h3>
                                    <p>There is no customer feedback yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Customer Name</th>
                                                <th>Email</th>
                                                <th>Message</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($feedback as $fb): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($fb['customer_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($fb['email']); ?></td>
                                                    <td><?php echo htmlspecialchars(substr($fb['message'], 0, 50)) . (strlen($fb['message']) > 50 ? '...' : ''); ?></td>
                                                    <td class="actions">
                                                        <form method="POST" action="" style="display: inline;">
                                                            <input type="hidden" name="feedback_id" value="<?php echo $fb['id']; ?>">
                                                            <button type="submit" name="delete_feedback" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this feedback?');">
                                                                <i class="fas fa-trash"></i> Delete
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                
                <!-- Trainers Page -->
                <?php elseif ($current_page == 'trainers'): ?>
                    <div class="page-header">
                        <h2>Trainers</h2>
                        <div class="breadcrumb">
                            <a href="?page=dashboard">Home</a>
                            <a href="#" class="active">Trainers</a>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Add New Trainer</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="form-row">
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="trainer_name">Trainer Name</label>
                                            <input type="text" id="trainer_name" name="trainer_name" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="experience_years">Experience (Years)</label>
                                            <input type="number" id="experience_years" name="experience_years" class="form-control" min="0" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="about">About Trainer</label>
                                    <textarea id="about" name="about" class="form-control" rows="3" required></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label>Trainer Image</label>
                                    <div class="file-upload">
                                        <div class="file-upload-btn">
                                            <i class="fas fa-cloud-upload-alt"></i> Choose Image
                                            <input type="file" class="file-upload-input" name="trainer_image" accept="image/*">
                                        </div>
                                        <div class="file-upload-preview"></div>
                                    </div>
                                </div>
                                
                                <button type="submit" name="add_trainer" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add Trainer
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Trainer List</h3>
                        </div>
                        <div class="card-body">
                            <?php if (empty($trainers)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-user-tie"></i>
                                    <h3>No Trainers Found</h3>
                                    <p>There are no trainers added yet. Add a new trainer to get started.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Image</th>
                                                <th>Name</th>
                                                <th>Experience</th>
                                                <th>About</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($trainers as $trainer): ?>
                                                <tr>
                                                    <td>
                                                        <?php if (!empty($trainer['image_path'])): ?>
                                                            <img src="<?php echo $trainer['image_path']; ?>" class="img-thumbnail" alt="<?php echo htmlspecialchars($trainer['trainer_name']); ?>">
                                                        <?php else: ?>
                                                            <div class="img-thumbnail" style="display: flex; align-items: center; justify-content: center; background: #f5f5f5;">
                                                                <i class="fas fa-user" style="font-size: 20px; color: #ddd;"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($trainer['trainer_name']); ?></td>
                                                    <td><?php echo $trainer['experience_years']; ?> years</td>
                                                    <td><?php echo htmlspecialchars(substr($trainer['about'], 0, 50)) . (strlen($trainer['about']) > 50 ? '...' : ''); ?></td>
                                                    <td class="actions">
                                                        <form method="POST" action="" style="display: inline;">
                                                            <input type="hidden" name="trainer_id" value="<?php echo $trainer['id']; ?>">
                                                            <button type="submit" name="delete_trainer" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this trainer?');">
                                                                <i class="fas fa-trash"></i> Delete
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Mobile Menu Toggle
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        const sidebar = document.querySelector('.sidebar');
        
        mobileMenuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
        
        // File Upload Preview
        const fileUploadInputs = document.querySelectorAll('.file-upload-input');
        fileUploadInputs.forEach(input => {
            input.addEventListener('change', function() {
                const preview = this.closest('.file-upload').querySelector('.file-upload-preview');
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                        preview.style.display = 'block';
                    }
                    reader.readAsDataURL(this.files[0]);
                }
            });
        });
        
        // Dashboard Charts
        <?php if ($current_page == 'dashboard'): ?>
            // Users Chart
            const usersCtx = document.getElementById('usersChart').getContext('2d');
            const usersChart = new Chart(usersCtx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
                    datasets: [{
                        label: 'New Users',
                        data: [12, 19, 15, 22, 18, 25, 30],
                        backgroundColor: 'rgba(78, 205, 196, 0.2)',
                        borderColor: 'rgba(78, 205, 196, 1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
            
            // Orders Chart
            const ordersCtx = document.getElementById('ordersChart').getContext('2d');
            const ordersChart = new Chart(ordersCtx, {
                type: 'bar',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
                    datasets: [{
                        label: 'Orders',
                        data: [5, 12, 8, 15, 10, 18, 22],
                        backgroundColor: 'rgba(255, 107, 107, 0.7)',
                        borderColor: 'rgba(255, 107, 107, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        <?php endif; ?>

        // Add to your existing script section
document.querySelectorAll('form').forEach(form => {
    if (form.querySelector('button[name="update_order_status"]')) {
        form.addEventListener('submit', function(e) {
            const btn = this.querySelector('button[type="submit"]');
            if (btn.name === 'update_order_status') {
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
                btn.disabled = true;
            }
        });
    }  
        // Animation for page transitions
        document.addEventListener('DOMContentLoaded', () => {
            const content = document.querySelector('.content');
            content.style.animation = 'fadeIn 0.5s ease';
        });
    </script>
</body>
</html>