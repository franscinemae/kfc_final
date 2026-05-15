<?php
require_once __DIR__ . '/assets.php';
session_start();

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'Customer') {
        header("Location: customer_home.php");
    } else {
        header("Location: dashboard_router.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KFC Philippines | Official Website</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Inter:wght@400;600;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .kfc-font { font-family: 'Oswald', sans-serif; }
        .bg-red-stripes {
            background-color: #E4002B;
            background-image: repeating-linear-gradient(45deg, transparent, transparent 20px, rgba(255,255,255,0.05) 20px, rgba(255,255,255,0.05) 40px);
        }
        .hero-gradient {
            background: linear-gradient(to right, rgba(0,0,0,0.8), transparent);
        }
    </style>
</head>
<body class="bg-white selection:bg-[#E4002B] selection:text-white">

    <!-- Sticky Navigation -->
    <nav class="fixed w-full z-[100] bg-white/90 backdrop-blur-md border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-12">
                <a href="index.php" class="block">
                    <img src="<?php echo $KFC_ASSETS['app_logo']; ?>" class="h-12 hover:scale-105 transition-transform">
                </a>
                <div class="hidden md:flex items-center gap-8 text-[10px] font-black uppercase tracking-[0.2em] text-gray-500">
                    <a href="#" class="hover:text-[#E4002B] transition-colors">Menu</a>
                    <a href="#" class="hover:text-[#E4002B] transition-colors">Find a Store</a>
                    <a href="#" class="hover:text-[#E4002B] transition-colors">KFC Rewards</a>
                    
                    <?php if($db_active): ?>
                        <span class="flex items-center gap-2 bg-green-50 text-green-600 px-3 py-1 rounded-full text-[8px] font-black uppercase tracking-widest border border-green-100">
                            <span class="w-1.5 h-1.5 bg-green-500 rounded-full animate-pulse"></span>
                            MySQL Local
                        </span>
                    <?php else: ?>
                        <span class="flex items-center gap-2 bg-blue-50 text-blue-600 px-3 py-1 rounded-full text-[8px] font-black uppercase tracking-widest border border-blue-100">
                            <span class="w-1.5 h-1.5 bg-blue-400 rounded-full"></span>
                            Sandbox Active
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <a href="login.php" class="hidden sm:block text-[10px] font-black uppercase tracking-[0.2em] text-gray-900 group">
                    <span class="border-b-2 border-transparent group-hover:border-[#E4002B] transition-all pb-1 leading-loose">Personnel Portal</span>
                </a>
                <a href="login.php" class="bg-[#E4002B] text-white px-8 py-3 rounded-full kfc-font text-xl uppercase italic tracking-widest hover:bg-zinc-900 transition-all shadow-lg shadow-red-100">
                    Order Now
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main>
        <!-- Hero Section -->
        <section class="relative min-h-screen flex items-center pt-20 overflow-hidden">
            <!-- Hero Image Background -->
            <div class="absolute inset-0 bg-zinc-900">
                <img src="https://images.unsplash.com/photo-1626645738196-c2a7c87a8f58?q=80&w=2670&auto=format&fit=crop" class="w-full h-full object-cover opacity-60">
                <div class="absolute inset-0 hero-gradient"></div>
            </div>

            <div class="relative max-w-7xl mx-auto px-6 grid md:grid-cols-2 gap-12 items-center">
                <div class="text-white">
                    <div class="flex items-center gap-3 mb-8">
                        <span class="w-12 h-[2px] bg-[#E4002B]"></span>
                        <span class="text-[10px] font-black uppercase tracking-[0.3em] text-red-500">World's Favorite Fried Chicken</span>
                    </div>
                    <h1 class="kfc-font text-7xl md:text-9xl leading-[0.9] uppercase italic mb-8">
                        It's Finger<br>
                        <span class="text-[#E4002B]">Lickin'</span><br>
                        Good
                    </h1>
                    <p class="text-gray-300 text-lg max-w-md mb-12 font-medium leading-relaxed">
                        Kentucky Fried Chicken, just the way you love it. Freshly prepared, hand-breaded, and pressure cooked to perfection.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-6">
                        <a href="login.php" class="bg-[#E4002B] text-white px-12 py-5 rounded-2xl kfc-font text-3xl uppercase italic tracking-widest shadow-2xl shadow-red-500/20 hover:bg-white hover:text-black transition-all text-center">
                            Start Your Order
                        </a>
                        <a href="register.php" class="bg-white/10 backdrop-blur-md text-white border border-white/20 px-12 py-5 rounded-2xl kfc-font text-3xl uppercase italic tracking-widest hover:bg-white hover:text-black transition-all text-center">
                            Join Rewards
                        </a>
                    </div>
                </div>
                <!-- Promotional Image / Floating Elements -->
                <div class="hidden md:block relative">
                    <img src="https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4b4" class="w-full animate-float drop-shadow-[0_35px_35px_rgba(228,0,43,0.3)]">
                    <div class="absolute -top-10 -right-10 bg-red-stripes p-8 rounded-full shadow-2xl rotate-12 border-4 border-white">
                        <p class="kfc-font text-white text-4xl uppercase italic leading-none text-center">
                            Save<br>
                            <span class="text-6xl">₱50</span>
                        </p>
                        <p class="text-[8px] font-black text-white/80 uppercase tracking-widest mt-2 text-center">On Your First Order</p>
                    </div>
                </div>
            </div>
            
            <!-- Bottom Stripes -->
            <div class="absolute bottom-0 left-0 w-full flex h-8">
                <div class="bg-[#E4002B] flex-1"></div>
                <div class="bg-white w-20"></div>
                <div class="bg-[#E4002B] w-20"></div>
                <div class="bg-white w-20"></div>
                <div class="bg-[#E4002B] w-20"></div>
            </div>
        </section>

        <!-- Feature Grid -->
        <section class="py-32 bg-[#F4F4F4]">
            <div class="max-w-7xl mx-auto px-6">
                <div class="text-center mb-20">
                    <h2 class="kfc-font text-6xl text-zinc-900 uppercase italic mb-4">Craveable Favorites</h2>
                    <p class="text-gray-500 font-bold uppercase tracking-widest text-xs">Freshly made every day, just for you</p>
                </div>
                <div class="grid md:grid-cols-3 gap-8">
                    <!-- Feature 1 -->
                    <div class="bg-white p-8 rounded-[3rem] shadow-xl hover:shadow-2xl transition-all group">
                        <div class="aspect-square bg-gray-50 rounded-[2.5rem] mb-8 overflow-hidden">
                            <img src="https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7800" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        </div>
                        <h3 class="kfc-font text-3xl mb-4 italic uppercase">Sweet Endings</h3>
                        <p class="text-gray-500 text-sm leading-relaxed mb-8">From Sundaes to Brownies, satisfy your sweet tooth with our legendary desserts.</p>
                        <a href="login.php" class="text-[#E4002B] font-black text-[10px] uppercase tracking-widest flex items-center gap-3">
                            Explore Desserts <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </a>
                    </div>
                    <!-- Feature 2 -->
                    <div class="bg-white p-8 rounded-[3rem] shadow-xl hover:shadow-2xl transition-all group lg:-translate-y-12">
                        <div class="aspect-square bg-gray-50 rounded-[2.5rem] mb-8 overflow-hidden">
                            <img src="https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d0" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        </div>
                        <h3 class="kfc-font text-3xl mb-4 italic uppercase">Iconic Burgers</h3>
                        <p class="text-gray-500 text-sm leading-relaxed mb-8">The Zinger. Famous for a reason. Real chicken fillet, spicy and crunchy.</p>
                        <a href="login.php" class="text-[#E4002B] font-black text-[10px] uppercase tracking-widest flex items-center gap-3">
                            Check Burgers <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </a>
                    </div>
                    <!-- Feature 3 -->
                    <div class="bg-white p-8 rounded-[3rem] shadow-xl hover:shadow-2xl transition-all group">
                        <div class="aspect-square bg-gray-50 rounded-[2.5rem] mb-8 overflow-hidden">
                            <img src="https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4b4" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        </div>
                        <h3 class="kfc-font text-3xl mb-4 italic uppercase">Sharing Buckets</h3>
                        <p class="text-gray-500 text-sm leading-relaxed mb-8">Best shared with friends and family. A bucket full of happiness.</p>
                        <a href="login.php" class="text-[#E4002B] font-black text-[10px] uppercase tracking-widest flex items-center gap-3">
                            View Buckets <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="bg-zinc-900 pt-24 pb-12 text-white">
            <div class="max-w-7xl mx-auto px-6 grid md:grid-cols-4 gap-12 mb-24">
                <div class="col-span-2">
                    <img src="<?php echo $KFC_ASSETS['app_logo']; ?>" class="h-16 mb-8 brightness-0 invert">
                    <p class="text-gray-500 max-w-sm mb-8 leading-relaxed">Experience the world's most famous fried chicken delivered right to your doorstep. Finger Lickin' Good since 1952.</p>
                    <div class="flex items-center gap-6">
                        <div class="w-10 h-10 bg-white/5 rounded-full flex items-center justify-center hover:bg-[#E4002B] transition-colors cursor-pointer">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-4.369h3.047V8.118c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 4.369h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </div>
                        <div class="w-10 h-10 bg-white/5 rounded-full flex items-center justify-center hover:bg-[#E4002B] transition-colors cursor-pointer">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                        </div>
                    </div>
                </div>
                <div>
                    <h4 class="kfc-font text-2xl uppercase italic mb-8">Navigation</h4>
                    <ul class="space-y-4 text-sm font-bold uppercase tracking-widest text-gray-500">
                        <li><a href="#" class="hover:text-[#E4002B] transition-colors">Our Menu</a></li>
                        <li><a href="#" class="hover:text-[#E4002B] transition-colors">Store Locator</a></li>
                        <li><a href="#" class="hover:text-[#E4002B] transition-colors">KFC Rewards</a></li>
                        <li><a href="#" class="hover:text-[#E4002B] transition-colors">Birthday Parties</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="kfc-font text-2xl uppercase italic mb-8">Company</h4>
                    <ul class="space-y-4 text-sm font-bold uppercase tracking-widest text-gray-500">
                        <li><a href="#" class="hover:text-[#E4002B] transition-colors">About KFC</a></li>
                        <li><a href="#" class="hover:text-[#E4002B] transition-colors">Careers</a></li>
                        <li><a href="#" class="hover:text-[#E4002B] transition-colors">Privacy Policy</a></li>
                        <li><a href="#" class="hover:text-[#E4002B] transition-colors">Contact Us</a></li>
                    </ul>
                </div>
            </div>
            <div class="max-w-7xl mx-auto px-6 pt-12 border-t border-white/5 flex flex-col md:flex-row justify-between items-center gap-6">
                <p class="text-[10px] font-black uppercase tracking-widest text-gray-600">© 2026 KFC Philippines. All rights reserved.</p>
                <div class="flex gap-4">
                    <img src="https://cdn-icons-png.flaticon.com/512/196/196070.png" class="h-6 opacity-20 grayscale brightness-0 invert">
                    <img src="https://cdn-icons-png.flaticon.com/512/196/196086.png" class="h-6 opacity-20 grayscale brightness-0 invert">
                </div>
            </div>
        </footer>
    </main>

    <style>
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(2deg); }
        }
        .animate-float {
            animation: float 6s ease-in-out infinite;
        }
    </style>
</body>
</html>
