<script setup lang="ts">
import Icon from './Icon.vue';
import Badge from './Badge.vue';
import type { StatItem, BadgeType } from '../types';

defineProps<{
  stats: StatItem[];
}>();

function getIcon(s: StatItem): string {
  if (Array.isArray(s)) return s[0] || 'grid';
  return s.icon || 'grid';
}

function getValue(s: StatItem): string | number {
  if (Array.isArray(s)) return s[1] ?? 0;
  return s.value ?? 0;
}

function getLabel(s: StatItem): string {
  if (Array.isArray(s)) return s[2] ?? '';
  return s.label ?? '';
}

function getSubtext(s: StatItem): string | undefined {
  if (Array.isArray(s)) return s[3];
  return s.subtext;
}

function getBadgeType(s: StatItem): BadgeType {
  if (Array.isArray(s)) {
    const raw = (s[4] || 'new').replace(/^badge-/, '');
    return (raw as BadgeType) || 'new';
  }
  return s.type || 'new';
}
</script>

<template>
  <div class="stats-grid">
    <article v-for="(stat, idx) in stats" :key="idx" class="stat-card textile-card">
      <div class="stat-head">
        <span class="stat-icon" aria-hidden="true">
          <Icon :name="getIcon(stat)" size="26" />
        </span>
        <Badge v-if="getSubtext(stat)" :type="getBadgeType(stat)">
          {{ getSubtext(stat) }}
        </Badge>
      </div>
      <div class="stat-value">{{ getValue(stat) }}</div>
      <div class="stat-label">{{ getLabel(stat) }}</div>
    </article>
  </div>
</template>
