<?php
require_once __DIR__ . '/config/functions.php';

session_unset();
session_destroy();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
setFlash('info', 'You have been successfully logged out.');
header('Location: index.php');
exit;
