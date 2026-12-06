<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import type { DepartmentItem } from '@/types';

interface CaseItem {
  id: number;
  case_id: string;
  title: string;
  department: string;
  status: string;
  stage: string;
  priority: string;
  assigned_name?: string;
}

const props = defineProps<{
  departments?: DepartmentItem[];
  cases?: CaseItem[];
  assignments?: any[];
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const approvedCount = (props.cases || []).filter((c) => c.status === 'Approved').length;
const pendingTotal = (props.departments || []).reduce((acc, d) => acc + (d.pending || 0), 0);

const stats = [
  {
    icon: 'home',
    value: props.departments?.length || 0,
    label: 'Departments under oversight',
    subtext: 'All active',
    type: 'approved' as const,
  },
  {
    icon: 'folder',
    value: props.cases?.length || 0,
    label: 'Tracked workflow cases',
    subtext: `${pendingTotal} awaiting action`,
    type: 'pending' as const,
  },
  {
    icon: 'check-circle',
    value: approvedCount,
    label: 'Approved decisions',
    subtext: 'Executive & lead actions',
    type: 'approved' as const,
  },
  {
    icon: 'users',
    value: props.assignments?.length || 0,
    label: 'Active department assignments',
    subtext: 'Cross-functional roster',
    type: 'new' as const,
  },
];

function decideCase(caseId: string, decision: 'Approved' | 'Denied') {
  if (confirm(`Execute final decision: ${decision} for case ${caseId}?`)) {
    router.post(`/api/cases/${caseId}/decision`, { decision }, { preserveScroll: true });
  }
}
</script>

<template>
  <PortalLayout title="Academy Director Executive Office">
    <Head title="Academy Director Executive Office | SmartEdge Tech Academy" />

    <FlashAlert :flash="props.flash" />

    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.9),rgba(9,35,69,.76)),url('/assets/images/executive-office-2026.webp')"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Role 2 &middot; Academy Director</span>
        <h2>Academy Director Executive Office</h2>
        <p>
          Executive oversight across all departments with full management and final decision rights. Approve, deny, advance or hold workflow cases across the academy.
        </p>
      </div>
      <div class="btn-row">
        <Link class="btn btn-primary" href="/workspace/executive-summary">
          Executive Summary Report
        </Link>
        <a class="btn btn-secondary" href="/api/export.php?type=cases">
          <Icon name="download" style="margin-right:6px;" /> Export Cases CSV
        </a>
      </div>
    </div>

    <StatGrid :stats="stats" />

    <!-- Executive Decision Queue -->
    <section class="panel" style="margin-top:1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Executive Decision Queue</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Approve, deny, or advance stages across all SmartEdge departments.</p>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Case Code</th>
              <th>Subject / Title</th>
              <th>Department</th>
              <th>Stage</th>
              <th>Status</th>
              <th>Assigned Staff</th>
              <th>Executive Decision</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in (props.cases || [])" :key="c.id">
              <td><strong>{{ c.case_id }}</strong></td>
              <td>{{ c.title }}</td>
              <td>{{ c.department }}</td>
              <td><span style="font-size:0.85rem;">{{ c.stage }}</span></td>
              <td>
                <Badge :type="c.status === 'Approved' ? 'approved' : (c.status === 'Denied' ? 'denied' : 'pending')">
                  {{ c.status }}
                </Badge>
              </td>
              <td>{{ c.assigned_name || 'Unassigned' }}</td>
              <td>
                <div style="display:flex; gap:6px;">
                  <button
                    type="button"
                    class="btn btn-success btn-sm"
                    :disabled="c.status === 'Approved'"
                    @click="decideCase(c.case_id, 'Approved')"
                  >
                    <Icon name="check" size="14" /> Approve
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    :disabled="c.status === 'Denied'"
                    @click="decideCase(c.case_id, 'Denied')"
                  >
                    <Icon name="x-circle" size="14" /> Deny
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!props.cases || props.cases.length === 0">
              <td colspan="7" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No workflow cases in executive queue.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </PortalLayout>
</template>

