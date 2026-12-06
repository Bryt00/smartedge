<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';

interface StudentData {
  id: number;
  student_number: string;
  full_name: string;
  program_name?: string;
  cohort?: string;
  photo_url?: string;
  status: string;
  created_at?: string;
}

const props = defineProps<{
  studentNumber?: string;
  isVerified?: boolean;
  student?: StudentData | null;
  verifiedAt?: string;
  verificationHash?: string;
}>();
</script>

<template>
  <PublicLayout>
    <Head title="Student Credential Verification | SmartEdge Tech Academy" />

    <section class="portal-hero" style="padding: 3rem 1rem 2rem;">
      <div style="max-width: 800px; margin: 0 auto; text-align: center;">
        <span class="eyebrow">Academic Registry &middot; Public Credential Verification</span>
        <h1>Student Credential Verification</h1>
        <p>Cryptographic validation of student course credentials issued by SmartEdge Tech Academy.</p>
      </div>
    </section>

    <section class="section" style="max-width: 780px; margin: 0 auto 3rem; padding: 0 1rem;">
      <!-- Verified Card -->
      <article
        v-if="props.isVerified && props.student"
        class="panel"
        style="background:#fff; border-radius:24px; padding:2rem; box-shadow:var(--shadow); border:2px solid #10b981;"
      >
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; padding-bottom:1.5rem; border-bottom:1px solid var(--line);">
          <div style="display:flex; align-items:center; flex-wrap:wrap; gap:1rem;">
            <img
              :src="props.student.photo_url || '/assets/images/smartedge-logo.png'"
              :alt="props.student.full_name"
              style="width:72px; height:72px; border-radius:50%; object-fit:cover; border:3px solid #10b981; flex-shrink:0;"
            >
            <div>
              <Badge v-if="props.student.status === 'graduated'" type="approved" style="font-size:0.85rem; padding:0.35rem 0.75rem; background:#065f46; color:#a7f3d0;">
                <Icon name="award" style="margin-right:4px;" /> Verified Alumnus / Graduate
              </Badge>
              <Badge v-else-if="props.student.status === 'active'" type="approved" style="font-size:0.85rem; padding:0.35rem 0.75rem;">
                <Icon name="check-circle" style="margin-right:4px;" /> Officially Verified Learner
              </Badge>
              <Badge v-else-if="props.student.status === 'withdrawn'" type="denied" style="font-size:0.85rem; padding:0.35rem 0.75rem;">
                <Icon name="x-circle" style="margin-right:4px;" /> Enrollment Withdrawn
              </Badge>
              <Badge v-else type="pending" style="font-size:0.85rem; padding:0.35rem 0.75rem;">
                <Icon name="pause" style="margin-right:4px;" /> Inactive / Leave of Absence
              </Badge>

              <h2 style="margin:0.4rem 0 0.1rem; font-size:1.5rem; color:var(--navy); font-weight:800;">
                {{ props.student.full_name }}
              </h2>
              <div style="color:var(--muted); font-size:0.9rem;">
                Student Number: <strong style="color:var(--navy); font-family:monospace;">{{ props.student.student_number }}</strong>
              </div>
            </div>
          </div>
          <div style="text-align:right;">
            <Badge :type="props.student.status === 'active' || props.student.status === 'graduated' ? 'approved' : 'denied'" style="text-transform:capitalize;">
              {{ props.student.status }}
            </Badge>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1.25rem; margin:1.75rem 0;">
          <div style="background:rgba(13,95,188,0.05); padding:1rem; border-radius:14px; border:1px solid rgba(13,95,188,0.12);">
            <small style="color:var(--muted); font-weight:700; text-transform:uppercase; font-size:0.75rem;">Academic Program</small>
            <div style="font-weight:700; font-size:1.05rem; margin-top:0.25rem; color:var(--navy);">
              {{ props.student.program_name || 'Technology Program' }}
            </div>
          </div>

          <div style="background:rgba(13,95,188,0.05); padding:1rem; border-radius:14px; border:1px solid rgba(13,95,188,0.12);">
            <small style="color:var(--muted); font-weight:700; text-transform:uppercase; font-size:0.75rem;">Academic Cohort</small>
            <div style="font-weight:700; font-size:1.05rem; margin-top:0.25rem; color:var(--navy);">
              {{ props.student.cohort || 'Current Academic Year' }}
            </div>
          </div>

          <div style="background:rgba(13,95,188,0.05); padding:1rem; border-radius:14px; border:1px solid rgba(13,95,188,0.12);">
            <small style="color:var(--muted); font-weight:700; text-transform:uppercase; font-size:0.75rem;">Matriculation Date</small>
            <div style="font-weight:700; font-size:1.05rem; margin-top:0.25rem; color:var(--navy);">
              {{ props.student.created_at || 'Confirmed' }}
            </div>
          </div>

          <div style="background:rgba(13,95,188,0.05); padding:1rem; border-radius:14px; border:1px solid rgba(13,95,188,0.12);">
            <small style="color:var(--muted); font-weight:700; text-transform:uppercase; font-size:0.75rem;">Institutional Clearance</small>
            <div
              style="font-weight:700; font-size:1.05rem; margin-top:0.25rem;"
              :style="`color: ${props.student.status === 'graduated' || props.student.status === 'active' ? '#10b981' : '#f59e0b'};`"
            >
              <span v-if="props.student.status === 'graduated'">
                <Icon name="award" size="16" style="margin-right:4px;" /> Degree / Credential Conferred
              </span>
              <span v-else-if="props.student.status === 'active'">
                <Icon name="check" size="16" style="margin-right:4px;" /> Good Academic Standing
              </span>
              <span v-else-if="props.student.status === 'withdrawn'">
                <Icon name="x-circle" size="16" style="margin-right:4px;" /> Enrollment Withdrawn
              </span>
              <span v-else>
                <Icon name="pause" size="16" style="margin-right:4px;" /> Inactive / On Leave
              </span>
            </div>
          </div>
        </div>

        <div style="background:#061c39; color:#fff; border-radius:16px; padding:1.25rem; margin-top:1rem;">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.5rem;">
            <strong style="color:#d7e7f8; font-size:0.85rem;">Cryptographic Certificate Fingerprint</strong>
            <small style="color:#93c5fd;">Validated at {{ props.verifiedAt || 'Recent' }}</small>
          </div>
          <code style="font-size:0.75rem; word-break:break-all; color:#38ef7d; display:block; background:rgba(0,0,0,0.3); padding:0.5rem 0.75rem; border-radius:8px;">
            {{ props.verificationHash }}
          </code>
          <p style="font-size:0.8rem; color:#cbd5e1; margin:0.75rem 0 0; line-height:1.4;">
            This tamper-evident digital record confirms that the individual above is officially enrolled and active in SmartEdge Tech Academy programs.
          </p>
        </div>

        <div style="margin-top:1.5rem; text-align:center;">
          <Link href="/" class="btn btn-secondary btn-sm">
            <Icon name="arrow-left" style="margin-right:4px;" /> Return to SmartEdge Home
          </Link>
        </div>
      </article>

      <!-- Not Verified Card -->
      <article
        v-else
        class="panel"
        style="background:#fff; border-radius:24px; padding:2.5rem; box-shadow:var(--shadow); border:2px solid #ef4444; text-align:center;"
      >
        <div style="margin-bottom:1rem;">
          <Icon name="alert-triangle" size="48" style="color:#dc2626; margin:0 auto;" />
        </div>
        <Badge type="denied" style="font-size:0.9rem; padding:0.4rem 1rem;">
          Credential Not Found
        </Badge>
        <h2 style="margin:1rem 0 0.5rem; font-size:1.4rem; color:var(--navy); font-weight:800;">
          Unverified Identifier: {{ props.studentNumber }}
        </h2>
        <p style="color:var(--muted); max-width:550px; margin:0 auto 1.5rem; line-height:1.5;">
          The student number provided does not correspond to an active or archived student record in the SmartEdge Academic Registry.
        </p>
        <Link href="/" class="btn btn-secondary btn-sm">
          <Icon name="arrow-left" style="margin-right:4px;" /> Return to Home
        </Link>
      </article>
    </section>
  </PublicLayout>
</template>

<style scoped>
@media (max-width: 600px) {
  .panel {
    padding: 1.25rem 1rem !important;
  }
}
</style>

