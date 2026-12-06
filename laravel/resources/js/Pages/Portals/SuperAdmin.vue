<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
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

const props = defineProps<{
  departments?: DepartmentItem[];
  staff?: Array<{ id: number | string; name: string; email: string }>;
  assignments?: AssignmentItem[];
  managementRights?: ManagementRight[];
  staffEmailDomain?: string;
  studentEmailDomain?: string;
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const openTotal = (props.departments || []).reduce((acc, d) => acc + (d.openCases || 0), 0);
const pendingTotal = (props.departments || []).reduce((acc, d) => acc + (d.pending || 0), 0);

const stats = [
  {
    icon: 'home',
    value: props.departments?.length || 0,
    label: 'Active department portals',
    subtext: '100% online',
    type: 'approved' as const,
  },
  {
    icon: 'users',
    value: props.staff?.length || 0,
    label: 'Staff profiles loaded',
    subtext: `${props.assignments?.length || 0} assignments`,
    type: 'new' as const,
  },
  {
    icon: 'folder',
    value: openTotal,
    label: 'Open workflow cases',
    subtext: `${pendingTotal} pending`,
    type: 'pending' as const,
  },
  {
    icon: 'trending-up',
    value: '94%',
    label: 'Average SLA score',
    subtext: 'System healthy',
    type: 'approved' as const,
  },
];

const showAssignModal = ref(false);
const showProvisionStaffModal = ref(false);

const assignForm = useForm({
  staff_id: '',
  department_slug: '',
  role: 'Officer',
});

const staffForm = useForm({
  first_name: '',
  last_name: '',
  personal_email: '',
  position: '',
  role_slug: 'instructor',
  department_slug: '',
  specialization: '',
});

const previewedStaffEmail = ref<string>('');

const computedStaffEmailPreview = computed(() => {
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
  if (!staffForm.first_name.trim() && !staffForm.last_name.trim()) {
    previewedStaffEmail.value = '';
    return;
  }
  try {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const res = await fetch('/workspace/staff/preview-email', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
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
</script>

<template>
  <PortalLayout title="Super Admin Command Center">
    <Head title="Super Administrator Command Center | SmartEdge Tech Academy" />

    <FlashAlert :flash="props.flash" />

    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.9),rgba(9,35,69,.76)),url('/assets/images/super-admin-command-center-2026.webp')"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Role 1 &middot; Super Administrator</span>
        <h2>Super Admin Command Center</h2>
        <p>
          Super Admin can view all 22 portals and assign staff to departments, while final approval or denial remains with the Academy Director, Admissions Leadership or Department Lead.
        </p>
      </div>
      <div class="btn-row">
        <button class="btn btn-primary" type="button" @click="showProvisionStaffModal = true">
          <Icon name="plus" style="margin-right:6px;" /> Provision Staff Account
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

    <!-- Modal for Provisioning New Staff Account (Auto firstname.lastname@domain) -->
    <Modal
      :show="showProvisionStaffModal"
      title="Provision Institutional Staff Account"
      max-width="580px"
      @close="showProvisionStaffModal = false"
    >
      <form @submit.prevent="submitProvisionStaff">
        <div
          style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:10px; padding:0.85rem 1rem; margin-bottom:1.1rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;"
        >
          <div>
            <span style="font-size:0.74rem; font-weight:800; text-transform:uppercase; color:#0369a1; display:block;">
              Auto-Generated Staff Domain Email (firstname.last)
            </span>
            <code style="font-size:0.95rem; font-weight:800; color:#0f172a;">{{ computedStaffEmailPreview }}</code>
          </div>
          <Badge type="approved">Auto</Badge>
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

          <label style="grid-column: 1 / -1;">
            Personal / Recovery Email (for Welcome Credentials Delivery)
            <input
              v-model="staffForm.personal_email"
              type="email"
              class="input"
              placeholder="e.g. grace.weah@gmail.com"
            />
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
            <Icon name="check" style="margin-right:4px;" /> {{ staffForm.processing ? 'Provisioning...' : 'Provision Staff Account' }}
          </button>
        </div>
      </form>
    </Modal>
  </PortalLayout>
</template>

