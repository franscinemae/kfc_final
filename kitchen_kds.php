<?php
require_once __DIR__ . '/auth.php';
checkRole(['Kitchen', 'Admin', 'Branch Manager']);

// Simple simulation of order status updates
if (isset($_GET['bump'])) {
    $order_id = $_GET['bump'];
    executeQuery("UPDATE `ORDER` SET Order_Status = 'Out for Delivery' WHERE Order_ID = $order_id");
    header("Location: kitchen_kds.php");
    exit();
}

$kds_orders = executeQuery("SELECT * FROM `ORDER` WHERE Order_Status IN ('Received', 'Preparing') ORDER BY Order_DateTime ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC | KDS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #000; color: #fff; }
        .kfc-font { font-family: 'Oswald', sans-serif; }
    </style>
</head>
<body class="min-h-screen p-8 bg-zinc-950">
    <header class="flex justify-between items-center mb-12 border-b border-zinc-800 pb-8">
        <div class="flex items-center gap-6">
            <div class="bg-red-600 p-4 rounded-3xl shadow-lg shadow-red-900/20">
                <span class="text-4xl">🔥</span>
            </div>
            <div>
                <h1 class="kfc-font text-5xl tracking-widest leading-none">KITCHEN DISPLAY SYSTEM</h1>
                <p class="text-zinc-500 font-bold uppercase tracking-widest mt-2">BGC Unit-7 Live Ticket Engine</p>
            </div>
        </div>
        <div class="text-right">
            <p class="text-4xl kfc-font text-red-500">8 PENDING</p>
            <p class="text-zinc-500 font-bold uppercase tracking-widest text-[10px]">Current Load: High</p>
        </div>
    </header>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
        <?php while($order = $kds_orders->fetch_assoc()): ?>
        <div class="bg-zinc-900 rounded-[2.5rem] p-8 border-t-8 border-yellow-500 flex flex-col h-full shadow-2xl relative overflow-hidden group">
            <div class="flex justify-between items-start mb-6">
                <div>
                    <h3 class="kfc-font text-3xl leading-none italic tracking-tight">#<?php echo $order['Order_Num']; ?></h3>
                    <p class="text-[10px] font-black text-zinc-500 uppercase tracking-widest mt-1"><?php echo $order['Order_DateTime']; ?></p>
                </div>
                <div class="bg-zinc-800 px-3 py-1 rounded-full text-[10px] font-black text-yellow-500">12:00m</div>
            </div>

            <div class="flex-1 space-y-4 mb-8">
                <!-- In a real app, join with ORDER_ITEM -->
                <div class="flex items-center justify-between group/item">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-zinc-800 rounded-lg flex items-center justify-center font-black text-red-500">2x</div>
                        <span class="font-bold text-zinc-300">Zinger Burger</span>
                    </div>
                </div>
                <div class="flex items-center justify-between group/item">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-zinc-800 rounded-lg flex items-center justify-center font-black text-red-500">1x</div>
                        <span class="font-bold text-zinc-300">6pc Bucket</span>
                    </div>
                </div>
            </div>

            <a href="?bump=<?php echo $order['Order_ID']; ?>" class="w-full bg-yellow-500 text-black py-4 rounded-2xl font-black text-xl tracking-tighter text-center hover:bg-yellow-400 active:scale-95 transition-all shadow-xl shadow-yellow-900/10">
                BUMP TICKET
            </a>
            
            <div class="absolute -right-4 -bottom-4 opacity-10 rotate-12 group-hover:rotate-0 transition-transform">
                <span class="text-8xl">🍔</span>
            </div>
        </div>
        <?php endwhile; ?>

        <?php if($kds_orders->num_rows == 0): ?>
            <div class="col-span-full py-40 text-center opacity-20">
                <span class="text-9xl block mb-6">🍗</span>
                <p class="kfc-font text-4xl">Kitchen Clear. Waiting for Buckets...</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
