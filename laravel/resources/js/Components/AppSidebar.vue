<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Icon from './Icon.vue';
import type { PageProps } from '../types';

const props = defineProps<{
  activeSidebar?: string;
  deptSlug?: string;
  mobileOpen?: boolean;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const page = usePage<PageProps>();
const user = computed(() => page.props.auth?.user);
const role = computed(() => user.value?.role || (user.value?.roles && user.value.roles[0]) || 'public');

const isSuperAdmin = computed(() => role.value === 'super_admin' || Boolean(user.value?.roles?.includes('super_admin')));
const isDirector = computed(() => role.value === 'academy_director' || Boolean(user.value?.roles?.includes('academy_director')));
const isInstructor = computed(() => role.value === 'instructor' || Boolean(user.value?.roles?.includes('instructor')));
const isStudent = computed(() => role.value === 'student' || Boolean(user.value?.roles?.includes('student') && !isSuperAdmin.value && !isDirector.value && !isInstructor.value));
const isStaff = computed(() => !isStudent.value && (role.value !== 'student' || Boolean(user.value?.roles?.some(r => ['super_admin', 'academy_director', 'admissions_leadership', 'department_lead', 'finance', 'department_officer', 'instructor'].includes(r)))));
const canAdmissions = computed(() => !isStudent.value && (user.value?.permissions?.includes('admissions.view') || ['admissions_leadership', 'super_admin', 'academy_director'].includes(role.value)));
const canFinance = computed(() => !isStudent.value && (user.value?.permissions?.includes('finance.view') || ['finance', 'super_admin', 'academy_director'].includes(role.value)));
const canCases = computed(() => !isStudent.value && !isInstructor.value && (user.value?.permissions?.includes('cases.view') || !['student', 'instructor'].includes(role.value)));
const canAudit = computed(() => !isStudent.value && (user.value?.permissions?.includes('audit.view') || isSuperAdmin.value || isDirector.value));
const canTimetable = computed(() => !isStudent.value && (user.value?.permissions?.includes('timetable.view') || ['super_admin', 'academy_director', 'admissions_leadership', 'department_lead', 'department_officer', 'instructor'].includes(role.value)));
const canCommunications = computed(() => !isStudent.value && (user.value?.permissions?.includes('communications.view') || ['super_admin', 'academy_director', 'admissions_leadership', 'department_lead'].includes(role.value)));

const currentHash = ref(typeof window !== 'undefined' ? window.location.hash : '');

function onHashChange() {
  currentHash.value = typeof window !== 'undefined' ? window.location.hash : '';
}

onMounted(() => {
  if (typeof window !== 'undefined') {
    currentHash.value = window.location.hash;
    window.addEventListener('hashchange', onHashChange);
  }
});

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('hashchange', onHashChange);
  }
});

function navigateTeachingPortal() {
  emit('close');
  currentHash.value = '';
  if (typeof window !== 'undefined' && window.location.pathname === '/instructor') {
    window.scrollTo({ top: 0, behavior: 'smooth' });
    history.replaceState(null, '', '/instructor');
  }
}

function navigateInstructorHash(hash: string, e: MouseEvent) {
  emit('close');
  currentHash.value = hash;
  if (typeof window !== 'undefined') {
    const currentPath = window.location.pathname;
    if (currentPath === '/instructor') {
      e.preventDefault();
      const el = document.querySelector(hash);
      if (el) {
        el.scrollIntoView({ behavior: 'smooth' });
        history.replaceState(null, '', hash);
      }
      return;
    }
  }
  e.preventDefault();
  router.visit(`/instructor${hash}`);
}

const userInitials = computed(() => {
  const name = user.value?.name || '';
  if (!name) return 'SE';
  const parts = name.trim().split(/\s+/);
  if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
});

