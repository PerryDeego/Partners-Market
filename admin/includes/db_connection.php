<?php
$host = 'localhost';
$db   = 'partners_market';
$user = 'root';  // Replace with your actual shared hosting DB user: usually prefixed with your hosting account username
$pass = '';      // Replace with your actual password
$charset = 'utf8mb4';

// Data Source Name (DSN) without spaces after semicolons
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// PDO options
$options = [
  PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on errors (recommended)
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Fetch associative arrays by default
  PDO::ATTR_EMULATE_PREPARES   => false,                  // Use native prepared statements for security
];

try {
    // Create a PDO instance (connect to the database)
    $pdo = new PDO($dsn, $user, $pass, $options);
    // echo "Connected successfully";
} catch (\PDOException $e) {
    die("❌ Connection failed: " . $e->getMessage());
}
