<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';

interface LmsActivityItem {
  id?: number;
  type: string;
  courseCode: string;
  courseTitle?: string;
  title: string;
  dueAt: string;
  cutoffPolicy: string;
  statusLabel: string;
  badgeClass: string;
  scoreText: string;
  actionUrl?: string;
}

const props = defineProps<{
  studentProfile?: any;
  lmsActivities?: LmsActivityItem[];
}>();

const allActivities = computed(() => props.lmsActivities || []);

const activeFilter = ref<'all' | 'quiz' | 'dropbox' | 'pending' | 'completed'>('all');
const searchQuery = ref('');

const filteredActivities = computed(() => {
  let list = allActivities.value;

  if (activeFilter.value === 'quiz') {
    list = list.filter(a => a.type.toLowerCase().includes('quiz'));
  } else if (activeFilter.value === 'dropbox') {
    list = list.filter(a => a.type.toLowerCase().includes('dropbox'));
  } else if (activeFilter.value === 'pending') {
    list = list.filter(a => ['pending', 'past due'].includes(a.statusLabel.toLowerCase()));
  } else if (activeFilter.value === 'completed') {
    list = list.filter(a => ['completed', 'reviewed', 'graded', 'submitted'].includes(a.statusLabel.toLowerCase()));
  }

  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase();
    list = list.filter(a =>
      a.title.toLowerCase().includes(q) ||
      a.courseCode.toLowerCase().includes(q) ||
      (a.courseTitle && a.courseTitle.toLowerCase().includes(q))
    );
  }

  return list;
});

const quizCount = computed(() => allActivities.value.filter(a => a.type.toLowerCase().includes('quiz')).length);
const dropboxCount = computed(() => allActivities.value.filter(a => a.type.toLowerCase().includes('dropbox')).length);
const completedCount = computed(() =>
  allActivities.value.filter(a => ['completed', 'reviewed', 'graded', 'submitted'].includes(a.statusLabel.toLowerCase())).length
);
</script>

