<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';

interface CourseGradeItem {
  code: string;
  title: string;
  credit_hours?: number;
  numerical_score: number;
  percentage: number;
  letter_grade: string;
  grade_points?: number;
  status: string;
}

interface TranscriptData {
  full_name: string;
  student_number: string;
  program_name: string;
  cohort: string;
  cumulative_gpa?: number;
  total_credits_earned?: number;
  academic_standing?: string;
  verification_hash: string;
  courses: CourseGradeItem[];
}

const props = defineProps<{
  transcript: TranscriptData;
  userRole?: string;
}>();

function printTranscript() {
  window.print();
}
</script>

<template>
  <PortalLayout
    title="Official Course Completion Record"
    active-sidebar="transcript"
    page-header-title="Official Course Completion Record"
    page-header-subtitle="Paynesville Main Campus · Verified academic and practical credential"
  >
    <Head title="Course Completion Record &middot; Competency Statement | SmartEdge Tech Academy" />

    <div class="no-print" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem;">
      <div>
        <Badge type="approved">Official Practical Record</Badge>
        <h2 style="margin:4px 0 0 0; color:var(--navy); font-weight:800;">Official Course Completion &amp; Competency Statement</h2>
      </div>
      <div style="display:flex; gap:0.75rem;">
        <button type="button" class="btn btn-primary" @click="printTranscript">
          <Icon name="printer" style="margin-right:6px;" /> Print / Export Official PDF
        </button>
        <Link href="/student" class="btn btn-secondary">
          &larr; Back to Student Portal
        </Link>
      </div>
    </div>

    <!-- Official Transcript Sheet -->
    <section class="panel transcript-sheet" style="background:#fff; border: 2px solid var(--navy); border-radius: 14px; padding: 28px; box-shadow:var(--shadow);">
      <!-- Header -->
      <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1.5rem; border-bottom: 2px solid var(--line); padding-bottom: 20px; margin-bottom: 22px;">
        <div style="display:flex; align-items:center; gap:16px;">
          <img src="/assets/images/smartedge-logo.png" alt="SmartEdge Crest" style="width:64px; height:64px; object-fit:contain; border-radius:10px; background:#edf4fb; padding:4px;">
          <div>
            <span style="font-size:0.72rem; text-transform:uppercase; letter-spacing:1.5px; color:var(--blue); font-weight:800;">Office of Academic Certification</span>
            <h3 style="margin:2px 0; font-size:1.35rem; color:var(--navy); font-weight:900;">SMARTEDGE TECH ACADEMY</h3>
            <p style="margin:0; font-size:0.84rem; color:var(--muted);">Official Technical Course Completion &amp; Competency Record &middot; Monrovia, Liberia</p>
          </div>
        </div>
        <div style="text-align:right; font-size:0.82rem; color:var(--ink);">
          <div><strong>Record Ref:</strong> <code style="color:var(--blue); font-weight:700;">CR-{{ props.transcript.verification_hash }}</code></div>
          <div><strong>Date Issued:</strong> Today</div>
          <div>
            <strong>Verification:</strong>
            <Link :href="`/verify-credential/${props.transcript.student_number}`" style="color:var(--blue); margin-left:4px;">
              /verify-credential/{{ props.transcript.student_number }}
            </Link>
          </div>
        </div>
      </div>

      <!-- Student & Course Standing Summary Grid -->
      <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:14px; background:#f8fafc; border:1px solid var(--line); border-radius:10px; padding:18px; margin-bottom:24px;">
        <div>
          <span style="font-size:0.72rem; text-transform:uppercase; color:var(--muted); font-weight:700; display:block;">Student Full Name</span>
          <strong style="font-size:1.05rem; color:var(--navy);">{{ props.transcript.full_name }}</strong>
        </div>
        <div>
          <span style="font-size:0.72rem; text-transform:uppercase; color:var(--muted); font-weight:700; display:block;">Student ID Number</span>
          <strong style="font-size:1.05rem; color:var(--blue); font-family:monospace;">{{ props.transcript.student_number }}</strong>
        </div>
        <div>
          <span style="font-size:0.72rem; text-transform:uppercase; color:var(--muted); font-weight:700; display:block;">Short Course &amp; Cohort</span>
          <strong style="color:var(--ink);">{{ props.transcript.program_name }}</strong>
          <small style="display:block; color:var(--muted);">{{ props.transcript.cohort }}</small>
        </div>
        <div>
          <span style="font-size:0.72rem; text-transform:uppercase; color:var(--muted); font-weight:700; display:block;">Certification Status</span>
          <strong style="font-size:1.15rem; color:#15803d;">{{ props.transcript.academic_standing || 'Completed / Certified' }}</strong>
          <small style="display:block; color:var(--muted);">Practical Lab Track</small>
        </div>
      </div>

      <!-- Course Completion & Competency Table -->
      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Course Code</th>
              <th>Course Title</th>
              <th>Practical Score (%)</th>
              <th>Competency Standing</th>
              <th>Certification Conferred</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in props.transcript.courses" :key="c.code">
              <td><strong>{{ c.code }}</strong></td>
              <td>{{ c.title }}</td>
              <td>{{ c.numerical_score }}%</td>
              <td><strong>{{ c.letter_grade }}</strong></td>
              <td>
                <Badge :type="(c.percentage >= 60 || c.status === 'completed' || c.status === 'Passed') ? 'approved' : 'pending'">
                  {{ (c.percentage >= 60 || c.status === 'completed' || c.status === 'Passed') ? 'Certificate Conferred' : 'In Progress' }}
                </Badge>
              </td>
            </tr>
            <tr v-if="!props.transcript.courses || props.transcript.courses.length === 0">
              <td colspan="5" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No graded coursework recorded yet.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </PortalLayout>
</template>

