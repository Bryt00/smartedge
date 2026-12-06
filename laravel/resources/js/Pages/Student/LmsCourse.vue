<script setup lang="ts">
import { ref, computed, onBeforeUnmount } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import Modal from '@/Components/Modal.vue';

interface LessonItem {
  id: number;
  title: string;
  item_type?: 'lecture_notes' | 'video_stream' | 'resource_link';
  content_body?: string | null;
  video_url?: string | null;
  embed_url?: string | null;
  youtube_id?: string | null;
  direct_video_url?: string | null;
  is_youtube?: boolean;
  drive_url?: string | null;
  drive_file_id?: string | null;
  drive_kind?: string | null;
  drive_preview_url?: string | null;
  drive_download_url?: string | null;
  is_google_drive?: boolean;
  attachment_path?: string | null;
  attachment_original_name?: string | null;
  duration_minutes?: number;
  estimated_minutes?: number;
}

interface ModuleItem {
  id: number;
  title: string;
  lessons: LessonItem[];
}

interface QuestionItem {
  id: number;
  prompt: string;
  question_type: string;
  options?: any;
  points?: number;
}

interface QuizBreakdownRow {
  question_id?: number | null;
  question_text: string;
  question_type: string;
  student_answer: string;
  points_awarded: number;
  max_points: number;
  feedback?: string | null;
}

interface QuizAttemptRecord {
  id: number;
  attempt_number: number;
  final_score: number | null;
  raw_score?: number;
  max_score?: number;
  is_passed: boolean;
  is_pending_review?: boolean;
  ai_review_status?: string;
  status?: string;
  tutor_feedback?: string | null;
  breakdown?: QuizBreakdownRow[];
  submitted_at?: string | null;
}

interface QuizAttemptSummary {
  final_score: number;
  best_score: number;
  has_finalized_score?: boolean;
  has_pending_review?: boolean;
  is_passed: boolean;
  attempts_used: number;
  max_attempts: number;
  attempts_remaining: number;
  attempts: QuizAttemptRecord[];
}

interface QuizItem {
  id: number;
  title: string;
  description?: string;
  time_limit_minutes: number;
  passing_score: number;
  max_attempts?: number;
  max_score?: number;
  available_from?: string | null;
  due_at?: string | null;
  allow_late?: boolean;
  questions?: QuestionItem[];
}

interface AssignmentItem {
  id: number;
  title: string;
  instructions?: string;
  due_date?: string;
  due_at?: string;
  max_points?: number;
  max_score?: number;
  submission_type?: string;
}

interface CourseData {
  id: number;
  code: string;
  title: string;
  instructor_name?: string;
  modules?: ModuleItem[];
  quizzes?: QuizItem[];
  assignments?: AssignmentItem[];
}

const props = defineProps<{
  course: CourseData;
  quizzes?: QuizItem[];
  assignments?: AssignmentItem[];
  mySubmissions?: Record<string | number, any>;
  myQuizAttempts?: Record<string | number, QuizAttemptSummary>;
  progressPercent: number;
  completedLessonIds?: Record<string | number, number>;
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const quizzesList = computed(() => {
  return (props.quizzes || props.course?.quizzes || (props.course as any)?.lms_quizzes || (props.course as any)?.lmsQuizzes || []) as QuizItem[];
});

const assignmentsList = computed(() => {
  return (props.assignments || props.course?.assignments || (props.course as any)?.lms_assignments || (props.course as any)?.lmsAssignments || []) as AssignmentItem[];
});

const stats = computed(() => [
  {
    icon: 'trending-up',
    value: `${props.progressPercent}%`,
    label: 'Course Progress',
    subtext: 'Active Semester',
    type: 'approved' as const,
  },
  {
    icon: 'book',
    value: props.course.modules?.length || 0,
    label: 'Course Modules',
    subtext: 'Weekly Curriculum',
    type: 'new' as const,
  },
  {
    icon: 'clock',
    value: quizzesList.value.length,
    label: 'Time-Bound Quizzes',
    subtext: 'Auto-Graded Engine',
    type: 'new' as const,
  },
  {
    icon: 'folder',
    value: assignmentsList.value.length,
    label: 'Assignment Dropboxes',
    subtext: 'Code & File Deliverables',
    type: 'approved' as const,
  },
]);

// --- YOUTUBE HELPERS ---
function extractYoutubeId(url?: string | null): string | null {
  if (!url) return null;
  const trimmed = String(url).trim();
  const m = trimmed.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?|shorts|live)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i);
  return m ? m[1] : null;
}

function getYoutubeEmbedUrl(url?: string | null): string | null {
  const ytId = extractYoutubeId(url);
  if (ytId) {
    return `https://www.youtube-nocookie.com/embed/${ytId}?rel=0&modestbranding=1`;
  }
  return null;
}

function getYoutubeDirectUrl(url?: string | null): string | null {
  const ytId = extractYoutubeId(url);
  if (ytId) {
    return `https://www.youtube.com/watch?v=${ytId}`;
  }
  return url || null;
}

// --- GOOGLE DRIVE MATERIAL HELPERS ---
function parseGoogleDriveMeta(url?: string | null): { fileId: string; kind: string; previewUrl: string; downloadUrl: string } | null {
  if (!url) return null;
  const trimmed = String(url).trim();
  const docsMatch = trimmed.match(/docs\.google\.com\/(document|presentation|spreadsheets)\/d\/([A-Za-z0-9_-]{10,})/i);
  if (docsMatch) {
    const kind = docsMatch[1].toLowerCase();
    const id = docsMatch[2];
    const exportMap: Record<string, string> = {
      document: `https://docs.google.com/document/d/${id}/export?format=docx`,
      presentation: `https://docs.google.com/presentation/d/${id}/export/pptx`,
      spreadsheets: `https://docs.google.com/spreadsheets/d/${id}/export?format=xlsx`,
    };
    return {
      fileId: id,
      kind,
      previewUrl: `https://docs.google.com/${kind}/d/${id}/preview`,
      downloadUrl: exportMap[kind] || `https://drive.google.com/uc?export=download&id=${id}`,
    };
  }

  const fileMatch = trimmed.match(/drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:.*&)?id=)([A-Za-z0-9_-]{10,})/i);
  if (fileMatch) {
    const id = fileMatch[1];
    return {
      fileId: id,
      kind: 'file',
      previewUrl: `https://drive.google.com/file/d/${id}/preview`,
      downloadUrl: `https://drive.google.com/uc?export=download&id=${id}`,
    };
  }

  return null;
}

function getDrivePreviewUrl(lesson: LessonItem | null): string | null {
  if (!lesson) return null;
  return lesson.drive_preview_url || parseGoogleDriveMeta(lesson.drive_url)?.previewUrl || null;
}

