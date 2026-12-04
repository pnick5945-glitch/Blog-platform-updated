<?php
$host = "localhost";
$port = 3307;
$dbname = "blog_platform";
$username = "root";
$password = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // Log the real error, but don't show database details to visitors
    error_log($e->getMessage());
    http_response_code(500);
    exit("Could not connect to the database. Please try again later.");
}
