<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

interface DocumentItem {
  id: number;
  document_type: string;
  original_name: string;
  status: string;
  rejection_reason?: string | null;
  uploaded_at?: string;
  file_size?: number;
}

interface ApplicationData {
  id: number;
  application_reference: string;
  first_name: string;
  last_name: string;
  email: string;
  phone: string;
  program_name: string;
  applied_courses_list?: string[];
  selected_courses?: any[];
  award_level?: string;
  delivery_mode: string;
  study_schedule?: string;
  status: string;
  rejection_reason?: string | null;
  dossier_notes?: string | null;
  admission_notes?: string | null;
  submitted_at?: string;
  documents?: DocumentItem[];
  student_profile?: {
    id: number;
    student_number: string;
    institutional_email?: string;
    personal_email?: string;
    cohort?: string;
    matriculation_date?: string;
    created_at?: string;
    admission_notified?: boolean;
    admission_notified_at?: string | null;
  };
  admission_letter?: {
    paragraphs: string[];
    registrarSignatory: string;
    directorSignatory: string;
    downloadFormat: string;
    templateFileName?: string | null;
    downloadUrl: string;
    pdfDownloadUrl: string;
  } | null;
  finance_record?: {
    id: number;
    invoice_number?: string;
    total_amount: number | string;
    amount_paid: number | string;
    status: string;
    currency?: string;
    due_date?: string;
  };
}

const props = defineProps<{
  reference?: string;
  identifier?: string;
  error?: string | null;
  application?: ApplicationData | null;
  searched?: boolean;
  guidanceHeader?: string | null;
  flash?: {
    success?: string | null;
    error?: string | null;
    reupload_success?: string | null;
  };
}>();

const page = usePage();
const siteContact = computed(() => (page.props as any).siteContact || {});
const showDemoSamples = computed(() => Boolean((page.props as any).demoMode));

// Search Form
const trackForm = useForm({
  reference: props.reference || '',
  identifier: props.identifier || '',
});

function trackStatus() {
  trackForm.get('/admissions/status', {
    preserveState: true,
    preserveScroll: true,
  });
}

function fillSample(refCode: string, idVal: string) {
  trackForm.reference = refCode;
  trackForm.identifier = idVal;
  trackStatus();
}

// Re-upload Document Handling
const activeReuploadDocId = ref<number | null>(null);
const replacementFileInput = ref<HTMLInputElement | null>(null);
const reuploadError = ref<string>('');

const reuploadForm = useForm({
  reference: '',
  identifier: '',
  document_id: 0,
  replacement_file: null as File | null,
});

function openReupload(docId: number) {
  activeReuploadDocId.value = docId;
  reuploadError.value = '';
}

function cancelReupload() {
  activeReuploadDocId.value = null;
  reuploadForm.reset();
  reuploadError.value = '';
}

function handleFileSelect(e: Event, docId: number) {
  const target = e.target as HTMLInputElement;
  if (!target.files || target.files.length === 0) return;

  const file = target.files[0];
  if (file.size > 5 * 1024 * 1024) {
    reuploadError.value = 'File size exceeds maximum allowed 5MB limit.';
    return;
  }

  reuploadForm.reference = props.application?.application_reference || trackForm.reference;
  reuploadForm.identifier = props.application?.email || trackForm.identifier;
  reuploadForm.document_id = docId;
  reuploadForm.replacement_file = file;

  reuploadForm.post('/admissions/status/reupload', {
    preserveScroll: true,
    onSuccess: () => {
      activeReuploadDocId.value = null;
      reuploadForm.reset();
    },
    onError: (errors) => {
      reuploadError.value = errors.replacement_file || errors.document_id || 'Failed to upload replacement document.';
    },
  });
}

// Print Official Admission Letter
function printLetter() {
  window.print();
}

// Compute balances
const balanceDue = computed(() => {
  if (!props.application?.finance_record) return '0.00';
  const total = parseFloat(String(props.application.finance_record.total_amount || 0));
  const paid = parseFloat(String(props.application.finance_record.amount_paid || 0));
  return Math.max(0, total - paid).toFixed(2);
});

function formatDocType(type: string): string {
  switch (type) {
    case 'transcript':
      return 'Academic Transcript / WAEC Certificate';
    case 'national_id':
      return 'National ID / Passport';
    case 'passport_photo':
      return 'Student Portrait Photo';
    default:
      return type.replace(/_/g, ' ').toUpperCase();
  }
}
</script>

