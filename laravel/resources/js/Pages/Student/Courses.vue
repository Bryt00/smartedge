<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';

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

const props = defineProps<{
  studentProfile?: any;
  enrollments?: EnrollmentItem[];
  avgProgress?: number;
}>();

const enrollmentsList = computed(() => props.enrollments || []);

const studentName = computed(() => {
  return props.studentProfile?.full_name
    || `${props.studentProfile?.first_name || ''} ${props.studentProfile?.last_name || ''}`.trim()
    || 'Student';
});
</script>

<template>
  <PortalLayout
    :page-header-title="'Active Short Courses'"
    page-header-subtitle="Instructor-led practical technical tracks and LMS classroom launchpad"
    active-sidebar="courses"
  >
    <Head title="Active Short Courses | SmartEdge Tech Academy" />

    <!-- Header Hero Banner -->
    <div
      class="courses-banner"
      style="background: linear-gradient(135deg, rgba(4, 19, 39, 0.95), rgba(9, 35, 69, 0.88)), url('/assets/images/campus-life-student-services-2026.webp'); background-size: cover; background-position: center; border-radius: 20px; padding: 2rem; margin-bottom: 1.75rem; color: #fff; position: relative; overflow: hidden;"
    >
      <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1.5rem; position: relative; z-index: 2;">
        <div>
          <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 0.5rem;">
            <span style="background: rgba(255,255,255,0.14); color: #93c5fd; font-size: 0.78rem; font-weight: 750; padding: 0.25rem 0.65rem; border-radius: 12px; font-family: monospace;">
              {{ props.studentProfile?.student_number || props.studentProfile?.studentNumber || 'SEA-STU' }}
            </span>
            <Badge type="approved">
              {{ enrollmentsList.length }} Course{{ enrollmentsList.length === 1 ? '' : 's' }} Enrolled
            </Badge>
          </div>
          <h1 style="color: #fff; font-size: 1.85rem; font-weight: 800; margin: 0 0 0.45rem;">
            Hands-On Short Course Curriculum
          </h1>
          <p style="color: #cbd5e1; font-size: 0.95rem; max-width: 720px; margin: 0; line-height: 1.55;">
            SmartEdge courses are instructor-led intensive tracks conducted at our Paynesville Campus physical laboratories. Access tutor lesson guides, submit practical lab assignments, and track milestone competencies.
          </p>
        </div>

        <!-- Quick navigation chips -->
        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
          <Link href="/student/timetable" class="btn btn-secondary" style="font-size: 0.85rem;">
            <Icon name="calendar" style="margin-right: 6px;" /> View Lab Timetable
          </Link>
          <Link href="/student/attendance" class="btn btn-secondary" style="font-size: 0.85rem;">
            <Icon name="check-circle" style="margin-right: 6px;" /> Attendance Record
          </Link>
          <Link href="/student/activities" class="btn btn-secondary" style="font-size: 0.85rem;">
            <Icon name="file-text" style="margin-right: 6px;" /> Quizzes &amp; Dropboxes
          </Link>
        </div>
      </div>
    </div>

    <!-- Active Courses Grid -->
    <div v-if="enrollmentsList.length > 0" style="display: flex; flex-direction: column; gap: 1.5rem;">
      <div
        v-for="enr in enrollmentsList"
        :key="enr.id"
        class="panel"
        style="background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); box-shadow: var(--shadow); transition: all 0.2s ease;"
      >
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
          <div style="max-width: 650px;">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 0.4rem;">
              <span style="font-family: monospace; font-size: 0.88rem; font-weight: 800; color: #0284c7; background: #e0f2fe; padding: 2px 10px; border-radius: 6px;">
                {{ enr.code || enr.course_code || 'CRS' }}
              </span>
              <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;">
                Section {{ enr.sectionCode || enr.section_code || 'A' }}
              </span>
              <Badge :type="enr.status === 'completed' ? 'approved' : 'new'">
                {{ enr.status === 'completed' ? 'Completed' : 'Active Track' }}
              </Badge>
            </div>

            <h2 style="margin: 0.25rem 0 0.5rem; color: var(--navy); font-size: 1.35rem; font-weight: 800;">
              {{ enr.title || enr.course_title || 'Accelerated Technical Track' }}
            </h2>

            <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; font-size: 0.85rem; color: #64748b;">
              <div style="display: flex; align-items: center; gap: 5px;">
                <Icon name="user" size="14" style="color: #0284c7;" />
                <span>Instructor: <strong>{{ enr.instructor_name || 'Faculty Mentor' }}</strong></span>
              </div>
              <div style="display: flex; align-items: center; gap: 5px;">
                <Icon name="calendar" size="14" style="color: #10b981;" />
                <span>Enrolled: <strong>{{ enr.enrolledAt || 'Current Cohort' }}</strong></span>
              </div>
              <div style="display: flex; align-items: center; gap: 5px;">
                <Icon name="map-pin" size="14" style="color: #f59e0b;" />
                <span>Paynesville Physical Lab Workstation</span>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
            <Link
              :href="enr.lmsUrl || `/student/courses/${enr.code || enr.course_code}`"
              class="btn btn-primary"
              style="padding: 0.6rem 1.25rem; font-size: 0.9rem;"
            >
              <Icon name="book-open" style="margin-right: 6px;" /> Launch Classroom &amp; Lessons
            </Link>
            <Link
              v-if="enr.status === 'completed' || (enr.progress ?? enr.progress_percent ?? 0) >= 100"
              :href="enr.certificateUrl || `/student/courses/${enr.code || enr.course_code}/certificate`"
              class="btn btn-secondary"
              style="padding: 0.6rem 1.15rem; font-size: 0.9rem;"
            >
              <Icon name="award" style="margin-right: 6px;" /> View Certificate
            </Link>
          </div>
        </div>

        <!-- Practical Lab Progress -->
        <div style="background: #f8fafc; border-radius: 12px; padding: 1.25rem; border: 1px solid #e2e8f0;">
          <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem; font-weight: 700; color: #334155; margin-bottom: 0.5rem;">
            <div style="display: flex; align-items: center; gap: 6px;">
              <Icon name="activity" size="16" style="color: #0284c7;" />
              <span>Hands-On Laboratory &amp; Assessment Completion</span>
            </div>
            <span style="color: #0284c7; font-size: 1rem; font-weight: 800;">
              {{ enr.progress ?? enr.progress_percent ?? 0 }}%
            </span>
          </div>

          <div style="height: 10px; background: #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 0.75rem;">
            <div
              style="height: 100%; background: linear-gradient(90deg, #0284c7 0%, #10b981 100%); border-radius: 8px; transition: width 0.4s ease;"
              :style="`width: ${enr.progress ?? enr.progress_percent ?? 0}%;`"
            />
          </div>

          <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: #64748b; flex-wrap: wrap; gap: 8px;">
            <span>Complete weekly instructor checkpoints and practical capstone projects to qualify for graduation.</span>
            <Link :href="`/student/courses/${enr.code || enr.course_code}`" style="color: #0284c7; font-weight: 750; text-decoration: none;">
              Open Course Syllabus &amp; Materials &rarr;
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div
      v-else
      class="panel"
      style="padding: 3rem 1.5rem; text-align: center; color: var(--muted); background: #fff; border-radius: 16px; border: 1px dashed var(--line);"
    >
      <Icon name="book" size="40" style="color: #cbd5e1; margin-bottom: 0.75rem;" />
      <h3 style="margin: 0 0 0.35rem; color: var(--navy); font-weight: 800;">No Active Course Enrollments</h3>
      <p style="margin: 0 auto; max-width: 520px; font-size: 0.9rem; line-height: 1.6;">
        Your student profile is active, but you have not yet been assigned to an active course section. Please check with the Admissions and Academic Advising desk to assign your physical lab workstation.
      </p>
      <div style="margin-top: 1.25rem;">
        <Link href="/student/support" class="btn btn-secondary">
          <Icon name="message-square" style="margin-right: 6px;" /> Contact Student Advising
        </Link>
      </div>
    </div>
  </PortalLayout>
</template>
