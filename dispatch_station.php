<?php
require_once __DIR__ . '/auth.php';
checkRole(['Staff', 'Branch Manager', 'Admin']);

$branch_id = $_SESSION['branch_id'];
$branch_name = $_SESSION['branch_name'] ?? 'KFC Branch';

// Handle Order Dispatch
if (isset($_POST['dispatch_order'])) {
    $order_id = (int)$_POST['order_id'];
    $rider_id = (int)$_POST['rider_id'];
    
    // Update Order
    executeQuery("UPDATE `ORDER` SET Order_Status = 'waiting for pick up' WHERE Order_ID = $order_id");
    executeQuery("INSERT INTO ORDER_STATUS_LOG (Log_Order_ID, Log_Status) VALUES ($order_id, 'waiting for pick up')");
    
    // Insert/Update Delivery
    $chk = executeQuery("SELECT * FROM DELIVERY WHERE Dlvry_Order_ID = $order_id");
    if($chk->num_rows > 0) {
        executeQuery("UPDATE DELIVERY SET Dlvry_Staff_ID = $rider_id, Dlvry_Status = 'Waiting for Pickup' WHERE Dlvry_Order_ID = $order_id");
    } else {
        executeQuery("INSERT INTO DELIVERY (Dlvry_Order_ID, Dlvry_Staff_ID, Dlvry_Status) VALUES ($order_id, $rider_id, 'Waiting for Pickup')");
    }
    
    header("Location: dispatch_station.php?dispatched=$order_id");
    exit();
}

// Handle Handover to Rider
if (isset($_POST['handover_rider'])) {
    $order_id = (int)$_POST['order_id'];
    
    // Update Order to Out for Delivery
    executeQuery("UPDATE `ORDER` SET Order_Status = 'out for delivery' WHERE Order_ID = $order_id");
    executeQuery("INSERT INTO ORDER_STATUS_LOG (Log_Order_ID, Log_Status) VALUES ($order_id, 'out for delivery')");
    
    // Update Delivery Status to In Transit
    executeQuery("UPDATE DELIVERY SET Dlvry_Status = 'In Transit' WHERE Dlvry_Order_ID = $order_id");
    
    header("Location: dispatch_station.php?handed_over=$order_id");
    exit();
}

