<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import AnnouncementBanner from '@/Components/AnnouncementBanner.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

interface ProgramQuota {
  name: string;
  category: string;
  enrolled: number;
  capacity: number;
  percentage: number;
  is_full: boolean;
}

interface UserAccount {
  id: number;
  full_name: string;
  email: string;
  role: string;
  status: string;
  mfa_enabled: boolean;
  created_at: string;
}

const props = defineProps<{
  user: {
    id: number;
    full_name: string;
    email: string;
    roles?: string[];
  };
  generatedAt?: string;
  admissions: {
    total: number;
    approved: number;
    denied: number;
    new: number;
  };
  finance: {
    total_invoiced: number;
    total_collected: number;
    total_outstanding: number;
    collection_rate: number;
  };
  academics: {
    active_students: number;
    total_courses: number;
    total_sections: number;
  };
  governance: {
    mfa_adoption_rate: number;
    total_audit_logs: number;
    active_staff_count: number;
  };
  programQuotas?: ProgramQuota[];
  users?: UserAccount[];
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const stats = [
  {
    icon: 'graduation-cap',
    value: `${props.admissions.approved} / ${props.admissions.total}`,
    label: 'Admitted / Applications',
    subtext: `${props.admissions.new} new intake awaiting review`,
    type: 'new' as const,
  },
  {
    icon: 'credit-card',
    value: `$${Number(props.finance.total_collected || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}`,
    label: 'Tuition Revenue Collected',
    subtext: `${props.finance.collection_rate}% collection efficiency`,
    type: 'approved' as const,
  },
  {
    icon: 'users',
    value: props.academics.active_students,
    label: 'Active Students',
    subtext: `${props.academics.total_courses} courses / ${props.academics.total_sections} sections`,
    type: 'approved' as const,
  },
  {
    icon: 'shield',
    value: `${props.governance.mfa_adoption_rate}%`,
    label: 'MFA Security Adoption',
    subtext: `${props.governance.total_audit_logs} immutable audit events`,
    type: 'new' as const,
  },
];

function toggleUserStatus(userId: number, currentStatus: string) {
  const nextStatus = currentStatus === 'active' ? 'inactive' : 'active';
  const actionText = nextStatus === 'inactive' ? 'suspend' : 'activate';
  if (confirm(`Are you sure you want to ${actionText} this user account?`)) {
    router.post(`/workspace/users/${userId}/status`, { status: nextStatus }, { preserveScroll: true });
  }
}

function printReport() {
  window.print();
}
</script>

<template>
  <PortalLayout title="Executive Summary">
    <Head title="Institutional Governance &middot; Executive Summary Report | SmartEdge Tech Academy" />

    <AnnouncementBanner />
    <FlashAlert :flash="props.flash" />

    <!-- Hero Banner -->
    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.94),rgba(9,35,69,.85)),url('/assets/images/executive-office-2026.webp')"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Institutional Governance &middot; Academy Executive Report</span>
        <h2>SmartEdge Tech Academy Institutional Summary</h2>
        <p>Comprehensive academy-wide operational report consolidating Admissions quotas, Tuition revenues, Academic scheduling compliance, and Security audit posture.</p>
        <small style="color:rgba(255,255,255,0.7); display:block; margin-top:0.4rem;">
          Generated on <strong>{{ props.generatedAt || 'Today' }}</strong> by <strong>{{ props.user.full_name }}</strong> ({{ props.user.email }})
        </small>
      </div>
      <div class="btn-row btn-no-print">
        <button class="btn btn-primary" type="button" @click="printReport">
          <Icon name="printer" style="margin-right:6px;" /> Print / Export PDF
        </button>
        <Link class="btn btn-secondary" href="/workspace">
          Staff Workspace
        </Link>
      </div>
    </div>

    <!-- Stats -->
    <StatGrid :stats="stats" />

    <!-- Program Quotas Section -->
    <section class="panel" style="margin-top: 1.5rem;">
      <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Technical Program Quotas &amp; Enrollment Capacity</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Academy-wide class filling rates, active seat allocations, and enrollment thresholds.</p>
        </div>
        <Link href="/workspace/cohorts" class="btn btn-secondary btn-sm" style="display:inline-flex; align-items:center; gap:5px;">
          <Icon name="users" size="14" /> Manage Cohorts &amp; Intakes
        </Link>
      </div>
      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Program Title</th>
              <th>Category</th>
              <th>Enrolled Students</th>
              <th>Intake Capacity</th>
              <th>Capacity Utilization</th>
              <th>Admission Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="prog in (props.programQuotas || [])" :key="prog.name">
              <td><strong>{{ prog.name }}</strong></td>
              <td><span style="color:var(--muted);">{{ prog.category }}</span></td>
              <td>{{ prog.enrolled }} students</td>
              <td>{{ prog.capacity }} seats</td>
              <td>
                <div style="display:flex; align-items:center; gap:8px;">
                  <div style="flex:1; height:8px; background:#e2e8f0; border-radius:4px; overflow:hidden; min-width:80px;">
                    <div
                      :style="`width:${Math.min(100, prog.percentage)}%; height:100%; background:${prog.is_full ? '#ef4444' : (prog.percentage >= 80 ? '#f59e0b' : '#10b981')};`"
                    />
                  </div>
                  <small style="font-weight:700;">{{ prog.percentage }}%</small>
                </div>
              </td>
              <td>
                <Badge :type="prog.is_full ? 'denied' : (prog.percentage >= 80 ? 'pending' : 'approved')">
                  {{ prog.is_full ? 'At Capacity' : (prog.percentage >= 80 ? 'Filling Fast' : 'Seats Open') }}
                </Badge>
              </td>
            </tr>
            <tr v-if="!props.programQuotas || props.programQuotas.length === 0">
              <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No active program quota data available.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Identity & User Governance Section -->
    <section v-if="props.users && props.users.length > 0" class="panel" style="margin-top: 1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">User Governance &amp; Account Status Management</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Super Admin &amp; Academy Director controls for activating or suspending accounts.</p>
        </div>
      </div>
      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>User Name</th>
              <th>Email</th>
              <th>Role</th>
              <th>Status</th>
              <th>MFA Protection</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="u in props.users" :key="u.id">
              <td><strong>{{ u.full_name }}</strong></td>
              <td>{{ u.email }}</td>
              <td><span class="badge badge-normal" style="text-transform:capitalize;">{{ u.role.replace(/_/g, ' ') }}</span></td>
              <td>
                <Badge :type="u.status === 'active' ? 'approved' : 'denied'">
                  {{ u.status }}
                </Badge>
              </td>
              <td>
                <Badge :type="u.mfa_enabled ? 'approved' : 'pending'">
                  {{ u.mfa_enabled ? 'Protected' : 'Not Configured' }}
                </Badge>
              </td>
              <td>
                <button
                  type="button"
                  :class="u.status === 'active' ? 'btn btn-danger btn-sm' : 'btn btn-success btn-sm'"
                  :disabled="u.id === props.user.id"
                  @click="toggleUserStatus(u.id, u.status)"
                >
                  <Icon :name="u.status === 'active' ? 'user-x' : 'user-check'" style="margin-right:4px;" />
                  {{ u.status === 'active' ? 'Suspend' : 'Activate' }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </PortalLayout>
</template>

