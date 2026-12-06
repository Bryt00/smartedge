<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Icon from '@/Components/Icon.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

const props = defineProps<{
  token: string;
  email: string;
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const form = useForm({
  token: props.token,
  email: props.email || '',
  password: '',
  password_confirmation: '',
});

function submitReset() {
  form.post('/reset-password', {
    preserveScroll: true,
  });
}
</script>

<template>
  <PublicLayout>
    <Head title="Reset Password | SmartEdge Tech Academy" />

    <section class="section">
      <div class="container" style="max-width:600px; margin:0 auto;">
        <form class="form-card textile-card" @submit.prevent="submitReset">
          <FlashAlert :flash="props.flash" />

          <span class="eyebrow">Cryptographic Password Reset</span>
          <h1 style="color:var(--navy); font-weight:800; margin:0.35rem 0 0.2rem;">
            Create a New Password
          </h1>
          <p style="color:var(--muted); font-size:0.92rem; line-height:1.6; margin-bottom:1.25rem;">
            Choose a strong new password with at least 12 characters. Once saved, this recovery token will be permanently invalidated.
          </p>

          <div v-if="form.errors.email" class="notice notice-error" style="margin-bottom:1rem">
            <Icon name="alert-triangle" style="margin-right:6px;" />
            {{ form.errors.email }}
          </div>
          <div v-if="form.errors.password" class="notice notice-error" style="margin-bottom:1rem">
            <Icon name="alert-triangle" style="margin-right:6px;" />
            {{ form.errors.password }}
          </div>

          <div class="form-grid">
            <label class="full">
              Institutional Email Address *
              <input
                v-model="form.email"
                class="input"
                type="email"
                required
                autocomplete="email"
              >
            </label>

            <label class="full">
              New Password (minimum 12 characters) *
              <input
                v-model="form.password"
                class="input"
                type="password"
                minlength="12"
                required
                autocomplete="new-password"
              >
            </label>

            <label class="full">
              Confirm New Password *
              <input
                v-model="form.password_confirmation"
                class="input"
                type="password"
                minlength="12"
                required
                autocomplete="new-password"
              >
            </label>
          </div>

          <div class="btn-row" style="margin-top:1.5rem">
            <button class="btn btn-primary" type="submit" :disabled="form.processing">
              <Icon name="check" style="margin-right:6px;" />
              {{ form.processing ? 'Updating Password...' : 'Reset Password & Sign In' }}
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

