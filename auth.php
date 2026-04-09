<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    flash_set('flash_error', 'Vous devez etre connecte pour acceder a cette page.');
    header('Location: login.php');
    exit();
}