<template>
  <PortalLayout
    :page-header-title="'Practical Quizzes & Capstones'"
    page-header-subtitle="Paynesville Main Campus · Milestone dropboxes, time-bound quizzes, and lab deliverables"
    active-sidebar="activities"
  >
    <Head title="Quizzes &amp; Capstones | SmartEdge Tech Academy" />

    <!-- Hero Header -->
    <div
      class="panel"
      style="background: linear-gradient(135deg, rgba(4, 19, 39, 0.95), rgba(9, 35, 69, 0.88)), url('/assets/images/campus-life-student-services-2026.webp'); background-size: cover; background-position: center; border-radius: 20px; padding: 2rem; margin-bottom: 1.75rem; color: #fff;"
    >
      <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1.5rem;">
        <div>
          <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 0.5rem;">
            <span style="background: rgba(255,255,255,0.14); color: #93c5fd; font-size: 0.78rem; font-weight: 750; padding: 0.25rem 0.65rem; border-radius: 12px; font-family: monospace;">
              {{ props.studentProfile?.student_number || props.studentProfile?.studentNumber || 'SEA-STU' }}
            </span>
            <span style="background: #0284c7; color: #e0f2fe; font-size: 0.75rem; font-weight: 750; padding: 0.25rem 0.65rem; border-radius: 12px;">
              {{ allActivities.length }} Milestone Deliverable{{ allActivities.length === 1 ? '' : 's' }}
            </span>
          </div>

          <h1 style="color: #fff; font-size: 1.85rem; font-weight: 800; margin: 0 0 0.45rem;">
            Practical Assessments &amp; Project Dropboxes
          </h1>
          <p style="color: #cbd5e1; font-size: 0.95rem; max-width: 720px; margin: 0; line-height: 1.55;">
            Hands-on evaluations designed to verify real-world competence. Submit your lab project repositories, configuration files, and timed comprehension checkpoints.
          </p>
        </div>

        <!-- Metric badges -->
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
          <div style="background: rgba(255,255,255,0.08); padding: 0.85rem 1.25rem; border-radius: 14px; border: 1px solid rgba(255,255,255,0.15); text-align: center;">
            <span style="color: #93c5fd; font-size: 0.75rem; font-weight: 750; display: block; text-transform: uppercase;">Quizzes</span>
            <strong style="font-size: 1.45rem; color: #fff;">{{ quizCount }}</strong>
          </div>
          <div style="background: rgba(255,255,255,0.08); padding: 0.85rem 1.25rem; border-radius: 14px; border: 1px solid rgba(255,255,255,0.15); text-align: center;">
            <span style="color: #93c5fd; font-size: 0.75rem; font-weight: 750; display: block; text-transform: uppercase;">Dropboxes</span>
            <strong style="font-size: 1.45rem; color: #fff;">{{ dropboxCount }}</strong>
          </div>
          <div style="background: rgba(255,255,255,0.08); padding: 0.85rem 1.25rem; border-radius: 14px; border: 1px solid rgba(255,255,255,0.15); text-align: center;">
            <span style="color: #86efac; font-size: 0.75rem; font-weight: 750; display: block; text-transform: uppercase;">Completed</span>
            <strong style="font-size: 1.45rem; color: #fff;">{{ completedCount }}</strong>
          </div>
        </div>
      </div>
    </div>

    <!-- Filter Toolbar -->
    <div
      class="panel"
      style="background: #fff; border-radius: 16px; padding: 1.25rem 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow); margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;"
    >
      <div style="display: flex; gap: 0.4rem; flex-wrap: wrap; align-items: center;">
        <button
          type="button"
          class="btn btn-sm"
          :class="activeFilter === 'all' ? 'btn-primary' : 'btn-secondary'"
          @click="activeFilter = 'all'"
        >
          All ({{ allActivities.length }})
        </button>
        <button
          type="button"
          class="btn btn-sm"
          :class="activeFilter === 'quiz' ? 'btn-primary' : 'btn-secondary'"
          @click="activeFilter = 'quiz'"
        >
          Timed Quizzes ({{ quizCount }})
        </button>
        <button
          type="button"
          class="btn btn-sm"
          :class="activeFilter === 'dropbox' ? 'btn-primary' : 'btn-secondary'"
          @click="activeFilter = 'dropbox'"
        >
          Capstone Dropboxes ({{ dropboxCount }})
        </button>
        <button
          type="button"
          class="btn btn-sm"
          :class="activeFilter === 'pending' ? 'btn-primary' : 'btn-secondary'"
          @click="activeFilter = 'pending'"
        >
          Pending Action
        </button>
        <button
          type="button"
          class="btn btn-sm"
          :class="activeFilter === 'completed' ? 'btn-primary' : 'btn-secondary'"
          @click="activeFilter = 'completed'"
        >
          Completed ({{ completedCount }})
        </button>
      </div>

      <div style="min-width: 240px; position: relative;">
        <input
          v-model="searchQuery"
          type="text"
          class="input"
          placeholder="Filter by title or course code..."
          style="padding-left: 2rem; font-size: 0.85rem;"
        >
        <Icon name="search" size="14" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #94a3b8;" />
      </div>
    </div>

    <!-- Activities Table -->
    <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
      <div class="panel-head" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
        <div>
          <span class="eyebrow" style="color: var(--blue); font-size: 0.75rem; text-transform: uppercase; font-weight: 800; letter-spacing: 0.05em;">
            Competency Deliverables
          </span>
          <h3 style="color: var(--navy); font-weight: 800; margin: 0.2rem 0 0; font-size: 1.25rem;">
            Activity Ledger &amp; Submissions
          </h3>
        </div>
        <span style="font-size: 0.82rem; font-weight: 700; color: #64748b; background: #f1f5f9; padding: 4px 10px; border-radius: 8px;">
          {{ filteredActivities.length }} Shown
        </span>
      </div>

      <div v-if="filteredActivities.length > 0" style="overflow-x: auto;">
        <table class="table" style="width: 100%; border-collapse: collapse;">
          <thead>
            <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; font-size: 0.82rem; color: #64748b;">
              <th style="padding: 0.75rem 0.65rem;">Type</th>
              <th style="padding: 0.75rem 0.65rem;">Course</th>
              <th style="padding: 0.75rem 0.65rem;">Assessment Title</th>
              <th style="padding: 0.75rem 0.65rem;">Due Date &amp; Policy</th>
              <th style="padding: 0.75rem 0.65rem;">Score / Max</th>
              <th style="padding: 0.75rem 0.65rem;">Status</th>
              <th style="padding: 0.75rem 0.65rem; text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(act, actIdx) in filteredActivities"
              :key="act.id || actIdx"
              style="border-bottom: 1px solid #f1f5f9; font-size: 0.88rem;"
            >
              <td style="padding: 0.85rem 0.65rem;">
                <span style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; padding: 3px 8px; border-radius: 5px; background: #e2e8f0; color: #334155;">
                  {{ act.type }}
                </span>
              </td>
              <td style="padding: 0.85rem 0.65rem;">
                <span style="font-family: monospace; font-weight: 800; color: #0284c7; background: #e0f2fe; padding: 2px 7px; border-radius: 5px; font-size: 0.82rem;">
                  {{ act.courseCode }}
                </span>
              </td>
              <td style="padding: 0.85rem 0.65rem;">
                <strong style="color: var(--navy); display: block;">{{ act.title }}</strong>
                <small v-if="act.courseTitle" style="color: #64748b; font-size: 0.78rem;">{{ act.courseTitle }}</small>
              </td>
              <td style="padding: 0.85rem 0.65rem; font-size: 0.84rem; color: #64748b;">
                <div style="font-weight: 650; color: #334155;">{{ act.dueAt }}</div>
                <small :style="act.cutoffPolicy.includes('Hard') ? 'color: #dc2626;' : 'color: #d97706;'" style="font-weight: 700;">
                  {{ act.cutoffPolicy }}
                </small>
              </td>
              <td style="padding: 0.85rem 0.65rem; font-weight: 800; color: #1e293b;">
                {{ act.scoreText }}
              </td>
              <td style="padding: 0.85rem 0.65rem;">
                <span :class="['badge', act.badgeClass]" style="font-size: 0.78rem;">
                  {{ act.statusLabel }}
                </span>
              </td>
              <td style="padding: 0.85rem 0.65rem; text-align: right;">
                <Link
                  :href="act.actionUrl || `/student/courses/${act.courseCode}`"
                  class="btn btn-primary btn-sm"
                  style="padding: 0.35rem 0.85rem; font-size: 0.8rem;"
                >
                  <Icon name="book-open" style="margin-right: 4px;" /> Launch
                </Link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else style="padding: 2.5rem 1rem; text-align: center; color: var(--muted); background: #f8fafc; border-radius: 12px; border: 1px dashed var(--line);">
        <Icon name="file-text" size="36" style="color: #cbd5e1; margin-bottom: 0.5rem;" />
        <h4 style="margin: 0 0 0.25rem; color: var(--navy); font-weight: 800;">No Activities Match Filter</h4>
        <p style="margin: 0 auto; max-width: 480px; font-size: 0.88rem; line-height: 1.55;">
          There are no quizzes or assignment dropboxes matching your filter criteria. Switch filters or clear the search query.
        </p>
      </div>
    </div>
  </PortalLayout>
</template>
