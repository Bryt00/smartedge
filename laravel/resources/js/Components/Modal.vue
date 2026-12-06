<script setup lang="ts">
import Icon from './Icon.vue';

const props = withDefaults(
  defineProps<{
    show?: boolean;
    title?: string;
    maxWidth?: string;
  }>(),
  {
    show: false,
    title: '',
    maxWidth: '680px',
  }
);

const emit = defineEmits<{
  (e: 'close'): void;
}>();
</script>

<template>
  <div v-if="props.show" class="modal open" role="dialog" aria-modal="true" @click.self="emit('close')">
    <div class="modal-card" :style="`max-width: ${props.maxWidth};`">
      <div class="modal-head">
        <h3 style="margin: 0; color: var(--navy); font-weight: 800;">
          {{ props.title }}
        </h3>
        <button type="button" class="btn btn-secondary btn-sm" aria-label="Close dialog" @click="emit('close')">
          <Icon name="x" :size="16" />
        </button>
      </div>
      <div class="modal-body">
        <slot />
      </div>
    </div>
  </div>
</template>
