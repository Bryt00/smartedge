<script setup lang="ts">
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Icon from './Icon.vue';
import Badge from './Badge.vue';

interface NotificationItem {
  id: number;
  subject_name: string;
  message: string;
  status: string;
  created_at: string;
  category?: string;
  timestamp?: string;
}

const props = defineProps<{
  notifications?: NotificationItem[];
  unreadCount?: number;
}>();

const allNotifications = computed(() => props.notifications || []);
const unreadTotal = computed(() => Number(props.unreadCount ?? 0));

// Default to compact mode if all notifications are already read, or expanded if there are unread items
const isCollapsed = ref(unreadTotal.value === 0 && allNotifications.value.length > 3);
const displayLimit = ref(4);
const activeTab = ref<'all' | 'unread' | 'academic' | 'announcement' | 'system'>('all');
const searchQuery = ref('');

function markAllRead() {
  router.post('/workspace/notifications/read-all', {}, { preserveScroll: true });
}

function cleanSubject(subject: string): string {
  if (!subject) return 'Notification';
  // Strip emojis and clean up repetitive prefixes
  return subject
    .replace(/[\u{1F600}-\u{1F64F}\u{1F300}-\u{1F5FF}\u{1F680}-\u{1F6FF}\u{2600}-\u{26FF}\u{2700}-\u{27BF}]/gu, '')
    .trim();
}

