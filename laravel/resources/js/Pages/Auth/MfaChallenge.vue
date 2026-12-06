<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Icon from '@/Components/Icon.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

const props = defineProps<{
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const form = useForm({
  code: '',
});

function submitChallenge() {
  form.post('/mfa-challenge', {
    preserveScroll: true,
  });
}
</script>

<template>
  <PublicLayout>
    <Head title="Two-Factor Verification | SmartEdge Tech Academy" />

    <section class="section">
      <div class="container" style="max-width:540px; margin:0 auto;">
        <form class="form-card textile-card" @submit.prevent="submitChallenge">
          <FlashAlert :flash="props.flash" />

          <span class="eyebrow">Two-Factor Authentication (RFC 6238 TOTP)</span>
          <h1 style="color:var(--navy); font-weight:800; margin:0.35rem 0 0.2rem;">
            Verify Your Identity
          </h1>
          <p style="color:var(--muted); font-size:0.92rem; line-height:1.6; margin-bottom:1.25rem;">
            Open your Authenticator App (Google Authenticator, Microsoft Authenticator, or Authy) and enter the 6-digit rolling verification code—or enter one of your 8-character recovery backup codes.
          </p>

          <div v-if="form.errors.code" class="notice notice-error" style="margin-bottom:1rem">
            <Icon name="alert-triangle" style="margin-right:6px;" />
            {{ form.errors.code }}
          </div>

          <div class="form-grid">
            <label class="full">
              6-Digit Authenticator Code (or Recovery Key) *
              <input
                v-model="form.code"
                class="input"
                type="text"
                placeholder="e.g. 482910 or A4F9-82C1"
                required
                autofocus
                autocomplete="one-time-code"
                style="font-family:monospace; font-size:1.25rem; letter-spacing:2px; text-align:center;"
              >
            </label>
          </div>

          <div class="btn-row" style="margin-top:1.5rem">
            <button class="btn btn-primary" type="submit" :disabled="form.processing">
              <Icon name="shield-check" style="margin-right:6px;" />
              {{ form.processing ? 'Verifying...' : 'Verify & Complete Sign In' }}
            </button>
            <Link class="btn btn-secondary" href="/login">
              Cancel
            </Link>
          </div>
        </form>
      </div>
    </section>
  </PublicLayout>
</template>

