/* ══════════════════════════════════════════════
   M Mart — Katalog Publik JavaScript
   Modal detail, keyboard nav, smooth UX
   ══════════════════════════════════════════════ */

// ── Modal Detail Produk ──
function openDetailModal(cardElement) {
    const data = JSON.parse(cardElement.getAttribute('data-product'));
    const modal = document.getElementById('detailModal');

    // Populate modal
    document.getElementById('modalNama').textContent = data.nama;
    document.getElementById('modalKategori').textContent = data.kategori;
    document.getElementById('modalHarga').textContent = data.harga;
    document.getElementById('modalStok').textContent = data.stok + ' pcs';
    document.getElementById('modalBarcode').textContent = data.barcode || '-';
    document.getElementById('modalDeskripsi').textContent = data.deskripsi || 'Tidak ada deskripsi.';

    // Visual area: gambar atau emoji
    const visualContainer = document.getElementById('modalVisual');
    if (data.gambar) {
        visualContainer.innerHTML = '<img src="uploads/' + data.gambar + '" alt="' + data.nama + '">';
    } else {
        visualContainer.innerHTML = '<span class="modal-emoji">' + data.emoji + '</span>';
    }

    // Status badge
    const statusBadge = document.getElementById('modalStatus');
    statusBadge.textContent = data.statusText;
    statusBadge.className = 'badge-status ' + data.statusClass;

    // Show modal
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeDetailModal() {
    const modal = document.getElementById('detailModal');
    modal.classList.remove('active');
    document.body.style.overflow = '';
}

// ── Close modal: click backdrop ──
document.getElementById('detailModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDetailModal();
    }
});

// ── Close modal: Escape key ──
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDetailModal();
    }
});

// ── Intersection Observer for scroll animation ──
document.addEventListener('DOMContentLoaded', function() {
    // Reset animation for cards entering viewport
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.product-card').forEach(function(card) {
        observer.observe(card);
    });
});
