<?php
require_once __DIR__ . '/auth.php';
checkRole(['Admin']);

$branch_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($branch_id <= 0) {
    header("Location: admin_settings.php?tab=branches");
    exit();
}

// Fetch branch details
$branch_q = executeQuery("SELECT * FROM BRANCH WHERE Brnch_ID = $branch_id");
$branch = $branch_q->fetch_assoc();

if (!$branch) {
    header("Location: admin_settings.php?tab=branches");
    exit();
}

// Handle Update
if (isset($_POST['update_branch'])) {
    $name = safeEscape($_POST['name']);
    $city = safeEscape($_POST['city']);
    $address = safeEscape($_POST['address']);
    $phone = safeEscape($_POST['phone']);
    $status = safeEscape($_POST['status']);
    $start = safeEscape($_POST['op_start']);
    $end = safeEscape($_POST['op_end']);

    $sql = "UPDATE BRANCH SET 
            Brnch_Name = '$name', 
            Brnch_City = '$city', 
            Brnch_Address = '$address', 
            Brnch_PhonNum = '$phone', 
            Brnch_Status = '$status',
            Brnch_OpStart = '$start',
            Brnch_OpEnd = '$end'
            WHERE Brnch_ID = $branch_id";
    
    executeQuery($sql);
    header("Location: branch_config.php?id=$branch_id&updated=1");
    exit();
}

// Handle Delete (optional, but keep it accessible)
if (isset($_POST['delete_branch']) && $_POST['confirm_delete'] === 'DELETE') {
    executeQuery("DELETE FROM BRANCH WHERE Brnch_ID = $branch_id");
    header("Location: admin_settings.php?tab=branches&deleted=1");
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC | Branch Config - <?php echo $branch['Brnch_Name']; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F4F4F4; }
        .kfc-font { font-family: 'Oswald', sans-serif; }
    </style>
</head>
<body class="p-6 md:p-12 min-h-screen flex items-center justify-center">
    <div class="max-w-4xl w-full bg-white rounded-[3rem] shadow-2xl overflow-hidden border border-gray-100 flex flex-col md:flex-row">
        <!-- Sidebar context -->
        <div class="md:w-72 bg-zinc-900 p-10 text-white flex flex-col justify-between">
            <div>
                <div class="w-12 h-12 bg-[#E4002B] rounded-2xl flex items-center justify-center text-2xl kfc-font italic mb-8">K</div>
                <h1 class="kfc-font text-4xl italic uppercase leading-none tracking-tighter mb-4">Branch Config</h1>
                <p class="text-[10px] text-zinc-500 font-black uppercase tracking-widest leading-loose">
                    Modify store metadata, operating hours, and localized parameters.
                </p>
            </div>
            <div class="space-y-4">
                 <a href="admin_settings.php?tab=branches" class="flex items-center gap-3 text-xs font-black uppercase tracking-widest text-zinc-400 hover:text-[#E4002B] transition-colors group">
                    <span class="group-hover:-translate-x-1 transition-transform">←</span> Back to HQ Admin
                 </a>
                 <div class="h-px bg-zinc-800"></div>
                 <p class="text-[9px] text-zinc-600 font-bold uppercase italic">Branch ID: #<?php echo $branch['Brnch_ID']; ?></p>
            </div>
        </div>

        <!-- Scrollable Form -->
        <div class="flex-1 p-10 md:p-16">
            <?php if(isset($_GET['updated'])): ?>
                <div class="mb-8 bg-green-50 text-green-600 p-4 rounded-2xl text-[10px] font-black uppercase tracking-widest text-center border border-green-100 flex items-center justify-center gap-2">
                    <span class="text-base">✅</span> Branch details synchronized successfully
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-12">
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-3 ml-2 tracking-widest">Store Registry Name</label>
                        <input type="text" name="name" value="<?php echo $branch['Brnch_Name']; ?>" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 focus:bg-white focus:ring-2 focus:ring-[#E4002B] outline-none transition-all font-bold text-gray-900">
                    </div>
                    
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-3 ml-2 tracking-widest">City Location</label>
                        <input type="text" name="city" value="<?php echo $branch['Brnch_City']; ?>" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 focus:bg-white focus:ring-2 focus:ring-[#E4002B] outline-none transition-all font-bold">
                    </div>
                    
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-3 ml-2 tracking-widest">Operational Status</label>
                        <select name="status" class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 focus:bg-white transition-all font-black text-xs uppercase appearance-none">
                            <option value="Y" <?php echo $branch['Brnch_Status'] == 'Y' ? 'selected' : ''; ?>>Active / Accepting Orders</option>
                            <option value="N" <?php echo $branch['Brnch_Status'] == 'N' ? 'selected' : ''; ?>>Closed / Maintenance</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-3 ml-2 tracking-widest">Store Address</label>
                        <input type="text" name="address" value="<?php echo $branch['Brnch_Address']; ?>" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 focus:bg-white transition-all text-sm font-medium">
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-3 ml-2 tracking-widest">Contact Phone</label>
                        <input type="text" name="phone" value="<?php echo $branch['Brnch_PhonNum']; ?>" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 focus:bg-white transition-all font-bold">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-3 ml-2 tracking-widest">Opens</label>
                            <input type="time" name="op_start" value="<?php echo $branch['Brnch_OpStart']; ?>" class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 font-bold text-xs">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-3 ml-2 tracking-widest">Closes</label>
                            <input type="time" name="op_end" value="<?php echo $branch['Brnch_OpEnd']; ?>" class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 font-bold text-xs">
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-4">
                    <button type="submit" name="update_branch" class="w-full bg-[#E4002B] text-white py-6 rounded-3xl kfc-font text-2xl italic uppercase tracking-widest shadow-xl shadow-red-100 hover:scale-[1.01] transition-all active:scale-95">Save Deployment Changes</button>
                    
                    <button type="button" onclick="document.getElementById('delete-zone').classList.toggle('hidden')" class="text-[10px] font-black text-gray-400 uppercase hover:text-red-500 transition-colors tracking-widest italic">Terminate Branch Operations?</button>
                </div>

                <div id="delete-zone" class="hidden mt-8 p-8 bg-red-50 rounded-[2rem] border border-red-100 text-center">
                    <p class="text-xs font-black text-red-600 uppercase mb-4">Critical Action Required</p>
                    <p class="text-[10px] text-red-400 mb-6 font-medium">Type <span class="font-black text-red-600">DELETE</span> to confirm permanent removal.</p>
                    <input type="text" name="confirm_delete" placeholder="Type DELETE here" class="w-full bg-white border border-red-200 rounded-xl px-4 py-3 text-center text-sm font-black mb-4 uppercase focus:ring-2 focus:ring-red-500 outline-none">
                    <button type="submit" name="delete_branch" class="w-full bg-red-600 text-white py-4 rounded-xl text-xs font-black uppercase tracking-widest shadow-lg shadow-red-200">Permanently Delete Branch</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
