<?php
require_once __DIR__ . '/db_connect.php';
global $PAGE_ASSETS;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errors = [];

if (isset($_POST['register'])) {
    $fname = safeEscape($_POST['fname']);
    $lname = safeEscape($_POST['lname']);
    $email = safeEscape($_POST['email']);
    $phone = safeEscape($_POST['phone']);
    $raw_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // 1. Name validation - STRICT LETTERS ONLY
    $raw_fname = trim($_POST['fname']);
    $raw_lname = trim($_POST['lname']);

    if (empty($raw_fname)) {
        $errors[] = "First name is required.";
    } elseif (!preg_match("/^[a-zA-Z\s]+$/", $raw_fname)) {
        $errors[] = "First name must ONLY contain letters (no numbers or special characters).";
    }

    if (empty($raw_lname)) {
        $errors[] = "Last name is required.";
    } elseif (!preg_match("/^[a-zA-Z\s]+$/", $raw_lname)) {
        $errors[] = "Last name must ONLY contain letters (no numbers or special characters).";
    }
    
    // 2. Email Validation
    $raw_email = trim($_POST['email']);
    if (empty($raw_email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($raw_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } else {
        $check_email_cust = executeQuery("SELECT * FROM CUSTOMER WHERE Cust_Email = '$email'");
        $check_email_staff = executeQuery("SELECT * FROM STAFF WHERE Staff_Email = '$email'");
        if (($check_email_cust && $check_email_cust->num_rows > 0) || ($check_email_staff && $check_email_staff->num_rows > 0)) {
            $errors[] = "This email is already registered. Please login or use a different one.";
        }
    }

    // 3. Phone Validation (Strict 11 digits)
    $raw_phone = trim($_POST['phone']);
    if (empty($raw_phone)) {
        $errors[] = "Phone number is required.";
    } elseif (!preg_match('/^[0-9]{11}$/', $raw_phone)) {
        $errors[] = "Phone number must be exactly 11 digits (e.g., 09171234567).";
    } else {
        $check_phone_cust = executeQuery("SELECT * FROM CUSTOMER WHERE Cust_Phone = '$phone'");
        $check_phone_staff = executeQuery("SELECT * FROM STAFF WHERE Staff_Phone = '$phone'");
        if (($check_phone_cust && $check_phone_cust->num_rows > 0) || ($check_phone_staff && $check_phone_staff->num_rows > 0)) {
            $errors[] = "This phone number is already associated with another account.";
        }
    }

    // 4. Password validation
    if (empty($raw_password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($raw_password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    } elseif ($raw_password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    $role = $_POST['role'] ?? 'Customer';
    $branch_id = (int)($_POST['branch_id'] ?? 0);

    if ($role === 'Rider' && $branch_id <= 0) {
        $errors[] = "Riders must select a home branch.";
    }

    if (empty($errors)) {
        $password_hash = password_hash($raw_password, PASSWORD_DEFAULT);
        $date = date('Y-m-d');
        
        if ($role === 'Rider') {
            // Role ID 4 is Branch Rider
            $role_id = 4;
            $sql = "INSERT INTO STAFF (Staff_Brnch_ID, Staff_Role_ID, Staff_Fname, Staff_Lname, Staff_Email, Staff_Phone, Staff_PassHash, Staff_RegisDate, Staff_Status) 
                    VALUES ($branch_id, $role_id, '$fname', '$lname', '$email', '$phone', '$password_hash', '$date', 'Pending Approval')";
        } else {
            $sql = "INSERT INTO CUSTOMER (Cust_Fname, Cust_Lname, Cust_Email, Cust_Phone, Cust_PassHash, Cust_RegisDate) 
                    VALUES ('$fname', '$lname', '$email', '$phone', '$password_hash', '$date')";
        }
        
        executeQuery($sql);
        header("Location: login.php?registered=1" . ($role === 'Rider' ? "&rider=1" : ""));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KFC | Join the Colonel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        .kfc-font { font-family: 'Oswald', sans-serif; }
        body { font-family: 'Inter', sans-serif; }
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
                <h2 class="kfc-font text-5xl uppercase italic leading-[0.9] mb-4">Join the<br>Original<br>Recipe.</h2>
                <p class="text-white/80 font-medium max-w-xs text-sm">Create an account to track orders, save addresses, and experience the world's most famous chicken faster.</p>
            </div>
        </div>

        <!-- Form Side -->
        <div class="p-8 md:p-12 flex flex-col justify-center max-h-[95vh] overflow-y-auto">
            <div class="mb-6 mt-4">
                <div class="w-12 h-1 bg-[#E4002B] mb-4"></div>
                <h1 class="kfc-font text-4xl text-zinc-900 uppercase italic mb-1">Register</h1>
                <p class="text-gray-400 text-[10px] font-black uppercase tracking-widest">New Customer Account</p>
            </div>

            <?php if(!empty($errors)): ?>
                <div class="bg-red-50 text-red-600 p-5 rounded-2xl text-sm font-bold mb-8 border border-red-100 flex items-center gap-3">
                    <div class="w-8 h-8 bg-red-500 text-white rounded-full flex items-center justify-center flex-shrink-0 animate-pulse">!</div>
                    <div class="flex-1">
                        <p class="text-[10px] uppercase tracking-widest mb-1 opacity-60">Please fix the following:</p>
                        <ul class="list-disc list-inside">
                            <?php foreach($errors as $e): ?>
                                <li><?php echo $e; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-3">
                <div class="flex gap-4 p-1 bg-gray-50 border border-gray-100 rounded-2xl mb-4">
                    <button type="button" onclick="setRole('Customer')" id="btn-cust" class="flex-1 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all bg-white shadow-sm text-zinc-900 border border-gray-100">Customer</button>
                    <button type="button" onclick="setRole('Rider')" id="btn-rider" class="flex-1 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all text-gray-400">Moto Rider</button>
                    <input type="hidden" name="role" id="role-input" value="Customer">
                </div>

                <div id="branch-select-container" class="hidden animate-in slide-in-from-top-2 duration-300">
                    <label class="block text-[8px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1 px-1">Assign Home Branch</label>
                    <select name="branch_id" class="w-full px-4 py-3 rounded-xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-bold text-zinc-800 text-xs italic">
                        <option value="">-- Choose your station --</option>
                        <?php 
                        $brs = executeQuery("SELECT * FROM BRANCH WHERE Brnch_Status = 'Y'");
                        while($b = $brs->fetch_assoc()):
                        ?>
                        <option value="<?php echo $b['Brnch_ID']; ?>"><?php echo $b['Brnch_Name']; ?> (<?php echo $b['Brnch_City']; ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="group">
                        <label class="block text-[8px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1 px-1 group-focus-within:text-[#E4002B] transition-colors">First Name</label>
                        <input type="text" name="fname" value="<?php echo isset($_POST['fname']) ? htmlspecialchars($_POST['fname']) : ''; ?>" required 
                               pattern="[A-Za-z\s]+" title="Only letters and spaces allowed"
                               class="w-full px-4 py-3 rounded-xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-bold text-zinc-800 text-xs" placeholder="Juan">
                    </div>
                    <div class="group">
                        <label class="block text-[8px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1 px-1 group-focus-within:text-[#E4002B] transition-colors">Last Name</label>
                        <input type="text" name="lname" value="<?php echo isset($_POST['lname']) ? htmlspecialchars($_POST['lname']) : ''; ?>" required 
                               pattern="[A-Za-z\s]+" title="Only letters and spaces allowed"
                               class="w-full px-4 py-3 rounded-xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-bold text-zinc-800 text-xs" placeholder="Dela Cruz">
                    </div>
                </div>
                
                <div class="group">
                    <label class="block text-[8px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1 px-1 group-focus-within:text-[#E4002B] transition-colors">Email Address</label>
                    <input type="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required class="w-full px-4 py-3 rounded-xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-bold text-zinc-800 text-xs" placeholder="juan@email.com">
                </div>

                <div class="group">
                    <label class="block text-[8px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1 px-1 group-focus-within:text-[#E4002B] transition-colors">Phone Number</label>
                    <input type="text" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" required 
                           pattern="[0-9]{11}" maxlength="11"
                           class="w-full px-4 py-3 rounded-xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-bold text-zinc-800 text-xs" placeholder="09171234567">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="group">
                        <label class="block text-[8px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1 px-1 group-focus-within:text-[#E4002B] transition-colors">Password</label>
                        <input type="password" name="password" required class="w-full px-4 py-3 rounded-xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-bold text-zinc-800 text-xs" placeholder="••••••••">
                    </div>

                    <div class="group">
                        <label class="block text-[8px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1 px-1 group-focus-within:text-[#E4002B] transition-colors">Confirm</label>
                        <input type="password" name="confirm_password" required class="w-full px-4 py-3 rounded-xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-bold text-zinc-800 text-xs" placeholder="••••••••">
                    </div>
                </div>

                <button type="submit" name="register" class="w-full bg-zinc-900 text-white py-4 rounded-xl kfc-font text-xl uppercase italic tracking-[0.2em] hover:bg-[#E4002B] transition-all active:scale-95 shadow-xl shadow-zinc-200 mt-4">
                    Create Account
                </button>
            </form>
            
            <div class="mt-6 pt-4 border-t border-gray-100 flex flex-col items-center gap-2">
                <p class="text-[9px] text-gray-400 font-black uppercase tracking-[0.2em]">Already a member?</p>
                <a href="login.php" class="text-zinc-900 text-[10px] font-black uppercase tracking-[0.2em] hover:text-[#E4002B] transition-colors">Sign In</a>
            </div>
        </div>
    </div>
    <script>
        function setRole(role) {
            document.getElementById('role-input').value = role;
            const btnCust = document.getElementById('btn-cust');
            const btnRider = document.getElementById('btn-rider');
            const branchCont = document.getElementById('branch-select-container');
            
            if (role === 'Rider') {
                btnRider.className = 'flex-1 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all bg-white shadow-sm text-zinc-900 border border-gray-100';
                btnCust.className = 'flex-1 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all text-gray-400';
                branchCont.classList.remove('hidden');
            } else {
                btnCust.className = 'flex-1 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all bg-white shadow-sm text-zinc-900 border border-gray-100';
                btnRider.className = 'flex-1 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all text-gray-400';
                branchCont.classList.add('hidden');
            }
        }
    </script>
</body>
</html>
