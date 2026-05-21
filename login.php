<?php
require_once __DIR__ . '/auth.php';
global $PAGE_ASSETS;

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
                $status = $row['status'] ?? 'Active';
                if ($status === 'Pending Approval') {
                    $error = "Account pending Admin approval.";
                } elseif (in_array($status, ['Deactivated', 'Inactive', 'Suspended'])) {
                    $error = "Account has been deactivated. Contact HQ Admin.";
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
    if (!isset($error)) {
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
<body class="bg-zinc-50 min-h-screen flex items-center justify-center p-6">
    <div class="max-w-4xl w-full grid md:grid-cols-2 bg-white rounded-[3rem] shadow-[0_30px_70px_rgba(0,0,0,0.08)] overflow-hidden border border-gray-100">
        <!-- Visual Side -->
        <div class="hidden md:flex flex-col justify-between p-12 bg-[#E4002B] relative overflow-hidden text-white">
            <div class="absolute -right-20 -bottom-20 opacity-10 w-80 h-80 border-[40px] border-white rounded-full"></div>
            
            <div class="relative z-10">
                <a href="index.php" class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center mb-10 shadow-xl hover:scale-110 transition-transform">
                    <img src="<?php echo $GLOBALS['PAGE_ASSETS']['logo']; ?>" class="w-9">
                </a>
                <h2 class="kfc-font text-5xl uppercase italic leading-[0.9] mb-4">Finger<br>Lickin'<br>Good.</h2>
                <p class="text-white/80 font-medium max-w-xs text-sm">Experience the Colonel's finest, freshly house-prepared chicken delivered to you.</p>
            </div>

            <div class="relative z-10">
                 <p class="text-[10px] font-black uppercase tracking-widest text-white/40">Since 1952</p>
            </div>
        </div>

        <!-- Form Side -->
        <div class="p-8 md:p-12 flex flex-col justify-center">
            <div class="mb-8">
                <div class="w-12 h-1 bg-[#E4002B] mb-4"></div>
                <h1 class="kfc-font text-4xl text-zinc-900 uppercase italic mb-1">Welcome</h1>
                <p class="text-gray-400 text-xs font-bold uppercase tracking-widest">Customer Portal</p>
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

            <form method="POST" class="space-y-4">
                <div class="group">
                    <label class="block text-[8px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1.5 px-1 group-focus-within:text-[#E4002B] transition-colors">Login Email</label>
                    <input type="email" name="email" required class="w-full px-5 py-4 rounded-xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-bold text-zinc-800 text-sm" placeholder="juan@email.com">
                </div>
                <div class="group">
                    <label class="block text-[8px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1.5 px-1 group-focus-within:text-[#E4002B] transition-colors">Password</label>
                    <input type="password" name="password" required class="w-full px-5 py-4 rounded-xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-bold text-zinc-800 text-sm" placeholder="••••••••">
                </div>
                
                <button type="submit" name="login" class="w-full bg-zinc-900 text-white py-4 rounded-xl kfc-font text-xl uppercase italic tracking-[0.2em] hover:bg-[#E4002B] transition-all active:scale-95 shadow-xl shadow-zinc-200 mt-2">
                    Login
                </button>
            </form>
            
            <div class="mt-8 pt-6 border-t border-gray-100 flex flex-col items-center gap-3">
                <p class="text-[9px] text-gray-400 font-black uppercase tracking-[0.2em]">New to KFC?</p>
                <a href="register.php" class="text-zinc-900 text-[10px] font-black uppercase tracking-[0.2em] hover:text-[#E4002B] transition-colors">Create Account</a>
            </div>
        </div>
    </div>
</body>
</html>