const userRoleBadge = computed(() => {
  if (isStudent.value) return 'Student';
  if (isSuperAdmin.value) return 'Super Admin';
  if (isDirector.value) return 'Academy Director';
  if (isInstructor.value) return 'Faculty Instructor';
  if (canAdmissions.value) return 'Admissions Lead';
  if (canFinance.value) return 'Finance Officer';
  return (role.value || '').replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
});

function handleLogout() {
  emit('close');
  router.post('/logout');
}

function handleLinkClick() {
  emit('close');
}

function isItemActive(slugs: string[], urlPath?: string): boolean {
  if (slugs.includes(props.activeSidebar || '')) return true;
  if (urlPath && page.url) {
    const currentPath = page.url.split('?')[0].split('#')[0];
    if (currentPath === urlPath) return true;
    if (urlPath !== '/student' && currentPath.startsWith(urlPath)) return true;
  }
  return false;
}
</script>

<template>
  <aside id="sidebar" :class="['sidebar', { open: props.mobileOpen }]">
    <!-- Header Brand Row -->
    <div class="sidebar-header-row">
      <Link class="brand" :href="isStudent ? '/student' : '/workspace'" @click="handleLinkClick">
        <img class="brand-logo" src="/assets/images/smartedge-logo.png" alt="SmartEdge Logo">
        <span class="brand-copy">
          <strong>SmartEdge Tech Academy</strong>
        </span>
      </Link>
      <button
        type="button"
        class="sidebar-close-btn"
        aria-label="Close navigation"
        @click="emit('close')"
      >
        <Icon name="x" size="18" />
      </button>
    </div>

    <!-- Scrollable Navigation Container -->
    <div class="sidebar-scroll-body">
      <!-- User Profile Card -->
      <div class="user-card">
        <div class="user-avatar-wrap">
          <div class="user-avatar">
            {{ userInitials }}
          </div>
          <span class="avatar-status-dot" title="Authenticated &amp; Online" />
        </div>
        <div class="user-info">
          <strong class="user-name">{{ user?.name || 'Authorized User' }}</strong>
          <div class="user-badges">
            <span class="user-role-pill" :class="{ 'role-student': isStudent }">
              {{ userRoleBadge }}
            </span>
            <span v-if="isStudent && user?.student_number" class="user-id-chip">
              {{ user.student_number }}
            </span>
          </div>
          <small v-if="isStudent && user?.program_name" class="user-program-sub">
            {{ user.program_name }}
          </small>
        </div>
      </div>

      <!-- ============================================== -->
      <!-- SECTION A: STUDENT NAVIGATION (PRACTICAL TRACK) -->
      <!-- ============================================== -->
      <template v-if="isStudent">
        <div class="side-label">My Practical Studies</div>

        <Link
          :class="['side-link', { active: isItemActive(['student', 'dashboard'], '/student') }]"
          href="/student"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="grid" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Student Portal</span>
            <small class="link-sub">Workstation &amp; progress overview</small>
          </div>
        </Link>

        <Link
          :class="['side-link', { active: isItemActive(['courses', 'student-courses'], '/student/courses') }]"
          href="/student/courses"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="book-open" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Active Short Course</span>
            <small class="link-sub">Practical classroom &amp; LMS</small>
          </div>
        </Link>

        <Link
          :class="['side-link', { active: isItemActive(['timetable', 'student-timetable'], '/student/timetable') }]"
          href="/student/timetable"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="calendar" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Weekly Lab Timetable</span>
            <small class="link-sub">Paynesville workstation shift</small>
          </div>
        </Link>

        <Link
          :class="['side-link', { active: isItemActive(['attendance', 'student-attendance'], '/student/attendance') }]"
          href="/student/attendance"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="check-circle" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Workstation Attendance</span>
            <small class="link-sub">80% practical requirement</small>
          </div>
        </Link>

        <Link
          :class="['side-link', { active: isItemActive(['activities', 'student-activities'], '/student/activities') }]"
          href="/student/activities"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="file-text" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Quizzes &amp; Capstones</span>
            <small class="link-sub">Practical milestone dropboxes</small>
          </div>
        </Link>

        <div class="side-label">Credentials &amp; Bursary</div>

        <Link
          :class="['side-link', { active: isItemActive(['transcript', 'certificate', 'student-certificate'], '/student/transcript') || isItemActive([], '/student/certificate') }]"
          href="/student/transcript"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="award" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Course Certificate</span>
            <small class="link-sub">Verified completion record</small>
          </div>
        </Link>

        <Link
          :class="['side-link', { active: isItemActive(['tuition', 'student-tuition'], '/student/tuition') }]"
          href="/student/tuition"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="credit-card" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Tuition &amp; Bursary</span>
            <small class="link-sub">Payment slips &amp; MoMo ledger</small>
          </div>
        </Link>

        <Link
          :class="['side-link', { active: isItemActive(['support', 'student-support'], '/student/support') }]"
          href="/student/support"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="message-square" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Advising &amp; Helpdesk</span>
            <small class="link-sub">2-way support ticket dialogue</small>
          </div>
        </Link>
      </template>

      <!-- ============================================== -->
      <!-- SECTION B: STAFF & ADMINISTRATIVE WORKSPACE    -->
      <!-- ============================================== -->
      <template v-else>
        <div class="side-label">Operations &amp; Portals</div>

        <Link
          :class="['side-link', { active: props.activeSidebar === 'dashboard' }]"
          href="/dashboard"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="home" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Central Dashboard</span>
            <small class="link-sub">System-wide command hub</small>
          </div>
        </Link>

        <Link
          v-if="isStaff"
          :class="['side-link', { active: props.activeSidebar === 'workspace' }]"
          href="/workspace"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="grid" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Staff Workspace</span>
            <small class="link-sub">Daily operational duties</small>
          </div>
        </Link>

        <Link
          v-if="isSuperAdmin"
          :class="['side-link', { active: props.activeSidebar === 'super-admin' }]"
          href="/super-admin"
          @click="handleLinkClick"
        >
          <div class="icon-bubble highlight-gold">
            <Icon name="crown" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Super Administrator</span>
            <small class="link-sub">Root governance &amp; security</small>
          </div>
        </Link>

        <Link
          v-if="isDirector"
          :class="['side-link', { active: props.activeSidebar === 'academy-director' }]"
          href="/academy-director"
          @click="handleLinkClick"
        >
          <div class="icon-bubble highlight-gold">
            <Icon name="star" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Academy Director</span>
            <small class="link-sub">Executive leadership desk</small>
          </div>
        </Link>

        <Link
          v-if="canAdmissions"
          :class="['side-link', { active: props.activeSidebar === 'admissions-control' }]"
          href="/admissions-control"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="check-circle" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Admissions Leadership</span>
            <small class="link-sub">Dossier evaluation queue</small>
          </div>
        </Link>

        <Link
          v-if="canAdmissions || isDirector || isSuperAdmin"
          :class="['side-link', { active: props.activeSidebar === 'cohorts' }]"
          href="/workspace/cohorts"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="users" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Cohorts &amp; Intakes</span>
            <small class="link-sub">Capacity &amp; automated waitlist</small>
          </div>
        </Link>

        <Link
          v-if="canCases"
          :class="['side-link', { active: props.activeSidebar === 'department' }]"
          :href="`/department?dept=${encodeURIComponent(props.deptSlug || user?.department_slug || 'academic-advising')}`"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="folder" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Department Workflow</span>
            <small class="link-sub">48h SLA case queues</small>
          </div>
        </Link>

        <Link
          v-if="canFinance"
          :class="['side-link', { active: props.activeSidebar === 'finance' }]"
          href="/finance"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="dollar-sign" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Finance &amp; Accounts</span>
            <small class="link-sub">Tuition ledger &amp; cash/MoMo</small>
          </div>
        </Link>

        <template v-if="isInstructor">
          <div class="side-label">Faculty &amp; Instruction</div>

          <Link
            :class="['side-link', { active: isItemActive(['instructor', 'teaching-portal'], '/instructor') && (!currentHash || currentHash === '#') }]"
            href="/instructor"
            @click="navigateTeachingPortal"
          >
            <div class="icon-bubble">
              <Icon name="grid" size="16" />
            </div>
            <div class="link-meta">
              <span class="link-title">Teaching Portal</span>
              <small class="link-sub">Faculty operations desk</small>
            </div>
          </Link>

          <a
            :class="['side-link', { active: currentHash === '#attendance-roster' }]"
            href="/instructor#attendance-roster"
            @click="navigateInstructorHash('#attendance-roster', $event)"
          >
            <div class="icon-bubble">
              <Icon name="check" size="16" />
            </div>
            <div class="link-meta">
              <span class="link-title">Attendance</span>
              <small class="link-sub">Session roster &amp; compliance</small>
            </div>
          </a>

          <a
            :class="['side-link', { active: currentHash === '#gradebook-section' }]"
            href="/instructor#gradebook-section"
            @click="navigateInstructorHash('#gradebook-section', $event)"
          >
            <div class="icon-bubble">
              <Icon name="sliders" size="16" />
            </div>
            <div class="link-meta">
              <span class="link-title">Spreadsheet Gradebook</span>
              <small class="link-sub">Assessment marks &amp; GPA</small>
            </div>
          </a>

          <a
            :class="['side-link', { active: currentHash === '#lms-courses-section' }]"
            href="/instructor#lms-courses-section"
            @click="navigateInstructorHash('#lms-courses-section', $event)"
          >
            <div class="icon-bubble">
              <Icon name="book" size="16" />
            </div>
            <div class="link-meta">
              <span class="link-title">LMS Studio Modules</span>
              <small class="link-sub">Learning materials &amp; syllabus</small>
            </div>
          </a>

          <a
            :class="['side-link', { active: currentHash === '#timetable-section' }]"
            href="/instructor#timetable-section"
            @click="navigateInstructorHash('#timetable-section', $event)"
          >
            <div class="icon-bubble">
              <Icon name="calendar" size="16" />
            </div>
            <div class="link-meta">
              <span class="link-title">Teaching Timetable</span>
              <small class="link-sub">Lab schedule &amp; workstations</small>
            </div>
          </a>

          <a
            :class="['side-link', { active: currentHash === '#at-risk-section' }]"
            href="/instructor#at-risk-section"
            @click="navigateInstructorHash('#at-risk-section', $event)"
          >
            <div class="icon-bubble">
              <Icon name="alert-triangle" size="16" />
            </div>
            <div class="link-meta">
              <span class="link-title">Early Warnings</span>
              <small class="link-sub">At-risk learner monitor</small>
            </div>
          </a>
        </template>

        <Link
          v-if="canTimetable && !isInstructor"
          :class="['side-link', { active: props.activeSidebar === 'timetable' }]"
          href="/workspace/timetable"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="calendar" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Academic Timetable</span>
            <small class="link-sub">Lab workstation allocations</small>
          </div>
        </Link>

        <Link
          v-if="canCommunications"
          :class="['side-link', { active: props.activeSidebar === 'communications' }]"
          href="/workspace/communications"
          @click="handleLinkClick"
        >
          <div class="icon-bubble">
            <Icon name="megaphone" size="16" />
          </div>
          <div class="link-meta">
            <span class="link-title">Communication Hub</span>
            <small class="link-sub">Academy broadcasts &amp; alerts</small>
          </div>
        </Link>

        <template v-if="canAudit">
          <div class="side-label">Governance &amp; Security</div>
          <Link
            :class="['side-link', { active: props.activeSidebar === 'audit' }]"
            href="/workspace/audit"
            @click="handleLinkClick"
          >
            <div class="icon-bubble">
              <Icon name="shield" size="16" />
            </div>
            <div class="link-meta">
              <span class="link-title">System Logs</span>
              <small class="link-sub">Audit trail &amp; event stream</small>
            </div>
          </Link>
          <Link
            v-if="isSuperAdmin || isDirector"
            :class="['side-link', { active: props.activeSidebar === 'settings' }]"
            href="/workspace/settings"
            @click="handleLinkClick"
          >
            <div class="icon-bubble">
              <Icon name="sliders" size="16" />
            </div>
            <div class="link-meta">
              <span class="link-title">Settings &amp; Policies</span>
              <small class="link-sub">Institutional configurations</small>
            </div>
          </Link>
        </template>

        <template v-if="isSuperAdmin || isDirector || canAdmissions">
          <div class="side-label">Institutional Services</div>
          <Link class="side-link" href="/department?dept=admissions-enrollment" @click="handleLinkClick">
            <div class="icon-bubble"><Icon name="check-circle" size="16" /></div>
            <div class="link-meta"><span class="link-title">Admissions Unit</span><small class="link-sub">Intake screening</small></div>
          </Link>
          <Link class="side-link" href="/department?dept=registrar-records" @click="handleLinkClick">
            <div class="icon-bubble"><Icon name="file-text" size="16" /></div>
            <div class="link-meta"><span class="link-title">Registrar Records</span><small class="link-sub">Transcripts &amp; credentials</small></div>
          </Link>
          <Link class="side-link" href="/department?dept=student-affairs" @click="handleLinkClick">
            <div class="icon-bubble"><Icon name="user-check" size="16" /></div>
            <div class="link-meta"><span class="link-title">Student Affairs</span><small class="link-sub">Campus welfare</small></div>
          </Link>
          <Link class="side-link" href="/department?dept=helpdesk-technology" @click="handleLinkClick">
            <div class="icon-bubble"><Icon name="life-buoy" size="16" /></div>
            <div class="link-meta"><span class="link-title">IT Lab Support</span><small class="link-sub">PC workstations &amp; fiber</small></div>
          </Link>
        </template>
      </template>
    </div>

    <!-- Bottom Account & Logout Dock -->
    <div class="sidebar-account-dock">
      <div class="dock-links">
        <Link
          :class="['dock-link', { active: isItemActive(['mfa-setup', 'mfa'], '/workspace/security/mfa') }]"
          href="/workspace/security/mfa"
          title="Two-Factor Authentication"
          @click="handleLinkClick"
        >
          <Icon name="shield" size="15" />
          <span>2FA Security</span>
        </Link>
        <Link
          :class="['dock-link', { active: isItemActive(['change-password', 'password'], '/change-password') }]"
          href="/change-password"
          title="Change Password"
          @click="handleLinkClick"
        >
          <Icon name="lock" size="15" />
          <span>Password</span>
        </Link>
      </div>

      <button
        class="side-button-logout"
        type="button"
        title="Sign Out of Academy Session"
        @click="handleLogout"
      >
        <Icon name="log-out" size="16" />
        <span>Sign Out</span>
      </button>

      <div class="sidebar-footer-copy">
        <span>SmartEdge Tech Academy &middot; v2.4</span>
        <small>Montserrado County &middot; Monrovia Bypass</small>
      </div>
    </div>
  </aside>
