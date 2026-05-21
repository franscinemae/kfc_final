<!-- SHARED FOOTER COMPONENT -->
<?php if (isset($FOOTER_COMPACT) && $FOOTER_COMPACT): ?>
<footer class="mt-auto py-8 border-t border-gray-100 bg-gray-50/40 text-gray-400">
    <div class="max-w-full mx-auto px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-[9px] font-black uppercase tracking-widest">
        <p class="text-gray-400/70">System Version 1.16.131 • © 2026 KFC PH Operations</p>
        <div class="flex items-center gap-5">
            <?php if (isset($db_active) && !$db_active): ?>
                <span class="text-[8px] font-black uppercase text-red-500 bg-red-500/10 px-2 py-0.5 rounded border border-red-500/20">Offline</span>
            <?php endif; ?>
            <span class="text-right text-[#E4002B] kfc-font italic text-xs leading-none">Finger Lickin' Good Storefront</span>
        </div>
    </div>
</footer>
<?php else: ?>
<footer class="bg-zinc-900 text-white pt-12 pb-6 mt-auto">
    <div class="max-w-7xl mx-auto px-4 md:px-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 border-b border-white/10 pb-12">
            <!-- Branding column -->
            <div>
                <?php if (isset($GLOBALS['PAGE_ASSETS']['logo'])): ?>
                    <img src="<?php echo $GLOBALS['PAGE_ASSETS']['logo']; ?>" alt="KFC Logo" class="h-10 brightness-0 invert opacity-80 mb-6 rounded-full">
                <?php else: ?>
                    <img src="pics/logo.png" alt="KFC Logo" class="h-10 brightness-0 invert opacity-80 mb-6 rounded-full">
                <?php endif; ?>
            </div>

            <!-- KFC Links -->
            <div>
                <h4 class="kfc-font text-lg uppercase italic mb-4 leading-none text-white/90">KFC</h4>
                <ul class="space-y-2.5 text-[10px] font-bold text-white/40 uppercase tracking-widest">
                    <li><a href="index.php" class="hover:text-white transition-colors">Our Menu</a></li>
                    <li><a href="#" class="hover:text-white transition-colors">Who We Are</a></li>
                    <li><a href="#" class="hover:text-white transition-colors">Careers</a></li>
                    <li><a href="#" class="hover:text-white transition-colors">Franchising</a></li>
                </ul>
            </div>

            <!-- Contact KFC -->
            <div>
                <h4 class="kfc-font text-lg uppercase italic mb-4 leading-none text-white/90">Contact</h4>
                <ul class="space-y-2.5 text-[10px] font-bold text-white/40 uppercase tracking-widest">
                    <li><a href="#" class="hover:text-white transition-colors">Contact Us</a></li>
                    <li><a href="#" class="hover:text-white transition-colors">Find a KFC</a></li>
                </ul>
            </div>

            <!-- Policies & Apps -->
            <div>
                <h4 class="kfc-font text-lg uppercase italic mb-4 leading-none text-white/90">Legal</h4>
                <ul class="space-y-2.5 text-[10px] font-bold text-white/40 uppercase tracking-widest mb-6">
                    <li><a href="#" class="hover:text-white transition-colors">Terms and Conditions</a></li>
                    <li><a href="#" class="hover:text-white transition-colors">Privacy Policy</a></li>
                </ul>

                <!-- App Downloads -->
                <div class="flex items-center gap-3">
                    <a href="#" class="block hover:scale-105 transition-transform">
                        <img src="https://developer.apple.com/assets/elements/badges/download-on-the-app-store.svg" class="h-7 border border-white/20 rounded">
                    </a>
                    <a href="#" class="block hover:scale-105 transition-transform">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/7/78/Google_Play_Store_badge_EN.svg" class="h-7">
                    </a>
                </div>
            </div>
        </div>

        <!-- Bottom Footer Area -->
        <div class="pt-6 flex flex-col md:flex-row items-center justify-between gap-4">
            <p class="text-[9px] uppercase font-black tracking-[0.2em] text-white/20">Version 1.16.131 • © 2026 KFC PH</p>
            
            <!-- Social Icons -->
            <div class="flex items-center gap-5">
                <?php if (isset($db_active) && !$db_active): ?>
                    <span class="text-[8px] font-black uppercase text-red-500 bg-red-500/10 px-2 py-0.5 rounded border border-red-500/20">Offline</span>
                <?php endif; ?>
                <a href="#" class="text-white/20 hover:text-[#E4002B] transition-colors"><svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg></a>
                <a href="#" class="text-white/20 hover:text-[#E4002B] transition-colors"><svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-4.369h3.047V8.118c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 4.369h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg></a>
                <a href="#" class="text-white/20 hover:text-[#E4002B] transition-colors"><svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.84 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/></svg></a>
            </div>
        </div>
    </div>
</footer>
<?php endif; ?>
