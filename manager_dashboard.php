<?php
require_once __DIR__ . '/auth.php';
checkRole(['Branch Manager', 'Admin']);

// Support Admin viewing specific branch
if ($_SESSION['role'] === 'Admin' && isset($_GET['branch_id'])) {
    $_SESSION['branch_id'] = (int)$_GET['branch_id'];
    $bn = executeQuery("SELECT Brnch_Name FROM BRANCH WHERE Brnch_ID = " . $_SESSION['branch_id'])->fetch_assoc()['Brnch_Name'];
    $_SESSION['branch_name'] = $bn;
}

// Handle Status Updates
if (isset($_GET['update_status']) && isset($_GET['order_id'])) {
    $new_status = $_GET['update_status'];
    $order_id = $_GET['order_id'];
    $stmt = $conn->prepare("UPDATE `ORDER` SET Order_Status = ? WHERE Order_ID = ? AND Order_Brnch_ID = ?");
    $stmt->bind_param("sii", $new_status, $order_id, $_SESSION['branch_id']);
    $stmt->execute();
    header("Location: manager_dashboard.php");
    exit();
}

// Handle Staff Onboarding
if (isset($_POST['onboard_staff'])) {
    $fname = safeEscape($_POST['fname']);
    $lname = safeEscape($_POST['lname']);
    $email = safeEscape($_POST['email']);
    $phone = safeEscape($_POST['phone']);
    $password = safeEscape($_POST['password']);
    $role_id = (int)$_POST['role_id'];
    $date = date('Y-m-d');
    $current_branch_id = $_SESSION['branch_id'];
    
    $sql = "INSERT INTO STAFF (Staff_Brnch_ID, Staff_Role_ID, Staff_Fname, Staff_Lname, Staff_Email, Staff_Phone, Staff_PassHash, Staff_RegisDate) 
            VALUES ($current_branch_id, $role_id, '$fname', '$lname', '$email', '$phone', '$password', '$date')";
    executeQuery($sql);
    header("Location: manager_dashboard.php?tab=staff&onboarded=1");
    exit();
}

// Handle Dismiss Issue
if (isset($_GET['dismiss_issue'])) {
    $did = (int)$_GET['dismiss_issue'];
    executeQuery("UPDATE DELIVERY SET Dlvry_IssueRrpt = 'N' WHERE Dlvry_ID = $did");
    header("Location: manager_dashboard.php");
    exit();
}

