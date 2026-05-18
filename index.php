<?php
session_start();

// Define assets locally - You can change these URLs or replace them with local paths (e.g., 'pics/logo.png')
$PAGE_ASSETS = [
    'logo' => 'https://images.unsplash.com/photo-1513639732840-c9d86f4971c4?q=80&w=200&h=200&fit=crop',
    'hero_img' => 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?q=80&w=1000',
    'colonel_icon' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=100',
    
    // Featured Items
    'item_chicken' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500',
    'item_zinger' => 'https://images.unsplash.com/photo-1521305916504-4a1121188589?q=80&w=500',
    'item_loaded' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?q=80&w=500',
    
    // Categories
    'cat_buckets' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=500',
    'cat_chicken' => 'https://images.unsplash.com/photo-1562967914-608f82629710?w=500',
    'cat_burgers' => 'https://images.unsplash.com/photo-1521305916504-4a1121188589?w=500',
    'cat_snacks' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=500',
    'cat_drinks' => 'https://images.unsplash.com/photo-1499638673689-79a0b5115d87?w=500'
];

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
    <header class="bg-white sticky top-0 z-[100] border-b border-gray-100 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 md:px-8 flex items-center justify-between h-20 md:h-24">
            <div class="flex items-center gap-12">
                <a href="index.php" class="block">
                    <img src="<?php echo $PAGE_ASSETS['logo']; ?>" class="h-10 md:h-12 hover:scale-110 transition-transform">
                </a>
                <nav class="hidden lg:flex items-center gap-10">
                    <!-- Dropdown Menu Trigger -->
                    <div class="relative group h-full flex items-center">
                        <button class="kfc-font text-2xl uppercase italic tracking-wide hover:text-[#E4002B] transition-colors flex items-center gap-1">
                            Our Menu
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <!-- Simple Dropdown -->
                        <div class="absolute top-full left-0 w-64 bg-white shadow-2xl rounded-2xl border border-gray-100 py-4 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all translate-y-2 group-hover:translate-y-0">
                            <a href="login.php" class="block px-6 py-3 hover:bg-gray-50 kfc-font text-xl uppercase italic hover:text-[#E4002B]">What's New</a>
                            <a href="login.php" class="block px-6 py-3 hover:bg-gray-50 kfc-font text-xl uppercase italic hover:text-[#E4002B]">Chicken Meals</a>
                            <a href="login.php" class="block px-6 py-3 hover:bg-gray-50 kfc-font text-xl uppercase italic hover:text-[#E4002B]">Fully Loaded Box</a>
                            <a href="login.php" class="block px-6 py-3 hover:bg-gray-50 kfc-font text-xl uppercase italic hover:text-[#E4002B]">Burgers & Sandwiches</a>
                            <a href="login.php" class="block px-6 py-3 hover:bg-gray-50 kfc-font text-xl uppercase italic hover:text-[#E4002B]">Pasta & Rice</a>
                        </div>
                    </div>

                    <div class="relative group h-full flex items-center">
                        <button class="kfc-font text-2xl uppercase italic tracking-wide hover:text-[#E4002B] transition-colors flex items-center gap-1">
                            Find a KFC
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <!-- Branches Dropdown -->
                        <div class="absolute top-full left-0 w-72 bg-white shadow-2xl rounded-2xl border border-gray-100 py-6 px-6 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all translate-y-2 group-hover:translate-y-0 text-xs font-semibold text-gray-500">
                             <p class="uppercase tracking-widest text-[#E4002B] mb-4">Our Available Branches</p>
                             <ul class="space-y-3">
                                <li class="flex items-start gap-2">
                                    <svg class="w-4 h-4 text-red-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/></svg>
                                    <div class="flex flex-col">
                                        <span class="text-zinc-900 font-black uppercase text-[9px] leading-tight mb-0.5">KFC CEBU IT PARK</span>
                                        <span class="text-[9px] text-gray-400 leading-tight">Apas, Cebu City</span>
                                    </div>
                                </li>
                                <li class="flex items-start gap-2 border-t pt-3">
                                    <svg class="w-4 h-4 text-red-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/></svg>
                                    <div class="flex flex-col">
                                        <span class="text-zinc-900 font-black uppercase text-[9px] leading-tight mb-0.5">KFC SM CITY CEBU</span>
                                        <span class="text-[9px] text-gray-400 leading-tight">North Reclamation Area</span>
                                    </div>
                                </li>
                             </ul>
                             <a href="login.php" class="block mt-6 text-center text-[#E4002B] uppercase tracking-widest text-[9px] font-black border-2 border-[#E4002B] py-2.5 rounded-xl hover:bg-[#E4002B] hover:text-white transition-all">Find Nearest Branch</a>
                        </div>
                    </div>
                </nav>
            </div>

            <div class="flex items-center gap-6">
                <!-- User / Sign In -->
                <a href="login.php" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-full bg-gray-50 flex items-center justify-center group-hover:bg-[#E4002B]/5 transition-colors border border-gray-100 shadow-inner">
                        <svg class="w-5 h-5 text-gray-400 group-hover:text-[#E4002B]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                    </div>
                    <span class="text-sm font-black text-gray-500 uppercase tracking-widest hidden md:block group-hover:text-[#E4002B]">Sign In</span>
                </a>

                <!-- Register instead of Cart -->
                <a href="register.php" class="bg-[#E4002B] text-white px-8 py-2.5 rounded-full kfc-font text-xl uppercase italic tracking-widest hover:bg-black hover:scale-105 transition-all shadow-lg shadow-red-500/20">
                    Register
                </a>
            </div>
        </div>
    </header>

    <main>
        <!-- CLEAN HERO BANNER -->
        <section class="bg-white border-b border-gray-100 overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 md:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-2 items-center min-h-[500px] md:min-h-[600px] gap-12 py-12 md:py-0">
                    <div class="order-2 lg:order-1 relative z-10">
                        <div class="w-12 h-1 bg-[#E4002B] mb-8"></div>
                        <h1 class="kfc-font text-6xl md:text-[8rem] kfc-red uppercase italic leading-[0.75] tracking-tighter mb-8">
                            ALWAYS FRESH<br>
                            <span class="text-zinc-900">PREPARED</span><br>
                            <span class="text-zinc-900">DAILY.</span>
                        </h1>
                        <p class="text-zinc-500 text-lg font-medium max-w-sm mb-12 leading-relaxed">
                            Experience the original taste of our 11 secret herbs and spices. Hand-breaded and freshly prepared inside our stores every single day.
                        </p>
                        <div class="flex flex-wrap items-center gap-6">
                            <a href="login.php" class="bg-zinc-900 text-white px-12 py-5 rounded-2xl kfc-font text-2xl uppercase italic tracking-widest hover:bg-[#E4002B] hover:scale-105 active:scale-95 transition-all shadow-2xl flex items-center gap-3">
                                Explore Our Menu
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                            </a>
                        </div>
                    </div>
                    <div class="order-1 lg:order-2 relative h-full flex items-center justify-center">
                        <div class="absolute inset-0 bg-red-500/5 rounded-full blur-3xl scale-75 animate-pulse"></div>
                        <div class="relative z-10 pr-12 pb-12">
                            <img src="<?php echo $PAGE_ASSETS['hero_img']; ?>" class="w-full max-w-xl shadow-[0_50px_100px_rgba(0,0,0,0.1)] rounded-[3rem] -rotate-[2deg] hover:rotate-0 transition-transform duration-700 aspect-[4/5] object-cover border-[12px] border-white ring-1 ring-gray-100">
                            <div class="absolute -bottom-8 -right-4 bg-white p-6 rounded-[2.5rem] shadow-2xl border border-gray-100 flex items-center gap-5">
                                <div class="w-14 h-14 bg-red-100 text-[#E4002B] rounded-full flex items-center justify-center">
                                    <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                </div>
                                <div class="pr-4">
                                    <p class="kfc-font text-2xl uppercase italic leading-none text-zinc-900">Finger Lickin'</p>
                                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mt-1">Quality Guaranteed</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FEATURED ITEMS SECTION -->
        <section id="menu-section" class="max-w-7xl mx-auto px-4 md:px-8 py-12 md:py-24 border-t border-gray-100">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-16">
                <div class="flex flex-col">
                    <h2 class="kfc-font text-5xl md:text-6xl uppercase italic tracking-tighter leading-none mb-2">Our Signature Recipes</h2>
                    <div class="h-1.5 bg-[#E4002B] w-32"></div>
                </div>
                <p class="text-zinc-500 font-medium max-w-xs">Hand-breaded, freshly prepared, and always finger lickin' good.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-10">
                <!-- Featured Item 1 -->
                <div class="group bg-white rounded-[2.5rem] p-4 border border-gray-100 shadow-sm hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-square bg-gray-50 rounded-[2rem] overflow-hidden mb-6 relative">
                        <img src="<?php echo $PAGE_ASSETS['item_chicken']; ?>" class="w-full h-full object-contain group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute top-4 right-4 bg-white/90 backdrop-blur px-4 py-1.5 rounded-full kfc-font text-lg text-[#E4002B] shadow-sm">
                            ₱115.00
                        </div>
                    </div>
                    <div class="px-4 pb-4">
                        <h4 class="kfc-font text-3xl uppercase italic mb-2 group-hover:text-[#E4002B] transition-colors">1-pc Chicken Meal</h4>
                        <p class="text-gray-500 text-sm mb-6 line-clamp-2">Original Recipe or Hot & Crispy with rice and our signature gravy.</p>
                        <a href="login.php" class="block w-full text-center bg-zinc-900 text-white py-4 rounded-2xl kfc-font text-xl uppercase italic tracking-widest hover:bg-[#E4002B] transition-colors">
                            Add to Order
                        </a>
                    </div>
                </div>

                <!-- Featured Item 2 -->
                <div class="group bg-white rounded-[2.5rem] p-4 border border-gray-100 shadow-sm hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-square bg-gray-50 rounded-[2rem] overflow-hidden mb-6 relative">
                        <img src="<?php echo $PAGE_ASSETS['item_zinger']; ?>" class="w-full h-full object-contain group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute top-4 right-4 bg-white/90 backdrop-blur px-4 py-1.5 rounded-full kfc-font text-lg text-[#E4002B] shadow-sm">
                            ₱135.00
                        </div>
                    </div>
                    <div class="px-4 pb-4">
                        <h4 class="kfc-font text-3xl uppercase italic mb-2 group-hover:text-[#E4002B] transition-colors">Zinger Burger</h4>
                        <p class="text-gray-500 text-sm mb-6 line-clamp-2">Spicy signature chicken burger with lettuce and mayo.</p>
                        <a href="login.php" class="block w-full text-center bg-zinc-900 text-white py-4 rounded-2xl kfc-font text-xl uppercase italic tracking-widest hover:bg-[#E4002B] transition-colors">
                            Add to Order
                        </a>
                    </div>
                </div>

                <!-- Featured Item 3 -->
                <div class="group bg-white rounded-[2.5rem] p-4 border border-gray-100 shadow-sm hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-square bg-gray-50 rounded-[2rem] overflow-hidden mb-6 relative">
                        <img src="<?php echo $PAGE_ASSETS['item_loaded']; ?>" class="w-full h-full object-contain group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute top-4 right-4 bg-white/90 backdrop-blur px-4 py-1.5 rounded-full kfc-font text-lg text-[#E4002B] shadow-sm">
                            ₱199.00
                        </div>
                    </div>
                    <div class="px-4 pb-4">
                        <h4 class="kfc-font text-3xl uppercase italic mb-2 group-hover:text-[#E4002B] transition-colors">Fully Loaded Meal</h4>
                        <p class="text-gray-500 text-sm mb-6 line-clamp-2">1-pc chicken with spaghetti, rice, gravy and coke.</p>
                        <a href="login.php" class="block w-full text-center bg-zinc-900 text-white py-4 rounded-2xl kfc-font text-xl uppercase italic tracking-widest hover:bg-[#E4002B] transition-colors">
                            Add to Order
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="mt-20 text-center">
                <a href="login.php" class="inline-flex items-center gap-4 text-zinc-900 hover:text-[#E4002B] transition-colors group">
                    <span class="kfc-font text-3xl uppercase italic tracking-widest">View Full Menu</span>
                    <div class="w-12 h-12 rounded-full border border-gray-200 flex items-center justify-center group-hover:border-[#E4002B] group-hover:bg-[#E4002B]/5 transition-all">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                    </div>
                </a>
            </div>
        </section>

        <!-- EXPLORE BY CATEGORY -->
        <section class="max-w-7xl mx-auto px-4 md:px-8 py-12 md:py-24 border-t border-gray-100 bg-gray-50/50">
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
                        <img src="<?php echo $PAGE_ASSETS['cat_buckets']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-8 text-center border-t border-gray-50 bg-white">
                        <h3 class="kfc-font text-3xl uppercase italic group-hover:text-[#E4002B] transition-colors leading-none tracking-tight">Buckets</h3>
                    </div>
                </a>

                <!-- Category 2 -->
                <a href="login.php" class="group bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-[0_10px_30px_rgba(0,0,0,0.02)] hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-[16/11] bg-gray-50 overflow-hidden relative">
                        <img src="<?php echo $PAGE_ASSETS['cat_chicken']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-8 text-center border-t border-gray-50 bg-white">
                        <h3 class="kfc-font text-3xl uppercase italic group-hover:text-[#E4002B] transition-colors leading-none tracking-tight">Chicken</h3>
                    </div>
                </a>

                <!-- Category 3 -->
                <a href="login.php" class="group bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-[0_10px_30px_rgba(0,0,0,0.02)] hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-[16/11] bg-gray-50 overflow-hidden relative">
                        <img src="<?php echo $PAGE_ASSETS['cat_burgers']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-8 text-center border-t border-gray-50 bg-white">
                        <h3 class="kfc-font text-3xl uppercase italic group-hover:text-[#E4002B] transition-colors leading-none tracking-tight">Burgers</h3>
                    </div>
                </a>

                <!-- Category 4 -->
                <a href="login.php" class="group bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-[0_10px_30px_rgba(0,0,0,0.02)] hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-[16/11] bg-gray-50 overflow-hidden relative">
                        <img src="<?php echo $PAGE_ASSETS['cat_snacks']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-8 text-center border-t border-gray-50 bg-white">
                        <h3 class="kfc-font text-3xl uppercase italic group-hover:text-[#E4002B] transition-colors leading-none tracking-tight">Snacks</h3>
                    </div>
                </a>

                <!-- Category 5 -->
                <a href="login.php" class="group bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-[0_10px_30px_rgba(0,0,0,0.02)] hover:shadow-2xl transition-all duration-500">
                    <div class="aspect-[16/11] bg-gray-50 overflow-hidden relative">
                        <img src="<?php echo $PAGE_ASSETS['cat_drinks']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <div class="absolute inset-0 bg-black/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                    <div class="p-8 text-center border-t border-gray-50 bg-white">
                        <h3 class="kfc-font text-3xl uppercase italic group-hover:text-[#E4002B] transition-colors leading-none tracking-tight">Beverages</h3>
                    </div>
                </a>

                <!-- Categories CTA -->
                <a href="login.php" class="group bg-zinc-900 border border-zinc-900 rounded-[2.5rem] overflow-hidden shadow-2xl hover:bg-[#E4002B] hover:border-[#E4002B] transition-all duration-500 flex flex-col items-center justify-center p-8 text-white relative">
                    <div class="absolute inset-0 opacity-10 pointer-events-none overflow-hidden">
                        <img src="<?php echo $PAGE_ASSETS['colonel_icon']; ?>" class="w-full h-full object-cover scale-150 rotate-12">
                    </div>
                    <div class="mb-6 relative">
                        <img src="<?php echo $PAGE_ASSETS['colonel_icon']; ?>" class="h-20 brightness-0 invert group-hover:scale-110 transition-transform duration-500">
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
