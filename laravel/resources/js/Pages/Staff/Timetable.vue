<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

interface TermItem {
  id: number;
  code: string;
  name: string;
  academicYear?: { name: string };
}

interface ClassroomItem {
  id: number;
  name: string;
  code: string;
  type: string;
  capacity: number;
}

interface SectionItem {
  id: number;
  code: string;
  course_title?: string;
  instructor_name?: string;
}

interface TimetableSlotItem {
  id: number;
  day_of_week: string;
  start_time: string;
  end_time: string;
  classroom_name: string;
  course_code: string;
  course_title: string;
  instructor_name: string;
  section_code: string;
}

const props = defineProps<{
  activeTerm?: TermItem | null;
  terms?: TermItem[];
  classrooms?: ClassroomItem[];
  sections?: SectionItem[];
  slots?: TimetableSlotItem[];
  canManage?: boolean;
  filters?: {
    term_id?: number;
    classroom_id?: number;
    instructor_id?: number;
    day_of_week?: string;
  };
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const stats = [
  {
    icon: 'calendar',
    value: props.activeTerm?.name || 'Term 1',
    label: 'Active Academic Term',
    subtext: props.activeTerm?.academicYear?.name || '2026/2027',
    type: 'approved' as const,
  },
  {
    icon: 'home',
    value: props.classrooms?.length || 0,
    label: 'Classrooms & Labs',
    subtext: 'Campus Facilities',
    type: 'new' as const,
  },
  {
    icon: 'book',
    value: props.sections?.length || 0,
    label: 'Course Sections',
    subtext: props.activeTerm?.code || 'Current Term',
    type: 'new' as const,
  },
  {
    icon: 'clock',
    value: props.slots?.length || 0,
    label: 'Scheduled Weekly Slots',
    subtext: 'Clash-Protected Schedule',
    type: 'approved' as const,
  },
];

const newSlotForm = useForm({
  section_id: '',
  classroom_id: '',
  day_of_week: 'Monday',
  start_time: '09:00',
  end_time: '11:00',
});

function submitSlot() {
  newSlotForm.post('/workspace/timetable/slot', {
    preserveScroll: true,
    onSuccess: () => {
      newSlotForm.reset('section_id', 'classroom_id');
    },
  });
}
</script>

<template>
  <PortalLayout title="Academic Timetable">
    <Head title="Academic Scheduling &amp; Master Timetable Builder | SmartEdge Tech Academy" />

    <FlashAlert :flash="props.flash" />

    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.94),rgba(9,35,69,.82)),url('/assets/images/future-tech-classroom.webp');"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Academic Operations &middot; Timetable &amp; Room Allocation</span>
        <h2>Academic Scheduling &amp; Master Timetable Builder</h2>
        <p>
          Manage academic years, terms, course sections, and laboratory allocations with real-time instructor and classroom clash detection.
        </p>
      </div>
      <div class="btn-row">
        <Link class="btn btn-primary" href="/workspace">
          <Icon name="arrow-left" style="margin-right:6px;" /> Return to Workspace
        </Link>
      </div>
    </div>

    <StatGrid :stats="stats" />

    <!-- Schedule Weekly Slots Grid -->
    <section class="panel" style="margin-top: 1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Master Timetable Sessions</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Scheduled sessions across all tracks.</p>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Day</th>
              <th>Time Window</th>
              <th>Course</th>
              <th>Section</th>
              <th>Instructor</th>
              <th>Classroom / Lab</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="slot in (props.slots || [])" :key="slot.id">
              <td><strong>{{ slot.day_of_week }}</strong></td>
              <td>
                <Icon name="clock" size="14" style="margin-right:4px; color:var(--blue);" />
                {{ slot.start_time }} - {{ slot.end_time }}
              </td>
              <td>
                <strong>{{ slot.course_code }}</strong>
                <div style="font-size:0.82rem; color:var(--muted);">{{ slot.course_title }}</div>
              </td>
              <td><span class="badge badge-normal">{{ slot.section_code }}</span></td>
              <td>{{ slot.instructor_name }}</td>
              <td>
                <Badge type="approved">
                  <Icon name="home" size="12" style="margin-right:4px;" /> {{ slot.classroom_name }}
                </Badge>
              </td>
            </tr>
            <tr v-if="!props.slots || props.slots.length === 0">
              <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No timetable slots scheduled for this term.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Create Slot Builder -->
    <section v-if="props.canManage" id="schedule-slot-builder" class="panel" style="margin-top: 1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Schedule New Timetable Slot</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Clash detection ensures no instructor or room is double-booked simultaneously.</p>
        </div>
      </div>

      <form @submit.prevent="submitSlot">
        <div v-if="newSlotForm.errors.section_id || newSlotForm.errors.classroom_id" class="notice notice-error" style="margin-bottom:1rem;">
          <Icon name="alert-triangle" style="margin-right:6px;" />
          {{ newSlotForm.errors.section_id || newSlotForm.errors.classroom_id }}
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:1rem;">
          <div>
            <label style="display:block; font-weight:700; font-size:0.85rem; margin-bottom:0.3rem;">Course Section *</label>
            <select v-model="newSlotForm.section_id" class="select" required style="width:100%; padding:0.55rem; border-radius:8px; border:1px solid var(--line);">
              <option value="">Select section</option>
              <option v-for="sec in (props.sections || [])" :key="sec.id" :value="sec.id">
                {{ sec.code }} ({{ sec.course_title }})
              </option>
            </select>
          </div>

          <div>
            <label style="display:block; font-weight:700; font-size:0.85rem; margin-bottom:0.3rem;">Classroom / Lab *</label>
            <select v-model="newSlotForm.classroom_id" class="select" required style="width:100%; padding:0.55rem; border-radius:8px; border:1px solid var(--line);">
              <option value="">Select room</option>
              <option v-for="rm in (props.classrooms || [])" :key="rm.id" :value="rm.id">
                {{ rm.name }} (Cap: {{ rm.capacity }})
              </option>
            </select>
          </div>

          <div>
            <label style="display:block; font-weight:700; font-size:0.85rem; margin-bottom:0.3rem;">Day of Week *</label>
            <select v-model="newSlotForm.day_of_week" class="select" required style="width:100%; padding:0.55rem; border-radius:8px; border:1px solid var(--line);">
              <option value="Monday">Monday</option>
              <option value="Tuesday">Tuesday</option>
              <option value="Wednesday">Wednesday</option>
              <option value="Thursday">Thursday</option>
              <option value="Friday">Friday</option>
              <option value="Saturday">Saturday</option>
            </select>
          </div>

          <div>
            <label style="display:block; font-weight:700; font-size:0.85rem; margin-bottom:0.3rem;">Start Time *</label>
            <input v-model="newSlotForm.start_time" type="time" class="input" required style="width:100%; padding:0.5rem; border-radius:8px; border:1px solid var(--line);">
          </div>

          <div>
            <label style="display:block; font-weight:700; font-size:0.85rem; margin-bottom:0.3rem;">End Time *</label>
            <input v-model="newSlotForm.end_time" type="time" class="input" required style="width:100%; padding:0.5rem; border-radius:8px; border:1px solid var(--line);">
          </div>
        </div>

        <div style="margin-top:1.25rem;">
          <button type="submit" class="btn btn-primary" :disabled="newSlotForm.processing">
            <Icon name="calendar" style="margin-right:6px;" />
            {{ newSlotForm.processing ? 'Checking Clashes...' : 'Commit Slot to Master Schedule' }}
          </button>
        </div>
      </form>
    </section>
  </PortalLayout>
</template>

