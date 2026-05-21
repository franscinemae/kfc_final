<?php
require_once __DIR__ . '/auth.php';
global $PAGE_ASSETS, $ITEM_PICS_MAP;

checkRole(['Branch Manager', 'Admin']);

// Support Admin viewing specific branch
if ($_SESSION['role'] === 'Admin' && isset($_GET['branch_id'])) {
    $_SESSION['branch_id'] = (int)$_GET['branch_id'];
    $bn = executeQuery("SELECT Brnch_Name FROM BRANCH WHERE Brnch_ID = " . $_SESSION['branch_id'])->fetch_assoc()['Brnch_Name'];
    $_SESSION['branch_name'] = $bn;
}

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
    
    // Mark Rider as Busy immediately
    executeQuery("UPDATE STAFF SET Staff_Status = 'Busy' WHERE Staff_ID = $rider_id");
    
    header("Location: manager_dashboard.php?tab=dispatch&dispatched=1");
    exit();
}

// Handle Handover to Rider
if (isset($_POST['handover_rider'])) {
    $order_id = (int)$_POST['order_id'];
    executeQuery("UPDATE `ORDER` SET Order_Status = 'out for delivery' WHERE Order_ID = $order_id");
    executeQuery("INSERT INTO ORDER_STATUS_LOG (Log_Order_ID, Log_Status) VALUES ($order_id, 'out for delivery')");
    executeQuery("UPDATE DELIVERY SET Dlvry_Status = 'In Transit' WHERE Dlvry_Order_ID = $order_id");
    header("Location: manager_dashboard.php?tab=dispatch&handed_over=1");
    exit();
}

// Handle Status Updates
if (isset($_GET['update_status']) && isset($_GET['order_id'])) {
    $new_status = strtolower($_GET['update_status']);
    $order_id = (int)$_GET['order_id'];
    executeQuery("UPDATE `ORDER` SET Order_Status = '$new_status' WHERE Order_ID = $order_id AND Order_Brnch_ID = " . $_SESSION['branch_id']);
    executeQuery("INSERT INTO ORDER_STATUS_LOG (Log_Order_ID, Log_Status) VALUES ($order_id, '$new_status')");
    header("Location: manager_dashboard.php");
    exit();
}

// Handle Staff Onboarding
if (isset($_POST['onboard_staff'])) {
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone'] ?? '');
    
    // Server-side validation
    if (!preg_match("/^[A-Za-z\s\-]+$/", $fname)) {
        header("Location: manager_dashboard.php?tab=staff&error=invalid_fname");
        exit();
    }
    if (!preg_match("/^[A-Za-z\s\-]+$/", $lname)) {
        header("Location: manager_dashboard.php?tab=staff&error=invalid_lname");
        exit();
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: manager_dashboard.php?tab=staff&error=invalid_email");
        exit();
    }
    if (!empty($phone)) {
        $phone_clean = preg_replace("/[^0-9]/", "", $phone);
        if (strlen($phone_clean) !== 11) {
            header("Location: manager_dashboard.php?tab=staff&error=invalid_phone");
            exit();
        }
        $phone = $phone_clean;
    } else {
        $phone = '09' . rand(100000000, 999999999);
    }
    
    $fname = safeEscape($fname);
    $lname = safeEscape($lname);
    $email = safeEscape($email);
    $phone = safeEscape($phone);
    
    $password_raw = $_POST['password'];
    $pass_hash = password_hash($password_raw, PASSWORD_DEFAULT);
    
    $role_id = (int)$_POST['role_id'];
    $date = date('Y-m-d');
    $current_branch_id = $_SESSION['branch_id'];
    // Staff/Riders created by the manager or admin do not need admin approval, set them active/available directly.
    $status = ($role_id === 4) ? 'Available' : 'Active';
    
    $check_email = executeQuery("SELECT * FROM STAFF WHERE Staff_Email = '$email'");
    if ($check_email && $check_email->num_rows > 0) {
        header("Location: manager_dashboard.php?tab=staff&error=exists");
        exit();
    }
    
    $sql = "INSERT INTO STAFF (Staff_Brnch_ID, Staff_Role_ID, Staff_Fname, Staff_Lname, Staff_Email, Staff_Phone, Staff_PassHash, Staff_RegisDate, Staff_Status) 
            VALUES ($current_branch_id, $role_id, '$fname', '$lname', '$email', '$phone', '$pass_hash', '$date', '$status')";
    executeQuery($sql);
    header("Location: manager_dashboard.php?tab=staff&onboarded=1");
    exit();
}

// Handle Staff Update
if (isset($_POST['update_staff'])) {
    $id = (int)$_POST['staff_id'];
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role_id = (int)$_POST['role_id'];
    $branch_id = $_SESSION['branch_id'];
    
    // Server-side validation
    if (!preg_match("/^[A-Za-z\s\-]+$/", $fname)) {
        header("Location: manager_dashboard.php?tab=staff&error=invalid_fname");
        exit();
    }
    if (!preg_match("/^[A-Za-z\s\-]+$/", $lname)) {
        header("Location: manager_dashboard.php?tab=staff&error=invalid_lname");
        exit();
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: manager_dashboard.php?tab=staff&error=invalid_email");
        exit();
    }
    if (!empty($phone)) {
        $phone_clean = preg_replace("/[^0-9]/", "", $phone);
        if (strlen($phone_clean) !== 11) {
            header("Location: manager_dashboard.php?tab=staff&error=invalid_phone");
            exit();
        }
        $phone = $phone_clean;
    }
    
    $fname = safeEscape($fname);
    $lname = safeEscape($lname);
    $email = safeEscape($email);
    $phone = safeEscape($phone);
    
    // Check email uniqueness except current staff
    $check_email = executeQuery("SELECT * FROM STAFF WHERE Staff_Email = '$email' AND Staff_ID != $id");
    if ($check_email && $check_email->num_rows > 0) {
        header("Location: manager_dashboard.php?tab=staff&error=exists");
        exit();
    }
    
    $sql = "UPDATE STAFF SET Staff_Fname='$fname', Staff_Lname='$lname', Staff_Email='$email', Staff_Phone='$phone', Staff_Role_ID=$role_id WHERE Staff_ID=$id AND Staff_Brnch_ID=$branch_id";
    
    if (!empty($_POST['password'])) {
        $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql = "UPDATE STAFF SET Staff_Fname='$fname', Staff_Lname='$lname', Staff_Email='$email', Staff_Phone='$phone', Staff_Role_ID=$role_id, Staff_PassHash='$hashed' WHERE Staff_ID=$id AND Staff_Brnch_ID=$branch_id";
    }
    
    executeQuery($sql);
    header("Location: manager_dashboard.php?tab=staff&updated=1");
    exit();
}

// Handle Approve Rider
if (isset($_GET['approve_rider'])) {
    $sid = (int)$_GET['approve_rider'];
    $bid = (int)$_SESSION['branch_id'];
    $staff_res = executeQuery("SELECT Staff_Role_ID FROM STAFF WHERE Staff_ID = $sid");
    if ($staff_res && $staff_res->num_rows > 0) {
        $staff = $staff_res->fetch_assoc();
        $status_to_set = ($staff['Staff_Role_ID'] == 4) ? 'Available' : 'Active';
        executeQuery("UPDATE STAFF SET Staff_Status = '$status_to_set' WHERE Staff_ID = $sid AND Staff_Brnch_ID = $bid");
    }
    header("Location: manager_dashboard.php?tab=staff&approved=1");
    exit();
}

// Handle Dismiss Issue
if (isset($_GET['dismiss_issue'])) {
    $did = (int)$_GET['dismiss_issue'];
    executeQuery("UPDATE DELIVERY SET Dlvry_IssueRrpt = 'N' WHERE Dlvry_ID = $did");
    header("Location: manager_dashboard.php");
    exit();
}

// Handle Request Revoke Staff
if (isset($_GET['revoke_staff'])) {
    $sid = (int)$_GET['revoke_staff'];
    if ($_SESSION['role'] === 'Admin' || $_SESSION['role'] === 'Branch Manager') {
        $branch_filter = ($_SESSION['role'] === 'Admin') ? "" : " AND Staff_Brnch_ID = " . $_SESSION['branch_id'];
        try {
            executeQuery("DELETE FROM STAFF WHERE Staff_ID = $sid" . $branch_filter);
        } catch (Exception $e) {
            // Soft delete if the staff has database links or order history
            executeQuery("UPDATE STAFF SET Staff_Status = 'Deactivated' WHERE Staff_ID = $sid" . $branch_filter);
        }
        header("Location: manager_dashboard.php?tab=staff&deleted=1");
    } else {
        // Fallback or request if any other role
        executeQuery("UPDATE STAFF SET Staff_Status = 'Deactivated' WHERE Staff_ID = $sid AND Staff_Brnch_ID = " . $_SESSION['branch_id']);
        header("Location: manager_dashboard.php?tab=staff&deleted=1");
    }
    exit();
}

// Handle Feedback Response
if (isset($_POST['respond_feedback'])) {
    $fdbk_id = (int)$_POST['feedback_id'];
    $notes = safeEscape($_POST['notes']);
    executeQuery("UPDATE FEEDBACK SET Fdbk_Notes = '$notes', Fdbk_Status = 'Resolved' WHERE Fdbk_ID = $fdbk_id");
    header("Location: manager_dashboard.php?tab=feedback&saved=1");
    exit();
}

