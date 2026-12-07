<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import Pagination from '@/Components/Pagination.vue';
import Modal from '@/Components/Modal.vue';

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
  payload?: Record<string, any> | string | null;
  details_json?: Record<string, any> | string | null;
}

interface PaginationLink {
  url: string | null;
  label: string;
  active: boolean;
}

interface PayloadEntry {
  key: string;
  label: string;
  valueText: string;
  items?: string[];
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

const logItems = computed<AuditLogItem[]>(() =>
  Array.isArray(props.logs) ? props.logs : (props.logs?.data || [])
);

const paginationLinks = computed<PaginationLink[]>(() => {
  if (props.logs && !Array.isArray(props.logs) && props.logs.links) {
    return props.logs.links;
  }
  return [];
});

const FIELD_LABELS: Record<string, string> = {
  student_number: 'Student ID',
  staff_id: 'Staff ID',
  application_reference: 'Application Ref',
  department_id: 'Department ID',
  department_slug: 'Department',
  chosen_program: 'Program',
  cohort_id: 'Cohort ID',
  updated_keys: 'Updated Settings',
  count: 'Items Affected',
  ip_address: 'IP Address',
  user_agent: 'Device / Client',
  role_slug: 'Role',
  is_internal: 'Internal Note',
  ai_model_used: 'AI Model',
  ai_suggested_score: 'AI Suggested Score',
  final_score: 'Final Score',
  payment_reference: 'Payment Ref',
  receipt_number: 'Receipt #',
  amount: 'Amount',
  currency: 'Currency',
  method: 'Method',
  reason: 'Reason',
  email: 'Email',
  status: 'Status',
  stage: 'Stage',
  priority: 'Priority',
};

function humanizeKey(rawKey: string): string {
  if (FIELD_LABELS[rawKey]) return FIELD_LABELS[rawKey];
  return rawKey
    .replace(/[_-]+/g, ' ')
    .replace(/\b\w/g, (ch) => ch.toUpperCase());
}

function parsePayloadObject(log: AuditLogItem): Record<string, any> | null {
  const raw = log.payload ?? log.details_json;
  if (!raw) return null;
  if (typeof raw === 'string') {
    try {
      const parsed = JSON.parse(raw);
      return parsed && typeof parsed === 'object' ? parsed : { detail: raw };
    } catch {
      return raw.trim() !== '' ? { detail: raw.trim() } : null;
    }
  }
  if (typeof raw === 'object' && Object.keys(raw).length > 0) {
    return raw;
  }
  return null;
}

function formatScalarValue(val: unknown): string {
  if (val === null || val === undefined || val === '') return 'None';
  if (typeof val === 'boolean') return val ? 'Yes' : 'No';
  if (typeof val === 'number') return val.toLocaleString();
  if (typeof val === 'string') return val.replace(/_/g, ' ');
  return String(val);
}

function getPayloadEntries(log: AuditLogItem): PayloadEntry[] {
  const obj = parsePayloadObject(log);
  if (!obj) return [];

  const entries: PayloadEntry[] = [];
  for (const [k, v] of Object.entries(obj)) {
    if (v === null || v === undefined || v === '') continue;

    if (Array.isArray(v)) {
      const cleaned = v.map((item) =>
        typeof item === 'object' && item !== null ? JSON.stringify(item) : formatScalarValue(item)
      );
      entries.push({
        key: k,
        label: humanizeKey(k),
        valueText: cleaned.length > 0 ? `${cleaned.length} item${cleaned.length === 1 ? '' : 's'}` : 'Empty',
        items: cleaned,
      });
    } else if (typeof v === 'object') {
      const nestedPairs = Object.entries(v as Record<string, unknown>)
        .map(([nk, nv]) => `${humanizeKey(nk)}: ${formatScalarValue(nv)}`);
      entries.push({
        key: k,
        label: humanizeKey(k),
        valueText: nestedPairs.join(' · ') || 'Empty',
        items: nestedPairs,
      });
    } else {
      entries.push({
        key: k,
        label: humanizeKey(k),
        valueText: formatScalarValue(v),
      });
    }
  }

  return entries;
}

function getChipPreview(log: AuditLogItem): { visible: PayloadEntry[]; hiddenCount: number } {
  const all = getPayloadEntries(log);
  const visible = all.slice(0, 3);
  return {
    visible,
    hiddenCount: Math.max(0, all.length - visible.length),
  };
}

function truncateText(text: string, max = 38): string {
  return text.length > max ? `${text.slice(0, max - 1)}…` : text;
}

// Details Inspector Modal
const inspectedLog = ref<AuditLogItem | null>(null);
const inspectedEntries = computed(() => (inspectedLog.value ? getPayloadEntries(inspectedLog.value) : []));
const copiedRaw = ref(false);

function openDetailsModal(log: AuditLogItem) {
  inspectedLog.value = log;
  copiedRaw.value = false;
}

function closeDetailsModal() {
  inspectedLog.value = null;
}

async function copyRawDetails() {
  if (!inspectedLog.value) return;
  const obj = parsePayloadObject(inspectedLog.value);
  if (!obj) return;
  try {
    await navigator.clipboard.writeText(JSON.stringify(obj, null, 2));
    copiedRaw.value = true;
    setTimeout(() => {
      copiedRaw.value = false;
    }, 2000);
  } catch {
    // Clipboard unavailable in insecure context
  }
}
</script>

<template>
  <PortalLayout
    page-header-title="System Logs & Audit Trail"
    page-header-subtitle="Immutable event stream across logins, admissions, payments, and governance"
    active-sidebar="audit"
  >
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
              <th>Event Summary</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="log in logItems" :key="log.id">
              <td style="white-space:nowrap;">
                <small style="color:var(--muted); font-family:monospace;">{{ log.created_at }}</small>
              </td>
              <td>
                <Badge :type="getBadgeType(log.action || log.action_name)" style="font-size:0.78rem; text-transform:capitalize;">
                  {{ formatAction(log.action || log.action_name) }}
                </Badge>
              </td>
              <td>
                <strong style="text-transform:capitalize;">{{ (log.entity_type || 'system').replace(/_/g, ' ') }}</strong>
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
                <div v-if="getPayloadEntries(log).length > 0" class="payload-summary-cell">
                  <div class="payload-chips">
                    <span
                      v-for="entry in getChipPreview(log).visible"
                      :key="entry.key"
                      class="payload-chip"
                      :title="`${entry.label}: ${entry.items ? entry.items.join(', ') : entry.valueText}`"
                    >
                      <span class="chip-k">{{ entry.label }}:</span>
                      <span class="chip-v">{{ truncateText(entry.valueText) }}</span>
                    </span>
                    <span v-if="getChipPreview(log).hiddenCount > 0" class="payload-more-pill">
                      +{{ getChipPreview(log).hiddenCount }} more
                    </span>
                  </div>
                  <button
                    type="button"
                    class="inspect-payload-btn"
                    @click="openDetailsModal(log)"
                  >
                    <Icon name="eye" size="12" /> Details
                  </button>
                </div>
                <span v-else style="color:var(--muted); font-size:0.8rem;">No extra details</span>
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

