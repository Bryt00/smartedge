<script setup lang="ts">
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
  is_sla_breached?: boolean;
}

const props = defineProps<{
  activeDepartment: DepartmentItem;
  departments?: DepartmentItem[];
  cases?: CaseItem[];
  assignments?: any[];
  allowDecision?: boolean;
  canSwitchDepartments?: boolean;
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const deptCases = (props.cases || []).filter((c) => c.department === props.activeDepartment.slug);

const stats = [
  {
    icon: 'folder',
    value: deptCases.length || props.activeDepartment.openCases || 0,
    label: 'Department cases',
    subtext: `${props.activeDepartment.pending || 0} pending`,
    type: 'new' as const,
  },
  {
    icon: 'users',
    value: props.assignments?.length || 0,
    label: 'Assigned staff',
    subtext: props.activeDepartment.leadPosition || 'Lead',
    type: 'approved' as const,
  },
  {
    icon: 'trending-up',
    value: `${props.activeDepartment.serviceLevel || 94}%`,
    label: 'Service level SLA',
    subtext: 'Target 92%+',
    type: 'approved' as const,
  },
  {
    icon: 'activity',
    value: `${props.activeDepartment.health || 94}%`,
    label: 'Operational health',
    subtext: 'Active portal',
    type: 'pending' as const,
  },
];

function switchDept(e: Event) {
  const slug = (e.target as HTMLSelectElement).value;
  router.get('/department', { dept: slug }, { preserveState: true });
}

function advanceStage(caseId: string) {
  router.post(`/api/cases/${caseId}/advance`, {}, { preserveScroll: true });
}

function decideCase(caseId: string, decision: 'Approved' | 'Denied') {
  if (confirm(`Execute decision: ${decision} for case ${caseId}?`)) {
    router.post(`/api/cases/${caseId}/decision`, { decision }, { preserveScroll: true });
  }
}
</script>

<template>
  <PortalLayout :title="props.activeDepartment.name">
    <Head :title="`${props.activeDepartment.name} | SmartEdge Tech Academy`" />

    <FlashAlert :flash="props.flash" />

    <div
      class="dashboard-banner"
      :style="`background-image:linear-gradient(135deg,rgba(4,19,39,.9),rgba(9,35,69,.76)),url('/assets/images/${props.activeDepartment.image || 'academic-affairs-2026.webp'}')`"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">{{ props.activeDepartment.category }} &middot; {{ props.activeDepartment.leadPosition }}</span>
        <h2>{{ props.activeDepartment.name }}</h2>
        <p>{{ props.activeDepartment.mission }}</p>
        <div class="mini-grid" style="margin-top:.75rem; display:flex; gap:8px; flex-wrap:wrap;">
          <Badge v-for="f in (props.activeDepartment.functions || [])" :key="f" type="approved">
            {{ f }}
          </Badge>
        </div>
      </div>
      <div style="min-width:250px">
        <div v-if="props.canSwitchDepartments">
          <label style="color:#fff; font-weight:700; font-size:0.85rem; display:block; margin-bottom:0.3rem;">
            Switch department portal
          </label>
          <select
            :value="props.activeDepartment.slug"
            class="select"
            style="width:100%; padding:0.45rem; border-radius:8px;"
            @change="switchDept"
          >
            <option v-for="d in (props.departments || [])" :key="d.slug" :value="d.slug">
              {{ d.name }}
            </option>
          </select>
        </div>
        <div class="btn-row" style="margin-top:.75rem">
          <a :href="`mailto:${props.activeDepartment.email || 'info@smartedgetechacademy.org'}`" class="btn btn-primary btn-sm">
            <Icon name="mail" style="margin-right:4px;" /> Email department
          </a>
        </div>
      </div>
    </div>

    <StatGrid :stats="stats" />

    <div class="panel-grid" style="margin-top:1.5rem;">
      <section class="panel">
        <div class="panel-head">
          <div>
            <h3 style="color:var(--navy); font-weight:800; margin:0;">Department Workflow Queue</h3>
            <p style="color:var(--muted); margin-top:0.3rem;">
              {{ props.allowDecision ? 'Full decision controls enabled for your role in this department.' : 'Advance or monitor cases. Final approval/denial is reserved for the Department Lead or Academy Director.' }}
            </p>
          </div>
        </div>

        <div class="table-wrap">
          <table class="data-table" style="width:100%; border-collapse:collapse;">
            <thead>
              <tr>
                <th>Case Code</th>
                <th>Subject / Request</th>
                <th>Stage</th>
                <th>Status</th>
                <th>Priority</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="c in deptCases" :key="c.id">
                <td><strong>{{ c.case_id }}</strong></td>
                <td>
                  {{ c.title }}
                  <span v-if="c.is_sla_breached" class="badge badge-denied" style="margin-left:6px; font-size:0.75rem;">
                    <Icon name="alert-triangle" size="12" style="margin-right:3px;" /> 48h SLA Breached
                  </span>
                </td>
                <td><span style="font-size:0.85rem;">{{ c.stage }}</span></td>
                <td>
                  <Badge :type="c.status === 'Approved' ? 'approved' : (c.status === 'Denied' ? 'denied' : 'pending')">
                    {{ c.status }}
                  </Badge>
                </td>
                <td>
                  <Badge :type="c.priority === 'Urgent' ? 'denied' : 'normal'">
                    {{ c.priority }}
                  </Badge>
                </td>
                <td>
                  <div style="display:flex; gap:6px;">
                    <button
                      type="button"
                      class="btn btn-secondary btn-sm"
                      @click="advanceStage(c.case_id)"
                    >
                      Advance &rarr;
                    </button>
                    <template v-if="props.allowDecision">
                      <button
                        type="button"
                        class="btn btn-success btn-sm"
                        :disabled="c.status === 'Approved'"
                        @click="decideCase(c.case_id, 'Approved')"
                      >
                        <Icon name="check" size="14" />
                      </button>
                      <button
                        type="button"
                        class="btn btn-danger btn-sm"
                        :disabled="c.status === 'Denied'"
                        @click="decideCase(c.case_id, 'Denied')"
                      >
                        <Icon name="x-circle" size="14" />
                      </button>
                    </template>
                  </div>
                </td>
              </tr>
              <tr v-if="deptCases.length === 0">
                <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                  No active workflow cases in this department.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </PortalLayout>
</template>

