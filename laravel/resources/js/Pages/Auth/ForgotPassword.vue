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
  resetStatus?: string | null;
}>();

const form = useForm({
  email: '',
});

function submitForgotPassword() {
  form.post('/forgot-password', {
    preserveScroll: true,
  });
}
</script>

<template>
  <PublicLayout>
    <Head title="Forgot Password | SmartEdge Tech Academy" />

    <section class="section">
      <div class="container" style="max-width:580px; margin:0 auto;">
        <form class="form-card textile-card" @submit.prevent="submitForgotPassword">
          <FlashAlert :flash="props.flash" />

          <span class="eyebrow">Self-Service Account Recovery</span>
          <h1 style="color:var(--navy); font-weight:800; margin:0.35rem 0 0.2rem;">
            Forgot Your Password?
          </h1>
          <p style="color:var(--muted); font-size:0.92rem; line-height:1.6; margin-bottom:1.25rem;">
            Enter your SmartEdge login email, registered personal email, or Student Index Number below. We will send a signed 60-minute recovery link to your registered personal/recovery email on file.
          </p>

          <div v-if="props.resetStatus || form.recentlySuccessful" class="notice notice-success" style="margin-bottom:1rem">
            <Icon name="check" style="margin-right:6px;" />
            <strong>Recovery Link Dispatched:</strong> {{ props.resetStatus || 'Check your email inbox for the password reset instructions.' }}
          </div>

          <div v-if="form.errors.email" class="notice notice-error" style="margin-bottom:1rem">
            <Icon name="alert-triangle" style="margin-right:6px;" />
            {{ form.errors.email }}
          </div>

          <div class="form-grid">
            <label class="full">
              Login Email, Personal Recovery Email, or Student Index Number *
              <input
                v-model="form.email"
                class="input"
                type="text"
                placeholder="e.g. name@smartedgetech-academy.net, personal@gmail.com, or SEA-26-SWE-0096"
                required
                autocomplete="username"
              >
            </label>
          </div>

          <div class="btn-row" style="margin-top:1.5rem">
            <button class="btn btn-primary" type="submit" :disabled="form.processing">
              <Icon name="mail" style="margin-right:6px;" />
              {{ form.processing ? 'Dispatching Link...' : 'Send Password Reset Link' }}
            </button>
            <Link class="btn btn-secondary" href="/login">
              &larr; Back to Sign In
            </Link>
          </div>
        </form>
      </div>
    </section>
  </PublicLayout>
</template>

