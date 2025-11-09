<?php
session_start();

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'budget_tracker';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>