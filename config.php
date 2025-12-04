<?php
// config.php
// DB + session + theme + activity log

ini_set('display_errors', 1);
error_reporting(E_ALL);

// ---------- SESSION ----------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---------- TIMEZONE (Bangladesh) ----------
date_default_timezone_set('Asia/Dhaka');

// ---------- DB ----------
$host     = "localhost";
$user     = "root";
$password = "";
$dbname   = "smart_todo"; // DB name আলাদা হলে এটুকু বদলাও

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// ---------- THEME TOGGLE ----------
if (isset($_GET['theme'])) {
    $t = $_GET['theme'] === 'light' ? 'light' : 'dark';
    $_SESSION['theme'] = $t;
}

if (!isset($_SESSION['theme'])) {
    $_SESSION['theme'] = 'dark'; // default
}

// ---------- ACTIVITY LOG ----------
if (!isset($_SESSION['activity_log'])) {
    $_SESSION['activity_log'] = [];
}

/**
 * Add activity line (Y-m-d h:i AM/PM – text)
 */
function add_activity($text)
{
    if (!isset($_SESSION['activity_log'])) {
        $_SESSION['activity_log'] = [];
    }

    // এখন থেকে সময় BD টাইমজোন ধরে কাজ করবে
    $time  = date('Y-m-d h:i A');
    $entry = $time . ' - ' . $text;

    array_unshift($_SESSION['activity_log'], $entry);          // নতুনটা উপরে
    $_SESSION['activity_log'] = array_slice($_SESSION['activity_log'], 0, 15); // ১৫টা পর্যন্ত রাখো
}
