<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps<{
  contact: {
    name?: string;
    campus?: string;
    address?: string;
    email?: string;
    admissions_email?: string;
    registrar_email?: string;
    finance_email?: string;
    phone?: string;
    phone_secondary?: string;
    hours?: string;
  };
  policies: {
    academicConduct?: string;
    workstationLab?: string;
    tuitionAndRefunds?: string;
    privacyAndData?: string;
    credentialVerification?: string;
    applicantDeclaration?: string;
    passingGrade?: number | string;
    minAttendance?: number | string;
    latePenalty?: string;
    gradingScale?: string;
    refundSummary?: string;
    labRules?: string;
    powerProtocol?: string;
  };
}>();

const activeSection = ref<'academic' | 'lab' | 'finance' | 'privacy' | 'credential' | 'declaration'>('academic');

onMounted(() => {
  const hash = window.location.hash.replace('#', '');
  if (['academic', 'lab', 'finance', 'privacy', 'credential', 'declaration', 'terms'].includes(hash)) {
    activeSection.value = hash === 'terms' ? 'academic' : (hash as any);
  }
});

function printPolicies() {
  window.print();
}

function escapeHtml(text: string): string {
  return text
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

// Simple markdown line formatter
function renderMarkdown(mdText?: string): string {
  if (!mdText) return '';
  return escapeHtml(mdText)
    .replace(/^### (.*$)/gim, '<h4 class="policy-h4">$1</h4>')
    .replace(/^## (.*$)/gim, '<h3 class="policy-h3">$1</h3>')
    .replace(/^# (.*$)/gim, '<h2 class="policy-h2">$1</h2>')
    .replace(/\*\*(.*?)\*\*/gim, '<strong>$1</strong>')
    .replace(/\*(.*?)\*/gim, '<em>$1</em>')
    .replace(/^- (.*$)/gim, '<li class="policy-li">$1</li>')
    .replace(/\n\n/gim, '</p><p class="policy-p">')
    .replace(/\n/gim, '<br>');
}
</script>

<template>
  <PublicLayout active-nav="policies">
    <Head title="Official Policies & Governance | SmartEdge Tech Academy" />

    <!-- Policy Hero Header -->
    <header class="policy-hero">
      <div class="policy-hero-container">
        <div class="policy-hero-content">
          <div class="hero-badge">
            <Icon name="shield" size="14" />
            <span>Institutional Governance &middot; Paynesville Campus</span>
          </div>
          <h1 class="hero-title">
            Official Policies &amp; Academic Standards
          </h1>
          <p class="hero-desc">
            Governance framework, laboratory workstation regulations, academic evaluation rubrics, and data protection guidelines governing all short course cohorts at SmartEdge Tech Academy.
          </p>
        </div>

        <div class="hero-meta-box">
          <div class="meta-row">
            <span class="meta-label">Campus Facility:</span>
            <span class="meta-val">Paynesville Main Campus, Liberia</span>
          </div>
          <div class="meta-row">
            <span class="meta-label">Governance Body:</span>
            <span class="meta-val">Academic &amp; Operational Leadership</span>
          </div>
          <div class="meta-row">
            <span class="meta-label">Published Standing:</span>
            <span class="meta-val text-emerald">Active &amp; Enforced (2026)</span>
          </div>
          <button type="button" class="print-btn" @click="printPolicies">
            <Icon name="printer" size="15" />
            <span>Print / Save PDF Policy Copy</span>
          </button>
        </div>
      </div>
    </header>

    <!-- Key Metrics Highlight Strip -->
    <section class="metrics-strip">
      <div class="metrics-container">
        <div class="metric-card">
          <div class="metric-icon-wrap emerald">
            <Icon name="award" size="20" />
          </div>
          <div>
            <span class="metric-val">{{ props.policies.passingGrade || 70 }}% Pass Mark</span>
            <span class="metric-label">Minimum composite score for certification</span>
          </div>
        </div>

        <div class="metric-card">
          <div class="metric-icon-wrap orange">
            <Icon name="calendar" size="20" />
          </div>
          <div>
            <span class="metric-val">{{ props.policies.minAttendance || 80 }}% Lab Attendance</span>
            <span class="metric-label">Mandatory practical workstation attendance</span>
          </div>
        </div>

        <div class="metric-card">
          <div class="metric-icon-wrap blue">
            <Icon name="clock" size="20" />
          </div>
          <div>
            <span class="metric-val">48-Hour SLA</span>
            <span class="metric-label">Admissions &amp; clearance review target</span>
          </div>
        </div>

        <div class="metric-card">
          <div class="metric-icon-wrap purple">
            <Icon name="shield" size="20" />
          </div>
          <div>
            <span class="metric-val">SHA-256 Verifiable</span>
            <span class="metric-label">Tamper-evident completion certificates</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Main Content Policy Shell -->
    <main class="policy-main">
      <div class="policy-shell">
        <!-- Sidebar Navigation Pills -->
        <nav class="policy-nav" aria-label="Policy Sections">
          <button
            type="button"
            class="p-nav-btn"
            :class="{ active: activeSection === 'academic' }"
            @click="activeSection = 'academic'"
          >
            <Icon name="graduation-cap" size="18" />
            <span>1. Academic Conduct &amp; Grading</span>
          </button>

          <button
            type="button"
            class="p-nav-btn"
            :class="{ active: activeSection === 'lab' }"
            @click="activeSection = 'lab'"
          >
            <Icon name="monitor" size="18" />
            <span>2. Workstation &amp; Lab Policy</span>
          </button>

          <button
            type="button"
            class="p-nav-btn"
            :class="{ active: activeSection === 'finance' }"
            @click="activeSection = 'finance'"
          >
            <Icon name="credit-card" size="18" />
            <span>3. Tuition &amp; Refund Terms</span>
          </button>

          <button
            type="button"
            class="p-nav-btn"
            :class="{ active: activeSection === 'privacy' }"
            @click="activeSection = 'privacy'"
          >
            <Icon name="shield" size="18" />
            <span>4. Privacy &amp; Data Governance</span>
          </button>

          <button
            type="button"
            class="p-nav-btn"
            :class="{ active: activeSection === 'credential' }"
            @click="activeSection = 'credential'"
          >
            <Icon name="check-circle" size="18" />
            <span>5. Credential Verification</span>
          </button>

          <button
            type="button"
            class="p-nav-btn"
            :class="{ active: activeSection === 'declaration' }"
            @click="activeSection = 'declaration'"
          >
            <Icon name="file-text" size="18" />
            <span>6. Applicant Declaration</span>
          </button>
        </nav>

        <!-- Document Viewer Panel -->
        <article class="policy-article">
          <!-- 1. ACADEMIC CONDUCT -->
          <section v-show="activeSection === 'academic'" class="policy-card">
            <div class="article-header">
              <span class="policy-sec-badge">Section 1</span>
              <h2 class="article-title">Academic Conduct &amp; Evaluation Policy</h2>
              <p class="article-sub">Standards governing coursework, lab project submissions, attendance, and graduation qualifications.</p>
            </div>

            <div class="callout-box info">
              <Icon name="info" size="18" />
              <div>
                <strong>Grading Scale:</strong>
                <p>{{ props.policies.gradingScale || 'A (90-100%): Distinction | B (80-89%): Very Good | C (70-79%): Satisfactory Pass | F (<70%): Unsatisfactory' }}</p>
              </div>
            </div>

            <div class="policy-body" v-html="renderMarkdown(props.policies.academicConduct)" />

            <div class="callout-box warning" style="margin-top:1.5rem;">
              <Icon name="alert-triangle" size="18" />
              <div>
                <strong>Late Submission Rule:</strong>
                <p>{{ props.policies.latePenalty || '5% score deduction per 24 hours elapsed past deadline, accepted up to 72 hours maximum.' }}</p>
              </div>
            </div>
          </section>

          <!-- 2. WORKSTATIONS & LABS -->
          <section v-show="activeSection === 'lab'" class="policy-card">
            <div class="article-header">
              <span class="policy-sec-badge">Section 2</span>
              <h2 class="article-title">Physical Computer Lab &amp; Workstation Policy</h2>
              <p class="article-sub">Regulations governing dedicated workstation seats, software licenses, and hardware safety at Paynesville Campus.</p>
            </div>

            <div class="callout-box success">
              <Icon name="zap" size="18" />
              <div>
                <strong>Uninterrupted Solar-Hybrid Power:</strong>
                <p>{{ props.policies.powerProtocol }}</p>
              </div>
            </div>

            <div class="policy-body" v-html="renderMarkdown(props.policies.workstationLab)" />

            <div class="rules-summary-box">
              <h4 class="rules-title">Workstation Rules Placard</h4>
              <p class="rules-text">{{ props.policies.labRules }}</p>
            </div>
          </section>

          <!-- 3. TUITION & REFUND -->
          <section v-show="activeSection === 'finance'" class="policy-card">
            <div class="article-header">
              <span class="policy-sec-badge">Section 3</span>
              <h2 class="article-title">Tuition, Installment &amp; Refund Policy</h2>
              <p class="article-sub">Official billing terms, payment channels (MoMo, Bank Wire, Cashier POS), and refund eligibility schedules.</p>
            </div>

            <div class="callout-box warning">
              <Icon name="credit-card" size="18" />
              <div>
                <strong>Refund Schedule Summary:</strong>
                <p>{{ props.policies.refundSummary }}</p>
              </div>
            </div>

            <div class="policy-body" v-html="renderMarkdown(props.policies.tuitionAndRefunds)" />
          </section>

          <!-- 4. PRIVACY & DATA GOVERNANCE -->
          <section v-show="activeSection === 'privacy'" class="policy-card">
            <div class="article-header">
              <span class="policy-sec-badge">Section 4</span>
              <h2 class="article-title">Privacy &amp; Student Data Governance Policy</h2>
              <p class="article-sub">Information handling, encryption standards, and student record confidentiality protections.</p>
            </div>

            <div class="policy-body" v-html="renderMarkdown(props.policies.privacyAndData)" />
          </section>

          <!-- 5. CREDENTIAL VERIFICATION -->
          <section v-show="activeSection === 'credential'" class="policy-card">
            <div class="article-header">
              <span class="policy-sec-badge">Section 5</span>
              <h2 class="article-title">Tamper-Evident Credential Standards</h2>
              <p class="article-sub">Cryptographic verification standards powering SmartEdge diplomas and certificates.</p>
            </div>

            <div class="policy-body" v-html="renderMarkdown(props.policies.credentialVerification)" />

            <div style="margin-top:1.5rem; text-align:center;">
              <Link href="/verify" class="verify-link-btn">
                <Icon name="search" size="16" />
                <span>Visit Public Credential Verification Portal &rarr;</span>
              </Link>
            </div>
          </section>

          <!-- 6. APPLICANT DECLARATION -->
          <section v-show="activeSection === 'declaration'" class="policy-card">
            <div class="article-header">
              <span class="policy-sec-badge">Section 6</span>
              <h2 class="article-title">Applicant Official Declaration &amp; Honor Code</h2>
              <p class="article-sub">The formal attestation affirmed by every prospective candidate on admissions intake Step 4.</p>
            </div>

            <div class="declaration-preview-card">
              <div class="decl-quote-icon">
                <Icon name="shield" size="24" />
              </div>
              <blockquote class="decl-quote">
                "{{ props.policies.applicantDeclaration }}"
              </blockquote>
              <div class="decl-footer">
                <span>Enforced for all prospective student admissions at SmartEdge Tech Academy.</span>
                <Link href="/apply" class="apply-link">
                  Submit Admissions Application &rarr;
                </Link>
              </div>
            </div>
          </section>
        </article>
      </div>

      <!-- Campus Inquiries Box -->
      <div class="policy-contact-box">
        <div class="p-contact-content">
          <h3 class="p-contact-title">Questions regarding institutional policies or academic regulations?</h3>
          <p class="p-contact-desc">
            Contact Academic Affairs &amp; the Registrar's Office at our Paynesville Campus:
          </p>
          <div class="p-contact-links">
            <span><strong>Email:</strong> {{ props.contact.admissions_email || 'admissions@smartedgetech-academy.net' }}</span>
            <span><strong>Phone:</strong> {{ props.contact.phone || '+231 770 000 300' }}</span>
            <span><strong>Hours:</strong> {{ props.contact.hours || 'Mon – Fri: 8:30 AM – 5:00 PM GMT' }}</span>
          </div>
        </div>
      </div>
    </main>
  </PublicLayout>
</template>

<style scoped>
/* Hero Header */
.policy-hero {
  background: linear-gradient(135deg, #071527 0%, #0d223d 60%, #152d4e 100%);
  color: #ffffff;
  padding: 3.5rem 1.5rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.policy-hero-container {
  max-width: 1200px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 2.5rem;
  flex-wrap: wrap;
}

.policy-hero-content {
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
  font-weight: 700;
  letter-spacing: 0.04em;
  padding: 0.35rem 0.85rem;
  border-radius: 20px;
  margin-bottom: 1rem;
}

.hero-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 2.25rem;
  font-weight: 800;
  line-height: 1.2;
  letter-spacing: -0.03em;
  margin-bottom: 0.75rem;
  color: #ffffff;
}

.hero-desc {
  font-size: 0.98rem;
  line-height: 1.6;
  color: rgba(255, 255, 255, 0.82);
  margin: 0;
}

.hero-meta-box {
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 16px;
  padding: 1.5rem;
  min-width: 290px;
  backdrop-filter: blur(8px);
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.meta-row {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 0.82rem;
}

.meta-label {
  color: rgba(255, 255, 255, 0.6);
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  font-weight: 700;
}

.meta-val {
  font-weight: 700;
  color: #ffffff;
}

.text-emerald {
  color: #34d399;
}

.print-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: #ffffff;
  border: none;
  color: #071527;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.84rem;
  font-weight: 700;
  padding: 0.55rem 1rem;
  border-radius: 8px;
  cursor: pointer;
  margin-top: 0.5rem;
  transition: all 0.2s ease;
}

.print-btn:hover {
  background: #f2912b;
  color: #ffffff;
}

/* Metrics Strip */
.metrics-strip {
  background: #ffffff;
  border-bottom: 1px solid #e2e8f0;
  padding: 1.5rem;
}

.metrics-container {
  max-width: 1200px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1.5rem;
}

.metric-card {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.metric-icon-wrap {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.metric-icon-wrap.emerald {
  background: #ecfdf5;
  color: #10b981;
}

.metric-icon-wrap.orange {
  background: #fff7ed;
  color: #ea580c;
}

.metric-icon-wrap.blue {
  background: #f0f9ff;
  color: #0284c7;
}

.metric-icon-wrap.purple {
  background: #fdf4ff;
  color: #a855f7;
}

.metric-val {
  display: block;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 800;
  font-size: 1.05rem;
  color: #071527;
}

.metric-label {
  font-size: 0.76rem;
  color: #64748b;
  line-height: 1.3;
}

/* Main Content Area */
.policy-main {
  background: #f8fafc;
  padding: 3rem 1.5rem 5rem;
}

.policy-shell {
  max-width: 1200px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 280px 1fr;
  gap: 2rem;
  align-items: start;
}

/* Nav */
.policy-nav {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  box-shadow: 0 4px 16px rgba(10, 25, 47, 0.03);
  position: sticky;
  top: 90px;
}

.p-nav-btn {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0.85rem 1rem;
  border-radius: 10px;
  border: none;
  background: transparent;
  color: #334155;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.88rem;
  font-weight: 700;
  text-align: left;
  cursor: pointer;
  transition: all 0.2s ease;
}

.p-nav-btn:hover {
  background: #f8fafc;
  color: #071527;
}

.p-nav-btn.active {
  background: #071527;
  color: #ffffff;
}

/* Policy Card Article */
.policy-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 20px;
  padding: 2.5rem;
  box-shadow: 0 4px 20px rgba(10, 25, 47, 0.04);
}

.article-header {
  margin-bottom: 2rem;
  padding-bottom: 1.25rem;
  border-bottom: 1px solid #f1f5f9;
}

.policy-sec-badge {
  display: inline-block;
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #d97706;
  background: #fff7ed;
  border: 1px solid #fed7aa;
  padding: 0.2rem 0.6rem;
  border-radius: 10px;
  margin-bottom: 0.5rem;
}

.article-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.65rem;
  font-weight: 800;
  color: #071527;
  letter-spacing: -0.02em;
  margin-bottom: 0.35rem;
}

.article-sub {
  font-size: 0.92rem;
  color: #64748b;
  margin: 0;
  line-height: 1.5;
}

/* Callouts */
.callout-box {
  display: flex;
  gap: 12px;
  align-items: flex-start;
  padding: 1rem 1.25rem;
  border-radius: 12px;
  margin-bottom: 1.5rem;
  font-size: 0.88rem;
  line-height: 1.5;
}

.callout-box.info {
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  color: #0369a1;
}

.callout-box.success {
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  color: #15803d;
}

.callout-box.warning {
  background: #fffbeb;
  border: 1px solid #fde68a;
  color: #b45309;
}

.callout-box p {
  margin: 0.2rem 0 0;
  font-size: 0.84rem;
}

/* Policy Content Formatting */
.policy-body {
  font-size: 0.94rem;
  line-height: 1.7;
  color: #334155;
}

.policy-body :deep(.policy-h4) {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.15rem;
  font-weight: 800;
  color: #071527;
  margin: 1.75rem 0 0.5rem;
}

.policy-body :deep(.policy-p) {
  margin: 0 0 1rem;
}

.policy-body :deep(.policy-li) {
  margin-bottom: 0.4rem;
  list-style-type: disc;
  margin-left: 1.25rem;
}

.rules-summary-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.25rem;
  margin-top: 1.5rem;
}

.rules-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.92rem;
  font-weight: 700;
  color: #071527;
  margin-bottom: 0.35rem;
}

.rules-text {
  font-size: 0.86rem;
  color: #475569;
  line-height: 1.5;
  margin: 0;
}

.declaration-preview-card {
  background: #f8fafc;
  border: 2px dashed #cbd5e1;
  border-radius: 16px;
  padding: 2rem;
  position: relative;
}

.decl-quote-icon {
  color: #f2912b;
  margin-bottom: 0.75rem;
}

.decl-quote {
  font-size: 1.05rem;
  line-height: 1.7;
  font-style: italic;
  color: #071527;
  margin: 0 0 1.5rem;
}

.decl-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
  padding-top: 1rem;
  border-top: 1px solid #e2e8f0;
  font-size: 0.82rem;
  color: #64748b;
}

.apply-link {
  color: #f2912b;
  font-weight: 700;
  text-decoration: none;
}

.apply-link:hover {
  text-decoration: underline;
}

.verify-link-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #071527;
  color: #ffffff;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.9rem;
  font-weight: 700;
  padding: 0.75rem 1.5rem;
  border-radius: 10px;
  text-decoration: none;
  transition: all 0.2s ease;
}

.verify-link-btn:hover {
  background: #f2912b;
}

/* Contact Strip */
.policy-contact-box {
  max-width: 1200px;
  margin: 3rem auto 0;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  padding: 2rem 2.5rem;
  box-shadow: 0 4px 16px rgba(10, 25, 47, 0.03);
}

.p-contact-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.15rem;
  font-weight: 800;
  color: #071527;
  margin-bottom: 0.35rem;
}

