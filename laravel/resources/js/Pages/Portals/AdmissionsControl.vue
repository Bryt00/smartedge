<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import Modal from '@/Components/Modal.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import Pagination from '@/Components/Pagination.vue';

interface ApplicationItem {
  id: number;
  application_reference: string;
  first_name: string;
  last_name: string;
  email: string;
  phone: string;
  program_name?: string;
  chosen_program?: string;
  applied_courses_list?: string[];
  selected_courses?: any[];
  status: string;
  rejection_reason?: string;
  dossier_notes?: string;
  submitted_at?: string;
  student_profile?: {
    id: number;
    student_number: string;
    admission_notified_at?: string | null;
  } | null;
}

interface IndexFormatItem {
  key: string;
  name: string;
  formula: string;
  example: string;
  description: string;
}

interface PlaceholderItem {
  token: string;
  description: string;
  sample: string;
}

interface LetterConfigPayload {
  hasUploadedTemplate: boolean;
  uploadedTemplate?: {
    originalName: string;
    extension: string;
    sizeBytes: number;
    uploadedBy: string;
    uploadedAt?: string | null;
    isDynamicMerge: boolean;
  } | null;
  bodyTemplate: string;
  registrarSignatory: string;
  directorSignatory: string;
  indexNumberFormat: string;
  indexFormats: IndexFormatItem[];
  placeholders: PlaceholderItem[];
}

interface ProgramItem {
  id: number;
  name: string;
  category: string;
  duration?: string;
  intake_capacity: number;
  enrolled_count: number;
  percentage: number;
  is_full: boolean;
}

interface PaginationLink {
  url: string | null;
  label: string;
  active: boolean;
}

const props = defineProps<{
  applications?: {
    data: ApplicationItem[];
    current_page?: number;
    last_page?: number;
    from?: number;
    to?: number;
    total?: number;
    links?: PaginationLink[];
  } | ApplicationItem[];
  programs?: ProgramItem[];
  totalApplicants: number;
  enrolledCount: number;
  pendingCases: number;
  letterConfig?: LetterConfigPayload;
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const stats = [
  {
    icon: 'graduation-cap',
    value: props.pendingCases,
    label: 'Ready for Decision',
    subtext: 'Open applicant cases',
    type: 'new' as const,
  },
  {
    icon: 'file-text',
    value: props.totalApplicants,
    label: 'Total Applicants',
    subtext: 'Direct admissions intake',
    type: 'pending' as const,
  },
  {
    icon: 'check-circle',
    value: props.enrolledCount,
    label: 'Enrolled Students',
    subtext: 'Provisioned with credentials',
    type: 'approved' as const,
  },
  {
    icon: 'home',
    value: 22,
    label: 'Academy Portals Visible',
    subtext: 'Cross-functional oversight',
    type: 'approved' as const,
  },
];

const showDenyModal = ref(false);
const showCapacityModal = ref(false);
const showTemplateModal = ref(false);
const selectedApp = ref<ApplicationItem | null>(null);
const selectedProgram = ref<ProgramItem | null>(null);

const templateForm = useForm({
  template_file: null as File | null,
  body_template: props.letterConfig?.bodyTemplate || '',
  registrar_signatory: props.letterConfig?.registrarSignatory || 'Office of the Registrar',
  director_signatory: props.letterConfig?.directorSignatory || 'Academic Director & Dean',
  index_number_format: props.letterConfig?.indexNumberFormat || 'program_hyphen',
});

const activeIndexFormatObj = computed(() => {
  const list = props.letterConfig?.indexFormats || [];
  return list.find((f) => f.key === (props.letterConfig?.indexNumberFormat || templateForm.index_number_format)) || list[0] || null;
});

function handleTemplateFileChange(e: Event) {
  const input = e.target as HTMLInputElement;
  templateForm.template_file = input.files && input.files.length > 0 ? input.files[0] : null;
}

function insertPlaceholder(token: string) {
  templateForm.body_template = (templateForm.body_template || '') + (templateForm.body_template.endsWith(' ') || templateForm.body_template === '' ? '' : ' ') + token;
}

function submitLetterTemplate() {
  templateForm.post('/admissions/letter-template', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      templateForm.template_file = null;
      showTemplateModal.value = false;
    },
  });
}

function removeUploadedTemplate() {
  if (confirm('Remove the uploaded template file and revert to the customizable built-in PDF generator?')) {
    router.delete('/admissions/letter-template', { preserveScroll: true });
  }
}

