<?php
/**
 * Buyer Module Access Control — for pages/buyer/ subfolder
 */
require_once '../../check_session.php';

if (!isLoggedIn() || !isBuyer()) {
    header('Location: ../login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}
