<?php
$host = 'localhost';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>QO-DSS Database Installation</h2>";

$sql = file_get_contents(__DIR__ . '/schema.sql');

if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->next_result());
    
    echo "<p style='color: green;'>✓ Database installed successfully!</p>";
    echo "<p>Default superadmin credentials:</p>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> superadmin</li>";
    echo "<li><strong>Password:</strong> password</li>";
    echo "</ul>";
    echo "<p><a href='../login.php'>Go to Login</a></p>";
} else {
    echo "<p style='color: red;'>Error: " . $conn->error . "</p>";
}

$conn->close();
?>
