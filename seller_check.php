<?php
require_once '../../check_session.php';
if (!isLoggedIn() || !isSeller()) {
    header('Location: ../login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}
