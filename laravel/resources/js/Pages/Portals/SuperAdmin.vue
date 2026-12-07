<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import Modal from '@/Components/Modal.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import type { DepartmentItem } from '@/types';

interface AssignmentItem {
  id: number;
  staffName: string;
  departmentName: string;
  departmentSlug: string;
  assignmentRole: string;
  status: string;
}

interface ManagementRight {
  action: string;
  superAdmin: string;
  academyDirector: string;
  admissionsLeadership: string;
  departmentLead: string;
}

interface UserDirectoryItem {
  id: number;
  full_name: string;
  email: string;
  personal_email?: string | null;
  role: string;
  status: string;
  mfa_enabled: boolean;
  force_password_change: boolean;
  created_at: string;
}

interface ProvisionedCredentialPayload {
  full_name: string;
  staff_id?: string | null;
  email: string;
  personal_email?: string | null;
  temporary_password: string;
  role: string;
  is_reset?: boolean;
}

const props = defineProps<{
  user?: {
    id: number;
  };
  departments?: DepartmentItem[];
  staff?: Array<{ id: number | string; name: string; email: string }>;
  users?: UserDirectoryItem[];
  assignments?: AssignmentItem[];
  managementRights?: ManagementRight[];
  staffEmailDomain?: string;
  studentEmailDomain?: string;
  flash?: {
    success?: string | null;
    error?: string | null;
    provisioned_credentials?: ProvisionedCredentialPayload | null;
  };
}>();

const openTotal = computed(() =>
  (props.departments || []).reduce((acc, d) => acc + (d.openCases || 0), 0)
);
const pendingTotal = computed(() =>
  (props.departments || []).reduce((acc, d) => acc + (d.pending || 0), 0)
);
const pendingFirstLoginCount = computed(() =>
  (props.users || []).filter((u) => u.force_password_change).length
);

const stats = computed(() => [
  {
    icon: 'users',
    value: props.users?.length || 0,
    label: 'Portal user accounts',
    subtext: `${pendingFirstLoginCount.value} awaiting first-time password change`,
    type: 'new' as const,
  },
  {
    icon: 'user-check',
    value: props.staff?.length || 0,
    label: 'Staff profiles active',
    subtext: `${props.assignments?.length || 0} department assignments`,
    type: 'approved' as const,
  },
  {
    icon: 'home',
    value: props.departments?.length || 0,
    label: 'Active department portals',
    subtext: 'All operational',
    type: 'approved' as const,
  },
  {
    icon: 'folder',
    value: openTotal.value,
    label: 'Open workflow cases',
    subtext: `${pendingTotal.value} pending`,
    type: 'pending' as const,
  },
]);

// Provisioned credential banner state (stays visible until dismissed)
const issuedCredentials = ref<ProvisionedCredentialPayload | null>(
  props.flash?.provisioned_credentials || null
);
const copiedCredentials = ref(false);

watch(
  () => props.flash?.provisioned_credentials,
  (val) => {
    if (val) {
      issuedCredentials.value = val;
      copiedCredentials.value = false;
    }
  }
);

async function copyIssuedCredentials() {
  if (!issuedCredentials.value) return;
  const creds = issuedCredentials.value;
  const text = [
    `SmartEdge Tech Academy — Portal Login Credentials`,
    `Name: ${creds.full_name}`,
    `Portal URL: ${window.location.origin}/login`,
    `Login Email: ${creds.email}`,
    `One-Time Temporary Password: ${creds.temporary_password}`,
    `Note: You will be required to set a new permanent password on your first sign-in.`,
  ].join('\n');
  try {
    await navigator.clipboard.writeText(text);
    copiedCredentials.value = true;
    setTimeout(() => {
      copiedCredentials.value = false;
    }, 2500);
  } catch {
    // Clipboard unavailable
  }
}

// User directory filters
const userSearch = ref('');
const filteredUsers = computed(() => {
  const q = userSearch.value.trim().toLowerCase();
  return (props.users || []).filter((u) => {
    if (!q) return true;
    return `${u.full_name} ${u.email} ${u.role}`.toLowerCase().includes(q);
  });
});

// Provision modal & assignment modal
const showAssignModal = ref(false);
const showProvisionStaffModal = ref(false);

onMounted(() => {
  const params = new URLSearchParams(window.location.search);
  if (params.get('action') === 'provision') {
    showProvisionStaffModal.value = true;
  }
});

