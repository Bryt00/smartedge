<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';

interface CourseData {
  id?: number;
  code?: string;
  title?: string;
  credit_hours?: number;
  instructor?: {
    user?: {
      full_name?: string;
    };
  };
}

interface StudentProfileData {
  id?: number;
  full_name?: string;
  student_number?: string;
  program_name?: string;
}

interface EnrollmentData {
  progress_percent?: number;
}

interface CourseRecordData {
  letter_grade?: string;
  percentage?: number;
}

const props = defineProps<{
  user?: any;
  course?: CourseData;
  studentProfile?: StudentProfileData;
  enrollment?: EnrollmentData;
  courseRecord?: CourseRecordData;
  certificateHash?: string;
  certificate?: any;
  title?: string;
}>();

const studentName = computed(() => props.studentProfile?.full_name || props.certificate?.student_name || 'Student');
const studentNumber = computed(() => props.studentProfile?.student_number || props.certificate?.student_number || '');
const programName = computed(() => props.studentProfile?.program_name || 'Accelerated Technical Program');
const courseTitle = computed(() => props.course?.title || props.certificate?.course_title || '');
const courseCode = computed(() => props.course?.code || props.certificate?.course_code || '');
const hash = computed(() => props.certificateHash || props.certificate?.verification_hash || '');
const instructorName = computed(() => props.course?.instructor?.user?.full_name || props.certificate?.instructor_name || 'Lead Course Instructor');
const directorName = computed(() => props.certificate?.director_name || 'Academy Director');
const gradeLetter = computed(() => props.courseRecord?.letter_grade || props.certificate?.grade_letter || 'Completed');
const progressPercent = computed(() => Math.round(Number(props.enrollment?.progress_percent || 100)));

function printCert() {
  window.print();
}
</script>

<template>
  <div style="min-height:100vh; background:#071324; padding:32px 16px; font-family:Inter,sans-serif; color:#f8fafc;">
    <Head :title="props.title || 'Certificate of Course Completion | SmartEdge Tech Academy'" />

    <div class="no-print" style="max-width:920px; margin:0 auto 20px auto; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
      <Link href="/dashboard" class="btn btn-secondary" style="background:rgba(255,255,255,0.08); color:#fff; border:1px solid rgba(255,255,255,0.2); padding:10px 18px; border-radius:8px; text-decoration:none;">
        &larr; Back to Dashboard
      </Link>
      <button type="button" class="btn btn-primary" style="background:#0284c7; color:#fff; border:none; padding:10px 20px; border-radius:8px; font-weight:700; cursor:pointer;" @click="printCert">
        <Icon name="printer" style="margin-right:6px;" /> Print Official Certificate
      </button>
    </div>

    <!-- Printable Certificate Frame -->
    <div style="max-width:920px; margin:0 auto; background:linear-gradient(145deg, #0b1d36 0%, #071324 100%); border:3px double #38bdf8; border-radius:16px; padding:48px 40px; box-shadow:0 25px 60px rgba(0,0,0,0.65); text-align:center;">
      <div style="text-transform:uppercase; letter-spacing:3px; color:#38bdf8; font-weight:800; font-size:0.82rem;">
        SmartEdge Tech Academy &middot; Academic Registry
      </div>
      <h1 style="font-size:2.3rem; margin:12px 0 6px 0; color:#fff; letter-spacing:0.5px;">
        Certificate of Course Completion
      </h1>
      <p style="color:#94a3b8; font-size:0.98rem; margin-bottom:28px;">
        This official academic credential certifies the rigorous technical competency and successful completion of
      </p>

      <div style="font-size:2rem; font-weight:800; color:#facc15; margin:12px 0;">
        {{ studentName }}
      </div>
      <div style="color:#93c5fd; font-family:monospace; font-size:1.05rem; margin-bottom:24px;">
        Matrix ID: <strong>{{ studentNumber }}</strong> &middot; Track: <strong>{{ programName }}</strong>
      </div>

      <p style="color:#cbd5e1; font-size:1.1rem; max-width:680px; margin:0 auto 24px auto; line-height:1.6;">
        having satisfactorily completed all required hands-on laboratory modules, code deliverables, and competency examinations for
      </p>

      <h2 style="font-size:1.65rem; color:#fff; margin:0 0 8px 0;">
        {{ courseCode }}: {{ courseTitle }}
      </h2>
      <div style="display:inline-block; background:rgba(56,189,248,0.15); border:1px solid #38bdf8; color:#38bdf8; padding:4px 16px; border-radius:999px; font-weight:700; font-size:0.9rem; margin-bottom:32px;">
        Competency Conferred &middot; Practical Lab Track &middot; {{ progressPercent }}% Completion
      </div>

      <!-- Signatures Row -->
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:40px; margin-top:32px; border-top:1px solid rgba(255,255,255,0.15); padding-top:28px;">
        <div>
          <div style="font-family:serif; font-size:1.25rem; font-style:italic; color:#38bdf8; margin-bottom:4px;">
            {{ instructorName }}
          </div>
          <strong style="display:block; color:#fff; font-size:0.92rem;">Course Instructor</strong>
          <small style="color:#94a3b8;">Faculty of Computer Science &amp; Engineering</small>
        </div>
        <div>
          <div style="font-family:serif; font-size:1.25rem; font-style:italic; color:#38bdf8; margin-bottom:4px;">
            {{ directorName }}
          </div>
          <strong style="display:block; color:#fff; font-size:0.92rem;">Academy Director</strong>
          <small style="color:#94a3b8;">SmartEdge Tech Academy</small>
        </div>
      </div>

      <div style="margin-top:32px; font-size:0.75rem; color:#64748b; border-top:1px dashed rgba(255,255,255,0.1); padding-top:16px;">
        <div>Verification Seal (SHA-256): <code style="display:inline-block; padding:4px 10px; background:rgba(56,189,248,0.12); border:1px solid rgba(56,189,248,0.35); border-radius:6px; color:#38bdf8; font-weight:700;">{{ hash }}</code></div>
        <div style="margin-top:4px;">Verify online at <code>/verify-credential/{{ studentNumber }}</code></div>
      </div>
    </div>
  </div>
</template>
