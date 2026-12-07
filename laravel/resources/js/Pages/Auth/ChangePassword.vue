<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

const props = defineProps<{
  userSession?: {
    name?: string;
    email?: string;
    role?: string;
    roles?: string[];
    force_password_change?: boolean;
    student_number?: string;
    program_name?: string;
    department?: string;
  };
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const form = useForm({
  currentPassword: '',
  newPassword: '',
  confirmPassword: '',
});

const showCurrent = ref(false);
const showNew = ref(false);
const showConfirm = ref(false);

const hasLength = computed(() => form.newPassword.length >= 12);
const hasUpper = computed(() => /[A-Z]/.test(form.newPassword));
const hasLower = computed(() => /[a-z]/.test(form.newPassword));
const hasNumber = computed(() => /\d/.test(form.newPassword));
const hasSymbol = computed(() => /[^A-Za-z0-9]/.test(form.newPassword));

const passwordsMatch = computed(() => {
  if (!form.confirmPassword) return null;
  return form.newPassword === form.confirmPassword;
});

const isFormValid = computed(() => {
  return (
    form.currentPassword.length > 0 &&
    hasLength.value &&
    hasUpper.value &&
    hasLower.value &&
    hasNumber.value &&
    hasSymbol.value &&
    passwordsMatch.value === true
  );
});

const isStudent = computed(() => {
  return (
    props.userSession?.role === 'student' ||
    Boolean(props.userSession?.roles?.includes('student'))
  );
});

const dashboardRoute = computed(() => {
  return isStudent.value ? '/student' : '/workspace';
});

function submitChange() {
  form.post('/change-password', {
    preserveScroll: true,
  });
}
</script>

<template>
  <PortalLayout
    title="Update Password"
    active-sidebar="change-password"
    page-header-title="Account Security"
    page-header-subtitle="Manage your confidential credentials and login access"
  >
    <Head title="Update Password | SmartEdge Tech Academy" />

    <FlashAlert :flash="props.flash" />

    <!-- First-Time Account Activation Guidance Banner -->
    <div
      v-if="props.userSession?.force_password_change"
      class="activation-card"
    >
      <div class="activation-icon">
        <Icon name="shield" size="24" />
      </div>
      <div class="activation-body">
        <div class="activation-tags">
          <strong class="activation-title">
            First-Time Password Change Required
          </strong>
          <span v-if="props.userSession?.student_number" class="student-id-tag">
            Index: {{ props.userSession.student_number }}
          </span>
          <span class="required-badge">
            Mandatory First Login Step
          </span>
        </div>
        <p class="activation-text">
          <template v-if="isStudent">
            Welcome to SmartEdge Tech Academy! Enter the temporary password generated in your admission email below, then create your own confidential permanent password. Your Student Portal, LMS courses, and lab workstation access will unlock immediately once saved.
          </template>
          <template v-else>
            Welcome to SmartEdge Tech Academy! Enter the temporary password issued during your staff account setup below, then set your own confidential permanent password. Your institutional workspace and staff tools will unlock immediately once saved.
          </template>
        </p>
      </div>
    </div>

    <!-- Main Two-Column Security Grid -->
    <div class="security-grid">
      <!-- Left Column: Password Update Form -->
      <section class="panel form-panel">
        <div class="panel-header-custom">
          <span class="eyebrow-text">Confidential Credentials</span>
          <h2 class="panel-heading">Update Your Password</h2>
          <p class="panel-subtext">
            Signed in as <strong>{{ props.userSession?.name || 'SmartEdge User' }}</strong>
            <span v-if="props.userSession?.email">({{ props.userSession.email }})</span>.
            Choose a strong password conforming to academy security policies.
          </p>
        </div>

        <form class="password-form-body" @submit.prevent="submitChange">
          <!-- Backend Error Alerts -->
          <div v-if="form.errors.currentPassword" class="field-error-notice">
            <Icon name="alert-triangle" size="16" />
            <span>{{ form.errors.currentPassword }}</span>
          </div>
          <div v-if="form.errors.newPassword" class="field-error-notice">
            <Icon name="alert-triangle" size="16" />
            <span>{{ form.errors.newPassword }}</span>
          </div>
          <div v-if="form.errors.confirmPassword" class="field-error-notice">
            <Icon name="alert-triangle" size="16" />
            <span>{{ form.errors.confirmPassword }}</span>
          </div>

          <!-- Current Password Field -->
          <div class="form-group-custom">
            <label for="currentPassword" class="input-label-custom">
              <span>{{ props.userSession?.force_password_change ? 'Generated temporary password' : 'Current password' }}</span>
              <span class="asterisk">*</span>
            </label>
            <div class="input-container-rel">
              <input
                id="currentPassword"
                v-model="form.currentPassword"
                :type="showCurrent ? 'text' : 'password'"
                class="text-input-styled"
                :placeholder="props.userSession?.force_password_change ? (isStudent ? 'Paste the temporary password from your admission email' : 'Paste your temporary onboarding password') : 'Enter current password'"
                required
                autocomplete="current-password"
              >
              <button
                type="button"
                class="password-eye-toggle"
                :title="showCurrent ? 'Hide password' : 'Show password'"
                tabindex="-1"
                @click="showCurrent = !showCurrent"
              >
                <Icon :name="showCurrent ? 'eye-off' : 'eye'" size="16" />
              </button>
            </div>
          </div>

          <!-- New Password Field -->
          <div class="form-group-custom">
            <label for="newPassword" class="input-label-custom">
              <span>New password (minimum 12 characters)</span>
              <span class="asterisk">*</span>
            </label>
            <div class="input-container-rel">
              <input
                id="newPassword"
                v-model="form.newPassword"
                :type="showNew ? 'text' : 'password'"
                class="text-input-styled"
                placeholder="Enter new strong password"
                minlength="12"
                required
                autocomplete="new-password"
              >
              <button
                type="button"
                class="password-eye-toggle"
                :title="showNew ? 'Hide password' : 'Show password'"
                tabindex="-1"
                @click="showNew = !showNew"
              >
                <Icon :name="showNew ? 'eye-off' : 'eye'" size="16" />
              </button>
            </div>
          </div>

          <!-- Confirm New Password Field -->
          <div class="form-group-custom">
            <label for="confirmPassword" class="input-label-custom">
              <span>Confirm new password</span>
              <span class="asterisk">*</span>
            </label>
            <div class="input-container-rel">
              <input
                id="confirmPassword"
                v-model="form.confirmPassword"
                :type="showConfirm ? 'text' : 'password'"
                class="text-input-styled"
                placeholder="Re-type new password to confirm"
                minlength="12"
                required
                autocomplete="new-password"
              >
              <button
                type="button"
                class="password-eye-toggle"
                :title="showConfirm ? 'Hide password' : 'Show password'"
                tabindex="-1"
                @click="showConfirm = !showConfirm"
              >
                <Icon :name="showConfirm ? 'eye-off' : 'eye'" size="16" />
              </button>
            </div>

            <!-- Match Status -->
            <div v-if="form.confirmPassword" class="match-status-row">
              <span v-if="passwordsMatch" class="status-match-good">
                <Icon name="check-circle" size="14" />
                <span>Passwords match</span>
              </span>
              <span v-else class="status-match-bad">
                <Icon name="x-circle" size="14" />
                <span>Passwords do not match</span>
              </span>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="button-row-custom">
            <button
              class="btn btn-primary"
              type="submit"
              :disabled="form.processing || !isFormValid"
            >
              <Icon name="lock" size="15" />
              <span>{{ form.processing ? 'Updating Password...' : 'Update Password & Continue' }}</span>
            </button>

            <Link
              v-if="!props.userSession?.force_password_change"
              class="btn btn-secondary"
              :href="dashboardRoute"
            >
              <Icon name="grid" size="15" />
              <span>Return to Dashboard</span>
            </Link>
          </div>
        </form>
      </section>

      <!-- Right Column: Criteria Checklist & Security Guidelines -->
      <aside class="guidelines-col">
        <!-- Criteria Card -->
        <div class="panel info-panel">
          <div class="info-panel-top">
            <div class="info-panel-icon">
              <Icon name="shield" size="18" />
            </div>
            <div>
              <h3 class="info-panel-title">Password Criteria</h3>
              <small class="info-panel-sub">Academy identity &amp; access standards</small>
            </div>
          </div>

          <ul class="criteria-checklist">
            <li :class="{ 'is-met': hasLength }">
              <div class="check-dot">
                <Icon :name="hasLength ? 'check' : 'circle'" size="12" />
              </div>
              <span>At least 12 characters long</span>
            </li>
            <li :class="{ 'is-met': hasUpper }">
              <div class="check-dot">
                <Icon :name="hasUpper ? 'check' : 'circle'" size="12" />
              </div>
              <span>At least one uppercase letter (A&ndash;Z)</span>
            </li>
            <li :class="{ 'is-met': hasLower }">
              <div class="check-dot">
                <Icon :name="hasLower ? 'check' : 'circle'" size="12" />
              </div>
              <span>At least one lowercase letter (a&ndash;z)</span>
            </li>
            <li :class="{ 'is-met': hasNumber }">
              <div class="check-dot">
                <Icon :name="hasNumber ? 'check' : 'circle'" size="12" />
              </div>
              <span>At least one number (0&ndash;9)</span>
            </li>
            <li :class="{ 'is-met': hasSymbol }">
              <div class="check-dot">
                <Icon :name="hasSymbol ? 'check' : 'circle'" size="12" />
              </div>
              <span>At least one special symbol (!@#$%...)</span>
            </li>
            <li :class="{ 'is-met': passwordsMatch === true }">
              <div class="check-dot">
                <Icon :name="passwordsMatch === true ? 'check' : 'circle'" size="12" />
              </div>
              <span>Both password entries match</span>
            </li>
          </ul>
        </div>

        <!-- 2FA Setup Quick Link (Shown after initial password activation is completed) -->
        <div v-if="!props.userSession?.force_password_change" class="panel info-panel mfa-callout">
          <div class="info-panel-top">
            <div class="info-panel-icon mfa-accent">
              <Icon name="key" size="18" />
            </div>
            <div>
              <h3 class="info-panel-title">Two-Factor Authentication</h3>
              <small class="info-panel-sub">RFC 6238 TOTP Security</small>
            </div>
          </div>
          <p class="mfa-desc">
            Pair your account with Google Authenticator, Microsoft Authenticator, or Authy to require a 6-digit code on every sign-in.
          </p>
          <Link href="/workspace/security/mfa" class="btn btn-secondary btn-sm mfa-link-btn">
            <Icon name="shield" size="14" />
            <span>Manage 2FA Protection</span>
          </Link>
        </div>

        <!-- Campus IT Notice -->
        <div class="panel info-panel campus-notice">
          <div class="notice-title-row">
            <Icon name="lock" size="15" />
            <strong>Campus IT Infrastructure Notice</strong>
          </div>
          <p class="notice-body-text">
            Passwords are salted and cryptographically hashed using Argon2id. Once saved, your new credentials immediately synchronize across campus WiFi, laboratory terminals, and course LMS access.
          </p>
        </div>
      </aside>
    </div>
  </PortalLayout>
</template>

<style scoped>
.activation-card {
  margin-bottom: 1.5rem;
  background: linear-gradient(135deg, #072244 0%, #0369a1 100%);
  border: 1px solid rgba(56, 189, 248, 0.35);
  border-radius: 14px;
  padding: 1.35rem 1.5rem;
  color: #ffffff;
  display: flex;
  gap: 1.15rem;
  align-items: flex-start;
  box-shadow: 0 8px 24px rgba(2, 132, 199, 0.16);
}

.activation-icon {
  background: rgba(255, 255, 255, 0.15);
  color: #38bdf8;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 2px;
}

.activation-body {
  flex: 1;
}

.activation-tags {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
  margin-bottom: 0.4rem;
}

.activation-title {
  color: #ffffff;
  font-size: 1.05rem;
  font-weight: 800;
}

.student-id-tag {
  background: rgba(255, 255, 255, 0.2);
  color: #ffffff;
  font-size: 0.76rem;
  font-weight: 750;
  font-family: monospace;
  padding: 0.18rem 0.55rem;
  border-radius: 6px;
}

.required-badge {
  background: #f59e0b;
  color: #041327;
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  padding: 0.18rem 0.55rem;
  border-radius: 6px;
}

.activation-text {
  margin: 0;
  font-size: 0.9rem;
  color: #e0f2fe;
  line-height: 1.6;
}

.security-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
  gap: 1.5rem;
  align-items: start;
}

.panel {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03);
  padding: 1.75rem;
}

.form-panel {
  background: #ffffff;
}

.panel-header-custom {
  margin-bottom: 1.5rem;
  border-bottom: 1px solid #f1f5f9;
  padding-bottom: 1.25rem;
}

.eyebrow-text {
  display: inline-block;
  font-size: 0.74rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #0284c7;
  margin-bottom: 0.25rem;
}

.panel-heading {
  font-size: 1.45rem;
  font-weight: 800;
  color: #0a2540;
  margin: 0 0 0.4rem 0;
  line-height: 1.25;
}

.panel-subtext {
  margin: 0;
  font-size: 0.92rem;
  color: #64748b;
  line-height: 1.55;
}

.password-form-body {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.field-error-notice {
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-left: 4px solid #ef4444;
  border-radius: 8px;
  padding: 0.75rem 1rem;
  color: #991b1b;
  font-size: 0.88rem;
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.form-group-custom {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}

.input-label-custom {
  font-size: 0.88rem;
  font-weight: 700;
  color: #1e293b;
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

.asterisk {
  color: #ef4444;
  font-weight: 800;
}

.input-container-rel {
  position: relative;
  display: flex;
  align-items: center;
}

.text-input-styled {
  width: 100%;
  padding: 0.75rem 2.75rem 0.75rem 1rem;
  border: 1.5px solid #cbd5e1;
  border-radius: 10px;
  background: #ffffff;
  color: #0f172a;
  font-size: 0.95rem;
  font-family: inherit;
  transition: all 0.15s ease;
}

.text-input-styled:focus {
  outline: none;
  border-color: #0284c7;
  box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
}

.password-eye-toggle {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: #94a3b8;
  cursor: pointer;
  padding: 0.25rem;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: color 0.15s ease;
}

.password-eye-toggle:hover {
  color: #0f172a;
}

.match-status-row {
  margin-top: 0.35rem;
  font-size: 0.82rem;
  font-weight: 650;
}

.status-match-good {
  color: #059669;
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

.status-match-bad {
  color: #dc2626;
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

.button-row-custom {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  margin-top: 0.5rem;
  padding-top: 1rem;
  border-top: 1px solid #f1f5f9;
}

.guidelines-col {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.info-panel {
  padding: 1.35rem 1.5rem;
}

.info-panel-top {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.info-panel-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #f0f9ff;
  color: #0284c7;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.info-panel-icon.mfa-accent {
  background: #fef3c7;
  color: #d97706;
}

.info-panel-title {
  margin: 0;
  font-size: 0.98rem;
  font-weight: 800;
  color: #0f172a;
}

.info-panel-sub {
  color: #64748b;
  font-size: 0.78rem;
}

.criteria-checklist {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.criteria-checklist li {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  font-size: 0.86rem;
  color: #64748b;
  transition: color 0.15s ease;
}

.check-dot {
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: #f1f5f9;
  color: #94a3b8;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: all 0.15s ease;
}

.criteria-checklist li.is-met {
  color: #0f172a;
  font-weight: 600;
}

.criteria-checklist li.is-met .check-dot {
  background: #dcfce7;
  color: #16a34a;
}

.mfa-callout {
  background: #fffbeb;
  border-color: #fef3c7;
}

.mfa-desc {
  margin: 0 0 1rem 0;
  font-size: 0.86rem;
  color: #92400e;
  line-height: 1.55;
}

.mfa-link-btn {
  width: 100%;
  justify-content: center;
}

.campus-notice {
  background: #f8fafc;
  border-color: #e2e8f0;
}

.notice-title-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  color: #334155;
  font-size: 0.88rem;
  margin-bottom: 0.5rem;
}

.notice-body-text {
  margin: 0;
  font-size: 0.84rem;
  color: #64748b;
  line-height: 1.55;
}

@media (max-width: 960px) {
  .security-grid {
    grid-template-columns: 1fr;
  }
}
</style>
