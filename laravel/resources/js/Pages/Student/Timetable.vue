<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';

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
  studentProfile?: any;
  weeklyTimetable?: TimetableSlotItem[];
  activeTermName?: string;
}>();

const timetableSlots = computed(() => props.weeklyTimetable || []);

const selectedDay = ref('All');

const availableDays = computed(() => {
  const days = new Set<string>();
  timetableSlots.value.forEach(slot => {
    if (slot.day_of_week) days.add(slot.day_of_week);
  });
  return ['All', ...Array.from(days)];
});

const filteredSlots = computed(() => {
  if (selectedDay.value === 'All') return timetableSlots.value;
  return timetableSlots.value.filter(s => s.day_of_week === selectedDay.value);
});
</script>

<template>
  <PortalLayout
    :page-header-title="'Weekly Lab Timetable'"
    page-header-subtitle="Paynesville Main Campus · Scheduled workstation laboratory shifts"
    active-sidebar="timetable"
  >
    <Head title="Weekly Lab Timetable | SmartEdge Tech Academy" />

    <!-- Hero Header -->
    <div
      class="panel"
      style="background: linear-gradient(135deg, rgba(4, 19, 39, 0.95), rgba(9, 35, 69, 0.88)), url('/assets/images/campus-life-student-services-2026.webp'); background-size: cover; background-position: center; border-radius: 20px; padding: 2rem; margin-bottom: 1.75rem; color: #fff;"
    >
      <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1.5rem;">
        <div>
          <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 0.5rem;">
            <span style="background: rgba(255,255,255,0.14); color: #93c5fd; font-size: 0.78rem; font-weight: 750; padding: 0.25rem 0.65rem; border-radius: 12px; font-family: monospace;">
              {{ props.activeTermName || 'Current Cohort Intake' }}
            </span>
            <span style="background: #166534; color: #dcfce7; font-size: 0.75rem; font-weight: 750; padding: 0.25rem 0.65rem; border-radius: 12px;">
              Paynesville Campus Labs
            </span>
          </div>

          <h1 style="color: #fff; font-size: 1.85rem; font-weight: 800; margin: 0 0 0.45rem;">
            My Weekly Laboratory Timetable
          </h1>
          <p style="color: #cbd5e1; font-size: 0.95rem; max-width: 720px; margin: 0; line-height: 1.55;">
            Assigned workstation sessions with instructor mentoring. Physical attendance is logged at the start of each laboratory shift.
          </p>
        </div>

        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
          <Link href="/student/attendance" class="btn btn-secondary" style="font-size: 0.85rem;">
            <Icon name="check-circle" style="margin-right: 6px;" /> Workstation Attendance Ledger
          </Link>
          <Link href="/student/courses" class="btn btn-secondary" style="font-size: 0.85rem;">
            <Icon name="book-open" style="margin-right: 6px;" /> Active Short Courses
          </Link>
        </div>
      </div>
    </div>

    <!-- Day Filter Toolbar -->
    <div
      v-if="availableDays.length > 2"
      style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1.25rem; align-items: center;"
    >
      <span style="font-size: 0.85rem; font-weight: 750; color: #475569; margin-right: 4px;">Filter by Day:</span>
      <button
        v-for="day in availableDays"
        :key="day"
        type="button"
        class="btn btn-sm"
        :class="selectedDay === day ? 'btn-primary' : 'btn-secondary'"
        style="padding: 0.35rem 0.85rem; font-size: 0.82rem;"
        @click="selectedDay = day"
      >
        {{ day }}
      </button>
    </div>

    <!-- Timetable Roster Table / Card -->
    <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
      <div class="panel-head" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
        <div>
          <span class="eyebrow" style="color: var(--blue); font-size: 0.75rem; text-transform: uppercase; font-weight: 800; letter-spacing: 0.05em;">
            Workstation Shift Allocations
          </span>
          <h3 style="color: var(--navy); font-weight: 800; margin: 0.2rem 0 0; font-size: 1.25rem;">
            Scheduled Practical Sessions
          </h3>
        </div>
        <span style="font-size: 0.82rem; font-weight: 750; color: #0284c7; background: #e0f2fe; padding: 4px 12px; border-radius: 8px;">
          {{ filteredSlots.length }} Session{{ filteredSlots.length === 1 ? '' : 's' }} Listed
        </span>
      </div>

      <div v-if="filteredSlots.length > 0" style="overflow-x: auto;">
        <table class="table" style="width: 100%; border-collapse: collapse;">
          <thead>
            <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; font-size: 0.82rem; color: #64748b;">
              <th style="padding: 0.75rem 0.65rem;">Day &amp; Time</th>
              <th style="padding: 0.75rem 0.65rem;">Course &amp; Section</th>
              <th style="padding: 0.75rem 0.65rem;">Lab Facility &amp; Room</th>
              <th style="padding: 0.75rem 0.65rem;">Format</th>
              <th style="padding: 0.75rem 0.65rem;">Lead Instructor</th>
              <th style="padding: 0.75rem 0.65rem;">Session Focus</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(slot, sIdx) in filteredSlots"
              :key="sIdx"
              style="border-bottom: 1px solid #f1f5f9; font-size: 0.88rem;"
            >
              <td style="padding: 0.85rem 0.65rem;">
                <strong style="color: var(--navy); display: block; font-size: 0.95rem;">{{ slot.day_of_week }}</strong>
                <span style="color: #64748b; font-size: 0.82rem; font-family: monospace;">{{ slot.timeRange }}</span>
              </td>
              <td style="padding: 0.85rem 0.65rem;">
                <div style="font-weight: 800; color: var(--navy);">{{ slot.courseTitle }}</div>
                <span style="font-family: monospace; font-size: 0.78rem; color: #0284c7; background: #e0f2fe; padding: 1px 6px; border-radius: 4px;">
                  {{ slot.sectionCode }}
                </span>
              </td>
              <td style="padding: 0.85rem 0.65rem;">
                <span style="font-weight: 700; color: #334155; display: block;">{{ slot.roomName }}</span>
                <small style="color: #64748b; font-family: monospace;">{{ slot.roomCode }}</small>
              </td>
              <td style="padding: 0.85rem 0.65rem;">
                <span style="background: #e0f2fe; color: #0369a1; font-size: 0.78rem; font-weight: 750; padding: 2px 8px; border-radius: 6px;">
                  {{ slot.sessionType || 'Hands-On Lab' }}
                </span>
              </td>
              <td style="padding: 0.85rem 0.65rem; color: #475569; font-weight: 600;">
                {{ slot.instructorName }}
              </td>
              <td style="padding: 0.85rem 0.65rem; color: #64748b; font-size: 0.82rem;">
                {{ slot.notes || 'Workstation practical exercises & mentorship' }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else style="padding: 2.5rem 1rem; text-align: center; color: var(--muted); background: #f8fafc; border-radius: 12px; border: 1px dashed var(--line);">
        <Icon name="calendar" size="36" style="color: #cbd5e1; margin-bottom: 0.5rem;" />
        <h4 style="margin: 0 0 0.25rem; color: var(--navy); font-weight: 800;">Standard Intake Lab Shift Active</h4>
        <p style="margin: 0 auto; max-width: 540px; font-size: 0.88rem; line-height: 1.55;">
          Your intake shift runs on schedule at our Paynesville Campus physical laboratories. If you need to request a morning, afternoon, or weekend shift change, submit a ticket to Student Affairs.
        </p>
      </div>
    </div>
  </PortalLayout>
</template>