</template>

<style scoped>
.sidebar {
  position: fixed !important;
  top: 0 !important;
  bottom: 0 !important;
  left: 0 !important;
  width: 285px !important;
  height: 100vh !important;
  height: 100dvh !important;
  z-index: 50;
  background: linear-gradient(180deg, #05162d 0%, #072144 45%, #041226 100%) !important;
  border-right: 1px solid rgba(255, 255, 255, 0.08);
  box-shadow: 4px 0 24px rgba(5, 29, 57, 0.15);
  display: flex !important;
  flex-direction: column !important;
  padding: 0 !important;
  box-sizing: border-box;
  color: #dbe8f6;
  user-select: none;
}

/* Header Row */
.sidebar-header-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding: 1.15rem 1rem 0.85rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  flex-shrink: 0;
  background: rgba(5, 22, 45, 0.65);
  backdrop-filter: blur(8px);
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  text-decoration: none;
  color: #ffffff;
  min-width: 0;
}

.brand-logo {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: #ffffff;
  padding: 2px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
  flex-shrink: 0;
}

.brand-copy {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
  min-width: 0;
}

.brand-copy strong {
  font-size: 0.95rem;
  font-weight: 850;
  color: #ffffff;
  letter-spacing: -0.02em;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.brand-copy small {
  font-size: 0.64rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #f2912b;
  margin-top: 2px;
}

.sidebar-close-btn {
  display: none;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.18);
  color: #ffffff;
  cursor: pointer;
  transition: all 0.15s ease;
  flex-shrink: 0;
}

