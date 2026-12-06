<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import Icon from '@/Components/Icon.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

interface SettingItem {
  id: number;
  key: string;
  group: string;
  label: string;
  value: any;
  raw_value: string;
  type: 'text' | 'textarea' | 'number' | 'boolean' | 'json' | 'markdown';
  description?: string;
  is_public: boolean;
  updated_by?: string;
  updated_at?: string;
}

const props = defineProps<{
  groupedSettings: Record<string, SettingItem[]>;
  letterConfig?: {
    hasUploadedTemplate: boolean;
    uploadedTemplate?: { originalName: string } | null;
    indexFormats?: Array<{ key: string; name: string; formula: string; example: string }>;
  };
  aiConfig?: {
    provider: 'gemini' | string;
    enabled: boolean;
    configured: boolean;
    hasEnvGeminiKey: boolean;
    activeModel: string;
    draftMode: boolean;
    supportedGeminiModels: Array<{ id: string; label: string }>;
  };
  headerTitle?: string;
  headerSubtitle?: string;
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const activeTab = ref<'identity' | 'admissions' | 'academic' | 'finance' | 'lab' | 'policy'>('identity');

// Build reactive form values mapping
const initialValues: Record<string, any> = {};
for (const group in props.groupedSettings) {
  for (const item of props.groupedSettings[group]) {
    initialValues[item.key] = item.value;
  }
}

if (!initialValues.ai_provider) {
  initialValues.ai_provider = props.aiConfig?.provider || 'gemini';
}

const form = useForm({
  settings: { ...initialValues },
});

function submitSettings() {
  form.post('/workspace/settings', {
    preserveScroll: true,
  });
}

function resetForm() {
  form.settings = { ...initialValues };
}

const showAiKey = ref(false);
const testingAi = ref(false);
const aiTestResult = ref<{ ok: boolean; message: string; latency_ms?: number } | null>(null);

async function testAiConnection() {
  testingAi.value = true;
  aiTestResult.value = null;
  try {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const res = await fetch('/workspace/settings/test-ai', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrf,
      },
      body: JSON.stringify({
        api_key: form.settings.gemini_api_key || '',
        model: form.settings.gemini_model || 'gemini-3.5-flash-lite',
      }),
    });
    const data = await res.json();
    aiTestResult.value = {
      ok: Boolean(data.ok),
      message: data.message || (res.ok ? 'AI connection verified.' : 'AI connection failed.'),
      latency_ms: data.latency_ms,
    };
  } catch {
    aiTestResult.value = {
      ok: false,
      message: 'Network error while testing Google Gemini API connection.',
    };
  } finally {
    testingAi.value = false;
  }
}
</script>

