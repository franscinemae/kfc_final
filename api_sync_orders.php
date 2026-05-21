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
    $orders = executeQuery("SELECT Order_ID, Order_Num, Order_Status FROM `ORDER` WHERE Order_Cust_ID = $cust_id AND LOWER(Order_Status) NOT IN ('delivered', 'order complete', 'cancelled')");
    $active_orders = [];
    while($o = $orders->fetch_assoc()) {
        $active_orders[] = $o;
    }
    $response['orders'] = $active_orders;
} 
else if (in_array($role, ['Staff', 'Branch Manager', 'Admin'])) {
    $branch_id = $_SESSION['branch_id'] ?? null;
    
    $sql = "SELECT o.Order_ID, o.Order_Num, o.Order_Status, o.Order_DateTime, d.Dlvry_Status, d.Dlvry_Staff_ID 
            FROM `ORDER` o 
            LEFT JOIN DELIVERY d ON o.Order_ID = d.Dlvry_Order_ID 
            WHERE LOWER(o.Order_Status) NOT IN ('delivered', 'order complete', 'cancelled') ";
    if ($role !== 'Admin' && $branch_id) {
        $sql .= " AND o.Order_Brnch_ID = $branch_id ";
    }
    $sql .= " ORDER BY o.Order_DateTime ASC";
    
    $orders = executeQuery($sql);
    $all_orders = [];
    while($o = $orders->fetch_assoc()) {
        $all_orders[] = $o;
    }
    $response['orders'] = $all_orders;
}
else if ($role === 'Branch Rider') {
    $staff_id = $_SESSION['user_id'];
    $branch_id = $_SESSION['branch_id'] ?? 1;
    // Rider needs to see their assigned orders
    $orders = executeQuery("SELECT o.Order_ID, o.Order_Num, o.Order_Status FROM `ORDER` o JOIN DELIVERY d ON o.Order_ID = d.Dlvry_Order_ID WHERE d.Dlvry_Staff_ID = $staff_id AND LOWER(o.Order_Status) IN ('ready for pickup', 'waiting for pick up', 'out for delivery')");
    $rider_orders = [];
    while($o = $orders->fetch_assoc()) {
        $rider_orders[] = $o;
    }
    $response['orders'] = $rider_orders;
}

echo json_encode($response);
