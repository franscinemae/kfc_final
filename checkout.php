<?php
require_once __DIR__ . '/auth.php';

if (!function_exists('resolveItemImage')) {
    function resolveItemImage($img_val, $item_name_raw = '') {
        $item_name_up = strtoupper(trim((string)$item_name_raw));
        $map = [
            '6-PC BUCKET' => 'pics/6pcs bucket.jpg',
            '8-PC BUCKET' => 'pics/8pcs bucket.jpg',
            '10-PC BUCKET' => 'pics/10pcs.jpg',
            '1-PC CHICKEN COMBO' => 'pics/1pc chicken.jpg',
            '2-PC CHICKEN COMBO' => 'pics/2pcs chicken.jpg',
            'ZINGER BURGER' => 'pics/zinger burger.jpg',
            'FAMOUS BOWL' => 'pics/FAMBOWL.jpg',
            'LARGE FRIES' => 'pics/CF-LARGE.jpg',
            'CHICKEN STEAK MEAL'=> 'pics/steak meal.jpg',
            'TWISTER' => 'pics/twister.jpg',
            'ICED TEA' => 'pics/ice tea.jpg',
            'REAL MANGO FIZZ' => 'pics/fizz.jpg',
            'FULLY LOADED BOX' => 'pics/fully.jpg',
            'FULLY LOADED MEAL' => 'pics/fully.jpg',
            'CHOCOLATE SUNDAE' => 'pics/SUNDAECHOC.jpg',
            'BROWNIE' => 'pics/brownie.jpg',
            'EGG TART' => 'pics/egg tart.jpeg'
        ];
        if (!empty($img_val)) {
            $img_val = (string)$img_val;
            if (strpos($img_val, 'http') === 0 || strpos($img_val, 'pics/') === 0 || strpos($img_val, 'uploads/') === 0) {
                return $img_val;
            }
            if (strpos($img_val, '/pics/') === 0 || strpos($img_val, '/uploads/') === 0) {
                return ltrim($img_val, '/');
            }
            if (file_exists(__DIR__ . '/pics/' . $img_val)) {
                return 'pics/' . $img_val;
            }
            if (file_exists(__DIR__ . '/uploads/' . $img_val)) {
                return 'uploads/' . $img_val;
            }
            if (file_exists(__DIR__ . '/' . $img_val)) {
                return $img_val;
            }
            return $img_val;
        }
        if (!empty($item_name_up)) {
            if (isset($map[$item_name_up])) {
                return $map[$item_name_up];
            }
            foreach ($map as $key => $path) {
                if (strpos($item_name_up, $key) !== false || strpos($key, $item_name_up) !== false) {
                    return $path;
                }
            }
        }
        return 'colonel.png';
    }
}

checkRole(['Customer']);

$cust_id = $_SESSION['user_id'];
$branch_id = $_SESSION['selected_branch_id'] ?? null;

// Redirect if no cart or no branch
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: customer_home.php?tab=menu&error=cart_empty");
    exit();
}

if (!$branch_id) {
    header("Location: customer_home.php?tab=menu&error=no_branch");
    exit();
}

$addresses = executeQuery("SELECT * FROM CUSTOMER_ADDRESS WHERE Addr_Cust_ID = $cust_id");
$promos = executeQuery("SELECT * FROM PROMOTION WHERE Promo_EndDate >= CURDATE()");

// Fetch Branch Weather Status
$br_status_q = executeQuery("SELECT Brnch_Weather_Void FROM BRANCH WHERE Brnch_ID = $branch_id");
$br_status = $br_status_q->fetch_assoc();
$is_weather_void = $br_status['Brnch_Weather_Void'] ?? 0;

// Handle Cart Management (Quantity & Delete)
if (isset($_GET['update_qty'])) {
    $item_key = $_GET['item_key'];
    $action = $_GET['action'];
    if (isset($_SESSION['cart'][$item_key])) {
        if ($action == 'add') {
            $_SESSION['cart'][$item_key]['qty']++;
        } elseif ($action == 'minus') {
            $_SESSION['cart'][$item_key]['qty']--;
            if ($_SESSION['cart'][$item_key]['qty'] <= 0) {
                unset($_SESSION['cart'][$item_key]);
            }
        }
    }
    header("Location: checkout.php");
    exit();
}

