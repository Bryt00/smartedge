<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

interface CourseOffering {
  id: number;
  name: string;
  code: string;
  duration: string;
  category?: string;
  tagline?: string;
  description?: string;
  capacity: number;
  enrolled: number;
  capacityPercent: number;
  isFull: boolean;
  status: string;
}

interface DepartmentItem {
  id: number;
  slug: string;
  name: string;
  category?: string;
  leadPosition?: string;
  openCases?: number;
  pending?: number;
  serviceLevel?: number;
  health?: number;
  portalStatus?: string;
}

interface StudentSection {
  profile: {
    id: number;
    studentNumber: string;
    name: string;
    email: string;
    programName: string;
    cohort?: string;
    status: string;
    onboardingCompleted: boolean;
    admissionLetterAvailable?: boolean;
    admissionLetterUrl?: string;
  };
  attendanceRate: number;
  avgProgress: number;
  enrollments: Array<{
    id: number;
    courseCode: string;
    courseTitle: string;
    duration: string;
    progress: number;
    status: string;
    certificateUrl: string;
    lmsUrl: string;
  }>;
  finance: {
    invoiceNumber: string;
    totalAmount: number;
    amountPaid: number;
    balance: number;
    status: string;
  };
  transactions: Array<{
    reference: string;
    channel: string;
    amount: number;
    status: string;
    date: string;
    receiptUrl: string;
  }>;
  tickets: Array<{
    caseId: string;
    title: string;
    department: string;
    status: string;
    stage: string;
  }>;
}

interface InstructorSection {
  profile?: {
    id: number;
    staffId: string;
    specialization?: string;
  } | null;
  sections: Array<{
    id: number;
    sectionCode: string;
    courseCode: string;
    courseTitle: string;
    term: string;
    deliveryMode: string;
  }>;
  activeLearnersCount: number;
}

interface AdmissionsSection {
  totalApplications: number;
  pendingCount: number;
  approvedCount: number;
  deniedCount: number;
  recentApplications: Array<{
    id: number;
    reference: string;
    applicantName: string;
    email: string;
    phone: string;
    courseName: string;
    deliveryMode: string;
    status: string;
    submittedAt: string;
  }>;
}

interface FinanceSection {
  totalBilled: number;
  totalCollected: number;
  totalOutstanding: number;
  recentTransactions: Array<{
    reference: string;
    studentName: string;
    studentNumber: string;
    channel: string;
    amount: number;
    status: string;
    date: string;
  }>;
  invoices: Array<{
    id: number;
    invoiceNumber: string;
    studentName: string;
    totalAmount: number;
    amountPaid: number;
    balance: number;
    status: string;
  }>;
}

interface AdminSection {
  totalUsers: number;
  activeLearners: number;
  totalApplications: number;
  pendingApplications?: number;
  approvedApplications?: number;
  totalBilled?: number;
  totalCollected?: number;
  openWorkflowCases?: number;
  pendingWorkflowCases?: number;
  activeStaffCount?: number;
  totalDepartmentsCount?: number;
  users: Array<{
    id: number;
    name: string;
    email: string;
    roles: string[];
    primaryRole: string;
    status: string;
    mfaEnabled: boolean;
    lastLogin: string;
  }>;
  recentAudits: Array<{
    id: number;
    action: string;
    entity: string;
    performedBy: string;
    timestamp: string;
  }>;
}

