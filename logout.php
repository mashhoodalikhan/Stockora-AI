<?php
require_once 'includes/functions.php';
startSession();
session_destroy();
header('Location: /login.php?msg=Logged+out+successfully&type=success');
exit;
