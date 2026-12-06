<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppHeader from '../Components/AppHeader.vue';
import AppFooter from '../Components/AppFooter.vue';
import FlashAlert from '../Components/FlashAlert.vue';
import PwaInstallBanner from '../Components/PwaInstallBanner.vue';
import CookieConsent from '../Components/CookieConsent.vue';
import type { PageProps } from '../types';

defineProps<{
  title?: string;
  activeNav?: string;
}>();

const page = usePage<PageProps>();
</script>

<template>
  <div class="public-shell">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <AppHeader :active-nav="activeNav" />

    <!-- Floating Flash Alert Overlay (Overlays on top of the hero/background instead of pushing content down) -->
    <div
      v-if="page.props.flash?.success || page.props.flash?.error"
      class="public-flash-overlay-container"
    >
      <div class="public-flash-overlay-inner">
        <FlashAlert :flash="page.props.flash" overlay />
      </div>
    </div>

    <main id="main-content">
      <slot />
    </main>

    <AppFooter :contact="page.props.siteContact" />

    <!-- Progressive Web App Installation Prompt -->
    <PwaInstallBanner />

    <!-- Institutional Cookie & Privacy Consent -->
    <CookieConsent />
  </div>
</template>

<style scoped>
.public-flash-overlay-container {
  position: fixed;
  top: 76px;
  left: 0;
  right: 0;
  display: flex;
  justify-content: center;
  z-index: 1000;
  pointer-events: none;
  padding: 0 1rem;
}

.public-flash-overlay-inner {
  pointer-events: auto;
  width: 100%;
  max-width: 680px;
  animation: flashOverlaySlideIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes flashOverlaySlideIn {
  0% {
    opacity: 0;
    transform: translateY(-16px) scale(0.97);
  }
  100% {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@media (max-width: 640px) {
  .public-flash-overlay-container {
    top: 64px;
    padding: 0 0.75rem;
  }
}
</style>