// Handle Weather Toggle
if (isset($_POST['toggle_weather'])) {
    $void = (int)$_POST['weather_void'];
    executeQuery("UPDATE BRANCH SET Brnch_Weather_Void = $void WHERE Brnch_ID = " . $_SESSION['branch_id']);
    header("Location: manager_dashboard.php?weather_updated=1");
    exit();
}

// Handle Add Menu Item (Manager)
if (isset($_POST['add_menu_item'])) {
    global $PAGE_ASSETS, $conn;
    $branch_id = (int)$_SESSION['branch_id'];
    $name = safeEscape($_POST['name']);
    $category = safeEscape($_POST['category']);
    $desc = safeEscape($_POST['desc']);
    $price = (float)$_POST['price'];
    $image = safeEscape($_POST['image']);
    
    $req_recipe = isset($_POST['req_recipe']) ? 'Y' : 'N';
    $req_sides = isset($_POST['req_sides']) ? 'Y' : 'N';
    $req_drinks = isset($_POST['req_drinks']) ? 'Y' : 'N';
    
    $sql = "INSERT INTO MENU_ITEM (Item_Name, Item_Categ, Item_Desc, Item_Price, Item_IsAvail, Item_Image, Item_Req_Recipe, Item_Req_Sides, Item_Req_Drinks, Item_Brnch_ID) 
            VALUES ('$name', '$category', '$desc', $price, 'Y', '', '$req_recipe', '$req_sides', '$req_drinks', $branch_id)";
    executeQuery($sql);
    $new_id = $conn->insert_id;
    
    // Handle File Upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_extension = pathinfo($_FILES["image_file"]["name"], PATHINFO_EXTENSION);
        $file_name = "item_" . $new_id . "_" . time() . "." . $file_extension;
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["image_file"]["tmp_name"], $target_file)) {
            $image = $target_file;
        }
    }

    if (empty($image)) {
        $image = $GLOBALS['PAGE_ASSETS']['fallback_img'];
    }
    
    executeQuery("UPDATE MENU_ITEM SET Item_Image = '$image' WHERE Item_ID = $new_id AND Item_Brnch_ID = $branch_id");
    header("Location: manager_dashboard.php?tab=menu&added=1");
    exit();
}

// Handle Update Menu Item (Manager)
if (isset($_POST['update_menu_item'])) {
    global $PAGE_ASSETS, $conn;
    $id = (int)$_POST['item_id'];
    $branch_id = (int)$_SESSION['branch_id'];
    $name = safeEscape($_POST['name']);
    $category = safeEscape($_POST['category']);
    $desc = safeEscape($_POST['desc']);
    $price = (float)$_POST['price'];
    $image = safeEscape($_POST['image']);
    
    $req_recipe = isset($_POST['req_recipe']) ? 'Y' : 'N';
    $req_sides = isset($_POST['req_sides']) ? 'Y' : 'N';
    $req_drinks = isset($_POST['req_drinks']) ? 'Y' : 'N';
    
    // Handle File Upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_extension = pathinfo($_FILES["image_file"]["name"], PATHINFO_EXTENSION);
        $file_name = "item_" . $id . "_" . time() . "." . $file_extension;
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["image_file"]["tmp_name"], $target_file)) {
            $image = $target_file;
        }
    }
    
    if (empty($image)) {
        // preserve old if not provided
        $old_q = executeQuery("SELECT Item_Image FROM MENU_ITEM WHERE Item_ID = $id AND Item_Brnch_ID = $branch_id");
        $old_item = $old_q ? $old_q->fetch_assoc() : null;
        $image = $old_item['Item_Image'] ?? $GLOBALS['PAGE_ASSETS']['fallback_img'];
    }
    
    $sql = "UPDATE MENU_ITEM SET Item_Name='$name', Item_Categ='$category', Item_Desc='$desc', Item_Price=$price, Item_Image='$image', Item_Req_Recipe='$req_recipe', Item_Req_Sides='$req_sides', Item_Req_Drinks='$req_drinks' WHERE Item_ID=$id AND Item_Brnch_ID=$branch_id";
    executeQuery($sql);
    header("Location: manager_dashboard.php?tab=menu&updated=1");
    exit();
}

// Handle Delete Menu Item (Manager)
if (isset($_GET['delete_item'])) {
    $iid = (int)$_GET['delete_item'];
    $branch_id = (int)$_SESSION['branch_id'];
    try {
        executeQuery("DELETE FROM MENU_ITEM WHERE Item_ID = $iid AND Item_Brnch_ID = $branch_id");
    } catch (Exception $e) {
        // Soft delete if it has dependency like order history
        executeQuery("UPDATE MENU_ITEM SET Item_IsAvail = 'D' WHERE Item_ID = $iid AND Item_Brnch_ID = $branch_id");
    }
    header("Location: manager_dashboard.php?tab=menu&deleted=1");
    exit();
}

// Handle Toggle Menu Availability
if (isset($_GET['toggle_item'])) {
    $iid = (int)$_GET['toggle_item'];
    $status = $_GET['status'] == 'Y' ? 'N' : 'Y';
    $branch_id = (int)$_SESSION['branch_id'];
    executeQuery("UPDATE MENU_ITEM SET Item_IsAvail = '$status' WHERE Item_ID = $iid AND Item_Brnch_ID = $branch_id");
    header("Location: manager_dashboard.php?tab=menu");
    exit();
}

$branch_id = $_SESSION['branch_id'];
$branch_q = executeQuery("SELECT * FROM BRANCH WHERE Brnch_ID = $branch_id");
$branch = $branch_q->fetch_assoc();

// Fetch stats for branch
$sales_q = executeQuery("SELECT SUM(Order_TotalAmt) as total FROM `ORDER` WHERE Order_Status != 'Cancelled' AND Order_Brnch_ID = $branch_id AND DATE(Order_DateTime) = CURDATE()");
$sales = $sales_q->fetch_assoc()['total'] ?? 0;

// Active Tickets
$active_tickets_q = executeQuery("SELECT COUNT(*) as c FROM `ORDER` WHERE Order_Brnch_ID = $branch_id AND LOWER(Order_Status) IN ('received', 'preparing', 'cooked', 'ready for pickup', 'waiting for pick up', 'out for delivery')");
$active_tickets = $active_tickets_q->fetch_assoc()['c'] ?? 0;

