<?php
$ServerName = "localhost";
$UserName = "root";
$Password = "";
$DBName = "db_miniproject";

mysqli_report(MYSQLI_REPORT_OFF);
$Con = @mysqli_connect($ServerName, $UserName, $Password, $DBName);

if (!$Con) {
    die("Database connection failed: " . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8'));
}

mysqli_set_charset($Con, "utf8mb4");
?>