function hasDriveMaterial(lesson: LessonItem | null): boolean {
  if (!lesson) return false;
  return Boolean(lesson.drive_url || lesson.drive_preview_url || lesson.is_google_drive);
}

function hasMaterialAttachment(lesson: LessonItem | null): boolean {
  if (!lesson) return false;
  return Boolean(lesson.attachment_path || hasDriveMaterial(lesson));
}

function getDriveKindLabel(lesson: LessonItem | null): string {
  const kind = lesson?.drive_kind || parseGoogleDriveMeta(lesson?.drive_url)?.kind || 'file';
  if (kind === 'document') return 'Google Doc / DOCX';
  if (kind === 'presentation') return 'Google Slides / PPTX';
  if (kind === 'spreadsheets') return 'Google Sheet / XLSX';
  return 'Google Drive Material';
}

// --- STUDENT LESSON MODAL STATE ---
const selectedLesson = ref<LessonItem | null>(null);
const showLessonModal = ref(false);

function openLessonModal(lesson: LessonItem) {
  selectedLesson.value = lesson;
  showLessonModal.value = true;
}

function closeLessonModal() {
  showLessonModal.value = false;
  selectedLesson.value = null;
}

// --- QUIZ ATTEMPT HELPERS ---
function getQuizSummary(quiz: QuizItem): QuizAttemptSummary | null {
  return props.myQuizAttempts?.[quiz.id] || null;
}

function getQuizMaxAttempts(quiz: QuizItem): number {
  const summaryMax = getQuizSummary(quiz)?.max_attempts;
  return Math.max(1, Number(summaryMax ?? quiz.max_attempts ?? 1));
}

function getQuizAttemptsUsed(quiz: QuizItem): number {
  const summary = getQuizSummary(quiz);
  if (!summary) return 0;
  return Number(summary.attempts_used ?? (summary.attempts?.length || 1));
}

function getQuizAttemptsRemaining(quiz: QuizItem): number {
  return Math.max(0, getQuizMaxAttempts(quiz) - getQuizAttemptsUsed(quiz));
}

function canAttemptQuiz(quiz: QuizItem): boolean {
  return getQuizAttemptsRemaining(quiz) > 0;
}

// --- ASSIGNMENT SUBMISSION MODAL STATE ---
const selectedAssignment = ref<AssignmentItem | null>(null);
const showAssignmentModal = ref(false);
const isSubmittingAssignment = ref(false);
const assignmentRepoUrl = ref('');
const assignmentText = ref('');
const assignmentFile = ref<File | null>(null);

function openAssignmentModal(ass: AssignmentItem) {
  selectedAssignment.value = ass;
  const existing = props.mySubmissions?.[ass.id];
  assignmentRepoUrl.value = existing?.github_url || '';
  assignmentText.value = existing?.submission_text || '';
  assignmentFile.value = null;
  showAssignmentModal.value = true;
}

function closeAssignmentModal() {
  showAssignmentModal.value = false;
  selectedAssignment.value = null;
}

function handleFileUpload(e: Event) {
  const target = e.target as HTMLInputElement;
  if (target.files && target.files[0]) {
    assignmentFile.value = target.files[0];
  }
}

function submitAssignmentDeliverable() {
  if (!selectedAssignment.value || isSubmittingAssignment.value) return;
  isSubmittingAssignment.value = true;

  const formData = new FormData();
  if (assignmentText.value) formData.append('submission_text', assignmentText.value);
  if (assignmentRepoUrl.value) formData.append('repository_url', assignmentRepoUrl.value);
  if (assignmentFile.value) formData.append('attachment_file', assignmentFile.value);

  router.post(`/student/lms/assignments/${selectedAssignment.value.id}/submit`, formData, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      closeAssignmentModal();
    },
    onFinish: () => {
      isSubmittingAssignment.value = false;
    },
  });
}

// --- QUIZ ATTEMPT & LIVE COUNTDOWN TIMER STATE ---
const selectedQuiz = ref<QuizItem | null>(null);
const showQuizModal = ref(false);
const isSubmittingQuiz = ref(false);
const quizAnswers = ref<Record<number, string>>({});

// Timer tracking for current attempt
const quizTimeRemainingSeconds = ref<number>(0);
const quizTotalSeconds = ref<number>(0);
let quizTimerInterval: any = null;
const quizTimerStartedAt = ref<Date | null>(null);

const formattedQuizCountdown = computed(() => {
  const s = Math.max(0, quizTimeRemainingSeconds.value);
  const mins = Math.floor(s / 60);
  const secs = s % 60;
  return `${mins < 10 ? '0' : ''}${mins}:${secs < 10 ? '0' : ''}${secs}`;
});

const quizTimerPercentRemaining = computed(() => {
  if (quizTotalSeconds.value <= 0) return 0;
  return Math.max(0, Math.min(100, (quizTimeRemainingSeconds.value / quizTotalSeconds.value) * 100));
});

const currentAttemptNumber = computed(() => {
  if (!selectedQuiz.value) return 1;
  return Math.min(getQuizMaxAttempts(selectedQuiz.value), getQuizAttemptsUsed(selectedQuiz.value) + 1);
});

const attemptsLeftAfterThis = computed(() => {
  if (!selectedQuiz.value) return 0;
  return Math.max(0, getQuizAttemptsRemaining(selectedQuiz.value) - 1);
});

const isTimerWarning = computed(() => {
  return quizTimeRemainingSeconds.value <= 300 && quizTimeRemainingSeconds.value > 60; // 5 mins down to 1 min
});

const isTimerCritical = computed(() => {
  return quizTimeRemainingSeconds.value <= 60 && quizTimeRemainingSeconds.value > 0; // Final 60 seconds
});

const isTimerExpired = computed(() => {
  return quizTimeRemainingSeconds.value <= 0 && quizTotalSeconds.value > 0;
});

function startQuizTimer(minutes: number) {
  stopQuizTimer();
  const total = Math.max(1, minutes) * 60;
  quizTotalSeconds.value = total;
  quizTimeRemainingSeconds.value = total;
  quizTimerStartedAt.value = new Date();

  quizTimerInterval = setInterval(() => {
    if (quizTimeRemainingSeconds.value > 0) {
      quizTimeRemainingSeconds.value -= 1;
      if (quizTimeRemainingSeconds.value === 0) {
        stopQuizTimer();
        handleQuizTimerExpired();
      }
    } else {
      stopQuizTimer();
    }
  }, 1000);
}

function stopQuizTimer() {
  if (quizTimerInterval) {
    clearInterval(quizTimerInterval);
    quizTimerInterval = null;
  }
}

function handleQuizTimerExpired() {
  if (isSubmittingQuiz.value || !selectedQuiz.value) return;
  alert("Time is up! Your answers are being automatically submitted now.");
  submitQuizAttempt(true);
}

