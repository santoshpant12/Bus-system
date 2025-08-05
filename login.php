<?php
session_start();
$showRegisterPanel = isset($_GET['show']) && $_GET['show'] == 'register';
require 'includes/db.php';

// Check if admin login requested
$isAdminLogin = isset($_GET['admin']);

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? "admin_dashboard.php" : "user_dashboard.php"));
    exit();
}

$errors = [];
$formData = ['email' => '', 'name' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $isRegister = isset($_POST['register']) && !$isAdminLogin; // Disable registration for admin
    
    if ($isRegister) {
        $name = trim($_POST['name'] ?? '');
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Registration validation (only for users)
        if (empty($name)) $errors[] = "Full name is required";
        if (empty($email)) $errors[] = "Email is required";
        else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
        if (empty($password)) $errors[] = "Password is required";
        else if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters";
        else if ($password !== $confirmPassword) $errors[] = "Passwords don't match";
        
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "Email already registered";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $role = 'user'; // Always user for registration
                
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $email, $Password, $role])) {
                    $_SESSION['success'] = "Registration successful! Please login";
                    header("Location: login.php");
                    exit();
                } else {
                    $errors[] = "Registration failed. Please try again.";
                }
            }
        }
        
        $formData = ['email' => $email, 'name' => $name];
    } else {
        // Login validation (for both user and admin)
        if (empty($email) || empty($password)) {
            $errors[] = "Email and password are required";
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?" . ($isAdminLogin ? " AND role = 'admin'" : ""));
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                header("Location: " . ($user['role'] === 'admin' ? "admin_dashboard.php" : "user_dashboard.php"));
                exit();
            } else {
                $errors[] = "Invalid credentials" . ($isAdminLogin ? " or not an admin" : "");
            }
        }
        
        $formData['email'] = $email;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isAdminLogin ? 'Admin Login' : 'SmartBus' ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Base Styles */
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56e4;
            --secondary: #f72585;
            --accent: #4cc9f0;
            --dark: #2b2d42;
            --light: #f8f9fa;
            --gray: #8d99ae;
            --success: #4ade80;
            --warning: #f59e0b;
            --danger: #ef4444;
            --card-shadow: 0 10px 25px rgba(0,0,0,0.05);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            margin: 0;
            height: 100vh;
            overflow: hidden;
            background: linear-gradient(135deg, #1e3a8a, #3b82f6);
            display: flex;
            flex-direction: column;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://www.transparenttextures.com/patterns/diagmonds-light.png');
            opacity: 0.1;
            pointer-events: none;
        }

        /* Animated Background */
        .particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .particle {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            animation: float 15s infinite linear;
        }

        @keyframes float {
            0% {
                transform: translateY(0) translateX(0) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(-1000px) translateX(1000px) rotate(720deg);
                opacity: 0;
            }
        }

        /* Navbar */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 3rem;
            background: rgba(30, 64, 175, 0.8);
            color: white;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 10;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.8rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }

        .logo i {
            color: var(--accent);
        }

        .admin-btn {
            padding: 0.7rem 1.8rem;
            border-radius: 30px;
            background: white;
            color: var(--primary);
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .admin-btn:hover {
            background: #f0f4ff;
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }

        /* Auth Container */
        .auth-container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: calc(100vh - 80px);
            padding: 2rem;
        }

        /* Glass Panel */
        .auth-panel {
            width: 900px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-radius: 25px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            display: flex;
            animation: fadeIn 0.8s ease-out;
        }

        /* Left Image Panel */
        .panel-left {
            flex: 1;
            background: linear-gradient(45deg, rgba(30, 64, 175, 0.8), rgba(67, 97, 238, 0.7)), 
                        url('https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80') no-repeat center center/cover;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 3rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .panel-left::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://www.transparenttextures.com/patterns/diagmonds-light.png');
            opacity: 0.1;
            pointer-events: none;
        }

        .panel-left-content {
            position: relative;
            z-index: 2;
            max-width: 500px;
        }

        .panel-left h2 {
            font-size: 2.5rem;
            margin-bottom: 1.2rem;
            line-height: 1.2;
        }

        .panel-left p {
            margin-bottom: 2rem;
            line-height: 1.7;
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .features-list {
            list-style: none;
            margin-top: 2rem;
        }

        .features-list li {
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.05rem;
        }

        .features-list i {
            background: rgba(255, 255, 255, 0.2);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Auth Forms */
        .auth-forms {
            width: 420px;
            padding: 3rem;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        /* Form Styles */
        .form-title {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
            text-align: center;
            position: relative;
            padding-bottom: 1rem;
        }

        .form-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }

        .form-group {
            margin-bottom: 1.8rem;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.7rem;
            color: var(--dark);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-control {
            width: 100%;
            padding: 0.9rem 1.2rem;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            font-size: 1rem;
            transition: var(--transition);
            background: #f8fafc;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }

        .btn {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 12px;
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-size: 1.05rem;
            margin-top: 0.8rem;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(67, 97, 238, 0.4);
        }

        .toggle-form {
            text-align: center;
            margin-top: 1.8rem;
            color: var(--gray);
            font-size: 0.95rem;
        }

        .toggle-link {
            color: var(--primary);
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: inline-block;
        }

        .toggle-link:hover {
            color: var(--primary-dark);
            transform: translateX(3px);
        }

        /* Error Messages */
        .error-messages {
            margin-bottom: 1.8rem;
            animation: fadeIn 0.3s ease-out;
        }

        .error {
            color: #b91c1c;
            background: #fee2e2;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
            border-left: 4px solid #dc2626;
        }

        /* Success Message */
        .success-message {
            color: #166534;
            background: #dcfce7;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
            border-left: 4px solid #16a34a;
        }

        /* Password Toggle */
        .password-toggle {
            position: relative;
        }

        .toggle-icon {
            position: absolute;
            right: 15px;
            top: 42px;
            cursor: pointer;
            color: var(--gray);
            transition: var(--transition);
        }

        .toggle-icon:hover {
            color: var(--primary);
        }

        /* Password Strength */
        .password-strength {
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
        }

        .strength-meter {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 2px;
        }

        /* Form Container */
        .form-container {
            max-height: 60vh;
            overflow-y: auto;
            padding-right: 10px;
        }

        /* Scrollbar styling */
        .form-container::-webkit-scrollbar {
            width: 6px;
        }

        .form-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .form-container::-webkit-scrollbar-thumb {
            background: #c5c5c5;
            border-radius: 10px;
        }

        .form-container::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .auth-panel {
                width: 95%;
            }
            
            .panel-left {
                padding: 2rem;
            }
            
            .auth-forms {
                padding: 2rem;
            }
        }

        @media (max-width: 768px) {
            .auth-panel {
                flex-direction: column;
                height: auto;
                max-height: 90vh;
                overflow-y: auto;
            }
            
            .panel-left {
                height: 300px;
            }
            
            .auth-forms {
                width: 100%;
            }
            
            .navbar {
                padding: 1.2rem;
            }
            
            .form-container {
                max-height: 40vh;
            }
        }

        @media (max-width: 480px) {
            .navbar {
                padding: 1rem;
            }
            
            .logo span {
                display: none;
            }
            
            .admin-btn span {
                display: none;
            }
            
            .panel-left h2 {
                font-size: 2rem;
            }
            
            .form-title {
                font-size: 1.7rem;
            }
            
            .auth-forms {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="particles" id="particles"></div>

    <nav class="navbar">
        <a href="index.php" class="logo">
            <i class="fas fa-bus"></i>
            <span>OBTS</span>
        </a>
        <?php if (!$isAdminLogin): ?>
            <a href="login.php?admin" class="admin-btn">
                <i class="fas fa-user-shield"></i>
                <span>Admin Login</span>
            </a>
        <?php else: ?>
            <a href="login.php" class="admin-btn">
                <i class="fas fa-user"></i>
                <span>User Login</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="auth-container">
        <div class="auth-panel fade-in">
            <div class="panel-left">
                <div class="panel-left-content">
                    <h2><?= $isAdminLogin ? 'Admin Portal' : 'Welcome to OBTS' ?></h2>
                    <p><?= $isAdminLogin 
                        ? 'Manage the bus system efficiently with powerful administrative tools' 
                        : 'Book tickets, track your tickets, and enjoy a seamless travel experience' ?>
                    </p>
                    
                    <ul class="features-list">
                        <?php if ($isAdminLogin): ?>
                            <li><i class="fas fa-check"></i> Manage bus routes and schedules</li>
                            <li><i class="fas fa-check"></i> Monitor ticket sales and revenue</li>
                            <li><i class="fas fa-check"></i> Manage drivers and buses</li>
                            <li><i class="fas fa-check"></i> Generate detailed reports</li>
                        <?php else: ?>
                            <li><i class="fas fa-check"></i> Easy ticket booking</li>
                            <li><i class="fas fa-check"></i> Real-time Ticket tracking</li>
                            <li><i class="fas fa-check"></i> Secure online payments</li>
                            <li><i class="fas fa-check"></i> 24/7 customer support</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <div class="auth-forms">
                <?php if ($isAdminLogin): ?>
                    <!-- Admin Login Form (no registration option) -->
                    <div class="login-form">
                        <h2 class="form-title">Admin Sign In</h2>
                        
                        <?php if (!empty($errors)): ?>
                            <div class="error-messages">
                                <?php foreach ($errors as $error): ?>
                                    <div class="error">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?= $error ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="form-container">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label for="login-email">
                                        <i class="fas fa-envelope"></i>
                                        Email
                                    </label>
                                    <input type="email" id="login-email" name="email" class="form-control" value="<?= htmlspecialchars($formData['email']) ?>" required>
                                </div>

                                <div class="form-group password-toggle">
                                    <label for="login-password">
                                        <i class="fas fa-lock"></i>
                                        Password
                                    </label>
                                    <input type="password" id="login-password" name="password" class="form-control" required>
                                    <i class="fas fa-eye toggle-icon" onclick="togglePassword('login-password', this)"></i>
                                </div>

                                <button type="submit" class="btn">
                                    <i class="fas fa-sign-in-alt"></i> Login
                                </button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- User Login/Register Forms -->
                    <div class="login-form" <?= (!$showRegisterPanel && !isset($_POST['register'])) ? '' : 'style="display:none;"' ?>>
                        <h2 class="form-title">Sign In</h2>
                        
                        <?php if (!empty($errors) && !isset($_POST['register'])): ?>
                            <div class="error-messages">
                                <?php foreach ($errors as $error): ?>
                                    <div class="error">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?= $error ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif (isset($_SESSION['success'])): ?>
                            <div class="success-message">
                                <i class="fas fa-check-circle"></i>
                                <?= $_SESSION['success'] ?>
                            </div>
                            <?php unset($_SESSION['success']); ?>
                        <?php endif; ?>

                        <div class="form-container">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label for="login-email">
                                        <i class="fas fa-envelope"></i>
                                        Email
                                    </label>
                                    <input type="email" id="login-email" name="email" class="form-control" value="<?= htmlspecialchars($formData['email']) ?>" required>
                                </div>

                                <div class="form-group password-toggle">
                                    <label for="login-password">
                                        <i class="fas fa-lock"></i>
                                        Password
                                    </label>
                                    <input type="password" id="login-password" name="password" class="form-control" required>
                                    <i class="fas fa-eye toggle-icon" onclick="togglePassword('login-password', this)"></i>
                                </div>

                                <button type="submit" class="btn">
                                    <i class="fas fa-sign-in-alt"></i> Login
                                </button>
                            </form>
                        </div>

                        <div class="toggle-form">
                            Don't have an account? 
                            <span class="toggle-link" onclick="toggleForms()">Sign up</span>
                        </div>
                    </div>

                    <div class="register-form" <?= ($showRegisterPanel || isset($_POST['register'])) ? '' : 'style="display:none;"' ?>>
                        <h2 class="form-title">Create Account</h2>
                        
                        <?php if (!empty($errors) && isset($_POST['register'])): ?>
                            <div class="error-messages">
                                <?php foreach ($errors as $error): ?>
                                    <div class="error">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?= $error ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="form-container">
                            <form method="POST" action="" id="registerForm">
                                <input type="hidden" name="register" value="1">
                                
                                <div class="form-group">
                                    <label for="register-name">
                                        <i class="fas fa-user"></i>
                                        Full Name
                                    </label>
                                    <input type="text" id="register-name" name="name" class="form-control" value="<?= htmlspecialchars($formData['name']) ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="register-email">
                                        <i class="fas fa-envelope"></i>
                                        Email
                                    </label>
                                    <input type="email" id="register-email" name="email" class="form-control" value="<?= htmlspecialchars($formData['email']) ?>" required>
                                </div>

                                <div class="form-group password-toggle">
                                    <label for="register-password">
                                        <i class="fas fa-lock"></i>
                                        Password
                                    </label>
                                    <input type="password" id="register-password" name="password" class="form-control" required oninput="checkPasswordStrength(this.value)">
                                    <i class="fas fa-eye toggle-icon" onclick="togglePassword('register-password', this)"></i>
                                    <div class="password-strength">
                                        <div class="strength-meter" id="passwordStrength"></div>
                                    </div>
                                </div>

                                <div class="form-group password-toggle">
                                    <label for="register-confirm-password">
                                        <i class="fas fa-lock"></i>
                                        Confirm Password
                                    </label>
                                    <input type="password" id="register-confirm-password" name="confirm_password" class="form-control" required>
                                    <i class="fas fa-eye toggle-icon" onclick="togglePassword('register-confirm-password', this)"></i>
                                </div>

                                <button type="submit" class="btn">
                                    <i class="fas fa-user-plus"></i> Register
                                </button>
                            </form>
                        </div>

                        <div class="toggle-form">
                            Already have an account? 
                            <span class="toggle-link" onclick="toggleForms()">Sign in</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Create animated background particles
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = 25;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.classList.add('particle');
                
                // Random size
                const size = Math.random() * 20 + 5;
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                
                // Random position
                particle.style.left = `${Math.random() * 100}%`;
                particle.style.top = `${Math.random() * 100}%`;
                
                // Random animation duration
                const duration = Math.random() * 20 + 15;
                particle.style.animationDuration = `${duration}s`;
                
                particlesContainer.appendChild(particle);
            }
        }
        
        // Toggle between login and register forms (only for user panel)
        function toggleForms() {
            const loginForm = document.querySelector('.login-form');
            const registerForm = document.querySelector('.register-form');
            loginForm.style.display = loginForm.style.display === 'none' ? 'block' : 'none';
            registerForm.style.display = registerForm.style.display === 'none' ? 'block' : 'none';
            
            // Add fade-in effect
            if (loginForm.style.display === 'block') {
                loginForm.classList.add('fade-in');
            } else {
                registerForm.classList.add('fade-in');
            }
        }

        // Toggle password visibility
        function togglePassword(inputId, icon) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
        
        // Password strength indicator
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('passwordStrength');
            let strength = 0;
            
            // Length check
            if (password.length >= 8) strength += 25;
            
            // Lowercase check
            if (/[a-z]/.test(password)) strength += 25;
            
            // Uppercase check
            if (/[A-Z]/.test(password)) strength += 25;
            
            // Number/special char check
            if (/[0-9!@#$%^&*]/.test(password)) strength += 25;
            
            // Update strength bar
            strengthBar.style.width = `${strength}%`;
            
            // Color coding
            if (strength < 50) {
                strengthBar.style.backgroundColor = '#ef4444'; // Red
            } else if (strength < 75) {
                strengthBar.style.backgroundColor = '#f59e0b'; // Orange
            } else {
                strengthBar.style.backgroundColor = '#4ade80'; // Green
            }
        }
        
        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            createParticles();
            
            // Set focus on first input
            const firstInput = document.querySelector('input');
            if (firstInput) {
                firstInput.focus();
            }
        });
    </script>
</body>
</html>