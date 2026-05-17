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
    <header class="bg-white sticky top-0 z-[100] border-b border-gray-100/50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 md:px-8 flex items-center justify-between h-20 md:h-24">
            <div class="flex items-center gap-12">
                <a href="index.php" class="block">
                    <img src="<?php echo $KFC_ASSETS['app_logo']; ?>" class="h-10 md:h-12 hover:scale-110 transition-transform">
                </a>
                <nav class="hidden lg:flex items-center gap-12">
                    <a href="login.php" class="kfc-font text-2xl uppercase italic tracking-wide hover:text-[#E4002B] transition-colors">Our Menu</a>
                    <a href="#" class="kfc-font text-2xl uppercase italic tracking-wide hover:text-[#E4002B] transition-colors">Deals Wallet</a>
                    <a href="#" class="kfc-font text-2xl uppercase italic tracking-wide hover:text-[#E4002B] transition-colors">Find a KFC</a>
                </nav>
            </div>

            <div class="flex items-center gap-8">
                <!-- User / Sign In -->
                <a href="login.php" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-full bg-gray-50 flex items-center justify-center group-hover:bg-[#E4002B]/5 transition-colors border border-gray-100 shadow-inner">
                        <svg class="w-5 h-5 text-gray-400 group-hover:text-[#E4002B]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                    </div>
                    <span class="text-sm font-black text-gray-500 uppercase tracking-[0.2em] hidden md:block group-hover:text-[#E4002B]">Sign In</span>
                </a>

                <!-- Cart Icon -->
                <a href="login.php" class="relative group p-2">
                    <div class="w-10 h-12 flex items-center justify-center relative translate-y-1">
                        <img src="https://cdn-icons-png.flaticon.com/512/3643/3643914.png" class="h-10 md:h-12 group-hover:scale-110 transition-transform">
                        <span class="absolute -top-1 -right-1 w-5 h-5 bg-[#E4002B] text-white text-[9px] font-black rounded-full flex items-center justify-center border-2 border-white shadow-lg">0</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- SUB HEADER: Store / Service Toggle -->
        <div class="bg-[#F8F8F8]/80 backdrop-blur-md border-b border-gray-100 py-4">
            <div class="max-w-7xl mx-auto px-4 md:px-8 flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="flex flex-col md:flex-row md:items-center gap-6">
                    <!-- Pickup Badge -->
                    <div class="flex items-center gap-3 bg-white px-6 py-2.5 rounded-full shadow-sm border border-gray-200">
                        <div class="w-5 h-5 text-[#E4002B]">
                            <svg fill="currentColor" viewBox="0 0 20 20"><path d="M8 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM15 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/><path d="M3 4a1 1 0 00-1 1v10a1 1 0 001 1h1.05a2.5 2.5 0 014.9 0H10a1 1 0 001-1V5a1 1 0 00-1-1H3zM14 7h-3v7h5V8a1 1 0 00-1-1z"/></svg>
                        </div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-zinc-900">Pickup</span>
                    </div>
                    
                    <!-- Address Info -->
                    <div class="text-[11px] font-medium text-gray-500 leading-relaxed">
                        <span class="font-bold text-zinc-900 uppercase tracking-widest text-[9px]">from:</span> 
                        <span class="text-zinc-800 font-extrabold ml-1 uppercase">KFC CEBU IT PARK</span><br class="md:hidden">
                        <span class="font-bold text-zinc-900 ml-0 md:ml-6 uppercase tracking-widest text-[9px]">Store Address:</span> 
                        <span class="text-gray-500 ml-1">Apas, Cebu City, 6000 Cebu, Philippines</span>
                        <button class="ml-3 text-[#E4002B] hover:scale-125 transition-transform">✎</button>
                    </div>
                </div>
                
                <!-- Red To Menu Button -->
                <a href="login.php" class="bg-[#E4002B] text-white px-10 py-3.5 rounded-xl kfc-font text-2xl uppercase italic tracking-widest hover:bg-black hover:scale-105 active:scale-95 transition-all flex items-center gap-3 shadow-lg shadow-red-500/20">
                    <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-1-13h2v6h-2zm0 8h2v2h-2z"/></svg>
                    To Menu
                </a>
            </div>
        </div>
    </header>

    <main>
        <!-- HERO BANNER matching screenshot -->
        <section class="max-w-[1400px] mx-auto px-4 py-6 md:py-8">
            <div class="relative rounded-[2rem] overflow-hidden group shadow-2xl">
                <!-- Large Banner Image -->
                <img src="https://images.unsplash.com/photo-1541945041983-097587f7377f?q=80&w=2000" class="w-full h-[250px] md:h-[450px] object-cover group-hover:scale-105 transition-transform duration-[5s]">
                
                <!-- Promotional Overlay matching screenshot style -->
                <div class="absolute inset-0 bg-gradient-to-r from-cyan-400/30 to-transparent flex items-center p-8 md:p-16">
                    <div class="max-w-xl">
                        <div class="flex items-center gap-4 mb-4">
                            <div class="bg-white p-2 rounded-lg shadow-lg">
                                 <img src="<?php echo $KFC_ASSETS['app_logo']; ?>" class="h-8">
                            </div>
                        </div>
                        <h1 class="kfc-font text-5xl md:text-8xl text-white uppercase italic leading-[0.85] drop-shadow-[0_5px_5px_rgba(0,0,0,0.5)]">
                            SUMMER <span class="bg-[#E4002B] px-4 py-1 inline-block rotate-[-2deg]">FEELS</span>,<br>
                            <span class="text-white">FREE DELIVERY!</span>
                        </h1>
                        <p class="text-white text-[10px] md:text-xs font-black uppercase tracking-[0.2em] mt-6 drop-shadow-md">Promo runs from May 5 to June 8, 2026</p>
                        <div class="mt-8 flex items-center gap-4">
                            <div class="w-10 h-10 rounded-full border-2 border-white flex items-center justify-center">
                                <div class="w-2 h-2 bg-white rounded-full animate-ping"></div>
                            </div>
                            <span class="text-white font-black uppercase text-[10px] tracking-widest">Via the KFC PH App • *Min. spend of P600</span>
                        </div>
                    </div>
                </div>

                <!-- Slider dots -->
                <div class="absolute bottom-6 left-1/2 -translate-x-1/2 flex gap-2">
                    <div class="w-2.5 h-2.5 bg-[#E4002B] rounded-full"></div>
                    <div class="w-2.5 h-2.5 bg-white/50 rounded-full"></div>
                </div>
            </div>
        </section>

        <!-- EXPLORE OUR MENU SECTION -->
        <section class="max-w-7xl mx-auto px-4 md:px-8 py-12 md:py-24">
            <div class="flex items-center gap-6 mb-16">
                <div class="flex flex-col">
                    <h2 class="kfc-font text-5xl md:text-6xl uppercase italic tracking-tighter leading-none mb-2">Explore Our Menu</h2>
                    <div class="h-1.5 bg-[#E4002B] w-24"></div>
                </div>
                <div class="h-[1px] bg-gray-100 flex-1"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- Category 1 -->
                <a href="login.php" class="group bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-[0_10px_30px_rgba(0,0,0,0.02)] hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-[16/11] bg-gray-50 overflow-hidden relative">
                        <img src="https://kfc-ph-api.tictuk.com/image/62b3df53714e820158bc70d3" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-8 text-center border-t border-gray-50 bg-white">
                        <h3 class="kfc-font text-3xl uppercase italic group-hover:text-[#E4002B] transition-colors leading-none tracking-tight">What's New</h3>
                    </div>
                </a>

                <!-- Category 2 -->
                <a href="login.php" class="group bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-[0_10px_30px_rgba(0,0,0,0.02)] hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-[16/11] bg-gray-50 overflow-hidden relative">
                        <img src="https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4b4" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-8 text-center border-t border-gray-50 bg-white">
                        <h3 class="kfc-font text-3xl uppercase italic group-hover:text-[#E4002B] transition-colors leading-none tracking-tight">Best Deals</h3>
                    </div>
                </a>

                <!-- Category 3 -->
                <a href="login.php" class="group bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-[0_10px_30px_rgba(0,0,0,0.02)] hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-[16/11] bg-gray-50 overflow-hidden relative">
                        <img src="https://kfc-ph-api.tictuk.com/image/62b3df53714e820158bc70d4" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-8 text-center border-t border-gray-50 bg-white">
                        <h3 class="kfc-font text-3xl uppercase italic group-hover:text-[#E4002B] transition-colors leading-none tracking-tight">Fully Loaded</h3>
                    </div>
                </a>

                <!-- Category 4 -->
                <a href="login.php" class="group bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-[0_10px_30px_rgba(0,0,0,0.02)] hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-[16/11] bg-gray-50 overflow-hidden relative">
                        <img src="https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c1" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-8 text-center border-t border-gray-50 bg-white">
                        <h3 class="kfc-font text-3xl uppercase italic group-hover:text-[#E4002B] transition-colors leading-none tracking-tight">Favourites</h3>
                    </div>
                </a>

                <!-- Category 5 -->
                <a href="login.php" class="group bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-[0_10px_30px_rgba(0,0,0,0.02)] hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-[16/11] bg-gray-50 overflow-hidden relative">
                        <img src="https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e0" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-8 text-center border-t border-gray-50 bg-white">
                        <h3 class="kfc-font text-3xl uppercase italic group-hover:text-[#E4002B] transition-colors leading-none tracking-tight">Pasta & Rice</h3>
                    </div>
                </a>

                <!-- Categories CTA -->
                <a href="login.php" class="group bg-zinc-900 border border-zinc-900 rounded-[2.5rem] overflow-hidden shadow-2xl hover:bg-[#E4002B] hover:border-[#E4002B] transition-all duration-500 flex flex-col items-center justify-center p-8 text-white relative">
                    <div class="absolute inset-0 opacity-10 pointer-events-none overflow-hidden">
                        <img src="https://upload.wikimedia.org/wikipedia/sco/d/d3/Colonel_Sanders_KFC_Logo.svg" class="w-full h-full object-cover scale-150 rotate-12">
                    </div>
                    <div class="mb-6 relative">
                        <img src="https://upload.wikimedia.org/wikipedia/sco/d/d3/Colonel_Sanders_KFC_Logo.svg" class="h-20 brightness-0 invert group-hover:scale-110 transition-transform duration-500">
                    </div>
                    <h3 class="kfc-font text-4xl uppercase italic leading-[0.8] text-center relative z-10">Browse<br><span class="text-[#E4002B] group-hover:text-white transition-colors">Categories</span></h3>
                    <div class="mt-6 w-10 h-1.5 bg-[#E4002B] group-hover:bg-white transition-colors"></div>
                </a>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>

</body>
</html>
