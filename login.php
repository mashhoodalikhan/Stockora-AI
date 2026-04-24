<?php
require_once 'includes/functions.php';
startSession();

if (isAdminLoggedIn()) { header('Location: /admin/index.php'); exit; }
if (isShopLoggedIn())  { header('Location: /shop/index.php');  exit; }

$role  = $_GET['role'] ?? 'shop';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email     = trim($_POST['email']    ?? '');
    $password  = $_POST['password']      ?? '';
    $loginRole = $_POST['role']          ?? 'shop';

    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password.';
    } else {
        $db = getDB();
        if ($loginRole === 'admin') {
            $stmt = $db->prepare("SELECT * FROM admins WHERE email=? LIMIT 1");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();
            if ($admin && verifyPassword($password, $admin['password'])) {
                $_SESSION['admin_id']    = $admin['id'];
                $_SESSION['admin_name']  = $admin['name'];
                $_SESSION['admin_role']  = $admin['role'];
                $_SESSION['admin_email'] = $admin['email'];
                header('Location: /admin/index.php'); exit;
            } else { $error = 'Invalid admin credentials.'; }
        } else {
            $stmt = $db->prepare("SELECT u.*,s.name as shop_name,s.status as shop_status FROM users u JOIN shops s ON u.shop_id=s.id WHERE u.email=? AND u.status='active' LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user && verifyPassword($password, $user['password'])) {
                if ($user['shop_status'] !== 'active') {
                    $error = 'Your shop is suspended. Contact admin.';
                } else {
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['shop_id']   = $user['shop_id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['shop_name'] = $user['shop_name'];
                    $db->prepare("UPDATE users SET last_login=CURRENT_TIMESTAMP WHERE id=?")->execute([$user['id']]);
                    header('Location: /shop/index.php'); exit;
                }
            } else { $error = 'Invalid credentials or account inactive.'; }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Stockora POS Pro — Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{
  --pr:#6C63FF;--pr2:#8B83FF;--sc:#3ECFCF;
  --dk:#0d0d1a;--dk2:#12122a;--dk3:#1a1a35;
  --text-dim:rgba(255,255,255,.55);
  --border-glass:rgba(255,255,255,.1);
  --glass:rgba(255,255,255,.05);
}
html,body{height:100%;font-family:'Segoe UI',system-ui,-apple-system,sans-serif;overflow-x:hidden}
body{
  background:var(--dk);
  display:flex;align-items:stretch;min-height:100vh;
}

/* ── Animated BG ── */
.bg-anim{
  position:fixed;inset:0;z-index:0;overflow:hidden;
  background:linear-gradient(135deg,#0d0d1a 0%,#12122a 50%,#0d1b2a 100%);
}
.orb{
  position:absolute;border-radius:50%;filter:blur(80px);opacity:.35;
  animation:float 12s ease-in-out infinite;
}
.orb1{width:500px;height:500px;background:radial-gradient(circle,#6C63FF,transparent 70%);top:-100px;left:-100px;animation-delay:0s}
.orb2{width:400px;height:400px;background:radial-gradient(circle,#3ECFCF,transparent 70%);bottom:-80px;right:-80px;animation-delay:-4s}
.orb3{width:300px;height:300px;background:radial-gradient(circle,#8B83FF,transparent 70%);top:40%;left:40%;animation-delay:-8s;opacity:.2}
@keyframes float{0%,100%{transform:translate(0,0) scale(1)}33%{transform:translate(30px,-30px) scale(1.05)}66%{transform:translate(-20px,20px) scale(.97)}}

/* Grid overlay */
.grid-overlay{
  position:fixed;inset:0;z-index:0;
  background-image:linear-gradient(rgba(108,99,255,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(108,99,255,.04) 1px,transparent 1px);
  background-size:50px 50px;
}

/* ── Layout ── */
.page-wrap{
  position:relative;z-index:1;display:flex;width:100%;min-height:100vh;
}

/* ── Left Panel ── */
.left-panel{
  flex:0 0 45%;max-width:45%;
  display:flex;flex-direction:column;align-items:center;justify-content:center;
  padding:3rem 2.5rem;
  border-right:1px solid var(--border-glass);
}
.brand-logo{
  display:flex;align-items:center;gap:1rem;margin-bottom:3rem;
}
.brand-icon{
  width:56px;height:56px;border-radius:16px;
  background:linear-gradient(135deg,var(--pr),var(--sc));
  display:flex;align-items:center;justify-content:center;
  font-size:1.6rem;color:#fff;
  box-shadow:0 8px 30px rgba(108,99,255,.45);
}
.brand-name{font-size:1.6rem;font-weight:900;color:#fff;letter-spacing:-.5px;line-height:1.1}
.brand-name span{color:var(--sc)}
.brand-tagline{font-size:.78rem;color:var(--text-dim);letter-spacing:.5px;font-weight:500}

.features-list{width:100%;max-width:340px}
.feature-item{
  display:flex;align-items:flex-start;gap:1rem;
  padding:1rem 1.2rem;margin-bottom:.75rem;
  background:var(--glass);
  border:1px solid var(--border-glass);
  border-radius:14px;
  transition:all .3s;
}
.feature-item:hover{background:rgba(108,99,255,.08);border-color:rgba(108,99,255,.25);transform:translateX(4px)}
.feature-icon{
  width:42px;height:42px;flex-shrink:0;border-radius:10px;
  display:flex;align-items:center;justify-content:center;
  font-size:1.15rem;
}
.feature-info h6{margin:0;font-size:.85rem;font-weight:700;color:#fff}
.feature-info p{margin:0;font-size:.75rem;color:var(--text-dim);line-height:1.3}

.left-footer{
  margin-top:3rem;text-align:center;
  font-size:.72rem;color:rgba(255,255,255,.2);
}

/* ── Right Panel (Form) ── */
.right-panel{
  flex:1;
  display:flex;align-items:center;justify-content:center;
  padding:2.5rem 2rem;
}
.login-card{
  width:100%;max-width:420px;
  background:rgba(255,255,255,.04);
  backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);
  border:1px solid rgba(255,255,255,.1);
  border-radius:24px;
  padding:2.5rem 2.2rem;
  box-shadow:0 20px 60px rgba(0,0,0,.4);
}
.card-heading{
  text-align:center;margin-bottom:2rem;
}
.card-heading h2{font-size:1.5rem;font-weight:800;color:#fff;margin-bottom:.35rem}
.card-heading p{font-size:.82rem;color:var(--text-dim)}

/* Role Switcher */
.role-tabs{
  display:flex;background:rgba(0,0,0,.3);border-radius:12px;padding:4px;
  margin-bottom:1.8rem;gap:4px;border:1px solid var(--border-glass);
}
.role-tab{
  flex:1;padding:.6rem 1rem;border:none;background:transparent;
  color:rgba(255,255,255,.45);font-size:.82rem;font-weight:600;
  border-radius:9px;cursor:pointer;transition:all .25s;
  display:flex;align-items:center;justify-content:center;gap:.4rem;
}
.role-tab.active{
  background:linear-gradient(135deg,var(--pr),var(--pr2));
  color:#fff;box-shadow:0 4px 14px rgba(108,99,255,.4);
}
.role-tab:not(.active):hover{background:rgba(255,255,255,.06);color:rgba(255,255,255,.7)}

/* Form fields */
.field-group{margin-bottom:1.25rem}
.field-label{
  display:block;font-size:.75rem;font-weight:700;
  color:rgba(255,255,255,.55);margin-bottom:.5rem;
  letter-spacing:.5px;text-transform:uppercase;
}
.field-wrap{position:relative}
.field-icon{
  position:absolute;left:.9rem;top:50%;transform:translateY(-50%);
  color:rgba(255,255,255,.3);font-size:.95rem;pointer-events:none;
  transition:color .2s;
}
.field-input{
  width:100%;padding:.75rem 1rem .75rem 2.6rem;
  background:rgba(255,255,255,.06);
  border:1px solid rgba(255,255,255,.12);
  border-radius:11px;color:#fff;font-size:.88rem;
  outline:none;transition:all .25s;
}
.field-input::placeholder{color:rgba(255,255,255,.2)}
.field-input:focus{
  border-color:var(--pr);
  background:rgba(108,99,255,.1);
  box-shadow:0 0 0 4px rgba(108,99,255,.15);
}
.field-input:focus + .field-icon,
.field-wrap:focus-within .field-icon{color:var(--pr2)}
/* icon before input trick - use wrapper hover */
.field-wrap:focus-within .field-icon{color:var(--sc)}

.toggle-pw{
  position:absolute;right:.9rem;top:50%;transform:translateY(-50%);
  background:none;border:none;color:rgba(255,255,255,.3);
  cursor:pointer;padding:.2rem;transition:color .2s;font-size:.95rem;
}
.toggle-pw:hover{color:rgba(255,255,255,.7)}

/* Error alert */
.login-error{
  background:rgba(234,84,85,.12);
  border:1px solid rgba(234,84,85,.3);
  border-radius:10px;padding:.75rem 1rem;
  color:#ff7b7b;font-size:.82rem;
  display:flex;align-items:center;gap:.5rem;
  margin-bottom:1.2rem;
  animation:fadeIn .3s ease;
}
@keyframes fadeIn{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:translateY(0)}}

/* Submit button */
.btn-login{
  width:100%;padding:.85rem 1rem;
  background:linear-gradient(135deg,var(--pr),var(--pr2));
  border:none;border-radius:12px;color:#fff;
  font-size:.92rem;font-weight:700;letter-spacing:.3px;
  cursor:pointer;transition:all .3s;
  box-shadow:0 4px 20px rgba(108,99,255,.4);
  margin-top:.5rem;
  display:flex;align-items:center;justify-content:center;gap:.5rem;
}
.btn-login:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(108,99,255,.55)}
.btn-login:active{transform:translateY(0)}
.btn-login:disabled{opacity:.65;cursor:not-allowed;transform:none}
.btn-login .spinner-border{width:1rem;height:1rem;border-width:2px}

/* Demo box */
.demo-box{
  margin-top:1.5rem;
  background:rgba(62,207,207,.06);
  border:1px solid rgba(62,207,207,.15);
  border-radius:12px;padding:1rem;
}
.demo-box p{font-size:.72rem;color:var(--text-dim);margin:0 0 .6rem;text-transform:uppercase;font-weight:700;letter-spacing:.5px}
.demo-item{
  display:flex;align-items:center;justify-content:space-between;
  padding:.4rem .6rem;border-radius:7px;margin-bottom:.35rem;
  background:rgba(255,255,255,.04);cursor:pointer;
  transition:background .2s;
}
.demo-item:last-child{margin-bottom:0}
.demo-item:hover{background:rgba(255,255,255,.08)}
.demo-item span{font-size:.75rem;color:rgba(255,255,255,.7)}
.demo-item .badge{font-size:.65rem;padding:.2rem .5rem}

/* Responsive */
@media(max-width:820px){
  .left-panel{display:none}
  .right-panel{padding:2rem 1.2rem}
}
@media(max-width:480px){
  .login-card{padding:2rem 1.4rem;border-radius:20px}
}
</style>
</head>
<body>

<div class="bg-anim">
  <div class="orb orb1"></div>
  <div class="orb orb2"></div>
  <div class="orb orb3"></div>
</div>
<div class="grid-overlay"></div>

<div class="page-wrap">

  <!-- LEFT FEATURE PANEL -->
  <div class="left-panel">
    <div>
      <div class="brand-logo">
        <div class="brand-icon"><i class="bi bi-box-seam-fill"></i></div>
        <div>
          <div class="brand-name">Stockora<span>.</span></div>
          <div class="brand-tagline">POS & Inventory Management Pro</div>
        </div>
      </div>

      <div class="features-list">
        <div class="feature-item">
          <div class="feature-icon" style="background:rgba(108,99,255,.18);">
            <i class="bi bi-cart3" style="color:#8B83FF;"></i>
          </div>
          <div class="feature-info">
            <h6>Point of Sale</h6>
            <p>Fast retail & wholesale billing with instant invoice generation</p>
          </div>
        </div>
        <div class="feature-item">
          <div class="feature-icon" style="background:rgba(62,207,207,.15);">
            <i class="bi bi-box-seam" style="color:#3ECFCF;"></i>
          </div>
          <div class="feature-info">
            <h6>Inventory Control</h6>
            <p>Real-time stock tracking with low-stock alerts &amp; reorder management</p>
          </div>
        </div>
        <div class="feature-item">
          <div class="feature-icon" style="background:rgba(40,199,111,.15);">
            <i class="bi bi-bar-chart-line" style="color:#28c76f;"></i>
          </div>
          <div class="feature-info">
            <h6>Analytics &amp; Reports</h6>
            <p>Daily Z-reports, profit analysis, and sales trend insights</p>
          </div>
        </div>
        <div class="feature-item">
          <div class="feature-icon" style="background:rgba(255,159,67,.15);">
            <i class="bi bi-people" style="color:#ff9f43;"></i>
          </div>
          <div class="feature-info">
            <h6>Customer Management</h6>
            <p>Credit &amp; dues tracking, bulk buyer profiles, payment history</p>
          </div>
        </div>
      </div>

      <div class="left-footer">
        © 2026 Stockora POS Pro &nbsp;·&nbsp; v2.0
      </div>
    </div>
  </div>

  <!-- RIGHT LOGIN PANEL -->
  <div class="right-panel">
    <div class="login-card">

      <div class="card-heading">
        <h2>Welcome Back</h2>
        <p>Sign in to access your dashboard</p>
      </div>

      <!-- Role Switcher -->
      <div class="role-tabs" id="roleTabs">
        <button class="role-tab <?= ($role !== 'admin') ? 'active' : '' ?>" onclick="setRole('shop')" id="tab-shop">
          <i class="bi bi-shop-window"></i> Shop Owner
        </button>
        <button class="role-tab <?= ($role === 'admin') ? 'active' : '' ?>" onclick="setRole('admin')" id="tab-admin">
          <i class="bi bi-shield-check"></i> Super Admin
        </button>
      </div>

      <!-- Error Message -->
      <?php if ($error): ?>
      <div class="login-error">
        <i class="bi bi-exclamation-circle-fill flex-shrink-0"></i>
        <?= htmlspecialchars($error) ?>
      </div>
      <?php endif; ?>

      <!-- Login Form -->
      <form method="POST" action="" id="loginForm" onsubmit="handleSubmit(this)">
        <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($role === 'admin' ? 'admin' : 'shop') ?>">

        <div class="field-group">
          <label class="field-label">Email Address</label>
          <div class="field-wrap">
            <span class="field-icon"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" class="field-input" 
                   placeholder="Enter your email"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                   required autocomplete="email">
          </div>
        </div>

        <div class="field-group">
          <label class="field-label">Password</label>
          <div class="field-wrap">
            <span class="field-icon"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" class="field-input" id="pwInput"
                   placeholder="Enter your password"
                   required autocomplete="current-password">
            <button type="button" class="toggle-pw" onclick="togglePw()" title="Show/Hide password">
              <i class="bi bi-eye" id="pwEye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn-login" id="loginBtn">
          <i class="bi bi-arrow-right-circle"></i>
          <span id="btnText">Sign In</span>
          <span class="spinner-border d-none" id="spinner"></span>
        </button>
      </form>

      <!-- Demo Credentials -->
      <div class="demo-box">
        <p><i class="bi bi-info-circle me-1"></i>Demo Credentials</p>
        <div class="demo-item" onclick="fillDemo('ahmed@demo.com','shop123','shop')">
          <span><i class="bi bi-shop me-1 text-info"></i><strong>Shop Owner:</strong> ahmed@demo.com / shop123</span>
          <span class="badge" style="background:rgba(62,207,207,.2);color:#3ECFCF;">Shop</span>
        </div>
        <div class="demo-item" onclick="fillDemo('admin@stockora.com','admin123','admin')">
          <span><i class="bi bi-shield me-1 text-warning"></i><strong>Admin:</strong> admin@stockora.com / admin123</span>
          <span class="badge" style="background:rgba(255,159,67,.2);color:#ff9f43;">Admin</span>
        </div>
      </div>

    </div>
  </div><!-- /right-panel -->

</div><!-- /page-wrap -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
var currentRole = '<?= htmlspecialchars($role === 'admin' ? 'admin' : 'shop') ?>';

function setRole(r) {
  currentRole = r;
  document.getElementById('roleInput').value = r;
  document.getElementById('tab-shop').classList.toggle('active', r === 'shop');
  document.getElementById('tab-admin').classList.toggle('active', r === 'admin');
}

function togglePw() {
  var inp = document.getElementById('pwInput');
  var eye = document.getElementById('pwEye');
  if (inp.type === 'password') {
    inp.type = 'text';
    eye.className = 'bi bi-eye-slash';
  } else {
    inp.type = 'password';
    eye.className = 'bi bi-eye';
  }
}

function fillDemo(email, pw, role) {
  document.querySelector('input[name="email"]').value = email;
  document.getElementById('pwInput').value = pw;
  setRole(role);
}

function handleSubmit(form) {
  var btn = document.getElementById('loginBtn');
  var txt = document.getElementById('btnText');
  var spin = document.getElementById('spinner');
  btn.disabled = true;
  txt.textContent = 'Signing in...';
  spin.classList.remove('d-none');
}
</script>
</body>
</html>
