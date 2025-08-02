<?php
session_start();
require_once '../config/database.php';

$user_type = isset($_GET['type']) ? $_GET['type'] : 'patient';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_type = $_POST['user_type'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Validation
    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        try {
            $pdo = getDBConnection();
            
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->rowCount() > 0) {
                $error = 'Email already exists. Please use a different email.';
            } else {
                // Generate unique ID
                $unique_id = generateUniqueId($user_type);
                
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user
                $stmt = $pdo->prepare("INSERT INTO users (user_type, email, password, full_name, phone, address, unique_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_type, $email, $hashed_password, $full_name, $phone, $address, $unique_id]);
                $user_id = $pdo->lastInsertId();
                
                // Insert type-specific data
                if ($user_type == 'patient') {
                    $age = $_POST['age'];
                    $gender = $_POST['gender'];
                    $stmt = $pdo->prepare("INSERT INTO patients (user_id, age, gender) VALUES (?, ?, ?)");
                    $stmt->execute([$user_id, $age, $gender]);
                } elseif ($user_type == 'doctor') {
                    $license_number = $_POST['license_number'];
                    $specialty = $_POST['specialty'];
                    $stmt = $pdo->prepare("INSERT INTO doctors (user_id, medical_license_number, specialty) VALUES (?, ?, ?)");
                    $stmt->execute([$user_id, $license_number, $specialty]);
                } elseif ($user_type == 'hospital') {
                    $hospital_name = $_POST['hospital_name'];
                    $specializations = $_POST['specializations'];
                    $stmt = $pdo->prepare("INSERT INTO hospitals (user_id, hospital_name, specializations) VALUES (?, ?, ?)");
                    $stmt->execute([$user_id, $hospital_name, $specializations]);
                } elseif ($user_type == 'pharmacy') {
                    $pharmacy_name = $_POST['pharmacy_name'];
                    $stmt = $pdo->prepare("INSERT INTO pharmacies (user_id, pharmacy_name) VALUES (?, ?)");
                    $stmt->execute([$user_id, $pharmacy_name]);
                }
                
                $success = 'Registration successful! Your unique ID is: ' . $unique_id;
            }
        } catch (PDOException $e) {
            $error = 'Registration failed. Please try again.';
        }
    }
}

