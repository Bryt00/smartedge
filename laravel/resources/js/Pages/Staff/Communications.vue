<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

interface AnnouncementItem {
  id: number;
  title: string;
  message: string;
  audience_type: string;
  severity: string;
  is_active: boolean;
  published_by?: string;
  created_at: string;
}

interface SmsLogItem {
  id: number;
  recipient: string;
  message: string;
  status: string;
  provider: string;
  created_at: string;
}

const props = defineProps<{
  totalBroadcasts: number;
  activeBroadcasts: number;
  smsTotal: number;
  smsSent: number;
  announcements?: AnnouncementItem[];
  smsLogs?: SmsLogItem[];
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const stats = [
  {
    icon: 'volume-2',
    value: props.totalBroadcasts,
    label: 'Total Broadcasts',
    subtext: 'Institutional Bulletins',
    type: 'new' as const,
  },
  {
    icon: 'check-circle',
    value: props.activeBroadcasts,
    label: 'Active Announcements',
    subtext: 'Currently Displaying',
    type: 'approved' as const,
  },
  {
    icon: 'message-square',
    value: props.smsTotal,
    label: 'SMS Transmissions',
    subtext: 'Multi-Channel Alerts',
    type: 'new' as const,
  },
  {
    icon: 'check',
    value: props.smsSent,
    label: 'Delivered SMS',
    subtext: 'Success Rate',
    type: 'approved' as const,
  },
];

const form = useForm({
  title: '',
  message: '',
  audience_type: 'all',
  severity: 'info',
  send_sms: false,
});

function submitBroadcast() {
  form.post('/workspace/communications/broadcast', {
    preserveScroll: true,
    onSuccess: () => {
      form.reset('title', 'message');
    },
  });
}
</script>

<template>
  <PortalLayout title="Communications Hub">
    <Head title="Broadcast Announcements &amp; Multi-Channel SMS Gateway | SmartEdge Tech Academy" />

    <FlashAlert :flash="props.flash" />

    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.94),rgba(9,35,69,.82)),url('/assets/images/future-tech-classroom.webp');"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Institutional Operations &middot; Phase 7 Communication Hub</span>
        <h2>Broadcast Announcements &amp; Multi-Channel SMS Gateway</h2>
        <p>
          Publish urgent sitewide alerts, academic track bulletins, and cohort notifications. Dispatch instant SMS messages for admissions, tuition receipts, and institutional notices.
        </p>
      </div>
      <div class="btn-row">
        <Link class="btn btn-primary" href="/workspace">
          <Icon name="arrow-left" style="margin-right:6px;" /> Return to Workspace
        </Link>
      </div>
    </div>

    <StatGrid :stats="stats" />

    <div class="grid-2" style="margin-top: 1.5rem;">
      <!-- Broadcast Dispatcher -->
      <section class="panel">
        <div class="panel-head">
          <div>
            <h3 style="color:var(--navy); font-weight:800; margin:0;">Dispatch Targeted Broadcast Announcement</h3>
            <p style="color:var(--muted); margin-top:0.3rem;">Dispatches in-app portal alert banners to selected audience groups and delivers SMS notifications.</p>
          </div>
        </div>

        <form @submit.prevent="submitBroadcast">
          <div v-if="form.errors.title || form.errors.message" class="notice notice-error" style="margin-bottom:1rem;">
            <Icon name="alert-triangle" style="margin-right:6px;" />
            {{ form.errors.title || form.errors.message }}
          </div>

          <div class="form-grid">
            <label class="full">
              Announcement Title *
              <input v-model="form.title" class="input" placeholder="e.g. Campus Wi-Fi Maintenance Notice" required>
            </label>

            <label class="full">
              Audience Scope *
              <select v-model="form.audience_type" class="select" required>
                <option value="all">Sitewide (All Staff &amp; Students)</option>
                <option value="students">Students Only</option>
                <option value="instructors">Instructors &amp; Faculty</option>
                <option value="staff">Administrative Staff</option>
              </select>
            </label>

            <label class="full">
              Alert Severity *
              <select v-model="form.severity" class="select" required>
                <option value="info">Informational (Blue)</option>
                <option value="warning">Warning / Action Required (Amber)</option>
                <option value="critical">Critical / Urgent Alert (Red)</option>
              </select>
            </label>

            <label class="full">
              Announcement Message Body *
              <textarea v-model="form.message" class="input" rows="4" placeholder="Detail the bulletin instructions..." required />
            </label>

            <div class="full" style="padding:10px; background:#f8fafc; border-radius:8px; border:1px solid var(--line);">
              <label style="display:flex; align-items:center; gap:8px; font-size:0.88rem; cursor:pointer; margin:0;">
                <input v-model="form.send_sms" type="checkbox">
                <span>Also dispatch instant SMS notification to recipients with registered phone numbers</span>
              </label>
            </div>
          </div>

          <div style="margin-top:1.25rem;">
            <button type="submit" class="btn btn-primary" :disabled="form.processing">
              <Icon name="send" style="margin-right:6px;" />
              {{ form.processing ? 'Dispatching...' : 'Publish Broadcast Bulletin' }}
            </button>
          </div>
        </form>
      </section>

      <!-- Active Announcements Stream -->
      <section class="panel">
        <div class="panel-head">
          <div>
            <h3 style="color:var(--navy); font-weight:800; margin:0;">Recent Broadcast Dispatches</h3>
            <p style="color:var(--muted); margin-top:0.3rem;">Active bulletins and recent institutional broadcasts.</p>
          </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:10px;">
          <div
            v-for="a in (props.announcements || [])"
            :key="a.id"
            style="padding:12px 16px; border:1px solid var(--line); border-radius:10px; background:#fff;"
          >
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
              <strong style="color:var(--navy); font-size:0.95rem;">{{ a.title }}</strong>
              <Badge :type="a.is_active ? 'approved' : 'normal'">
                {{ a.is_active ? 'Active' : 'Archived' }}
              </Badge>
            </div>
            <p style="margin:0 0 6px; font-size:0.86rem; color:#334155;">{{ a.message }}</p>
            <small style="color:var(--muted); font-size:0.78rem;">
              Audience: {{ a.audience_type }} &middot; {{ a.created_at }}
            </small>
          </div>

          <div v-if="!props.announcements || props.announcements.length === 0" style="padding:1rem; text-align:center; color:var(--muted);">
            No announcements dispatched yet.
          </div>
        </div>
      </section>
    </div>
  </PortalLayout>
</template>