const props = defineProps<{
  userSession: any;
  roles: string[];
  primaryRole: string;
  availableViews: string[];
  activeView: string;
  courseOfferings?: CourseOffering[];
  departments?: DepartmentItem[];
  studentData?: StudentSection | null;
  instructorData?: InstructorSection | null;
  admissionsData?: AdmissionsSection | null;
  financeData?: FinanceSection | null;
  adminData?: AdminSection | null;
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const currentView = ref<string>(props.activeView || props.availableViews[0] || 'student');
const userSearch = ref('');
const selectedRoleFilter = ref('all');
const deptSearch = ref('');

function setView(view: string) {
  currentView.value = view;
  router.get('/dashboard', { view }, { preserveState: true, replace: true });
}

function roleLabel(r: string): string {
  switch (r) {
    case 'super_admin': return 'Super Administrator';
    case 'academy_director': return 'Academy Director';
    case 'admissions_leadership': return 'Admissions Leadership';
    case 'finance': return 'Finance & Accounts';
    case 'instructor': return 'Faculty Instructor';
    case 'student': return 'Student';
    case 'executive': return 'Executive Management';
    default: return r.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
  }
}

const filteredUsers = computed(() => {
  if (!props.adminData?.users) return [];
  return props.adminData.users.filter((u) => {
    const query = userSearch.value.trim().toLowerCase();
    const matchesSearch = !query ||
      u.name.toLowerCase().includes(query) ||
      u.email.toLowerCase().includes(query) ||
      u.primaryRole.toLowerCase().includes(query);

    const matchesRole = selectedRoleFilter.value === 'all' ||
      u.primaryRole.toLowerCase() === selectedRoleFilter.value.toLowerCase() ||
      u.roles.some((r) => r.toLowerCase() === selectedRoleFilter.value.toLowerCase());

    return matchesSearch && matchesRole;
  });
});

const currentPage = ref(1);
const pageSize = ref(10);

watch([userSearch, selectedRoleFilter, pageSize], () => {
  currentPage.value = 1;
});

const totalPages = computed(() => {
  return Math.ceil(filteredUsers.value.length / pageSize.value) || 1;
});

const paginatedUsers = computed(() => {
  const start = (currentPage.value - 1) * pageSize.value;
  return filteredUsers.value.slice(start, start + pageSize.value);
});

const paginationFrom = computed(() => {
  if (filteredUsers.value.length === 0) return 0;
  return (currentPage.value - 1) * pageSize.value + 1;
});

const paginationTo = computed(() => {
  return Math.min(currentPage.value * pageSize.value, filteredUsers.value.length);
});

function setPage(page: number) {
  if (page >= 1 && page <= totalPages.value) {
    currentPage.value = page;
  }
}

const displayedPages = computed(() => {
  const current = currentPage.value;
  const total = totalPages.value;
  if (total <= 7) {
    return Array.from({ length: total }, (_, i) => i + 1);
  }
  const pages: (number | string)[] = [];
  if (current <= 4) {
    for (let i = 1; i <= 5; i++) pages.push(i);
    pages.push('...');
    pages.push(total);
  } else if (current >= total - 3) {
    pages.push(1);
    pages.push('...');
    for (let i = total - 4; i <= total; i++) pages.push(i);
  } else {
    pages.push(1);
    pages.push('...');
    pages.push(current - 1);
    pages.push(current);
    pages.push(current + 1);
    pages.push('...');
    pages.push(total);
  }
  return pages;
});

const filteredDepartments = computed(() => {
  if (!props.departments) return [];
  if (!deptSearch.value.trim()) return props.departments.slice(0, 8);
  const q = deptSearch.value.trim().toLowerCase();
  return props.departments.filter((d) =>
    d.name.toLowerCase().includes(q) ||
    (d.category && d.category.toLowerCase().includes(q)) ||
    (d.leadPosition && d.leadPosition.toLowerCase().includes(q))
  );
});
</script>

<template>
  <PortalLayout active-sidebar="dashboard" page-id="dashboard">
    <Head title="Central Dashboard | SmartEdge Tech Academy" />

    <div class="content-body" style="padding: 1.5rem; max-width: 1300px; margin: 0 auto;">
      <FlashAlert :flash="props.flash" />

      <!-- Institutional Command Header -->
      <section
        style="background: linear-gradient(135deg, #091f3a 0%, #0f3460 100%); color: #fff; border-radius: 20px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 10px 25px rgba(0,0,0,0.12);"
      >
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
          <div>
            <h1 style="margin: 0 0 0.35rem 0; font-size: 1.85rem; font-weight: 800; color: #fff;">
              Welcome back, {{ props.userSession.name }}
            </h1>
            <p style="margin: 0; color: #cbd5e1; font-size: 0.95rem;">
              {{ currentView === 'executive' ? 'SmartEdge Tech Academy · Institutional Governance & Central Operations Command' : 'SmartEdge Tech Academy · Accelerated Hands-On Technical Short Courses' }}
            </p>
          </div>

          <!-- Multi-Role Switcher Tabs -->
          <div v-if="props.availableViews.length > 1" style="background: rgba(0,0,0,0.25); padding: 0.35rem; border-radius: 12px; display: flex; gap: 0.3rem; flex-wrap: wrap;">
            <button
              v-for="v in props.availableViews"
              :key="v"
              type="button"
              style="padding: 0.5rem 0.85rem; border-radius: 8px; border: none; font-size: 0.8rem; font-weight: 700; cursor: pointer; transition: all 0.2s;"
              :style="currentView === v ? 'background: #0284c7; color: #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.2);' : 'background: transparent; color: #cbd5e1;'"
              @click="setView(v)"
            >
              {{ roleLabel(v) }}
            </button>
          </div>
        </div>
      </section>

      <!-- ROLE 1: STUDENT VIEW -->
      <section v-if="currentView === 'student' && props.studentData">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
          <!-- Course Card -->
          <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
              <div>
                <span class="eyebrow" style="margin-bottom: 0.25rem;">Active Enrolled Short Course</span>
                <h3 style="margin: 0; color: var(--navy); font-weight: 800;">
                  {{ props.studentData.profile.programName }}
                </h3>
                <span style="font-size: 0.8rem; color: #64748b; font-family: monospace;">ID: {{ props.studentData.profile.studentNumber }}</span>
              </div>
              <Badge type="approved">Active</Badge>
            </div>

            <p style="font-size: 0.88rem; color: #475569; margin-bottom: 1.25rem;">
              Intensive practical training track. Complete hands-on laboratory modules, project submissions, and gain your official Certificate of Completion upon finishing.
            </p>

            <div style="margin-bottom: 1rem;">
              <div style="display: flex; justify-content: space-between; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">
                <span style="color: #334155;">Course Progress</span>
                <span style="color: #0284c7;">{{ props.studentData.avgProgress }}%</span>
              </div>
              <div style="height: 10px; background: #e2e8f0; border-radius: 6px; overflow: hidden;">
                <div style="height: 100%; background: #0284c7; border-radius: 6px;" :style="`width: ${props.studentData.avgProgress}%;`" />
              </div>
            </div>

            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; margin-top: 1.25rem;">
              <Link
                v-if="props.studentData.enrollments[0]"
                :href="props.studentData.enrollments[0].lmsUrl"
                class="btn btn-primary btn-sm"
              >
                <Icon name="book-open" style="margin-right: 6px;" /> Open Practical Classroom
              </Link>
              <a
                v-if="props.studentData.profile.admissionLetterAvailable !== false"
                :href="props.studentData.profile.admissionLetterUrl || '/student/admission-letter/download'"
                class="btn btn-secondary btn-sm"
                style="text-decoration: none;"
              >
                <Icon name="download" style="margin-right: 6px;" /> Download Admission Letter
              </a>
              <Link
                v-if="props.studentData.enrollments[0]"
                :href="props.studentData.enrollments[0].certificateUrl"
                class="btn btn-secondary btn-sm"
              >
                <Icon name="award" style="margin-right: 6px;" /> View Certificate
              </Link>
            </div>
          </div>

          <!-- Academic Attendance & Standing -->
          <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
            <span class="eyebrow" style="margin-bottom: 0.25rem;">Academic Discipline</span>
            <h3 style="margin: 0 0 1rem 0; color: var(--navy); font-weight: 800;">
              Attendance &amp; Clearance
            </h3>

            <div class="dual-kpi-grid" style="gap: 1rem; margin-bottom: 1.25rem;">
              <div style="background: #f8fafc; padding: 1rem; border-radius: 12px; border: 1px solid #e2e8f0;">
                <span style="font-size: 0.75rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Lab Attendance</span>
                <div style="font-size: 1.85rem; font-weight: 800; color: #0f172a; margin-top: 0.25rem;">
                  {{ props.studentData.attendanceRate }}%
                </div>
                <small style="color: #10b981; font-weight: 600;">Good Standing</small>
              </div>

              <div style="background: #f8fafc; padding: 1rem; border-radius: 12px; border: 1px solid #e2e8f0;">
                <span style="font-size: 0.75rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Tuition Status</span>
                <div style="font-size: 1.85rem; font-weight: 800; color: #0f172a; margin-top: 0.25rem;">
                  ${{ props.studentData.finance.balance }}
                </div>
                <small :style="props.studentData.finance.balance > 0 ? 'color:#b45309;' : 'color:#10b981;'" style="font-weight: 600;">
                  {{ props.studentData.finance.balance > 0 ? 'Balance Due' : 'Fully Cleared' }}
                </small>
              </div>
            </div>

            <div style="border-top: 1px solid #e2e8f0; padding-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
              <span style="font-size: 0.85rem; color: #475569;">Invoice: {{ props.studentData.finance.invoiceNumber }}</span>
              <Link href="/student" class="btn btn-secondary btn-sm">
                <Icon name="credit-card" style="margin-right: 4px;" /> Finance Ledger
              </Link>
            </div>
          </div>
        </div>

        <!-- Recent Multi-Channel Receipts -->
        <div v-if="props.studentData.transactions.length > 0" class="panel" style="background: #fff; border-radius: 16px; padding: 1.5rem; margin-bottom: 2rem; border: 1px solid var(--line);">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h4 style="margin: 0; color: var(--navy); font-weight: 800;">
              Tuition Receipts &amp; Payment Slips (All Channels)
            </h4>
            <span style="font-size: 0.8rem; color: #64748b;">Instant official digital proof</span>
          </div>
          <div style="overflow-x: auto;">
            <table class="table" style="width: 100%; border-collapse: collapse;">
              <thead>
                <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; font-size: 0.8rem; color: #64748b;">
                  <th style="padding: 0.6rem;">Transaction Reference</th>
                  <th style="padding: 0.6rem;">Channel</th>
                  <th style="padding: 0.6rem;">Amount</th>
                  <th style="padding: 0.6rem;">Status</th>
                  <th style="padding: 0.6rem;">Date</th>
                  <th style="padding: 0.6rem; text-align: right;">Official Receipt</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="tx in props.studentData.transactions" :key="tx.reference" style="border-bottom: 1px solid #f1f5f9; font-size: 0.85rem;">
                  <td style="padding: 0.6rem; font-family: monospace; font-weight: 700; color: #0284c7;">{{ tx.reference }}</td>
                  <td style="padding: 0.6rem; text-transform: uppercase;">{{ tx.channel }}</td>
                  <td style="padding: 0.6rem; font-weight: 700;">${{ tx.amount }}</td>
                  <td style="padding: 0.6rem;"><Badge type="approved">{{ tx.status }}</Badge></td>
                  <td style="padding: 0.6rem; color: #64748b;">{{ tx.date }}</td>
                  <td style="padding: 0.6rem; text-align: right;">
                    <a :href="tx.receiptUrl" target="_blank" class="btn btn-secondary btn-sm" style="padding: 0.3rem 0.6rem;">
                      <Icon name="printer" style="margin-right: 4px;" /> Receipt
                    </a>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ROLE 2: INSTRUCTOR CONTROLS -->
      <section v-if="currentView === 'instructor' && props.instructorData">
        <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); margin-bottom: 2rem;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <div>
              <span class="eyebrow">Faculty Operations</span>
              <h3 style="margin: 0; color: var(--navy); font-weight: 800;">Assigned Course Sections &amp; Daily Attendance</h3>
            </div>
            <Link href="/instructor" class="btn btn-primary btn-sm">
              <Icon name="edit" style="margin-right: 4px;" /> Full Instructor Portal
            </Link>
          </div>

          <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr)); gap: 1rem;">
            <div
              v-for="sec in props.instructorData.sections"
              :key="sec.id"
              style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.25rem; background: #f8fafc;"
            >
              <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                <span style="font-weight: 800; color: #0284c7; font-size: 0.85rem;">{{ sec.sectionCode }}</span>
                <span style="font-size: 0.75rem; background: #e0f2fe; color: #0369a1; padding: 0.15rem 0.4rem; border-radius: 4px;">{{ sec.deliveryMode }}</span>
              </div>
              <strong style="display: block; font-size: 1rem; color: #0f172a; margin-bottom: 0.25rem;">{{ sec.courseTitle }}</strong>
              <p style="font-size: 0.8rem; color: #64748b; margin-bottom: 1rem;">{{ sec.term }}</p>
              <Link :href="`/instructor/courses/${sec.courseCode}`" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: center;">
                <Icon name="book-open" style="margin-right: 4px;" /> Manage LMS Studio
              </Link>
            </div>
          </div>
        </div>
      </section>

      <!-- ROLE 3: ADMISSIONS CONTROLS -->
      <section v-if="currentView === 'admissions' && props.admissionsData">
        <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); margin-bottom: 2rem;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <div>
              <span class="eyebrow">Admissions &amp; Intake</span>
              <h3 style="margin: 0; color: var(--navy); font-weight: 800;">Recent Applications &amp; Dossiers</h3>
            </div>
            <Link href="/admissions-control" class="btn btn-primary btn-sm">
              <Icon name="check-circle" style="margin-right: 4px;" /> Admissions Evaluation Queue
            </Link>
          </div>

          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
            <div style="background: #f8fafc; padding: 1rem; border-radius: 12px; border: 1px solid #e2e8f0;">
              <span style="font-size: 0.75rem; color: #64748b; font-weight: 700;">TOTAL APPLICATIONS</span>
              <div style="font-size: 1.6rem; font-weight: 800; color: #0f172a;">{{ props.admissionsData.totalApplications }}</div>
            </div>
            <div style="background: #eff6ff; padding: 1rem; border-radius: 12px; border: 1px solid #bfdbfe;">
              <span style="font-size: 0.75rem; color: #1e40af; font-weight: 700;">PENDING REVIEW</span>
              <div style="font-size: 1.6rem; font-weight: 800; color: #1e3a8a;">{{ props.admissionsData.pendingCount }}</div>
            </div>
            <div style="background: #f0fdf4; padding: 1rem; border-radius: 12px; border: 1px solid #bbf7d0;">
              <span style="font-size: 0.75rem; color: #166534; font-weight: 700;">ADMITTED</span>
              <div style="font-size: 1.6rem; font-weight: 800; color: #14532d;">{{ props.admissionsData.approvedCount }}</div>
            </div>
          </div>

          <div style="overflow-x: auto;">
            <table class="table" style="width: 100%; border-collapse: collapse;">
              <thead>
                <tr style="border-bottom: 2px solid #e2e8f0; font-size: 0.8rem; color: #64748b; text-align: left;">
                  <th style="padding: 0.6rem;">Reference</th>
                  <th style="padding: 0.6rem;">Applicant</th>
                  <th style="padding: 0.6rem;">Target Short Course</th>
                  <th style="padding: 0.6rem;">Mode</th>
                  <th style="padding: 0.6rem;">Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="app in props.admissionsData.recentApplications" :key="app.id" style="border-bottom: 1px solid #f1f5f9; font-size: 0.85rem;">
                  <td style="padding: 0.6rem; font-family: monospace; font-weight: 700; color: #0284c7;">{{ app.reference }}</td>
                  <td style="padding: 0.6rem; font-weight: 700;">{{ app.applicantName }}</td>
                  <td style="padding: 0.6rem;">{{ app.courseName }}</td>
                  <td style="padding: 0.6rem;">{{ app.deliveryMode }}</td>
                  <td style="padding: 0.6rem;"><Badge :type="app.status === 'approved' ? 'approved' : 'pending'">{{ app.status }}</Badge></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ROLE 4: FINANCE CONTROLS -->
      <section v-if="currentView === 'finance' && props.financeData">
        <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); margin-bottom: 2rem;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <div>
              <span class="eyebrow">Finance &amp; Treasury</span>
              <h3 style="margin: 0; color: var(--navy); font-weight: 800;">Multi-Channel Tuition Collections</h3>
            </div>
            <Link href="/finance" class="btn btn-primary btn-sm">
              <Icon name="credit-card" style="margin-right: 4px;" /> Record Manual Payment
            </Link>
          </div>

          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
            <div style="background: #f8fafc; padding: 1rem; border-radius: 12px; border: 1px solid #e2e8f0;">
              <span style="font-size: 0.75rem; color: #64748b; font-weight: 700;">TOTAL BILLED</span>
              <div style="font-size: 1.6rem; font-weight: 800; color: #0f172a;">${{ props.financeData.totalBilled }}</div>
            </div>
            <div style="background: #f0fdf4; padding: 1rem; border-radius: 12px; border: 1px solid #bbf7d0;">
              <span style="font-size: 0.75rem; color: #166534; font-weight: 700;">COLLECTED</span>
              <div style="font-size: 1.6rem; font-weight: 800; color: #15803d;">${{ props.financeData.totalCollected }}</div>
            </div>
            <div style="background: #fef2f2; padding: 1rem; border-radius: 12px; border: 1px solid #fecaca;">
              <span style="font-size: 0.75rem; color: #991b1b; font-weight: 700;">OUTSTANDING</span>
              <div style="font-size: 1.6rem; font-weight: 800; color: #b91c1c;">${{ props.financeData.totalOutstanding }}</div>
            </div>
          </div>
        </div>
      </section>

      <!-- ROLE 5: EXECUTIVE & SUPER ADMIN CONTROLS -->
      <section v-if="currentView === 'executive' && props.adminData" class="superadmin-central-dashboard">
        <!-- Quick Actions Navigation Hub -->
        <div class="panel" style="background: #ffffff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); margin-bottom: 1.75rem; box-shadow: var(--shadow);">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
            <div>
              <span class="eyebrow" style="color: #0284c7; font-weight: 800; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">
                Super Administrator Command Center
              </span>
              <h3 style="margin: 0.2rem 0 0 0; color: var(--navy); font-weight: 800; font-size: 1.35rem;">
                Institutional Governance &amp; Central Operations
              </h3>
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
              <Link href="/super-admin" class="btn btn-primary btn-sm">
                <Icon name="user-check" style="margin-right: 5px;" /> Department Staffing Matrix
              </Link>
              <Link href="/workspace/audit" class="btn btn-secondary btn-sm">
                <Icon name="shield" style="margin-right: 5px;" /> Security Audits
              </Link>
              <Link href="/workspace/executive-summary" class="btn btn-secondary btn-sm">
                <Icon name="bar-chart" style="margin-right: 5px;" /> Executive Report
              </Link>
            </div>
          </div>

          <!-- Quick Navigation Link Tiles -->
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 160px), 1fr)); gap: 0.85rem;">
            <Link
              href="/super-admin"
              style="display: flex; align-items: center; gap: 0.75rem; padding: 0.85rem 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; text-decoration: none; color: inherit; transition: all 0.2s ease;"
              class="quick-nav-tile"
            >
              <div style="width: 36px; height: 36px; border-radius: 8px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <Icon name="users" size="18" />
              </div>
              <div>
                <strong style="display: block; font-size: 0.85rem; color: #0f172a;">Staff Matrix</strong>
                <span style="font-size: 0.72rem; color: #64748b;">Roles &amp; Depts</span>
              </div>
            </Link>

            <Link
              href="/portals"
              style="display: flex; align-items: center; gap: 0.75rem; padding: 0.85rem 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; text-decoration: none; color: inherit; transition: all 0.2s ease;"
              class="quick-nav-tile"
            >
              <div style="width: 36px; height: 36px; border-radius: 8px; background: #f0fdf4; color: #16a34a; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <Icon name="grid" size="18" />
              </div>
              <div>
                <strong style="display: block; font-size: 0.85rem; color: #0f172a;">22 Portals</strong>
                <span style="font-size: 0.72rem; color: #64748b;">Departments</span>
              </div>
            </Link>

            <Link
              href="/admissions-control"
              style="display: flex; align-items: center; gap: 0.75rem; padding: 0.85rem 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; text-decoration: none; color: inherit; transition: all 0.2s ease;"
              class="quick-nav-tile"
            >
              <div style="width: 36px; height: 36px; border-radius: 8px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <Icon name="check-circle" size="18" />
              </div>
              <div>
                <strong style="display: block; font-size: 0.85rem; color: #0f172a;">Admissions</strong>
                <span style="font-size: 0.72rem; color: #64748b;">Intake Queue</span>
              </div>
            </Link>

            <Link
              href="/finance"
              style="display: flex; align-items: center; gap: 0.75rem; padding: 0.85rem 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; text-decoration: none; color: inherit; transition: all 0.2s ease;"
              class="quick-nav-tile"
            >
              <div style="width: 36px; height: 36px; border-radius: 8px; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <Icon name="credit-card" size="18" />
              </div>
              <div>
                <strong style="display: block; font-size: 0.85rem; color: #0f172a;">Treasury</strong>
                <span style="font-size: 0.72rem; color: #64748b;">Student Ledger</span>
              </div>
            </Link>

            <Link
              href="/workspace/audit"
              style="display: flex; align-items: center; gap: 0.75rem; padding: 0.85rem 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; text-decoration: none; color: inherit; transition: all 0.2s ease;"
              class="quick-nav-tile"
            >
              <div style="width: 36px; height: 36px; border-radius: 8px; background: #f3e8ff; color: #9333ea; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <Icon name="shield" size="18" />
              </div>
              <div>
                <strong style="display: block; font-size: 0.85rem; color: #0f172a;">Audit Logs</strong>
                <span style="font-size: 0.72rem; color: #64748b;">System Trail</span>
              </div>
            </Link>
          </div>
        </div>

        <!-- 6 Institutional KPI Metrics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 160px), 1fr)); gap: 1rem; margin-bottom: 2rem;">
          <div class="stat-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.25rem; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
              <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Users</span>
              <span style="width: 30px; height: 30px; border-radius: 8px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center;">
                <Icon name="users" size="16" />
              </span>
            </div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #0f172a; line-height: 1.2;">
              {{ props.adminData.totalUsers }}
            </div>
            <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.35rem;">
              {{ props.adminData.activeStaffCount ?? 0 }} Staff profiles
            </small>
          </div>

          <div class="stat-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.25rem; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
              <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Active Learners</span>
              <span style="width: 30px; height: 30px; border-radius: 8px; background: #f0fdf4; color: #16a34a; display: flex; align-items: center; justify-content: center;">
                <Icon name="award" size="16" />
              </span>
            </div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #0f172a; line-height: 1.2;">
              {{ props.adminData.activeLearners }}
            </div>
            <small style="color: #16a34a; font-weight: 600; font-size: 0.75rem; display: block; margin-top: 0.35rem;">
              {{ props.adminData.totalApplications }} Intake applicants
            </small>
          </div>

          <div class="stat-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.25rem; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
              <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Admissions Queue</span>
              <span style="width: 30px; height: 30px; border-radius: 8px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center;">
                <Icon name="inbox" size="16" />
              </span>
            </div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #1e40af; line-height: 1.2;">
              {{ props.adminData.pendingApplications ?? 0 }}
            </div>
            <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.35rem;">
              {{ props.adminData.approvedApplications ?? 0 }} Admitted
            </small>
          </div>

          <div class="stat-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.25rem; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
              <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Tuition Collections</span>
              <span style="width: 30px; height: 30px; border-radius: 8px; background: #f0fdf4; color: #15803d; display: flex; align-items: center; justify-content: center;">
                <Icon name="dollar-sign" size="16" />
              </span>
            </div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #15803d; line-height: 1.2;">
              ${{ Math.round(props.adminData.totalCollected ?? 0).toLocaleString() }}
            </div>
            <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.35rem;">
              Billed: ${{ Math.round(props.adminData.totalBilled ?? 0).toLocaleString() }}
            </small>
          </div>

          <div class="stat-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.25rem; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
              <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Workflow Cases</span>
              <span style="width: 30px; height: 30px; border-radius: 8px; background: #fef2f2; color: #b91c1c; display: flex; align-items: center; justify-content: center;">
                <Icon name="folder" size="16" />
              </span>
            </div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #0f172a; line-height: 1.2;">
              {{ props.adminData.openWorkflowCases ?? 0 }}
            </div>
            <small style="color: #b45309; font-weight: 600; font-size: 0.75rem; display: block; margin-top: 0.35rem;">
              {{ props.adminData.pendingWorkflowCases ?? 0 }} Awaiting review
            </small>
          </div>

          <div class="stat-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.25rem; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
              <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">System Health</span>
              <span style="width: 30px; height: 30px; border-radius: 8px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center;">
                <Icon name="trending-up" size="16" />
              </span>
            </div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #0284c7; line-height: 1.2;">
              98.6%
            </div>
            <small style="color: #16a34a; font-weight: 600; font-size: 0.75rem; display: block; margin-top: 0.35rem;">
              22/22 Portals Online
            </small>
          </div>
        </div>

        <!-- Two Column Layout: Department Health & Audit Logs -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
          <!-- Department Health & Workload -->
          <div class="panel" style="background: #ffffff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.2rem; flex-wrap: wrap; gap: 0.5rem;">
              <div>
                <span class="eyebrow" style="color: #0284c7; font-weight: 800; font-size: 0.75rem; text-transform: uppercase;">Operations</span>
                <h4 style="margin: 0; color: var(--navy); font-weight: 800; font-size: 1.15rem;">Department Health &amp; Cases</h4>
              </div>
              <Link href="/portals" class="btn btn-secondary btn-sm" style="font-size: 0.78rem;">
                All 22 Portals &rarr;
              </Link>
            </div>

            <div style="margin-bottom: 1rem;">
              <input
                v-model="deptSearch"
                type="text"
                class="input"
                placeholder="Search departments by name or category..."
                style="width: 100%; font-size: 0.85rem; padding: 0.5rem 0.75rem;"
              />
            </div>

            <div style="overflow-x: auto;">
              <table class="table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                <thead>
                  <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">
                    <th style="padding: 0.6rem 0.5rem;">Department</th>
                    <th style="padding: 0.6rem 0.5rem;">Category</th>
                    <th style="padding: 0.6rem 0.5rem; text-align: center;">Open Cases</th>
                    <th style="padding: 0.6rem 0.5rem; text-align: right;">SLA / Portal</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="d in filteredDepartments"
                    :key="d.id"
                    style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;"
                  >
                    <td style="padding: 0.65rem 0.5rem;">
                      <strong style="color: #0f172a; display: block;">{{ d.name }}</strong>
                      <span style="font-size: 0.75rem; color: #64748b;">{{ d.leadPosition || 'Department Lead' }}</span>
                    </td>
                    <td style="padding: 0.65rem 0.5rem;">
                      <span style="font-size: 0.72rem; background: #f1f5f9; color: #475569; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 600;">
                        {{ d.category || 'Academic' }}
                      </span>
                    </td>
                    <td style="padding: 0.65rem 0.5rem; text-align: center;">
                      <span
                        :style="d.openCases ? 'background: #fef3c7; color: #92400e;' : 'background: #f0fdf4; color: #166534;'"
                        style="font-size: 0.75rem; font-weight: 700; padding: 0.15rem 0.5rem; border-radius: 10px;"
                      >
                        {{ d.openCases || 0 }}
                      </span>
                    </td>
                    <td style="padding: 0.65rem 0.5rem; text-align: right;">
                      <Link :href="`/portals/${d.slug}`" class="btn btn-secondary btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.75rem;">
                        Open &rarr;
                      </Link>
                    </td>
                  </tr>
                  <tr v-if="filteredDepartments.length === 0">
                    <td colspan="4" style="text-align: center; padding: 1.5rem; color: #94a3b8;">
                      No departments match your filter.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Real-Time Audit Log Feed -->
          <div class="panel" style="background: #ffffff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.2rem; flex-wrap: wrap; gap: 0.5rem;">
              <div>
                <span class="eyebrow" style="color: #0284c7; font-weight: 800; font-size: 0.75rem; text-transform: uppercase;">Governance</span>
                <h4 style="margin: 0; color: var(--navy); font-weight: 800; font-size: 1.15rem;">Live Security Audit Trail</h4>
              </div>
              <Link href="/workspace/audit" class="btn btn-secondary btn-sm" style="font-size: 0.78rem;">
                Full Audit Trail &rarr;
              </Link>
            </div>

            <div style="display: flex; flex-direction: column; gap: 0.75rem; max-height: 400px; overflow-y: auto; padding-right: 0.25rem;">
              <div
                v-for="a in props.adminData.recentAudits"
                :key="a.id"
                style="padding: 0.75rem 0.85rem; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;"
              >
                <div>
                  <div style="display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.2rem;">
                    <span style="font-size: 0.75rem; font-weight: 700; background: #e0f2fe; color: #0284c7; padding: 0.15rem 0.4rem; border-radius: 4px; font-family: monospace;">
                      {{ a.action }}
                    </span>
                    <span style="font-size: 0.78rem; color: #475569; font-weight: 600;">{{ a.entity }}</span>
                  </div>
                  <span style="font-size: 0.72rem; color: #64748b;">By {{ a.performedBy }}</span>
                </div>
                <span style="font-size: 0.72rem; color: #94a3b8; white-space: nowrap; font-family: monospace;">
                  {{ a.timestamp }}
                </span>
              </div>
              <div v-if="!props.adminData.recentAudits || props.adminData.recentAudits.length === 0" style="text-align: center; padding: 2rem; color: #94a3b8;">
                No audit entries recorded yet.
              </div>
            </div>
          </div>
        </div>

        <!-- Institutional User Directory & RBAC Management -->
        <div class="panel" style="background: #ffffff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); box-shadow: var(--shadow); margin-bottom: 2rem;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
            <div>
              <span class="eyebrow" style="color: #0284c7; font-weight: 800; font-size: 0.75rem; text-transform: uppercase;">Access Controls</span>
              <h3 style="margin: 0; color: var(--navy); font-weight: 800; font-size: 1.25rem;">
                Institutional Staff &amp; User Directory
              </h3>
              <p style="margin: 0.2rem 0 0 0; color: #64748b; font-size: 0.82rem;">
                Manage user access rights, primary roles, MFA enforcement, and authentication status.
              </p>
            </div>
            <Link href="/super-admin" class="btn btn-primary btn-sm">
              <Icon name="user-check" style="margin-right: 4px;" /> Manage Staff Assignments
            </Link>
          </div>

          <!-- Filters Bar -->
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
            <!-- Role Filter Pills -->
            <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
              <button
                type="button"
                style="padding: 0.35rem 0.75rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.78rem; font-weight: 700; cursor: pointer; transition: all 0.15s;"
                :style="selectedRoleFilter === 'all' ? 'background: #0284c7; color: #fff; border-color: #0284c7;' : 'background: #f8fafc; color: #475569;'"
                @click="selectedRoleFilter = 'all'"
              >
                All ({{ props.adminData.users.length }})
              </button>
              <button
                type="button"
                style="padding: 0.35rem 0.75rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.78rem; font-weight: 700; cursor: pointer; transition: all 0.15s;"
                :style="selectedRoleFilter === 'super_admin' ? 'background: #0284c7; color: #fff; border-color: #0284c7;' : 'background: #f8fafc; color: #475569;'"
                @click="selectedRoleFilter = 'super_admin'"
              >
                Super Admin
              </button>
              <button
                type="button"
                style="padding: 0.35rem 0.75rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.78rem; font-weight: 700; cursor: pointer; transition: all 0.15s;"
                :style="selectedRoleFilter === 'academy_director' ? 'background: #0284c7; color: #fff; border-color: #0284c7;' : 'background: #f8fafc; color: #475569;'"
                @click="selectedRoleFilter = 'academy_director'"
              >
                Directors
              </button>
              <button
                type="button"
                style="padding: 0.35rem 0.75rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.78rem; font-weight: 700; cursor: pointer; transition: all 0.15s;"
                :style="selectedRoleFilter === 'instructor' ? 'background: #0284c7; color: #fff; border-color: #0284c7;' : 'background: #f8fafc; color: #475569;'"
                @click="selectedRoleFilter = 'instructor'"
              >
                Instructors
              </button>
              <button
                type="button"
                style="padding: 0.35rem 0.75rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.78rem; font-weight: 700; cursor: pointer; transition: all 0.15s;"
                :style="selectedRoleFilter === 'admissions_leadership' ? 'background: #0284c7; color: #fff; border-color: #0284c7;' : 'background: #f8fafc; color: #475569;'"
                @click="selectedRoleFilter = 'admissions_leadership'"
              >
                Admissions
              </button>
              <button
                type="button"
                style="padding: 0.35rem 0.75rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.78rem; font-weight: 700; cursor: pointer; transition: all 0.15s;"
                :style="selectedRoleFilter === 'finance' ? 'background: #0284c7; color: #fff; border-color: #0284c7;' : 'background: #f8fafc; color: #475569;'"
                @click="selectedRoleFilter = 'finance'"
              >
                Finance
              </button>
              <button
                type="button"
                style="padding: 0.35rem 0.75rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.78rem; font-weight: 700; cursor: pointer; transition: all 0.15s;"
                :style="selectedRoleFilter === 'student' ? 'background: #0284c7; color: #fff; border-color: #0284c7;' : 'background: #f8fafc; color: #475569;'"
                @click="selectedRoleFilter = 'student'"
              >
                Students
              </button>
            </div>

            <!-- Search Field -->
            <div style="min-width: 250px;">
              <input
                v-model="userSearch"
                type="text"
                class="input"
                placeholder="Search by name, email, or role..."
                style="width: 100%; font-size: 0.85rem; padding: 0.45rem 0.75rem;"
              />
            </div>
          </div>

          <!-- User Directory Table -->
          <div style="overflow-x: auto;">
            <table class="table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
              <thead>
                <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">
                  <th style="padding: 0.75rem 0.6rem;">User Profile</th>
                  <th style="padding: 0.75rem 0.6rem;">Primary Role</th>
                  <th style="padding: 0.75rem 0.6rem;">MFA Status</th>
                  <th style="padding: 0.75rem 0.6rem;">Status</th>
                  <th style="padding: 0.75rem 0.6rem;">Last Login</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="u in paginatedUsers"
                  :key="u.id"
                  style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;"
                >
                  <td style="padding: 0.75rem 0.6rem;">
                    <strong style="color: #0f172a; display: block;">{{ u.name }}</strong>
                    <span style="font-size: 0.78rem; color: #64748b; font-family: monospace;">{{ u.email }}</span>
                  </td>
                  <td style="padding: 0.75rem 0.6rem;">
                    <span style="font-size: 0.75rem; background: #e0f2fe; color: #0284c7; font-weight: 700; padding: 0.2rem 0.5rem; border-radius: 6px;">
                      {{ roleLabel(u.primaryRole) }}
                    </span>
                  </td>
                  <td style="padding: 0.75rem 0.6rem;">
                    <span
                      :style="u.mfaEnabled ? 'background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;' : 'background: #fffbeb; color: #b45309; border: 1px solid #fde68a;'"
                      style="font-size: 0.72rem; font-weight: 700; padding: 0.2rem 0.5rem; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;"
                    >
                      <Icon :name="u.mfaEnabled ? 'shield' : 'shield-off'" size="12" />
                      {{ u.mfaEnabled ? 'MFA Enforced' : 'MFA Disabled' }}
                    </span>
                  </td>
                  <td style="padding: 0.75rem 0.6rem;">
                    <Badge :type="u.status === 'active' ? 'approved' : 'denied'">
                      {{ u.status }}
                    </Badge>
                  </td>
                  <td style="padding: 0.75rem 0.6rem; color: #64748b; font-size: 0.8rem;">
                    {{ u.lastLogin }}
                  </td>
                </tr>
                <tr v-if="filteredUsers.length === 0">
                  <td colspan="5" style="text-align: center; padding: 2.5rem; color: #94a3b8;">
                    No users found matching your search criteria.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination Bar -->
          <div
            v-if="filteredUsers.length > 0"
            style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.25rem; flex-wrap: wrap; gap: 1rem; border-top: 1px solid #e2e8f0; padding-top: 1rem;"
          >
            <div style="font-size: 0.82rem; color: #64748b; display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap;">
              <span>
                Showing <strong>{{ paginationFrom }}</strong> to <strong>{{ paginationTo }}</strong> of <strong>{{ filteredUsers.length }}</strong> users
              </span>
              <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.82rem; color: #64748b;">
                <span>Per page:</span>
                <select
                  v-model.number="pageSize"
                  class="select"
                  style="padding: 0.25rem 0.6rem; font-size: 0.8rem; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff;"
                >
                  <option :value="10">10</option>
                  <option :value="25">25</option>
                  <option :value="50">50</option>
                  <option :value="100">100</option>
                </select>
              </label>
            </div>

            <nav v-if="totalPages > 1" style="display: flex; align-items: center; gap: 0.3rem;" aria-label="Users table pagination">
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                :disabled="currentPage <= 1"
                style="padding: 0.35rem 0.7rem; font-size: 0.78rem;"
                @click="setPage(currentPage - 1)"
              >
                &lsaquo; Prev
              </button>

              <template v-for="(p, idx) in displayedPages" :key="idx">
                <span
                  v-if="p === '...'"
                  style="padding: 0.35rem 0.5rem; color: #94a3b8; font-size: 0.85rem;"
                >
                  &hellip;
                </span>
                <button
                  v-else
                  type="button"
                  style="min-width: 32px; height: 32px; padding: 0 0.5rem; border-radius: 6px; font-size: 0.78rem; font-weight: 700; cursor: pointer; border: 1px solid transparent; transition: all 0.15s;"
                  :style="currentPage === p ? 'background: #0284c7; color: #fff; border-color: #0284c7;' : 'background: #f8fafc; color: #475569; border-color: #e2e8f0;'"
                  @click="setPage(p as number)"
                >
                  {{ p }}
                </button>
              </template>

              <button
                type="button"
                class="btn btn-secondary btn-sm"
                :disabled="currentPage >= totalPages"
                style="padding: 0.35rem 0.7rem; font-size: 0.78rem;"
                @click="setPage(currentPage + 1)"
              >
                Next &rsaquo;
              </button>
            </nav>
          </div>
        </div>
      </section>
    </div>
  </PortalLayout>
</template>

<style scoped>
.dual-kpi-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
}

@media (max-width: 640px) {
  .dual-kpi-grid {
    grid-template-columns: 1fr;
  }
}

.table {
  -webkit-overflow-scrolling: touch;
}

@media (max-width: 768px) {
  .dashboard-banner {
    padding: 1.5rem 1.25rem !important;
  }

  .stat-card {
    padding: 1rem !important;
  }
}
</style>

