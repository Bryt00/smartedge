<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import Modal from '@/Components/Modal.vue';

interface LessonData {
  id: number;
  title: string;
  item_type: 'lecture_notes' | 'video_stream' | 'resource_link';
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
  estimated_minutes: number;
  duration_minutes?: number;
  sort_order?: number;
}

interface ModuleData {
  id: number;
  week_number: number;
  title: string;
  summary?: string | null;
  is_published: boolean;
  lessons: LessonData[];
}

interface QuizQuestionData {
  id: number;
  question_type: 'multiple_choice' | 'true_false' | 'short_answer';
  question_text: string;
  options_json?: string[] | null;
  accepted_answers: string;
  is_case_sensitive?: boolean;
  points: number;
  explanation?: string | null;
}

interface QuizData {
  id: number;
  title: string;
  description?: string | null;
  time_limit_minutes: number;
  max_attempts?: number;
  max_score: number;
  due_at?: string | null;
  allow_late: boolean;
  is_published: boolean;
  assessment_id?: number | null;
  questions?: QuizQuestionData[];
}

interface CourseData {
  id: number;
  code: string;
  title: string;
  modules?: ModuleData[];
  lms_quizzes?: QuizData[];
  lmsQuizzes?: QuizData[];
  assessments?: Array<{ id: number; title: string; weight_percent?: number }>;
  modules_count?: number;
  quizzes_count?: number;
  assignments_count?: number;
}

interface SubmissionItem {
  id: number;
  student_name: string;
  student_number?: string;
  assignment_id?: number;
  assignment_title: string;
  assignment_instructions?: string | null;
  max_score?: number;
  submission_text?: string | null;
  github_url?: string;
  file_path?: string | null;
  original_filename?: string | null;
  is_late?: boolean;
  submitted_at: string;
  grade?: number | null;
  feedback?: string | null;
  ai_suggested_score?: number | null;
  ai_suggested_feedback?: string | null;
  ai_model_used?: string | null;
}

interface QuizBreakdownRow {
  question_id: number;
  question_type: string;
  question_text?: string;
  accepted_answers?: string;
  student_answer: string;
  is_correct: boolean;
  points_awarded: number;
  deterministic_points?: number;
  ai_points_recommended?: number;
  max_points: number;
  ai_feedback?: string | null;
  ai_confidence?: number;
  grading_source?: string;
}

interface QuizAttemptItem {
  id: number;
  lms_quiz_id?: number;
  student_name: string;
  student_number?: string;
  quiz_title: string;
  attempt_number?: number;
  max_attempts?: number;
  score: number;
  auto_score?: number;
  ai_suggested_score?: number | null;
  ai_review_status?: string;
  ai_feedback_summary?: string | null;
  ai_model_used?: string | null;
  max_score?: number;
  status?: string;
  is_late?: boolean;
  tutor_feedback?: string | null;
  grading_breakdown?: QuizBreakdownRow[];
  completed_at: string;
  can_retake?: boolean;
}

interface GeneratedQuestionDraft {
  question_type: 'multiple_choice' | 'true_false' | 'short_answer';
  question_text: string;
  options_raw: string;
  accepted_answers: string;
  points: number;
  explanation: string;
}

const props = defineProps<{
  course: CourseData;
  submissions?: SubmissionItem[];
  quizAttempts?: QuizAttemptItem[];
  totalLessons?: number;
  aiStatus?: {
    provider?: string;
    enabled: boolean;
    configured: boolean;
    model: string;
    draftMode: boolean;
  };
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const quizzesList = computed<QuizData[]>(() => {
  return (props.course.lms_quizzes || props.course.lmsQuizzes || []) as QuizData[];
});

const stats = computed(() => [
  {
    icon: 'book',
    value: props.course.modules?.length ?? (props.course.modules_count || 0),
    label: 'Curriculum Modules',
    subtext: `${props.totalLessons || 0} Learning Materials`,
    type: 'approved' as const,
  },
  {
    icon: 'clock',
    value: quizzesList.value.length,
    label: 'Time-Bound Quizzes',
    subtext: `${props.quizAttempts?.length || 0} Recorded Attempts`,
    type: 'new' as const,
  },
  {
    icon: 'folder',
    value: props.submissions?.length || 0,
    label: 'Dropbox Deliverables',
    subtext: 'Student Repositories',
    type: 'pending' as const,
  },
  {
    icon: 'message-square',
    value: 'Active',
    label: 'Course Forum',
    subtext: 'Moderation Enabled',
    type: 'approved' as const,
  },
]);

// --- CREATE LEARNING MATERIAL (LESSON) ---
const showAddLessonModal = ref(false);
const addLessonForm = useForm({
  week_number: 1,
  module_title: '',
  lesson_title: '',
  item_type: 'lecture_notes',
  content_body: '',
  video_url: '',
  drive_url: '',
  material_label: '',
  estimated_minutes: 45,
  attachment_file: null as File | null,
});

function openAddLessonModal(module?: ModuleData) {
  if (module) {
    addLessonForm.week_number = module.week_number;
    addLessonForm.module_title = module.title;
  } else {
    addLessonForm.week_number = ((props.course.modules?.length || 0) + 1);
    addLessonForm.module_title = `Week ${addLessonForm.week_number} Module`;
  }
  addLessonForm.lesson_title = '';
  addLessonForm.item_type = 'lecture_notes';
  addLessonForm.content_body = '';
  addLessonForm.video_url = '';
  addLessonForm.drive_url = '';
  addLessonForm.material_label = '';
  addLessonForm.estimated_minutes = 45;
  addLessonForm.attachment_file = null;
  showAddLessonModal.value = true;
}

function handleAddFile(e: Event) {
  const target = e.target as HTMLInputElement;
  if (target.files && target.files[0]) {
    addLessonForm.attachment_file = target.files[0];
  }
}

function submitAddLesson() {
  addLessonForm.post(`/instructor/courses/${props.course.code}/lessons`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      showAddLessonModal.value = false;
      addLessonForm.reset();
    },
  });
}

// --- EDIT LEARNING MATERIAL (LESSON) ---
const showEditLessonModal = ref(false);
const editingLessonId = ref<number | null>(null);
const editLessonForm = useForm({
  _method: 'put',
  title: '',
  item_type: 'lecture_notes',
  content_body: '',
  video_url: '',
  drive_url: '',
  material_label: '',
  estimated_minutes: 45,
  attachment_file: null as File | null,
});

function openEditLessonModal(lesson: LessonData) {
  editingLessonId.value = lesson.id;
  editLessonForm.title = lesson.title;
  editLessonForm.item_type = lesson.item_type;
  editLessonForm.content_body = lesson.content_body || '';
  editLessonForm.video_url = lesson.video_url || '';
  editLessonForm.drive_url = lesson.drive_url || '';
  editLessonForm.material_label = lesson.attachment_original_name || '';
  editLessonForm.estimated_minutes = lesson.estimated_minutes || 45;
  editLessonForm.attachment_file = null;
  showEditLessonModal.value = true;
}

function handleEditFile(e: Event) {
  const target = e.target as HTMLInputElement;
  if (target.files && target.files[0]) {
    editLessonForm.attachment_file = target.files[0];
  }
}

function submitEditLesson() {
  if (!editingLessonId.value) return;
  editLessonForm.post(`/instructor/lms/lessons/${editingLessonId.value}`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      showEditLessonModal.value = false;
      editingLessonId.value = null;
      editLessonForm.reset();
    },
  });
}

// --- DELETE LEARNING MATERIAL ---
function deleteLesson(lesson: LessonData) {
  if (confirm(`Are you sure you want to delete lesson "${lesson.title}"? This will synchronize enrolled student progress.`)) {
    router.delete(`/instructor/lms/lessons/${lesson.id}`, { preserveScroll: true });
  }
}

// --- TOGGLE MODULE PUBLISHED ---
function toggleModulePublish(moduleId: number) {
  router.post(`/instructor/lms/modules/${moduleId}/toggle-publish`, {}, { preserveScroll: true });
}

// --- RESET QUIZ ATTEMPT ---
function resetQuizAttempt(attemptId: number) {
  if (confirm('Grant retake permission? This will archive the previous attempt and allow the student to retake the quiz.')) {
    router.post(`/instructor/lms/quiz-attempts/${attemptId}/reset`, {}, { preserveScroll: true });
  }
}

// --- HELPER FOR MATERIAL TYPE ---
function getItemTypeLabel(type: string): string {
  switch (type) {
    case 'video_stream':
      return 'Video Lecture';
    case 'resource_link':
      return 'Reference Resource';
    default:
      return 'Lecture Notes';
  }
}

function getItemTypeIcon(type: string): string {
  switch (type) {
    case 'video_stream':
      return 'video';
    case 'resource_link':
      return 'link';
    default:
      return 'file-text';
  }
}

// --- YOUTUBE & RESOURCE PRESERVATION HELPERS ---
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

const addModalYoutubeId = computed(() => extractYoutubeId(addLessonForm.video_url));
const addModalEmbedUrl = computed(() => getYoutubeEmbedUrl(addLessonForm.video_url));

const editModalYoutubeId = computed(() => extractYoutubeId(editLessonForm.video_url));
const editModalEmbedUrl = computed(() => getYoutubeEmbedUrl(editLessonForm.video_url));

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

function getDrivePreviewUrl(lesson: LessonData | null): string | null {
  if (!lesson) return null;
  return lesson.drive_preview_url || parseGoogleDriveMeta(lesson.drive_url)?.previewUrl || null;
}

function hasDriveMaterial(lesson: LessonData | null): boolean {
  if (!lesson) return false;
  return Boolean(lesson.drive_url || lesson.drive_preview_url || lesson.is_google_drive);
}

function hasMaterialAttachment(lesson: LessonData | null): boolean {
  if (!lesson) return false;
  return Boolean(lesson.attachment_path || hasDriveMaterial(lesson));
}

function getDriveKindLabel(lesson: LessonData | null): string {
  const kind = lesson?.drive_kind || parseGoogleDriveMeta(lesson?.drive_url)?.kind || 'file';
  if (kind === 'document') return 'Google Doc / DOCX';
  if (kind === 'presentation') return 'Google Slides / PPTX';
  if (kind === 'spreadsheets') return 'Google Sheet / XLSX';
  return 'Google Drive Material';
}

const addModalDriveMeta = computed(() => parseGoogleDriveMeta(addLessonForm.drive_url));
const editModalDriveMeta = computed(() => parseGoogleDriveMeta(editLessonForm.drive_url));

// Video & Material In-Browser Preview Modal State
const activePreviewLesson = ref<LessonData | null>(null);
const showVideoPreviewModal = ref(false);

function openVideoPreviewModal(lesson: LessonData) {
  activePreviewLesson.value = lesson;
  showVideoPreviewModal.value = true;
}

function closeVideoPreviewModal() {
  showVideoPreviewModal.value = false;
  activePreviewLesson.value = null;
}

// --- TIME-BOUND QUIZZES & ATTEMPT LIMITS CRUD ---
const showQuizModal = ref(false);
const quizModalMode = ref<'create' | 'edit'>('create');
const editingQuizId = ref<number | null>(null);
const quizForm = useForm({
  action_type: 'create_quiz',
  title: '',
  description: '',
  time_limit_minutes: 30,
  max_attempts: 3,
  max_score: 100,
  due_at: '',
  allow_late: true,
  is_published: true,
  assessment_id: '' as string | number,
});

function defaultDueAtInput(): string {
  const d = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000);
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

