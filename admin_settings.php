<?php
require_once __DIR__ . '/auth.php';
global $PAGE_ASSETS, $ITEM_PICS_MAP, $conn;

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
            'EGG TART' => 'pics/egg tart.jpeg',
            'BUCKET OF FRIES' => 'pics/bfries.jpg'
        ];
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
        }
        return 'colonel.png';
    }
}

checkRole(['Admin']);

$staff_result = executeQuery("SELECT s.*, r.Role_Name, b.Brnch_Name FROM STAFF s JOIN ROLE r ON s.Staff_Role_ID = r.Role_ID JOIN BRANCH b ON s.Staff_Brnch_ID = b.Brnch_ID");
$branches_result = executeQuery("SELECT * FROM BRANCH");
$menu_result = executeQuery("SELECT * FROM MENU_ITEM");
$promos_result = executeQuery("SELECT * FROM PROMOTION");

// Handle Add Branch
if (isset($_POST['add_branch'])) {
    $name = safeEscape($_POST['name']);
    $city = safeEscape($_POST['city']);
    $address = safeEscape($_POST['address'] ?? 'Not Specified');
    $phone = safeEscape($_POST['phone'] ?? '00000000000');
    
    $sql = "INSERT INTO BRANCH (Brnch_Name, Brnch_City, Brnch_Address, Brnch_PhonNum, Brnch_OpStart, Brnch_OpEnd) 
            VALUES ('$name', '$city', '$address', '$phone', '09:00:00', '21:00:00')";
    executeQuery($sql);
    header("Location: admin_settings.php?tab=branches");
    exit();
}

