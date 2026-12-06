<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import Modal from '@/Components/Modal.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

interface CohortItem {
  id: number;
  uuid: string;
  name: string;
  code: string;
  program_id: number | null;
  program_name: string;
  delivery_mode: string;
  study_schedule: string;
  start_date: string;
  end_date: string | null;
  application_open_date: string | null;
  application_close_date: string | null;
  intake_capacity: number;
  enrolled_count: number;
  waitlisted_count: number;
  capacity_percentage: number;
  is_at_capacity: boolean;
  seats_left: number;
  status: string;
  is_open: boolean;
  description: string | null;
}

interface ProgramItem {
  id: number;
  name: string;
  category: string;
  intake_capacity: number;
  enrolled_count: number;
  capacity_percentage: number;
  is_at_capacity: boolean;
}

interface WaitlistedApp {
  id: number;
  reference: string;
  first_name: string;
  last_name: string;
  full_name: string;
  email: string;
  phone: string;
  program_name: string;
  cohort_name: string;
  study_schedule: string | null;
  submitted_at: string;
}

const props = defineProps<{
  title?: string;
  cohorts: CohortItem[];
  programs: ProgramItem[];
  waitlistedApplications: WaitlistedApp[];
  stats: {
    totalCohorts: number;
    activeIntakes: number;
    totalCapacity: number;
    totalEnrolled: number;
    totalWaitlisted: number;
    utilizationRate: number;
  };
  deliveryModes: string[];
  studySchedules: string[];
  cohortStatuses: string[];
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const activeTab = ref<'cohorts' | 'quotas' | 'waitlist'>('cohorts');

// Waitlist Pagination
const waitlistPage = ref(1);
const waitlistPerPage = 10;
const totalWaitlistPages = computed(() => Math.ceil((props.waitlistedApplications?.length || 0) / waitlistPerPage));
const paginatedWaitlist = computed(() => {
  const apps = props.waitlistedApplications || [];
  const start = (waitlistPage.value - 1) * waitlistPerPage;
  return apps.slice(start, start + waitlistPerPage);
});

// Filter & Search states
const searchQuery = ref('');
const filterProgram = ref('all');
const filterStatus = ref('all');

const filteredCohorts = computed(() => {
  return props.cohorts.filter((c) => {
    const matchesSearch =
      searchQuery.value === '' ||
      c.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      c.code.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      c.program_name.toLowerCase().includes(searchQuery.value.toLowerCase());

    const matchesProgram =
      filterProgram.value === 'all' ||
      String(c.program_id) === filterProgram.value;

    const matchesStatus =
      filterStatus.value === 'all' || c.status === filterStatus.value;

    return matchesSearch && matchesProgram && matchesStatus;
  });
});

// Stat grid definitions
const statCards = computed(() => [
  {
    icon: 'users',
    value: props.stats.totalCohorts,
    label: 'Total Cohorts',
    subtext: `${props.stats.activeIntakes} active intakes accepting applications`,
    type: 'approved' as const,
  },
  {
    icon: 'grid',
    value: `${props.stats.totalEnrolled} / ${props.stats.totalCapacity}`,
    label: 'Intake Utilization',
    subtext: `${props.stats.utilizationRate}% institutional class filling rate`,
    type: props.stats.utilizationRate >= 80 ? 'pending' as const : 'approved' as const,
  },
  {
    icon: 'clock',
    value: props.stats.totalWaitlisted,
    label: 'Priority Waitlist',
    subtext: 'Auto-routed due to filled capacity',
    type: props.stats.totalWaitlisted > 0 ? 'review' as const : 'approved' as const,
  },
  {
    icon: 'award',
    value: props.programs.length,
    label: 'Technical Programs',
    subtext: 'Configurable intake limits',
    type: 'approved' as const,
  },
]);

// -------------------------------------------------------------
// Modals & Forms State
// -------------------------------------------------------------
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showCapacityModal = ref(false);

const capacityTarget = ref<{ type: 'cohort' | 'program'; id: number; name: string; current: number } | null>(null);
const capacityForm = useForm({
  intake_capacity: 40,
});

const cohortForm = useForm({
  id: null as number | null,
  name: '',
  code: '',
  program_id: '' as number | string,
  delivery_mode: 'In-person',
  study_schedule: 'Day',
  start_date: '',
  end_date: '',
  application_open_date: '',
  application_close_date: '',
  intake_capacity: 40,
  status: 'open',
  description: '',
});

function getProgramCode(progId: number | string): string {
  const p = props.programs.find(item => String(item.id) === String(progId));
  if (!p) return 'GEN';
  const name = p.name.trim();
  const map: Record<string, string> = {
    'Software Engineering': 'SWE',
    'Web Development': 'WD',
    'IT Network System Administration': 'NET',
    'Low Voltage Cabling': 'LVC',
    'Database Systems & Data Analytics': 'DATA',
    'Digital Foundations & Career Launch': 'FND',
    'Cybersecurity': 'CYB',
    'Hardware & Maintenance': 'HW',
    'Artificial Intelligence & Productivity': 'AI',
  };
  if (map[name]) return map[name];
  const words = name.split(/[\s&+\-_]+/).filter(w => !['and', 'or', 'the', 'of', 'for', 'in', '&'].includes(w.toLowerCase()));
  const initials = words.map(w => w[0]).join('').toUpperCase();
  return initials.length >= 2 ? initials.slice(0, 4) : name.replace(/[^A-Za-z]/g, '').slice(0, 4).toUpperCase();
}

function getScheduleCode(schedule: string): string {
  const s = (schedule || '').trim().toUpperCase();
  if (s.includes('EVE') || s.includes('NIGHT')) return 'EVE';
  if (s.includes('WKD') || s.includes('WEEKEND') || s.includes('SAT')) return 'WKD';
  if (s.includes('ONL') || s.includes('SELF') || s.includes('REMOTE')) return 'ONL';
  if (s.includes('HYB')) return 'HYB';
  return 'DAY';
}

function autoGenerateCohortCode(forceNew = false) {
  const progCode = getProgramCode(cohortForm.program_id);
  const year = cohortForm.start_date ? (new Date(cohortForm.start_date).getFullYear() || new Date().getFullYear()) : new Date().getFullYear();
  const schedCode = getScheduleCode(cohortForm.study_schedule);
  const base = `${progCode}-${year}-${schedCode}`;

  const existingCodes = new Set(
    props.cohorts
      .filter(c => c.id !== cohortForm.id)
      .map(c => (c.code || '').toUpperCase())
  );

  const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
  for (let l = 0; l < letters.length; l++) {
    for (let n = 1; n <= 9; n++) {
      const candidate = `${base}-${letters[l]}${n}`;
      if (!existingCodes.has(candidate)) {
        cohortForm.code = candidate;
        return;
      }
    }
  }
  cohortForm.code = `${base}-A1`;
}

watch(
  () => [cohortForm.program_id, cohortForm.study_schedule, cohortForm.start_date],
  () => {
    if (showCreateModal.value) {
      autoGenerateCohortCode();
    }
  }
);

function openCreateModal() {
  cohortForm.reset();
  cohortForm.id = null;
  cohortForm.status = 'open';
  cohortForm.intake_capacity = 40;
  cohortForm.delivery_mode = 'In-person';
  cohortForm.study_schedule = 'Day';
  cohortForm.program_id = props.programs[0]?.id || '';
  cohortForm.start_date = new Date(Date.now() + 25 * 86400000).toISOString().split('T')[0];
  cohortForm.end_date = new Date(Date.now() + 115 * 86400000).toISOString().split('T')[0];
  cohortForm.application_open_date = new Date().toISOString().split('T')[0];
  cohortForm.application_close_date = new Date(Date.now() + 20 * 86400000).toISOString().split('T')[0];
  autoGenerateCohortCode();
  showCreateModal.value = true;
}

function openEditModal(cohort: CohortItem) {
  cohortForm.id = cohort.id;
  cohortForm.name = cohort.name;
  cohortForm.code = cohort.code;
  cohortForm.program_id = cohort.program_id || '';
  cohortForm.delivery_mode = cohort.delivery_mode;
  cohortForm.study_schedule = cohort.study_schedule;
  cohortForm.start_date = cohort.start_date || '';
  cohortForm.end_date = cohort.end_date || '';
  cohortForm.application_open_date = cohort.application_open_date || '';
  cohortForm.application_close_date = cohort.application_close_date || '';
  cohortForm.intake_capacity = cohort.intake_capacity;
  cohortForm.status = cohort.status;
  cohortForm.description = cohort.description || '';
  showEditModal.value = true;
}

function submitCreateCohort() {
  cohortForm.post('/workspace/cohorts', {
    preserveScroll: true,
    onSuccess: () => {
      showCreateModal.value = false;
      cohortForm.reset();
    },
  });
}

function submitUpdateCohort() {
  if (!cohortForm.id) return;
  cohortForm.put(`/workspace/cohorts/${cohortForm.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showEditModal.value = false;
      cohortForm.reset();
    },
  });
}

function deleteCohort(cohort: CohortItem) {
  if (confirm(`Archive or remove cohort '${cohort.name}'? Active student histories will be preserved.`)) {
    router.delete(`/workspace/cohorts/${cohort.id}`, { preserveScroll: true });
  }
}

// Quick Capacity Adjustment Modal
function openCohortCapacityModal(cohort: CohortItem) {
  capacityTarget.value = {
    type: 'cohort',
    id: cohort.id,
    name: cohort.name,
    current: cohort.intake_capacity,
  };
  capacityForm.intake_capacity = cohort.intake_capacity;
  showCapacityModal.value = true;
}

function openProgramCapacityModal(program: ProgramItem) {
  capacityTarget.value = {
    type: 'program',
    id: program.id,
    name: program.name,
    current: program.intake_capacity,
  };
  capacityForm.intake_capacity = program.intake_capacity;
  showCapacityModal.value = true;
}

function submitCapacityAdjustment() {
  if (!capacityTarget.value) return;

  const url =
    capacityTarget.value.type === 'cohort'
      ? `/workspace/cohorts/${capacityTarget.value.id}/capacity`
      : `/workspace/programs/${capacityTarget.value.id}/capacity`;

  capacityForm.post(url, {
    preserveScroll: true,
    onSuccess: () => {
      showCapacityModal.value = false;
    },
  });
}

// One-Click Waitlist Promotion
function promoteWaitlisted(app: WaitlistedApp) {
  if (
    confirm(
      `Promote ${app.full_name} (${app.reference}) from the waitlist into active enrollment? This will provision their student number, SIP credentials, and tuition ledger.`
    )
  ) {
    router.post(`/workspace/applications/${app.id}/promote-waitlist`, {}, { preserveScroll: true });
  }
}
</script>

<template>
  <PortalLayout active-sidebar="cohorts" title="Cohort &amp; Intake Management">
    <Head title="Cohort &amp; Intake Management | SmartEdge Tech Academy" />

    <FlashAlert :flash="props.flash" />

    <!-- BANNER HERO -->
    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.92),rgba(9,35,69,.8)),url('/assets/images/campus-exterior.webp')"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Academic Governance &middot; Intake &amp; Capacity Control</span>
        <h2>Cohort &amp; Intake Management Center</h2>
        <p>
          Configure customized cohort terms, define application opening/closing windows, adjust real-time laboratory seat capacities, and supervise automated waitlists across all technical disciplines.
        </p>
      </div>
      <div class="btn-row">
        <button type="button" class="btn btn-primary" @click="openCreateModal">
          <Icon name="plus" style="margin-right:6px;" /> Create New Cohort
        </button>
        <Link class="btn btn-secondary" href="/admissions-control">
          <Icon name="check-circle" style="margin-right:6px;" /> Admissions Leadership
        </Link>
      </div>
    </div>

    <!-- STATS OVERVIEW -->
    <StatGrid :stats="statCards" />

    <!-- TAB NAVIGATION -->
    <div class="cohort-tabs-bar">
      <button
        type="button"
        :class="['cohort-tab', { active: activeTab === 'cohorts' }]"
        @click="activeTab = 'cohorts'"
      >
        <Icon name="users" size="16" />
        <span>Active &amp; Scheduled Cohorts ({{ props.cohorts.length }})</span>
      </button>

      <button
        type="button"
        :class="['cohort-tab', { active: activeTab === 'quotas' }]"
        @click="activeTab = 'quotas'"
      >
        <Icon name="sliders" size="16" />
        <span>Program Intake Quotas &amp; Limits</span>
      </button>

      <button
        type="button"
        :class="['cohort-tab', { active: activeTab === 'waitlist' }]"
        @click="activeTab = 'waitlist'"
      >
        <Icon name="clock" size="16" />
        <span>
          Priority Waitlist Queue
          <span v-if="props.waitlistedApplications.length > 0" class="tab-badge">
            {{ props.waitlistedApplications.length }}
          </span>
        </span>
      </button>
    </div>

    <!-- ============================================================= -->
    <!-- TAB 1: COHORTS DIRECTORY                                     -->
    <!-- ============================================================= -->
    <section v-if="activeTab === 'cohorts'" class="panel" style="margin-top: 1.5rem;">
      <div class="panel-head" style="flex-wrap: wrap; gap: 1rem;">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Institutional Cohorts Directory</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">
            Manage laboratory cohort terms, view active enrollment percentages, and update seat allocations.
          </p>
        </div>

        <!-- Filter & Search Toolbar -->
        <div style="display: flex; gap: 0.6rem; align-items: center; flex-wrap: wrap;">
          <div class="filter-input-wrap">
            <Icon name="search" size="14" style="color: #64748b;" />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search cohorts, codes, tracks..."
              class="cohort-filter-input"
            />
          </div>

          <select v-model="filterProgram" class="cohort-select">
            <option value="all">All Programs</option>
            <option v-for="p in props.programs" :key="p.id" :value="String(p.id)">
              {{ p.name }}
            </option>
          </select>

          <select v-model="filterStatus" class="cohort-select">
            <option value="all">All Statuses</option>
            <option value="open">Open for Applications</option>
            <option value="closing_soon">Closing Soon</option>
            <option value="waitlisting">Waitlisting Only</option>
            <option value="upcoming">Upcoming</option>
            <option value="in_progress">In Progress</option>
            <option value="completed">Completed</option>
            <option value="archived">Archived</option>
          </select>

          <button type="button" class="btn btn-primary btn-sm" @click="openCreateModal">
            <Icon name="plus" size="14" /> New Cohort
          </button>
        </div>
      </div>

      <!-- Cohorts Grid Cards -->
      <div v-if="filteredCohorts.length > 0" class="cohort-cards-grid">
        <div
          v-for="c in filteredCohorts"
          :key="c.id"
          class="cohort-card"
        >
          <div class="cohort-card-top">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:0.5rem;">
              <span class="cohort-code-badge">{{ c.code }}</span>
              <span :class="['status-pill', c.status]">
                {{ c.status.replace('_', ' ').toUpperCase() }}
              </span>
            </div>

            <h4 class="cohort-title">{{ c.name }}</h4>
            <div class="cohort-program-sub">
              <Icon name="book-open" size="12" style="color:#d97706;" />
              <strong>{{ c.program_name }}</strong>
            </div>
          </div>

          <div class="cohort-card-meta">
            <div class="meta-item">
              <Icon name="calendar" size="12" />
              <span>Term: <strong>{{ c.start_date }}</strong> to <strong>{{ c.end_date || 'TBD' }}</strong></span>
            </div>
            <div class="meta-item">
              <Icon name="clock" size="12" />
              <span>Shift: <strong>{{ c.study_schedule }}</strong> ({{ c.delivery_mode }})</span>
            </div>
            <div v-if="c.application_close_date" class="meta-item">
              <Icon name="alert-triangle" size="12" style="color:#f59e0b;" />
              <span>Deadline: <strong>{{ c.application_close_date }}</strong></span>
            </div>
          </div>

          <!-- Capacity Meter -->
          <div class="cohort-meter-box">
            <div class="meter-text">
              <span>Intake Quota: <strong>{{ c.enrolled_count }} / {{ c.intake_capacity }}</strong> seats</span>
              <span :class="['meter-pct', { 'full': c.is_at_capacity, 'warning': c.capacity_percentage >= 80 }]">
                {{ c.capacity_percentage }}%
              </span>
            </div>
            <div class="meter-track">
              <div
                class="meter-fill"
                :style="`width:${Math.min(100, c.capacity_percentage)}%; background:${c.is_at_capacity ? '#ef4444' : (c.capacity_percentage >= 80 ? '#f59e0b' : '#10b981')};`"
              />
            </div>
            <div class="meter-sub">
              <span v-if="c.seats_left > 0" class="text-seats-left">{{ c.seats_left }} seats available</span>
              <span v-else class="text-at-cap">Cohort at full capacity (Waitlist Active)</span>
              <span v-if="c.waitlisted_count > 0" class="badge-waitlist-count">{{ c.waitlisted_count }} waitlisted</span>
            </div>
          </div>

          <!-- Card Actions Row -->
          <div class="cohort-card-actions">
            <button
              type="button"
              class="btn-card-action"
              title="Quickly adjust seat capacity"
              @click="openCohortCapacityModal(c)"
            >
              <Icon name="sliders" size="13" /> Adjust Capacity
            </button>
            <button
              type="button"
              class="btn-card-action"
              title="Edit cohort dates and details"
              @click="openEditModal(c)"
            >
              <Icon name="edit" size="13" /> Edit
            </button>
            <button
              type="button"
              class="btn-card-action danger"
              title="Archive cohort"
              @click="deleteCohort(c)"
            >
              <Icon name="trash" size="13" />
            </button>
          </div>
        </div>
      </div>

      <div v-else class="empty-cohorts-box">
        <Icon name="search" size="36" style="color:var(--muted); margin-bottom:0.75rem;" />
        <h4>No cohorts match your current filter</h4>
        <p style="color:var(--muted); margin-bottom:1rem;">Clear your filters or create a new custom cohort term.</p>
        <button type="button" class="btn btn-secondary btn-sm" @click="searchQuery = ''; filterProgram = 'all'; filterStatus = 'all';">
          Reset Filters
        </button>
      </div>
    </section>

    <!-- ============================================================= -->
    <!-- TAB 2: PROGRAM INTAKE QUOTAS & CAPACITY SLIDER                -->
    <!-- ============================================================= -->
    <section v-if="activeTab === 'quotas'" class="panel" style="margin-top: 1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Program-Level Intake Capacity Quotas</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">
            Directly adjust the institutional intake capacity ceiling for each specialized technical discipline.
          </p>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Program Discipline</th>
              <th>Category</th>
              <th>Active Students</th>
              <th>Intake Quota</th>
              <th>Capacity Utilization</th>
              <th>Status</th>
              <th>Adjust Intake Limit</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in props.programs" :key="p.id">
              <td>
                <strong>{{ p.name }}</strong>
              </td>
              <td><span style="color:var(--muted);">{{ p.category }}</span></td>
              <td><strong>{{ p.enrolled_count }}</strong> enrolled</td>
              <td>
                <span class="quota-pill">{{ p.intake_capacity }} seats</span>
              </td>
              <td>
                <div style="display:flex; align-items:center; gap:8px;">
                  <div style="flex:1; height:8px; background:#e2e8f0; border-radius:4px; overflow:hidden; min-width:80px;">
                    <div
                      :style="`width:${Math.min(100, p.capacity_percentage)}%; height:100%; background:${p.is_at_capacity ? '#ef4444' : (p.capacity_percentage >= 80 ? '#f59e0b' : '#10b981')};`"
                    />
                  </div>
                  <small style="font-weight:700;">{{ p.capacity_percentage }}%</small>
                </div>
              </td>
              <td>
                <Badge :type="p.is_at_capacity ? 'denied' : (p.capacity_percentage >= 80 ? 'pending' : 'approved')">
                  {{ p.is_at_capacity ? 'At Capacity' : (p.capacity_percentage >= 80 ? 'Filling Fast' : 'Seats Open') }}
                </Badge>
              </td>
              <td>
                <button
                  type="button"
                  class="btn btn-secondary btn-sm"
                  style="display:inline-flex; align-items:center; gap:5px;"
                  @click="openProgramCapacityModal(p)"
                >
                  <Icon name="sliders" size="13" /> Adjust Limit
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- ============================================================= -->
    <!-- TAB 3: PRIORITY WAITLIST QUEUE                                -->
    <!-- ============================================================= -->
    <section v-if="activeTab === 'waitlist'" class="panel" style="margin-top: 1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Priority Waitlist Registry</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">
            Applicants automatically placed on hold because their chosen program or cohort reached maximum capacity.
          </p>
        </div>
      </div>

      <!-- Info alert banner -->
      <div class="waitlist-info-banner">
        <Icon name="alert-circle" size="20" style="color: #0284c7; flex-shrink: 0;" />
        <div style="font-size:0.88rem; line-height: 1.5;">
          <strong>Automated Waitlist Policy:</strong> When prospective students apply to a track or cohort that is currently at 100% capacity, our intake gateway immediately assigns them to the priority waitlist without rejecting their dossier. When an administrator raises the seat limit or a registered applicant withdraws, click <strong>"Promote &amp; Admit"</strong> to instantly confer official student status.
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Dossier Reference</th>
              <th>Applicant Name</th>
              <th>Applied Program</th>
              <th>Assigned Cohort</th>
              <th>Preferred Shift</th>
              <th>Submitted Date</th>
              <th>Decision Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="app in paginatedWaitlist" :key="app.id">
              <td>
                <span class="font-mono" style="font-weight:700; color:var(--navy);">{{ app.reference }}</span>
              </td>
              <td>
                <div>
                  <strong>{{ app.full_name }}</strong>
                  <small style="display:block; color:var(--muted);">{{ app.email }} &middot; {{ app.phone }}</small>
                </div>
              </td>
              <td>{{ app.program_name }}</td>
              <td>
                <span class="cohort-tag">{{ app.cohort_name }}</span>
              </td>
              <td>{{ app.study_schedule || 'Day' }}</td>
              <td>{{ app.submitted_at }}</td>
              <td>
                <button
                  type="button"
                  class="btn btn-primary btn-sm"
                  style="display:inline-flex; align-items:center; gap:5px;"
                  @click="promoteWaitlisted(app)"
                >
                  <Icon name="check-circle" size="13" /> Promote &amp; Admit
                </button>
              </td>
            </tr>

            <tr v-if="props.waitlistedApplications.length === 0">
              <td colspan="7" class="empty" style="text-align:center; padding:3rem 1rem; color:var(--muted);">
                <Icon name="check-circle" size="32" style="color:#10b981; display:block; margin:0 auto 0.5rem;" />
                <strong>The Priority Waitlist is currently empty.</strong>
                <p style="margin:0.25rem 0 0; font-size:0.85rem;">All active applications have available cohort seats or have already been enrolled.</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Waitlist Pagination Controls -->
      <div v-if="totalWaitlistPages > 1" style="display:flex; justify-content:space-between; align-items:center; padding:1rem 0 0.5rem; margin-top:1rem; border-top:1px solid var(--line);">
        <span style="font-size:0.85rem; color:#64748b;">
          Showing <strong>{{ (waitlistPage - 1) * waitlistPerPage + 1 }}</strong> to <strong>{{ Math.min(waitlistPage * waitlistPerPage, props.waitlistedApplications.length) }}</strong> of <strong>{{ props.waitlistedApplications.length }}</strong> waitlisted applicants
        </span>
        <div style="display:flex; gap:0.4rem;">
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            :disabled="waitlistPage <= 1"
            @click="waitlistPage--"
          >
            ‹ Previous
          </button>
          <button
            v-for="p in totalWaitlistPages"
            :key="p"
            type="button"
            class="btn btn-sm"
            :class="waitlistPage === p ? 'btn-primary' : 'btn-secondary'"
            @click="waitlistPage = p"
          >
            {{ p }}
          </button>
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            :disabled="waitlistPage >= totalWaitlistPages"
            @click="waitlistPage++"
          >
            Next ›
          </button>
        </div>
      </div>
    </section>

    <!-- ============================================================= -->
    <!-- MODAL: CREATE NEW COHORT                                      -->
    <!-- ============================================================= -->
    <Modal
      :show="showCreateModal"
      title="Create Custom Academic Cohort"
      max-width="700px"
      @close="showCreateModal = false"
    >
      <form @submit.prevent="submitCreateCohort">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
          <div style="grid-column: span 2;">
            <label class="form-label">Cohort Name / Title *</label>
            <input
              v-model="cohortForm.name"
              type="text"
              required
              placeholder="e.g. 2026 Q3 Evening Bootcamp"
              class="form-input"
            />
            <small class="form-help">Descriptive public and institutional name for this student intake group.</small>
          </div>

          <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
              <label class="form-label" style="margin: 0;">Cohort Code (Strictly Auto-Generated) *</label>
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                style="padding: 0.2rem 0.55rem; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 4px;"
                title="Regenerate collision-free code"
                @click="autoGenerateCohortCode(true)"
              >
                <Icon name="wand" size="12" /> Generate Code
              </button>
            </div>
            <div style="position: relative;">
              <input
                v-model="cohortForm.code"
                type="text"
                required
                readonly
                placeholder="Auto-generating (e.g. SWE-2026-DAY-A1)..."
                class="form-input font-mono"
                style="background: #f8fafc; font-weight: 700; color: #0284c7; letter-spacing: 0.05em;"
              />
              <span style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); font-size: 0.72rem; color: #10b981; font-weight: 700; display: inline-flex; align-items: center; gap: 3px;">
                <Icon name="check-circle" size="12" /> Auto
              </span>
            </div>
            <small class="form-help">Strictly auto-generated: {PROGRAM-CODE}–{YEAR}–{SCHEDULE}–{UNIQUE-SUFFIX}.</small>
          </div>

          <div>
            <label class="form-label">Technical Program Discipline</label>
            <select v-model="cohortForm.program_id" class="form-input">
              <option value="">General Academy / Cross-Track</option>
              <option v-for="p in props.programs" :key="p.id" :value="p.id">
                {{ p.name }}
              </option>
            </select>
          </div>

          <div>
            <label class="form-label">Delivery Mode *</label>
            <select v-model="cohortForm.delivery_mode" class="form-input">
              <option v-for="m in props.deliveryModes" :key="m" :value="m">{{ m }}</option>
            </select>
          </div>

          <div>
            <label class="form-label">Study Schedule / Shift *</label>
            <select v-model="cohortForm.study_schedule" class="form-input">
              <option v-for="s in props.studySchedules" :key="s" :value="s">{{ s }}</option>
            </select>
          </div>

          <div>
            <label class="form-label">Term Start Date *</label>
            <input
              v-model="cohortForm.start_date"
              type="date"
              required
              class="form-input"
            />
          </div>

          <div>
            <label class="form-label">Term End Date</label>
            <input
              v-model="cohortForm.end_date"
              type="date"
              class="form-input"
            />
          </div>

          <div>
            <label class="form-label">Application Opening Date</label>
            <input
              v-model="cohortForm.application_open_date"
              type="date"
              class="form-input"
            />
          </div>

          <div>
            <label class="form-label">Application Hard Deadline</label>
            <input
              v-model="cohortForm.application_close_date"
              type="date"
              class="form-input"
            />
          </div>

          <div>
            <label class="form-label">Intake Seat Capacity *</label>
            <input
              v-model.number="cohortForm.intake_capacity"
              type="number"
              min="1"
              max="500"
              required
              class="form-input"
            />
          </div>

          <div>
            <label class="form-label">Initial Status *</label>
            <select v-model="cohortForm.status" class="form-input">
              <option v-for="st in props.cohortStatuses" :key="st" :value="st">
                {{ st.replace('_', ' ').toUpperCase() }}
              </option>
            </select>
          </div>

          <div style="grid-column: span 2;">
            <label class="form-label">Description / Lab Specifics</label>
            <textarea
              v-model="cohortForm.description"
              rows="3"
              placeholder="Outline physical laboratory workstation requirements, target competencies, or cohort prerequisites..."
              class="form-input"
            />
          </div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:0.75rem; margin-top:1.5rem;">
          <button type="button" class="btn btn-secondary" @click="showCreateModal = false">
            Cancel
          </button>
          <button type="submit" class="btn btn-primary" :disabled="cohortForm.processing">
            <Icon name="check" size="14" style="margin-right:5px;" />
            <span>{{ cohortForm.processing ? 'Creating...' : 'Create Cohort' }}</span>
          </button>
        </div>
      </form>
    </Modal>

    <!-- ============================================================= -->
    <!-- MODAL: EDIT COHORT                                            -->
    <!-- ============================================================= -->
    <Modal
      :show="showEditModal"
      title="Edit Cohort Term Parameters"
      max-width="700px"
      @close="showEditModal = false"
    >
      <form @submit.prevent="submitUpdateCohort">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
          <div style="grid-column: span 2;">
            <label class="form-label">Cohort Name / Title *</label>
            <input
              v-model="cohortForm.name"
              type="text"
              required
              class="form-input"
            />
          </div>

          <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
              <label class="form-label" style="margin: 0;">Cohort Code *</label>
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                style="padding: 0.2rem 0.55rem; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 4px;"
                title="Regenerate code using strict formula"
                @click="autoGenerateCohortCode(true)"
              >
                <Icon name="wand" size="12" /> Auto-Regenerate
              </button>
            </div>
            <input
              v-model="cohortForm.code"
              type="text"
              required
              class="form-input font-mono"
              style="font-weight: 700; color: #0284c7; letter-spacing: 0.05em;"
            />
            <small class="form-help">Strict formula: {PROGRAM-CODE}–{YEAR}–{SCHEDULE}–{UNIQUE-SUFFIX}.</small>
          </div>

          <div>
            <label class="form-label">Technical Program Discipline</label>
            <select v-model="cohortForm.program_id" class="form-input">
              <option value="">General Academy / Cross-Track</option>
              <option v-for="p in props.programs" :key="p.id" :value="p.id">
                {{ p.name }}
              </option>
            </select>
          </div>

          <div>
            <label class="form-label">Delivery Mode *</label>
            <select v-model="cohortForm.delivery_mode" class="form-input">
              <option v-for="m in props.deliveryModes" :key="m" :value="m">{{ m }}</option>
            </select>
          </div>

          <div>
            <label class="form-label">Study Schedule / Shift *</label>
            <select v-model="cohortForm.study_schedule" class="form-input">
              <option v-for="s in props.studySchedules" :key="s" :value="s">{{ s }}</option>
            </select>
          </div>

          <div>
            <label class="form-label">Term Start Date *</label>
            <input
              v-model="cohortForm.start_date"
              type="date"
              required
              class="form-input"
            />
          </div>

          <div>
            <label class="form-label">Term End Date</label>
            <input
              v-model="cohortForm.end_date"
              type="date"
              class="form-input"
            />
          </div>

          <div>
            <label class="form-label">Application Opening Date</label>
            <input
              v-model="cohortForm.application_open_date"
              type="date"
              class="form-input"
            />
          </div>

          <div>
            <label class="form-label">Application Hard Deadline</label>
            <input
              v-model="cohortForm.application_close_date"
              type="date"
              class="form-input"
            />
          </div>

          <div>
            <label class="form-label">Intake Seat Capacity *</label>
            <input
              v-model.number="cohortForm.intake_capacity"
              type="number"
              min="1"
              max="500"
              required
              class="form-input"
            />
          </div>

          <div>
            <label class="form-label">Cohort Status *</label>
            <select v-model="cohortForm.status" class="form-input">
              <option v-for="st in props.cohortStatuses" :key="st" :value="st">
                {{ st.replace('_', ' ').toUpperCase() }}
              </option>
            </select>
          </div>

          <div style="grid-column: span 2;">
            <label class="form-label">Description / Lab Specifics</label>
            <textarea
              v-model="cohortForm.description"
              rows="3"
              class="form-input"
            />
          </div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:0.75rem; margin-top:1.5rem;">
          <button type="button" class="btn btn-secondary" @click="showEditModal = false">
            Cancel
          </button>
          <button type="submit" class="btn btn-primary" :disabled="cohortForm.processing">
            <Icon name="check" size="14" style="margin-right:5px;" />
            <span>{{ cohortForm.processing ? 'Saving...' : 'Save Changes' }}</span>
          </button>
        </div>
      </form>
    </Modal>

    <!-- ============================================================= -->
    <!-- MODAL: QUICK CAPACITY ADJUSTMENT                              -->
    <!-- ============================================================= -->
    <Modal
      :show="showCapacityModal"
      title="Adjust Intake Capacity Limit"
      max-width="480px"
      @close="showCapacityModal = false"
    >
      <form v-if="capacityTarget" @submit.prevent="submitCapacityAdjustment">
        <div style="margin-bottom:1rem;">
          <small style="color:var(--muted); text-transform:uppercase; font-weight:700;">
            Adjusting {{ capacityTarget.type === 'cohort' ? 'Cohort' : 'Program' }}
          </small>
          <h4 style="margin:0.25rem 0 0.5rem; color:var(--navy); font-size:1.15rem;">
            {{ capacityTarget.name }}
          </h4>
          <p style="color:var(--muted); font-size:0.85rem; line-height:1.45;">
            Modify the maximum intake quota. Increasing capacity allows applicants currently on the waitlist to be admitted.
          </p>
        </div>

        <div style="margin-bottom:1.5rem;">
          <label class="form-label">New Seat Capacity Limit *</label>
          <div style="display:flex; align-items:center; gap:0.5rem;">
            <input
              v-model.number="capacityForm.intake_capacity"
              type="number"
              min="1"
              max="500"
              required
              class="form-input"
              style="font-size:1.1rem; font-weight:750;"
            />
            <span style="font-weight:700; color:var(--muted);">Seats</span>
          </div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:0.75rem;">
          <button type="button" class="btn btn-secondary" @click="showCapacityModal = false">
            Cancel
          </button>
          <button type="submit" class="btn btn-primary" :disabled="capacityForm.processing">
            <Icon name="check" size="14" style="margin-right:5px;" />
            <span>Save Capacity</span>
          </button>
        </div>
      </form>
    </Modal>
  </PortalLayout>
</template>

<style scoped>
.cohort-tabs-bar {
  display: flex;
  gap: 0.5rem;
  border-bottom: 2px solid var(--line);
  margin-top: 1.5rem;
  overflow-x: auto;
}

.cohort-tab {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 0.85rem 1.25rem;
  background: none;
  border: none;
  border-bottom: 3px solid transparent;
  color: var(--muted);
  font-weight: 750;
  font-size: 0.92rem;
  cursor: pointer;
  transition: all 0.2s ease;
  white-space: nowrap;
}

.cohort-tab:hover {
  color: var(--navy);
}

.cohort-tab.active {
  color: var(--navy);
  border-bottom-color: #f2912b;
}

.tab-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.15rem 0.5rem;
  border-radius: 999px;
  background: #f59e0b;
  color: #ffffff;
  font-size: 0.72rem;
  font-weight: 850;
}

/* Filters */
.filter-input-wrap {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #ffffff;
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 0.45rem 0.75rem;
}

.cohort-filter-input {
  border: none;
  outline: none;
  font-size: 0.85rem;
  min-width: 190px;
}

.cohort-select {
  padding: 0.45rem 0.75rem;
  border: 1px solid var(--line);
  border-radius: 8px;
  background: #ffffff;
  font-size: 0.85rem;
  color: var(--ink);
  outline: none;
}

/* Cohort Cards */
.cohort-cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 1.25rem;
  padding-top: 1rem;
}

.cohort-card {
  background: #ffffff;
  border: 1px solid var(--line);
  border-radius: 14px;
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  box-shadow: 0 4px 14px rgba(5, 29, 57, 0.04);
  transition: transform 0.2s, box-shadow 0.2s;
}

.cohort-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(5, 29, 57, 0.08);
}

.cohort-code-badge {
  font-family: 'JetBrains Mono', monospace;
  font-size: 0.75rem;
  font-weight: 750;
  padding: 0.2rem 0.5rem;
  border-radius: 6px;
  background: #f1f5f9;
  color: #334155;
}

.status-pill {
  font-size: 0.7rem;
  font-weight: 800;
  padding: 0.2rem 0.55rem;
  border-radius: 999px;
  letter-spacing: 0.03em;
}

.status-pill.open {
  background: #dcfce7;
  color: #166534;
}

.status-pill.closing_soon {
  background: #fef3c7;
  color: #92400e;
}

.status-pill.waitlisting {
  background: #fee2e2;
  color: #991b1b;
}

.status-pill.upcoming {
  background: #e0f2fe;
  color: #075985;
}

.status-pill.in_progress {
  background: #ede9fe;
  color: #5b21b6;
}

.status-pill.completed,
.status-pill.archived {
  background: #f1f5f9;
  color: #475569;
}

.cohort-title {
  margin: 0 0 0.35rem;
  font-size: 1.05rem;
  font-weight: 800;
  color: var(--navy);
  line-height: 1.35;
}

.cohort-program-sub {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 0.82rem;
  color: var(--muted);
}

.cohort-card-meta {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  margin: 0.85rem 0;
  padding: 0.75rem;
  background: #f8fafc;
  border-radius: 8px;
  font-size: 0.8rem;
  color: #475569;
}

.meta-item {
  display: flex;
  align-items: center;
  gap: 6px;
}

/* Meter */
.cohort-meter-box {
  margin-bottom: 1rem;
}

.meter-text {
  display: flex;
  justify-content: space-between;
  font-size: 0.82rem;
  margin-bottom: 0.35rem;
  color: #334155;
}

.meter-pct {
  font-weight: 800;
  color: #10b981;
}

.meter-pct.warning {
  color: #f59e0b;
}

.meter-pct.full {
  color: #ef4444;
}

.meter-track {
  width: 100%;
  height: 8px;
  background: #e2e8f0;
  border-radius: 999px;
  overflow: hidden;
}

.meter-fill {
  height: 100%;
  border-radius: 999px;
  transition: width 0.3s ease;
}

.meter-sub {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 0.4rem;
  font-size: 0.75rem;
}

.text-seats-left {
  color: #d97706;
  font-weight: 750;
}

.text-at-cap {
  color: #dc2626;
  font-weight: 750;
}

.badge-waitlist-count {
  background: #fee2e2;
  color: #991b1b;
  padding: 0.1rem 0.45rem;
  border-radius: 6px;
  font-weight: 750;
  font-size: 0.7rem;
}

/* Card Actions */
.cohort-card-actions {
  display: flex;
  gap: 0.45rem;
  border-top: 1px solid var(--line);
  padding-top: 0.75rem;
}

.btn-card-action {
  flex: 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  padding: 0.45rem 0.65rem;
  border-radius: 8px;
  border: 1px solid var(--line);
  background: #ffffff;
  color: var(--navy);
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.15s;
}

.btn-card-action:hover {
  background: #f1f5f9;
  border-color: #cbd5e1;
}

.btn-card-action.danger {
  flex: 0 0 auto;
  color: #dc2626;
}

.btn-card-action.danger:hover {
  background: #fef2f2;
  border-color: #fca5a5;
}

.empty-cohorts-box {
  text-align: center;
  padding: 4rem 1rem;
}

/* Quotas */
.quota-pill {
  font-weight: 800;
  color: var(--navy);
  font-size: 0.88rem;
}

/* Waitlist Banner */
.waitlist-info-banner {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  border-radius: 12px;
  padding: 0.85rem 1rem;
  margin-bottom: 1.25rem;
  color: #0369a1;
}

.cohort-tag {
  display: inline-block;
  background: #f1f5f9;
  color: #334155;
  font-weight: 700;
  padding: 0.2rem 0.5rem;
  border-radius: 6px;
  font-size: 0.78rem;
}

/* Form inputs in Modals */
.form-label {
  display: block;
  font-size: 0.82rem;
  font-weight: 750;
  color: var(--navy);
  margin-bottom: 0.35rem;
}

.form-input {
  width: 100%;
  padding: 0.55rem 0.75rem;
  border: 1px solid var(--line);
  border-radius: 8px;
  background: #ffffff;
  font-size: 0.9rem;
  color: var(--ink);
  outline: none;
  box-sizing: border-box;
}

.form-input:focus {
  border-color: var(--blue);
  box-shadow: 0 0 0 3px rgba(13, 95, 188, 0.12);
}

.form-help {
  display: block;
  font-size: 0.75rem;
  color: var(--muted);
  margin-top: 0.25rem;
}
</style>

