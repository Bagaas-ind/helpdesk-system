/* HelpDesk Lite progressive enhancement. No inline scripts required by CSP. */
document.addEventListener('DOMContentLoaded', function () {
  const root = document.documentElement;
  const storageKey = 'helpdesk-theme';
  let savedTheme = null;
  try { savedTheme = localStorage.getItem(storageKey) || localStorage.getItem('theme'); } catch (error) { /* storage may be unavailable */ }
  const preferredTheme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  const applyTheme = function (theme) {
    root.setAttribute('data-bs-theme', theme);
    document.querySelectorAll('[data-theme-icon]').forEach(function (icon) {
      icon.classList.toggle('bi-sun', theme === 'dark');
      icon.classList.toggle('bi-moon-stars', theme !== 'dark');
    });
    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
      button.setAttribute('aria-label', theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme');
      button.setAttribute('title', theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme');
    });
  };
  applyTheme(savedTheme || preferredTheme);
  document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem(storageKey, next); localStorage.setItem('theme', next); } catch (error) { /* keep the current page theme */ }
      applyTheme(next);
    });
  });


  // Progressive reveal for public landing-page sections.
  const revealItems = document.querySelectorAll('[data-reveal]');
  if (revealItems.length) {
    if (!('IntersectionObserver' in window)) {
      revealItems.forEach(function (item) { item.classList.add('is-visible'); });
    } else {
      const revealObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            revealObserver.unobserve(entry.target);
          }
        });
      }, { threshold: 0.12 });
      revealItems.forEach(function (item) { revealObserver.observe(item); });
    }
  }

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.getAttribute('data-confirm'))) event.preventDefault();
    });
  });
  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function () {
      if (form.dataset.submitted === '1' || (form.checkValidity && !form.checkValidity())) return;
      form.dataset.submitted = '1';
      form.querySelectorAll('button[type=submit]').forEach(function (button) { button.classList.add('disabled'); });
      window.setTimeout(function () {
        form.dataset.submitted = '';
        form.querySelectorAll('button[type=submit]').forEach(function (button) { button.classList.remove('disabled'); });
      }, 6000);
    });
  });
  document.querySelectorAll('input.otp-input').forEach(function (input) {
    input.addEventListener('input', function () { input.value = input.value.replace(/\D/g, '').slice(0, 6); });
  });
  document.querySelectorAll('.alert-success[data-autodismiss]').forEach(function (alert) {
    window.setTimeout(function () { alert.classList.remove('show'); alert.remove(); }, 6000);
  });
});