function openQuizModal(quiz: QuizItem) {
  selectedQuiz.value = quiz;
  quizAnswers.value = {};
  showQuizModal.value = true;
  if (canAttemptQuiz(quiz)) {
    startQuizTimer(quiz.time_limit_minutes || 30);
  } else {
    stopQuizTimer();
    quizTimeRemainingSeconds.value = 0;
    quizTotalSeconds.value = 0;
  }
}

function closeQuizModal() {
  if (selectedQuiz.value && canAttemptQuiz(selectedQuiz.value) && quizTimeRemainingSeconds.value > 0 && !isSubmittingQuiz.value) {
    if (!confirm('Are you sure you want to close this quiz? Your timed attempt is active and unsubmitted answers will be lost.')) {
      return;
    }
  }
  stopQuizTimer();
  showQuizModal.value = false;
  selectedQuiz.value = null;
}

onBeforeUnmount(() => {
  stopQuizTimer();
});

function submitQuizAttempt(isAutoSubmit = false) {
  if (!selectedQuiz.value || isSubmittingQuiz.value) return;
  isSubmittingQuiz.value = true;
  stopQuizTimer();

  router.post(`/student/lms/quizzes/${selectedQuiz.value.id}/submit`, {
    answers: quizAnswers.value,
  }, {
    preserveScroll: true,
    onSuccess: () => {
      stopQuizTimer();
      showQuizModal.value = false;
      selectedQuiz.value = null;
    },
    onFinish: () => {
      isSubmittingQuiz.value = false;
    },
  });
}

function parseOptions(options: any): string[] {
  if (!options) return [];
  if (Array.isArray(options)) return options;
  if (typeof options === 'object') return Object.values(options);
  if (typeof options === 'string') {
    try {
      const parsed = JSON.parse(options);
      return Array.isArray(parsed) ? parsed : Object.values(parsed);
    } catch {
      return options.split('\n').filter(Boolean);
    }
  }
  return [];
}
</script>

