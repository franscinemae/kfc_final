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
<body class="bg-[#F4F4F4] min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-[2.5rem] shadow-2xl overflow-hidden">
        <div class="bg-[#E4002B] p-10 text-center">
            <div class="w-24 h-24 bg-white rounded-full mx-auto flex items-center justify-center mb-6 shadow-xl">
                <img src="<?php echo $KFC_ASSETS['app_logo']; ?>" class="w-16">
            </div>
            <h1 class="kfc-font text-4xl text-white tracking-widest leading-none">KFC PHILIPPINES</h1>
            <p class="text-white/60 text-[10px] font-black uppercase tracking-[0.2em] mt-2 mb-4">Operations Portal</p>
            
            <!-- DB Connection Status Badge -->
        
            <div class="flex flex-col items-center gap-4 mt-6">
                <?php if($db_active && !$use_sqlite): ?>
                    <div class="bg-green-500/20 text-white text-[10px] font-black uppercase tracking-[0.2em] px-6 py-2.5 rounded-full border border-green-500/40 flex items-center gap-3 backdrop-blur-md">
                        <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse shadow-[0_0_10px_rgba(74,222,128,0.5)]"></span>
                        LOCAL MYSQL (XAMPP) ACTIVE
                    </div>
                <?php else: ?>
                    <div class="bg-[#E4002B]/20 text-white text-[10px] font-black uppercase tracking-[0.2em] px-6 py-2.5 rounded-full border border-red-500/40 flex flex-col items-center gap-2 backdrop-blur-md">
                        <div class="flex items-center gap-2">
                             <span class="w-2 h-2 bg-red-400 rounded-full"></span>
                             CLOUD SANDBOX MODE
                        </div>
                        <p class="text-[8px] opacity-60 font-medium normal-case tracking-normal">Data saved here won't show in your Local XAMPP MySQL</p>
                    </div>
                <?php endif; ?>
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
                <button type="submit" name="login" class="w-full bg-[#E4002B] text-white py-5 rounded-2xl kfc-font text-2xl hover:bg-[#c30025] transition-all active:scale-95 shadow-xl shadow-red-100 flex items-center justify-center gap-3">
                    LOG IN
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
