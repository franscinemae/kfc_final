<?php
require_once __DIR__ . '/auth.php';

$role = $_SESSION['role'];

switch ($role) {
    case 'Admin':
        header("Location: admin_settings.php");
        break;
    case 'Branch Manager':
        header("Location: manager_dashboard.php");
        break;
    case 'Kitchen':
    case 'Kitchen Staff':
        header("Location: kitchen_kds.php");
        break;
    case 'Rider':
    case 'Branch Rider':
        header("Location: rider_tracker.php");
        break;
    case 'Service Staff':
        header("Location: dispatch_station.php");
        break;
    default:
        header("Location: customer_home.php");
}
exit();
?>
