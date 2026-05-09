<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json');

// Only Admins can see global stats
if ($_SESSION['role'] !== 'Admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$metrics = [];

// Network Revenue
$metrics['revenue'] = executeQuery("SELECT SUM(Order_TotalAmt) as total FROM `ORDER` WHERE Order_Status != 'Cancelled'")->fetch_assoc()['total'] ?? 0;

// Total Tickets
$metrics['tickets'] = executeQuery("SELECT COUNT(*) as count FROM `ORDER`")->fetch_assoc()['count'] ?? 0;

// Active Customers
$metrics['customers'] = executeQuery("SELECT COUNT(*) as count FROM CUSTOMER")->fetch_assoc()['count'] ?? 0;

// System Health (Simulated but could be based on DB connection or recent errors)
$metrics['health'] = 'OPTIMAL';

// Branch Matrix
$branches = [];
$br_rep = executeQuery("SELECT b.Brnch_Name, SUM(o.Order_TotalAmt) as rev, COUNT(o.Order_ID) as vol, b.Brnch_Status FROM BRANCH b LEFT JOIN `ORDER` o ON b.Brnch_ID = o.Order_Brnch_ID GROUP BY b.Brnch_ID");
while($row = $br_rep->fetch_assoc()){
    $branches[] = [
        'name' => $row['Brnch_Name'],
        'revenue' => (float)($row['rev'] ?? 0),
        'volume' => (int)($row['vol'] ?? 0),
        'status' => $row['Brnch_Status'] == 'Y' ? 'Online' : 'Offline'
    ];
}
$metrics['branches'] = $branches;

echo json_encode($metrics);
