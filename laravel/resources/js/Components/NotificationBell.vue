<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Icon from './Icon.vue';
import type { PageProps } from '../types';

const page = usePage<PageProps>();

const isOpen = ref(false);
const dropdownRef = ref<HTMLElement | null>(null);

const user = computed(() => page.props.auth?.user);
const unreadCount = computed(() => Number(page.props.unreadNotificationsCount || 0));
const notifications = computed(() => page.props.recentNotifications || []);

function toggleDropdown() {
  isOpen.value = !isOpen.value;
}

function closeDropdown() {
  isOpen.value = false;
}

function markAllRead() {
  router.post(
    '/workspace/notifications/read-all',
    {},
    {
      preserveScroll: true,
      onSuccess: () => {
        // Will refresh props
      },
    }
  );
}

function cleanSubject(subject: string): string {
  if (!subject) return 'Notification';
  return subject
    .replace(/[\u{1F600}-\u{1F64F}\u{1F300}-\u{1F5FF}\u{1F680}-\u{1F6FF}\u{2600}-\u{26FF}\u{2700}-\u{27BF}]/gu, '')
    .trim();
}

function formatTime(timeStr: string): string {
  if (!timeStr) return 'Recently';
  if (!timeStr.includes('T') && !timeStr.includes('-')) {
    return timeStr;
  }
  try {
    const date = new Date(timeStr);
    const now = new Date();
    const diffSec = Math.floor((now.getTime() - date.getTime()) / 1000);
    if (diffSec < 60) return 'Just now';
    if (diffSec < 3600) return `${Math.floor(diffSec / 60)}m ago`;
    if (diffSec < 86400) return `${Math.floor(diffSec / 3600)}h ago`;
    if (diffSec < 172800) return 'Yesterday';
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
  } catch {
    return timeStr;
  }
}

function handleDocumentClick(e: MouseEvent) {
  if (dropdownRef.value && !dropdownRef.value.contains(e.target as Node)) {
    isOpen.value = false;
  }
}

function handleKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape' && isOpen.value) {
    isOpen.value = false;
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick);
  document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
  document.removeEventListener('click', handleDocumentClick);
  document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
  <div v-if="user" ref="dropdownRef" class="notification-nav-wrap">
    <!-- Bell Trigger Button -->
    <button
      type="button"
      class="notification-trigger-btn"
      :class="{ 'has-unread': unreadCount > 0, active: isOpen }"
      aria-label="Academic &amp; System Notifications"
      :aria-expanded="isOpen"
      title="Notifications"
      @click.stop="toggleDropdown"
    >
      <Icon name="bell" size="18" />
      <span v-if="unreadCount > 0" class="unread-badge-pill">
        {{ unreadCount > 99 ? '99+' : unreadCount }}
      </span>
    </button>

    <!-- Notification Dropdown Panel -->
    <transition name="dropdown-fade">
      <div v-if="isOpen" class="notification-flyout" role="dialog" aria-label="Notifications Panel">
        <!-- Header -->
        <div class="flyout-header">
          <div class="header-title-row">
            <div class="title-group">
              <Icon name="bell" size="16" class="title-icon" />
              <strong>Notifications</strong>
            </div>
            <span v-if="unreadCount > 0" class="header-count-pill">
              {{ unreadCount }} Unread
            </span>
          </div>

          <button
            v-if="unreadCount > 0"
            type="button"
            class="mark-all-read-btn"
            @click="markAllRead"
          >
            <Icon name="check" size="13" />
            <span>Mark all as read</span>
          </button>
        </div>

        <!-- Body: Notifications List -->
        <div class="flyout-body">
          <div
            v-for="item in notifications"
            :key="item.id"
            :class="['notif-card', { unread: item.status !== 'read' }]"
          >
            <div class="notif-indicator">
              <span class="status-dot" :class="{ unread: item.status !== 'read' }" />
            </div>

            <div class="notif-content">
              <div class="notif-top-row">
                <strong class="notif-subject">{{ cleanSubject(item.subject_name) }}</strong>
                <span class="notif-time">{{ formatTime(item.created_at) }}</span>
              </div>
              <p class="notif-message">{{ item.message }}</p>
            </div>
          </div>

          <!-- Empty State -->
          <div v-if="notifications.length === 0" class="flyout-empty">
            <div class="empty-icon-wrap">
              <Icon name="check-circle" size="24" class="text-emerald" />
            </div>
            <strong>All caught up!</strong>
            <p>You have no unread notifications or alerts at this time.</p>
          </div>
        </div>

        <!-- Footer -->
        <div class="flyout-footer">
          <span class="footer-label">SmartEdge Tech Academy &middot; Activity Feed</span>
        </div>
      </div>
    </transition>
  </div>
