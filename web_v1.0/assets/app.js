/* ==========================================================================
   APP JS — SCRIPT INTERAKSI UI, VALIDASI FORM & PEMUTAR YOUTUBE
   ========================================================================== */
document.addEventListener('DOMContentLoaded', () => {
  /* ------------------------------------------------------------------------
     [BLOK 1] VALIDASI SISI KLIEN FORM REGISTRASI
     Memastikan password dan konfirmasi password identik sebelum submit.
     ------------------------------------------------------------------------ */
  // 1. Validasi Sisi Klien untuk Form Registrasi
  const registerForm = document.querySelector('form[action="register.php"]');
  if (registerForm) {
    registerForm.addEventListener('submit', (e) => {
      const pass = document.getElementById('register-password')?.value || '';
      const confirm = document.getElementById('register-confirm')?.value || '';
      if (pass !== confirm) {
        e.preventDefault();
        alert('Konfirmasi kata sandi tidak cocok! Silakan periksa kembali.');
      }
    });
  }

  /* ------------------------------------------------------------------------
     [BLOK 2] PENGHITUNG KARAKTER ULASAN KOMUNITAS
     Menampilkan jumlah karakter secara real-time di bawah textarea ulasan.
     ------------------------------------------------------------------------ */
  // 2. Validasi & Penghitung Karakter Ulasan Komunitas (DOM Manipulation)
  const reviewTextarea = document.getElementById('user-review-content');
  if (reviewTextarea) {
    const counter = document.createElement('small');
    counter.className = 'muted';
    counter.style.display = 'block';
    counter.style.textAlign = 'right';
    counter.style.marginBottom = '8px';
    counter.textContent = '0 / 1200 karakter';
    reviewTextarea.insertAdjacentElement('afterend', counter);

    reviewTextarea.addEventListener('input', () => {
      const len = reviewTextarea.value.length;
      counter.textContent = `${len} / 1200 karakter`;
      counter.style.color = len > 0 && len < 10 ? 'var(--gold)' : 'var(--muted)';
    });
  }

  /* ------------------------------------------------------------------------
     [BLOK 3] NAVIGASI TAB AKTIF DI HALAMAN DETAIL LAGU
     ------------------------------------------------------------------------ */
  // 3. Navigasi Tab Aktif di Halaman Detail Lagu (DOM Class Toggling)
  const detailTabs = document.querySelectorAll('.detail-tabs a');
  if (detailTabs.length > 0) {
    detailTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        detailTabs.forEach((t) => t.classList.remove('selected'));
        tab.classList.add('selected');
      });
    });
  }

  /* ------------------------------------------------------------------------
     [BLOK 4] AUTO-HIDE NOTIFIKASI SUKSES SETELAH 4 DETIK
     ------------------------------------------------------------------------ */
  // 4. Menghilangkan Notifikasi Sukses Otomatis Setelah 4 Detik
  const alerts = document.querySelectorAll('.info-card[style*="border-color"]');
  alerts.forEach((alertBox) => {
    setTimeout(() => {
      alertBox.style.transition = 'opacity 0.5s ease';
      alertBox.style.opacity = '0';
      setTimeout(() => alertBox.remove(), 500);
    }, 4000);
  });
});

  /* ------------------------------------------------------------------------
     [BLOK 5] TOGGLE DROPDOWN MENU AKUN PENGGUNA
     ------------------------------------------------------------------------ */
// 5. Toggle Dropdown Menu Akun saat Logo Avatar Diklik
  const accountBtn = document.getElementById('account-menu-btn');
  const accountDropdown = document.getElementById('account-dropdown');
  if (accountBtn && accountDropdown) {
    accountBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      accountDropdown.classList.toggle('open');
    });
    document.addEventListener('click', () => {
      accountDropdown.classList.remove('open');
    });
  }

  /* ------------------------------------------------------------------------
     [BLOK 6] PEMUTAR VIDEO YOUTUBE INLINE (EMBED IFRAME)
     ------------------------------------------------------------------------ */
  // 6. Putar Video YouTube Langsung di Halaman Detail (Inline Embed)
  document.querySelectorAll('.play-yt-inline').forEach((btn) => {
    btn.addEventListener('click', () => {
      const box = btn.closest('.video-embed-box');
      const ytId = box?.dataset.ytId;
      if (!ytId) return;

      box.innerHTML = `
        <div style="position:relative; padding-bottom:56.25%; height:0; overflow:hidden;">
          <iframe
            src="https://www.youtube.com/embed/${ytId}?autoplay=1&rel=0"
            title="YouTube gameplay preview"
            style="position:absolute; top:0; left:0; width:100%; height:100%; border:0;"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen>
          </iframe>
        </div>
      `;
    });

/* ------------------------------------------------------------------------
     [BLOK 7] AUTO-FORMAT DURASI LAGU (TEPAT 4 KARAKTER: m:ss)
     ------------------------------------------------------------------------ */
  const durationInput = document.getElementById('song-duration');
  if (durationInput) {
    durationInput.addEventListener('input', () => {
      const digits = durationInput.value.replace(/\D/g, '').slice(0, 3);
      if (digits.length > 1) {
        durationInput.value = digits[0] + ':' + digits.slice(1);
      } else {
        durationInput.value = digits;
      }
    });
  }
});