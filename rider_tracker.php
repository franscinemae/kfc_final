<?php
require_once __DIR__ . '/auth.php';
checkRole(['Branch Rider', 'Admin', 'Branch Manager']);

$branch_id = $_SESSION['branch_id'] ?? 1;
$staff_id = (int)$_SESSION['user_id'];

// Handle Availability Toggle
if (isset($_GET['toggle_status'])) {
    $new_status = $_GET['toggle_status'] === 'Available' ? 'Available' : 'Offline';
    executeQuery("UPDATE STAFF SET Staff_Status = '$new_status' WHERE Staff_ID = $staff_id");
    header("Location: rider_tracker.php");
    exit();
}

// Handle Pickup
if (isset($_GET['confirm_pickup'])) {
    $order_id = (int)$_GET['confirm_pickup'];
    $now = date('Y-m-d H:i:s');
    // Update Order
    executeQuery("UPDATE `ORDER` SET Order_Status = 'out for delivery' WHERE Order_ID = $order_id");
    // Update Delivery
    executeQuery("UPDATE DELIVERY SET Dlvry_PickupTm = '$now', Dlvry_Status = 'In Transit' WHERE Dlvry_Order_ID = $order_id");
    // Mark Rider as Busy
    executeQuery("UPDATE STAFF SET Staff_Status = 'Busy' WHERE Staff_ID = $staff_id");
    header("Location: rider_tracker.php");
    exit();
}

// Handle Complete
if (isset($_GET['complete_delivery'])) {
    $order_id = (int)$_GET['complete_delivery'];
    $now = date('Y-m-d H:i:s');
    // Update Order
    executeQuery("UPDATE `ORDER` SET Order_Status = 'order complete', Order_Payment_Status = 'Paid' WHERE Order_ID = $order_id");
    // Update Delivery
    executeQuery("UPDATE DELIVERY SET Dlvry_CompleteTm = '$now', Dlvry_Status = 'Completed' WHERE Dlvry_Order_ID = $order_id");
    // Update Payment table record
    executeQuery("UPDATE PAYMENT SET Pay_Status = 'Paid' WHERE Pay_Order_ID = $order_id");
    // Mark Rider as Available again
    executeQuery("UPDATE STAFF SET Staff_Status = 'Available' WHERE Staff_ID = $staff_id");
    header("Location: rider_tracker.php");
    exit();
}

$rider_info = executeQuery("SELECT * FROM STAFF WHERE Staff_ID = $staff_id")->fetch_assoc();
$is_available = $rider_info['Staff_Status'] === 'Available';
$is_busy = $rider_info['Staff_Status'] === 'Busy';

// Handle Issue Report
if (isset($_POST['report_issue'])) {
    $order_id = (int)$_POST['order_id'];
    $desc = safeEscape($_POST['issue_desc']);
    executeQuery("UPDATE DELIVERY SET Dlvry_IssueRrpt = 'Y', Dlvry_IssueDesc = '$desc' WHERE Dlvry_Order_ID = $order_id");
    header("Location: rider_tracker.php?reported=1");
    exit();
}

