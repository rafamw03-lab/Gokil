<!-- Footer dashboard dan tahun berjalan. -->
    <footer
        class="border-t border-slate-200 bg-white px-4 py-5 text-center text-sm text-slate-500 lg:ml-64 sm:px-6"
    >
        &copy; <?= date('Y'); ?> Datacoding. Hak cipta dilindungi.
    </footer>
</div>

<script>
    // Mengambil elemen sidebar, tombol menu, dan lapisan latar untuk layar kecil.
    const sidebar = document.getElementById('dashboardSidebar');
    const menuToggle = document.getElementById('menuToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    // Membuka atau menutup sidebar serta menyelaraskan atribut aksesibilitas.
    function setMenuOpen(isOpen) {
        sidebar.classList.toggle('-translate-x-full', !isOpen);
        sidebarOverlay.classList.toggle('hidden', !isOpen);
        menuToggle.setAttribute('aria-expanded', String(isOpen));
    }

    // Menghubungkan tombol dan tautan agar menu seluler dapat ditutup kembali.
    menuToggle.addEventListener('click', () => {
        setMenuOpen(menuToggle.getAttribute('aria-expanded') !== 'true');
    });

    sidebarOverlay.addEventListener('click', () => setMenuOpen(false));
    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setMenuOpen(false));
    });
</script>
</body>
</html>
