import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/* ══════════════════════════════════════════════════════════════════════════
   FASE 14 — TRANSISI TEMA GLOBAL (Light ⇄ Dark)

   Dipakai oleh layouts/admin.blade.php dan layouts/app.blade.php.

   • ekApplyTheme(isDark, animate)  → ganti tema + animasi 400 ms
   • ekCommitTheme(isDark)          → ganti tema tanpa animasi (dipakai boot)
   • ekIsDarkTheme()                → status tema saat ini

   Implementasi animasi:
   1. Bila browser mendukung View Transitions API → cross-fade + scale
      (paling halus, seperti Material You).
   2. Bila tidak → pasang kelas `theme-transition` selama ±450 ms; CSS di
      `resources/css/app.css` yang menganimasikan seluruh warna halaman.
   3. `prefers-reduced-motion: reduce` → langsung ganti tanpa animasi.
   ══════════════════════════════════════════════════════════════════════════ */

const THEME_TRANSITION_MS = 450;

function ekStoredFlag() {
    try {
        const modern = localStorage.getItem('eKantinTheme');
        if (modern) return modern === 'night';

        const legacy = localStorage.getItem('theme');
        if (legacy) return legacy === 'dark';
    } catch (e) {
        /* storage bisa diblokir (mode privat) */
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

function ekCommitTheme(isDark) {
    const root = document.documentElement;

    root.classList.toggle('dark', isDark);
    if (document.body) document.body.classList.toggle('dark', isDark);

    // Native control (scrollbar/inputs) ikut menyesuaikan tanpa "flash".
    root.style.colorScheme = isDark ? 'dark' : 'light';

    const toggle = document.getElementById('theme-toggle');
    if (toggle) toggle.checked = isDark;

    try {
        localStorage.setItem('eKantinTheme', isDark ? 'night' : 'day');
        // Kompatibilitas dengan layout lama yang membaca `localStorage.theme`.
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    } catch (e) {
        /* abaikan bila storage penuh/diblokir */
    }
}

function ekApplyTheme(isDark, animate = true) {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!animate || reduceMotion) {
        ekCommitTheme(isDark);
        return;
    }

    // Jalur terbaik: View Transitions (Chrome 111+, Edge, Android).
    if (typeof document.startViewTransition === 'function') {
        document.startViewTransition(() => ekCommitTheme(isDark));
        return;
    }

    // Fallback: transisi CSS 400 ms pada seluruh elemen.
    const root = document.documentElement;
    root.classList.add('theme-transition');
    ekCommitTheme(isDark);
    window.setTimeout(() => root.classList.remove('theme-transition'), THEME_TRANSITION_MS);
}

function ekIsDarkTheme() {
    return document.documentElement.classList.contains('dark');
}

window.ekApplyTheme = ekApplyTheme;
window.ekCommitTheme = ekCommitTheme;
window.ekIsDarkTheme = ekIsDarkTheme;
window.ekStoredFlag = ekStoredFlag;
