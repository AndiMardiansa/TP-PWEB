// TrekKit — util JS ringan, dipakai di beberapa halaman publik.
document.addEventListener('DOMContentLoaded', function () {
    // Konfirmasi sebelum submit form yang bersifat merusak (hapus data), sebagai fallback
    // jika onsubmit inline tidak sempat terpasang.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    // Hamburger menu navbar (mobile)
    var navToggle = document.getElementById('navToggle');
    var navCollapse = document.getElementById('navCollapse');
    if (navToggle && navCollapse) {
        navToggle.addEventListener('click', function () {
            var terbuka = navCollapse.classList.toggle('terbuka');
            navToggle.classList.toggle('aktif', terbuka);
            navToggle.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
        });
        // Tutup menu otomatis saat salah satu link diklik
        navCollapse.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                navCollapse.classList.remove('terbuka');
                navToggle.classList.remove('aktif');
                navToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }
});

// Lightbox sederhana untuk preview bukti pembayaran (dipakai di halaman
// admin/kelola-pesanan.php dan status-pesanan.php). Butuh markup:
// <div class="lightbox-overlay" id="lightboxBukti" onclick="tutupBukti()">
//   <div class="lightbox-content" onclick="event.stopPropagation()">...<img id="lightboxBuktiImg">...</div>
// </div>
function bukaBukti(src, judul) {
    var gambar = document.getElementById('lightboxBuktiImg');
    var overlay = document.getElementById('lightboxBukti');
    var judulEl = document.getElementById('lightboxBuktiJudul');
    if (!gambar || !overlay) return;
    gambar.src = src;
    if (judulEl) judulEl.textContent = judul ? 'Bukti Pembayaran — ' + judul : 'Bukti Pembayaran';
    overlay.classList.add('aktif');
}
function tutupBukti() {
    var overlay = document.getElementById('lightboxBukti');
    if (overlay) overlay.classList.remove('aktif');
}
