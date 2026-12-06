(() => {
  let deferredPrompt = null;
  const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
  const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

  function showInstallGuide(message) {
    let dialog = document.getElementById('pwa-install-dialog');
    if (!dialog) {
      dialog = document.createElement('div');
      dialog.id = 'pwa-install-dialog';
      dialog.className = 'pwa-install-dialog';
      dialog.setAttribute('role', 'dialog');
      dialog.setAttribute('aria-modal', 'true');
      dialog.setAttribute('aria-labelledby', 'pwa-install-title');
      dialog.innerHTML = `
        <div class="pwa-install-card">
          <button class="pwa-install-close" type="button" aria-label="Close installation instructions">×</button>
          <img src="assets/icons/icon-192.png" alt="SmartEdge Tech Academy">
          <h2 id="pwa-install-title">Install SmartEdge</h2>
          <div class="pwa-install-copy"></div>
          <div class="btn-row"><button class="btn btn-primary pwa-install-done" type="button">Done</button></div>
        </div>`;
      document.body.appendChild(dialog);
      const close = () => { dialog.classList.remove('open'); document.body.classList.remove('modal-open'); };
      dialog.querySelector('.pwa-install-close').addEventListener('click', close);
      dialog.querySelector('.pwa-install-done').addEventListener('click', close);
      dialog.addEventListener('click', event => { if (event.target === dialog) close(); });
      document.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
    }
    dialog.querySelector('.pwa-install-copy').innerHTML = message;
    dialog.classList.add('open');
    document.body.classList.add('modal-open');
  }

  async function installApp() {
    if (isStandalone) {
      showInstallGuide('<p>SmartEdge is already installed on this device.</p>');
      return;
    }
    if (deferredPrompt) {
      deferredPrompt.prompt();
      await deferredPrompt.userChoice;
      deferredPrompt = null;
      updateButtons();
      return;
    }
    if (isIos) {
      showInstallGuide('<p><strong>On iPhone or iPad:</strong></p><ol><li>Open this site in Safari.</li><li>Tap the <strong>Share</strong> button.</li><li>Select <strong>Add to Home Screen</strong>.</li><li>Tap <strong>Add</strong>.</li></ol>');
      return;
    }
    showInstallGuide('<p>Open this site through HTTPS in Chrome, Edge or another supported browser. Use the browser menu and choose <strong>Install SmartEdge</strong> or <strong>Add to Home Screen</strong>.</p>');
  }

  function updateButtons() {
    document.querySelectorAll('[data-install-app]').forEach(button => {
      if (button.hidden) button.hidden = false;
      const label = isStandalone ? 'App installed' : 'Install SmartEdge';
      if (button.textContent !== label) button.textContent = label;
      if (button.disabled !== isStandalone) button.disabled = isStandalone;
      if (!button.dataset.pwaBound) {
        button.dataset.pwaBound = 'true';
        button.addEventListener('click', installApp);
      }
    });
  }

  window.addEventListener('beforeinstallprompt', event => {
    event.preventDefault();
    deferredPrompt = event;
    updateButtons();
  });

  window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    updateButtons();
  });

  if ('serviceWorker' in navigator && location.protocol !== 'file:') {
    window.addEventListener('load', () => navigator.serviceWorker.register('./service-worker.js').catch(() => {}));
  }

  const observer = new MutationObserver(updateButtons);
  observer.observe(document.documentElement, {childList: true, subtree: true});
  document.addEventListener('DOMContentLoaded', updateButtons);
  updateButtons();
})();
