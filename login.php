<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/assets.php';

if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'Customer') {
        header("Location: customer_home.php");
    } else {
        header("Location: dashboard_router.php");
    }
    exit();
}

if (isset($_POST['login'])) {
    $email = safeEscape($_POST['email']);
    $password = $_POST['password'];

    // For Demo: we check against the STAFF or CUSTOMER table
    // First check Staff with Role join
    try {
        $staff_sql = "
            SELECT s.Staff_ID as id, s.Staff_PassHash as pass, r.Role_Name as role, s.Staff_Fname as name, s.Staff_Brnch_ID as branch_id, b.Brnch_Name as branch_name, s.Staff_Status as status
            FROM STAFF s 
            JOIN ROLE r ON s.Staff_Role_ID = r.Role_ID 
            LEFT JOIN BRANCH b ON s.Staff_Brnch_ID = b.Brnch_ID
            WHERE s.Staff_Email = '$email'
        ";
        $result = executeQuery($staff_sql);
        $row = $result ? $result->fetch_assoc() : null;

        if ($row && isset($row['pass'])) {
            if (password_verify($password, $row['pass']) || $password === $row['pass']) {
                if (($row['status'] ?? 'Active') === 'Pending Approval') {
                    $error = "Account pending Admin approval.";
                } else {
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['role'] = $row['role'];
                    $_SESSION['name'] = $row['name'];
                    $_SESSION['branch_id'] = $row['branch_id'];
                    $_SESSION['branch_name'] = $row['branch_name'];
                    header("Location: dashboard_router.php");
                    exit();
                }
            }
        }
    } catch (Exception $e) {
        // Log the error or handle it silently to allow customer login check
        error_log("Staff login query failed: " . $e->getMessage());
    }

    // Then check Customers
    try {
        $cust_sql = "SELECT Cust_ID as id, Cust_PassHash as pass, 'Customer' as role, Cust_Fname as name FROM CUSTOMER WHERE Cust_Email = '$email'";
        $result = executeQuery($cust_sql);
        $row = $result ? $result->fetch_assoc() : null;

        if ($row && isset($row['pass'])) {
            if (password_verify($password, $row['pass']) || $password === $row['pass']) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['role'] = 'Customer';
                $_SESSION['name'] = $row['name'];
                header("Location: customer_home.php");
                exit();
            }
        }
    } catch (Exception $e) {
        error_log("Customer login query failed: " . $e->getMessage());
    }
    
    if (!isset($error)) $error = "Invalid credentials";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC PH | Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .kfc-font { font-family: 'Oswald', sans-serif; }
    </style>
</head>
<body class="bg-[#F8F8F8] min-h-screen flex items-center justify-center p-6 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')]">
    <div class="max-w-5xl w-full grid md:grid-cols-2 bg-white rounded-[3rem] shadow-[0_20px_50px_rgba(0,0,0,0.1)] overflow-hidden border border-white">
        <!-- Visual Side -->
        <div class="hidden md:flex flex-col justify-between p-12 bg-[#E4002B] relative overflow-hidden text-white">
            <!-- decorative background chicken -->
            <div class="absolute -right-20 -bottom-20 opacity-10 w-96 h-96 bg-[url('https://upload.wikimedia.org/wikipedia/en/thumb/b/bf/KFC_logo.svg/1200px-KFC_logo.svg.png')] bg-contain bg-no-repeat"></div>
            
            <div>
                <img src="https://upload.wikimedia.org/wikipedia/sco/d/d3/Colonel_Sanders_KFC_Logo.svg" class="w-16 brightness-0 invert mb-8">
                <h2 class="kfc-font text-6xl uppercase italic leading-[0.9] mb-4">Good Food<br>Fast Delivery</h2>
                <p class="text-white/80 font-medium max-w-xs">Connecting the Colonel's finest chicken to every corner of the Philippines.</p>
            </div>

            <div class="space-y-4">
                <div class="bg-black/20 p-4 rounded-2xl backdrop-blur-md border border-white/10">
                    <p class="text-[10px] font-black uppercase tracking-widest text-white/60 mb-2">System Status</p>
                    <div class="flex items-center gap-3">
                        <?php 
                        $is_sqlite = isset($use_sqlite) ? $use_sqlite : false;
                        if($db_active && !$is_sqlite): 
                        ?>
                            <div class="flex items-center gap-2 text-xs font-bold">
                                <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse shadow-[0_0_8px_#4ade80]"></span>
                                LOCAL MYSQL: 127.0.0.1:3307
                            </div>
                        <?php else: ?>
                            <div class="flex items-center gap-2 text-xs font-bold text-red-200">
                                <span class="w-2 h-2 bg-red-400 rounded-full shadow-[0_0_8px_#f87171]"></span>
                                CLOUD SANDBOX MODE
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Side -->
        <div class="p-10 md:p-16 flex flex-col justify-center">
            <div class="mb-10">
                <div class="w-16 h-1 bg-[#E4002B] mb-6"></div>
                <h1 class="kfc-font text-5xl text-zinc-900 uppercase italic mb-2">Welcome Back</h1>
                <p class="text-gray-400 text-sm font-medium">Please enter your credentials to access your portal.</p>
            </div>

            <?php if(isset($_GET['registered'])): ?>
                <div class="bg-green-50 text-green-700 p-5 rounded-2xl text-sm font-bold mb-8 border border-green-100 flex items-center gap-3">
                    <div class="w-8 h-8 bg-green-500 text-white rounded-full flex items-center justify-center flex-shrink-0">✓</div>
                    Account created successfully! Please log in.
                </div>
            <?php endif; ?>

            <?php if(isset($error)): ?>
                <div class="bg-red-50 text-red-600 p-5 rounded-2xl text-sm font-bold mb-8 border border-red-100 flex items-center gap-3">
                    <div class="w-8 h-8 bg-red-500 text-white rounded-full flex items-center justify-center flex-shrink-0">!</div>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div class="group">
                    <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 px-1 group-focus-within:text-[#E4002B] transition-colors">Login Email</label>
                    <input type="email" name="email" required class="w-full px-6 py-5 rounded-2xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-semibold text-zinc-800" placeholder="your@email.com">
                </div>
                <div class="group">
                    <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 px-1 group-focus-within:text-[#E4002B] transition-colors">Password</label>
                    <input type="password" name="password" required class="w-full px-6 py-5 rounded-2xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-semibold text-zinc-800" placeholder="••••••••">
                </div>
                
                <button type="submit" name="login" class="w-full bg-zinc-900 text-white py-5 rounded-2xl kfc-font text-2xl uppercase italic tracking-widest hover:bg-[#E4002B] transition-all active:scale-95 shadow-xl shadow-zinc-200 mt-4">
                    Sign In
            </button>
            </form>
            
            <div class="mt-12 pt-8 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-gray-400 font-bold uppercase tracking-widest">New Customer?</p>
                <a href="register.php" class="bg-gray-100 text-zinc-900 px-6 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-[#E4002B] hover:text-white transition-all">Create Account</a>
            </div>
        </div>
    </div>
</body>
</html>
