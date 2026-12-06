<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps<{
  portalType?: string;
  portalTitle?: string;
  heroHeading?: string;
  heroPhoto?: string;
  prefillIdentifier?: string | null;
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const showPassword = ref(false);
const page = usePage();
const showDemoAccounts = computed(() => Boolean((page.props as any).demoMode));

const demoAccounts = [
  { label: 'Instructor', email: 'instructor@smartedgetech-academy.net', icon: 'award' },
  { label: 'Student', email: 'student@smartedgetech-academy.net', icon: 'user' },
  { label: 'Admissions Lead', email: 'admissions@smartedgetech-academy.net', icon: 'clipboard' },
  { label: 'Finance Officer', email: 'finance@smartedgetech-academy.net', icon: 'credit-card' },
  { label: 'Super Admin', email: 'admin@smartedgetech-academy.net', icon: 'shield' },
];

const form = useForm({
  portal: 'central',
  email: props.prefillIdentifier || '',
  username: props.prefillIdentifier || '',
  password: '',
  remember: false,
});

function fillDemoAccount(acc: typeof demoAccounts[number]) {
  form.email = acc.email;
  form.username = acc.email;
  form.password = 'SmartEdge@2026!';
  form.portal = 'central';
  form.clearErrors();
}

const generalError = computed(() => {
  return form.errors.email || form.errors.username || form.errors.password;
});

function submitLogin() {
  // Sync email to username so backend LoginRequest receives either key
  form.username = form.email;
  form.post('/login', {
    preserveScroll: true,
  });
}
</script>

<template>
  <PublicLayout>
    <Head title="Institutional Sign In | SmartEdge Tech Academy" />

    <section class="auth-section">
      <div class="auth-container">
        <!-- Visual Institutional Showcase Side -->
        <div class="auth-showcase">
          <div class="showcase-overlay" />
          <div class="showcase-content">
            <!-- Brand Badge -->
            <div class="showcase-brand">
              <img
                src="/assets/images/smartedge-logo.png"
                alt="SmartEdge Tech Academy Logo"
                class="brand-logo"
                onerror="this.style.display='none'"
              >
              <div class="brand-text">
                <span class="brand-title">SmartEdge Tech Academy</span>
                <span class="brand-sub">Paynesville &middot; Montserrado County &middot; Liberia</span>
              </div>
            </div>

            <h1 class="showcase-heading">
              Accelerated Hands-On Tech Training
            </h1>

            <p class="showcase-desc">
              Dedicated institutional authentication for registered students, faculty mentors, and academic administrators. Sign in to access your lab workstations, active course modules, practical assignments, and verified credentials.
            </p>

            <!-- 3 Institutional Pillars -->
            <div class="pillars-grid">
              <div class="pillar-card">
                <div class="pillar-icon-wrap">
                  <Icon name="monitor" size="18" />
                </div>
                <div>
                  <h4 class="pillar-title">Physical Lab Workstations</h4>
                  <p class="pillar-text">Uninterrupted solar power, high-speed fiber, and hands-on workstation seats.</p>
                </div>
              </div>

              <div class="pillar-card">
                <div class="pillar-icon-wrap">
                  <Icon name="book" size="18" />
                </div>
                <div>
                  <h4 class="pillar-title">Interactive LMS &amp; Studio</h4>
                  <p class="pillar-text">Direct access to curriculum modules, project code repos, and mentor reviews.</p>
                </div>
              </div>

              <div class="pillar-card">
                <div class="pillar-icon-wrap">
                  <Icon name="award" size="18" />
                </div>
                <div>
                  <h4 class="pillar-title">Verified Credentials</h4>
                  <p class="pillar-text">Official SmartEdge completion certificates verifiable worldwide via cryptographic hash.</p>
                </div>
              </div>
            </div>

            <!-- Campus Footnote -->
            <div class="showcase-footer">
              <Icon name="map-pin" size="14" />
              <span>Campus Location: Paynesville Commercial Center, Monrovia Bypass, Liberia</span>
            </div>
          </div>
        </div>

        <!-- Form Side -->
        <div class="auth-form-wrap">
          <form class="auth-card" @submit.prevent="submitLogin">
            <!-- Card Header -->
            <div class="card-header">
              <h2 class="card-title">Welcome Back</h2>
              <p class="card-sub">
                <strong>Students:</strong> sign in with your <strong>Index Number</strong> and generated temporary password (you will set your personal password on first login). <strong>Staff:</strong> sign in with your institutional email.
              </p>
            </div>

            <!-- Demo Accounts Quick Fill (Automatically hidden in production unless SMARTEDGE_DEMO_ACCOUNTS_ENABLED=true) -->
            <div v-if="showDemoAccounts" class="demo-accounts-panel">
              <div class="demo-accounts-header">
                <span class="demo-badge">
                  <Icon name="user-check" size="13" />
                  <span>1-Click Test Access</span>
                </span>
                <span class="demo-hint">
                  Default password: <code class="demo-code">SmartEdge@2026!</code>
                </span>
              </div>
              <div class="demo-pills-grid">
                <button
                  v-for="acc in demoAccounts"
                  :key="acc.email"
                  type="button"
                  class="demo-role-pill"
                  :class="{ active: form.email === acc.email }"
                  :title="`Autofill ${acc.label} credentials`"
                  @click="fillDemoAccount(acc)"
                >
                  <Icon :name="acc.icon" size="13" />
                  <span>{{ acc.label }}</span>
                </button>
              </div>
            </div>

            <!-- Error Banner -->
            <div v-if="generalError" class="alert-banner" role="alert">
              <Icon name="alert-triangle" size="18" class="alert-icon" />
              <div class="alert-content">
                <strong>Authentication Notice:</strong>
                <span>{{ generalError }}</span>
                <span v-if="showDemoAccounts" class="alert-hint">Click any role pill above or use default password <code>SmartEdge@2026!</code>.</span>
              </div>
            </div>

            <!-- Input Fields -->
            <div class="form-fields">
              <!-- Index Number / Institutional Email -->
              <div class="field-group">
                <label for="email" class="field-label">
                  Student Index Number or Institutional Email
                  <span class="required-star">*</span>
                </label>
                <div class="input-wrapper" :class="{ 'has-error': form.errors.email || form.errors.username }">
                  <span class="input-icon">
                    <Icon name="user" size="18" />
                  </span>
                  <input
                    id="email"
                    v-model="form.email"
                    class="form-input"
                    type="text"
                    placeholder="e.g. SEA-26-SWE-0096 or firstname.last@smartedgetech-academy.net"
                    required
                    autocomplete="username"
                    :disabled="form.processing"
                  >
                </div>
                <span v-if="form.errors.email" class="field-error">
                  {{ form.errors.email }}
                </span>
              </div>

              <!-- Password -->
              <div class="field-group">
                <div class="label-row">
                  <label for="password" class="field-label">
                    Password
                    <span class="required-star">*</span>
                  </label>
                  <Link href="/forgot-password" class="forgot-link">
                    Forgot password?
                  </Link>
                </div>
                <div class="input-wrapper" :class="{ 'has-error': form.errors.password }">
                  <span class="input-icon">
                    <Icon name="lock" size="18" />
                  </span>
                  <input
                    id="password"
                    v-model="form.password"
                    class="form-input has-toggle"
                    :type="showPassword ? 'text' : 'password'"
                    placeholder="Enter your account password"
                    required
                    autocomplete="current-password"
                    :disabled="form.processing"
                  >
                  <button
                    type="button"
                    class="password-toggle-btn"
                    :title="showPassword ? 'Hide password' : 'Show password'"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                    @click="showPassword = !showPassword"
                  >
                    <Icon :name="showPassword ? 'eye-off' : 'eye'" size="18" />
                  </button>
                </div>
                <span v-if="form.errors.password" class="field-error">
                  {{ form.errors.password }}
                </span>
              </div>

              <!-- Remember Device -->
              <div class="remember-row">
                <label class="remember-label">
                  <input
                    v-model="form.remember"
                    type="checkbox"
                    class="checkbox-input"
                    :disabled="form.processing"
                  >
                  <span>Remember this device for 30 days</span>
                </label>
              </div>

              <!-- Submit Button -->
              <button
                type="submit"
                class="submit-btn"
                :disabled="form.processing"
              >
                <Icon v-if="!form.processing" name="lock" size="18" />
                <span v-else class="spinner" />
                <span>{{ form.processing ? 'Verifying Credentials...' : 'Sign In to Portal' }}</span>
              </button>
            </div>

            <!-- Quick Admissions Links -->
            <div class="card-footer-links">
              <div class="footer-link-item">
                <span class="footer-label">Prospective Student?</span>
                <Link href="/apply" class="footer-action-link">
                  Apply for Short Course &rarr;
                </Link>
              </div>
              <div class="footer-link-item">
                <span class="footer-label">Applied Recently?</span>
                <Link href="/admissions/status" class="footer-action-link">
                  Track Application Status &rarr;
                </Link>
              </div>
            </div>

            <!-- Security Assurance -->
            <div class="security-note">
              <Icon name="shield" size="14" />
              <span>TLS 1.3 Encrypted &middot; Institutional Session Integrity Protected</span>
            </div>
          </form>
        </div>
      </div>
    </section>
  </PublicLayout>
</template>

<style scoped>
.auth-section {
  padding: clamp(1rem, 2.5vw, 2.5rem);
  min-height: calc(100vh - 100px);
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, rgba(6, 28, 57, 0.90) 0%, rgba(9, 35, 69, 0.85) 50%, rgba(6, 28, 57, 0.94) 100%),
              url('/assets/images/campus-exterior.webp') center/cover no-repeat fixed;
  position: relative;
}

