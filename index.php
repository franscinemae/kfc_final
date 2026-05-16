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
        .kfc-red { color: #E4002B; }
        .bg-kfc-red { background-color: #E4002B; }
        
        /* Custom scrollbar for better look */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #E4002B; border-radius: 4px; }
    </style>
</head>
<body class="bg-white text-zinc-900 selection:bg-[#E4002B] selection:text-white">

    <!-- TOP HEADER -->
    <header class="bg-white sticky top-0 z-[100] border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 md:px-8 flex items-center justify-between h-20 md:h-24">
            <div class="flex items-center gap-12">
                <a href="index.php" class="block">
                    <img src="<?php echo $KFC_ASSETS['app_logo']; ?>" class="h-10 md:h-12">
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
        </div>
    </header>

    <main>
        <!-- HERO BANNER (As seen in screenshot) -->
        <section class="relative bg-white pt-4 pb-12">
            <div class="max-w-[1400px] mx-auto px-4">
                <div class="relative rounded-[2rem] overflow-hidden group shadow-2xl">
                    <img src="https://images.unsplash.com/photo-1541945041983-097587f7377f?q=80&w=2000" class="w-full h-[300px] md:h-[500px] object-cover group-hover:scale-105 transition-transform duration-[2s]">
                    
                    <!-- Text Overlay matching screenshot -->
                    <div class="absolute inset-0 bg-gradient-to-r from-white/40 to-transparent flex items-center p-12">
                        <div class="max-w-xl">
                           <div class="bg-black text-white px-6 py-2 rounded-xl kfc-font text-5xl uppercase italic mb-4 inline-block drop-shadow-xl rotate-[-2deg]">KFC</div>
                           <h1 class="kfc-font text-6xl md:text-8xl kfc-red uppercase italic leading-[0.8] drop-shadow-2xl mb-4">
                                SUMMER FEELS,<br>
                                <span class="bg-white text-[#E4002B] px-4 py-1">FREE DELIVERY!</span>
                           </h1>
                           <div class="flex items-center gap-4 mt-8">
                                <div class="w-12 h-12 rounded-full border-2 border-white flex items-center justify-center">
                                    <div class="w-2 h-2 bg-red-500 rounded-full animate-ping"></div>
                                </div>
                                <p class="text-white font-black uppercase text-xs tracking-[0.3em] drop-shadow-md">Starts May 5 to June 8, 2026</p>
                           </div>
                        </div>
                    </div>

                    <!-- Slide Dots -->
                    <div class="absolute bottom-10 left-1/2 -translate-x-1/2 flex items-center gap-3">
                        <div class="w-3 h-3 bg-[#E4002B] rounded-full"></div>
                        <div class="w-3 h-3 bg-white/50 rounded-full"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- EXPLORE OUR MENU SECTION (Grid like screenshot) -->
        <section class="bg-[#F8F8F8] py-16 md:py-24">
            <div class="max-w-7xl mx-auto px-4 md:px-8">
                <div class="flex items-center gap-6 mb-12">
                    <h2 class="kfc-font text-4xl md:text-5xl uppercase italic tracking-tight underline decoration-[#E4002B] decoration-4 underline-offset-8">Explore Our Menu</h2>
                    <div class="h-[2px] bg-gray-200 flex-1"></div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
                    <!-- Category Card 1 -->
                    <a href="login.php" class="bg-white rounded-3xl overflow-hidden shadow-sm hover:shadow-xl transition-all group border border-gray-100">
                        <div class="aspect-[4/3] relative overflow-hidden bg-gray-50">
                            <img src="https://kfc-ph-api.tictuk.com/image/62b3df53714e820158bc70d3" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                        </div>
                        <div class="p-6 text-center">
                            <h3 class="kfc-font text-2xl uppercase italic group-hover:text-[#E4002B] transition-colors">What's New</h3>
                        </div>
                    </a>
                    <!-- Category Card 2 -->
                    <a href="login.php" class="bg-white rounded-3xl overflow-hidden shadow-sm hover:shadow-xl transition-all group border border-gray-100">
                        <div class="aspect-[4/3] relative overflow-hidden bg-gray-50">
                            <img src="https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4b4" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                        </div>
                        <div class="p-6 text-center">
                            <h3 class="kfc-font text-2xl uppercase italic group-hover:text-[#E4002B] transition-colors">Deals</h3>
                        </div>
                    </a>
                    <!-- Category Card 3 -->
                    <a href="login.php" class="bg-white rounded-3xl overflow-hidden shadow-sm hover:shadow-xl transition-all group border border-gray-100">
                        <div class="aspect-[4/3] relative overflow-hidden bg-gray-50">
                            <img src="https://kfc-ph-api.tictuk.com/image/62b3df53714e820158bc70d4" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                        </div>
                        <div class="p-6 text-center">
                            <h3 class="kfc-font text-2xl uppercase italic group-hover:text-[#E4002B] transition-colors">Fully Loaded Box</h3>
                        </div>
                    </a>
                    <!-- Category Card 4 -->
                    <a href="login.php" class="bg-white rounded-3xl overflow-hidden shadow-sm hover:shadow-xl transition-all group border border-gray-100">
                        <div class="aspect-[4/3] relative overflow-hidden bg-gray-50">
                            <img src="https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c1" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                        </div>
                        <div class="p-6 text-center">
                            <h3 class="kfc-font text-2xl uppercase italic group-hover:text-[#E4002B] transition-colors">Favourites</h3>
                        </div>
                    </a>
                    <!-- Category Card 5 -->
                    <a href="login.php" class="bg-white rounded-3xl overflow-hidden shadow-sm hover:shadow-xl transition-all group border border-gray-100">
                        <div class="aspect-[4/3] relative overflow-hidden bg-gray-50">
                            <img src="https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e0" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                        </div>
                        <div class="p-6 text-center">
                            <h3 class="kfc-font text-2xl uppercase italic group-hover:text-[#E4002B] transition-colors">Pasta & More</h3>
                        </div>
                    </a>
                    <!-- BROWSE CATEGORIES CTA -->
                    <a href="login.php" class="bg-zinc-900 text-white rounded-3xl flex flex-col items-center justify-center p-6 hover:bg-[#E4002B] transition-all group">
                         <div class="mb-4">
                            <img src="https://upload.wikimedia.org/wikipedia/sco/d/d3/Colonel_Sanders_KFC_Logo.svg" class="h-16 brightness-0 invert group-hover:scale-110 transition-transform">
                         </div>
                         <h3 class="kfc-font text-3xl uppercase italic leading-none">Browse<br>Categories</h3>
                         <div class="mt-4 w-8 h-1 bg-white border-white"></div>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>

</body>
</html>