$pickup_q = executeQuery("
    SELECT o.*, d.Dlvry_ID 
    FROM `ORDER` o 
    JOIN DELIVERY d ON o.Order_ID = d.Dlvry_Order_ID 
    WHERE LOWER(o.Order_Status) IN ('ready for pickup', 'waiting for pick up') AND o.Order_Brnch_ID = $branch_id AND d.Dlvry_Staff_ID = $staff_id AND d.Dlvry_Status = 'Waiting for Pickup'
");

$active_q = executeQuery("
    SELECT o.*, d.Dlvry_ID, c.Cust_Fname, c.Cust_Phone, a.Addr_Street, a.Addr_Brgy, a.Addr_City
    FROM `ORDER` o 
    JOIN DELIVERY d ON o.Order_ID = d.Dlvry_Order_ID 
    JOIN CUSTOMER c ON o.Order_Cust_ID = c.Cust_ID
    JOIN CUSTOMER_ADDRESS a ON o.Order_Addr_ID = a.Addr_ID
    WHERE LOWER(o.Order_Status) = 'out for delivery' AND d.Dlvry_Staff_ID = $staff_id
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC | Moto Dispatch</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F4F4F4; }
        .kfc-font { font-family: 'Oswald', sans-serif; }
    </style>
</head>
<body class="p-6 md:p-12 flex flex-col items-center min-h-screen">
    <div class="max-w-2xl w-full">
        <header class="bg-white rounded-[3rem] p-8 mb-10 shadow-sm border border-gray-100 flex flex-col md:flex-row justify-between items-center gap-6">
            <div class="flex items-center gap-6">
                <div class="w-20 h-20 bg-amber-500 rounded-full flex items-center justify-center text-zinc-900 font-extrabold text-3xl shadow-inner border-4 border-white shrink-0">
                    <?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?>
                </div>
                <div>
                    <p class="text-[9px] font-black text-[#E4002B] uppercase tracking-[0.2em] mb-1 italic"><?php echo $_SESSION['role']; ?></p>
                    <h1 class="font-black text-zinc-900 text-3xl tracking-tighter italic uppercase leading-none"><?php echo $_SESSION['name']; ?></h1>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-2 italic"><?php echo $_SESSION['branch_name'] ?? 'HQ'; ?> Unit</p>
                    <div class="flex gap-4 mt-4">
                         <a href="logout.php" class="text-[10px] font-black uppercase text-gray-400 hover:text-red-500 tracking-widest italic underline">Logout Signal</a>
                    </div>
                </div>
            </div>
            
            <div class="flex flex-col items-center md:items-end">
                <div class="flex items-center gap-4 bg-gray-50 px-6 py-4 rounded-[2rem] border border-gray-100">
                    <div class="text-right">
                        <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest leading-none mb-1">Live Status</p>
                        <p class="text-xs font-black uppercase italic <?php echo $is_busy ? 'text-amber-500' : ($is_available ? 'text-green-500' : 'text-gray-400'); ?>">
                            <?php echo $rider_info['Staff_Status']; ?>
                        </p>
                    </div>
                    <?php if (!$is_busy): ?>
                        <a href="?toggle_status=<?php echo $is_available ? 'Offline' : 'Available'; ?>" 
                           class="w-12 h-6 rounded-full relative transition-all duration-300 <?php echo $is_available ? 'bg-green-500' : 'bg-gray-300'; ?>">
                            <div class="absolute top-1 w-4 h-4 bg-white rounded-full transition-all duration-300 <?php echo $is_available ? 'right-1' : 'left-1'; ?>"></div>
                        </a>
                    <?php else: ?>
                        <div class="w-4 h-4 bg-amber-500 rounded-full animate-ping"></div>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <?php if ($rider_info['Staff_Status'] === 'Offline'): ?>
            <div class="bg-zinc-900 rounded-[3rem] p-16 text-center shadow-2xl relative overflow-hidden">
                <div class="absolute inset-0 opacity-10 bg-[url('pics/buckets.jpg')] bg-cover bg-center grayscale"></div>
                <div class="relative z-10">
                    <span class="text-7xl block mb-6">🌙</span>
                    <h2 class="kfc-font text-4xl text-white uppercase italic mb-4">Transmission Paused</h2>
                    <p class="text-zinc-500 text-xs font-bold uppercase tracking-widest max-w-xs mx-auto leading-relaxed">Toggle status to 'Available' to receive new bucket handoffs from the kitchen.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-12">
            <!-- Pickup Queue -->
            <section>
                <div class="flex items-center gap-4 mb-6">
                    <h3 class="kfc-font text-gray-400 text-2xl uppercase italic">Ready for Handoff</h3>
                    <div class="h-px flex-1 bg-gray-200"></div>
                </div>
                <div class="space-y-4">
                    <?php while($order = $pickup_q->fetch_assoc()): ?>
                    <div class="bg-white rounded-[2.5rem] p-8 shadow-sm border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-6 hover:shadow-md transition-all">
                        <div class="flex items-center gap-6">
                            <div class="w-14 h-14 bg-zinc-900 text-white rounded-2xl flex items-center justify-center text-2xl kfc-font">#</div>
                            <div>
                                <h2 class="kfc-font text-3xl text-gray-900 italic">#<?php echo $order['Order_Num']; ?></h2>
                                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Pickup from <?php echo $_SESSION['branch_name'] ?? 'Counter'; ?></p>
                            </div>
                        </div>
                        <a href="?confirm_pickup=<?php echo $order['Order_ID']; ?>" class="bg-[#E4002B] text-white px-10 py-5 rounded-2xl text-xs font-black uppercase tracking-widest text-center shadow-lg shadow-red-200 hover:scale-[1.02] active:scale-95 transition-all">Pick up Bucket</a>
                    </div>
                    <?php endwhile; ?>
                    <?php if($pickup_q->num_rows == 0): ?>
                        <div class="text-center py-12 bg-white/50 rounded-[2.5rem] border-2 border-dashed border-gray-200">
                             <p class="text-gray-400 text-xs font-black uppercase tracking-widest italic">Awaiting Prep Completion...</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Active Queue -->
            <section>
                <div class="flex items-center gap-4 mb-6">
                    <h3 class="kfc-font text-gray-400 text-2xl uppercase italic tracking-tighter">Deliveries In Transit</h3>
                    <div class="h-px flex-1 bg-gray-200"></div>
                </div>
                <div class="space-y-8">
                    <?php while($order = $active_q->fetch_assoc()): ?>
                    <div class="bg-white rounded-[3rem] p-10 shadow-xl border border-gray-100 relative group overflow-hidden">
                        <div class="absolute top-0 right-0 w-24 h-24 bg-red-50 rounded-full -translate-y-12 translate-x-12"></div>
                        
                        <div class="mb-10 flex justify-between items-start">
                            <div>
                                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 italic">Now Serving Ticket</p>
                                <h2 class="kfc-font text-5xl text-gray-900 italic leading-none">#<?php echo $order['Order_Num']; ?></h2>
                            </div>
                            <div class="px-5 py-2 bg-green-50 text-green-600 rounded-full text-[10px] font-black uppercase tracking-[0.2em] italic">Active Flight</div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-12">
                            <div class="bg-gray-50 p-6 rounded-[2rem] border border-gray-100">
                                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-3">Customer Contact</p>
                                <p class="text-lg font-black text-gray-900 italic"><?php echo $order['Cust_Fname']; ?></p>
                                <p class="text-xs font-bold text-[#E4002B] mt-1"><?php echo $order['Cust_Phone']; ?></p>
                            </div>
                            <div class="bg-gray-50 p-6 rounded-[2rem] border border-gray-100 uppercase">
                                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-3">Drop-off Point</p>
                                <p class="text-xs font-bold text-gray-900 leading-relaxed italic"><?php echo $order['Addr_Street']; ?>, <?php echo $order['Addr_Brgy']; ?>, <?php echo $order['Addr_City']; ?></p>
                            </div>
                        </div>

                        <div class="space-y-6">
                            <div class="flex items-center justify-between p-6 <?php echo $order['Order_Payment_Status'] === 'Paid' ? 'bg-green-600' : 'bg-zinc-900'; ?> rounded-[2rem] text-white">
                                <div>
                                    <p class="text-[9px] font-black <?php echo $order['Order_Payment_Status'] === 'Paid' ? 'text-green-200' : 'text-zinc-500'; ?> uppercase tracking-widest">
                                        <?php echo $order['Order_Payment_Status'] === 'Paid' ? 'PAID ONLINE' : 'Collect Amount'; ?>
                                    </p>
                                    <p class="text-2xl font-black italic">₱<?php echo number_format($order['Order_TotalAmt'], 2); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[9px] font-black <?php echo $order['Order_Payment_Status'] === 'Paid' ? 'text-green-200' : 'text-zinc-500'; ?> uppercase tracking-widest">Method</p>
                                    <p class="text-xs font-black uppercase italic"><?php echo $order['Order_Payment_Method']; ?></p>
                                </div>
                            </div>

                            <a href="?complete_delivery=<?php echo $order['Order_ID']; ?>" <?php echo $order['Order_Payment_Status'] === 'Paid' ? "onclick=\"return confirm('Confirm bucket delivered to customer?')\"" : "onclick=\"return confirm('Confirm payment collected (COD) and bucket delivered?')\""; ?> class="w-full bg-[#E4002B] text-white py-6 rounded-[2.5rem] kfc-font text-2xl uppercase italic tracking-widest text-center shadow-xl shadow-red-200 block hover:scale-[1.01] active:scale-95 transition-all">Complete Delivery 🏁</a>
                            
                            <button onclick="document.getElementById('issue-<?php echo $order['Order_ID']; ?>').classList.toggle('hidden')" class="w-full text-[10px] font-black text-gray-400 uppercase hover:text-red-500 transition-colors tracking-widest italic">Report Delivery Incident</button>
                            
                            <form id="issue-<?php echo $order['Order_ID']; ?>" method="POST" class="hidden mt-4 space-y-4 bg-red-50 p-8 rounded-[2rem] border border-red-100">
                                <input type="hidden" name="report_issue" value="1">
                                <input type="hidden" name="order_id" value="<?php echo $order['Order_ID']; ?>">
                                <div class="relative">
                                    <label class="text-[10px] font-black text-red-400 uppercase mb-2 block ml-2">Describe the situation</label>
                                    <textarea name="issue_desc" required placeholder="E.g. Address not found, Customer unreachable..." class="w-full text-sm p-5 rounded-2xl border border-red-100 focus:ring-2 focus:ring-red-500 outline-none h-32"></textarea>
                                </div>
                                <button type="submit" class="w-full bg-red-600 text-white py-4 rounded-xl text-xs font-black uppercase tracking-widest shadow-lg shadow-red-200">Alert Manager</button>
                            </form>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    <?php if($active_q->num_rows == 0): ?>
                        <div class="text-center py-20 bg-white border border-gray-100 rounded-[3rem] shadow-sm">
                            <span class="text-6xl block mb-4 grayscale opacity-20">🏍️</span>
                            <p class="text-gray-300 text-xs font-black uppercase tracking-[0.3em] italic">Dispatch Standby</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
        </div>
    </div>

    <div class="w-full">
        <?php $FOOTER_COMPACT = true; include __DIR__ . '/footer.php'; ?>
    </div>

    <script>
        let lastRiderSync = "";
        async function syncRider() {
            try {
                const res = await fetch('api_sync_orders.php');
                const data = await res.json();
                
                if (data.orders) {
                    const currentState = JSON.stringify(data.orders);
                    if (lastRiderSync !== "" && currentState !== lastRiderSync) {
                        window.location.reload();
                    }
                    lastRiderSync = currentState;
                }
            } catch (e) { console.error(e); }
        }
        setInterval(syncRider, 5000);
    </script>
</body>
</html>