// Fetch orders waiting for pickup
$dispatch_orders = executeQuery("
    SELECT o.*, c.Cust_Fname, a.Addr_Street, a.Addr_Brgy
    FROM `ORDER` o 
    JOIN CUSTOMER c ON o.Order_Cust_ID = c.Cust_ID
    JOIN CUSTOMER_ADDRESS a ON o.Order_Addr_ID = a.Addr_ID
    WHERE o.Order_Brnch_ID = $branch_id AND LOWER(o.Order_Status) IN ('cooked', 'waiting for pick up') AND NOT EXISTS (SELECT 1 FROM DELIVERY d WHERE d.Dlvry_Order_ID = o.Order_ID)
");

// Fetch orders ready for pickup (assigned to rider but not yet handed over)
$pickup_orders = executeQuery("
    SELECT o.*, c.Cust_Fname, a.Addr_Street, a.Addr_Brgy, s.Staff_Fname as Rider_Name
    FROM `ORDER` o 
    JOIN CUSTOMER c ON o.Order_Cust_ID = c.Cust_ID
    JOIN CUSTOMER_ADDRESS a ON o.Order_Addr_ID = a.Addr_ID
    JOIN DELIVERY d ON o.Order_ID = d.Dlvry_Order_ID
    JOIN STAFF s ON d.Dlvry_Staff_ID = s.Staff_ID
    WHERE o.Order_Brnch_ID = $branch_id AND LOWER(o.Order_Status) IN ('ready for pickup', 'waiting for pick up') AND d.Dlvry_Status = 'Waiting for Pickup'
");

// Get available riders
$riders_q = executeQuery("SELECT * FROM STAFF WHERE Staff_Brnch_ID = $branch_id AND Staff_Role_ID = 4");
$riders = [];
while($r = $riders_q->fetch_assoc()) $riders[] = $r;

function formatDispatchItems($order_id) {
    global $firestore;
    $items_docs = $firestore->collection('orders')
        ->document((string)$order_id)
        ->collection('items')
        ->documents();

    $items = [];
    foreach ($items_docs as $doc) {
        if ($doc->exists()) $items[] = $doc->data();
    }

    if (empty($items)) {
        $flat = $firestore->collection('orderItems')
            ->where('orderId', '=', (string)$order_id)
            ->documents();
        foreach ($flat as $doc) {
            if ($doc->exists()) $items[] = $doc->data();
        }
    }

    $html = "";
    foreach ($items as $i) {
        $html .= "<div class='mb-4 last:mb-0'>";
        $html .= "<p class='font-black text-xs text-gray-900 uppercase italic'>"
               . ($i['qty'] ?? 1) . "x " . ($i['name'] ?? $i['Item_Name'] ?? '') . "</p>";
        $opts = is_string($i['options'] ?? '') ? json_decode($i['options'] ?? '{}', true) : ($i['options'] ?? []);
        if ($opts) {
            $html .= "<div class='space-y-0.5'>";
            if (!empty($opts['recipe']) && $opts['recipe'] !== 'Standard')
                $html .= "<p class='text-[#E4002B] text-[10px] font-black uppercase italic'>Recipe: " . $opts['recipe'] . "</p>";
            if (!empty($opts['sides']))
                $html .= "<p class='text-gray-500 text-[9px] font-bold uppercase'>Sides: " . implode(', ', (array)$opts['sides']) . "</p>";
            if (!empty($opts['drinks']))
                $html .= "<p class='text-gray-500 text-[9px] font-bold uppercase'>Drinks: " . implode(', ', (array)$opts['drinks']) . "</p>";
            $html .= "</div>";
        }
        $html .= "</div>";
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC | Dispatch Station</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F4F4F4; }
        .kfc-font { font-family: 'Oswald', sans-serif; }
    </style>
</head>
<body class="min-h-screen">
    <nav class="h-20 bg-white border-b border-gray-100 flex items-center justify-between px-10 shadow-sm">
        <div class="flex items-center gap-6">
            <div class="w-12 h-12 bg-[#E4002B] rounded-2xl flex items-center justify-center text-2xl">⚡</div>
            <div>
                <h1 class="kfc-font text-3xl italic uppercase leading-none tracking-tighter">Dispatch Station</h1>
                <p class="text-[10px] text-gray-400 font-black uppercase tracking-widest mt-1"><?php echo $branch_name; ?> Operations</p>
            </div>
        </div>
        <div class="flex items-center gap-8">
            <div class="flex flex-col text-right leading-none">
                <span class="text-[9px] font-black text-[#E4002B] uppercase tracking-[0.2em] mb-1 italic"><?php echo $_SESSION['role']; ?></span>
                <span class="text-xs font-bold text-gray-900"><?php echo $_SESSION['name']; ?></span>
            </div>
            <span class="text-gray-200">|</span>
            <?php if(in_array($_SESSION['role'], ['Admin', 'Branch Manager'])): ?>
                <a href="manager_dashboard.php" class="text-[10px] font-black uppercase text-gray-400 hover:text-[#E4002B] tracking-widest flex items-center gap-1">← Dashboard</a>
                <span class="text-gray-200">|</span>
            <?php endif; ?>
            <a href="kitchen_kds.php" class="text-[10px] font-black uppercase text-zinc-900 hover:text-[#E4002B] tracking-widest flex items-center gap-1">← Back to Kitchen</a>
            <span class="text-gray-200">|</span>
            <a href="logout.php" class="text-[10px] font-black uppercase text-red-500 hover:underline tracking-widest">Logout</a>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto p-10">
        <div class="flex items-center justify-between mb-16">
            <div>
                <h2 class="kfc-font text-6xl italic uppercase tracking-tighter leading-none">Service Handoff</h2>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mt-2 italic">Prepare cooked buckets for rider pickup and delivery</p>
            </div>
            <div class="flex gap-4">
                <div class="bg-white px-10 py-8 rounded-[2.5rem] shadow-sm border border-gray-100 text-center">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Unassigned</p>
                    <p class="text-5xl kfc-font text-[#E4002B] leading-none italic"><?php echo $dispatch_orders->num_rows; ?></p>
                </div>
                <div class="bg-zinc-900 px-10 py-8 rounded-[2.5rem] shadow-sm text-center">
                    <p class="text-[10px] font-black text-zinc-500 uppercase tracking-widest mb-1">On Deck</p>
                    <p class="text-5xl kfc-font text-white leading-none italic"><?php echo $pickup_orders->num_rows; ?></p>
                </div>
            </div>
        </div>

        <!-- Section 1: Awaiting Rider Assignment -->
        <div class="mb-20">
            <div class="flex items-center gap-4 mb-10">
                 <h3 class="kfc-font text-3xl uppercase italic text-gray-900">1. Awaiting Assignment</h3>
                 <div class="h-px flex-1 bg-gray-200"></div>
            </div>
            <div class="grid grid-cols-1 gap-8">
                <?php while($o = $dispatch_orders->fetch_assoc()): ?>
                <div class="bg-white p-12 rounded-[3.5rem] shadow-xl border border-gray-100 flex flex-col lg:flex-row justify-between items-center gap-12 group overflow-hidden relative">
                    <div class="absolute top-0 left-0 w-2 h-full bg-[#E4002B]"></div>
                    
                    <div class="flex-1 w-full lg:w-auto">
                        <div class="flex items-center gap-4 mb-6">
                            <span class="bg-zinc-900 text-white px-6 py-2 rounded-2xl kfc-font text-3xl italic">#<?php echo $o['Order_Num']; ?></span>
                            <span class="px-4 py-1 bg-green-50 text-green-600 rounded-full text-[10px] font-black uppercase tracking-widest italic tracking-tighter">● Fresh from Kitchen</span>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 italic">Deliver to</p>
                                <h3 class="kfc-font text-4xl text-gray-900 italic leading-none font-bold"><?php echo $o['Cust_Fname']; ?></h3>
                            </div>
                            <p class="text-sm font-bold text-gray-400 uppercase italic flex items-center gap-2">
                                 🏠 <?php echo $o['Addr_Street']; ?>, <?php echo $o['Addr_Brgy']; ?>
                            </p>
                        </div>
                        <div class="mt-6 pt-6 border-t border-gray-50 max-h-40 overflow-y-auto pr-4">
                            <?php echo formatDispatchItems($o['Order_ID']); ?>
                        </div>
                    </div>
                    
                    <form method="POST" class="w-full lg:w-80 bg-gray-50 p-10 rounded-[3rem] border border-gray-100">
                        <input type="hidden" name="dispatch_order" value="1">
                        <input type="hidden" name="order_id" value="<?php echo $o['Order_ID']; ?>">
                        <label class="block text-[10px] font-black text-[#E4002B] uppercase mb-4 tracking-widest ml-3 italic">Assign Fleet Rider</label>
                        <select name="rider_id" required class="w-full bg-white border border-gray-200 rounded-2xl px-6 py-4 font-black text-sm uppercase appearance-none mb-6 outline-none">
                            <option value="">-- Choose Rider --</option>
                            <?php foreach($riders as $r): ?>
                                <option value="<?php echo $r['Staff_ID']; ?>"><?php echo $r['Staff_Fname']; ?> (Moto #<?php echo 100 + $r['Staff_ID']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="w-full bg-[#E4002B] text-white py-5 rounded-2xl kfc-font text-2xl italic uppercase tracking-widest hover:bg-black transition-all shadow-xl shadow-red-100">
                            Deploy Rider 🛵
                        </button>
                    </form>
                </div>
                <?php endwhile; ?>
                
                <?php if($dispatch_orders->num_rows == 0): ?>
                    <div class="py-20 text-center bg-white rounded-[4rem] border border-gray-100 opacity-50">
                        <p class="kfc-font text-2xl uppercase italic text-gray-400">All buckets assigned.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Section 2: Ready for Pickup (Handoff) -->
        <div class="mb-20">
            <div class="flex items-center gap-4 mb-10">
                 <h3 class="kfc-font text-3xl uppercase italic text-zinc-900 underline decoration-[#E4002B] decoration-4 underline-offset-8">2. Ready for Pickup</h3>
                 <div class="h-px flex-1 bg-gray-200"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php while($p = $pickup_orders->fetch_assoc()): ?>
                <div class="bg-zinc-900 p-10 rounded-[3rem] shadow-2xl relative overflow-hidden group">
                    <div class="absolute top-0 left-0 w-full h-1.5 bg-[#E4002B]"></div>
                    <div class="flex justify-between items-start mb-6">
                        <span class="bg-white text-zinc-900 px-4 py-1.5 rounded-xl kfc-font text-xl italic">#<?php echo $p['Order_Num']; ?></span>
                        <div class="text-right">
                             <p class="text-[8px] font-black text-zinc-500 uppercase tracking-widest leading-none mb-1">Rider Assigned</p>
                             <p class="text-xs font-black text-white uppercase italic"><?php echo $p['Rider_Name']; ?></p>
                        </div>
                    </div>
                    
                    <div class="mb-10">
                        <h4 class="kfc-font text-3xl text-white italic leading-none mb-1"><?php echo $p['Cust_Fname']; ?></h4>
                        <p class="text-[10px] font-medium text-zinc-500 uppercase truncate"><?php echo $p['Addr_Street']; ?>, <?php echo $p['Addr_Brgy']; ?></p>
                    </div>

                    <form method="POST">
                        <input type="hidden" name="handover_rider" value="1">
                        <input type="hidden" name="order_id" value="<?php echo $p['Order_ID']; ?>">
                        <button type="submit" class="w-full bg-[#E4002B] text-white py-5 rounded-2xl kfc-font text-xl italic uppercase tracking-widest hover:bg-white hover:text-[#E4002B] transition-all shadow-xl">
                            Handover to Rider
                        </button>
                    </form>
                </div>
                <?php endwhile; ?>

                <?php if($pickup_orders->num_rows == 0): ?>
                    <div class="col-span-full py-20 text-center bg-gray-100 rounded-[4rem] border-2 border-dashed border-gray-200 opacity-40">
                         <p class="kfc-font text-2xl uppercase italic text-gray-400">No riders awaiting pickup.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php $FOOTER_COMPACT = true; include 'footer.php'; ?>
    </main>
    <script>
        async function syncDispatch() {
            try {
                const res = await fetch('api_sync_orders.php');
                const data = await res.json();
                if (data.orders) {
                    // Simple logic to detect if there are changes in 'Cooked' or 'Ready for Pickup' orders
                    // For now, we'll reload if the count of relevant orders differs from the current PHP counts
                    const currentDispatchCount = <?php echo $dispatch_orders->num_rows; ?>;
                    const currentPickupCount = <?php echo $pickup_orders->num_rows; ?>;
                    
                    const dispatchOrders = data.orders.filter(o => {
                        const s = o.Order_Status.toLowerCase();
                        return (s === 'cooked' || s === 'waiting for pick up') && (!o.Dlvry_Status || o.Dlvry_Status === '');
                    }).length;
                    const pickupOrders = data.orders.filter(o => {
                        const s = o.Order_Status.toLowerCase();
                        return (s === 'ready for pickup' || s === 'waiting for pick up') && o.Dlvry_Status === 'Waiting for Pickup';
                    }).length;
                    
                    if (dispatchOrders !== currentDispatchCount || pickupOrders !== currentPickupCount) {
                        window.location.reload();
                    }
                }
            } catch (e) { console.error(e); }
        }
        setInterval(syncDispatch, 5000);
    </script>
</body>
</html>
