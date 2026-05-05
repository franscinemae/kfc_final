<?php
require_once __DIR__ . '/auth.php';
checkRole(['Customer']);

$cust_id = $_SESSION['user_id'];
$branches = executeQuery("SELECT * FROM BRANCH WHERE Brnch_Status = 'Y'");
$addresses = executeQuery("SELECT * FROM CUSTOMER_ADDRESS WHERE Addr_Cust_ID = $cust_id");
$menu = executeQuery("SELECT * FROM MENU_ITEM WHERE Item_IsAvail = 'Y'");
$promos = executeQuery("SELECT * FROM PROMOTION WHERE Promo_EndDate >= CURDATE()");

// Handle Order Placement
if (isset($_POST['place_order'])) {
    $branch_id = (int)$_POST['branch_id'];
    $addr_id = (int)$_POST['addr_id'];
    $item_id = (int)$_POST['item_id'];
    $qty = (int)$_POST['qty'];
    $promo_code = safeEscape($_POST['promo_code']);
    $pay_method = safeEscape($_POST['pay_method']);
    
    // Fetch price
    $item_q = executeQuery("SELECT Item_Price FROM MENU_ITEM WHERE Item_ID = $item_id");
    $price = $item_q->fetch_assoc()['Item_Price'];
    $subtotal = $price * $qty;
    $del_fee = 49.00;
    
    // Promo logic
    $disc = 0;
    if ($promo_code) {
        $p_q = executeQuery("SELECT * FROM PROMOTION WHERE Promo_Code = '$promo_code'");
        if ($p = $p_q->fetch_assoc()) {
            if ($subtotal >= $p['Promo_MinAmt']) {
                if ($p['Promo_DiscType'] == 'Percentage') {
                    $disc = $subtotal * ($p['Promo_DiscVal'] / 100);
                } else {
                    $disc = $p['Promo_DiscVal'];
                }
            }
        }
    }
    
    $total = $subtotal + $del_fee - $disc;
    $order_num = "KFC-" . strtoupper(substr(uniqid(), -6));
    
    // Insert Order
    $sql_order = "INSERT INTO `ORDER` (Order_Cust_ID, Order_Brnch_ID, Order_Addr_ID, Order_Num, Order_Subtotal, Order_TotalAmt, Order_PromoCode, Order_DiscAmt) 
                  VALUES ($cust_id, $branch_id, $addr_id, '$order_num', $subtotal, $total, '$promo_code', $disc)";
    executeQuery($sql_order);
    $order_id = $conn->insert_id;
    
    // Insert Order Item
    $sql_item = "INSERT INTO ORDER_ITEM (OItem_Order_ID, OItem_Item_ID, OItem_Qty, OItem_UnitPrice, OItem_Subtotal) 
                 VALUES ($order_id, $item_id, $qty, $price, $subtotal)";
    executeQuery($sql_item);
    
    // Insert Payment
    $sql_pay = "INSERT INTO PAYMENT (Pay_Order_ID, Pay_Method, Pay_Amount, Pay_Status) 
                VALUES ($order_id, '$pay_method', $total, 'Paid')";
    executeQuery($sql_pay);
    
    // Find a rider for this branch (for demo, just pick the first rider)
    $rider_q = executeQuery("SELECT Staff_ID FROM STAFF WHERE Staff_Brnch_ID = $branch_id AND Staff_Role_ID = 4 LIMIT 1");
    $rider_id = $rider_q->fetch_assoc()['Staff_ID'] ?? 0;

    // Insert Delivery Record
    $sql_dlvry = "INSERT INTO DELIVERY (Dlvry_Order_ID, Dlvry_Staff_ID, Dlvry_Status) 
                  VALUES ($order_id, $rider_id, 'Pending')";
    executeQuery($sql_dlvry);
    
    // Insert Log
    executeQuery("INSERT INTO ORDER_STATUS_LOG (Log_Order_ID, Log_Status) VALUES ($order_id, 'Received')");

    header("Location: customer_home.php?tab=track&ordered=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC | Checkout</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        .kfc-font { font-family: 'Oswald', sans-serif; }
        body { font-family: 'Inter', sans-serif; background: #F4F4F4; }
    </style>
</head>
<body class="p-6 md:p-12">
    <div class="max-w-4xl mx-auto">
        <div class="flex items-center justify-between mb-12">
            <a href="customer_home.php" class="text-gray-400 font-black text-xs uppercase tracking-widest hover:text-[#E4002B]">← Back to Menu</a>
            <div class="w-12 h-12 bg-[#E4002B] rounded-full flex items-center justify-center text-white kfc-font italic">KFC</div>
        </div>

        <h1 class="kfc-font text-5xl text-zinc-900 mb-12 italic uppercase tracking-tighter leading-none">Bucket Checkout</h1>

        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-12">
            <div class="md:col-span-2 space-y-10 text-xs font-bold uppercase tracking-widest">
                <!-- Select Item -->
                <section>
                    <h3 class="text-gray-400 mb-4 border-b border-gray-200 pb-2">1. Select Your Meal</h3>
                    <div class="grid grid-cols-1 gap-4">
                        <select name="item_id" required class="w-full bg-white border border-gray-100 rounded-2xl p-6 text-sm font-black shadow-sm outline-none focus:ring-4 focus:ring-[#E4002B]/10">
                            <?php while($i = $menu->fetch_assoc()): ?>
                                <option value="<?php echo $i['Item_ID']; ?>"><?php echo $i['Item_Name']; ?> - ₱<?php echo number_format($i['Item_Price'], 2); ?></option>
                            <?php endwhile; ?>
                        </select>
                        <div class="flex items-center gap-4 mt-2">
                             <span>Quantity:</span>
                             <input type="number" name="qty" value="1" min="1" class="bg-white border border-gray-100 rounded-xl px-4 py-2 w-20">
                        </div>
                    </div>
                </section>

                <!-- Select Branch -->
                <section>
                    <h3 class="text-gray-400 mb-4 border-b border-gray-200 pb-2">2. Choose Processing Branch</h3>
                    <div class="grid grid-cols-1 gap-4">
                        <select name="branch_id" required class="w-full bg-white border border-gray-100 rounded-2xl p-6 text-sm font-black shadow-sm outline-none focus:ring-4 focus:ring-[#E4002B]/10">
                            <?php while($b = $branches->fetch_assoc()): ?>
                                <option value="<?php echo $b['Brnch_ID']; ?>"><?php echo $b['Brnch_Name']; ?> (<?php echo $b['Brnch_City']; ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </section>

                <!-- Select Address -->
                <section>
                    <h3 class="text-gray-400 mb-4 border-b border-gray-200 pb-2">3. Delivery Logistics</h3>
                    <?php if($addresses->num_rows > 0): ?>
                        <div class="grid grid-cols-1 gap-4">
                            <?php while($a = $addresses->fetch_assoc()): ?>
                            <label class="relative cursor-pointer">
                                <input type="radio" name="addr_id" value="<?php echo $a['Addr_ID']; ?>" <?php echo $a['Addr_IsDflt'] == 'Y' ? 'checked' : ''; ?> class="peer sr-only">
                                <div class="bg-white border-2 border-gray-100 p-6 rounded-2xl peer-checked:border-[#E4002B] peer-checked:bg-red-50/30 transition-all">
                                    <p class="text-gray-900 mb-1"><?php echo $a['Addr_Label']; ?></p>
                                    <p class="text-[10px] text-gray-400 font-medium normal-case"><?php echo $a['Addr_Street']; ?>, <?php echo $a['Addr_Brgy']; ?>, <?php echo $a['Addr_City']; ?></p>
                                </div>
                            </label>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="bg-amber-50 p-6 rounded-2xl border border-amber-100 text-amber-600">
                            Please <a href="customer_home.php?tab=profile" class="underline font-black">add an address</a> first.
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Payment -->
                <section>
                    <h3 class="text-gray-400 mb-4 border-b border-gray-200 pb-2">4. Payment Mode</h3>
                    <div class="flex flex-wrap gap-4">
                        <?php foreach(['Cash','GCash','Credit Card'] as $m): ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="pay_method" value="<?php echo $m; ?>" <?php echo $m == 'Cash' ? 'checked' : ''; ?> class="peer sr-only">
                            <span class="px-6 py-3 bg-white border border-gray-100 rounded-xl peer-checked:bg-zinc-900 peer-checked:text-white transition-all inline-block hover:bg-gray-50"><?php echo $m; ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <!-- Summary -->
            <div class="bg-white rounded-[3rem] p-10 h-fit sticky top-12 border border-gray-100 shadow-xl">
                 <h3 class="kfc-font text-2xl mb-8 border-b border-gray-100 pb-4 italic">BILLING SUMMARY</h3>
                 <div class="space-y-4 text-xs font-bold text-gray-400 uppercase tracking-widest">
                     <div class="flex justify-between">
                         <span>Delivery Fee</span>
                         <span class="text-gray-900">₱49.00</span>
                     </div>
                     <div class="py-4 border-y border-gray-50">
                         <label class="block mb-2">Apply Promo Code</label>
                         <input type="text" name="promo_code" placeholder="ENTER CODE" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-gray-900 uppercase">
                     </div>
                     <div class="text-[10px] leading-relaxed mb-8">
                         * Final total includes taxes and 11 herbs & spices fee.
                     </div>
                     <button type="submit" name="place_order" class="w-full bg-[#E4002B] text-white py-5 rounded-2xl kfc-font text-2xl uppercase italic tracking-widest shadow-lg shadow-red-200 hover:scale-105 active:scale-95 transition-all">Send the Bucket</button>
                 </div>
            </div>
        </form>
    </div>
</body>
</html>
