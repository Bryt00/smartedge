<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppSidebar from '../Components/AppSidebar.vue';
import FlashAlert from '../Components/FlashAlert.vue';
import AnnouncementBanner from '../Components/AnnouncementBanner.vue';
import PwaInstallBanner from '../Components/PwaInstallBanner.vue';
import CookieConsent from '../Components/CookieConsent.vue';
import NotificationBell from '../Components/NotificationBell.vue';
import Icon from '../Components/Icon.vue';
import type { PageProps } from '../types';

defineProps<{
  title?: string;
  activeSidebar?: string;
  deptSlug?: string;
  pageHeaderTitle?: string;
  pageHeaderSubtitle?: string;
}>();

const page = usePage<PageProps>();
const sidebarOpen = ref(false);
const profileOpen = ref(false);
const profileRef = ref<HTMLElement | null>(null);

const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || 'Authorized User');
const userRole = computed(() => user.value?.role || (user.value?.roles && user.value.roles[0]) || 'public');
const isStudent = computed(() => userRole.value === 'student' || Boolean(user.value?.roles?.includes('student')));

const userInitials = computed(() => {
  const name = userName.value.trim();
  if (!name) return 'SE';
  const parts = name.split(/\s+/);
  if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
});

const userRoleBadge = computed(() => {
  if (isStudent.value) return 'Student';
  if (userRole.value === 'super_admin') return 'Super Admin';
  if (userRole.value === 'academy_director') return 'Academy Director';
  if (userRole.value === 'instructor') return 'Faculty Instructor';
  if (userRole.value === 'finance') return 'Finance Officer';
  return (userRole.value || '').replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
});

function openSidebar() {
  sidebarOpen.value = true;
  document.body.style.overflow = 'hidden';
}

function closeSidebar() {
  sidebarOpen.value = false;
  document.body.style.overflow = '';
}

function toggleSidebar() {
  if (sidebarOpen.value) {
    closeSidebar();
  } else {
    openSidebar();
  }
}

function toggleProfile() {
  profileOpen.value = !profileOpen.value;
}

function closeProfile() {
  profileOpen.value = false;
}

function handleLogout() {
  closeProfile();
  closeSidebar();
  router.post('/logout');
}

function handleDocumentClick(e: MouseEvent) {
  if (profileOpen.value && profileRef.value && !profileRef.value.contains(e.target as Node)) {
    closeProfile();
  }
}

function handleKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape') {
    closeSidebar();
    closeProfile();
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick);
  document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
  document.removeEventListener('click', handleDocumentClick);
  document.removeEventListener('keydown', handleKeydown);
  document.body.style.overflow = '';
});
</script>

