<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';

interface TicketItem {
  id?: number;
  caseId: string;
  ticket_number?: string;
  title?: string;
  subject?: string;
  department: string;
  priority?: string;
  status: string;
  stage?: string;
  date?: string;
  created_at?: string;
}

interface PaginationData {
  data: TicketItem[];
  links: any[];
  from: number | null;
  to: number | null;
  total: number;
  current_page: number;
}

const props = defineProps<{
  studentProfile?: any;
  supportTickets?: TicketItem[];
  tickets?: TicketItem[];
  ticketsPaginated?: PaginationData | null;
}>();

const ticketsList = computed(() => {
  if (props.ticketsPaginated?.data && props.ticketsPaginated.data.length > 0) {
    return props.ticketsPaginated.data;
  }
  return (props.supportTickets || props.tickets || []) as TicketItem[];
});

// New Ticket Modal Form
const showTicketModal = ref(false);
const ticketForm = useForm({
  subject: '',
  department: 'Academic Advising',
  message: '',
});

function submitTicket() {
  ticketForm.post('/student/support-ticket', {
    preserveScroll: true,
    onSuccess: () => {
      showTicketModal.value = false;
      ticketForm.reset('subject', 'message');
    },
  });
}

// 2-Way Ticket Dialogue Thread & Reply
const showThreadModal = ref(false);
const activeTicket = ref<TicketItem | null>(null);
const ticketNotes = ref<any[]>([]);
const loadingNotes = ref(false);
const replyForm = useForm({
  message: '',
});

async function openTicketThread(ticket: TicketItem) {
  activeTicket.value = ticket;
  showThreadModal.value = true;
  loadingNotes.value = true;
  ticketNotes.value = [];

  try {
    const res = await fetch(`/student/tickets/${ticket.caseId}`);
    if (res.ok) {
      const data = await res.json();
      if (data.ok && data.ticket) {
        ticketNotes.value = data.ticket.notes || [];
      }
    }
  } catch (err) {
    console.error('Failed to load ticket thread:', err);
  } finally {
    loadingNotes.value = false;
  }
}

function submitTicketReply() {
  if (!activeTicket.value || !replyForm.message.trim()) return;

  replyForm.post(`/student/tickets/${activeTicket.value.caseId}/reply`, {
    preserveScroll: true,
    onSuccess: () => {
      replyForm.reset('message');
      if (activeTicket.value) {
        openTicketThread(activeTicket.value);
      }
    },
  });
}
</script>

