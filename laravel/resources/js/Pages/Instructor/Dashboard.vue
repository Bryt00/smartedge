<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import AnnouncementBanner from '@/Components/AnnouncementBanner.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import Modal from '@/Components/Modal.vue';

interface CourseItem {
  id: number;
  code: string;
  title: string;
  status: string;
  enrollmentsCount?: number;
}

interface SectionItem {
  id: number;
  section_code: string;
  enrollments_count: number;
  course?: {
    id: number;
    code: string;
    title: string;
  };
  academicTerm?: {
    name: string;
  };
  instructor?: {
    user?: {
      full_name: string;
    };
  };
}

interface AttendanceRosterItem {
  enrollment_id: number;
  student_id: number;
  student_number: string;
  full_name: string;
  cohort: string;
  status: 'present' | 'late' | 'absent';
  remarks?: string;
  is_recorded: boolean;
  attendance_rate: number;
  progress_percent: number;
}

interface AssessmentItem {
  id: number;
  course_id: number;
  title: string;
  maximum_score: number | string;
  due_at?: string | null;
}

interface GradebookScoreMap {
  [assessmentId: number]: {
    score: number | null;
    feedback: string;
  };
}

interface GradebookRow {
  student_id: number;
  student_number: string;
  full_name: string;
  scores: GradebookScoreMap;
  earned_total: number;
  max_total: number;
  percentage: number | null;
  letter_grade: string;
  gpa_points: number;
  remark: string;
}

interface AtRiskLearner {
  student_id: number;
  student_number: string;
  full_name: string;
  cohort: string;
  attendance_rate: number;
  progress_percent: number;
  percentage: number | null;
  letter_grade: string;
  reasons: string[];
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

const props = defineProps<{
  courses?: CourseItem[];
  sections?: SectionItem[];
  activeSection?: SectionItem | null;
  sessionDate?: string;
  attendanceRoster?: AttendanceRosterItem[];
  gradebookAssessments?: AssessmentItem[];
  gradebookRows?: GradebookRow[];
  atRiskLearners?: AtRiskLearner[];
  weeklyTimetable?: TimetableSlotItem[];
  activeLearnersCount?: number;
  attendanceRate?: number;
  assessmentsCount?: number;
  activeTermName?: string;
  flash?: {
    success?: string | null;
    error?: string | null;
    instructor_success?: string | null;
  };
}>();

const stats = [
  {
    icon: 'book',
    value: props.courses?.length || 3,
    label: 'Assigned Courses',
    subtext: props.activeTermName || 'Active Semester',
    type: 'approved' as const,
  },
  {
    icon: 'users',
    value: props.activeLearnersCount || 86,
    label: 'Active Learners',
    subtext: `${props.attendanceRate || 91}% attendance compliance`,
    type: 'approved' as const,
  },
  {
    icon: 'file-text',
    value: props.assessmentsCount || 12,
    label: 'Official Assessments',
    subtext: 'Gradebook & Practical Labs',
    type: 'new' as const,
  },
  {
    icon: 'alert-triangle',
    value: props.atRiskLearners?.length || 0,
    label: 'At-Risk Early Alerts',
    subtext: (props.atRiskLearners?.length || 0) > 0 ? 'Intervention needed' : 'All in good standing',
    type: (props.atRiskLearners?.length || 0) > 0 ? ('denied' as const) : ('approved' as const),
  },
];

function selectSection(e: Event) {
  const sectionId = (e.target as HTMLSelectElement).value;
  router.get('/instructor', { section_id: sectionId }, { preserveState: false });
}

function markAttendance(studentId: number, status: 'present' | 'late' | 'absent') {
  if (!props.activeSection) return;
  router.post(
    '/instructor/attendance/mark',
    {
      section_id: props.activeSection.id,
      student_id: studentId,
      status,
    },
    { preserveScroll: true }
  );
}

// Add Assessment Modal State
const showAddAssessmentModal = ref(false);
const assessmentForm = useForm({
  course_id: props.activeSection?.course?.id || 0,
  section_id: props.activeSection?.id || null,
  title: '',
  maximum_score: 100,
  due_at: '',
});

function openAddAssessmentModal() {
  assessmentForm.course_id = props.activeSection?.course?.id || 0;
  assessmentForm.section_id = props.activeSection?.id || null;
  assessmentForm.title = '';
  assessmentForm.maximum_score = 100;
  assessmentForm.due_at = '';
  showAddAssessmentModal.value = true;
}

function submitAddAssessment() {
  assessmentForm.post('/instructor/assessments', {
    preserveScroll: true,
    onSuccess: () => {
      showAddAssessmentModal.value = false;
    },
  });
}

function deleteAssessment(assessmentId: number) {
  if (!confirm('Are you sure you want to remove this assessment column from the gradebook? Existing grades recorded under it will also be purged.')) {
    return;
  }
  router.delete(`/instructor/assessments/${assessmentId}`, {
    data: {
      section_id: props.activeSection?.id,
    },
    preserveScroll: true,
  });
}

// Publish Grades Modal State
const showPublishGradesModal = ref(false);
const gradesForm = useForm<{
  course_id: number;
  section_id: number | null;
  grades: {
    [studentId: number]: {
      [assessmentId: number]: {
        score: number | null;
        feedback: string;
      };
    };
  };
}>({
  course_id: 0,
  section_id: null,
  grades: {},
});

function openPublishGradesModal() {
  gradesForm.course_id = props.activeSection?.course?.id || 0;
  gradesForm.section_id = props.activeSection?.id || null;
  const initialGrades: {
    [studentId: number]: {
      [assessmentId: number]: {
        score: number | null;
        feedback: string;
      };
    };
  } = {};

  (props.gradebookRows || []).forEach(row => {
    initialGrades[row.student_id] = {};
    (props.gradebookAssessments || []).forEach(ass => {
      const existing = row.scores[ass.id];
      initialGrades[row.student_id][ass.id] = {
        score: existing?.score ?? null,
        feedback: existing?.feedback || '',
      };
    });
  });

  gradesForm.grades = initialGrades;
  showPublishGradesModal.value = true;
}

function submitPublishGrades() {
  gradesForm.post('/instructor/grades', {
    preserveScroll: true,
    onSuccess: () => {
      showPublishGradesModal.value = false;
    },
  });
}

// Excel (.xlsx) Bulk Gradebook Import Modal State
const showImportExcelModal = ref(false);
const importExcelForm = useForm<{
  grade_file: File | null;
}>({
  grade_file: null,
});

function openImportExcelModal() {
  importExcelForm.grade_file = null;
  showImportExcelModal.value = true;
}

function handleExcelFileChange(e: Event) {
  const input = e.target as HTMLInputElement;
  importExcelForm.grade_file = input.files?.[0] || null;
}

function submitImportExcel() {
  if (!props.activeSection || !importExcelForm.grade_file) return;
  importExcelForm.post(`/instructor/sections/${props.activeSection.id}/import-grades`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      showImportExcelModal.value = false;
      importExcelForm.grade_file = null;
    },
  });
}

