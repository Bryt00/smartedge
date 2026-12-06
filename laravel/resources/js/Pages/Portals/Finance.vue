<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import StatGrid from '@/Components/StatGrid.vue';
import Modal from '@/Components/Modal.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

interface FinanceRecordItem {
  id: number;
  invoice_number?: string;
  student_name?: string;
  student_number?: string;
  totalAmount?: number;
  amountPaid?: number;
  total_amount?: number;
  amount_paid?: number;
  status: string;
}

const props = defineProps<{
  financeRecords?: FinanceRecordItem[];
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const records = props.financeRecords || [];
const totalInvoiced = records.reduce((acc, r) => acc + (r.totalAmount || r.total_amount || 0), 0);
const totalCollected = records.reduce((acc, r) => acc + (r.amountPaid || r.amount_paid || 0), 0);

const stats = [
  {
    icon: 'credit-card',
    value: `$${Number(totalInvoiced).toLocaleString('en-US', { minimumFractionDigits: 2 })}`,
    label: 'Total tuition invoiced',
    subtext: `${records.length} student accounts`,
    type: 'new' as const,
  },
  {
    icon: 'check-circle',
    value: `$${Number(totalCollected).toLocaleString('en-US', { minimumFractionDigits: 2 })}`,
    label: 'Total tuition collected',
    subtext: 'Verified ledger',
    type: 'approved' as const,
  },
  {
    icon: 'folder',
    value: records.length,
    label: 'Active Ledgers',
    subtext: 'Student Accounts',
    type: 'pending' as const,
  },
  {
    icon: 'trending-up',
    value: '95%',
    label: 'Clearance SLA',
    subtext: 'Active unit',
    type: 'approved' as const,
  },
];

const showPaymentModal = ref(false);
const showAdjustmentModal = ref(false);

const paymentForm = useForm({
  invoice_id: '',
  amount: '',
  channel: 'pos',
  reference: '',
});

const adjustmentForm = useForm({
  invoice_id: '',
  new_total: '',
  reason: '',
});

function submitPayment() {
  paymentForm.post('/finance/manual-payment', {
    preserveScroll: true,
    onSuccess: () => {
      showPaymentModal.value = false;
      paymentForm.reset();
    },
  });
}

function submitAdjustment() {
  adjustmentForm.post('/finance/adjust-fee', {
    preserveScroll: true,
    onSuccess: () => {
      showAdjustmentModal.value = false;
      adjustmentForm.reset();
    },
  });
}
</script>

<template>
  <PortalLayout title="Finance &amp; Student Accounts">
    <Head title="Finance &amp; Student Accounts | SmartEdge Tech Academy" />

    <FlashAlert :flash="props.flash" />

    <div
      class="dashboard-banner"
      style="background-image:linear-gradient(135deg,rgba(4,19,39,.9),rgba(9,35,69,.76)),url('/assets/images/finance-student-accounts-2026.webp')"
    >
      <span class="emboss-rim" />
      <div>
        <span class="eyebrow">Operations &middot; Finance &amp; Student Accounts Manager</span>
        <h2>Finance &amp; Student Accounts</h2>
        <p>Manage billing, multi-channel fee collection (MoMo, POS, Bank Wire), bursary clearance and audit records.</p>
      </div>
      <div class="btn-row">
        <button class="btn btn-primary" type="button" @click="showPaymentModal = true">
          <Icon name="credit-card" style="margin-right:6px;" /> Record Manual Receipt
        </button>
        <button class="btn btn-secondary" type="button" @click="showAdjustmentModal = true">
          <Icon name="sliders" style="margin-right:6px;" /> Apply Fee Adjustment
        </button>
        <a class="btn btn-secondary" href="/finance/export-transactions">
          <Icon name="download" style="margin-right:6px;" /> Export Transactions (CSV)
        </a>
      </div>
    </div>

    <StatGrid :stats="stats" />

    <!-- Invoices & Accounts Ledger -->
    <section class="panel" style="margin-top:1.5rem;">
      <div class="panel-head">
        <div>
          <h3 style="color:var(--navy); font-weight:800; margin:0;">Student Tuition Ledgers</h3>
          <p style="color:var(--muted); margin-top:0.3rem;">Current balances and financial clearance states across enrolled learners.</p>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Invoice / Ref</th>
              <th>Student</th>
              <th>Total Invoiced</th>
              <th>Amount Paid</th>
              <th>Balance Due</th>
              <th>Clearance State</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in records" :key="r.id">
              <td><strong>{{ r.invoice_number || `INV-${r.id}` }}</strong></td>
              <td>
                {{ r.student_name || 'Enrolled Student' }}
                <div v-if="r.student_number" style="color:var(--muted); font-size:0.8rem; font-family:monospace;">
                  {{ r.student_number }}
                </div>
              </td>
              <td>${{ Number(r.totalAmount || r.total_amount || 0).toFixed(2) }}</td>
              <td>${{ Number(r.amountPaid || r.amount_paid || 0).toFixed(2) }}</td>
              <td>
                <strong style="color:var(--danger);">
                  ${{ Math.max(0, (r.totalAmount || r.total_amount || 0) - (r.amountPaid || r.amount_paid || 0)).toFixed(2) }}
                </strong>
              </td>
              <td>
                <Badge :type="r.status === 'paid' ? 'approved' : (r.status === 'part_payment' ? 'pending' : 'new')">
                  {{ r.status.replace(/_/g, ' ') }}
                </Badge>
              </td>
            </tr>
            <tr v-if="records.length === 0">
              <td colspan="6" class="empty" style="text-align:center; padding:2rem; color:var(--muted);">
                No student accounts loaded.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Modal for Manual Payment Receipt -->
    <Modal :show="showPaymentModal" title="Record Manual Payment Transaction" @close="showPaymentModal = false">
      <form @submit.prevent="submitPayment">
        <div class="form-grid">
          <label class="full">
            Invoice Number or Student Account ID *
            <input v-model="paymentForm.invoice_id" class="input" placeholder="e.g. 1 or INV-2026-001" required>
          </label>

          <label class="full">
            Amount Received (USD) *
            <input v-model="paymentForm.amount" type="number" step="0.01" class="input" placeholder="100.00" required>
          </label>

          <label class="full">
            Payment Channel *
            <select v-model="paymentForm.channel" class="select" required>
              <option value="pos">Point of Sale (POS Card)</option>
              <option value="bank_transfer">Bank Wire / Direct Deposit</option>
              <option value="cash">Campus Bursary Cash Desk</option>
              <option value="cheque">Banker's Cheque</option>
            </select>
          </label>

          <label class="full">
            Slip Reference or Transaction Code *
            <input v-model="paymentForm.reference" class="input" placeholder="e.g. POS-984201 or SLIP-4820" required>
          </label>
        </div>

        <div style="margin-top:1.5rem; display:flex; justify-content:flex-end; gap:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showPaymentModal = false">Cancel</button>
          <button type="submit" class="btn btn-primary" :disabled="paymentForm.processing">
            <Icon name="check" style="margin-right:4px;" /> Post Payment to Ledger
          </button>
        </div>
      </form>
    </Modal>

    <!-- Modal for Fee Adjustment -->
    <Modal :show="showAdjustmentModal" title="Institutional Fee Adjustment" @close="showAdjustmentModal = false">
      <form @submit.prevent="submitAdjustment">
        <div class="form-grid">
          <label class="full">
            Invoice ID *
            <input v-model="adjustmentForm.invoice_id" class="input" placeholder="e.g. 1" required>
          </label>

          <label class="full">
            Adjusted Total Tuition Amount (USD) *
            <input v-model="adjustmentForm.new_total" type="number" step="0.01" class="input" placeholder="400.00" required>
          </label>

          <label class="full">
            Reason / Grant / Scholarship Reference *
            <textarea v-model="adjustmentForm.reason" class="input" rows="3" placeholder="Reason for adjusting ledger..." required />
          </label>
        </div>

        <div style="margin-top:1.5rem; display:flex; justify-content:flex-end; gap:0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showAdjustmentModal = false">Cancel</button>
          <button type="submit" class="btn btn-primary" :disabled="adjustmentForm.processing">
            <Icon name="check" style="margin-right:4px;" /> Apply Adjustment
          </button>
        </div>
      </form>
    </Modal>
  </PortalLayout>
</template>

