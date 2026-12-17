<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

mysqli_report(MYSQLI_REPORT_OFF);

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "db_ppdb_smk";

$db = mysqli_connect($db_host,$db_user, $db_pass,$db_name);

if (!$db) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($db, "utf8mb4");

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function post_str(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : "";
}

function csrf_token(): string
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function verify_csrf(): bool
{
    $sent = post_str("csrf_token");
    return $sent !== "" && !empty($_SESSION["csrf_token"]) && hash_equals($_SESSION["csrf_token"], $sent);
}