.p-contact-desc {
  font-size: 0.88rem;
  color: #64748b;
  margin-bottom: 1rem;
}

.p-contact-links {
  display: flex;
  flex-wrap: wrap;
  gap: 2rem;
  font-size: 0.86rem;
  color: #334155;
}

@media (max-width: 1024px) {
  .policy-shell {
    grid-template-columns: 1fr;
  }

  .policy-nav {
    position: static;
    display: flex;
    flex-direction: row;
    overflow-x: auto;
    white-space: nowrap;
    -webkit-overflow-scrolling: touch;
    padding: 0.5rem;
    gap: 0.5rem;
    width: 100%;
    box-sizing: border-box;
  }

  .p-nav-btn {
    flex-shrink: 0;
    white-space: nowrap;
    padding: 0.6rem 0.95rem;
    font-size: 0.84rem;
  }

  .metrics-container {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .policy-hero-container {
    flex-direction: column;
    align-items: flex-start;
    gap: 1.5rem;
  }

  .hero-meta-box {
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
  }

  .policy-main {
    padding: 1.5rem 0.75rem 3.5rem;
  }

  .policy-card {
    padding: 1.35rem 1rem;
    border-radius: 16px;
  }

  .article-title {
    font-size: 1.35rem;
  }

  .policy-contact-box {
    padding: 1.5rem 1rem;
    margin-top: 2rem;
  }

  .p-contact-links {
    flex-direction: column;
    gap: 0.75rem;
  }
}

@media (max-width: 640px) {
  .hero-title {
    font-size: 1.75rem;
  }

  .metrics-container {
    grid-template-columns: 1fr;
    gap: 0.85rem;
  }

  .decl-footer {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.75rem;
  }

  .decl-footer .btn,
  .verify-link-btn {
    width: 100%;
    justify-content: center;
  }
}
</style>

