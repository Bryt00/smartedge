<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';

interface CookiePreferences {
  necessary: boolean;
  functional: boolean;
  analytics: boolean;
  timestamp: number;
}

const STORAGE_KEY = 'smartedge_cookie_consent';
const COOKIE_NAME = 'smartedge_cookie_consent';

const showBanner = ref(false);
const showPreferencesModal = ref(false);

const functionalEnabled = ref(true);
const analyticsEnabled = ref(true);

onMounted(() => {
  if (typeof window === 'undefined') return;

  const savedConsent = localStorage.getItem(STORAGE_KEY);
  if (!savedConsent) {
    // Show banner after brief initial load
    setTimeout(() => {
      showBanner.value = true;
    }, 1200);
  } else {
    try {
      const parsed: CookiePreferences = JSON.parse(savedConsent);
      functionalEnabled.value = parsed.functional ?? true;
      analyticsEnabled.value = parsed.analytics ?? true;
    } catch {
      // ignore
    }
  }

  // Global listener for "Cookie Settings" trigger in footer
  window.addEventListener('open-cookie-settings', () => {
    openPreferences();
  });
});

function setConsentCookie(value: string) {
  const maxAge = 365 * 24 * 60 * 60; // 1 year
  document.cookie = `${COOKIE_NAME}=${encodeURIComponent(value)}; path=/; max-age=${maxAge}; SameSite=Lax`;
}

function savePreferences(functional: boolean, analytics: boolean) {
  const prefs: CookiePreferences = {
    necessary: true,
    functional,
    analytics,
    timestamp: Date.now(),
  };

  localStorage.setItem(STORAGE_KEY, JSON.stringify(prefs));
  setConsentCookie(functional && analytics ? 'all' : (functional ? 'functional' : 'essential'));

  showBanner.value = false;
  showPreferencesModal.value = false;
}

function acceptAll() {
  savePreferences(true, true);
}

function acceptEssentialOnly() {
  savePreferences(false, false);
}

function openPreferences() {
  showPreferencesModal.value = true;
}

function closePreferences() {
  showPreferencesModal.value = false;
}

function saveCustomPreferences() {
  savePreferences(functionalEnabled.value, analyticsEnabled.value);
}
</script>

