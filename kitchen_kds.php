<?php
require_once __DIR__ . '/auth.php';
checkRole(['Staff', 'Admin', 'Branch Manager']);

$branch_id = $_SESSION['branch_id'];

// Handle Status Updates
if (isset($_GET['prepare'])) {
    $order_id = (int)$_GET['prepare'];
    executeQuery("UPDATE `ORDER` SET Order_Status = 'preparing' WHERE Order_ID = $order_id AND Order_Brnch_ID = $branch_id");
    executeQuery("INSERT INTO ORDER_STATUS_LOG (Log_Order_ID, Log_Status) VALUES ($order_id, 'preparing')");
    header("Location: kitchen_kds.php");
    exit();
}

if (isset($_GET['cooked'])) {
    $order_id = (int)$_GET['cooked'];
    executeQuery("UPDATE `ORDER` SET Order_Status = 'waiting for pick up' WHERE Order_ID = $order_id AND Order_Brnch_ID = $branch_id");
    executeQuery("INSERT INTO ORDER_STATUS_LOG (Log_Order_ID, Log_Status) VALUES ($order_id, 'waiting for pick up')");
    header("Location: kitchen_kds.php");
    exit();
}

$kds_orders = executeQuery("
    SELECT o.*
    FROM `ORDER` o 
    WHERE o.Order_Brnch_ID = $branch_id AND LOWER(o.Order_Status) IN ('received', 'preparing') 
    ORDER BY o.Order_DateTime ASC
");

function formatKitchenItems($order_id) {
    global $conn;
    $items = executeQuery("SELECT oi.*, m.Item_Name FROM ORDER_ITEM oi JOIN MENU_ITEM m ON oi.OItem_Item_ID = m.Item_ID WHERE oi.OItem_Order_ID = $order_id");
    $html = "";
    while($i = $items->fetch_assoc()) {
        $html .= "<div class='mb-6 last:mb-0'>";
        $html .= "<div>";
        $html .= "<span class='kfc-font text-2xl italic uppercase tracking-tighter text-gray-900'>" . $i['OItem_Qty'] . "x " . $i['Item_Name'] . "</span>";
        $html .= "</div>";
        
        $opts = json_decode($i['OItem_Options'], true);
        if($opts) {
             $html .= "<div class='space-y-0.5 mt-1'>";
             if(isset($opts['recipe']) && $opts['recipe'] != 'Standard') {
                 $html .= "<p class='text-[#E4002B] text-[10px] font-black uppercase tracking-widest italic'>Recipe: " . $opts['recipe'] . "</p>";
             }
             if(!empty($opts['sides'])) {
                 $html .= "<p class='text-gray-400 text-[9px] font-bold uppercase tracking-widest leading-none'>Sides: " . implode(', ', $opts['sides']) . "</p>";
             }
             if(!empty($opts['drinks'])) {
                 $html .= "<p class='text-gray-400 text-[9px] font-bold uppercase tracking-widest leading-none'>Drinks: " . implode(', ', $opts['drinks']) . "</p>";
             }
             $html .= "</div>";
        }
        if(!empty($i['OItem_Instructions'])) {
            $html .= "<p class='bg-amber-50 text-amber-600 p-3 rounded-2xl text-[9px] font-black uppercase mt-3 border border-amber-100 italic leading-tight'>Note: " . $i['OItem_Instructions'] . "</p>";
        }
        $html .= "</div>";
    }
    return $html;
}

$pending_count = executeQuery("SELECT COUNT(*) as c FROM `ORDER` WHERE Order_Brnch_ID = $branch_id AND LOWER(Order_Status) = 'received'")->fetch_assoc()['c'] ?? 0;
$prep_count = executeQuery("SELECT COUNT(*) as c FROM `ORDER` WHERE Order_Brnch_ID = $branch_id AND LOWER(Order_Status) = 'preparing'")->fetch_assoc()['c'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC | KDS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F4F4F4; }
        .kfc-font { font-family: 'Oswald', sans-serif; }
    </style>
</head>
<body class="min-h-screen p-8 bg-zinc-50">
    <header class="flex justify-between items-start mb-12 border-b border-gray-100 pb-8">
        <div class="flex items-center gap-8">
            <div class="bg-[#E4002B] p-5 rounded-[2rem] shadow-xl shadow-red-100">
                <span class="text-4xl">🍗</span>
            </div>
            <div>
                <h1 class="kfc-font text-5xl tracking-tighter leading-none italic uppercase">Kitchen Display</h1>
                <div class="flex gap-4 mt-3">
                    <?php if(in_array($_SESSION['role'], ['Admin', 'Branch Manager'])): ?>
                        <a href="manager_dashboard.php" class="text-[10px] font-black uppercase text-gray-400 hover:text-[#E4002B] tracking-widest flex items-center gap-1 transition-all">← Dashboard</a>
                        <span class="text-gray-200">|</span>
                    <?php endif; ?>
                    <a href="dispatch_station.php" class="bg-zinc-900 text-white px-4 py-2 rounded-xl text-[9px] font-black uppercase tracking-widest hover:bg-[#E4002B] transition-all flex items-center gap-2 shadow-lg shadow-zinc-200">
                        <span>Dispatch Station</span>
                        <span class="opacity-50">→</span>
                    </a>
                    <span class="text-gray-200 ml-2">|</span>
                    <div class="flex flex-col ml-2 leading-none">
                        <span class="text-[8px] font-black text-[#E4002B] uppercase tracking-widest italic mb-1"><?php echo $_SESSION['role']; ?></span>
                        <span class="text-[11px] font-extrabold text-gray-900 leading-tight"><?php echo $_SESSION['name']; ?></span>
                        <span class="text-[9px] font-bold text-gray-400 uppercase tracking-tighter mt-1 italic"><?php echo $_SESSION['branch_name'] ?? 'HQ'; ?></span>
                    </div>
                    <span class="text-gray-200 ml-2">|</span>
                    <a href="logout.php" class="bg-white border border-gray-100 text-red-500 px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-red-50 transition-all flex items-center gap-2 shadow-sm">
                        Logout
                    </a>
                </div>
            </div>
        </div>
        <div class="flex gap-4">
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 text-center min-w-[140px]">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1">New Orders</p>
                <p class="text-4xl kfc-font text-gray-900 leading-none italic"><?php echo $pending_count; ?></p>
            </div>
            <div class="bg-[#E4002B] p-6 rounded-3xl shadow-lg shadow-red-100 text-center min-w-[140px]">
                <p class="text-[10px] font-black text-white/60 uppercase tracking-[0.2em] mb-1">Preparing</p>
                <p class="text-4xl kfc-font text-white leading-none italic"><?php echo $prep_count; ?></p>
            </div>
        </div>
    </header>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
        <?php while($order = $kds_orders->fetch_assoc()): 
            $is_prep = ($order['Order_Status'] == 'Preparing');
        ?>
        <div class="bg-white rounded-[3rem] p-10 border border-gray-100 flex flex-col h-full shadow-sm hover:shadow-xl transition-all relative overflow-hidden group <?php echo $is_prep ? 'ring-4 ring-[#E4002B]' : ''; ?>">
            <div class="flex justify-between items-start mb-8 pb-6 border-b border-gray-50">
                <div>
                    <h3 class="kfc-font text-4xl leading-none italic tracking-tight italic">#<?php echo $order['Order_Num']; ?></h3>
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mt-2"><?php echo date('H:i A', strtotime($order['Order_DateTime'])); ?></p>
                </div>
                <div class="<?php echo $is_prep ? 'bg-red-50 text-red-500' : 'bg-gray-100 text-gray-500'; ?> px-4 py-1 rounded-full text-[10px] font-black uppercase tracking-widest">
                    <?php echo $order['Order_Status']; ?>
                </div>
            </div>

            <div class="flex-1 space-y-4 mb-10 overflow-y-auto max-h-[300px]">
                <?php echo formatKitchenItems($order['Order_ID']); ?>
            </div>

            <div class="pt-6 border-t border-gray-50">
                <?php if($order['Order_Status'] == 'Received'): ?>
                <a href="?prepare=<?php echo $order['Order_ID']; ?>" class="w-full bg-zinc-900 text-white py-5 rounded-2xl font-black text-xl italic tracking-tighter text-center hover:bg-[#E4002B] transition-all block uppercase">
                    Confirm & Start
                </a>
                <?php else: ?>
                <a href="?cooked=<?php echo $order['Order_ID']; ?>" class="w-full bg-[#E4002B] text-white py-5 rounded-2xl font-black text-xl italic tracking-tighter text-center hover:bg-black transition-all block uppercase shadow-xl shadow-red-200">
                    Finish Cooking
                </a>
                <?php endif; ?>
            </div>
            
            <div class="absolute -right-4 -bottom-4 opacity-[0.03] group-hover:opacity-[0.08] transition-all pointer-events-none">
                <span class="text-[120px]">🍔</span>
            </div>
        </div>
        <?php endwhile; ?>

        <?php if($kds_orders->num_rows == 0): ?>
            <div class="col-span-full py-60 text-center opacity-30">
                <span class="text-9xl block mb-8">🍗</span>
                <p class="kfc-font text-5xl uppercase italic tracking-tighter">Kitchen Clear. Monitoring Signal...</p>
            </div>
        <?php endif; ?>
    </div>
    <?php $FOOTER_COMPACT = true; include 'footer.php'; ?>
    <script>
        let lastSyncState = "";
        async function syncKDS() {
            try {
                const res = await fetch('api_sync_orders.php');
                const data = await res.json();
                if (data.orders) {
                    const filteredOrders = data.orders.filter(o => ['Received', 'Preparing'].includes(o.Order_Status));
                    const currentState = JSON.stringify(filteredOrders);
                    if (lastSyncState !== "" && currentState !== lastSyncState) {
                        window.location.reload();
                    }
                    lastSyncState = currentState;
                }
            } catch (e) { console.error(e); }
        }
        setInterval(syncKDS, 5000);
    </script>
</body>
</html>
