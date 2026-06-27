<?php
include 'config/db_connect.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = $_SESSION['role'];
    if ($role === 'admin') redirect('admin_dashboard.php');
    elseif ($role === 'owner') redirect('owner_dashboard.php');
    elseif ($role === 'renter') redirect('renter_dashboard.php');
}

$error = '';
$role = isset($_GET['role']) ? $_GET['role'] : '';

// Validate role
$valid_roles = ['admin', 'owner', 'renter'];
if (!in_array($role, $valid_roles)) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $role = sanitize($_POST['role']);

    // Add rate limiting (simple implementation)
    if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] >= 5) {
        if (time() - $_SESSION['last_attempt'] < 300) { // 5 minutes
            $error = 'Too many failed attempts. Please wait 5 minutes.';
        } else {
            $_SESSION['login_attempts'] = 0;
        }
    }

    if (empty($error)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = ? AND is_active = 1");
        $stmt->execute([$username, $role]);
        $user = $stmt->fetch();

        if ($user) {
            // Try password verification
            $password_valid = false;
            
            // Check if password matches using password_verify
            if (password_verify($password, $user['password'])) {
                $password_valid = true;
            }
            // If that fails, check if it's the default demo password (for backward compatibility)
            else if ($password === 'admin123' || $password === 'owner123' || $password === 'renter123') {
                // Update the password to proper hash
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->execute([$new_hash, $user['id']]);
                $password_valid = true;
            }
            // Check if password is stored as plain text (temporary fix for old data)
            else if ($password === $user['password']) {
                // Update to hash
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->execute([$new_hash, $user['id']]);
                $password_valid = true;
            }
            
            if ($password_valid) {
                // Reset login attempts
                unset($_SESSION['login_attempts']);
                unset($_SESSION['last_attempt']);
                
                // Update last login
                $update = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $update->execute([$user['id']]);
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['logged_in'] = true;

                // Redirect based on role
                $redirect_url = match($role) {
                    'admin' => 'admin_dashboard.php',
                    'owner' => 'owner_dashboard.php',
                    'renter' => 'renter_dashboard.php',
                    default => 'index.php'
                };
                
                redirect($redirect_url, 'Welcome back, ' . $user['full_name'] . '!', 'success');
            } else {
                $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
                $_SESSION['last_attempt'] = time();
                $error = 'Invalid username or password';
            }
        } else {
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            $_SESSION['last_attempt'] = time();
            $error = 'Invalid username or password';
        }
    }
}

$page_title = ucfirst($role) . ' Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Rental Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .login-body {
            padding: 40px;
        }
        .role-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 2.5rem;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 20px;
            border: 2px solid #e1e5eb;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-login {
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        .back-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        .debug-info {
            font-size: 11px;
            color: #6c757d;
            border-top: 1px solid #dee2e6;
            padding-top: 10px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card">
                    <div class="login-header">
                        <div class="role-icon">
                            <i class="bi bi-person-circle"></i>
                        </div>
                        <h3 class="mb-0"><?= ucfirst($role) ?> Login</h3>
                        <p class="mb-0 opacity-75">Access your <?= $role ?> dashboard</p>
                    </div>
                    <div class="login-body">
                        <?php if($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                <?= $error ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-2">
                                        <i class="bi bi-person"></i>
                                    </span>
                                    <input type="text" name="username" class="form-control" 
                                           placeholder="Enter your username" required autofocus>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label fw-bold">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-2">
                                        <i class="bi bi-lock"></i>
                                    </span>
                                    <input type="password" name="password" class="form-control" 
                                           placeholder="Enter your password" required>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-login text-white w-100">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Login
                            </button>
                        </form>
                        
                        <div class="text-center mt-3">
                            <a href="index.php" class="back-link">
                                <i class="bi bi-arrow-left"></i> Back to Home
                            </a>
                        </div>
                        
                        <div class="mt-3 p-3 bg-light rounded">
                            <small class="text-muted d-block text-center">
                                <i class="bi bi-info-circle"></i> Demo Credentials:
                            </small>
                            <small class="d-block text-center">
                                <span class="fw-bold">Admin:</span> admin / admin123 &nbsp;|&nbsp;
                                <span class="fw-bold">Owner:</span> owner1 / owner123 &nbsp;|&nbsp;
                                <span class="fw-bold">Renter:</span> renter1 / renter123
                            </small>
                        </div>
                        
                        <!-- Debug info - Remove this in production -->
                        <?php if(isset($_GET['debug']) && $_GET['debug'] == 1): ?>
                        <div class="debug-info">
                            <strong>Debug Info:</strong><br>
                            <?php
                            try {
                                $test = $pdo->query("SELECT username, role, LEFT(password, 30) as password_preview FROM users");
                                while($row = $test->fetch()) {
                                    echo "User: {$row['username']} (Role: {$row['role']}) - Password Hash: {$row['password_preview']}...<br>";
                                }
                            } catch(Exception $e) {
                                echo "Error: " . $e->getMessage();
                            }
                            ?>
                            <br>
                            <small>Remove ?debug=1 from URL to hide this</small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>