<template>
  <div class="cookie-container">
    <!-- Floating Cookie Banner -->
    <transition name="cookie-slide">
      <aside
        v-if="showBanner"
        class="cookie-banner"
        role="region"
        aria-label="Cookie and Privacy Consent"
      >
        <div class="cookie-banner-content">
          <div class="cookie-icon-wrap">
            <Icon name="shield" size="20" />
          </div>

          <div class="cookie-text-area">
            <h3 class="cookie-heading">Cookie &amp; Privacy Preferences</h3>
            <p class="cookie-desc">
              We use strictly necessary cookies to manage authentication sessions and prevent CSRF vulnerabilities.
              Optional functional and analytics cookies help us optimize coursework delivery and lab workstation workflows.
              Learn more in our
              <Link href="/policies#privacy" class="policy-link">Data Governance Policy</Link>.
            </p>
          </div>
        </div>

        <div class="cookie-banner-actions">
          <button
            type="button"
            class="btn-cookie btn-outline"
            @click="openPreferences"
          >
            Customize
          </button>
          <button
            type="button"
            class="btn-cookie btn-secondary"
            @click="acceptEssentialOnly"
          >
            Essential Only
          </button>
          <button
            type="button"
            class="btn-cookie btn-primary"
            @click="acceptAll"
          >
            Accept All
          </button>
        </div>
      </aside>
    </transition>

    <!-- Customize Cookie Preferences Modal -->
    <transition name="cookie-modal-fade">
      <div
        v-if="showPreferencesModal"
        class="cookie-modal-overlay"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cookie-modal-title"
        @click.self="closePreferences"
      >
        <div class="cookie-modal-card">
          <div class="cookie-modal-head">
            <div class="head-left">
              <div class="modal-icon-shield">
                <Icon name="shield" size="22" />
              </div>
              <div>
                <h2 id="cookie-modal-title">Cookie &amp; Privacy Preferences</h2>
                <small>SmartEdge Tech Academy &middot; Governance Framework</small>
              </div>
            </div>
            <button
              type="button"
              class="modal-close-btn"
              aria-label="Close cookie preferences"
              @click="closePreferences"
            >
              <Icon name="x" size="18" />
            </button>
          </div>

          <p class="cookie-modal-lead">
            Configure how SmartEdge processes cookies and telemetry during your sessions. Essential institutional security cookies cannot be disabled.
          </p>

          <div class="cookie-categories">
            <!-- 1. Strictly Necessary -->
            <div class="cookie-item locked">
              <div class="item-text">
                <div class="item-title-row">
                  <strong>Strictly Necessary &amp; Security</strong>
                  <span class="badge-required">Always Active</span>
                </div>
                <p>Required for secure HTTPS authentication, user login sessions, admission form persistence, and CSRF token protection.</p>
              </div>
            </div>

            <!-- 2. Functional -->
            <div class="cookie-item">
              <div class="item-text">
                <div class="item-title-row">
                  <strong>Functional Preferences</strong>
                </div>
                <p>Remembers your selected course catalog filters, active timetable shifts, and application wizard draft states across browser sessions.</p>
              </div>
              <label class="switch-wrap">
                <input v-model="functionalEnabled" type="checkbox">
                <span class="switch-slider" />
              </label>
            </div>

            <!-- 3. Analytics -->
            <div class="cookie-item">
              <div class="item-text">
                <div class="item-title-row">
                  <strong>Performance &amp; Diagnostics</strong>
                </div>
                <p>Anonymized metrics on lab workstation loading speeds and portal uptime to continuously improve institutional infrastructure.</p>
              </div>
              <label class="switch-wrap">
                <input v-model="analyticsEnabled" type="checkbox">
                <span class="switch-slider" />
              </label>
            </div>
          </div>

          <div class="cookie-modal-footer">
            <Link href="/policies#privacy" class="footer-policy-link" @click="closePreferences">
              Read Official Privacy Policy &rarr;
            </Link>
            <div class="footer-buttons">
              <button
                type="button"
                class="btn-cookie btn-secondary"
                @click="acceptEssentialOnly"
              >
                Reject Non-Essential
              </button>
              <button
                type="button"
                class="btn-cookie btn-primary"
                @click="saveCustomPreferences"
              >
                Save Preferences
              </button>
            </div>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<style scoped>
/* Cookie Floating Banner */
.cookie-banner {
  position: fixed;
  bottom: 1.5rem;
  right: 1.5rem;
  z-index: 9980;
  max-width: 540px;
  width: calc(100% - 3rem);
  background: rgba(6, 28, 57, 0.98);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 20px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5),
              0 0 24px rgba(13, 95, 188, 0.25);
  color: #ffffff;
  padding: 1.25rem 1.35rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.cookie-banner-content {
  display: flex;
  gap: 1rem;
  align-items: flex-start;
}

.cookie-icon-wrap {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  background: rgba(13, 95, 188, 0.35);
  border: 1px solid rgba(13, 95, 188, 0.5);
  color: #60a5fa;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 2px;
}

.cookie-text-area {
  flex: 1;
}

.cookie-heading {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1rem;
  font-weight: 800;
  color: #ffffff;
  margin: 0 0 0.35rem;
  letter-spacing: -0.02em;
}

.cookie-desc {
  font-size: 0.82rem;
  line-height: 1.5;
  color: #c4d7ec;
  margin: 0;
}

.policy-link {
  color: #f2912b;
  font-weight: 750;
  text-decoration: underline;
}

.policy-link:hover {
  color: #ffc878;
}

