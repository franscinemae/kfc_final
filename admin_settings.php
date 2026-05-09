<?php
require_once __DIR__ . '/auth.php';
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
    $fname = safeEscape($_POST['fname']);
    $lname = safeEscape($_POST['lname']);
    $email = safeEscape($_POST['email']);
    $phone = safeEscape($_POST['phone'] ?? '');
    if (empty($phone)) {
        $phone = '09' . rand(100000000, 999999999);
    }
    $password = safeEscape($_POST['password']);
    $branch_id = (int)$_POST['branch_id'];
    $role_id = (int)$_POST['role_id'];
    $date = date('Y-m-d');
    
    // Unique Check
    $check_email = executeQuery("SELECT * FROM STAFF WHERE Staff_Email = '$email'");
    $check_phone = executeQuery("SELECT * FROM STAFF WHERE Staff_Phone = '$phone'");

    if (($check_email && $check_email->num_rows > 0) || ($check_phone && $check_phone->num_rows > 0)) {
        header("Location: admin_settings.php?tab=staff&error=exists");
        exit();
    }
    
    $sql = "INSERT INTO STAFF (Staff_Brnch_ID, Staff_Role_ID, Staff_Fname, Staff_Lname, Staff_Email, Staff_Phone, Staff_PassHash, Staff_RegisDate) 
            VALUES ($branch_id, $role_id, '$fname', '$lname', '$email', '$phone', '$password', '$date')";
    executeQuery($sql);
    header("Location: admin_settings.php?tab=staff&onboarded=1");
    exit();
}

