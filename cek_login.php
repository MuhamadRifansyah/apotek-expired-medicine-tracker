<?php
session_start();

// Jika session 'login' tidak ada, artinya user belum login
if (!isset($_SESSION['login'])) {
    // Arahkan paksa ke halaman login
    header("Location: login.php");
    exit;
}
?>