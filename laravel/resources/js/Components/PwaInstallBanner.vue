<script setup lang="ts">
import { ref, onMounted } from 'vue';
import Icon from './Icon.vue';

const showBanner = ref(false);
const showIosModal = ref(false);
const isInstalled = ref(false);
const isIos = ref(false);
let deferredPrompt: any = null;

const STORAGE_KEY = 'smartedge_pwa_dismissed';

onMounted(() => {
  if (typeof window === 'undefined') return;

  // Check if running in standalone mode (already installed)
  const isStandalone =
    window.matchMedia('(display-mode: standalone)').matches ||
    (navigator as any).standalone === true;

  if (isStandalone) {
    isInstalled.value = true;
    return;
  }

  // Detect iOS Safari
  const ua = window.navigator.userAgent.toLowerCase();
  isIos.value = /iphone|ipad|ipod/.test(ua) && !(window as any).MSStream;

  // Check dismissal timestamp (suppress for 7 days if user dismissed)
  const dismissedTime = localStorage.getItem(STORAGE_KEY);
  if (dismissedTime) {
    const elapsed = Date.now() - parseInt(dismissedTime, 10);
    if (elapsed < 7 * 24 * 60 * 60 * 1000) {
      return;
    }
  }

  // Android / Chrome / Edge install prompt capture
  window.addEventListener('beforeinstallprompt', (e: Event) => {
    e.preventDefault();
    deferredPrompt = e;
    showBanner.value = true;
  });

  // App installed event
  window.addEventListener('appinstalled', () => {
    isInstalled.value = true;
    showBanner.value = false;
    deferredPrompt = null;
  });

  // Allow manual trigger from anywhere via custom event
  window.addEventListener('open-pwa-install', () => {
    triggerInstall();
  });

  // For iOS, if not dismissed and visited before, show after brief delay
  if (isIos.value && !dismissedTime) {
    setTimeout(() => {
      showBanner.value = true;
    }, 4000);
  }
});

async function triggerInstall() {
  if (deferredPrompt) {
    deferredPrompt.prompt();
    const choiceResult = await deferredPrompt.userChoice;
    if (choiceResult.outcome === 'accepted') {
      showBanner.value = false;
    }
    deferredPrompt = null;
  } else if (isIos.value) {
    showIosModal.value = true;
  } else {
    // Other browsers instruction
    alert('To install SmartEdge Tech Academy, open your browser menu (⋮) and select "Install app" or "Add to Home Screen".');
  }
}

function dismissBanner() {
  showBanner.value = false;
  localStorage.setItem(STORAGE_KEY, Date.now().toString());
}

function closeIosModal() {
  showIosModal.value = false;
}
</script>

<template>
  <div v-if="!isInstalled">
    <!-- Floating Quick Install Pill / Bar -->
    <transition name="slide-up">
      <aside
        v-if="showBanner"
        class="pwa-banner"
        role="region"
        aria-label="Install SmartEdge Tech Academy App"
      >
        <div class="pwa-banner-inner">
          <div class="pwa-logo-wrap">
            <img src="/assets/icons/icon-192.png" alt="SmartEdge Logo" class="pwa-logo">
          </div>

          <div class="pwa-copy">
            <strong class="pwa-title">Install SmartEdge App</strong>
            <span class="pwa-desc">Instant access to course syllabi, timetables, and offline learning.</span>
          </div>

          <div class="pwa-actions">
            <button
              type="button"
              class="btn-install"
              @click="triggerInstall"
            >
              <Icon name="download" size="14" />
              <span>Install</span>
            </button>
            <button
              type="button"
              class="btn-dismiss"
              aria-label="Dismiss installation banner"
              @click="dismissBanner"
            >
              <Icon name="x" size="15" />
            </button>
          </div>
        </div>
      </aside>
    </transition>

    <!-- iOS Step-by-Step Installation Modal -->
    <transition name="modal-fade">
      <div
        v-if="showIosModal"
        class="ios-modal-overlay"
        role="dialog"
        aria-modal="true"
        aria-labelledby="ios-modal-title"
        @click.self="closeIosModal"
      >
        <div class="ios-modal-card">
          <div class="ios-modal-head">
            <div class="ios-brand">
              <img src="/assets/icons/icon-192.png" alt="SmartEdge Logo" class="ios-logo">
              <div>
                <h3 id="ios-modal-title">Install on iOS (iPhone/iPad)</h3>
                <small>SmartEdge Tech Academy &middot; Web App</small>
              </div>
            </div>
            <button
              type="button"
              class="close-btn"
              aria-label="Close"
              @click="closeIosModal"
            >
              <Icon name="x" size="18" />
            </button>
          </div>

          <div class="ios-steps">
            <div class="ios-step-item">
              <div class="step-badge">1</div>
              <div>
                <strong>Tap the Safari Share button</strong>
                <p>Located at the bottom of your screen in Safari toolbar.</p>
              </div>
            </div>

            <div class="ios-step-item">
              <div class="step-badge">2</div>
              <div>
                <strong>Select "Add to Home Screen"</strong>
                <p>Scroll down the share options and tap the icon with a plus sign.</p>
              </div>
            </div>

            <div class="ios-step-item">
              <div class="step-badge">3</div>
              <div>
                <strong>Tap "Add" in top right corner</strong>
                <p>SmartEdge will appear on your home screen like a native app.</p>
              </div>
            </div>
          </div>

          <button type="button" class="btn-got-it" @click="closeIosModal">
            Got It
          </button>
        </div>
      </div>
    </transition>
  </div>