<template>
  <PortalLayout
    :page-header-title="props.headerTitle || 'Institutional Settings & Policies'"
    :page-header-subtitle="props.headerSubtitle || 'Dynamic governance over academy parameters, admissions SLAs, grading schemes, and public legal policies'"
    active-sidebar="settings"
  >
    <Head title="Institutional Settings & Policies | SmartEdge Tech Academy" />

    <div class="settings-page">
      <FlashAlert :flash="props.flash" />

      <!-- Banner Header -->
      <div class="settings-hero">
        <div class="hero-left">
          <div class="hero-badge">
            <Icon name="sliders" size="14" />
            <span>Administrative Governance</span>
          </div>
          <h2 class="hero-title">Academy System Configurations &amp; Policies</h2>
          <p class="hero-desc">
            Changes saved here immediately update the academy's live admissions rules, SLA timers, attendance thresholds, tuition policies, and published public documents.
          </p>
        </div>
        <div class="hero-actions">
          <a href="/policies" target="_blank" class="preview-btn">
            <Icon name="eye" size="15" />
            <span>View Public Policies Hub &rarr;</span>
          </a>
        </div>
      </div>

      <!-- Main Settings Shell -->
      <div class="settings-shell">
        <!-- Vertical Tab Navigation -->
        <nav class="settings-tabs">
          <button
            type="button"
            class="tab-btn"
            :class="{ active: activeTab === 'identity' }"
            @click="activeTab = 'identity'"
          >
            <div class="tab-icon">
              <Icon name="home" size="18" />
            </div>
            <div class="tab-meta">
              <span class="tab-label">Campus &amp; Identity</span>
              <span class="tab-sub">Name, location &amp; hotlines</span>
            </div>
          </button>

          <button
            type="button"
            class="tab-btn"
            :class="{ active: activeTab === 'admissions' }"
            @click="activeTab = 'admissions'"
          >
            <div class="tab-icon">
              <Icon name="check-circle" size="18" />
            </div>
            <div class="tab-meta">
              <span class="tab-label">Admissions &amp; Shifts</span>
              <span class="tab-sub">Intake, SLAs &amp; schedules</span>
            </div>
          </button>

          <button
            type="button"
            class="tab-btn"
            :class="{ active: activeTab === 'academic' }"
            @click="activeTab = 'academic'"
          >
            <div class="tab-icon">
              <Icon name="graduation-cap" size="18" />
            </div>
            <div class="tab-meta">
              <span class="tab-label">Academic &amp; Grading</span>
              <span class="tab-sub">Pass mark &amp; attendance %</span>
            </div>
          </button>

          <button
            type="button"
            class="tab-btn"
            :class="{ active: activeTab === 'finance' }"
            @click="activeTab = 'finance'"
          >
            <div class="tab-icon">
              <Icon name="credit-card" size="18" />
            </div>
            <div class="tab-meta">
              <span class="tab-label">Tuition &amp; MoMo</span>
              <span class="tab-sub">Down-payments &amp; refunds</span>
            </div>
          </button>

          <button
            type="button"
            class="tab-btn"
            :class="{ active: activeTab === 'lab' }"
            @click="activeTab = 'lab'"
          >
            <div class="tab-icon">
              <Icon name="monitor" size="18" />
            </div>
            <div class="tab-meta">
              <span class="tab-label">Workstations &amp; Labs</span>
              <span class="tab-sub">Hardware rules &amp; solar power</span>
            </div>
          </button>

          <button
            type="button"
            class="tab-btn"
            :class="{ active: activeTab === 'policy' }"
            @click="activeTab = 'policy'"
          >
            <div class="tab-icon">
              <Icon name="file-text" size="18" />
            </div>
            <div class="tab-meta">
              <span class="tab-label">Policy Documents</span>
              <span class="tab-sub">Privacy, terms &amp; declaration</span>
            </div>
          </button>
        </nav>

        <!-- Form Panels -->
        <form class="settings-form" @submit.prevent="submitSettings">
          <!-- 1. IDENTITY & CONTACT -->
          <div v-show="activeTab === 'identity'" class="tab-content">
            <div class="content-header">
              <h3 class="content-title">Academy Identity, Campus Location &amp; Hotlines</h3>
              <p class="content-sub">These details appear on public website headers, footers, admissions paperwork, and student invoices.</p>
            </div>

            <div class="form-grid two-col">
              <div class="field-item">
                <label class="field-label">Institution Name</label>
                <input v-model="form.settings.institution_name" type="text" class="form-input">
                <span class="field-hint">Official brand name displayed across the system.</span>
              </div>

              <div class="field-item">
                <label class="field-label">Institutional Motto / Tagline</label>
                <input v-model="form.settings.institution_motto" type="text" class="form-input">
                <span class="field-hint">e.g. Code &middot; Innovate &middot; Elevate</span>
              </div>
            </div>

            <div class="form-grid two-col">
              <div class="field-item">
                <label class="field-label">Main Campus Name</label>
                <input v-model="form.settings.campus_name" type="text" class="form-input">
              </div>

              <div class="field-item">
                <label class="field-label">Campus Municipality / City</label>
                <input v-model="form.settings.campus_city" type="text" class="form-input">
              </div>
            </div>

            <div class="field-item">
              <label class="field-label">Physical Street &amp; Community Address</label>
              <input v-model="form.settings.campus_address" type="text" class="form-input">
              <span class="field-hint">Complete street location in Paynesville, Liberia.</span>
            </div>

            <div class="form-grid two-col">
              <div class="field-item">
                <label class="field-label">Primary Admissions Hotline Phone</label>
                <input v-model="form.settings.contact_phone_primary" type="text" class="form-input">
              </div>

              <div class="field-item">
                <label class="field-label">Secondary Campus Phone</label>
                <input v-model="form.settings.contact_phone_secondary" type="text" class="form-input">
              </div>
            </div>

            <div class="form-grid three-col">
              <div class="field-item">
                <label class="field-label">General Info Email</label>
                <input v-model="form.settings.contact_email_primary" type="email" class="form-input">
              </div>

              <div class="field-item">
                <label class="field-label">Admissions Email</label>
                <input v-model="form.settings.contact_email_admissions" type="email" class="form-input">
              </div>

              <div class="field-item">
                <label class="field-label">Registrar Email</label>
                <input v-model="form.settings.contact_email_registrar" type="email" class="form-input">
              </div>
            </div>

            <div class="form-grid two-col">
              <div class="field-item">
                <label class="field-label">Weekday Office &amp; Lab Hours</label>
                <input v-model="form.settings.operating_hours_weekdays" type="text" class="form-input">
              </div>

              <div class="field-item">
                <label class="field-label">Weekend Operating Hours</label>
                <input v-model="form.settings.operating_hours_weekends" type="text" class="form-input">
              </div>
            </div>

            <!-- Automated Institutional Domain Email & Mailbox Provisioning -->
            <div class="shift-schedule-box" style="margin-top: 1.5rem;">
              <h4 class="sub-heading">Automated Domain Email Generation &amp; Mailbox Provisioning</h4>
              <p style="margin: 0 0 1rem; font-size: 0.82rem; color: #64748b;">
                Student emails are strictly generated as <code>&#123;indexnumber&#125;@domain</code> upon admission; staff emails are strictly generated as <code>&#123;firstname&#125;.&#123;lastname&#125;@domain</code> upon onboarding.
              </p>

              <div class="form-grid two-col">
                <div class="field-item">
                  <label class="field-label">Student Email Domain</label>
                  <input v-model="form.settings.institutional_student_email_domain" type="text" class="form-input" placeholder="smartedgetech-academy.net">
                  <span class="field-hint">Preview: <code>sea-26-swe-0096@{{ form.settings.institutional_student_email_domain || 'smartedgetech-academy.net' }}</code></span>
                </div>

                <div class="field-item">
                  <label class="field-label">Staff Email Domain</label>
                  <input v-model="form.settings.institutional_staff_email_domain" type="text" class="form-input" placeholder="smartedgetech-academy.net">
                  <span class="field-hint">Preview: <code>firstname.lastname@{{ form.settings.institutional_staff_email_domain || 'smartedgetech-academy.net' }}</code></span>
                </div>
              </div>

              <div class="field-item" style="margin-top: 0.5rem;">
                <label class="field-label">Automatic Domain Mailbox Host Integration</label>
                <select v-model="form.settings.mailbox_provisioning_driver" class="form-input">
                  <option value="none">Portal Identity Only (Manual / External Mailbox Management)</option>
                  <option value="cpanel">cPanel UAPI — Auto-Create Real Webmail Inbox (Email::add_pop)</option>
                  <option value="cloudflare">Cloudflare Email Routing API — Auto-Forward to Personal Email</option>
                  <option value="webhook">HTTPS Provisioning Webhook (Google Workspace / M365 / Mailcow)</option>
                </select>
              </div>

              <div v-if="form.settings.mailbox_provisioning_driver === 'cpanel'" class="form-grid three-col" style="margin-top: 0.75rem;">
                <div class="field-item">
                  <label class="field-label">cPanel Host</label>
                  <input v-model="form.settings.mailbox_cpanel_host" type="text" class="form-input" placeholder="mail.smartedgetech-academy.net">
                </div>
                <div class="field-item">
                  <label class="field-label">cPanel Username</label>
                  <input v-model="form.settings.mailbox_cpanel_username" type="text" class="form-input" placeholder="smartedge">
                </div>
                <div class="field-item">
                  <label class="field-label">cPanel API Token</label>
                  <input v-model="form.settings.mailbox_cpanel_token" type="password" class="form-input" placeholder="UAPI Token">
                </div>
              </div>

              <div v-if="form.settings.mailbox_provisioning_driver === 'cloudflare'" class="form-grid two-col" style="margin-top: 0.75rem;">
                <div class="field-item">
                  <label class="field-label">Cloudflare Zone ID</label>
                  <input v-model="form.settings.mailbox_cloudflare_zone_id" type="text" class="form-input" placeholder="32-char Zone ID">
                </div>
                <div class="field-item">
                  <label class="field-label">Cloudflare Email Routing API Token</label>
                  <input v-model="form.settings.mailbox_cloudflare_token" type="password" class="form-input" placeholder="Bearer Token">
                </div>
              </div>

              <div v-if="form.settings.mailbox_provisioning_driver === 'webhook'" class="field-item" style="margin-top: 0.75rem;">
                <label class="field-label">Provisioning Webhook Endpoint URL</label>
                <input v-model="form.settings.mailbox_webhook_url" type="url" class="form-input" placeholder="https://automation.smartedgetech-academy.net/webhooks/mailbox">
              </div>
            </div>
          </div>

          <!-- 2. ADMISSIONS & SHIFTS -->
          <div v-show="activeTab === 'admissions'" class="tab-content">
            <div class="content-header">
              <h3 class="content-title">Admissions Intake, SLAs &amp; Shift Timings</h3>
              <p class="content-sub">Configure enrollment intake status, service level agreement review targets, and daily class shift slots.</p>
            </div>

            <div class="toggle-card">
              <div class="toggle-meta">
                <strong class="toggle-title">Online Admissions Intake Active</strong>
                <p class="toggle-desc">When disabled, public applicants will see a notice that admissions are paused for the current intake.</p>
              </div>
              <label class="switch">
                <input v-model="form.settings.admissions_open" type="checkbox">
                <span class="slider" />
              </label>
            </div>

            <div class="form-grid three-col">
              <div class="field-item">
                <label class="field-label">Active Academic Year</label>
                <input v-model="form.settings.current_academic_year" type="text" class="form-input">
              </div>

              <div class="field-item">
                <label class="field-label">Current Intake Cohort Term</label>
                <input v-model="form.settings.current_intake_term" type="text" class="form-input">
              </div>

              <div class="field-item">
                <label class="field-label">Admissions Review SLA (Hours)</label>
                <input v-model="form.settings.admissions_sla_hours" type="number" min="1" max="168" class="form-input">
                <span class="field-hint">Cases exceeding this hour threshold are marked as SLA Breached.</span>
              </div>
            </div>

            <div class="field-item">
              <label class="field-label">Default Lab Workstation Capacity per Cohort</label>
              <input v-model="form.settings.default_intake_capacity" type="number" min="5" max="100" class="form-input" style="max-width:240px;">
              <span class="field-hint">Physical workstation seats available per short course intake.</span>
            </div>

            <div class="shift-schedule-box" style="margin-bottom:1.25rem;">
              <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.75rem;">
                <div>
                  <h4 class="sub-heading" style="margin:0;">Official Admission Letter Template &amp; Index Number Format</h4>
                  <p style="margin:0.2rem 0 0; font-size:0.8rem; color:#64748b;">
                    {{ props.letterConfig?.hasUploadedTemplate ? `Active Template File: ${props.letterConfig.uploadedTemplate?.originalName}` : 'Using built-in dynamic PDF letter template.' }}
                  </p>
                </div>
                <Link href="/admissions-control" class="preview-btn" style="text-decoration:none;">
                  <Icon name="upload" size="14" />
                  <span>Upload .docx / .pdf Template in Admissions Studio &rarr;</span>
                </Link>
              </div>
              <div class="field-item" style="margin-bottom:0;">
                <label class="field-label">Student Index Number Format</label>
                <select v-model="form.settings.index_number_format" class="form-input">
                  <option
                    v-for="fmt in (props.letterConfig?.indexFormats || [])"
                    :key="fmt.key"
                    :value="fmt.key"
                  >
                    {{ fmt.name }} — {{ fmt.formula }} (e.g. {{ fmt.example }})
                  </option>
                </select>
              </div>
            </div>

            <div class="shift-schedule-box">
              <h4 class="sub-heading">Daily Class Shift Timings</h4>
              <div class="form-grid three-col">
                <div class="field-item">
                  <label class="field-label">Morning Shift Hours</label>
                  <input v-model="form.settings.shift_morning_hours" type="text" class="form-input">
                </div>

                <div class="field-item">
                  <label class="field-label">Afternoon Shift Hours</label>
                  <input v-model="form.settings.shift_afternoon_hours" type="text" class="form-input">
                </div>

                <div class="field-item">
                  <label class="field-label">Weekend Intensive Hours</label>
                  <input v-model="form.settings.shift_weekend_hours" type="text" class="form-input">
                </div>
              </div>
            </div>
          </div>

          <!-- 3. ACADEMIC & GRADING -->
          <div v-show="activeTab === 'academic'" class="tab-content">
            <div class="content-header">
              <h3 class="content-title">Academic Standards, Attendance &amp; Grading Schemes</h3>
              <p class="content-sub">Parameters governing minimum student performance and certification requirements.</p>
            </div>

            <div class="form-grid two-col">
              <div class="field-item">
                <label class="field-label">Minimum Passing Grade (%)</label>
                <input v-model="form.settings.passing_grade_percentage" type="number" min="50" max="100" class="form-input">
                <span class="field-hint">Minimum composite percentage required to earn a Certificate of Completion.</span>
              </div>

              <div class="field-item">
                <label class="field-label">Minimum Lab Attendance (%)</label>
                <input v-model="form.settings.attendance_minimum_percentage" type="number" min="50" max="100" class="form-input">
                <span class="field-hint">Mandatory practical lab attendance required to sit final practical exams.</span>
              </div>
            </div>

            <div class="field-item">
              <label class="field-label">Late Assignment Submission Policy</label>
              <input v-model="form.settings.late_submission_penalty" type="text" class="form-input">
              <span class="field-hint">Score penalty applied to assignments uploaded past deadline.</span>
            </div>

            <div class="field-item">
              <label class="field-label">Grading Scale &amp; Classification Scheme</label>
              <textarea v-model="form.settings.grading_scale_scheme" rows="2" class="form-textarea" />
              <span class="field-hint">Official distinction and pass thresholds printed on transcripts and certificates.</span>
            </div>

            <!-- GOOGLE GEMINI AI ASSESSMENT & TUTOR ASSIST CONFIGURATION -->
            <div class="shift-schedule-box" style="margin-top:1.5rem; border:1px solid #bfdbfe; background:#f8fafc;">
              <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
                <div>
                  <h4 class="sub-heading" style="margin:0; display:flex; align-items:center; gap:8px;">
                    <span>Google Gemini AI Assessment &amp; Tutor Assist Engine</span>
                    <span
                      style="font-size:0.72rem; font-weight:700; padding:2px 8px; border-radius:999px;"
                      :style="props.aiConfig?.configured ? 'background:#dcfce7; color:#166534;' : 'background:#fef3c7; color:#92400e;'"
                    >
                      {{ props.aiConfig?.configured ? 'API Key Configured' : 'API Key Needed' }}
                    </span>
                  </h4>
                  <p style="margin:0.3rem 0 0; font-size:0.82rem; color:#64748b;">
                    Powers hybrid quiz marking (exact MCQ scoring + AI explanations on wrong choices, semantic partial credit on Short Answers), AI Quiz Question Generation, and Assignment Grading Assist.
                    Get a Gemini key at <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer" style="color:#0284c7; font-weight:700;">aistudio.google.com/apikey</a>.
                  </p>
                </div>
                <button
                  type="button"
                  class="preview-btn"
                  :disabled="testingAi"
                  style="cursor:pointer; background:#0f172a; color:#fff; border:none;"
                  @click="testAiConnection"
                >
                  <Icon name="zap" size="14" />
                  <span>{{ testingAi ? 'Testing Gemini...' : 'Test Gemini Connection' }}</span>
                </button>
              </div>

              <div
                v-if="aiTestResult"
                style="margin-bottom:1rem; padding:0.75rem 1rem; border-radius:8px; font-size:0.84rem; font-weight:600;"
                :style="aiTestResult.ok ? 'background:#ecfdf5; border:1px solid #86efac; color:#065f46;' : 'background:#fef2f2; border:1px solid #fecaca; color:#991b1b;'"
              >
                {{ aiTestResult.message }}
              </div>

              <div class="field-item" style="margin-bottom:0.85rem;">
                <label class="field-label">Active AI Engine Provider</label>
                <input class="form-input" value="Google AI Studio (Gemini)" disabled>
                <span class="field-hint">Google AI Studio (Gemini) is the sole AI assessment engine across quiz marking, question generation, and assignment feedback.</span>
              </div>

              <div class="toggle-card" style="margin-bottom:0.85rem;">
                <div class="toggle-meta">
                  <strong class="toggle-title">Enable Google Gemini Auto-Assessment &amp; Tutor Assist</strong>
                  <p class="toggle-desc">Evaluates conceptual accuracy &amp; partial credit on short-answer questions and enables AI question/feedback tools in Tutor LMS Studio.</p>
                </div>
                <label class="switch">
                  <input v-model="form.settings.gemini_ai_enabled" type="checkbox">
                  <span class="slider" />
                </label>
              </div>

              <div class="toggle-card" style="margin-bottom:1rem;">
                <div class="toggle-meta">
                  <strong class="toggle-title">Hold AI Marks as Draft Recommendation Requiring Tutor Approval</strong>
                  <p class="toggle-desc">When active, AI-assessed quiz scores and rationales are saved as a draft recommendation for the course instructor to approve or adjust before syncing to the student gradebook.</p>
                </div>
                <label class="switch">
                  <input v-model="form.settings.ai_quiz_draft_mode" type="checkbox">
                  <span class="slider" />
                </label>
              </div>

              <div class="form-grid two-col">
                <div class="field-item">
                  <label class="field-label">Google Gemini API Key (<code>AQ...</code> or <code>AIza...</code>)</label>
                  <div style="display:flex; gap:6px;">
                    <input
                      v-model="form.settings.gemini_api_key"
                      :type="showAiKey ? 'text' : 'password'"
                      class="form-input"
                      placeholder="AQ... / AIza... (or leave blank to use GEMINI_API_KEY in .env)"
                      autocomplete="off"
                    >
                    <button
                      type="button"
                      class="preview-btn"
                      style="padding:0 0.75rem; cursor:pointer; white-space:nowrap;"
                      @click="showAiKey = !showAiKey"
                    >
                      {{ showAiKey ? 'Hide' : 'Show' }}
                    </button>
                  </div>
                  <span class="field-hint">
                    {{ props.aiConfig?.hasEnvGeminiKey ? 'Fallback GEMINI_API_KEY is also present in server .env.' : 'Stored securely (masked on reload) and never exposed to students.' }}
                  </span>
                </div>

                <div class="field-item">
                  <label class="field-label">Primary Google Gemini Model</label>
                  <select v-model="form.settings.gemini_model" class="form-input">
                    <option
                      v-for="m in (props.aiConfig?.supportedGeminiModels || [
                        { id: 'gemini-3.5-flash-lite', label: 'Google Gemini 3.5 Flash-Lite (Recommended — Fast JSON Rubric & Short-Answer Marking)' },
                        { id: 'gemini-3.5-flash', label: 'Google Gemini 3.5 Flash (Balanced Reasoning & Technical Feedback)' },
                        { id: 'gemini-3.1-pro-preview', label: 'Google Gemini 3.1 Pro (Deep Academic Rubric & Code Review)' },
                      ])"
                      :key="m.id"
                      :value="m.id"
                    >
                      {{ m.label }}
                    </option>
                  </select>
                  <span class="field-hint">Automatically falls back to <code>gemini-3.5-flash</code> if rate-limited or busy.</span>
                </div>
              </div>

            </div>
          </div>

          <!-- 4. TUITION & FINANCE -->
          <div v-show="activeTab === 'finance'" class="tab-content">
            <div class="content-header">
              <h3 class="content-title">Tuition, Installment Rules &amp; Payment Gateways</h3>
              <p class="content-sub">Manage tuition currency, seat deposit requirements, and Mobile Money integration.</p>
            </div>

            <div class="toggle-card">
              <div class="toggle-meta">
                <strong class="toggle-title">MTN Mobile Money (MoMo) Gateway Active</strong>
                <p class="toggle-desc">Enable self-service tuition checkout and balance settlement via MTN Liberia MoMo.</p>
              </div>
              <label class="switch">
                <input v-model="form.settings.momo_payments_enabled" type="checkbox">
                <span class="slider" />
              </label>
            </div>

            <div class="form-grid two-col">
              <div class="field-item">
                <label class="field-label">Base Invoicing Currency</label>
                <input v-model="form.settings.tuition_currency" type="text" class="form-input">
                <span class="field-hint">e.g. USD (with LRD MoMo equivalent at bank rate).</span>
              </div>

              <div class="field-item">
                <label class="field-label">Minimum Enrollment Down-Payment (%)</label>
                <input v-model="form.settings.min_deposit_percentage" type="number" min="10" max="100" class="form-input">
                <span class="field-hint">Deposit percentage required before a workstation seat is locked.</span>
              </div>
            </div>

            <div class="field-item">
              <label class="field-label">Tuition Refund Policy Summary</label>
              <textarea v-model="form.settings.tuition_refund_policy_summary" rows="3" class="form-textarea" />
              <span class="field-hint">Short policy summary displayed on student portal invoices and receipts.</span>
            </div>
          </div>

          <!-- 5. WORKSTATIONS & LABS -->
          <div v-show="activeTab === 'lab'" class="tab-content">
            <div class="content-header">
              <h3 class="content-title">Physical Lab Workstation Conduct &amp; Solar Power Protocol</h3>
              <p class="content-sub">Rules governing in-person computer lab use, software installation, and hybrid power management.</p>
            </div>

            <div class="field-item">
              <label class="field-label">Workstation Safety &amp; Conduct Rules</label>
              <textarea v-model="form.settings.workstation_conduct_rules" rows="4" class="form-textarea" />
              <span class="field-hint">Displayed in student orientation packets and physical lab wall placards.</span>
            </div>

            <div class="field-item">
              <label class="field-label">Solar-Hybrid Power &amp; Continuity Protocol</label>
              <textarea v-model="form.settings.power_backup_protocol" rows="4" class="form-textarea" />
              <span class="field-hint">Information regarding uninterrupted operations during Liberia national grid outages.</span>
            </div>
          </div>

          <!-- 6. POLICY DOCUMENTS -->
          <div v-show="activeTab === 'policy'" class="tab-content">
            <div class="content-header">
              <h3 class="content-title">Published Institutional Policies &amp; Legal Terms</h3>
              <p class="content-sub">Full policy text displayed on the public /policies hub, application declaration, and student onboarding.</p>
            </div>

            <div class="field-item">
              <label class="field-label">Applicant Official Declaration &amp; Honor Code</label>
              <textarea v-model="form.settings.policy_applicant_declaration" rows="3" class="form-textarea" />
              <span class="field-hint">Agreed to by candidates on Step 4 of the /apply admissions form.</span>
            </div>

            <div class="field-item">
              <label class="field-label">Academic Conduct &amp; Evaluation Policy (Markdown)</label>
              <textarea v-model="form.settings.policy_academic_conduct" rows="5" class="form-textarea font-mono" />
            </div>

            <div class="field-item">
              <label class="field-label">Physical Computer Lab &amp; Workstation Policy (Markdown)</label>
              <textarea v-model="form.settings.policy_workstation_lab" rows="5" class="form-textarea font-mono" />
            </div>

            <div class="field-item">
              <label class="field-label">Tuition Billing &amp; Refund Policy (Markdown)</label>
              <textarea v-model="form.settings.policy_tuition_and_refunds" rows="5" class="form-textarea font-mono" />
            </div>

            <div class="field-item">
              <label class="field-label">Privacy &amp; Student Data Governance Policy (Markdown)</label>
              <textarea v-model="form.settings.policy_privacy_and_data" rows="5" class="form-textarea font-mono" />
            </div>

            <div class="field-item">
              <label class="field-label">Tamper-Evident Credential Verification Policy (Markdown)</label>
              <textarea v-model="form.settings.policy_credential_verification" rows="5" class="form-textarea font-mono" />
            </div>
          </div>

          <!-- Fixed Save Action Footer -->
          <div class="settings-actions-bar">
            <button type="button" class="btn-secondary" @click="resetForm">
              Revert Changes
            </button>
            <button type="submit" class="btn-primary" :disabled="form.processing">
              <Icon v-if="!form.processing" name="check" size="16" />
              <span v-else class="spinner" />
              <span>{{ form.processing ? 'Saving Configurations...' : 'Save All Settings &amp; Policies' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </PortalLayout>
</template>

<style scoped>
.settings-page {
  max-width: 1200px;
  margin: 0 auto;
  padding: 1.5rem 1rem 4rem;
}

/* Hero */
.settings-hero {
  background: linear-gradient(135deg, #071527 0%, #0d2342 100%);
  color: #ffffff;
  border-radius: 18px;
  padding: 2rem 2.25rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.5rem;
  margin-bottom: 2rem;
  box-shadow: 0 10px 25px rgba(7, 21, 39, 0.12);
}

.hero-left {
  max-width: 720px;
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(242, 145, 43, 0.15);
  border: 1px solid rgba(242, 145, 43, 0.35);
  color: #fed7aa;
  font-size: 0.78rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 0.25rem 0.65rem;
  border-radius: 12px;
  margin-bottom: 0.75rem;
}

.hero-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.65rem;
  font-weight: 800;
  letter-spacing: -0.02em;
  margin-bottom: 0.35rem;
  color: #ffffff;
}

.hero-desc {
  font-size: 0.92rem;
  line-height: 1.5;
  color: rgba(255, 255, 255, 0.8);
  margin: 0;
}

.preview-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: #ffffff;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.88rem;
  font-weight: 700;
  padding: 0.65rem 1.25rem;
  border-radius: 10px;
  text-decoration: none;
  white-space: nowrap;
  transition: all 0.2s ease;
}

.preview-btn:hover {
  background: #f2912b;
  border-color: #f2912b;
  color: #ffffff;
}

/* Layout Shell */
.settings-shell {
  display: grid;
  grid-template-columns: 280px 1fr;
  gap: 1.5rem;
  align-items: start;
}

/* Tabs */
.settings-tabs {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  box-shadow: 0 4px 12px rgba(10, 25, 47, 0.03);
}

.tab-btn {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 0.85rem 1rem;
  border-radius: 12px;
  border: none;
  background: transparent;
  cursor: pointer;
  text-align: left;
  transition: all 0.2s ease;
}

.tab-btn:hover {
  background: #f8fafc;
}

.tab-btn.active {
  background: #fff7ed;
  border: 1px solid #fed7aa;
}

.tab-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #f1f5f9;
  color: #64748b;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: all 0.2s ease;
}