.auth-container {
  width: 100%;
  max-width: 1360px;
  min-height: min(840px, calc(100vh - 120px));
  display: grid;
  grid-template-columns: 1.15fr 1fr;
  border-radius: 24px;
  overflow: hidden;
  box-shadow: 0 30px 90px -15px rgba(0, 0, 0, 0.45),
              0 0 0 1px rgba(255, 255, 255, 0.15);
  background: #ffffff;
}

/* Showcase Left Column */
.auth-showcase {
  position: relative;
  background-color: #071527;
  background-image: url('/assets/images/campus-exterior.webp');
  background-size: cover;
  background-position: center;
  padding: 3.5rem 3rem;
  color: #ffffff;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.showcase-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(
    145deg,
    rgba(7, 21, 39, 0.94) 0%,
    rgba(12, 33, 62, 0.92) 55%,
    rgba(217, 119, 6, 0.28) 100%
  );
  backdrop-filter: blur(2px);
}

.showcase-content {
  position: relative;
  z-index: 2;
  display: flex;
  flex-direction: column;
}

.showcase-brand {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 2rem;
}

.brand-logo {
  width: 48px;
  height: 48px;
  object-fit: contain;
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.95);
  padding: 4px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.brand-text {
  display: flex;
  flex-direction: column;
}