.sidebar-close-btn:hover {
  background: rgba(255, 255, 255, 0.2);
  color: #ffc983;
}

/* Scrollable Main Navigation Body */
.sidebar-scroll-body {
  flex: 1 1 auto;
  overflow-y: auto;
  overflow-x: hidden;
  padding: 1rem 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

/* User Profile Card */
.user-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.8rem;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 14px;
  margin-bottom: 0.9rem;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.08);
}

.user-avatar-wrap {
  position: relative;
  flex-shrink: 0;
}

.user-avatar {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  background: linear-gradient(135deg, #0284c7 0%, #0d5fbc 100%);
  color: #ffffff;
  font-weight: 800;
  font-size: 0.95rem;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 10px rgba(2, 132, 199, 0.35);
  border: 1px solid rgba(255, 255, 255, 0.2);
}

.avatar-status-dot {
  position: absolute;
  bottom: -2px;
  right: -2px;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: #10b981;
  border: 2px solid #061c39;
  box-shadow: 0 0 0 1px rgba(16, 185, 129, 0.4);
}

.user-info {
  min-width: 0;
  flex: 1;
}

.user-name {
  display: block;
  font-size: 0.9rem;
  font-weight: 800;
  color: #ffffff;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  letter-spacing: -0.01em;
}

.user-badges {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  margin-top: 0.2rem;
  flex-wrap: wrap;
}

.user-role-pill {
  font-size: 0.68rem;
  font-weight: 750;
  padding: 0.15rem 0.5rem;
  border-radius: 999px;
  background: rgba(2, 132, 199, 0.2);
  color: #38bdf8;
  border: 1px solid rgba(56, 189, 248, 0.3);
  text-transform: capitalize;
}

.user-role-pill.role-student {
  background: rgba(16, 185, 129, 0.18);
  color: #34d399;
  border-color: rgba(52, 211, 153, 0.35);
}

.user-id-chip {
  font-size: 0.66rem;
  font-family: monospace;
  font-weight: 750;
  color: #cbd5e1;
  background: rgba(0, 0, 0, 0.25);
  padding: 0.15rem 0.4rem;
  border-radius: 6px;
  border: 1px solid rgba(255, 255, 255, 0.08);
}

.user-program-sub {
  display: block;
  font-size: 0.72rem;
  color: #94a3b8;
  margin-top: 0.2rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Section Header Labels */
.side-label {
  text-transform: uppercase;
  font-size: 0.68rem;
  letter-spacing: 0.08em;
  font-weight: 800;
  color: #64748b;
  margin: 0.9rem 0 0.4rem 0.45rem;
}

/* Navigation Links */
.side-link {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.55rem 0.65rem;
  border-radius: 11px;
  color: #cbd5e1;
  text-decoration: none;
  font-size: 0.85rem;
  transition: all 0.15s ease;
  border: 1px solid transparent;
  min-height: 42px;
}

.side-link:hover {
  background: rgba(255, 255, 255, 0.07);
  color: #ffffff;
  transform: translateX(3px);
  border-color: rgba(255, 255, 255, 0.08);
}

.side-link.active {
  background: linear-gradient(90deg, rgba(2, 132, 199, 0.28) 0%, rgba(2, 132, 199, 0.08) 100%);
  border-left: 3px solid #38bdf8;
  border-color: rgba(56, 189, 248, 0.3) rgba(56, 189, 248, 0.3) rgba(56, 189, 248, 0.3) #38bdf8;
  color: #ffffff;
  font-weight: 750;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.icon-bubble {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #94a3b8;
  flex-shrink: 0;
  transition: all 0.15s ease;
}

.side-link:hover .icon-bubble {
  background: rgba(255, 255, 255, 0.15);
  color: #ffffff;
}

.side-link.active .icon-bubble {
  background: #0284c7;
  color: #ffffff;
  box-shadow: 0 2px 8px rgba(2, 132, 199, 0.4);
}

.icon-bubble.highlight-gold {
  color: #fbbf24;
}

.side-link.active .icon-bubble.highlight-gold {
  background: #f59e0b;
  color: #ffffff;
}

.link-meta {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
  min-width: 0;
}

.link-title {
  font-size: 0.85rem;
  font-weight: 750;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.link-sub {
  font-size: 0.7rem;
  color: #64748b;
  margin-top: 1px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.side-link:hover .link-sub {
  color: #94a3b8;
}

.side-link.active .link-sub {
  color: #bae6fd;
}

/* Bottom Account & Logout Dock */
.sidebar-account-dock {
  padding: 0.85rem 0.95rem;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  background: rgba(4, 18, 38, 0.8);
  backdrop-filter: blur(10px);
  flex-shrink: 0;
}

.dock-links {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.45rem;
  margin-bottom: 0.65rem;
}

.dock-link {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.45rem 0.5rem;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.08);
  color: #94a3b8;
  text-decoration: none;
  font-size: 0.74rem;
  font-weight: 700;
  transition: all 0.15s ease;
}

.dock-link:hover {
  background: rgba(255, 255, 255, 0.12);
  color: #ffffff;
  border-color: rgba(255, 255, 255, 0.18);
}

.dock-link.active {
  background: rgba(2, 132, 199, 0.25);
  border-color: #38bdf8;
  color: #ffffff;
}

.side-button-logout {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  width: 100%;
  padding: 0.6rem 0.85rem;
  border-radius: 10px;
  background: rgba(239, 68, 68, 0.12);
  border: 1px solid rgba(239, 68, 68, 0.25);
  color: #f87171;
  font-size: 0.82rem;
  font-weight: 800;
  cursor: pointer;
  transition: all 0.15s ease;
}

.side-button-logout:hover {
  background: rgba(239, 68, 68, 0.22);
  border-color: rgba(239, 68, 68, 0.45);
  color: #fca5a5;
  transform: translateY(-1px);
}

.sidebar-footer-copy {
  text-align: center;
  margin-top: 0.65rem;
  line-height: 1.25;
}

.sidebar-footer-copy span {
  display: block;
  font-size: 0.68rem;
  font-weight: 750;
  color: #64748b;
}

.sidebar-footer-copy small {
  display: block;
  font-size: 0.62rem;
  color: #475569;
}

/* Custom smooth dark scrollbar for the sidebar */
.sidebar-scroll-body::-webkit-scrollbar {
  width: 5px;
}

.sidebar-scroll-body::-webkit-scrollbar-track {
  background: rgba(0, 0, 0, 0.15);
}

.sidebar-scroll-body::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.15);
  border-radius: 4px;
}

.sidebar-scroll-body::-webkit-scrollbar-thumb:hover {
  background: rgba(255, 255, 255, 0.28);
}

/* Tablet & Mobile Breakpoint */
@media (max-width: 1180px) {
  .sidebar {
    left: -300px !important;
    z-index: 100 !important;
    transition: left 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    box-shadow: 25px 0 70px rgba(0, 0, 0, 0.4) !important;
  }
  .sidebar.open {
    left: 0 !important;
  }
  .sidebar-close-btn {
    display: inline-flex;
  }
}
</style>
