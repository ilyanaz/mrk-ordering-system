<?php
require('config.php');
session_start();


if (isset($_GET['orderID'])) {
    $orderID = (int)$_GET['orderID'];

    // Get order status
    $status_query = "SELECT status FROM orders WHERE orderID = ?";
    $status_stmt = mysqli_prepare($con, $status_query);
    if (!$status_stmt) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . mysqli_error($con)]);
        exit();
    }
    mysqli_stmt_bind_param($status_stmt, 'i', $orderID);
    mysqli_stmt_execute($status_stmt);
    $status_result = mysqli_stmt_get_result($status_stmt);
    $status_row = mysqli_fetch_assoc($status_result);
    $order_status = $status_row['status'] ?? 'Pending';

    // Get order items for the specified order
    $query = "SELECT oi.*, e.equipmentName, e.price as unitPrice 
              FROM order_items oi 
              JOIN equipment e ON oi.equipmentID = e.equipmentID 
              WHERE oi.orderID = ?";

    $stmt = mysqli_prepare($con, $query);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . mysqli_error($con)]);
        exit();
    }
    mysqli_stmt_bind_param($stmt, 'i', $orderID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $items = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $items[] = [
            'itemID' => $row['itemID'],
            'equipmentName' => $row['equipmentName'],
            'quantity' => $row['quantity'],
            'unitPrice' => $row['unitPrice'],
            'totalPrice' => $row['totalPrice']
        ];
    }

    // Return JSON response
    header('Content-Type: application/json');
    echo json_encode(['items' => $items, 'status' => $order_status]);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Order ID is required']);
}
?> 