if (isset($_GET['remove_item'])) {
    $item_key = $_GET['item_key'];
    unset($_SESSION['cart'][$item_key]);
    header("Location: checkout.php");
    exit();
}

// Calculate Subtotal from Cart
$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += $item['price'] * $item['qty'];
}
$del_fee = 49.00;

// Handle Order Placement
if (isset($_POST['place_order'])) {
    $addr_id = (int)$_POST['addr_id'];
    $promo_code = safeEscape($_POST['promo_code']);
    $pay_method = safeEscape($_POST['pay_method']);
    
    // Simulate successful online payment if not COD
    $payment_status = ($pay_method === 'Cash') ? 'Unpaid' : 'Paid';
    $is_extr_wthr = $is_weather_void ? 'Y' : 'N';
    
    // Final check for branch (safety)
    if (!$branch_id) {
        $error = "Please select a branch first.";
    } else {
        try {
            // Verify address belongs to customer
            $addr_verify = executeQuery("SELECT Addr_ID FROM CUSTOMER_ADDRESS WHERE Addr_ID = $addr_id AND Addr_Cust_ID = $cust_id");
            if (!$addr_verify || $addr_verify->num_rows == 0) {
                throw new Exception("Please select a valid delivery address.");
            }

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
            $sql_order = "INSERT INTO `ORDER` (Order_Cust_ID, Order_Brnch_ID, Order_Addr_ID, Order_Num, Order_Subtotal, Order_TotalAmt, Order_PromoCode, Order_DiscAmt, Order_IsExtrWthr, Order_Payment_Method, Order_Payment_Status) 
                          VALUES ($cust_id, $branch_id, $addr_id, '$order_num', $subtotal, $total, '$promo_code', $disc, '$is_extr_wthr', '$pay_method', '$payment_status')";
            executeQuery($sql_order);
            $order_id = getLastInsertId();
            
            // Insert All Order Items from Cart with Options
            foreach ($_SESSION['cart'] as $ckey => $item) {
                $item_id = (int)$item['item_id'];
                $qty = (int)$item['qty'];
                $price = (float)$item['price'];
                $item_sub = $price * $qty;
                
                // Serialize options and instructions
                $opts = safeEscape(json_encode($item['options'] ?? []));
                $instr = safeEscape($item['options']['instructions'] ?? '');
                
                $sql_item = "INSERT INTO ORDER_ITEM (OItem_Order_ID, OItem_Item_ID, OItem_Qty, OItem_UnitPrice, OItem_Subtotal, OItem_Options, OItem_Instructions) 
                             VALUES ($order_id, $item_id, $qty, $price, $item_sub, '$opts', '$instr')";
                executeQuery($sql_item);
            }
            
            // Insert Payment
            $sql_pay = "INSERT INTO PAYMENT (Pay_Order_ID, Pay_Method, Pay_Amount, Pay_Status) 
                        VALUES ($order_id, '$pay_method', $total, '$payment_status')";
            executeQuery($sql_pay);
            
            // Insert Log
            executeQuery("INSERT INTO ORDER_STATUS_LOG (Log_Order_ID, Log_Status) VALUES ($order_id, 'Received')");
            
            // Explicitly set Order_Status in ORDER table if not already defaulted (safety)
            executeQuery("UPDATE `ORDER` SET Order_Status = 'Received' WHERE Order_ID = $order_id");
    
            // Clear Cart
            unset($_SESSION['cart']);
    
            header("Location: customer_home.php?tab=track&ordered=1");
            exit();
        } catch (Exception $e) {
            $error = "Transaction failed: " . $e->getMessage();
        }
    }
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
    <div class="max-w-6xl mx-auto">
        <div class="flex items-center justify-between mb-12">
            <a href="customer_home.php" class="text-gray-400 font-black text-xs uppercase tracking-widest hover:text-[#E4002B]">← Back to Menu</a>
            <div class="w-12 h-12 bg-[#E4002B] rounded-full flex items-center justify-center text-white kfc-font italic text-xl">KFC</div>
        </div>

        <h1 class="kfc-font text-5xl text-zinc-900 mb-12 italic uppercase tracking-tighter leading-none">Bucket Checkout</h1>
        
        <?php if(isset($error)): ?>
            <div class="bg-red-50 text-red-600 p-8 rounded-[2rem] border border-red-100 mb-12 font-black uppercase tracking-widest text-xs flex items-center gap-4">
                <span class="w-2 h-2 bg-red-600 rounded-full animate-pulse"></span>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-12">
            <div class="lg:col-span-2 space-y-10 text-xs font-bold uppercase tracking-widest">
                <!-- Cart Items -->
                <section>
                    <h3 class="text-gray-400 mb-6 border-b border-gray-200 pb-2">1. Your Selection</h3>
                    <div class="space-y-4">
                        <?php foreach($_SESSION['cart'] as $key => $item): ?>
                        <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-gray-50">
                            <div class="flex items-center justify-between mb-6">
                                <div class="flex items-center gap-6">
                                    <div class="w-20 h-20 bg-zinc-50 rounded-2xl overflow-hidden">
                                        <?php 
                                        $item_name_up = strtoupper($item['name']);
                                        $item_img_val = $item['image'];

                                        if (true) { $item_img = resolveItemImage($item_img_val, $item['name']); } elseif (false && (strpos($item_img_val, 'http') === 0 || strpos($item_img_val, 'pics/') === 0 || strpos($item_img_val, 'uploads/') === 0)) {
                                            $item_img = $item_img_val;
                                        } elseif (isset($GLOBALS['ITEM_PICS_MAP'][$item_name_up])) {
                                            $item_img = $GLOBALS['ITEM_PICS_MAP'][$item_name_up];
                                        } else {
                                            $lower_name = strtolower($item['name']);
                                            if (strpos($lower_name, 'chicken') !== false) $item_img = $GLOBALS['PAGE_ASSETS']['item_chicken'];
                                            elseif (strpos($lower_name, 'burger') !== false || strpos($lower_name, 'zinger') !== false) $item_img = $GLOBALS['PAGE_ASSETS']['item_zinger'];
                                            elseif (strpos($lower_name, 'bucket') !== false) $item_img = $GLOBALS['PAGE_ASSETS']['item_chicken'];
                                            else $item_img = $GLOBALS['PAGE_ASSETS']['fallback_img']; 
                                        }
                                        ?>
                                        <img src="<?php echo $item_img; ?>" class="w-full h-full object-cover">
                                    </div>
                                    <div>
                                        <h4 class="text-gray-900 text-lg font-black italic uppercase leading-none mb-2"><?php echo $item['name']; ?></h4>
                                        <div class="space-y-1">
                                            <?php if($item['options']['recipe'] != 'Standard'): ?>
                                                <p class="text-[9px] font-bold text-[#E4002B] uppercase tracking-widest italic leading-none">Recipe: <?php echo $item['options']['recipe']; ?></p>
                                            <?php endif; ?>
                                            
                                            <?php if(!empty($item['options']['sides'])): ?>
                                                <p class="text-[8px] text-gray-400 font-bold uppercase tracking-widest leading-none">Sides: <?php echo implode(', ', $item['options']['sides']); ?></p>
                                            <?php endif; ?>

                                            <?php if(!empty($item['options']['drinks'])): ?>
                                                <p class="text-[8px] text-gray-400 font-bold uppercase tracking-widest leading-none">Drinks: <?php echo implode(', ', $item['options']['drinks']); ?></p>
                                            <?php endif; ?>

                                            <?php if(!empty($item['options']['instructions'])): ?>
                                                <p class="text-[8px] text-amber-600 font-bold uppercase tracking-widest leading-none italic">Note: <?php echo $item['options']['instructions']; ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-xl font-black text-gray-900 leading-none mb-1">₱<?php echo number_format($item['price'] * $item['qty'], 2); ?></p>
                                    <p class="text-[10px] text-gray-400 font-bold">₱<?php echo number_format($item['price'], 2); ?> each</p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-6 border-t border-gray-100">
                                <div class="flex items-center bg-zinc-100 rounded-xl p-1 gap-4">
                                     <a href="?update_qty=1&item_key=<?php echo $key; ?>&action=minus" class="w-8 h-8 flex items-center justify-center bg-white rounded-lg shadow-sm hover:scale-105 active:scale-95 transition-all text-gray-400">−</a>
                                     <span class="text-sm font-black w-4 text-center"><?php echo $item['qty']; ?></span>
                                     <a href="?update_qty=1&item_key=<?php echo $key; ?>&action=add" class="w-8 h-8 flex items-center justify-center bg-white rounded-lg shadow-sm hover:scale-105 active:scale-95 transition-all text-[#E4002B]">+</a>
                                </div>
                                
                                <a href="?remove_item=1&item_key=<?php echo $key; ?>" onclick="return confirm('Remove this from your bucket?')" class="text-[9px] font-black text-gray-400 hover:text-red-500 uppercase tracking-widest transition-all">Remove Item</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <div class="flex justify-end p-4">
                             <a href="customer_home.php?clear_cart=1" onclick="return confirm('Empty your entire cart?')" class="text-red-500 hover:underline text-[10px] font-bold uppercase tracking-widest">Clear Entire Bucket</a>
                        </div>
                    </div>
                </section>

                <!-- Processing Branch (Read Only) -->
                <section>
                    <h3 class="text-gray-400 mb-4 border-b border-gray-200 pb-2">2. Processing Branch</h3>
                    <div class="bg-white p-6 rounded-2xl border-2 border-[#E4002B] bg-red-50/10 flex justify-between items-center">
                        <div>
                            <p class="text-gray-900 text-sm font-black mb-1"><?php echo $_SESSION['selected_branch_name']; ?></p>
                            <p class="text-[10px] text-gray-400 normal-case font-medium">This store will prepare your bucket</p>
                        </div>
                        <?php if($is_weather_void): ?>
                            <div class="bg-amber-100 text-amber-700 px-3 py-1 rounded-lg flex items-center gap-2">
                                <span class="text-xs">⛈️</span>
                                <span class="text-[9px] font-black uppercase tracking-widest">30-Min Guarantee Voided (Weather)</span>
                            </div>
                        <?php else: ?>
                            <div class="bg-green-100 text-green-700 px-3 py-1 rounded-lg flex items-center gap-2">
                                <span class="text-xs">⚡</span>
                                <span class="text-[9px] font-black uppercase tracking-widest">30-Min Guarantee Active</span>
                            </div>
                        <?php endif; ?>
                        <a href="customer_home.php?select=1" class="text-[#E4002B] hover:underline">Change</a>
                    </div>
                </section>

                <!-- Select Address -->
                <section>
                    <h3 class="text-gray-400 mb-4 border-b border-gray-200 pb-2">3. Delivery Logistics</h3>
                    <?php if($addresses->num_rows > 0): ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php while($a = $addresses->fetch_assoc()): ?>
                            <label class="relative cursor-pointer">
                                <input type="radio" name="addr_id" value="<?php echo $a['Addr_ID']; ?>" <?php echo $a['Addr_IsDflt'] == 'Y' ? 'checked' : ''; ?> required class="peer sr-only">
                                <div class="bg-white border-2 border-gray-100 p-6 rounded-3xl peer-checked:border-[#E4002B] peer-checked:bg-red-50/30 transition-all h-full">
                                    <div class="flex justify-between items-start mb-2">
                                        <p class="text-gray-900 font-black"><?php echo $a['Addr_Label']; ?></p>
                                        <span class="w-4 h-4 rounded-full border-2 border-gray-200 peer-checked:bg-[#E4002B] peer-checked:border-[#E4002B]"></span>
                                    </div>
                                    <p class="text-[10px] text-gray-400 font-medium normal-case leading-relaxed"><?php echo $a['Addr_Street']; ?>, <?php echo $a['Addr_Brgy']; ?>, <?php echo $a['Addr_City']; ?></p>
                                </div>
                            </label>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="bg-amber-50 p-8 rounded-3xl border border-dashed border-amber-200 text-amber-600 text-center">
                            No addresses found. <a href="customer_home.php?tab=profile" class="underline font-black">Add one now</a> or we can't fly.
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Payment -->
                <section>
                    <h3 class="text-gray-400 mb-4 border-b border-gray-200 pb-2">4. Payment Mode</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <?php foreach(['Cash','GCash','Credit Card', 'Debit Card'] as $m): ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="pay_method" value="<?php echo $m; ?>" <?php echo $m == 'Cash' ? 'checked' : ''; ?> class="peer sr-only">
                            <div class="px-6 py-4 bg-white border border-gray-100 rounded-2xl peer-checked:bg-zinc-900 peer-checked:text-white transition-all text-center hover:bg-gray-50 flex items-center justify-center gap-3">
                                <span class="text-xs"><?php echo $m == 'Cash' ? '💵' : ($m == 'GCash' ? '📱' : '💳'); ?></span>
                                <span class="text-[10px] font-black uppercase tracking-tight"><?php echo $m; ?></span>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="mt-4 text-[9px] text-gray-400 font-bold uppercase tracking-widest italic text-center">Note: GCash and Cards are processed immediately. COD requires cash upon arrival.</p>
                </section>
            </div>

            <!-- Summary -->
            <div class="bg-white rounded-[3rem] p-10 h-fit lg:sticky lg:top-12 border border-gray-100 shadow-2xl relative overflow-hidden">
                 <div class="absolute top-0 right-0 w-24 h-24 bg-red-50 rounded-full -translate-y-12 translate-x-12"></div>
                 <h3 class="kfc-font text-3xl mb-8 border-b border-gray-100 pb-4 italic">PRICE CHECK</h3>
                 <div class="space-y-4 text-xs font-bold text-gray-400 uppercase tracking-widest">
                     <div class="flex justify-between text-gray-900">
                         <span>Subtotal</span>
                         <span>₱<?php echo number_format($subtotal, 2); ?></span>
                     </div>
                     <div class="flex justify-between">
                         <span>Delivery Fee</span>
                         <span class="text-gray-900">₱<?php echo number_format($del_fee, 2); ?></span>
                     </div>
                     <div class="py-6 border-y border-gray-50">
                         <label class="block mb-3">Apply Promo Code</label>
                         <div class="flex gap-2">
                             <input type="text" name="promo_code" placeholder="PROMO" class="flex-1 bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-gray-900 uppercase text-xs focus:ring-2 focus:ring-red-500 outline-none">
                         </div>
                     </div>
                     
                     <div class="pt-6">
                         <div class="flex justify-between mb-8">
                             <span class="text-zinc-400">Total Amount</span>
                             <?php // Dynamic total calculation for summary display (approximate before actual placement) ?>
                             <span class="text-3xl font-black text-gray-900 leading-none">₱<?php echo number_format($subtotal + $del_fee, 2); ?></span>
                         </div>
                         <button type="submit" name="place_order" class="w-full bg-[#E4002B] text-white py-6 rounded-3xl kfc-font text-2xl uppercase italic tracking-widest shadow-xl shadow-red-200 hover:scale-[1.02] active:scale-95 transition-all">Send it over! 🍗</button>
                     </div>
                     <p class="text-[9px] leading-relaxed text-gray-400 mt-6 text-center italic">
                         By placing this order, you agree to wait for the best fried chicken in PH.
                     </p>
                 </div>
            </div>
        </form>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
