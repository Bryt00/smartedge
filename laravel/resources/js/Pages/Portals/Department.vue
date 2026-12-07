<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import Modal from '@/Components/Modal.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import type { DepartmentItem } from '@/types';

interface DepartmentCaseItem {
  id: string;
  department: string;
  departmentName?: string;
  title: string;
  requester?: string;
  status: string;
  stage: string;
  assigned?: string;
  assignedStaffId?: string | null;
  priority: string;
  decisionReason?: string | null;
  updated?: string;
  sourceType?: string;
  isSlaBreached?: boolean;
  notesCount?: number;
}

interface StaffOption {
  id: string;
  name: string;
  position: string;
  department?: string;
  email?: string;
}

interface DepartmentAssignmentItem {
  department: string;
  departmentName?: string;
  staffId: string;
  staff?: {
    id: string;
    name: string;
    position: string;
    photo?: string;
  } | null;
  assignedRole?: string;
  assignmentType?: string;
  assignedBy?: string;
  assignedAt?: string;
}

interface CaseNoteItem {
  id: number;
  author_name: string;
  note: string;
  is_internal: boolean;
  created_at: string;
}

const props = defineProps<{
  activeDepartment: DepartmentItem;
  departments?: DepartmentItem[];
  cases?: DepartmentCaseItem[];
  staff?: StaffOption[];
  assignments?: DepartmentAssignmentItem[];
  allowDecision?: boolean;
  canAdvance?: boolean;
  canAssignStaff?: boolean;
  canCreateCase?: boolean;
  canSwitchDepartments?: boolean;
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const activeDept = computed(() => props.activeDepartment);

const deptCases = computed<DepartmentCaseItem[]>(() => {
  const slug = activeDept.value?.slug;
  return (props.cases || []).filter((c) => !slug || c.department === slug);
});

const deptAssignments = computed<DepartmentAssignmentItem[]>(() => {
  const slug = activeDept.value?.slug;
  return (props.assignments || []).filter((a) => a.department === slug);
});

const openCasesCount = computed(() =>
  deptCases.value.filter((c) => !['Approved', 'Denied', 'Closed'].includes(c.status)).length
);

const pendingCasesCount = computed(() =>
  deptCases.value.filter((c) => ['Pending', 'New'].includes(c.status)).length
);

const urgentOrBreachedCount = computed(() =>
  deptCases.value.filter((c) => c.priority === 'Urgent' || c.isSlaBreached).length
);

const stats = computed(() => [
  {
    icon: 'folder',
    value: openCasesCount.value,
    label: 'Open Queue Cases',
    subtext: `${pendingCasesCount.value} awaiting triage`,
    type: (pendingCasesCount.value > 0 ? 'pending' : 'new') as 'pending' | 'new',
  },
  {
    icon: 'alert-triangle',
    value: urgentOrBreachedCount.value,
    label: 'Urgent / SLA Alerts',
    subtext: urgentOrBreachedCount.value > 0 ? 'Requires immediate review' : 'All SLAs on track',
    type: (urgentOrBreachedCount.value > 0 ? 'denied' : 'approved') as 'denied' | 'approved',
  },
  {
    icon: 'users',
    value: deptAssignments.value.length,
    label: 'Assigned Department Staff',
    subtext: activeDept.value?.leadPosition || 'Department Lead',
    type: 'approved' as const,
  },
  {
    icon: 'trending-up',
    value: `${activeDept.value?.serviceLevel || 94}%`,
    label: 'Service Level SLA',
    subtext: `Health ${activeDept.value?.health || 94}% · Target 92%+`,
    type: 'approved' as const,
  },
]);

// Filters & Search
const searchQuery = ref('');
const statusFilter = ref<'all' | 'open' | 'pending' | 'urgent' | 'sla' | 'resolved'>('all');
const priorityFilter = ref<string>('all');

const filteredCases = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  return deptCases.value.filter((c) => {
    if (statusFilter.value === 'open' && ['Approved', 'Denied', 'Closed'].includes(c.status)) {
      return false;
    }
    if (statusFilter.value === 'pending' && !['Pending', 'New'].includes(c.status)) {
      return false;
    }
    if (statusFilter.value === 'urgent' && c.priority !== 'Urgent') {
      return false;
    }
    if (statusFilter.value === 'sla' && !c.isSlaBreached) {
      return false;
    }
    if (statusFilter.value === 'resolved' && !['Approved', 'Denied', 'Closed'].includes(c.status)) {
      return false;
    }
    if (priorityFilter.value !== 'all' && c.priority !== priorityFilter.value) {
      return false;
    }
    if (q !== '') {
      const hay = `${c.id} ${c.title} ${c.assigned || ''} ${c.requester || ''} ${c.stage}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
});

function switchDept(e: Event) {
  const slug = (e.target as HTMLSelectElement).value;
  searchQuery.value = '';
  statusFilter.value = 'all';
  priorityFilter.value = 'all';
  router.get('/department', { dept: slug }, { preserveState: true, preserveScroll: true });
}

function getCsrfToken(): string {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function initials(name?: string | null): string {
  const parts = (name || 'SE').trim().split(/\s+/);
  return ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || 'SE';
}

// --- CREATE CASE MODAL ---
const showCreateModal = ref(false);
const createForm = useForm({
  department_id: '',
  title: '',
  requester_type: 'Staff',
  priority: 'Normal',
  assigned_staff_id: '',
  initial_note: '',
});

function openCreateCaseModal() {
  createForm.reset();
  createForm.clearErrors();
  createForm.department_id = activeDept.value?.id || '';
  createForm.requester_type = activeDept.value?.slug === 'helpdesk-technology' ? 'Student' : 'Staff';
  createForm.priority = 'Normal';
  showCreateModal.value = true;
}

function submitCreateCase() {
  createForm.department_id = activeDept.value?.id || createForm.department_id;
  createForm.post('/cases', {
    preserveScroll: true,
    onSuccess: () => {
      showCreateModal.value = false;
      createForm.reset();
    },
  });
}

// --- CASE INSPECTOR MODAL (ASSIGN, NOTES, ADVANCE, DECISION) ---
const activeCase = ref<DepartmentCaseItem | null>(null);
const caseNotes = ref<CaseNoteItem[]>([]);
const loadingNotes = ref(false);
const assignStaffId = ref('');
const assignBusy = ref(false);
const newNoteText = ref('');
const newNoteInternal = ref(true);
const noteBusy = ref(false);
const decisionReason = ref('');
const actionError = ref('');
const actionBusy = ref(false);

async function openCaseInspector(c: DepartmentCaseItem) {
  activeCase.value = c;
  assignStaffId.value = c.assignedStaffId || '';
  newNoteText.value = '';
  newNoteInternal.value = true;
  decisionReason.value = '';
  actionError.value = '';
  caseNotes.value = [];
  await fetchCaseNotes(c.id);
}

function closeCaseInspector() {
  activeCase.value = null;
  actionError.value = '';
}

async function fetchCaseNotes(caseId: string) {
  loadingNotes.value = true;
  try {
    const res = await fetch(`/cases/${encodeURIComponent(caseId)}/notes`, {
      headers: { Accept: 'application/json' },
    });
    if (res.ok) {
      const data = await res.json();
      caseNotes.value = data.notes || [];
    }
  } catch {
    // Non-blocking fallback
  } finally {
    loadingNotes.value = false;
  }
}

async function submitAssignStaff() {
  if (!activeCase.value || !assignStaffId.value) return;
  assignBusy.value = true;
  actionError.value = '';
  try {
    const res = await fetch(`/cases/${encodeURIComponent(activeCase.value.id)}/assign`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: JSON.stringify({ staff_id: assignStaffId.value }),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      actionError.value = data.error || 'Unable to assign staff member.';
      return;
    }
    activeCase.value.assigned = data.assigned_name;
    activeCase.value.assignedStaffId = data.assigned_staff_id;
    activeCase.value.stage = data.stage;
    activeCase.value.status = data.status;
    router.reload({ only: ['cases', 'activeDepartment'], preserveScroll: true });
  } catch {
    actionError.value = 'Network error while assigning staff.';
  } finally {
    assignBusy.value = false;
  }
}

async function submitCaseNote() {
  if (!activeCase.value || newNoteText.value.trim().length < 3) return;
  noteBusy.value = true;
  actionError.value = '';
  try {
    const res = await fetch(`/cases/${encodeURIComponent(activeCase.value.id)}/notes`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: JSON.stringify({
        note: newNoteText.value.trim(),
        is_internal: newNoteInternal.value,
      }),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      actionError.value = data.error || 'Unable to post note.';
      return;
    }
    if (data.note) {
      caseNotes.value.unshift(data.note);
    }
    activeCase.value.notesCount = (activeCase.value.notesCount || 0) + 1;
    newNoteText.value = '';
    router.reload({ only: ['cases'], preserveScroll: true });
  } catch {
    actionError.value = 'Network error while saving note.';
  } finally {
    noteBusy.value = false;
  }
}

function advanceStage(caseId: string) {
  router.post(`/api/cases/${encodeURIComponent(caseId)}/advance`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      if (activeCase.value?.id === caseId) {
        closeCaseInspector();
      }
    },
  });
}

async function executeDecision(decision: 'Approved' | 'Denied') {
  if (!activeCase.value) return;
  actionBusy.value = true;
  actionError.value = '';
  const reason = decisionReason.value.trim() || `Marked ${decision} via department workspace.`;
  router.post(`/api/cases/${encodeURIComponent(activeCase.value.id)}/decision`, {
    decision,
    reason,
  }, {
    preserveScroll: true,
    onSuccess: () => {
      actionBusy.value = false;
      closeCaseInspector();
    },
    onError: () => {
      actionBusy.value = false;
      actionError.value = 'Decision could not be completed. Verify permissions and case state.';
    },
  });
}

function statusBadgeType(status?: string): 'approved' | 'denied' | 'pending' | 'new' {
  const s = (status || '').toLowerCase();
  if (s === 'approved' || s === 'resolved' || s === 'closed') return 'approved';
  if (s === 'denied') return 'denied';
  if (s === 'new') return 'new';
  return 'pending';
}

function priorityBadgeType(priority?: string): 'approved' | 'denied' | 'pending' | 'normal' {
  const p = (priority || '').toLowerCase();
  if (p === 'urgent') return 'denied';
  if (p === 'high') return 'pending';
  return 'normal';
}
</script>

<template>
  <PortalLayout
    :page-header-title="activeDept.name"
    :page-header-subtitle="`${activeDept.category} · Lead: ${activeDept.leadPosition || 'Department Lead'}`"
    active-sidebar="portals"
  >
    <Head :title="`${activeDept.name} | SmartEdge Tech Academy`" />

    <FlashAlert :flash="props.flash" />

    <!-- Department Hero Banner -->
    <div
      class="dashboard-banner"
      :style="`background-image:linear-gradient(135deg,rgba(4,19,39,.92),rgba(9,35,69,.78)),url('/assets/images/${activeDept.image || 'academic-affairs-2026.webp'}')`"
    >
      <span class="emboss-rim" />
      <div style="flex:1; min-width:260px;">
        <span class="eyebrow">{{ activeDept.category }} &middot; {{ activeDept.leadPosition }}</span>
        <h2>{{ activeDept.name }}</h2>
        <p>{{ activeDept.mission }}</p>
        <div class="dept-mandate-chips">
          <span
            v-for="fn in (activeDept.functions || [])"
            :key="fn"
            class="mandate-chip"
          >
            {{ fn }}
          </span>
        </div>
      </div>

      <div class="banner-controls">
        <div v-if="props.canSwitchDepartments">
          <label class="switch-label">Switch department portal</label>
          <select
            :value="activeDept.slug"
            class="select dept-switcher-select"
            @change="switchDept"
          >
            <option v-for="d in (props.departments || [])" :key="d.slug" :value="d.slug">
              {{ d.name }}
            </option>
          </select>
        </div>

        <div class="btn-row" style="margin-top:0.85rem; display:flex; gap:8px; flex-wrap:wrap;">
          <button
            v-if="props.canCreateCase"
            type="button"
            class="btn btn-primary btn-sm"
            @click="openCreateCaseModal"
          >
            <Icon name="plus-circle" size="14" style="margin-right:4px;" /> Log New Case
          </button>
          <a
            :href="`/api/export?department=${encodeURIComponent(activeDept.slug)}`"
            class="btn btn-secondary btn-sm"
            style="background:rgba(255,255,255,0.12); color:#fff; border-color:rgba(255,255,255,0.28);"
          >
            <Icon name="download" size="14" style="margin-right:4px;" /> Export CSV
          </a>
          <a
            :href="`mailto:${activeDept.email || 'info@smartedgetech-academy.net'}`"
            class="btn btn-secondary btn-sm"
            style="background:rgba(255,255,255,0.12); color:#fff; border-color:rgba(255,255,255,0.28);"
          >
            <Icon name="mail" size="14" style="margin-right:4px;" /> {{ activeDept.email || 'Contact Desk' }}
          </a>
        </div>
      </div>
    </div>

    <!-- Reactive KPI Summary -->
    <StatGrid :stats="stats" />

    <!-- Main Two-Column Operational Grid -->
    <div class="dept-workspace-grid" style="margin-top:1.5rem;">
      <!-- LEFT / MAIN: WORKFLOW QUEUE & TRIAGE -->
      <section class="panel queue-panel">
        <div class="panel-head" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem;">
          <div>
            <h3 style="color:var(--navy); font-weight:800; margin:0;">
              {{ activeDept.name }} Queue ({{ filteredCases.length }})
            </h3>
            <p style="color:var(--muted); margin-top:0.25rem; font-size:0.86rem;">
              {{ props.allowDecision ? 'Triage tickets, assign department officers, collaborate via notes, and finalize decisions.' : 'Monitor active requests, collaborate with notes, and advance workflow stages.' }}
            </p>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <input
              v-model="searchQuery"
              type="search"
              placeholder="Search code, title, assignee..."
              class="filter-input"
            >
            <select v-model="priorityFilter" class="filter-select">
              <option value="all">All Priorities</option>
              <option value="Urgent">Urgent</option>
              <option value="High">High</option>
              <option value="Normal">Normal</option>
              <option value="Low">Low</option>
            </select>
          </div>
        </div>

        <!-- Status Filter Tabs -->
        <div class="filter-pills">
          <button
            v-for="tab in [
              { id: 'all', label: `All (${deptCases.length})` },
              { id: 'open', label: `Open (${openCasesCount})` },
              { id: 'pending', label: `Awaiting Triage (${pendingCasesCount})` },
              { id: 'sla', label: `SLA Alerts (${urgentOrBreachedCount})` },
              { id: 'resolved', label: 'Resolved / Closed' },
            ]"
            :key="tab.id"
            type="button"
            class="filter-pill"
            :class="{ active: statusFilter === tab.id }"
            @click="statusFilter = tab.id as any"
          >
            {{ tab.label }}
          </button>
        </div>

        <div class="table-wrap" style="margin-top:0.75rem;">
          <table class="data-table" style="width:100%; border-collapse:collapse;">
            <thead>
              <tr>
                <th>Case Code</th>
                <th>Subject &amp; Requester</th>
                <th>Assignee</th>
                <th>Stage</th>
                <th>Status</th>
                <th>Priority</th>
                <th style="text-align:right;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="c in filteredCases" :key="c.id">
                <td style="white-space:nowrap;">
                  <strong style="font-family:monospace; color:var(--navy);">{{ c.id }}</strong>
                  <div style="font-size:0.74rem; color:var(--muted);">{{ c.updated }}</div>
                </td>
                <td>
                  <div style="font-weight:700; color:var(--navy);">{{ c.title }}</div>
                  <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap; margin-top:3px;">
                    <span style="font-size:0.76rem; color:var(--muted);">
                      Requester: {{ c.requester || 'Campus' }}
                    </span>
                    <span v-if="c.notesCount && c.notesCount > 0" class="meta-note-pill">
                      <Icon name="message-square" size="11" /> {{ c.notesCount }} note{{ c.notesCount === 1 ? '' : 's' }}
                    </span>
                    <span v-if="c.isSlaBreached" class="badge badge-denied" style="font-size:0.7rem; padding:2px 7px;">
                      SLA Breached
                    </span>
                  </div>
                </td>
                <td>
                  <span style="font-size:0.84rem; font-weight:600;" :style="c.assigned && c.assigned !== 'Unassigned' ? 'color:var(--navy);' : 'color:#b45309;'">
                    {{ c.assigned || 'Unassigned' }}
                  </span>
                </td>
                <td>
                  <span style="font-size:0.83rem; font-weight:600; color:#334155;">{{ c.stage }}</span>
                </td>
                <td>
                  <Badge :type="statusBadgeType(c.status)">
                    {{ c.status }}
                  </Badge>
                </td>
                <td>
                  <Badge :type="priorityBadgeType(c.priority)">
                    {{ c.priority }}
                  </Badge>
                </td>
                <td style="text-align:right; white-space:nowrap;">
                  <div style="display:inline-flex; gap:6px; align-items:center;">
                    <button
                      type="button"
                      class="btn btn-primary btn-sm"
                      @click="openCaseInspector(c)"
                    >
                      <Icon name="eye" size="13" style="margin-right:4px;" /> Inspect
                    </button>
                    <button
                      v-if="props.canAdvance && !['Approved', 'Denied', 'Closed'].includes(c.status)"
                      type="button"
                      class="btn btn-secondary btn-sm"
                      title="Advance to next workflow stage"
                      @click="advanceStage(c.id)"
                    >
                      Advance &rarr;
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="filteredCases.length === 0">
                <td colspan="7" class="empty" style="text-align:center; padding:2.25rem; color:var(--muted);">
                  <div style="font-weight:700; color:var(--navy); margin-bottom:0.35rem;">
                    No matching workflow cases in {{ activeDept.name }}
                  </div>
                  <span style="font-size:0.85rem;">
                    {{ deptCases.length === 0 ? 'Queue is currently clear. Use "Log New Case" above to create an incident or service request.' : 'Try clearing your search or status filter.' }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- RIGHT SIDEBAR: TEAM ROSTER & SERVICE DESK SNAPSHOT -->
      <aside class="panel roster-panel">
        <div class="panel-head">
          <div>
            <h3 style="color:var(--navy); font-weight:800; margin:0;">Department Team &amp; Desk</h3>
            <p style="color:var(--muted); margin-top:0.25rem; font-size:0.84rem;">
              Active personnel assigned to {{ activeDept.name }}.
            </p>
          </div>
        </div>

        <div class="desk-meta-card">
          <div class="desk-meta-row">
            <span>Lead Position</span>
            <strong>{{ activeDept.leadPosition || 'Coordinator' }}</strong>
          </div>
          <div class="desk-meta-row">
            <span>Service Email</span>
            <a :href="`mailto:${activeDept.email || 'info@smartedgetech-academy.net'}`" style="color:var(--blue); font-weight:700;">
              {{ activeDept.email || 'info@smartedgetech-academy.net' }}
            </a>
          </div>
          <div class="desk-meta-row">
            <span>Portal Status</span>
            <Badge type="approved">{{ activeDept.portalStatus || 'Active' }}</Badge>
          </div>
        </div>

        <div class="staff-roster-list">
          <div
            v-for="a in deptAssignments"
            :key="`${a.department}-${a.staffId}`"
            class="staff-roster-card"
          >
            <div class="staff-avatar">{{ initials(a.staff?.name || a.staffId) }}</div>
            <div style="flex:1; min-width:0;">
              <strong style="display:block; color:var(--navy); font-size:0.88rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                {{ a.staff?.name || a.staffId }}
              </strong>
              <span style="display:block; color:var(--muted); font-size:0.77rem;">
                {{ a.assignedRole || a.staff?.position || 'Department Officer' }}
              </span>
              <small style="display:block; color:#0284c7; font-size:0.72rem; font-weight:700; margin-top:2px;">
                {{ a.assignmentType || 'Assigned' }} &middot; Since {{ a.assignedAt }}
              </small>
            </div>
          </div>

          <div v-if="deptAssignments.length === 0" class="empty-roster-note">
            No dedicated staff assignments linked yet for this department.
            <Link href="/super-admin" style="display:block; margin-top:0.35rem; color:var(--blue); font-weight:700;">
              Assign Staff in Super Admin &rarr;
            </Link>
          </div>
        </div>
      </aside>
    </div>

    <!-- MODAL 1: LOG NEW DEPARTMENT CASE -->
    <Modal
      :show="showCreateModal"
      :title="`Log New Case — ${activeDept.name}`"
      max-width="580px"
      @close="showCreateModal = false"
    >
      <form style="display:flex; flex-direction:column; gap:0.9rem;" @submit.prevent="submitCreateCase">
        <div>
          <label class="modal-label">Subject / Incident Summary *</label>
          <input
            v-model="createForm.title"
            type="text"
            required
            placeholder="e.g. Lab 2 Switch Uplink Latency / Student Portal Password Reset"
            class="modal-input"
          >
          <span v-if="createForm.errors.title" class="modal-error">{{ createForm.errors.title }}</span>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
          <div>
            <label class="modal-label">Requester Type</label>
            <select v-model="createForm.requester_type" class="modal-input">
              <option value="Student">Student</option>
              <option value="Staff">Staff / Faculty</option>
              <option value="Campus Ops">Campus Ops / Lab</option>
              <option value="Applicant">Applicant</option>
              <option value="Partner">External Partner</option>
            </select>
          </div>
          <div>
            <label class="modal-label">Priority</label>
            <select v-model="createForm.priority" class="modal-input">
              <option value="Low">Low</option>
              <option value="Normal">Normal</option>
              <option value="High">High</option>
              <option value="Urgent">Urgent</option>
            </select>
          </div>
        </div>

        <div>
          <label class="modal-label">Assign Immediately (Optional)</label>
          <select v-model="createForm.assigned_staff_id" class="modal-input">
            <option value="">-- Leave Unassigned in Triage Queue --</option>
            <option v-for="st in (props.staff || [])" :key="st.id" :value="st.id">
              {{ st.name }} ({{ st.position }})
            </option>
          </select>
        </div>

        <div>
          <label class="modal-label">Initial Context / Troubleshooting Note (Optional)</label>
          <textarea
            v-model="createForm.initial_note"
            rows="3"
            placeholder="Describe affected workstation, user ID, error details, or requested action..."
            class="modal-input"
          />
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:0.35rem;">
          <button type="button" class="btn btn-secondary" @click="showCreateModal = false">Cancel</button>
          <button type="submit" class="btn btn-primary" :disabled="createForm.processing">
            {{ createForm.processing ? 'Logging Case...' : 'Create Case in Queue' }}
          </button>
        </div>
      </form>
    </Modal>

    <!-- MODAL 2: CASE INSPECTOR, ASSIGNMENT, NOTES & DECISION -->
    <Modal
      :show="Boolean(activeCase)"
      :title="activeCase ? `Case ${activeCase.id} — ${activeCase.stage}` : 'Case Inspector'"
      max-width="760px"
      @close="closeCaseInspector"
    >
      <div v-if="activeCase" style="display:flex; flex-direction:column; gap:1rem;">
        <div class="inspector-summary-box">
          <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; flex-wrap:wrap;">
            <div>
              <h4 style="margin:0; font-size:1.05rem; font-weight:800; color:var(--navy);">{{ activeCase.title }}</h4>
              <div style="font-size:0.8rem; color:var(--muted); margin-top:4px;">
                Requester: <strong>{{ activeCase.requester || 'Campus' }}</strong> &middot;
                Updated: <strong>{{ activeCase.updated }}</strong> &middot;
                Assignee: <strong>{{ activeCase.assigned || 'Unassigned' }}</strong>
              </div>
            </div>
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
              <Badge :type="statusBadgeType(activeCase.status)">{{ activeCase.status }}</Badge>
              <Badge :type="priorityBadgeType(activeCase.priority)">{{ activeCase.priority }}</Badge>
            </div>
          </div>

          <div v-if="activeCase.decisionReason" style="margin-top:0.65rem; padding-top:0.65rem; border-top:1px solid #e2e8f0; font-size:0.82rem; color:#334155;">
            <strong>Recorded Context / Decision Reason:</strong> {{ activeCase.decisionReason }}
          </div>
        </div>

        <div v-if="actionError" class="modal-error-banner">{{ actionError }}</div>

        <!-- Staff Assignment Row -->
        <div v-if="props.canAssignStaff" class="inspector-section">
          <label class="modal-label">Assign / Reassign Department Handler</label>
          <div style="display:flex; gap:8px;">
            <select v-model="assignStaffId" class="modal-input" style="flex:1;">
              <option value="">-- Select Staff Member --</option>
              <option v-for="st in (props.staff || [])" :key="st.id" :value="st.id">
                {{ st.name }} — {{ st.position }}
              </option>
            </select>
            <button
              type="button"
              class="btn btn-secondary btn-sm"
              :disabled="assignBusy || !assignStaffId"
              @click="submitAssignStaff"
            >
              {{ assignBusy ? 'Assigning...' : 'Assign Handler' }}
            </button>
          </div>
        </div>

        <!-- Discussion Notes Thread -->
        <div class="inspector-section">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
            <label class="modal-label" style="margin:0;">Case Discussion &amp; Worklog ({{ caseNotes.length }})</label>
          </div>

          <div class="notes-thread">
            <div v-if="loadingNotes" style="font-size:0.82rem; color:var(--muted); padding:0.5rem;">Loading case notes...</div>
            <div v-else-if="caseNotes.length === 0" style="font-size:0.82rem; color:var(--muted); padding:0.5rem;">
              No notes recorded yet. Add diagnostic details or handoff instructions below.
            </div>
            <div v-for="n in caseNotes" :key="n.id" class="note-entry">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:3px;">
                <strong style="font-size:0.8rem; color:var(--navy);">{{ n.author_name }}</strong>
                <span style="font-size:0.72rem; color:var(--muted);">
                  {{ n.is_internal ? 'Internal Note' : 'Shared' }} &middot; {{ n.created_at }}
                </span>
              </div>
              <p style="margin:0; font-size:0.83rem; color:#334155;">{{ n.note }}</p>
            </div>
          </div>

          <div style="display:flex; gap:8px; margin-top:0.65rem; align-items:flex-start;">
            <textarea
              v-model="newNoteText"
              rows="2"
              placeholder="Add troubleshooting update, resolution summary, or handoff note (min 3 chars)..."
              class="modal-input"
              style="flex:1;"
            />
            <button
              type="button"
              class="btn btn-primary btn-sm"
              :disabled="noteBusy || newNoteText.trim().length < 3"
              @click="submitCaseNote"
            >
              {{ noteBusy ? 'Posting...' : 'Post Note' }}
            </button>
          </div>
        </div>

        <!-- Stage Transition & Formal Decision -->
        <div
          v-if="(props.canAdvance || props.allowDecision) && !['Approved', 'Denied', 'Closed'].includes(activeCase.status)"
          class="inspector-section"
          style="background:#f8fafc; border-radius:10px; padding:0.85rem 1rem; border:1px solid #e2e8f0;"
        >
          <div v-if="props.allowDecision" style="margin-bottom:0.75rem;">
            <label class="modal-label">Resolution / Decision Summary (Optional)</label>
            <input
              v-model="decisionReason"
              type="text"
              placeholder="e.g. Resolved fiber port conflict on Lab 2 switch / Verified credentials"
              class="modal-input"
            >
          </div>

          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <button
              v-if="props.canAdvance"
              type="button"
              class="btn btn-secondary btn-sm"
              :disabled="actionBusy"
              @click="advanceStage(activeCase.id)"
            >
              Advance to Next Stage &rarr;
            </button>

            <div v-if="props.allowDecision" style="display:flex; gap:8px; margin-left:auto;">
              <button
                type="button"
                class="btn btn-danger btn-sm"
                :disabled="actionBusy"
                @click="executeDecision('Denied')"
              >
                <Icon name="x-circle" size="14" style="margin-right:4px;" /> Deny / Reject
              </button>
              <button
                type="button"
                class="btn btn-success btn-sm"
                :disabled="actionBusy"
                @click="executeDecision('Approved')"
              >
                <Icon name="check" size="14" style="margin-right:4px;" /> Approve &amp; Resolve
              </button>
            </div>
          </div>
        </div>
      </div>
    </Modal>
  </PortalLayout>
</template>

<style scoped>
.dept-mandate-chips {
  margin-top: 0.75rem;
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.mandate-chip {
  font-size: 0.74rem;
  font-weight: 700;
  color: #e2e8f0;
  background: rgba(255, 255, 255, 0.14);
  border: 1px solid rgba(255, 255, 255, 0.22);
  padding: 0.25rem 0.65rem;
  border-radius: 999px;
}

.banner-controls {
  min-width: 270px;
}

.switch-label {
  color: #e2e8f0;
  font-weight: 700;
  font-size: 0.82rem;
  display: block;
  margin-bottom: 0.3rem;
}

.dept-switcher-select {
  width: 100%;
  padding: 0.5rem 0.65rem;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.25);
  background: rgba(255, 255, 255, 0.96);
  color: #0f172a;
  font-weight: 600;
}

.dept-workspace-grid {
  display: grid;
  grid-template-columns: minmax(0, 2.2fr) minmax(270px, 1fr);
  gap: 1.25rem;
  align-items: start;
}

@media (max-width: 1080px) {
  .dept-workspace-grid {
    grid-template-columns: 1fr;
  }
}

.filter-input,
.filter-select {
  padding: 0.45rem 0.75rem;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 0.84rem;
  background: #fff;
  color: var(--navy);
}

.filter-input {
  min-width: 210px;
}

.filter-pills {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
  margin-top: 0.75rem;
}

.filter-pill {
  padding: 0.35rem 0.75rem;
  border-radius: 999px;
  font-size: 0.78rem;
  font-weight: 700;
  border: 1px solid #cbd5e1;
  background: #f8fafc;
  color: #475569;
  cursor: pointer;
}

.filter-pill.active {
  background: var(--navy);
  border-color: var(--navy);
  color: #fff;
}

.meta-note-pill {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 0.72rem;
  font-weight: 700;
  color: #0369a1;
  background: #e0f2fe;
  padding: 1px 6px;
  border-radius: 999px;
}

.desk-meta-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
  margin-top: 0.5rem;
}

.desk-meta-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  font-size: 0.81rem;
  color: var(--muted);
}

.desk-meta-row strong {
  color: var(--navy);
  text-align: right;
}

.staff-roster-list {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
  margin-top: 0.9rem;
}

.staff-roster-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.7rem 0.8rem;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.staff-avatar {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: linear-gradient(135deg, #0d5fbc, #062143);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.78rem;
  font-weight: 800;
  flex-shrink: 0;
}

.empty-roster-note {
  padding: 1rem;
  border-radius: 10px;
  background: #f8fafc;
  border: 1px dashed #cbd5e1;
  font-size: 0.82rem;
  color: var(--muted);
  text-align: center;
}

.modal-label {
  display: block;
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--navy);
  margin-bottom: 4px;
}

.modal-input {
  width: 100%;
  padding: 0.55rem 0.75rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  font-size: 0.85rem;
  font-family: inherit;
  background: #fff;
}

.modal-error {
  display: block;
  font-size: 0.76rem;
  color: #dc2626;
  margin-top: 3px;
}

.modal-error-banner {
  padding: 0.65rem 0.85rem;
  border-radius: 8px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  font-size: 0.82rem;
  font-weight: 600;
}

.inspector-summary-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 0.9rem 1rem;
}

.notes-thread {
  max-height: 220px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  padding: 0.5rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
}

.note-entry {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 0.6rem 0.75rem;
}
</style>
