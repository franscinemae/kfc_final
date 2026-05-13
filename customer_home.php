<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/assets.php';
checkRole(['Customer']);

$cust_id = $_SESSION['user_id'];

// Verify customer exists to prevent foreign key errors with stale sessions
$verify_cust = executeQuery("SELECT Cust_ID FROM CUSTOMER WHERE Cust_ID = $cust_id");
if (!$verify_cust || $verify_cust->num_rows == 0) {
    session_destroy();
    header("Location: index.php?error=Session+Invalid.+Please+login+again.");
    exit();
}

// Handle Cart Logic
if (isset($_POST['add_to_cart'])) {
    $item_id = (int)$_POST['item_id'];
    $item_name = $_POST['item_name'];
    $item_price = (float)$_POST['item_price'];
    $item_image = $_POST['item_image'];
    $instructions = safeEscape($_POST['instructions'] ?? '');
    
    // Customization JSON
    $options = [
        'recipe' => $_POST['recipe'] ?? 'Standard',
        'sides' => $_POST['sides'] ?? [],
        'drinks' => $_POST['drinks'] ?? [],
        'instructions' => $instructions
    ];
    
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    
    // Create a unique key for this specific configuration
    $config_key = md5($item_id . serialize($options));
    
    if (isset($_SESSION['cart'][$config_key])) {
        $_SESSION['cart'][$config_key]['qty']++;
    } else {
        $_SESSION['cart'][$config_key] = [
            'item_id' => $item_id,
            'name' => $item_name,
            'price' => $item_price,
            'image' => $item_image,
            'qty' => 1,
            'options' => $options
        ];
    }
    header("Location: customer_home.php?tab=" . ($_GET['tab'] ?? 'menu') . "&added=1");
    exit();
}

if (isset($_GET['clear_cart'])) {
    unset($_SESSION['cart']);
    header("Location: customer_home.php");
    exit();
}

// Handle Branch Selection
if (isset($_POST['select_branch'])) {
    $_SESSION['selected_branch_id'] = (int)$_POST['branch_id'];
    $b_q = executeQuery("SELECT Brnch_Name FROM BRANCH WHERE Brnch_ID = " . $_SESSION['selected_branch_id']);
    $_SESSION['selected_branch_name'] = $b_q->fetch_assoc()['Brnch_Name'] ?? 'Unknown';
    header("Location: customer_home.php");
    exit();
}

// Fetch categories
$categ_result = executeQuery("SELECT DISTINCT Item_Categ FROM MENU_ITEM WHERE Item_IsAvail = 'Y'");
$active_categ = $_GET['categ'] ?? 'All';

// Fetch items with images
$item_sql = "SELECT *, Item_Image as Display_Image FROM MENU_ITEM WHERE Item_IsAvail = 'Y' ";
if ($active_categ != 'All') {
    $item_sql .= " AND Item_Categ = '" . safeEscape($active_categ) . "'";
}
$items_result = executeQuery($item_sql);

// Handle Address Addition
if (isset($_POST['add_address'])) {
    $label = safeEscape($_POST['label']);
    $street = safeEscape($_POST['street']);
    $brgy = safeEscape($_POST['brgy']);
    $city = safeEscape($_POST['city']);
    $is_default = isset($_POST['is_default']) ? 'Y' : 'N';
    
    if ($is_default == 'Y') {
        executeQuery("UPDATE CUSTOMER_ADDRESS SET Addr_IsDflt = 'N' WHERE Addr_Cust_ID = $cust_id");
    }
    
    try {
        $sql = "INSERT INTO CUSTOMER_ADDRESS (Addr_Cust_ID, Addr_Label, Addr_Street, Addr_Brgy, Addr_City, Addr_IsDflt) 
                VALUES ($cust_id, '$label', '$street', '$brgy', '$city', '$is_default')";
        executeQuery($sql);
        header("Location: customer_home.php?tab=profile&success=1");
        exit();
    } catch (Exception $e) {
        $error = "Failed to add address: " . $e->getMessage();
    }
}