function formatDueAtForInput(iso?: string | null): string {
  if (!iso) return defaultDueAtInput();
  const parsed = new Date(iso);
  if (Number.isNaN(parsed.getTime())) return defaultDueAtInput();
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${parsed.getFullYear()}-${pad(parsed.getMonth() + 1)}-${pad(parsed.getDate())}T${pad(parsed.getHours())}:${pad(parsed.getMinutes())}`;
}

function openCreateQuizModal() {
  quizModalMode.value = 'create';
  editingQuizId.value = null;
  quizForm.action_type = 'create_quiz';
  quizForm.title = '';
  quizForm.description = '';
  quizForm.time_limit_minutes = 30;
  quizForm.max_attempts = 3;
  quizForm.max_score = 100;
  quizForm.due_at = defaultDueAtInput();
  quizForm.allow_late = true;
  quizForm.is_published = true;
  quizForm.assessment_id = '';
  showQuizModal.value = true;
}

function openEditQuizModal(quiz: QuizData) {
  quizModalMode.value = 'edit';
  editingQuizId.value = quiz.id;
  quizForm.title = quiz.title;
  quizForm.description = quiz.description || '';
  quizForm.time_limit_minutes = quiz.time_limit_minutes || 30;
  quizForm.max_attempts = Math.max(1, Number(quiz.max_attempts || 1));
  quizForm.max_score = Number(quiz.max_score || 100);
  quizForm.due_at = formatDueAtForInput(quiz.due_at);
  quizForm.allow_late = Boolean(quiz.allow_late);
  quizForm.is_published = Boolean(quiz.is_published ?? true);
  quizForm.assessment_id = quiz.assessment_id || '';
  showQuizModal.value = true;
}

function submitQuizForm() {
  if (quizModalMode.value === 'create') {
    quizForm.action_type = 'create_quiz';
    quizForm.post(`/instructor/courses/${props.course.code}/quizzes`, {
      preserveScroll: true,
      onSuccess: () => {
        showQuizModal.value = false;
      },
    });
  } else if (editingQuizId.value) {
    quizForm.put(`/instructor/lms/quizzes/${editingQuizId.value}`, {
      preserveScroll: true,
      onSuccess: () => {
        showQuizModal.value = false;
        editingQuizId.value = null;
      },
    });
  }
}

function deleteQuiz(quiz: QuizData) {
  if (confirm(`Delete quiz "${quiz.title}" and all its recorded attempts?`)) {
    router.delete(`/instructor/lms/quizzes/${quiz.id}`, { preserveScroll: true });
  }
}

// --- QUIZ QUESTION BANK CRUD ---
const expandedQuizIds = ref<Record<number, boolean>>({});
function toggleQuizQuestions(quizId: number) {
  expandedQuizIds.value[quizId] = !expandedQuizIds.value[quizId];
}

const showAddQuestionModal = ref(false);
const activeQuestionQuiz = ref<QuizData | null>(null);
const questionForm = useForm({
  action_type: 'add_question',
  lms_quiz_id: 0,
  question_type: 'multiple_choice' as 'multiple_choice' | 'true_false' | 'short_answer',
  question_text: '',
  options_raw: '',
  accepted_answers: '',
  is_case_sensitive: false,
  points: 10,
  explanation: '',
});

function openAddQuestionModal(quiz: QuizData) {
  activeQuestionQuiz.value = quiz;
  questionForm.action_type = 'add_question';
  questionForm.lms_quiz_id = quiz.id;
  questionForm.question_type = 'multiple_choice';
  questionForm.question_text = '';
  questionForm.options_raw = '';
  questionForm.accepted_answers = '';
  questionForm.is_case_sensitive = false;
  questionForm.points = 10;
  questionForm.explanation = '';
  showAddQuestionModal.value = true;
}

function submitQuestionForm() {
  questionForm.action_type = 'add_question';
  questionForm.post(`/instructor/courses/${props.course.code}/quizzes`, {
    preserveScroll: true,
    onSuccess: () => {
      showAddQuestionModal.value = false;
      if (activeQuestionQuiz.value) {
        expandedQuizIds.value[activeQuestionQuiz.value.id] = true;
      }
    },
  });
}

function deleteQuizQuestion(questionId: number) {
  if (confirm('Remove this question from the quiz bank?')) {
    router.delete(`/instructor/lms/quiz-questions/${questionId}`, { preserveScroll: true });
  }
}

// --- INSPECT, APPROVE AI DRAFT, OR OVERRIDE QUIZ ATTEMPT SCORE ---
const showOverrideModal = ref(false);
const overrideAttemptTarget = ref<QuizAttemptItem | null>(null);
const editableBreakdownPoints = ref<Record<number, number>>({});
const regradingAttemptAi = ref(false);
const regradeAiError = ref('');

const overrideForm = useForm({
  override_score: 0,
  approved_score: 0,
  tutor_feedback: '',
  question_points: {} as Record<number, number>,
});

const allLessonsFlat = computed(() => {
  const list: Array<{ id: number; label: string }> = [];
  for (const mod of props.course.modules || []) {
    for (const les of mod.lessons || []) {
      list.push({ id: les.id, label: `Week ${mod.week_number}: ${les.title}` });
    }
  }
  return list;
});

function getCsrfToken(): string {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function openOverrideModal(att: QuizAttemptItem) {
  overrideAttemptTarget.value = {
    ...att,
    grading_breakdown: (att.grading_breakdown || []).map((r) => ({ ...r })),
  };
  regradeAiError.value = '';

  const isPendingAi = att.ai_review_status === 'pending_tutor_approval';
  const defaultScore = isPendingAi && att.ai_suggested_score !== null && att.ai_suggested_score !== undefined
    ? Number(att.ai_suggested_score)
    : Number(att.score || 0);

  overrideForm.override_score = defaultScore;
  overrideForm.approved_score = defaultScore;
  overrideForm.tutor_feedback = att.tutor_feedback || att.ai_feedback_summary || '';

  const qMap: Record<number, number> = {};
  for (const row of att.grading_breakdown || []) {
    const recPts = isPendingAi && row.ai_points_recommended !== undefined
      ? Number(row.ai_points_recommended)
      : Number(row.points_awarded ?? 0);
    qMap[row.question_id] = recPts;
  }
  editableBreakdownPoints.value = qMap;
  showOverrideModal.value = true;
}

function recalculateTotalFromBreakdown() {
  if (!overrideAttemptTarget.value) return;
  const rows = overrideAttemptTarget.value.grading_breakdown || [];
  if (rows.length === 0) return;

  let totalMax = 0;
  let totalEarned = 0;
  for (const r of rows) {
    const maxP = Number(r.max_points || 0);
    const curP = Math.max(0, Math.min(maxP, Number(editableBreakdownPoints.value[r.question_id] ?? 0)));
    editableBreakdownPoints.value[r.question_id] = curP;
    totalMax += maxP;
    totalEarned += curP;
  }

  if (totalMax > 0) {
    const quizMax = Number(overrideAttemptTarget.value.max_score || 100);
    const normalized = Math.round(((totalEarned / totalMax) * quizMax) * 100) / 100;
    overrideForm.override_score = normalized;
    overrideForm.approved_score = normalized;
  }
}

function approveAiDraftQuick(att: QuizAttemptItem) {
  const recScore = att.ai_suggested_score !== null && att.ai_suggested_score !== undefined
    ? Number(att.ai_suggested_score)
    : Number(att.score || 0);

  router.post(
    `/instructor/lms/quiz-attempts/${att.id}/approve-ai`,
    {
      approved_score: recScore,
      tutor_feedback: att.tutor_feedback || att.ai_feedback_summary || '',
    },
    { preserveScroll: true }
  );
}

const aiProviderLabel = computed(() => 'Google Gemini');

async function regradeAttemptWithAi() {
  if (!overrideAttemptTarget.value) return;
  regradingAttemptAi.value = true;
  regradeAiError.value = '';
  try {
    const res = await fetch(`/instructor/lms/quiz-attempts/${overrideAttemptTarget.value.id}/regrade-ai`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: JSON.stringify({}),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      regradeAiError.value = data.message || `Unable to run ${aiProviderLabel.value} AI evaluation.`;
      return;
    }

    overrideAttemptTarget.value.ai_suggested_score = Number(data.ai_suggested_score ?? 0);
    overrideAttemptTarget.value.ai_feedback_summary = data.ai_feedback_summary || '';
    overrideAttemptTarget.value.ai_model_used = data.ai_model_used || '';
    overrideAttemptTarget.value.ai_review_status = 'pending_tutor_approval';
    overrideAttemptTarget.value.grading_breakdown = data.grading_breakdown || [];

    overrideForm.override_score = Number(data.ai_suggested_score ?? 0);
    overrideForm.approved_score = Number(data.ai_suggested_score ?? 0);
    if (data.ai_feedback_summary) {
      overrideForm.tutor_feedback = data.ai_feedback_summary;
    }

    const qMap: Record<number, number> = {};
    for (const row of (data.grading_breakdown || []) as QuizBreakdownRow[]) {
      qMap[row.question_id] = Number(row.ai_points_recommended ?? row.points_awarded ?? 0);
    }
    editableBreakdownPoints.value = qMap;
  } catch {
    regradeAiError.value = `Network error while contacting ${aiProviderLabel.value} AI endpoint.`;
  } finally {
    regradingAttemptAi.value = false;
  }
}

function submitOverrideForm() {
  if (!overrideAttemptTarget.value) return;
  overrideForm.approved_score = Number(overrideForm.override_score);
  overrideForm.question_points = { ...editableBreakdownPoints.value };

  overrideForm.post(`/instructor/lms/quiz-attempts/${overrideAttemptTarget.value.id}/approve-ai`, {
    preserveScroll: true,
    onSuccess: () => {
      showOverrideModal.value = false;
      overrideAttemptTarget.value = null;
    },
  });
}

// --- AI QUESTION BANK GENERATOR ---
const showAiGeneratorModal = ref(false);
const aiTargetQuiz = ref<QuizData | null>(null);
const generatingAiQuestions = ref(false);
const aiGenError = ref('');
const aiGenModelUsed = ref('');
const generatedDraftQuestions = ref<GeneratedQuestionDraft[]>([]);

const aiGenParams = ref({
  topic: '',
  lesson_id: '' as number | '',
  source_notes: '',
  count: 5,
  question_type_mix: 'mixed' as 'mixed' | 'multiple_choice' | 'short_answer' | 'true_false',
  difficulty: 'intermediate' as 'foundational' | 'intermediate' | 'advanced',
  points_per_question: 10,
});

const bulkSaveQuestionsForm = useForm({
  action_type: 'bulk_add_questions',
  lms_quiz_id: 0,
  questions: [] as GeneratedQuestionDraft[],
});

function openAiGeneratorModal(quiz: QuizData) {
  aiTargetQuiz.value = quiz;
  aiGenParams.value.topic = quiz.title;
  aiGenParams.value.lesson_id = '';
  aiGenParams.value.source_notes = quiz.description || '';
  aiGenParams.value.count = 5;
  aiGenParams.value.question_type_mix = 'mixed';
  aiGenParams.value.difficulty = 'intermediate';
  aiGenParams.value.points_per_question = 10;
  aiGenError.value = '';
  aiGenModelUsed.value = '';
  generatedDraftQuestions.value = [];
  showAiGeneratorModal.value = true;
}

async function runAiQuestionGenerator() {
  if (!aiTargetQuiz.value) return;
  generatingAiQuestions.value = true;
  aiGenError.value = '';
  try {
    const res = await fetch(`/instructor/courses/${props.course.code}/quizzes/${aiTargetQuiz.value.id}/ai-generate-questions`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: JSON.stringify({
        topic: aiGenParams.value.topic,
        lesson_id: aiGenParams.value.lesson_id || null,
        source_notes: aiGenParams.value.source_notes,
        count: aiGenParams.value.count,
        question_type_mix: aiGenParams.value.question_type_mix,
        difficulty: aiGenParams.value.difficulty,
        points_per_question: aiGenParams.value.points_per_question,
      }),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      aiGenError.value = data.message || `Failed to generate questions via ${aiProviderLabel.value} AI.`;
      return;
    }
    aiGenModelUsed.value = data.model || '';
    generatedDraftQuestions.value = (data.questions || []).map((q: any) => ({
      question_type: q.question_type || 'multiple_choice',
      question_text: q.question_text || '',
      options_raw: q.options_raw || '',
      accepted_answers: q.accepted_answers || '',
      points: Number(q.points || aiGenParams.value.points_per_question || 10),
      explanation: q.explanation || '',
    }));
  } catch {
    aiGenError.value = 'Network error while generating questions.';
  } finally {
    generatingAiQuestions.value = false;
  }
}

function removeGeneratedDraftQuestion(idx: number) {
  generatedDraftQuestions.value.splice(idx, 1);
}

function saveGeneratedQuestionsToQuiz() {
  if (!aiTargetQuiz.value || generatedDraftQuestions.value.length === 0) return;
  const quizId = aiTargetQuiz.value.id;
  bulkSaveQuestionsForm.action_type = 'bulk_add_questions';
  bulkSaveQuestionsForm.lms_quiz_id = quizId;
  bulkSaveQuestionsForm.questions = generatedDraftQuestions.value;

  bulkSaveQuestionsForm.post(`/instructor/courses/${props.course.code}/quizzes`, {
    preserveScroll: true,
    onSuccess: () => {
      showAiGeneratorModal.value = false;
      generatedDraftQuestions.value = [];
      expandedQuizIds.value[quizId] = true;
    },
  });
}

// --- ASSIGNMENT SUBMISSION GRADING & AI ASSIST ---
const showGradeSubmissionModal = ref(false);
const activeSubmissionTarget = ref<SubmissionItem | null>(null);
const generatingAssignmentAi = ref(false);
const assignmentAiError = ref('');
const assignmentAiStrengths = ref<string[]>([]);
const assignmentAiImprovements = ref<string[]>([]);

const gradeSubmissionForm = useForm({
  score: 0,
  tutor_feedback: '',
});

function openGradeSubmissionModal(sub: SubmissionItem) {
  activeSubmissionTarget.value = sub;
  assignmentAiError.value = '';
  assignmentAiStrengths.value = [];
  assignmentAiImprovements.value = [];

  if (sub.grade !== null && sub.grade !== undefined) {
    gradeSubmissionForm.score = Number(sub.grade);
    gradeSubmissionForm.tutor_feedback = sub.feedback || '';
  } else if (sub.ai_suggested_score !== null && sub.ai_suggested_score !== undefined) {
    gradeSubmissionForm.score = Number(sub.ai_suggested_score);
    gradeSubmissionForm.tutor_feedback = sub.ai_suggested_feedback || '';
  } else {
    gradeSubmissionForm.score = Number(sub.max_score || 100);
    gradeSubmissionForm.tutor_feedback = '';
  }

  showGradeSubmissionModal.value = true;
}

async function runAiAssignmentAssist() {
  if (!activeSubmissionTarget.value) return;
  generatingAssignmentAi.value = true;
  assignmentAiError.value = '';
  try {
    const res = await fetch(`/instructor/lms/submissions/${activeSubmissionTarget.value.id}/ai-assist`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: JSON.stringify({}),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      assignmentAiError.value = data.message || `Unable to generate ${aiProviderLabel.value} AI grading draft.`;
      return;
    }
    gradeSubmissionForm.score = Number(data.suggested_score ?? 0);
    gradeSubmissionForm.tutor_feedback = data.suggested_feedback || '';
    assignmentAiStrengths.value = data.strengths || [];
    assignmentAiImprovements.value = data.improvements || [];
    activeSubmissionTarget.value.ai_suggested_score = Number(data.suggested_score ?? 0);
    activeSubmissionTarget.value.ai_suggested_feedback = data.suggested_feedback || '';
    activeSubmissionTarget.value.ai_model_used = data.model || '';
  } catch {
    assignmentAiError.value = `Network error while requesting ${aiProviderLabel.value} AI grading assist.`;
  } finally {
    generatingAssignmentAi.value = false;
  }
}

function submitGradeSubmissionForm() {
  if (!activeSubmissionTarget.value) return;
  gradeSubmissionForm.post(`/instructor/lms/submissions/${activeSubmissionTarget.value.id}/grade`, {
    preserveScroll: true,
    onSuccess: () => {
      showGradeSubmissionModal.value = false;
      activeSubmissionTarget.value = null;
    },
  });
}

// --- BULK EXCEL (.XLSX) GRADEBOOK TEMPLATE & UPLOAD ---
const showCourseExcelModal = ref(false);
const courseExcelForm = useForm<{
  grade_file: File | null;
}>({
  grade_file: null,
});

function openCourseExcelModal() {
  courseExcelForm.grade_file = null;
  showCourseExcelModal.value = true;
}

function onCourseExcelFileSelected(e: Event) {
  const input = e.target as HTMLInputElement;
  courseExcelForm.grade_file = input.files?.[0] || null;
}

function submitCourseExcelImport() {
  if (!courseExcelForm.grade_file) return;
  courseExcelForm.post(`/instructor/courses/${props.course.code}/import-grades`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      showCourseExcelModal.value = false;
      courseExcelForm.grade_file = null;
    },
  });
}
</script>

<template>
  <PortalLayout :title="`LMS Studio &middot; ${props.course.code}`">
    <Head :title="`Tutor LMS Studio: ${props.course.code} | SmartEdge Tech Academy`" />

    <FlashAlert :flash="props.flash" />

    <!-- Hero Banner -->
    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.92),rgba(9,35,69,.78)),url('/assets/images/web-development-2026.webp');"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Tutor LMS Studio &middot; {{ props.course.code }}</span>
        <h2>Manage {{ props.course.code }}: {{ props.course.title }}</h2>
        <p>Publish weekly lab modules, upload supplemental lecture slides and starter code repositories, inspect student quiz attempts, grant retakes, and grade assignment deliverables.</p>
      </div>
      <div class="btn-row">
        <Link class="btn btn-secondary" href="/instructor">
          &larr; Back to Instructor Dashboard
        </Link>
        <button type="button" class="btn btn-primary" @click="openAddLessonModal()">
          <Icon name="plus-circle" style="margin-right:6px;" /> + Add Learning Material
        </button>
        <button type="button" class="btn btn-secondary" @click="openCreateQuizModal()">
          <Icon name="clock" style="margin-right:6px;" /> + Create Quiz
        </button>
        <button type="button" class="btn btn-secondary" @click="openCourseExcelModal()">
          <Icon name="download" style="margin-right:6px;" /> Excel Gradebook (.xlsx)
        </button>
        <Link class="btn btn-secondary" :href="`/student/courses/${props.course.code}`">
          <Icon name="eye" style="margin-right:6px;" /> Preview Student Classroom
        </Link>
      </div>
    </div>

    <StatGrid :stats="stats" />

    <!-- AI Studio Status Ribbon -->
    <div
      style="margin-top:1rem; padding:0.75rem 1.15rem; border-radius:12px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;"
      :style="props.aiStatus?.configured && props.aiStatus?.enabled
        ? 'background:linear-gradient(90deg, #eff6ff 0%, #f0fdf4 100%); border:1px solid #bfdbfe;'
        : 'background:#fffbeb; border:1px solid #fde68a;'"
    >
      <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; font-size:0.84rem;">
        <span
          style="font-weight:800; padding:3px 9px; border-radius:999px; font-size:0.74rem;"
          :style="props.aiStatus?.configured && props.aiStatus?.enabled ? 'background:#0f172a; color:#38bdf8;' : 'background:#92400e; color:#fff;'"
        >
          GOOGLE GEMINI AI ENGINE
        </span>
        <span v-if="props.aiStatus?.configured && props.aiStatus?.enabled" style="color:#1e293b;">
          Active (<code>{{ props.aiStatus.model }}</code>) &middot; Hybrid MCQ + Short-Answer Partial Credit &middot;
          <strong>{{ props.aiStatus.draftMode ? 'Draft Mode (Tutor Approval Required Before Release)' : 'Auto-Publish Active' }}</strong>
        </span>
        <span v-else style="color:#92400e; font-weight:600;">
          Gemini API key not set yet — add your AIza... key in Institutional Settings → Academic &amp; Grading (or GEMINI_API_KEY in .env) to activate AI marking &amp; question generation.
        </span>
      </div>
    </div>

    <!-- ======================================================== -->
    <!-- SECTION 1: CURRICULUM MODULES & LEARNING MATERIALS (CRUD) -->
    <!-- ======================================================== -->
    <section class="panel" style="margin-top:1.5rem;">
      <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Curriculum Modules &amp; Learning Materials</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Manage weekly syllabus content, instructional lecture notes, video streams, and downloadable lab files.</p>
        </div>
        <div>
          <button type="button" class="btn btn-primary" @click="openAddLessonModal()">
            <Icon name="plus-circle" size="14" style="margin-right:6px;" /> Add Learning Material
          </button>
        </div>
      </div>

      <div class="modules-container" style="display:flex; flex-direction:column; gap:1.25rem; margin-top:1rem;">
        <div
          v-for="module in (props.course.modules || [])"
          :key="module.id"
          class="module-card"
          style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; overflow:hidden;"
        >
          <!-- Module Header -->
          <div
            class="module-header"
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; padding:1rem 1.25rem; background:#ffffff; border-bottom:1px solid #e2e8f0;"
          >
            <div>
              <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:0.76rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; color:var(--blue);">
                  Week {{ module.week_number }}
                </span>
                <Badge :type="module.is_published ? 'approved' : 'pending'">
                  {{ module.is_published ? 'Published' : 'Draft (Hidden)' }}
                </Badge>
                <span style="font-size:0.78rem; color:var(--muted); font-weight:600;">
                  ({{ module.lessons?.length || 0 }} materials)
                </span>
              </div>
              <h4 style="color:var(--navy); font-weight:800; margin:0.25rem 0 0; font-size:1.05rem;">
                {{ module.title }}
              </h4>
            </div>

            <div style="display:flex; gap:8px; align-items:center;">
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                :title="module.is_published ? 'Hide module from students' : 'Publish module to students'"
                @click="toggleModulePublish(module.id)"
              >
                <Icon :name="module.is_published ? 'eye-off' : 'eye'" size="14" style="margin-right:4px;" />
                {{ module.is_published ? 'Unpublish (Draft)' : 'Publish Module' }}
              </button>
              <button
                type="button"
                class="btn btn-primary btn-sm"
                @click="openAddLessonModal(module)"
              >
                <Icon name="plus" size="14" style="margin-right:4px;" /> Add Material
              </button>
            </div>
          </div>

          <!-- Module Lessons List -->
          <div style="padding:0.75rem 1.25rem;">
            <div
              v-if="!module.lessons || module.lessons.length === 0"
              style="text-align:center; padding:1.5rem; color:var(--muted); font-size:0.88rem;"
            >
              No learning materials published in this week unit yet. Click "Add Material" to upload notes or slides.
            </div>

            <div v-else style="display:flex; flex-direction:column; gap:0.65rem;">
              <div
                v-for="lesson in module.lessons"
                :key="lesson.id"
                class="lesson-row"
                style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; padding:0.85rem 1rem; background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; transition:border-color 0.15s ease;"
              >
                <div style="display:flex; align-items:center; gap:12px; flex:1; min-width:260px;">
                  <div
                    style="width:36px; height:36px; border-radius:8px; background:rgba(2,132,199,0.08); color:#0284c7; display:flex; align-items:center; justify-content:center; flex-shrink:0;"
                  >
                    <Icon :name="getItemTypeIcon(lesson.item_type)" size="18" />
                  </div>
                  <div>
                    <div style="font-weight:700; color:var(--navy); font-size:0.95rem;">
                      {{ lesson.title }}
                    </div>
                    <div style="display:flex; align-items:center; gap:8px; margin-top:3px; flex-wrap:wrap;">
                      <span class="badge" style="background:#f1f5f9; color:#475569; font-size:0.72rem; padding:2px 6px; border-radius:4px; font-weight:600;">
                        {{ getItemTypeLabel(lesson.item_type) }}
                      </span>
                      <span style="font-size:0.78rem; color:var(--muted);">
                        <Icon name="clock" size="12" style="margin-right:2px; vertical-align:-1px;" />
                        {{ lesson.estimated_minutes }} mins
                      </span>

                      <!-- Video Stream Indicator -->
                      <span
                        v-if="lesson.is_youtube || extractYoutubeId(lesson.video_url)"
                        class="badge"
                        style="background:#fee2e2; color:#b91c1c; font-size:0.72rem; padding:2px 7px; border-radius:4px; font-weight:700; display:inline-flex; align-items:center; gap:4px;"
                      >
                        <Icon name="youtube" size="13" /> YouTube Video
                      </span>
                      <span
                        v-else-if="lesson.video_url"
                        class="badge"
                        style="background:#f1f5f9; color:#0284c7; font-size:0.72rem; padding:2px 7px; border-radius:4px; font-weight:700; display:inline-flex; align-items:center; gap:4px;"
                      >
                        <Icon name="video" size="13" /> Video Stream
                      </span>

                      <!-- Google Drive Material Indicator -->
                      <span
                        v-if="hasDriveMaterial(lesson)"
                        class="badge"
                        style="background:#eff6ff; color:#1d4ed8; font-size:0.72rem; padding:2px 7px; border-radius:4px; font-weight:700; display:inline-flex; align-items:center; gap:4px;"
                      >
                        <Icon name="file-text" size="12" /> {{ getDriveKindLabel(lesson) }}
                      </span>

                      <!-- Downloadable Material / Attachment link -->
                      <a
                        v-if="hasMaterialAttachment(lesson)"
                        :href="`/lms/lessons/${lesson.id}/attachment`"
                        :target="hasDriveMaterial(lesson) && !lesson.attachment_path ? '_blank' : undefined"
                        :rel="hasDriveMaterial(lesson) && !lesson.attachment_path ? 'noopener noreferrer' : undefined"
                        class="download-pill"
                        style="display:inline-flex; align-items:center; gap:4px; font-size:0.78rem; color:#16a34a; font-weight:700; text-decoration:none; background:#f0fdf4; border:1px solid #bbf7d0; padding:2px 8px; border-radius:6px;"
                      >
                        <Icon name="download" size="12" />
                        {{ lesson.attachment_original_name || (hasDriveMaterial(lesson) ? 'Download Drive Material' : 'Download Slide/Lab') }}
                      </a>
                    </div>
                  </div>
                </div>

                <!-- Action Controls (Preview Material, Play Video, Watch YouTube, Edit & Delete) -->
                <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                  <button
                    v-if="hasDriveMaterial(lesson)"
                    type="button"
                    class="btn btn-primary btn-sm"
                    style="font-size:0.75rem; font-weight:700; display:inline-flex; align-items:center; gap:4px;"
                    title="Preview Google Drive material in-browser"
                    @click="openVideoPreviewModal(lesson)"
                  >
                    <Icon name="eye" size="13" /> Preview Material
                  </button>

                  <button
                    v-if="lesson.video_url"
                    type="button"
                    class="btn btn-secondary btn-sm"
                    style="font-size:0.75rem; font-weight:700; color:var(--navy); display:inline-flex; align-items:center; gap:4px;"
                    title="Play embedded in preview modal"
                    @click="openVideoPreviewModal(lesson)"
                  >
                    <Icon name="video" size="13" /> Play In-Browser
                  </button>

                  <a
                    v-if="lesson.video_url"
                    :href="lesson.direct_video_url || getYoutubeDirectUrl(lesson.video_url) || lesson.video_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-secondary btn-sm"
                    style="font-size:0.75rem; font-weight:700; color:#dc2626; display:inline-flex; align-items:center; gap:4px; text-decoration:none;"
                    title="Open directly on YouTube"
                  >
                    <Icon name="youtube" size="13" /> YouTube <Icon name="external-link" size="11" />
                  </a>

                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    title="Edit learning material"
                    @click="openEditLessonModal(lesson)"
                  >
                    <Icon name="edit" size="13" style="margin-right:4px;" /> Edit
                  </button>
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    style="color:#dc2626;"
                    title="Delete learning material"
                    @click="deleteLesson(lesson)"
                  >
                    <Icon name="x" size="13" style="margin-right:4px;" /> Delete
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div
          v-if="!props.course.modules || props.course.modules.length === 0"
          style="text-align:center; padding:3rem 1.5rem; background:#ffffff; border:1px dashed #cbd5e1; border-radius:14px; color:var(--muted);"
        >
          <Icon name="book" size="32" style="opacity:0.5; margin-bottom:0.75rem;" />
          <h4 style="color:var(--navy); font-weight:800; margin:0 0 0.5rem;">No Modules Initialized Yet</h4>
          <p style="margin:0 0 1rem; font-size:0.9rem;">Start structuring this course syllabus by adding your first learning unit and materials.</p>
          <button type="button" class="btn btn-primary" @click="openAddLessonModal()">
            + Create Week 1 Learning Material
          </button>
        </div>
      </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 2: ASSIGNMENT SUBMISSIONS & GRADING QUEUE -->
    <!-- ======================================================== -->
    <section class="panel" style="margin-top:1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Assignment Dropbox Deliverables &amp; Grading</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Inspect GitHub repositories and file uploads, and publish grades.</p>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Student</th>
              <th>Assignment</th>
              <th>Deliverable &amp; Attachments</th>
              <th>Submitted</th>
              <th>Grade Status</th>
              <th>Tutor Controls</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="sub in (props.submissions || [])" :key="sub.id">
              <td>
                <strong>{{ sub.student_name }}</strong>
                <small v-if="sub.student_number" style="display:block; color:var(--muted); font-size:0.75rem;">{{ sub.student_number }}</small>
              </td>
              <td>
                <strong>{{ sub.assignment_title }}</strong>
                <small style="display:block; color:var(--muted); font-size:0.75rem;">Max {{ sub.max_score || 100 }} pts</small>
              </td>
              <td>
                <div style="display:flex; flex-direction:column; gap:4px; font-size:0.82rem;">
                  <a v-if="sub.github_url" :href="sub.github_url" target="_blank" rel="noopener noreferrer" style="color:var(--blue); font-weight:700;">
                    <Icon name="external-link" size="13" style="margin-right:4px;" /> View GitHub Repo
                  </a>
                  <a v-if="sub.file_path" :href="`/lms/submissions/${sub.id}/download`" style="color:#15803d; font-weight:700;">
                    <Icon name="download" size="13" style="margin-right:4px;" /> {{ sub.original_filename || 'Download File' }}
                  </a>
                  <span v-if="sub.submission_text" style="color:#475569; max-width:260px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                    "{{ sub.submission_text }}"
                  </span>
                  <span v-if="!sub.github_url && !sub.file_path && !sub.submission_text" style="color:var(--muted);">No attachment</span>
                </div>
              </td>
              <td>
                <small style="color:var(--muted);">{{ sub.submitted_at }}</small>
                <span v-if="sub.is_late" class="badge badge-denied" style="margin-left:4px; font-size:0.7rem;">Late</span>
              </td>
              <td>
                <span v-if="sub.grade !== undefined && sub.grade !== null" class="badge badge-approved">
                  Finalized: {{ sub.grade }} / {{ sub.max_score || 100 }} pts
                </span>
                <span
                  v-else-if="sub.ai_suggested_score !== undefined && sub.ai_suggested_score !== null"
                  class="badge"
                  style="background:#fef3c7; color:#92400e; font-weight:700; padding:3px 8px; border-radius:6px; font-size:0.75rem;"
                >
                  AI Draft: {{ sub.ai_suggested_score }} / {{ sub.max_score || 100 }} pts
                </span>
                <span v-else class="badge badge-pending">Ungraded</span>
              </td>
              <td>
                <button
                  type="button"
                  class="btn btn-primary btn-sm"
                  @click="openGradeSubmissionModal(sub)"
                >
                  <Icon name="zap" size="13" style="margin-right:4px;" /> Review &amp; Grade (AI Assist)
                </button>
              </td>
            </tr>
            <tr v-if="!props.submissions || props.submissions.length === 0">
              <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No assignment deliverables submitted yet.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 3: TIME-BOUND QUIZZES, ATTEMPT LIMITS & QUESTIONS -->
    <!-- ======================================================== -->
    <section class="panel" style="margin-top:1.5rem;">
      <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Time-Bound Quizzes, Attempt Limits &amp; Question Bank</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Configure allowed attempt counts per quiz (highest score syncs to gradebook) and author auto-graded questions.</p>
        </div>
        <button type="button" class="btn btn-primary" @click="openCreateQuizModal()">
          <Icon name="plus-circle" size="14" style="margin-right:6px;" /> + Create Quiz
        </button>
      </div>

      <div style="display:flex; flex-direction:column; gap:1rem; margin-top:1rem;">
        <div
          v-for="qz in quizzesList"
          :key="qz.id"
          style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:1rem 1.25rem;"
        >
          <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.75rem;">
            <div>
              <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <strong style="color:var(--navy); font-size:1.02rem;">{{ qz.title }}</strong>
                <Badge :type="qz.is_published ? 'approved' : 'pending'">
                  {{ qz.is_published ? 'Published' : 'Draft' }}
                </Badge>
                <span class="badge" style="background:#eff6ff; color:#1d4ed8; font-size:0.75rem; font-weight:700; padding:2px 8px; border-radius:4px;">
                  {{ Math.max(1, Number(qz.max_attempts || 1)) }} Attempt{{ Math.max(1, Number(qz.max_attempts || 1)) > 1 ? 's' : '' }} Allowed
                </span>
                <span class="badge" style="background:#e0f2fe; color:#0369a1; font-size:0.75rem; font-weight:700; padding:2px 8px; border-radius:4px;">
                  {{ qz.time_limit_minutes }} mins &middot; {{ qz.max_score }} pts
                </span>
                <span class="badge" style="background:#f1f5f9; color:#475569; font-size:0.75rem; font-weight:600; padding:2px 8px; border-radius:4px;">
                  {{ qz.questions?.length || 0 }} Question{{ (qz.questions?.length || 0) === 1 ? '' : 's' }}
                </span>
              </div>
              <p v-if="qz.description" style="margin:0.35rem 0 0; font-size:0.84rem; color:var(--muted);">
                {{ qz.description }}
              </p>
            </div>

            <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                @click="toggleQuizQuestions(qz.id)"
              >
                <Icon :name="expandedQuizIds[qz.id] ? 'eye-off' : 'eye'" size="13" style="margin-right:4px;" />
                {{ expandedQuizIds[qz.id] ? 'Hide Questions' : `Questions (${qz.questions?.length || 0})` }}
              </button>
              <button
                type="button"
                class="btn btn-primary btn-sm"
                @click="openAddQuestionModal(qz)"
              >
                <Icon name="plus" size="13" style="margin-right:4px;" /> Add Question
              </button>
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                style="background:#eff6ff; border-color:#93c5fd; color:#1d4ed8; font-weight:700;"
                @click="openAiGeneratorModal(qz)"
              >
                <Icon name="zap" size="13" style="margin-right:4px;" /> AI Generate Questions
              </button>
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                @click="openEditQuizModal(qz)"
              >
                <Icon name="edit" size="13" style="margin-right:4px;" /> Edit Settings
              </button>
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                style="color:#dc2626;"
                @click="deleteQuiz(qz)"
              >
                <Icon name="x" size="13" style="margin-right:4px;" /> Delete
              </button>
            </div>
          </div>

          <!-- Expanded Questions List -->
          <div
            v-if="expandedQuizIds[qz.id]"
            style="margin-top:0.85rem; padding-top:0.85rem; border-top:1px solid #e2e8f0; display:flex; flex-direction:column; gap:8px;"
          >
            <div
              v-for="(qn, qIdx) in (qz.questions || [])"
              :key="qn.id"
              style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; padding:0.65rem 0.85rem; background:#fff; border:1px solid #e2e8f0; border-radius:8px;"
            >
              <div>
                <div style="font-size:0.86rem; font-weight:700; color:var(--navy);">
                  Q{{ qIdx + 1 }}. {{ qn.question_text }}
                </div>
                <div style="font-size:0.78rem; color:var(--muted); margin-top:2px;">
                  Type: <strong>{{ qn.question_type }}</strong> &middot; Points: <strong>{{ qn.points }}</strong> &middot;
                  Accepted Answer: <code style="background:#f1f5f9; padding:1px 5px; border-radius:4px;">{{ qn.accepted_answers }}</code>
                </div>
              </div>
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                style="color:#dc2626;"
                @click="deleteQuizQuestion(qn.id)"
              >
                <Icon name="x" size="12" />
              </button>
            </div>
            <div
              v-if="!qz.questions || qz.questions.length === 0"
              style="text-align:center; padding:1rem; background:#fff; border:1px dashed #cbd5e1; border-radius:8px; font-size:0.84rem; color:var(--muted);"
            >
              No questions added to this quiz yet. Click <strong>Add Question</strong> above.
            </div>
          </div>
        </div>

        <div
          v-if="quizzesList.length === 0"
          style="text-align:center; padding:2rem; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:12px; color:var(--muted);"
        >
          No quizzes created for this course yet. Click <strong>+ Create Quiz</strong> to publish an auto-graded assessment.
        </div>
      </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 4: STUDENT QUIZ ATTEMPTS & RETAKE CONTROLS -->
    <!-- ======================================================== -->
    <section class="panel" style="margin-top:1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Student Quiz Attempts &amp; Retake Controls</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">All recorded attempts are preserved per student; highest score syncs to gradebook. Override scores or remove an attempt to grant another retake.</p>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Student</th>
              <th>Quiz Title</th>
              <th>Attempt</th>
              <th>Score</th>
              <th>Completed At</th>
              <th>Tutor Controls</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="att in (props.quizAttempts || [])" :key="att.id">
              <td>
                <strong>{{ att.student_name }}</strong>
                <small v-if="att.student_number" style="display:block; color:var(--muted); font-size:0.75rem;">{{ att.student_number }}</small>
              </td>
              <td>{{ att.quiz_title }}</td>
              <td>
                <span class="badge" style="background:#eff6ff; color:#1d4ed8; font-size:0.76rem; font-weight:700; padding:2px 8px; border-radius:4px;">
                  Attempt #{{ att.attempt_number || 1 }} / {{ att.max_attempts || 1 }}
                </span>
              </td>
              <td>
                <template v-if="att.ai_review_status === 'pending_tutor_approval'">
                  <span
                    class="badge"
                    style="background:#fef3c7; color:#92400e; border:1px solid #fcd34d; font-size:0.76rem; font-weight:800; padding:3px 8px; border-radius:6px;"
                  >
                    AI Draft: {{ att.ai_suggested_score ?? att.score }} / {{ att.max_score || 100 }} pts
                  </span>
                  <small style="display:block; margin-top:3px; color:#b45309; font-weight:600; font-size:0.73rem;">
                    Awaiting Tutor Approval (Exact baseline: {{ att.auto_score ?? att.score }} pts)
                  </small>
                </template>
                <template v-else>
                  <Badge :type="(att.max_score ? (att.score / att.max_score) * 100 >= 50 : att.score >= 50) ? 'approved' : 'denied'">
                    {{ att.score }} / {{ att.max_score || 100 }} pts
                  </Badge>
                  <small v-if="att.ai_review_status === 'approved'" style="margin-left:6px; color:#15803d; font-weight:700;">(AI Approved)</small>
                  <small v-else-if="att.status === 'overridden' || att.ai_review_status === 'adjusted'" style="margin-left:6px; color:#0369a1; font-weight:600;">(Reviewed)</small>
                </template>
              </td>
              <td><small style="color:var(--muted);">{{ att.completed_at }}</small></td>
              <td>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                  <button
                    v-if="att.ai_review_status === 'pending_tutor_approval'"
                    type="button"
                    class="btn btn-primary btn-sm"
                    style="background:#15803d; border-color:#15803d;"
                    @click="approveAiDraftQuick(att)"
                  >
                    <Icon name="check" size="13" style="margin-right:4px;" /> Approve AI Draft
                  </button>
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    @click="openOverrideModal(att)"
                  >
                    <Icon name="eye" size="13" style="margin-right:4px;" />
                    {{ att.ai_review_status === 'pending_tutor_approval' ? 'Inspect & Adjust' : 'Inspect / Override' }}
                  </button>
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    @click="resetQuizAttempt(att.id)"
                  >
                    <Icon name="refresh" size="14" style="margin-right:4px;" /> Grant Retake
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!props.quizAttempts || props.quizAttempts.length === 0">
              <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No student quiz attempts recorded yet.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- ======================================================== -->
    <!-- MODAL 1: ADD LEARNING MATERIAL / LESSON -->
    <!-- ======================================================== -->
    <Modal
      :show="showAddLessonModal"
      title="Add Learning Material / Lesson"
      max-width="640px"
      @close="showAddLessonModal = false"
    >
      <form style="display:flex; flex-direction:column; gap:1rem;" @submit.prevent="submitAddLesson">
        <div style="display:grid; grid-template-columns:120px 1fr; gap:0.75rem;">
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Week # *
            </label>
            <input
              v-model="addLessonForm.week_number"
              type="number"
              min="1"
              max="52"
              required
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
            >
          </div>
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Module / Unit Title *
            </label>
            <input
              v-model="addLessonForm.module_title"
              type="text"
              required
              placeholder="e.g. Modern UI Layouts & CSS Grid Systems"
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
            >
          </div>
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Material / Lesson Title *
          </label>
          <input
            v-model="addLessonForm.lesson_title"
            type="text"
            required
            placeholder="e.g. Lab Exercise 1.2: Grid Breakpoints & Flex Layouts"
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
          >
        </div>

        <div style="display:grid; grid-template-columns:1fr 140px; gap:0.75rem;">
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Material Type *
            </label>
            <select
              v-model="addLessonForm.item_type"
              required
              class="select"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
            >
              <option value="lecture_notes">Lecture Notes &amp; Slides</option>
              <option value="video_stream">Video Stream &amp; Screencast</option>
              <option value="resource_link">External Resource &amp; Repo</option>
            </select>
          </div>
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Est. Minutes *
            </label>
            <input
              v-model="addLessonForm.estimated_minutes"
              type="number"
              min="5"
              max="300"
              required
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
            >
          </div>
        </div>

        <!-- Resource Preservation Advisory Banner -->
        <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; padding:0.75rem 1rem; display:flex; gap:10px; align-items:flex-start;">
          <div style="color:#0284c7; flex-shrink:0; margin-top:2px;">
            <Icon name="info" size="18" />
          </div>
          <div style="font-size:0.82rem; color:#0369a1; line-height:1.45;">
            <strong style="display:block; margin-bottom:2px; color:#0c4a6e;">Institutional Resource Preservation:</strong>
            To keep academy server infrastructure lean, video lessons are not stored locally. Upload your recording to YouTube (set as <em>Unlisted</em> or <em>Public</em>) and paste the link below. The platform embeds it directly in-browser for students with zero load on local server storage or bandwidth.
          </div>
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            YouTube / Video Stream URL (Optional)
          </label>
          <input
            v-model="addLessonForm.video_url"
            type="text"
            placeholder="https://www.youtube.com/watch?v=... or https://youtu.be/..."
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
          >
          <small style="display:block; margin-top:4px; color:var(--muted); font-size:0.75rem;">
            Supports YouTube watch URLs, short youtu.be links, Shorts, and unlisted recordings.
          </small>

          <!-- Live YouTube Preview when valid URL is entered -->
          <div v-if="addModalYoutubeId" style="margin-top:0.6rem; border:1px solid #bbf7d0; background:#f0fdf4; border-radius:8px; padding:0.65rem 0.8rem;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.5rem;">
              <span style="font-size:0.78rem; font-weight:700; color:#166534; display:inline-flex; align-items:center; gap:5px;">
                <Icon name="check-circle" size="14" /> Valid YouTube Video Detected (ID: {{ addModalYoutubeId }})
              </span>
              <a
                :href="`https://www.youtube.com/watch?v=${addModalYoutubeId}`"
                target="_blank"
                rel="noopener noreferrer"
                style="font-size:0.75rem; color:#0284c7; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:3px;"
              >
                Test on YouTube <Icon name="external-link" size="12" />
              </a>
            </div>
            <div style="position:relative; padding-bottom:56.25%; height:0; overflow:hidden; border-radius:6px; background:#000;">
              <iframe
                :src="addModalEmbedUrl || ''"
                title="YouTube Video Preview"
                style="position:absolute; top:0; left:0; width:100%; height:100%; border:0;"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowfullscreen
              />
            </div>
          </div>
        </div>

        <!-- Google Drive Material Input & Live On-Site Preview -->
        <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:0.85rem 1rem; display:flex; flex-direction:column; gap:0.65rem;">
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Google Drive Material Link — PDF / DOCX / PPTX (Optional)
            </label>
            <input
              v-model="addLessonForm.drive_url"
              type="url"
              placeholder="https://drive.google.com/file/d/.../view?usp=sharing"
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff;"
            >
            <small style="display:block; margin-top:4px; color:var(--muted); font-size:0.75rem;">
              Upload your PDF, Word (.docx), or PowerPoint (.pptx) to Google Drive, set link access to <em>Anyone with the link can view</em>, and paste the link above for zero-storage on-site preview &amp; download.
            </small>
          </div>

          <div>
            <label class="field-label" style="font-weight:700; font-size:0.82rem; color:var(--navy); margin-bottom:4px; display:block;">
              Material File Name / Download Label (Optional)
            </label>
            <input
              v-model="addLessonForm.material_label"
              type="text"
              placeholder="e.g. Week 2 Lecture Slides (PPTX)"
              class="form-input"
              style="width:100%; padding:0.55rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff;"
            >
          </div>

          <div v-if="addModalDriveMeta" style="border:1px solid #bbf7d0; background:#f0fdf4; border-radius:8px; padding:0.65rem 0.8rem;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.5rem;">
              <span style="font-size:0.78rem; font-weight:700; color:#166534; display:inline-flex; align-items:center; gap:5px;">
                <Icon name="check-circle" size="14" /> Valid Google Drive Link Detected (ID: {{ addModalDriveMeta.fileId }})
              </span>
              <a
                :href="addModalDriveMeta.downloadUrl"
                target="_blank"
                rel="noopener noreferrer"
                style="font-size:0.75rem; color:#0284c7; font-weight:700; text-decoration:none;"
              >
                Test Download
              </a>
            </div>
            <iframe
              :src="addModalDriveMeta.previewUrl"
              title="Google Drive Material Preview"
              style="width:100%; height:240px; border:0; border-radius:6px; background:#fff;"
            />
          </div>
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Fallback Local File Upload / Lab Starter (Optional)
          </label>
          <input
            type="file"
            accept=".pdf,.zip,.doc,.docx,.ppt,.pptx,.txt,.md,.py,.js,.php,.sql"
            style="width:100%; padding:0.4rem; font-size:0.85rem;"
            @change="handleAddFile"
          >
          <small style="color:var(--muted); font-size:0.75rem;">Only needed if not using Google Drive above (PDF, ZIP, PPTX, DOCX, code up to 10MB)</small>
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Instructional Notes &amp; Syllabus Content
          </label>
          <textarea
            v-model="addLessonForm.content_body"
            rows="4"
            placeholder="Enter key concepts, laboratory instructions, or code snippets for this topic..."
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; font-family:inherit;"
          />
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showAddLessonModal = false">
            Cancel
          </button>
          <button type="submit" class="btn btn-primary" :disabled="addLessonForm.processing">
            {{ addLessonForm.processing ? 'Publishing...' : 'Publish Learning Material' }}
          </button>
        </div>
      </form>
    </Modal>

    <!-- ======================================================== -->
    <!-- MODAL 2: EDIT LEARNING MATERIAL / LESSON -->
    <!-- ======================================================== -->
    <Modal
      :show="showEditLessonModal"
      title="Edit Learning Material"
      max-width="640px"
      @close="showEditLessonModal = false"
    >
      <form style="display:flex; flex-direction:column; gap:1rem;" @submit.prevent="submitEditLesson">
        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Material / Lesson Title *
          </label>
          <input
            v-model="editLessonForm.title"
            type="text"
            required
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
          >
        </div>

        <div style="display:grid; grid-template-columns:1fr 140px; gap:0.75rem;">
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Material Type *
            </label>
            <select
              v-model="editLessonForm.item_type"
              required
              class="select"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
            >
              <option value="lecture_notes">Lecture Notes &amp; Slides</option>
              <option value="video_stream">Video Stream &amp; Screencast</option>
              <option value="resource_link">External Resource &amp; Repo</option>
            </select>
          </div>
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Est. Minutes *
            </label>
            <input
              v-model="editLessonForm.estimated_minutes"
              type="number"
              min="5"
              max="300"
              required
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
            >
          </div>
        </div>

        <!-- Resource Preservation Advisory Banner -->
        <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; padding:0.75rem 1rem; display:flex; gap:10px; align-items:flex-start;">
          <div style="color:#0284c7; flex-shrink:0; margin-top:2px;">
            <Icon name="info" size="18" />
          </div>
          <div style="font-size:0.82rem; color:#0369a1; line-height:1.45;">
            <strong style="display:block; margin-bottom:2px; color:#0c4a6e;">Institutional Resource Preservation:</strong>
            Video lessons are streamed directly from YouTube to conserve local academy server storage and network bandwidth.
          </div>
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            YouTube / Video Stream URL (Optional)
          </label>
          <input
            v-model="editLessonForm.video_url"
            type="text"
            placeholder="https://www.youtube.com/watch?v=... or https://youtu.be/..."
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
          >
          <small style="display:block; margin-top:4px; color:var(--muted); font-size:0.75rem;">
            Supports YouTube watch URLs, short youtu.be links, Shorts, and unlisted recordings.
          </small>

          <!-- Live YouTube Preview when valid URL is entered -->
          <div v-if="editModalYoutubeId" style="margin-top:0.6rem; border:1px solid #bbf7d0; background:#f0fdf4; border-radius:8px; padding:0.65rem 0.8rem;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.5rem;">
              <span style="font-size:0.78rem; font-weight:700; color:#166534; display:inline-flex; align-items:center; gap:5px;">
                <Icon name="check-circle" size="14" /> Valid YouTube Video Detected (ID: {{ editModalYoutubeId }})
              </span>
              <a
                :href="`https://www.youtube.com/watch?v=${editModalYoutubeId}`"
                target="_blank"
                rel="noopener noreferrer"
                style="font-size:0.75rem; color:#0284c7; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:3px;"
              >
                Test on YouTube <Icon name="external-link" size="12" />
              </a>
            </div>
            <div style="position:relative; padding-bottom:56.25%; height:0; overflow:hidden; border-radius:6px; background:#000;">
              <iframe
                :src="editModalEmbedUrl || ''"
                title="YouTube Video Preview"
                style="position:absolute; top:0; left:0; width:100%; height:100%; border:0;"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowfullscreen
              />
            </div>
          </div>
        </div>

        <!-- Google Drive Material Input & Live Preview -->
        <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:0.85rem 1rem; display:flex; flex-direction:column; gap:0.65rem;">
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Google Drive Material Link — PDF / DOCX / PPTX (Optional)
            </label>
            <input
              v-model="editLessonForm.drive_url"
              type="url"
              placeholder="https://drive.google.com/file/d/.../view?usp=sharing"
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff;"
            >
          </div>

          <div>
            <label class="field-label" style="font-weight:700; font-size:0.82rem; color:var(--navy); margin-bottom:4px; display:block;">
              Material File Name / Download Label (Optional)
            </label>
            <input
              v-model="editLessonForm.material_label"
              type="text"
              placeholder="e.g. Week 2 Lecture Slides (PPTX)"
              class="form-input"
              style="width:100%; padding:0.55rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff;"
            >
          </div>

          <div v-if="editModalDriveMeta" style="border:1px solid #bbf7d0; background:#f0fdf4; border-radius:8px; padding:0.65rem 0.8rem;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.5rem;">
              <span style="font-size:0.78rem; font-weight:700; color:#166534; display:inline-flex; align-items:center; gap:5px;">
                <Icon name="check-circle" size="14" /> Valid Google Drive Link Detected (ID: {{ editModalDriveMeta.fileId }})
              </span>
              <a
                :href="editModalDriveMeta.downloadUrl"
                target="_blank"
                rel="noopener noreferrer"
                style="font-size:0.75rem; color:#0284c7; font-weight:700; text-decoration:none;"
              >
                Test Download
              </a>
            </div>
            <iframe
              :src="editModalDriveMeta.previewUrl"
              title="Google Drive Material Preview"
              style="width:100%; height:240px; border:0; border-radius:6px; background:#fff;"
            />
          </div>
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Replace Local Fallback Attachment (Optional)
          </label>
          <input
            type="file"
            accept=".pdf,.zip,.doc,.docx,.ppt,.pptx,.txt,.md,.py,.js,.php,.sql"
            style="width:100%; padding:0.4rem; font-size:0.85rem;"
            @change="handleEditFile"
          >
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Instructional Notes &amp; Syllabus Content
          </label>
          <textarea
            v-model="editLessonForm.content_body"
            rows="4"
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; font-family:inherit;"
          />
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showEditLessonModal = false">
            Cancel
          </button>
          <button type="submit" class="btn btn-primary" :disabled="editLessonForm.processing">
            {{ editLessonForm.processing ? 'Saving...' : 'Save Changes' }}
          </button>
        </div>
      </form>
    </Modal>

    <!-- ======================================================== -->
    <!-- MODAL 3: IN-BROWSER VIDEO & GOOGLE DRIVE MATERIAL PREVIEW -->
    <!-- ======================================================== -->
    <Modal
      :show="showVideoPreviewModal"
      :title="activePreviewLesson?.title ? `Preview Lesson Material: ${activePreviewLesson.title}` : 'Lesson Material Preview'"
      max-width="860px"
      @close="closeVideoPreviewModal"
    >
      <div v-if="activePreviewLesson" style="display:flex; flex-direction:column; gap:1rem;">
        <!-- Embedded 16:9 YouTube / Video Player -->
        <div
          v-if="activePreviewLesson.embed_url || getYoutubeEmbedUrl(activePreviewLesson.video_url)"
          style="position:relative; padding-bottom:56.25%; height:0; overflow:hidden; border-radius:10px; background:#000; box-shadow:0 4px 14px rgba(0,0,0,0.15);"
        >
          <iframe
            :src="activePreviewLesson.embed_url || getYoutubeEmbedUrl(activePreviewLesson.video_url) || ''"
            :title="activePreviewLesson.title"
            style="position:absolute; top:0; left:0; width:100%; height:100%; border:0;"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen
          />
        </div>

        <!-- Embedded On-Site Google Drive Document / Slide / PDF Preview -->
        <div
          v-if="getDrivePreviewUrl(activePreviewLesson)"
          style="border:1px solid #cbd5e1; border-radius:10px; overflow:hidden; background:#f8fafc;"
        >
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:0.65rem 1rem; background:#eff6ff; border-bottom:1px solid #bfdbfe;">
            <span style="font-size:0.84rem; font-weight:700; color:#1e40af; display:inline-flex; align-items:center; gap:6px;">
              <Icon name="eye" size="15" /> {{ activePreviewLesson.attachment_original_name || getDriveKindLabel(activePreviewLesson) }}
            </span>
            <a
              :href="`/lms/lessons/${activePreviewLesson.id}/attachment`"
              target="_blank"
              rel="noopener noreferrer"
              class="btn btn-primary btn-sm"
              style="font-size:0.78rem; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px;"
            >
              <Icon name="download" size="13" /> Download Material
            </a>
          </div>
          <iframe
            :src="getDrivePreviewUrl(activePreviewLesson) || ''"
            :title="activePreviewLesson.attachment_original_name || activePreviewLesson.title"
            style="width:100%; height:480px; border:0; display:block; background:#fff;"
            allow="autoplay"
          />
        </div>

        <div
          v-if="!activePreviewLesson.embed_url && !getYoutubeEmbedUrl(activePreviewLesson.video_url) && !getDrivePreviewUrl(activePreviewLesson)"
          style="padding:2rem; text-align:center; background:#f8fafc; border-radius:8px; color:var(--muted);"
        >
          No video or Google Drive embed available for this lesson.
        </div>

        <!-- Video Metadata & Resource Preservation Notice -->
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding-top:0.25rem;">
          <div style="display:flex; align-items:center; gap:8px;">
            <span class="badge badge-approved" style="font-size:0.78rem;">
              <Icon name="clock" size="12" style="margin-right:3px;" />
              {{ activePreviewLesson.estimated_minutes }} mins
            </span>
            <span style="font-size:0.8rem; color:var(--muted);">
              Hosted off-site via Google Drive / YouTube &middot; Zero academy storage consumed
            </span>
          </div>

          <div style="display:flex; gap:8px;">
            <a
              v-if="activePreviewLesson.video_url"
              :href="activePreviewLesson.direct_video_url || getYoutubeDirectUrl(activePreviewLesson.video_url) || activePreviewLesson.video_url"
              target="_blank"
              rel="noopener noreferrer"
              class="btn btn-secondary btn-sm"
              style="color:#dc2626; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px;"
            >
              <Icon name="youtube" size="14" /> Watch on YouTube
              <Icon name="external-link" size="12" />
            </a>
          </div>
        </div>

        <!-- Instructional Notes / Content Body -->
        <div v-if="activePreviewLesson.content_body" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:1rem;">
          <h4 style="margin:0 0 0.5rem; font-size:0.88rem; color:var(--navy); font-weight:700;">Lesson Notes &amp; Lab Content</h4>
          <p style="margin:0; font-size:0.86rem; color:#334155; line-height:1.5; white-space:pre-wrap;">{{ activePreviewLesson.content_body }}</p>
        </div>

        <!-- Downloadable Legacy Attachment if any -->
        <div v-if="activePreviewLesson.attachment_path" style="display:flex; align-items:center; justify-content:space-between; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:0.75rem 1rem;">
          <div style="display:flex; align-items:center; gap:8px; color:#166534; font-size:0.85rem; font-weight:600;">
            <Icon name="paperclip" size="16" />
            {{ activePreviewLesson.attachment_original_name || 'Downloadable Lesson Materials' }}
          </div>
          <a
            :href="`/lms/lessons/${activePreviewLesson.id}/attachment`"
            class="btn btn-secondary btn-sm"
            style="color:#16a34a; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px;"
          >
            <Icon name="download" size="14" /> Download
          </a>
        </div>

        <div style="display:flex; justify-content:flex-end; margin-top:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="closeVideoPreviewModal">
            Close Preview
          </button>
        </div>
      </div>
    </Modal>

    <!-- ======================================================== -->
    <!-- MODAL 4: CREATE OR EDIT TIME-BOUND QUIZ (MAX ATTEMPTS) -->
    <!-- ======================================================== -->
    <Modal
      :show="showQuizModal"
      :title="quizModalMode === 'create' ? 'Create Time-Bound Quiz' : 'Edit Quiz Settings & Attempt Limit'"
      max-width="640px"
      @close="showQuizModal = false"
    >
      <form style="display:flex; flex-direction:column; gap:1rem;" @submit.prevent="submitQuizForm">
        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Quiz Title
          </label>
          <input
            v-model="quizForm.title"
            type="text"
            required
            placeholder="e.g. Week 2 Networking & REST API Quiz"
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
          >
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Quiz Instructions / Scope (Optional)
          </label>
          <textarea
            v-model="quizForm.description"
            rows="2"
            placeholder="Describe topics covered and grading expectations..."
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; font-family:inherit;"
          />
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.75rem;">
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.82rem; color:var(--navy); margin-bottom:4px; display:block;">
              Allowed Attempts
            </label>
            <input
              v-model.number="quizForm.max_attempts"
              type="number"
              min="1"
              max="50"
              required
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
            >
          </div>
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.82rem; color:var(--navy); margin-bottom:4px; display:block;">
              Time Limit (Mins)
            </label>
            <input
              v-model.number="quizForm.time_limit_minutes"
              type="number"
              min="5"
              max="240"
              required
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
            >
          </div>
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.82rem; color:var(--navy); margin-bottom:4px; display:block;">
              Max Points
            </label>
            <input
              v-model.number="quizForm.max_score"
              type="number"
              min="1"
              max="1000"
              required
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
            >
          </div>
        </div>
        <small style="color:var(--muted); font-size:0.76rem; margin-top:-0.5rem;">
          Students can try the quiz up to the <strong>Allowed Attempts</strong> limit; their highest score automatically syncs to the gradebook.
        </small>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.82rem; color:var(--navy); margin-bottom:4px; display:block;">
              Due Date &amp; Time
            </label>
            <input
              v-model="quizForm.due_at"
              type="datetime-local"
              required
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
            >
          </div>
          <div v-if="(props.course.assessments || []).length > 0">
            <label class="field-label" style="font-weight:700; font-size:0.82rem; color:var(--navy); margin-bottom:4px; display:block;">
              Link Gradebook Assessment
            </label>
            <select
              v-model="quizForm.assessment_id"
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff;"
            >
              <option value="">Auto / Unlinked</option>
              <option v-for="asmt in (props.course.assessments || [])" :key="asmt.id" :value="asmt.id">
                {{ asmt.title }}
              </option>
            </select>
          </div>
        </div>

        <div style="display:flex; gap:1.5rem; align-items:center; flex-wrap:wrap;">
          <label style="display:inline-flex; align-items:center; gap:6px; font-size:0.85rem; color:var(--navy); font-weight:600; cursor:pointer;">
            <input v-model="quizForm.allow_late" type="checkbox">
            Allow late submissions
          </label>
          <label v-if="quizModalMode === 'edit'" style="display:inline-flex; align-items:center; gap:6px; font-size:0.85rem; color:var(--navy); font-weight:600; cursor:pointer;">
            <input v-model="quizForm.is_published" type="checkbox">
            Published to students
          </label>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showQuizModal = false">
            Cancel
          </button>
          <button type="submit" class="btn btn-primary" :disabled="quizForm.processing">
            {{ quizForm.processing ? 'Saving...' : (quizModalMode === 'create' ? 'Create Quiz' : 'Save Quiz Settings') }}
          </button>
        </div>
      </form>
    </Modal>

    <!-- ======================================================== -->
    <!-- MODAL 5: ADD QUESTION TO QUIZ -->
    <!-- ======================================================== -->
    <Modal
      :show="showAddQuestionModal"
      :title="activeQuestionQuiz ? `Add Question: ${activeQuestionQuiz.title}` : 'Add Quiz Question'"
      max-width="640px"
      @close="showAddQuestionModal = false"
    >
      <form style="display:flex; flex-direction:column; gap:1rem;" @submit.prevent="submitQuestionForm">
        <div style="display:grid; grid-template-columns:1fr 120px; gap:0.75rem;">
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Question Type
            </label>
            <select
              v-model="questionForm.question_type"
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff;"
            >
              <option value="multiple_choice">Multiple Choice</option>
              <option value="true_false">True / False</option>
              <option value="short_answer">Short Answer</option>
            </select>
          </div>
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Points
            </label>
            <input
              v-model.number="questionForm.points"
              type="number"
              min="1"
              max="100"
              required
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
            >
          </div>
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Question Prompt
          </label>
          <textarea
            v-model="questionForm.question_text"
            rows="3"
            required
            placeholder="Enter the technical question..."
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; font-family:inherit;"
          />
        </div>

        <div v-if="questionForm.question_type === 'multiple_choice'">
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Answer Options (separated by pipe <code style="background:#f1f5f9; padding:1px 4px;">|</code>)
          </label>
          <input
            v-model="questionForm.options_raw"
            type="text"
            required
            placeholder="Option A | Option B | Option C | Option D"
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
          >
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Correct / Accepted Answer(s)
          </label>
          <input
            v-model="questionForm.accepted_answers"
            type="text"
            required
            :placeholder="questionForm.question_type === 'true_false' ? 'True or False' : 'Exact correct option or comma/semicolon-separated accepted answers'"
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1;"
          >
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showAddQuestionModal = false">
            Cancel
          </button>
          <button type="submit" class="btn btn-primary" :disabled="questionForm.processing">
            {{ questionForm.processing ? 'Adding...' : 'Add Question to Bank' }}
          </button>
        </div>
      </form>
    </Modal>

    <!-- ======================================================== -->
    <!-- MODAL 6: INSPECT, APPROVE AI DRAFT, OR OVERRIDE QUIZ SCORE -->
    <!-- ======================================================== -->
    <Modal
      :show="showOverrideModal"
      :title="overrideAttemptTarget ? `Inspect & Finalize Quiz: ${overrideAttemptTarget.student_name}` : 'Inspect & Finalize Quiz Score'"
      max-width="760px"
      @close="showOverrideModal = false"
    >
      <form style="display:flex; flex-direction:column; gap:1rem;" @submit.prevent="submitOverrideForm">
        <div
          v-if="overrideAttemptTarget"
          style="font-size:0.84rem; color:#334155; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:0.85rem 1rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;"
        >
          <div>
            <div>
              <strong>{{ overrideAttemptTarget.quiz_title }}</strong> &middot; Attempt #{{ overrideAttemptTarget.attempt_number || 1 }}
              (Max {{ overrideAttemptTarget.max_score || 100 }} pts)
            </div>
            <div style="margin-top:4px; font-size:0.8rem; color:#475569;">
              Exact Baseline: <strong>{{ overrideAttemptTarget.auto_score ?? overrideAttemptTarget.score }} pts</strong>
              <template v-if="overrideAttemptTarget.ai_suggested_score !== null && overrideAttemptTarget.ai_suggested_score !== undefined">
                &middot; {{ aiProviderLabel }} AI Recommendation: <strong style="color:#0369a1;">{{ overrideAttemptTarget.ai_suggested_score }} pts</strong>
              </template>
              <template v-if="overrideAttemptTarget.ai_model_used">
                (<code>{{ overrideAttemptTarget.ai_model_used }}</code>)
              </template>
            </div>
          </div>

          <button
            type="button"
            class="btn btn-secondary btn-sm"
            :disabled="regradingAttemptAi"
            style="background:#eff6ff; border-color:#93c5fd; color:#1d4ed8; font-weight:700;"
            @click="regradeAttemptWithAi"
          >
            <Icon name="zap" size="13" style="margin-right:4px;" />
            {{ regradingAttemptAi ? `Evaluating with ${aiProviderLabel}...` : `Re-run ${aiProviderLabel} AI Marking` }}
          </button>
        </div>

        <div
          v-if="regradeAiError"
          style="padding:0.65rem 0.9rem; border-radius:8px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; font-size:0.82rem; font-weight:600;"
        >
          {{ regradeAiError }}
        </div>

        <!-- Per-Question Breakdown & Partial Credit Inspector -->
        <div
          v-if="overrideAttemptTarget?.grading_breakdown && overrideAttemptTarget.grading_breakdown.length > 0"
          style="display:flex; flex-direction:column; gap:8px; max-height:320px; overflow-y:auto; padding-right:4px;"
        >
          <div style="font-weight:700; font-size:0.82rem; color:var(--navy);">
            Per-Question Responses &amp; AI Rubric Breakdown (Adjusting points recalculates total automatically):
          </div>
          <div
            v-for="(bRow, idx) in overrideAttemptTarget.grading_breakdown"
            :key="bRow.question_id || idx"
            style="background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:0.75rem 0.9rem; font-size:0.82rem;"
          >
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
              <div style="flex:1;">
                <div style="font-weight:700; color:var(--navy);">
                  Q{{ idx + 1 }} <span style="font-size:0.73rem; color:#64748b; text-transform:uppercase;">[{{ bRow.question_type }}]</span>:
                  {{ bRow.question_text || `Question #${bRow.question_id}` }}
                </div>
                <div style="margin-top:4px; color:#334155;">
                  <strong>Student Answer:</strong>
                  <code style="background:#f1f5f9; padding:1px 6px; border-radius:4px;">{{ bRow.student_answer || '(No answer)' }}</code>
                </div>
                <div v-if="bRow.accepted_answers" style="margin-top:2px; color:#64748b; font-size:0.78rem;">
                  <strong>Reference Key:</strong> {{ bRow.accepted_answers }}
                </div>
                <div v-if="bRow.ai_feedback" style="margin-top:5px; padding:5px 8px; background:#f0f9ff; border-left:3px solid #0284c7; border-radius:4px; color:#0c4a6e; font-size:0.78rem;">
                  <strong>AI Rationale:</strong> {{ bRow.ai_feedback }}
                </div>
              </div>

              <div style="width:110px; flex-shrink:0; text-align:right;">
                <label style="font-size:0.72rem; font-weight:700; color:#475569; display:block; margin-bottom:2px;">
                  Pts ( / {{ bRow.max_points }})
                </label>
                <input
                  v-model.number="editableBreakdownPoints[bRow.question_id]"
                  type="number"
                  step="0.25"
                  min="0"
                  :max="bRow.max_points"
                  class="form-input"
                  style="width:100%; padding:0.35rem 0.5rem; font-size:0.82rem; border-radius:6px; border:1px solid #cbd5e1; text-align:right;"
                  @input="recalculateTotalFromBreakdown"
                >
              </div>
            </div>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:0.85rem;">
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Final Approved Score *
            </label>
            <input
              v-model.number="overrideForm.override_score"
              type="number"
              step="0.25"
              min="0"
              :max="overrideAttemptTarget?.max_score || 1000"
              required
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; font-weight:700;"
            >
          </div>
          <div>
            <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
              Instructor / AI Summary Feedback (Visible to Student)
            </label>
            <textarea
              v-model="overrideForm.tutor_feedback"
              rows="2"
              placeholder="Constructive feedback released to student upon approval..."
              class="form-input"
              style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; font-family:inherit;"
            />
          </div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showOverrideModal = false">
            Cancel
          </button>
          <button type="submit" class="btn btn-primary" :disabled="overrideForm.processing">
            {{ overrideForm.processing ? 'Finalizing...' : 'Approve & Publish Final Score' }}
          </button>
        </div>
      </form>
    </Modal>

    <!-- ======================================================== -->
    <!-- MODAL 7: AI QUIZ QUESTION GENERATOR -->
    <!-- ======================================================== -->
    <Modal
      :show="showAiGeneratorModal"
      :title="aiTargetQuiz ? `${aiProviderLabel} AI Question Generator: ${aiTargetQuiz.title}` : `${aiProviderLabel} AI Question Generator`"
      max-width="780px"
      @close="showAiGeneratorModal = false"
    >
      <div style="display:flex; flex-direction:column; gap:1rem;">
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:0.9rem 1rem; display:flex; flex-direction:column; gap:0.75rem;">
          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:0.75rem;">
            <div>
              <label class="field-label" style="font-weight:700; font-size:0.82rem; color:var(--navy); margin-bottom:4px; display:block;">
                Assessment Topic / Learning Objective *
              </label>
              <input
                v-model="aiGenParams.topic"
                type="text"
                placeholder="e.g. REST API Authentication, HTTP Status Codes & SQL Joins"
                class="form-input"
                style="width:100%; padding:0.55rem 0.75rem; border-radius:8px; border:1px solid #cbd5e1;"
              >
            </div>

            <div>
              <label class="field-label" style="font-weight:700; font-size:0.82rem; color:var(--navy); margin-bottom:4px; display:block;">
                Ground on Existing Course Lesson (Optional)
              </label>
              <select
                v-model="aiGenParams.lesson_id"
                class="form-input"
                style="width:100%; padding:0.55rem 0.75rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff;"
              >
                <option value="">-- Topic &amp; Custom Notes Only --</option>
                <option v-for="les in allLessonsFlat" :key="les.id" :value="les.id">
                  {{ les.label }}
                </option>
              </select>
            </div>
          </div>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(135px, 1fr)); gap:0.65rem;">
            <div>
              <label style="font-weight:700; font-size:0.78rem; color:var(--navy); display:block; margin-bottom:3px;">Question Count</label>
              <input
                v-model.number="aiGenParams.count"
                type="number"
                min="1"
                max="10"
                class="form-input"
                style="width:100%; padding:0.45rem 0.65rem; border-radius:8px; border:1px solid #cbd5e1;"
              >
            </div>
            <div>
              <label style="font-weight:700; font-size:0.78rem; color:var(--navy); display:block; margin-bottom:3px;">Question Mix</label>
              <select
                v-model="aiGenParams.question_type_mix"
                class="form-input"
                style="width:100%; padding:0.45rem 0.65rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff;"
              >
                <option value="mixed">Mixed (MCQs + Short)</option>
                <option value="multiple_choice">MCQs Only</option>
                <option value="short_answer">Short Answer Only</option>
                <option value="true_false">True / False Only</option>
              </select>
            </div>
            <div>
              <label style="font-weight:700; font-size:0.78rem; color:var(--navy); display:block; margin-bottom:3px;">Difficulty</label>
              <select
                v-model="aiGenParams.difficulty"
                class="form-input"
                style="width:100%; padding:0.45rem 0.65rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff;"
              >
                <option value="foundational">Foundational</option>
                <option value="intermediate">Intermediate</option>
                <option value="advanced">Advanced</option>
              </select>
            </div>
            <div>
              <label style="font-weight:700; font-size:0.78rem; color:var(--navy); display:block; margin-bottom:3px;">Pts / Question</label>
              <input
                v-model.number="aiGenParams.points_per_question"
                type="number"
                min="1"
                max="100"
                class="form-input"
                style="width:100%; padding:0.45rem 0.65rem; border-radius:8px; border:1px solid #cbd5e1;"
              >
            </div>
          </div>

          <div>
            <label style="font-weight:700; font-size:0.78rem; color:var(--navy); display:block; margin-bottom:3px;">
              Supplemental Syllabus / Lecture Excerpt (Optional)
            </label>
            <textarea
              v-model="aiGenParams.source_notes"
              rows="2"
              placeholder="Paste key concepts, code snippets, or rubric emphasis..."
              class="form-input"
              style="width:100%; padding:0.5rem 0.75rem; border-radius:8px; border:1px solid #cbd5e1; font-family:inherit; font-size:0.84rem;"
            />
          </div>

          <div style="display:flex; justify-content:flex-end;">
            <button
              type="button"
              class="btn btn-primary btn-sm"
              :disabled="generatingAiQuestions || !aiGenParams.topic.trim()"
              @click="runAiQuestionGenerator"
            >
              <Icon name="zap" size="13" style="margin-right:4px;" />
              {{ generatingAiQuestions ? `Generating Draft Questions via ${aiProviderLabel}...` : 'Generate Draft Questions' }}
            </button>
          </div>
        </div>

        <div
          v-if="aiGenError"
          style="padding:0.7rem 0.9rem; border-radius:8px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; font-size:0.83rem; font-weight:600;"
        >
          {{ aiGenError }}
        </div>

        <!-- Generated Draft Questions Preview & Editor -->
        <div
          v-if="generatedDraftQuestions.length > 0"
          style="display:flex; flex-direction:column; gap:0.75rem; max-height:340px; overflow-y:auto; padding-right:4px;"
        >
          <div style="font-size:0.82rem; font-weight:700; color:#0f172a; display:flex; justify-content:space-between; align-items:center;">
            <span>Review &amp; Edit Generated Questions ({{ generatedDraftQuestions.length }})</span>
            <span v-if="aiGenModelUsed" style="font-size:0.75rem; color:#0369a1;">Model: <code>{{ aiGenModelUsed }}</code></span>
          </div>

          <div
            v-for="(dq, qIdx) in generatedDraftQuestions"
            :key="qIdx"
            style="background:#fff; border:1px solid #cbd5e1; border-radius:8px; padding:0.75rem 0.9rem; display:flex; flex-direction:column; gap:0.5rem;"
          >
            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
              <strong style="font-size:0.82rem; color:var(--navy);">Draft Q{{ qIdx + 1 }} ({{ dq.question_type }}) &middot; {{ dq.points }} pts</strong>
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                style="color:#dc2626; padding:2px 8px;"
                @click="removeGeneratedDraftQuestion(qIdx)"
              >
                Remove
              </button>
            </div>
            <input
              v-model="dq.question_text"
              type="text"
              class="form-input"
              style="width:100%; padding:0.45rem 0.65rem; border-radius:6px; border:1px solid #cbd5e1; font-size:0.84rem;"
            >
            <div v-if="dq.question_type === 'multiple_choice'">
              <label style="font-size:0.74rem; color:#64748b; font-weight:700;">Options (pipe-separated):</label>
              <input
                v-model="dq.options_raw"
                type="text"
                class="form-input"
                style="width:100%; padding:0.4rem 0.65rem; border-radius:6px; border:1px solid #cbd5e1; font-size:0.82rem;"
              >
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:0.5rem;">
              <div>
                <label style="font-size:0.74rem; color:#64748b; font-weight:700;">Accepted Answer(s):</label>
                <input
                  v-model="dq.accepted_answers"
                  type="text"
                  class="form-input"
                  style="width:100%; padding:0.4rem 0.65rem; border-radius:6px; border:1px solid #cbd5e1; font-size:0.82rem;"
                >
              </div>
              <div>
                <label style="font-size:0.74rem; color:#64748b; font-weight:700;">Rubric / Explanation:</label>
                <input
                  v-model="dq.explanation"
                  type="text"
                  class="form-input"
                  style="width:100%; padding:0.4rem 0.65rem; border-radius:6px; border:1px solid #cbd5e1; font-size:0.82rem;"
                >
              </div>
            </div>
          </div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; border-top:1px solid #e2e8f0; padding-top:0.75rem;">
          <button type="button" class="btn btn-secondary" @click="showAiGeneratorModal = false">
            Cancel
          </button>
          <button
            type="button"
            class="btn btn-primary"
            :disabled="generatedDraftQuestions.length === 0 || bulkSaveQuestionsForm.processing"
            @click="saveGeneratedQuestionsToQuiz"
          >
            {{ bulkSaveQuestionsForm.processing ? 'Saving...' : `Approve & Add ${generatedDraftQuestions.length} Question(s) to Quiz` }}
          </button>
        </div>
      </div>
    </Modal>

    <!-- ======================================================== -->
    <!-- MODAL 8: GRADE ASSIGNMENT DELIVERABLE (AI ASSIST) -->
    <!-- ======================================================== -->
    <Modal
      :show="showGradeSubmissionModal"
      :title="activeSubmissionTarget ? `Grade Deliverable: ${activeSubmissionTarget.student_name}` : 'Grade Assignment Deliverable'"
      max-width="680px"
      @close="showGradeSubmissionModal = false"
    >
      <form v-if="activeSubmissionTarget" style="display:flex; flex-direction:column; gap:1rem;" @submit.prevent="submitGradeSubmissionForm">
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:0.85rem 1rem; font-size:0.84rem;">
          <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:8px;">
            <div>
              <strong style="color:var(--navy);">{{ activeSubmissionTarget.assignment_title }}</strong>
              <div style="color:#64748b; font-size:0.78rem; margin-top:2px;">
                Max Score: {{ activeSubmissionTarget.max_score || 100 }} pts &middot; Submitted {{ activeSubmissionTarget.submitted_at }}
              </div>
            </div>
            <button
              type="button"
              class="btn btn-secondary btn-sm"
              :disabled="generatingAssignmentAi"
              style="background:#eff6ff; border-color:#93c5fd; color:#1d4ed8; font-weight:700;"
              @click="runAiAssignmentAssist"
            >
              <Icon name="zap" size="13" style="margin-right:4px;" />
              {{ generatingAssignmentAi ? `Drafting with ${aiProviderLabel}...` : `Generate ${aiProviderLabel} AI Draft Grade` }}
            </button>
          </div>

          <div v-if="activeSubmissionTarget.assignment_instructions" style="margin-top:8px; padding-top:8px; border-top:1px solid #e2e8f0; font-size:0.8rem; color:#475569;">
            <strong>Instructions:</strong> {{ activeSubmissionTarget.assignment_instructions }}
          </div>

          <div style="margin-top:8px; display:flex; gap:12px; flex-wrap:wrap;">
            <a v-if="activeSubmissionTarget.github_url" :href="activeSubmissionTarget.github_url" target="_blank" rel="noopener noreferrer" style="color:var(--blue); font-weight:700;">
              <Icon name="external-link" size="13" style="margin-right:4px;" /> Open Repository
            </a>
            <a v-if="activeSubmissionTarget.file_path" :href="`/lms/submissions/${activeSubmissionTarget.id}/download`" style="color:#15803d; font-weight:700;">
              <Icon name="download" size="13" style="margin-right:4px;" /> Download {{ activeSubmissionTarget.original_filename || 'Attachment' }}
            </a>
          </div>

          <div
            v-if="activeSubmissionTarget.submission_text"
            style="margin-top:8px; padding:0.6rem 0.8rem; background:#fff; border:1px solid #cbd5e1; border-radius:6px; white-space:pre-wrap; font-size:0.82rem; max-height:140px; overflow-y:auto;"
          >{{ activeSubmissionTarget.submission_text }}</div>
        </div>

        <div
          v-if="assignmentAiError"
          style="padding:0.65rem 0.9rem; border-radius:8px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; font-size:0.82rem; font-weight:600;"
        >
          {{ assignmentAiError }}
        </div>

        <div
          v-if="assignmentAiStrengths.length > 0 || assignmentAiImprovements.length > 0"
          style="padding:0.75rem 0.95rem; border-radius:8px; background:#f0f9ff; border:1px solid #bae6fd; font-size:0.8rem; color:#0c4a6e;"
        >
          <div v-if="assignmentAiStrengths.length > 0">
            <strong>AI Noted Strengths:</strong> {{ assignmentAiStrengths.join(' · ') }}
          </div>
          <div v-if="assignmentAiImprovements.length > 0" style="margin-top:4px;">
            <strong>AI Suggested Improvements:</strong> {{ assignmentAiImprovements.join(' · ') }}
          </div>
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Final Approved Score (0 &ndash; {{ activeSubmissionTarget.max_score || 100 }} pts) *
          </label>
          <input
            v-model.number="gradeSubmissionForm.score"
            type="number"
            step="0.5"
            min="0"
            :max="activeSubmissionTarget.max_score || 1000"
            required
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; font-weight:700;"
          >
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Instructor Feedback (Editable Draft)
          </label>
          <textarea
            v-model="gradeSubmissionForm.tutor_feedback"
            rows="4"
            placeholder="Constructive evaluation released to student..."
            class="form-input"
            style="width:100%; padding:0.6rem 0.8rem; border-radius:8px; border:1px solid #cbd5e1; font-family:inherit;"
          />
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:0.25rem;">
          <button type="button" class="btn btn-secondary" @click="showGradeSubmissionModal = false">
            Cancel
          </button>
          <button type="submit" class="btn btn-primary" :disabled="gradeSubmissionForm.processing">
            {{ gradeSubmissionForm.processing ? 'Publishing...' : 'Approve & Publish Grade' }}
          </button>
        </div>
      </form>
    </Modal>

    <!-- ======================================================== -->
    <!-- MODAL 9: BULK EXCEL (.XLSX) GRADEBOOK TEMPLATE & UPLOAD -->
    <!-- ======================================================== -->
    <Modal
      :show="showCourseExcelModal"
      :title="`Excel Gradebook Template & Import (${props.course.code})`"
      max-width="580px"
      @close="showCourseExcelModal = false"
    >
      <form style="display:flex; flex-direction:column; gap:1rem;" @submit.prevent="submitCourseExcelImport">
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:0.9rem 1rem; font-size:0.84rem; color:#334155;">
          <strong style="color:var(--navy); display:block; margin-bottom:4px;">Step 1: Download Course Excel Template (.xlsx)</strong>
          <p style="margin:0 0 0.75rem; color:#475569; line-height:1.45;">
            Pre-populated with all enrolled students in <strong>{{ props.course.code }}</strong>, official gradebook assessment columns, Excel score validation, and live <code>SUM</code> / <code>%</code> formulas.
          </p>
          <a
            :href="`/instructor/courses/${props.course.code}/gradebook-template`"
            class="btn btn-secondary btn-sm"
            style="background:#ecfdf5; border-color:#86efac; color:#065f46; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:6px;"
          >
            <Icon name="download" size="14" /> Download {{ props.course.code }} Excel Template (.xlsx)
          </a>
        </div>

        <div>
          <label class="field-label" style="font-weight:700; font-size:0.84rem; color:var(--navy); margin-bottom:4px; display:block;">
            Step 2: Upload Filled Excel (<code>.xlsx</code>) or CSV (<code>.csv</code>) Sheet *
          </label>
          <input
            type="file"
            accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
            required
            class="form-input"
            style="width:100%; padding:0.55rem 0.75rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff;"
            @change="onCourseExcelFileSelected"
          >
          <small style="display:block; margin-top:4px; font-size:0.76rem; color:#64748b;">
            Blank score cells are safely skipped so you can update a single assessment column without affecting other grades.
          </small>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:0.25rem;">
          <button type="button" class="btn btn-secondary" @click="showCourseExcelModal = false">
            Cancel
          </button>
          <button
            type="submit"
            class="btn btn-primary"
            :disabled="courseExcelForm.processing || !courseExcelForm.grade_file"
          >
            <Icon name="upload" size="14" style="margin-right:4px;" />
            {{ courseExcelForm.processing ? 'Importing...' : 'Upload & Publish Official Grades' }}
          </button>
        </div>
      </form>
    </Modal>
  </PortalLayout>
</template>