.brand-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 800;
  font-size: 1.15rem;
  letter-spacing: -0.02em;
  color: #ffffff;
}

.brand-sub {
  font-size: 0.76rem;
  color: rgba(255, 255, 255, 0.7);
  letter-spacing: 0.02em;
  font-weight: 500;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.18);
  padding: 0.35rem 0.85rem;
  border-radius: 20px;
  font-size: 0.78rem;
  font-weight: 600;
  color: #fed7aa;
  margin-bottom: 1.25rem;
  align-self: flex-start;
  backdrop-filter: blur(8px);
}

.pulse-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background-color: #22c55e;
  box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% {
    box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
  }
  70% {
    box-shadow: 0 0 0 8px rgba(34, 197, 94, 0);
  }
  100% {
    box-shadow: 0 0 0 0 rgba(34, 197, 94, 0);
  }
}

.showcase-heading {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 800;
  font-size: 2.15rem;
  line-height: 1.2;
  letter-spacing: -0.03em;
  color: #ffffff;
  margin-bottom: 1rem;
}

.showcase-desc {
  font-size: 0.95rem;
  line-height: 1.65;
  color: rgba(255, 255, 255, 0.85);
  margin-bottom: 2rem;
}

.pillars-grid {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  margin-bottom: 2rem;
}

.pillar-card {
  display: flex;
  gap: 1rem;
  align-items: flex-start;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.1);
  padding: 0.85rem 1rem;
  border-radius: 14px;
  backdrop-filter: blur(4px);
  transition: transform 0.2s ease, background 0.2s ease;
}

.pillar-card:hover {
  background: rgba(255, 255, 255, 0.1);
  transform: translateX(4px);
}

.pillar-icon-wrap {
  flex-shrink: 0;
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: linear-gradient(135deg, rgba(242, 145, 43, 0.25), rgba(217, 119, 6, 0.1));
  border: 1px solid rgba(242, 145, 43, 0.35);
  color: #f2912b;
  display: flex;
  align-items: center;
  justify-content: center;
}

.pillar-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 700;
  font-size: 0.92rem;
  color: #ffffff;
  margin-bottom: 0.15rem;
}

.pillar-text {
  font-size: 0.82rem;
  line-height: 1.45;
  color: rgba(255, 255, 255, 0.72);
  margin: 0;
}

.showcase-footer {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.76rem;
  color: rgba(255, 255, 255, 0.6);
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding-top: 1.25rem;
}

