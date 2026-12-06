<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import AnnouncementBanner from '@/Components/AnnouncementBanner.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import Pagination from '@/Components/Pagination.vue';
import Modal from '@/Components/Modal.vue';

interface DepartmentItem {
  id: number;
  slug: string;
  name: string;
}

interface WorkflowCaseItem {
  id: number;
  case_id: string;
  title: string;
  stage: string;
  status: string;
  priority: string;
  updated_at?: string;
  department?: {
    id: number;
    name: string;
    slug: string;
  };
  application?: {
    full_name?: string;
    chosen_program?: string;
  };
}

interface SectionItem {
  id: number;
  section_code: string;
  course_code: string;
  course_title: string;
  room_code?: string;
  room_name?: string;
  enrollments_count: number;
  delivery_mode?: string;
}

interface PaginationLink {
  url: string | null;
  label: string;
  active: boolean;
}

interface AuditLogItem {
  id: number;
  action?: string;
  action_name?: string;
  entity_type: string;
  entity_id?: string;
  user_name?: string;
  user_email?: string;
  ip_address?: string;
  created_at: string;
  payload?: Record<string, any>;
  details_json?: Record<string, any>;
  user?: {
    id: number;
    full_name: string;
    email: string;
  };
}

const props = defineProps<{
  user: {
    id: number;
    name: string;
    email: string;
    full_name: string;
    role: string;
    permissions?: string[];
    primaryDepartmentSlug?: string;
    primaryRoleSlug?: string;
  };
  cases?: {
    data: WorkflowCaseItem[];
    current_page?: number;
    last_page?: number;
    from?: number;
    to?: number;
    total?: number;
    links?: PaginationLink[];
  } | WorkflowCaseItem[];
  departments?: DepartmentItem[];
  activeDeptSlug?: string;
  activeStatusFilter?: string;
  openCasesCount?: number;
  pendingCasesCount?: number;
  admissionsMetrics?: {
    total_applications: number;
    new_applications: number;
  };
  financeMetrics?: {
    total_collected: number;
    cleared_records: number;
  };
  academicMetrics?: {
    active_courses: number;
    total_learners: number;
    assigned_sections?: number;
  };
  auditCount?: number;
  recentLogs?: AuditLogItem[];
  isInstructor?: boolean;
  canDepartment?: boolean;
  canAdmissions?: boolean;
  canFinance?: boolean;
  canAudit?: boolean;
  canTimetable?: boolean;
  canCohorts?: boolean;
  instructorSections?: SectionItem[];
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const selectedCase = ref<WorkflowCaseItem | null>(null);

function openCaseModal(c: WorkflowCaseItem) {
  selectedCase.value = c;
}

function closeCaseModal() {
  selectedCase.value = null;
}

function formatTimestamp(value?: string | null): string {
  if (!value) return 'Recently';
  try {
    const d = new Date(value);
    if (isNaN(d.getTime())) return value;
    return new Intl.DateTimeFormat('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      hour12: false,
    }).format(d);
  } catch {
    return value;
  }
}

function formatLogAction(action?: string): string {
  if (!action) return 'System Event';
  return action.replace(/_/g, ' ');
}

function getLogBadgeType(action?: string): 'approved' | 'denied' | 'pending' | 'new' {
  if (!action) return 'new';
  const a = action.toLowerCase();
  if (a.includes('login') || a.includes('admit') || a.includes('approved') || a.includes('cleared') || a.includes('paid')) {
    return 'approved';
  }
  if (a.includes('deny') || a.includes('reject') || a.includes('fail') || a.includes('lockout') || a.includes('delete')) {
    return 'denied';
  }
  if (a.includes('waitlist') || a.includes('pending') || a.includes('update') || a.includes('password')) {
    return 'pending';
  }
  return 'new';
}