<template>
  <PublicLayout active-nav="verify">
    <Head title="Applicant Status & Admission Letter Tracker | SmartEdge Tech Academy" />

    <!-- HERO HEADER -->
    <section class="tracker-hero no-print">
      <div class="container tracker-hero-container">
        <div class="tracker-hero-copy">
          <div class="hero-badge">
            <Icon name="clipboard" size="14" />
            <span>Academic Registry &middot; Admissions Clearance &amp; Matriculation</span>
          </div>
          <h1 class="hero-title">
            Applicant Status &amp; Admission Letter Tracker
          </h1>
          <p class="hero-desc">
            Check real-time committee review, download your official institutional admission letter, review tuition bursary schedules, and resolve document clearance requests in Paynesville, Liberia.
          </p>
        </div>

        <div class="tracker-stats-box">
          <div class="stat-row">
            <Icon name="clock" size="16" class="text-gold" />
            <div>
              <strong>48-Hour SLA Guarantee</strong>
              <small>Admissions committee target review turnaround</small>
            </div>
          </div>
          <div class="stat-row">
            <Icon name="award" size="16" class="text-emerald" />
            <div>
              <strong>Instant Conferred Standing</strong>
              <small>Official Student ID &amp; printable Letter conferred upon clearance</small>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- MAIN TRACKER SECTION -->
    <section class="section tracker-main-section">
      <div class="container tracker-container">
        <!-- Status Search Box -->
        <div class="tracker-search-card no-print">
          <div class="search-card-header">
            <div class="search-header-icon">
              <Icon name="search" size="20" />
            </div>
            <div>
              <h3>Look Up Your Application Dossier</h3>
              <p>Enter the unique application reference code (received via SMS &amp; email upon submission) and your registered email address or phone.</p>
            </div>
          </div>

          <form class="status-search-form" @submit.prevent="trackStatus">
            <div class="form-group">
              <label for="ref-input">Application Reference</label>
              <div class="input-with-icon">
                <Icon name="file-text" size="16" class="field-icon" />
                <input
                  id="ref-input"
                  v-model="trackForm.reference"
                  placeholder="e.g. SEA-2026-79ADF1"
                  required
                  class="input-field"
                  style="text-transform: uppercase;"
                />
              </div>
            </div>

            <div class="form-group">
              <label for="id-input">Registered Email or Phone</label>
              <div class="input-with-icon">
                <Icon name="mail" size="16" class="field-icon" />
                <input
                  id="id-input"
                  v-model="trackForm.identifier"
                  placeholder="e.g. applicant@email.com or +231..."
                  required
                  class="input-field"
                />
              </div>
            </div>

            <button type="submit" class="btn-track-submit" :disabled="trackForm.processing">
              <Icon name="search" size="16" />
              <span>{{ trackForm.processing ? 'Verifying...' : 'Track Application' }}</span>
            </button>
          </form>

          <!-- Quick Demo Buttons (Hidden automatically in production) -->
          <div v-if="showDemoSamples" class="demo-samples-row">
            <span class="sample-label">
              <Icon name="zap" size="13" class="text-gold" />
              Try Test Samples:
            </span>
            <button
              type="button"
              class="sample-pill"
              @click="fillSample('SEA-2026-79ADF1', 'massa.tarnue.1793890777@test.smartedge.edu')"
            >
              Approved Student (SEA-2026-79ADF1)
            </button>
            <button
              type="button"
              class="sample-pill"
              @click="fillSample('SEA-2026-79ABEC', 'marie.kamara@example.com')"
            >
              Pending Review (SEA-2026-79ABEC)
            </button>
          </div>
        </div>

        <FlashAlert :flash="props.flash" class="no-print" />

        <div v-if="props.flash?.reupload_success" class="notice-banner success no-print">
          <Icon name="check-circle" size="18" />
          <span>{{ props.flash.reupload_success }}</span>
        </div>

        <!-- Search Error Notice -->
        <div v-if="props.error" class="notice-banner error no-print">
          <Icon name="alert-triangle" size="20" />
          <div>
            <strong>Dossier Not Found</strong>
            <p>{{ props.error }}</p>
          </div>
        </div>

        <!-- APPLICATION RESULT CARD -->
        <div v-if="props.application" class="application-dossier-card">
          <!-- Dossier Top Bar -->
          <div class="dossier-top-bar no-print">
            <div class="applicant-meta-block">
              <div class="dossier-tag">
                <Icon name="file-text" size="13" />
                <span>Reference: {{ props.application.application_reference }}</span>
              </div>
              <h2 class="applicant-name">
                {{ props.application.first_name }} {{ props.application.last_name }}
              </h2>
              <div class="applicant-course-sub">
                <strong>{{ props.application.program_name }}</strong> &middot;
                <span>{{ props.application.study_schedule || 'Day Intensive' }} Track</span> &middot;
                <span>{{ props.application.delivery_mode || 'In-person' }} Lab</span>
              </div>
            </div>

            <div class="status-badge-wrap">
              <div
                v-if="props.application.status === 'approved'"
                class="state-pill approved"
              >
                <Icon name="check-circle" size="16" />
                <span>Officially Admitted</span>
              </div>
              <div
                v-else-if="props.application.status === 'waitlisted'"
                class="state-pill waitlisted"
              >
                <Icon name="clock" size="16" />
                <span>Priority Waitlist (Intake at Capacity)</span>
              </div>
              <div
                v-else-if="props.application.status === 'denied'"
                class="state-pill denied"
              >
                <Icon name="x-circle" size="16" />
                <span>Application Not Selected</span>
              </div>
              <div
                v-else
                class="state-pill pending"
              >
                <Icon name="clock" size="16" />
                <span>Under Committee Review</span>
              </div>
            </div>
          </div>

          <!-- 3-STAGE CLEARANCE STEPPER -->
          <div class="stepper-visual-strip no-print">
            <!-- Stage 1 -->
            <div class="step-card done">
              <div class="step-icon-wrap">
                <Icon name="check" size="16" />
              </div>
              <div class="step-text">
                <span class="step-kicker">Stage 1</span>
                <strong>Dossier Received</strong>
                <small>{{ props.application.submitted_at ? new Date(props.application.submitted_at).toLocaleDateString() : 'Received' }}</small>
              </div>
            </div>

            <!-- Stage 2 -->
            <div :class="['step-card', props.application.status !== 'new' ? 'done' : 'active']">
              <div class="step-icon-wrap">
                <Icon :name="props.application.status !== 'new' ? 'check' : 'clock'" size="16" />
              </div>
              <div class="step-text">
                <span class="step-kicker">Stage 2</span>
                <strong>Academic Vetting</strong>
                <small>{{ props.application.status !== 'new' ? 'Prerequisites Vetted' : 'Under 48h SLA Review' }}</small>
              </div>
            </div>

            <!-- Stage 3 -->
            <div :class="['step-card', props.application.status === 'approved' ? 'done' : (props.application.status === 'denied' ? 'denied' : 'pending')]">
              <div class="step-icon-wrap">
                <Icon :name="props.application.status === 'approved' ? 'award' : (props.application.status === 'denied' ? 'x' : 'clock')" size="16" />
              </div>
              <div class="step-text">
                <span class="step-kicker">Stage 3</span>
                <strong>Final Clearance</strong>
                <small>{{ props.application.status === 'approved' ? 'Matriculation Conferred' : (props.application.status === 'denied' ? 'Decision Finalized' : 'Awaiting Final Seat') }}</small>
              </div>
            </div>
          </div>

          <!-- ============================================== -->
          <!-- OFFICIAL ADMISSION OFFER & PRINTABLE LETTER -->
          <!-- ============================================== -->
          <div
            v-if="props.application.status === 'approved' && props.application.student_profile"
            class="admission-offer-suite"
          >
            <!-- Email Notification Confirmation Strip -->
            <div
              v-if="props.application.student_profile.admission_notified"
              class="no-print"
              style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; background:#ecfdf5; border:1px solid #6ee7b7; border-radius:12px; padding:0.85rem 1.15rem; margin-bottom:1.1rem;"
            >
              <div style="display:flex; align-items:center; gap:0.6rem; color:#065f46; font-size:0.88rem;">
                <Icon name="check-circle" size="18" style="color:#059669; flex-shrink:0;" />
                <span>
                  <strong>Admission Notification Sent via Email</strong>
                  <span v-if="props.application.student_profile.admission_notified_at"> ({{ props.application.student_profile.admission_notified_at }})</span>
                  &mdash; Your official Admission Letter &amp; Index Number are unlocked below for download.
                </span>
              </div>
              <a
                v-if="props.application.admission_letter?.downloadUrl"
                :href="props.application.admission_letter.downloadUrl"
                style="display:inline-flex; align-items:center; gap:6px; background:#059669; color:#ffffff; text-decoration:none; font-weight:750; font-size:0.82rem; padding:0.5rem 0.95rem; border-radius:8px;"
              >
                <Icon name="download" size="14" />
                <span>Download Official Letter ({{ props.application.admission_letter.downloadFormat.toUpperCase() }})</span>
              </a>
            </div>

            <div
              v-else
              class="no-print"
              style="background:#fffbeb; border:1px solid #fcd34d; border-radius:12px; padding:1rem 1.25rem; margin-bottom:1.1rem; color:#92400e; font-size:0.88rem;"
            >
              <strong>Admission Approved &mdash; Dispatching Official Notification Email:</strong>
              Your downloadable Admission Letter will unlock on this portal automatically once your official admission email notification completes.
            </div>

            <!-- Printable Letter Container -->
            <div v-if="props.application.student_profile.admission_notified" id="print-admission-letter" class="admission-letter-card">
              <div class="letter-gold-rim" />

              <div class="letter-header">
                <div class="letter-brand">
                  <div class="brand-frame">
                    <img src="/assets/images/smartedge-logo.png" alt="SmartEdge Logo" class="letter-logo">
                  </div>
                  <div class="brand-headings">
                    <h3>SmartEdge Tech Academy</h3>
                    <p>Office of Academic Admissions &amp; Student Registration</p>
                    <small>Paynesville Commercial Center &middot; Montserrado County &middot; Republic of Liberia</small>
                  </div>
                </div>

                <div class="official-seal-badge">
                  <Icon name="award" size="24" class="seal-icon" />
                  <span>OFFICIAL ADMISSION</span>
                </div>
              </div>

              <div class="letter-body">
                <div class="letter-meta-grid">
                  <div>
                    <span class="meta-label">Date Conferred:</span>
                    <strong>{{ props.application.student_profile.matriculation_date || new Date().toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }) }}</strong>
                  </div>
                  <div>
                    <span class="meta-label">Student Index Number:</span>
                    <strong class="font-mono text-blue">{{ props.application.student_profile.student_number }}</strong>
                  </div>
                  <div v-if="props.application.student_profile.institutional_email">
                    <span class="meta-label">Official Student Email:</span>
                    <strong class="font-mono text-blue" style="word-break:break-all;">{{ props.application.student_profile.institutional_email }}</strong>
                  </div>
                  <div>
                    <span class="meta-label">Enrolled Academic Program:</span>
                    <strong>{{ props.application.program_name }}</strong>
                  </div>
                  <div>
                    <span class="meta-label">Cohort Standing:</span>
                    <strong>{{ props.application.student_profile.cohort || '2026 Academic Cohort' }}</strong>
                  </div>
                </div>

                <div class="letter-divider" />

                <div v-if="props.application.admission_letter?.paragraphs?.length" class="letter-prose">
                  <p
                    v-for="(para, pIdx) in props.application.admission_letter.paragraphs"
                    :key="pIdx"
                    :class="{ salutation: pIdx === 0 && para.toLowerCase().startsWith('dear ') }"
                  >
                    {{ para }}
                  </p>
                </div>
                <div v-else class="letter-prose">
                  <p class="salutation">
                    Dear <strong>{{ props.application.first_name }} {{ props.application.last_name }}</strong>,
                  </p>
                  <p>
                    On behalf of the Academic Admissions Committee and Faculty of SmartEdge Tech Academy, it is with great pleasure that we officially extend this <strong>Formal Offer of Admission</strong> to you for the upcoming <strong>{{ props.application.program_name }}</strong> practical training cohort.
                  </p>
                  <p>
                    Your official Student Index Number is <strong class="font-mono text-navy">{{ props.application.student_profile.student_number }}</strong>. Please preserve this admission letter and utilize your index number for institutional tuition clearances, library access, and portal authentication.
                  </p>
                </div>

                <div class="letter-signature-row">
                  <div class="signature-block">
                    <div class="signature-line" />
                    <strong>{{ props.application.admission_letter?.registrarSignatory || 'Office of the Registrar' }}</strong>
                    <small>SmartEdge Tech Academy &middot; Liberia</small>
                  </div>

                  <div class="signature-block">
                    <div class="signature-line" />
                    <strong>{{ props.application.admission_letter?.directorSignatory || 'Academic Director & Dean' }}</strong>
                    <small>Division of Technical Training</small>
                  </div>
                </div>
              </div>

              <!-- Action Buttons (Hidden when printed) -->
              <div class="letter-actions-bar no-print" style="flex-wrap:wrap;">
                <a
                  v-if="props.application.admission_letter?.downloadUrl"
                  :href="props.application.admission_letter.downloadUrl"
                  class="btn-print"
                  style="text-decoration:none;"
                >
                  <Icon name="download" size="16" />
                  <span>
                    Download Official Admission Letter ({{ props.application.admission_letter.downloadFormat.toUpperCase() }})
                  </span>
                </a>
                <a
                  v-if="props.application.admission_letter?.downloadFormat === 'docx' && props.application.admission_letter?.pdfDownloadUrl"
                  :href="props.application.admission_letter.pdfDownloadUrl"
                  class="btn-portal"
                  style="text-decoration:none; background:#0f172a;"
                >
                  <Icon name="file-text" size="16" />
                  <span>Also Download as PDF</span>
                </a>
                <button type="button" class="btn-portal" style="background:#334155; border:none; cursor:pointer;" @click="printLetter">
                  <Icon name="printer" size="16" />
                  <span>Print Letter</span>
                </button>
                <Link :href="`/login?portal=student&index=${encodeURIComponent(props.application.student_profile.student_number)}`" class="btn-portal">
                  <Icon name="lock" size="16" />
                  <span>Sign In with Index Number</span>
                </Link>
              </div>
            </div>

            <!-- Tuition & Bursary Clearance Breakdown -->
            <div v-if="props.application.finance_record" class="bursary-ledger-card no-print">
              <div class="ledger-header">
                <div>
                  <span class="bursary-kicker">Tuition &amp; Bursary Clearance</span>
                  <h4>Student Financial Ledger &middot; {{ props.application.finance_record.invoice_number || 'INV-2026' }}</h4>
                </div>
                <div class="balance-tag">
                  <small>Balance Due:</small>
                  <strong>${{ balanceDue }} USD</strong>
                </div>
              </div>

              <div class="ledger-metrics-grid">
                <div class="l-metric">
                  <small>Total Tuition Fee</small>
                  <strong>${{ parseFloat(String(props.application.finance_record.total_amount || 0)).toFixed(2) }} USD</strong>
                </div>
                <div class="l-metric">
                  <small>Amount Paid to Date</small>
                  <strong class="text-emerald">${{ parseFloat(String(props.application.finance_record.amount_paid || 0)).toFixed(2) }} USD</strong>
                </div>
                <div class="l-metric">
                  <small>Bursary Due Date</small>
                  <strong>{{ props.application.finance_record.due_date ? new Date(props.application.finance_record.due_date).toLocaleDateString() : 'Before Cohort Start' }}</strong>
                </div>
              </div>

              <div class="payment-channels-note">
                <strong>Approved Institutional Payment Channels:</strong>
                <p>
                  Tuition can be deposited at the Paynesville Campus Cashier Office or via Mobile Money (Orange Money / Lonestar MTN MoMo) with your student reference <code>{{ props.application.application_reference }}</code>.
                </p>
              </div>
            </div>
          </div>

          <!-- ============================================== -->
          <!-- UNDER COMMITTEE REVIEW VIEW -->
          <!-- ============================================== -->
          <div
            v-else-if="props.application.status !== 'approved' && props.application.status !== 'denied' && props.application.status !== 'waitlisted'"
            class="under-review-card no-print"
          >
            <div class="review-status-header">
              <div class="review-icon-wrap">
                <Icon name="clock" size="24" />
              </div>
              <div>
                <h3>Your Dossier is Actively in Committee Review</h3>
                <p>Our admissions committee evaluates each application against physical workstation seating capacity and technical prerequisites under our strict 48-Hour SLA.</p>
              </div>
            </div>

            <div class="review-highlights-grid">
              <div class="r-highlight">
                <Icon name="check" size="16" class="text-emerald" />
                <span>Application Reference registered: <strong>{{ props.application.application_reference }}</strong></span>
              </div>
              <div class="r-highlight">
                <Icon name="check" size="16" class="text-emerald" />
                <span>Selected Track{{ props.application.applied_courses_list && props.application.applied_courses_list.length > 1 ? 's' : '' }}: <strong>{{ props.application.applied_courses_list && props.application.applied_courses_list.length > 1 ? props.application.applied_courses_list.join(' · ') : props.application.program_name }}</strong></span>
              </div>
              <div class="r-highlight">
                <Icon name="check" size="16" class="text-emerald" />
                <span>Automated SMS updates enabled on <strong>{{ props.application.phone }}</strong></span>
              </div>
            </div>
          </div>

          <!-- ============================================== -->
          <!-- DENIAL / GUIDANCE VIEW -->
          <!-- ============================================== -->
          <div
            v-else-if="props.application.status === 'denied'"
            class="denial-guidance-card no-print"
          >
            <div class="denial-header">
              <Icon name="alert-triangle" size="26" class="denial-icon" />
              <div>
                <h3>Admissions Decision &amp; Guidance</h3>
                <p>We appreciate your interest in SmartEdge Tech Academy. Due to physical lab workstation limits or prerequisite standards, your application was not selected for this cohort intake.</p>
              </div>
            </div>

            <div v-if="props.application.rejection_reason" class="committee-reason-box">
              <small>Official Committee Reason:</small>
              <strong>{{ props.application.rejection_reason }}</strong>
            </div>

            <div v-if="props.application.dossier_notes" class="dossier-notes-box">
              <small>Admissions Officer Notes:</small>
              <p>{{ props.application.dossier_notes }}</p>
            </div>

            <div class="denial-actions">
              <Link href="/contact" class="btn-denial-action">
                <Icon name="mail" size="15" />
                <span>Contact Academic Advising</span>
              </Link>
              <Link href="/apply" class="btn-denial-action primary">
                <Icon name="arrow-right" size="15" />
                <span>Apply for Upcoming Cohort</span>
              </Link>
            </div>
          </div>

          <!-- ============================================== -->
          <!-- PRIORITY WAITLIST GUIDANCE VIEW -->
          <!-- ============================================== -->
          <div
            v-else-if="props.application.status === 'waitlisted'"
            class="waitlist-dossier-card no-print"
          >
            <div class="waitlist-dossier-header">
              <div class="waitlist-badge-icon">
                <Icon name="clock" size="26" />
              </div>
              <div>
                <h3>Priority Waitlist Standing &middot; Seat Allocation Active</h3>
                <p>
                  Your admissions dossier for <strong>{{ props.application.program_name }}</strong> has been verified and registered. The current technical laboratory intake has reached 100% capacity.
                </p>
              </div>
            </div>

            <div class="waitlist-dossier-body">
              <div class="waitlist-policy-box">
                <h4>What happens next with your application?</h4>
                <ul>
                  <li><strong>Dossier Secured:</strong> All uploaded WAEC/transcripts and identification have been saved. You do not need to reapply.</li>
                  <li><strong>Priority Seat Queue:</strong> When the Admissions Committee expands workstation quotas or an enrolled student defers, waitlisted dossiers are immediately prioritized.</li>
                  <li><strong>Rollover Guarantee:</strong> If seats do not clear in the immediate term, your admission automatically rolls over to the following scheduled cohort.</li>
                </ul>
              </div>

              <div class="waitlist-support-strip">
                <div>
                  <span class="support-label">Admissions Committee Inquiries:</span>
                  <strong>admissions@smartedgetech-academy.net</strong>
                </div>
                <div>
                  <span class="support-label">Direct Registrar Hotline:</span>
                  <strong>+231 77 000 0000</strong>
                </div>
              </div>
            </div>
          </div>

          <!-- ============================================== -->
          <!-- SUPPORTING DOCUMENTS & RE-UPLOAD SECTION -->
          <!-- ============================================== -->
          <div
            v-if="props.application.documents && props.application.documents.length > 0"
            class="documents-review-section no-print"
          >
            <div class="docs-section-header">
              <div>
                <h4>Supporting Credentials &amp; Identity Documents</h4>
                <p>Review the vetting status of each uploaded file. If a file was marked unreadable or rejected, submit a replacement directly below.</p>
              </div>
            </div>

            <div class="documents-list">
              <div
                v-for="doc in props.application.documents"
                :key="doc.id"
                class="document-item-row"
                :class="{ 'rejected-border': doc.status === 'rejected' }"
              >
                <div class="doc-icon-col">
                  <Icon name="file-text" size="20" class="text-blue" />
                </div>

                <div class="doc-info-col">
                  <div class="doc-type-title">
                    <strong>{{ formatDocType(doc.document_type) }}</strong>
                    <span :class="['doc-status-badge', doc.status]">
                      {{ doc.status.toUpperCase() }}
                    </span>
                  </div>
                  <span class="doc-filename">{{ doc.original_name }}</span>

                  <div v-if="doc.rejection_reason" class="doc-rejection-warning">
                    <Icon name="alert-triangle" size="14" />
                    <span><strong>Committee Feedback:</strong> {{ doc.rejection_reason }}</span>
                  </div>

                  <!-- In-Place Re-Upload Form -->
                  <div v-if="activeReuploadDocId === doc.id" class="reupload-box">
                    <p class="reupload-prompt">
                      Select a clear, legible replacement file (PDF, PNG, JPG, or WEBP up to 5MB):
                    </p>
                    <div class="reupload-input-row">
                      <input
                        type="file"
                        accept=".pdf,.png,.jpg,.jpeg,.webp"
                        class="reupload-file-input"
                        @change="(e) => handleFileSelect(e, doc.id)"
                      />
                      <button
                        type="button"
                        class="btn-cancel-reupload"
                        @click="cancelReupload"
                      >
                        Cancel
                      </button>
                    </div>
                    <span v-if="reuploadError" class="reupload-err-msg">
                      {{ reuploadError }}
                    </span>
                  </div>
                </div>

                <div v-if="doc.status === 'rejected' && activeReuploadDocId !== doc.id" class="doc-action-col">
                  <button
                    type="button"
                    class="btn-reupload-trigger"
                    @click="openReupload(doc.id)"
                  >
                    <Icon name="upload" size="14" />
                    <span>Upload Replacement</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- ============================================== -->
        <!-- EMPTY STATE / INFORMATIONAL GUIDE -->
        <!-- ============================================== -->
        <div v-else-if="!props.error" class="tracker-info-guide no-print">
          <div class="guide-header text-center">
            <span class="eyebrow light-eyebrow">
              <Icon name="check-circle" size="14" />
              Admissions Protocol
            </span>
            <h2>How Admissions Clearance Works at SmartEdge</h2>
            <p>Every submitted application moves through three transparent checkpoints to ensure physical laboratory capacity and student readiness.</p>
          </div>

          <div class="protocol-grid">
            <div class="protocol-card">
              <div class="p-num">1</div>
              <h4>Dossier Indexing &amp; SMS Dispatch</h4>
              <p>Within minutes of submitting your application, your unique reference is logged in the registrar system and an automated SMS confirmation is dispatched to your Liberian mobile number.</p>
            </div>

            <div class="protocol-card">
              <div class="p-num">2</div>
              <h4>Academic Board Evaluation</h4>
              <p>Under our strict 48-Hour SLA, faculty mentors verify your WAEC transcript, evaluate prerequisite competencies, and allocate reserved workstation seats (capped at 25 per track).</p>
            </div>

            <div class="protocol-card">
              <div class="p-num">3</div>
              <h4>Admission Letter &amp; Student ID</h4>
              <p>Once approved, your official letter of admission with matriculation number is generated here. You can download your letter as a PDF and access the student portal immediately.</p>
            </div>
          </div>

          <div class="faq-strip">
            <div class="faq-item">
              <Icon name="info" size="18" class="text-blue" />
              <div>
                <strong>Can't locate your Application Reference?</strong>
                <p>Check the confirmation SMS sent to your phone or the confirmation email from <code>admissions@smartedgetech-academy.net</code>. You can also reach out directly to Admissions Advising.</p>
              </div>
            </div>
            <div class="faq-item">
              <Icon name="map-pin" size="18" class="text-gold" />
              <div>
                <strong>Need In-Person Assistance in Paynesville?</strong>
                <p>Visit our admissions desk Monday through Friday (8:00 AM – 5:00 PM) at the Paynesville Main Campus, Montserrado County, Liberia.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </PublicLayout>
