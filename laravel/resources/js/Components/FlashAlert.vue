<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import Icon from './Icon.vue';

const props = withDefaults(
  defineProps<{
    flash?: {
      success?: string | null;
      error?: string | null;
      reference?: string | null;
    };
    dismissible?: boolean;
    autoDismiss?: boolean;
    autoDismissSeconds?: number;
    overlay?: boolean;
  }>(),
  {
    dismissible: true,
    autoDismiss: true,
    autoDismissSeconds: 8,
    overlay: false,
  }
);

const isDismissed = ref(false);
let dismissTimer: any = null;

const hasFlash = computed(() => {
  return !isDismissed.value && Boolean(props.flash?.success || props.flash?.error);
});

function dismiss() {
  isDismissed.value = true;
  if (dismissTimer) {
    clearTimeout(dismissTimer);
    dismissTimer = null;
  }
}

watch(
  () => [props.flash?.success, props.flash?.error],
  () => {
    isDismissed.value = false;
    setupAutoDismiss();
  }
);

function setupAutoDismiss() {
  if (dismissTimer) {
    clearTimeout(dismissTimer);
    dismissTimer = null;
  }
  if (props.autoDismiss && (props.flash?.success || props.flash?.error)) {
    dismissTimer = setTimeout(() => {
      isDismissed.value = true;
    }, props.autoDismissSeconds * 1000);
  }
}

onMounted(() => {
  setupAutoDismiss();
});
</script>

<template>
  <transition name="flash-fade">
    <div
      v-if="hasFlash"
      class="flash-alert-root"
      :class="{ 'flash-overlay-mode': overlay }"
    >
      <!-- Success Banner -->
      <div
        v-if="props.flash?.success"
        class="flash-card flash-success"
      >
        <div class="flash-body">
          <div class="flash-icon-box success-icon">
            <Icon name="check" size="18" />
          </div>
          <div class="flash-content">
            <strong class="flash-title">
              Operation Successful
            </strong>
            <span class="flash-text">
              {{ props.flash.success }}
            </span>
            <div v-if="props.flash.reference" class="flash-reference">
              Tracking Reference: <strong class="ref-code">{{ props.flash.reference }}</strong>
            </div>
          </div>
        </div>
        <button
          v-if="dismissible"
          type="button"
          class="flash-close-btn"
          aria-label="Dismiss message"
          title="Dismiss"
          @click="dismiss"
        >
          <Icon name="x" size="16" />
        </button>
      </div>

      <!-- Error Banner -->
      <div
        v-if="props.flash?.error"
        class="flash-card flash-error"
      >
        <div class="flash-body">
          <div class="flash-icon-box error-icon">
            <Icon name="alert-triangle" size="18" />
          </div>
          <div class="flash-content">
            <strong class="flash-title error-title">
              Attention Required
            </strong>
            <span class="flash-text error-text">
              {{ props.flash.error }}
            </span>
          </div>
        </div>
        <button
          v-if="dismissible"
          type="button"
          class="flash-close-btn"
          aria-label="Dismiss message"
          title="Dismiss"
          @click="dismiss"
        >
          <Icon name="x" size="16" />
        </button>
      </div>
    </div>
  </transition>
</template>

<style scoped>
.flash-alert-root {
  width: 100%;
}

.flash-overlay-mode {
  border-radius: 14px;
}

.flash-card {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 18px;
  border-radius: 12px;
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  transition: all 0.25s ease;
  box-sizing: border-box;
}

.flash-success {
  background: rgba(240, 253, 244, 0.96);
  border: 1px solid rgba(34, 197, 94, 0.35);
  border-left: 5px solid #16a34a;
  color: #14532d;
  box-shadow: 0 12px 30px -4px rgba(22, 163, 74, 0.22), 0 4px 12px rgba(0, 0, 0, 0.12);
}

.flash-error {
  background: rgba(254, 242, 242, 0.96);
  border: 1px solid rgba(239, 68, 68, 0.35);
  border-left: 5px solid #dc2626;
  color: #7f1d1d;
  box-shadow: 0 12px 30px -4px rgba(220, 38, 38, 0.22), 0 4px 12px rgba(0, 0, 0, 0.12);
}

.flash-body {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  flex: 1;
}

.flash-icon-box {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 2px;
}

.success-icon {
  background: #dcfce7;
  color: #15803d;
}

.error-icon {
  background: #fee2e2;
  color: #b91c1c;
}

.flash-content {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.flash-title {
  font-size: 0.92rem;
  font-weight: 800;
  color: #15803d;
  line-height: 1.25;
}

.error-title {
  color: #b91c1c;
}

.flash-text {
  font-size: 0.86rem;
  line-height: 1.45;
  color: #166534;
}

.error-text {
  color: #991b1b;
}

.flash-reference {
  margin-top: 4px;
  font-size: 0.8rem;
  color: #166534;
}

.ref-code {
  font-family: monospace;
  background: #dcfce7;
  padding: 1px 5px;
  border-radius: 4px;
  color: #065f46;
}

.flash-close-btn {
  background: transparent;
  border: none;
  cursor: pointer;
  color: #64748b;
  padding: 6px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s ease;
  flex-shrink: 0;
}

.flash-close-btn:hover {
  background: rgba(0, 0, 0, 0.08);
  color: #0f172a;
}

.flash-fade-enter-active,
.flash-fade-leave-active {
  transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}

.flash-fade-enter-from,
.flash-fade-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
</style>