const stats = computed(() => {
  if (props.isInstructor) {
    return [
      {
        icon: 'book',
        value: props.academicMetrics?.assigned_sections ?? props.instructorSections?.length ?? 3,
        label: 'Assigned Lab Sections',
        subtext: 'Active Teaching Delivery',
        type: 'approved' as const,
      },
      {
        icon: 'users',
        value: props.academicMetrics?.total_learners ?? 86,
        label: 'Enrolled Learners',
        subtext: 'Active Academic Roster',
        type: 'approved' as const,
      },
      {
        icon: 'calendar',
        value: props.academicMetrics?.active_courses ?? 3,
        label: 'Active Lab Courses',
        subtext: 'Practical Curricula',
        type: 'new' as const,
      },
      {
        icon: 'award',
        value: 'Term 1',
        label: 'Academic Session',
        subtext: '2026/2027 Cohort B',
        type: 'approved' as const,
      },
    ];
  }

  return [
    {
      icon: 'folder',
      value: props.openCasesCount ?? 0,
      label: 'Open Workflow Cases',
      subtext: `${props.pendingCasesCount ?? 0} Pending`,
      type: 'pending' as const,
    },
    {
      icon: 'home',
      value: props.departments?.length ?? 0,
      label: 'Operational Departments',
      subtext: 'Active Directory',
      type: 'approved' as const,
    },
    ...(props.canAdmissions && props.admissionsMetrics
      ? [
          {
            icon: 'graduation-cap',
            value: props.admissionsMetrics.total_applications,
            label: 'Admissions Applications',
            subtext: `${props.admissionsMetrics.new_applications} New Intake`,
            type: 'new' as const,
          },
        ]
      : []),
    ...(props.canFinance && props.financeMetrics
      ? [
          {
            icon: 'credit-card',
            value: `$${Number(props.financeMetrics.total_collected || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}`,
            label: 'Tuition Revenue Collected',
            subtext: `${props.financeMetrics.cleared_records} Cleared`,
            type: 'approved' as const,
          },
        ]
      : []),
    ...(props.academicMetrics && !props.canFinance
      ? [
          {
            icon: 'book',
            value: props.academicMetrics.active_courses,
            label: 'Active Academic Courses',
            subtext: `${props.academicMetrics.total_learners} Active Learners`,
            type: 'approved' as const,
          },
        ]
      : []),
    ...((props.canAudit && (props.auditCount ?? 0) > 0)
      ? [
          {
            icon: 'shield',
            value: props.auditCount ?? 0,
            label: 'System Logs Recorded',
            subtext: 'Immutable Events',
            type: 'new' as const,
          },
        ]
      : []),
  ];
});

function filterDept(e: Event) {
  const val = (e.target as HTMLSelectElement).value;
  router.get('/workspace', { dept: val, status: props.activeStatusFilter || 'all' }, { preserveState: true });
}

function filterStatus(e: Event) {
  const val = (e.target as HTMLSelectElement).value;
  router.get('/workspace', { dept: props.activeDeptSlug || 'all', status: val }, { preserveState: true });
}

const casesList = computed<WorkflowCaseItem[]>(() => {
  if (Array.isArray(props.cases)) {
    return props.cases;
  }
  return props.cases?.data || [];
});

const paginationLinks = computed<PaginationLink[]>(() => {
  if (props.cases && !Array.isArray(props.cases) && props.cases.links) {
    return props.cases.links;
  }
  return [];
});
</script>