.tab-btn.active .tab-icon {
  background: #f2912b;
  color: #ffffff;
}

.tab-meta {
  display: flex;
  flex-direction: column;
}

.tab-label {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.9rem;
  font-weight: 700;
  color: #1e293b;
}

.tab-btn.active .tab-label {
  color: #c2410c;
}

.tab-sub {
  font-size: 0.74rem;
  color: #64748b;
}

/* Content Area */
.settings-form {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  padding: 2.25rem;
  box-shadow: 0 4px 16px rgba(10, 25, 47, 0.04);
}

.content-header {
  margin-bottom: 2rem;
  padding-bottom: 1.25rem;
  border-bottom: 1px solid #f1f5f9;
}

.content-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.35rem;
  font-weight: 800;
  color: #071527;
  letter-spacing: -0.02em;
  margin-bottom: 0.35rem;
}

.content-sub {
  font-size: 0.88rem;
  color: #64748b;
  margin: 0;
  line-height: 1.5;
}

/* Form Elements */
.form-grid {
  display: grid;
  gap: 1.25rem;
  margin-bottom: 1.25rem;
}

.form-grid.two-col {
  grid-template-columns: repeat(2, 1fr);
}

.form-grid.three-col {
  grid-template-columns: repeat(3, 1fr);
}

