<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';

interface InvoiceTransactionItem {
  id?: number;
  reference: string;
  amount: number;
  currency: string;
  channel: string;
  status: string;
  paidAt?: string;
  date?: string;
  receiptUrl?: string;
}

interface InvoiceItem {
  id: number;
  invoiceNumber?: string;
  invoice_number?: string;
  currency?: string;
  totalAmount?: number;
  total_amount?: number;
  amountPaid?: number;
  amount_paid?: number;
  balance: number;
  dueDate?: string;
  due_date?: string;
  status: string;
  transactions?: InvoiceTransactionItem[];
}

interface PaginationData {
  data: InvoiceTransactionItem[];
  links: any[];
  from: number | null;
  to: number | null;
  total: number;
  current_page: number;
}

const props = defineProps<{
  studentProfile?: any;
  financeSummary?: InvoiceItem[];
  studentTransactions?: any[];
  transactionsPaginated?: PaginationData | null;
}>();

const primaryInvoice = computed(() => {
  return props.financeSummary?.[0] || null;
});

const invoiceNumber = computed(() => {
  return primaryInvoice.value?.invoiceNumber || primaryInvoice.value?.invoice_number || 'INV-2026-0001';
});

const totalAmount = computed(() => {
  return primaryInvoice.value?.totalAmount ?? primaryInvoice.value?.total_amount ?? 0;
});

const amountPaid = computed(() => {
  return primaryInvoice.value?.amountPaid ?? primaryInvoice.value?.amount_paid ?? 0;
});

const balanceDue = computed(() => {
  return primaryInvoice.value?.balance ?? 0;
});

const paymentProgressPercent = computed(() => {
  if (totalAmount.value <= 0) return 100;
  return Math.min(100, Math.round((amountPaid.value / totalAmount.value) * 100));
});

const transactionsList = computed(() => {
  if (props.transactionsPaginated?.data && props.transactionsPaginated.data.length > 0) {
    return props.transactionsPaginated.data;
  }
  if (primaryInvoice.value?.transactions && primaryInvoice.value.transactions.length > 0) {
    return primaryInvoice.value.transactions;
  }
  return (props.studentTransactions || []) as InvoiceTransactionItem[];
});

// MoMo Modal Form
const showMomoModal = ref(false);
const momoForm = useForm({
  invoiceNumber: invoiceNumber.value,
  phone: props.studentProfile?.phone || '',
  amount: balanceDue.value > 0 ? String(balanceDue.value) : '50.00',
});

function openMomoModal() {
  momoForm.invoiceNumber = invoiceNumber.value;
  momoForm.phone = props.studentProfile?.phone || '';
  momoForm.amount = balanceDue.value > 0 ? String(balanceDue.value) : '50.00';
  showMomoModal.value = true;
}

function submitMomoPayment() {
  momoForm.post('/student/pay-momo', {
    preserveScroll: true,
    onSuccess: () => {
      showMomoModal.value = false;
    },
  });
}
</script>

