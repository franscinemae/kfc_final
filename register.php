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

    // 1. Basic empty checks and Letter-only validation
    if (empty($fname)) {
        $errors[] = "First name is required.";
    } elseif (!preg_match("/^[a-zA-Z\s\-]+$/", $fname)) {
        $errors[] = "First name should only contain letters.";
    }

    if (empty($lname)) {
        $errors[] = "Last name is required.";
    } elseif (!preg_match("/^[a-zA-Z\s\-]+$/", $lname)) {
        $errors[] = "Last name should only contain letters.";
    }
    
    // 2. Email Validation
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } else {
        $check_email = executeQuery("SELECT * FROM CUSTOMER WHERE Cust_Email = '$email'");
        if ($check_email && $check_email->num_rows > 0) {
            $errors[] = "Email is already registered. Please use another one.";
        }
    }

    // 3. Phone Validation (11 digits + unique)
    if (empty($phone)) {
        $errors[] = "Phone number is required.";
    } elseif (!preg_match('/^[0-9]{11}$/', $phone)) {
        $errors[] = "Phone number must be exactly 11 digits (e.g., 09170000000).";
    } else {
        $check_phone = executeQuery("SELECT * FROM CUSTOMER WHERE Cust_Phone = '$phone'");
        if ($check_phone && $check_phone->num_rows > 0) {
            $errors[] = "Phone number is already associated with another account.";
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
<body class="bg-zinc-100 flex items-center justify-center min-h-screen p-6 selection:bg-red-100">
    <!-- Red Accent Background -->
    <div class="fixed inset-0 pointer-events-none opacity-[0.03]" style="background-image: radial-gradient(#E4002B 2px, transparent 2px); background-size: 32px 32px;"></div>
    
    <div class="bg-white w-full max-w-lg rounded-[3rem] p-10 shadow-[0_32px_64px_-16px_rgba(0,0,0,0.1)] relative overflow-hidden z-10 border border-white">
        <div class="absolute top-0 left-0 w-full h-2 bg-[#E4002B]"></div>
        
        <div class="text-center mb-10">
            <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto mb-4 border-2 border-[#E4002B] overflow-hidden">
                <img src="<?php echo $KFC_ASSETS['app_logo']; ?>" class="w-10">
            </div>
            <h1 class="kfc-font text-3xl text-gray-900 uppercase">Create Account</h1>
            <p class="text-gray-400 text-xs font-bold uppercase tracking-widest mt-1">Join the Bucket Life</p>
        </div>

        <?php if(!empty($errors)): ?>
            <div class="bg-red-50 border border-red-100 rounded-2xl p-6 mb-8">
                <p class="text-[10px] font-black text-red-600 uppercase tracking-[0.2em] mb-3">Registration Errors</p>
                <ul class="space-y-1">
                <?php foreach($errors as $e): ?>
                    <li class="text-xs text-red-500 font-bold flex items-center gap-2">
                        <span class="w-1 h-1 bg-red-400 rounded-full"></span>
                        <?php echo $e; ?>
                    </li>
                <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-gray-400 uppercase mb-1 ml-4">First Name</label>
                    <input type="text" name="fname" value="<?php echo isset($_POST['fname']) ? htmlspecialchars($_POST['fname']) : ''; ?>" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 text-sm focus:outline-none focus:ring-2 focus:ring-[#E4002B]/20">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-gray-400 uppercase mb-1 ml-4">Last Name</label>
                    <input type="text" name="lname" value="<?php echo isset($_POST['lname']) ? htmlspecialchars($_POST['lname']) : ''; ?>" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 text-sm focus:outline-none focus:ring-2 focus:ring-[#E4002B]/20">
                </div>
            </div>
            
            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-1 ml-4">Email Address</label>
                <input type="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 text-sm focus:outline-none focus:ring-2 focus:ring-[#E4002B]/20">
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-1 ml-4">Phone Number</label>
                <input type="text" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" required 
                       pattern="[0-9]{11}" maxlength="11"
                       class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 text-sm focus:outline-none focus:ring-2 focus:ring-[#E4002B]/20" placeholder="09170000000">
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-1 ml-4">Password</label>
                <input type="password" name="password" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 text-sm focus:outline-none focus:ring-2 focus:ring-[#E4002B]/20">
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-1 ml-4">Confirm Password</label>
                <input type="password" name="confirm_password" required class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 text-sm focus:outline-none focus:ring-2 focus:ring-[#E4002B]/20">
            </div>

            <button type="submit" name="register" class="w-full bg-[#E4002B] text-white py-5 rounded-2xl kfc-font text-xl uppercase italic tracking-wider shadow-lg shadow-red-200 hover:bg-black transition-all active:scale-95">Complete Registration</button>
        </form>

        <div class="mt-8 text-center">
            <p class="text-xs text-gray-400 font-bold uppercase tracking-widest leading-loose">Already have an Account?<br>
                <a href="login.php" class="text-[#E4002B] hover:underline">Sign In Here</a>
            </p>
        </div>
    </div>
</body>
</html>
