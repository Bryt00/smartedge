<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';

interface TransactionData {
  id: number;
  transaction_reference: string;
  amount: number;
  currency: string;
  channel: string;
  status: string;
  paid_at?: string;
  created_at: string;
}

interface StudentData {
  id: number;
  full_name: string;
  student_number: string;
}

const props = defineProps<{
  transaction: TransactionData;
  student?: StudentData | null;
  invoice_number?: string;
  verificationSeal?: string;
  channelLabel?: string;
}>();

function printReceipt() {
  window.print();
}
</script>

<template>
  <div style="min-height:100vh; background:#0b1528; padding:32px 16px; font-family:Inter,sans-serif; color:#f8fafc;">
    <Head title="Tuition Payment Receipt | SmartEdge Tech Academy" />

    <div class="no-print" style="max-width:600px; margin:0 auto 20px auto; display:flex; justify-content:space-between; align-items:center;">
      <Link href="/student" class="btn btn-secondary" style="background:#1e293b; color:#fff; border:1px solid #334155; padding:8px 16px; border-radius:6px; font-size:0.88rem;">
        &larr; Back to Portal
      </Link>
      <button type="button" class="btn btn-primary" style="background:#0284c7; color:#fff; border:none; padding:8px 18px; border-radius:6px; font-weight:700; cursor:pointer;" @click="printReceipt">
        <Icon name="printer" style="margin-right:6px;" /> Print Receipt
      </button>
    </div>

    <!-- Printable Receipt Card -->
    <div style="max-width:600px; margin:0 auto; background:#132238; border:1px solid #1e3a5f; border-radius:14px; padding:32px; box-shadow:0 10px 30px rgba(0,0,0,0.5);">
      <div style="text-align:center; border-bottom:2px dashed #1e3a5f; padding-bottom:20px; margin-bottom:24px;">
        <div style="font-size:20px; font-weight:800; color:#38bdf8; letter-spacing:0.5px;">SMARTEDGE TECH ACADEMY</div>
        <div style="color:#94a3b8; font-size:13px; margin-top:2px;">Official Student Accounts &amp; Treasury Clearance</div>
        <div style="margin-top:10px;">
          <Badge type="approved" style="font-size:0.78rem;">
            Payment Cleared &middot; {{ props.channelLabel || props.transaction.channel }}
          </Badge>
        </div>
      </div>

      <div style="text-align:center; background:rgba(34,197,94,0.1); border:1px solid rgba(34,197,94,0.3); border-radius:8px; padding:18px; margin:20px 0;">
        <div style="font-size:12px; text-transform:uppercase; color:#94a3b8; font-weight:700;">Official Amount Received</div>
        <div style="font-size:32px; font-weight:800; color:#22c55e; margin:4px 0;">
          ${{ Number(props.transaction.amount).toFixed(2) }} {{ props.transaction.currency || 'USD' }}
        </div>
        <small style="color:#cbd5e1;">Payment Method: <strong>{{ props.channelLabel || props.transaction.channel }}</strong></small>
      </div>

      <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; font-size:14px; margin:20px 0;">
        <div>
          <div style="color:#94a3b8; font-size:11px; text-transform:uppercase; font-weight:700;">Receipt Reference</div>
          <div style="font-weight:700; color:#fff; font-family:monospace; margin-top:2px;">{{ props.transaction.transaction_reference }}</div>
        </div>
        <div>
          <div style="color:#94a3b8; font-size:11px; text-transform:uppercase; font-weight:700;">Clearance Date</div>
          <div style="font-weight:700; color:#fff; margin-top:2px;">{{ props.transaction.paid_at || props.transaction.created_at }}</div>
        </div>
        <div>
          <div style="color:#94a3b8; font-size:11px; text-transform:uppercase; font-weight:700;">Student Name</div>
          <div style="font-weight:700; color:#fff; margin-top:2px;">{{ props.student?.full_name || 'Enrolled Student' }}</div>
        </div>
        <div>
          <div style="color:#94a3b8; font-size:11px; text-transform:uppercase; font-weight:700;">Student ID Number</div>
          <div style="font-weight:700; color:#38bdf8; font-family:monospace; margin-top:2px;">{{ props.student?.student_number || 'Confirmed' }}</div>
        </div>
      </div>

      <div style="text-align:center; color:#64748b; font-size:12px; margin-top:24px; border-top:1px solid #1e3a5f; padding-top:16px;">
        <div>Verification Seal: <code style="color:#38bdf8;">{{ props.verificationSeal || 'SE-VERIFIED-RECEIPT' }}</code></div>
        <div style="margin-top:4px;">Official Treasury Receipt issued by SmartEdge Tech Academy Bursary.</div>
      </div>
    </div>
  </div>
</template>