</template>

<style scoped>
/* HERO SECTION */
.tracker-hero {
  background: linear-gradient(135deg, #061c39 0%, #0d284f 60%, #153765 100%);
  color: #ffffff;
  padding: 3.5rem 1.5rem 2.5rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  position: relative;
  overflow: hidden;
}

.tracker-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  background: radial-gradient(circle at 85% 20%, rgba(242, 145, 43, 0.15), transparent 45%),
              radial-gradient(circle at 15% 80%, rgba(13, 95, 188, 0.25), transparent 50%);
  pointer-events: none;
}

.tracker-hero-container {
  max-width: 1200px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 2.5rem;
  position: relative;
  z-index: 2;
  flex-wrap: wrap;
}

.tracker-hero-copy {
  max-width: 680px;
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(242, 145, 43, 0.15);
  border: 1px solid rgba(242, 145, 43, 0.35);
  color: #fed7aa;
  font-size: 0.8rem;
  font-weight: 750;
  letter-spacing: 0.04em;
  padding: 0.35rem 0.85rem;
  border-radius: 999px;
  margin-bottom: 1rem;
}

.hero-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: clamp(2rem, 4.5vw, 2.75rem);
  font-weight: 850;
  line-height: 1.15;
  letter-spacing: -0.03em;
  margin: 0 0 0.85rem;
  color: #ffffff;
}

