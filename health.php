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
    die("Health Check MariaDB - Connection failed: " . $conn->connect_error);
}
echo "Health Check MariaDB - OK";