<template>
  <PortalLayout :title="props.course.title">
    <Head :title="`${props.course.code}: ${props.course.title} | Student Classroom`" />

    <FlashAlert :flash="props.flash" />

    <!-- Classroom Banner -->
    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.92),rgba(9,35,69,.78)),url('/assets/images/future-tech-classroom.webp');"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Embedded Student LMS Classroom &middot; {{ props.course.code }}</span>
        <h2>{{ props.course.title }}</h2>
        <p>
          Lead Instructor: <strong>{{ props.course.instructor_name || 'SmartEdge Faculty Member' }}</strong>.
          Complete weekly modules, take time-bound technical competency quizzes, upload assignment deliverables, and collaborate with peers.
        </p>
      </div>
      <div class="btn-row">
        <Link class="btn btn-secondary" href="/student">
          &larr; Back to Student Dashboard
        </Link>
        <a class="btn btn-primary" href="#quizzes-section">
          <Icon name="clock" style="margin-right:6px;" /> Quizzes ({{ quizzesList.length }})
        </a>
        <a class="btn btn-secondary" href="#dropboxes-section">
          <Icon name="folder" style="margin-right:6px;" /> Dropboxes ({{ assignmentsList.length }})
        </a>
      </div>
    </div>

    <StatGrid :stats="stats" />

    <!-- Modules & Lessons -->
    <section class="panel" style="margin-top:1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Instructor-Led Lab Modules &amp; Course Materials</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Access lecture slides, lab repository code files, and supplemental tutor video recordings to reinforce your scheduled in-person workstation lab sessions.</p>
        </div>
      </div>

      <div style="display:flex; flex-direction:column; gap:16px;">
        <div
          v-for="(mod, idx) in (props.course.modules || [])"
          :key="mod.id"
          style="border:1px solid var(--line); border-radius:12px; padding:16px; background:#fff;"
        >
          <div style="display:flex; align-items:center; gap:8px; margin-bottom:12px;">
            <Badge type="approved">Module {{ idx + 1 }}</Badge>
            <h4 style="margin:0; font-size:1.1rem; color:var(--navy); font-weight:700;">{{ mod.title }}</h4>
          </div>

          <div style="display:flex; flex-direction:column; gap:10px;">
            <div
              v-for="les in mod.lessons"
              :key="les.id"
              style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; padding:12px 16px; background:#f8fafc; border-radius:10px; border:1px solid var(--line); transition:border-color 0.15s ease;"
            >
              <!-- Left side: Icon, Title, Duration, Badges & Material Download -->
              <div style="display:flex; align-items:center; gap:12px; flex:1; min-width:280px;">
                <div
                  style="width:36px; height:36px; border-radius:8px; display:flex; align-items:center; justify-content:center; flex-shrink:0;"
                  :style="les.video_url ? 'background:#fee2e2; color:#dc2626;' : (hasDriveMaterial(les) ? 'background:#eff6ff; color:#1d4ed8;' : 'background:rgba(2,132,199,0.08); color:var(--blue);')"
                >
                  <Icon :name="les.video_url ? 'video' : 'file-text'" size="18" />
                </div>

                <div>
                  <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <button
                      type="button"
                      class="btn-link"
                      style="background:none; border:none; padding:0; font-size:0.95rem; font-weight:700; color:var(--navy); text-align:left; cursor:pointer;"
                      @click="openLessonModal(les)"
                    >
                      {{ les.title }}
                    </button>
                    <small style="color:var(--muted); font-size:0.78rem;">
                      <Icon name="clock" size="12" style="margin-right:2px; vertical-align:-1px;" />
                      {{ les.duration_minutes || les.estimated_minutes || 45 }} mins
                    </small>
                  </div>

                  <div style="display:flex; align-items:center; gap:8px; margin-top:4px; flex-wrap:wrap;">
                    <!-- YouTube indicator badge -->
                    <span
                      v-if="les.is_youtube || extractYoutubeId(les.video_url)"
                      class="badge"
                      style="background:#fee2e2; color:#b91c1c; font-size:0.72rem; padding:2px 7px; border-radius:4px; font-weight:700; display:inline-flex; align-items:center; gap:4px;"
                    >
                      <Icon name="youtube" size="13" /> YouTube Video
                    </span>
                    <span
                      v-else-if="les.video_url"
                      class="badge"
                      style="background:#f1f5f9; color:#0284c7; font-size:0.72rem; padding:2px 7px; border-radius:4px; font-weight:700; display:inline-flex; align-items:center; gap:4px;"
                    >
                      <Icon name="video" size="13" /> Video Stream
                    </span>

                    <!-- Google Drive material indicator badge -->
                    <span
                      v-if="hasDriveMaterial(les)"
                      class="badge"
                      style="background:#eff6ff; color:#1d4ed8; font-size:0.72rem; padding:2px 7px; border-radius:4px; font-weight:700; display:inline-flex; align-items:center; gap:4px;"
                    >
                      <Icon name="file-text" size="12" /> {{ getDriveKindLabel(les) }}
                    </span>

                    <!-- Attachment / Drive Download Pill -->
                    <a
                      v-if="hasMaterialAttachment(les)"
                      :href="`/lms/lessons/${les.id}/attachment`"
                      :target="hasDriveMaterial(les) && !les.attachment_path ? '_blank' : undefined"
                      :rel="hasDriveMaterial(les) && !les.attachment_path ? 'noopener noreferrer' : undefined"
                      class="download-pill"
                      style="display:inline-flex; align-items:center; gap:4px; font-size:0.75rem; color:#16a34a; font-weight:700; text-decoration:none; background:#f0fdf4; border:1px solid #bbf7d0; padding:2px 8px; border-radius:6px;"
                    >
                      <Icon name="download" size="12" />
                      {{ les.attachment_original_name || (hasDriveMaterial(les) ? 'Download Material' : 'Download Slide/Lab') }}
                    </a>
                  </div>
                </div>
              </div>

              <!-- Right side: Preview, Video & Download Actions (no manual Mark Complete) -->
              <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <!-- If video available: Play In-Browser & Watch on YouTube buttons -->
                <button
                  v-if="les.video_url"
                  type="button"
                  class="btn btn-secondary btn-sm"
                  style="font-size:0.78rem; font-weight:700; color:var(--navy); display:inline-flex; align-items:center; gap:4px;"
                  title="Stream video embedded in classroom player"
                  @click="openLessonModal(les)"
                >
                  <Icon name="video" size="14" /> Play In-Browser
                </button>

                <a
                  v-if="les.video_url"
                  :href="les.direct_video_url || getYoutubeDirectUrl(les.video_url) || les.video_url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="btn btn-secondary btn-sm"
                  style="font-size:0.78rem; font-weight:700; color:#dc2626; display:inline-flex; align-items:center; gap:4px; text-decoration:none;"
                  title="Watch offsite directly on YouTube"
                >
                  <Icon name="youtube" size="14" /> YouTube <Icon name="external-link" size="11" />
                </a>

                <!-- Preview Material on-site (Google Drive PDF / DOCX / PPTX) -->
                <button
                  v-if="hasDriveMaterial(les)"
                  type="button"
                  class="btn btn-primary btn-sm"
                  style="font-size:0.78rem; font-weight:700; display:inline-flex; align-items:center; gap:4px;"
                  @click="openLessonModal(les)"
                >
                  <Icon name="eye" size="14" /> Preview Material
                </button>

                <!-- If lecture notes only (no video & no Drive preview) -->
                <button
                  v-else-if="!les.video_url"
                  type="button"
                  class="btn btn-secondary btn-sm"
                  style="font-size:0.78rem; font-weight:700;"
                  @click="openLessonModal(les)"
                >
                  <Icon name="file-text" size="13" style="margin-right:4px;" /> Read Notes
                </button>

                <!-- Direct Material Download Action -->
                <a
                  v-if="hasMaterialAttachment(les)"
                  :href="`/lms/lessons/${les.id}/attachment`"
                  :target="hasDriveMaterial(les) && !les.attachment_path ? '_blank' : undefined"
                  :rel="hasDriveMaterial(les) && !les.attachment_path ? 'noopener noreferrer' : undefined"
                  class="btn btn-secondary btn-sm"
                  style="font-size:0.78rem; font-weight:700; color:#15803d; display:inline-flex; align-items:center; gap:4px; text-decoration:none;"
                >
                  <Icon name="download" size="13" /> Download
                </a>
              </div>
            </div>
          </div>
        </div>

        <div v-if="!props.course.modules || props.course.modules.length === 0" style="padding:2rem; text-align:center; color:var(--muted);">
          Course modules are being published by your instructor.
        </div>
      </div>
    </section>

    <!-- Quizzes Section -->
    <section id="quizzes-section" class="panel" style="margin-top:1.5rem; scroll-margin-top:85px;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Time-Bound Technical Quizzes</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Timed assessments with automatic score grading and instant feedback.</p>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Quiz Title</th>
              <th>Time Limit &amp; Schedule</th>
              <th>Passing Score</th>
              <th>Multi-Attempt Pool</th>
              <th>Best Score / Gradebook</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="q in quizzesList" :key="q.id">
              <td>
                <strong>{{ q.title }}</strong>
                <p v-if="q.description" style="margin:4px 0 0; font-size:0.8rem; color:var(--muted);">{{ q.description }}</p>
              </td>
              <td>
                <div style="font-weight:700; font-size:0.86rem; color:var(--navy); display:flex; align-items:center; gap:4px;">
                  <Icon name="clock" size="14" style="color:var(--blue);" />
                  {{ q.time_limit_minutes }} Mins / Attempt
                </div>
                <small v-if="q.due_at" style="color:var(--muted); font-size:0.74rem; display:block; margin-top:2px;">
                  Open until {{ new Date(q.due_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) }}
                </small>
                <small v-else style="color:#059669; font-size:0.74rem; display:block; margin-top:2px;">
                  Multi-day testing window
                </small>
              </td>
              <td>{{ q.passing_score }}%</td>
              <td>
                <div style="font-weight:700; font-size:0.86rem; color:var(--navy);">
                  {{ getQuizAttemptsUsed(q) }} of {{ getQuizMaxAttempts(q) }} Attempt(s)
                </div>
                <small
                  :style="canAttemptQuiz(q) ? 'color:#0369a1; font-size:0.75rem; font-weight:600;' : 'color:#b91c1c; font-size:0.75rem; font-weight:600;'"
                >
                  {{ canAttemptQuiz(q) ? `${getQuizAttemptsRemaining(q)} safety net retake(s) left` : 'All pool attempts used' }}
                </small>
              </td>
              <td>
                <div v-if="getQuizSummary(q)">
                  <template v-if="getQuizSummary(q)!.has_finalized_score !== false">
                    <Badge :type="getQuizSummary(q)!.is_passed ? 'approved' : 'denied'">
                      Best: {{ getQuizSummary(q)!.final_score }} / {{ q.max_score || 100 }} pts
                    </Badge>
                    <span style="font-size:0.75rem; color:var(--muted); margin-left:6px;">
                      {{ getQuizSummary(q)!.is_passed ? 'Passed' : 'Below Passing' }}
                    </span>
                    <small
                      v-if="getQuizSummary(q)!.has_pending_review"
                      style="display:block; margin-top:3px; color:#b45309; font-weight:600; font-size:0.74rem;"
                    >
                      + Latest attempt awaiting tutor approval
                    </small>
                  </template>
                  <template v-else>
                    <Badge type="pending">
                      Pending Tutor Review
                    </Badge>
                    <small style="display:block; margin-top:3px; color:#b45309; font-size:0.74rem; font-weight:600;">
                      AI pre-assessed &middot; awaiting instructor release
                    </small>
                  </template>
                </div>
                <span v-else style="color:var(--muted); font-size:0.85rem;">Not Taken</span>
              </td>
              <td>
                <button
                  type="button"
                  class="btn btn-sm"
                  :class="canAttemptQuiz(q) ? 'btn-primary' : 'btn-secondary'"
                  @click="openQuizModal(q)"
                >
                  <Icon :name="canAttemptQuiz(q) ? 'check' : 'eye'" size="14" />
                  {{ !getQuizSummary(q) ? 'Start Attempt #1' : (canAttemptQuiz(q) ? `Take Attempt #${getQuizAttemptsUsed(q) + 1} (${getQuizAttemptsRemaining(q)} left)` : 'View Results & History') }}
                </button>
              </td>
            </tr>
            <tr v-if="quizzesList.length === 0">
              <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No active quizzes in this course.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Assignment Dropboxes Section -->
    <section id="dropboxes-section" class="panel" style="margin-top:1.5rem; scroll-margin-top:85px;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Assignment &amp; Capstone Dropboxes</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Submit repository links, lab reports, and capstone deliverables for instructor review and grading.</p>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Assignment Title</th>
              <th>Due Date</th>
              <th>Max Score</th>
              <th>Submission Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="a in assignmentsList" :key="a.id">
              <td>
                <strong>{{ a.title }}</strong>
                <p v-if="a.instructions" style="margin:4px 0 0; font-size:0.8rem; color:var(--muted); max-width:420px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                  {{ a.instructions }}
                </p>
              </td>
              <td>
                <span style="font-size:0.85rem; color:var(--navy);">
                  {{ a.due_at || a.due_date ? new Date(a.due_at || a.due_date!).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : 'Flexible Deadline' }}
                </span>
              </td>
              <td>{{ a.max_score || a.max_points || 100 }} pts</td>
              <td>
                <div v-if="props.mySubmissions?.[a.id]">
                  <Badge :type="props.mySubmissions[a.id].score !== null ? 'approved' : 'new'">
                    {{ props.mySubmissions[a.id].score !== null ? `Graded: ${props.mySubmissions[a.id].score} pts` : 'Submitted' }}
                  </Badge>
                  <div v-if="props.mySubmissions[a.id].github_url" style="font-size:0.75rem; margin-top:2px;">
                    <a :href="props.mySubmissions[a.id].github_url" target="_blank" rel="noopener noreferrer" style="color:var(--blue);">
                      Repository Link &rarr;
                    </a>
                  </div>
                </div>
                <span v-else style="color:var(--muted); font-size:0.85rem;">Pending Deliverable</span>
              </td>
              <td>
                <button
                  type="button"
                  class="btn btn-sm"
                  :class="props.mySubmissions?.[a.id] ? 'btn-secondary' : 'btn-primary'"
                  @click="openAssignmentModal(a)"
                >
                  <Icon :name="props.mySubmissions?.[a.id] ? 'edit' : 'upload'" size="14" />
                  {{ props.mySubmissions?.[a.id] ? 'Update Submission' : 'Submit Deliverable' }}
                </button>
              </td>
            </tr>
            <tr v-if="assignmentsList.length === 0">
              <td colspan="5" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No active assignment dropboxes in this course.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- ======================================================== -->
    <!-- STUDENT LESSON, DRIVE MATERIAL PREVIEW & YOUTUBE MODAL -->
    <!-- ======================================================== -->
    <Modal
      :show="showLessonModal"
      :title="selectedLesson?.title || 'Lesson Details'"
      max-width="860px"
      @close="closeLessonModal"
    >
      <div v-if="selectedLesson" style="display:flex; flex-direction:column; gap:1rem;">
        <!-- Embedded Responsive 16:9 YouTube / Video Player -->
        <div
          v-if="selectedLesson.embed_url || getYoutubeEmbedUrl(selectedLesson.video_url)"
          style="position:relative; padding-bottom:56.25%; height:0; overflow:hidden; border-radius:10px; background:#000; box-shadow:0 4px 14px rgba(0,0,0,0.15);"
        >
          <iframe
            :src="selectedLesson.embed_url || getYoutubeEmbedUrl(selectedLesson.video_url) || ''"
            :title="selectedLesson.title"
            style="position:absolute; top:0; left:0; width:100%; height:100%; border:0;"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen
          />
        </div>

        <!-- Offsite Streaming & YouTube Direct Link Bar -->
        <div
          v-if="selectedLesson.video_url"
          style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding:0.5rem 0.75rem; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;"
        >
          <div style="font-size:0.78rem; color:var(--muted); display:inline-flex; align-items:center; gap:6px;">
            <Icon name="video" size="14" style="color:var(--blue);" />
            Offsite YouTube Stream &middot; Zero academy server bandwidth consumed
          </div>

          <a
            :href="selectedLesson.direct_video_url || getYoutubeDirectUrl(selectedLesson.video_url) || selectedLesson.video_url"
            target="_blank"
            rel="noopener noreferrer"
            class="btn btn-secondary btn-sm"
            style="color:#dc2626; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px; font-size:0.78rem;"
          >
            <Icon name="youtube" size="14" /> Watch on YouTube <Icon name="external-link" size="11" />
          </a>
        </div>

        <!-- Embedded On-Site Google Drive Material Preview (PDF / DOCX / PPTX) -->
        <div
          v-if="getDrivePreviewUrl(selectedLesson)"
          style="border:1px solid #cbd5e1; border-radius:10px; overflow:hidden; background:#f8fafc;"
        >
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:0.65rem 1rem; background:#eff6ff; border-bottom:1px solid #bfdbfe;">
            <div style="display:flex; align-items:center; gap:6px; font-size:0.84rem; font-weight:700; color:#1e40af;">
              <Icon name="eye" size="15" />
              On-Site Material Preview &middot; {{ selectedLesson.attachment_original_name || getDriveKindLabel(selectedLesson) }}
            </div>
            <a
              :href="`/lms/lessons/${selectedLesson.id}/attachment`"
              target="_blank"
              rel="noopener noreferrer"
              class="btn btn-primary btn-sm"
              style="font-size:0.78rem; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px;"
            >
              <Icon name="download" size="13" /> Download Material
            </a>
          </div>
          <iframe
            :src="getDrivePreviewUrl(selectedLesson) || ''"
            :title="selectedLesson.attachment_original_name || selectedLesson.title"
            style="width:100%; height:520px; border:0; display:block; background:#fff;"
            allow="autoplay"
          />
        </div>

        <!-- Instructional Notes / Content Body -->
        <div v-if="selectedLesson.content_body" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:1rem;">
          <h4 style="margin:0 0 0.5rem; font-size:0.9rem; color:var(--navy); font-weight:700;">Lesson Notes &amp; Instructions</h4>
          <p style="margin:0; font-size:0.88rem; color:#334155; line-height:1.55; white-space:pre-wrap;">{{ selectedLesson.content_body }}</p>
        </div>

        <!-- Downloadable Legacy Local Attachment File (if present) -->
        <div v-if="selectedLesson.attachment_path" style="display:flex; align-items:center; justify-content:space-between; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:0.75rem 1rem;">
          <div style="display:flex; align-items:center; gap:8px; color:#166534; font-size:0.85rem; font-weight:600;">
            <Icon name="paperclip" size="16" />
            {{ selectedLesson.attachment_original_name || 'Downloadable Lesson Materials' }}
          </div>
          <a
            :href="`/lms/lessons/${selectedLesson.id}/attachment`"
            class="btn btn-secondary btn-sm"
            style="color:#16a34a; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px;"
          >
            <Icon name="download" size="14" /> Download File
          </a>
        </div>

        <!-- Modal Footer -->
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-top:0.5rem; padding-top:0.75rem; border-top:1px solid #e2e8f0;">
          <span style="font-size:0.78rem; color:var(--muted);">
            Course materials are open-access for preview and download anytime. Progress is tracked via quizzes &amp; assignments.
          </span>

          <button type="button" class="btn btn-secondary btn-sm" @click="closeLessonModal">
            Close
          </button>
        </div>
      </div>
    </Modal>

    <!-- ======================================================== -->
    <!-- ASSIGNMENT SUBMISSION MODAL -->
    <!-- ======================================================== -->
    <Modal
      :show="showAssignmentModal"
      :title="`Assignment Submission: ${selectedAssignment?.title || ''}`"
      max-width="680px"
      @close="closeAssignmentModal"
    >
      <div v-if="selectedAssignment" style="display:flex; flex-direction:column; gap:1.25rem;">
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:1rem;">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
            <strong style="color:var(--navy);">Assignment Instructions</strong>
            <span style="font-size:0.8rem; color:var(--muted);">Max: {{ selectedAssignment.max_score || selectedAssignment.max_points || 100 }} pts</span>
          </div>
          <p style="margin:0; font-size:0.88rem; color:#475569; line-height:1.5; white-space:pre-wrap;">
            {{ selectedAssignment.instructions || 'Review the assignment requirements and upload your code or deliverables below.' }}
          </p>
        </div>

        <div v-if="props.mySubmissions?.[selectedAssignment.id]" style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:0.85rem 1rem;">
          <div style="font-weight:700; color:#166534; font-size:0.88rem; display:flex; align-items:center; gap:6px;">
            <Icon name="check-circle" size="16" /> Current Submission on File
          </div>
          <div v-if="props.mySubmissions[selectedAssignment.id].score !== null" style="margin-top:4px; font-size:0.85rem; color:#15803d;">
            Grade: <strong>{{ props.mySubmissions[selectedAssignment.id].score }} pts</strong>
            <span v-if="props.mySubmissions[selectedAssignment.id].feedback"> &middot; Feedback: {{ props.mySubmissions[selectedAssignment.id].feedback }}</span>
          </div>
        </div>

        <form @submit.prevent="submitAssignmentDeliverable" style="display:flex; flex-direction:column; gap:1rem;">
          <div>
            <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:4px;">
              GitHub / Code Repository URL
            </label>
            <input
              v-model="assignmentRepoUrl"
              type="url"
              placeholder="https://github.com/your-username/repo-name"
              style="width:100%; padding:0.6rem 0.85rem; border:1px solid var(--line); border-radius:8px; font-size:0.9rem;"
            />
          </div>

          <div>
            <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:4px;">
              Submission Notes / Summary
            </label>
            <textarea
              v-model="assignmentText"
              rows="3"
              placeholder="Describe your solution, challenges encountered, or test steps..."
              style="width:100%; padding:0.6rem 0.85rem; border:1px solid var(--line); border-radius:8px; font-size:0.9rem; resize:vertical;"
            />
          </div>

          <div>
            <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:4px;">
              Upload Deliverable File (.zip, .pdf, .py, .js, .sql)
            </label>
            <input
              type="file"
              accept=".pdf,.zip,.doc,.docx,.txt,.md,.png,.jpg,.jpeg,.py,.js,.php,.sql"
              @change="handleFileUpload"
              style="width:100%; font-size:0.88rem;"
            />
          </div>

          <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:0.5rem; padding-top:0.75rem; border-top:1px solid #e2e8f0;">
            <button type="button" class="btn btn-secondary" @click="closeAssignmentModal">
              Cancel
            </button>
            <button
              type="submit"
              class="btn btn-primary"
              :disabled="isSubmittingAssignment"
              style="display:inline-flex; align-items:center; gap:6px;"
            >
              <Icon name="upload" size="14" />
              {{ isSubmittingAssignment ? 'Submitting...' : 'Upload & Submit Deliverable' }}
            </button>
          </div>
        </form>
      </div>
    </Modal>

    <!-- ======================================================== -->
    <!-- QUIZ TAKING & ATTEMPT MODAL -->
    <!-- ======================================================== -->
    <Modal
      :show="showQuizModal"
      :title="selectedQuiz?.title || 'Course Quiz'"
      max-width="720px"
      @close="closeQuizModal"
    >
      <div v-if="selectedQuiz" style="display:flex; flex-direction:column; gap:1.25rem;">
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:1rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
          <div>
            <div style="font-weight:700; color:var(--navy);">{{ selectedQuiz.title }}</div>
            <p v-if="selectedQuiz.description" style="margin:2px 0 0; font-size:0.82rem; color:var(--muted);">{{ selectedQuiz.description }}</p>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700; font-size:0.8rem; padding:4px 8px; border-radius:6px;">
              <Icon name="clock" size="13" style="margin-right:2px; vertical-align:-1px;" /> {{ selectedQuiz.time_limit_minutes }} mins
            </span>
            <span class="badge" style="background:#f0fdf4; color:#15803d; font-weight:700; font-size:0.8rem; padding:4px 8px; border-radius:6px;">
              Pass: {{ selectedQuiz.passing_score }}%
            </span>
            <span
              class="badge"
              :style="canAttemptQuiz(selectedQuiz) ? 'background:#eff6ff; color:#1d4ed8; font-weight:700; font-size:0.8rem; padding:4px 8px; border-radius:6px;' : 'background:#fef2f2; color:#b91c1c; font-weight:700; font-size:0.8rem; padding:4px 8px; border-radius:6px;'"
            >
              Attempts: {{ getQuizAttemptsUsed(selectedQuiz) }} / {{ getQuizMaxAttempts(selectedQuiz) }}
            </span>
          </div>
        </div>

        <div
          v-if="getQuizSummary(selectedQuiz)"
          :style="getQuizSummary(selectedQuiz)!.has_finalized_score === false ? 'background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:0.85rem 1rem;' : 'background:#ecfdf5; border:1px solid #a7f3d0; border-radius:8px; padding:0.85rem 1rem;'"
        >
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px;">
            <div
              v-if="getQuizSummary(selectedQuiz)!.has_finalized_score !== false"
              style="font-weight:700; color:#065f46; font-size:0.88rem;"
            >
              Best Score Recorded (Gradebook): {{ getQuizSummary(selectedQuiz)!.final_score }} / {{ selectedQuiz.max_score || 100 }} pts
              ({{ getQuizSummary(selectedQuiz)!.is_passed ? 'Passing' : 'Below Passing' }})
            </div>
            <div v-else style="font-weight:700; color:#92400e; font-size:0.88rem;">
              Submitted &middot; Pending Instructor Approval of AI Draft Marks
            </div>
            <span
              :style="getQuizSummary(selectedQuiz)!.has_finalized_score === false ? 'font-size:0.8rem; font-weight:700; color:#b45309;' : 'font-size:0.8rem; font-weight:700; color:#047857;'"
            >
              {{ canAttemptQuiz(selectedQuiz) ? `${getQuizAttemptsRemaining(selectedQuiz)} attempt(s) remaining` : 'All attempts used' }}
            </span>
          </div>

          <div
            v-if="getQuizSummary(selectedQuiz)!.attempts?.length"
            style="margin-top:0.65rem; display:flex; flex-direction:column; gap:8px; border-top:1px solid rgba(15, 23, 42, 0.1); padding-top:0.6rem;"
          >
            <div
              v-for="rec in getQuizSummary(selectedQuiz)!.attempts"
              :key="rec.id"
              style="background:rgba(255,255,255,0.75); border:1px solid rgba(15, 23, 42, 0.08); border-radius:6px; padding:0.55rem 0.75rem; font-size:0.8rem; color:#1e293b;"
            >
              <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px;">
                <span>
                  <strong>Attempt #{{ rec.attempt_number }}</strong>
                  <span v-if="rec.submitted_at" style="color:#64748b; margin-left:6px;">&middot; {{ rec.submitted_at }}</span>
                </span>
                <span v-if="rec.is_pending_review" style="color:#b45309; font-weight:700;">
                  Pending Tutor Approval
                </span>
                <span v-else style="color:#065f46;">
                  <strong>{{ rec.final_score }} / {{ rec.max_score || selectedQuiz.max_score || 100 }} pts</strong>
                  <span v-if="rec.status === 'overridden'" style="margin-left:4px; font-weight:600;">(Reviewed)</span>
                </span>
              </div>

              <div v-if="!rec.is_pending_review && rec.tutor_feedback" style="margin-top:4px; font-size:0.78rem; color:#334155;">
                <strong>Feedback:</strong> {{ rec.tutor_feedback }}
              </div>

              <details v-if="!rec.is_pending_review && rec.breakdown && rec.breakdown.length > 0" style="margin-top:6px;">
                <summary style="cursor:pointer; font-weight:700; color:#0284c7; font-size:0.76rem;">
                  View Per-Question Breakdown &amp; Explanations ({{ rec.breakdown.length }})
                </summary>
                <div style="margin-top:6px; display:flex; flex-direction:column; gap:6px;">
                  <div
                    v-for="(bRow, bIdx) in rec.breakdown"
                    :key="bIdx"
                    style="padding:6px 8px; background:#fff; border:1px solid #e2e8f0; border-radius:6px; font-size:0.76rem;"
                  >
                    <div style="display:flex; justify-content:space-between; gap:8px; font-weight:700; color:#0f172a;">
                      <span>Q{{ Number(bIdx) + 1 }}: {{ bRow.question_text }}</span>
                      <span style="white-space:nowrap;">{{ bRow.points_awarded }} / {{ bRow.max_points }} pts</span>
                    </div>
                    <div style="margin-top:2px; color:#475569;">
                      Your answer: <code>{{ bRow.student_answer || '(blank)' }}</code>
                    </div>
                    <div v-if="bRow.feedback" style="margin-top:3px; color:#0369a1;">
                      {{ bRow.feedback }}
                    </div>
                  </div>
                </div>
              </details>
            </div>
          </div>
        </div>

        <div
          v-if="!canAttemptQuiz(selectedQuiz)"
          style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:1rem; color:#991b1b; font-size:0.88rem;"
        >
          You have completed all <strong>{{ getQuizMaxAttempts(selectedQuiz) }}</strong> allowed attempt(s) for this quiz.
          <span v-if="getQuizSummary(selectedQuiz)?.has_finalized_score === false">
            Your submission is currently awaiting instructor review and approval before your score is published to your gradebook.
          </span>
          <span v-else>
            Your highest finalized score (<strong>{{ getQuizSummary(selectedQuiz)?.final_score ?? 0 }} pts</strong>) is synced to your gradebook. Contact your instructor if an extra retake is needed.
          </span>
        </div>

        <!-- Live Countdown & Warning Banner on the quiz interface showing remaining time for today's attempt -->
        <div
          v-if="canAttemptQuiz(selectedQuiz)"
          class="quiz-live-timer-banner"
          :class="{
            'banner-normal': !isTimerWarning && !isTimerCritical && !isTimerExpired,
            'banner-warning': isTimerWarning,
            'banner-critical': isTimerCritical || isTimerExpired
          }"
        >
          <div class="timer-banner-inner">
            <div class="timer-pool-status">
              <div class="pool-badge-row">
                <span class="pool-tag">
                  Attempt #{{ currentAttemptNumber }} of {{ getQuizMaxAttempts(selectedQuiz) }}
                </span>
                <span class="pool-retakes">
                  <Icon name="shield" size="13" />
                  {{ attemptsLeftAfterThis > 0 ? `${attemptsLeftAfterThis} retake safety net(s) left in pool` : 'Final attempt in pool' }}
                </span>
              </div>
              <div class="pool-desc">
                <span v-if="isTimerCritical" class="text-pulse-danger">
                  🚨 Final 60 seconds! Answers will auto-submit when the countdown reaches 00:00.
                </span>
                <span v-else-if="isTimerWarning" class="text-warning-bold">
                  ⚠️ Under 5 minutes remaining! Please review and finalize your answers.
                </span>
                <span v-else>
                  Timed session: Once started, you have {{ selectedQuiz.time_limit_minutes }} minutes to complete this attempt.
                </span>
              </div>
            </div>

            <div class="timer-clock-display" :class="{ 'pulse-clock': isTimerCritical }">
              <div class="clock-label">
                <Icon name="clock" size="13" /> Remaining Time
              </div>
              <div class="clock-time">
                {{ formattedQuizCountdown }}
              </div>
              <div class="clock-meter">
                <div class="meter-bar" :style="{ width: `${quizTimerPercentRemaining}%` }" />
              </div>
            </div>
          </div>
        </div>

        <form v-if="canAttemptQuiz(selectedQuiz)" @submit.prevent="submitQuizAttempt()" style="display:flex; flex-direction:column; gap:1.25rem;">
          <div
            v-for="(qn, qIdx) in (selectedQuiz.questions || [])"
            :key="qn.id"
            style="background:#fff; border:1px solid var(--line); border-radius:8px; padding:1rem;"
          >
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; margin-bottom:0.75rem;">
              <strong style="color:var(--navy); font-size:0.92rem;">
                Question {{ qIdx + 1 }}: {{ qn.prompt }}
              </strong>
              <span style="font-size:0.75rem; color:var(--muted); background:#f1f5f9; padding:2px 6px; border-radius:4px; font-weight:600; white-space:nowrap;">
                {{ qn.points || 1 }} pt{{ (qn.points || 1) > 1 ? 's' : '' }}
              </span>
            </div>

            <!-- Multiple Choice Options -->
            <div v-if="parseOptions(qn.options).length > 0" style="display:flex; flex-direction:column; gap:8px;">
              <label
                v-for="(opt, optIdx) in parseOptions(qn.options)"
                :key="optIdx"
                style="display:flex; align-items:center; gap:8px; padding:8px 12px; border-radius:6px; border:1px solid #e2e8f0; cursor:pointer; font-size:0.88rem; transition:background 0.15s ease;"
                :style="quizAnswers[qn.id] === opt ? 'background:#eff6ff; border-color:#93c5fd; font-weight:600;' : 'background:#fafafa;'"
              >
                <input
                  v-model="quizAnswers[qn.id]"
                  type="radio"
                  :name="`qn_${qn.id}`"
                  :value="opt"
                />
                <span>{{ opt }}</span>
              </label>
            </div>

            <!-- Short Answer / Free Text -->
            <div v-else>
              <textarea
                v-model="quizAnswers[qn.id]"
                rows="2"
                placeholder="Type your answer here..."
                style="width:100%; padding:0.6rem 0.85rem; border:1px solid var(--line); border-radius:6px; font-size:0.88rem;"
              />
            </div>
          </div>

          <div v-if="!selectedQuiz.questions || selectedQuiz.questions.length === 0" style="padding:1.5rem; text-align:center; color:var(--muted); background:#f8fafc; border-radius:8px;">
            No questions currently configured for this quiz assessment.
          </div>

          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-top:0.5rem; padding-top:0.75rem; border-top:1px solid #e2e8f0;">
            <button type="button" class="btn btn-secondary" @click="closeQuizModal">
              Cancel
            </button>
            <button
              type="submit"
              class="btn btn-primary"
              :disabled="isSubmittingQuiz || !selectedQuiz.questions || selectedQuiz.questions.length === 0"
              style="display:inline-flex; align-items:center; gap:6px;"
            >
              <Icon name="check" size="14" />
              {{ isSubmittingQuiz ? 'Grading Attempt...' : `Submit Attempt #${getQuizAttemptsUsed(selectedQuiz) + 1} of ${getQuizMaxAttempts(selectedQuiz)}` }}
            </button>
          </div>
        </form>
        <div v-else style="display:flex; justify-content:flex-end; padding-top:0.5rem; border-top:1px solid #e2e8f0;">
          <button type="button" class="btn btn-secondary" @click="closeQuizModal">
            Close
          </button>
        </div>
      </div>
    </Modal>
  </PortalLayout>