.hero-desc {
  font-size: 1rem;
  line-height: 1.65;
  color: #d1e2f3;
  margin: 0;
}

.tracker-stats-box {
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.14);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border-radius: 18px;
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  min-width: 300px;
}

.stat-row {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
}

.stat-row strong {
  display: block;
  font-size: 0.92rem;
  color: #ffffff;
}

.stat-row small {
  font-size: 0.78rem;
  color: #9cb6d3;
}

/* MAIN LAYOUT */
.tracker-main-section {
  background: #f8fafc;
  padding: 3rem 1.5rem 5rem;
}

.tracker-container {
  max-width: 960px;
  margin: 0 auto;
}

/* SEARCH CARD */
.tracker-search-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 22px;
  padding: 2rem 2.25rem;
  box-shadow: 0 10px 30px rgba(6, 28, 57, 0.06);
  margin-bottom: 2rem;
}

.search-card-header {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.search-header-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: #eaf3fe;
  color: #0d5fbc;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.search-card-header h3 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.25rem;
  font-weight: 800;
  color: #061c39;
  margin: 0 0 0.25rem;
}

.search-card-header p {
  font-size: 0.88rem;
  color: #64748b;
  margin: 0;
  line-height: 1.5;
}

.status-search-form {
  display: grid;
  grid-template-columns: 1.2fr 1.2fr auto;
  gap: 1rem;
  align-items: flex-end;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.form-group label {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.82rem;
  font-weight: 750;
  color: #1e293b;
}

.input-with-icon {
  position: relative;
  display: flex;
  align-items: center;
}

.field-icon {
  position: absolute;
  left: 0.85rem;
  color: #94a3b8;
  pointer-events: none;
}

.input-field {
  width: 100%;
  padding: 0.72rem 0.95rem 0.72rem 2.4rem;
  border: 1.5px solid #cbd5e1;
  border-radius: 12px;
  font-family: inherit;
  font-size: 0.9rem;
  color: #0f172a;
  background: #ffffff;
  outline: none;
  transition: all 0.2s ease;
}

.input-field:focus {
  border-color: #f2912b;
  box-shadow: 0 0 0 3px rgba(242, 145, 43, 0.15);
}

.btn-track-submit {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  height: 45px;
  padding: 0 1.5rem;
  border-radius: 12px;
  background: linear-gradient(135deg, #f2912b 0%, #ea580c 100%);
  color: #ffffff;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.92rem;
  font-weight: 800;
  border: none;
  cursor: pointer;
  box-shadow: 0 4px 14px rgba(242, 145, 43, 0.35);
  transition: all 0.2s ease;
  white-space: nowrap;
}

.btn-track-submit:hover:not(:disabled) {
  background: linear-gradient(135deg, #fb923c 0%, #f97316 100%);
  transform: translateY(-1px);
}

.btn-track-submit:disabled {
  opacity: 0.75;
  cursor: not-allowed;
}

/* Demo samples row */
.demo-samples-row {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  margin-top: 1.25rem;
  padding-top: 1rem;
  border-top: 1px dashed #e2e8f0;
  font-size: 0.78rem;
  color: #64748b;
  flex-wrap: wrap;
}

.sample-label {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-weight: 750;
  color: #475569;
}

.sample-pill {
  padding: 0.35rem 0.65rem;
  border-radius: 999px;
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  color: #0d5fbc;
  font-weight: 700;
  font-size: 0.76rem;
  cursor: pointer;
  transition: all 0.18s;
}

.sample-pill:hover {
  background: #e2e8f0;
  color: #0369a1;
}

/* Notice Banners */
.notice-banner {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 1.15rem 1.35rem;
  border-radius: 16px;
  margin-bottom: 2rem;
  font-size: 0.9rem;
}

.notice-banner.success {
  background: #f0fdf4;
  border: 1px solid #86efac;
  color: #166534;
}

.notice-banner.error {
  background: #fef2f2;
  border: 1px solid #fca5a5;
  color: #991b1b;
}

.notice-banner.error p {
  margin: 0.25rem 0 0;
  font-size: 0.85rem;
}

/* DOSSIER CARD */
.application-dossier-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 24px;
  padding: 2.25rem;
  box-shadow: 0 12px 35px rgba(6, 28, 57, 0.08);
  margin-bottom: 2.5rem;
}

.dossier-top-bar {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1.5rem;
  padding-bottom: 1.75rem;
  border-bottom: 1px solid #f1f5f9;
  flex-wrap: wrap;
}

.dossier-tag {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-family: 'JetBrains Mono', monospace;
  font-size: 0.76rem;
  font-weight: 750;
  color: #0d5fbc;
  background: #eaf3fe;
  padding: 0.25rem 0.65rem;
  border-radius: 6px;
  margin-bottom: 0.5rem;
}

.applicant-name {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.65rem;
  font-weight: 850;
  color: #061c39;
  letter-spacing: -0.025em;
  margin: 0 0 0.35rem;
}

.applicant-course-sub {
  font-size: 0.92rem;
  color: #64748b;
}

.applicant-course-sub strong {
  color: #1e293b;
}

.state-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 0.55rem 1.15rem;
  border-radius: 999px;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.88rem;
  font-weight: 800;
  letter-spacing: 0.02em;
}

.state-pill.approved {
  background: #ecfdf5;
  border: 1.5px solid #10b981;
  color: #059669;
}

.state-pill.denied {
  background: #fef2f2;
  border: 1.5px solid #ef4444;
  color: #dc2626;
}

.state-pill.waitlisted {
  background: #fef3c7;
  border: 1.5px solid #d97706;
  color: #b45309;
}

.waitlist-dossier-card {
  background: #fffbeb;
  border: 1.5px solid #fde68a;
  border-radius: 18px;
  padding: 1.75rem 2rem;
  margin-bottom: 2rem;
}

.waitlist-dossier-header {
  display: flex;
  align-items: flex-start;
  gap: 1.25rem;
  margin-bottom: 1.25rem;
}

.waitlist-badge-icon {
  width: 48px;
  height: 48px;
  border-radius: 14px;
  background: #fef3c7;
  color: #b45309;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border: 1px solid #fcd34d;
}

.waitlist-dossier-header h3 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 850;
  color: #92400e;
}

