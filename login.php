<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Stockora POS Pro - Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
<style>
:root {
    --primary: #6C63FF;
    --secondary: #3ECFCF;
    --dark: #1a1a2e;
    --card-bg: rgba(255,255,255,0.95);
}
body {
    background: linear-gradient(135deg, #6C63FF 0%, #3ECFCF 50%, #1a1a2e 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Segoe UI', sans-serif;
}
.login-card {
    background: var(--card-bg);
    border-radius: 24px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    overflow: hidden;
    width: 100%;
    max-width: 440px;
}
.login-header {
    background: linear-gradient(135deg, #6C63FF, #3ECFCF);
    padding: 2.5rem 2rem;
    text-align: center;
    color: white;
}
.login-logo {
    width: 70px;
    height: 70px;
    background: rgba(255,255,255,0.2);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 2rem;
    backdrop-filter: blur(10px);
}
.login-body { padding: 2rem; }
.form-control {
    border-radius: 12px;
    border: 2px solid #e9ecef;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}
.form-control:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 0.2rem rgba(108,99,255,0.15);
}
.input-group-text {
    border-radius: 12px 0 0 12px;
    border: 2px solid #e9ecef;
    background: #f8f9fa;
    border-right: none;
}
.input-group .form-control { border-left: none; border-radius: 0 12px 12px 0; }
.btn-login {
    background: linear-gradient(135deg, #6C63FF, #3ECFCF);
    border: none;
    border-radius: 12px;
    padding: 0.85rem;
    font-size: 1rem;
    font-weight: 600;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
}
.btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(108,99,255,0.4); }
.role-tabs .nav-link {
    border-radius: 10px;
    color: #6c757d;
    font-weight: 500;
    transition: all 0.3s;
}
.role-tabs .nav-link.active {
    background: linear-gradient(135deg, #6C63FF, #3ECFCF);
    color: white;
    box-shadow: 0 4px 15px rgba(108,99,255,0.3);
}
.demo-creds { background: #f8f9fa; border-radius: 12px; padding: 0.75rem 1rem; font-size: 0.85rem; }
</style>
</head>
<body>
<?php
require_once 'includes/functions.php';
startSession();

// Redirect if already logged in
if (isAdminLoggedIn()) { header('Location: /admin/index.php'); exit; }
if (isShopLoggedIn()) { header('Location: /shop/index.php'); exit; }

$role = $_GET['role'] ?? 'shop';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $loginRole = $_POST['role'] ?? 'shop';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password.';
    } else {
        $db = getDB();
        if ($loginRole === 'admin') {
            $stmt = $db->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();
            if ($admin && verifyPassword($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_role'] = $admin['role'];
                $_SESSION['admin_email'] = $admin['email'];
                header('Location: /admin/index.php');
                exit;
            } else {
                $error = 'Invalid admin credentials.';
            }
        } else {
            $stmt = $db->prepare("SELECT u.*, s.name as shop_name, s.status as shop_status FROM users u JOIN shops s ON u.shop_id = s.id WHERE u.email = ? AND u.status = 'active' LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user && verifyPassword($password, $user['password'])) {
                if ($user['shop_status'] !== 'active') {
                    $error = 'Your shop account is suspended. Contact admin.';
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['shop_id'] = $user['shop_id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['shop_name'] = $user['shop_name'];
                    // Update last login
                    $db->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?")->execute([$user['id']]);
                    header('Location: /shop/index.php');
                    exit;
                }
            } else {
                $error = 'Invalid credentials or account inactive.';
            }
        }
    }
}
?>

<div class="login-card">
    <div class="login-header">
        <div class="login-logo"><i class="bi bi-shop-window"></i></div>
        <h3 class="fw-bold mb-1">Stockora POS Pro</h3>
        <p class="mb-0 opacity-75 small">Multi-Shop SaaS POS System</p>
    </div>
    <div class="login-body">
        <!-- Role Tabs -->
        <ul class="nav nav-pills role-tabs mb-4" id="roleTabs">
            <li class="nav-item flex-fill text-center">
                <a class="nav-link w-100 <?= $role === 'shop' ? 'active' : '' ?>" href="?role=shop" onclick="setRole('shop')">
                    <i class="bi bi-shop me-1"></i> Shop Owner
                </a>
            </li>
            <li class="nav-item flex-fill text-center">
                <a class="nav-link w-100 <?= $role === 'admin' ? 'active' : '' ?>" href="?role=admin" onclick="setRole('admin')">
                    <i class="bi bi-shield-lock me-1"></i> Super Admin
                </a>
            </li>
        </ul>

        <?php if ($error): ?>
        <div class="alert alert-danger rounded-3 d-flex align-items-center gap-2 py-2">
            <i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-warning rounded-3 py-2">
            <i class="bi bi-info-circle me-1"></i> <?= htmlspecialchars($_GET['msg']) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($role) ?>">
            
            <div class="mb-3">
                <label class="form-label fw-medium">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" class="form-control" name="email" placeholder="Enter your email" 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="email">
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label fw-medium">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" name="password" id="passwordInput" placeholder="Enter your password" required autocomplete="current-password">
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePass()" style="border-radius:0 12px 12px 0; border:2px solid #e9ecef; border-left:none;">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary btn-login w-100 text-white mb-3">
                <i class="bi bi-box-arrow-in-right me-2"></i>Login to <?= $role === 'admin' ? 'Admin Panel' : 'My Shop' ?>
            </button>
        </form>

        <div class="demo-creds">
            <div class="fw-semibold text-muted mb-1"><i class="bi bi-info-circle me-1"></i>Demo Credentials</div>
            <?php if ($role === 'admin'): ?>
            <div><strong>Admin:</strong> admin@stockora.com / admin123</div>
            <?php else: ?>
            <div><strong>Demo Shop:</strong> Create shops from Admin panel first</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function setRole(role) {
    document.getElementById('roleInput').value = role;
}
function togglePass() {
    const input = document.getElementById('passwordInput');
    const icon = document.getElementById('eyeIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
