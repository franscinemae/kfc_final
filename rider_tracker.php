<?php
require_once __DIR__ . '/auth.php';
checkRole(['Rider', 'Admin', 'Branch Manager']);

$branch_id = $_SESSION['branch_id'] ?? 1;

// Handle Status Updates
if (isset($_GET['update_status']) && isset($_GET['order_id'])) {
    $new_status = $_GET['update_status'];
    $order_id = $_GET['order_id'];
    // In a real app, check if order belongs to Rider's branch
    $stmt = $conn->prepare("UPDATE `ORDER` SET Order_Status = ? WHERE Order_ID = ? AND Order_Brnch_ID = ?");
    $stmt->bind_param("sii", $new_status, $order_id, $branch_id);
    $stmt->execute();
    header("Location: rider_tracker.php");
    exit();
}

// Orders to pick up (Ready for Pickup)
$pickup_q = executeQuery("SELECT * FROM `ORDER` WHERE Order_Status = 'Ready for Pickup' AND Order_Brnch_ID = $branch_id");

// Active deliveries (Out for Delivery)
$active_q = executeQuery("SELECT * FROM `ORDER` WHERE Order_Status = 'Out for Delivery' AND Order_Brnch_ID = $branch_id");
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
                        <p class="text-xs text-gray-500 mb-6"><?php echo $order['Order_Instruction'] ?: 'Infinity Tower, BGC'; ?></p>
                        <a href="?update_status=Out for Delivery&order_id=<?php echo $order['Order_ID']; ?>" class="block w-full bg-zinc-900 text-white py-4 rounded-2xl text-xs font-black uppercase text-center tracking-widest hover:bg-black">Start Delivery</a>
                    </div>
                    <?php endwhile; ?>
                    <?php if($pickup_q->num_rows == 0): ?>
                        <p class="text-white/40 text-sm font-medium italic">No orders ready for pickup.</p>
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
                                <div class="w-12 h-12 bg-gray-50 rounded-2xl flex items-center justify-center text-2xl">🏠</div>
                                <div class="flex-1">
                                    <p class="text-[10px] font-black text-gray-400 uppercase">Delivery To</p>
                                    <p class="text-sm font-bold text-gray-900"><?php echo $order['Order_Instruction'] ?: 'Infinity Tower, BGC'; ?></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-gray-50 rounded-2xl flex items-center justify-center text-2xl">💰</div>
                                <div class="flex-1">
                                    <p class="text-[10px] font-black text-gray-400 uppercase">Collect Cash</p>
                                    <p class="text-sm font-bold text-gray-900">₱<?php echo number_format($order['Order_TotalAmt'], 2); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <button onclick="alert('Opening Waze...')" class="bg-blue-50 text-blue-600 py-5 rounded-2xl text-[10px] font-black uppercase tracking-widest border border-blue-100 italic">Navigate</button>
                            <a href="?update_status=Delivered&order_id=<?php echo $order['Order_ID']; ?>" onclick="return confirm('Confirm COD Payment Collected: ₱<?php echo number_format($order['Order_TotalAmt'], 2); ?>?')" class="bg-[#E4002B] text-white py-5 rounded-2xl text-[10px] font-black uppercase tracking-widest text-center shadow-lg shadow-red-200">Confirm Payment</a>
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
