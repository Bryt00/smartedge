<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import Modal from '@/Components/Modal.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import NotificationsFeed from '@/Components/NotificationsFeed.vue';

interface StudentProfileData {
  id?: number;
  student_number?: string;
  studentNumber?: string;
  full_name?: string;
  first_name?: string;
  last_name?: string;
  email?: string;
  phone?: string;
  program_name?: string;
  programName?: string;
  cohort?: string;
  photo_url?: string;
  photoUrl?: string;
  status?: string;
}

interface EnrollmentItem {
  id: number;
  code?: string;
  course_code?: string;
  sectionCode?: string;
  section_code?: string;
  title?: string;
  course_title?: string;
  progress?: number;
  progress_percent?: number;
  status?: string;
  enrolledAt?: string;
  instructor_name?: string;
  lmsUrl?: string;
  certificateUrl?: string;
}

interface TimetableSlotItem {
  day_of_week: string;
  timeRange: string;
  sessionType: string;
  sectionCode: string;
  courseTitle: string;
  roomCode: string;
  roomName: string;
  instructorName: string;
  deliveryMode: string;
  notes?: string;
}

interface AttendanceLogItem {
  sessionDate: string;
  courseCode: string;
  courseTitle: string;
  sectionCode: string;
  status: string;
  remarks?: string;
}

interface LmsActivityItem {
  type: string;
  courseCode: string;
  title: string;
  dueAt: string;
  cutoffPolicy: string;
  statusLabel: string;
  badgeClass: string;
  scoreText: string;
}

interface InvoiceTransactionItem {
  id?: number;
  reference: string;
  amount: number;
  currency: string;
  channel: string;
  status: string;
  paidAt?: string;
  receiptUrl?: string;
}

interface InvoiceItem {
  id: number;
  invoiceNumber?: string;
  invoice_number?: string;
  currency?: string;
  totalAmount?: number;
  total_amount?: number;
  amountPaid?: number;
  amount_paid?: number;
  balance: number;
  dueDate?: string;
  due_date?: string;
  status: string;
  transactions?: InvoiceTransactionItem[];
}

interface TicketItem {
  id?: number;
  caseId: string;
  ticket_number?: string;
  title?: string;
  subject?: string;
  department: string;
  priority?: string;
  status: string;
  stage?: string;
  date?: string;
  created_at?: string;
}

