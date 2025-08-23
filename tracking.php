<?php
require_once 'config.php';

$order_number = '';
$order_status = '';
$error_message = '';
$show_result = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_number = trim($_POST['order_number']);
    
    if (!empty($order_number)) {
        $stmt = $conn->prepare("SELECT order_status FROM orders WHERE order_number = ?");
        $stmt->bind_param("s", $order_number);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $order = $result->fetch_assoc();
            $order_status = $order['order_status'];
            $show_result = true;
        } else {
            $error_message = "No order found with that number. Please check and try again.";
        }
    } else {
        $error_message = "Please enter an order number.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kushi Fitness - Order Tracking</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #ff6b6b;
            --secondary: #4ecdc4;
            --dark: #292f36;
            --light: #f7fff7;
            --accent: #ff9f1c;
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Header Styles */
        header {
            background-color: var(--dark);
            padding: 20px 100px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .logo {
            display: flex;
            align-items: center;
        }

        .logo h1 {
            color: var(--light);
            font-size: 28px;
            font-weight: 700;
        }

        .logo span {
            color: var(--primary);
        }

        .btn {
            background: var(--primary);
            color: var(--light);
            padding: 10px 25px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid var(--primary);
        }

        .btn:hover {
            background: transparent;
            color: var(--primary);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .tracking-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 600px;
            text-align: center;
        }

        .tracking-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--dark);
        }

        .tracking-subtitle {
            font-size: 16px;
            color: #777;
            margin-bottom: 30px;
        }

        .tracking-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-group {
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.2);
            outline: none;
        }

        .btn-track {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-track:hover {
            background: #ff5252;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }

        .error-message {
            color: #ff4757;
            margin-top: 10px;
            font-size: 14px;
        }

        /* Tracking Result */
        .tracking-result {
            margin-top: 40px;
            display: none;
            animation: fadeIn 0.5s ease;
        }

        .tracking-result.show {
            display: block;
        }

        .status-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            padding: 30px;
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }

        .status-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .order-number {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        .status-preparing {
            background: #fff3e0;
            color: #e65100;
        }

        .status-packing {
            background: #e3f2fd;
            color: #1565c0;
        }

        .status-delivery {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .status-way {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .status-delivered {
            background: #e0f7fa;
            color: #00838f;
        }

        /* Tracking Animation */
        .tracking-steps {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin: 40px 0;
        }

        .tracking-steps:before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 4px;
            background: #eee;
            z-index: 1;
        }

        .tracking-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            z-index: 2;
        }

        .step-icon {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            color: white;
            font-size: 14px;
        }

        .step-icon.active {
            background: var(--primary);
        }

        .step-label {
            font-size: 12px;
            color: #777;
            text-align: center;
            max-width: 80px;
        }

        .step-label.active {
            color: var(--dark);
            font-weight: 500;
        }

        .progress-bar {
            position: absolute;
            top: 15px;
            left: 0;
            height: 4px;
            background: var(--primary);
            z-index: 2;
            transition: all 0.5s ease;
        }

        /* Footer */
        footer {
            background: var(--dark);
            color: var(--light);
            padding: 20px;
            text-align: center;
            font-size: 14px;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            header {
                padding: 15px 20px;
            }
            
            .tracking-container {
                padding: 30px 20px;
            }
            
            .tracking-title {
                font-size: 28px;
            }
        }

        @media (max-width: 576px) {
            .tracking-steps {
                margin: 30px 0;
            }
            
            .step-label {
                font-size: 11px;
                max-width: 60px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">
            <h1>Kushi <span>Fitness</span></h1>
        </div>
        <a href="index.html" class="btn">Back to Home</a>
    </header>

    <div class="main-content">
        <div class="tracking-container">
            <h1 class="tracking-title">Track Your Order</h1>
            <p class="tracking-subtitle">Enter your order number to check the current status of your purchase</p>
            
            <form class="tracking-form" method="POST" action="">
                <div class="form-group">
                    <label for="order_number">Order Number</label>
                    <input type="text" id="order_number" name="order_number" class="form-control" placeholder="e.g. ORD-12345" value="<?php echo htmlspecialchars($order_number); ?>" required>
                </div>
                
                <?php if (!empty($error_message)): ?>
                    <div class="error-message"><?php echo $error_message; ?></div>
                <?php endif; ?>
                
                <button type="submit" class="btn-track">
                    <i class="fas fa-search"></i> Track My Order
                </button>
            </form>
            
            <?php if ($show_result): ?>
                <div class="tracking-result show">
                    <div class="status-card">
                        <div class="status-header">
                            <div class="order-number">Order #<?php echo htmlspecialchars($order_number); ?></div>
                            <div class="status-badge <?php echo 'status-' . strtolower(str_replace(' ', '-', $order_status)); ?>">
                                <?php echo htmlspecialchars($order_status); ?>
                            </div>
                        </div>
                        
                        <div class="tracking-steps">
                            <div class="progress-bar" style="width: <?php 
                                switch($order_status) {
                                    case 'Order preparing': echo '20%'; break;
                                    case 'Order packing': echo '40%'; break;
                                    case 'Out for delivery': echo '60%'; break;
                                    case 'On the way to address': echo '80%'; break;
                                    case 'Delivered': echo '100%'; break;
                                    default: echo '0%';
                                }
                            ?>"></div>
                            
                            <div class="tracking-step">
                                <div class="step-icon <?php echo in_array($order_status, ['Order preparing', 'Order packing', 'Out for delivery', 'On the way to address', 'Delivered']) ? 'active' : ''; ?>">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                                <div class="step-label <?php echo in_array($order_status, ['Order preparing', 'Order packing', 'Out for delivery', 'On the way to address', 'Delivered']) ? 'active' : ''; ?>">Order Placed</div>
                            </div>
                            
                            <div class="tracking-step">
                                <div class="step-icon <?php echo in_array($order_status, ['Order packing', 'Out for delivery', 'On the way to address', 'Delivered']) ? 'active' : ''; ?>">
                                    <i class="fas fa-box-open"></i>
                                </div>
                                <div class="step-label <?php echo in_array($order_status, ['Order packing', 'Out for delivery', 'On the way to address', 'Delivered']) ? 'active' : ''; ?>">Packing</div>
                            </div>
                            
                            <div class="tracking-step">
                                <div class="step-icon <?php echo in_array($order_status, ['Out for delivery', 'On the way to address', 'Delivered']) ? 'active' : ''; ?>">
                                    <i class="fas fa-shipping-fast"></i>
                                </div>
                                <div class="step-label <?php echo in_array($order_status, ['Out for delivery', 'On the way to address', 'Delivered']) ? 'active' : ''; ?>">Shipped</div>
                            </div>
                            
                            <div class="tracking-step">
                                <div class="step-icon <?php echo in_array($order_status, ['On the way to address', 'Delivered']) ? 'active' : ''; ?>">
                                    <i class="fas fa-truck"></i>
                                </div>
                                <div class="step-label <?php echo in_array($order_status, ['On the way to address', 'Delivered']) ? 'active' : ''; ?>">On the Way</div>
                            </div>
                            
                            <div class="tracking-step">
                                <div class="step-icon <?php echo $order_status === 'Delivered' ? 'active' : ''; ?>">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div class="step-label <?php echo $order_status === 'Delivered' ? 'active' : ''; ?>">Delivered</div>
                            </div>
                        </div>
                        
                        <div class="status-message">
                            <?php
                                $messages = [
                                    'Order preparing' => 'Your order is being prepared by our team. We\'ll notify you when it\'s packed and ready for shipping.',
                                    'Order packing' => 'Your order is being carefully packed. It will be shipped soon!',
                                    'Out for delivery' => 'Your order has been shipped and is on its way to you!',
                                    'On the way to address' => 'Your order is almost there! It\'s currently on the way to your address.',
                                    'Delivered' => 'Your order has been successfully delivered. Thank you for shopping with Kushi Fitness!'
                                ];
                                echo $messages[$order_status] ?? 'Your order is being processed.';
                            ?>
                        </div>
                    </div>
                    
                    <p>Need help with your order? <a href="login.php">Contact our support team</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Kushi Fitness. All rights reserved.</p>
    </footer>

    <script>
        // Add animation to the active step
        document.addEventListener('DOMContentLoaded', function() {
            const activeSteps = document.querySelectorAll('.step-icon.active');
            activeSteps.forEach(step => {
                step.style.animation = 'bounce 1s ease infinite';
            });
            
            // Auto-focus the order number input
            document.getElementById('order_number').focus();
        });
    </script>
</body>
</html>