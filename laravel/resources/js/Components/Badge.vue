<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
  defineProps<{
    type?: string;
    class?: string;
  }>(),
  {
    type: 'new',
    class: '',
  }
);

const badgeClass = computed(() => {
  const t = (props.type || '').toLowerCase();
  switch (t) {
    case 'approved':
    case 'paid':
    case 'cleared':
    case 'success':
    case 'active':
    case 'online':
      return 'badge-approved';
    case 'review':
    case 'part_payment':
    case 'partial':
    case 'pending':
    case 'warning':
    case 'assigned':
      return 'badge-review';
    case 'denied':
    case 'failed':
    case 'blocked':
    case 'error':
    case 'inactive':
    case 'urgent':
    case 'critical':
      return 'badge-denied';
    case 'info':
    case 'new':
    case 'under-review':
      return 'badge-new';
    default:
      return 'badge-normal';
  }
});
</script>

<template>
  <span :class="['badge', badgeClass, props.class]">
    <slot />
  </span>
</template>