const props = defineProps<{
  studentProfile?: StudentProfileData | null;
  admissionLetterAvailable?: boolean;
  admissionLetterUrl?: string;
  enrollments?: EnrollmentItem[];
  weeklyTimetable?: TimetableSlotItem[];
  attendanceRate?: number;
  attendanceLog?: AttendanceLogItem[];
  avgProgress?: number;
  studentRiskAlerts?: string[];
  lmsActivities?: LmsActivityItem[];
  financeSummary?: InvoiceItem[];
  studentTransactions?: any[];
  transcriptSummary?: {
    academic_standing?: string;
    total_credits_earned?: number;
  };
  supportTickets?: TicketItem[];
  tickets?: TicketItem[];
  portalNotifications?: any[];
  unreadNotificationsCount?: number;
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const studentName = computed(() => {
  return props.studentProfile?.full_name
    || `${props.studentProfile?.first_name || ''} ${props.studentProfile?.last_name || ''}`.trim()
    || 'Student';
});

const studentNumber = computed(() => {
  return props.studentProfile?.student_number || props.studentProfile?.studentNumber || 'SEA-STU-2026';
});

const programName = computed(() => {
  return props.studentProfile?.program_name || props.studentProfile?.programName || 'Practical Technical Track';
});

const cohortLabel = computed(() => {
  return props.studentProfile?.cohort || '2026 Cohort 1';
});

const activeEnrollments = computed(() => props.enrollments || []);
const timetableSlots = computed(() => props.weeklyTimetable || []);
const allActivities = computed(() => props.lmsActivities || []);
const allTickets = computed(() => props.supportTickets || props.tickets || []);
const primaryInvoice = computed(() => props.financeSummary?.[0] || null);

const invoiceNumber = computed(() => {
  return primaryInvoice.value?.invoiceNumber || primaryInvoice.value?.invoice_number || '';
});

const totalAmount = computed(() => {
  return primaryInvoice.value?.totalAmount ?? primaryInvoice.value?.total_amount ?? 0;
});

const amountPaid = computed(() => {
  return primaryInvoice.value?.amountPaid ?? primaryInvoice.value?.amount_paid ?? 0;
});

const balanceDue = computed(() => {
  return primaryInvoice.value?.balance ?? 0;
});

const paymentProgressPercent = computed(() => {
  if (totalAmount.value <= 0) return 100;
  return Math.min(100, Math.round((amountPaid.value / totalAmount.value) * 100));
});

const pendingActivities = computed(() => {
  return allActivities.value.filter(a => ['pending', 'past due'].includes(a.statusLabel.toLowerCase()));
});

const stats = computed(() => [
  {
    icon: 'award',
    value: (props.avgProgress ?? 0) >= 100 ? 'Certified' : `${props.avgProgress ?? 0}% Complete`,
    label: 'Course Certification',
    subtext: (props.avgProgress ?? 0) >= 100 ? 'Certificate Conferred' : 'Practical Lab Track In Progress',
    type: (props.avgProgress ?? 0) >= 100 ? ('approved' as const) : ('new' as const),
  },
  {
    icon: 'book',
    value: activeEnrollments.value.length,
    label: 'Enrolled Short Course',
    subtext: activeEnrollments.value[0]?.code || 'Technical Track',
    type: 'new' as const,
  },
  {
    icon: 'calendar',
    value: `${props.attendanceRate ?? 100}%`,
    label: 'Workstation Attendance',
    subtext: (props.attendanceRate ?? 100) >= 80 ? '80%+ Required for Cert' : 'Below 80% Threshold',
    type: (props.attendanceRate ?? 100) >= 80 ? ('approved' as const) : ('denied' as const),
  },
  {
    icon: 'credit-card',
    value: balanceDue.value <= 0 ? 'Cleared' : `$${balanceDue.value.toFixed(2)} Due`,
    label: 'Tuition Clearance',
    subtext: balanceDue.value <= 0 ? 'Eligible for Cert Conferred' : `${paymentProgressPercent.value}% Settled`,
    type: balanceDue.value <= 0 ? ('approved' as const) : ('pending' as const),
  },
]);

// MoMo Modal
const showMomoModal = ref(false);
const momoForm = useForm({
  invoiceNumber: invoiceNumber.value,
  phone: props.studentProfile?.phone || '',
  amount: balanceDue.value > 0 ? String(balanceDue.value) : '50.00',
});

function openMomoModal() {
  momoForm.invoiceNumber = invoiceNumber.value;
  momoForm.phone = props.studentProfile?.phone || '';
  momoForm.amount = balanceDue.value > 0 ? String(balanceDue.value) : '50.00';
  showMomoModal.value = true;
}

function submitMomoPayment() {
  momoForm.post('/student/pay-momo', {
    preserveScroll: true,
    onSuccess: () => {
      showMomoModal.value = false;
    },
  });
}
</script>

<template>
  <PortalLayout
    page-header-title="Student Portal"
    page-header-subtitle="Paynesville Main Campus · Practical Laboratory & Academic Record"
    active-sidebar="student"
  >
    <Head :title="`${studentName} | Student Portal | SmartEdge Tech Academy`" />

    <!-- Early Warning Risk Monitor -->
    <div
      v-if="props.studentRiskAlerts && props.studentRiskAlerts.length > 0"
      class="panel"
      style="background: #fffbeb; border: 1px solid #fcd34d; border-radius: 14px; padding: 1rem 1.25rem; margin-bottom: 1.5rem;"
    >
      <div style="display: flex; align-items: flex-start; gap: 10px;">
        <Icon name="alert-triangle" size="20" style="color: #d97706; flex-shrink: 0; margin-top: 2px;" />
        <div>
          <strong style="color: #92400e; font-size: 0.95rem; display: block; margin-bottom: 4px;">
            Academic Standing &amp; Practical Attendance Warning
          </strong>
          <ul style="margin: 0; padding-left: 1.2rem; color: #b45309; font-size: 0.88rem; line-height: 1.5;">
            <li v-for="(alert, idx) in props.studentRiskAlerts" :key="idx">
              {{ alert }}
            </li>
          </ul>
        </div>
      </div>
    </div>

    <!-- Institutional Student Hero Banner -->
    <div
      class="dashboard-banner"
      style="background: linear-gradient(135deg, rgba(4, 19, 39, 0.94), rgba(9, 35, 69, 0.84)), url('/assets/images/campus-life-student-services-2026.webp'); background-size: cover; background-position: center; border-radius: 20px; padding: 2.25rem 2rem; margin-bottom: 1.75rem; color: #fff; position: relative; overflow: hidden;"
    >
      <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1.5rem; position: relative; z-index: 2;">
        <div>
          <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 0.6rem;">
            <span style="background: rgba(255,255,255,0.14); color: #93c5fd; font-size: 0.8rem; font-weight: 750; padding: 0.25rem 0.65rem; border-radius: 12px; font-family: monospace;">
              {{ studentNumber }}
            </span>
            <span style="background: rgba(242, 145, 43, 0.2); color: #f97316; font-size: 0.75rem; font-weight: 750; padding: 0.25rem 0.65rem; border-radius: 12px; border: 1px solid rgba(242, 145, 43, 0.35);">
              {{ cohortLabel }}
            </span>
          </div>

          <h1 style="color: #fff; font-size: 2rem; font-weight: 800; margin: 0 0 0.5rem; letter-spacing: -0.02em;">
            Welcome back, {{ studentName }}
          </h1>

          <p style="color: #cbd5e1; font-size: 0.95rem; max-width: 720px; margin: 0; line-height: 1.55;">
            Track your hands-on progress in <strong>{{ programName }}</strong>. Attend scheduled Paynesville Campus workstation labs, submit practical capstones, and maintain 80%+ attendance for your verified certificate.
          </p>
        </div>

        <!-- Quick Primary Action Triggers -->
        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
          <Link
            v-if="activeEnrollments[0]"
            class="btn btn-primary"
            :href="`/student/courses/${activeEnrollments[0].code || activeEnrollments[0].course_code}`"
            style="font-size: 0.9rem; padding: 0.65rem 1.25rem;"
          >
            <Icon name="book-open" style="margin-right: 6px;" /> Launch Classroom
          </Link>
          <a
            v-if="props.admissionLetterAvailable !== false"
            :href="props.admissionLetterUrl || '/student/admission-letter/download'"
            class="btn btn-secondary"
            style="font-size: 0.9rem; padding: 0.65rem 1.15rem; text-decoration: none;"
          >
            <Icon name="download" style="margin-right: 6px;" /> Admission Letter
          </a>
          <Link
            href="/student/transcript"
            class="btn btn-secondary"
            style="font-size: 0.9rem; padding: 0.65rem 1.15rem;"
          >
            <Icon name="award" style="margin-right: 6px;" /> View Certificate
          </Link>
          <button
            class="btn btn-secondary"
            type="button"
            style="font-size: 0.9rem; padding: 0.65rem 1.15rem;"
            @click="openMomoModal"
          >
            <Icon name="credit-card" style="margin-right: 6px;" /> Pay via MoMo
          </button>
        </div>
      </div>
    </div>

    <!-- Stat Grid (4 High-Level Key Performance Indicators) -->
    <StatGrid :stats="stats" />

    <!-- Notifications Feed Component -->
    <NotificationsFeed
      :notifications="props.portalNotifications"
      :unread-count="props.unreadNotificationsCount"
    />

    <!-- Operational Hub Cards: Direct Portals to Dedicated Pages -->
    <div style="margin-top: 1.75rem;">
      <div style="margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: flex-end;">
        <div>
          <span class="eyebrow" style="color: var(--blue); font-size: 0.75rem; text-transform: uppercase; font-weight: 800; letter-spacing: 0.05em;">
            Workstation Portals &amp; Academics
          </span>
          <h2 style="color: var(--navy); font-size: 1.4rem; font-weight: 800; margin: 0.2rem 0 0;">
            My Practical Studies Hub
          </h2>
        </div>
        <span style="font-size: 0.85rem; color: #64748b;">
          Click any card to open the dedicated page
        </span>
      </div>

      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.25rem;">
        <!-- Card 1: Active Short Course -->
        <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow); display: flex; flex-direction: column; justify-content: space-between;">
          <div>
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
              <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center;">
                  <Icon name="book-open" size="18" />
                </div>
                <strong style="color: var(--navy); font-size: 1.05rem;">Active Short Course</strong>
              </div>
              <span style="font-family: monospace; font-size: 0.78rem; font-weight: 800; color: #0284c7; background: #e0f2fe; padding: 2px 7px; border-radius: 5px;">
                {{ activeEnrollments[0]?.code || 'CRS' }}
              </span>
            </div>

            <h4 style="margin: 0.25rem 0 0.4rem; color: var(--navy); font-size: 1.05rem; font-weight: 800;">
              {{ activeEnrollments[0]?.title || 'Practical Technical Track' }}
            </h4>
            <p style="color: #64748b; font-size: 0.84rem; margin: 0 0 1rem; line-height: 1.5;">
              Lead Instructor: <strong>{{ activeEnrollments[0]?.instructor_name || 'Faculty Mentor' }}</strong>. Access course syllabus, lab guides, and video lessons.
            </p>

            <div style="margin-bottom: 1rem;">
              <div style="display: flex; justify-content: space-between; font-size: 0.78rem; font-weight: 700; color: #64748b; margin-bottom: 0.35rem;">
                <span>Practical Module Progress</span>
                <span style="color: #0284c7;">{{ activeEnrollments[0]?.progress ?? 0 }}%</span>
              </div>
              <div style="height: 7px; background: #e2e8f0; border-radius: 6px; overflow: hidden;">
                <div
                  style="height: 100%; background: linear-gradient(90deg, #0284c7 0%, #10b981 100%); border-radius: 6px;"
                  :style="`width: ${activeEnrollments[0]?.progress ?? 0}%;`"
                />
              </div>
            </div>
          </div>

          <div style="display: flex; gap: 0.5rem; border-top: 1px solid #f1f5f9; padding-top: 1rem;">
            <Link href="/student/courses" class="btn btn-secondary btn-sm" style="flex: 1; justify-content: center; font-size: 0.82rem;">
              View Course Details
            </Link>
            <Link
              v-if="activeEnrollments[0]"
              :href="`/student/courses/${activeEnrollments[0].code || activeEnrollments[0].course_code}`"
              class="btn btn-primary btn-sm"
              style="flex: 1; justify-content: center; font-size: 0.82rem;"
            >
              Open LMS &rarr;
            </Link>
          </div>
        </div>

        <!-- Card 2: Weekly Lab Timetable -->
        <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow); display: flex; flex-direction: column; justify-content: space-between;">
          <div>
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
              <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #dcfce7; color: #166534; display: flex; align-items: center; justify-content: center;">
                  <Icon name="calendar" size="18" />
                </div>
                <strong style="color: var(--navy); font-size: 1.05rem;">Weekly Lab Timetable</strong>
              </div>
              <span style="font-size: 0.75rem; font-weight: 750; color: #166534; background: #dcfce7; padding: 2px 7px; border-radius: 5px;">
                {{ timetableSlots.length }} Shifts
              </span>
            </div>

            <div v-if="timetableSlots[0]" style="background: #f8fafc; border-radius: 10px; padding: 0.85rem; border: 1px solid #e2e8f0; margin-bottom: 1rem;">
              <small style="color: #64748b; font-size: 0.75rem; text-transform: uppercase; font-weight: 750;">Upcoming Scheduled Lab</small>
              <div style="font-weight: 800; color: var(--navy); margin-top: 2px;">
                {{ timetableSlots[0].day_of_week }} · {{ timetableSlots[0].timeRange }}
              </div>
              <div style="font-size: 0.82rem; color: #0284c7; font-weight: 650; margin-top: 2px;">
                {{ timetableSlots[0].roomName }} ({{ timetableSlots[0].roomCode }})
              </div>
            </div>
            <p v-else style="color: #64748b; font-size: 0.84rem; margin: 0 0 1rem; line-height: 1.5;">
              Assigned physical workstation shifts at Paynesville Campus physical laboratories with uninterrupted solar power.
            </p>
          </div>

          <div style="border-top: 1px solid #f1f5f9; padding-top: 1rem;">
            <Link href="/student/timetable" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: center; font-size: 0.82rem;">
              <Icon name="calendar" style="margin-right: 4px;" /> View Full Lab Schedule &rarr;
            </Link>
          </div>
        </div>

        <!-- Card 3: Workstation Attendance -->
        <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow); display: flex; flex-direction: column; justify-content: space-between;">
          <div>
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
              <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #fef3c7; color: #92400e; display: flex; align-items: center; justify-content: center;">
                  <Icon name="check-circle" size="18" />
                </div>
                <strong style="color: var(--navy); font-size: 1.05rem;">Workstation Attendance</strong>
              </div>
              <span
                style="font-size: 0.8rem; font-weight: 800; padding: 2px 8px; border-radius: 6px;"
                :style="(props.attendanceRate ?? 100) >= 80 ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;'"
              >
                {{ props.attendanceRate ?? 100 }}%
              </span>
            </div>

            <p style="color: #64748b; font-size: 0.84rem; margin: 0 0 0.85rem; line-height: 1.5;">
              80% minimum physical lab attendance is required to graduate and earn your official completion certificate.
            </p>

            <div style="height: 7px; background: #e2e8f0; border-radius: 6px; overflow: hidden; margin-bottom: 1rem;">
              <div
                style="height: 100%; border-radius: 6px;"
                :style="`width: ${props.attendanceRate ?? 100}%; background: ${(props.attendanceRate ?? 100) >= 80 ? '#10b981' : '#f59e0b'};`"
              />
            </div>
          </div>

          <div style="border-top: 1px solid #f1f5f9; padding-top: 1rem;">
            <Link href="/student/attendance" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: center; font-size: 0.82rem;">
              <Icon name="check-circle" style="margin-right: 4px;" /> View Attendance Ledger &rarr;
            </Link>
          </div>
        </div>

        <!-- Card 4: Quizzes & Capstones -->
        <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow); display: flex; flex-direction: column; justify-content: space-between;">
          <div>
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
              <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #ede9fe; color: #6d28d9; display: flex; align-items: center; justify-content: center;">
                  <Icon name="file-text" size="18" />
                </div>
                <strong style="color: var(--navy); font-size: 1.05rem;">Quizzes &amp; Capstones</strong>
              </div>
              <span style="font-size: 0.75rem; font-weight: 750; color: #6d28d9; background: #ede9fe; padding: 2px 7px; border-radius: 5px;">
                {{ allActivities.length }} Tasks
              </span>
            </div>

            <p style="color: #64748b; font-size: 0.84rem; margin: 0 0 0.85rem; line-height: 1.5;">
              Submit your practical milestone code dropboxes, quizzes, and project checkpoints.
            </p>

            <div v-if="pendingActivities.length > 0" style="font-size: 0.82rem; color: #d97706; font-weight: 750; margin-bottom: 1rem;">
              {{ pendingActivities.length }} pending milestone{{ pendingActivities.length === 1 ? '' : 's' }} awaiting completion
            </div>
            <div v-else style="font-size: 0.82rem; color: #166534; font-weight: 750; margin-bottom: 1rem;">
              All current curriculum activities completed
            </div>
          </div>

          <div style="border-top: 1px solid #f1f5f9; padding-top: 1rem;">
            <Link href="/student/activities" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: center; font-size: 0.82rem;">
              <Icon name="file-text" style="margin-right: 4px;" /> All Quizzes &amp; Dropboxes &rarr;
            </Link>
          </div>
        </div>

        <!-- Card 5: Official Course Certificate -->
        <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow); display: flex; flex-direction: column; justify-content: space-between;">
          <div>
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
              <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #fef3c7; color: #b45309; display: flex; align-items: center; justify-content: center;">
                  <Icon name="award" size="18" />
                </div>
                <strong style="color: var(--navy); font-size: 1.05rem;">Course Certificate</strong>
              </div>
              <Badge :type="(props.avgProgress ?? 0) >= 100 ? 'approved' : 'new'">
                {{ (props.avgProgress ?? 0) >= 100 ? 'Conferred' : 'In Progress' }}
              </Badge>
            </div>

            <p style="color: #64748b; font-size: 0.84rem; margin: 0 0 1rem; line-height: 1.5;">
              Issued upon completion of practical competencies and tuition clearance. Features digital anti-tamper QR code verification.
            </p>
          </div>

          <div style="border-top: 1px solid #f1f5f9; padding-top: 1rem;">
            <Link href="/student/transcript" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: center; font-size: 0.82rem;">
              <Icon name="award" style="margin-right: 4px;" /> Official Certificate &rarr;
            </Link>
          </div>
        </div>

        <!-- Card 6: Tuition & Bursary Clearance -->
        <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow); display: flex; flex-direction: column; justify-content: space-between;">
          <div>
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
              <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #e0f2fe; color: #0369a1; display: flex; align-items: center; justify-content: center;">
                  <Icon name="credit-card" size="18" />
                </div>
                <strong style="color: var(--navy); font-size: 1.05rem;">Tuition &amp; Bursary</strong>
              </div>
              <Badge :type="balanceDue <= 0 ? 'approved' : 'pending'">
                {{ balanceDue <= 0 ? 'Cleared' : `$${balanceDue.toFixed(2)} Due` }}
              </Badge>
            </div>

            <p style="color: #64748b; font-size: 0.84rem; margin: 0 0 0.85rem; line-height: 1.5;">
              Mobile Money (MoMo) payments, tuition receipts ledger, and digital bursary slips.
            </p>

            <div style="font-size: 0.82rem; color: #166534; font-weight: 750; margin-bottom: 1rem;">
              Settled: ${{ amountPaid.toFixed(2) }} of ${{ totalAmount.toFixed(2) }} ({{ paymentProgressPercent }}%)
            </div>
          </div>

          <div style="display: flex; gap: 0.5rem; border-top: 1px solid #f1f5f9; padding-top: 1rem;">
            <Link href="/student/tuition" class="btn btn-secondary btn-sm" style="flex: 1; justify-content: center; font-size: 0.82rem;">
              Bursary Ledger
            </Link>
            <button type="button" class="btn btn-primary btn-sm" style="flex: 1; justify-content: center; font-size: 0.82rem;" @click="openMomoModal">
              Pay via MoMo &rarr;
            </button>
          </div>
        </div>

        <!-- Card 7: Student Advising & Helpdesk -->
        <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow); display: flex; flex-direction: column; justify-content: space-between;">
          <div>
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
              <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #f1f5f9; color: #475569; display: flex; align-items: center; justify-content: center;">
                  <Icon name="message-square" size="18" />
                </div>
                <strong style="color: var(--navy); font-size: 1.05rem;">Advising &amp; Helpdesk</strong>
              </div>
              <span style="font-size: 0.75rem; font-weight: 750; color: #475569; background: #f1f5f9; padding: 2px 7px; border-radius: 5px;">
                {{ allTickets.length }} Inquiries
              </span>
            </div>

            <p style="color: #64748b; font-size: 0.84rem; margin: 0 0 1rem; line-height: 1.5;">
              Two-way support dialogue with Student Affairs, Academic Advising, Finance Desk, and IT Workstation Support.
            </p>
          </div>

          <div style="border-top: 1px solid #f1f5f9; padding-top: 1rem;">
            <Link href="/student/support" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: center; font-size: 0.82rem;">
              <Icon name="message-square" style="margin-right: 4px;" /> Helpdesk &amp; Advising &rarr;
            </Link>
          </div>
        </div>

        <!-- Card 8: Digital Student ID Card Preview -->
        <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow); display: flex; flex-direction: column; justify-content: space-between;">
          <div>
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
              <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center;">
                  <Icon name="shield" size="18" />
                </div>
                <strong style="color: var(--navy); font-size: 1.05rem;">Digital Student Identity</strong>
              </div>
              <Badge type="approved">Verified</Badge>
            </div>

            <div style="background: linear-gradient(135deg, #071f3e 0%, #0c3970 100%); color: #fff; border-radius: 12px; padding: 14px; margin-bottom: 1rem;">
              <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <span style="font-size: 0.72rem; letter-spacing: 0.5px; font-weight: 700;">SMARTEDGE TECH ACADEMY</span>
                <span style="font-size: 0.7rem; color: #93c5fd; font-family: monospace;">{{ studentNumber }}</span>
              </div>
              <div style="font-weight: 800; font-size: 0.95rem;">{{ studentName }}</div>
              <div style="font-size: 0.75rem; color: #cbd5e1; margin-top: 2px;">{{ programName }}</div>
            </div>
          </div>

          <div style="border-top: 1px solid #f1f5f9; padding-top: 1rem;">
            <Link :href="`/verify-credential/${studentNumber}`" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: center; font-size: 0.82rem;">
              <Icon name="shield" style="margin-right: 4px;" /> Public Credential Verification &rarr;
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- MoMo Payment Modal -->
    <Modal :show="showMomoModal" title="Mobile Money (MoMo) Tuition Payment" @close="showMomoModal = false">
      <form @submit.prevent="submitMomoPayment">
        <p style="color: var(--muted); font-size: 0.88rem; margin-bottom: 1.25rem; line-height: 1.5;">
          Initiate an instant push payment via <strong>Lonestar Cell MTN MoMo</strong> or <strong>Orange Money</strong> for Paynesville Campus tuition settlement.
        </p>

        <div class="form-grid">
          <label class="full">
            Invoice Number *
            <input v-model="momoForm.invoiceNumber" class="input" placeholder="e.g. INV-2026-00001" required>
          </label>

          <label class="full">
            Mobile Money Number (e.g. 088... or +231...) *
            <input v-model="momoForm.phone" class="input" placeholder="e.g. +231880000000" required>
          </label>

          <label class="full">
            Payment Amount ($USD) *
            <input v-model="momoForm.amount" type="number" step="0.01" class="input" required>
          </label>
        </div>

        <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showMomoModal = false">Cancel</button>
          <button type="submit" class="btn btn-primary" :disabled="momoForm.processing">
            <Icon name="phone" style="margin-right: 4px;" /> Prompt Phone for PIN Approval
          </button>
        </div>
      </form>
    </Modal>
  </PortalLayout>
</template>