<?php
require_once __DIR__ . '/auth.php';
checkRole(['Customer']);

// Fetch customer details for points
$cust_id = $_SESSION['user_id'];
$cust_q = executeQuery("SELECT Cust_LoyaltyPoints FROM CUSTOMER WHERE Cust_ID = $cust_id");
$points = $cust_q->fetch_assoc()['Cust_LoyaltyPoints'] ?? 0;

// Fetch items
$items_result = executeQuery("SELECT * FROM MENU_ITEM WHERE Item_IsAvail = 'Y'");

// Fetch active orders for tracking
$active_orders = executeQuery("SELECT o.*, b.Brnch_Name FROM `ORDER` o JOIN BRANCH b ON o.Order_Brnch_ID = b.Brnch_ID WHERE o.Order_Cust_ID = $cust_id AND o.Order_Status NOT IN ('Delivered', 'Cancelled') ORDER BY o.Order_DateTime DESC");

$tab = $_GET['tab'] ?? 'menu';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC | <?php echo $tab == 'menu' ? 'Menu' : 'Track'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F4F4F4; }
        .kfc-font { font-family: 'Oswald', sans-serif; }
    </style>
</head>
<body>
    <div class="flex min-h-screen">
        <!-- Sidebar Navigation -->
        <aside class="w-64 bg-white border-r border-gray-200 flex flex-col h-screen sticky top-0">
            <div class="p-6 bg-[#E4002B] flex items-center justify-center space-x-2">
                <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center text-red-600 font-bold text-xl">
                   <img src="https://upload.wikimedia.org/wikipedia/en/thumb/b/bf/KFC_logo.svg/1200px-KFC_logo.svg.png" class="w-8">
                </div>
                <span class="text-white kfc-font text-2xl tracking-tighter">PH DELIVERY</span>
            </div>
            
            <nav class="flex-1 mt-6">
                <div class="px-4 py-2 text-xs font-bold text-gray-400 uppercase tracking-widest">Main Menu</div>
                <a href="?tab=menu" class="flex items-center px-6 py-4 <?php echo $tab == 'menu' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>"><span class="mr-3">🍗</span> Bucket Menu</a>
                <a href="?tab=track" class="flex items-center px-6 py-4 <?php echo $tab == 'track' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>"><span class="mr-3">📍</span> Tracking</a>
                <a href="#" class="flex items-center px-6 py-4 text-gray-600 hover:bg-gray-50"><span class="mr-3">⭐</span> Rewards</a>
            </nav>
            <div class="p-6 border-t border-gray-100 flex items-center gap-3">
                <div class="w-10 h-10 bg-yellow-400 rounded-full flex items-center justify-center font-black text-xs"><?php echo strtoupper($_SESSION['name'][0]); ?></div>
                <div class="flex-1">
                    <p class="text-xs font-bold text-gray-900"><?php echo $_SESSION['name']; ?></p>
                    <a href="logout.php" class="text-[10px] text-red-500 font-bold uppercase hover:underline">Logout</a>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 p-8">
            <?php if($tab == 'menu'): ?>
                <header class="flex justify-between items-center mb-10">
                    <h1 class="kfc-font text-4xl text-gray-900 italic">Finger Lickin' Good™ Deals</h1>
                    <div class="flex items-center gap-4">
                        <div class="bg-white p-3 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-3">
                            <span class="text-amber-500 text-xl">⭐</span>
                            <div class="leading-none">
                                <p class="text-[10px] font-black text-gray-400 uppercase">Points</p>
                                <p class="font-black text-gray-900"><?php echo number_format($points); ?></p>
                            </div>
                        </div>
                    </div>
                </header>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                    <?php while($item = $items_result->fetch_assoc()): ?>
                    <div class="bg-white rounded-[2rem] overflow-hidden border border-gray-100 shadow-sm hover:shadow-xl transition-all group flex flex-col">
                        <div class="aspect-square bg-gray-50 p-6 flex items-center justify-center">
                            <span class="text-6xl group-hover:scale-110 transition-transform"><?php echo $item['Item_Image'] ?: '🍗'; ?></span>
                        </div>
                        <div class="p-8 flex-1 flex flex-col">
                            <h3 class="kfc-font text-2xl text-gray-900 leading-tight mb-2"><?php echo $item['Item_Name']; ?></h3>
                            <p class="text-gray-400 text-xs font-medium mb-6 flex-1"><?php echo $item['Item_Desc']; ?></p>
                            <div class="flex items-center justify-between">
                                <span class="text-2xl font-black text-[#E4002B]">₱<?php echo number_format($item['Item_Price'], 2); ?></span>
                                <button class="bg-[#E4002B] text-white p-3 rounded-2xl shadow-lg shadow-red-100 hover:bg-[#c30025] transition-all">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>

            <?php elseif($tab == 'track'): ?>
                 <header class="mb-10">
                    <h1 class="kfc-font text-4xl text-gray-900 italic">TRACK MY CHICKEN</h1>
                 </header>
                 <div class="space-y-6">
                    <?php while($order = $active_orders->fetch_assoc()): ?>
                    <div class="bg-white p-10 rounded-[3rem] shadow-xl border border-gray-100 flex flex-col md:flex-row gap-10">
                        <div class="flex-1">
                            <div class="flex items-center gap-4 mb-4">
                                <span class="text-xs font-black text-[#E4002B] uppercase tracking-widest border border-red-50 border-double p-2 bg-red-50 rounded-lg">#<?php echo $order['Order_Num']; ?></span>
                                <span class="text-xs font-black text-gray-400 uppercase tracking-widest"><?php echo $order['Brnch_Name']; ?></span>
                            </div>
                            <h2 class="kfc-font text-5xl text-gray-900 mb-8 italic uppercase"><?php echo $order['Order_Status']; ?></h2>
                            
                            <!-- Tracking Bar -->
                            <div class="flex items-center gap-2 mb-8">
                                <div class="flex-1 h-3 bg-red-500 rounded-full"></div>
                                <div class="flex-1 h-3 <?php echo in_array($order['Order_Status'], ['Preparing', 'Ready for Pickup', 'Out for Delivery']) ? 'bg-red-500' : 'bg-gray-100'; ?> rounded-full"></div>
                                <div class="flex-1 h-3 <?php echo in_array($order['Order_Status'], ['Ready for Pickup', 'Out for Delivery']) ? 'bg-red-500' : 'bg-gray-100'; ?> rounded-full"></div>
                                <div class="flex-1 h-3 <?php echo $order['Order_Status'] == 'Out for Delivery' ? 'bg-red-500' : 'bg-gray-100'; ?> rounded-full"></div>
                            </div>

                            <p class="text-sm font-bold text-gray-400 uppercase tracking-widest italic"><?php 
                                if($order['Order_Status'] == 'Received') echo "Chef is checking the kitchen...";
                                if($order['Order_Status'] == 'Preparing') echo "Your chicken is in the fryer!";
                                if($order['Order_Status'] == 'Ready for Pickup') echo "Packed and waiting for the rider.";
                                if($order['Order_Status'] == 'Out for Delivery') echo "The rider is on the way!";
                            ?></p>
                        </div>
                        <div class="w-full md:w-64 bg-gray-50 rounded-[2rem] p-8 flex flex-col items-center justify-center text-center">
                            <span class="text-5xl mb-4"><?php 
                                if($order['Order_Status'] == 'Out for Delivery') echo "🚲"; 
                                else echo "🍗";
                            ?></span>
                            <p class="font-black text-gray-900">₱<?php echo number_format($order['Order_TotalAmt'], 2); ?></p>
                            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">Total Amount</p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    <?php if($active_orders->num_rows == 0): ?>
                        <div class="p-20 text-center bg-white rounded-[3rem] border border-dashed border-gray-200">
                             <p class="kfc-font text-2xl text-gray-400">NO ACTIVE ORDERS</p>
                             <a href="?tab=menu" class="text-[#E4002B] font-bold text-sm underline mt-2 inline-block">Order Now</a>
                        </div>
                    <?php endif; ?>
                 </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