function resendOfferEmail(appId: number) {
  router.post(`/admissions/applications/${appId}/resend-offer`, {}, { preserveScroll: true });
}

const capacityForm = useForm({
  intake_capacity: 40,
});

const denyForm = useForm({
  reason: '',
  dossier_notes: '',
});

function openAdjustModal(prog: ProgramItem) {
  selectedProgram.value = prog;
  capacityForm.intake_capacity = prog.intake_capacity;
  showCapacityModal.value = true;
}

function submitAdjustCapacity() {
  if (!selectedProgram.value) return;
  capacityForm.post(`/workspace/programs/${selectedProgram.value.id}/capacity`, {
    preserveScroll: true,
    onSuccess: () => {
      showCapacityModal.value = false;
    },
  });
}

const statusFilter = ref('all');

const applicationsList = computed<ApplicationItem[]>(() => {
  if (Array.isArray(props.applications)) {
    return props.applications;
  }
  return props.applications?.data || [];
});

const paginationLinks = computed<PaginationLink[]>(() => {
  if (props.applications && !Array.isArray(props.applications) && props.applications.links) {
    return props.applications.links;
  }
  return [];
});

const filteredApplications = computed(() => {
  if (statusFilter.value === 'all') return applicationsList.value;
  return applicationsList.value.filter((a) => a.status === statusFilter.value);
});

function openDenyModal(app: ApplicationItem) {
  selectedApp.value = app;
  denyForm.reason = '';
  denyForm.dossier_notes = '';
  showDenyModal.value = true;
}

function submitDeny() {
  if (!selectedApp.value) return;
  denyForm.post(`/admissions/applications/${selectedApp.value.id}/deny`, {
    preserveScroll: true,
    onSuccess: () => {
      showDenyModal.value = false;
    },
  });
}

function admitApplicant(appId: number) {
  if (confirm('Execute one-click admission? This will provision a student account, matriculation number, tuition invoice, and orientation clearance.')) {
    router.post(`/admissions/applications/${appId}/admit`, {}, { preserveScroll: true });
  }
}

function promoteWaitlisted(appId: number) {
  if (confirm('Promote applicant from Priority Waitlist and officially admit them into active standing?')) {
    router.post(`/workspace/applications/${appId}/promote-waitlist`, {}, { preserveScroll: true });
  }
}
</script>