// Handle Add Menu Item
if (isset($_POST['add_menu_item'])) {
    $name = safeEscape($_POST['name']);
    $category = safeEscape($_POST['category']);
    $desc = safeEscape($_POST['desc']);
    $price = (float)$_POST['price'];
    $image = safeEscape($_POST['image']);
    if (empty($image)) {
        $image = 'https://images.unsplash.com/photo-1562967914-608f82629710?w=500';
    }
    
    $sql = "INSERT INTO MENU_ITEM (Item_Name, Item_Categ, Item_Desc, Item_Price, Item_IsAvail, Item_Image) 
            VALUES ('$name', '$category', '$desc', $price, 'Y', '$image')";
    executeQuery($sql);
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

// Handle Revoke Staff
if (isset($_GET['revoke_staff'])) {
    $sid = (int)$_GET['revoke_staff'];
    executeQuery("DELETE FROM STAFF WHERE Staff_ID = $sid");
    header("Location: admin_settings.php?tab=staff");
    exit();
}

// Handle Approve Staff (Activation)
if (isset($_GET['approve_staff'])) {
    $sid = (int)$_GET['approve_staff'];
    executeQuery("UPDATE STAFF SET Staff_Status = 'Active' WHERE Staff_ID = $sid");
    header("Location: admin_settings.php?tab=staff&approved=1");
    exit();
}

// Handle Confirm Revoke Staff
if (isset($_GET['confirm_revoke'])) {
    $sid = (int)$_GET['confirm_revoke'];
    executeQuery("DELETE FROM STAFF WHERE Staff_ID = $sid");
    header("Location: admin_settings.php?tab=staff&revoked=1");
    exit();
}

$tab = $_GET['tab'] ?? 'staff';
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
    <aside class="w-64 bg-white border-r border-gray-200 h-screen sticky top-0 flex flex-col">
        <div class="p-6 bg-zinc-900 flex items-center justify-center space-x-2">
            <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center text-zinc-900 font-bold italic">HQ</div>
            <span class="text-white kfc-font text-2xl tracking-tighter">ADMIN</span>
        </div>
        <nav class="flex-1 mt-8">
            <div class="px-6 py-2 text-xs font-black text-gray-400 uppercase tracking-widest mb-2">Operations</div>
            <a href="?tab=staff" class="flex items-center px-6 py-4 <?php echo $tab == 'staff' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">👥 Staff Management</a>
            <a href="?tab=branches" class="flex items-center px-6 py-4 <?php echo $tab == 'branches' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">🏪 Global Branches</a>
            <a href="?tab=menu" class="flex items-center px-6 py-4 <?php echo $tab == 'menu' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">🛠️ Item Catalog</a>
            <a href="?tab=promos" class="flex items-center px-6 py-4 <?php echo $tab == 'promos' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">🔥 Promotions</a>
            <a href="?tab=reports" class="flex items-center px-6 py-4 <?php echo $tab == 'reports' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">📈 Reports</a>
        </nav>
        <div class="p-6 border-t border-gray-100 flex items-center gap-3">
             <a href="logout.php" class="bg-gray-50 p-2 rounded-xl text-xs font-black w-full text-center hover:bg-gray-100 transition-all text-red-600 uppercase tracking-widest">Logout</a>
        </div>
    </aside>

    <main class="flex-1 p-8">
        <?php if($tab == 'staff'): ?>
            <header class="flex justify-between items-center mb-10">
                <div>
                     <h1 class="kfc-font text-4xl text-gray-900 uppercase italic">Staff Management</h1>
                     <a href="dashboard_router.php?back=1" class="text-[10px] text-gray-400 font-bold uppercase hover:text-red-500 tracking-widest mt-2 flex items-center gap-1">← Back to HQ Dashboard</a>
                </div>
                <button onclick="document.getElementById('manager-modal').classList.toggle('hidden')" class="bg-[#E4002B] text-white px-6 py-3 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-black">Onboard Personnel</button>
            </header>

            <div id="manager-modal" class="hidden mb-12 bg-white p-8 rounded-[2rem] border border-gray-100 shadow-xl overflow-hidden relative">
                <div class="absolute top-0 left-10 w-20 h-2 bg-[#E4002B]"></div>
                <h3 class="kfc-font text-xl mb-6 uppercase tracking-tight italic">Onboard New Personnel</h3>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <input type="hidden" name="onboard_personnel" value="1">
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">First Name</label>
                        <input type="text" name="fname" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:bg-white focus:ring-2 focus:ring-red-500 transition-all outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Last Name</label>
                        <input type="text" name="lname" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:bg-white focus:ring-2 focus:ring-red-500 transition-all outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Work Email</label>
                        <input type="email" name="email" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:bg-white focus:ring-2 focus:ring-red-500 transition-all outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Contact Phone</label>
                        <input type="text" name="phone" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:bg-white focus:ring-2 focus:ring-red-500 transition-all outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">System Role</label>
                        <select name="role_id" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 text-sm font-bold appearance-none">
                            <?php 
                            $roles_q = executeQuery("SELECT Role_ID, Role_Name FROM ROLE WHERE Role_Name IN ('Branch Manager', 'Staff', 'Branch Rider')");
                            while($rr = $roles_q->fetch_assoc()):
                            ?>
                                <option value="<?php echo $rr['Role_ID']; ?>"><?php echo $rr['Role_Name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Assigned Branch</label>
                        <select name="branch_id" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 text-sm font-bold appearance-none">
                            <?php 
                            $brs = executeQuery("SELECT Brnch_ID, Brnch_Name FROM BRANCH");
                            while($br = $brs->fetch_assoc()) echo "<option value='{$br['Brnch_ID']}'>{$br['Brnch_Name']}</option>";
                            ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">System Password</label>
                        <input type="password" name="password" required value="password123" class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 font-mono">
                    </div>
                    <div class="md:col-span-2 pt-4">
                        <button type="submit" class="bg-zinc-900 text-white w-full py-5 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-[#E4002B] transition-all shadow-xl">Authorize Account</button>
                        <button type="button" onclick="document.getElementById('manager-modal').classList.add('hidden')" class="w-full mt-4 text-gray-400 text-[10px] font-black uppercase hover:underline">Cancel Onboarding</button>
                    </div>
                </form>
            </div>

            <?php 
            $br_groups = executeQuery("SELECT * FROM BRANCH ORDER BY Brnch_Name ASC");
            while($bg = $br_groups->fetch_assoc()):
                $bid = $bg['Brnch_ID'];
                $members = executeQuery("SELECT s.*, r.Role_Name FROM STAFF s JOIN ROLE r ON s.Staff_Role_ID = r.Role_ID WHERE s.Staff_Brnch_ID = $bid");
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
                            <div class="w-12 h-12 bg-zinc-900 text-white rounded-2xl flex items-center justify-center font-black text-lg uppercase italic"><?php echo substr($s['Staff_Fname'],0,1); ?></div>
                            <span class="bg-red-50 text-[#E4002B] px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-widest"><?php echo $s['Role_Name']; ?></span>
                        </div>
                        <h4 class="font-black text-gray-900 text-lg mb-1">
                            <?php echo $s['Staff_Fname'] . ' ' . $s['Staff_Lname']; ?>
                            <?php if($s['Staff_Status'] === 'Pending Approval'): ?>
                                <span class="ml-2 bg-amber-100 text-amber-700 text-[8px] px-2 py-0.5 rounded font-black uppercase">Pending Admission</span>
                            <?php elseif($s['Staff_Status'] === 'Pending Deactivation'): ?>
                                <span class="ml-2 bg-red-100 text-red-700 text-[8px] px-2 py-0.5 rounded font-black uppercase">Deactivation Requested</span>
                            <?php endif; ?>
                        </h4>
                        <p class="text-xs text-gray-400 font-medium mb-6"><?php echo $s['Staff_Email']; ?></p>
                        <div class="pt-4 border-t border-gray-50 flex justify-between items-center">
                            <div class="flex gap-4">
                                <?php if($s['Staff_Status'] === 'Pending Deactivation'): ?>
                                     <a href="?tab=staff&confirm_revoke=<?php echo $s['Staff_ID']; ?>" onclick="return confirm('Confirm deactivation?')" class="text-red-600 text-[10px] font-black uppercase tracking-widest border border-red-100 px-3 py-1 rounded-lg hover:bg-red-50">Confirm Deactivation</a>
                                     <a href="?tab=staff&approve_staff=<?php echo $s['Staff_ID']; ?>" class="text-gray-400 text-[10px] font-black uppercase tracking-widest hover:underline">Keep Active</a>
                                <?php else: ?>
                                    <a href="?tab=staff&revoke_staff=<?php echo $s['Staff_ID']; ?>" onclick="return confirm('Deactivate this staff account?')" class="text-[#E4002B] text-[10px] font-black uppercase tracking-widest hover:underline">Deactivate</a>
                                    <?php if($s['Staff_Status'] === 'Pending Approval'): ?>
                                        <a href="?tab=staff&approve_staff=<?php echo $s['Staff_ID']; ?>" class="text-green-600 text-[10px] font-black uppercase tracking-widest hover:underline">Approve Admission</a>
                                    <?php endif; ?>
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
                <h1 class="kfc-font text-4xl text-gray-900 uppercase italic">KFC Catalog</h1>
                <button onclick="document.getElementById('menu-modal').classList.toggle('hidden')" class="bg-zinc-900 text-white px-6 py-3 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-black">Add Item</button>
            </header>

            <div id="menu-modal" class="hidden mb-8 bg-white p-8 rounded-[2rem] border border-gray-100 shadow-xl overflow-hidden">
                <h3 class="kfc-font text-xl mb-6 uppercase">New Item Registration</h3>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <input type="hidden" name="add_menu_item" value="1">
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Item Name</label>
                        <input type="text" name="name" required placeholder="e.g., 6-Pc Bucket" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Category</label>
                        <select name="category" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-xs font-bold appearance-none">
                            <option>Buckets</option>
                            <option>Chicken Meals</option>
                            <option>Burgers & Sandwiches</option>
                            <option>Snacks</option>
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
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Image URL</label>
                        <input type="url" name="image" id="menu-image-input" placeholder="https://..." class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-red-500">
                    </div>
                    <div class="flex items-center justify-center bg-gray-100 rounded-xl overflow-hidden h-[60px]">
                        <img id="menu-image-preview" src="https://images.unsplash.com/photo-1562967914-608f82629710?w=100" class="h-full object-cover w-full opacity-50">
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
                            preview.src = 'https://images.unsplash.com/photo-1562967914-608f82629710?w=100';
                            preview.classList.add('opacity-50');
                        }
                    });
                </script>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-6">
                <?php while($item = $menu_result->fetch_assoc()): ?>
                <div class="bg-white rounded-[2rem] overflow-hidden shadow-sm border border-gray-100 group hover:shadow-xl transition-all h-full flex flex-col">
                    <div class="h-44 relative bg-zinc-100 flex items-center justify-center overflow-hidden">
                        <img src="<?php echo $item['Item_Image']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent"></div>
                        <a href="?tab=menu&toggle_item=<?php echo $item['Item_ID']; ?>&status=<?php echo $item['Item_IsAvail']; ?>" class="absolute top-4 right-4 px-3 py-1 rounded-full text-[8px] font-black uppercase tracking-widest shadow-sm <?php echo $item['Item_IsAvail'] == 'Y' ? 'bg-white text-green-600' : 'bg-red-500 text-white'; ?>">
                            <?php echo $item['Item_IsAvail'] == 'Y' ? 'Available' : 'Sold Out'; ?>
                        </a>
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
            <header class="mb-10 text-center">
                <h1 class="kfc-font text-5xl text-zinc-900 uppercase italic tracking-tighter leading-none">Global Performance Intelligence</h1>
                <p class="text-[10px] text-gray-400 font-black uppercase tracking-[0.3em] mt-3">Bucket Analytics • Real-Time Data</p>
            </header>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
                <?php 
                $total_rev = executeQuery("SELECT SUM(Order_TotalAmt) as total FROM `ORDER` WHERE Order_Status != 'Cancelled'")->fetch_assoc()['total'] ?? 0;
                $total_orders = executeQuery("SELECT COUNT(*) as count FROM `ORDER`")->fetch_assoc()['count'] ?? 0;
                $total_custs = executeQuery("SELECT COUNT(*) as count FROM CUSTOMER")->fetch_assoc()['count'] ?? 0;
                ?>
                <div class="bg-white p-8 rounded-[2rem] border border-gray-100 shadow-sm relative overflow-hidden group">
                    <div class="absolute top-0 right-0 w-2 h-full bg-[#E4002B]"></div>
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Network Revenue</p>
                    <p class="text-3xl font-black text-[#E4002B]">₱<?php echo number_format($total_rev, 2); ?></p>
                </div>
                <div class="bg-white p-8 rounded-[2rem] border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Total Tickets</p>
                    <p class="text-3xl font-black text-gray-900"><?php echo number_format($total_orders); ?></p>
                </div>
                <div class="bg-white p-8 rounded-[2rem] border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Active Customers</p>
                    <p class="text-3xl font-black text-gray-900"><?php echo number_format($total_custs); ?></p>
                </div>
                <div class="bg-white p-8 rounded-[2rem] border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">System Health</p>
                    <p class="text-3xl font-black text-green-500 italic uppercase">Optimal</p>
                </div>
            </div>

            <div class="bg-white rounded-[3rem] border border-gray-100 shadow-sm overflow-hidden">
                <div class="p-10 border-b border-gray-50 flex justify-between items-center bg-gray-50/30">
                    <h3 class="kfc-font text-2xl uppercase italic">Branch Performance Matrix</h3>
                    <div class="bg-green-100 text-green-700 px-4 py-1 rounded-full text-[10px] font-black uppercase tracking-widest">Live Updates</div>
                </div>
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 text-[10px] font-black text-gray-400 uppercase tracking-widest">
                            <th class="px-10 py-6">Branch Location</th>
                            <th class="px-10 py-6">Total Revenue</th>
                            <th class="px-10 py-6">Order Vol.</th>
                            <th class="px-10 py-6">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 italic">
                        <?php 
                        $br_rep = executeQuery("SELECT b.Brnch_Name, SUM(o.Order_TotalAmt) as rev, COUNT(o.Order_ID) as vol FROM BRANCH b LEFT JOIN `ORDER` o ON b.Brnch_ID = o.Order_Brnch_ID GROUP BY b.Brnch_ID");
                        while($row = $br_rep->fetch_assoc()):
                        ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-10 py-6 font-bold text-gray-900"><?php echo $row['Brnch_Name']; ?></td>
                            <td class="px-10 py-6 font-black text-[#E4002B]">₱<?php echo number_format($row['rev'] ?? 0, 2); ?></td>
                            <td class="px-10 py-6 text-gray-600 font-bold"><?php echo $row['vol'] ?? 0; ?></td>
                            <td class="px-10 py-6"><span class="w-2 h-2 bg-green-500 rounded-full inline-block mr-2 ring-4 ring-green-100"></span> Online</td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </main>
</body>
</html>