const assignForm = useForm({
  staff_id: '',
  department_slug: '',
  role: 'Officer',
});

const staffForm = useForm({
  first_name: '',
  last_name: '',
  custom_email: '',
  personal_email: '',
  position: '',
  role_slug: 'instructor',
  department_slug: '',
  specialization: '',
});

const previewedStaffEmail = ref<string>('');

const computedStaffEmailPreview = computed(() => {
  if (staffForm.custom_email.trim()) return staffForm.custom_email.trim().toLowerCase();
  if (previewedStaffEmail.value) return previewedStaffEmail.value;
  const domain = props.staffEmailDomain || 'smartedgetech-academy.net';
  const f = staffForm.first_name.trim().toLowerCase().replace(/[^a-z0-9]/g, '');
  const l = staffForm.last_name.trim().toLowerCase().replace(/[^a-z0-9]/g, '');
  if (!f && !l) return `firstname.lastname@${domain}`;
  if (!l) return `${f}@${domain}`;
  if (!f) return `${l}@${domain}`;
  return `${f}.${l}@${domain}`;
});

async function refreshServerEmailPreview() {
  if (staffForm.custom_email.trim() || (!staffForm.first_name.trim() && !staffForm.last_name.trim())) {
    previewedStaffEmail.value = '';
    return;
  }
  try {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const res = await fetch('/workspace/staff/preview-email', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrf,
      },
      body: JSON.stringify({
        first_name: staffForm.first_name,
        last_name: staffForm.last_name,
      }),
    });
    if (res.ok) {
      const data = await res.json();
      if (data?.email) previewedStaffEmail.value = data.email;
    }
  } catch {
    previewedStaffEmail.value = '';
  }
}

function submitProvisionStaff() {
  staffForm.post('/workspace/staff', {
    preserveScroll: true,
    onSuccess: () => {
      showProvisionStaffModal.value = false;
      staffForm.reset();
      previewedStaffEmail.value = '';
    },
  });
}

function submitAssign() {
  assignForm.post('/api/assignment-action', {
    preserveScroll: true,
    onSuccess: () => {
      showAssignModal.value = false;
      assignForm.reset();
    },
  });
}

// Re-issue temporary password & account status modals
const tempResetTarget = ref<UserDirectoryItem | null>(null);
const tempResetPersonalEmail = ref('');
const resetBusy = ref(false);

function confirmIssueTempPassword(u: UserDirectoryItem) {
  tempResetTarget.value = u;
  tempResetPersonalEmail.value = u.personal_email || '';
}

function executeIssueTempPassword() {
  if (!tempResetTarget.value) return;
  resetBusy.value = true;
  router.post(
    `/workspace/users/${tempResetTarget.value.id}/reset-temp-password`,
    {
      personal_email: tempResetPersonalEmail.value.trim() || null,
    },
    {
      preserveScroll: true,
      onFinish: () => {
        resetBusy.value = false;
        tempResetTarget.value = null;
      },
    }
  );
}

const statusToggleTarget = ref<UserDirectoryItem | null>(null);
const toggleBusy = ref(false);

function confirmToggleUserStatus(u: UserDirectoryItem) {
  statusToggleTarget.value = u;
}

function executeToggleUserStatus() {
  if (!statusToggleTarget.value) return;
  toggleBusy.value = true;
  router.post(
    `/workspace/users/${statusToggleTarget.value.id}/toggle-status`,
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        toggleBusy.value = false;
        statusToggleTarget.value = null;
      },
    }
  );
}
</script>

