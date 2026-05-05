<?php
require_once __DIR__ . '/auth.php';
checkRole(['Branch Manager', 'Admin']);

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

$branch_id = $_SESSION['branch_id'];
$branch_q = executeQuery("SELECT * FROM BRANCH WHERE Brnch_ID = $branch_id");
$branch = $branch_q->fetch_assoc();

// Fetch stats for branch
$sales_q = executeQuery("SELECT SUM(Order_TotalAmt) as total FROM `ORDER` WHERE Order_Status != 'Cancelled' AND Order_Brnch_ID = $branch_id");
$sales = $sales_q->fetch_assoc()['total'] ?? 0;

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
            <div class="px-6 py-2 text-xs font-black text-gray-400 uppercase tracking-widest mb-2">Branch Ops</div>
            <a href="?tab=dashboard" class="flex items-center px-6 py-4 <?php echo $tab == 'dashboard' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">📊 Dashboard</a>
            <a href="?tab=staff" class="flex items-center px-6 py-4 <?php echo $tab == 'staff' ? 'border-l-4 border-[#E4002B] bg-red-50 text-[#E4002B] font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">👥 Team Members</a>
            <a href="kitchen_kds.php" class="flex items-center px-6 py-4 text-gray-600 hover:bg-gray-50">🔥 Kitchen (KDS)</a>
            <a href="rider_tracker.php" class="flex items-center px-6 py-4 text-gray-600 hover:bg-gray-50">Moto Dispatch</a>
        </nav>
        <div class="p-6 border-t border-gray-100 flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-yellow-400 flex items-center justify-center text-xs font-black"><?php echo $_SESSION['name'][0]; ?></div>
            <div class="flex-1 overflow-hidden">
                <p class="text-xs font-bold text-gray-900 truncate"><?php echo $_SESSION['name']; ?></p>
                <p class="text-[9px] text-green-500 font-bold uppercase">● Online</p>
            </div>
            <a href="logout.php" title="Logout">🚪</a>
        </div>
    </aside>

    <main class="flex-1 bg-[#F4F4F4]">
        <?php if($tab == 'dashboard'): ?>
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-50">
            <div class="flex items-center space-x-4">
                <h1 class="kfc-font text-2xl text-gray-900"><?php echo $branch['Brnch_Name']; ?></h1>
                <span class="px-3 py-1 bg-green-100 text-green-700 text-[10px] font-black rounded-full uppercase tracking-widest">OPEN</span>
            </div>
            <div class="flex items-center space-x-6">
                <div class="text-right">
                    <p class="font-black text-gray-900">₱<?php echo number_format($sales, 2); ?></p>
                    <p class="text-[9px] text-gray-400 uppercase font-black tracking-widest">Today's Net Sales</p>
                </div>
            </div>
        </header>

        <div class="p-8 space-y-8">
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-2xl card-shadow border border-gray-100">
                    <p class="text-gray-400 text-[10px] font-black uppercase tracking-widest mb-2">Active Tickets</p>
                    <p class="text-4xl font-black text-gray-900 kfc-font">24</p>
                </div>
                <div class="bg-white p-6 rounded-2xl card-shadow border border-gray-100">
                    <p class="text-gray-400 text-[10px] font-black uppercase tracking-widest mb-2">Avg Prep Time</p>
                    <p class="text-4xl font-black text-gray-900 kfc-font">7.4m</p>
                </div>
                <div class="bg-white p-6 rounded-2xl card-shadow border border-gray-100">
                    <p class="text-gray-400 text-[10px] font-black uppercase tracking-widest mb-2">Customer Satisfaction</p>
                    <p class="text-4xl font-black text-amber-500 kfc-font">4.8/5</p>
                </div>
            </div>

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
             <button class="bg-[#E4002B] text-white px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest">Add Rider/Staff</button>
        </header>
        <div class="p-8">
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
                                <button class="text-[#E4002B] text-[10px] font-black uppercase">Schedule</button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </main>
</body>
</html>