.field-item {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  margin-bottom: 1.25rem;
}

.field-label {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.84rem;
  font-weight: 700;
  color: #1e293b;
}

.field-hint {
  font-size: 0.76rem;
  color: #64748b;
  line-height: 1.35;
}

.form-input,
.form-textarea {
  width: 100%;
  padding: 0.7rem 0.9rem;
  font-size: 0.9rem;
  font-family: inherit;
  color: #0f172a;
  background: #ffffff;
  border: 1.5px solid #cbd5e1;
  border-radius: 10px;
  outline: none;
  transition: all 0.2s ease;
}

.font-mono {
  font-family: 'JetBrains Mono', monospace;
  font-size: 0.85rem;
  line-height: 1.5;
}

.form-input:focus,
.form-textarea:focus {
  border-color: #f2912b;
  box-shadow: 0 0 0 3px rgba(242, 145, 43, 0.15);
}

/* Toggle Card */
.toggle-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.25rem;
  margin-bottom: 1.5rem;
}

.toggle-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.95rem;
  font-weight: 700;
  color: #071527;
  display: block;
  margin-bottom: 0.2rem;
}

.toggle-desc {
  font-size: 0.82rem;
  color: #64748b;
  margin: 0;
}

.switch {
  position: relative;
  display: inline-block;
  width: 48px;
  height: 26px;
  flex-shrink: 0;
}

