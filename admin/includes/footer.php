<?php
/**
 * Admin Landing Page
 * Theme: Glassmorphism Dashboard
 */

// Footer is in includes/footer.php
?>
            </div>
        </main>
    </div>

    <!-- Mobile Sidebar Overlay -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 hidden lg:hidden transition-opacity duration-300" onclick="toggleSidebar()"></div>

    <!-- Mobile Sidebar Drawer -->
    <aside id="mobileSidebar" class="fixed inset-y-0 left-0 w-72 glass-sidebar z-50 transform -translate-x-full transition-transform duration-300 lg:hidden flex flex-col h-full bg-white/90">
        <!-- Brand -->
        <div class="h-20 flex items-center justify-between px-8 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-bps-blue flex items-center justify-center text-white shadow-md">
                    <i class="fa-solid fa-chart-simple"></i>
                </div>
                <h1 class="text-xl font-bold text-bps-blue">PELITA</h1>
            </div>
            <button onclick="toggleSidebar()" class="text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <!-- Copied Navigation Logic via JS or duplicated structure -->
        <nav class="flex-1 overflow-y-auto p-4 space-y-2">
            <p class="px-4 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Front-Office</p>
            <a href="<?= base_url('admin/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-chart-pie w-5"></i> Dashboard
            </a>
            <?php if (has_module_access('pst')): ?>
<a href="<?= base_url('admin/buku-tamu/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-book-open w-5"></i> Buku Tamu
            </a>
<?php endif; ?>
            <?php if (has_module_access('pst')): ?>
<a href="<?= base_url('admin/antrian/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-ticket w-5"></i> Antrian
            </a>
<?php endif; ?>
            <?php if (has_module_access('pst')): ?>
<a href="<?= base_url('admin/kepuasan/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-star w-5"></i> Kepuasan (SKM)
            </a>
<?php endif; ?>

            <div class="my-3 border-t border-gray-100"></div>
            <p class="px-4 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Operasional Tim</p>
            <?php if (has_module_access('pst')): ?>
<a href="<?= base_url('admin/piket/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-calendar-check w-5"></i> Jadwal Piket
            </a>
<?php endif; ?>
            <?php if (has_module_access('pst')): ?>
<a href="<?= base_url('admin/permohonan/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-inbox w-5"></i> Log Permohonan
            </a>
<?php endif; ?>
            <?php if (has_module_access('pst')): ?>
<a href="<?= base_url('admin/konsultasi/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-comments w-5"></i> Catatan Konsultasi
            </a>
<?php endif; ?>
            <?php if (has_module_access('pst')): ?>
<a href="<?= base_url('admin/surat/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-envelope-open-text w-5"></i> Surat OPD
            </a>
<?php endif; ?>
            <?php if (has_module_access('humas')): ?>
<a href="<?= base_url('admin/humas/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-bullhorn w-5"></i> Humas (Log &amp; FAQ)
            </a>
<?php endif; ?>
            <?php if (has_module_access('humas')): ?>
<a href="<?= base_url('admin/humas/kalender.php') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-calendar-days w-5"></i> Kalender Konten
            </a>
<?php endif; ?>

            <div class="my-3 border-t border-gray-100"></div>
            <p class="px-4 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Kepatuhan &amp; Evaluasi</p>
            <?php if (has_module_access('ppid')): ?>
<a href="<?= base_url('admin/ppid/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-scale-balanced w-5"></i> PPID (UU KIP)
            </a>
<?php endif; ?>
            <?php if (has_module_access('ppid')): ?>
<a href="<?= base_url('admin/ppid/checklist.php') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-list-check w-5"></i> Checklist Halo KIP
            </a>
<?php endif; ?>
            <?php if (has_module_access('pekppp')): ?>
<a href="<?= base_url('admin/pekppp/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-clipboard-check w-5"></i> PEKPPP (58 Item)
            </a>
<?php endif; ?>
            <?php if (has_module_access('potik')): ?>
<a href="<?= base_url('admin/potik/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-building-columns w-5"></i> POTIK (2 Lokus)
            </a>
<?php endif; ?>

            <div class="my-3 border-t border-gray-100"></div>
            <p class="px-4 text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Kinerja &amp; Sistem</p>
            <?php if (has_module_access('mph')): ?>
<a href="<?= base_url('admin/mph/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-chart-line w-5"></i> Rekap MPH &amp; SLA
            </a>
<?php endif; ?>
            <?php if (has_module_access('sync')): ?>
<a href="<?= base_url('admin/sync/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-rotate w-5"></i> Sinkronisasi
            </a>
<?php endif; ?>
            <?php if (has_module_access('users')): ?>
            <a href="<?= base_url('admin/users/') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-users-gear w-5"></i> Manajemen User
            </a>
            <?php endif; ?>

            <div class="my-3 border-t border-gray-100"></div>
            <a href="https://halopst.web.bps.go.id/?mfd=3500" target="_blank" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-headset w-5"></i> Halo PST <i class="fa-solid fa-up-right-from-square text-[10px] ml-auto opacity-50"></i>
            </a>
            <a href="https://skd.bps.go.id/skd/p/3509" target="_blank" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-slate-600 hover:bg-bps-blue/10 hover:text-bps-blue transition-all">
                <i class="fa-solid fa-clipboard-question w-5"></i> Survei Kebutuhan Data <i class="fa-solid fa-up-right-from-square text-[10px] ml-auto opacity-50"></i>
            </a>
            <a href="<?= base_url('admin/logout.php') ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-red-500 hover:bg-red-50 transition-all mt-2">
                <i class="fa-solid fa-right-from-bracket w-5"></i> Keluar
            </a>
        </nav>
    </aside>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('mobileSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            if (sidebar.classList.contains('-translate-x-full')) {
                // Open
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                setTimeout(() => overlay.classList.remove('opacity-0'), 10);
            } else {
                // Close
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('opacity-0');
                setTimeout(() => overlay.classList.add('hidden'), 300);
            }
        }
    </script>
    <?php if (!empty($pelitaReadOnly)): ?>
    <script>
        // Viewer (read-only): nonaktifkan seluruh kontrol pada form POST di modul ini.
        document.querySelectorAll('form[method="POST" i], form[method="post"]').forEach(function (form) {
            form.querySelectorAll('input, select, textarea, button').forEach(function (el) {
                if (el.type !== 'hidden') { el.disabled = true; }
            });
            form.addEventListener('submit', function (ev) { ev.preventDefault(); });
        });
    </script>
    <?php endif; ?>
</body>
</html>