function formatTime(timeStr: string): string {
  if (!timeStr) return 'Recently';
  if (!timeStr.includes('T') && !timeStr.includes('-')) {
    return timeStr; // Already humanized by Laravel diffForHumans()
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

function resolveCategory(item: NotificationItem): 'academic' | 'announcement' | 'system' | 'finance' | 'general' {
  if (item.category && ['academic', 'announcement', 'system', 'finance'].includes(item.category)) {
    return item.category as any;
  }
  const s = (item.subject_name || '').toLowerCase();
  if (s.includes('quiz') || s.includes('retake') || s.includes('grade') || s.includes('assignment') || s.includes('capstone') || s.includes('dropbox') || s.includes('lesson')) {
    return 'academic';
  }
  if (s.includes('announcement') || s.includes('notice') || s.includes('briefing') || s.includes('schedule')) {
    return 'announcement';
  }
  if (s.includes('alert') || s.includes('maintenance') || s.includes('sms') || s.includes('critical') || s.includes('urgent')) {
    return 'system';
  }
  if (s.includes('tuition') || s.includes('payment') || s.includes('receipt') || s.includes('momo') || s.includes('bursary')) {
    return 'finance';
  }
  return 'general';
}

function getCategoryConfig(cat: string) {
  switch (cat) {
    case 'academic':
      return { icon: 'book-open', label: 'Academic', color: '#0284c7', bg: '#e0f2fe' };
    case 'announcement':
      return { icon: 'bell', label: 'Notice', color: '#d97706', bg: '#fef3c7' };
    case 'system':
      return { icon: 'alert-triangle', label: 'System Alert', color: '#dc2626', bg: '#fee2e2' };
    case 'finance':
      return { icon: 'credit-card', label: 'Bursary', color: '#166534', bg: '#dcfce7' };
    default:
      return { icon: 'info', label: 'Update', color: '#475569', bg: '#f1f5f9' };
  }
}

// Counts per category
const academicCount = computed(() => allNotifications.value.filter(n => resolveCategory(n) === 'academic').length);
const announcementCount = computed(() => allNotifications.value.filter(n => resolveCategory(n) === 'announcement').length);
const systemCount = computed(() => allNotifications.value.filter(n => resolveCategory(n) === 'system').length);

const filteredNotifications = computed(() => {
  let list = allNotifications.value;

  if (activeTab.value === 'unread') {
    list = list.filter(n => n.status !== 'read');
  } else if (activeTab.value === 'academic') {
    list = list.filter(n => resolveCategory(n) === 'academic');
  } else if (activeTab.value === 'announcement') {
    list = list.filter(n => resolveCategory(n) === 'announcement');
  } else if (activeTab.value === 'system') {
    list = list.filter(n => resolveCategory(n) === 'system');
  }

  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase();
    list = list.filter(n =>
      (n.subject_name && n.subject_name.toLowerCase().includes(q)) ||
      (n.message && n.message.toLowerCase().includes(q))
    );
  }

  return list;
});

const visibleNotifications = computed(() => {
  if (isCollapsed.value) {
    return filteredNotifications.value.slice(0, 2);
  }
  return filteredNotifications.value.slice(0, displayLimit.value);
});
</script>

<template>
  <section id="portal-notifications-feed" class="panel notif-feed-panel">
    <!-- Panel Header -->
    <div class="feed-header">
      <div class="header-info">
        <div class="header-title-group">
          <div class="header-icon-bubble">
            <Icon name="bell" size="18" />
          </div>
          <h3 class="header-title">
            Academic Activity &amp; Notifications
          </h3>
          <Badge v-if="unreadTotal > 0" type="new" class="header-badge">
            {{ unreadTotal }} Unread
          </Badge>
          <Badge v-else type="approved" class="header-badge">
            All Caught Up
          </Badge>
        </div>
        <p class="header-sub">
          Real-time updates on assignments, quiz reviews, retakes, and campus notices.
        </p>
      </div>

      <!-- Header Controls -->
      <div class="header-actions">
        <button
          v-if="unreadTotal > 0"
          type="button"
          class="btn btn-secondary btn-sm"
          @click="markAllRead"
        >
          <Icon name="check" size="14" style="margin-right: 4px;" /> Mark all read
        </button>

        <button
          v-if="allNotifications.length > 2"
          type="button"
          class="btn btn-ghost btn-sm toggle-btn"
          @click="isCollapsed = !isCollapsed"
        >
          <Icon :name="isCollapsed ? 'chevron-down' : 'chevron-up'" size="15" style="margin-right: 4px;" />
          {{ isCollapsed ? `Expand (${allNotifications.length})` : 'Compact View' }}
        </button>
      </div>
    </div>

    <!-- Filter Tabs & Search Bar (Only shown when expanded) -->
    <div v-if="!isCollapsed && allNotifications.length > 0" class="feed-toolbar">
      <div class="tab-pills">
        <button
          type="button"
          class="tab-pill"
          :class="{ active: activeTab === 'all' }"
          @click="activeTab = 'all'"
        >
          All ({{ allNotifications.length }})
        </button>

        <button
          v-if="unreadTotal > 0"
          type="button"
          class="tab-pill tab-unread"
          :class="{ active: activeTab === 'unread' }"
          @click="activeTab = 'unread'"
        >
          Unread ({{ unreadTotal }})
        </button>

        <button
          v-if="academicCount > 0"
          type="button"
          class="tab-pill"
          :class="{ active: activeTab === 'academic' }"
          @click="activeTab = 'academic'"
        >
          Academic ({{ academicCount }})
        </button>

        <button
          v-if="announcementCount > 0"
          type="button"
          class="tab-pill"
          :class="{ active: activeTab === 'announcement' }"
          @click="activeTab = 'announcement'"
        >
          Announcements ({{ announcementCount }})
        </button>

        <button
          v-if="systemCount > 0"
          type="button"
          class="tab-pill"
          :class="{ active: activeTab === 'system' }"
          @click="activeTab = 'system'"
        >
          Alerts ({{ systemCount }})
        </button>
      </div>

      <!-- Real-time keyword filter -->
      <div class="search-box">
        <Icon name="search" size="14" class="search-icon" />
        <input
          v-model="searchQuery"
          type="text"
          class="search-input"
          placeholder="Filter updates..."
        >
      </div>
    </div>

    <!-- Notification Cards List -->
    <div class="feed-list">
      <div
        v-for="notif in visibleNotifications"
        :key="notif.id"
        class="notif-row"
        :class="{ 'is-unread': notif.status !== 'read' }"
      >
        <!-- Category Icon Bubble -->
        <div
          class="cat-icon-bubble"
          :style="{
            color: getCategoryConfig(resolveCategory(notif)).color,
            background: getCategoryConfig(resolveCategory(notif)).bg
          }"
        >
          <Icon :name="getCategoryConfig(resolveCategory(notif)).icon" size="16" />
        </div>

        <!-- Main Content -->
        <div class="notif-body">
          <div class="notif-head-line">
            <div class="title-wrap">
              <span
                class="category-tag"
                :style="{
                  color: getCategoryConfig(resolveCategory(notif)).color,
                  background: getCategoryConfig(resolveCategory(notif)).bg
                }"
              >
                {{ getCategoryConfig(resolveCategory(notif)).label }}
              </span>

              <span v-if="notif.status !== 'read'" class="badge badge-new unread-pill">
                New
              </span>

              <strong class="notif-title">
                {{ cleanSubject(notif.subject_name) }}
              </strong>
            </div>

            <!-- Timestamp -->
            <span class="notif-time">
              <Icon name="clock" size="12" style="margin-right: 3px;" />
              {{ formatTime(notif.created_at || notif.timestamp || '') }}
            </span>
          </div>

          <p class="notif-message">
            {{ notif.message }}
          </p>
        </div>
      </div>

      <!-- Empty State -->
      <div v-if="visibleNotifications.length === 0" class="empty-feed">
        <Icon name="check-circle" size="32" class="empty-icon" />
        <p class="empty-text">No updates matching your filter criteria.</p>
      </div>
    </div>

    <!-- Footer Controls (Show More / Show Less) -->
    <div
      v-if="!isCollapsed && filteredNotifications.length > displayLimit"
      class="feed-footer"
    >
      <button
        type="button"
        class="btn btn-secondary btn-sm show-more-btn"
        @click="displayLimit = displayLimit >= filteredNotifications.length ? 4 : displayLimit + 6"
      >
        {{ displayLimit >= filteredNotifications.length ? 'Show less' : `Show more (${filteredNotifications.length - displayLimit} remaining)` }}
      </button>
    </div>

    <div
      v-else-if="isCollapsed && allNotifications.length > 2"
      class="feed-footer collapsed-footer"
    >
      <button
        type="button"
        class="btn btn-ghost btn-sm expand-all-btn"
        @click="isCollapsed = false"
      >
        <span>View all {{ allNotifications.length }} updates</span>
        <Icon name="chevron-down" size="14" style="margin-left: 4px;" />
      </button>
    </div>
  </section>
