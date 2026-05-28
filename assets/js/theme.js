/**
 * theme.js – Day/Night mode toggle
 * Persists preference in localStorage and falls back to the OS preference.
 */
(function () {
  const STORAGE_KEY = 'feedbackhub_theme';
  const btn         = document.getElementById('themeToggle');

  const saved = getStoredTheme() || getSystemTheme() || 'light';
  applyTheme(saved);

  if (btn) {
    btn.addEventListener('click', () => {
      const current = document.documentElement.getAttribute('data-theme') || 'light';
      const next    = current === 'light' ? 'dark' : 'light';
      applyTheme(next);
      saveTheme(next);
    });
  }

  function getStoredTheme() {
    try {
      return localStorage.getItem(STORAGE_KEY);
    } catch (error) {
      return null;
    }
  }

  function saveTheme(theme) {
    try {
      localStorage.setItem(STORAGE_KEY, theme);
    } catch (error) {
      // Ignore storage failures in private mode or restricted browsers.
    }
  }

  function getSystemTheme() {
    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
      ? 'dark'
      : null;
  }

  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    document.documentElement.style.colorScheme = theme;
    if (btn) btn.textContent = theme === 'dark' ? '☀️' : '🌙';
    const headerIcon = document.querySelector('.page-header .header-icon');
    if (headerIcon) {
      headerIcon.textContent = theme === 'dark' ? '🌙' : '☀️';
    }
  }
})();