<template>
  <div class="dashboard-shell">
    <AppSidebar
      :active-sidebar="activeSidebar || (page.props.activeSidebar as string)"
      :dept-slug="deptSlug || (page.props.deptSlug as string)"
      :mobile-open="sidebarOpen"
      @close="closeSidebar"
    />

    <!-- Mobile Drawer Backdrop Overlay -->
    <div
      v-if="sidebarOpen"
      class="sidebar-backdrop"
      @click="closeSidebar"
    />

    <div class="main">
      <header class="dashboard-header">
        <div class="dashboard-title-group">
          <!-- Mobile Menu Toggle Button (Guaranteed Visible on Tablets & Mobile) -->
          <button
            type="button"
            class="mobile-menu-btn menu-toggle"
            :class="{ 'is-open': sidebarOpen }"
            aria-label="Toggle navigation menu"
            :aria-expanded="sidebarOpen ? 'true' : 'false'"
            @click="toggleSidebar"
          >
            <Icon :name="sidebarOpen ? 'x' : 'menu'" size="20" />
          </button>

          <!-- Mobile Brand Emblem (Anchors Institutional Identity on Mobile Screens) -->
          <Link
            class="mobile-brand-pill"
            :href="isStudent ? '/student' : '/workspace'"
            title="SmartEdge Academy Portal"
          >
            <img class="mobile-brand-logo" src="/assets/images/smartedge-logo.png" alt="SmartEdge Logo">
          </Link>

          <!-- Navigation Page Title & Context Hierarchy -->
          <div class="dashboard-title">
            <div class="title-primary-row">
              <h1 class="header-main-title">
                {{ pageHeaderTitle || title || 'SmartEdge Workspace' }}
              </h1>
              <span v-if="user?.student_number" class="student-id-chip">
                {{ user.student_number }}
              </span>
              <span v-else class="role-chip">
                {{ userRoleBadge }}
              </span>
            </div>
            <p v-if="pageHeaderSubtitle" class="header-subtitle-row">
              <Icon name="landmark" size="13" class="sub-lead-icon" />
              <span class="sub-lead-text">{{ pageHeaderSubtitle }}</span>
            </p>
          </div>
        </div>

        <!-- Campus Infrastructure Live Pulse Pill (Middle on Desktop) -->
        <div class="campus-pulse-pill" title="Paynesville Main Campus · Solar Microgrid & Fiber Infrastructure Active">
          <span class="pulse-indicator-dot" />
          <span class="pulse-campus-name">Paynesville Campus</span>
          <span class="pulse-online-tag">Online</span>
        </div>

        <!-- Header Actions: Notification Bell + User Profile Menu -->
        <div class="header-actions">
          <slot name="header-actions" />

          <NotificationBell />

          <!-- Authenticated User Profile Menu -->
          <div ref="profileRef" class="user-menu-container">
            <button
              type="button"
              class="user-menu-trigger"
              :class="{ active: profileOpen }"
              aria-label="User account menu"
              :aria-expanded="profileOpen ? 'true' : 'false'"
              @click.stop="toggleProfile"
            >
              <div class="avatar-badge">
                {{ userInitials }}
              </div>
              <div class="user-text-meta">
                <span class="user-name-label">{{ userName }}</span>
                <small class="user-role-label">{{ userRoleBadge }}</small>
              </div>
              <Icon name="sliders" size="14" class="menu-caret-icon" />
            </button>

            <!-- Floating User Profile Dropdown -->
            <transition name="dropdown-anim">
              <div v-if="profileOpen" class="user-dropdown-popover">
                <div class="popover-user-card">
                  <div class="popover-avatar">
                    {{ userInitials }}
                  </div>
                  <div class="popover-user-details">
                    <strong class="popover-name">{{ userName }}</strong>
                    <span class="popover-email">{{ user?.email }}</span>
                    <div class="popover-badges">
                      <span class="popover-role-tag">{{ userRoleBadge }}</span>
                      <span v-if="user?.student_number" class="popover-id-tag">ID: {{ user.student_number }}</span>
                    </div>
                  </div>
                </div>

                <div class="popover-nav-list">
                  <Link
                    class="popover-nav-item"
                    :href="isStudent ? '/student' : '/workspace'"
                    @click="closeProfile"
                  >
                    <Icon name="grid" size="15" />
                    <span>{{ isStudent ? 'Student Portal' : 'Institutional Workspace' }}</span>
                  </Link>

                  <Link
                    v-if="isStudent"
                    class="popover-nav-item"
                    href="/student/courses"
                    @click="closeProfile"
                  >
                    <Icon name="book-open" size="15" />
                    <span>Active Short Course</span>
                  </Link>

                  <Link
                    v-if="isStudent"
                    class="popover-nav-item"
                    href="/student/timetable"
                    @click="closeProfile"
                  >
                    <Icon name="calendar" size="15" />
                    <span>Timetable &amp; Schedule</span>
                  </Link>

                  <Link
                    class="popover-nav-item"
                    href="/change-password"
                    @click="closeProfile"
                  >
                    <Icon name="lock" size="15" />
                    <span>Change Password</span>
                  </Link>

                  <Link
                    class="popover-nav-item"
                    href="/workspace/security/mfa"
                    @click="closeProfile"
                  >
                    <Icon name="shield" size="15" />
                    <span>2FA Security</span>
                  </Link>
                </div>

                <div class="popover-footer-row">
                  <button
                    type="button"
                    class="popover-logout-btn"
                    @click="handleLogout"
                  >
                    <Icon name="log-out" size="15" />
                    <span>Sign Out</span>
                  </button>
                </div>
              </div>
            </transition>
          </div>
        </div>
      </header>

      <div class="dashboard-content">
        <AnnouncementBanner :announcements="page.props.announcements" />
        <FlashAlert :flash="page.props.flash" />

        <slot />
      </div>
    </div>

    <!-- PWA Installation Prompt -->
    <PwaInstallBanner />

    <!-- Cookie & Privacy Preferences -->
    <CookieConsent />
  </div>
</template>