    <!-- UX-Friendly Event Payload Inspector Modal -->
    <Modal
      :show="Boolean(inspectedLog)"
      :title="inspectedLog ? `Audit Event: ${formatAction(inspectedLog.action || inspectedLog.action_name)}` : 'Audit Event Details'"
      max-width="680px"
      @close="closeDetailsModal"
    >
      <div v-if="inspectedLog" style="display:flex; flex-direction:column; gap:1rem;">
        <div class="event-meta-header">
          <div>
            <small class="meta-kicker">Actor</small>
            <strong>{{ inspectedLog.user_name || 'System / Webhook' }}</strong>
            <span v-if="inspectedLog.user_email" class="meta-sub">{{ inspectedLog.user_email }}</span>
          </div>
          <div>
            <small class="meta-kicker">Target Entity</small>
            <strong style="text-transform:capitalize;">{{ (inspectedLog.entity_type || 'system').replace(/_/g, ' ') }}</strong>
            <span v-if="inspectedLog.entity_id" class="meta-sub" style="font-family:monospace;">{{ inspectedLog.entity_id }}</span>
          </div>
          <div>
            <small class="meta-kicker">Timestamp &amp; Origin</small>
            <strong>{{ inspectedLog.created_at }}</strong>
            <span class="meta-sub" style="font-family:monospace;">IP: {{ inspectedLog.ip_address || 'Internal' }}</span>
          </div>
        </div>