<template>
  <PortalLayout
    page-header-title="Super Administrator"
    page-header-subtitle="Staff & user provisioning, one-time login passwords, role assignments, and root governance"
    active-sidebar="super-admin"
  >
    <Head title="Super Administrator Command Center | SmartEdge Tech Academy" />

    <FlashAlert :flash="props.flash" />

    <!-- Issued One-Time Temporary Password Card -->
    <div v-if="issuedCredentials" class="credentials-issued-card">
      <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; flex-wrap:wrap;">
        <div>
          <span class="creds-kicker">
            {{ issuedCredentials.is_reset ? 'One-Time Temporary Password Re-Issued' : 'New User Account Provisioned' }}
          </span>
          <h3 style="margin:0.2rem 0 0.35rem; color:#0f172a; font-size:1.05rem; font-weight:800;">
            {{ issuedCredentials.full_name }}
            <span v-if="issuedCredentials.staff_id" style="font-size:0.82rem; font-weight:700; color:#0369a1;">
              ({{ issuedCredentials.staff_id }})
            </span>
          </h3>
          <p style="margin:0; font-size:0.83rem; color:#334155;">
            Share these one-time credentials with the user. They will be prompted to set a permanent password on their first login.
            <span v-if="issuedCredentials.personal_email">
              (Also dispatched to <strong>{{ issuedCredentials.personal_email }}</strong>.)
            </span>
          </p>
        </div>

        <div style="display:flex; gap:8px;">
          <button type="button" class="btn btn-primary btn-sm" @click="copyIssuedCredentials">
            <Icon name="copy" size="13" style="margin-right:4px;" />
            {{ copiedCredentials ? 'Copied!' : 'Copy Credentials' }}
          </button>
          <button type="button" class="btn btn-secondary btn-sm" @click="issuedCredentials = null">
            Dismiss
          </button>
        </div>
      </div>

      <div class="creds-grid">
        <div class="cred-box">
          <small>Portal Login Email</small>
          <code>{{ issuedCredentials.email }}</code>
        </div>
        <div class="cred-box">
          <small>One-Time Temporary Password</small>
          <code style="color:#0b7755;">{{ issuedCredentials.temporary_password }}</code>
        </div>
        <div class="cred-box">
          <small>Role Assigned</small>
          <strong style="text-transform:capitalize; font-size:0.88rem; color:#0f172a;">
            {{ (issuedCredentials.role || '').replace(/_/g, ' ') }}
          </strong>
        </div>
      </div>
    </div>

    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.9),rgba(9,35,69,.76)),url('/assets/images/super-admin-command-center-2026.webp')"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Role 1 &middot; Super Administrator</span>
        <h2>Super Admin Command Center</h2>
        <p>
          Create staff and administrative user accounts with generated one-time temporary passwords, manage department assignments across all 22 units, and control account status.
        </p>
      </div>
      <div class="btn-row">
        <button class="btn btn-primary" type="button" @click="showProvisionStaffModal = true">
          <Icon name="plus" style="margin-right:6px;" /> Create User / Staff Account
        </button>
        <button class="btn btn-secondary" type="button" @click="showAssignModal = true">
          <Icon name="user-check" style="margin-right:6px;" /> Assign Staff to Department
        </button>
        <Link class="btn btn-secondary" href="/workspace/executive-summary">
          Executive Summary Report
        </Link>
        <a class="btn btn-secondary" href="/api/download-staff-register">
          <Icon name="download" style="margin-right:6px;" /> Download Staff Register (.xlsx)
        </a>
      </div>
    </div>

    <StatGrid :stats="stats" />

    <!-- USER & STAFF ACCOUNTS DIRECTORY (CREATE + ISSUE ONE-TIME PASSWORD) -->
    <section class="panel" style="margin-top:1.5rem;">
      <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">
            Portal Users &amp; One-Time Password Governance ({{ filteredUsers.length }})
          </h3>
          <p style="color:var(--muted); margin-top:0.3rem;">
            Provision new staff/admin accounts, inspect first-login reset status, or issue a fresh one-time temporary password.
          </p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
          <input
            v-model="userSearch"
            type="search"
            placeholder="Filter by name, email, role..."
            class="filter-input-admin"
          >
          <button class="btn btn-primary btn-sm" type="button" @click="showProvisionStaffModal = true">
            <Icon name="plus" size="14" style="margin-right:4px;" /> New User / Staff
          </button>
        </div>
      </div>

      <div class="table-wrap" style="margin-top:0.5rem;">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>User Account</th>
              <th>Primary Role</th>
              <th>Status</th>
              <th>One-Time Login State</th>
              <th>2FA</th>
              <th style="text-align:right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="u in filteredUsers" :key="u.id">
              <td>
                <strong style="color:var(--navy);">{{ u.full_name }}</strong>
                <div style="font-size:0.8rem; color:var(--muted); font-family:monospace;">{{ u.email }}</div>
                <div v-if="u.personal_email" style="font-size:0.74rem; color:#64748b;">
                  Personal: {{ u.personal_email }}
                </div>
              </td>
              <td>
                <span class="badge badge-normal" style="text-transform:capitalize;">
                  {{ (u.role || 'user').replace(/_/g, ' ') }}
                </span>
              </td>
              <td>
                <Badge :type="u.status === 'active' ? 'approved' : 'denied'">
                  {{ u.status }}
                </Badge>
              </td>
              <td>
                <Badge :type="u.force_password_change ? 'pending' : 'approved'">
                  {{ u.force_password_change ? 'First-Login Reset Pending' : 'Permanent Password Set' }}
                </Badge>
              </td>
              <td>
                <Badge :type="u.mfa_enabled ? 'approved' : 'normal'">
                  {{ u.mfa_enabled ? 'Enabled' : 'Not Set' }}
                </Badge>
              </td>
              <td style="text-align:right; white-space:nowrap;">
                <div style="display:inline-flex; gap:6px;">
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    :disabled="u.id === props.user?.id"
                    title="Generate a new temporary one-time password and enforce password change on next sign-in"
                    @click="confirmIssueTempPassword(u)"
                  >
                    <Icon name="lock" size="13" style="margin-right:4px;" /> Issue Temp Password
                  </button>
                  <button
                    type="button"
                    :class="u.status === 'active' ? 'btn btn-danger btn-sm' : 'btn btn-success btn-sm'"
                    :disabled="u.id === props.user?.id"
                    @click="confirmToggleUserStatus(u)"
                  >
                    {{ u.status === 'active' ? 'Suspend' : 'Activate' }}
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="filteredUsers.length === 0">
              <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No matching portal user accounts found.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <div class="panel-grid" style="margin-top:1.5rem;">
      <!-- Assignment Register -->
      <section class="panel">
        <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center;">
          <div>
            <h3 style="color:var(--navy); font-weight:800; margin:0;">Department Assignment Register</h3>
            <p style="color:var(--muted); margin-top:0.3rem;">Assign staff to departments as Lead, Officer or Support.</p>
          </div>
          <button class="btn btn-primary btn-sm" type="button" @click="showAssignModal = true">
            <Icon name="plus" style="margin-right:4px;" /> New assignment
          </button>
        </div>

        <div class="table-wrap">
          <table class="data-table" style="width:100%; border-collapse:collapse;">
            <thead>
              <tr>
                <th>Staff Name</th>
                <th>Department</th>
                <th>Assigned Role</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="a in (props.assignments || [])" :key="a.id">
                <td><strong>{{ a.staffName }}</strong></td>
                <td>{{ a.departmentName }}</td>
                <td><span class="badge badge-normal">{{ a.assignmentRole }}</span></td>
                <td>
                  <Badge :type="a.status === 'Active' ? 'approved' : 'pending'">
                    {{ a.status }}
                  </Badge>
                </td>
              </tr>
              <tr v-if="!props.assignments || props.assignments.length === 0">
                <td colspan="4" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                  No department assignments recorded yet.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Governance Rights Matrix -->
      <section class="panel">
        <div class="panel-head">
          <div>
            <h3 style="color:var(--navy); font-weight:800; margin:0;">Management Rights Matrix</h3>
            <p style="color:var(--muted); margin-top:0.3rem;">Separated governance between Super Admin, Academy Director, Admissions Leadership and Department Leads.</p>
          </div>
        </div>

        <div class="table-wrap">
          <table class="data-table" style="width:100%; border-collapse:collapse;">
            <thead>
              <tr>
                <th>Governance Action</th>
                <th>Super Admin</th>
                <th>Academy Director</th>
                <th>Admissions Lead</th>
                <th>Department Lead</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in (props.managementRights || [])" :key="r.action">
                <td><strong>{{ r.action }}</strong></td>
                <td>{{ r.superAdmin }}</td>
                <td>{{ r.academyDirector }}</td>
                <td>{{ r.admissionsLeadership }}</td>
                <td>{{ r.departmentLead }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <!-- Modal for Staff Assignment -->
    <Modal :show="showAssignModal" title="Assign Staff to Department" @close="showAssignModal = false">
      <form @submit.prevent="submitAssign">
        <div class="form-grid">
          <label class="full">
            Staff Member *
            <select v-model="assignForm.staff_id" class="select" required>
              <option value="">Select staff member</option>
              <option v-for="s in (props.staff || [])" :key="s.id" :value="s.id">
                {{ s.name }} ({{ s.email }})
              </option>
            </select>
          </label>

          <label class="full">
            Target Department *
            <select v-model="assignForm.department_slug" class="select" required>
              <option value="">Select department</option>
              <option v-for="d in (props.departments || [])" :key="d.slug" :value="d.slug">
                {{ d.name }}
              </option>
            </select>
          </label>

          <label class="full">
            Assignment Role *
            <select v-model="assignForm.role" class="select" required>
              <option value="Lead">Department Lead</option>
              <option value="Officer">Department Officer</option>
              <option value="Support">Support Staff</option>
            </select>
          </label>
        </div>

        <div style="margin-top:1.5rem; display:flex; justify-content:flex-end; gap:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showAssignModal = false">Cancel</button>
          <button type="submit" class="btn btn-primary" :disabled="assignForm.processing">
            <Icon name="check" style="margin-right:4px;" /> Save Assignment
          </button>
        </div>
      </form>
    </Modal>

    <!-- Modal for Provisioning New User / Staff Account -->
    <Modal
      :show="showProvisionStaffModal"
      title="Create Staff / User Account (One-Time Password)"
      max-width="600px"
      @close="showProvisionStaffModal = false"
    >
      <form @submit.prevent="submitProvisionStaff">
        <div
          style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:10px; padding:0.85rem 1rem; margin-bottom:1.1rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;"
        >
          <div>
            <span style="font-size:0.74rem; font-weight:800; text-transform:uppercase; color:#0369a1; display:block;">
              Portal Login Email Preview (One-Time Temporary Password Generated Automatically)
            </span>
            <code style="font-size:0.95rem; font-weight:800; color:#0f172a;">{{ computedStaffEmailPreview }}</code>
          </div>
          <Badge type="approved">1st Login Reset</Badge>
        </div>

        <div v-if="Object.keys(staffForm.errors).length > 0" class="modal-validation-alert">
          <div v-for="(errMsg, fieldKey) in staffForm.errors" :key="fieldKey">{{ errMsg }}</div>
        </div>

        <div class="form-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:0.85rem;">
          <label>
            First Name *
            <input
              v-model="staffForm.first_name"
              type="text"
              class="input"
              placeholder="e.g. Grace"
              required
              @input="previewedStaffEmail = ''"
              @blur="refreshServerEmailPreview"
            />
          </label>

          <label>
            Last Name *
            <input
              v-model="staffForm.last_name"
              type="text"
              class="input"
              placeholder="e.g. Weah"
              required
              @input="previewedStaffEmail = ''"
              @blur="refreshServerEmailPreview"
            />
          </label>

          <label>
            Custom Login Email (Optional)
            <input
              v-model="staffForm.custom_email"
              type="email"
              class="input"
              placeholder="Leave blank for auto firstname.lastname@..."
            />
          </label>

          <label>
            Personal / Recovery Email *
            <input
              v-model="staffForm.personal_email"
              type="email"
              class="input"
              placeholder="e.g. grace.weah@gmail.com"
              required
            />
            <small style="display:block; color:#64748b; font-size:0.73rem; margin-top:3px;">
              Receives welcome login credentials and self-service password reset links.
            </small>
          </label>

          <label>
            Job Title / Position *
            <input
              v-model="staffForm.position"
              type="text"
              class="input"
              placeholder="e.g. Senior Lab Instructor"
              required
            />
          </label>

          <label>
            Primary System Role *
            <select v-model="staffForm.role_slug" class="select" required>
              <option value="instructor">Instructor / Faculty</option>
              <option value="admissions_leadership">Admissions Leadership</option>
              <option value="finance">Finance &amp; Student Accounts</option>
              <option value="department_lead">Department Lead</option>
              <option value="department_officer">Department Officer</option>
              <option value="academy_director">Academy Director</option>
              <option value="super_admin">Super Administrator</option>
            </select>
          </label>

          <label style="grid-column: 1 / -1;">
            Primary Department Assignment (Optional)
            <select v-model="staffForm.department_slug" class="select">
              <option value="">None / General Operations</option>
              <option v-for="d in (props.departments || [])" :key="d.slug" :value="d.slug">
                {{ d.name }}
              </option>
            </select>
          </label>

          <label v-if="staffForm.role_slug === 'instructor'" style="grid-column: 1 / -1;">
            Academic Specialization
            <input
              v-model="staffForm.specialization"
              type="text"
              class="input"
              placeholder="e.g. Full-Stack Engineering & Cloud Infrastructure"
            />
          </label>
        </div>

        <div style="margin-top:1.5rem; display:flex; justify-content:flex-end; gap:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showProvisionStaffModal = false">Cancel</button>
          <button type="submit" class="btn btn-primary" :disabled="staffForm.processing">
            <Icon name="check" style="margin-right:4px;" />
            {{ staffForm.processing ? 'Provisioning...' : 'Create Account & Generate Temp Password' }}
          </button>
        </div>
      </form>
    </Modal>

    <!-- Confirm Re-Issue One-Time Password Modal -->
    <Modal
      :show="Boolean(tempResetTarget)"
      title="Issue One-Time Temporary Password"
      max-width="460px"
      @close="tempResetTarget = null"
    >
      <div v-if="tempResetTarget" style="display:flex; flex-direction:column; gap:1rem;">
        <p style="margin:0; font-size:0.9rem; color:#334155;">
          Generate a new temporary one-time password for <strong>{{ tempResetTarget.full_name }}</strong>
          (<code>{{ tempResetTarget.email }}</code>)? Their existing password will be replaced and they will be required to change it on their next login.
        </p>
        <label style="font-size:0.82rem; font-weight:700; color:var(--navy);">
          Personal / Recovery Email for Delivery (Optional update)
          <input
            v-model="tempResetPersonalEmail"
            type="email"
            class="input"
            placeholder="e.g. staff.member@gmail.com"
            style="margin-top:4px; width:100%;"
          >
        </label>
        <div style="display:flex; justify-content:flex-end; gap:8px;">
          <button type="button" class="btn btn-secondary" @click="tempResetTarget = null">Cancel</button>
          <button type="button" class="btn btn-primary" :disabled="resetBusy" @click="executeIssueTempPassword">
            {{ resetBusy ? 'Issuing...' : 'Issue Temporary Password' }}
          </button>
        </div>
      </div>
    </Modal>

    <!-- Confirm Suspend/Activate Account Modal -->
    <Modal
      :show="Boolean(statusToggleTarget)"
      :title="statusToggleTarget?.status === 'active' ? 'Suspend User Account' : 'Activate User Account'"
      max-width="460px"
      @close="statusToggleTarget = null"
    >
      <div v-if="statusToggleTarget" style="display:flex; flex-direction:column; gap:1rem;">
        <p style="margin:0; font-size:0.9rem; color:#334155;">
          Are you sure you want to {{ statusToggleTarget.status === 'active' ? 'suspend' : 'reactivate' }}
          <strong>{{ statusToggleTarget.full_name }}</strong> (<code>{{ statusToggleTarget.email }}</code>)?
        </p>
        <div style="display:flex; justify-content:flex-end; gap:8px;">
          <button type="button" class="btn btn-secondary" @click="statusToggleTarget = null">Cancel</button>
          <button
            type="button"
            :class="statusToggleTarget.status === 'active' ? 'btn btn-danger' : 'btn btn-success'"
            :disabled="toggleBusy"
            @click="executeToggleUserStatus"
          >
            {{ toggleBusy ? 'Updating...' : (statusToggleTarget.status === 'active' ? 'Confirm Suspend' : 'Confirm Activate') }}
          </button>
        </div>
      </div>
    </Modal>
  </PortalLayout>
</template>

<style scoped>
.credentials-issued-card {
  background: linear-gradient(135deg, #ecfdf5 0%, #eff6ff 100%);
  border: 1px solid #86efac;
  border-radius: 14px;
  padding: 1.15rem 1.25rem;
  margin-bottom: 1.25rem;
}

.creds-kicker {
  display: inline-block;
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #047857;
}

.creds-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 0.75rem;
  margin-top: 0.9rem;
}

.cred-box {
  background: #fff;
  border: 1px solid #d1fae5;
  border-radius: 10px;
  padding: 0.65rem 0.85rem;
}

.cred-box small {
  display: block;
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  color: #64748b;
  margin-bottom: 2px;
}

.cred-box code {
  font-size: 0.92rem;
  font-weight: 800;
  color: #0f172a;
}

.filter-input-admin {
  padding: 0.45rem 0.75rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  font-size: 0.84rem;
  min-width: 230px;
}

.modal-validation-alert {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  border-radius: 8px;
  padding: 0.65rem 0.85rem;
  font-size: 0.82rem;
  font-weight: 600;
  margin-bottom: 0.85rem;
}
</style>
