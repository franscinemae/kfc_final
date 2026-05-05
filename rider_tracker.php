<?php
require_once __DIR__ . '/auth.php';
checkRole(['Rider', 'Admin', 'Branch Manager']);

$branch_id = $_SESSION['branch_id'] ?? 1;
$staff_id = $_SESSION['user_id'];

// Handle Pickup
if (isset($_GET['confirm_pickup'])) {
    $order_id = $_GET['confirm_pickup'];
    $now = date('Y-m-d H:i:s');
    // Update Order
    executeQuery("UPDATE `ORDER` SET Order_Status = 'Out for Delivery' WHERE Order_ID = $order_id");
    // Update Delivery
    executeQuery("UPDATE DELIVERY SET Dlvry_PickupTm = '$now', Dlvry_Status = 'In Transit' WHERE Dlvry_Order_ID = $order_id");
    header("Location: rider_tracker.php");
    exit();
}

// Handle Complete
if (isset($_GET['complete_delivery'])) {
    $order_id = $_GET['complete_delivery'];
    $now = date('Y-m-d H:i:s');
    // Update Order
    executeQuery("UPDATE `ORDER` SET Order_Status = 'Delivered' WHERE Order_ID = $order_id");
    // Update Delivery
    executeQuery("UPDATE DELIVERY SET Dlvry_CompleteTm = '$now', Dlvry_Status = 'Completed' WHERE Dlvry_Order_ID = $order_id");
    header("Location: rider_tracker.php");
    exit();
}

// Handle Issue Report
if (isset($_POST['report_issue'])) {
    $order_id = $_POST['order_id'];
    $desc = safeEscape($_POST['issue_desc']);
    executeQuery("UPDATE DELIVERY SET Dlvry_IssueRrpt = 'Y', Dlvry_IssueDesc = '$desc' WHERE Dlvry_Order_ID = $order_id");
    header("Location: rider_tracker.php?reported=1");
    exit();
}

