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
            <a href="?tab=staff" class="flex items-center px-6 py-4 <?php echo $tab == 'staff' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">👥 Users & Staff</a>
            <a href="?tab=branches" class="flex items-center px-6 py-4 <?php echo $tab == 'branches' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">🏪 Global Branches</a>
            <a href="?tab=menu" class="flex items-center px-6 py-4 <?php echo $tab == 'menu' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">🛠️ Item Catalog</a>
            <a href="?tab=promos" class="flex items-center px-6 py-4 <?php echo $tab == 'promos' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">🔥 Promotions</a>
        </nav>
        <div class="p-6 border-t border-gray-100 flex items-center gap-3">
             <a href="logout.php" class="bg-gray-50 p-2 rounded-xl text-xs font-bold w-full text-center hover:bg-gray-100 transition-all">Sign Out</a>
        </div>
    </aside>

    <main class="flex-1 p-8">
        <?php if($tab == 'staff'): ?>
            <header class="flex justify-between items-center mb-10">
                <h1 class="kfc-font text-4xl text-gray-900 uppercase italic">Personnel Directory</h1>
                <button class="bg-[#E4002B] text-white px-6 py-3 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-black">Onboard Employee</button>
            </header>
            <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 text-[10px] font-black text-gray-400 uppercase tracking-widest">
                            <th class="px-8 py-4">Employee</th>
                            <th class="px-8 py-4">Role</th>
                            <th class="px-8 py-4">Branch</th>
                            <th class="px-8 py-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php while($staff = $staff_result->fetch_assoc()): ?>
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-8 py-5">
                                <p class="font-bold text-gray-900"><?php echo $staff['Staff_Fname'] . ' ' . $staff['Staff_Lname']; ?></p>
                                <p class="text-[10px] text-gray-400"><?php echo $staff['Staff_Email']; ?></p>
                            </td>
                            <td class="px-8 py-5">
                                <span class="px-3 py-1 bg-zinc-100 text-zinc-600 text-[10px] font-black rounded-full uppercase"><?php echo $staff['Role_Name']; ?></span>
                            </td>
                            <td class="px-8 py-5 text-sm font-medium text-gray-600"><?php echo $staff['Brnch_Name']; ?></td>
                            <td class="px-8 py-5">
                                <button class="text-[#E4002B] font-black text-[10px] uppercase">Revoke</button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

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
                        <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-[9px] font-black uppercase">Active</span>
                    </div>
                    <h3 class="kfc-font text-2xl text-gray-900 mb-1 leading-tight"><?php echo $b['Brnch_Name']; ?></h3>
                    <p class="text-xs text-gray-400 font-medium mb-6"><?php echo $b['Brnch_City']; ?></p>
                    <div class="flex gap-4">
                         <button class="flex-1 text-[10px] font-black uppercase tracking-widest border border-gray-100 py-3 rounded-xl hover:bg-gray-50">Settings</button>
                         <a href="manager_dashboard.php?branch_id=<?php echo $b['Brnch_ID']; ?>" class="flex-1 text-center text-[10px] font-black uppercase tracking-widest bg-gray-50 py-3 rounded-xl hover:bg-gray-100">Live View</a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

        <?php elseif($tab == 'menu'): ?>
            <header class="flex justify-between items-center mb-10">
                <h1 class="kfc-font text-4xl text-gray-900 uppercase italic">KFC Catalog</h1>
                <button class="bg-zinc-900 text-white px-6 py-3 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-black">Add Item</button>
            </header>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
                <?php while($item = $menu_result->fetch_assoc()): ?>
                <div class="bg-white rounded-3xl overflow-hidden shadow-sm border border-gray-100">
                    <div class="h-40 bg-gray-50 flex items-center justify-center text-5xl">🍗</div>
                    <div class="p-6">
                         <h4 class="font-black text-gray-900 truncate"><?php echo $item['Item_Name']; ?></h4>
                         <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-4"><?php echo $item['Item_Categ']; ?></p>
                         <p class="font-black text-[#E4002B]">₱<?php echo number_format($item['Item_Price'], 2); ?></p>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

        <?php elseif($tab == 'promos'): ?>
            <header class="flex justify-between items-center mb-10">
                <h1 class="kfc-font text-4xl text-gray-900 uppercase italic">Global Campaigns</h1>
                <button class="bg-[#E4002B] text-white px-6 py-3 rounded-2xl font-black text-xs uppercase tracking-widest">New Code</button>
            </header>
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
                     <button class="text-gray-400 hover:text-red-500">🗑️</button>
                 </div>
                 <?php endwhile; ?>
            </div>

        <?php endif; ?>
    </main>
</body>
</html>
