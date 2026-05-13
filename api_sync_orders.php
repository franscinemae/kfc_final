<?php
require_once __DIR__ . '/auth.php';

// This API serves real-time sync for various roles
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$role = $_SESSION['role'];
$response = [];

if ($role === 'Customer') {
    $cust_id = $_SESSION['user_id'];
    $orders = executeQuery("SELECT Order_ID, Order_Num, Order_Status FROM `ORDER` WHERE Order_Cust_ID = $cust_id AND Order_Status NOT IN ('Delivered', 'Cancelled')");
    $active_orders = [];
    while($o = $orders->fetch_assoc()) {
        $active_orders[] = $o;
    }
    $response['orders'] = $active_orders;
} 
else if (in_array($role, ['Staff', 'Branch Manager', 'Admin'])) {
    $branch_id = $_SESSION['branch_id'] ?? 1; // Default to 1 if not set for Admin
    // For Managers/Staff, show all active orders in their branch
    $orders = executeQuery("SELECT Order_ID, Order_Num, Order_Status, Order_DateTime FROM `ORDER` WHERE Order_Brnch_ID = $branch_id AND Order_Status NOT IN ('Delivered', 'Cancelled') ORDER BY Order_DateTime ASC");
    $branch_orders = [];
    while($o = $orders->fetch_assoc()) {
        $branch_orders[] = $o;
    }
    $response['orders'] = $branch_orders;
}
else if ($role === 'Branch Rider') {
    $staff_id = $_SESSION['user_id'];
    $branch_id = $_SESSION['branch_id'] ?? 1;
    // Rider needs to see their assigned orders
    $orders = executeQuery("SELECT o.Order_ID, o.Order_Num, o.Order_Status FROM `ORDER` o JOIN DELIVERY d ON o.Order_ID = d.Dlvry_Order_ID WHERE d.Dlvry_Staff_ID = $staff_id AND o.Order_Status IN ('Ready for Pickup', 'Out for Delivery')");
    $rider_orders = [];
    while($o = $orders->fetch_assoc()) {
        $rider_orders[] = $o;
    }
    $response['orders'] = $rider_orders;
}

echo json_encode($response);