function getGradeBadgeType(letter: string): 'approved' | 'new' | 'warning' | 'denied' {
  if (letter.startsWith('A') || letter === 'B+') return 'approved';
  if (letter.startsWith('B')) return 'new';
  if (letter.startsWith('C')) return 'warning';
  return 'denied';
}

function handleHashScroll() {
  if (typeof window !== 'undefined' && window.location.hash) {
    const target = document.querySelector(window.location.hash);
    if (target) {
      setTimeout(() => {
        target.scrollIntoView({ behavior: 'smooth' });
      }, 80);
    }
  }
}

onMounted(() => {
  handleHashScroll();
  window.addEventListener('hashchange', handleHashScroll);
});

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('hashchange', handleHashScroll);
  }
});
</script>

<template>
  <PortalLayout title="Instructor Workspace">
    <Head title="Instructor Portal &amp; Faculty Operations | SmartEdge Tech Academy" />

    <AnnouncementBanner />
    <FlashAlert :flash="props.flash" />

    <!-- Hero Banner -->
    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.9),rgba(9,35,69,.76)),url('/assets/images/web-development-2026.webp');"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Instructor Workspace &middot; Academic Operations</span>
        <h2>Deliver practical instruction, capture attendance, and publish official assessment grades.</h2>
        <p>Coordinate with Academic Affairs, Curriculum &amp; Assessment, ICT &amp; Lab Operations, and Student Affairs.</p>
      </div>
    </div>

    <StatGrid :stats="stats" />

    <!-- Section Switcher & Active Section Context -->
    <section class="panel" style="margin-top:1.5rem;">
      <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
          <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.25rem;">
            <h3 style="color:var(--navy); font-weight:800; margin:0;">Active Course Section Selector</h3>
            <Badge v-if="props.activeSection" type="approved">
              {{ props.activeSection.section_code }}
            </Badge>
          </div>
          <p style="color:var(--muted); margin:0;">
            Managing <strong>{{ props.activeSection?.course?.title || 'Selected Course' }}</strong>
            <span v-if="props.activeTermName"> &middot; {{ props.activeTermName }}</span>
            <span v-if="props.sessionDate"> &middot; Today: {{ props.sessionDate }}</span>
          </p>
        </div>
        <div style="display:flex; align-items:center; gap:0.75rem;">
          <label for="section-select" style="font-size:0.85rem; font-weight:700; color:var(--navy);">Switch Cohort:</label>
          <select
            id="section-select"
            :value="props.activeSection?.id || ''"
            class="select"
            style="padding:0.5rem 0.85rem; border-radius:8px; border:1px solid var(--line); font-weight:600; color:var(--navy); background:#fff;"
            @change="selectSection"
          >
            <option v-for="sec in (props.sections || [])" :key="sec.id" :value="sec.id">
              {{ sec.section_code }} — {{ sec.course?.title }} ({{ sec.enrollments_count }} learners)
            </option>
          </select>
        </div>
      </div>
    </section>

    <!-- 1. Assigned Courses & LMS Learning Materials Studio Panel -->
    <section id="lms-courses-section" class="panel" style="margin-top:1.5rem; scroll-margin-top:85px;">
      <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Assigned Curriculum &amp; LMS Course Studio</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">
            Access full CRUD management for learning materials, weekly syllabus units, lecture videos, and student dropboxes.
          </p>
        </div>
        <span class="badge badge-info">
          {{ props.courses?.length || 0 }} Assigned Courses
        </span>
      </div>

      <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(320px, 1fr)); gap:1rem; margin-top:1rem;">
        <div
          v-for="c in (props.courses || [])"
          :key="c.id"
          class="course-card"
          style="border:1px solid var(--line); border-radius:10px; padding:1.25rem; background:#fff; display:flex; flex-direction:column; justify-content:space-between; box-shadow:0 1px 3px rgba(0,0,0,.04);"
        >
          <div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.6rem;">
              <span style="font-family:monospace; font-weight:800; font-size:0.95rem; color:var(--navy); background:rgba(6,37,74,0.08); padding:0.2rem 0.5rem; border-radius:6px;">
                {{ c.code }}
              </span>
              <span class="badge badge-approved" style="font-size:0.75rem; text-transform:uppercase;">
                {{ c.status }}
              </span>
            </div>
            <h4 style="color:var(--navy); font-weight:700; margin:0 0 0.4rem 0; font-size:1.05rem; line-height:1.3;">
              {{ c.title }}
            </h4>
            <p style="color:var(--muted); font-size:0.85rem; margin:0 0 1rem 0; line-height:1.4;">
              Manage week-by-week curriculum modules, download submissions, publish coding milestones, and track student answers.
            </p>
          </div>

          <div style="display:flex; flex-direction:column; gap:0.5rem; border-top:1px solid var(--line); padding-top:0.85rem;">
            <div style="display:flex; justify-content:space-between; font-size:0.85rem; color:var(--muted); margin-bottom:0.25rem;">
              <span>Enrolled Learners:</span>
              <strong style="color:var(--navy);">{{ c.enrollmentsCount || 0 }} Active Students</strong>
            </div>
            <div style="display:flex; gap:0.5rem;">
              <Link
                :href="`/instructor/courses/${c.code}`"
                class="btn btn-primary btn-sm"
                style="flex:1; justify-content:center; text-align:center;"
              >
                <Icon name="edit" size="14" style="margin-right:4px;" /> Manage Learning Materials
              </Link>
              <Link
                :href="`/student/courses/${c.code}`"
                class="btn btn-secondary btn-sm"
                title="Preview Student LMS View"
              >
                <Icon name="eye" size="14" />
              </Link>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 2. Attendance Register -->
    <section id="attendance-roster" class="panel" style="margin-top:1.5rem; scroll-margin-top:85px;">
      <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Mobile 3-Tap Attendance Capture</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">
            Instant attendance capture for <strong>{{ props.activeSection?.section_code }}</strong> on {{ props.sessionDate || 'today' }}.
          </p>
        </div>
        <div style="display:flex; gap:0.5rem;">
          <a
            v-if="props.activeSection"
            :href="`/instructor/sections/${props.activeSection.id}/export-attendance`"
            class="btn btn-secondary btn-sm"
          >
            <Icon name="download" size="14" style="margin-right:4px;" /> Export Attendance CSV
          </a>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th style="min-width:140px;">Student Number</th>
              <th style="min-width:180px;">Student Full Name</th>
              <th style="min-width:130px;">Cohort</th>
              <th style="min-width:140px;">Attendance Rate</th>
              <th style="min-width:140px;">LMS Progress</th>
              <th style="min-width:240px;">Attendance Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="s in (props.attendanceRoster || [])" :key="s.student_id">
              <td>
                <Link
                  :href="`/workspace/transcript/${s.student_number}`"
                  class="student-link"
                  style="font-family:monospace; font-weight:700; color:var(--primary); display:inline-flex; align-items:center; gap:4px; text-decoration:none;"
                  title="View Official Academic Transcript"
                >
                  <Icon name="user" size="13" />
                  {{ s.student_number }}
                </Link>
              </td>
              <td>
                <div style="font-weight:700; color:var(--navy);">{{ s.full_name }}</div>
              </td>
              <td>
                <span style="font-size:0.85rem; color:var(--muted);">{{ s.cohort }}</span>
              </td>
              <td>
                <Badge :type="s.attendance_rate >= 85 ? 'approved' : 'denied'">
                  {{ s.attendance_rate }}% {{ s.attendance_rate >= 85 ? 'High' : 'At Risk' }}
                </Badge>
              </td>
              <td>
                <div style="display:flex; align-items:center; gap:6px;">
                  <div style="flex:1; background:var(--line); height:6px; border-radius:3px; overflow:hidden;">
                    <div
                      :style="{ width: `${s.progress_percent}%`, background: s.progress_percent >= 70 ? 'var(--green, #10b981)' : 'var(--primary, #0284c7)' }"
                      style="height:100%; border-radius:3px;"
                    />
                  </div>
                  <span style="font-size:0.8rem; font-weight:700; color:var(--navy); min-width:32px;">{{ s.progress_percent }}%</span>
                </div>
              </td>
              <td>
                <div style="display:flex; gap:6px;">
                  <button
                    type="button"
                    :class="s.status === 'present' ? 'btn btn-success btn-sm' : 'btn btn-secondary btn-sm'"
                    style="padding:0.3rem 0.6rem; font-weight:700;"
                    @click="markAttendance(s.student_id, 'present')"
                  >
                    <Icon name="check" size="13" style="margin-right:2px;" /> Present
                  </button>
                  <button
                    type="button"
                    :class="s.status === 'late' ? 'btn btn-primary btn-sm' : 'btn btn-secondary btn-sm'"
                    style="padding:0.3rem 0.6rem; font-weight:700;"
                    @click="markAttendance(s.student_id, 'late')"
                  >
                    <Icon name="clock" size="13" style="margin-right:2px;" /> Late
                  </button>
                  <button
                    type="button"
                    :class="s.status === 'absent' ? 'btn btn-danger btn-sm' : 'btn btn-secondary btn-sm'"
                    style="padding:0.3rem 0.6rem; font-weight:700;"
                    @click="markAttendance(s.student_id, 'absent')"
                  >
                    <Icon name="x-circle" size="13" style="margin-right:2px;" /> Absent
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!props.attendanceRoster || props.attendanceRoster.length === 0">
              <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No enrolled students found in {{ props.activeSection?.section_code || 'this section' }}. Select another cohort above.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- 3. Spreadsheet Gradebook Matrix -->
    <section id="gradebook-section" class="panel" style="margin-top:1.5rem; scroll-margin-top:85px;">
      <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Spreadsheet Gradebook Matrix</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">
            Official assessment marks and cumulative GPA point calculations for <strong>{{ props.activeSection?.section_code }}</strong>.
          </p>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:0.5rem;">
          <button
            type="button"
            class="btn btn-primary btn-sm"
            @click="openAddAssessmentModal"
          >
            <Icon name="plus" size="14" style="margin-right:4px;" /> Add Assessment Column
          </button>
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            @click="openPublishGradesModal"
          >
            <Icon name="edit" size="14" style="margin-right:4px;" /> Enter / Edit Scores
          </button>
          <a
            v-if="props.activeSection"
            :href="`/instructor/sections/${props.activeSection.id}/gradebook-template`"
            class="btn btn-secondary btn-sm"
            style="background:#ecfdf5; border-color:#86efac; color:#065f46; font-weight:700; text-decoration:none;"
          >
            <Icon name="download" size="14" style="margin-right:4px;" /> Excel Template (.xlsx)
          </a>
          <button
            v-if="props.activeSection"
            type="button"
            class="btn btn-secondary btn-sm"
            style="background:#eff6ff; border-color:#93c5fd; color:#1d4ed8; font-weight:700;"
            @click="openImportExcelModal"
          >
            <Icon name="upload" size="14" style="margin-right:4px;" /> Import Excel Grades
          </button>
          <a
            v-if="props.activeSection"
            :href="`/instructor/sections/${props.activeSection.id}/export-grades`"
            class="btn btn-secondary btn-sm"
          >
            <Icon name="download" size="14" style="margin-right:4px;" /> Export Summary CSV
          </a>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th style="min-width:140px;">Student ID</th>
              <th style="min-width:180px;">Student Name</th>
              <th
                v-for="ass in (props.gradebookAssessments || [])"
                :key="ass.id"
                style="min-width:160px; text-align:center;"
              >
                <div style="display:flex; align-items:center; justify-content:center; gap:6px;">
                  <div>
                    <div style="font-weight:700;">{{ ass.title }}</div>
                    <small style="color:var(--muted); font-size:0.75rem;">Max: {{ ass.maximum_score }} pts</small>
                  </div>
                  <button
                    type="button"
                    class="btn btn-link btn-sm"
                    style="color:var(--crimson, #ef4444); padding:0;"
                    title="Remove assessment column"
                    @click="deleteAssessment(ass.id)"
                  >
                    <Icon name="trash" size="12" />
                  </button>
                </div>
              </th>
              <th style="min-width:120px; text-align:center;">Total Pts</th>
              <th style="min-width:100px; text-align:center;">Score %</th>
              <th style="min-width:100px; text-align:center;">Grade</th>
              <th style="min-width:100px; text-align:center;">GPA Pts</th>
              <th style="min-width:130px; text-align:center;">Official Record</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in (props.gradebookRows || [])" :key="row.student_id">
              <td>
                <Link
                  :href="`/workspace/transcript/${row.student_number}`"
                  class="student-link"
                  style="font-family:monospace; font-weight:700; color:var(--primary); text-decoration:none;"
                >
                  {{ row.student_number }}
                </Link>
              </td>
              <td>
                <div style="font-weight:700; color:var(--navy);">{{ row.full_name }}</div>
              </td>
              <td
                v-for="ass in (props.gradebookAssessments || [])"
                :key="ass.id"
                style="text-align:center; font-family:monospace; font-weight:700;"
              >
                <span v-if="row.scores[ass.id] && row.scores[ass.id].score !== null" style="color:var(--navy);">
                  {{ row.scores[ass.id].score }}
                </span>
                <span v-else style="color:var(--muted);">—</span>
              </td>
              <td style="text-align:center; font-weight:700; color:var(--navy);">
                {{ row.earned_total }} / {{ row.max_total }}
              </td>
              <td style="text-align:center; font-weight:700;">
                <span :style="{ color: (row.percentage ?? 0) >= 70 ? 'var(--navy)' : 'var(--crimson, #ef4444)' }">
                  {{ row.percentage !== null ? `${row.percentage}%` : '—' }}
                </span>
              </td>
              <td style="text-align:center;">
                <Badge :type="getGradeBadgeType(row.letter_grade)">
                  {{ row.letter_grade }}
                </Badge>
              </td>
              <td style="text-align:center; font-weight:700; color:var(--navy);">
                {{ row.gpa_points.toFixed(1) }}
              </td>
              <td style="text-align:center;">
                <Link
                  :href="`/workspace/transcript/${row.student_number}`"
                  class="btn btn-secondary btn-sm"
                  style="padding:0.25rem 0.5rem; font-size:0.8rem;"
                  title="View Official Transcript"
                >
                  <Icon name="file-text" size="13" style="margin-right:2px;" /> Transcript
                </Link>
              </td>
            </tr>
            <tr v-if="!props.gradebookRows || props.gradebookRows.length === 0">
              <td
                :colspan="(props.gradebookAssessments?.length || 0) + 7"
                class="empty"
                style="text-align:center; padding:2rem; color:var(--muted);"
              >
                No gradebook data recorded yet for this course section. Add an assessment column or enter scores above.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- 4. Weekly Teaching Timetable -->
    <section id="timetable-section" class="panel" style="margin-top:1.5rem; scroll-margin-top:85px;">
      <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">My Weekly Teaching Timetable</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Scheduled lectures, practical labs, and workstation assignments.</p>
        </div>
        <Link href="/workspace/timetable" class="btn btn-secondary btn-sm">
          <Icon name="calendar" size="14" style="margin-right:4px;" /> Full Institutional Timetable
        </Link>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th style="min-width:110px;">Day</th>
              <th style="min-width:130px;">Time Window</th>
              <th style="min-width:140px;">Section &amp; Course</th>
              <th style="min-width:120px;">Session Type</th>
              <th style="min-width:180px;">Laboratory / Room</th>
              <th style="min-width:110px;">Mode</th>
              <th style="min-width:180px;">Curriculum Focus / Notes</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(slot, idx) in (props.weeklyTimetable || [])" :key="idx">
              <td><strong>{{ slot.day_of_week }}</strong></td>
              <td><span style="font-family:monospace; font-weight:600;">{{ slot.timeRange }}</span></td>
              <td>
                <div style="font-weight:700; color:var(--navy);">{{ slot.sectionCode }}</div>
                <small style="color:var(--muted);">{{ slot.courseTitle }}</small>
              </td>
              <td>
                <span class="badge badge-info" style="font-size:0.75rem;">{{ slot.sessionType }}</span>
              </td>
              <td>
                <div style="font-weight:600; color:var(--navy);">{{ slot.roomCode }}</div>
                <small style="color:var(--muted);">{{ slot.roomName }}</small>
              </td>
              <td>
                <span style="font-size:0.85rem; color:var(--navy);">{{ slot.deliveryMode }}</span>
              </td>
              <td>
                <span style="font-size:0.85rem; color:var(--muted);">{{ slot.notes || 'Hands-on practical execution' }}</span>
              </td>
            </tr>
            <tr v-if="!props.weeklyTimetable || props.weeklyTimetable.length === 0">
              <td colspan="7" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No timetable sessions assigned for this instructor.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- 5. At-Risk Learner Early Warning Monitor -->
    <section id="at-risk-section" class="panel" style="margin-top:1.5rem; scroll-margin-top:85px;">
      <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">At-Risk Learner Early Warning Monitor</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">
            Automated detection of learners requiring academic intervention (Attendance &lt;85%, LMS Progress &lt;40%, or Grade Alerts).
          </p>
        </div>
        <span
          :class="(props.atRiskLearners?.length || 0) > 0 ? 'badge badge-denied' : 'badge badge-approved'"
        >
          {{ (props.atRiskLearners?.length || 0) }} Interventions Required
        </span>
      </div>

      <div v-if="(props.atRiskLearners?.length || 0) > 0" class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th style="min-width:140px;">Student ID</th>
              <th style="min-width:180px;">Student Name</th>
              <th style="min-width:120px;">Cohort</th>
              <th style="min-width:120px;">Attendance Rate</th>
              <th style="min-width:120px;">LMS Progress</th>
              <th style="min-width:240px;">Trigger Factors</th>
              <th style="min-width:140px; text-align:center;">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="learner in (props.atRiskLearners || [])" :key="learner.student_id">
              <td>
                <Link
                  :href="`/workspace/transcript/${learner.student_number}`"
                  class="student-link"
                  style="font-family:monospace; font-weight:700; color:var(--primary); text-decoration:none;"
                >
                  {{ learner.student_number }}
                </Link>
              </td>
              <td>
                <div style="font-weight:700; color:var(--navy);">{{ learner.full_name }}</div>
              </td>
              <td>
                <span style="font-size:0.85rem; color:var(--muted);">{{ learner.cohort }}</span>
              </td>
              <td>
                <Badge :type="learner.attendance_rate >= 85 ? 'approved' : 'denied'">
                  {{ learner.attendance_rate }}%
                </Badge>
              </td>
              <td>
                <span style="font-weight:700; color:var(--navy);">{{ learner.progress_percent }}%</span>
              </td>
              <td>
                <div style="display:flex; flex-direction:column; gap:4px;">
                  <span
                    v-for="(r, rIdx) in learner.reasons"
                    :key="rIdx"
                    style="font-size:0.8rem; color:var(--crimson, #ef4444); font-weight:600;"
                  >
                    &bull; {{ r }}
                  </span>
                </div>
              </td>
              <td style="text-align:center;">
                <Link
                  :href="`/workspace/transcript/${learner.student_number}`"
                  class="btn btn-secondary btn-sm"
                  style="font-size:0.8rem;"
                >
                  <Icon name="external-link" size="13" style="margin-right:4px;" /> Inspect Record
                </Link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div
        v-else
        style="padding:2rem; text-align:center; color:var(--green, #10b981); background:rgba(16,185,129,0.06); border-radius:8px; margin-top:1rem;"
      >
        <Icon name="check-circle" size="28" style="margin-bottom:0.5rem; display:inline-block;" />
        <div style="font-weight:700; font-size:1rem;">All Enrolled Learners In Good Academic Standing</div>
        <p style="margin:0.25rem 0 0 0; font-size:0.85rem; color:var(--muted);">
          No attendance drops below 85% or academic warning flags triggered in this section.
        </p>
      </div>
    </section>

    <!-- Modal: Add Assessment Column -->
    <Modal
      :show="showAddAssessmentModal"
      title="Add Official Assessment Column to Gradebook"
      max-width="580px"
      @close="showAddAssessmentModal = false"
    >
      <form @submit.prevent="submitAddAssessment">
        <div style="display:flex; flex-direction:column; gap:1rem;">
          <div>
            <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.3rem;">
              Assessment Title *
            </label>
            <input
              v-model="assessmentForm.title"
              type="text"
              required
              class="input"
              placeholder="e.g. Midterm Coding Milestone, Quiz 3, Final Capstone"
              style="width:100%; padding:0.5rem 0.75rem; border-radius:6px; border:1px solid var(--line);"
            />
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.3rem;">
                Maximum Points *
              </label>
              <input
                v-model.number="assessmentForm.maximum_score"
                type="number"
                min="1"
                max="1000"
                required
                class="input"
                style="width:100%; padding:0.5rem 0.75rem; border-radius:6px; border:1px solid var(--line);"
              />
            </div>
            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.3rem;">
                Due Date (Optional)
              </label>
              <input
                v-model="assessmentForm.due_at"
                type="date"
                class="input"
                style="width:100%; padding:0.5rem 0.75rem; border-radius:6px; border:1px solid var(--line);"
              />
            </div>
          </div>

          <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:0.75rem;">
            <button
              type="button"
              class="btn btn-secondary btn-sm"
              @click="showAddAssessmentModal = false"
            >
              Cancel
            </button>
            <button
              type="submit"
              class="btn btn-primary btn-sm"
              :disabled="assessmentForm.processing"
            >
              <Icon name="plus" size="14" style="margin-right:4px;" /> Create Column
            </button>
          </div>
        </div>
      </form>
    </Modal>

    <!-- Modal: Publish / Enter Scores -->
    <Modal
      :show="showPublishGradesModal"
      title="Enter &amp; Publish Official Assessment Scores"
      max-width="840px"
      @close="showPublishGradesModal = false"
    >
      <form @submit.prevent="submitPublishGrades">
        <p style="font-size:0.85rem; color:var(--muted); margin-bottom:1rem;">
          Enter individual scores and optional feedback notes for enrolled learners. Saving updates learner cumulative GPAs immediately.
        </p>

        <div style="max-height:60vh; overflow-y:auto; border:1px solid var(--line); border-radius:8px;">
          <table class="data-table" style="width:100%; border-collapse:collapse;">
            <thead>
              <tr>
                <th style="min-width:140px;">Student</th>
                <th
                  v-for="ass in (props.gradebookAssessments || [])"
                  :key="ass.id"
                  style="min-width:140px;"
                >
                  {{ ass.title }} (Max {{ ass.maximum_score }})
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in (props.gradebookRows || [])" :key="row.student_id">
                <td>
                  <div style="font-weight:700; color:var(--navy);">{{ row.full_name }}</div>
                  <small style="font-family:monospace; color:var(--muted);">{{ row.student_number }}</small>
                </td>
                <td
                  v-for="ass in (props.gradebookAssessments || [])"
                  :key="ass.id"
                >
                  <div style="display:flex; flex-direction:column; gap:4px;">
                    <input
                      v-if="gradesForm.grades[row.student_id] && gradesForm.grades[row.student_id][ass.id]"
                      v-model.number="gradesForm.grades[row.student_id][ass.id].score"
                      type="number"
                      step="0.1"
                      min="0"
                      :max="Number(ass.maximum_score)"
                      placeholder="Pts"
                      class="input"
                      style="width:90px; padding:0.35rem 0.5rem; border-radius:4px; border:1px solid var(--line); font-family:monospace;"
                    />
                    <input
                      v-if="gradesForm.grades[row.student_id] && gradesForm.grades[row.student_id][ass.id]"
                      v-model="gradesForm.grades[row.student_id][ass.id].feedback"
                      type="text"
                      placeholder="Feedback note..."
                      class="input"
                      style="width:100%; font-size:0.75rem; padding:0.25rem 0.4rem; border-radius:4px; border:1px solid var(--line);"
                    />
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1rem;">
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            @click="showPublishGradesModal = false"
          >
            Cancel
          </button>
          <button
            type="submit"
            class="btn btn-primary btn-sm"
            :disabled="gradesForm.processing"
          >
            <Icon name="check" size="14" style="margin-right:4px;" /> Publish Official Grades
          </button>
        </div>
      </form>
    </Modal>

    <!-- Modal: Offline Excel (.xlsx) Template Download & Bulk Grade Import -->
    <Modal
      :show="showImportExcelModal"
      title="Bulk Excel Gradebook Template &amp; Upload"
      max-width="580px"
      @close="showImportExcelModal = false"
    >
      <form style="display:flex; flex-direction:column; gap:1rem;" @submit.prevent="submitImportExcel">
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:0.9rem 1rem; font-size:0.84rem; color:#334155;">
          <strong style="color:var(--navy); display:block; margin-bottom:4px;">1. Download Pre-Filled Excel Template (.xlsx)</strong>
          <p style="margin:0 0 0.75rem; color:#475569; line-height:1.45;">
            Contains all enrolled learners for <strong>{{ props.activeSection?.section_code }}</strong>, existing recorded marks, Excel score range validation, and live <code>SUM</code> / <code>%</code> formulas. Leave any ungraded cells blank to keep them unchanged.
          </p>
          <a
            v-if="props.activeSection"
            :href="`/instructor/sections/${props.activeSection.id}/gradebook-template`"
            class="btn btn-secondary btn-sm"
            style="background:#ecfdf5; border-color:#86efac; color:#065f46; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:6px;"
          >
            <Icon name="download" size="14" /> Download {{ props.activeSection.section_code }} Excel Template (.xlsx)
          </a>
        </div>

        <div>
          <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.4rem;">
            2. Upload Completed Excel (<code>.xlsx</code>) or CSV (<code>.csv</code>) File *
          </label>
          <input
            type="file"
            accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
            required
            class="input"
            style="width:100%; padding:0.55rem 0.75rem; border-radius:8px; border:1px solid var(--line); background:#fff;"
            @change="handleExcelFileChange"
          />
          <small style="display:block; margin-top:4px; font-size:0.76rem; color:var(--muted);">
            Students are matched automatically by their Student Index Number (e.g. <code>SEA-26-SWE-0236</code>). All scores are validated against each assessment's maximum points before publishing.
          </small>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:0.25rem;">
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            @click="showImportExcelModal = false"
          >
            Cancel
          </button>
          <button
            type="submit"
            class="btn btn-primary btn-sm"
            :disabled="importExcelForm.processing || !importExcelForm.grade_file"
          >
            <Icon name="upload" size="14" style="margin-right:4px;" />
            {{ importExcelForm.processing ? 'Validating & Importing...' : 'Import & Publish Grades' }}
          </button>
        </div>
      </form>
    </Modal>
  </PortalLayout>
</template>

<style scoped>
.student-link:hover {
  text-decoration: underline;
}
.course-card:hover {
  border-color: rgba(6,37,74,0.3);
  box-shadow: 0 4px 12px rgba(0,0,0,0.06);
}
</style>