.waitlist-dossier-header p {
  margin: 0.35rem 0 0;
  color: #78350f;
  font-size: 0.92rem;
  line-height: 1.5;
}

.waitlist-policy-box {
  background: #ffffff;
  border: 1px solid #fde68a;
  border-radius: 12px;
  padding: 1.25rem 1.5rem;
  margin-bottom: 1rem;
}

.waitlist-policy-box h4 {
  margin: 0 0 0.5rem;
  font-size: 0.95rem;
  font-weight: 800;
  color: #92400e;
}

.waitlist-policy-box ul {
  margin: 0;
  padding-left: 1.25rem;
  color: #451a03;
  font-size: 0.88rem;
  line-height: 1.6;
}

.waitlist-support-strip {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  padding-top: 0.5rem;
  font-size: 0.85rem;
  color: #78350f;
  flex-wrap: wrap;
}

.waitlist-support-strip strong {
  color: #92400e;
  display: block;
}

.state-pill.pending {
  background: #fffbeb;
  border: 1.5px solid #f59e0b;
  color: #d97706;
}

/* 3-STAGE CLEARANCE STEPPER */
.stepper-visual-strip {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
  margin: 1.75rem 0 2rem;
}

.step-card {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  padding: 1rem 1.15rem;
  border-radius: 14px;
  border: 1.5px solid #e2e8f0;
  background: #f8fafc;
}

