<?php

session_start(); 
if (isset($_SESSION['LOGGED_IN']) && $_SESSION['LOGGED_IN'] === true) {

    header('Location: dashboard.php');
    exit; 
}

header('Location: login.php');
exit;