// Avg Prep Time (in minutes)
$prep_time_q = executeQuery("
    SELECT AVG(TIMESTAMPDIFF(MINUTE, l1.Log_DateTime, l2.Log_DateTime)) as avg_time
    FROM ORDER_STATUS_LOG l1
    JOIN ORDER_STATUS_LOG l2 ON l1.Log_Order_ID = l2.Log_Order_ID
    JOIN `ORDER` o ON l1.Log_Order_ID = o.Order_ID
    WHERE o.Order_Brnch_ID = $branch_id
    AND LOWER(l1.Log_Status) = 'received'
    AND LOWER(l2.Log_Status) IN ('ready for pickup', 'waiting for pick up')
");
$avg_prep_time = $prep_time_q->fetch_assoc()['avg_time'] ?? 0;

// Avg Customer Satisfaction
$satisfaction_q = executeQuery("
    SELECT AVG(f.Fdbk_Rating) as avg_rating
    FROM FEEDBACK f
    JOIN `ORDER` o ON f.Fdbk_Order_ID = o.Order_ID
    WHERE o.Order_Brnch_ID = $branch_id
");
$avg_satisfaction = $satisfaction_q->fetch_assoc()['avg_rating'] ?? 0;

$orders_q = executeQuery("SELECT * FROM `ORDER` WHERE Order_Brnch_ID = $branch_id ORDER BY Order_DateTime DESC LIMIT 15");

// Fetch staff for branch
$staff_q = executeQuery("SELECT s.*, r.Role_Name FROM STAFF s JOIN ROLE r ON s.Staff_Role_ID = r.Role_ID WHERE s.Staff_Brnch_ID = $branch_id AND s.Staff_Status != 'Deactivated'");

$tab = $_GET['tab'] ?? 'dashboard';
global $PAGE_ASSETS, $ITEM_PICS_MAP;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC | <?php echo $branch['Brnch_Name'] ?? 'Manage'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F4F4F4; }
        .kfc-font { font-family: 'Oswald', sans-serif; }
        .card-shadow { box-shadow: 0 4px 14px rgba(0,0,0,0.06); }
    </style>
</head>
<body class="flex">
    <aside class="w-64 bg-white border-r border-gray-100 h-screen sticky top-0 flex flex-col shadow-sm">
        <div class="p-8 bg-[#E4002B] flex flex-col items-center justify-center space-y-4">
            <div class="w-14 h-14 bg-white rounded-3xl flex items-center justify-center p-3 shadow-xl transform -rotate-12">
                <img src="<?php echo $GLOBALS['PAGE_ASSETS']['logo']; ?>" class="w-full">
            </div>
            <div class="text-center">
                <span class="text-white kfc-font text-2xl tracking-tighter uppercase italic block leading-none">HQ PORTAL</span>
                <span class="text-white/60 text-[8px] font-black uppercase tracking-[0.3em] mt-1 block">Management Unit</span>
            </div>
        </div>

        <nav class="flex-1 px-4 overflow-y-auto pb-6 mt-6 scrollbar-hide">
            <div class="px-4 py-2 text-[10px] font-black text-gray-300 uppercase tracking-[0.2em] mb-2 opacity-70">Main Operations</div>
            <div class="space-y-1">
                <a href="?tab=dashboard" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'dashboard' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">📊</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">Dashboard</span>
                </a>
                <a href="?tab=dispatch" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'dispatch' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">📦</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">Dispatch</span>
                </a>
                <a href="?tab=tracking" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'tracking' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">📍</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">Live Tracking</span>
                </a>
                <a href="?tab=menu" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'menu' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">🍔</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">Store Menu</span>
                </a>
                <a href="?tab=staff" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'staff' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">👥</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">Personnel</span>
                </a>
                <a href="?tab=feedback" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'feedback' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">⭐</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">Feedbacks</span>
                </a>
            </div>

            <div class="mt-8 px-4 py-2 border-t border-gray-50">
                <p class="text-[9px] font-black text-gray-400 uppercase tracking-[0.2em] mb-4 mt-6 opacity-50">Terminal Views</p>
                <div class="space-y-3">
                    <a href="kitchen_kds.php" class="flex items-center gap-3 text-[10px] font-black text-zinc-500 hover:text-[#E4002B] uppercase tracking-widest italic group">
                        <span class="w-1.5 h-1.5 bg-zinc-200 rounded-full group-hover:bg-[#E4002B] transition-colors"></span>
                        Kitchen Hub
                    </a>
                    <a href="rider_tracker.php" class="flex items-center gap-3 text-[10px] font-black text-zinc-500 hover:text-[#E4002B] uppercase tracking-widest italic group">
                        <span class="w-1.5 h-1.5 bg-zinc-200 rounded-full group-hover:bg-[#E4002B] transition-colors"></span>
                        Fleet Map
                    </a>
                </div>
            </div>
        </nav>

        <div class="p-6 border-t border-gray-100 bg-white mt-auto">
            <div class="bg-gray-50 rounded-2xl p-4 flex items-center gap-3 mb-4 border border-gray-100/50">
                <div class="w-11 h-11 bg-amber-500 rounded-full flex items-center justify-center font-black text-xl shrink-0 border-2 border-white shadow-md text-zinc-900 overflow-hidden leading-none italic">
                    <span class="mt-0.5"><?php echo strtoupper($_SESSION['name'][0]); ?></span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] font-black text-[#E4002B] uppercase tracking-widest leading-none mb-1"><?php echo $_SESSION['role']; ?></p>
                    <p class="text-[11px] font-extrabold text-gray-900 truncate tracking-tighter uppercase italic"><?php echo strtolower($_SESSION['name']); ?></p>
                </div>
            </div>
            <a href="logout.php" class="flex items-center justify-center gap-3 bg-zinc-900 text-white w-full py-4 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-[#E4002B] transition-all shadow-lg shadow-zinc-200 active:scale-95">
                Sign Out
            </a>
        </div>
    </aside>

    <main class="flex-1 bg-[#F4F4F4]">
        <?php if($tab == 'dashboard'): ?>
        <header class="h-20 bg-white border-b border-gray-100 flex items-center justify-between px-8 sticky top-0 z-50">
            <div class="flex items-baseline gap-4">
                <h1 class="kfc-font text-3xl text-gray-900 italic tracking-tighter uppercase"><?php echo $branch['Brnch_Name']; ?></h1>
                <p class="text-[10px] text-gray-400 font-black uppercase tracking-widest italic">Store Intelligence Portal</p>
            </div>
            <div class="flex items-center space-x-6">
                <form method="POST" class="bg-gray-50 border border-gray-100 rounded-2xl px-4 py-2 flex items-center gap-4">
                    <div class="flex items-center gap-3">
                        <span class="text-lg"><?php echo (isset($branch['Brnch_Weather_Void']) && $branch['Brnch_Weather_Void']) ? '⛈️' : '☀️'; ?></span>
                        <div>
                            <p class="text-[9px] font-black uppercase text-gray-400 tracking-widest leading-none">30-Min Guarantee</p>
                            <p class="text-[11px] font-bold <?php echo (isset($branch['Brnch_Weather_Void']) && $branch['Brnch_Weather_Void']) ? 'text-amber-600' : 'text-green-600'; ?> uppercase">
                                <?php echo (isset($branch['Brnch_Weather_Void']) && $branch['Brnch_Weather_Void']) ? 'Voided' : 'Active'; ?>
                            </p>
                        </div>
                    </div>
                    <input type="hidden" name="weather_void" value="<?php echo (isset($branch['Brnch_Weather_Void']) && $branch['Brnch_Weather_Void']) ? '0' : '1'; ?>">
                    <button type="submit" name="toggle_weather" class="text-[10px] font-black uppercase <?php echo (isset($branch['Brnch_Weather_Void']) && $branch['Brnch_Weather_Void']) ? 'bg-amber-100 text-amber-700' : 'bg-zinc-200 text-zinc-700'; ?> px-3 py-1.5 rounded-lg hover:opacity-80 transition-all">
                        <?php echo (isset($branch['Brnch_Weather_Void']) && $branch['Brnch_Weather_Void']) ? 'Restore' : 'Void (Rain)'; ?>
                    </button>
                </form>

                <div class="text-right">
                    <p class="font-black text-[#E4002B] text-xl">₱<?php echo number_format($sales, 2); ?></p>
                    <p class="text-[9px] text-gray-400 uppercase font-black tracking-widest">Net Sales Today</p>
                </div>
            </div>
        </header>

        <div class="p-8 space-y-8">
                    <div class="flex justify-between items-center bg-zinc-900 text-white p-6 rounded-[2rem] shadow-xl">
                 <div class="flex items-center gap-6">
                      <div class="w-12 h-12 bg-[#E4002B] rounded-2xl flex items-center justify-center text-2xl">⚡</div>
                      <div>
                           <p class="kfc-font text-2xl uppercase italic leading-none mb-1">Live Store Analytics</p>
                           <p class="text-[9px] text-zinc-500 font-black uppercase tracking-widest">Real-time performance metering</p>
                      </div>
                 </div>
                 <?php if($_SESSION['role'] === 'Admin'): ?>
                 <a href="admin_settings.php?back=1" class="text-[10px] font-black uppercase tracking-widest border border-zinc-700 px-6 py-3 rounded-xl hover:bg-zinc-800 transition-all">← Back to HQ Admin</a>
                 <?php endif; ?>
            </div>
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-2xl card-shadow border border-gray-100">
                    <p class="text-gray-400 text-[10px] font-black uppercase tracking-widest mb-2">Active Tickets</p>
                    <p class="text-4xl font-black text-gray-900 kfc-font"><?php echo number_format($active_tickets); ?></p>
                </div>
                <div class="bg-white p-6 rounded-2xl card-shadow border border-gray-100">
                    <p class="text-gray-400 text-[10px] font-black uppercase tracking-widest mb-2">Avg Prep Time</p>
                    <p class="text-4xl font-black text-gray-900 kfc-font"><?php echo $avg_prep_time > 0 ? number_format($avg_prep_time, 1) . 'm' : '0m'; ?></p>
                </div>
                <div class="bg-white p-6 rounded-2xl card-shadow border border-gray-100">
                    <p class="text-gray-400 text-[10px] font-black uppercase tracking-widest mb-2">Customer Satisfaction</p>
                    <p class="text-4xl font-black text-amber-500 kfc-font"><?php echo $avg_satisfaction > 0 ? number_format($avg_satisfaction, 1) . '/5' : 'No Data'; ?></p>
                </div>
            </div>

            <!-- Issue Alerts -->
            <?php 
            $issues_q = executeQuery("SELECT d.*, o.Order_Num, s.Staff_Fname FROM DELIVERY d JOIN `ORDER` o ON d.Dlvry_Order_ID = o.Order_ID JOIN STAFF s ON d.Dlvry_Staff_ID = s.Staff_ID WHERE d.Dlvry_IssueRrpt = 'Y' AND o.Order_Brnch_ID = $branch_id AND d.Dlvry_Status != 'Completed'");
            if($issues_q->num_rows > 0):
            ?>
            <div class="space-y-4">
                <h3 class="kfc-font text-xl text-red-600 uppercase tracking-widest italic">⚠️ Critical Dispatch Alerts</h3>
                <?php while($issue = $issues_q->fetch_assoc()): ?>
                <div class="bg-red-50 border border-red-100 p-6 rounded-3xl flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-red-400 uppercase mb-1">Rider <?php echo $issue['Staff_Fname']; ?> reported for Ticket #<?php echo $issue['Order_Num']; ?></p>
                        <p class="text-xs font-bold text-gray-800">"<?php echo $issue['Dlvry_IssueDesc']; ?>"</p>
                    </div>
                    <a href="?dismiss_issue=<?php echo $issue['Dlvry_ID']; ?>" class="bg-red-600 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase">Dismiss</a>
                </div>
                <?php endwhile; ?>
            </div>
            <?php endif; ?>

            <!-- Table -->
            <div class="bg-white rounded-[2rem] card-shadow border border-gray-100 overflow-hidden">
                <div class="p-8 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
                    <h3 class="kfc-font text-xl text-gray-900 tracking-wide uppercase">Real-Time Dispatch</h3>
                    <button class="bg-[#E4002B] text-white px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-black transition-all">Export Report</button>
                </div>
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 text-[10px] font-black text-gray-400 uppercase tracking-widest">
                            <th class="px-8 py-4">Ticket</th>
                            <th class="px-8 py-4">Customer</th>
                            <th class="px-8 py-4">Total</th>
                            <th class="px-8 py-4">Payment</th>
                            <th class="px-8 py-4">Status</th>
                            <th class="px-8 py-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <?php while($order = $orders_q->fetch_assoc()): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-8 py-5 font-bold text-gray-900">#<?php echo $order['Order_Num']; ?></td>
                            <td class="px-8 py-5 font-medium text-gray-600">Customer #<?php echo $order['Order_Cust_ID']; ?></td>
                            <td class="px-8 py-5 font-black text-gray-900">₱<?php echo number_format($order['Order_TotalAmt'], 2); ?></td>
                            <td class="px-8 py-5">
                                 <p class="text-[10px] font-black text-gray-900 leading-none mb-1 uppercase tracking-tighter"><?php echo $order['Order_Payment_Method']; ?></p>
                                 <span class="text-[9px] font-bold <?php echo $order['Order_Payment_Status'] == 'Paid' ? 'text-green-500' : 'text-amber-500'; ?> uppercase"><?php echo $order['Order_Payment_Status']; ?></span>
                            </td>
                            <td class="px-8 py-5">
                                <span class="px-3 py-1 <?php 
                                    $low_status = strtolower($order['Order_Status'] ?? '');
                                    echo in_array($low_status, ['delivered', 'order complete']) ? 'bg-green-50 text-green-600' : 
                                        ($low_status == 'out for delivery' ? 'bg-blue-50 text-blue-600' : 
                                        (in_array($low_status, ['cooked', 'ready for pickup', 'waiting for pick up']) ? 'bg-zinc-900 text-white' : 
                                        (in_array($low_status, ['received', 'preparing']) ? 'bg-amber-50 text-amber-600' : 'bg-red-50 text-red-600')));
                                ?> text-[10px] font-black rounded-full uppercase"><?php echo $order['Order_Status']; ?></span>
                            </td>
                            <td class="px-8 py-5 space-x-2">
                                <?php 
                                $low_status = strtolower($order['Order_Status'] ?? '');
                                if($low_status == 'received'): ?>
                                    <a href="?update_status=preparing&order_id=<?php echo $order['Order_ID']; ?>" class="text-[10px] font-black text-[#E4002B] hover:underline uppercase tracking-widest">Cook Now</a>
                                <?php elseif(in_array($low_status, ['cooked', 'waiting for pick up'])): ?>
                                    <a href="?tab=dispatch" class="text-[10px] font-black text-zinc-900 hover:underline uppercase tracking-widest">Dispatch</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php elseif($tab == 'dispatch'): ?>
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-50">
             <h1 class="kfc-font text-2xl text-gray-900 tracking-tighter italic uppercase">Dispatch Station</h1>
        </header>
        <div class="p-8">
            <h3 class="kfc-font text-xl uppercase italic mb-6">1. Awaiting Rider Assignment</h3>
            <div class="grid grid-cols-1 gap-6 mb-12">
                <?php 
                $dispatch_orders = executeQuery("
                    SELECT o.*, c.Cust_Fname, a.Addr_Street, a.Addr_Brgy
                    FROM `ORDER` o 
                    JOIN CUSTOMER c ON o.Order_Cust_ID = c.Cust_ID
                    JOIN CUSTOMER_ADDRESS a ON o.Order_Addr_ID = a.Addr_ID
                    WHERE o.Order_Brnch_ID = $branch_id AND LOWER(o.Order_Status) IN ('cooked', 'waiting for pick up') AND NOT EXISTS (SELECT 1 FROM DELIVERY d WHERE d.Dlvry_Order_ID = o.Order_ID)
                ");
                // Get ONLY Available riders for this branch
                $riders_q = executeQuery("SELECT * FROM STAFF WHERE Staff_Brnch_ID = $branch_id AND Staff_Role_ID = 4 AND Staff_Status = 'Available'");
                $riders = [];
                while($r = $riders_q->fetch_assoc()) $riders[] = $r;

                while($o = $dispatch_orders->fetch_assoc()):
                ?>
                <div class="bg-white p-10 rounded-[3rem] shadow-xl border border-gray-100 flex flex-col md:flex-row justify-between items-center gap-8 group relative overflow-hidden">
                    <div class="flex-1">
                        <div class="flex items-center gap-4 mb-4">
                            <span class="bg-zinc-900 text-white p-3 rounded-2xl kfc-font text-2xl italic">#<?php echo $o['Order_Num']; ?></span>
                            <span class="text-xs font-black text-green-500 uppercase tracking-widest italic">● Freshly Cooked</span>
                        </div>
                        <h3 class="kfc-font text-3xl text-gray-900 italic leading-none"><?php echo $o['Cust_Fname']; ?></h3>
                        <p class="text-xs font-bold text-gray-400 uppercase italic mt-1"><?php echo $o['Addr_Street']; ?>, <?php echo $o['Addr_Brgy']; ?></p>
                    </div>
                    
                    <form method="POST" class="w-full md:w-auto flex flex-col md:flex-row gap-4 items-end">
                        <input type="hidden" name="dispatch_order" value="1">
                        <input type="hidden" name="order_id" value="<?php echo $o['Order_ID']; ?>">
                        <div class="w-full md:w-64">
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 tracking-widest ml-2 italic">Assign Fleet Rider</label>
                            <select name="rider_id" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 font-black text-xs uppercase appearance-none outline-none focus:ring-2 focus:ring-[#E4002B]">
                                <option value="">-- Select Rider --</option>
                                <?php foreach($riders as $r): ?>
                                    <option value="<?php echo $r['Staff_ID']; ?>"><?php echo $r['Staff_Fname']; ?> (Rider)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="bg-[#E4002B] text-white px-10 py-5 rounded-2xl kfc-font text-xl italic uppercase tracking-widest hover:bg-black transition-all shadow-lg shadow-red-100">Deploy Rider</button>
                    </form>
                </div>
                <?php endwhile; ?>
                
                <?php if($dispatch_orders->num_rows == 0): ?>
                    <div class="p-20 text-center bg-white rounded-[3rem] border-2 border-dashed border-gray-100 opacity-30">
                        <p class="kfc-font text-xl uppercase italic tracking-widest text-gray-400">All buckets assigned.</p>
                    </div>
                <?php endif; ?>
            </div>

            <h3 class="kfc-font text-xl uppercase italic mb-6">2. Ready for Pickup</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php 
                $pickup_orders = executeQuery("
                    SELECT o.*, c.Cust_Fname, s.Staff_Fname as Rider_Name
                    FROM `ORDER` o 
                    JOIN CUSTOMER c ON o.Order_Cust_ID = c.Cust_ID
                    JOIN DELIVERY d ON o.Order_ID = d.Dlvry_Order_ID
                    JOIN STAFF s ON d.Dlvry_Staff_ID = s.Staff_ID
                    WHERE o.Order_Brnch_ID = $branch_id AND LOWER(o.Order_Status) IN ('ready for pickup', 'waiting for pick up') AND d.Dlvry_Status = 'Waiting for Pickup'
                ");
                while($p = $pickup_orders->fetch_assoc()):
                ?>
                <div class="bg-zinc-900 p-8 rounded-[2.5rem] shadow-xl">
                    <div class="flex justify-between items-start mb-6">
                        <span class="bg-white text-zinc-900 px-4 py-1.5 rounded-xl kfc-font text-xl italic">#<?php echo $p['Order_Num']; ?></span>
                        <div class="text-right">
                             <p class="text-[8px] font-black text-zinc-500 uppercase tracking-widest leading-none mb-1 italic">Rider Assigned</p>
                             <p class="text-xs font-black text-white uppercase italic"><?php echo $p['Rider_Name']; ?></p>
                        </div>
                    </div>
                    <h4 class="kfc-font text-2xl text-white italic leading-none mb-6">Handover to <?php echo $p['Cust_Fname']; ?></h4>
                    <form method="POST">
                        <input type="hidden" name="handover_rider" value="1">
                        <input type="hidden" name="order_id" value="<?php echo $p['Order_ID']; ?>">
                        <button type="submit" class="w-full bg-[#E4002B] text-white py-4 rounded-2xl kfc-font text-lg italic uppercase tracking-widest hover:bg-white hover:text-[#E4002B] transition-all">Mark as Handed Over</button>
                    </form>
                </div>
                <?php endwhile; ?>
                <?php if($pickup_orders->num_rows == 0): ?>
                    <div class="col-span-full p-12 text-center bg-gray-50 rounded-[2.5rem] border border-gray-100 italic opacity-40">
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest italic">No riders waiting for handoff.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php elseif($tab == 'tracking'): ?>
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-50">
             <h1 class="kfc-font text-2xl text-gray-900 tracking-tighter italic uppercase">Rider & Delivery Tracking</h1>
        </header>
        <div class="p-8">
            <div class="grid grid-cols-1 gap-6">
                <?php 
                $active_deliveries = executeQuery("
                    SELECT d.*, o.Order_Num, o.Order_TotalAmt, c.Cust_Fname, s.Staff_Fname as Rider_Name, a.Addr_Street
                    FROM DELIVERY d
                    JOIN `ORDER` o ON d.Dlvry_Order_ID = o.Order_ID
                    JOIN CUSTOMER c ON o.Order_Cust_ID = c.Cust_ID
                    JOIN CUSTOMER_ADDRESS a ON o.Order_Addr_ID = a.Addr_ID
                    JOIN STAFF s ON d.Dlvry_Staff_ID = s.Staff_ID
                    WHERE o.Order_Brnch_ID = $branch_id AND d.Dlvry_Status NOT IN ('Completed', 'Cancelled')
                ");
                while($ad = $active_deliveries->fetch_assoc()):
                ?>
                <div class="bg-white p-8 rounded-[2.5rem] border border-gray-100 shadow-sm flex flex-col md:flex-row justify-between items-center gap-8">
                    <div class="flex items-center gap-6">
                        <div class="w-16 h-16 bg-zinc-900 text-white rounded-3xl flex items-center justify-center text-2xl">🛵</div>
                        <div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 italic">Ticket #<?php echo $ad['Order_Num']; ?></p>
                            <h4 class="kfc-font text-2xl text-gray-900 italic"><?php echo $ad['Rider_Name']; ?></h4>
                            <p class="text-xs font-bold text-[#E4002B] uppercase">Status: <?php echo $ad['Dlvry_Status']; ?></p>
                        </div>
                    </div>
                    <div class="flex-1 border-x border-gray-50 px-8">
                        <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1 italic">Customer / Destination</p>
                        <p class="text-sm font-bold text-gray-900"><?php echo $ad['Cust_Fname']; ?></p>
                        <p class="text-[10px] text-gray-500 font-medium truncate"><?php echo $ad['Addr_Street']; ?></p>
                    </div>
                    <div class="text-right">
                         <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest leading-none mb-1">Collection</p>
                         <p class="font-black text-xl text-gray-900 leading-none">₱<?php echo number_format($ad['Order_TotalAmt'], 2); ?></p>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php if($active_deliveries->num_rows == 0): ?>
                    <div class="p-20 text-center bg-gray-50 rounded-[3rem] border border-gray-100 opacity-40 italic">
                         <p class="kfc-font text-xl uppercase text-gray-400">No active delivery flights.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php elseif($tab == 'menu'): ?>
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-50">
             <h1 class="kfc-font text-2xl text-gray-900 tracking-tighter italic uppercase">Branch Menu Administration</h1>
             <div class="flex items-center gap-4">
                 <form class="flex-1 max-w-xs">
                     <input type="hidden" name="tab" value="menu">
                     <div class="relative">
                         <input type="text" name="search" value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" placeholder="Search menu..." class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-2 text-[10px] font-bold outline-none focus:ring-1 focus:ring-[#E4002B]">
                         <button type="submit" class="absolute right-2 top-1.5 text-gray-400">🔍</button>
                     </div>
                 </form>
                 <button onclick="document.getElementById('menu-modal').classList.toggle('hidden')" class="bg-[#E4002B] text-white px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-black transition-all">Add Item</button>
             </div>
        </header>
        <div class="p-8">
            <?php if(isset($_GET['added'])): ?>
                <div class="mb-6 bg-green-50 border border-green-100 p-4 rounded-2xl flex items-center gap-3 text-green-600 text-[10px] font-black uppercase tracking-widest italic animate-pulse">
                    <span class="bg-green-500 text-white px-2 py-0.5 rounded-lg font-black shrink-0">Success</span>
                    <span>New menu item added to this branch catalog!</span>
                </div>
            <?php endif; ?>
            <?php if(isset($_GET['updated'])): ?>
                <div class="mb-6 bg-green-50 border border-green-100 p-4 rounded-2xl flex items-center gap-3 text-green-600 text-[10px] font-black uppercase tracking-widest italic animate-pulse">
                    <span class="bg-green-500 text-white px-2 py-0.5 rounded-lg font-black shrink-0">Success</span>
                    <span>Menu item updated successfully!</span>
                </div>
            <?php endif; ?>
            <?php if(isset($_GET['deleted'])): ?>
                <div class="mb-6 bg-green-50 border border-green-100 p-4 rounded-2xl flex items-center gap-3 text-green-600 text-[10px] font-black uppercase tracking-widest italic animate-pulse">
                    <span class="bg-green-500 text-white px-2 py-0.5 rounded-lg font-black shrink-0">Success</span>
                    <span>Menu item removed successfully!</span>
                </div>
            <?php endif; ?>

            <!-- New Menu Item Modal -->
            <div id="menu-modal" class="hidden mb-8 bg-white p-8 rounded-3xl border border-gray-100 shadow-xl overflow-hidden relative">
                <button type="button" onclick="document.getElementById('menu-modal').classList.add('hidden')" class="absolute top-6 right-8 text-gray-400 hover:text-[#E4002B] font-bold text-lg cursor-pointer">✕</button>
                <div class="absolute top-0 right-10 w-20 h-2 bg-[#E4002B]"></div>
                <h3 class="kfc-font text-xl mb-6 uppercase italic text-[#E4002B]">Add New Menu Item</h3>
                <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <input type="hidden" name="add_menu_item" value="1">
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Item Name</label>
                        <input type="text" name="name" required placeholder="e.g., 6-Pc Bucket" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500 text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Category</label>
                        <select name="category" required onchange="handleCategoryRequirementChange(this, 'add-')" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-xs font-bold">
                            <option>Buckets</option>
                            <option>Chicken Meals</option>
                            <option>Burgers & Sandwiches</option>
                            <option>Snacks</option>
                            <option>Desserts</option>
                            <option>Drinks</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Description</label>
                        <textarea name="desc" rows="2" placeholder="Tell us about this finger-lickin' item..." class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-xs outline-none focus:ring-2 focus:ring-red-500"></textarea>
                    </div>
                    <div class="flex flex-col">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Price (₱)</label>
                        <input type="number" step="0.01" name="price" required placeholder="0.00" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500 text-xs font-bold">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Image Source (URL or Upload File)</label>
                        <div class="flex flex-col gap-3">
                            <input type="text" name="image" id="menu-image-input" placeholder="https://example.com/image.jpg" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500 text-xs font-bold">
                            <div class="relative">
                                <input type="file" name="image_file" id="add-item-file" class="hidden" onchange="previewFile(this, 'menu-image-preview')">
                                <button type="button" onclick="document.getElementById('add-item-file').click()" class="w-full border-2 border-dashed border-gray-200 rounded-xl py-3 text-[10px] font-black uppercase text-gray-400 hover:border-red-400 hover:text-red-400 transition-all">Or Upload From Machine</button>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center justify-center bg-gray-50 rounded-xl overflow-hidden h-[60px] border border-dashed border-gray-200">
                        <img id="menu-image-preview" src="<?php echo $GLOBALS['PAGE_ASSETS']['fallback_img']; ?>" 
                             onerror="this.src='https://cdn-icons-png.flaticon.com/512/135/135161.png'; this.className='w-8 h-8 object-contain opacity-10';"
                             class="h-full object-cover w-full opacity-50">
                    </div>
                    
                    <div class="md:col-span-3 bg-red-50/40 p-4 rounded-xl border border-red-100">
                        <span class="block text-[10px] font-black text-gray-500 uppercase mb-3">Customization Requirements</span>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <label class="flex items-center gap-3 p-3 bg-white rounded-xl border border-gray-100 cursor-pointer hover:bg-gray-50">
                                <input type="checkbox" name="req_recipe" id="add-req-recipe" class="w-4 h-4 accent-[#E4002B]">
                                <span class="text-[10px] font-bold text-gray-700">Require Chicken Recipe choices</span>
                            </label>
                            <label class="flex items-center gap-3 p-3 bg-white rounded-xl border border-gray-100 cursor-pointer hover:bg-gray-50">
                                <input type="checkbox" name="req_sides" id="add-req-sides" class="w-4 h-4 accent-[#E4002B]">
                                <span class="text-[10px] font-bold text-gray-700">Require Fixins / Sides choices</span>
                            </label>
                            <label class="flex items-center gap-3 p-3 bg-white rounded-xl border border-gray-100 cursor-pointer hover:bg-gray-50">
                                <input type="checkbox" name="req_drinks" id="add-req-drinks" class="w-4 h-4 accent-[#E4002B]">
                                <span class="text-[10px] font-bold text-gray-700">Require Drink / Beverage choices</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="md:col-span-3 flex justify-end gap-4 mt-4">
                        <button type="button" onclick="document.getElementById('menu-modal').classList.add('hidden')" class="text-[10px] font-black uppercase text-gray-400 hover:underline">Cancel</button>
                        <button type="submit" class="bg-[#E4002B] text-white px-10 py-4 rounded-xl font-black text-xs uppercase tracking-widest shadow-lg shadow-red-100 hover:scale-105 transition-all">Register Item</button>
                    </div>
                </form>
            </div>

            <!-- Edit Menu Item Modal -->
            <div id="edit-menu-modal" class="hidden mb-8 bg-white p-8 rounded-3xl border-2 border-[#E4002B] shadow-2xl overflow-hidden relative">
                <button type="button" onclick="document.getElementById('edit-menu-modal').classList.add('hidden')" class="absolute top-6 right-8 text-gray-400 hover:text-[#E4002B] font-bold text-lg cursor-pointer">✕</button>
                <div class="absolute top-0 right-10 w-20 h-2 bg-[#E4002B]"></div>
                <h3 class="kfc-font text-xl mb-6 uppercase italic text-[#E4002B]">Edit Menu Item Configuration</h3>
                <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <input type="hidden" name="update_menu_item" value="1">
                    <input type="hidden" name="item_id" id="edit-item-id">
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Item Name</label>
                        <input type="text" name="name" id="edit-item-name" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500 text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Category</label>
                        <select name="category" id="edit-item-categ" required onchange="handleCategoryRequirementChange(this, 'edit-')" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-xs font-bold">
                            <option>Buckets</option>
                            <option>Chicken Meals</option>
                            <option>Burgers & Sandwiches</option>
                            <option>Snacks</option>
                            <option>Desserts</option>
                            <option>Drinks</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Description</label>
                        <textarea name="desc" id="edit-item-desc" rows="2" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-xs outline-none focus:ring-2 focus:ring-red-500"></textarea>
                    </div>
                    <div class="flex flex-col">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Price (₱)</label>
                        <input type="number" step="0.01" name="price" id="edit-item-price" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-xs font-bold">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Image Source (URL or Upload File)</label>
                        <div class="flex flex-col gap-3">
                            <input type="text" name="image" id="edit-item-image" placeholder="https://example.com/image.jpg" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500 text-xs font-bold">
                            <div class="relative">
                                <input type="file" name="image_file" id="edit-item-file" class="hidden" onchange="previewFile(this, 'edit-item-preview')">
                                <button type="button" onclick="document.getElementById('edit-item-file').click()" class="w-full border-2 border-dashed border-gray-200 rounded-xl py-3 text-[10px] font-black uppercase text-gray-400 hover:border-red-400 hover:text-red-400 transition-all">Or Upload From Machine</button>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center justify-center bg-gray-50 rounded-xl overflow-hidden h-[60px] border border-dashed border-gray-200">
                        <img id="edit-item-preview" src="" 
                             onerror="this.src='https://cdn-icons-png.flaticon.com/512/135/135161.png'; this.className='w-8 h-8 object-contain opacity-10';"
                             class="h-full object-cover w-full">
                    </div>
                    
                    <div class="md:col-span-3 bg-red-50/40 p-4 rounded-xl border border-red-100">
                        <span class="block text-[10px] font-black text-gray-500 uppercase mb-3">Customization Requirements</span>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <label class="flex items-center gap-3 p-3 bg-white rounded-xl border border-gray-100 cursor-pointer hover:bg-gray-50">
                                <input type="checkbox" name="req_recipe" id="edit-req-recipe" class="w-4 h-4 accent-[#E4002B]">
                                <span class="text-[10px] font-bold text-gray-700">Require Chicken Recipe choices</span>
                            </label>
                            <label class="flex items-center gap-3 p-3 bg-white rounded-xl border border-gray-100 cursor-pointer hover:bg-gray-50">
                                <input type="checkbox" name="req_sides" id="edit-req-sides" class="w-4 h-4 accent-[#E4002B]">
                                <span class="text-[10px] font-bold text-gray-700">Require Fixins / Sides choices</span>
                            </label>
                            <label class="flex items-center gap-3 p-3 bg-white rounded-xl border border-gray-100 cursor-pointer hover:bg-gray-50">
                                <input type="checkbox" name="req_drinks" id="edit-req-drinks" class="w-4 h-4 accent-[#E4002B]">
                                <span class="text-[10px] font-bold text-gray-700">Require Drink / Beverage choices</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="md:col-span-3 flex justify-end gap-4 mt-4">
                        <button type="submit" class="bg-zinc-900 text-white px-10 py-4 rounded-xl font-black text-xs uppercase tracking-widest shadow-lg">Update Changes</button>
                    </div>
                </form>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php 
                $search = safeEscape($_GET['search'] ?? '');
                $branch_id = (int)$_SESSION['branch_id'];
                $menu_sql = "SELECT * FROM MENU_ITEM WHERE Item_IsAvail != 'D' AND Item_Brnch_ID = $branch_id";
                if ($search) {
                    $menu_sql .= " AND (Item_Name LIKE '%$search%' OR Item_Categ LIKE '%$search%')";
                }
                $menu_q = executeQuery($menu_sql);
                while($item = $menu_q->fetch_assoc()): 
                    $item_img = $item['Item_Image'] ?? '';
                    $item_name_raw = $item['Item_Name'] ?? '';
                    
                    $display_img = resolveItemImage($item_img, $item_name_raw);
                ?>
                <div class="bg-white rounded-[2rem] overflow-hidden shadow-sm border border-gray-100 group transition-all h-full flex flex-col <?php echo $item['Item_IsAvail'] == 'N' ? 'opacity-70' : ''; ?>">
                    <div class="h-44 relative bg-zinc-100 flex items-center justify-center overflow-hidden">
                        <img src="<?php echo $display_img; ?>" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
                        <a href="?tab=menu&toggle_item=<?php echo $item['Item_ID']; ?>&status=<?php echo $item['Item_IsAvail']; ?>" class="absolute bottom-4 left-4 right-4 text-center py-2 rounded-xl text-[9px] font-black uppercase tracking-widest shadow-sm transition-all <?php echo $item['Item_IsAvail'] == 'Y' ? 'bg-white text-green-600 hover:bg-green-50' : 'bg-red-500 text-white hover:bg-red-600'; ?>">
                            <?php echo $item['Item_IsAvail'] == 'Y' ? 'Mark Sold Out' : 'Mark Available'; ?>
                        </a>
                    </div>
                    <div class="p-6 flex-1 flex flex-col">
                         <h4 class="kfc-font text-xl text-gray-900 uppercase italic mb-1 truncate"><?php echo $item['Item_Name']; ?></h4>
                         <p class="text-[9px] text-gray-400 font-bold uppercase tracking-widest mb-1"><?php echo $item['Item_Categ']; ?></p>
                         <p class="font-black text-[#E4002B] text-sm mb-3">₱<?php echo number_format($item['Item_Price'], 2); ?></p>
                         <div class="flex items-center justify-between mt-auto pt-2 border-t border-gray-50">
                             <div class="flex items-center gap-2">
                                 <span class="w-1.5 h-1.5 rounded-full <?php echo $item['Item_IsAvail'] == 'Y' ? 'bg-green-500' : 'bg-red-500'; ?>"></span>
                                 <span class="text-[8px] font-black uppercase <?php echo $item['Item_IsAvail'] == 'Y' ? 'text-green-600' : 'text-red-600'; ?>">
                                     <?php echo $item['Item_IsAvail'] == 'Y' ? 'In Stock' : 'Unavailable'; ?>
                                 </span>
                             </div>
                             <?php 
                                 $js_item = $item;
                                 $js_item['mapped_image'] = $display_img;
                             ?>
                             <div class="flex gap-2">
                                 <button onclick='openEditMenu(<?php echo htmlspecialchars(json_encode($js_item), ENT_QUOTES, "UTF-8"); ?>)' class="bg-gray-100 hover:bg-gray-200 text-zinc-900 px-2.5 py-1 rounded-lg text-[8px] font-black uppercase tracking-wider">Edit</button>
                                 <a href="?tab=menu&delete_item=<?php echo $item['Item_ID']; ?>" onclick="return confirm('Delete this menu item?')" class="bg-red-50 hover:bg-red-100 text-[#E4002B] px-2.5 py-1 rounded-lg text-[8px] font-black uppercase tracking-wider">Delete</a>
                             </div>
                         </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div> endwhile; ?>
            </div>
        </div>

        <?php elseif($tab == 'staff'): ?>
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-50">
             <h1 class="kfc-font text-2xl text-gray-900 tracking-tighter italic uppercase underline decoration-[#E4002B] decoration-4 underline-offset-8">Branch Personnel</h1>
             <button onclick="openStaffModal()" class="bg-[#E4002B] text-white px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-black transition-all">Add Staff</button>
        </header>
        <div class="p-8">
            <?php if(isset($_GET['error'])): ?>
                <div class="mb-6 bg-red-50 border border-red-100 p-4 rounded-2xl flex items-center gap-3 text-[#E4002B] text-[10px] font-black uppercase tracking-widest italic animate-pulse">
                    <span class="bg-[#E4002B] text-white px-2 py-0.5 rounded-lg font-black shrink-0">Error</span>
                    <span>
                        <?php 
                            switch($_GET['error']) {
                                case 'exists': echo 'Email already registered.'; break;
                                case 'invalid_fname': echo 'First name can only contain letters and spaces.'; break;
                                case 'invalid_lname': echo 'Last name can only contain letters and spaces.'; break;
                                case 'invalid_email': echo 'Please enter a valid email address.'; break;
                                case 'invalid_phone': echo 'Contact number must be exactly 11 digits.'; break;
                                default: echo 'Something went wrong saving the personnel.';
                            }
                        ?>
                    </span>
                </div>
            <?php endif; ?>
            <?php if(isset($_GET['onboarded'])): ?>
                <div class="mb-6 bg-green-50 border border-green-100 p-4 rounded-2xl flex items-center gap-3 text-green-600 text-[10px] font-black uppercase tracking-widest italic animate-pulse">
                    <span class="bg-green-500 text-white px-2 py-0.5 rounded-lg font-black shrink-0">Success</span>
                    <span>Personnel successfully onboarded!</span>
                </div>
            <?php endif; ?>
            <?php if(isset($_GET['updated'])): ?>
                <div class="mb-6 bg-green-50 border border-green-100 p-4 rounded-2xl flex items-center gap-3 text-green-600 text-[10px] font-black uppercase tracking-widest italic animate-pulse">
                    <span class="bg-green-500 text-white px-2 py-0.5 rounded-lg font-black shrink-0">Success</span>
                    <span>Personnel updated successfully!</span>
                </div>
            <?php endif; ?>
            <?php if(isset($_GET['revoked']) || isset($_GET['deleted'])): ?>
                <div class="mb-6 bg-red-50 border border-red-100 p-4 rounded-2xl flex items-center gap-3 text-red-600 text-[10px] font-black uppercase tracking-widest italic animate-pulse">
                    <span class="bg-red-500 text-white px-2 py-0.5 rounded-lg font-black shrink-0">Success</span>
                    <span>Personnel deleted successfully!</span>
                </div>
            <?php endif; ?>
            <?php if(isset($_GET['requested'])): ?>
                <div class="mb-6 bg-amber-50 border border-amber-100 p-4 rounded-2xl flex items-center gap-3 text-amber-600 text-[10px] font-black uppercase tracking-widest italic animate-pulse">
                    <span class="bg-amber-500 text-white px-2 py-0.5 rounded-lg font-black shrink-0">Review</span>
                    <span>Deactivation request submitted for Admin review!</span>
                </div>
            <?php endif; ?>

            <div id="staff-modal" class="hidden mb-8 bg-white p-8 rounded-3xl border border-gray-100 shadow-xl overflow-hidden relative">
                <button type="button" onclick="document.getElementById('staff-modal').classList.add('hidden')" class="absolute top-6 right-8 text-gray-400 hover:text-[#E4002B] font-bold text-lg cursor-pointer">✕</button>
                <div class="absolute top-0 right-10 w-20 h-2 bg-[#E4002B]"></div>
                <h3 id="mgr-modal-title" class="kfc-font text-xl mb-6 uppercase italic">onboard new team member</h3>
                <form method="POST" id="mgr-staff-form" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <input type="hidden" name="onboard_staff" id="mgr-staff-action" value="1">
                    <input type="hidden" name="staff_id" id="mgr-staff-id">
                    <div id="mgr-modal-validation-error" class="hidden md:col-span-2 bg-red-100 border border-red-200 text-[#E4002B] p-4 rounded-xl text-[10px] font-black uppercase tracking-widest italic flex items-center gap-2">
                         <span>⚠️</span> <span id="mgr-modal-validation-error-text"></span>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">First Name</label>
                        <input type="text" name="fname" id="mgr-staff-fname" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-[#E4002B]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Last Name</label>
                        <input type="text" name="lname" id="mgr-staff-lname" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-[#E4002B]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Access Email</label>
                        <input type="email" name="email" id="mgr-staff-email" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-[#E4002B]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Phone</label>
                        <input type="text" name="phone" id="mgr-staff-phone" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-[#E4002B]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Personnel Role</label>
                        <select name="role_id" id="mgr-staff-role" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-sm font-bold appearance-none">
                            <?php 
                            $roles_filter = "('Staff', 'Branch Rider')";
                            $roles_q = executeQuery("SELECT Role_ID, Role_Name FROM ROLE WHERE Role_Name IN $roles_filter");
                            while($rr = $roles_q->fetch_assoc()):
                            ?>
                                <option value="<?php echo $rr['Role_ID']; ?>"><?php echo $rr['Role_Name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div>
                        <label id="mgr-pass-label" class="block text-[10px] font-black text-gray-400 uppercase mb-2">System Key</label>
                        <input type="password" name="password" id="mgr-staff-pass" placeholder="password123" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 font-mono outline-none focus:ring-2 focus:ring-[#E4002B]">
                    </div>
                    <div class="md:col-span-2 pt-4 flex gap-4">
                        <button type="submit" id="mgr-staff-submit" class="bg-black text-white px-10 py-4 rounded-xl font-black text-xs uppercase tracking-widest hover:bg-[#E4002B] transition-all flex-1 italic">Verify & Create Account</button>
                        <button type="button" onclick="document.getElementById('staff-modal').classList.add('hidden')" class="bg-gray-100 text-gray-400 px-6 py-4 rounded-xl font-black text-xs uppercase tracking-widest hover:bg-gray-200">Cancel</button>
                    </div>
                </form>
            </div>

            <?php 
            $pending_q = executeQuery("SELECT s.*, r.Role_Name 
                                      FROM STAFF s 
                                      JOIN ROLE r ON s.Staff_Role_ID = r.Role_ID 
                                      WHERE s.Staff_Brnch_ID = $branch_id 
                                      AND s.Staff_Status = 'Pending Approval'");
            if($pending_q->num_rows > 0):
            ?>
            <div class="mb-10 animate-in fade-in slide-in-from-top-4 duration-500">
                <div class="flex items-center gap-4 mb-4">
                    <span class="w-2 h-2 bg-amber-500 rounded-full animate-pulse"></span>
                    <h3 class="kfc-font text-xl text-amber-600 uppercase tracking-widest italic">Pending Fleet Registrations</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php while($ps = $pending_q->fetch_assoc()): ?>
                    <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm flex justify-between items-center group hover:border-amber-500 transition-all">
                        <div>
                            <p class="text-[10px] font-black text-amber-500 uppercase italic mb-1 tracking-widest">Awaiting Verification</p>
                            <h4 class="font-black text-gray-900 text-lg leading-none uppercase italic"><?php echo $ps['Staff_Fname'] . ' ' . $ps['Staff_Lname']; ?></h4>
                            <p class="text-[10px] text-gray-400 font-bold mt-1"><?php echo $ps['Staff_Email']; ?> • <?php echo $ps['Role_Name']; ?></p>
                        </div>
                        <div class="flex gap-2">
                             <a href="?tab=staff&approve_rider=<?php echo $ps['Staff_ID']; ?>" class="bg-green-500 text-white px-5 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-black transition-all shadow-lg shadow-green-100">Approve</a>
                             <a href="?tab=staff&revoke_staff=<?php echo $ps['Staff_ID']; ?>" onclick="return confirm('Reject this application?')" class="bg-gray-50 text-gray-400 px-5 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-red-50 hover:text-red-500 transition-all">Reject</a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 text-[10px] font-black text-gray-400 uppercase tracking-widest">
                            <th class="px-8 py-4">Name</th>
                            <th class="px-8 py-4">Role</th>
                            <th class="px-8 py-4">Performance</th>
                            <th class="px-8 py-4">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php while($s = $staff_q->fetch_assoc()): ?>
                        <tr>
                            <td class="px-8 py-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-zinc-100 rounded-full flex items-center justify-center font-black text-sm uppercase italic text-zinc-400 shrink-0 border-2 border-white shadow-sm">
                                        <?php echo substr($s['Staff_Fname'], 0, 1); ?>
                                    </div>
                                    <div>
                                        <p class="font-black text-zinc-900 leading-none mb-1 uppercase italic text-sm tracking-tighter"><?php echo $s['Staff_Fname'] . ' ' . $s['Staff_Lname']; ?></p>
                                        <div class="flex items-center gap-2">
                                            <span class="text-[8px] font-black text-gray-400 uppercase tracking-widest leading-none"><?php echo $s['Staff_Email']; ?></span>
                                            <span class="bg-red-50 text-[#E4002B] px-2 py-0.5 rounded-full text-[7px] font-black uppercase tracking-widest italic"><?php echo $s['Role_Name']; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php if($s['Staff_Status'] === 'Pending Approval'): ?>
                                    <div class="mt-2 flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
                                        <span class="text-[8px] font-black uppercase text-amber-500 tracking-widest italic">Awaiting Branch Manager Verification</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-8 py-5">
                                <span class="px-3 py-1 bg-gray-100 text-gray-600 text-[10px] font-black rounded-full uppercase"><?php echo $s['Role_Name']; ?></span>
                                <p class="text-[8px] font-bold text-gray-400 uppercase mt-1 italic"><?php echo $_SESSION['branch_name']; ?></p>
                            </td>
                            <td class="px-8 py-5">
                                <div class="w-24 h-2 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="w-full h-full bg-green-500"></div>
                                </div>
                            </td>
                            <td class="px-8 py-5">
                                <div class="flex items-center gap-4">
                                     <button onclick='editStaff(<?php echo json_encode($s); ?>)' class="text-[#E4002B] text-[10px] font-black uppercase hover:underline italic">Edit</button>
                                     <a href="?tab=staff&revoke_staff=<?php echo $s['Staff_ID']; ?>" onclick="return confirm('Are you sure you want to delete this staff member directly?')" class="text-gray-400 text-[10px] font-black uppercase hover:underline">
                                         Delete
                                     </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif($tab == 'feedback'): ?>
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-50">
             <h1 class="kfc-font text-2xl text-gray-900">Customer Feedbacks</h1>
        </header>
        <div class="p-8 space-y-6">
            <?php 
            $fdbk_q = executeQuery("
                SELECT f.*, c.Cust_Fname, o.Order_Num 
                FROM FEEDBACK f 
                JOIN CUSTOMER c ON f.Fdbk_Cust_ID = c.Cust_ID
                JOIN `ORDER` o ON f.Fdbk_Order_ID = o.Order_ID
                WHERE o.Order_Brnch_ID = $branch_id
                ORDER BY f.Fdbk_ID DESC
            ");
            while($f = $fdbk_q->fetch_assoc()):
            ?>
            <div class="bg-white p-8 rounded-3xl border border-gray-100 shadow-sm">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <span class="text-amber-500 font-bold mb-2 block"><?php echo str_repeat('⭐', $f['Fdbk_Rating']); ?></span>
                        <h4 class="font-bold text-gray-900"><?php echo $f['Cust_Fname']; ?> <span class="text-gray-400 font-normal">on Ticket #<?php echo $f['Order_Num']; ?></span></h4>
                    </div>
                    <span class="text-[10px] font-black uppercase <?php echo $f['Fdbk_Status'] == 'Resolved' ? 'text-green-500' : 'text-amber-500'; ?>"><?php echo $f['Fdbk_Status']; ?></span>
                </div>
                <p class="text-sm text-gray-600 leading-relaxed italic mb-6">"<?php echo $f['Fdbk_Desc']; ?>"</p>
                
                <?php if($f['Fdbk_Notes']): ?>
                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-100">
                        <p class="text-[10px] font-black text-gray-400 uppercase mb-1">Your Response</p>
                        <p class="text-xs text-gray-700"><?php echo $f['Fdbk_Notes']; ?></p>
                    </div>
                <?php else: ?>
                    <form method="POST" class="flex gap-4">
                        <input type="hidden" name="respond_feedback" value="1">
                        <input type="hidden" name="feedback_id" value="<?php echo $f['Fdbk_ID']; ?>">
                        <input type="text" name="notes" placeholder="Write a response..." required class="flex-1 bg-gray-50 border border-gray-100 rounded-xl px-4 py-2 text-xs">
                        <button type="submit" class="bg-black text-white px-6 py-2 rounded-xl text-[10px] font-black uppercase">Send</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
        <?php $FOOTER_COMPACT = true; include 'footer.php'; ?>
    </main>
    <script>
        function editStaff(s) {
            document.getElementById('mgr-modal-title').innerText = 'modify team member';
            document.getElementById('mgr-staff-action').name = 'update_staff';
            
            const errDiv = document.getElementById('mgr-modal-validation-error');
            if (errDiv) errDiv.classList.add('hidden');
            
            document.getElementById('mgr-staff-id').value = s.Staff_ID;
            document.getElementById('mgr-staff-fname').value = s.Staff_Fname;
            document.getElementById('mgr-staff-lname').value = s.Staff_Lname;
            document.getElementById('mgr-staff-email').value = s.Staff_Email;
            document.getElementById('mgr-staff-phone').value = s.Staff_Phone;
            document.getElementById('mgr-staff-role').value = s.Staff_Role_ID;
            document.getElementById('mgr-staff-pass').placeholder = '••••••••';
            document.getElementById('mgr-staff-pass').value = '';
            document.getElementById('mgr-staff-pass').required = false;
            document.getElementById('mgr-pass-label').innerText = 'Reset Security Key?';
            document.getElementById('mgr-staff-submit').innerText = 'Update Personnel Info';
            document.getElementById('staff-modal').classList.remove('hidden');
        }

        function openStaffModal() {
            document.getElementById('mgr-modal-title').innerText = 'onboard new team member';
            document.getElementById('mgr-staff-action').name = 'onboard_staff';
            
            const errDiv = document.getElementById('mgr-modal-validation-error');
            if (errDiv) errDiv.classList.add('hidden');
            
            document.getElementById('mgr-staff-id').value = '';
            document.getElementById('mgr-staff-fname').value = '';
            document.getElementById('mgr-staff-lname').value = '';
            document.getElementById('mgr-staff-email').value = '';
            document.getElementById('mgr-staff-phone').value = '';
            document.getElementById('mgr-staff-role').value = '3';
            document.getElementById('mgr-staff-pass').value = 'password123';
            document.getElementById('mgr-staff-pass').required = true;
            document.getElementById('mgr-pass-label').innerText = 'System Key';
            document.getElementById('mgr-staff-submit').innerText = 'Verify & Create Account';
            document.getElementById('staff-modal').classList.remove('hidden');
        }

        // Hook up Client-side Validation Error Trap
        const mgrStaffForm = document.getElementById('mgr-staff-form');
        if (mgrStaffForm) {
            mgrStaffForm.addEventListener('submit', function(e) {
                const errorDiv = document.getElementById('mgr-modal-validation-error');
                const errorText = document.getElementById('mgr-modal-validation-error-text');
                if (errorDiv) errorDiv.classList.add('hidden');
                
                const fname = document.getElementById('mgr-staff-fname').value.trim();
                const lname = document.getElementById('mgr-staff-lname').value.trim();
                const email = document.getElementById('mgr-staff-email').value.trim();
                const phone = document.getElementById('mgr-staff-phone').value.trim();
                
                // First & Last Name validation: Letters, spaces, hyphens only
                const nameRegex = /^[A-Za-z\s\-]+$/;
                if (!nameRegex.test(fname)) {
                    e.preventDefault();
                    if (errorDiv && errorText) {
                        errorText.innerText = "First name can only contain letters and spaces!";
                        errorDiv.classList.remove('hidden');
                    }
                    return false;
                }
                if (!nameRegex.test(lname)) {
                    e.preventDefault();
                    if (errorDiv && errorText) {
                        errorText.innerText = "Last name can only contain letters and spaces!";
                        errorDiv.classList.remove('hidden');
                    }
                    return false;
                }
                
                // Email format validation
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    e.preventDefault();
                    if (errorDiv && errorText) {
                        errorText.innerText = "Please enter a valid format for email address!";
                        errorDiv.classList.remove('hidden');
                    }
                    return false;
                }
                
                // Contact Number validation: must be empty OR exactly 11 digits
                if (phone.length > 0) {
                    const phoneClean = phone.replace(/[^0-9]/g, '');
                    if (phoneClean.length !== 11 || phone.length !== 11) {
                        e.preventDefault();
                        if (errorDiv && errorText) {
                            errorText.innerText = "Contact number must contain exactly 11 digits!";
                            errorDiv.classList.remove('hidden');
                        }
                        return false;
                    }
                }
            });
        }
        async function syncManager() {
            try {
                const res = await fetch('api_sync_orders.php');
                const data = await res.json();
                if (data.orders) {
                    // Simple check for tickets count
                    const currentTickets = <?php echo (int)$active_tickets; ?>;
                    if (data.orders.length !== currentTickets) {
                        window.location.reload();
                    }
                }
            } catch (e) {}
        }
        setInterval(syncManager, 5000);

        function openEditMenu(item) {
             document.getElementById('edit-item-id').value = item.Item_ID;
             document.getElementById('edit-item-name').value = item.Item_Name;
             document.getElementById('edit-item-categ').value = item.Item_Categ;
             document.getElementById('edit-item-desc').value = item.Item_Desc;
             document.getElementById('edit-item-price').value = item.Item_Price;
             document.getElementById('edit-item-image').value = item.Item_Image;
             document.getElementById('edit-item-preview').src = item.mapped_image;
             
             if (document.getElementById('edit-req-recipe')) document.getElementById('edit-req-recipe').checked = (item.Item_Req_Recipe === 'Y');
             if (document.getElementById('edit-req-sides')) document.getElementById('edit-req-sides').checked = (item.Item_Req_Sides === 'Y');
             if (document.getElementById('edit-req-drinks')) document.getElementById('edit-req-drinks').checked = (item.Item_Req_Drinks === 'Y');
             
             document.getElementById('edit-menu-modal').classList.remove('hidden');
             window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        const editImgInput = document.getElementById('edit-item-image');
        if (editImgInput) {
            editImgInput.addEventListener('input', function(e) {
                document.getElementById('edit-item-preview').src = e.target.value;
            });
        }

        const addImgInput = document.getElementById('menu-image-input');
        if (addImgInput) {
            addImgInput.addEventListener('input', function(e) {
                document.getElementById('menu-image-preview').src = e.target.value;
            });
        }

        function handleCategoryRequirementChange(selectElement, prefix) {
            const cat = selectElement.value.toLowerCase();
            const reqRecipe = document.getElementById(prefix + 'req-recipe');
            const reqSides = document.getElementById(prefix + 'req-sides');
            const reqDrinks = document.getElementById(prefix + 'req-drinks');
            
            if (!reqRecipe || !reqSides || !reqDrinks) return;
            
            if (cat.includes('chicken') || cat.includes('bucket')) {
                reqRecipe.checked = true;
                reqSides.checked = true;
                reqDrinks.checked = false;
            } else if (cat.includes('sandwich') || cat.includes('burger')) {
                reqRecipe.checked = false;
                reqSides.checked = true;
                reqDrinks.checked = false;
            } else if (cat.includes('meal')) {
                reqRecipe.checked = false;
                reqSides.checked = true;
                reqDrinks.checked = true;
            } else if (cat.includes('drink')) {
                reqRecipe.checked = false;
                reqSides.checked = false;
                reqDrinks.checked = true;
            } else {
                reqRecipe.checked = false;
                reqSides.checked = false;
                reqDrinks.checked = false;
            }
        }

        function previewFile(input, previewId) {
            const preview = document.getElementById(previewId);
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.remove('opacity-50');
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>