// Handle Revoke Staff
if (isset($_GET['revoke_staff'])) {
    $sid = (int)$_GET['revoke_staff'];
    executeQuery("DELETE FROM STAFF WHERE Staff_ID = $sid AND Staff_Brnch_ID = " . $_SESSION['branch_id']);
    header("Location: manager_dashboard.php?tab=staff");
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

$branch_id = $_SESSION['branch_id'];
$branch_q = executeQuery("SELECT * FROM BRANCH WHERE Brnch_ID = $branch_id");
$branch = $branch_q->fetch_assoc();

// Fetch stats for branch
$sales_q = executeQuery("SELECT SUM(Order_TotalAmt) as total FROM `ORDER` WHERE Order_Status != 'Cancelled' AND Order_Brnch_ID = $branch_id AND DATE(Order_DateTime) = CURDATE()");
$sales = $sales_q->fetch_assoc()['total'] ?? 0;

// Active Tickets
$active_tickets_q = executeQuery("SELECT COUNT(*) as c FROM `ORDER` WHERE Order_Brnch_ID = $branch_id AND Order_Status IN ('Received', 'Preparing', 'Ready for Pickup', 'Out for Delivery')");
$active_tickets = $active_tickets_q->fetch_assoc()['c'] ?? 0;

// Avg Prep Time (in minutes)
$prep_time_q = executeQuery("
    SELECT AVG(TIMESTAMPDIFF(MINUTE, l1.Log_DateTime, l2.Log_DateTime)) as avg_time
    FROM ORDER_STATUS_LOG l1
    JOIN ORDER_STATUS_LOG l2 ON l1.Log_Order_ID = l2.Log_Order_ID
    JOIN `ORDER` o ON l1.Log_Order_ID = o.Order_ID
    WHERE o.Order_Brnch_ID = $branch_id
    AND l1.Log_Status = 'Received'
    AND l2.Log_Status = 'Ready for Pickup'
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
$staff_q = executeQuery("SELECT s.*, r.Role_Name FROM STAFF s JOIN ROLE r ON s.Staff_Role_ID = r.Role_ID WHERE s.Staff_Brnch_ID = $branch_id");

$tab = $_GET['tab'] ?? 'dashboard';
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
    <aside class="w-64 bg-white border-r border-gray-200 h-screen sticky top-0 flex flex-col">
        <div class="p-6 bg-[#E4002B] flex items-center justify-center space-x-2">
            <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center text-[#E4002B] font-bold">KFC</div>
            <span class="text-white kfc-font text-2xl tracking-tighter">OPERATIONS</span>
        </div>
        <nav class="flex-1 mt-8">
            <div class="px-6 py-2 text-xs font-black text-gray-400 uppercase tracking-widest mb-2">Store Operations</div>
            <a href="?tab=dashboard" class="flex items-center px-6 py-4 <?php echo $tab == 'dashboard' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">📊 Real-time Dashboard</a>
            <a href="?tab=staff" class="flex items-center px-6 py-4 <?php echo $tab == 'staff' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">👥 Staff Management</a>
            <a href="?tab=feedback" class="flex items-center px-6 py-4 <?php echo $tab == 'feedback' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">⭐ Feedbacks</a>
            <a href="kitchen_kds.php" class="flex items-center px-6 py-4 text-gray-600 hover:bg-gray-50 uppercase text-[10px] font-black tracking-widest">🔥 Kitchen Ops</a>
            <a href="rider_tracker.php" class="flex items-center px-6 py-4 text-gray-600 hover:bg-gray-50 uppercase text-[10px] font-black tracking-widest">🛵 Moto Dispatch</a>
        </nav>
        <div class="p-6 border-t border-gray-100 flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-zinc-900 text-white flex items-center justify-center text-xs font-black italic"><?php echo substr($_SESSION['name'], 0, 1); ?></div>
            <div class="flex-1 overflow-hidden">
                <p class="text-xs font-black text-gray-900 truncate uppercase"><?php echo $_SESSION['name']; ?></p>
                <p class="text-[9px] text-green-500 font-bold uppercase tracking-widest">● Active</p>
            </div>
            <a href="logout.php" class="text-[10px] font-black text-[#E4002B] uppercase hover:underline">Logout</a>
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
                                <span class="px-3 py-1 <?php 
                                    echo $order['Order_Status'] == 'Ready for Pickup' ? 'bg-green-50 text-green-600' : 
                                        ($order['Order_Status'] == 'Preparing' ? 'bg-amber-50 text-amber-600' : 'bg-blue-50 text-blue-600');
                                ?> text-[10px] font-black rounded-full uppercase"><?php echo $order['Order_Status']; ?></span>
                            </td>
                            <td class="px-8 py-5 space-x-2">
                                <?php if($order['Order_Status'] == 'Received'): ?>
                                    <a href="?update_status=Preparing&order_id=<?php echo $order['Order_ID']; ?>" class="text-[10px] font-black text-amber-600 hover:underline uppercase tracking-widest">Prepare</a>
                                <?php elseif($order['Order_Status'] == 'Preparing'): ?>
                                    <a href="?update_status=Ready for Pickup&order_id=<?php echo $order['Order_ID']; ?>" class="text-[10px] font-black text-green-600 hover:underline uppercase tracking-widest">Ready</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php elseif($tab == 'staff'): ?>
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-50">
             <h1 class="kfc-font text-2xl text-gray-900">Branch Personnel</h1>
             <button onclick="document.getElementById('staff-modal').classList.toggle('hidden')" class="bg-[#E4002B] text-white px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-black transition-all">Add Rider/Staff</button>
        </header>
        <div class="p-8">
            <div id="staff-modal" class="hidden mb-8 bg-white p-8 rounded-3xl border border-gray-100 shadow-xl overflow-hidden relative">
                <div class="absolute top-0 right-10 w-20 h-2 bg-[#E4002B]"></div>
                <h3 class="kfc-font text-xl mb-6">ONBOARD NEW TEAM MEMBER</h3>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <input type="hidden" name="onboard_staff" value="1">
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">First Name</label>
                        <input type="text" name="fname" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Last Name</label>
                        <input type="text" name="lname" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Access Email</label>
                        <input type="email" name="email" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Phone</label>
                        <input type="text" name="phone" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Personnel Role</label>
                        <select name="role_id" required class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 text-sm font-bold">
                            <option value="3">Kitchen Staff</option>
                            <option value="5">Service Staff</option>
                            <option value="4">Branch Rider</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase mb-2">Default Password</label>
                        <input type="password" name="password" required value="password123" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 font-mono">
                    </div>
                    <div class="md:col-span-2 pt-4">
                        <button type="submit" class="bg-black text-white w-full py-4 rounded-xl font-black text-xs uppercase tracking-widest hover:bg-[#E4002B] transition-all">Verify & Create Account</button>
                    </div>
                </form>
            </div>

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
                                <p class="font-bold text-gray-900"><?php echo $s['Staff_Fname'] . ' ' . $s['Staff_Lname']; ?></p>
                                <p class="text-[10px] text-gray-400 italic"><?php echo $s['Staff_Email']; ?></p>
                            </td>
                            <td class="px-8 py-5">
                                <span class="px-3 py-1 bg-gray-100 text-gray-600 text-[10px] font-black rounded-full uppercase"><?php echo $s['Role_Name']; ?></span>
                            </td>
                            <td class="px-8 py-5">
                                <div class="w-24 h-2 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="w-full h-full bg-green-500"></div>
                                </div>
                            </td>
                            <td class="px-8 py-5">
                                <a href="?tab=staff&revoke_staff=<?php echo $s['Staff_ID']; ?>" onclick="return confirm('Deactivate member access?')" class="text-[#E4002B] text-[10px] font-black uppercase hover:underline">Deactivate</a>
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
    </main>
</body>
</html>
