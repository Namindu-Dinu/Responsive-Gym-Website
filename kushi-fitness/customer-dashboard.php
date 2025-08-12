<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update Profile
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $mobile = trim($_POST['mobile']);
        
        // Validate inputs
        if (empty($full_name) || empty($email)) {
            $error_message = "Full name and email are required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Invalid email format";
        } else {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $full_name, $email, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_email'] = $email;
                $success_message = "Profile updated successfully!";
            } else {
                $error_message = "Failed to update profile. Please try again.";
            }
        }
    }
    
    // Class Booking
    if (isset($_POST['book_class'])) {
        $customer_name = trim($_POST['customer_name']);
        $email = trim($_POST['email']);
        $mobile = trim($_POST['mobile']);
        $class_id = $_POST['class_id'];
        $class_name = $_POST['class_name'];
        
        $stmt = $conn->prepare("INSERT INTO bookings (customer_name, email, mobile, class_id, class_name) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssis", $customer_name, $email, $mobile, $class_id, $class_name);
        
        if ($stmt->execute()) {
            $success_message = "Class booked successfully!";
        } else {
            $error_message = "Failed to book class. Please try again.";
        }
    }
    
// Product Purchase
if (isset($_POST['checkout'])) {
    $customer_name = trim($_POST['customer_name']);
    $address = trim($_POST['address']);
    $mobile = trim($_POST['mobile']);
    $payment_method = trim($_POST['payment_method']);
    $total_amount = 0;
    
    // Calculate total from cart
    $cart_items = [];
    if (isset($_SESSION['cart'])) {  // This line had the error - extra opening parenthesis
        foreach ($_SESSION['cart'] as $product_id => $item) {
            $stmt = $conn->prepare("SELECT product_name, price FROM products WHERE id = ?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();
            
            if ($product) {
                $total_amount += $product['price'] * $item['quantity'];
                $cart_items[] = [
                    'name' => $product['product_name'],
                    'quantity' => $item['quantity'],
                    'price' => $product['price']
                ];
            }
        }
    }
    
    if (empty($cart_items)) {
        $error_message = "Your cart is empty";
    } else {
        $product_details = json_encode($cart_items);
        $order_number = 'ORD-' . strtoupper(uniqid());
        
        $stmt = $conn->prepare("INSERT INTO orders (order_number, product_details, customer_name, address, mobile, total_amount, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssds", $order_number, $product_details, $customer_name, $address, $mobile, $total_amount, $payment_method);
        
        if ($stmt->execute()) {
            unset($_SESSION['cart']);
            $success_message = "Thank you for your purchase!";
        } else {
            $error_message = "Failed to process order. Please try again.";
        }
    }
}
    
    // Feedback Submission
    if (isset($_POST['submit_feedback'])) {
        $customer_name = trim($_POST['customer_name']);
        $email = trim($_POST['email']);
        $message = trim($_POST['message']);
        
        if (empty($customer_name) || empty($email) || empty($message)) {
            $error_message = "All fields are required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Invalid email format";
        } else {
            $stmt = $conn->prepare("INSERT INTO feedback (customer_name, email, message) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $customer_name, $email, $message);
            
            if ($stmt->execute()) {
                $success_message = "Thank you for your feedback!";
            } else {
                $error_message = "Failed to submit feedback. Please try again.";
            }
        }
    }
    
    // Subscription
    if (isset($_POST['subscribe'])) {
        $customer_name = trim($_POST['customer_name']);
        $email = trim($_POST['email']);
        $mobile = trim($_POST['mobile']);
        $plan_name = trim($_POST['plan_name']);
        $plan_price = trim($_POST['plan_price']);
        $card_number = trim($_POST['card_number']);
        $card_holder = trim($_POST['card_holder']);
        $expiry_date = trim($_POST['expiry_date']);
        $cvv = trim($_POST['cvv']);
        
        if (empty($customer_name) || empty($email) || empty($mobile) || empty($plan_name) || empty($plan_price)) {
            $error_message = "All fields are required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Invalid email format";
        } else {
            $stmt = $conn->prepare("INSERT INTO subscriptions (customer_name, email, mobile, plan_name, plan_price, card_number, card_holder, expiry_date, cvv, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssdssssi", $customer_name, $email, $mobile, $plan_name, $plan_price, $card_number, $card_holder, $expiry_date, $cvv, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $success_message = "Your subscription was successful!";
            } else {
                $error_message = "Failed to process subscription. Please try again.";
            }
        }
    }
    
    // Add to Cart
    if (isset($_POST['add_to_cart'])) {
        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        
        // Initialize cart if not exists
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        // Add or update item in cart
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$product_id] = [
                'quantity' => $quantity
            ];
        }
        
        $success_message = "Product added to cart!";
    }
    
    // Remove from Cart
    if (isset($_POST['remove_from_cart'])) {
        $product_id = $_POST['product_id'];
        
        if (isset($_SESSION['cart'][$product_id])) {
            unset($_SESSION['cart'][$product_id]);
            $success_message = "Product removed from cart!";
        }
    }
}

