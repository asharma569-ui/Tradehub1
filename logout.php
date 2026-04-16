<?php
require_once '../check_session.php';
session_destroy();
header('Location: ../index.php');
exit();