// Fetch Addresses
$addr_result = executeQuery("SELECT * FROM CUSTOMER_ADDRESS WHERE Addr_Cust_ID = $cust_id");

// Handle Feedback Submission
if (isset($_POST['submit_feedback'])) {
    $order_id = (int)$_POST['order_id'];
    $rating = (int)$_POST['rating'];
    $desc = safeEscape($_POST['desc']);
    $type = safeEscape($_POST['type'] ?? 'General');
    
    // Attempt to find the rider ID
    $dlvry_q = executeQuery("SELECT Dlvry_Staff_ID FROM DELIVERY WHERE Dlvry_Order_ID = $order_id");
    $staff_id = $dlvry_q->fetch_assoc()['Dlvry_Staff_ID'] ?? 'NULL';
    
    $sql = "INSERT INTO FEEDBACK (Fdbk_Order_ID, Fdbk_Cust_ID, Fdbk_Staff_ID, Fdbk_Type, Fdbk_Rating, Fdbk_Desc, Fdbk_Status) 
            VALUES ($order_id, $cust_id, $staff_id, '$type', $rating, '$desc', 'Pending')";
    executeQuery($sql);
    header("Location: customer_home.php?tab=history&feedback_saved=1");
    exit();
}

// Fetch active orders for tracking
$active_orders = executeQuery("SELECT o.Order_ID, o.Order_Num, o.Order_Status, o.Order_TotalAmt, o.Order_DateTime, b.Brnch_Name FROM `ORDER` o JOIN BRANCH b ON o.Order_Brnch_ID = b.Brnch_ID WHERE o.Order_Cust_ID = $cust_id AND o.Order_Status NOT IN ('Delivered', 'Cancelled') ORDER BY o.Order_DateTime DESC");

// Fetch order history for feedback
$order_history = executeQuery("SELECT o.*, b.Brnch_Name FROM `ORDER` o JOIN BRANCH b ON o.Order_Brnch_ID = b.Brnch_ID WHERE o.Order_Cust_ID = $cust_id AND o.Order_Status = 'Delivered' ORDER BY o.Order_DateTime DESC");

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
                   <img src="<?php echo $KFC_ASSETS['app_logo']; ?>" class="w-8">
                </div>
                <span class="text-white kfc-font text-2xl tracking-tighter">PH DELIVERY</span>
            </div>
            
            <nav class="flex-1 mt-6">
                <div class="px-4 py-2 text-xs font-bold text-gray-400 uppercase tracking-widest">Main Menu</div>
                <a href="?tab=menu" class="flex items-center px-6 py-4 <?php echo $tab == 'menu' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>"><span class="mr-3">🍗</span> Bucket Menu</a>
                <a href="?tab=track" class="flex items-center px-6 py-4 <?php echo $tab == 'track' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>"><span class="mr-3">📍</span> Tracking</a>
                <a href="?tab=profile" class="flex items-center px-6 py-4 <?php echo $tab == 'profile' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>"><span class="mr-3">👤</span> My Addresses</a>
                <a href="?tab=history" class="flex items-center px-6 py-4 <?php echo $tab == 'history' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>"><span class="mr-3">📜</span> Order History</a>
            </nav>
            <div class="p-6 border-t border-gray-100 flex items-center gap-3">
                <div class="w-10 h-10 bg-yellow-400 rounded-full flex items-center justify-center font-black text-xs"><?php echo strtoupper($_SESSION['name'][0]); ?></div>
                <div class="flex-1 overflow-hidden">
                    <p class="text-[9px] font-black text-[#E4002B] uppercase tracking-[0.2em] leading-none mb-1"><?php echo $_SESSION['role']; ?></p>
                    <p class="text-xs font-bold text-gray-900 truncate"><?php echo $_SESSION['name']; ?></p>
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
                            <span class="text-red-500 text-xl">🏪</span>
                            <div class="leading-none">
                                <p class="text-[10px] font-black text-gray-400 uppercase">Branch</p>
                                <p class="font-black text-gray-900 text-xs"><?php echo $_SESSION['selected_branch_name'] ?? 'Not Set'; ?></p>
                                <button onclick="document.getElementById('branch-modal').classList.remove('hidden')" class="text-[9px] text-[#E4002B] font-bold uppercase hover:underline">Change</button>
                            </div>
                        </div>
