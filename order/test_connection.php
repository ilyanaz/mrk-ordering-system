<?php
require('config.php');

echo "<h2>Database Connection Test</h2>";

// Test basic connection
if ($con) {
    echo "<p style='color: green;'>✓ Database connection successful</p>";
} else {
    echo "<p style='color: red;'>✗ Database connection failed</p>";
    exit();
}

// Test if tables exist
$tables = ['users', 'equipment', 'orders', 'order_items'];
foreach ($tables as $table) {
    $result = mysqli_query($con, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($result) > 0) {
        echo "<p style='color: green;'>✓ Table '$table' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Table '$table' does not exist</p>";
    }
}

// Test users table
echo "<h3>Users Table Test:</h3>";
$result = mysqli_query($con, "SELECT COUNT(*) as count FROM users");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>Total users: " . $row['count'] . "</p>";
    
    // Show sample users
    $result = mysqli_query($con, "SELECT userID, name, email, role FROM users LIMIT 5");
    if ($result) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['userID'] . "</td>";
            echo "<td>" . $row['name'] . "</td>";
            echo "<td>" . $row['email'] . "</td>";
            echo "<td>" . $row['role'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "<p style='color: red;'>✗ Error querying users table</p>";
}

// Test equipment table
echo "<h3>Equipment Table Test:</h3>";
$result = mysqli_query($con, "SELECT COUNT(*) as count FROM equipment");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>Total equipment: " . $row['count'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ Error querying equipment table</p>";
}

// Test orders table
echo "<h3>Orders Table Test:</h3>";
$result = mysqli_query($con, "SELECT COUNT(*) as count FROM orders");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>Total orders: " . $row['count'] . "</p>";
    
    // Show sample orders
    $result = mysqli_query($con, "SELECT orderID, userID, orderDate, status FROM orders LIMIT 5");
    if ($result) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Order ID</th><th>User ID</th><th>Order Date</th><th>Status</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['orderID'] . "</td>";
            echo "<td>" . $row['userID'] . "</td>";
            echo "<td>" . $row['orderDate'] . "</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "<p style='color: red;'>✗ Error querying orders table</p>";
}

echo "<h3>Session Test:</h3>";
session_start();
if (isset($_SESSION['email'])) {
    echo "<p>Logged in as: " . $_SESSION['email'] . "</p>";
    echo "<p>Role: " . $_SESSION['role'] . "</p>";
} else {
    echo "<p>Not logged in</p>";
}
?> 