.step-card.done {
  background: #f0fdf4;
  border-color: #86efac;
}

.step-card.active {
  background: #fffbeb;
  border-color: #fde68a;
}

.step-card.denied {
  background: #fef2f2;
  border-color: #fca5a5;
}

.step-icon-wrap {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  background: #e2e8f0;
  color: #64748b;
}

.step-card.done .step-icon-wrap {
  background: #10b981;
  color: #ffffff;
}

.step-card.active .step-icon-wrap {
  background: #f59e0b;
  color: #ffffff;
}

.step-card.denied .step-icon-wrap {
  background: #ef4444;
  color: #ffffff;
}

.step-text {
  display: flex;
  flex-direction: column;
}

.step-kicker {
  font-size: 0.68rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  font-weight: 800;
  color: #64748b;
}

.step-text strong {
  font-size: 0.86rem;
  color: #0f172a;
}

.step-text small {
  font-size: 0.74rem;
  color: #64748b;
}

/* ============================================== */
/* OFFICIAL ADMISSION LETTER STYLES */
/* ============================================== */
.admission-offer-suite {
  display: flex;
  flex-direction: column;
  gap: 1.75rem;
}

.admission-letter-card {
  position: relative;
  background: #ffffff;
  border: 2px solid #cbd5e1;
  border-radius: 20px;
  padding: 2.5rem 2.25rem;
  box-shadow: 0 16px 40px rgba(6, 28, 57, 0.08);
  overflow: hidden;
}

.letter-gold-rim {
  position: absolute;
  inset: 7px;
  border: 2px solid #eab308;
  border-radius: 14px;
  opacity: 0.35;
  pointer-events: none;
}

.letter-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-bottom: 1.5rem;
  border-bottom: 2px solid #061c39;
  gap: 1.5rem;
  flex-wrap: wrap;
}

