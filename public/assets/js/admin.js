'use strict';

window.lucide?.createIcons();

const dialog = document.getElementById('confirm');
let confirmedButton = null;
document.addEventListener('submit', event => {
  const button = event.submitter;
  if (!button?.dataset.confirm || button === confirmedButton) return;
  if (!dialog.showModal) {
    if (!window.confirm(button.dataset.confirm)) event.preventDefault();
    return;
  }
  event.preventDefault();
  if (dialog.open) return;
  document.getElementById('question').textContent = button.dataset.confirm;
  document.getElementById('effect').textContent = button.dataset.effect;
  const proceed = document.getElementById('proceed');
  proceed.textContent = button.textContent.trim();
  proceed.className = button.className;
  dialog.returnValue = '';
  dialog.addEventListener('close', () => {
    if (dialog.returnValue !== 'yes' || !button.form) return;
    // Native submission keeps the form action unless this button explicitly overrides it.
    confirmedButton = button;
    try {
      button.form.requestSubmit(button);
    } finally {
      confirmedButton = null;
    }
  }, {once: true});
  dialog.showModal();
});

const profile = document.querySelector('.profile');
document.addEventListener('click', event => {
  if (profile && !profile.contains(event.target)) profile.open = false;
});
document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && profile?.open) {
    profile.open = false;
    profile.querySelector('summary').focus();
  }
});
profile?.addEventListener('focusout', event => {
  if (event.relatedTarget && !profile.contains(event.relatedTarget)) profile.open = false;
});

const drawer = document.getElementById('admin-drawer');
document.querySelectorAll('.rail-toggle').forEach(toggle => {
  toggle.addEventListener('click', () => {
    if (profile) profile.open = false;
    drawer.showModal();
  });
});
drawer.addEventListener('click', event => {
  if (event.target === drawer && event.clientX > drawer.getBoundingClientRect().right) drawer.close();
});
window.addEventListener('pageshow', () => {
  if (drawer.open) drawer.close();
});

const appearance = document.getElementById('appearance');
function setAppearance(dark) {
  document.documentElement.classList.toggle('dark', dark);
  appearance.setAttribute('aria-pressed', String(dark));
}
try { setAppearance(localStorage.getItem('admin-theme') === 'dark'); } catch {}
appearance.addEventListener('click', () => {
  setAppearance(!document.documentElement.classList.contains('dark'));
  try { localStorage.setItem('admin-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light'); } catch {}
});

document.addEventListener('keydown', event => {
  if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && !dialog.open && !drawer.open) {
    event.preventDefault();
    const field = document.querySelector('.quick-search input');
    field.focus();
    field.select();
  }
});
