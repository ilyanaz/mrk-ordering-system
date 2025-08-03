<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $page = $_POST['page'] ?? '';
    
    if ($page === 'orderHistory') {
        $_SESSION['orderHistory_notifications_viewed'] = true;
    } elseif ($page === 'traceOrder') {
        $_SESSION['traceOrder_notifications_viewed'] = true;
    }
    
    // Return success response
    http_response_code(200);
    echo json_encode(['success' => true]);
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?> 