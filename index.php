<?php
// Main entry point - redirect to appropriate panel
require_once 'includes/functions.php';
startSession();

if (isAdminLoggedIn()) {
    header('Location: /admin/index.php');
} elseif (isShopLoggedIn()) {
    header('Location: /shop/index.php');
} else {
    header('Location: /landing.php');
}
exit;