</template>

<style scoped>
.notif-feed-panel {
  background: #ffffff;
  border-radius: 16px;
  padding: 1.5rem;
  border: 1px solid var(--line, #e2e8f0);
  box-shadow: var(--shadow, 0 1px 3px rgba(0, 0, 0, 0.05));
  margin-bottom: 1.75rem;
  transition: all 0.2s ease;
}

.feed-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 1rem;
  margin-bottom: 1.25rem;
}

.header-info {
  flex: 1;
  min-width: 260px;
}

.header-title-group {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.6rem;
  margin-bottom: 0.25rem;
}

.header-icon-bubble {
  width: 32px;
  height: 32px;
  border-radius: 9px;
  background: #eff6ff;
  color: #0284c7;
  display: flex;
  align-items: center;
  justify-content: center;
}

.header-title {
  color: var(--navy, #061c39);
  font-weight: 800;
  font-size: 1.15rem;
  margin: 0;
}

.header-badge {
  font-size: 0.72rem;
  font-weight: 750;
  padding: 0.2rem 0.6rem;
}

.header-sub {
  color: var(--muted, #64748b);
  margin: 0;
  font-size: 0.85rem;
  line-height: 1.45;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.toggle-btn {
  font-size: 0.8rem;
  color: #475569;
}

/* Toolbar */
.feed-toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
  padding: 0.75rem 0;
  margin-bottom: 1rem;
  border-top: 1px solid #f1f5f9;
  border-bottom: 1px solid #f1f5f9;
}

.tab-pills {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  flex-wrap: wrap;
}

.tab-pill {
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  color: #475569;
  font-size: 0.78rem;
  font-weight: 700;
  padding: 0.35rem 0.75rem;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.tab-pill:hover {
  background: #f1f5f9;
  color: #1e293b;
}

.tab-pill.active {
  background: #0284c7;
  color: #ffffff;
  border-color: #0284c7;
}

.tab-pill.tab-unread {
  background: #eff6ff;
  color: #0284c7;
  border-color: #bfdbfe;
}

.tab-pill.tab-unread.active {
  background: #0284c7;
  color: #ffffff;
  border-color: #0284c7;
}

.search-box {
  position: relative;
  min-width: 200px;
}

.search-icon {
  position: absolute;
  left: 10px;
  top: 50%;
  transform: translateY(-50%);
  color: #94a3b8;
}

.search-input {
  width: 100%;
  padding: 0.35rem 0.65rem 0.35rem 1.9rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  font-size: 0.8rem;
  background: #ffffff;
  outline: none;
  transition: border-color 0.15s ease;
}

.search-input:focus {
  border-color: #0284c7;
}

/* Feed List */
.feed-list {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.notif-row {
  display: flex;
  align-items: flex-start;
  gap: 0.85rem;
  padding: 0.85rem 1rem;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  transition: all 0.15s ease;
}

.notif-row:hover {
  border-color: #cbd5e1;
  background: #f8fafc;
}

.notif-row.is-unread {
  background: #f0f9ff;
  border-color: #bae6fd;
  border-left: 3px solid #0284c7;
}

.cat-icon-bubble {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 2px;
}

.notif-body {
  flex: 1;
  min-width: 0;
}

.notif-head-line {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 0.35rem;
}

.title-wrap {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.category-tag {
  font-size: 0.7rem;
  font-weight: 800;
  padding: 2px 7px;
  border-radius: 5px;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.unread-pill {
  font-size: 0.7rem;
  padding: 1px 6px;
}

.notif-title {
  color: var(--navy, #061c39);
  font-size: 0.92rem;
  font-weight: 750;
  line-height: 1.35;
}

.notif-time {
  color: #64748b;
  font-size: 0.78rem;
  font-weight: 600;
  white-space: nowrap;
  display: inline-flex;
  align-items: center;
}

.notif-message {
  margin: 0;
  font-size: 0.84rem;
  color: #334155;
  line-height: 1.5;
}

.empty-feed {
  padding: 2rem 1rem;
  text-align: center;
  color: #94a3b8;
  background: #f8fafc;
  border-radius: 12px;
  border: 1px dashed #e2e8f0;
}

.empty-icon {
  color: #cbd5e1;
  margin-bottom: 0.5rem;
}

.empty-text {
  margin: 0;
  font-size: 0.85rem;
}

.feed-footer {
  margin-top: 1rem;
  text-align: center;
  padding-top: 0.5rem;
  border-top: 1px solid #f1f5f9;
}

.show-more-btn {
  font-size: 0.8rem;
  padding: 0.4rem 1.25rem;
}

.collapsed-footer {
  margin-top: 0.75rem;
  border-top: none;
  padding-top: 0;
}

.expand-all-btn {
  font-size: 0.82rem;
  color: #0284c7;
  font-weight: 700;
}
</style>