/* Form Right Column */
.auth-form-wrap {
  padding: clamp(2rem, 3.5vw, 3.5rem);
  display: flex;
  align-items: center;
  justify-content: center;
  background: #ffffff;
}

.auth-card {
  width: 100%;
  max-width: 520px;
}

.card-header {
  margin-bottom: 1.75rem;
}

.badge-account {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #d97706;
  background: #fff7ed;
  border: 1px solid #ffedd5;
  padding: 0.3rem 0.75rem;
  border-radius: 20px;
  margin-bottom: 0.75rem;
}

.card-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 800;
  font-size: 1.75rem;
  color: #071527;
  letter-spacing: -0.03em;
  margin-bottom: 0.35rem;
}

.card-sub {
  font-size: 0.9rem;
  color: #64748b;
  line-height: 1.5;
  margin: 0;
}

/* Demo Accounts Panel */
.demo-accounts-panel {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 0.85rem 1rem;
  margin-top: 1.25rem;
  margin-bottom: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.demo-accounts-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.demo-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 0.74rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #0369a1;
}

.demo-hint {
  font-size: 0.78rem;
  color: #64748b;
}

.demo-code {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 0.78rem;
  font-weight: 700;
  color: #d97706;
  background: #fff7ed;
  border: 1px solid #fed7aa;
  padding: 0.15rem 0.4rem;
  border-radius: 5px;
  user-select: all;
}

.demo-pills-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.demo-role-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 0.4rem 0.75rem;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 0.82rem;
  font-weight: 600;
  color: #334155;
  cursor: pointer;
  transition: all 0.15s ease;
}

.demo-role-pill:hover {
  border-color: #f2912b;
  color: #ea580c;
  background: #fffaf5;
  transform: translateY(-1px);
}

.demo-role-pill.active {
  background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
  border-color: #0284c7;
  color: #ffffff;
  box-shadow: 0 2px 6px rgba(2, 132, 199, 0.25);
}

/* Alert Notification Banner */
.alert-banner {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  padding: 0.85rem 1rem;
  border-radius: 12px;
  font-size: 0.86rem;
  line-height: 1.45;
  margin-bottom: 1.5rem;
}

.alert-icon {
  flex-shrink: 0;
  color: #dc2626;
  margin-top: 2px;
}