</template>

<style scoped>
.notification-nav-wrap {
  position: relative;
  display: inline-flex;
  align-items: center;
}

.notification-trigger-btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: 10px;
  border: 1px solid var(--line, #d8e3ef);
  background: #ffffff;
  color: var(--navy, #061c39);
  cursor: pointer;
  transition: all 0.15s ease;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.notification-trigger-btn:hover {
  background: #edf5fe;
  border-color: #0d5fbc;
  color: #0d5fbc;
  transform: translateY(-1px);
}

.notification-trigger-btn.active {
  background: #0284c7;
  border-color: #0284c7;
  color: #ffffff;
  box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3);
}

.unread-badge-pill {
  position: absolute;
  top: -4px;
  right: -4px;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 999px;
  background: #ef4444;
  color: #ffffff;
  font-size: 0.65rem;
  font-weight: 850;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 2px solid #ffffff;
  box-shadow: 0 2px 6px rgba(239, 68, 68, 0.4);
  animation: badge-pulse 2.2s infinite ease-in-out;
}

@keyframes badge-pulse {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.12); }
}

/* Dropdown Flyout Panel */
.notification-flyout {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 360px;
  max-width: 90vw;
  background: #ffffff;
  border: 1px solid var(--line, #d8e3ef);
  border-radius: 16px;
  box-shadow: 0 18px 45px rgba(6, 28, 57, 0.16);
  z-index: 100;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

/* Header */
.flyout-header {
  padding: 0.85rem 1rem;
  background: #f8fafc;
  border-bottom: 1px solid var(--line, #e2e8f0);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.header-title-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.title-group {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  color: var(--navy, #061c39);
}

.title-group strong {
  font-size: 0.92rem;
  font-weight: 800;
}

.title-icon {
  color: #0284c7;
}

.header-count-pill {
  font-size: 0.68rem;
  font-weight: 750;
  padding: 0.12rem 0.5rem;
  border-radius: 999px;
  background: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

.mark-all-read-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  background: transparent;
  border: none;
  color: #0284c7;
  font-size: 0.74rem;
  font-weight: 750;
  cursor: pointer;
  padding: 0.25rem 0.45rem;
  border-radius: 6px;
  transition: all 0.15s ease;
}

.mark-all-read-btn:hover {
  background: #e0f2fe;
  color: #0369a1;
}

/* Body */
.flyout-body {
  max-height: 380px;
  overflow-y: auto;
  padding: 0.5rem;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.notif-card {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  padding: 0.7rem 0.75rem;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid transparent;
  transition: all 0.15s ease;
}

.notif-card:hover {
  background: #f8fafc;
}

.notif-card.unread {
  background: #f0f9ff;
  border-color: #bae6fd;
}

.notif-indicator {
  padding-top: 4px;
  flex-shrink: 0;
}

.status-dot {
  display: block;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #cbd5e1;
}

.status-dot.unread {
  background: #0284c7;
  box-shadow: 0 0 6px rgba(2, 132, 199, 0.6);
}

.notif-content {
  flex: 1;
  min-width: 0;
}

.notif-top-row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 2px;
}

.notif-subject {
  font-size: 0.82rem;
  font-weight: 750;
  color: var(--navy, #061c39);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  line-height: 1.25;
}

.notif-time {
  font-size: 0.68rem;
  color: #94a3b8;
  white-space: nowrap;
  flex-shrink: 0;
}

.notif-message {
  margin: 0;
  font-size: 0.76rem;
  color: #475569;
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

/* Empty State */
.flyout-empty {
  padding: 2.2rem 1rem;
  text-align: center;
  color: #64748b;
}

.empty-icon-wrap {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: #dcfce7;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 0.65rem;
}

.text-emerald {
  color: #16a34a;
}

.flyout-empty strong {
  display: block;
  color: var(--navy, #061c39);
  font-size: 0.9rem;
  margin-bottom: 0.2rem;
}

.flyout-empty p {
  margin: 0;
  font-size: 0.78rem;
}

/* Footer */
.flyout-footer {
  padding: 0.55rem 1rem;
  background: #f8fafc;
  border-top: 1px solid var(--line, #e2e8f0);
  text-align: center;
}

.footer-label {
  font-size: 0.68rem;
  color: #94a3b8;
  font-weight: 650;
}

/* Dropdown Animation */
.dropdown-fade-enter-active,
.dropdown-fade-leave-active {
  transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
}

.dropdown-fade-enter-from,
.dropdown-fade-leave-to {
  opacity: 0;
  transform: translateY(-8px) scale(0.97);
}
</style>
