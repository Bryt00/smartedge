<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import Pagination from '@/Components/Pagination.vue';

interface AttendanceLogItem {
  id?: number;
  sessionDate: string;
  courseCode: string;
  courseTitle: string;
  sectionCode: string;
  status: string;
  remarks?: string;
}

interface PaginationData {
  data: AttendanceLogItem[];
  links: any[];
  from: number | null;
  to: number | null;
  total: number;
  current_page: number;
}

const props = defineProps<{
  studentProfile?: any;
  attendanceRate?: number;
  attendanceLog?: AttendanceLogItem[];
  attendancePaginated?: PaginationData | null;
  studentRiskAlerts?: string[];
}>();

const currentRate = computed(() => props.attendanceRate ?? 100);

const isCompliant = computed(() => currentRate.value >= 80);

const recordsList = computed(() => {
  if (props.attendancePaginated?.data && props.attendancePaginated.data.length > 0) {
    return props.attendancePaginated.data;
  }
  return props.attendanceLog || [];
});
</script>

<template>
  <PortalLayout
    :page-header-title="'Workstation Attendance Ledger'"
    page-header-subtitle="Paynesville Main Campus · 80% Practical compliance requirement"
    active-sidebar="attendance"
  >
    <Head title="Workstation Attendance | SmartEdge Tech Academy" />

    <!-- Compliance Hero Banner -->
    <div
      class="panel"
      style="background: linear-gradient(135deg, rgba(4, 19, 39, 0.95), rgba(9, 35, 69, 0.88)), url('/assets/images/campus-life-student-services-2026.webp'); background-size: cover; background-position: center; border-radius: 20px; padding: 2rem; margin-bottom: 1.75rem; color: #fff;"
    >
      <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1.5rem;">
        <div>
          <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 0.5rem;">
            <span style="background: rgba(255,255,255,0.14); color: #93c5fd; font-size: 0.78rem; font-weight: 750; padding: 0.25rem 0.65rem; border-radius: 12px; font-family: monospace;">
              {{ props.studentProfile?.student_number || props.studentProfile?.studentNumber || 'SEA-STU' }}
            </span>
            <Badge :type="isCompliant ? 'approved' : 'denied'">
              {{ isCompliant ? 'Certification Eligible' : 'Attendance Warning' }}
            </Badge>
          </div>

          <h1 style="color: #fff; font-size: 1.85rem; font-weight: 800; margin: 0 0 0.45rem;">
            Practical Lab Attendance Tracker
          </h1>
          <p style="color: #cbd5e1; font-size: 0.95rem; max-width: 720px; margin: 0; line-height: 1.55;">
            Our accelerated short courses are built on intensive, instructor-led laboratory work. A minimum of <strong>80% workstation check-in attendance</strong> is required to qualify for certificate conferral.
          </p>
        </div>

        <div style="text-align: right; background: rgba(255,255,255,0.08); padding: 1.25rem 1.75rem; border-radius: 16px; border: 1px solid rgba(255,255,255,0.15); min-width: 180px;">
          <div style="font-size: 2.25rem; font-weight: 850; color: #fff; line-height: 1;">
            {{ currentRate }}%
          </div>
          <small :style="isCompliant ? 'color: #86efac;' : 'color: #fca5a5;'" style="font-weight: 750; font-size: 0.82rem; display: block; margin-top: 6px;">
            {{ isCompliant ? 'Good Standing' : 'Below 80% Requirement' }}
          </small>
        </div>
      </div>
    </div>

    <!-- Attendance Meter Card -->
    <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow); margin-bottom: 1.5rem;">
      <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem; font-weight: 750; color: #334155; margin-bottom: 0.5rem;">
        <span>Lab Workstation Presence</span>
        <span style="color: #64748b;">Threshold: <strong>80% Required</strong></span>
      </div>
      <div style="height: 12px; background: #e2e8f0; border-radius: 8px; position: relative; overflow: hidden; margin-bottom: 0.75rem;">
        <div
          style="height: 100%; border-radius: 8px; transition: width 0.4s ease;"
          :style="`width: ${currentRate}%; background: ${isCompliant ? '#10b981' : '#f59e0b'};`"
        />
      </div>
      <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: #64748b; flex-wrap: wrap; gap: 8px;">
        <span>Check-in is verified by your lab tutor at the beginning of each physical laboratory session.</span>
        <span v-if="!isCompliant" style="color: #dc2626; font-weight: 750;">
          Contact Academic Advising to discuss make-up lab hours.
        </span>
      </div>
    </div>

    <!-- Attendance Ledger Table with Pagination -->
    <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
      <div class="panel-head" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
        <div>
          <span class="eyebrow" style="color: var(--blue); font-size: 0.75rem; text-transform: uppercase; font-weight: 800; letter-spacing: 0.05em;">
            Workstation Check-In Ledger
          </span>
          <h3 style="color: var(--navy); font-weight: 800; margin: 0.2rem 0 0; font-size: 1.25rem;">
            Individual Laboratory Sessions
          </h3>
        </div>
        <span v-if="props.attendancePaginated?.total !== undefined" style="font-size: 0.82rem; font-weight: 700; color: #64748b; background: #f1f5f9; padding: 4px 10px; border-radius: 8px;">
          {{ props.attendancePaginated.total }} Records Total
        </span>
      </div>

      <div v-if="recordsList.length > 0" style="overflow-x: auto;">
        <table class="table" style="width: 100%; border-collapse: collapse;">
          <thead>
            <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; font-size: 0.82rem; color: #64748b;">
              <th style="padding: 0.75rem 0.65rem;">Session Date</th>
              <th style="padding: 0.75rem 0.65rem;">Course Code</th>
              <th style="padding: 0.75rem 0.65rem;">Course Title &amp; Section</th>
              <th style="padding: 0.75rem 0.65rem;">Attendance Status</th>
              <th style="padding: 0.75rem 0.65rem;">Instructor Remarks</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(rec, rIdx) in recordsList"
              :key="rec.id || rIdx"
              style="border-bottom: 1px solid #f1f5f9; font-size: 0.88rem;"
            >
              <td style="padding: 0.8rem 0.65rem; color: #334155; font-weight: 700;">
                {{ rec.sessionDate }}
              </td>
              <td style="padding: 0.8rem 0.65rem;">
                <span style="font-family: monospace; font-size: 0.82rem; font-weight: 800; color: #0284c7; background: #e0f2fe; padding: 2px 8px; border-radius: 5px;">
                  {{ rec.courseCode }}
                </span>
              </td>
              <td style="padding: 0.8rem 0.65rem;">
                <strong style="color: var(--navy);">{{ rec.courseTitle }}</strong>
                <span style="font-size: 0.78rem; color: #64748b; display: block;">Section {{ rec.sectionCode }}</span>
              </td>
              <td style="padding: 0.8rem 0.65rem;">
                <span
                  style="font-size: 0.78rem; font-weight: 800; padding: 3px 10px; border-radius: 6px; text-transform: capitalize; display: inline-block;"
                  :style="rec.status === 'present' ? 'background:#dcfce7; color:#166534;' : (rec.status === 'late' ? 'background:#fef3c7; color:#92400e;' : 'background:#fee2e2; color:#991b1b;')"
                >
                  {{ rec.status }}
                </span>
              </td>
              <td style="padding: 0.8rem 0.65rem; color: #64748b; font-size: 0.84rem;">
                {{ rec.remarks || 'Regular laboratory workstation check-in' }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else style="padding: 2.5rem 1rem; text-align: center; color: var(--muted); background: #f8fafc; border-radius: 12px; border: 1px dashed var(--line);">
        <Icon name="check-circle" size="36" style="color: #cbd5e1; margin-bottom: 0.5rem;" />
        <h4 style="margin: 0 0 0.25rem; color: var(--navy); font-weight: 800;">Clean Attendance Record</h4>
        <p style="margin: 0 auto; max-width: 500px; font-size: 0.88rem; line-height: 1.55;">
          No unexcused absences recorded. Attend your weekly workstation shifts on schedule to maintain a 100% compliance record.
        </p>
      </div>

      <!-- Pagination Controls -->
      <Pagination
        v-if="props.attendancePaginated && props.attendancePaginated.links"
        :links="props.attendancePaginated.links"
        :from="props.attendancePaginated.from"
        :to="props.attendancePaginated.to"
        :total="props.attendancePaginated.total"
      />
    </div>
  </PortalLayout>
</template>
