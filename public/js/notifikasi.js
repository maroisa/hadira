/**
 * Lonceng notifikasi karyawan: saat dibuka, beri tahu server bahwa notifikasi sudah dilihat,
 * lalu hilangkan titik "baru". Tanpa JavaScript, titik hilang setelah membuka halaman Riwayat.
 */
(() => {
  const lonceng = document.querySelector('[data-tandai-dibaca]');
  if (!lonceng) {
    return;
  }
  const wadah = lonceng.closest('details');
  wadah.addEventListener('toggle', () => {
    if (!wadah.open || lonceng.classList.contains('kosong')) {
      return;
    }
    lonceng.classList.add('kosong');
    fetch(lonceng.dataset.tandaiDibaca, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': lonceng.dataset.token, 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
  });
})();