// Fetch user data
$user = [];
$stmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
}

// Fetch classes data
$classes = [];
$result = $conn->query("SELECT * FROM classes ORDER BY class_date DESC, class_time DESC");
if ($result) {
    $classes = $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch trainers data
$trainers = [];
$result = $conn->query("SELECT * FROM trainers ORDER BY trainer_name ASC");
if ($result) {
    $trainers = $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch products data
$products = [];
$result = $conn->query("SELECT * FROM products ORDER BY product_name ASC");
if ($result) {
    $products = $result->fetch_all(MYSQLI_ASSOC);
}

// Subscription plans
$subscription_plans = [
    [
        'name' => 'Starter',
        'price' => 'LKR7500/month',
        'access' => [
            '3 Gym Visits Per Week',
            'Access to Cardio Equipment',
            'Group Classes (Yoga & Pilates)'
        ],
        'features' => [
            '1 Free Personal Training Session (per month)',
            'Access to Online Workouts (limited)',
            'Basic Nutritional Guidance'
        ]
    ],
    [
        'name' => 'Standard',
        'price' => 'LKR12000/month',
        'access' => [
            '5 Gym Visits Per Week',
            'Access to Cardio & Strength Training Equipment',
            'Full Access to Group Classes (Yoga, Zumba, CrossFit, etc.)'
        ],
        'features' => [
            '2 Free Personal Training Sessions (per month)',
            'Access to Premium Online Workouts',
            'Advanced Nutritional Plan',
            '10% Off on Kushi Fitness Gear'
        ]
    ],
    [
        'name' => 'Superior',
        'price' => 'LKR25000/month',
        'access' => [
            'Unlimited Gym Visits',
            'Full Access to All Equipment (Cardio, Strength, CrossFit, etc.)',
            'Priority Booking for Group Classes'
        ],
        'features' => [
            '4 Free Personal Training Sessions (per month)',
            'Personalized Workout Plan',
            '1 Free Massage Therapy Session (per month)',
            'VIP Access to Special Events & Workshops',
            '20% Off on Kushi Fitness Gear',
            '24/7 Gym Access'
        ]
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kushi Fitness - Customer Dashboard</title>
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

        .customer-container {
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
        }

        .table .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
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

        /* Classes Grid */
        .classes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .class-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
            animation: fadeInUp 0.5s ease;
        }

        .class-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .class-card-header {
            background: var(--primary);
            color: white;
            padding: 15px;
            text-align: center;
        }

        .class-card-header h3 {
            font-size: 18px;
            margin-bottom: 5px;
        }

        .class-card-body {
            padding: 15px;
        }

        .class-card-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .class-card-info span {
            display: flex;
            align-items: center;
        }

        .class-card-info i {
            margin-right: 5px;
            color: var(--primary);
        }

        .class-card-footer {
            padding: 15px;
            text-align: center;
            border-top: 1px solid #eee;
        }

        /* Trainers Grid */
        .trainers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .trainer-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
            animation: fadeInUp 0.5s ease;
        }

        .trainer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .trainer-card-image {
            height: 200px;
            overflow: hidden;
        }

        .trainer-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .trainer-card:hover .trainer-card-image img {
            transform: scale(1.05);
        }

        .trainer-card-body {
            padding: 15px;
            text-align: center;
        }

        .trainer-card-body h3 {
            font-size: 18px;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .trainer-card-body p {
            font-size: 14px;
            color: #777;
            margin-bottom: 10px;
        }

        .trainer-card-experience {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 10px;
        }

        .trainer-card-experience span {
            background: var(--secondary);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .product-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
            animation: fadeInUp 0.5s ease;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .product-card-image {
            height: 180px;
            overflow: hidden;
            position: relative;
        }

        .product-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .product-card:hover .product-card-image img {
            transform: scale(1.05);
        }

        .product-card-body {
            padding: 15px;
        }

        .product-card-body h3 {
            font-size: 16px;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .product-card-price {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .product-card-category {
            display: inline-block;
            background: #f5f7fa;
            color: #777;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            margin-bottom: 10px;
        }

        .product-card-footer {
            padding: 15px;
            border-top: 1px solid #eee;
        }

        .product-quantity {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }

        .product-quantity input {
            width: 60px;
            text-align: center;
            margin: 0 10px;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .product-quantity button {
            background: #f5f5f5;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .product-quantity button:hover {
            background: var(--primary);
            color: white;
        }

        /* Cart Styles */
        .cart-container {
            display: flex;
            gap: 30px;
        }

        .cart-items {
            flex: 2;
        }

        .cart-summary {
            flex: 1;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .cart-summary h3 {
            font-size: 18px;
            margin-bottom: 20px;
            color: var(--dark);
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }

        .cart-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .cart-item-image {
            width: 60px;
            height: 60px;
            border-radius: 5px;
            overflow: hidden;
            margin-right: 15px;
        }

        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .cart-item-details {
            flex: 1;
        }

        .cart-item-details h4 {
            font-size: 14px;
            margin-bottom: 5px;
        }

        .cart-item-remove {
            color: #ff4757;
            cursor: pointer;
            transition: var(--transition);
        }

        .cart-item-remove:hover {
            color: #ff2d3f;
        }

        .cart-total {
            margin-top: 20px;
            font-size: 18px;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
        }

        /* Subscription Plans */
        .plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .plan-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
            animation: fadeInUp 0.5s ease;
        }

        .plan-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .plan-card-header {
            background: var(--primary);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .plan-card-header h3 {
            font-size: 22px;
            margin-bottom: 5px;
        }

        .plan-card-price {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .plan-card-body {
            padding: 20px;
        }

        .plan-features {
            margin-bottom: 20px;
        }

        .plan-features h4 {
            font-size: 16px;
            margin-bottom: 10px;
            color: var(--dark);
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
        }

        .plan-features ul {
            list-style: none;
            margin-bottom: 15px;
        }

        .plan-features ul li {
            margin-bottom: 8px;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
        }

        .plan-features ul li i {
            color: var(--secondary);
            margin-right: 8px;
            font-size: 12px;
            margin-top: 3px;
        }

        .plan-card-footer {
            padding: 20px;
            text-align: center;
            border-top: 1px solid #eee;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            animation: fadeInUp 0.3s ease;
        }

        .modal-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 18px;
            color: var(--dark);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #777;
            transition: var(--transition);
        }

        .modal-close:hover {
            color: var(--primary);
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #eee;
            text-align: right;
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

        /* Payment Method Styles */
        .payment-method {
            margin-bottom: 20px;
        }

        .payment-option {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: var(--transition);
        }

        .payment-option:hover {
            border-color: var(--primary);
        }

        .payment-option.active {
            border-color: var(--primary);
            background: rgba(255, 107, 107, 0.05);
        }

        .payment-option input {
            margin-right: 10px;
        }

        .payment-option label {
            flex: 1;
            cursor: pointer;
        }

        .payment-details {
            padding: 15px;
            background: #f9f9f9;
            border-radius: 5px;
            margin-top: 10px;
            display: none;
        }

        .payment-details.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        /* Category Filter */
        .category-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .category-filter button {
            background: #f5f5f5;
            border: none;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            cursor: pointer;
            transition: var(--transition);
        }

        .category-filter button:hover {
            background: #eee;
        }

        .category-filter button.active {
            background: var(--primary);
            color: white;
        }


/* My Orders Specific Styles */
        .my-orders-container {
            margin-top: 5px;
        }
        
        .orders-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .orders-table th {
            background-color: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            border-bottom: 2px solid #eee;
        }
        
        .orders-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
            font-size: 14px;
        }
        
        .orders-table tr:last-child td {
            border-bottom: none;
        }
        
        .order-item {
            margin-bottom: 8px;
        }
        
        .order-item-name {
            font-weight: 500;
            display: block;
        }
        
        .order-item-qty {
            color: #777;
            font-size: 13px;
            margin-left: 5px;
        }
        
        .order-status {
            display: fixed;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-completed {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .empty-orders {
            text-align: center;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .empty-orders i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 15px;
        }
        
        .empty-orders h3 {
            color: #777;
            margin-bottom: 10px;
            font-size: 18px;
        }
        
        .empty-orders p {
            color: #999;
            margin-bottom: 20px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="customer-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>Kushi Fitness</h3>
                <p>Customer Dashboard</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="?page=dashboard" class="<?php echo $current_page == 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="?page=classes" class="<?php echo $current_page == 'classes' ? 'active' : ''; ?>"><i class="fas fa-dumbbell"></i> Classes</a></li>
                <li><a href="?page=trainers" class="<?php echo $current_page == 'trainers' ? 'active' : ''; ?>"><i class="fas fa-user-tie"></i> Trainers</a></li>
                <li><a href="?page=products" class="<?php echo $current_page == 'products' ? 'active' : ''; ?>"><i class="fas fa-shopping-bag"></i> Products</a></li>
                <li><a href="?page=feedback" class="<?php echo $current_page == 'feedback' ? 'active' : ''; ?>"><i class="fas fa-comment-alt"></i> Feedback</a></li>
                <li><a href="?page=subscriptions" class="<?php echo $current_page == 'subscriptions' ? 'active' : ''; ?>"><i class="fas fa-star"></i> Subscriptions</a></li>
                <li><a href="?page=myorders" class="<?php echo $current_page == 'myorders' ? 'active' : ''; ?>"><i class="fas fa-shopping-bag"></i> My Orders</a></li>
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
                            <p>Member</p>
                        </div>
                        <div class="user-dropdown">
                            <a href="?page=dashboard"><i class="fas fa-user"></i> Profile</a>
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
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Update Profile</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-row">
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="full_name">Full Name</label>
                                            <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="email">Email</label>
                                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="mobile">Mobile Number</label>
                                    <input type="text" id="mobile" name="mobile" class="form-control" placeholder="Enter your mobile number">
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Profile
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Quick Actions</h3>
                        </div>
                        <div class="card-body">
                            <div class="form-row">
                                <div class="form-col">
                                    <a href="?page=classes" class="btn btn-secondary" style="width: 100%;">
                                        <i class="fas fa-dumbbell"></i> Browse Classes
                                    </a>
                                </div>
                                <div class="form-col">
                                    <a href="?page=products" class="btn btn-secondary" style="width: 100%;">
                                        <i class="fas fa-shopping-bag"></i> Shop Products
                                    </a>
                                </div>
                                <div class="form-col">
                                    <a href="?page=subscriptions" class="btn btn-secondary" style="width: 100%;">
                                        <i class="fas fa-star"></i> View Subscriptions
                                    </a>
                                </div>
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
                    
                    <div class="category-filter">
                        <button class="active" data-category="all">All Classes</button>
                        <button data-category="Cardio">Cardio</button>
                        <button data-category="Strength Training">Strength Training</button>
                        <button data-category="Yoga">Yoga</button>
                        <button data-category="Cross Fit">Cross Fit</button>
                        <button data-category="Stretching">Stretching</button>
                        <button data-category="Core">Core</button>
                    </div>
                    
                    <?php if (empty($classes)): ?>
                        <div class="empty-state">
                            <i class="fas fa-dumbbell"></i>
                            <h3>No Classes Available</h3>
                            <p>There are no classes scheduled at the moment. Please check back later.</p>
                        </div>
                    <?php else: ?>
                        <div class="classes-grid">
                            <?php foreach ($classes as $class): ?>
                                <div class="class-card" data-category="<?php echo htmlspecialchars($class['class_category']); ?>">
                                    <div class="class-card-header">
                                        <h3><?php echo htmlspecialchars($class['class_name']); ?></h3>
                                        <p><?php echo htmlspecialchars($class['class_category']); ?></p>
                                    </div>
                                    <div class="class-card-body">
                                        <div class="class-card-info">
                                            <span><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($class['trainer_name']); ?></span>
                                            <span><i class="fas fa-calendar-alt"></i> <?php echo date('M j, Y', strtotime($class['class_date'])); ?></span>
                                        </div>
                                        <div class="class-card-info">
                                            <span><i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($class['class_time'])); ?></span>
                                        </div>
                                    </div>
                                    <div class="class-card-footer">
                                        <button class="btn btn-primary book-class-btn" 
                                                data-class-id="<?php echo $class['id']; ?>"
                                                data-class-name="<?php echo htmlspecialchars($class['class_name']); ?>">
                                            <i class="fas fa-plus"></i> Join Now
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                
                <!-- Trainers Page -->
                <?php elseif ($current_page == 'trainers'): ?>
                    <div class="page-header">
                        <h2>Trainers</h2>
                        <div class="breadcrumb">
                            <a href="?page=dashboard">Home</a>
                            <a href="#" class="active">Trainers</a>
                        </div>
                    </div>
                    
                    <?php if (empty($trainers)): ?>
                        <div class="empty-state">
                            <i class="fas fa-user-tie"></i>
                            <h3>No Trainers Available</h3>
                            <p>There are no trainers registered at the moment. Please check back later.</p>
                        </div>
                    <?php else: ?>
                        <div class="trainers-grid">
                            <?php foreach ($trainers as $trainer): ?>
                                <div class="trainer-card">
                                    <div class="trainer-card-image">
                                        <?php if (!empty($trainer['image_path'])): ?>
                                            <img src="<?php echo $trainer['image_path']; ?>" alt="<?php echo htmlspecialchars($trainer['trainer_name']); ?>">
                                        <?php else: ?>
                                            <img src="https://via.placeholder.com/300x200?text=Trainer" alt="Trainer">
                                        <?php endif; ?>
                                    </div>
                                    <div class="trainer-card-body">
                                        <h3><?php echo htmlspecialchars($trainer['trainer_name']); ?></h3>
                                        <div class="trainer-card-experience">
                                            <span><?php echo $trainer['experience_years']; ?>+ Years Experience</span>
                                        </div>
                                        <p><?php echo !empty($trainer['about']) ? htmlspecialchars(substr($trainer['about'], 0, 100)) . (strlen($trainer['about']) > 100 ? '...' : '') : 'Professional Fitness Trainer'; ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                
                <!-- Products Page -->
                <?php elseif ($current_page == 'products'): ?>
                    <div class="page-header">
                        <h2>Products</h2>
                        <div class="breadcrumb">
                            <a href="?page=dashboard">Home</a>
                            <a href="#" class="active">Products</a>
                        </div>
                    </div>
                    
                    <div class="cart-container">
                        <div class="cart-items">
                            <div class="category-filter">
                                <button class="active" data-category="all">All Products</button>
                                <?php
                                // Get unique categories
                                $categories = [];
                                foreach ($products as $product) {
                                    if (!in_array($product['category'], $categories)) {
                                        $categories[] = $product['category'];
                                    }
                                }
                                foreach ($categories as $category): ?>
                                    <button data-category="<?php echo htmlspecialchars($category); ?>"><?php echo htmlspecialchars($category); ?></button>
                                <?php endforeach; ?>
                            </div>
                            
                            <?php if (empty($products)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-shopping-bag"></i>
                                    <h3>No Products Available</h3>
                                    <p>There are no products available at the moment. Please check back later.</p>
                                </div>
                            <?php else: ?>
                                <div class="products-grid">
                                    <?php foreach ($products as $product): ?>
                                        <div class="product-card" data-category="<?php echo htmlspecialchars($product['category']); ?>">
                                            <div class="product-card-image">
                                                <?php if (!empty($product['image_path'])): ?>
                                                    <img src="<?php echo $product['image_path']; ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                                                <?php else: ?>
                                                    <img src="https://via.placeholder.com/300x200?text=Product" alt="Product">
                                                <?php endif; ?>
                                            </div>
                                            <div class="product-card-body">
                                                <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                                <div class="product-card-price">$<?php echo number_format($product['price'], 2); ?></div>
                                                <span class="product-card-category"><?php echo htmlspecialchars($product['category']); ?></span>
                                                <p><?php echo !empty($product['description']) ? htmlspecialchars(substr($product['description'], 0, 100)) . (strlen($product['description']) > 100 ? '...' : '') : 'No description available'; ?></p>
                                            </div>
                                            <div class="product-card-footer">
                                                <form method="POST" action="">
                                                    <div class="product-quantity">
                                                        <button type="button" class="quantity-minus">-</button>
                                                        <input type="number" name="quantity" value="1" min="1" class="quantity-input">
                                                        <button type="button" class="quantity-plus">+</button>
                                                    </div>
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <button type="submit" name="add_to_cart" class="btn btn-primary" style="width: 100%;">
                                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="cart-summary">
                            <h3>Your Cart</h3>
                            <?php if (empty($_SESSION['cart'])): ?>
                                <p>Your cart is empty</p>
                            <?php else: ?>
                                <?php 
                                $total = 0;
                                foreach ($_SESSION['cart'] as $product_id => $item): 
                                    $stmt = $conn->prepare("SELECT id, product_name, price, image_path FROM products WHERE id = ?");
                                    $stmt->bind_param("i", $product_id);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    $product = $result->fetch_assoc();
                                    
                                    if ($product):
                                        $subtotal = $product['price'] * $item['quantity'];
                                        $total += $subtotal;
                                ?>
                                    <div class="cart-item">
                                        <div class="cart-item-image">
                                            <?php if (!empty($product['image_path'])): ?>
                                                <img src="<?php echo $product['image_path']; ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                                            <?php else: ?>
                                                <img src="https://via.placeholder.com/60x60?text=Product" alt="Product">
                                            <?php endif; ?>
                                        </div>
                                        <div class="cart-item-details">
                                            <h4><?php echo htmlspecialchars($product['product_name']); ?></h4>
                                            <p>$<?php echo number_format($product['price'], 2); ?> x <?php echo $item['quantity']; ?></p>
                                        </div>
                                        <form method="POST" action="">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" name="remove_from_cart" class="cart-item-remove">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                                
                                <div class="cart-total">
                                    <span>Total:</span>
                                    <span>$<?php echo number_format($total, 2); ?></span>
                                </div>
                                
                                <button class="btn btn-primary" id="checkout-btn" style="width: 100%; margin-top: 20px;">
                                    <i class="fas fa-shopping-cart"></i> Checkout
                                </button>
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
                            <h3>Share Your Feedback</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-row">
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="customer_name">Your Name</label>
                                            <input type="text" id="customer_name" name="customer_name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-col">
                                        <div class="form-group">
                                            <label for="email">Email</label>
                                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_email']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="message">Feedback Message</label>
                                    <textarea id="message" name="message" class="form-control" rows="5" required></textarea>
                                </div>
                                
                                <button type="submit" name="submit_feedback" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i> Submit Feedback
                                </button>
                            </form>
                        </div>
                    </div>
                
                <!-- Subscriptions Page -->
                <?php elseif ($current_page == 'subscriptions'): ?>
                    <div class="page-header">
                        <h2>Subscriptions</h2>
                        <div class="breadcrumb">
                            <a href="?page=dashboard">Home</a>
                            <a href="#" class="active">Subscriptions</a>
                        </div>
                    </div>
                    
                    <div class="plans-grid">
                        <?php foreach ($subscription_plans as $plan): ?>
                            <div class="plan-card">
                                <div class="plan-card-header">
                                    <h3><?php echo $plan['name']; ?> Plan</h3>
                                    <div class="plan-card-price"><?php echo $plan['price']; ?></div>
                                </div>
                                <div class="plan-card-body">
                                    <div class="plan-features">
                                        <h4>Access</h4>
                                        <ul>
                                            <?php foreach ($plan['access'] as $access): ?>
                                                <li><i class="fas fa-check"></i> <?php echo $access; ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    
                                    <div class="plan-features">
                                        <h4>Features</h4>
                                        <ul>
                                            <?php foreach ($plan['features'] as $feature): ?>
                                                <li><i class="fas fa-check"></i> <?php echo $feature; ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                                <div class="plan-card-footer">
                                    <button class="btn btn-primary subscribe-btn" 
                                            data-plan-name="<?php echo $plan['name']; ?>"
                                            data-plan-price="<?php echo preg_replace('/[^0-9]/', '', $plan['price']); ?>">
                                        <i class="fas fa-star"></i> Subscribe
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

        <!-- My Orders Page -->
        <?php if ($current_page == 'myorders'): ?>
            <div class="page-header">
                <h2>My Orders</h2>
                <div class="breadcrumb">
                    <a href="?page=dashboard">Home</a>
                    <a href="#" class="active">My Orders</a>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Order History</h3>
                </div>
                <div class="card-body">
                    <?php
                    // Fetch orders for the logged-in customer
                    $stmt = $conn->prepare("SELECT * FROM orders WHERE customer_name = ? ORDER BY created_at DESC");
                    $stmt->bind_param("s", $_SESSION['user_name']);
                    $stmt->execute();
                    $orders_result = $stmt->get_result();
                    $orders = $orders_result->fetch_all(MYSQLI_ASSOC);
                    ?>
                    
                    <?php if (empty($orders)): ?>
                        <div class="empty-orders">
                            <i class="fas fa-shopping-bag"></i>
                            <h3>No Orders Found</h3>
                            <p>You haven't placed any orders yet.</p>
                            <a href="?page=products" class="btn btn-primary">
                                <i class="fas fa-shopping-bag"></i> Shop Now
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="orders-table">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Date</th>
                                        <th>Items</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): 
                                        $products = json_decode($order['product_details'], true);
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <?php foreach ($products as $product): ?>
                                                    <div class="order-item">
                                                        <span class="order-item-name"><?php echo htmlspecialchars($product['name']); ?></span>
                                                        <span class="order-item-qty">Qty: <?php echo $product['quantity']; ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </td>
                                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td>
                                                <span class="order-status status-completed">Completed</span>
                                            </td>
                                            <td>
                                                <form method="POST" action="generate_receipt.php" target="_blank">
                                                    <input type="hidden" name="order_number" value="<?php echo $order['order_number']; ?>">
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-download"></i> Receipt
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

    <!-- Class Booking Modal -->
    <div class="modal" id="booking-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Join Class</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="class-details" style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border-radius: 5px;"></div>
                <form method="POST" action="" id="booking-form">
                    <input type="hidden" name="class_id" id="modal-class-id">
                    <input type="hidden" name="class_name" id="modal-class-name">
                    
                    <div class="form-group">
                        <label for="customer_name">Full Name</label>
                        <input type="text" id="customer_name" name="customer_name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="mobile">Mobile Number</label>
                        <input type="text" id="mobile" name="mobile" class="form-control" required>
                    </div>
                    
                    <button type="submit" name="book_class" class="btn btn-primary">
                        <i class="fas fa-check"></i> Join Now
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Checkout Modal -->
    <div class="modal" id="checkout-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Checkout</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" action="" id="checkout-form">
                    <div class="form-group">
                        <label for="customer_name">Full Name</label>
                        <input type="text" id="customer_name" name="customer_name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" class="form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="mobile">Mobile Number</label>
                        <input type="text" id="mobile" name="mobile" class="form-control" required>
                    </div>
                    
                    <div class="payment-method">
                        <label>Payment Method</label>
                        
                        <div class="payment-option">
                            <input type="radio" id="payment-card" name="payment_method" value="Credit/Debit Card" checked>
                            <label for="payment-card">Credit/Debit Card</label>
                        </div>
                        
                        <div class="payment-details active" id="card-details">
                            <div class="form-group">
                                <label for="card_number">Card Number</label>
                                <input type="text" id="card_number" name="card_number" class="form-control" placeholder="1234 5678 9012 3456" maxlength="16">
                            </div>
                            
                            <div class="form-group">
                                <label for="card_holder">Card Holder Name</label>
                                <input type="text" id="card_holder" name="card_holder" class="form-control" placeholder="John Doe">
                            </div>
                            
                            <div class="form-row">
                                <div class="form-col">
                                    <div class="form-group">
                                        <label for="expiry_date">Expiry Date</label>
                                        <input type="text" id="expiry_date" name="expiry_date" class="form-control" placeholder="MM/YY">
                                    </div>
                                </div>
                                <div class="form-col">
                                    <div class="form-group">
                                        <label for="cvv">CVV</label>
                                        <input type="text" id="cvv" name="cvv" class="form-control" placeholder="123" maxlength="3">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="payment-option">
                            <input type="radio" id="payment-cod" name="payment_method" value="Cash On Delivery">
                            <label for="payment-cod">Cash On Delivery</label>
                        </div>
                        
                        <div class="payment-option">
                            <input type="radio" id="payment-bank" name="payment_method" value="Bank Transfer">
                            <label for="payment-bank">Bank Transfer</label>
                        </div>
                        
                        <div class="payment-details" id="bank-details">
                            <div class="form-group">
                                <label>Bank Details</label>
                                <div style="background: #f5f5f5; padding: 15px; border-radius: 5px; margin-top: 10px;">
                                    <p><strong>Bank:</strong> Commercial Bank</p>
                                    <p><strong>Branch:</strong> Colombo Branch</p>
                                    <p><strong>A/C Holder Name:</strong> Kushi Fitness Private Limited</p>
                                    <p><strong>A/C Number:</strong> 8045638730</p>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Upload Payment Receipt</label>
                                <div class="file-upload">
                                    <div class="file-upload-btn">
                                        <i class="fas fa-cloud-upload-alt"></i> Choose File
                                        <input type="file" class="file-upload-input" name="receipt" accept="image/*,.pdf">
                                    </div>
                                    <div class="file-upload-preview"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="checkout" class="btn btn-primary">
                        <i class="fas fa-check"></i> Complete Purchase
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Subscription Modal -->
    <div class="modal" id="subscription-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Subscribe to <span id="modal-plan-name"></span> Plan</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" action="" id="subscription-form">
                    <input type="hidden" name="plan_name" id="modal-plan-name-input">
                    <input type="hidden" name="plan_price" id="modal-plan-price-input">
                    
                    <div class="form-group">
                        <label for="customer_name">Full Name</label>
                        <input type="text" id="customer_name" name="customer_name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="mobile">Mobile Number</label>
                        <input type="text" id="mobile" name="mobile" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="card_number">Card Number</label>
                        <input type="text" id="card_number" name="card_number" class="form-control" placeholder="1234 5678 9012 3456" maxlength="16" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="card_holder">Card Holder Name</label>
                        <input type="text" id="card_holder" name="card_holder" class="form-control" placeholder="John Doe" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="expiry_date">Expiry Date</label>
                                <input type="text" id="expiry_date" name="expiry_date" class="form-control" placeholder="MM/YY" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="cvv">CVV</label>
                                <input type="text" id="cvv" name="cvv" class="form-control" placeholder="123" maxlength="3" required>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="subscribe" class="btn btn-primary">
                        <i class="fas fa-check"></i> Subscribe Now
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal" id="success-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Success!</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body" style="text-align: center;">
                <i class="fas fa-check-circle" style="font-size: 60px; color: #2e7d32; margin-bottom: 20px;"></i>
                <h3 id="success-message"></h3>
                <button class="btn btn-primary" id="success-ok-btn" style="margin-top: 20px;">
                    OK
                </button>
            </div>
        </div>
    </div>

    <script>
        // Mobile Menu Toggle
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        const sidebar = document.querySelector('.sidebar');
        
        mobileMenuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
        
        // Category Filter
        const categoryButtons = document.querySelectorAll('.category-filter button');
        categoryButtons.forEach(button => {
            button.addEventListener('click', () => {
                // Remove active class from all buttons
                categoryButtons.forEach(btn => btn.classList.remove('active'));
                
                // Add active class to clicked button
                button.classList.add('active');
                
                const category = button.dataset.category;
                const items = document.querySelectorAll(`.class-card, .product-card`);
                
                items.forEach(item => {
                    if (category === 'all' || item.dataset.category === category) {
                        item.style.display = 'block';
                        item.style.animation = 'fadeInUp 0.5s ease';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
        
        // Quantity Controls
        document.querySelectorAll('.quantity-plus').forEach(button => {
            button.addEventListener('click', () => {
                const input = button.parentElement.querySelector('.quantity-input');
                input.value = parseInt(input.value) + 1;
            });
        });
        
        document.querySelectorAll('.quantity-minus').forEach(button => {
            button.addEventListener('click', () => {
                const input = button.parentElement.querySelector('.quantity-input');
                if (parseInt(input.value) > 1) {
                    input.value = parseInt(input.value) - 1;
                }
            });
        });
        
        // Class Booking Modal
        const bookingModal = document.getElementById('booking-modal');
        const bookClassButtons = document.querySelectorAll('.book-class-btn');
        const modalClassId = document.getElementById('modal-class-id');
        const modalClassName = document.getElementById('modal-class-name');
        const classDetails = document.getElementById('class-details');
        
        bookClassButtons.forEach(button => {
            button.addEventListener('click', () => {
                const classId = button.dataset.classId;
                const className = button.dataset.className;
                
                modalClassId.value = classId;
                modalClassName.value = className;
                
                // Find the class details from the card
                const classCard = button.closest('.class-card');
                const trainerName = classCard.querySelector('.class-card-info span:first-child').textContent.replace(' ', '').trim();
                const classDate = classCard.querySelector('.class-card-info span:nth-child(2)').textContent.replace(' ', '').trim();
                const classTime = classCard.querySelector('.class-card-info span:last-child').textContent.replace(' ', '').trim();
                
                classDetails.innerHTML = `
                    <h4>${className}</h4>
                    <p><strong>Trainer:</strong> ${trainerName}</p>
                    <p><strong>Date:</strong> ${classDate}</p>
                    <p><strong>Time:</strong> ${classTime}</p>
                `;
                
                bookingModal.classList.add('active');
            });
        });
        
        // Checkout Modal
        const checkoutModal = document.getElementById('checkout-modal');
        const checkoutButton = document.getElementById('checkout-btn');
        
        if (checkoutButton) {
            checkoutButton.addEventListener('click', () => {
                checkoutModal.classList.add('active');
            });
        }
        
        // Payment Method Toggle
        const paymentOptions = document.querySelectorAll('.payment-option input');
        const cardDetails = document.getElementById('card-details');
        const bankDetails = document.getElementById('bank-details');
        
        paymentOptions.forEach(option => {
            option.addEventListener('change', () => {
                if (option.id === 'payment-card') {
                    cardDetails.classList.add('active');
                    bankDetails.classList.remove('active');
                } else if (option.id === 'payment-bank') {
                    cardDetails.classList.remove('active');
                    bankDetails.classList.add('active');
                } else {
                    cardDetails.classList.remove('active');
                    bankDetails.classList.remove('active');
                }
            });
        });
        
        // Subscription Modal
        const subscriptionModal = document.getElementById('subscription-modal');
        const subscribeButtons = document.querySelectorAll('.subscribe-btn');
        const modalPlanName = document.getElementById('modal-plan-name');
        const modalPlanNameInput = document.getElementById('modal-plan-name-input');
        const modalPlanPriceInput = document.getElementById('modal-plan-price-input');
        
        subscribeButtons.forEach(button => {
            button.addEventListener('click', () => {
                const planName = button.dataset.planName;
                const planPrice = button.dataset.planPrice;
                
                modalPlanName.textContent = planName;
                modalPlanNameInput.value = planName;
                modalPlanPriceInput.value = planPrice;
                
                subscriptionModal.classList.add('active');
            });
        });
        
        // Success Modal
        const successModal = document.getElementById('success-modal');
        const successMessage = document.getElementById('success-message');
        const successOkBtn = document.getElementById('success-ok-btn');
        
        successOkBtn.addEventListener('click', () => {
            successModal.classList.remove('active');
        });
        
        // Close Modals
        const modalCloses = document.querySelectorAll('.modal-close');
        modalCloses.forEach(close => {
            close.addEventListener('click', () => {
                close.closest('.modal').classList.remove('active');
            });
        });
        
        // Close modal when clicking outside
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.remove('active');
                }
            });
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
        
        // Show success message if exists
        <?php if (!empty($success_message)): ?>
            successMessage.textContent = "<?php echo $success_message; ?>";
            successModal.classList.add('active');
        <?php endif; ?>
        
        // Animation for page transitions
        document.addEventListener('DOMContentLoaded', () => {
            const content = document.querySelector('.content');
            content.style.animation = 'fadeIn 0.5s ease';
        });
    </script>
</body>
</html>