// Orders to pick up (Ready for Pickup) - assigned to this rider explicitly or general branch pool
$pickup_q = executeQuery("
    SELECT o.*, d.Dlvry_ID 
    FROM `ORDER` o 
    JOIN DELIVERY d ON o.Order_ID = d.Dlvry_Order_ID 
    WHERE o.Order_Status = 'Ready for Pickup' AND o.Order_Brnch_ID = $branch_id AND d.Dlvry_Staff_ID = $staff_id
");

// Active deliveries (Out for Delivery)
$active_q = executeQuery("
    SELECT o.*, d.Dlvry_ID, c.Cust_Fname, c.Cust_Phone, a.Addr_Street, a.Addr_Brgy, a.Addr_City
    FROM `ORDER` o 
    JOIN DELIVERY d ON o.Order_ID = d.Dlvry_Order_ID 
    JOIN CUSTOMER c ON o.Order_Cust_ID = c.Cust_ID
    JOIN CUSTOMER_ADDRESS a ON o.Order_Addr_ID = a.Addr_ID
    WHERE o.Order_Status = 'Out for Delivery' AND d.Dlvry_Staff_ID = $staff_id
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC | Rider Tracker</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #E4002B; }
        .kfc-font { font-family: 'Oswald', sans-serif; }
    </style>
</head>
<body class="p-4 md:p-8 flex flex-col items-center">
    <div class="max-w-xl w-full">
        <header class="flex justify-between items-center mb-10 text-white">
            <h1 class="kfc-font text-3xl italic tracking-tighter">RIDER DISPATCH</h1>
            <a href="logout.php" class="bg-white/20 p-2 rounded-lg">🚪</a>
        </header>

        <div class="space-y-12">
            <!-- Pickup Queue -->
            <div>
                <h3 class="kfc-font text-white text-xl mb-4 italic">READY FOR PICKUP</h3>
                <div class="space-y-4">
                    <?php while($order = $pickup_q->fetch_assoc()): ?>
                    <div class="bg-white rounded-3xl p-6 shadow-xl border-l-8 border-gray-400">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="kfc-font text-2xl text-gray-900">#<?php echo $order['Order_Num']; ?></h2>
                            <p class="text-xs font-black text-gray-400 uppercase">Ready</p>
                        </div>
                        <p class="text-xs text-gray-500 mb-6 italic">Pickup from: <?php echo $_SESSION['branch_name'] ?? 'Assigned Branch'; ?></p>
                        <a href="?confirm_pickup=<?php echo $order['Order_ID']; ?>" class="block w-full bg-zinc-900 text-white py-4 rounded-2xl text-xs font-black uppercase text-center tracking-widest hover:bg-black">Confirm Pickup</a>
                    </div>
                    <?php endwhile; ?>
                    <?php if($pickup_q->num_rows == 0): ?>
                        <p class="text-white/40 text-sm font-medium italic">No bucket awaiting pickup.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Active Queue -->
            <div>
                <h3 class="kfc-font text-white text-xl mb-4 italic">ACTIVE DELIVERIES</h3>
                <div class="space-y-6">
                    <?php while($order = $active_q->fetch_assoc()): ?>
                    <div class="bg-white rounded-[2.5rem] p-8 shadow-2xl relative overflow-hidden">
                        <div class="absolute top-0 right-0 bg-green-500 text-white px-4 py-1 text-[10px] font-black uppercase rounded-bl-xl tracking-widest">En Route</div>
                        <div class="mb-8">
                            <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest leading-none">Order Number</span>
                            <h2 class="kfc-font text-3xl text-gray-900 leading-none">#<?php echo $order['Order_Num']; ?></h2>
                        </div>

                        <div class="space-y-6 mb-10">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-gray-50 rounded-2xl flex items-center justify-center text-2xl">👤</div>
                                <div class="flex-1">
                                    <p class="text-[10px] font-black text-gray-400 uppercase">Customer</p>
                                    <p class="text-sm font-bold text-gray-900"><?php echo $order['Cust_Fname']; ?> (<?php echo $order['Cust_Phone']; ?>)</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-gray-50 rounded-2xl flex items-center justify-center text-2xl">🏠</div>
                                <div class="flex-1">
                                    <p class="text-[10px] font-black text-gray-400 uppercase">Delivery To</p>
                                    <p class="text-sm font-bold text-gray-900"><?php echo $order['Addr_Street']; ?>, <?php echo $order['Addr_Brgy']; ?>, <?php echo $order['Addr_City']; ?></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-gray-50 rounded-2xl flex items-center justify-center text-2xl">💰</div>
                                <div class="flex-1">
                                    <p class="text-[10px] font-black text-gray-400 uppercase">Collect Payment</p>
                                    <p class="text-sm font-bold text-gray-900">₱<?php echo number_format($order['Order_TotalAmt'], 2); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4">
                            <a href="?complete_delivery=<?php echo $order['Order_ID']; ?>" onclick="return confirm('Confirm payment collected and delivery complete?')" class="bg-[#E4002B] text-white py-5 rounded-2xl text-xs font-black uppercase tracking-widest text-center shadow-lg shadow-red-200">Mark as Delivered</a>
                            
                            <button onclick="document.getElementById('issue-<?php echo $order['Order_ID']; ?>').classList.toggle('hidden')" class="text-[10px] font-black text-gray-400 uppercase hover:text-white transition-colors">Report problematic delivery</button>
                            
                            <form id="issue-<?php echo $order['Order_ID']; ?>" method="POST" class="hidden mt-4 space-y-3 bg-red-50 p-4 rounded-xl border border-red-100">
                                <input type="hidden" name="report_issue" value="1">
                                <input type="hidden" name="order_id" value="<?php echo $order['Order_ID']; ?>">
                                <textarea name="issue_desc" required placeholder="Describe the issue..." class="w-full text-xs p-3 rounded-lg border border-red-100"></textarea>
                                <button type="submit" class="w-full bg-red-600 text-white py-2 rounded-lg text-[10px] font-black uppercase">Send Issue Report</button>
                            </form>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    <?php if($active_q->num_rows == 0): ?>
                        <div class="text-center py-10 bg-white/5 rounded-[3rem] border border-dashed border-white/10">
                            <p class="text-white/40 text-xs font-bold uppercase tracking-widest">No active deliveries</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