</template>

<style scoped>
.quiz-live-timer-banner {
  border-radius: 12px;
  padding: 1rem 1.25rem;
  transition: all 0.25s ease;
  border: 1px solid transparent;
  margin-bottom: 0.5rem;
}

.quiz-live-timer-banner.banner-normal {
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
  color: #f8fafc;
  border-color: #334155;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18);
}

.quiz-live-timer-banner.banner-warning {
  background: linear-gradient(135deg, #78350f 0%, #92400e 100%);
  color: #fef3c7;
  border-color: #f59e0b;
  box-shadow: 0 4px 14px rgba(180, 83, 9, 0.25);
}

.quiz-live-timer-banner.banner-critical {
  background: linear-gradient(135deg, #7f1d1d 0%, #991b1b 100%);
  color: #fee2e2;
  border-color: #ef4444;
  box-shadow: 0 4px 16px rgba(220, 38, 38, 0.35);
  animation: bannerPulse 1.5s infinite ease-in-out;
}

.timer-banner-inner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
}

.timer-pool-status {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.pool-badge-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.pool-tag {
  background: rgba(255, 255, 255, 0.16);
  color: #ffffff;
  font-weight: 800;
  font-size: 0.8rem;
  padding: 0.2rem 0.6rem;
  border-radius: 6px;
  letter-spacing: 0.02em;
}

.pool-retakes {
  font-size: 0.78rem;
  font-weight: 700;
  color: #93c5fd;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.banner-warning .pool-retakes {
  color: #fde68a;
}

.banner-critical .pool-retakes {
  color: #fca5a5;
}

.pool-desc {
  font-size: 0.82rem;
  color: rgba(255, 255, 255, 0.85);
}

.text-warning-bold {
  color: #fef08a;
  font-weight: 700;
}

.text-pulse-danger {
  color: #ffffff;
  font-weight: 800;
}

.timer-clock-display {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  min-width: 140px;
}

.clock-label {
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  opacity: 0.85;
  display: flex;
  align-items: center;
  gap: 4px;
}

.clock-time {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 1.85rem;
  font-weight: 900;
  letter-spacing: 0.05em;
  line-height: 1.1;
  color: #ffffff;
}

.clock-meter {
  width: 100%;
  height: 4px;
  background: rgba(255, 255, 255, 0.2);
  border-radius: 999px;
  overflow: hidden;
  margin-top: 4px;
}

.meter-bar {
  height: 100%;
  background: #38bdf8;
  border-radius: 999px;
  transition: width 1s linear;
}

.banner-warning .meter-bar {
  background: #facc15;
}

.banner-critical .meter-bar {
  background: #f87171;
}

@keyframes bannerPulse {
  0%, 100% {
    box-shadow: 0 4px 16px rgba(220, 38, 38, 0.35);
  }
  50% {
    box-shadow: 0 4px 22px rgba(239, 68, 68, 0.65);
  }
}

@keyframes clockPulseAnim {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
}

.pulse-clock .clock-time {
  animation: clockPulseAnim 1s infinite ease-in-out;
  color: #fee2e2;
}

@media (max-width: 640px) {
  .timer-banner-inner {
    flex-direction: column;
    align-items: flex-start;
  }

  .timer-clock-display {
    align-items: flex-start;
    width: 100%;
  }
}
</style>

