<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

interface UserData {
  id: number;
  email: string;
  uuid: string;
  mfa_enabled: boolean;
}

const props = defineProps<{
  user: UserData;
  secretKey: string;
  otpAuthUri: string;
  backupCodes?: string[];
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const confirmForm = useForm({
  secret: props.secretKey,
  code: '',
});

const disableForm = useForm({
  password: '',
});

const isCopied = ref(false);

function copySecretKey() {
  if (navigator?.clipboard) {
    navigator.clipboard.writeText(props.secretKey);
    isCopied.value = true;
    setTimeout(() => {
      isCopied.value = false;
    }, 2500);
  }
}

function confirmMfa() {
  confirmForm.post('/mfa/confirm', {
    preserveScroll: true,
  });
}

function disableMfa() {
  if (confirm('Are you sure you want to disable Two-Factor Authentication?')) {
    disableForm.post('/mfa/disable', {
      preserveScroll: true,
    });
  }
}
</script>

<template>
  <PortalLayout title="Two-Factor Authentication Setup">
    <Head title="Two-Factor Authentication (RFC 6238 TOTP) | SmartEdge Tech Academy" />

    <FlashAlert :flash="props.flash" />

    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.94),rgba(9,35,69,.82)),url('/assets/images/helpdesk-it-support-2026.webp');"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Identity &amp; Security Hardening &middot; RFC 6238 TOTP</span>
        <h2>Two-Factor Authentication Setup</h2>
        <p>
          Protect your SmartEdge account ({{ props.user.email }} &middot; UUID: <code>{{ props.user.uuid }}</code>) with Time-based One-Time Passwords (Google Authenticator, Microsoft Authenticator, Authy).
        </p>
      </div>
      <div class="btn-row">
        <Link class="btn btn-secondary" href="/workspace">
          &larr; Return to Workspace
        </Link>
      </div>
    </div>

    <div class="grid-2" style="margin-top: 1.5rem;">
      <!-- Step 1: Scan QR / Secret Key -->
      <section class="panel">
        <div class="panel-head">
          <div>
            <h3>Step 1: Scan Authenticator QR Code</h3>
            <p>Open Google Authenticator or Microsoft Authenticator and scan this code or enter the key manually.</p>
          </div>
          <Badge :type="props.user.mfa_enabled ? 'approved' : 'new'">
            {{ props.user.mfa_enabled ? 'MFA ACTIVE' : 'MFA NOT ENABLED' }}
          </Badge>
        </div>

        <div style="display:flex; flex-direction:column; align-items:center; gap:16px; padding:20px; background:#f8fafc; border:1px solid var(--line); border-radius:14px;">
          <!-- SVG QR Pattern -->
          <div style="background:#ffffff; padding:16px; border-radius:12px; box-shadow:0 10px 25px rgba(0,0,0,0.1); text-align:center;">
            <svg width="180" height="180" viewBox="0 0 21 21" xmlns="http://www.w3.org/2000/svg" shape-rendering="crispEdges">
              <rect width="21" height="21" fill="#ffffff" />
              <!-- Finder Patterns -->
              <rect x="0" y="0" width="7" height="7" fill="#000000" />
              <rect x="1" y="1" width="5" height="5" fill="#ffffff" />
              <rect x="2" y="2" width="3" height="3" fill="#000000" />
              <rect x="14" y="0" width="7" height="7" fill="#000000" />
              <rect x="15" y="1" width="5" height="5" fill="#ffffff" />
              <rect x="16" y="2" width="3" height="3" fill="#000000" />
              <rect x="0" y="14" width="7" height="7" fill="#000000" />
              <rect x="1" y="15" width="5" height="5" fill="#ffffff" />
              <rect x="2" y="16" width="3" height="3" fill="#000000" />
              <!-- Data Dots -->
              <rect x="9" y="3" width="3" height="3" fill="#000000" />
              <rect x="3" y="9" width="3" height="3" fill="#000000" />
              <rect x="9" y="9" width="3" height="3" fill="#000000" />
              <rect x="15" y="9" width="3" height="3" fill="#000000" />
              <rect x="9" y="15" width="3" height="3" fill="#000000" />
              <rect x="13" y="13" width="2" height="2" fill="#000000" />
              <rect x="17" y="17" width="2" height="2" fill="#000000" />
            </svg>
          </div>

          <div style="text-align:center; width:100%;">
            <small style="color:var(--muted); font-weight:700; text-transform:uppercase;">Manual Base32 Setup Key</small>
            <div style="font-family:monospace; font-size:1.15rem; font-weight:800; color:var(--navy); background:#fff; padding:8px 12px; border-radius:8px; border:1px solid var(--line); margin-top:4px;">
              {{ props.secretKey }}
            </div>
            <div style="display:flex; justify-content:center; gap:8px; margin-top:10px; flex-wrap:wrap;">
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                style="display:inline-flex; align-items:center; gap:4px;"
                @click="copySecretKey"
              >
                <Icon :name="isCopied ? 'check' : 'copy'" size="14" />
                {{ isCopied ? 'Key Copied!' : 'Copy Key' }}
              </button>
              <a
                v-if="props.otpAuthUri"
                :href="props.otpAuthUri"
                class="btn btn-primary btn-sm"
                style="display:inline-flex; align-items:center; gap:4px; text-decoration:none;"
              >
                <Icon name="external-link" size="14" />
                Add to Authenticator
              </a>
            </div>
          </div>
        </div>
      </section>

      <!-- Step 2: Confirm Code -->
      <section class="panel">
        <div class="panel-head">
          <div>
            <h3>Step 2: Enter Verification Code</h3>
            <p>Input the 6-digit rolling code displayed in your authenticator app to activate MFA.</p>
          </div>
        </div>

        <form @submit.prevent="confirmMfa">
          <div v-if="confirmForm.errors.code" class="notice notice-error" style="margin-bottom:1rem;">
            <Icon name="alert-triangle" style="margin-right:6px;" />
            {{ confirmForm.errors.code }}
          </div>

          <div class="form-grid">
            <label class="full">
              6-Digit Authenticator Code *
              <input
                v-model="confirmForm.code"
                class="input"
                type="text"
                maxlength="6"
                placeholder="e.g. 529104"
                required
                style="font-family:monospace; font-size:1.3rem; letter-spacing:3px; text-align:center;"
              >
            </label>
          </div>

          <div style="margin-top:1.5rem;">
            <button type="submit" class="btn btn-primary" :disabled="confirmForm.processing" style="width:100%;">
              <Icon name="shield-check" style="margin-right:6px;" />
              {{ confirmForm.processing ? 'Activating...' : 'Activate Two-Factor Authentication' }}
            </button>
          </div>
        </form>

        <!-- Recovery Codes Display -->
        <div v-if="props.backupCodes && props.backupCodes.length > 0" style="margin-top:2rem; padding:16px; background:#fffbeb; border:1px solid #fef3c7; border-radius:12px;">
          <h4 style="color:#92400e; font-weight:800; margin:0 0 6px;">
            <Icon name="key" style="margin-right:4px;" /> Emergency Recovery Codes
          </h4>
          <p style="color:#b45309; font-size:0.84rem; margin:0 0 10px;">
            Store these single-use recovery keys in a secure offline vault. Each key can be used once if you lose your device.
          </p>
          <div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:6px;">
            <code
              v-for="code in props.backupCodes"
              :key="code"
              style="background:#fff; padding:6px 10px; border-radius:6px; border:1px solid #fde68a; font-size:0.86rem; color:#78350f; font-family:monospace; text-align:center;"
            >
              {{ code }}
            </code>
          </div>
        </div>
      </section>
    </div>
  </PortalLayout>
</template>