        <div>
          <h4 style="margin:0 0 0.6rem; font-size:0.86rem; font-weight:800; color:var(--navy);">
            Recorded Event Attributes
          </h4>
          <div class="attribute-grid">
            <div v-for="entry in inspectedEntries" :key="entry.key" class="attribute-card">
              <span class="attribute-label">{{ entry.label }}</span>
              <div v-if="entry.items && entry.items.length > 0" class="attribute-tags">
                <span v-for="(item, idx) in entry.items" :key="idx" class="attribute-tag">
                  {{ item }}
                </span>
              </div>
              <strong v-else class="attribute-value">{{ entry.valueText }}</strong>
            </div>
          </div>
        </div>

        <details class="raw-json-disclosure">
          <summary>Technical Reference (Raw JSON)</summary>
          <div style="display:flex; justify-content:flex-end; margin:0.5rem 0 0.35rem;">
            <button type="button" class="btn btn-secondary btn-sm" @click="copyRawDetails">
              {{ copiedRaw ? 'Copied!' : 'Copy JSON' }}
            </button>
          </div>
          <pre class="raw-json-pre">{{ JSON.stringify(parsePayloadObject(inspectedLog), null, 2) }}</pre>
        </details>
      </div>
    </Modal>
  </PortalLayout>
</template>

<style scoped>
.payload-summary-cell {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  flex-wrap: wrap;
}

.payload-chips {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.payload-chip {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 3px 8px;
  border-radius: 6px;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  font-size: 0.75rem;
  line-height: 1.3;
}

.chip-k {
  font-weight: 700;
  color: #475569;
}

.chip-v {
  font-weight: 600;
  color: #0f172a;
}

.payload-more-pill {
  font-size: 0.72rem;
  font-weight: 700;
  color: #0369a1;
  background: #e0f2fe;
  padding: 2px 7px;
  border-radius: 999px;
}

.inspect-payload-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 9px;
  border-radius: 6px;
  border: 1px solid #cbd5e1;
  background: #fff;
  color: var(--navy);
  font-size: 0.74rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
}

.inspect-payload-btn:hover {
  background: #eff6ff;
  border-color: #93c5fd;
  color: #1d4ed8;
}

.event-meta-header {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
  gap: 0.75rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 0.85rem 1rem;
}

.event-meta-header strong {
  display: block;
  color: var(--navy);
  font-size: 0.86rem;
}

.meta-kicker {
  display: block;
  font-size: 0.7rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--muted);
  margin-bottom: 2px;
}

.meta-sub {
  display: block;
  font-size: 0.75rem;
  color: var(--muted);
  margin-top: 2px;
}

.attribute-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 0.65rem;
}

.attribute-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 0.65rem 0.85rem;
}

.attribute-label {
  display: block;
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  color: var(--muted);
  margin-bottom: 3px;
}

.attribute-value {
  display: block;
  font-size: 0.84rem;
  color: var(--navy);
  word-break: break-word;
}

.attribute-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  margin-top: 4px;
}

.attribute-tag {
  font-size: 0.74rem;
  font-weight: 600;
  background: #f1f5f9;
  color: #1e293b;
  padding: 2px 7px;
  border-radius: 6px;
}

.raw-json-disclosure {
  border-top: 1px solid #e2e8f0;
  padding-top: 0.65rem;
  font-size: 0.78rem;
  color: var(--muted);
}

.raw-json-disclosure summary {
  cursor: pointer;
  font-weight: 700;
}

.raw-json-pre {
  margin: 0;
  padding: 0.75rem;
  background: #0f172a;
  color: #e2e8f0;
  border-radius: 8px;
  font-size: 0.74rem;
  overflow-x: auto;
  max-height: 200px;
}
</style>