<style scoped>
.dashboard-shell {
  display: flex;
  min-height: 100vh;
  min-height: 100dvh;
  width: 100%;
  background: var(--bg, #f4f8fc);
  position: relative;
}

:deep(.sidebar) {
  position: fixed;
  top: 0;
  bottom: 0;
  left: 0;
  width: 285px;
  height: 100vh;
  height: 100dvh;
  overflow-y: auto;
  overflow-x: hidden;
  z-index: 50;
  background: linear-gradient(180deg, #051a35 0%, #092d59 100%);
  border-right: 1px solid rgba(255, 255, 255, 0.08);
  box-shadow: 4px 0 24px rgba(5, 29, 57, 0.12);
  display: flex;
  flex-direction: column;
}

.main {
  margin-left: 285px;
  width: calc(100% - 285px);
  min-height: 100vh;
  min-height: 100dvh;
  min-width: 0;
  flex: 1;
  display: flex;
  flex-direction: column;
  background: var(--bg, #f4f8fc);
}

.dashboard-header {
  position: sticky;
  top: 0;
  z-index: 40;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.25rem;
  padding: 0.85rem clamp(1rem, 2.5vw, 2rem);
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(18px);
  -webkit-backdrop-filter: blur(18px);
  border-bottom: 1px solid var(--line, #d8e3ef);
  box-shadow: 0 2px 10px rgba(6, 28, 57, 0.03);
}

.dashboard-title-group {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  min-width: 0;
  flex: 1;
}

.mobile-menu-btn {
  display: none;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 42px;
  min-width: 42px;
  border-radius: 10px;
  border: 1.5px solid var(--line, #cbd5e1);
  background: #ffffff;
  color: var(--navy, #061c39);
  cursor: pointer;
  flex-shrink: 0;
  transition: all 0.15s ease;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.mobile-menu-btn:hover {
  background: #edf5fe;
  border-color: #0284c7;
  color: #0284c7;
}

.mobile-menu-btn.is-open {
  background: #0284c7;
  border-color: #0284c7;
  color: #ffffff;
}

.mobile-brand-pill {
  display: none;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  text-decoration: none;
}

.mobile-brand-logo {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: #ffffff;
  padding: 2px;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
  border: 1px solid #e2e8f0;
}

.dashboard-title {
  display: flex;
  flex-direction: column;
  min-width: 0;
  line-height: 1.25;
}

.title-primary-row {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  min-width: 0;
  flex-wrap: nowrap;
}

.header-main-title {
  margin: 0;
  font-size: 1.15rem;
  font-weight: 850;
  color: var(--navy, #061c39);
  letter-spacing: -0.02em;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.student-id-chip {
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  color: #0284c7;
  font-size: 0.74rem;
  font-weight: 750;
  font-family: monospace;
  padding: 0.12rem 0.5rem;
  border-radius: 6px;
  flex-shrink: 0;
}

.role-chip {
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  color: #475569;
  font-size: 0.72rem;
  font-weight: 750;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  padding: 0.12rem 0.5rem;
  border-radius: 6px;
  flex-shrink: 0;
}

.header-subtitle-row {
  margin: 3px 0 0;
  font-size: 0.8rem;
  color: var(--muted, #64748b);
  display: flex;
  align-items: center;
  gap: 0.35rem;
  min-width: 0;
}

.sub-lead-icon {
  color: #94a3b8;
  flex-shrink: 0;
}

.sub-lead-text {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Campus Live Infrastructure Pulse Pill */
.campus-pulse-pill {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.4rem 0.85rem;
  border-radius: 999px;
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  flex-shrink: 0;
  transition: all 0.15s ease;
}

.pulse-indicator-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #16a34a;
  box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.2);
  animation: pulsePulse 2s infinite;
}

@keyframes pulsePulse {
  0% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.4); }
  70% { box-shadow: 0 0 0 6px rgba(22, 163, 74, 0); }
  100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
}

.pulse-campus-name {
  font-size: 0.78rem;
  font-weight: 750;
  color: #166534;
}

.pulse-online-tag {
  font-size: 0.7rem;
  font-weight: 800;
  text-transform: uppercase;
  color: #15803d;
  background: rgba(22, 163, 74, 0.14);
  padding: 0.1rem 0.4rem;
  border-radius: 4px;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-shrink: 0;
}

/* User Account Menu */
.user-menu-container {
  position: relative;
}

.user-menu-trigger {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.3rem 0.65rem 0.3rem 0.3rem;
  border-radius: 999px;
  background: #ffffff;
  border: 1.5px solid var(--line, #e2e8f0);
  cursor: pointer;
  transition: all 0.15s ease;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
}

.user-menu-trigger:hover,
.user-menu-trigger.active {
  border-color: #0284c7;
  background: #f8fafc;
  box-shadow: 0 2px 8px rgba(2, 132, 199, 0.12);
}

.avatar-badge {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
  color: #ffffff;
  font-size: 0.8rem;
  font-weight: 850;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.user-text-meta {
  display: flex;
  flex-direction: column;
  text-align: left;
  line-height: 1.2;
}

.user-name-label {
  font-size: 0.82rem;
  font-weight: 800;
  color: #0f172a;
  max-width: 140px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.user-role-label {
  font-size: 0.7rem;
  color: #64748b;
  font-weight: 600;
}

.menu-caret-icon {
  color: #94a3b8;
  transition: transform 0.15s ease;
}

.user-menu-trigger.active .menu-caret-icon {
  transform: rotate(180deg);
  color: #0284c7;
}

/* Dropdown Card */
.user-dropdown-popover {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 275px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  box-shadow: 0 12px 36px rgba(6, 28, 57, 0.12);
  z-index: 100;
  overflow: hidden;
  animation: dropdownIn 0.15s ease;
}

@keyframes dropdownIn {
  from { opacity: 0; transform: translateY(-6px); }
  to { opacity: 1; transform: translateY(0); }
}

.popover-user-card {
  padding: 1.15rem;
  background: #f8fafc;
  border-bottom: 1px solid #f1f5f9;
  display: flex;
  gap: 0.75rem;
  align-items: center;
}

.popover-avatar {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
  color: #ffffff;
  font-size: 0.95rem;
  font-weight: 850;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.popover-user-details {
  display: flex;
  flex-direction: column;
  min-width: 0;
  line-height: 1.25;
}

.popover-name {
  font-size: 0.92rem;
  font-weight: 800;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.popover-email {
  font-size: 0.78rem;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-top: 1px;
}

.popover-badges {
  display: flex;
  gap: 0.35rem;
  flex-wrap: wrap;
  margin-top: 0.4rem;
}

.popover-role-tag {
  background: #0284c7;
  color: #ffffff;
  font-size: 0.68rem;
  font-weight: 750;
  padding: 0.1rem 0.45rem;
  border-radius: 4px;
  text-transform: uppercase;
}

.popover-id-tag {
  background: #e2e8f0;
  color: #334155;
  font-size: 0.68rem;
  font-weight: 750;
  font-family: monospace;
  padding: 0.1rem 0.45rem;
  border-radius: 4px;
}

.popover-nav-list {
  padding: 0.5rem;
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.popover-nav-item {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.55rem 0.75rem;
  border-radius: 8px;
  color: #334155;
  text-decoration: none;
  font-size: 0.84rem;
  font-weight: 650;
  transition: all 0.12s ease;
}

.popover-nav-item:hover {
  background: #f0f9ff;
  color: #0284c7;
}

.popover-footer-row {
  padding: 0.5rem;
  border-top: 1px solid #f1f5f9;
  background: #ffffff;
}

.popover-logout-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  width: 100%;
  padding: 0.55rem 0.75rem;
  border-radius: 8px;
  border: 1px solid #fee2e2;
  background: #fef2f2;
  color: #dc2626;
  font-size: 0.82rem;
  font-weight: 750;
  cursor: pointer;
  transition: all 0.12s ease;
}

.popover-logout-btn:hover {
  background: #fee2e2;
  color: #b91c1c;
}

.sidebar-backdrop {
  display: none;
}

/* Tablet & Mobile Responsive Breakpoints */
@media screen and (max-width: 1180px) {
  :deep(.sidebar) {
    left: -300px !important;
    z-index: 100 !important;
    transition: left 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    box-shadow: 25px 0 70px rgba(0, 0, 0, 0.4) !important;
  }

  :deep(.sidebar.open) {
    left: 0 !important;
  }

  .main {
    margin-left: 0 !important;
    width: 100% !important;
  }

  .mobile-menu-btn,
  .menu-toggle {
    display: inline-flex !important;
  }

  .mobile-brand-pill {
    display: flex !important;
  }

  .sidebar-backdrop {
    display: block;
    position: fixed;
    inset: 0;
    background: rgba(6, 28, 57, 0.6);
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
    z-index: 95;
    animation: fadeIn 0.2s ease;
  }
}

@media screen and (max-width: 960px) {
  .campus-pulse-pill {
    display: none;
  }
}

@media screen and (max-width: 640px) {
  .dashboard-header {
    padding: 0.65rem 0.85rem;
    gap: 0.65rem;
  }

  .dashboard-title-group {
    gap: 0.5rem;
  }

  .header-main-title {
    font-size: 0.98rem;
  }

  .student-id-chip,
  .role-chip {
    display: none;
  }

  .header-subtitle-row {
    display: none;
  }

  .user-text-meta {
    display: none;
  }

  .user-menu-trigger {
    padding: 0.25rem;
  }

  .menu-caret-icon {
    display: none;
  }
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}
</style>
