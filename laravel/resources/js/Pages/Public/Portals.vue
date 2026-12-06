<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import type { DepartmentItem } from '@/types';

interface JourneyCard {
  title: string;
  copy?: string;
  text?: string;
  href?: string;
  cta?: string;
}

const props = defineProps<{
  groupedDepartments?: Record<string, DepartmentItem[]>;
  journeyCards?: JourneyCard[];
  contact?: Record<string, any>;
}>();
</script>

<template>
  <PublicLayout>
    <Head title="Department Services &amp; Portals | SmartEdge Tech Academy" />

    <section class="page-banner">
      <div class="container">
        <span class="eyebrow">Academy Directory &amp; Portals</span>
        <h1>Student Journey Support &amp; Authorized Portal Access</h1>
        <p>Learn how SmartEdge departments support learners from admissions through career placement. Internal queues, staff registers and case actions require authorized sign-in.</p>
        <div class="btn-row" style="margin-top:1rem">
          <Link class="btn btn-primary" href="/portal-student">
            <Icon name="graduation-cap" style="margin-right:6px;" /> Student Portal
          </Link>
          <Link class="btn btn-secondary" href="/portal-instructor">
            <Icon name="book" style="margin-right:6px;" /> Instructor Portal
          </Link>
          <Link class="btn btn-secondary" href="/portal-management">
            <Icon name="shield" style="margin-right:6px;" /> Staff &amp; Leadership Sign In
          </Link>
        </div>
      </div>
    </section>

    <!-- Student Journey Cards -->
    <section class="section">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">How Services Connect</span>
            <h2>Your SmartEdge Learner Journey</h2>
          </div>
          <Link class="btn btn-blue" href="/apply">
            <Icon name="file-text" style="margin-right:6px;" /> Apply for admission
          </Link>
        </div>
        <div class="grid-3">
          <article
            v-for="(stage, idx) in (props.journeyCards || [])"
            :key="stage.title"
            class="card textile-card"
          >
            <Badge type="new">{{ String(idx + 1).padStart(2, '0') }}</Badge>
            <h3 style="margin-top:.55rem">{{ stage.title }}</h3>
            <p>{{ stage.copy || stage.text }}</p>
            <div v-if="stage.href" style="margin-top:auto; padding-top:0.75rem;">
              <Link class="btn btn-secondary btn-sm" :href="stage.href">
                {{ stage.cta || 'Learn more' }} &rarr;
              </Link>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- Institutional Units & Department Directory -->
    <section class="section">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">22 Institutional Units</span>
            <h2>Department directory and authorized staff entry</h2>
            <p>Public visitors can review each unit's mission and lead role. Operational metrics and case queues are visible only after authorized sign-in.</p>
          </div>
        </div>

        <div
          v-for="(items, category) in (props.groupedDepartments || {})"
          :key="category"
          class="section"
          style="padding-top:1.2rem; padding-bottom:1.2rem;"
        >
          <div class="section-head">
            <div>
              <span class="eyebrow">{{ category }}</span>
              <h2>{{ category }} Services</h2>
            </div>
            <Badge type="approved">{{ items.length }} units</Badge>
          </div>

          <div class="department-grid">
            <article
              v-for="d in items"
              :key="d.slug"
              class="portal-card textile-card"
            >
              <img
                class="portal-card-image"
                loading="lazy"
                :src="`/assets/images/${d.image || 'academic-affairs-2026.webp'}`"
                :alt="d.name"
              >
              <Badge type="approved">{{ d.category }}</Badge>
              <h3>{{ d.name }}</h3>
              <p>{{ d.mission }}</p>
              <div class="portal-meta">
                <span>{{ d.leadPosition }}</span>
              </div>
              <Link
                class="btn btn-blue"
                :href="`/portal-management?department=${encodeURIComponent(d.slug)}`"
              >
                <Icon name="lock" style="margin-right:6px;" /> Authorized staff sign in
              </Link>
            </article>
          </div>
        </div>
      </div>
    </section>
  </PublicLayout>
</template>