.alert-content {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.alert-hint {
  font-size: 0.78rem;
  color: #b91c1c;
  margin-top: 4px;
}

.alert-hint code {
  font-family: ui-monospace, monospace;
  font-weight: 700;
  background: rgba(255, 255, 255, 0.8);
  padding: 1px 4px;
  border-radius: 4px;
}

/* Form Elements */
.form-fields {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.field-group {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.field-label {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.85rem;
  font-weight: 700;
  color: #1e293b;
  display: flex;
  align-items: center;
  gap: 4px;
}

.required-star {
  color: #ef4444;
}

.label-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.forgot-link {
  font-size: 0.82rem;
  font-weight: 600;
  color: #d97706;
  text-decoration: none;
  transition: color 0.15s ease;
}

.forgot-link:hover {
  color: #b45309;
  text-decoration: underline;
}

.input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.input-icon {
  position: absolute;
  left: 14px;
  color: #94a3b8;
  pointer-events: none;
  display: flex;
  align-items: center;
}

.form-input {
  width: 100%;
  padding: 0.75rem 1rem 0.75rem 2.65rem;
  font-size: 0.92rem;
  font-family: inherit;
  color: #0f172a;
  background: #f8fafc;
  border: 1.5px solid #e2e8f0;
  border-radius: 12px;
  outline: none;
  transition: all 0.2s ease;
}

.form-input.has-toggle {
  padding-right: 2.75rem;
}

.form-input:focus {
  background: #ffffff;
  border-color: #f2912b;
  box-shadow: 0 0 0 3px rgba(242, 145, 43, 0.15);
}

.input-wrapper.has-error .form-input {
  border-color: #ef4444;
  background: #fffafa;
}

.password-toggle-btn {
  position: absolute;
  right: 12px;
  background: none;
  border: none;
  color: #94a3b8;
  cursor: pointer;
  padding: 4px;
  display: flex;
  align-items: center;
  border-radius: 6px;
  transition: color 0.15s ease, background 0.15s ease;
}

.password-toggle-btn:hover {
  color: #475569;
  background: #f1f5f9;
}

.field-error {
  font-size: 0.78rem;
  color: #dc2626;
  font-weight: 600;
  margin-top: 2px;
}

/* Remember Row */
.remember-row {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  margin-top: -0.25rem;
}

.remember-label {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.85rem;
  color: #475569;
  cursor: pointer;
  user-select: none;
}

.checkbox-input {
  width: 16px;
  height: 16px;
  border-radius: 4px;
  accent-color: #f2912b;
  cursor: pointer;
}

/* Submit Button */
.submit-btn {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 0.85rem 1.5rem;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.98rem;
  font-weight: 700;
  color: #ffffff;
  background: linear-gradient(135deg, #f2912b 0%, #ea580c 100%);
  border: none;
  border-radius: 12px;
  cursor: pointer;
  box-shadow: 0 4px 14px rgba(242, 145, 43, 0.35);
  transition: all 0.2s ease;
  margin-top: 0.5rem;
}

.submit-btn:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 6px 20px rgba(242, 145, 43, 0.45);
  background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
}

.submit-btn:disabled {
  opacity: 0.75;
  cursor: not-allowed;
  transform: none;
}

.spinner {
  width: 18px;
  height: 18px;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-top-color: #ffffff;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* Footer Quick Links */
.card-footer-links {
  margin-top: 2rem;
  padding-top: 1.5rem;
  border-top: 1px solid #f1f5f9;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.footer-link-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.84rem;
}

.footer-label {
  color: #64748b;
}

.footer-action-link {
  color: #0284c7;
  font-weight: 700;
  text-decoration: none;
  transition: color 0.15s ease;
}

.footer-action-link:hover {
  color: #0369a1;
  text-decoration: underline;
}

/* Security Note */
.security-note {
  margin-top: 1.5rem;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  font-size: 0.74rem;
  color: #94a3b8;
  text-align: center;
}

/* Responsive Breakpoints */
@media (max-width: 1024px) {
  .auth-container {
    grid-template-columns: 1fr;
    max-width: 580px;
    margin: 0 auto;
  }

  .auth-showcase {
    padding: 2.25rem 2rem 2rem;
  }

  .showcase-heading {
    font-size: 1.85rem;
  }

  .auth-form-wrap {
    padding: 2.25rem 2rem;
  }
}

@media (max-width: 640px) {
  .auth-section {
    padding: 0.75rem 0.5rem 1.75rem;
    min-height: calc(100vh - 80px);
  }

  .auth-container {
    border-radius: 16px;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.35);
  }

  .auth-showcase {
    padding: 1.75rem 1.25rem 1.25rem;
  }

  .showcase-brand {
    margin-bottom: 1.25rem;
    gap: 0.75rem;
  }

  .brand-logo {
    width: 40px;
    height: 40px;
  }

  .brand-title {
    font-size: 1.05rem;
  }

  .showcase-heading {
    font-size: 1.45rem;
    margin-bottom: 0.5rem;
  }

  .showcase-desc {
    font-size: 0.85rem;
    line-height: 1.5;
    margin-bottom: 1.25rem;
  }

  .pillars-grid {
    gap: 0.5rem;
    margin-bottom: 1rem;
  }

  .pillar-card {
    padding: 0.65rem 0.75rem;
    border-radius: 10px;
  }

  .pillar-icon-wrap {
    width: 30px;
    height: 30px;
  }

  .pillar-title {
    font-size: 0.82rem;
  }

  .pillar-text {
    font-size: 0.75rem;
    line-height: 1.35;
  }

  .showcase-footer {
    padding-top: 0.85rem;
    font-size: 0.72rem;
  }

  .auth-form-wrap {
    padding: 1.75rem 1.25rem;
  }

  .card-title {
    font-size: 1.45rem;
  }

  .card-sub {
    font-size: 0.82rem;
  }

  .demo-accounts-panel {
    padding: 0.75rem;
    margin-top: 1rem;
    margin-bottom: 1.25rem;
  }

  .demo-pills-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(105px, 1fr));
    gap: 0.35rem;
  }

  .demo-role-pill {
    padding: 0.45rem 0.55rem;
    min-height: 40px;
    font-size: 0.76rem;
    justify-content: center;
  }

  .form-input {
    min-height: 48px;
    font-size: 0.95rem;
    padding-left: 2.6rem;
  }

  .submit-btn {
    min-height: 48px;
    font-size: 0.95rem;
  }

  .card-footer-links {
    margin-top: 1.5rem;
    padding-top: 1.25rem;
    gap: 0.65rem;
  }

  .footer-link-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 2px;
  }
}
</style>
