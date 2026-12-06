<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import Pagination from '@/Components/Pagination.vue';

interface AuditLogItem {
  id: number;
  action: string;
  action_name?: string;
  entity_type: string;
  entity_id?: string;
  user_name?: string;
  user_email?: string;
  ip_address?: string;
  created_at: string;
  payload?: Record<string, any>;
  details_json?: Record<string, any> | string | null;
}

interface PaginationLink {
  url: string | null;
  label: string;
  active: boolean;
}

const props = defineProps<{
  logs?: {
    data: AuditLogItem[];
    current_page?: number;
    last_page?: number;
    total?: number;
    from?: number;
    to?: number;
    links?: PaginationLink[];
  } | AuditLogItem[];
  actions?: string[];
  entityTypes?: string[];
  actors?: Array<{ id: number; full_name: string; email: string }>;
  filters?: {
    search?: string;
    action?: string;
    entity_type?: string;
    user_id?: string;
    date_from?: string;
    date_to?: string;
  };
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const form = useForm({
  search: props.filters?.search || '',
  action: props.filters?.action || '',
  entity_type: props.filters?.entity_type || '',
  user_id: props.filters?.user_id || '',
  date_from: props.filters?.date_from || '',
  date_to: props.filters?.date_to || '',
});

function applyFilter() {
  form.get('/workspace/audit', {
    preserveState: true,
  });
}

function formatAction(action?: string): string {
  if (!action) return 'System Event';
  return action.replace(/_/g, ' ');
}

function getBadgeType(action?: string): 'approved' | 'denied' | 'pending' | 'new' {
  if (!action) return 'new';
  const a = action.toLowerCase();
  if (a.includes('login') || a.includes('admit') || a.includes('approved') || a.includes('cleared') || a.includes('paid')) {
    return 'approved';
  }
  if (a.includes('deny') || a.includes('reject') || a.includes('fail') || a.includes('lockout') || a.includes('delete')) {
    return 'denied';
  }
  if (a.includes('waitlist') || a.includes('pending') || a.includes('update') || a.includes('password')) {
    return 'pending';
  }
  return 'new';
}

const logItems = Array.isArray(props.logs) ? props.logs : (props.logs?.data || []);

const paginationLinks = computed<PaginationLink[]>(() => {
  if (props.logs && !Array.isArray(props.logs) && props.logs.links) {
    return props.logs.links;
  }
  return [];
});
</script>

<template>
  <PortalLayout title="System Logs">
    <Head title="System Logs &amp; Security Audit Trail | SmartEdge Tech Academy" />

    <FlashAlert :flash="props.flash" />

    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.94),rgba(9,35,69,.85)),url('/assets/images/campus-collaboration.webp')"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Governance &amp; Security &middot; Immutable Audit Trail</span>
        <h2>System Logs &amp; Audit Trail</h2>
        <p>
          Cryptographically tracked events across admissions, mobile money payments, workflow decisions, user authentication, and system configurations.
        </p>
      </div>
      <div class="btn-row">
        <Link class="btn btn-primary" href="/workspace">
          <Icon name="arrow-left" style="margin-right:6px;" /> Return to Workspace
        </Link>
        <Link class="btn btn-secondary" href="/workspace/audit">
          <Icon name="refresh" style="margin-right:6px;" /> Refresh Stream
        </Link>
      </div>
    </div>

    <!-- Filter Bar -->
    <section class="panel" style="margin-top: 1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Filter System Logs</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Narrow event stream by action, entity type, actor, or date window.</p>
        </div>
      </div>
      <form style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:0.75rem; padding:1rem 0; align-items:end;" @submit.prevent="applyFilter">
        <div>
          <label style="font-size:0.8rem; font-weight:700; color:var(--muted); display:block; margin-bottom:0.25rem;">Search</label>
          <input v-model="form.search" type="text" placeholder="ID, action, IP, entity..." class="input" style="width:100%; padding:0.45rem 0.65rem; border-radius:8px; border:1px solid var(--line);">
        </div>

        <div>
          <label style="font-size:0.8rem; font-weight:700; color:var(--muted); display:block; margin-bottom:0.25rem;">Action Event</label>
          <select v-model="form.action" class="select" style="width:100%; padding:0.45rem 0.65rem; border-radius:8px; border:1px solid var(--line);">
            <option value="">All Actions</option>
            <option v-for="act in (props.actions || [])" :key="act" :value="act">
              {{ act.replace(/_/g, ' ') }}
            </option>
          </select>
        </div>

        <div>
          <label style="font-size:0.8rem; font-weight:700; color:var(--muted); display:block; margin-bottom:0.25rem;">Entity Type</label>
          <select v-model="form.entity_type" class="select" style="width:100%; padding:0.45rem 0.65rem; border-radius:8px; border:1px solid var(--line);">
            <option value="">All Entity Types</option>
            <option v-for="ent in (props.entityTypes || [])" :key="ent" :value="ent">
              {{ ent.replace(/_/g, ' ') }}
            </option>
          </select>
        </div>

        <div>
          <label style="font-size:0.8rem; font-weight:700; color:var(--muted); display:block; margin-bottom:0.25rem;">Actor / User</label>
          <select v-model="form.user_id" class="select" style="width:100%; padding:0.45rem 0.65rem; border-radius:8px; border:1px solid var(--line);">
            <option value="">All Actors</option>
            <option value="system">System / Webhook</option>
            <option v-for="actor in (props.actors || [])" :key="actor.id" :value="String(actor.id)">
              {{ actor.full_name }} ({{ actor.email }})
            </option>
          </select>
        </div>

        <div>
          <label style="font-size:0.8rem; font-weight:700; color:var(--muted); display:block; margin-bottom:0.25rem;">From Date</label>
          <input v-model="form.date_from" type="date" class="input" style="width:100%; padding:0.45rem 0.65rem; border-radius:8px; border:1px solid var(--line);">
        </div>

        <div>
          <label style="font-size:0.8rem; font-weight:700; color:var(--muted); display:block; margin-bottom:0.25rem;">To Date</label>
          <input v-model="form.date_to" type="date" class="input" style="width:100%; padding:0.45rem 0.65rem; border-radius:8px; border:1px solid var(--line);">
        </div>

        <div style="display:flex; gap:0.5rem;">
          <button type="submit" class="btn btn-primary" style="flex:1;">Filter</button>
          <Link href="/workspace/audit" class="btn btn-secondary" style="padding:0.5rem 0.8rem;">Reset</Link>
        </div>
      </form>
    </section>

    <!-- Table -->
    <section class="panel" style="margin-top: 1.5rem;">
      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Timestamp</th>
              <th>Action</th>
              <th>Entity</th>
              <th>Actor</th>
              <th>IP Address</th>
              <th>Metadata Payload</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="log in logItems" :key="log.id">
              <td><small style="color:var(--muted); font-family:monospace;">{{ log.created_at }}</small></td>
              <td>
                <Badge :type="getBadgeType(log.action || log.action_name)" style="font-size:0.78rem;">
                  {{ formatAction(log.action || log.action_name) }}
                </Badge>
              </td>
              <td>
                <strong>{{ log.entity_type }}</strong>
                <div v-if="log.entity_id" style="color:var(--muted); font-size:0.8rem; font-family:monospace;">
                  {{ log.entity_id }}
                </div>
              </td>
              <td>
                {{ log.user_name || 'System / Webhook' }}
                <div v-if="log.user_email" style="color:var(--muted); font-size:0.8rem;">
                  {{ log.user_email }}
                </div>
              </td>
              <td><small style="font-family:monospace; color:var(--muted);">{{ log.ip_address || 'Internal' }}</small></td>
              <td>
                <code v-if="log.payload || log.details_json" style="font-size:0.75rem; background:#f1f5f9; padding:4px 8px; border-radius:6px; display:inline-block; max-width:320px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                  {{ JSON.stringify(log.payload || log.details_json) }}
                </code>
                <span v-else style="color:var(--muted); font-size:0.8rem;">&mdash;</span>
              </td>
            </tr>
            <tr v-if="logItems.length === 0">
              <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No immutable audit logs match the query.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <Pagination
        v-if="paginationLinks.length > 0"
        :links="paginationLinks"
        :from="!Array.isArray(props.logs) ? props.logs?.from : 1"
        :to="!Array.isArray(props.logs) ? props.logs?.to : logItems.length"
        :total="!Array.isArray(props.logs) ? props.logs?.total : logItems.length"
      />
    </section>
  </PortalLayout>
</template>

