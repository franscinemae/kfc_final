<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/assets.php';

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
        $check_email = executeQuery("SELECT * FROM CUSTOMER WHERE Cust_Email = '$email'");
        if ($check_email && $check_email->num_rows > 0) {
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
        $check_phone = executeQuery("SELECT * FROM CUSTOMER WHERE Cust_Phone = '$phone'");
        if ($check_phone && $check_phone->num_rows > 0) {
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

    if (empty($errors)) {
        $password_hash = password_hash($raw_password, PASSWORD_DEFAULT);
        $date = date('Y-m-d');
        $sql = "INSERT INTO CUSTOMER (Cust_Fname, Cust_Lname, Cust_Email, Cust_Phone, Cust_PassHash, Cust_RegisDate) 
                VALUES ('$fname', '$lname', '$email', '$phone', '$password_hash', '$date')";
        executeQuery($sql);
        header("Location: login.php?registered=1");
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
<body class="bg-zinc-100 min-h-screen flex items-center justify-center p-6">
    <div class="max-w-5xl w-full grid md:grid-cols-2 bg-white rounded-[3rem] shadow-[0_20px_50px_rgba(0,0,0,0.05)] overflow-hidden border border-gray-100">
        <!-- Visual Side -->
        <div class="hidden md:flex flex-col justify-between p-12 bg-[#E4002B] relative overflow-hidden text-white">
            <div class="absolute -right-20 -bottom-20 opacity-10 w-96 h-96 border-[40px] border-white rounded-full"></div>
            
            <div>
                <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center mb-8 shadow-xl">
                    <img src="<?php echo $KFC_ASSETS['app_logo']; ?>" class="w-10">
                </div>
                <h2 class="kfc-font text-6xl uppercase italic leading-[0.9] mb-4">Join the<br>Bucket Club</h2>
                <p class="text-white/80 font-medium max-w-xs">Earn points, get exclusive deals, and enjoy the world's most famous chicken faster.</p>
            </div>

            <div class="bg-black/20 p-6 rounded-2xl backdrop-blur-md border border-white/10">
                <p class="text-[10px] font-black uppercase tracking-widest text-[#FFC72C] mb-2">Member Benefit</p>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-[#FFC72C] text-black rounded-full flex items-center justify-center font-black text-xs">P50</div>
                    <p class="text-xs font-bold">Voucher on your first app order</p>
                </div>
            </div>
        </div>

        <!-- Form Side -->
        <div class="p-10 md:p-16 flex flex-col justify-center max-h-[90vh] overflow-y-auto">
            <div class="mb-8">
                <div class="w-16 h-1 bg-[#E4002B] mb-6"></div>
                <h1 class="kfc-font text-5xl text-zinc-900 uppercase italic mb-2">Register</h1>
                <p class="text-gray-400 text-sm font-medium">Create your credentials to join us.</p>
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

            <form method="POST" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="group">
                        <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 px-1 group-focus-within:text-[#E4002B] transition-colors">First Name</label>
                        <input type="text" name="fname" value="<?php echo isset($_POST['fname']) ? htmlspecialchars($_POST['fname']) : ''; ?>" required 
                               pattern="[A-Za-z\s]+" title="Only letters and spaces allowed"
                               class="w-full px-5 py-4 rounded-2xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-semibold text-zinc-800" placeholder="Juan">
                    </div>
                    <div class="group">
                        <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 px-1 group-focus-within:text-[#E4002B] transition-colors">Last Name</label>
                        <input type="text" name="lname" value="<?php echo isset($_POST['lname']) ? htmlspecialchars($_POST['lname']) : ''; ?>" required 
                               pattern="[A-Za-z\s]+" title="Only letters and spaces allowed"
                               class="w-full px-5 py-4 rounded-2xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-semibold text-zinc-800" placeholder="Dela Cruz">
                    </div>
                </div>
                
                <div class="group">
                    <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 px-1 group-focus-within:text-[#E4002B] transition-colors">Email Address</label>
                    <input type="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required class="w-full px-5 py-4 rounded-2xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-semibold text-zinc-800" placeholder="juan@email.com">
                </div>

                <div class="group">
                    <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 px-1 group-focus-within:text-[#E4002B] transition-colors">Phone Number</label>
                    <input type="text" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" required 
                           pattern="[0-9]{11}" maxlength="11"
                           class="w-full px-5 py-4 rounded-2xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-semibold text-zinc-800" placeholder="09171234567">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="group">
                        <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 px-1 group-focus-within:text-[#E4002B] transition-colors">Password</label>
                        <input type="password" name="password" required class="w-full px-5 py-4 rounded-2xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-semibold text-zinc-800" placeholder="••••••••">
                    </div>

                    <div class="group">
                        <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 px-1 group-focus-within:text-[#E4002B] transition-colors">Confirm</label>
                        <input type="password" name="confirm_password" required class="w-full px-5 py-4 rounded-2xl border-2 border-gray-100 bg-gray-50 focus:bg-white focus:border-[#E4002B] outline-none transition-all font-semibold text-zinc-800" placeholder="••••••••">
                    </div>
                </div>

                <button type="submit" name="register" class="w-full bg-zinc-900 text-white py-5 rounded-2xl kfc-font text-2xl uppercase italic tracking-widest hover:bg-[#E4002B] transition-all active:scale-95 shadow-xl shadow-zinc-200 mt-6">
                    Create My Account
                </button>
            </form>
            
            <div class="mt-8 pt-6 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-gray-400 font-bold uppercase tracking-widest">Already a member?</p>
                <a href="login.php" class="bg-gray-100 text-zinc-900 px-6 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-[#E4002B] hover:text-white transition-all">Sign In Here</a>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
