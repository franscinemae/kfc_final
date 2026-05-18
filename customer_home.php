<?php
require_once __DIR__ . '/auth.php';

// Define assets locally - You can change these URLs or replace them with local paths (e.g., 'pics/logo.png')
$PAGE_ASSETS = [
    'logo' => 'https://logo.clearbit.com/kfc.com',
    'hero_img' => 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?q=80&w=1000',
    'item_chicken' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500',
    'item_zinger' => 'https://images.unsplash.com/photo-1521305916504-4a1121188589?q=80&w=500',
    'item_bucket' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?q=80&w=500',
    'fallback_img' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500'
];

checkRole(['Customer']);

// Verify session branch still exists
if (isset($_SESSION['selected_branch_id'])) {
    $br_id = (int)$_SESSION['selected_branch_id'];
    $br_check = executeQuery("SELECT Brnch_ID FROM BRANCH WHERE Brnch_ID = $br_id");
    if (!$br_check || $br_check->num_rows == 0) {
        unset($_SESSION['selected_branch_id']);
        unset($_SESSION['selected_branch_name']);
    }
}

$cust_id = $_SESSION['user_id'];

// Verify customer exists to prevent foreign key errors with stale sessions
$verify_cust = executeQuery("SELECT Cust_ID FROM CUSTOMER WHERE Cust_ID = $cust_id");
if (!$verify_cust || $verify_cust->num_rows == 0) {
    session_destroy();
    header("Location: login.php?error=Session+Invalid.+Please+login+again.");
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

// Handle Search
$search = trim(safeEscape($_GET['search'] ?? ''));

// Fetch items with images
$item_sql = "SELECT *, Item_Image as Display_Image FROM MENU_ITEM WHERE Item_IsAvail = 'Y' ";
if ($search) {
    // If searching, we search globally across all categories
    $item_sql .= " AND (Item_Name LIKE '%$search%' OR Item_Desc LIKE '%$search%' OR Item_Categ LIKE '%$search%')";
} elseif ($active_categ != 'All') {
    $item_sql .= " AND Item_Categ = '" . safeEscape($active_categ) . "'";
}
$items_result = executeQuery($item_sql);

// --- START ITEM IMAGE CONFIGURATION ---
// You can map your item names to high-quality URLs here.
// These will override any broken links or missing images in the database.
$ITEM_PICS_MAP = [
    '6-PC BUCKET MEAL' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500',
    '6-PC BUCKET COMBO' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500',
    '8-PC BUCKET MEAL' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?q=80&w=500',
    '8-PC BUCKET COMBO' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?q=80&w=500',
    'ZINGER BURGER' => 'https://images.unsplash.com/photo-1521305916504-4a1121188589?q=80&w=500',
    'GARLIC BUTTER TWISTER' => 'https://images.unsplash.com/photo-1521305916504-4a1121188589?q=80&w=500',
    'FAMOUS BOWL' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500',
    // Add more item names here exactly as they are in the database!
];
// --- END ITEM IMAGE CONFIGURATION ---

// Handle Customer Profile Update
if (isset($_POST['update_profile'])) {
    $profile_errors = [];
    
    // 1. Name validation - STRICT LETTERS ONLY
    $raw_fname = trim($_POST['fname']);
    $raw_lname = trim($_POST['lname']);
    
    if (empty($raw_fname)) {
        $profile_errors[] = "First name is mandatory.";
    } elseif (preg_match('/[0-9]/', $raw_fname)) {
        $profile_errors[] = "CRITICAL: First name cannot contain numbers.";
    } elseif (preg_match('/[^a-zA-Z\s]/', $raw_fname)) {
        $profile_errors[] = "First name can only contain letters and spaces.";
    }

    if (empty($raw_lname)) {
        $profile_errors[] = "Last name is mandatory.";
    } elseif (preg_match('/[0-9]/', $raw_lname)) {
        $profile_errors[] = "CRITICAL: Last name cannot contain numbers.";
    } elseif (preg_match('/[^a-zA-Z\s]/', $raw_lname)) {
        $profile_errors[] = "Last name can only contain letters and spaces.";
    }
    
    // 2. Email Validation
    $raw_email = trim($_POST['email']);
    if (empty($raw_email)) {
        $profile_errors[] = "Email Address is required.";
    } elseif (!filter_var($raw_email, FILTER_VALIDATE_EMAIL)) {
        $profile_errors[] = "Invalid email format.";
    } else {
        $safe_email = safeEscape($raw_email);
        $check_email = executeQuery("SELECT Cust_ID FROM CUSTOMER WHERE Cust_Email = '$safe_email' AND Cust_ID != $cust_id");
        if ($check_email && $check_email->num_rows > 0) {
            $profile_errors[] = "This email is already taken by another account.";
        }
    }

    // 3. Phone Validation (Strict 11 digits)
    $raw_phone = trim($_POST['phone']);
    if (empty($raw_phone)) {
        $profile_errors[] = "Phone number is required.";
    } elseif (!preg_match('/^[0-9]{11}$/', $raw_phone)) {
        $profile_errors[] = "Phone number must be exactly 11 digits (e.g., 09171234567).";
    } else {
        $safe_phone = safeEscape($raw_phone);
        $check_phone = executeQuery("SELECT Cust_ID FROM CUSTOMER WHERE Cust_Phone = '$safe_phone' AND Cust_ID != $cust_id");
        if ($check_phone && $check_phone->num_rows > 0) {
            $profile_errors[] = "This phone number is already associated with another account.";
        }
    }

    // 4. Password validation (if provided)
    $new_pass = $_POST['new_password'] ?? '';
    if (!empty($new_pass) && strlen($new_pass) < 6) {
        $profile_errors[] = "Security key must be at least 6 characters long.";
    }

    if (empty($profile_errors)) {
        $s_fname = safeEscape($raw_fname);
        $s_lname = safeEscape($raw_lname);
        $s_email = safeEscape($raw_email);
        $s_phone = safeEscape($raw_phone);
        
        $sql = "UPDATE CUSTOMER SET Cust_Fname = '$s_fname', Cust_Lname = '$s_lname', Cust_Email = '$s_email', Cust_Phone = '$s_phone' ";
        if (!empty($new_pass)) {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $sql .= ", Cust_PassHash = '$hashed' ";
        }
        $sql .= " WHERE Cust_ID = $cust_id";
        
        executeQuery($sql);
        $_SESSION['name'] = $raw_fname . ' ' . $raw_lname;
        header("Location: customer_home.php?tab=profile&profile_success=1");
        exit();
    }
}

// Fetch Customer Details
$cust_details = executeQuery("SELECT * FROM CUSTOMER WHERE Cust_ID = $cust_id")->fetch_assoc();

// Handle Address Addition or Update
if (isset($_POST['addr_action'])) {
    $action = $_POST['addr_action'];
    $label = trim(safeEscape($_POST['label']));
    $street = trim(safeEscape($_POST['street']));
    $brgy = trim(safeEscape($_POST['brgy']));
    $city = trim(safeEscape($_POST['city']));
    $is_default = isset($_POST['is_default']) ? 'Y' : 'N';
    
    if (empty($label) || empty($street) || empty($brgy) || empty($city)) {
        $addr_error = "All address fields are required.";
    } else {
        if ($is_default == 'Y') {
            executeQuery("UPDATE CUSTOMER_ADDRESS SET Addr_IsDflt = 'N' WHERE Addr_Cust_ID = $cust_id");
        }
        
        try {
            if ($action === 'update') {
                $aid = (int)$_POST['address_id'];
                $sql = "UPDATE CUSTOMER_ADDRESS SET Addr_Label = '$label', Addr_Street = '$street', Addr_Brgy = '$brgy', Addr_City = '$city', Addr_IsDflt = '$is_default' 
                        WHERE Addr_ID = $aid AND Addr_Cust_ID = $cust_id";
            } else {
                $sql = "INSERT INTO CUSTOMER_ADDRESS (Addr_Cust_ID, Addr_Label, Addr_Street, Addr_Brgy, Addr_City, Addr_IsDflt) 
                        VALUES ($cust_id, '$label', '$street', '$brgy', '$city', '$is_default')";
            }
            executeQuery($sql);
            header("Location: customer_home.php?tab=profile&success=1");
            exit();
        } catch (Exception $e) {
            $addr_error = "Failed to save address: " . $e->getMessage();
        }
    }
}

// Handle Address Delete
if (isset($_GET['delete_address'])) {
    $aid = (int)$_GET['delete_address'];
    executeQuery("DELETE FROM CUSTOMER_ADDRESS WHERE Addr_ID = $aid AND Addr_Cust_ID = $cust_id");
    header("Location: customer_home.php?tab=profile&deleted=1");
    exit();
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
$active_orders = executeQuery("SELECT o.Order_ID, o.Order_Num, o.Order_Status, o.Order_TotalAmt, o.Order_DateTime, b.Brnch_Name FROM `ORDER` o LEFT JOIN BRANCH b ON o.Order_Brnch_ID = b.Brnch_ID WHERE o.Order_Cust_ID = $cust_id AND o.Order_Status NOT IN ('Delivered', 'Cancelled') ORDER BY o.Order_DateTime DESC");

// Fetch order history for feedback
$order_history = executeQuery("SELECT o.*, b.Brnch_Name FROM `ORDER` o LEFT JOIN BRANCH b ON o.Order_Brnch_ID = b.Brnch_ID WHERE o.Order_Cust_ID = $cust_id AND o.Order_Status = 'Delivered' ORDER BY o.Order_DateTime DESC");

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
    <div class="flex">
        <!-- Sidebar Navigation -->
        <aside class="w-64 bg-white border-r border-gray-200 flex flex-col h-screen fixed top-0 left-0 z-50">
            <div class="px-6 py-8 bg-[#E4002B] flex items-center gap-4">
                <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center p-2.5 shrink-0 shadow-xl">
                   <img src="<?php echo $PAGE_ASSETS['logo']; ?>" alt="KFC Logo" class="w-full h-full object-contain">
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-white kfc-font text-3xl tracking-tighter leading-none italic uppercase truncate">KFC PH</span>
                    <span class="text-white/80 text-[10px] font-black uppercase tracking-[0.2em] leading-none mt-1.5 opacity-70">Delivery</span>
                </div>
            </div>
            
            <nav class="flex-1 mt-8 overflow-y-auto">
                <div class="px-6 py-2 text-[10px] font-black text-gray-300 uppercase tracking-[0.2em] mb-2">Main Menu</div>
                <a href="?tab=menu" class="flex items-center px-6 py-4 transition-all group <?php echo $tab == 'menu' ? 'border-r-4 border-[#E4002B] bg-red-50 text-[#E4002B]' : 'text-gray-500 hover:bg-gray-50'; ?>">
                    <span class="mr-4 text-xl group-hover:scale-110 transition-transform">🍗</span>
                    <span class="text-xs font-black uppercase tracking-widest">Bucket Menu</span>
                </a>
                <a href="?tab=track" class="flex items-center px-6 py-4 transition-all group <?php echo $tab == 'track' ? 'border-r-4 border-[#E4002B] bg-red-50 text-[#E4002B]' : 'text-gray-500 hover:bg-gray-50'; ?>">
                    <span class="mr-4 text-xl group-hover:scale-110 transition-transform">📍</span>
                    <span class="text-xs font-black uppercase tracking-widest">Tracking</span>
                </a>
                <a href="?tab=profile" class="flex items-center px-6 py-4 transition-all group <?php echo $tab == 'profile' ? 'border-r-4 border-[#E4002B] bg-red-50 text-[#E4002B]' : 'text-gray-500 hover:bg-gray-50'; ?>">
                    <span class="mr-4 text-xl group-hover:scale-110 transition-transform">👤</span>
                    <span class="text-xs font-black uppercase tracking-widest">My Account</span>
                </a>
                <a href="?tab=history" class="flex items-center px-6 py-4 transition-all group <?php echo $tab == 'history' ? 'border-r-4 border-[#E4002B] bg-red-50 text-[#E4002B]' : 'text-gray-500 hover:bg-gray-50'; ?>">
                    <span class="mr-4 text-xl group-hover:scale-110 transition-transform">📜</span>
                    <span class="text-xs font-black uppercase tracking-widest">Order History</span>
                </a>
            </nav>

            <div class="p-6 border-t border-gray-100 bg-white mt-auto">
                <div class="bg-gray-50 rounded-2xl p-4 flex items-center gap-3 mb-4 border border-gray-100/50">
                    <div class="w-11 h-11 bg-yellow-400 rounded-full flex items-center justify-center font-black text-xl shrink-0 border-2 border-white shadow-md text-zinc-900 overflow-hidden leading-none">
                        <span class="mt-0.5"><?php echo strtoupper($_SESSION['name'][0]); ?></span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-[9px] font-black text-[#E4002B] uppercase tracking-widest leading-none mb-1"><?php echo $_SESSION['role']; ?></p>
                        <p class="text-[11px] font-extrabold text-gray-900 truncate tracking-tighter uppercase italic"><?php echo strtolower($_SESSION['name']); ?></p>
                    </div>
                </div>
                <a href="logout.php" class="inline-flex items-center justify-center gap-2 bg-zinc-900 text-white w-full py-4 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-[#E4002B] transition-all shadow-lg shadow-zinc-200">
                    Logout
                </a>
            </div>
        </aside>

        <!-- Main Content (Added ml-64 to compensate for fixed sidebar) -->
        <main class="flex-1 p-8 ml-64 min-h-screen">
            <?php if($tab == 'menu'): ?>
                <header class="flex justify-between items-center mb-10">
                    <div class="flex-1">
                        <h1 class="kfc-font text-4xl text-gray-900 italic">Finger Lickin' Good™ Deals</h1>
                        <form class="mt-4 flex max-w-md" action="customer_home.php" method="GET">
                            <input type="hidden" name="tab" value="menu">
                            <div class="relative w-full">
                                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search everything..." class="w-full bg-white border border-gray-100 rounded-2xl px-6 py-3 text-xs shadow-sm focus:ring-2 focus:ring-[#E4002B] outline-none">
                                <button type="submit" class="absolute right-3 top-2 bg-[#E4002B] text-white p-1 rounded-lg">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </button>
                            </div>
                        </form>
                    </div>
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
                        // Enhanced Image Logic: Check our custom map first, then DB, then auto-mapping
                        $item_name_up = strtoupper($item['Item_Name']);
                        $item_img = $item['Display_Image'];
                        
                        if (isset($ITEM_PICS_MAP[$item_name_up])) {
                            $item_img = $ITEM_PICS_MAP[$item_name_up];
                        } elseif (empty($item_img) || strpos($item_img, 'pics/') !== false || strpos($item_img, 'item_') !== false) {
                            $lower_name = strtolower($item['Item_Name']);
                            if (strpos($lower_name, 'chicken') !== false) $item_img = 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500';
                            elseif (strpos($lower_name, 'burger') !== false || strpos($lower_name, 'zinger') !== false) $item_img = 'https://images.unsplash.com/photo-1521305916504-4a1121188589?q=80&w=500';
                            elseif (strpos($lower_name, 'bucket') !== false) $item_img = 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?q=80&w=500';
                            elseif (strpos($lower_name, 'meal') !== false) $item_img = 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500';
                            else $item_img = 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500'; // Default
                        }
                        $item['Display_Image'] = $item_img;
                    ?>
                    <div class="bg-white rounded-3xl overflow-hidden border border-gray-100 shadow-sm hover:shadow-xl transition-all group flex flex-col relative cursor-pointer" onclick='openPersonalize(<?php echo json_encode($item); ?>)'>
                        <div class="aspect-square relative overflow-hidden bg-white p-6">
                             <img src="<?php echo $item_img; ?>" class="w-full h-full object-contain group-hover:scale-110 transition-transform duration-500">
                        </div>
                        <div class="p-8 flex-1 flex flex-col text-center">
                            <h3 class="kfc-font text-xl md:text-2xl text-gray-900 leading-tight uppercase italic mb-6"><?php echo $item['Item_Name']; ?></h3>
                            <div class="mt-auto">
                                <span class="text-lg font-bold text-gray-600 block mb-6">₱<?php echo number_format($item['Item_Price'], 2); ?></span>
                                <button onclick='event.stopPropagation(); openPersonalize(<?php echo json_encode($item); ?>)' class="w-full bg-[#E4002B] text-white py-4 rounded-xl shadow-lg shadow-red-100 hover:bg-zinc-900 transition-all flex items-center justify-center gap-3 group/btn">
                                    <span class="text-[10px] font-black uppercase tracking-widest italic">Add to Bucket</span>
                                    <svg class="w-4 h-4 group-hover/btn:rotate-90 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>

            <?php elseif($tab == 'track'): ?>
                 <header class="mb-10">
                    <h1 class="kfc-font text-4xl text-gray-900 italic">TRACK MY CHICKEN</h1>
<?php if(isset($_GET['ordered'])): ?>
    <div class="mt-4 bg-red-50 text-[#E4002B] p-4 rounded-2xl border border-red-100 font-black uppercase tracking-widest text-[9px] flex items-center gap-3">
        <span class="w-1.5 h-1.5 bg-[#E4002B] rounded-full"></span>
        Bucket secured! We are preparing it now.
    </div>
<?php endif; ?>
                 </header>
                 <div class="space-y-6" id="order-tracking-list">
                    <?php while($order = $active_orders->fetch_assoc()): ?>
                    <div class="bg-white p-10 rounded-[3rem] shadow-xl border border-gray-100 flex flex-col md:flex-row gap-10 order-card" data-order-id="<?php echo $order['Order_ID']; ?>" data-status="<?php echo $order['Order_Status']; ?>">
                        <div class="flex-1">
                            <div class="flex items-center gap-4 mb-4">
                                <span class="text-xs font-black text-[#E4002B] uppercase tracking-widest border border-red-50 border-double p-2 bg-red-50 rounded-lg">#<?php echo htmlspecialchars($order['Order_Num'] ?? '00000'); ?></span>
                                <span class="text-xs font-black text-gray-400 uppercase tracking-widest"><?php echo htmlspecialchars($order['Brnch_Name'] ?? 'General Branch'); ?></span>
                            </div>
                            <h2 class="kfc-font text-5xl text-gray-900 mb-8 italic uppercase status-text"><?php echo $order['Order_Status'] ?? 'Processing'; ?></h2>
                            
                            <!-- Tracking Bar -->
                            <div class="flex items-center gap-2 mb-8 tracking-bar">
                                <div class="flex-1 h-3 bg-red-500 rounded-full"></div>
                                <div class="flex-1 h-3 <?php echo in_array($order['Order_Status'] ?? '', ['Preparing', 'Cooked', 'Ready for Pickup', 'Out for Delivery']) ? 'bg-red-500' : 'bg-gray-100'; ?> rounded-full"></div>
                                <div class="flex-1 h-3 <?php echo in_array($order['Order_Status'] ?? '', ['Cooked', 'Ready for Pickup', 'Out for Delivery']) ? 'bg-red-500' : 'bg-gray-100'; ?> rounded-full"></div>
                                <div class="flex-1 h-3 <?php echo in_array($order['Order_Status'] ?? '', ['Ready for Pickup', 'Out for Delivery']) ? 'bg-red-500' : 'bg-gray-100'; ?> rounded-full"></div>
                                <div class="flex-1 h-3 <?php echo ($order['Order_Status'] ?? '') == 'Out for Delivery' ? 'bg-red-500' : 'bg-gray-100'; ?> rounded-full"></div>
                            </div>

                            <p class="text-sm font-bold text-gray-400 uppercase tracking-widest italic status-hint"><?php 
                                if(($order['Order_Status'] ?? '') == 'Received') echo "Chef is checking the kitchen...";
                                if(($order['Order_Status'] ?? '') == 'Preparing') echo "Your chicken is in the fryer!";
                                if(($order['Order_Status'] ?? '') == 'Cooked') echo "Chicken cooked! Preparing packaging!";
                                if(($order['Order_Status'] ?? '') == 'Ready for Pickup') echo "Packed and waiting for the rider.";
                                if(($order['Order_Status'] ?? '') == 'Out for Delivery') echo "The rider is on the way!";
                            ?></p>
                        </div>
                        <div class="w-full md:w-64 bg-gray-50 rounded-[2rem] p-8 flex flex-col items-center justify-center text-center">
                            <span class="text-5xl mb-4 status-emoji"><?php 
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
                <div class="max-w-6xl mx-auto italic uppercase">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
                        <div class="lg:col-span-12 mb-4">
                            <h1 class="kfc-font text-5xl text-gray-900 italic uppercase leading-none border-b-4 border-[#E4002B] pb-4 inline-block">Account Management</h1>
                        </div>
                        <!-- Profile Info -->
                        <div class="lg:col-span-5">
                            <h2 class="kfc-font text-2xl text-gray-400 italic uppercase mb-6">Profile Details</h2>
                            <div class="bg-white p-10 rounded-[3rem] border border-gray-100 shadow-2xl relative">
                                <?php if(isset($_GET['profile_success']) && empty($profile_errors)): ?>
                                    <div class="bg-green-50 text-green-600 p-5 rounded-2xl mb-8 text-[11px] font-black uppercase text-center border border-green-100 flex items-center justify-center gap-3">
                                        <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
                                        Profile Secured Successfully
                                    </div>
                                <?php endif; ?>
                                
                                <?php if(!empty($profile_errors)): ?>
                                    <div class="bg-red-50 text-red-600 p-6 rounded-2xl mb-8 text-[11px] font-bold border border-red-100 flex items-center gap-4">
                                        <div class="w-8 h-8 bg-red-500 text-white rounded-full flex items-center justify-center flex-shrink-0 animate-pulse font-black">!</div>
                                        <div class="flex-1">
                                            <p class="text-[9px] uppercase tracking-widest mb-1 font-black opacity-60">Authentication Alert:</p>
                                            <ul class="list-disc list-inside">
                                                <?php foreach($profile_errors as $e): ?>
                                                    <li><?php echo $e; ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <form method="POST" class="space-y-8" id="profile-form" onsubmit="return validateProfile()">
                                    <input type="hidden" name="update_profile" value="1">
                                    
                                    <div class="grid grid-cols-2 gap-6">
                                        <div class="space-y-2">
                                            <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest ml-1">First Name</label>
                                            <input type="text" name="fname" id="reg-fname" value="<?php echo htmlspecialchars($cust_details['Cust_Fname'] ?? ''); ?>" required 
                                                   pattern="[A-Za-z\s]+" title="Only letters and spaces allowed"
                                                   class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-6 py-4 text-sm font-black focus:bg-white focus:border-[#E4002B] transition-all outline-none">
                                        </div>
                                        <div class="space-y-2">
                                            <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest ml-1">Last Name</label>
                                            <input type="text" name="lname" id="reg-lname" value="<?php echo htmlspecialchars($cust_details['Cust_Lname'] ?? ''); ?>" required 
                                                   pattern="[A-Za-z\s]+" title="Only letters and spaces allowed"
                                                   class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-6 py-4 text-sm font-black focus:bg-white focus:border-[#E4002B] transition-all outline-none">
                                        </div>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest ml-1">Email Address</label>
                                        <input type="email" name="email" id="reg-email" value="<?php echo htmlspecialchars($cust_details['Cust_Email'] ?? ''); ?>" required class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-6 py-4 text-sm font-black focus:bg-white focus:border-[#E4002B] transition-all outline-none lowercase">
                                    </div>

                                    <div class="space-y-2">
                                        <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest ml-1">Contact Number (11 Digits)</label>
                                        <input type="text" name="phone" id="reg-phone" value="<?php echo htmlspecialchars($cust_details['Cust_Phone'] ?? ''); ?>" required 
                                               pattern="[0-9]{11}" maxlength="11" title="Exactly 11 digits (e.g. 09171234567)"
                                               class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-6 py-4 text-sm font-black focus:bg-white focus:border-[#E4002B] transition-all outline-none">
                                    </div>

                                    <div class="space-y-2">
                                        <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest ml-1">Update Security Key</label>
                                        <div class="relative">
                                            <input type="password" name="new_password" id="reg-pass" placeholder="••••••••" class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-6 py-4 text-sm font-black focus:bg-white focus:border-[#E4002B] transition-all outline-none pr-12">
                                            <button type="button" onclick="togglePass()" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-300 hover:text-[#E4002B] transition-colors">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div id="profile-js-error" class="hidden bg-red-50 text-red-500 p-5 rounded-2xl text-[11px] font-black uppercase tracking-widest border border-red-100 flex items-center gap-3">
                                        <span class="w-1.5 h-1.5 bg-red-500 rounded-full animate-ping"></span>
                                        <span id="profile-js-error-text"></span>
                                    </div>

                                    <button type="submit" class="w-full bg-zinc-900 text-white py-6 rounded-3xl kfc-font text-3xl italic uppercase tracking-widest shadow-2xl shadow-zinc-200 hover:bg-[#E4002B] transition-all transform active:scale-95">Update Profile</button>
                                </form>
                            </div>
                        </div>

                        <!-- Address Modal (Restored) -->
                        <div id="addr-modal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-[1000] flex items-center justify-center p-6">
                            <div class="bg-white rounded-[3rem] w-full max-w-2xl overflow-hidden shadow-2xl relative">
                                <div class="h-3 bg-[#E4002B] w-full"></div>
                                <button onclick="document.getElementById('addr-modal').classList.add('hidden')" class="absolute top-8 right-10 text-gray-400 hover:text-red-500 transition-colors font-black text-sm">✕ ESC</button>
                                <div class="p-12">
                                    <h2 id="addr-modal-title" class="kfc-font text-4xl italic uppercase mb-2">My Delivery Spot</h2>
                                    <p class="text-gray-400 text-[10px] font-black uppercase tracking-widest mb-8">Save your location for faster bucket drops</p>
                                    
                                    <div id="addr-js-error" class="hidden bg-red-50 text-red-500 p-4 rounded-2xl mb-6 text-[10px] font-black uppercase tracking-widest border border-red-100">
                                        <span id="addr-js-error-text"></span>
                                    </div>

                                    <form method="POST" action="customer_home.php?tab=profile" onsubmit="return validateAddress()" class="grid grid-cols-2 gap-6">
                                        <input type="hidden" name="addr_action" id="addr-modal-action" value="add">
                                        <input type="hidden" name="address_id" id="addr-modal-id">
                                        
                                        <div class="col-span-2">
                                            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 mb-2">Address Label (e.g. Home / Work)</label>
                                            <input type="text" name="label" id="addr-modal-label" required class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-6 py-4 text-sm font-black focus:bg-white focus:border-[#E4002B] transition-all outline-none">
                                        </div>
                                        
                                        <div class="col-span-2">
                                            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 mb-2">Street / House No.</label>
                                            <input type="text" name="street" id="addr-modal-street" required class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-6 py-4 text-sm font-black focus:bg-white focus:border-[#E4002B] transition-all outline-none">
                                        </div>

                                        <div>
                                            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 mb-2">Barangay</label>
                                            <input type="text" name="brgy" id="addr-modal-brgy" required class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-6 py-4 text-sm font-black focus:bg-white focus:border-[#E4002B] transition-all outline-none">
                                        </div>

                                        <div>
                                            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 mb-2">City</label>
                                            <input type="text" name="city" id="addr-modal-city" required class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-6 py-4 text-sm font-black focus:bg-white focus:border-[#E4002B] transition-all outline-none">
                                        </div>

                                        <div class="col-span-2 pt-4">
                                            <label class="flex items-center gap-3 cursor-pointer group">
                                                <input type="checkbox" name="is_default" id="addr-modal-default" value="Y" class="w-6 h-6 rounded-lg accent-[#E4002B]">
                                                <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest group-hover:text-gray-900 transition-colors">Set as my primary delivery address</span>
                                            </label>
                                        </div>

                                        <div class="col-span-2 pt-4">
                                            <button type="submit" id="addr-modal-submit" class="w-full bg-black text-white py-6 rounded-3xl kfc-font text-2xl italic uppercase tracking-widest hover:bg-[#E4002B] transition-all shadow-xl shadow-gray-100">Save Location</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Addresses -->
                        <div class="lg:col-span-7">
                            <header class="mb-6 flex justify-between items-end">
                                <h2 class="kfc-font text-2xl text-gray-400 italic uppercase">Delivery Locations</h2>
                                <button onclick="openAddAddress()" class="bg-black text-white px-8 py-4 rounded-2xl text-[10px] font-black uppercase tracking-[0.2em] hover:bg-[#E4002B] transition-all shadow-xl shadow-gray-200 mb-2">New Address</button>
                            </header>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                <?php while($addr = $addr_result->fetch_assoc()): ?>
                                <div class="bg-white p-10 rounded-[3.5rem] border-2 group transition-all duration-500 <?php echo $addr['Addr_IsDflt'] == 'Y' ? 'border-[#E4002B] shadow-2xl shadow-red-50' : 'border-gray-50 hover:border-gray-200 shadow-sm'; ?> relative flex flex-col h-full">
                                    <?php if($addr['Addr_IsDflt'] == 'Y'): ?>
                                        <div class="absolute -top-4 -right-2 bg-zinc-900 text-white text-[9px] font-black px-4 py-2 rounded-xl uppercase tracking-widest italic shadow-lg">Primary</div>
                                    <?php endif; ?>
                                    
                                    <div class="flex-1">
                                        <div class="w-14 h-14 bg-gray-50 rounded-2xl flex items-center justify-center text-2xl mb-6 group-hover:scale-110 transition-transform duration-500">
                                            <?php echo $addr['Addr_Label'] == 'Home' ? '🏠' : ($addr['Addr_Label'] == 'Office' ? '🏢' : '📍'); ?>
                                        </div>
                                        <h3 class="kfc-font text-3xl mb-2 italic uppercase"><?php echo $addr['Addr_Label']; ?></h3>
                                        <p class="text-[12px] font-bold text-gray-400 leading-relaxed group-hover:text-gray-600 transition-colors uppercase tracking-wider mb-8">
                                            <?php echo $addr['Addr_Street']; ?>, <?php echo $addr['Addr_Brgy']; ?><br>
                                            <span class="text-zinc-900"><?php echo $addr['Addr_City']; ?></span>
                                        </p>
                                    </div>

                                    <div class="flex gap-6 border-t border-gray-50 pt-8 mt-2">
                                        <button onclick="editAddress(<?php echo htmlspecialchars(json_encode($addr), ENT_QUOTES, 'UTF-8'); ?>)" class="text-[11px] font-black uppercase text-gray-400 hover:text-[#E4002B] transition-colors italic tracking-widest flex items-center gap-2">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            Modify
                                        </button>
                                        <a href="?tab=profile&delete_address=<?php echo $addr['Addr_ID']; ?>" onclick="return confirm('Secure this bucket spot removal?')" class="text-[11px] font-black uppercase text-gray-400 hover:text-[#E4002B] transition-colors italic tracking-widest flex items-center gap-2">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            Remove
                                        </a>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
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
                <form method="POST" id="p-form" onsubmit="return validatePersonalization()">
                    <input type="hidden" name="add_to_cart" value="1">
                    <input type="hidden" name="item_id" id="p-id">
                    <input type="hidden" name="item_name" id="p-name-hidden">
                    <input type="hidden" name="item_price" id="p-price-hidden">
                    <input type="hidden" name="item_image" id="p-image-hidden">
                    
                    <h2 class="kfc-font text-5xl italic uppercase mb-2 tracking-tighter" id="p-name">Product Name</h2>
                    <p class="text-[#E4002B] text-2xl font-black mb-8 italic" id="p-price">₱0.00</p>
                    
                    <div id="p-validation-error" class="hidden bg-red-50 text-red-500 p-4 rounded-2xl mb-6 text-[10px] font-black uppercase tracking-widest border border-red-100 flex items-center gap-3">
                        <span class="w-1.5 h-1.5 bg-red-500 rounded-full"></span>
                        <span id="p-error-text">Please complete all required selections</span>
                    </div>

                    <div class="space-y-10">
                        <!-- Recipe Selection -->
                        <div id="recipe-section">
                            <h3 class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-6 flex justify-between items-center group">
                                <span class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-[#E4002B] rounded-full"></span>
                                    1. Select Recipe
                                </span>
                                <span class="bg-red-50 text-[#E4002B] px-2 py-1 rounded text-[8px] font-black italic">REQUIRED</span>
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
                            <h3 id="sides-label" class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-6 flex justify-between items-center">
                                <span class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-[#E4002B] rounded-full"></span>
                                    <span id="sides-text">2. Select Fixins</span>
                                </span>
                                <span class="bg-red-50 text-[#E4002B] px-2 py-1 rounded text-[8px] font-black italic">REQUIRED</span>
                            </h3>
                            <div id="sides-options" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <!-- Dynamically populated via JS -->
                            </div>
                        </div>

                        <!-- Drinks Selection -->
                        <div id="drinks-section">
                            <h3 class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-6 flex justify-between items-center">
                                <span class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-[#E4002B] rounded-full"></span>
                                    3. Select Drink
                                </span>
                                <span class="bg-red-50 text-[#E4002B] px-2 py-1 rounded text-[8px] font-black italic">REQUIRED</span>
                            </h3>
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

    <?php include __DIR__ . '/footer.php'; ?>

    <script>
        const customizationRules = {
            'buckets': { limit: 2, sides_per_pc: 0 },
            'chicken-meals': { limit: 1, sides_per_pc: 1 },
            'fully-loaded': { limit: 1, sides_per_pc: 1 }
        };
        const fixinsList = ['Mashed Potato', 'Buttered Corn', 'Crispy Fries', 'Mushroom Soup', 'Coleslaw'];
        let currentLimit = 1;

        function enforceLimit(checkbox) {
            const checkedCount = document.querySelectorAll('.side-checkbox:checked').length;
            if (checkedCount > currentLimit) {
                checkbox.checked = false;
            }
        }

        function validatePersonalization() {
            const errorBox = document.getElementById('p-validation-error');
            const errorText = document.getElementById('p-error-text');
            errorBox.classList.add('hidden');

            const recipeVisible = document.getElementById('recipe-section').style.display !== 'none';
            if (recipeVisible) {
                const recipeChecked = document.querySelector('input[name="recipe"]:checked');
                if (!recipeChecked) {
                    showPError("Please select a recipe (Original or Hot & Crispy)");
                    return false;
                }
            }

            const sidesVisible = document.getElementById('sides-section').style.display !== 'none';
            if (sidesVisible) {
                const sidesChecked = document.querySelectorAll('input[name="sides[]"]:checked');
                if (sidesChecked.length < currentLimit) {
                    showPError(`Please select exactly ${currentLimit} fixin(s)`);
                    return false;
                }
            }

            const drinksVisible = document.getElementById('drinks-section').style.display !== 'none';
            if (drinksVisible) {
                const drinksChecked = document.querySelector('input[name="drinks[]"]:checked');
                if (!drinksChecked) {
                    showPError("Please select a drink");
                    return false;
                }
            }

            return true;
        }

        function showPError(msg) {
            const errorBox = document.getElementById('p-validation-error');
            const errorText = document.getElementById('p-error-text');
            errorText.innerText = msg;
            errorBox.classList.remove('hidden');
            document.querySelector('.flex-1.p-10.overflow-y-auto').scrollTo({ top: 0, behavior: 'smooth' });
        }

        function openPersonalize(item) {
            document.getElementById('p-validation-error').classList.add('hidden');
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
            document.getElementById('sides-text').innerText = `2. Select Fixins (${currentLimit})`;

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

        // Poll for order updates
        async function syncOrders() {
            const trackTab = new URLSearchParams(window.location.search).get('tab') === 'track';
            if (!trackTab) return;

            try {
                const res = await fetch('api_sync_orders.php');
                const data = await res.json();
                if (data.orders) {
                    let needsReload = false;
                    const existingOrders = document.querySelectorAll('.order-card');
                    
                    if (data.orders.length !== existingOrders.length) {
                        needsReload = true;
                    } else {
                        data.orders.forEach(o => {
                            const card = document.querySelector(`.order-card[data-order-id="${o.Order_ID}"]`);
                            if (!card || card.dataset.status !== o.Order_Status) {
                                needsReload = true;
                            }
                        });
                    }

                    if (needsReload) {
                        window.location.reload();
                    }
                }
            } catch (err) {
                console.error('Sync failed:', err);
            }
        }

        setInterval(syncOrders, 5000);

        function togglePass() {
            const p = document.getElementById('reg-pass');
            p.type = p.type === 'password' ? 'text' : 'password';
        }

        function validateProfile() {
            const fname = document.getElementById('reg-fname').value.trim();
            const lname = document.getElementById('reg-lname').value.trim();
            const email = document.getElementById('reg-email').value.trim();
            const phone = document.getElementById('reg-phone').value.trim();
            const pass = document.getElementById('reg-pass').value;
            const errBox = document.getElementById('profile-js-error');
            const errText = document.getElementById('profile-js-error-text');
            errBox.classList.add('hidden');

            if (!fname || !lname || !email || !phone) {
                errText.innerText = "All fields are required except security key.";
                errBox.classList.remove('hidden');
                return false;
            }

            if (!/^[a-zA-Z\s]+$/.test(fname)) {
                errText.innerText = "First name must ONLY contain letters and spaces.";
                errBox.classList.remove('hidden');
                return false;
            }

            if (!/^[a-zA-Z\s]+$/.test(lname)) {
                errText.innerText = "Last name must ONLY contain letters and spaces.";
                errBox.classList.remove('hidden');
                return false;
            }

            if (/[0-9]/.test(fname) || /[0-9]/.test(lname)) {
                errText.innerText = "Names cannot contain numbers.";
                errBox.classList.remove('hidden');
                return false;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                errText.innerText = "Please enter a valid email address.";
                errBox.classList.remove('hidden');
                return false;
            }

            if (!/^[0-9]{11}$/.test(phone)) {
                errText.innerText = "Phone number must be exactly 11 digits (e.g., 09171234567).";
                errBox.classList.remove('hidden');
                return false;
            }

            if (pass && pass.length < 6) {
                errText.innerText = "Security key must be at least 6 characters.";
                errBox.classList.remove('hidden');
                return false;
            }

            return true;
        }

        function validateAddress() {
            const label = document.getElementById('addr-modal-label').value.trim();
            const street = document.getElementById('addr-modal-street').value.trim();
            const brgy = document.getElementById('addr-modal-brgy').value.trim();
            const city = document.getElementById('addr-modal-city').value.trim();
            const errBox = document.getElementById('addr-js-error');
            const errText = document.getElementById('addr-js-error-text');
            
            errBox.classList.add('hidden');

            if (!label || !street || !brgy || !city) {
                errText.innerText = "All location fields are mandatory.";
                errBox.classList.remove('hidden');
                return false;
            }
            return true;
        }

        function editAddress(addr) {
            console.log("Editing address:", addr);
            document.getElementById('addr-js-error').classList.add('hidden');
            document.getElementById('addr-modal-title').innerText = 'Modify Address';
            
            const actionField = document.getElementById('addr-modal-action');
            if (actionField) actionField.value = 'update';
            
            const idField = document.getElementById('addr-modal-id');
            if (idField) idField.value = addr.Addr_ID;
            
            document.getElementById('addr-modal-label').value = addr.Addr_Label || '';
            document.getElementById('addr-modal-street').value = addr.Addr_Street || '';
            document.getElementById('addr-modal-brgy').value = addr.Addr_Brgy || '';
            document.getElementById('addr-modal-city').value = addr.Addr_City || '';
            
            const defCheckbox = document.getElementById('addr-modal-default');
            if (defCheckbox) defCheckbox.checked = (addr.Addr_IsDflt === 'Y');
            
            const submitBtn = document.getElementById('addr-modal-submit');
            if (submitBtn) submitBtn.innerText = 'Update Location';
            
            document.getElementById('addr-modal').classList.remove('hidden');
        }

        function openAddAddress() {
            document.getElementById('addr-js-error').classList.add('hidden');
            document.getElementById('addr-modal-title').innerText = 'Register New Address';
            
            const actionField = document.getElementById('addr-modal-action');
            if (actionField) actionField.value = 'add';
            
            const idField = document.getElementById('addr-modal-id');
            if (idField) idField.value = '';
            
            document.getElementById('addr-modal-label').value = '';
            document.getElementById('addr-modal-street').value = '';
            document.getElementById('addr-modal-brgy').value = '';
            document.getElementById('addr-modal-city').value = '';
            
            const defCheckbox = document.getElementById('addr-modal-default');
            if (defCheckbox) defCheckbox.checked = false;
            
            const submitBtn = document.getElementById('addr-modal-submit');
            if (submitBtn) submitBtn.innerText = 'Save Location';
            
            document.getElementById('addr-modal').classList.remove('hidden');
        }
    </script>
