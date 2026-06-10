<?php
/**
 * Authentication Middleware
 * Include this file at the top of protected pages
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