// Handle Personnel Onboarding
if (isset($_POST['onboard_personnel'])) {
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone'] ?? '');
    
    // Server-side validation
    if (!preg_match("/^[A-Za-z\s\-]+$/", $fname)) {
        header("Location: admin_settings.php?tab=staff&error=invalid_fname");
        exit();
    }
    if (!preg_match("/^[A-Za-z\s\-]+$/", $lname)) {
        header("Location: admin_settings.php?tab=staff&error=invalid_lname");
        exit();
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: admin_settings.php?tab=staff&error=invalid_email");
        exit();
    }
    if (!empty($phone)) {
        $phone_clean = preg_replace("/[^0-9]/", "", $phone);
        if (strlen($phone_clean) !== 11) {
            header("Location: admin_settings.php?tab=staff&error=invalid_phone");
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
    
    $branch_id = (int)$_POST['branch_id'];
    $role_id = (int)$_POST['role_id'];
    $date = date('Y-m-d');
    
    $check_email = executeQuery("SELECT * FROM STAFF WHERE Staff_Email = '$email'");
    if ($check_email && $check_email->num_rows > 0) {
        header("Location: admin_settings.php?tab=staff&error=exists");
        exit();
    }
    
    $sql = "INSERT INTO STAFF (Staff_Brnch_ID, Staff_Role_ID, Staff_Fname, Staff_Lname, Staff_Email, Staff_Phone, Staff_PassHash, Staff_RegisDate, Staff_Status) 
            VALUES ($branch_id, $role_id, '$fname', '$lname', '$email', '$phone', '$pass_hash', '$date', 'Active')";
    executeQuery($sql);
    header("Location: admin_settings.php?tab=staff&onboarded=1");
    exit();
}

// Handle Personnel Update
if (isset($_POST['update_personnel'])) {
    $id = (int)$_POST['staff_id'];
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $branch_id = (int)$_POST['branch_id'];
    $role_id = (int)$_POST['role_id'];
    $status = safeEscape($_POST['status'] ?? 'Active');
    
    // Server-side validation
    if (!preg_match("/^[A-Za-z\s\-]+$/", $fname)) {
        header("Location: admin_settings.php?tab=staff&error=invalid_fname");
        exit();
    }
    if (!preg_match("/^[A-Za-z\s\-]+$/", $lname)) {
        header("Location: admin_settings.php?tab=staff&error=invalid_lname");
        exit();
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: admin_settings.php?tab=staff&error=invalid_email");
        exit();
    }
    if (!empty($phone)) {
        $phone_clean = preg_replace("/[^0-9]/", "", $phone);
        if (strlen($phone_clean) !== 11) {
            header("Location: admin_settings.php?tab=staff&error=invalid_phone");
            exit();
        }
        $phone = $phone_clean;
    }
    
    $fname = safeEscape($fname);
    $lname = safeEscape($lname);
    $email = safeEscape($email);
    $phone = safeEscape($phone);
    
    // Check email except self
    $check_email = executeQuery("SELECT * FROM STAFF WHERE Staff_Email = '$email' AND Staff_ID != $id");
    if ($check_email && $check_email->num_rows > 0) {
        header("Location: admin_settings.php?tab=staff&error=exists");
        exit();
    }
    
    $sql = "UPDATE STAFF SET Staff_Fname='$fname', Staff_Lname='$lname', Staff_Email='$email', Staff_Phone='$phone', Staff_Brnch_ID=$branch_id, Staff_Role_ID=$role_id, Staff_Status='$status' WHERE Staff_ID=$id";
    
    if (!empty($_POST['password'])) {
        $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql = "UPDATE STAFF SET Staff_Fname='$fname', Staff_Lname='$lname', Staff_Email='$email', Staff_Phone='$phone', Staff_Brnch_ID=$branch_id, Staff_Role_ID=$role_id, Staff_Status='$status', Staff_PassHash='$hashed' WHERE Staff_ID=$id";
    }
    
    executeQuery($sql);
    header("Location: admin_settings.php?tab=staff&updated=1");
    exit();
}

// Handle Update Menu Item
if (isset($_POST['update_menu_item'])) {
    $id = (int)$_POST['item_id'];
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
    
    $sql = "UPDATE MENU_ITEM SET Item_Name='$name', Item_Categ='$category', Item_Desc='$desc', Item_Price=$price, Item_Image='$image', Item_Req_Recipe='$req_recipe', Item_Req_Sides='$req_sides', Item_Req_Drinks='$req_drinks' WHERE Item_ID=$id";
    executeQuery($sql);
    header("Location: admin_settings.php?tab=menu&updated=1");
    exit();
}

// Handle Add Menu Item
if (isset($_POST['add_menu_item'])) {
    global $PAGE_ASSETS, $conn;
    $name = safeEscape($_POST['name']);
    $category = safeEscape($_POST['category']);
    $desc = safeEscape($_POST['desc']);
    $price = (float)$_POST['price'];
    $image = safeEscape($_POST['image']);
    
    $req_recipe = isset($_POST['req_recipe']) ? 'Y' : 'N';
    $req_sides = isset($_POST['req_sides']) ? 'Y' : 'N';
    $req_drinks = isset($_POST['req_drinks']) ? 'Y' : 'N';
    
    // Temporary Insert to get the last ID for unique filename
    $sql = "INSERT INTO MENU_ITEM (Item_Name, Item_Categ, Item_Desc, Item_Price, Item_IsAvail, Item_Image, Item_Req_Recipe, Item_Req_Sides, Item_Req_Drinks) 
            VALUES ('$name', '$category', '$desc', $price, 'Y', '', '$req_recipe', '$req_sides', '$req_drinks')";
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
    
    executeQuery("UPDATE MENU_ITEM SET Item_Image = '$image' WHERE Item_ID = $new_id");
    header("Location: admin_settings.php?tab=menu&added=1");
    exit();
}

// Handle Add Promotion
if (isset($_POST['add_promo'])) {
    $code = safeEscape($_POST['code']);
    $type = safeEscape($_POST['type']);
    $val = (float)$_POST['val'];
    $minAmt = (float)$_POST['min_amt'];
    $start = $_POST['start'];
    $end = $_POST['end'];
    
    $sql = "INSERT INTO PROMOTION (Promo_Code, Promo_DiscType, Promo_DiscVal, Promo_MinAmt, Promo_StartDate, Promo_EndDate) 
            VALUES ('$code', '$type', $val, $minAmt, '$start', '$end')";
    executeQuery($sql);
    header("Location: admin_settings.php?tab=promos");
    exit();
}

// Handle Toggle Branch Status
if (isset($_GET['toggle_branch'])) {
    $bid = (int)$_GET['toggle_branch'];
    $status = $_GET['status'] == 'Y' ? 'N' : 'Y';
    executeQuery("UPDATE BRANCH SET Brnch_Status = '$status' WHERE Brnch_ID = $bid");
    header("Location: admin_settings.php?tab=branches");
    exit();
}

// Handle Toggle Menu Availability
if (isset($_GET['toggle_item'])) {
    $iid = (int)$_GET['toggle_item'];
    $status = $_GET['status'] == 'Y' ? 'N' : 'Y';
    executeQuery("UPDATE MENU_ITEM SET Item_IsAvail = '$status' WHERE Item_ID = $iid");
    header("Location: admin_settings.php?tab=menu");
    exit();
}

// Handle Delete Promo
if (isset($_GET['del_promo'])) {
    $pid = (int)$_GET['del_promo'];
    executeQuery("DELETE FROM PROMOTION WHERE Promo_ID = $pid");
    header("Location: admin_settings.php?tab=promos");
    exit();
}

// Handle Delete Menu Item
if (isset($_GET['delete_item'])) {
    $iid = (int)$_GET['delete_item'];
    try {
        executeQuery("DELETE FROM MENU_ITEM WHERE Item_ID = $iid");
    } catch (Exception $e) {
        // Soft delete if it has order history
        executeQuery("UPDATE MENU_ITEM SET Item_IsAvail = 'D' WHERE Item_ID = $iid");
    }
    header("Location: admin_settings.php?tab=menu&deleted=1");
    exit();
}

// Handle Revoke Staff
if (isset($_GET['revoke_staff'])) {
    $sid = (int)$_GET['revoke_staff'];
    executeQuery("UPDATE STAFF SET Staff_Status = 'Deactivated' WHERE Staff_ID = $sid");
    header("Location: admin_settings.php?tab=staff");
    exit();
}

// Handle Approve Staff (Activation)
if (isset($_GET['approve_staff'])) {
    $sid = (int)$_GET['approve_staff'];
    $staff_res = executeQuery("SELECT r.Role_Name FROM STAFF s JOIN ROLE r ON s.Staff_Role_ID = r.Role_ID WHERE s.Staff_ID = $sid");
    if ($staff_res && $staff_res->num_rows > 0) {
        $staff = $staff_res->fetch_assoc();
        $status_to_set = ($staff['Role_Name'] === 'Branch Rider') ? 'Available' : 'Active';
        executeQuery("UPDATE STAFF SET Staff_Status = '$status_to_set' WHERE Staff_ID = $sid");
        header("Location: admin_settings.php?tab=staff&approved=1");
    } else {
        header("Location: admin_settings.php?tab=staff&error=not_found");
    }
    exit();
}

// Handle Confirm Revoke Staff
if (isset($_GET['confirm_revoke'])) {
    $sid = (int)$_GET['confirm_revoke'];
    executeQuery("UPDATE STAFF SET Staff_Status = 'Deactivated' WHERE Staff_ID = $sid");
    header("Location: admin_settings.php?tab=staff&revoked=1");
    exit();
}

$tab = $_GET['tab'] ?? 'staff';
global $PAGE_ASSETS, $ITEM_PICS_MAP;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC | HQ Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F4F4F4; }
        .kfc-font { font-family: 'Oswald', sans-serif; }
    </style>
</head>
<body class="flex">
    <aside class="w-64 bg-white border-r border-gray-100 h-screen sticky top-0 flex flex-col shadow-sm">
        <div class="p-8 bg-[#E4002B] flex flex-col items-center justify-center space-y-4">
            <div class="w-14 h-14 bg-white rounded-3xl flex items-center justify-center p-3 shadow-xl transform rotate-3">
                <img src="<?php echo $GLOBALS['PAGE_ASSETS']['logo']; ?>" class="w-full">
            </div>
            <div class="text-center">
                <span class="text-white kfc-font text-2xl tracking-tighter uppercase italic block leading-none">COMMAND HUB</span>
                <span class="text-white/60 text-[8px] font-black uppercase tracking-[0.3em] mt-1 block">Full Authority</span>
            </div>
        </div>

        <nav class="flex-1 px-4 overflow-y-auto pb-6 mt-6">
            <div class="px-4 py-2 text-[10px] font-black text-gray-300 uppercase tracking-[0.2em] mb-2 opacity-70">Administration</div>
            <div class="space-y-1">
                <a href="?tab=staff" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'staff' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">👥</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">Personnel</span>
                </a>
                <a href="?tab=customers" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'customers' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">👤</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">User Directory</span>
                </a>
                <a href="?tab=branches" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'branches' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">🏪</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">Global Branches</span>
                </a>
                <a href="?tab=menu" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'menu' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">🍗</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">Master Menu</span>
                </a>
                <a href="?tab=promos" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'promos' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">🔥</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">Campaigns</span>
                </a>
                <a href="?tab=reports" class="flex items-center gap-4 px-6 py-4 rounded-2xl transition-all <?php echo $tab == 'reports' ? 'bg-red-50 text-[#E4002B] font-black italic shadow-sm' : 'text-zinc-600 hover:bg-gray-50 hover:text-zinc-900'; ?>">
                    <span class="text-lg">📈</span>
                    <span class="text-[11px] font-black uppercase tracking-wider italic">Reports</span>
                </a>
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
            <a href="logout.php" class="flex items-center justify-center gap-3 bg-zinc-900 text-white w-full py-4 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-[#E4002B] transition-all shadow-lg shadow-zinc-200">
                Logout
            </a>
        </div>
    </aside>

    <main class="flex-1 p-8">
        <?php if($tab == 'staff'): ?>
            <?php if(isset($_GET['error'])): ?>
                <div class="mb-6 bg-red-50 border border-red-100 p-4 rounded-2xl flex items-center gap-3 text-[#E4002B] text-[10px] font-black uppercase tracking-widest italic animate-pulse">
                    <span class="bg-[#E4002B] text-white px-2 py-0.5 rounded-lg">Error</span>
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
            <?php if(isset($_GET['approved'])): ?>
                <div class="mb-6 bg-green-50 border border-green-100 p-4 rounded-2xl flex items-center gap-3 text-green-600 text-[10px] font-black uppercase tracking-widest italic animate-pulse">
                    <span class="bg-green-500 text-white px-2 py-0.5 rounded-lg font-black shrink-0">Success</span>
                    <span>Personnel approved and activated!</span>
                </div>
            <?php endif; ?>

            <header class="flex justify-between items-center mb-10">
                <div>
                    <h1 class="kfc-font text-4xl text-gray-900 uppercase italic leading-none">Command Hierarchy</h1>
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mt-2 italic">Register and manage Branch Managers and system personnel</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest italic">Store Focus:</span>
                        <select onchange="window.location.href='?tab=staff&f_branch=' + this.value" class="bg-transparent text-[10px] font-black uppercase text-[#E4002B] outline-none cursor-pointer">
                            <option value="">All Branches</option>
                            <?php 
                            $f_brs = executeQuery("SELECT Brnch_ID, Brnch_Name FROM BRANCH");
                            $active_f = $_GET['f_branch'] ?? '';
                            while($fb = $f_brs->fetch_assoc()):
                            ?>
                                <option value="<?php echo $fb['Brnch_ID']; ?>" <?php echo $active_f == $fb['Brnch_ID'] ? 'selected' : ''; ?>><?php echo $fb['Brnch_Name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <button onclick="openOnboardModal()" class="bg-zinc-900 text-white px-8 py-4 rounded-[2rem] font-black text-xs uppercase tracking-widest hover:bg-[#E4002B] transition-all shadow-xl shadow-zinc-100 italic">Add Staff</button>
                </div>
            </header>

            <?php 
            $pending_actions = executeQuery("SELECT s.*, r.Role_Name, b.Brnch_Name FROM STAFF s JOIN ROLE r ON s.Staff_Role_ID = r.Role_ID JOIN BRANCH b ON s.Staff_Brnch_ID = b.Brnch_ID WHERE s.Staff_Status IN ('Pending Approval', 'Pending Deactivation')");
            if($pending_actions->num_rows > 0):
            ?>
            <div class="mb-12 bg-zinc-900 p-8 rounded-[3rem] shadow-2xl relative overflow-hidden">
                <div class="absolute top-0 right-0 p-10 opacity-10 text-9xl font-black italic text-white pointer-events-none">APPROVALS</div>
                <h3 class="kfc-font text-2xl text-white uppercase italic mb-6">Action Required: Field Approvals</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php while($ps = $pending_actions->fetch_assoc()): ?>
                    <div class="bg-white/10 backdrop-blur-md p-6 rounded-3xl border border-white/10 flex justify-between items-center group hover:bg-white/20 transition-all">
                        <div>
                            <p class="text-[10px] font-black <?php echo $ps['Staff_Status'] == 'Pending Approval' ? 'text-green-400' : 'text-red-400'; ?> uppercase tracking-widest mb-1 italic">
                                <?php echo $ps['Staff_Status'] == 'Pending Approval' ? 'Admission Request' : 'Deactivation Request'; ?>
                            </p>
                            <h4 class="font-bold text-white text-lg"><?php echo $ps['Staff_Fname'] . ' ' . $ps['Staff_Lname']; ?></h4>
                            <p class="text-xs text-zinc-400 uppercase font-black italic tracking-tighter"><?php echo $ps['Role_Name']; ?> @ <?php echo $ps['Brnch_Name']; ?></p>
                        </div>
                        <div class="flex gap-2">
                             <?php if($ps['Staff_Status'] == 'Pending Approval'): ?>
                                <div class="flex flex-col md:flex-row gap-2 items-center">
                                    <?php if($ps['Role_Name'] == 'Branch Rider'): ?>
                                         <span class="text-[8px] font-bold text-amber-400 bg-[#3F3F46]/60 px-3 py-1.5 rounded-xl uppercase tracking-wider block text-center border border-amber-500/20 italic">Field Request</span>
                                    <?php endif; ?>
                                    <div class="flex gap-2">
                                        <a href="?tab=staff&approve_staff=<?php echo $ps['Staff_ID']; ?>" class="bg-[#E4002B] text-white px-6 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-black transition-all shadow-xl shadow-red-900/40 italic">Approve</a>
                                        <a href="?tab=staff&revoke_staff=<?php echo $ps['Staff_ID']; ?>" onclick="return confirm('Reject this admission request?')" class="bg-white/10 text-white px-6 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-red-500 transition-all border border-white/20 italic">Reject</a>
                                    </div>
                                </div>
                             <?php else: ?>
                                 <a href="?tab=staff&confirm_revoke=<?php echo $ps['Staff_ID']; ?>" onclick="return confirm('Confirm deactivation?')" class="bg-red-500 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase hover:bg-red-600 shadow-lg shadow-red-900/20">Confirm</a>
                                 <a href="?tab=staff&approve_staff=<?php echo $ps['Staff_ID']; ?>" class="bg-zinc-800 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase hover:bg-zinc-700">Dismiss</a>
                             <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Personnel Modal (Add/Edit) -->
            <div id="manager-modal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-[100] flex items-center justify-center p-4 overflow-y-auto">
                <div class="bg-white w-full max-w-2xl my-auto p-6 md:p-10 rounded-[2rem] md:rounded-[3rem] shadow-2xl relative max-h-[95vh] overflow-y-auto">
                    <button onclick="document.getElementById('manager-modal').classList.add('hidden')" class="absolute top-6 right-8 text-gray-400 hover:text-[#E4002B] font-bold text-lg">✕</button>
                    
                    <h2 id="modal-title" class="kfc-font text-3xl mb-8 uppercase italic underline decoration-[#E4002B] decoration-4 underline-offset-8">Onboard Personnel</h2>
                    
                    <form method="POST" id="staff-form" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <input type="hidden" name="onboard_personnel" id="staff-action" value="1">
                        <input type="hidden" name="staff_id" id="staff-id">

                        <div id="modal-validation-error" class="hidden md:col-span-2 bg-red-100 border border-red-200 text-[#E4002B] p-4 rounded-xl text-[10px] font-black uppercase tracking-widest italic flex items-center gap-2">
                             <span>⚠️</span> <span id="modal-validation-error-text"></span>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">First Name</label>
                            <input type="text" name="fname" id="staff-fname" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 text-sm font-bold focus:bg-white focus:ring-2 focus:ring-[#E4002B] outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Last Name</label>
                            <input type="text" name="lname" id="staff-lname" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 text-sm font-bold focus:bg-white focus:ring-2 focus:ring-[#E4002B] outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Official Email</label>
                            <input type="email" name="email" id="staff-email" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 text-sm font-bold focus:bg-white focus:ring-2 focus:ring-[#E4002B] outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Phone Number</label>
                            <input type="text" name="phone" id="staff-phone" class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 text-sm font-bold focus:bg-white focus:ring-2 focus:ring-[#E4002B] outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Assigned Role</label>
                            <select name="role_id" id="staff-role" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 text-sm font-bold appearance-none italic">
                                <?php 
                                $roles_q = executeQuery("SELECT * FROM ROLE WHERE Role_Name != 'Admin'");
                                while($r = $roles_q->fetch_assoc()):
                                ?>
                                <option value="<?php echo $r['Role_ID']; ?>"><?php echo $r['Role_Name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Deployment Branch</label>
                            <select name="branch_id" id="staff-branch" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 text-sm font-bold appearance-none italic">
                                <?php 
                                $brs = executeQuery("SELECT Brnch_ID, Brnch_Name FROM BRANCH");
                                while($br = $brs->fetch_assoc()) {
                                    echo "<option value='{$br['Brnch_ID']}'>{$br['Brnch_Name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Account Status</label>
                            <select name="status" id="staff-status" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 text-sm font-bold appearance-none italic">
                                <option value="Active">Active</option>
                                <option value="Pending Approval">Pending Approval</option>
                                <option value="Pending Deactivation">Pending Deactivation</option>
                                <option value="Suspended">Suspended</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                             <label id="pass-label" class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Account Security Key</label>
                             <input type="password" name="password" id="staff-pass" value="password123" class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 font-mono text-sm tracking-widest">
                             <p id="pass-hint" class="text-[9px] text-gray-400 italic mt-2 ml-2 uppercase tracking-tighter">Default key is password123. Ensure user updates this upon first login.</p>
                        </div>
                        <div class="md:col-span-2 pt-4">
                            <button type="submit" id="staff-submit" class="bg-zinc-900 text-white w-full py-5 rounded-[2rem] kfc-font text-xl uppercase italic tracking-widest hover:bg-[#E4002B] transition-all shadow-xl shadow-zinc-100">Confirm Onboarding</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php 
            $f_branch_id = $_GET['f_branch'] ?? '';
            $br_query = "SELECT * FROM BRANCH";
            if($f_branch_id) $br_query .= " WHERE Brnch_ID = " . (int)$f_branch_id;
            $br_query .= " ORDER BY Brnch_Name ASC";
            
            $br_groups = executeQuery($br_query);
            while($bg = $br_groups->fetch_assoc()):
                $bid = $bg['Brnch_ID'];
                $members = executeQuery("SELECT s.*, r.Role_Name FROM STAFF s JOIN ROLE r ON s.Staff_Role_ID = r.Role_ID WHERE s.Staff_Brnch_ID = $bid AND s.Staff_Status != 'Deactivated'");
                if($members->num_rows > 0):
            ?>
            <div class="mb-12">
                <div class="flex items-center gap-4 mb-6">
                    <h3 class="kfc-font text-2xl text-gray-400 uppercase italic"><?php echo $bg['Brnch_Name']; ?> Team</h3>
                    <div class="h-px flex-1 bg-gray-100"></div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php while($s = $members->fetch_assoc()): ?>
                    <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm relative group hover:shadow-md transition-all">
                        <div class="flex items-start justify-between mb-4">
                            <div class="w-12 h-12 bg-zinc-100 rounded-full flex items-center justify-center font-black text-xl uppercase italic text-zinc-400 shrink-0 border-2 border-white shadow-sm"><?php echo substr($s['Staff_Fname'],0,1); ?></div>
                            <span class="bg-red-50 text-[#E4002B] px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-widest"><?php echo $s['Role_Name']; ?></span>
                        </div>
                        <h4 class="font-black text-zinc-900 text-xl mb-1 uppercase tracking-tighter italic">
                            <?php echo $s['Staff_Fname'] . ' ' . $s['Staff_Lname']; ?>
                            <?php if($s['Staff_Status'] === 'Pending Approval'): ?>
                                <span class="ml-2 bg-amber-100 text-amber-700 text-[8px] px-2 py-0.5 rounded-lg font-black uppercase tracking-widest italic">Pending Admission</span>
                            <?php elseif($s['Staff_Status'] === 'Pending Deactivation'): ?>
                                <span class="ml-2 bg-red-100 text-red-700 text-[8px] px-2 py-0.5 rounded-lg font-black uppercase tracking-widest italic">Deactivation Required</span>
                            <?php endif; ?>
                        </h4>
                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-[0.2em] mb-6 italic leading-none"><?php echo $s['Role_Name']; ?> @ <?php echo $bg['Brnch_Name']; ?></p>
                        <div class="pt-4 border-t border-gray-50 flex justify-between items-center">
                            <div class="flex gap-4">
                                <?php if($s['Staff_Status'] === 'Pending Approval'): ?>
                                     <a href="?tab=staff&approve_staff=<?php echo $s['Staff_ID']; ?>" class="bg-[#E4002B] text-white text-[10px] font-black uppercase tracking-widest px-4 py-2 rounded-xl hover:bg-black transition-all shadow-lg shadow-red-100 italic">Approve</a>
                                <?php elseif($s['Staff_Status'] === 'Pending Deactivation'): ?>
                                     <a href="?tab=staff&confirm_revoke=<?php echo $s['Staff_ID']; ?>" onclick="return confirm('Confirm deactivation?')" class="text-red-600 text-[10px] font-black uppercase tracking-widest border border-red-100 px-3 py-1 rounded-lg hover:bg-red-50">Confirm Deactivation</a>
                                <?php else: ?>
                                <button onclick='editStaff(<?php echo htmlspecialchars(json_encode($s), ENT_QUOTES, "UTF-8"); ?>)' class="text-[#E4002B] text-[10px] font-black uppercase tracking-widest italic underline hover:text-black transition-colors">Edit Personnel</button>
                                    <a href="?tab=staff&revoke_staff=<?php echo $s['Staff_ID']; ?>" onclick="return confirm('Deactivate this staff account?')" class="text-gray-400 text-[10px] font-black uppercase tracking-widest hover:text-red-500 italic">Deactivate</a>
                                <?php endif; ?>
                            </div>
                            <span class="text-[9px] text-gray-300 font-bold uppercase italic">Since <?php echo date('M Y', strtotime($s['Staff_RegisDate'])); ?></span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; endwhile; ?>

        <?php elseif($tab == 'branches'): ?>
            <header class="flex justify-between items-center mb-10">
                <h1 class="kfc-font text-4xl text-gray-900 uppercase italic">Active Branches</h1>
                <button onclick="document.getElementById('add-branch-modal').classList.toggle('hidden')" class="bg-zinc-900 text-white px-6 py-3 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-black">New Branch</button>
            </header>

            <div id="add-branch-modal" class="hidden mb-8 bg-white p-8 rounded-[2rem] border border-gray-100 shadow-xl">
                 <form method="POST" class="flex gap-4 items-end">
                     <input type="hidden" name="add_branch" value="1">
                     <div class="flex-1">
                         <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Branch Name</label>
                         <input type="text" name="name" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3" placeholder="BGC Stopover">
                     </div>
                     <div class="flex-1">
                         <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">City</label>
                         <input type="text" name="city" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3" placeholder="Taguig">
                     </div>
                     <button type="submit" class="bg-[#E4002B] text-white px-8 py-3 rounded-xl font-bold">SAVE</button>
                 </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php while($b = $branches_result->fetch_assoc()): ?>
                <div class="bg-white p-8 rounded-[2rem] border border-gray-100 shadow-sm hover:shadow-md transition-all">
                    <div class="flex justify-between items-start mb-6">
                        <div class="w-12 h-12 bg-red-50 rounded-2xl flex items-center justify-center text-xl text-[#E4002B]">🏪</div>
                        <a href="?tab=branches&toggle_branch=<?php echo $b['Brnch_ID']; ?>&status=<?php echo $b['Brnch_Status']; ?>" class="<?php echo $b['Brnch_Status'] == 'Y' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'; ?> px-3 py-1 rounded-full text-[9px] font-black uppercase">
                            <?php echo $b['Brnch_Status'] == 'Y' ? 'Active' : 'Closed'; ?>
                        </a>
                    </div>
                    <h3 class="kfc-font text-2xl text-gray-900 mb-1 leading-tight"><?php echo $b['Brnch_Name']; ?></h3>
                    <p class="text-xs text-gray-400 font-medium mb-6"><?php echo $b['Brnch_City']; ?></p>
                    <div class="flex gap-4">
                         <a href="branch_config.php?id=<?php echo $b['Brnch_ID']; ?>" class="flex-1 text-center text-[10px] font-black uppercase tracking-widest border border-gray-100 py-3 rounded-xl hover:bg-gray-50" title="Configure branch profile (Details, Hours, Menu)">Config</a>
                         <a href="manager_dashboard.php?branch_id=<?php echo $b['Brnch_ID']; ?>" class="flex-1 text-center text-[10px] font-black uppercase tracking-widest bg-gray-50 py-3 rounded-xl hover:bg-gray-100">Operations</a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

        <?php elseif($tab == 'menu'): ?>
            <header class="flex justify-between items-center mb-10">
                <div class="flex flex-col flex-1">
                    <h1 class="kfc-font text-4xl text-gray-900 uppercase italic tracking-tighter">Kitchen Catalog</h1>
                    <div class="flex items-center gap-4 mt-2">
                         <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest italic leading-none">Manage global menu items across all branches</p>
                         <form class="flex-1 max-w-sm">
                             <input type="hidden" name="tab" value="menu">
                             <div class="relative">
                                 <input type="text" name="search" value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" placeholder="Search catalog..." class="w-full bg-white border border-gray-100 rounded-xl px-4 py-2 text-[10px] font-bold outline-none focus:ring-2 focus:ring-[#E4002B] shadow-sm">
                                 <button type="submit" class="absolute right-3 top-2 text-gray-400">🔍</button>
                             </div>
                         </form>
                    </div>
                </div>
                <div class="flex gap-4">
                    <button onclick="document.getElementById('menu-modal').classList.toggle('hidden')" class="bg-zinc-900 text-white px-6 py-3 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-black">Add Item</button>
                </div>
            </header>

            <div id="edit-menu-modal" class="hidden mb-8 bg-white p-8 rounded-[2rem] border border-[#E4002B] border-2 shadow-2xl overflow-hidden relative">
                <div class="absolute top-0 right-0 p-4">
                    <button onclick="document.getElementById('edit-menu-modal').classList.add('hidden')" class="text-gray-400 hover:text-red-500 font-black text-xs uppercase tracking-widest">Close ✕</button>
                </div>
                <h3 class="kfc-font text-xl mb-6 uppercase text-[#E4002B] italic">Edit Menu Item Configuration</h3>
                <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <input type="hidden" name="update_menu_item" value="1">
                    <input type="hidden" name="item_id" id="edit-item-id">
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Item Name</label>
                        <input type="text" name="name" id="edit-item-name" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500">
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
                        <textarea name="desc" id="edit-item-desc" rows="2" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-sm"></textarea>
                    </div>
                    <div class="flex flex-col">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Price (₱)</label>
                        <input type="number" step="0.01" name="price" id="edit-item-price" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Image Source (URL or Upload File)</label>
                        <div class="flex flex-col gap-3">
                            <input type="text" name="image" id="edit-item-image" placeholder="https://example.com/image.jpg" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500">
                            <div class="relative">
                                <input type="file" name="image_file" id="edit-item-file" class="hidden" onchange="previewFile(this, 'edit-item-preview')">
                                <button type="button" onclick="document.getElementById('edit-item-file').click()" class="w-full border-2 border-dashed border-gray-200 rounded-xl py-3 text-[10px] font-black uppercase text-gray-400 hover:border-red-400 hover:text-red-400 transition-all">Or Upload From Machine</button>
                            </div>
                        </div>
                        <p class="text-[8px] text-gray-400 mt-1 font-bold italic uppercase tracking-tighter">You can provide a URL or upload a file from your computer</p>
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

            <div id="menu-modal" class="hidden mb-8 bg-white p-8 rounded-[2rem] border border-gray-100 shadow-xl overflow-hidden">
                <h3 class="kfc-font text-xl mb-6 uppercase">New Item Registration</h3>
                <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <input type="hidden" name="add_menu_item" value="1">
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Item Name</label>
                        <input type="text" name="name" required placeholder="e.g., 6-Pc Bucket" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Category</label>
                        <select name="category" required onchange="handleCategoryRequirementChange(this, 'add-')" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-xs font-bold appearance-none">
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
                        <textarea name="desc" rows="2" placeholder="Tell us about this finger-lickin' item..." class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-red-500"></textarea>
                    </div>
                    <div class="flex flex-col">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Price (₱)</label>
                        <input type="number" step="0.01" name="price" required placeholder="0.00" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Image Source (URL or Upload File)</label>
                        <div class="flex flex-col gap-3">
                            <input type="text" name="image" id="menu-image-input" placeholder="https://example.com/image.jpg" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500">
                            <div class="relative">
                                <input type="file" name="image_file" id="add-item-file" class="hidden" onchange="previewFile(this, 'menu-image-preview')">
                                <button type="button" onclick="document.getElementById('add-item-file').click()" class="w-full border-2 border-dashed border-gray-200 rounded-xl py-3 text-[10px] font-black uppercase text-gray-400 hover:border-red-400 hover:text-red-400 transition-all">Or Upload From Machine</button>
                            </div>
                        </div>
                        <p class="text-[8px] text-gray-400 mt-1 font-bold italic uppercase tracking-tighter">You can provide a URL or upload a file from your computer</p>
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
                <script>
                    document.getElementById('menu-image-input').addEventListener('input', function(e) {
                        const preview = document.getElementById('menu-image-preview');
                        if (e.target.value) {
                            preview.src = e.target.value;
                            preview.classList.remove('opacity-50');
                        } else {
                            preview.src = '<?php echo $PAGE_ASSETS['fallback_img']; ?>';
                            preview.classList.add('opacity-50');
                        }
                    });
                </script>
            </div>

            <div class="mb-10 flex flex-wrap items-center gap-4 border-b border-gray-100 pb-4 overflow-x-auto">
                <?php 
                $active_categ = $_GET['category'] ?? 'All';
                $categories = ['All', 'Buckets', 'Chicken Meals', 'Burgers & Sandwiches', 'Snacks', 'Desserts', 'Drinks'];
                foreach($categories as $cat):
                ?>
                <a href="?tab=menu&category=<?php echo urlencode($cat); ?>&search=<?php echo urlencode($_GET['search'] ?? ''); ?>" 
                   class="px-5 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all <?php echo $active_categ == $cat ? 'bg-[#E4002B] text-white shadow-lg shadow-red-100' : 'bg-white text-gray-400 hover:bg-gray-100'; ?>">
                    <?php echo $cat; ?>
                </a>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-6">
                <?php 
                $search = safeEscape($_GET['search'] ?? '');
                $cat_filter = safeEscape($_GET['category'] ?? 'All');
                $menu_sql = "SELECT * FROM MENU_ITEM WHERE Item_IsAvail != 'D'";
                if ($search) {
                    $menu_sql .= " AND (Item_Name LIKE '%$search%' OR Item_Categ LIKE '%$search%')";
                }
                if ($cat_filter != 'All') {
                    $menu_sql .= " AND Item_Categ = '$cat_filter'";
                }
                $menu_res = executeQuery($menu_sql);
                while($item = $menu_res->fetch_assoc()): 
                    $item_name_raw = $item['Item_Name'] ?? '';
                    $item_name_up = strtoupper((string)$item_name_raw);
                    $item_img = $item['Item_Image'] ?? '';
                    
                    $mapped_image = resolveItemImage($item_img, $item_name_raw);
                ?>
                <div class="bg-white rounded-[2rem] overflow-hidden shadow-sm border border-gray-100 group hover:shadow-xl transition-all h-full flex flex-col">
                    <div class="h-44 relative bg-zinc-100 flex items-center justify-center overflow-hidden">
                        <img src="<?php echo $mapped_image; ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
                        <div class="absolute top-4 right-4 flex gap-2">
                            <a href="?tab=menu&toggle_item=<?php echo $item['Item_ID']; ?>&status=<?php echo $item['Item_IsAvail']; ?>" class="px-3 py-1 rounded-full text-[8px] font-black uppercase tracking-widest shadow-sm <?php echo $item['Item_IsAvail'] == 'Y' ? 'bg-white text-green-600' : 'bg-red-500 text-white'; ?>">
                                <?php echo $item['Item_IsAvail'] == 'Y' ? 'Available' : 'Sold Out'; ?>
                            </a>
                        </div>
                        <?php 
                            $js_item = $item;
                            $js_item['mapped_image'] = $mapped_image;
                        ?>
                        <div class="absolute bottom-4 left-4 flex gap-2 opacity-0 group-hover:opacity-100 transition-all transform translate-y-2 group-hover:translate-y-0">
                            <button onclick='openEditMenu(<?php echo htmlspecialchars(json_encode($js_item), ENT_QUOTES, "UTF-8"); ?>)' class="bg-white/90 backdrop-blur text-zinc-900 px-3 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-widest">Edit</button>
                            <a href="?tab=menu&delete_item=<?php echo $item['Item_ID']; ?>" onclick="return confirm('Permanently delete this item?')" class="bg-red-600/90 backdrop-blur text-white px-3 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-widest">Delete</a>
                        </div>
                    </div>
                    <div class="p-6 flex-1 flex flex-col">
                         <h4 class="kfc-font text-xl text-gray-900 uppercase italic mb-1 truncate"><?php echo $item['Item_Name']; ?></h4>
                         <p class="text-[9px] text-gray-400 font-bold uppercase tracking-widest mb-4"><?php echo $item['Item_Categ']; ?></p>
                         <p class="font-black text-[#E4002B] text-lg">₱<?php echo number_format($item['Item_Price'], 2); ?></p>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

        <?php elseif($tab == 'promos'): ?>
            <header class="flex justify-between items-center mb-10">
                <h1 class="kfc-font text-4xl text-gray-900 uppercase italic">Global Campaigns</h1>
                <button onclick="document.getElementById('promo-modal').classList.toggle('hidden')" class="bg-[#E4002B] text-white px-6 py-3 rounded-2xl font-black text-xs uppercase tracking-widest">New Code</button>
            </header>

            <div id="promo-modal" class="hidden mb-8 bg-white p-8 rounded-[2rem] border border-gray-100 shadow-xl">
                 <h3 class="kfc-font text-xl mb-6 uppercase">Commercial Promotion Setup</h3>
                 <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-6">
                     <input type="hidden" name="add_promo" value="1">
                     <div>
                         <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Code</label>
                         <input type="text" name="code" required placeholder="CHICKEN70" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 font-bold">
                     </div>
                     <div>
                         <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Discount Type</label>
                         <select name="type" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-xs font-black">
                             <option>Percentage</option>
                             <option>Fixed Amount</option>
                         </select>
                     </div>
                     <div>
                         <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Value</label>
                         <input type="number" step="0.01" name="val" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                     </div>
                     <div>
                         <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Min. Order (₱)</label>
                         <input type="number" step="0.01" name="min_amt" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                     </div>
                     <div>
                         <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Start Date</label>
                         <input type="date" name="start" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                     </div>
                     <div>
                         <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">End Date</label>
                         <input type="date" name="end" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                     </div>
                     <div class="md:col-span-2 flex items-end">
                         <button type="submit" class="bg-black text-white w-full py-4 rounded-xl font-black text-xs uppercase tracking-widest">Launch Promotion</button>
                     </div>
                 </form>
            </div>

            <div class="space-y-4">
                 <?php while($p = $promos_result->fetch_assoc()): ?>
                 <div class="bg-white p-6 rounded-2xl flex items-center justify-between border border-gray-100 shadow-sm">
                     <div class="flex items-center gap-6">
                         <div class="bg-amber-100 text-amber-600 px-4 py-2 rounded-xl kfc-font text-xl"><?php echo $p['Promo_Code']; ?></div>
                         <div>
                             <p class="font-bold text-gray-900"><?php echo $p['Promo_DiscType']; ?> Bonus</p>
                             <p class="text-[10px] text-green-500 font-black uppercase">Valid until <?php echo $p['Promo_EndDate']; ?></p>
                         </div>
                     </div>
                     <a href="?tab=promos&del_promo=<?php echo $p['Promo_ID']; ?>" onclick="return confirm('Delete promo?')" class="text-gray-400 hover:text-red-500">🗑️</a>
                 </div>
                 <?php endwhile; ?>
            </div>

        <?php elseif($tab == 'reports'): ?>
            <header class="mb-16 text-center">
                <h1 class="kfc-font text-6xl text-zinc-900 uppercase italic tracking-tighter leading-none mb-4">Global Performance Intelligence</h1>
                <p class="text-[12px] text-gray-400 font-extrabold uppercase tracking-[0.4em]">Bucket Analytics • Real-Time Data Stream</p>
            </header>
            
            <!-- Statistical Grid -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-16">
                <!-- Revenue -->
                <div class="bg-white p-10 rounded-[3rem] shadow-sm relative overflow-hidden group border border-gray-100 flex flex-col justify-between h-52">
                    <div class="absolute top-10 right-0 w-2 h-20 bg-[#E4002B] rounded-l-full"></div>
                    <div>
                         <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 italic">Branch Revenue</p>
                         <div class="w-8 h-1 bg-gray-100 mb-6"></div>
                    </div>
                    <p id="stat-revenue" class="text-5xl font-black text-[#E4002B] kfc-font italic">₱<?php echo number_format($total_rev ?? 0, 2); ?></p>
                </div>

                <!-- Tickets -->
                <div class="bg-white p-10 rounded-[3rem] shadow-sm border border-gray-100 flex flex-col justify-between h-52">
                    <div>
                         <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 italic">Total Tickets</p>
                         <div class="w-8 h-1 bg-gray-100 mb-6"></div>
                    </div>
                    <p id="stat-tickets" class="text-5xl font-black text-zinc-900 kfc-font italic"><?php echo number_format($total_orders ?? 0); ?></p>
                </div>

                <!-- Customers -->
                <div class="bg-white p-10 rounded-[3rem] shadow-sm border border-gray-100 flex flex-col justify-between h-52">
                    <div>
                         <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 italic">Active Customers</p>
                         <div class="w-8 h-1 bg-gray-100 mb-6"></div>
                    </div>
                    <p id="stat-customers" class="text-5xl font-black text-zinc-900 kfc-font italic"><?php echo number_format($total_custs ?? 0); ?></p>
                </div>

                <!-- Health -->
                <div class="bg-white p-10 rounded-[3rem] shadow-sm border border-gray-100 flex flex-col justify-between h-52">
                    <div>
                         <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 italic">System Health</p>
                         <div class="w-8 h-1 bg-gray-100 mb-6"></div>
                    </div>
                    <div>
                         <p id="stat-health" class="text-4xl font-black text-green-500 italic uppercase kfc-font leading-none tracking-tighter">Optimal</p>
                    </div>
                </div>
            </div>

            <!-- Branch Matrix -->
            <div class="bg-white rounded-[4rem] border border-gray-100 shadow-2xl overflow-hidden">
                <div class="px-12 py-12 border-b border-gray-50 flex justify-between items-center bg-gray-50/20">
                    <h3 class="kfc-font text-4xl uppercase italic tracking-tighter">Branch Performance Matrix</h3>
                    <div class="flex items-center gap-3">
                         <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
                         <div class="bg-green-50 text-green-600 px-6 py-2 rounded-full text-[10px] font-black uppercase tracking-[0.2em] border border-green-100">Live Updates</div>
                    </div>
                </div>
                <div class="px-4">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em]">
                                <th class="px-10 py-10">Branch Location</th>
                                <th class="px-10 py-10">Total Revenue</th>
                                <th class="px-10 py-10 text-center">Order Vol.</th>
                                <th class="px-10 py-10 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody id="branch-matrix-body" class="divide-y divide-gray-50 italic">
                            <?php 
                            $br_rep = executeQuery("SELECT b.Brnch_Name, SUM(o.Order_TotalAmt) as rev, COUNT(o.Order_ID) as vol, b.Brnch_Status FROM BRANCH b LEFT JOIN `ORDER` o ON b.Brnch_ID = o.Order_Brnch_ID GROUP BY b.Brnch_ID");
                            while($row = $br_rep->fetch_assoc()):
                            ?>
                            <tr class="hover:bg-gray-50/50 transition-all duration-300">
                                <td class="px-10 py-10 font-black text-xl text-zinc-900"><?php echo $row['Brnch_Name']; ?></td>
                                <td class="px-10 py-10 font-black text-xl text-[#E4002B]">₱<?php echo number_format($row['rev'] ?? 0, 2); ?></td>
                                <td class="px-10 py-10 text-xl text-zinc-600 font-bold text-center"><?php echo $row['vol'] ?? 0; ?></td>
                                <td class="px-10 py-10 text-right">
                                     <div class="flex items-center justify-end gap-3">
                                          <span class="w-2.5 h-2.5 <?php echo $row['Brnch_Status'] == 'Y' ? 'bg-green-500 ring-4 ring-green-100' : 'bg-gray-300 ring-4 ring-gray-100'; ?> rounded-full"></span>
                                          <span class="text-sm font-black uppercase <?php echo $row['Brnch_Status'] == 'Y' ? 'text-zinc-900' : 'text-gray-400'; ?>"><?php echo $row['Brnch_Status'] == 'Y' ? 'Online' : 'Offline'; ?></span>
                                     </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif($tab == 'customers'): ?>
            <header class="mb-16">
                <h1 class="kfc-font text-6xl text-zinc-900 uppercase italic tracking-tighter leading-none mb-4">Customer Intelligence</h1>
                <p class="text-[12px] text-gray-400 font-extrabold uppercase tracking-[0.4em]">Active Member Profiles</p>
            </header>

            <div class="bg-white rounded-[4rem] border border-gray-100 shadow-2xl overflow-hidden">
                <div class="px-12 py-12 border-b border-gray-50 flex justify-between items-center bg-gray-50/20">
                    <h3 class="kfc-font text-4xl uppercase italic tracking-tighter">Registered Members Matrix</h3>
                    <div class="bg-zinc-900 text-white px-6 py-2 rounded-full text-[10px] font-black uppercase tracking-[0.2em]">
                        Total: <?php echo executeQuery("SELECT COUNT(*) as c FROM CUSTOMER")->fetch_assoc()['c']; ?>
                    </div>
                </div>
                <div class="px-4">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em]">
                                <th class="px-10 py-10">Member Name</th>
                                <th class="px-10 py-10">Contact Intel</th>
                                <th class="px-10 py-10 text-right">Join Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 italic">
                            <?php 
                            $cust_q = executeQuery("SELECT * FROM CUSTOMER ORDER BY Cust_RegisDate DESC");
                            while($c = $cust_q->fetch_assoc()):
                            ?>
                            <tr class="hover:bg-gray-50/50 transition-all duration-300">
                                <td class="px-10 py-10">
                                     <div class="flex items-center gap-4">
                                          <div class="w-12 h-12 bg-zinc-100 rounded-full flex items-center justify-center kfc-font text-2xl text-zinc-400 uppercase italic">
                                               <?php echo substr($c['Cust_Fname'], 0, 1); ?>
                                          </div>
                                          <div>
                                               <p class="font-black text-xl text-zinc-900"><?php echo $c['Cust_Fname'] . ' ' . $c['Cust_Lname']; ?></p>
                                               <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest italic">ID: #CUST-<?php echo str_pad($c['Cust_ID'], 5, '0', STR_PAD_LEFT); ?></p>
                                          </div>
                                     </div>
                                </td>
                                <td class="px-10 py-10">
                                     <p class="text-sm font-bold text-zinc-600"><?php echo $c['Cust_Email']; ?></p>
                                     <p class="text-[10px] font-black text-gray-400 uppercase italic"><?php echo $c['Cust_Phone']; ?></p>
                                </td>
                                <td class="px-10 py-10 text-right">
                                     <p class="text-sm font-black text-zinc-900 uppercase italic tracking-tighter"><?php echo date('M d, Y', strtotime($c['Cust_RegisDate'])); ?></p>
                                     <p class="text-[9px] text-gray-400 font-bold uppercase"><?php echo date('h:i A', strtotime($c['Cust_RegisDate'])); ?></p>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endif; ?>
        <?php $FOOTER_COMPACT = true; include 'footer.php'; ?>
    </main>
    <script>
        function editStaff(staff) {
            document.getElementById('modal-title').innerText = 'Modify Personnel';
            const actionInput = document.getElementById('staff-action');
            actionInput.name = 'update_personnel';
            actionInput.value = '1';
            
            const errorDiv = document.getElementById('modal-validation-error');
            if (errorDiv) errorDiv.classList.add('hidden');
            
            document.getElementById('staff-id').value = staff.Staff_ID;
            document.getElementById('staff-fname').value = staff.Staff_Fname;
            document.getElementById('staff-lname').value = staff.Staff_Lname;
            document.getElementById('staff-email').value = staff.Staff_Email;
            document.getElementById('staff-phone').value = staff.Staff_Phone || '';
            document.getElementById('staff-role').value = staff.Staff_Role_ID;
            document.getElementById('staff-branch').value = staff.Staff_Brnch_ID;
            document.getElementById('staff-status').value = staff.Staff_Status || 'Active';
            const passInput = document.getElementById('staff-pass');
            if (passInput) {
                passInput.placeholder = '••••••••';
                passInput.value = '';
                passInput.required = false;
            }
            const passLabel = document.getElementById('pass-label');
            if (passLabel) passLabel.innerText = 'Update Security Key (Leave blank to keep same)';
            const passHint = document.getElementById('pass-hint');
            if (passHint) passHint.innerText = 'Only enter a value if you wish to reset this user\'s access key.';
            const submitBtn = document.getElementById('staff-submit');
            if (submitBtn) submitBtn.innerText = 'Update Details';
            document.getElementById('manager-modal').classList.remove('hidden');
        }

        function openOnboardModal() {
            document.getElementById('modal-title').innerText = 'Onboard Personnel';
            document.getElementById('staff-action').name = 'onboard_personnel';
            document.getElementById('staff-id').value = '';
            document.getElementById('staff-fname').value = '';
            document.getElementById('staff-lname').value = '';
            document.getElementById('staff-email').value = '';
            document.getElementById('staff-phone').value = '';
            document.getElementById('staff-role').value = '2'; // Default Manager
            
            const errorDiv = document.getElementById('modal-validation-error');
            if (errorDiv) errorDiv.classList.add('hidden');
            
            const passInput = document.getElementById('staff-pass');
            if (passInput) {
                passInput.value = 'password123';
                passInput.required = true;
            }
            const passLabel = document.getElementById('pass-label');
            if (passLabel) passLabel.innerText = 'Account Security Key';
            const passHint = document.getElementById('pass-hint');
            if (passHint) passHint.innerText = 'Default key is password123. Ensure user updates this upon first login.';
            const submitBtn = document.getElementById('staff-submit');
            if (submitBtn) submitBtn.innerText = 'Confirm Onboarding';
            document.getElementById('manager-modal').classList.remove('hidden');
        }

        // Hook up Client-side Validation Error Trap
        const staffForm = document.getElementById('staff-form');
        if (staffForm) {
            staffForm.addEventListener('submit', function(e) {
                const errorDiv = document.getElementById('modal-validation-error');
                const errorText = document.getElementById('modal-validation-error-text');
                if (errorDiv) errorDiv.classList.add('hidden');
                
                const fname = document.getElementById('staff-fname').value.trim();
                const lname = document.getElementById('staff-lname').value.trim();
                const email = document.getElementById('staff-email').value.trim();
                const phone = document.getElementById('staff-phone').value.trim();
                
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

        function handleCategoryRequirementChange(selectElement, prefix) {
            const cat = selectElement.value.toLowerCase();
            const reqRecipe = document.getElementById(prefix + 'req-recipe');
            const reqSides = document.getElementById(prefix + 'req-sides');
            const reqDrinks = document.getElementById(prefix + 'req-drinks');
            
            if (!reqRecipe || !reqSides || !reqDrinks) return;
            
            if (cat.includes('chicken') || cat.includes('bucket')) {
                reqRecipe.checked = true;
                reqSides.checked = true;
                reqDrinks.checked = true;
            } else if (cat.includes('burger') || cat.includes('sandwiches')) {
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
                    preview.classList.remove('opacity-10');
                    preview.classList.remove('opacity-50');
                    preview.style.opacity = "1";
                    preview.className = 'h-full object-cover w-full';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        async function updateStats() {
            try {
                const response = await fetch('api_stats.php');
                const data = await response.json();
                
                if (data.error) return;

                // Update Counters
                const revElem = document.getElementById('stat-revenue');
                if (revElem) revElem.innerText = '₱' + data.revenue.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                const tickElem = document.getElementById('stat-tickets');
                if (tickElem) tickElem.innerText = data.tickets.toLocaleString();
                const custElem = document.getElementById('stat-customers');
                if (custElem) custElem.innerText = data.customers.toLocaleString();
                const healthElem = document.getElementById('stat-health');
                if (healthElem) healthElem.innerText = data.health;

                // Update Table
                const tbody = document.getElementById('branch-matrix-body');
                if (tbody) {
                    tbody.innerHTML = data.branches.map(br => `
                        <tr class="hover:bg-gray-50/50 transition-all duration-300">
                            <td class="px-10 py-10 font-black text-xl text-zinc-900">${br.name}</td>
                            <td class="px-10 py-10 font-black text-xl text-[#E4002B]">₱${br.revenue.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                            <td class="px-10 py-10 text-xl text-zinc-600 font-bold text-center">${br.volume}</td>
                            <td class="px-10 py-10 text-right">
                                 <div class="flex items-center justify-end gap-3">
                                      <span class="w-2.5 h-2.5 ${br.status === 'Online' ? 'bg-green-500 ring-4 ring-green-100' : 'bg-gray-300 ring-4 ring-gray-100'} rounded-full"></span>
                                      <span class="text-sm font-black uppercase ${br.status === 'Online' ? 'text-zinc-900' : 'text-gray-400'}">${br.status}</span>
                                 </div>
                            </td>
                        </tr>
                    `).join('');
                }

            } catch (err) {
                console.error('Failed to sync HQ stats:', err);
            }
        }

        // Only run stats update if we are on reports tab or just poll regardless
        setInterval(updateStats, 5000);
    </script>
</body>
</html>