<template>
  <PortalLayout title="Admissions &amp; Enrollment Control">
    <Head title="Admissions &amp; Enrollment Control | SmartEdge Tech Academy" />

    <FlashAlert :flash="props.flash" />

    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.9),rgba(9,35,69,.76)),url('/assets/images/admissions-enrollment-2026.webp')"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Role 3 &middot; Admissions &amp; Enrollment Leadership</span>
        <h2>Admissions &amp; Enrollment Control Center</h2>
        <p>
          Review applicant dossiers, execute one-click admission and automated enrollment (generating official student numbers, credentials and tuition ledger entries), and coordinate handoffs across Registrar, Finance and Academic Affairs.
        </p>
      </div>
      <div class="btn-row">
        <button type="button" class="btn btn-primary" @click="showTemplateModal = true">
          <Icon name="upload" style="margin-right:6px;" /> Letter Template &amp; Index Format
        </button>
        <Link class="btn btn-secondary" href="/workspace/cohorts">
          <Icon name="users" style="margin-right:6px;" /> Manage Cohorts &amp; Intakes
        </Link>
        <Link class="btn btn-secondary" href="/apply" target="_blank">
          <Icon name="external-link" style="margin-right:6px;" /> Open Application
        </Link>
      </div>
    </div>

    <StatGrid :stats="stats" />

    <!-- Official Admission Letter Template & Index Number Configuration Bar -->
    <section v-if="props.letterConfig" class="panel" style="margin-top: 1.5rem; border-left: 4px solid #0284c7;">
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
          <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap; margin-bottom:0.35rem;">
            <h3 style="color:var(--navy); font-weight:800; margin:0; font-size:1.05rem;">
              Official Admission Letter Template &amp; Index Number Generator
            </h3>
            <Badge :type="props.letterConfig.hasUploadedTemplate ? 'approved' : 'new'">
              {{ props.letterConfig.hasUploadedTemplate ? `Uploaded: ${props.letterConfig.uploadedTemplate?.originalName}` : 'Built-in Dynamic PDF Active' }}
            </Badge>
            <span v-if="activeIndexFormatObj" style="font-size:0.78rem; font-family:monospace; background:#f1f5f9; color:#0f172a; padding:3px 8px; border-radius:6px; font-weight:700;">
              Index Format: {{ activeIndexFormatObj.example }}
            </span>
          </div>
          <p style="color:var(--muted); margin:0; font-size:0.86rem;">
            Upload an official <code>.docx</code>, <code>.pdf</code>, or <code>.html</code> admission letter template. Once an applicant is admitted and notified via email, their personalized letter unlocks on their Applicant Portal for instant download.
          </p>
        </div>

        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
          <a href="/admissions/letter-template/sample-docx" class="btn btn-secondary btn-sm">
            <Icon name="download" size="14" /> Sample .docx Template
          </a>
          <a href="/admissions/letter-template/preview" class="btn btn-secondary btn-sm">
            <Icon name="eye" size="14" /> Test Live Preview
          </a>
          <button type="button" class="btn btn-primary btn-sm" @click="showTemplateModal = true">
            <Icon name="upload" size="14" /> Upload / Configure Template
          </button>
        </div>
      </div>
    </section>

    <!-- Program Quota and Enrollment Capacity Section -->
    <section v-if="props.programs && props.programs.length > 0" class="panel" style="margin-top: 1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Program Quotas &amp; Enrollment Capacity Tracking</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Real-time institutional capacity utilization, active intake quotas, and class filling rates.</p>
        </div>
      </div>
      <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:1rem; padding:1rem 0;">
        <div
          v-for="prog in props.programs"
          :key="prog.id"
          style="background:#f8fafc; border:1px solid var(--line); border-radius:12px; padding:1.1rem; display:flex; flex-direction:column; justify-content:space-between;"
        >
          <div>
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:0.5rem;">
              <h4 style="margin:0; font-size:1rem; font-weight:700; color:var(--navy);">{{ prog.name }}</h4>
              <Badge :type="prog.is_full ? 'denied' : (prog.percentage >= 80 ? 'pending' : 'approved')" style="font-size:0.75rem;">
                {{ prog.is_full ? 'At Capacity' : (prog.percentage >= 80 ? 'Filling Fast' : 'Seats Open') }}
              </Badge>
            </div>
            <small style="color:var(--muted); display:block; margin-bottom:0.75rem;">{{ prog.category }}</small>
          </div>
          <div>
            <div style="display:flex; justify-content:space-between; font-size:0.85rem; margin-bottom:0.35rem;">
              <span>Intake: <strong>{{ prog.enrolled_count }} / {{ prog.intake_capacity }}</strong> students</span>
              <span :style="`font-weight:700; color:${prog.is_full ? '#ef4444' : (prog.percentage >= 80 ? '#f59e0b' : '#10b981')};`">{{ prog.percentage }}%</span>
            </div>
            <div style="width:100%; height:8px; background:#e2e8f0; border-radius:4px; overflow:hidden;">
              <div :style="`width:${prog.percentage}%; height:100%; background:${prog.is_full ? '#ef4444' : (prog.percentage >= 80 ? '#f59e0b' : '#10b981')}; transition:width 0.3s ease;`" />
            </div>
            <button
              type="button"
              class="btn btn-secondary btn-sm"
              style="margin-top:0.65rem; width:100%; display:inline-flex; align-items:center; justify-content:center; gap:5px; font-size:0.75rem;"
              @click="openAdjustModal(prog)"
            >
              <Icon name="sliders" size="12" /> Adjust Quota ({{ prog.intake_capacity }})
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Applicant Dossier Registry Table -->
    <section class="panel" style="margin-top:1.5rem;">
      <div class="panel-head" style="flex-wrap:wrap; gap:0.75rem;">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Applicant Dossier Registry</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Execute one-click admission, promote from priority waitlist, or issue formal denial guidance.</p>
        </div>

        <!-- Status Filter Pills -->
        <div style="display:flex; gap:0.4rem; align-items:center; flex-wrap:wrap;">
          <button
            type="button"
            :class="['btn btn-sm', statusFilter === 'all' ? 'btn-primary' : 'btn-secondary']"
            @click="statusFilter = 'all'"
          >
            All ({{ applicationsList.length }})
          </button>
          <button
            type="button"
            :class="['btn btn-sm', statusFilter === 'new' ? 'btn-primary' : 'btn-secondary']"
            @click="statusFilter = 'new'"
          >
            New
          </button>
          <button
            type="button"
            :class="['btn btn-sm', statusFilter === 'waitlisted' ? 'btn-primary' : 'btn-secondary']"
            @click="statusFilter = 'waitlisted'"
          >
            <Icon name="clock" size="12" /> Waitlisted
          </button>
          <button
            type="button"
            :class="['btn btn-sm', statusFilter === 'approved' ? 'btn-primary' : 'btn-secondary']"
            @click="statusFilter = 'approved'"
          >
            Admitted
          </button>
          <button
            type="button"
            :class="['btn btn-sm', statusFilter === 'denied' ? 'btn-primary' : 'btn-secondary']"
            @click="statusFilter = 'denied'"
          >
            Denied
          </button>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Reference</th>
              <th>Applicant Name</th>
              <th>Email / Phone</th>
              <th>Program Track</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="app in filteredApplications" :key="app.id">
              <td><strong>{{ app.application_reference }}</strong></td>
              <td>
                <div>{{ app.first_name }} {{ app.last_name }}</div>
                <div v-if="app.student_profile?.student_number" style="font-family:monospace; font-size:0.76rem; color:#0284c7; font-weight:700; margin-top:2px;">
                  Index: {{ app.student_profile.student_number }}
                </div>
              </td>
              <td>
                {{ app.email }}
                <div style="color:var(--muted); font-size:0.8rem;">{{ app.phone }}</div>
              </td>
              <td>
                <div v-if="app.applied_courses_list && app.applied_courses_list.length > 1" style="display:flex; flex-direction:column; gap:4px;">
                  <span
                    v-for="cName in app.applied_courses_list"
                    :key="cName"
                    style="display:inline-flex; align-items:center; gap:4px; font-size:0.78rem; font-weight:600; background:#f1f5f9; color:#0f172a; padding:2px 8px; border-radius:6px; width:fit-content;"
                  >
                    <Icon name="book-open" size="12" style="color:var(--orange, #f2912b);" />
                    {{ cName }}
                  </span>
                </div>
                <div v-else>
                  {{ app.chosen_program || app.program_name }}
                </div>
              </td>
              <td>
                <Badge :type="app.status === 'approved' ? 'approved' : (app.status === 'denied' ? 'denied' : (app.status === 'waitlisted' ? 'pending' : 'new'))">
                  {{ app.status === 'waitlisted' ? 'Waitlist (Capacity Full)' : app.status }}
                </Badge>
              </td>
              <td>
                <div style="display:flex; gap:6px;">
                  <button
                    v-if="app.status === 'waitlisted'"
                    type="button"
                    class="btn btn-primary btn-sm"
                    @click="promoteWaitlisted(app.id)"
                  >
                    <Icon name="check-circle" size="14" /> Promote &amp; Admit
                  </button>
                  <button
                    v-else
                    type="button"
                    class="btn btn-success btn-sm"
                    :disabled="app.status === 'approved'"
                    @click="admitApplicant(app.id)"
                  >
                    <Icon name="check" size="14" /> Admit &amp; Enroll
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    :disabled="app.status === 'denied' || app.status === 'approved'"
                    @click="openDenyModal(app)"
                  >
                    <Icon name="x-circle" size="14" /> Deny
                  </button>
                  <template v-if="app.status === 'approved'">
                    <a
                      :href="`/admissions/letter-template/preview?application_id=${app.id}`"
                      class="btn btn-secondary btn-sm"
                      title="Download this student's merged admission letter"
                    >
                      <Icon name="download" size="14" /> Letter
                    </a>
                    <button
                      type="button"
                      class="btn btn-secondary btn-sm"
                      title="Resend admission success email and unlock portal letter"
                      @click="resendOfferEmail(app.id)"
                    >
                      <Icon name="mail" size="14" /> Notify
                    </button>
                  </template>
                </div>
              </td>
            </tr>
            <tr v-if="filteredApplications.length === 0">
              <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No admissions applications found matching this status.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <Pagination
        v-if="paginationLinks.length > 0"
        :links="paginationLinks"
        :from="!Array.isArray(props.applications) ? props.applications?.from : 1"
        :to="!Array.isArray(props.applications) ? props.applications?.to : applicationsList.length"
        :total="!Array.isArray(props.applications) ? props.applications?.total : applicationsList.length"
      />
    </section>

    <!-- Adjust Program Capacity Modal -->
    <Modal :show="showCapacityModal" title="Adjust Program Intake Capacity" max-width="480px" @close="showCapacityModal = false">
      <form v-if="selectedProgram" @submit.prevent="submitAdjustCapacity">
        <p style="font-size:0.9rem; color:var(--muted); margin-bottom:1rem;">
          Program: <strong>{{ selectedProgram.name }}</strong>
        </p>

        <div style="margin-bottom:1.5rem;">
          <label style="display:block; font-size:0.85rem; font-weight:750; color:var(--navy); margin-bottom:0.35rem;">
            New Intake Capacity Limit (Seats) *
          </label>
          <input
            v-model.number="capacityForm.intake_capacity"
            type="number"
            min="1"
            max="500"
            required
            class="input"
            style="font-size:1.1rem; font-weight:750;"
          />
          <small style="color:var(--muted); display:block; margin-top:0.3rem;">
            Raising the quota allows waitlisted applicants for this track to be admitted.
          </small>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showCapacityModal = false">Cancel</button>
          <button type="submit" class="btn btn-primary" :disabled="capacityForm.processing">
            <Icon name="check" style="margin-right:4px;" /> Save Quota
          </button>
        </div>
      </form>
    </Modal>

    <!-- Deny Applicant Modal -->
    <Modal :show="showDenyModal" title="Formal Application Denial" @close="showDenyModal = false">
      <form v-if="selectedApp" @submit.prevent="submitDeny">
        <p style="font-size:0.9rem; color:var(--muted); margin-bottom:1rem;">
          Applicant: <strong>{{ selectedApp.first_name }} {{ selectedApp.last_name }}</strong> ({{ selectedApp.application_reference }}).
        </p>

        <div class="form-grid">
          <label class="full">
            Official Rejection Reason (Student-Facing) *
            <textarea
              v-model="denyForm.reason"
              class="input"
              rows="3"
              placeholder="e.g. Academic prerequisites not fulfilled for chosen track."
              required
            />
          </label>

          <label class="full">
            Internal Dossier Notes
            <textarea
              v-model="denyForm.dossier_notes"
              class="input"
              rows="2"
              placeholder="Confidential admissions committee remarks..."
            />
          </label>
        </div>

        <div style="margin-top:1.5rem; display:flex; justify-content:flex-end; gap:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showDenyModal = false">Cancel</button>
          <button type="submit" class="btn btn-danger" :disabled="denyForm.processing">
            <Icon name="x-circle" style="margin-right:4px;" /> Confirm Denial
          </button>
        </div>
      </form>
    </Modal>

    <!-- Admission Letter Template & Index Number Format Modal -->
    <Modal
      :show="showTemplateModal"
      title="Admission Letter Template &amp; Index Number Studio"
      max-width="760px"
      @close="showTemplateModal = false"
    >
      <form @submit.prevent="submitLetterTemplate">
        <!-- 1. Index Number Format Selector -->
        <div style="margin-bottom:1.25rem;">
          <label style="display:block; font-size:0.88rem; font-weight:800; color:var(--navy); margin-bottom:0.4rem;">
            1. Student Index Number Generation Format
          </label>
          <p style="font-size:0.8rem; color:var(--muted); margin:0 0 0.65rem;">
            Choose the institutional pattern automatically assigned when an applicant is admitted:
          </p>
          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 290px), 1fr)); gap:0.6rem;">
            <label
              v-for="fmt in (props.letterConfig?.indexFormats || [])"
              :key="fmt.key"
              :style="`display:flex; align-items:flex-start; gap:0.6rem; padding:0.75rem; border-radius:10px; cursor:pointer; border:1.5px solid ${templateForm.index_number_format === fmt.key ? '#0284c7' : '#e2e8f0'}; background:${templateForm.index_number_format === fmt.key ? '#f0f9ff' : '#ffffff'};`"
            >
              <input
                v-model="templateForm.index_number_format"
                type="radio"
                :value="fmt.key"
                style="margin-top:3px;"
              />
              <div style="font-size:0.8rem; line-height:1.4;">
                <strong style="color:var(--navy); display:block;">{{ fmt.name }}</strong>
                <code style="display:inline-block; background:#0f172a; color:#38bdf8; padding:2px 6px; border-radius:4px; font-size:0.76rem; margin:3px 0;">{{ fmt.example }}</code>
                <span style="color:var(--muted); display:block; font-size:0.74rem;">{{ fmt.formula }} &mdash; {{ fmt.description }}</span>
              </div>
            </label>
          </div>
        </div>

        <!-- 2. Upload Template File -->
        <div style="margin-bottom:1.25rem; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:1rem;">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.5rem;">
            <label style="font-size:0.88rem; font-weight:800; color:var(--navy);">
              2. Upload Official Admission Letter Template (.docx, .pdf, .html, .txt)
            </label>
            <a href="/admissions/letter-template/sample-docx" style="font-size:0.78rem; font-weight:700; color:#0284c7; text-decoration:none;">
              &darr; Download Sample .docx with Placeholders
            </a>
          </div>

          <div
            v-if="props.letterConfig?.hasUploadedTemplate && props.letterConfig.uploadedTemplate"
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; background:#ecfdf5; border:1px solid #a7f3d0; padding:0.6rem 0.85rem; border-radius:8px; margin-bottom:0.75rem; font-size:0.82rem;"
          >
            <div>
              <strong style="color:#065f46;">Active File: {{ props.letterConfig.uploadedTemplate.originalName }}</strong>
              <span style="color:#047857; margin-left:0.5rem;">
                ({{ props.letterConfig.uploadedTemplate.isDynamicMerge ? 'Dynamic Placeholder Merge Enabled' : 'Static Official PDF' }}
                &middot; Uploaded by {{ props.letterConfig.uploadedTemplate.uploadedBy }})
              </span>
            </div>
            <button type="button" class="btn btn-danger btn-sm" style="font-size:0.74rem; padding:3px 8px;" @click="removeUploadedTemplate">
              Remove File
            </button>
          </div>

          <input
            type="file"
            accept=".docx,.pdf,.html,.htm,.txt,.md"
            class="input"
            @change="handleTemplateFileChange"
          />
          <small style="color:var(--muted); display:block; margin-top:0.35rem; font-size:0.76rem;">
            <strong>Tip:</strong> Upload a Word <code>.docx</code> or <code>.html</code>/<code>.txt</code> file containing <code>&#123;&#123;student_name&#125;&#125;</code>, <code>&#123;&#123;index_number&#125;&#125;</code>, and <code>&#123;&#123;program_name&#125;&#125;</code> to auto-personalize every applicant's download, or upload an official <code>.pdf</code> admission pack.
          </small>
        </div>

        <!-- 3. Customizable Letter Body & Placeholders -->
        <div style="margin-bottom:1rem;">
          <label style="display:block; font-size:0.88rem; font-weight:800; color:var(--navy); margin-bottom:0.35rem;">
            3. Customizable Letter Body &amp; Merge Placeholders (Portal Preview &amp; PDF Fallback)
          </label>
          <div style="display:flex; flex-wrap:wrap; gap:4px; margin-bottom:0.5rem;">
            <button
              v-for="ph in (props.letterConfig?.placeholders || []).slice(0, 12)"
              :key="ph.token"
              type="button"
              :title="`${ph.description} (e.g. ${ph.sample})`"
              style="font-family:monospace; font-size:0.72rem; background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; border-radius:5px; padding:2px 6px; cursor:pointer;"
              @click="insertPlaceholder(ph.token)"
            >
              {{ ph.token }}
            </button>
          </div>
          <textarea
            v-model="templateForm.body_template"
            class="input"
            rows="6"
            style="font-size:0.85rem; line-height:1.5;"
          />
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:0.75rem; margin-bottom:1.25rem;">
          <label style="font-size:0.82rem; font-weight:700; color:var(--navy);">
            Left Signatory Title
            <input v-model="templateForm.registrar_signatory" type="text" class="input" style="margin-top:4px;" />
          </label>
          <label style="font-size:0.82rem; font-weight:700; color:var(--navy);">
            Right Signatory Title
            <input v-model="templateForm.director_signatory" type="text" class="input" style="margin-top:4px;" />
          </label>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; border-top:1px solid #e2e8f0; padding-top:1rem;">
          <a href="/admissions/letter-template/preview" class="btn btn-secondary btn-sm">
            <Icon name="eye" size="14" /> Download Sample Merged Preview
          </a>
          <div style="display:flex; gap:0.5rem;">
            <button type="button" class="btn btn-secondary" @click="showTemplateModal = false">Cancel</button>
            <button type="submit" class="btn btn-primary" :disabled="templateForm.processing">
              <Icon name="check" style="margin-right:4px;" /> {{ templateForm.processing ? 'Saving...' : 'Save Template & Format' }}
            </button>
          </div>
        </div>
      </form>
    </Modal>
  </PortalLayout>
</template>