<template>
  <PortalLayout
    :page-header-title="'Tuition & Bursary Clearance'"
    page-header-subtitle="Paynesville Main Campus · Fee settlement ledger, mobile money, and official receipts"
    active-sidebar="tuition"
  >
    <Head title="Tuition &amp; Bursary | SmartEdge Tech Academy" />

    <!-- Hero Header -->
    <div
      class="panel"
      style="background: linear-gradient(135deg, rgba(4, 19, 39, 0.95), rgba(9, 35, 69, 0.88)), url('/assets/images/campus-life-student-services-2026.webp'); background-size: cover; background-position: center; border-radius: 20px; padding: 2rem; margin-bottom: 1.75rem; color: #fff;"
    >
      <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1.5rem;">
        <div>
          <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 0.5rem;">
            <span style="background: rgba(255,255,255,0.14); color: #93c5fd; font-size: 0.78rem; font-weight: 750; padding: 0.25rem 0.65rem; border-radius: 12px; font-family: monospace;">
              {{ invoiceNumber }}
            </span>
            <Badge :type="balanceDue <= 0 ? 'approved' : 'pending'">
              {{ balanceDue <= 0 ? 'Fully Cleared' : 'Payment Due' }}
            </Badge>
          </div>

          <h1 style="color: #fff; font-size: 1.85rem; font-weight: 800; margin: 0 0 0.45rem;">
            Tuition Ledger &amp; Bursary Clearance
          </h1>
          <p style="color: #cbd5e1; font-size: 0.95rem; max-width: 720px; margin: 0; line-height: 1.55;">
            Manage tuition payments for your hands-on short course. Settle invoices via MTN MoMo, Orange Money, or Paynesville Campus cashier. Official digital receipt vouchers are issued instantly upon settlement.
          </p>
        </div>

        <!-- Action Button -->
        <div>
          <button
            type="button"
            class="btn btn-primary"
            style="font-size: 0.95rem; padding: 0.75rem 1.35rem;"
            @click="openMomoModal"
          >
            <Icon name="credit-card" style="margin-right: 6px;" /> Pay via Mobile Money (MoMo)
          </button>
        </div>
      </div>
    </div>

    <!-- Bursary Financial Overview Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 1.75rem;">
      <div class="panel" style="background: #fff; border-radius: 14px; padding: 1.25rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
        <small style="color: #64748b; font-size: 0.75rem; text-transform: uppercase; font-weight: 750; display: block; margin-bottom: 4px;">Total Course Fee</small>
        <div style="font-size: 1.65rem; font-weight: 850; color: var(--navy);">
          ${{ totalAmount.toFixed(2) }}
        </div>
        <span style="font-size: 0.78rem; color: #64748b; margin-top: 4px; display: block;">Inclusive of lab &amp; workstation seats</span>
      </div>

      <div class="panel" style="background: #fff; border-radius: 14px; padding: 1.25rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
        <small style="color: #64748b; font-size: 0.75rem; text-transform: uppercase; font-weight: 750; display: block; margin-bottom: 4px;">Total Settled</small>
        <div style="font-size: 1.65rem; font-weight: 850; color: #166534;">
          ${{ amountPaid.toFixed(2) }}
        </div>
        <span style="font-size: 0.78rem; color: #166534; margin-top: 4px; display: block; font-weight: 700;">{{ paymentProgressPercent }}% Settled</span>
      </div>

      <div class="panel" style="background: #fff; border-radius: 14px; padding: 1.25rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
        <small style="color: #64748b; font-size: 0.75rem; text-transform: uppercase; font-weight: 750; display: block; margin-bottom: 4px;">Current Balance Due</small>
        <div style="font-size: 1.65rem; font-weight: 850;" :style="balanceDue > 0 ? 'color: #dc2626;' : 'color: #10b981;'">
          ${{ balanceDue.toFixed(2) }}
        </div>
        <span style="font-size: 0.78rem; margin-top: 4px; display: block;" :style="balanceDue > 0 ? 'color: #dc2626;' : 'color: #10b981;'">
          {{ balanceDue <= 0 ? 'Account cleared for certification' : 'Due by cohort mid-term' }}
        </span>
      </div>

      <div class="panel" style="background: #fff; border-radius: 14px; padding: 1.25rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
        <small style="color: #64748b; font-size: 0.75rem; text-transform: uppercase; font-weight: 750; display: block; margin-bottom: 4px;">Settlement Due Date</small>
        <div style="font-size: 1.25rem; font-weight: 800; color: #334155; margin-top: 6px;">
          {{ primaryInvoice?.dueDate || primaryInvoice?.due_date || 'Due in 30 days' }}
        </div>
        <span style="font-size: 0.78rem; color: #64748b; margin-top: 4px; display: block;">Flexible installment schedule</span>
      </div>
    </div>

    <!-- Settlement Meter Bar -->
    <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.5rem; border: 1px solid var(--line); box-shadow: var(--shadow); margin-bottom: 1.75rem;">
      <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem; font-weight: 750; color: #334155; margin-bottom: 0.5rem;">
        <span>Fee Settlement Progress</span>
        <span>${{ amountPaid.toFixed(2) }} of ${{ totalAmount.toFixed(2) }} ({{ paymentProgressPercent }}%)</span>
      </div>
      <div style="height: 12px; background: #e2e8f0; border-radius: 8px; position: relative; overflow: hidden;">
        <div
          style="height: 100%; border-radius: 8px; transition: width 0.4s ease; background: linear-gradient(90deg, #10b981 0%, #059669 100%);"
          :style="`width: ${paymentProgressPercent}%;`"
        />
      </div>
    </div>

    <!-- Transactions Receipts Table with Pagination -->
    <div class="panel" style="background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid var(--line); box-shadow: var(--shadow);">
      <div class="panel-head" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
        <div>
          <span class="eyebrow" style="color: var(--blue); font-size: 0.75rem; text-transform: uppercase; font-weight: 800; letter-spacing: 0.05em;">
            Official Bursary Records
          </span>
          <h3 style="color: var(--navy); font-weight: 800; margin: 0.2rem 0 0; font-size: 1.25rem;">
            Payment Transactions &amp; Receipt Slips
          </h3>
        </div>
        <span v-if="props.transactionsPaginated?.total !== undefined" style="font-size: 0.82rem; font-weight: 700; color: #64748b; background: #f1f5f9; padding: 4px 10px; border-radius: 8px;">
          {{ props.transactionsPaginated.total }} Payments Total
        </span>
      </div>

      <div v-if="transactionsList.length > 0" style="overflow-x: auto;">
        <table class="table" style="width: 100%; border-collapse: collapse;">
          <thead>
            <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; font-size: 0.82rem; color: #64748b;">
              <th style="padding: 0.75rem 0.65rem;">Transaction Ref</th>
              <th style="padding: 0.75rem 0.65rem;">Channel</th>
              <th style="padding: 0.75rem 0.65rem;">Amount Settled</th>
              <th style="padding: 0.75rem 0.65rem;">Date / Time</th>
              <th style="padding: 0.75rem 0.65rem;">Bursary Status</th>
              <th style="padding: 0.75rem 0.65rem; text-align: right;">Official Receipt</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(tx, tIdx) in transactionsList"
              :key="tx.id || tIdx"
              style="border-bottom: 1px solid #f1f5f9; font-size: 0.88rem;"
            >
              <td style="padding: 0.85rem 0.65rem;">
                <span style="font-family: monospace; font-size: 0.82rem; font-weight: 800; color: #0284c7; background: #e0f2fe; padding: 2px 8px; border-radius: 5px;">
                  {{ tx.reference }}
                </span>
              </td>
              <td style="padding: 0.85rem 0.65rem; text-transform: uppercase; font-weight: 750; color: #334155; font-size: 0.82rem;">
                {{ tx.channel }}
              </td>
              <td style="padding: 0.85rem 0.65rem; font-weight: 800; color: #166534; font-size: 0.95rem;">
                ${{ Number(tx.amount).toFixed(2) }} {{ tx.currency || 'USD' }}
              </td>
              <td style="padding: 0.85rem 0.65rem; color: #64748b; font-size: 0.84rem;">
                {{ tx.paidAt || tx.date }}
              </td>
              <td style="padding: 0.85rem 0.65rem;">
                <span
                  style="font-size: 0.75rem; font-weight: 800; padding: 3px 8px; border-radius: 5px; text-transform: capitalize;"
                  :style="tx.status === 'success' || tx.status === 'completed' || tx.status === 'settled' ? 'background: #dcfce7; color: #166534;' : 'background: #fef3c7; color: #92400e;'"
                >
                  {{ tx.status }}
                </span>
              </td>
              <td style="padding: 0.85rem 0.65rem; text-align: right;">
                <a
                  :href="tx.receiptUrl || `/student/receipt/${tx.reference}`"
                  target="_blank"
                  class="btn btn-secondary btn-sm"
                  style="padding: 0.35rem 0.85rem; font-size: 0.8rem;"
                >
                  <Icon name="printer" style="margin-right: 4px;" /> Print Slip
                </a>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else style="padding: 2.5rem 1rem; text-align: center; color: var(--muted); background: #f8fafc; border-radius: 12px; border: 1px dashed var(--line);">
        <Icon name="credit-card" size="36" style="color: #cbd5e1; margin-bottom: 0.5rem;" />
        <h4 style="margin: 0 0 0.25rem; color: var(--navy); font-weight: 800;">No Payment Transactions Found</h4>
        <p style="margin: 0 auto; max-width: 480px; font-size: 0.88rem; line-height: 1.55;">
          No payments have been recorded for your account yet. Use the MoMo payment trigger above or visit our campus bursary counter.
        </p>
      </div>

      <!-- Pagination -->
      <Pagination
        v-if="props.transactionsPaginated && props.transactionsPaginated.links"
        :links="props.transactionsPaginated.links"
        :from="props.transactionsPaginated.from"
        :to="props.transactionsPaginated.to"
        :total="props.transactionsPaginated.total"
      />
    </div>

    <!-- MoMo Modal -->
    <Modal :show="showMomoModal" title="Mobile Money (MoMo) Tuition Payment" @close="showMomoModal = false">
      <form @submit.prevent="submitMomoPayment">
        <p style="color: var(--muted); font-size: 0.88rem; margin-bottom: 1.25rem; line-height: 1.5;">
          Initiate an instant push payment via <strong>Lonestar Cell MTN MoMo</strong> or <strong>Orange Money</strong> for Paynesville Campus tuition settlement.
        </p>

        <div class="form-grid">
          <label class="full">
            Invoice Number *
            <input v-model="momoForm.invoiceNumber" class="input" placeholder="e.g. INV-2026-00001" required>
          </label>

          <label class="full">
            Mobile Money Phone Number (e.g. 088... or +231...) *
            <input v-model="momoForm.phone" class="input" placeholder="e.g. +231880000000" required>
          </label>

          <label class="full">
            Payment Amount ($USD) *
            <input v-model="momoForm.amount" type="number" step="0.01" class="input" required>
          </label>
        </div>

        <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 0.5rem;">
          <button type="button" class="btn btn-secondary" @click="showMomoModal = false">Cancel</button>
          <button type="submit" class="btn btn-primary" :disabled="momoForm.processing">
            <Icon name="phone" style="margin-right: 4px;" /> Prompt Phone for PIN Approval
          </button>
        </div>
      </form>
    </Modal>
  </PortalLayout>
</template>