</template>

<style scoped>
/* Floating PWA Install Banner */
.pwa-banner {
  position: fixed;
  bottom: 1.25rem;
  left: 1.25rem;
  z-index: 9990;
  max-width: 440px;
  width: calc(100% - 2.5rem);
  background: rgba(6, 28, 57, 0.96);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 16px;
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.45),
              0 0 20px rgba(242, 145, 43, 0.2);
  color: #ffffff;
  padding: 0.75rem 1rem;
}

.pwa-banner-inner {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.pwa-logo-wrap {
  width: 42px;
  height: 42px;
  background: #ffffff;
  border-radius: 10px;
  padding: 3px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border: 1px solid rgba(255, 255, 255, 0.4);
}

.pwa-logo {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.pwa-copy {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-width: 0;
}

.pwa-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.92rem;
  font-weight: 800;
  color: #ffffff;
  line-height: 1.2;
}

.pwa-desc {
  font-size: 0.76rem;
  color: #9cb6d3;
  margin-top: 2px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.pwa-actions {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  flex-shrink: 0;
}

.btn-install {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 0.45rem 0.9rem;
  background: linear-gradient(135deg, #f2912b 0%, #ea580c 100%);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: #ffffff;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.82rem;
  font-weight: 800;
  border-radius: 8px;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(242, 145, 43, 0.35);
  transition: all 0.2s ease;
}

.btn-install:hover {
  background: linear-gradient(135deg, #fb923c 0%, #f97316 100%);
  transform: translateY(-1px);
}

.btn-dismiss {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.08);
  border: none;
  color: #94a3b8;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-dismiss:hover {
  background: rgba(255, 255, 255, 0.16);
  color: #ffffff;
}

/* iOS Step-by-Step Modal */
.ios-modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: rgba(5, 21, 43, 0.85);
  backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1.25rem;
}

.ios-modal-card {
  max-width: 440px;
  width: 100%;
  background: #ffffff;
  border-radius: 20px;
  padding: 1.75rem 1.5rem;
  box-shadow: 0 25px 60px rgba(0, 0, 0, 0.4);
  color: #071527;
}

.ios-modal-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  margin-bottom: 1.25rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid #e2e8f0;
}

.ios-brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.ios-logo {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  border: 1px solid #e2e8f0;
}

.ios-brand h3 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.05rem;
  font-weight: 800;
  margin: 0;
  color: #071527;
}

.ios-brand small {
  color: #64748b;
  font-size: 0.75rem;
}

.close-btn {
  background: #f1f5f9;
  border: none;
  width: 32px;
  height: 32px;
  border-radius: 8px;
  color: #64748b;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.close-btn:hover {
  background: #e2e8f0;
  color: #071527;
}

.ios-steps {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.ios-step-item {
  display: flex;
  align-items: flex-start;
  gap: 0.85rem;
}

.step-badge {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #0d5fbc;
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 0.82rem;
  flex-shrink: 0;
}

.ios-step-item strong {
  display: block;
  font-size: 0.88rem;
  color: #071527;
}

.ios-step-item p {
  margin: 2px 0 0;
  font-size: 0.78rem;
  color: #64748b;
  line-height: 1.4;
}

.btn-got-it {
  width: 100%;
  padding: 0.75rem;
  border-radius: 10px;
  background: #071527;
  color: #ffffff;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.9rem;
  font-weight: 800;
  border: none;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-got-it:hover {
  background: #0d5fbc;
}

/* Animations */
.slide-up-enter-active,
.slide-up-leave-active {
  transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

.slide-up-enter-from,
.slide-up-leave-to {
  opacity: 0;
  transform: translateY(20px);
}

.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.25s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

@media (max-width: 640px) {
  .pwa-banner {
    left: 0.75rem;
    right: 0.75rem;
    bottom: 0.75rem;
    width: auto;
    max-width: none;
  }
}
</style>