<?php 
                        $cart_count = 0;
                        if (isset($_SESSION['cart'])) {
                            foreach($_SESSION['cart'] as $i) $cart_count += $i['qty'];
                        }
                        ?>
                        <a href="checkout.php" class="bg-black text-white p-3 rounded-2xl flex items-center gap-2 hover:bg-[#E4002B] transition-all relative">
                            <span class="text-xl">🛒</span>
                            <?php if($cart_count > 0): ?>
                                <span class="absolute -top-2 -right-2 bg-[#E4002B] text-white text-[10px] font-black w-6 h-6 rounded-full flex items-center justify-center ring-4 ring-white"><?php echo $cart_count; ?></span>
                            <?php endif; ?>
                            <span class="text-xs font-black uppercase tracking-widest ml-2"><?php echo $cart_count > 0 ? 'Checkout' : 'Cart Empty'; ?></span>
                        </a>
                    </div>
                </header>

                <div class="flex flex-wrap gap-4 mb-10">
                    <a href="?tab=menu&categ=All" class="px-6 py-2 rounded-full text-[10px] font-black uppercase tracking-widest transition-all <?php echo ($active_categ == 'All' || $active_categ == '') ? 'bg-zinc-900 text-white' : 'bg-white text-gray-400 hover:bg-gray-50'; ?>">All</a>
                    <?php while($c = $categ_result->fetch_assoc()): ?>
                        <a href="?tab=menu&categ=<?php echo urlencode($c['Item_Categ']); ?>" class="px-6 py-2 rounded-full text-[10px] font-black uppercase tracking-widest transition-all <?php echo $active_categ == $c['Item_Categ'] ? 'bg-zinc-900 text-white' : 'bg-white text-gray-400 hover:bg-gray-50'; ?>"><?php echo $c['Item_Categ']; ?></a>
                    <?php endwhile; ?>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                    <?php while($item = $items_result->fetch_assoc()): 
                        $mapped_image = getKFCImage($item['Item_Name'], $item['Display_Image']);
                        $item['Display_Image'] = $mapped_image; // Overwrite with mapped URL for JS
                    ?>
                    <div class="bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-sm hover:shadow-2xl transition-all group flex flex-col relative">
                        <div class="aspect-[4/3] relative overflow-hidden bg-zinc-100">
                             <img src="<?php echo $mapped_image; ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                             <div class="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent"></div>
                        </div>
                        <div class="p-6 flex-1 flex flex-col">
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="kfc-font text-2xl text-gray-900 leading-tight uppercase italic"><?php echo $item['Item_Name']; ?></h3>
                                <span class="text-xl font-black text-[#E4002B]">₱<?php echo number_format($item['Item_Price'], 2); ?></span>
                            </div>
                            <p class="text-gray-400 text-[10px] font-medium leading-relaxed mb-6 flex-1"><?php echo $item['Item_Desc']; ?></p>
                            
                            <button onclick='openPersonalize(<?php echo json_encode($item); ?>)' class="w-full bg-[#E4002B] text-white py-4 rounded-2xl shadow-lg shadow-red-100 hover:bg-[#c30025] transition-all flex items-center justify-center gap-3">
                                <span class="text-[10px] font-black uppercase tracking-widest italic">Personalize Bucket</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                            </button>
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
                                <span class="text-xs font-black text-[#E4002B] uppercase tracking-widest border border-red-50 border-double p-2 bg-red-50 rounded-lg">#<?php echo $order['Order_Num'] ?? '00000'; ?></span>
                                <span class="text-xs font-black text-gray-400 uppercase tracking-widest"><?php echo $order['Brnch_Name']; ?></span>
                            </div>
                            <h2 class="kfc-font text-5xl text-gray-900 mb-8 italic uppercase"><?php echo $order['Order_Status'] ?? 'Processing'; ?></h2>
                            
                            <!-- Tracking Bar -->
                            <div class="flex items-center gap-2 mb-8">
                                <div class="flex-1 h-3 bg-red-500 rounded-full"></div>
                                <div class="flex-1 h-3 <?php echo in_array($order['Order_Status'] ?? '', ['Preparing', 'Cooked', 'Ready for Pickup', 'Out for Delivery']) ? 'bg-red-500' : 'bg-gray-100'; ?> rounded-full"></div>
                                <div class="flex-1 h-3 <?php echo in_array($order['Order_Status'] ?? '', ['Cooked', 'Ready for Pickup', 'Out for Delivery']) ? 'bg-red-500' : 'bg-gray-100'; ?> rounded-full"></div>
                                <div class="flex-1 h-3 <?php echo in_array($order['Order_Status'] ?? '', ['Ready for Pickup', 'Out for Delivery']) ? 'bg-red-500' : 'bg-gray-100'; ?> rounded-full"></div>
                                <div class="flex-1 h-3 <?php echo ($order['Order_Status'] ?? '') == 'Out for Delivery' ? 'bg-red-500' : 'bg-gray-100'; ?> rounded-full"></div>
                            </div>

                            <p class="text-sm font-bold text-gray-400 uppercase tracking-widest italic"><?php 
                                if(($order['Order_Status'] ?? '') == 'Received') echo "Chef is checking the kitchen...";
                                if(($order['Order_Status'] ?? '') == 'Preparing') echo "Your chicken is in the fryer!";
                                if(($order['Order_Status'] ?? '') == 'Cooked') echo "Chicken cooked! Preparing packaging!";
                                if(($order['Order_Status'] ?? '') == 'Ready for Pickup') echo "Packed and waiting for the rider.";
                                if(($order['Order_Status'] ?? '') == 'Out for Delivery') echo "The rider is on the way!";
                            ?></p>
                        </div>
                        <div class="w-full md:w-64 bg-gray-50 rounded-[2rem] p-8 flex flex-col items-center justify-center text-center">
                            <span class="text-5xl mb-4"><?php 
                                if(($order['Order_Status'] ?? '') == 'Out for Delivery') echo "🚲"; 
                                else echo "🍗";
                            ?></span>
                            <p class="font-black text-gray-900">₱<?php echo number_format($order['Order_TotalAmt'] ?? 0, 2); ?></p>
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
            <?php elseif($tab == 'profile'): ?>
                <header class="mb-10 flex justify-between items-center">
                    <h1 class="kfc-font text-4xl text-gray-900 italic">MY DELIVERY ADDRESSES</h1>
                    <button onclick="document.getElementById('addr-modal').classList.toggle('hidden')" class="bg-[#E4002B] text-white px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-widest">Add New Address</button>
                </header>

                <div id="addr-modal" class="<?php echo isset($error) ? '' : 'hidden'; ?> mb-12 bg-white p-8 rounded-[3rem] border border-gray-100 shadow-xl overflow-hidden relative">
                    <div class="absolute top-0 left-10 w-20 h-2 bg-[#E4002B]"></div>
                    <?php if(isset($error)): ?>
                        <div class="bg-red-50 text-red-500 p-6 rounded-2xl mb-8 text-xs font-bold border border-red-100 flex items-center gap-3">
                            <span class="w-2 h-2 bg-red-500 rounded-full animate-ping"></span>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <input type="hidden" name="add_address" value="1">
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Address Label (Home/Office)</label>
                            <input type="text" name="label" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-3">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Street / House No.</label>
                            <input type="text" name="street" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-3">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Barangay</label>
                            <input type="text" name="brgy" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-3">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">City</label>
                            <input type="text" name="city" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-3">
                        </div>
                        <div class="md:col-span-2 flex items-center gap-3">
                            <input type="checkbox" name="is_default" value="Y" class="w-5 h-5 accent-[#E4002B]">
                            <label class="text-xs font-bold text-gray-600 uppercase">Set as Default Delivery Address</label>
                        </div>
                        <div class="md:col-span-2">
                            <button type="submit" class="bg-black text-white w-full py-4 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-[#E4002B] transition-all">Save Address</button>
                        </div>
                    </form>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php while($addr = $addr_result->fetch_assoc()): ?>
                    <div class="bg-white p-8 rounded-[2.5rem] border <?php echo $addr['Addr_IsDflt'] == 'Y' ? 'border-[#E4002B] ring-4 ring-[#E4002B]/5' : 'border-gray-100'; ?> relative">
                        <?php if($addr['Addr_IsDflt'] == 'Y'): ?>
                            <span class="absolute top-6 right-6 bg-[#E4002B] text-white text-[8px] font-black px-2 py-1 rounded uppercase">Default</span>
                        <?php endif; ?>
                        <h3 class="kfc-font text-xl mb-1"><?php echo $addr['Addr_Label']; ?></h3>
                        <p class="text-sm text-gray-600 leading-relaxed mb-4">
                            <?php echo $addr['Addr_Street']; ?>, <?php echo $addr['Addr_Brgy']; ?><br>
                            <?php echo $addr['Addr_City']; ?>
                        </p>
                        <div class="flex gap-4">
                            <button class="text-[10px] font-black uppercase text-gray-400 hover:text-red-500">Edit</button>
                            <button class="text-[10px] font-black uppercase text-gray-400 hover:text-red-500">Delete</button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php elseif($tab == 'history'): ?>
                <header class="mb-10">
                    <h1 class="kfc-font text-4xl text-gray-900 italic uppercase">Order history</h1>
                </header>
                <div class="grid grid-cols-1 gap-6">
                    <?php while($h = $order_history->fetch_assoc()): ?>
                    <div class="bg-white p-8 rounded-[2.5rem] border border-gray-100 shadow-sm">
                        <div class="flex justify-between items-start mb-6">
                            <div>
                                <h3 class="kfc-font text-2xl text-gray-900">#<?php echo $h['Order_Num']; ?></h3>
                                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest"><?php echo $h['Order_DateTime']; ?> • <?php echo $h['Brnch_Name']; ?></p>
                            </div>
                            <p class="text-xl font-black text-gray-900">₱<?php echo number_format($h['Order_TotalAmt'], 2); ?></p>
                        </div>
                        
                        <!-- Check if already gave feedback -->
                        <?php 
                        $f_check = executeQuery("SELECT * FROM FEEDBACK WHERE Fdbk_Order_ID = {$h['Order_ID']}");
                        if($f_check->num_rows == 0): 
                        ?>
                        <div class="mt-8 border-t border-gray-50 pt-8">
                            <button onclick="document.getElementById('fdbk-<?php echo $h['Order_ID']; ?>').classList.toggle('hidden')" class="text-[#E4002B] text-xs font-black uppercase tracking-widest hover:underline italic">How was your chicken? Rate it! →</button>
                            <form id="fdbk-<?php echo $h['Order_ID']; ?>" method="POST" class="hidden mt-6 bg-red-50/50 p-8 rounded-[2rem] border border-red-100">
                                <input type="hidden" name="submit_feedback" value="1">
                                <input type="hidden" name="order_id" value="<?php echo $h['Order_ID']; ?>">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                    <div>
                                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-3 tracking-widest">Bucket Quality</label>
                                        <select name="rating" required class="w-full bg-white border border-red-100 rounded-xl px-4 py-2 font-bold appearance-none">
                                            <option value="5">⭐⭐⭐⭐⭐ Outstanding</option>
                                            <option value="4">⭐⭐⭐⭐ Great</option>
                                            <option value="3">⭐⭐⭐ Good</option>
                                            <option value="2">⭐⭐ Fair</option>
                                            <option value="1">⭐ Poor</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-3 tracking-widest">Feedback Target</label>
                                        <select name="type" required class="w-full bg-white border border-red-100 rounded-xl px-4 py-2 font-bold appearance-none">
                                            <option value="Food Quality">🍗 The Food</option>
                                            <option value="Rider Delivery">🛵 The Rider</option>
                                            <option value="Service">🤝 Store Service</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-6">
                                    <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 tracking-widest">Tell us more!</label>
                                    <textarea name="desc" rows="3" required class="w-full bg-white border border-red-100 rounded-2xl px-6 py-4 text-sm outline-none focus:ring-2 focus:ring-[#E4002B]" placeholder="Tell us about the crunch or the delivery..."></textarea>
                                </div>
                                <button type="submit" class="bg-[#E4002B] text-white px-8 py-4 rounded-2xl kfc-font text-xl uppercase italic tracking-widest shadow-lg shadow-red-100">Submit Review</button>
                            </form>
                        </div>
                        <?php else: ?>
                            <p class="text-[10px] text-green-500 font-bold uppercase mt-4 italic">✓ Feedback Submitted</p>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Branch Selection Modal -->
    <div id="branch-modal" class="<?php echo isset($_SESSION['selected_branch_id']) ? 'hidden' : ''; ?> fixed inset-0 bg-black/60 backdrop-blur-sm z-[1000] flex items-center justify-center p-6">
        <div class="bg-white rounded-[3rem] w-full max-w-xl overflow-hidden shadow-2xl relative">
            <div class="h-4 bg-[#E4002B] w-full"></div>
            <div class="p-10">
                <h2 class="kfc-font text-4xl italic uppercase mb-2">Find Your Bucket</h2>
                <p class="text-gray-400 text-xs font-bold uppercase tracking-widest mb-10">Select the nearest KFC store for delivery</p>
                
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="select_branch" value="1">
                    <div class="space-y-4">
                        <?php 
                        $branches_q = executeQuery("SELECT * FROM BRANCH WHERE Brnch_Status = 'Y'");
                        while($br = $branches_q->fetch_assoc()):
                        ?>
                        <label class="block relative group cursor-pointer">
                            <input type="radio" name="branch_id" value="<?php echo $br['Brnch_ID']; ?>" required class="peer sr-only">
                            <div class="bg-gray-50 border-2 border-transparent p-6 rounded-2xl peer-checked:border-[#E4002B] peer-checked:bg-red-50/50 group-hover:bg-gray-100 transition-all flex items-center justify-between">
                                <div>
                                    <h4 class="font-black text-gray-900"><?php echo $br['Brnch_Name']; ?></h4>
                                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest"><?php echo $br['Brnch_City']; ?></p>
                                </div>
                                <span class="bg-white w-8 h-8 rounded-full border border-gray-200 peer-checked:bg-[#E4002B] peer-checked:border-[#E4002B] flex items-center justify-center text-white font-bold opacity-0 peer-checked:opacity-100 transition-all">✓</span>
                            </div>
                        </label>
                        <?php endwhile; ?>
                    </div>
                    
                    <div class="pt-6">
                         <button type="submit" class="w-full bg-black text-white py-5 rounded-2xl kfc-font text-2xl italic uppercase tracking-tighter hover:bg-[#E4002B] transition-all">Secure My Branch</button>
                         <?php if(isset($_SESSION['selected_branch_id'])): ?>
                            <button type="button" onclick="document.getElementById('branch-modal').classList.add('hidden')" class="w-full mt-4 text-gray-400 font-bold text-xs uppercase hover:underline">Keep Current Branch</button>
                         <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Personalization Modal -->
    <div id="personalize-modal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-[2000] flex items-center justify-center p-6">
        <div class="bg-white rounded-[3rem] w-full max-w-4xl overflow-hidden shadow-2xl relative flex flex-col md:flex-row h-[90vh] md:h-auto max-h-[90vh]">
            <button onclick="closePersonalize()" class="absolute top-6 right-6 z-50 bg-white/80 backdrop-blur rounded-full p-2 hover:bg-white transition-all">
                <svg class="w-6 h-6 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            
            <div class="w-full md:w-1/2 bg-zinc-100 flex items-center justify-center p-12">
                <img id="p-image" src="" class="w-full h-full object-contain drop-shadow-2xl">
            </div>
            
            <div class="flex-1 p-10 overflow-y-auto">
                <form method="POST" id="p-form">
                    <input type="hidden" name="add_to_cart" value="1">
                    <input type="hidden" name="item_id" id="p-id">
                    <input type="hidden" name="item_name" id="p-name-hidden">
                    <input type="hidden" name="item_price" id="p-price-hidden">
                    <input type="hidden" name="item_image" id="p-image-hidden">
                    
                    <h2 class="kfc-font text-5xl italic uppercase mb-2 tracking-tighter" id="p-name">Product Name</h2>
                    <p class="text-[#E4002B] text-2xl font-black mb-8 italic" id="p-price">₱0.00</p>
                    
                    <div class="space-y-10">
                        <!-- Recipe Selection -->
                        <div id="recipe-section">
                            <h3 class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-6 flex justify-between">
                                <span>1. Select Recipe</span>
                                <span class="text-[#E4002B]">Required</span>
                            </h3>
                            <div class="grid grid-cols-2 gap-4">
                                <label class="cursor-pointer group">
                                    <input type="radio" name="recipe" value="Original Recipe" checked class="peer sr-only">
                                    <div class="p-4 bg-gray-50 border-2 border-transparent rounded-2xl text-center peer-checked:border-[#E4002B] peer-checked:bg-red-50/50 group-hover:bg-gray-100 transition-all italic font-bold">Original Recipe</div>
                                </label>
                                <label class="cursor-pointer group">
                                    <input type="radio" name="recipe" value="Hot & Crispy" class="peer sr-only">
                                    <div class="p-4 bg-gray-50 border-2 border-transparent rounded-2xl text-center peer-checked:border-[#E4002B] peer-checked:bg-red-50/50 group-hover:bg-gray-100 transition-all italic font-bold">Hot & Crispy</div>
                                </label>
                            </div>
                        </div>

                        <!-- Sides Selection -->
                        <div id="sides-section">
                            <h3 id="sides-label" class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-6">2. Select Fixins (1)</h3>
                            <div id="sides-options" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <!-- Dynamically populated via JS -->
                            </div>
                        </div>

                        <!-- Drinks Selection -->
                        <div id="drinks-section">
                            <h3 class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-6">3. Select Drinks</h3>
                            <div class="grid grid-cols-2 gap-4">
                                <?php foreach(['Coke', 'Sprite', 'Iced Tea', 'Mango Fizz'] as $drink): ?>
                                <label class="cursor-pointer group">
                                    <input type="radio" name="drinks[]" value="<?php echo $drink; ?>" class="peer sr-only">
                                    <div class="p-4 bg-gray-50 border-2 border-transparent rounded-2xl text-center peer-checked:border-[#E4002B] peer-checked:bg-red-50/50 group-hover:bg-gray-100 transition-all italic font-bold text-xs uppercase"><?php echo $drink; ?></div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Instructions -->
                        <div>
                            <h3 class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-4">Special Instructions</h3>
                            <textarea name="instructions" rows="2" class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 text-sm outline-none focus:ring-2 focus:ring-[#E4002B]" placeholder="e.g., No plastic cutlery, separate gravy..."></textarea>
                        </div>
                    </div>
                    
                    <div class="mt-8 sticky bottom-0 bg-white/95 backdrop-blur-md pt-4 border-t border-gray-100">
                         <button type="submit" class="w-full bg-[#E4002B] text-white py-5 rounded-[2.5rem] kfc-font text-2x italic uppercase tracking-tighter shadow-xl shadow-red-200 hover:scale-[1.01] active:scale-95 transition-all">Add to Bucket</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const customizationRules = <?php echo json_encode($KFC_ASSETS['customization_rules']); ?>;
        const fixinsList = ['Mashed Potato', 'Buttered Corn', 'Crispy Fries', 'Mushroom Soup', 'Coleslaw'];
        let currentLimit = 1;

        function enforceLimit(checkbox) {
            const checkedCount = document.querySelectorAll('.side-checkbox:checked').length;
            if (checkedCount > currentLimit) {
                checkbox.checked = false;
            }
        }

        function openPersonalize(item) {
            document.getElementById('p-id').value = item.Item_ID;
            document.getElementById('p-name').innerText = item.Item_Name;
            document.getElementById('p-name-hidden').value = item.Item_Name;
            document.getElementById('p-price').innerText = '₱' + parseFloat(item.Item_Price).toLocaleString(undefined, {minimumFractionDigits: 2});
            document.getElementById('p-price-hidden').value = item.Item_Price;
            
            const imgElement = document.getElementById('p-image');
            imgElement.src = item.Display_Image || 'https://images.unsplash.com/photo-1562967914-608f82629710?w=500';
            document.getElementById('p-image-hidden').value = item.Display_Image;
            
            const categ = item.Item_Categ.toLowerCase();
            const name = item.Item_Name.toLowerCase();

            // Recipe selection logic
            const isChicken = categ.includes('chicken') || name.includes('bucket') || categ.includes('buckets');
            document.getElementById('recipe-section').style.display = isChicken ? 'block' : 'none';

            // Distribution of Fixins calculation
            const hasSides = name.includes('combo') || name.includes('bucket') || categ.includes('meals') || name.includes('meal');
            document.getElementById('sides-section').style.display = hasSides ? 'block' : 'none';

            // Drinks logic
            const hasDrinks = name.includes('combo') || name.includes('bucket') || name.includes('meal') || categ.includes('drinks');
            document.getElementById('drinks-section').style.display = hasDrinks ? 'block' : 'none';
            
            // Adjust "Required" labels and generate radio/checkbox inputs
            currentLimit = name.includes('6-pc') ? 2 : (name.includes('8-pc') ? 3 : (name.includes('10-pc') ? 4 : 1));
            document.getElementById('sides-label').innerText = `2. Select Fixins (${currentLimit})`;

            const sidesContainer = document.getElementById('sides-options');
            sidesContainer.innerHTML = '';
            
            fixinsList.forEach(side => {
                const inputType = currentLimit === 1 ? 'radio' : 'checkbox';
                const inputClass = currentLimit === 1 ? '' : 'side-checkbox';
                const onChange = currentLimit === 1 ? '' : 'onchange="enforceLimit(this)"';

                sidesContainer.innerHTML += `
                    <label class="flex items-center justify-between p-4 bg-gray-50 rounded-2xl cursor-pointer hover:bg-gray-100 transition-all group border-2 border-transparent has-[:checked]:border-[#E4002B] has-[:checked]:bg-red-50/50">
                        <div class="flex items-center gap-3">
                            <input type="${inputType}" name="sides[]" value="${side}" ${onChange} class="${inputClass} w-5 h-5 accent-[#E4002B] rounded-lg">
                            <span class="text-[10px] font-bold text-gray-700 italic">${side}</span>
                        </div>
                        <span class="text-[8px] font-black text-gray-400 group-hover:text-[#E4002B]">FREE</span>
                    </label>
                `;
            });

            // Reset inputs
            document.querySelectorAll('input[type="radio"]').forEach(rb => rb.checked = false);
            document.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
            document.querySelector("input[name='recipe'][value='Original Recipe']").checked = true;
            document.querySelector('textarea[name="instructions"]').value = '';
            
            document.getElementById('personalize-modal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
        
        function closePersonalize() {
            document.getElementById('personalize-modal').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }
    </script>
