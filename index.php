<?php
declare(strict_types=1);
session_start();
if (!empty($_SESSION['user'])) {
    header('Location: views/dashboard.php');
} else {
    header('Location: login.php');
}
exit;

