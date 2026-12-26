<?php

$servername = getenv("MYSQL_HOST") ?: "db";
$port = (int) (getenv("MYSQL_TCP_PORT") ?: 3306);
$username = getenv("MYSQL_USER");
$password = getenv("MYSQL_PASSWORD");
$database = getenv("MYSQL_DATABASE");

// Create connection (database selected: proves DB + credentials + schema)
$conn = @new mysqli($servername, $username, $password, $database, $port);

// Check connection
if ($conn->connect_errno) {
    header("HTTP/1.1 503 Service Unavailable");
    error_log("health.php: MariaDB connection failed: " . $conn->connect_error);
    die("Health Check MariaDB - Connection failed");
}
echo "Health Check MariaDB - OK";
