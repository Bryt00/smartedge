<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import Icon from './Icon.vue';
import Badge from './Badge.vue';
import type { Announcement } from '../types';

defineProps<{
  announcements?: Announcement[];
}>();

function dismiss(id: number) {
  router.post(`/workspace/announcements/${id}/dismiss`, {}, { preserveScroll: true });
}
</script>

<template>
  <div v-if="announcements && announcements.length > 0" style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 1.5rem;">
    <div
      v-for="a in announcements"
      :key="a.id"
      :style="`background: ${a.priority === 'critical' ? '#fef2f2' : a.priority === 'urgent' ? '#fffbeb' : '#f0f9ff'}; border: 1px solid ${a.priority === 'critical' ? 'rgba(239,68,68,0.25)' : a.priority === 'urgent' ? 'rgba(245,158,11,0.25)' : 'rgba(2,132,199,0.25)'}; border-left: 4px solid ${a.priority === 'critical' ? '#ef4444' : a.priority === 'urgent' ? '#f59e0b' : '#0284c7'}; border-radius: 10px; padding: 14px 18px; display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; box-shadow: 0 2px 8px rgba(6,28,57,0.06);`"
    >
      <div style="flex: 1;">
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
          <Badge :type="a.priority === 'critical' ? 'denied' : a.priority === 'urgent' ? 'review' : 'new'" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 800;">
            <Icon :name="a.priority === 'critical' ? 'alert-circle' : a.priority === 'urgent' ? 'alert-triangle' : 'megaphone'" size="13" style="margin-right: 3px;" />
            {{ a.priority }}
          </Badge>

          <Badge v-if="a.target_audience === 'all'" type="normal" style="font-size: 0.72rem;">
            <Icon name="globe" size="13" style="margin-right: 3px;" /> Sitewide
          </Badge>
          <Badge v-else-if="a.target_audience === 'program' && a.targetProgram" type="new" style="font-size: 0.72rem;">
            <Icon name="graduation-cap" size="13" style="margin-right: 3px;" /> {{ a.targetProgram.name }}
          </Badge>
          <Badge v-else-if="a.target_audience === 'cohort' && a.target_cohort" type="new" style="font-size: 0.72rem;">
            <Icon name="calendar" size="13" style="margin-right: 3px;" /> Cohort: {{ a.target_cohort }}
          </Badge>
          <Badge v-else-if="a.target_audience === 'staff'" type="review" style="font-size: 0.72rem;">
            <Icon name="shield" size="13" style="margin-right: 3px;" /> Staff Only
          </Badge>

          <strong :style="`color: ${a.priority === 'critical' ? '#991b1b' : a.priority === 'urgent' ? '#92400e' : '#0369a1'}; font-size: 0.96rem; font-weight: 700;`">
            {{ a.title }}
          </strong>
          <small :style="`color: ${a.priority === 'critical' ? '#b91c1c' : a.priority === 'urgent' ? '#b45309' : '#0284c7'}; font-size: 0.76rem;`">
            &middot; {{ a.author?.full_name || 'Administration' }} &middot; {{ a.created_at }}
          </small>
        </div>
        <div :style="`color: ${a.priority === 'critical' ? '#7f1d1d' : a.priority === 'urgent' ? '#78350f' : '#0c4a6e'}; font-size: 0.88rem; line-height: 1.55; white-space: pre-line;`">
          {{ a.body }}
        </div>
      </div>

      <button
        type="button"
        class="btn btn-secondary btn-sm"
        title="Dismiss announcement"
        style="font-size: 0.75rem; padding: 4px 8px; opacity: 0.85; border-radius: 6px;"
        @click="dismiss(a.id)"
      >
        <Icon name="x" size="12" style="margin-right: 2px;" /> Dismiss
      </button>
    </div>
  </div>
</template>