.letter-brand {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.brand-frame {
  width: 54px;
  height: 54px;
  background: #ffffff;
  border-radius: 12px;
  padding: 4px;
  border: 1.5px solid #cbd5e1;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.letter-logo {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.brand-headings h3 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.25rem;
  font-weight: 850;
  color: #061c39;
  margin: 0;
}

.brand-headings p {
  font-size: 0.85rem;
  font-weight: 750;
  color: #0d5fbc;
  margin: 2px 0 0;
}

.brand-headings small {
  font-size: 0.74rem;
  color: #64748b;
}

.official-seal-badge {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 0.5rem 0.85rem;
  border: 2px solid #10b981;
  border-radius: 12px;
  background: #f0fdf4;
  color: #059669;
}

.official-seal-badge span {
  font-size: 0.68rem;
  font-weight: 900;
  letter-spacing: 0.08em;
  margin-top: 2px;
}

.letter-meta-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
  padding: 1.25rem;
  background: #f8fafc;
  border-radius: 12px;
  margin: 1.5rem 0;
  border: 1px solid #e2e8f0;
}

.meta-label {
  display: block;
  font-size: 0.74rem;
  text-transform: uppercase;
  color: #64748b;
  font-weight: 750;
  letter-spacing: 0.04em;
  margin-bottom: 2px;
}

.letter-meta-grid strong {
  font-size: 0.95rem;
  color: #061c39;
}

.letter-divider {
  height: 1px;
  background: #e2e8f0;
  margin: 1.5rem 0;
}

.letter-prose {
  font-size: 0.95rem;
  line-height: 1.75;
  color: #334155;
}

.letter-prose p {
  margin: 0 0 1rem;
}

.salutation {
  font-size: 1.05rem;
  color: #061c39;
}

.letter-signature-row {
  display: flex;
  justify-content: space-between;
  gap: 2rem;
  margin-top: 2.5rem;
  padding-top: 1.5rem;
  border-top: 1px dashed #cbd5e1;
}

.signature-block {
  display: flex;
  flex-direction: column;
}

.signature-line {
  width: 140px;
  height: 1.5px;
  background: #061c39;
  margin-bottom: 0.4rem;
}

.signature-block strong {
  font-size: 0.88rem;
  color: #061c39;
}

.signature-block small {
  font-size: 0.75rem;
  color: #64748b;
}

.letter-actions-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  margin-top: 2rem;
  padding-top: 1.5rem;
  border-top: 1px solid #e2e8f0;
  flex-wrap: wrap;
}

.btn-print {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 0.75rem 1.35rem;
  background: #061c39;
  color: #ffffff;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.9rem;
  font-weight: 800;
  border-radius: 12px;
  border: none;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-print:hover {
  background: #0d5fbc;
}

.btn-portal {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 0.75rem 1.35rem;
  background: linear-gradient(135deg, #f2912b 0%, #ea580c 100%);
  color: #ffffff;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.9rem;
  font-weight: 800;
  border-radius: 12px;
  text-decoration: none;
  box-shadow: 0 4px 14px rgba(242, 145, 43, 0.35);
  transition: all 0.2s ease;
}

.btn-portal:hover {
  background: linear-gradient(135deg, #fb923c 0%, #f97316 100%);
}

/* BURSARY LEDGER CARD */
.bursary-ledger-card {
  background: #f0fdf4;
  border: 1px solid #86efac;
  border-radius: 18px;
  padding: 1.75rem;
}

.ledger-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.25rem;
  flex-wrap: wrap;
}

.bursary-kicker {
  font-size: 0.72rem;
  text-transform: uppercase;
  font-weight: 800;
  letter-spacing: 0.05em;
  color: #059669;
}

.ledger-header h4 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.15rem;
  font-weight: 800;
  color: #14532d;
  margin: 2px 0 0;
}

.balance-tag {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
}

.balance-tag small {
  font-size: 0.74rem;
  color: #166534;
}

.balance-tag strong {
  font-size: 1.35rem;
  font-weight: 850;
  color: #14532d;
}

.ledger-metrics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 1rem;
  background: rgba(255, 255, 255, 0.8);
  border: 1px solid #bbf7d0;
  border-radius: 14px;
  padding: 1.15rem;
}

.l-metric small {
  display: block;
  font-size: 0.74rem;
  color: #166534;
  margin-bottom: 2px;
}

.l-metric strong {
  font-size: 1.05rem;
  color: #14532d;
}

.payment-channels-note {
  margin-top: 1.25rem;
  font-size: 0.82rem;
  color: #166534;
  line-height: 1.5;
}

.payment-channels-note code {
  background: #dcfce7;
  padding: 2px 6px;
  border-radius: 4px;
  font-weight: 750;
}

/* UNDER REVIEW CARD */
.under-review-card {
  background: #f8fafc;
  border: 1px solid #cbd5e1;
  border-radius: 18px;
  padding: 2rem;
  margin-bottom: 2rem;
}

.review-status-header {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.review-icon-wrap {
  width: 48px;
  height: 48px;
  border-radius: 14px;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  color: #2563eb;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.review-status-header h3 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.25rem;
  font-weight: 800;
  color: #061c39;
  margin: 0 0 0.35rem;
}

.review-status-header p {
  font-size: 0.9rem;
  color: #64748b;
  margin: 0;
  line-height: 1.55;
}

.review-highlights-grid {
  display: grid;
  gap: 0.75rem;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 1.25rem;
}

.r-highlight {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.86rem;
  color: #334155;
}

/* DENIAL GUIDANCE CARD */
.denial-guidance-card {
  background: #fef2f2;
  border: 1px solid #fca5a5;
  border-radius: 18px;
  padding: 2rem;
  margin-bottom: 2rem;
}

.denial-header {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.denial-icon {
  color: #dc2626;
  flex-shrink: 0;
  margin-top: 2px;
}

.denial-header h3 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.25rem;
  font-weight: 800;
  color: #991b1b;
  margin: 0 0 0.35rem;
}

.denial-header p {
  font-size: 0.9rem;
  color: #7f1d1d;
  line-height: 1.6;
  margin: 0;
}

.committee-reason-box,
.dossier-notes-box {
  background: #ffffff;
  border: 1px solid #fecaca;
  border-radius: 12px;
  padding: 1rem 1.25rem;
  margin-bottom: 1rem;
  font-size: 0.88rem;
  color: #991b1b;
}

.committee-reason-box small,
.dossier-notes-box small {
  display: block;
  font-size: 0.74rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  font-weight: 750;
  color: #7f1d1d;
  margin-bottom: 3px;
}

.denial-actions {
  display: flex;
  gap: 0.75rem;
  margin-top: 1.5rem;
  flex-wrap: wrap;
}

.btn-denial-action {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 0.65rem 1.15rem;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid #fca5a5;
  color: #991b1b;
  font-size: 0.86rem;
  font-weight: 750;
  text-decoration: none;
  transition: all 0.18s;
}

.btn-denial-action.primary {
  background: #991b1b;
  color: #ffffff;
  border-color: #991b1b;
}

.btn-denial-action:hover {
  transform: translateY(-1px);
}

/* DOCUMENTS SECTION */
.documents-review-section {
  margin-top: 2.5rem;
  padding-top: 2rem;
  border-top: 1px solid #e2e8f0;
}

.docs-section-header h4 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.15rem;
  font-weight: 800;
  color: #061c39;
  margin: 0 0 0.25rem;
}

