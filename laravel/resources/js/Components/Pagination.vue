<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

interface PaginationLink {
  url: string | null;
  label: string;
  active: boolean;
}

const props = defineProps<{
  links: PaginationLink[];
  from?: number | null;
  to?: number | null;
  total?: number | null;
}>();

function formatLabel(label: string): string {
  if (label.includes('Previous') || label.includes('&laquo;')) {
    return '‹ Previous';
  }
  if (label.includes('Next') || label.includes('&raquo;')) {
    return 'Next ›';
  }
  return label;
}
</script>

<template>
  <div v-if="props.links && props.links.length > 3" class="pagination-wrapper">
    <div v-if="props.total !== undefined && props.total !== null" class="pagination-summary">
      Showing <strong>{{ props.from ?? 0 }}</strong> to <strong>{{ props.to ?? 0 }}</strong> of <strong>{{ props.total }}</strong> entries
    </div>

    <nav class="pagination-nav" aria-label="Table navigation">
      <template v-for="(link, idx) in props.links" :key="idx">
        <span
          v-if="!link.url"
          class="page-link disabled"
          :class="{ 'is-ellipsis': link.label === '...' }"
        >
          {{ formatLabel(link.label) }}
        </span>
        <Link
          v-else
          :href="link.url"
          class="page-link"
          :class="{ active: link.active }"
          preserve-scroll
        >
          {{ formatLabel(link.label) }}
        </Link>
      </template>
    </nav>
  </div>
</template>

<style scoped>
.pagination-wrapper {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 1rem;
  padding: 1rem 0 0.5rem;
  margin-top: 1rem;
  border-top: 1px solid var(--line, #e2e8f0);
}

.pagination-summary {
  font-size: 0.85rem;
  color: #64748b;
}

.pagination-summary strong {
  color: #0f172a;
}

.pagination-nav {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  flex-wrap: wrap;
}

.page-link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 2.2rem;
  height: 2.2rem;
  padding: 0 0.65rem;
  font-size: 0.85rem;
  font-weight: 600;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #1e293b;
  text-decoration: none;
  transition: all 0.15s ease;
  user-select: none;
}

.page-link:hover:not(.disabled):not(.active) {
  background: #f1f5f9;
  border-color: #94a3b8;
  color: #0284c7;
}

.page-link.active {
  background: #0284c7;
  border-color: #0284c7;
  color: #ffffff;
  box-shadow: 0 2px 4px rgba(2, 132, 199, 0.25);
  font-weight: 700;
}

.page-link.disabled {
  background: #f8fafc;
  border-color: #e2e8f0;
  color: #94a3b8;
  cursor: not-allowed;
}

.page-link.is-ellipsis {
  border-color: transparent;
  background: transparent;
}
</style>

