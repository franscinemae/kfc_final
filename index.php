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
                <nav class="hidden lg:flex items-center gap-10">
                    <a href="login.php" class="kfc-font text-2xl uppercase italic tracking-wide hover:text-[#E4002B] transition-colors">Our Menu</a>
                    <a href="#" class="kfc-font text-2xl uppercase italic tracking-wide hover:text-[#E4002B] transition-colors">Deals Wallet</a>
                    <a href="#" class="kfc-font text-2xl uppercase italic tracking-wide hover:text-[#E4002B] transition-colors">Find a KFC</a>
                </nav>
            </div>

            <div class="flex items-center gap-6">
                <!-- User / Sign In -->
                <a href="login.php" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center group-hover:bg-[#E4002B]/10 transition-colors">
                        <svg class="w-5 h-5 text-gray-400 group-hover:text-[#E4002B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                    <span class="text-sm font-bold text-gray-500 uppercase tracking-widest hidden md:block">Sign In</span>
                </a>

                <!-- Cart Icon -->
                <a href="login.php" class="relative group">
                    <div class="w-10 h-12 bg-white flex items-center justify-center relative">
                        <img src="https://cdn-icons-png.flaticon.com/512/3643/3643914.png" class="h-8 md:h-10">
                        <span class="absolute top-0 right-0 w-5 h-5 bg-[#E4002B] text-white text-[10px] font-black rounded-full flex items-center justify-center border-2 border-white">0</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- SUB HEADER: Store / Service Toggle -->
        <div class="bg-[#F8F8F8] border-b border-gray-100 py-3">
            <div class="max-w-7xl mx-auto px-4 md:px-8 flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex flex-col md:flex-row md:items-center gap-4">
                    <div class="flex items-center gap-2 bg-white px-4 py-2 rounded-full shadow-sm border border-gray-200">
                        <div class="w-4 h-4 text-[#E4002B]">
                            <svg fill="currentColor" viewBox="0 0 20 20"><path d="M8 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM15 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/><path d="M3 4a1 1 0 00-1 1v10a1 1 0 001 1h1.05a2.5 2.5 0 014.9 0H10a1 1 0 001-1V5a1 1 0 00-1-1H3zM14 7h-3v7h5V8a1 1 0 00-1-1z"/></svg>
                        </div>
                        <span class="text-[10px] font-black uppercase tracking-widest">Pickup</span>
                    </div>
                    <div class="text-[11px] font-medium text-gray-500">
                        <span class="font-bold text-zinc-900">from:</span> KFC CEBU IT PARK <br class="md:hidden">
                        <span class="font-bold text-zinc-900 ml-0 md:ml-4">Store Address:</span> Apas, Cebu City, 6000 Cebu, Philippines
                        <button class="ml-2 text-[#E4002B] hover:underline">✎</button>
                    </div>
                </div>
                <a href="login.php" class="bg-[#E4002B] text-white px-8 py-3 rounded-xl kfc-font text-xl uppercase italic tracking-widest hover:bg-black transition-all flex items-center gap-2">
                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-1-13h2v6h-2zm0 8h2v2h-2z"/></svg>
                    To Menu
                </a>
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