<template>
  <PortalLayout
    :page-header-title="'Advising &amp; Student Helpdesk'"
    page-header-subtitle="Paynesville Main Campus · 2-Way institutional dialogue, advising, and IT support"
    active-sidebar="support"
  >
    <Head title="Advising &amp; Helpdesk | SmartEdge Tech Academy" />

    <!-- Hero Header -->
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
            <Badge type="approved">
              Student Support Services
            </Badge>
          </div>

          <h1 style="color: #fff; font-size: 1.85rem; font-weight: 800; margin: 0 0 0.45rem;">
            Academic Advising &amp; Helpdesk Desk
          </h1>
          <p style="color: #cbd5e1; font-size: 0.95rem; max-width: 720px; margin: 0; line-height: 1.55;">
            Connect directly with Student Affairs, Academic Advising, Bursary Clearance, and Physical Lab IT Support. Responses from officers are threaded in real time below.
          </p>
        </div>

        <div>
          <button
            type="button"
            class="btn btn-primary"
            style="font-size: 0.95rem; padding: 0.75rem 1.35rem;"
            @click="showTicketModal = true"
          >
            <Icon name="message-square" style="margin-right: 6px;" /> Submit New Inquiry
          </button>
        </div>
      </div>
    </div>

    <!-- Department Channels Guide -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.75rem;">
      <div class="panel" style="background: #fff; border-radius: 12px; padding: 1.15rem; border: 1px solid var(--line);">
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
          <Icon name="book-open" size="16" style="color: #0284c7;" />
          <strong style="color: var(--navy); font-size: 0.9rem;">Academic Advising</strong>
        </div>
        <p style="margin: 0; font-size: 0.8rem; color: #64748b; line-height: 1.45;">
          Curriculum pacing, project requirements, and certificate conferral guidance.
        </p>
      </div>

      <div class="panel" style="background: #fff; border-radius: 12px; padding: 1.15rem; border: 1px solid var(--line);">
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
          <Icon name="users" size="16" style="color: #10b981;" />
          <strong style="color: var(--navy); font-size: 0.9rem;">Student Affairs</strong>
        </div>
        <p style="margin: 0; font-size: 0.8rem; color: #64748b; line-height: 1.45;">
          Workstation lab shifts, cohort scheduling, attendance excusal, and ID card verification.
        </p>
      </div>

      <div class="panel" style="background: #fff; border-radius: 12px; padding: 1.15rem; border: 1px solid var(--line);">
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
          <Icon name="credit-card" size="16" style="color: #f59e0b;" />
          <strong style="color: var(--navy); font-size: 0.9rem;">Bursary &amp; Accounts</strong>
        </div>
        <p style="margin: 0; font-size: 0.8rem; color: #64748b; line-height: 1.45;">
          Tuition reconciliation, MoMo push verification, and receipt voucher clearance.
        </p>
      </div>

      <div class="panel" style="background: #fff; border-radius: 12px; padding: 1.15rem; border: 1px solid var(--line);">
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
          <Icon name="monitor" size="16" style="color: #8b5cf6;" />
          <strong style="color: var(--navy); font-size: 0.9rem;">Workstation Lab IT</strong>
        </div>
        <p style="margin: 0; font-size: 0.8rem; color: #64748b; line-height: 1.45;">
          PC workstation logins, lab software environments, solar microgrid power, and fiber network.
        </p>
      </div>
    </div>

    <!-- Tickets Table with Pagination -->
    <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
      <div class="panel-head" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
        <div>
          <span class="eyebrow" style="color: var(--blue); font-size: 0.75rem; text-transform: uppercase; font-weight: 800; letter-spacing: 0.05em;">
            Dialogue History
          </span>
          <h3 style="color: var(--navy); font-weight: 800; margin: 0.2rem 0 0; font-size: 1.25rem;">
            My Support Inquiries
          </h3>
        </div>
        <span v-if="props.ticketsPaginated?.total !== undefined" style="font-size: 0.82rem; font-weight: 700; color: #64748b; background: #f1f5f9; padding: 4px 10px; border-radius: 8px;">
          {{ props.ticketsPaginated.total }} Inquiries Total
        </span>
      </div>

      <div v-if="ticketsList.length > 0" style="overflow-x: auto;">
        <table class="table" style="width: 100%; border-collapse: collapse;">
          <thead>
            <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; font-size: 0.82rem; color: #64748b;">
              <th style="padding: 0.75rem 0.65rem;">Case ID</th>
              <th style="padding: 0.75rem 0.65rem;">Department</th>
              <th style="padding: 0.75rem 0.65rem;">Subject / Question</th>
              <th style="padding: 0.75rem 0.65rem;">Status</th>
              <th style="padding: 0.75rem 0.65rem;">Opened Date</th>
              <th style="padding: 0.75rem 0.65rem; text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(ticket, tIdx) in ticketsList"
              :key="ticket.id || tIdx"
              style="border-bottom: 1px solid #f1f5f9; font-size: 0.88rem; cursor: pointer; transition: background 0.15s ease;"
              @click="openTicketThread(ticket)"
            >
              <td style="padding: 0.85rem 0.65rem;">
                <span style="font-family: monospace; font-size: 0.82rem; font-weight: 800; color: #0284c7; background: #e0f2fe; padding: 2px 8px; border-radius: 5px;">
                  {{ ticket.caseId || ticket.ticket_number }}
                </span>
              </td>
              <td style="padding: 0.85rem 0.65rem; font-weight: 700; color: #334155;">
                {{ ticket.department }}
              </td>
              <td style="padding: 0.85rem 0.65rem;">
                <strong style="color: var(--navy); display: block;">{{ ticket.title || ticket.subject }}</strong>
              </td>
              <td style="padding: 0.85rem 0.65rem;">
                <span
                  style="font-size: 0.75rem; font-weight: 800; padding: 3px 8px; border-radius: 5px; text-transform: capitalize;"
                  :style="ticket.status === 'Resolved' || ticket.status === 'Closed' ? 'background: #dcfce7; color: #166534;' : 'background: #e0f2fe; color: #0369a1;'"
                >
                  {{ ticket.status }}
                </span>
              </td>
              <td style="padding: 0.85rem 0.65rem; color: #64748b; font-size: 0.82rem;">
                {{ ticket.date || ticket.created_at }}
              </td>
              <td style="padding: 0.85rem 0.65rem; text-align: right;">
                <button
                  type="button"
                  class="btn btn-secondary btn-sm"
                  style="padding: 0.35rem 0.85rem; font-size: 0.8rem;"
                  @click.stop="openTicketThread(ticket)"
                >
                  <Icon name="message-square" style="margin-right: 4px;" /> View Dialogue
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else style="padding: 2.5rem 1rem; text-align: center; color: var(--muted); background: #f8fafc; border-radius: 12px; border: 1px dashed var(--line);">
        <Icon name="message-square" size="36" style="color: #cbd5e1; margin-bottom: 0.5rem;" />
        <h4 style="margin: 0 0 0.25rem; color: var(--navy); font-weight: 800;">No Inquiries Submitted</h4>
        <p style="margin: 0 auto; max-width: 480px; font-size: 0.88rem; line-height: 1.55;">
          Have questions regarding your workstation schedule, assignments, or fee clearance? Click "+ Submit New Inquiry" above.
        </p>
      </div>

      <!-- Pagination -->
      <Pagination
        v-if="props.ticketsPaginated && props.ticketsPaginated.links"
        :links="props.ticketsPaginated.links"
        :from="props.ticketsPaginated.from"
        :to="props.ticketsPaginated.to"
        :total="props.ticketsPaginated.total"
      />
    </div>

    <!-- Submit Ticket Modal -->
    <Modal :show="showTicketModal" title="Submit Support Request" @close="showTicketModal = false">
      <form @submit.prevent="submitTicket">
        <div class="form-grid">
          <label class="full">
            Subject *
            <input v-model="ticketForm.subject" class="input" placeholder="e.g. Workstation shift conflict or quiz deadline inquiry" required>
          </label>

          <label class="full">
            Target Department *
            <select v-model="ticketForm.department" class="select" required>
              <option value="Academic Advising">Academic Advising &amp; Curriculum</option>
              <option value="Student Affairs">Student Affairs &amp; Admissions</option>
              <option value="Finance &amp; Accounts">Finance &amp; Bursary Desk</option>
              <option value="IT Helpdesk">IT Workstation &amp; Lab Support</option>
            </select>
          </label>

          <label class="full">
            Message Details *
            <textarea v-model="ticketForm.message" class="input" rows="4" placeholder="Describe your question or technical issue..." required />
          </label>
        </div>

        <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showTicketModal = false">Cancel</button>
          <button type="submit" class="btn btn-primary" :disabled="ticketForm.processing">
            <Icon name="send" style="margin-right: 4px;" /> Submit Support Ticket
          </button>
        </div>
      </form>
    </Modal>

    <!-- 2-Way Ticket Thread & Reply Modal -->
    <Modal
      :show="showThreadModal"
      :title="`Support Ticket Thread · ${activeTicket?.caseId || ''}`"
      @close="showThreadModal = false"
    >
      <div v-if="activeTicket">
        <div style="background: #f8fafc; padding: 1rem; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 1.25rem;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
            <strong style="color: var(--navy); font-size: 1.05rem;">{{ activeTicket.title || activeTicket.subject }}</strong>
            <Badge :type="activeTicket.status === 'Resolved' || activeTicket.status === 'Closed' ? 'approved' : 'new'">
              {{ activeTicket.status }}
            </Badge>
          </div>
          <div style="font-size: 0.8rem; color: #64748b;">
            Department: {{ activeTicket.department }} &middot; Opened {{ activeTicket.date || activeTicket.created_at }}
          </div>
        </div>

        <!-- Thread Messages -->
        <div style="max-height: 320px; overflow-y: auto; display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1.25rem; padding-right: 4px;">
          <div v-if="loadingNotes" style="text-align: center; padding: 1.5rem; color: #94a3b8;">
            Loading ticket thread messages...
          </div>
          <template v-else>
            <div
              v-for="msg in ticketNotes"
              :key="msg.id"
              style="padding: 0.85rem 1rem; border-radius: 12px; font-size: 0.88rem; line-height: 1.5;"
              :style="msg.is_student ? 'background: #eff6ff; border: 1px solid #bfdbfe; margin-left: 1.5rem;' : 'background: #f1f5f9; border: 1px solid #e2e8f0; margin-right: 1.5rem;'"
            >
              <div style="display: flex; justify-content: space-between; font-size: 0.75rem; font-weight: 750; color: #64748b; margin-bottom: 4px;">
                <span>{{ msg.author }}</span>
                <span>{{ msg.created_at }}</span>
              </div>
              <div style="color: #1e293b; white-space: pre-wrap;">{{ msg.note }}</div>
            </div>
            <div v-if="ticketNotes.length === 0" style="text-align: center; padding: 1rem; color: #94a3b8; font-size: 0.85rem;">
              No follow-up messages posted yet. You can post a response below.
            </div>
          </template>
        </div>

        <!-- Reply Form -->
        <form @submit.prevent="submitTicketReply">
          <label style="display: block; font-weight: 700; font-size: 0.85rem; color: var(--navy); margin-bottom: 4px;">
            Post a Reply / Follow-up
            <textarea
              v-model="replyForm.message"
              class="input"
              rows="3"
              placeholder="Type your response to the support officer..."
              required
            />
          </label>

          <div style="margin-top: 1rem; display: flex; justify-content: flex-end; gap: 0.5rem;">
            <button type="button" class="btn btn-secondary" @click="showThreadModal = false">Close</button>
            <button type="submit" class="btn btn-primary" :disabled="replyForm.processing">
              <Icon name="send" style="margin-right: 4px;" /> Post Reply
            </button>
          </div>
        </form>
      </div>
    </Modal>
  </PortalLayout>
</template>