.switch input {
  opacity: 0;
  width: 0;
  height: 0;
}

.slider {
  position: absolute;
  cursor: pointer;
  inset: 0;
  background-color: #cbd5e1;
  transition: 0.3s;
  border-radius: 34px;
}

.slider:before {
  position: absolute;
  content: "";
  height: 20px;
  width: 20px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  transition: 0.3s;
  border-radius: 50%;
}

input:checked + .slider {
  background-color: #10b981;
}

input:checked + .slider:before {
  transform: translateX(22px);
}

.shift-schedule-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.25rem;
  margin-top: 1rem;
}

.sub-heading {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.95rem;
  font-weight: 700;
  color: #071527;
  margin-bottom: 1rem;
}

/* Actions Footer */
.settings-actions-bar {
  margin-top: 2rem;
  padding-top: 1.5rem;
  border-top: 1px solid #f1f5f9;
  display: flex;
  justify-content: flex-end;
  gap: 1rem;
}

.btn-secondary {
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  color: #334155;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.9rem;
  font-weight: 700;
  padding: 0.7rem 1.25rem;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-secondary:hover {
  background: #e2e8f0;
}

.btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: linear-gradient(135deg, #f2912b 0%, #ea580c 100%);
  border: none;
  color: #ffffff;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.92rem;
  font-weight: 700;
  padding: 0.7rem 1.5rem;
  border-radius: 10px;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(242, 145, 43, 0.3);
  transition: all 0.2s ease;
}

.btn-primary:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(242, 145, 43, 0.4);
}

.btn-primary:disabled {
  opacity: 0.75;
  cursor: not-allowed;
}

.spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-top-color: #ffffff;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 900px) {
  .settings-shell {
    grid-template-columns: 1fr;
    gap: 1.25rem;
  }

  .settings-tabs {
    flex-direction: row;
    overflow-x: auto;
    white-space: nowrap;
    -webkit-overflow-scrolling: touch;
    padding: 0.5rem;
    gap: 0.5rem;
    position: static;
  }

  .tab-btn {
    flex-shrink: 0;
    padding: 0.6rem 0.9rem;
  }

  .tab-sub {
    display: none;
  }

  .settings-form {
    padding: 1.5rem 1.25rem;
  }

  .form-grid.two-col,
  .form-grid.three-col {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .settings-hero {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
    padding: 1.5rem 1.25rem;
  }

  .hero-title {
    font-size: 1.35rem;
  }

  .settings-actions-bar {
    flex-direction: column-reverse;
  }

  .settings-actions-bar button {
    width: 100%;
    justify-content: center;
  }

  .toggle-card {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.75rem;
  }
}
</style>