<template>
  <PortalLayout title="Staff Workspace">
    <Head title="Staff Workspace | SmartEdge Tech Academy" />

    <AnnouncementBanner />
    <FlashAlert :flash="props.flash" />

    <!-- Hero Banner -->
    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.92),rgba(9,35,69,.8)),url('/assets/images/campus-collaboration.webp')"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">
          {{ props.isInstructor ? 'Faculty Operations' : 'Unified Staff Workspace' }} &middot; {{ (props.user.primaryRoleSlug || props.user.role || 'Staff').replace(/_/g, ' ').toUpperCase() }}
        </span>
        <h2>Staff Workspace</h2>
        <p v-if="props.isInstructor">
          Welcome back, {{ props.user.full_name || props.user.name }}. Coordinate teaching deliveries, capture laboratory attendance, and review student academic standing.
        </p>
        <p v-else>
          Welcome back, {{ props.user.full_name || props.user.name }}. Unified control center for departmental case review, operational workflows, and authorized institutional services.
          <span v-if="props.user.primaryDepartmentSlug">
            Assigned primary unit: <strong>{{ props.user.primaryDepartmentSlug.replace(/-/g, ' ') }}</strong>.
          </span>
        </p>
      </div>
      <div class="btn-row">
        <!-- Faculty Instructor Actions (Cleanly scoped, zero 403s) -->
        <template v-if="props.isInstructor">
          <Link href="/instructor" class="btn btn-primary">
            <Icon name="award" style="margin-right:6px;" /> Teaching Portal
          </Link>
          <a href="/instructor#attendance-roster" class="btn btn-secondary">
            <Icon name="check" style="margin-right:6px;" /> Attendance Register
          </a>
          <a href="/instructor#gradebook-section" class="btn btn-secondary">
            <Icon name="sliders" style="margin-right:6px;" /> Gradebook Matrix
          </a>
          <Link v-if="props.canTimetable" href="/workspace/timetable" class="btn btn-secondary">
            <Icon name="calendar" style="margin-right:6px;" /> Academic Timetable
          </Link>
        </template>

        <!-- Department & Administrative Staff Navigation -->
        <template v-else>
          <Link v-if="props.canAdmissions" href="/admissions-control" class="btn btn-primary">
            <Icon name="graduation-cap" style="margin-right:6px;" /> Admissions Control
          </Link>
          <Link v-if="props.canFinance" href="/finance" class="btn btn-secondary">
            <Icon name="credit-card" style="margin-right:6px;" /> Finance Ledgers
          </Link>
          <Link v-if="props.canCohorts" href="/workspace/cohorts" class="btn btn-secondary">
            <Icon name="users" style="margin-right:6px;" /> Cohorts &amp; Intakes
          </Link>
          <Link v-if="props.canAudit" href="/workspace/audit" class="btn btn-secondary">
            <Icon name="shield" style="margin-right:6px;" /> System Logs
          </Link>
          <Link v-if="props.canDepartment" href="/department" class="btn btn-secondary">
            <Icon name="folder" style="margin-right:6px;" /> Department Portal
          </Link>
        </template>
      </div>
    </div>

    <!-- Stat Grid with Vector SVG Icons -->
    <StatGrid :stats="stats" />

    <div class="panel-grid" style="margin-top: 1.5rem;">
      <!-- Assigned Course Sections & Cohorts Panel (Faculty View) -->
      <section v-if="props.isInstructor" class="panel" style="grid-column: 1 / -1;">
        <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
          <div>
            <h3 style="color:var(--navy); font-weight:800; margin:0;">My Assigned Course Sections &amp; Lab Cohorts</h3>
            <p style="color:var(--muted); margin-top:0.3rem;">Current term teaching sections, active laboratory seats, and direct cohort actions.</p>
          </div>
          <div>
            <Link href="/instructor" class="btn btn-primary btn-sm">
              <Icon name="check" size="14" style="margin-right:4px;" /> Take Today's Attendance
            </Link>
          </div>
        </div>

        <div class="table-wrap">
          <table class="data-table" style="width:100%; border-collapse:collapse;">
            <thead>
              <tr>
                <th>Section Code</th>
                <th>Course Curriculum</th>
                <th>Workstation Facility</th>
                <th>Enrolled Learners</th>
                <th>Delivery Mode</th>
                <th>Teaching Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="sec in (props.instructorSections || [])" :key="sec.id">
                <td><strong>{{ sec.section_code }}</strong></td>
                <td>
                  <strong>{{ sec.course_code }}</strong> — {{ sec.course_title }}
                </td>
                <td>
                  <span style="font-size:0.86rem; color:var(--navy); font-weight:600;">{{ sec.room_name || sec.room_code || 'PC Lab 1' }}</span>
                </td>
                <td>
                  <Badge type="approved">
                    {{ sec.enrollments_count }} learners
                  </Badge>
                </td>
                <td>
                  <span style="font-size:0.85rem; color:var(--muted);">{{ sec.delivery_mode || 'Practical Lab' }}</span>
                </td>
                <td>
                  <div style="display:flex; gap:6px;">
                    <Link
                      :href="`/instructor?section_id=${sec.id}`"
                      class="btn btn-primary btn-sm"
                      title="Open Roster & Attendance"
                    >
                      Roster
                    </Link>
                    <a
                      href="/instructor#gradebook-section"
                      class="btn btn-secondary btn-sm"
                      title="Spreadsheet Gradebook"
                    >
                      Gradebook
                    </a>
                  </div>
                </td>
              </tr>
              <tr v-if="!props.instructorSections || props.instructorSections.length === 0">
                <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                  No course sections are currently assigned to your faculty profile. Contact Academic Affairs for schedule updates.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Department Workflow Cases Queue Panel (For authorized staff or assigned cases) -->
      <section v-if="props.canDepartment || casesList.length > 0" class="panel" style="grid-column: 1 / -1;">
        <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
          <div>
            <h3 style="color:var(--navy); font-weight:800; margin:0;">
              {{ props.canDepartment ? 'Department Workflow Cases Queue' : 'Assigned Academic Workflow Cases' }}
            </h3>
            <p style="color:var(--muted); margin-top:0.3rem;">
              {{ props.canDepartment ? 'Multi-department caseload filtered according to institutional role and assignments.' : 'Student academic standing, risk referrals, and appeals assigned to your desk.' }}
            </p>
          </div>
          <div v-if="props.canDepartment && (props.departments?.length || 0) > 0" class="filters" style="display:flex; gap:0.5rem; align-items:center;">
            <select
              :value="props.activeDeptSlug || 'all'"
              class="select"
              style="padding:0.4rem 0.8rem; border-radius:8px; border:1px solid var(--line);"
              @change="filterDept"
            >
              <option value="all">All Departments</option>
              <option v-for="d in (props.departments || [])" :key="d.slug" :value="d.slug">
                {{ d.name }}
              </option>
            </select>
            <select
              :value="props.activeStatusFilter || 'all'"
              class="select"
              style="padding:0.4rem 0.8rem; border-radius:8px; border:1px solid var(--line);"
              @change="filterStatus"
            >
              <option value="all">All Statuses</option>
              <option value="Pending">Pending</option>
              <option value="In Review">In Review</option>
              <option value="Approved">Approved</option>
              <option value="Denied">Denied</option>
            </select>
            <Link
              v-if="(props.activeDeptSlug && props.activeDeptSlug !== 'all') || (props.activeStatusFilter && props.activeStatusFilter !== 'all')"
              href="/workspace"
              class="btn btn-secondary btn-sm"
            >
              Reset
            </Link>
          </div>
        </div>

        <div class="table-wrap">
          <table class="data-table" style="width:100%; border-collapse:collapse;">
            <thead>
              <tr>
                <th>Case Code</th>
                <th>Applicant / Subject</th>
                <th>Department</th>
                <th>Stage</th>
                <th>Status</th>
                <th>Priority</th>
                <th>Last Updated</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="c in casesList" :key="c.id">
                <td><strong>{{ c.case_id }}</strong></td>
                <td>
                  {{ c.application?.full_name || c.title }}
                  <div v-if="c.application?.chosen_program" style="color:var(--muted); font-size:0.8rem;">
                    {{ c.application.chosen_program }}
                  </div>
                </td>
                <td>{{ c.department?.name || 'General' }}</td>
                <td><span style="font-size:0.85rem;">{{ c.stage }}</span></td>
                <td>
                  <Badge :type="c.status === 'Approved' ? 'approved' : (c.status === 'Denied' ? 'denied' : 'pending')">
                    {{ c.status }}
                  </Badge>
                </td>
                <td>
                  <Badge :type="c.priority === 'Urgent' ? 'denied' : (c.priority === 'High' ? 'new' : 'approved')">
                    {{ c.priority }}
                  </Badge>
                </td>
                <td>
                  <small style="color:var(--muted); font-weight:600;">
                    {{ formatTimestamp(c.updated_at) }}
                  </small>
                </td>
                <td>
                  <!-- Only link to department portal if authorized, otherwise show modal -->
                  <Link
                    v-if="props.canDepartment"
                    :href="c.department ? `/department?dept=${encodeURIComponent(c.department.slug)}` : '/department'"
                    class="btn btn-secondary btn-sm"
                  >
                    Review
                  </Link>
                  <button
                    v-else
                    type="button"
                    class="btn btn-secondary btn-sm"
                    @click="openCaseModal(c)"
                  >
                    <Icon name="eye" size="14" style="margin-right:4px;" /> View
                  </button>
                </td>
              </tr>
              <tr v-if="casesList.length === 0">
                <td colspan="8" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                  No workflow cases match the selected filters.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <Pagination
          v-if="paginationLinks.length > 0"
          :links="paginationLinks"
          :from="!Array.isArray(props.cases) ? props.cases?.from : 1"
          :to="!Array.isArray(props.cases) ? props.cases?.to : casesList.length"
          :total="!Array.isArray(props.cases) ? props.cases?.total : casesList.length"
        />
      </section>

      <!-- Operational Modules Panel -->
      <section class="panel" style="grid-column: span 1;">
        <div class="panel-head">
          <div>
            <h3 style="color:var(--navy); font-weight:800; margin:0;">Operational Modules</h3>
            <p style="color:var(--muted); margin-top:0.3rem;">Quick access to specialized academy workflows matching your permissions.</p>
          </div>
        </div>
        <div style="display:grid; gap:0.75rem; padding:1rem 0;">
          <!-- Instructor Modules -->
          <template v-if="props.isInstructor">
            <div style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem 1rem; background:rgba(242,145,43,0.06); border-radius:12px; border:1px solid rgba(242,145,43,0.18);">
              <div>
                <strong>Teaching Workspace &amp; Roster</strong>
                <div style="font-size:0.82rem; color:var(--muted);">Mobile 3-tap attendance, lab sessions, and learner records</div>
              </div>
              <Link href="/instructor" class="btn btn-primary btn-sm">Launch</Link>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem 1rem; background:rgba(14,165,233,0.06); border-radius:12px; border:1px solid rgba(14,165,233,0.18);">
              <div>
                <strong>Spreadsheet Gradebook Matrix</strong>
                <div style="font-size:0.82rem; color:var(--muted);">Continuous assessment grading, weighted formulas, and GPA sync</div>
              </div>
              <a href="/instructor#gradebook-section" class="btn btn-primary btn-sm">Launch</a>
            </div>

            <div v-if="props.canTimetable" style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem 1rem; background:rgba(217,119,6,0.06); border-radius:12px; border:1px solid rgba(217,119,6,0.15);">
              <div>
                <strong>Timetable &amp; Laboratory Allocations</strong>
                <div style="font-size:0.82rem; color:var(--muted);">Schedule weekly laboratory slots with automatic clash detection</div>
              </div>
              <Link href="/workspace/timetable" class="btn btn-primary btn-sm">Launch</Link>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem 1rem; background:rgba(16,185,129,0.06); border-radius:12px; border:1px solid rgba(16,185,129,0.18);">
              <div>
                <strong>Student Academic Records</strong>
                <div style="font-size:0.82rem; color:var(--muted);">Official transcript verification and verified credential lookups</div>
              </div>
              <Link href="/student/transcript" class="btn btn-primary btn-sm">Launch</Link>
            </div>
          </template>

          <!-- Non-Instructor / Department Staff Modules -->
          <template v-else>
            <div v-if="props.canAdmissions" style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem 1rem; background:rgba(13,95,188,0.06); border-radius:12px; border:1px solid rgba(13,95,188,0.15);">
              <div>
                <strong>Admissions &amp; Enrollment Control</strong>
                <div style="font-size:0.82rem; color:var(--muted);">Review intake applications, one-click admissions &amp; SIP setup</div>
              </div>
              <Link href="/admissions-control" class="btn btn-primary btn-sm">Launch</Link>
            </div>

            <div v-if="props.canFinance" style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem 1rem; background:rgba(23,121,50,0.06); border-radius:12px; border:1px solid rgba(23,121,50,0.15);">
              <div>
                <strong>Finance &amp; Tuition Accounts</strong>
                <div style="font-size:0.82rem; color:var(--muted);">Inspect student ledgers, MoMo receipts, and tuition clearance</div>
              </div>
              <Link href="/finance" class="btn btn-primary btn-sm">Launch</Link>
            </div>

            <div v-if="props.canDepartment" style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem 1rem; background:rgba(79,70,229,0.06); border-radius:12px; border:1px solid rgba(79,70,229,0.15);">
              <div>
                <strong>Department Workflow System</strong>
                <div style="font-size:0.82rem; color:var(--muted);">Advance cases across review stages, assign staff, and collaborate</div>
              </div>
              <Link href="/department" class="btn btn-primary btn-sm">Launch</Link>
            </div>

            <div v-if="props.canCohorts" style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem 1rem; background:rgba(2,132,199,0.06); border-radius:12px; border:1px solid rgba(2,132,199,0.15);">
              <div>
                <strong>Cohorts &amp; Intakes Manager</strong>
                <div style="font-size:0.82rem; color:var(--muted);">Monitor capacity limits, program caps, and automated waitlists</div>
              </div>
              <Link href="/workspace/cohorts" class="btn btn-primary btn-sm">Launch</Link>
            </div>

            <div v-if="props.canTimetable" style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem 1rem; background:rgba(217,119,6,0.06); border-radius:12px; border:1px solid rgba(217,119,6,0.15);">
              <div>
                <strong>Timetable &amp; Facility Builder</strong>
                <div style="font-size:0.82rem; color:var(--muted);">Schedule weekly laboratory slots with automatic clash detection</div>
              </div>
              <Link href="/workspace/timetable" class="btn btn-primary btn-sm">Launch</Link>
            </div>

            <div v-if="props.canAudit" style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem 1rem; background:rgba(100,116,139,0.06); border-radius:12px; border:1px solid rgba(100,116,139,0.15);">
              <div>
                <strong>System Logs &amp; Audit Trail</strong>
                <div style="font-size:0.82rem; color:var(--muted);">Search and inspect immutable activity logs, auth sessions, and security events</div>
              </div>
              <Link href="/workspace/audit" class="btn btn-primary btn-sm">Launch</Link>
            </div>
          </template>
        </div>
      </section>
    </div>

    <!-- Dedicated System Logs & Security Audit Panel (Admin View) -->
    <section v-if="props.canAudit" class="panel" style="margin-top: 1.5rem;">
      <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
          <div style="display:flex; align-items:center; gap:8px;">
            <h3 style="color:var(--navy); font-weight:800; margin:0;">System Logs &amp; Audit Trail</h3>
            <span style="background:rgba(13,95,188,0.1); color:#0d5fbc; font-size:0.75rem; font-weight:700; padding:2px 8px; border-radius:999px;">
              {{ props.auditCount || props.recentLogs?.length || 0 }} Events Recorded
            </span>
          </div>
          <p style="color:var(--muted); margin-top:0.3rem;">
            Real-time immutable audit trail tracking logins, admissions, role modifications, payment receipts, and security operations.
          </p>
        </div>
        <div style="display:flex; gap:8px;">
          <Link href="/workspace/audit" class="btn btn-primary btn-sm">
            <Icon name="shield" size="14" style="margin-right:4px;" /> View Full System Logs &rarr;
          </Link>
        </div>
      </div>

      <div class="table-wrap" style="margin-top:0.5rem;">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th style="width:160px;">Timestamp</th>
              <th>Action / Event</th>
              <th>Target Entity</th>
              <th>Actor / Trigger</th>
              <th>IP Address</th>
              <th style="text-align:right;">Details</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="log in (props.recentLogs || [])" :key="log.id">
              <td style="font-size:0.8rem; color:var(--muted); font-family:monospace; white-space:nowrap;">
                {{ log.created_at }}
              </td>
              <td>
                <Badge :type="getLogBadgeType(log.action || log.action_name)" style="font-size:0.75rem; font-weight:700;">
                  {{ formatLogAction(log.action || log.action_name) }}
                </Badge>
              </td>
              <td>
                <span style="font-weight:600; color:var(--navy); text-transform:capitalize;">
                  {{ (log.entity_type || 'system').replace(/_/g, ' ') }}
                </span>
                <span v-if="log.entity_id" style="display:block; font-family:monospace; font-size:0.75rem; color:var(--muted);">
                  {{ log.entity_id }}
                </span>
              </td>
              <td>
                <div style="font-size:0.85rem; font-weight:600; color:var(--navy);">
                  {{ log.user_name || log.user?.full_name || 'System / Automated' }}
                </div>
                <div v-if="log.user_email || log.user?.email" style="font-size:0.75rem; color:var(--muted);">
                  {{ log.user_email || log.user?.email }}
                </div>
              </td>
              <td>
                <span style="font-family:monospace; font-size:0.78rem; color:var(--muted);">
                  {{ log.ip_address || '127.0.0.1' }}
                </span>
              </td>
              <td style="text-align:right;">
                <code
                  v-if="log.payload || log.details_json"
                  style="font-size:0.72rem; background:#f1f5f9; padding:3px 7px; border-radius:6px; color:#334155; display:inline-block; max-width:240px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"
                  :title="JSON.stringify(log.payload || log.details_json)"
                >
                  {{ JSON.stringify(log.payload || log.details_json) }}
                </code>
                <span v-else style="color:var(--muted); font-size:0.78rem;">&mdash;</span>
              </td>
            </tr>
            <tr v-if="!props.recentLogs || props.recentLogs.length === 0">
              <td colspan="6" style="text-align:center; padding:2rem; color:var(--muted);">
                No system logs recorded yet.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Read-Only Workflow Case Detail Modal -->
    <Modal
      :show="Boolean(selectedCase)"
      :title="`Case Dossier: ${selectedCase?.case_id || ''}`"
      max-width="640px"
      @close="closeCaseModal"
    >
      <div v-if="selectedCase" style="display:flex; flex-direction:column; gap:1.25rem;">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem; background:#f8fafc; padding:1rem; border-radius:12px; border:1px solid #e2e8f0;">
          <div>
            <small style="color:var(--muted); text-transform:uppercase; font-size:0.72rem; font-weight:700;">Subject / Title</small>
            <div style="font-weight:700; color:var(--navy); font-size:0.95rem; margin-top:2px;">
              {{ selectedCase.title }}
            </div>
            <div v-if="selectedCase.application?.chosen_program" style="color:var(--muted); font-size:0.8rem; margin-top:2px;">
              {{ selectedCase.application.chosen_program }}
            </div>
          </div>
          <div>
            <small style="color:var(--muted); text-transform:uppercase; font-size:0.72rem; font-weight:700;">Department Unit</small>
            <div style="font-weight:600; color:var(--navy); margin-top:2px;">
              {{ selectedCase.department?.name || 'General Operations' }}
            </div>
          </div>
          <div>
            <small style="color:var(--muted); text-transform:uppercase; font-size:0.72rem; font-weight:700;">Stage</small>
            <div style="font-weight:600; color:var(--navy); margin-top:2px;">
              {{ selectedCase.stage }}
            </div>
          </div>
          <div>
            <small style="color:var(--muted); text-transform:uppercase; font-size:0.72rem; font-weight:700;">Status &amp; Priority</small>
            <div style="display:flex; gap:6px; margin-top:4px;">
              <Badge :type="selectedCase.status === 'Approved' ? 'approved' : (selectedCase.status === 'Denied' ? 'denied' : 'pending')">
                {{ selectedCase.status }}
              </Badge>
              <Badge :type="selectedCase.priority === 'Urgent' ? 'denied' : (selectedCase.priority === 'High' ? 'new' : 'approved')">
                {{ selectedCase.priority }}
              </Badge>
            </div>
          </div>
          <div style="grid-column:1 / -1;">
            <small style="color:var(--muted); text-transform:uppercase; font-size:0.72rem; font-weight:700;">Last Updated</small>
            <div style="color:var(--navy); font-size:0.86rem; margin-top:2px;">
              {{ formatTimestamp(selectedCase.updated_at) }}
            </div>
          </div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="closeCaseModal">
            Close
          </button>
          <Link
            v-if="props.canDepartment"
            :href="selectedCase.department ? `/department?dept=${encodeURIComponent(selectedCase.department.slug)}` : '/department'"
            class="btn btn-primary"
          >
            Open in Department Portal &rarr;
          </Link>
        </div>
      </div>
    </Modal>
  </PortalLayout>
</template>