function generateUniqueId($type) {
    $prefix = [
        'patient' => 'PAT',
        'doctor' => 'DOC',
        'hospital' => 'HOS',
        'pharmacy' => 'PHM'
    ];
    return $prefix[$type] . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 2rem 0;
        }
        
        .register-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
            margin: 1rem 0;
        }
        
        .register-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
        }
        
        .register-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 20"><defs><pattern id="grain" width="100" height="20" patternUnits="userSpaceOnUse"><rect width="100" height="20" fill="%23ffffff" opacity="0.05"/><circle cx="10" cy="10" r="1" fill="%23ffffff" opacity="0.1"/><circle cx="30" cy="5" r="0.5" fill="%23ffffff" opacity="0.1"/><circle cx="70" cy="15" r="1.5" fill="%23ffffff" opacity="0.1"/></pattern></defs><rect width="100" height="20" fill="url(%23grain)"/></svg>') repeat;
            pointer-events: none;
        }
        
        .user-type-selector {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2rem;
            position: relative;
        }
        
        .user-type-btn {
            padding: 0.75rem 1.5rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
            position: relative;
        }
        
        .user-type-btn:hover,
        .user-type-btn.active {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.6);
            color: white;
            transform: translateY(-2px);
        }
        
        .register-header .brand-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }
        
        .register-header h2 {
            font-weight: 300;
            margin-bottom: 0.5rem;
            position: relative;
        }
        
        .register-header p {
            opacity: 0.9;
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .register-body {
            padding: 2.5rem;
        }
        
        .form-floating {
            margin-bottom: 1.5rem;
        }
        
        .form-floating > .form-control,
        .form-floating > .form-select {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 1rem 0.75rem;
            height: auto;
            background: rgba(248, 249, 250, 0.8);
            transition: all 0.3s ease;
        }
        
        .form-floating > .form-control:focus,
        .form-floating > .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.25rem rgba(102, 126, 234, 0.15);
            background: white;
        }
        
        .form-floating > label {
            color: #6c757d;
            font-weight: 500;
        }
        
        .form-section {
            background: rgba(248, 249, 250, 0.5);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .form-section h5 {
            color: #495057;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 12px;
            padding: 0.875rem 2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-register::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn-register:hover::before {
            left: 100%;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
        }
        
        .login-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #dee2e6;
        }
        
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .login-link a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .floating-shapes {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }
        
        .shape {
            position: absolute;
            opacity: 0.08;
            animation: float 8s ease-in-out infinite;
        }
        
        .shape:nth-child(1) {
            top: 10%;
            left: 5%;
            font-size: 3rem;
            animation-delay: 0s;
        }
        
        .shape:nth-child(2) {
            top: 70%;
            right: 5%;
            font-size: 2rem;
            animation-delay: 3s;
        }
        
        .shape:nth-child(3) {
            bottom: 10%;
            left: 15%;
            font-size: 2.5rem;
            animation-delay: 6s;
        }
        
        .shape:nth-child(4) {
            top: 30%;
            right: 20%;
            font-size: 1.8rem;
            animation-delay: 1.5s;
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
            }
        }
        
        .container {
            position: relative;
            z-index: 1;
        }
        
        .password-strength {
            margin-top: 0.5rem;
            font-size: 0.875rem;
        }
        
        .strength-bar {
            height: 4px;
            background: #e9ecef;
            border-radius: 2px;
            overflow: hidden;
            margin-top: 0.25rem;
        }
        
        .strength-fill {
            height: 100%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        
        .password-toggle {
            color: #6c757d !important;
            padding: 0.25rem !important;
            font-size: 1rem;
            transition: color 0.3s ease;
        }
        
        .password-toggle:hover {
            color: #667eea !important;
        }
        
        .password-toggle:focus {
            box-shadow: none !important;
            outline: none !important;
        }
        
        @media (max-width: 768px) {
            .register-body {
                padding: 2rem 1.5rem;
            }
            
            .register-header {
                padding: 1.5rem;
            }
            
            .user-type-selector {
                flex-wrap: wrap;
                gap: 0.5rem;
            }
            
            .user-type-btn {
                padding: 0.5rem 1rem;
                font-size: 0.875rem;
            }
        }
    </style>
</head>
<body>
    <div class="floating-shapes">
        <i class="fas fa-heartbeat shape"></i>
        <i class="fas fa-stethoscope shape"></i>
        <i class="fas fa-pills shape"></i>
        <i class="fas fa-hospital shape"></i>
    </div>
    
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-7">
                <div class="register-container">
                    <div class="register-header">
                        <div class="brand-icon">
                            <i class="fas fa-heartbeat"></i>
                        </div>
                        <h2>Join MedsAssist</h2>
                        <p>Create your account and connect with healthcare</p>
                        
                        <div class="user-type-selector">
                            <a href="?type=patient" class="user-type-btn <?php echo $user_type === 'patient' ? 'active' : ''; ?>">
                                <i class="fas fa-user me-2"></i>Patient
                            </a>
                            <a href="?type=doctor" class="user-type-btn <?php echo $user_type === 'doctor' ? 'active' : ''; ?>">
                                <i class="fas fa-user-md me-2"></i>Doctor
                            </a>
                            <a href="?type=hospital" class="user-type-btn <?php echo $user_type === 'hospital' ? 'active' : ''; ?>">
                                <i class="fas fa-hospital me-2"></i>Hospital
                            </a>
                            <a href="?type=pharmacy" class="user-type-btn <?php echo $user_type === 'pharmacy' ? 'active' : ''; ?>">
                                <i class="fas fa-pills me-2"></i>Pharmacy
                            </a>
                        </div>
                    </div>
                    
                    <div class="register-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo $success; ?>
                                <div class="mt-2">
                                    <a href="login.php" class="btn btn-sm btn-outline-success">Login Now</a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" id="registrationForm">
                            <input type="hidden" name="user_type" value="<?php echo $user_type; ?>">
                            
                            <!-- Personal Information -->
                            <div class="form-section">
                                <h5><i class="fas fa-user-circle text-primary"></i>Personal Information</h5>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input type="text" class="form-control" id="full_name" name="full_name" placeholder="Full Name" required>
                                            <label for="full_name"><i class="fas fa-user me-2"></i>Full Name *</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input type="email" class="form-control" id="email" name="email" placeholder="Email" required>
                                            <label for="email"><i class="fas fa-envelope me-2"></i>Email Address *</label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-floating position-relative">
                                            <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                                            <label for="password"><i class="fas fa-lock me-2"></i>Password *</label>
                                            <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y password-toggle" data-target="password" style="border: none; background: none; z-index: 10; margin-right: 10px;">
                                                <i class="fas fa-eye" id="password-eye"></i>
                                            </button>
                                        </div>
                                        <div class="password-strength">
                                            <div class="strength-bar">
                                                <div class="strength-fill" id="strengthBar"></div>
                                            </div>
                                            <small class="text-muted" id="strengthText">Password strength</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating position-relative">
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required>
                                            <label for="confirm_password"><i class="fas fa-shield-alt me-2"></i>Confirm Password *</label>
                                            <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y password-toggle" data-target="confirm_password" style="border: none; background: none; z-index: 10; margin-right: 10px;">
                                                <i class="fas fa-eye" id="confirm-password-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input type="tel" class="form-control" id="phone" name="phone" placeholder="Phone">
                                            <label for="phone"><i class="fas fa-phone me-2"></i>Phone Number</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input type="text" class="form-control" id="address" name="address" placeholder="Address">
                                            <label for="address"><i class="fas fa-map-marker-alt me-2"></i>Address</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Role-specific fields -->
                            <?php if ($user_type == 'patient'): ?>
                                <div class="form-section">
                                    <h5><i class="fas fa-user-injured text-success"></i>Patient Information</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <input type="number" class="form-control" id="age" name="age" placeholder="Age" min="1" max="120">
                                                <label for="age"><i class="fas fa-birthday-cake me-2"></i>Age</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <select class="form-select" id="gender" name="gender">
                                                    <option value="">Select Gender</option>
                                                    <option value="male">Male</option>
                                                    <option value="female">Female</option>
                                                    <option value="other">Other</option>
                                                </select>
                                                <label for="gender"><i class="fas fa-venus-mars me-2"></i>Gender</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($user_type == 'doctor'): ?>
                                <div class="form-section">
                                    <h5><i class="fas fa-user-md text-primary"></i>Medical Information</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <input type="text" class="form-control" id="license_number" name="license_number" placeholder="License Number" required>
                                                <label for="license_number"><i class="fas fa-id-card me-2"></i>Medical License Number *</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <input type="text" class="form-control" id="specialty" name="specialty" placeholder="Specialty">
                                                <label for="specialty"><i class="fas fa-stethoscope me-2"></i>Specialty</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($user_type == 'hospital'): ?>
                                <div class="form-section">
                                    <h5><i class="fas fa-hospital text-info"></i>Hospital Information</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <input type="text" class="form-control" id="hospital_name" name="hospital_name" placeholder="Hospital Name" required>
                                                <label for="hospital_name"><i class="fas fa-hospital me-2"></i>Hospital Name *</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <textarea class="form-control" id="specializations" name="specializations" placeholder="Specializations" style="height: 100px;"></textarea>
                                                <label for="specializations"><i class="fas fa-list me-2"></i>Specializations</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($user_type == 'pharmacy'): ?>
                                <div class="form-section">
                                    <h5><i class="fas fa-pills text-danger"></i>Pharmacy Information</h5>
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="pharmacy_name" name="pharmacy_name" placeholder="Pharmacy Name" required>
                                        <label for="pharmacy_name"><i class="fas fa-pills me-2"></i>Pharmacy Name *</label>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-register btn-lg">
                                    <i class="fas fa-user-plus me-2"></i>Create Account
                                </button>
                            </div>
                        </form>

                        <div class="login-link">
                            <p class="mb-0">Already have an account? <a href="login.php">Sign in here</a></p>
                            <div class="mt-3">
                                <a href="../index.php" class="text-muted text-decoration-none">
                                    <i class="fas fa-home me-1"></i>Back to Home
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password strength indicator
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        const confirmPasswordInput = document.getElementById('confirm_password');
        
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = calculatePasswordStrength(password);
            updateStrengthIndicator(strength);
        });
        
        confirmPasswordInput.addEventListener('input', function() {
            const password = passwordInput.value;
            const confirmPassword = this.value;
            
            if (confirmPassword && password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        function calculatePasswordStrength(password) {
            let score = 0;
            if (password.length >= 8) score++;
            if (/[a-z]/.test(password)) score++;
            if (/[A-Z]/.test(password)) score++;
            if (/[0-9]/.test(password)) score++;
            if (/[^A-Za-z0-9]/.test(password)) score++;
            return score;
        }
        
        function updateStrengthIndicator(strength) {
            const colors = ['#dc3545', '#fd7e14', '#ffc107', '#20c997', '#28a745'];
            const texts = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
            const widths = ['20%', '40%', '60%', '80%', '100%'];
            
            if (strength > 0) {
                strengthBar.style.width = widths[strength - 1];
                strengthBar.style.background = colors[strength - 1];
                strengthText.textContent = texts[strength - 1];
                strengthText.style.color = colors[strength - 1];
            } else {
                strengthBar.style.width = '0%';
                strengthText.textContent = 'Password strength';
                strengthText.style.color = '#6c757d';
            }
        }
        
        // Password toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const passwordToggles = document.querySelectorAll('.password-toggle');
            
            passwordToggles.forEach(toggle => {
                toggle.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const passwordInput = document.getElementById(targetId);
                    const eyeIcon = this.querySelector('i');
                    
                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        eyeIcon.classList.remove('fa-eye');
                        eyeIcon.classList.add('fa-eye-slash');
                    } else {
                        passwordInput.type = 'password';
                        eyeIcon.classList.remove('fa-eye-slash');
                        eyeIcon.classList.add('fa-eye');
                    }
                });
            });
        });
    </script>
</body>
</html>