.cookie-banner-actions {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
  padding-top: 0.75rem;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.btn-cookie {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.55rem 1rem;
  border-radius: 10px;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.84rem;
  font-weight: 750;
  cursor: pointer;
  transition: all 0.2s ease;
  white-space: nowrap;
}

.btn-primary {
  background: linear-gradient(135deg, #f2912b 0%, #ea580c 100%);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: #ffffff;
  box-shadow: 0 4px 12px rgba(242, 145, 43, 0.3);
}

.btn-primary:hover {
  background: linear-gradient(135deg, #fb923c 0%, #f97316 100%);
  transform: translateY(-1px);
}

.btn-secondary {
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: #ffffff;
}

.btn-secondary:hover {
  background: rgba(255, 255, 255, 0.18);
}

.btn-outline {
  background: transparent;
  border: 1px solid rgba(255, 255, 255, 0.25);
  color: #cbd5e1;
}

.btn-outline:hover {
  background: rgba(255, 255, 255, 0.08);
  color: #ffffff;
}

/* Modal Overlay & Card */
.cookie-modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: rgba(5, 21, 43, 0.85);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1.25rem;
}

.cookie-modal-card {
  max-width: 580px;
  width: 100%;
  background: #ffffff;
  border-radius: 24px;
  padding: 2rem;
  box-shadow: 0 25px 60px rgba(0, 0, 0, 0.4);
  color: #071527;
  max-height: 90vh;
  overflow-y: auto;
}

.cookie-modal-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-bottom: 1rem;
  border-bottom: 1px solid #e2e8f0;
  margin-bottom: 1.25rem;
}

.head-left {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.modal-icon-shield {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: #eaf3fe;
  color: #0d5fbc;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.head-left h2 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.2rem;
  font-weight: 850;
  color: #071527;
  margin: 0;
  letter-spacing: -0.02em;
}

.head-left small {
  color: #64748b;
  font-size: 0.78rem;
}

.modal-close-btn {
  width: 34px;
  height: 34px;
  border-radius: 8px;
  background: #f1f5f9;
  border: none;
  color: #64748b;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s;
}

.modal-close-btn:hover {
  background: #e2e8f0;
  color: #071527;
}

.cookie-modal-lead {
  font-size: 0.88rem;
  line-height: 1.55;
  color: #475569;
  margin: 0 0 1.5rem;
}

.cookie-categories {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  margin-bottom: 1.75rem;
}

.cookie-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 1.15rem;
}

.cookie-item.locked {
  background: #f1f5f9;
  border-color: #cbd5e1;
}

.item-text {
  flex: 1;
}

.item-title-row {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  margin-bottom: 0.25rem;
}

.item-title-row strong {
  font-size: 0.92rem;
  color: #071527;
}

.badge-required {
  font-size: 0.7rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 0.2rem 0.55rem;
  background: #dbeafe;
  color: #1e40af;
  border-radius: 999px;
}

.item-text p {
  font-size: 0.8rem;
  line-height: 1.45;
  color: #64748b;
  margin: 0;
}

/* Switch Toggle */
.switch-wrap {
  position: relative;
  display: inline-block;
  width: 46px;
  height: 26px;
  flex-shrink: 0;
}

.switch-wrap input {
  opacity: 0;
  width: 0;
  height: 0;
}

.switch-slider {
  position: absolute;
  cursor: pointer;
  inset: 0;
  background-color: #cbd5e1;
  transition: 0.25s;
  border-radius: 34px;
}

.switch-slider:before {
  position: absolute;
  content: "";
  height: 20px;
  width: 20px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  transition: 0.25s;
  border-radius: 50%;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

input:checked + .switch-slider {
  background-color: #10b981;
}

input:checked + .switch-slider:before {
  transform: translateX(20px);
}

.cookie-modal-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
  padding-top: 1.25rem;
  border-top: 1px solid #e2e8f0;
}

.footer-policy-link {
  font-size: 0.82rem;
  color: #0d5fbc;
  font-weight: 750;
  text-decoration: none;
}

.footer-policy-link:hover {
  text-decoration: underline;
}

.footer-buttons {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

/* Transitions */
.cookie-slide-enter-active,
.cookie-slide-leave-active {
  transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
}

.cookie-slide-enter-from,
.cookie-slide-leave-to {
  opacity: 0;
  transform: translateY(24px) scale(0.97);
}

.cookie-modal-fade-enter-active,
.cookie-modal-fade-leave-active {
  transition: opacity 0.25s ease;
}

.cookie-modal-fade-enter-from,
.cookie-modal-fade-leave-to {
  opacity: 0;
}

@media (max-width: 640px) {
  .cookie-banner {
    left: 0.75rem;
    right: 0.75rem;
    bottom: 0.75rem;
    width: auto;
    max-width: none;
    padding: 1rem;
  }

  .cookie-banner-actions {
    flex-direction: column-reverse;
  }

  .cookie-banner-actions .btn-cookie {
    width: 100%;
  }

  .cookie-modal-card {
    padding: 1.5rem 1.25rem;
  }

  .footer-buttons {
    width: 100%;
    flex-direction: column-reverse;
  }

  .footer-buttons .btn-cookie {
    width: 100%;
  }
}
</style>

