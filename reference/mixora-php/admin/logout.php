<?php require __DIR__ . '/../includes/functions.php'; unset($_SESSION['admin']); session_regenerate_id(true); go('login.php');
