<?php

session_start();

require_once 'includes/functions.php';

loadEnv('.env');

// Quick login (dev aid) if enabled via env flag
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['quick_login']) && envEnabled('ENABLE_QUICK_LOGIN', true)) {
    $_SESSION['logged_in'] = true;
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {

    if ($_POST['username'] == getenv('LOGIN_USERNAME') && $_POST['password'] == getenv('LOGIN_PASSWORD')) {

        $_SESSION['logged_in'] = true;

        header('Location: index.php');

        exit;

    } else {

        $error = 'Invalid credentials';

    }

}

if (!isset($_SESSION['logged_in'])) {
    include 'includes/header.php';
    include 'pages/login.php';
    include 'includes/footer.php';
} else {
    include 'includes/header.php';
    echo '<div class="flex min-h-screen bg-gray-100">';
    echo '<div class="w-64 bg-white shadow-lg">';
    include 'includes/nav.php';
    echo '</div>';
    echo '<div class="flex-1 p-6">';
    $page = $_GET['page'] ?? 'dashboard';
    if (!file_exists("pages/$page.php")) {
        $page = 'dashboard';
    }
    include "pages/$page.php";
    echo '</div>';
    echo '</div>';
    include 'includes/footer.php';
}