.docs-section-header p {
  font-size: 0.86rem;
  color: #64748b;
  margin: 0 0 1.25rem;
}

.documents-list {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.document-item-row {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 1.15rem;
  transition: border-color 0.2s;
}

.document-item-row.rejected-border {
  border-color: #fca5a5;
  background: #fef8f8;
}

.doc-icon-col {
  margin-top: 2px;
}

.doc-info-col {
  flex: 1;
}

.doc-type-title {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
}

.doc-type-title strong {
  font-size: 0.92rem;
  color: #061c39;
}

.doc-status-badge {
  font-size: 0.7rem;
  font-weight: 800;
  letter-spacing: 0.05em;
  padding: 0.18rem 0.55rem;
  border-radius: 999px;
}

.doc-status-badge.verified {
  background: #ecfdf5;
  color: #059669;
}

.doc-status-badge.pending {
  background: #eff6ff;
  color: #2563eb;
}

.doc-status-badge.rejected {
  background: #fef2f2;
  color: #dc2626;
}

.doc-filename {
  display: block;
  font-size: 0.78rem;
  color: #64748b;
  margin-top: 2px;
}

.doc-rejection-warning {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 0.45rem;
  font-size: 0.82rem;
  color: #dc2626;
  background: #fff;
  border: 1px solid #fecaca;
  padding: 0.35rem 0.65rem;
  border-radius: 8px;
}

.reupload-box {
  margin-top: 0.85rem;
  padding: 0.85rem;
  background: #ffffff;
  border: 1.5px dashed #cbd5e1;
  border-radius: 10px;
}

.reupload-prompt {
  font-size: 0.8rem;
  color: #475569;
  margin: 0 0 0.5rem;
}

.reupload-input-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.reupload-file-input {
  font-size: 0.8rem;
}

.btn-cancel-reupload {
  padding: 0.4rem 0.75rem;
  font-size: 0.78rem;
  border-radius: 6px;
  border: 1px solid #cbd5e1;
  background: #f1f5f9;
  cursor: pointer;
}

.reupload-err-msg {
  display: block;
  font-size: 0.76rem;
  color: #dc2626;
  margin-top: 0.35rem;
}

.btn-reupload-trigger {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 0.5rem 0.85rem;
  background: #ffffff;
  border: 1px solid #ef4444;
  color: #dc2626;
  font-size: 0.8rem;
  font-weight: 750;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.18s;
  white-space: nowrap;
}

.btn-reupload-trigger:hover {
  background: #ef4444;
  color: #ffffff;
}

/* ============================================== */
/* PROTOCOL & FAQ GUIDE (EMPTY STATE) */
/* ============================================== */
.tracker-info-guide {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 24px;
  padding: 2.75rem 2rem;
  box-shadow: 0 10px 30px rgba(6, 28, 57, 0.05);
}

.guide-header h2 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: clamp(1.6rem, 3.5vw, 2.15rem);
  color: #061c39;
  margin: 0.5rem 0 0.5rem;
  letter-spacing: -0.025em;
}

.guide-header p {
  color: #64748b;
  font-size: 0.95rem;
  max-width: 680px;
  margin: 0 auto 2.25rem;
}

.protocol-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1.5rem;
  margin-bottom: 2.5rem;
}

.protocol-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 1.5rem 1.25rem;
  position: relative;
}

.p-num {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: #0d5fbc;
  color: #ffffff;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 850;
  font-size: 0.9rem;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1rem;
}

.protocol-card h4 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.05rem;
  font-weight: 800;
  color: #061c39;
  margin: 0 0 0.45rem;
}

.protocol-card p {
  font-size: 0.85rem;
  line-height: 1.55;
  color: #64748b;
  margin: 0;
}

.faq-strip {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.25rem;
  padding-top: 1.75rem;
  border-top: 1px solid #e2e8f0;
}

.faq-item {
  display: flex;
  align-items: flex-start;
  gap: 0.85rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 1.15rem;
}

.faq-item strong {
  display: block;
  font-size: 0.9rem;
  color: #061c39;
  margin-bottom: 0.2rem;
}

.faq-item p {
  font-size: 0.82rem;
  color: #64748b;
  line-height: 1.5;
  margin: 0;
}

/* Utilities */
.text-gold { color: #f59e0b !important; }
.text-emerald { color: #10b981 !important; }
.text-blue { color: #0d5fbc !important; }
.text-navy { color: #061c39 !important; }
.font-mono { font-family: 'JetBrains Mono', monospace; }

/* Responsive */
@media (max-width: 900px) {
  .status-search-form {
    grid-template-columns: 1fr;
  }

  .btn-track-submit {
    width: 100%;
  }

  .stepper-visual-strip,
  .protocol-grid,
  .faq-strip {
    grid-template-columns: 1fr;
    gap: 1rem;
  }

  .tracker-hero-container {
    flex-direction: column;
    align-items: flex-start;
    gap: 1.5rem;
  }

  .tracker-stats-box {
    width: 100%;
    min-width: 0;
  }
}

@media (max-width: 600px) {
  .tracker-search-card,
  .application-dossier-card,
  .admission-letter-card {
    padding: 1.5rem 1.15rem;
  }

  .letter-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .official-seal-badge {
    align-self: flex-start;
  }

  .letter-actions-bar {
    flex-direction: column;
  }

  .letter-actions-bar .btn-print,
  .letter-actions-bar .btn-portal {
    width: 100%;
    justify-content: center;
  }

  .document-item-row {
    flex-direction: column;
  }

  .doc-action-col {
    width: 100%;
  }

  .btn-reupload-trigger {
    width: 100%;
    justify-content: center;
  }
}

/* ============================================== */
/* PRINT STYLING — PRINTS ONLY THE OFFICIAL LETTER */
/* ============================================== */
@media print {
  body * {
    visibility: hidden !important;
  }

  #print-admission-letter,
  #print-admission-letter * {
    visibility: visible !important;
  }

  #print-admission-letter {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    margin: 0;
    padding: 2.5cm 2cm;
    border: none !important;
    box-shadow: none !important;
  }

  .letter-gold-rim {
    display: none !important;
  }

  .no-print {
    display: none !important;
  }
}
</style>
