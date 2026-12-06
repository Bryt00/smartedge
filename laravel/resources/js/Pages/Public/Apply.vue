<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Icon from '@/Components/Icon.vue';
import FlashAlert from '@/Components/FlashAlert.vue';
import type { ProgramItem } from '@/types';

const props = defineProps<{
  programs: ProgramItem[];
  cohorts?: Array<{
    id: number;
    name: string;
    code: string;
    program_id?: number | null;
    start_date?: string;
    status: string;
    enrolled_count?: number;
    capacity?: number;
  }>;
  selectedProgram?: string;
  normalizedSelected?: string;
  applicantTypes?: string[];
  programCategories?: string[];
  awardLevels?: string[];
  deliveryModes?: string[];
  studySchedules?: string[];
  fundingTypes?: string[];
  genders?: string[];
  nationalities?: string[];
  contact?: {
    phone?: string;
    email?: string;
    address?: string;
  };
  flash?: {
    success?: string | null;
    error?: string | null;
    reference?: string | null;
  };
}>();

const currentStep = ref(1);
const stepError = ref('');

const transcriptFile = ref<File | null>(null);
const idDocumentFile = ref<File | null>(null);
const passportPhotoFile = ref<File | null>(null);

const transcriptInputRef = ref<HTMLInputElement | null>(null);
const idInputRef = ref<HTMLInputElement | null>(null);
const photoInputRef = ref<HTMLInputElement | null>(null);

// Determine initial program selection
const defaultProgram = props.normalizedSelected || props.selectedProgram || props.programs?.[0]?.name || '';
const initialPrograms: string[] = defaultProgram ? [defaultProgram] : (props.programs?.[0]?.name ? [props.programs[0].name] : []);

const form = useForm({
  website: '',
  firstName: '',
  lastName: '',
  email: '',
  phone: '',
  gender: 'Female',
  dob: '',
  nationality: 'Liberian',
  applicantType: props.applicantTypes?.[0] || 'New Student',
  programCategory: '',
  programs: initialPrograms,
  program: initialPrograms.join(', '),
  cohort_id: null as number | null,
  cohort: '',
  awardLevel: 'Diploma',
  deliveryMode: props.deliveryModes?.[0] || 'In-person',
  studySchedule: props.studySchedules?.[0] || 'Day',
  fundingType: props.fundingTypes?.[0] || 'Self-funded',
  highestEducation: '',
  institution: '',
  completionYear: '',
  emergencyContact: '',
  emergencyPhone: '',
  emergencyRelation: '',
  address: '',
  city: 'Paynesville',
  county: 'Montserrado',
  message: '',
  declaration: false,
  transcript_file: null as File | null,
  id_document_file: null as File | null,
  passport_photo_file: null as File | null,
});

// The server validates the declaration as `consent_accepted`, so surface
// that error key even though the form field is named `declaration`.
const consentError = computed(
  () => (form.errors as Record<string, string | undefined>).consent_accepted,
);

function toggleProgram(programName: string) {
  const idx = form.programs.indexOf(programName);
  if (idx >= 0) {
    if (form.programs.length > 1) {
      form.programs.splice(idx, 1);
    }
  } else {
    form.programs.push(programName);
  }
  form.program = form.programs.join(', ');
  stepError.value = '';
}

function removeProgram(programName: string) {
  if (form.programs.length <= 1) return;
  const idx = form.programs.indexOf(programName);
  if (idx >= 0) {
    form.programs.splice(idx, 1);
    form.program = form.programs.join(', ');
  }
}

function isProgramSelected(programName: string): boolean {
  return form.programs.includes(programName);
}

function onCohortChange(e: Event) {
  const val = (e.target as HTMLSelectElement).value;
  form.cohort = val;
  if (!val) {
    form.cohort_id = null;
    return;
  }
  const match = props.cohorts?.find(c => c.name === val);
  form.cohort_id = match ? match.id : null;
}

const selectedProgramsObjs = computed(() => {
  if (!props.programs || props.programs.length === 0) return [];
  return props.programs.filter(p => form.programs.includes(p.name));
});

const anySelectedProgramAtCapacity = computed(() => {
  return selectedProgramsObjs.value.some(p => p.is_at_capacity);
});

const selectedProgramObj = computed(() => {
  if (!props.programs || props.programs.length === 0) return null;
  return props.programs.find(p => p.name.toLowerCase() === (form.programs[0] || form.program).toLowerCase()) || props.programs[0];
});

function formatFileSize(bytes: number): string {
  if (bytes < 1024) return bytes + ' B';
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
  return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
}

function handleFileChange(event: Event, field: 'transcript' | 'id_document' | 'passport_photo') {
  const target = event.target as HTMLInputElement;
  const file = target.files?.[0] || null;
  if (field === 'transcript') {
    transcriptFile.value = file;
    form.transcript_file = file;
  } else if (field === 'id_document') {
    idDocumentFile.value = file;
    form.id_document_file = file;
  } else if (field === 'passport_photo') {
    passportPhotoFile.value = file;
    form.passport_photo_file = file;
  }
}

function validateStep(step: number): boolean {
  stepError.value = '';
  if (step === 1) {
    if (!form.firstName.trim() || !form.lastName.trim()) {
      stepError.value = 'Please provide both your First and Last name.';
      return false;
    }
    if (!form.email.trim() || !form.email.includes('@')) {
      stepError.value = 'Please provide a valid email address.';
      return false;
    }
    if (!form.phone.trim()) {
      stepError.value = 'Please provide an active phone number.';
      return false;
    }
  } else if (step === 2) {
    if (!form.programs || form.programs.length === 0) {
      stepError.value = 'Please select at least one accelerated practical course.';
      return false;
    }
    form.program = form.programs.join(', ');
    if (!form.deliveryMode) {
      stepError.value = 'Please choose your preferred delivery mode.';
      return false;
    }
  }
  return true;
}

function goToStep(step: number) {
  if (step > currentStep.value) {
    if (!validateStep(currentStep.value)) return;
  }
  currentStep.value = step;
  window.scrollTo({ top: 120, behavior: 'smooth' });
}

function nextStep() {
  if (validateStep(currentStep.value)) {
    if (currentStep.value < 4) {
      currentStep.value++;
      window.scrollTo({ top: 120, behavior: 'smooth' });
    }
  }
}

function prevStep() {
  if (currentStep.value > 1) {
    currentStep.value--;
    stepError.value = '';
    window.scrollTo({ top: 120, behavior: 'smooth' });
  }
}

function submit() {
  if (!form.declaration) {
    stepError.value = 'You must affirm the official declaration to submit your application.';
    return;
  }

  form.post('/apply', {
    forceFormData: true,
    preserveScroll: true,
  });
}
</script>

<template>
  <PublicLayout active-nav="apply">
    <Head title="Admissions Application | SmartEdge Tech Academy" />

    <!-- Application Hero Header -->
    <header class="app-hero">
      <div class="app-hero-container">
        <div class="app-hero-content">
          <div class="hero-badge">
            <span class="badge-dot" />
            <span>Admissions Intake &middot; Paynesville Campus</span>
          </div>
          <h1 class="hero-title">
            Apply to SmartEdge Tech Academy
          </h1>
          <p class="hero-desc">
            Complete your guided 4-step admissions application for accelerated practical technology training. Selected candidates receive dedicated lab workstation seats, mentor instruction, and recognized industry credentials.
          </p>
        </div>

        <div class="hero-action-box">
          <div class="hero-status-tag">
            <Icon name="check-circle" size="14" />
            <span>Rolling Admissions Active</span>
          </div>
          <p class="hero-subtext">
            Already submitted an application?
          </p>
          <Link href="/admissions/status" class="hero-link-btn">
            Track Application Status &rarr;
          </Link>
        </div>
      </div>
    </header>

    <!-- Main Content Area -->
    <main class="app-main">
      <div class="app-shell">
        <!-- Submission Success State -->
        <div v-if="props.flash?.success" class="app-success-card">
          <div class="success-icon-badge">
            <Icon name="check-circle" size="36" />
          </div>
          <h2 class="success-title">Application Submitted Successfully!</h2>
          <p class="success-desc">
            {{ props.flash.success }}
          </p>
          <div v-if="props.flash.reference" class="success-ref-box">
            <span class="ref-label">Your Tracking Reference:</span>
            <span class="ref-code">{{ props.flash.reference }}</span>
            <p class="ref-hint">Please save this reference number to monitor your admissions clearance and workstation seat placement.</p>
          </div>
          <div class="success-actions">
            <Link
              :href="props.flash.reference ? `/admissions/status?reference=${props.flash.reference}` : '/admissions/status'"
              class="btn-action submit-app-btn"
            >
              <Icon name="search" size="16" />
              <span>Track Application Status &rarr;</span>
            </Link>
            <Link href="/" class="btn-action prev-btn">
              <span>Return to Home</span>
            </Link>
          </div>
        </div>

        <!-- Application Stepper & Form Grid (When Not Submitted) -->
        <template v-else>
          <!-- Interactive Progress Stepper -->
          <nav class="stepper-nav" aria-label="Application Progress">
          <div
            class="stepper-item"
            :class="{
              active: currentStep === 1,
              completed: currentStep > 1,
            }"
            @click="goToStep(1)"
          >
            <div class="step-indicator">
              <Icon v-if="currentStep > 1" name="check" size="15" />
              <span v-else>1</span>
            </div>
            <div class="step-meta">
              <span class="step-label">Step 1</span>
              <span class="step-title">Personal Details</span>
            </div>
          </div>

          <div class="stepper-line" :class="{ filled: currentStep > 1 }" />

          <div
            class="stepper-item"
            :class="{
              active: currentStep === 2,
              completed: currentStep > 2,
            }"
            @click="goToStep(2)"
          >
            <div class="step-indicator">
              <Icon v-if="currentStep > 2" name="check" size="15" />
              <span v-else>2</span>
            </div>
            <div class="step-meta">
              <span class="step-label">Step 2</span>
              <span class="step-title">Course &amp; Shift</span>
            </div>
          </div>

          <div class="stepper-line" :class="{ filled: currentStep > 2 }" />

          <div
            class="stepper-item"
            :class="{
              active: currentStep === 3,
              completed: currentStep > 3,
            }"
            @click="goToStep(3)"
          >
            <div class="step-indicator">
              <Icon v-if="currentStep > 3" name="check" size="15" />
              <span v-else>3</span>
            </div>
            <div class="step-meta">
              <span class="step-label">Step 3</span>
              <span class="step-title">Education &amp; Docs</span>
            </div>
          </div>

          <div class="stepper-line" :class="{ filled: currentStep > 3 }" />

          <div
            class="stepper-item"
            :class="{
              active: currentStep === 4,
            }"
            @click="goToStep(4)"
          >
            <div class="step-indicator">
              <span>4</span>
            </div>
            <div class="step-meta">
              <span class="step-label">Step 4</span>
              <span class="step-title">Review &amp; Submit</span>
            </div>
          </div>
        </nav>

        <!-- Inline Step Validation Warning -->
        <div v-if="stepError" class="step-error-banner" role="alert">
          <Icon name="alert-triangle" size="18" />
          <span>{{ stepError }}</span>
        </div>

        <FlashAlert :flash="props.flash" />

        <!-- 2-Column Application Layout -->
        <div class="application-grid">
          <!-- Left Column: Step Forms -->
          <div class="form-container">
            <form class="app-form-card" @submit.prevent="submit">
              <!-- Honeypot -->
              <input v-model="form.website" type="text" class="sr-only" tabindex="-1" autocomplete="off">

              <!-- ================= STEP 1: PERSONAL INFORMATION ================= -->
              <fieldset v-show="currentStep === 1" class="step-fieldset">
                <legend class="step-legend">
                  <div class="legend-badge">Step 1 of 4</div>
                  <h2 class="legend-title">Personal Information &amp; Contact Details</h2>
                  <p class="legend-sub">Provide your official identification details as they appear on your government or school records.</p>
                </legend>

                <div class="fields-grid two-col">
                  <div class="form-group">
                    <label for="firstName" class="form-label">
                      First Name <span class="req">*</span>
                    </label>
                    <input
                      id="firstName"
                      v-model="form.firstName"
                      type="text"
                      required
                      placeholder="e.g. Marie"
                      class="form-input"
                      :class="{ 'is-invalid': form.errors.firstName }"
                    >
                    <span v-if="form.errors.firstName" class="form-error">{{ form.errors.firstName }}</span>
                  </div>

                  <div class="form-group">
                    <label for="lastName" class="form-label">
                      Last Name <span class="req">*</span>
                    </label>
                    <input
                      id="lastName"
                      v-model="form.lastName"
                      type="text"
                      required
                      placeholder="e.g. Kamara"
                      class="form-input"
                      :class="{ 'is-invalid': form.errors.lastName }"
                    >
                    <span v-if="form.errors.lastName" class="form-error">{{ form.errors.lastName }}</span>
                  </div>
                </div>

                <div class="fields-grid two-col">
                  <div class="form-group">
                    <label for="email" class="form-label">
                      Email Address <span class="req">*</span>
                    </label>
                    <input
                      id="email"
                      v-model="form.email"
                      type="email"
                      required
                      placeholder="m.kamara@example.com"
                      class="form-input"
                      :class="{ 'is-invalid': form.errors.email }"
                    >
                    <span v-if="form.errors.email" class="form-error">{{ form.errors.email }}</span>
                    <span class="form-hint">Admissions updates and clearance notices will be sent here.</span>
                  </div>

                  <div class="form-group">
                    <label for="phone" class="form-label">
                      Phone Number (WhatsApp preferred) <span class="req">*</span>
                    </label>
                    <input
                      id="phone"
                      v-model="form.phone"
                      type="tel"
                      required
                      placeholder="+231 77 000 000"
                      class="form-input"
                      :class="{ 'is-invalid': form.errors.phone }"
                    >
                    <span v-if="form.errors.phone" class="form-error">{{ form.errors.phone }}</span>
                    <span class="form-hint">Format: +231 or local carrier number.</span>
                  </div>
                </div>

                <div class="fields-grid three-col">
                  <div class="form-group">
                    <label for="gender" class="form-label">Gender</label>
                    <select id="gender" v-model="form.gender" class="form-select">
                      <option v-for="g in (props.genders || ['Female', 'Male', 'Prefer not to say'])" :key="g" :value="g">
                        {{ g }}
                      </option>
                    </select>
                  </div>

                  <div class="form-group">
                    <label for="dob" class="form-label">Date of Birth</label>
                    <input
                      id="dob"
                      v-model="form.dob"
                      type="date"
                      class="form-input"
                      :class="{ 'is-invalid': form.errors.dob }"
                    >
                    <span v-if="form.errors.dob" class="form-error">{{ form.errors.dob }}</span>
                  </div>

                  <div class="form-group">
                    <label for="nationality" class="form-label">Nationality</label>
                    <select id="nationality" v-model="form.nationality" class="form-select">
                      <option v-for="nat in (props.nationalities || ['Liberian', 'Ghanaian', 'Nigerian', 'Sierra Leonean', 'Guinean', 'Ivorian', 'Other'])" :key="nat" :value="nat">
                        {{ nat }}
                      </option>
                    </select>
                  </div>
                </div>

                <div class="button-row end-aligned">
                  <button type="button" class="btn-action next-btn" @click="nextStep">
                    <span>Continue to Course Selection</span>
                    <Icon name="arrow-right" size="16" />
                  </button>
                </div>
              </fieldset>

              <!-- ================= STEP 2: COURSE & SHIFT ================= -->
              <fieldset v-show="currentStep === 2" class="step-fieldset">
                <legend class="step-legend">
                  <div class="legend-badge">Step 2 of 4</div>
                  <h2 class="legend-title">Accelerated Short Course &amp; Shift Schedule</h2>
                  <p class="legend-sub">Select your technical track, preferred learning shift, and workstation format at our Paynesville Campus.</p>
                </legend>

                <div class="fields-grid two-col">
                  <div class="form-group">
                    <label for="applicantType" class="form-label">
                      Applicant Type <span class="req">*</span>
                    </label>
                    <select id="applicantType" v-model="form.applicantType" required class="form-select">
                      <option v-for="at in (props.applicantTypes || ['New Student', 'Returning Student', 'Working Adult', 'Professional Learner'])" :key="at" :value="at">
                        {{ at }}
                      </option>
                    </select>
                  </div>

                  <div class="form-group">
                    <label for="cohort_preference" class="form-label">
                      Preferred Cohort Intake <span class="req">*</span>
                    </label>
                    <select id="cohort_preference" v-model="form.cohort" class="form-select" @change="onCohortChange">
                      <option value="">Next Available Cohort (Automatic Placement &middot; Earliest Date)</option>
                      <option v-for="c in (props.cohorts || [])" :key="c.id" :value="c.name">
                        {{ c.name }} &middot; {{ c.code }} ({{ c.enrolled_count || 0 }}/{{ c.capacity || 25 }} Enrolled)
                      </option>
                      <template v-if="!props.cohorts || props.cohorts.length === 0">
                        <option value="2026 Cohort B — Day Intensive">2026 Cohort B &middot; Day Intensive (Starts in 3 Weeks)</option>
                        <option value="2026 Q3 Evening Bootcamp">2026 Q3 Evening Bootcamp (Starts in 6 Weeks)</option>
                        <option value="2026 Cohort B — Weekend Intensive">2026 Cohort B &middot; Weekend Masterclass</option>
                      </template>
                    </select>
                    <p class="form-hint" style="margin-top: 0.35rem;">
                      Admissions will enroll you into this specific term or place you on its waitlist if seats fill.
                    </p>
                  </div>
                </div>

                <!-- Course Selection Section with Multi-select Support -->
                <div class="courses-picker-section">
                  <div class="course-selection-header">
                    <div class="selection-meta">
                      <label class="form-label" style="margin-bottom: 0.2rem;">
                        Accelerated Practical Courses <span class="req">*</span>
                      </label>
                      <p class="form-hint">
                        Applicants can select multiple courses in a single application/cohort. Click cards to select or deselect.
                      </p>
                    </div>
                    <div class="selected-counter-badge" :class="{ 'has-selection': form.programs.length > 0 }">
                      <Icon name="check-circle" size="14" />
                      <span>{{ form.programs.length }} {{ form.programs.length === 1 ? 'Course Selected' : 'Courses Selected' }}</span>
                    </div>
                  </div>

                  <!-- Selected Courses Summary Chips -->
                  <div v-if="form.programs.length > 0" class="selected-courses-summary">
                    <span class="summary-label">Selected Tracks:</span>
                    <div class="summary-chips">
                      <span
                        v-for="pName in form.programs"
                        :key="pName"
                        class="selected-course-chip"
                      >
                        <span>{{ pName }}</span>
                        <button
                          type="button"
                          class="chip-remove-btn"
                          title="Remove course"
                          aria-label="Remove course"
                          :disabled="form.programs.length <= 1"
                          @click.stop="removeProgram(pName)"
                        >
                          <Icon name="x" size="12" />
                        </button>
                      </span>
                    </div>
                  </div>

                  <!-- Course Cards Grid -->
                  <div class="courses-selection-grid">
                    <div
                      v-for="p in props.programs"
                      :key="p.name"
                      class="course-select-card"
                      :class="{
                        'is-selected': isProgramSelected(p.name),
                        'is-at-capacity': p.is_at_capacity
                      }"
                      role="checkbox"
                      :aria-checked="isProgramSelected(p.name)"
                      tabindex="0"
                      @click="toggleProgram(p.name)"
                      @keydown.space.prevent="toggleProgram(p.name)"
                      @keydown.enter.prevent="toggleProgram(p.name)"
                    >
                      <div class="card-checkbox-circle">
                        <Icon v-if="isProgramSelected(p.name)" name="check" size="13" />
                      </div>
                      <div class="card-body">
                        <div class="card-top-row">
                          <span class="card-cat-badge">{{ p.category || 'Practical Track' }}</span>
                          <span v-if="p.is_at_capacity" class="card-capacity-badge waitlist">
                            <Icon name="clock" size="11" /> Waitlist Only
                          </span>
                          <span v-else class="card-capacity-badge open">
                            <Icon name="check-circle" size="11" /> Seats Open
                          </span>
                        </div>
                        <h4 class="card-course-title">{{ p.name }}</h4>
                        <p class="card-course-desc">{{ p.tagline || p.description || 'Hands-on lab training with real project deliverables and mentor feedback.' }}</p>
                        <div class="card-footer-meta">
                          <span class="meta-item"><Icon name="clock" size="12" /> {{ p.duration || '8-12 Weeks' }}</span>
                          <span v-if="p.tuition_fee" class="meta-item tuition">${{ Number(p.tuition_fee).toLocaleString() }}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                  <span v-if="form.errors.programs || form.errors.program" class="form-error" style="display:block; margin-top:0.5rem;">
                    {{ form.errors.programs || form.errors.program }}
                  </span>

                  <!-- High Demand / Automated Waitlist Notice -->
                  <div v-if="anySelectedProgramAtCapacity" class="waitlist-banner-notice" style="margin-top: 1rem;">
                    <Icon name="clock" size="18" style="color: #d97706; flex-shrink: 0;" />
                    <div>
                      <strong>High Demand Notice &middot; Selected Track at Capacity</strong>
                      <p style="margin: 0.2rem 0 0; font-size: 0.82rem; color: #78350f;">
                        One or more of your selected courses is currently at full capacity. By submitting your application now, your dossier will automatically receive <strong>Priority Waitlist Status</strong> for those courses while confirming enrollment in open tracks.
                      </p>
                    </div>
                  </div>
                </div>

                <!-- Preferred Shift Cards Selection -->
                <div class="shift-selection-section">
                  <label class="form-label">
                    Select Your Preferred Daily Shift <span class="req">*</span>
                  </label>
                  <p class="form-hint" style="margin-bottom:0.75rem;">
                    Choose a time slot that fits your daily schedule. All shifts have dedicated laboratory workstation seats.
                  </p>
                  <div class="shifts-grid">
                    <label
                      class="shift-card"
                      :class="{ selected: form.studySchedule === 'Day' }"
                    >
                      <input
                        v-model="form.studySchedule"
                        type="radio"
                        value="Day"
                        class="sr-only"
                      >
                      <div class="shift-icon-box morning">
                        <Icon name="sun" size="20" />
                      </div>
                      <div class="shift-details">
                        <span class="shift-name">Morning Shift</span>
                        <span class="shift-hours">8:30 AM &ndash; 12:00 PM</span>
                        <span class="shift-days">Monday to Thursday</span>
                      </div>
                    </label>

                    <label
                      class="shift-card"
                      :class="{ selected: form.studySchedule === 'Evening' }"
                    >
                      <input
                        v-model="form.studySchedule"
                        type="radio"
                        value="Evening"
                        class="sr-only"
                      >
                      <div class="shift-icon-box afternoon">
                        <Icon name="clock" size="20" />
                      </div>
                      <div class="shift-details">
                        <span class="shift-name">Afternoon Shift</span>
                        <span class="shift-hours">1:30 PM &ndash; 5:00 PM</span>
                        <span class="shift-days">Monday to Thursday</span>
                      </div>
                    </label>

                    <label
                      class="shift-card"
                      :class="{ selected: form.studySchedule === 'Weekend' }"
                    >
                      <input
                        v-model="form.studySchedule"
                        type="radio"
                        value="Weekend"
                        class="sr-only"
                      >
                      <div class="shift-icon-box weekend">
                        <Icon name="calendar" size="20" />
                      </div>
                      <div class="shift-details">
                        <span class="shift-name">Weekend Intensive</span>
                        <span class="shift-hours">9:00 AM &ndash; 4:00 PM</span>
                        <span class="shift-days">Saturdays Only</span>
                      </div>
                    </label>
                  </div>
                </div>

                <div class="fields-grid two-col" style="margin-top:1.5rem;">
                  <div class="form-group">
                    <label for="deliveryMode" class="form-label">
                      Delivery Mode <span class="req">*</span>
                    </label>
                    <select id="deliveryMode" v-model="form.deliveryMode" required class="form-select">
                      <option v-for="dm in (props.deliveryModes || ['In-person', 'Online', 'Hybrid'])" :key="dm" :value="dm">
                        {{ dm === 'In-person' ? 'In-Person (Paynesville Physical Lab)' : dm }}
                      </option>
                    </select>
                  </div>

                  <div class="form-group">
                    <label for="fundingType" class="form-label">Funding Source</label>
                    <select id="fundingType" v-model="form.fundingType" class="form-select">
                      <option v-for="ft in (props.fundingTypes || ['Self-funded', 'Family-sponsored', 'Employer-sponsored', 'Donor / NGO sponsored'])" :key="ft" :value="ft">
                        {{ ft }}
                      </option>
                    </select>
                  </div>
                </div>

                <div class="button-row split-aligned">
                  <button type="button" class="btn-action prev-btn" @click="prevStep">
                    <Icon name="arrow-left" size="16" />
                    <span>Back to Personal</span>
                  </button>
                  <button type="button" class="btn-action next-btn" @click="nextStep">
                    <span>Continue to Education &amp; Docs</span>
                    <Icon name="arrow-right" size="16" />
                  </button>
                </div>
              </fieldset>

              <!-- ================= STEP 3: EDUCATION & DOCUMENTS ================= -->
              <fieldset v-show="currentStep === 3" class="step-fieldset">
                <legend class="step-legend">
                  <div class="legend-badge">Step 3 of 4</div>
                  <h2 class="legend-title">Academic Background &amp; Supporting Documents</h2>
                  <p class="legend-sub">Attach your credentials to fast-track your admissions evaluation. Files are stored securely and reviewed by Admissions officers.</p>
                </legend>

                <div class="fields-grid two-col">
                  <div class="form-group">
                    <label for="highestEducation" class="form-label">
                      Highest Level of Education Completed
                    </label>
                    <input
                      id="highestEducation"
                      v-model="form.highestEducation"
                      type="text"
                      placeholder="e.g. High School Diploma, WAEC, Associate's, Bachelor's"
                      class="form-input"
                    >
                  </div>

                  <div class="form-group">
                    <label for="institution" class="form-label">
                      Previous School / Institution Name
                    </label>
                    <input
                      id="institution"
                      v-model="form.institution"
                      type="text"
                      placeholder="e.g. University of Liberia, Stella Maris, High School"
                      class="form-input"
                    >
                  </div>
                </div>

                <div class="fields-grid two-col">
                  <div class="form-group">
                    <label for="completionYear" class="form-label">Year of Completion / Graduation</label>
                    <input
                      id="completionYear"
                      v-model="form.completionYear"
                      type="text"
                      placeholder="e.g. 2023"
                      class="form-input"
                    >
                  </div>
                </div>

                <!-- Upload Cards -->
                <div class="upload-section">
                  <h4 class="upload-section-title">Required &amp; Recommended Attachments</h4>
                  <p class="form-hint" style="margin-bottom:1rem;">
                    Supported formats: PDF, PNG, JPG (Max 5MB each). You may also submit documents in person at our Paynesville Campus.
                  </p>

                  <div class="uploads-grid">
                    <!-- Upload 1: Transcript / Certificate -->
                    <div
                      class="upload-card"
                      :class="{ 'file-attached': !!transcriptFile }"
                      @click="transcriptInputRef?.click()"
                    >
                      <input
                        ref="transcriptInputRef"
                        type="file"
                        accept=".pdf,.png,.jpg,.jpeg"
                        class="sr-only"
                        @change="(e) => handleFileChange(e, 'transcript')"
                      >
                      <div class="upload-icon-circle">
                        <Icon :name="transcriptFile ? 'check-circle' : 'file-text'" size="22" />
                      </div>
                      <div class="upload-meta">
                        <span class="upload-title">Transcript or Highest Certificate</span>
                        <span v-if="!transcriptFile" class="upload-desc">Click to browse or drop file here</span>
                        <div v-else class="upload-file-info">
                          <span class="file-name">{{ transcriptFile.name }}</span>
                          <span class="file-size">{{ formatFileSize(transcriptFile.size) }}</span>
                        </div>
                      </div>
                      <button v-if="transcriptFile" type="button" class="change-file-btn" @click.stop="transcriptInputRef?.click()">
                        Change
                      </button>
                    </div>

                    <!-- Upload 2: Government ID -->
                    <div
                      class="upload-card"
                      :class="{ 'file-attached': !!idDocumentFile }"
                      @click="idInputRef?.click()"
                    >
                      <input
                        ref="idInputRef"
                        type="file"
                        accept=".pdf,.png,.jpg,.jpeg"
                        class="sr-only"
                        @change="(e) => handleFileChange(e, 'id_document')"
                      >
                      <div class="upload-icon-circle">
                        <Icon :name="idDocumentFile ? 'check-circle' : 'shield'" size="22" />
                      </div>
                      <div class="upload-meta">
                        <span class="upload-title">Valid ID (Passport, National ID, Voter Card)</span>
                        <span v-if="!idDocumentFile" class="upload-desc">Click to browse or drop file here</span>
                        <div v-else class="upload-file-info">
                          <span class="file-name">{{ idDocumentFile.name }}</span>
                          <span class="file-size">{{ formatFileSize(idDocumentFile.size) }}</span>
                        </div>
                      </div>
                      <button v-if="idDocumentFile" type="button" class="change-file-btn" @click.stop="idInputRef?.click()">
                        Change
                      </button>
                    </div>

                    <!-- Upload 3: Passport Photo -->
                    <div
                      class="upload-card"
                      :class="{ 'file-attached': !!passportPhotoFile }"
                      @click="photoInputRef?.click()"
                    >
                      <input
                        ref="photoInputRef"
                        type="file"
                        accept=".png,.jpg,.jpeg"
                        class="sr-only"
                        @change="(e) => handleFileChange(e, 'passport_photo')"
                      >
                      <div class="upload-icon-circle">
                        <Icon :name="passportPhotoFile ? 'check-circle' : 'user'" size="22" />
                      </div>
                      <div class="upload-meta">
                        <span class="upload-title">Recent Passport Photo (Student ID Badge)</span>
                        <span v-if="!passportPhotoFile" class="upload-desc">Click to browse or drop file here</span>
                        <div v-else class="upload-file-info">
                          <span class="file-name">{{ passportPhotoFile.name }}</span>
                          <span class="file-size">{{ formatFileSize(passportPhotoFile.size) }}</span>
                        </div>
                      </div>
                      <button v-if="passportPhotoFile" type="button" class="change-file-btn" @click.stop="photoInputRef?.click()">
                        Change
                      </button>
                    </div>
                  </div>
                </div>

                <div class="button-row split-aligned">
                  <button type="button" class="btn-action prev-btn" @click="prevStep">
                    <Icon name="arrow-left" size="16" />
                    <span>Back to Program</span>
                  </button>
                  <button type="button" class="btn-action next-btn" @click="nextStep">
                    <span>Continue to Review &amp; Submit</span>
                    <Icon name="arrow-right" size="16" />
                  </button>
                </div>
              </fieldset>

              <!-- ================= STEP 4: REVIEW & DECLARATION ================= -->
              <fieldset v-show="currentStep === 4" class="step-fieldset">
                <legend class="step-legend">
                  <div class="legend-badge">Step 4 of 4</div>
                  <h2 class="legend-title">Emergency Contact &amp; Final Declaration</h2>
                  <p class="legend-sub">Double-check your information before final submission to our Admissions Committee.</p>
                </legend>

                <!-- Application Summary Table -->
                <div class="review-summary-card">
                  <div class="summary-head">
                    <Icon name="check-circle" size="18" class="text-emerald" />
                    <h4 class="summary-heading">Application Summary</h4>
                  </div>
                  <div class="summary-grid">
                    <div class="summary-item">
                      <span class="s-label">Applicant Name:</span>
                      <span class="s-value">{{ form.firstName }} {{ form.lastName }}</span>
                    </div>
                    <div class="summary-item">
                      <span class="s-label">Contact:</span>
                      <span class="s-value">{{ form.email }} &middot; {{ form.phone }}</span>
                    </div>
                    <div class="summary-item highlight">
                      <span class="s-label">Selected Courses ({{ form.programs.length }}):</span>
                      <div class="s-value-list">
                        <span v-for="prog in form.programs" :key="prog" class="review-course-pill">
                          {{ prog }}
                        </span>
                      </div>
                    </div>
                    <div class="summary-item">
                      <span class="s-label">Cohort Intake:</span>
                      <span class="s-value">{{ form.cohort || 'Next Available Cohort (Automatic Placement)' }}</span>
                    </div>
                    <div class="summary-item">
                      <span class="s-label">Preferred Shift:</span>
                      <span class="s-value">{{ form.studySchedule }} Shift ({{ form.deliveryMode }})</span>
                    </div>
                    <div class="summary-item">
                      <span class="s-label">Documents Attached:</span>
                      <span class="s-value">
                        {{ [transcriptFile && 'Transcript', idDocumentFile && 'Government ID', passportPhotoFile && 'Photo'].filter(Boolean).join(', ') || 'None attached (Submit in person)' }}
                      </span>
                    </div>
                  </div>
                </div>

                <div class="fields-grid three-col" style="margin-top:1.5rem;">
                  <div class="form-group">
                    <label for="emergencyContact" class="form-label">
                      Emergency Contact Name <span class="req">*</span>
                    </label>
                    <input
                      id="emergencyContact"
                      v-model="form.emergencyContact"
                      type="text"
                      placeholder="e.g. John Doe"
                      required
                      class="form-input"
                    >
                  </div>

                  <div class="form-group">
                    <label for="emergencyPhone" class="form-label">
                      Emergency Phone <span class="req">*</span>
                    </label>
                    <input
                      id="emergencyPhone"
                      v-model="form.emergencyPhone"
                      type="tel"
                      placeholder="+231..."
                      required
                      class="form-input"
                    >
                  </div>

                  <div class="form-group">
                    <label for="emergencyRelation" class="form-label">
                      Relationship <span class="req">*</span>
                    </label>
                    <input
                      id="emergencyRelation"
                      v-model="form.emergencyRelation"
                      type="text"
                      placeholder="e.g. Parent, Sibling, Spouse"
                      required
                      class="form-input"
                    >
                  </div>
                </div>

                <div class="form-group">
                  <label for="address" class="form-label">
                    Residential Address &amp; Community
                  </label>
                  <input
                    id="address"
                    v-model="form.address"
                    type="text"
                    placeholder="e.g. Duport Road, Paynesville, Montserrado County"
                    class="form-input"
                  >
                </div>

                <div class="form-group">
                  <label for="message" class="form-label">
                    Personal Statement / Learning Goals
                  </label>
                  <textarea
                    id="message"
                    v-model="form.message"
                    rows="3"
                    placeholder="Tell us what you hope to achieve with this accelerated short course and your technology aspirations..."
                    class="form-textarea"
                  />
                </div>

                <!-- Declaration Box -->
                <div class="declaration-box" :class="{ 'is-checked': form.declaration }">
                  <label class="declaration-label">
                    <input
                      v-model="form.declaration"
                      type="checkbox"
                      required
                      class="declaration-checkbox"
                    >
                    <div class="declaration-text">
                      <strong class="decl-title">Official Candidate Declaration &amp; Honor Code:</strong>
                      <p class="decl-p">
                        I hereby certify that all information submitted in this application is authentic, accurate, and complete. I understand that false statements or forged attachments will cause immediate disqualification. I commit to abiding by SmartEdge Tech Academy laboratory workstation guidelines and academic policies at our Paynesville Campus.
                      </p>
                    </div>
                  </label>
                </div>
                <span v-if="form.errors.declaration || consentError" class="form-error">
                  {{ form.errors.declaration || consentError }}
                </span>

                <div class="button-row split-aligned">
                  <button type="button" class="btn-action prev-btn" @click="prevStep">
                    <Icon name="arrow-left" size="16" />
                    <span>Back to Documents</span>
                  </button>
                  <button
                    type="submit"
                    class="btn-action submit-app-btn"
                    :disabled="form.processing"
                  >
                    <Icon v-if="!form.processing" name="check-circle" size="18" />
                    <span v-else class="btn-spinner" />
                    <span>{{ form.processing ? 'Submitting Application...' : 'Submit Admissions Application' }}</span>
                  </button>
                </div>
              </fieldset>
            </form>
          </div>

          <!-- Right Column: Sticky Sidebar -->
          <aside class="sidebar-container">
            <!-- Selected Course Card -->
            <div class="sidebar-card course-summary-card">
              <div class="sb-card-badge">
                {{ form.programs.length > 1 ? `Selected Tracks (${form.programs.length})` : 'Selected Track' }}
              </div>
              <template v-if="form.programs.length > 1">
                <div class="sb-multi-courses-list">
                  <div
                    v-for="progObj in selectedProgramsObjs"
                    :key="progObj.id || progObj.name"
                    class="sb-multi-course-item"
                  >
                    <div class="sb-multi-course-head">
                      <span class="sb-multi-course-name">{{ progObj.name }}</span>
                      <span v-if="progObj.is_at_capacity" class="sb-waitlist-badge">Waitlist</span>
                    </div>
                    <div class="sb-multi-course-meta">
                      <span>{{ progObj.duration || '8-12 Weeks' }}</span>
                      <span v-if="progObj.tuition_fee">&middot; ${{ Number(progObj.tuition_fee).toLocaleString() }}</span>
                    </div>
                  </div>
                </div>
              </template>
              <template v-else>
                <h3 class="sb-card-title">{{ selectedProgramObj?.name || 'Practical Technology Course' }}</h3>
                <p class="sb-card-sub">{{ selectedProgramObj?.tagline || 'Intensive short course with hands-on lab projects.' }}</p>
              </template>

              <div class="sb-specs-list" style="margin-top: 0.9rem;">
                <div class="spec-row">
                  <span class="spec-label"><Icon name="calendar" size="14" /> Intake:</span>
                  <span class="spec-val">{{ form.cohort ? form.cohort.split('—')[0].trim() : 'Next Intake' }}</span>
                </div>
                <div class="spec-row">
                  <span class="spec-label"><Icon name="clock" size="14" /> Duration:</span>
                  <span class="spec-val">{{ selectedProgramObj?.duration || '10-12 Weeks' }}</span>
                </div>
                <div class="spec-row">
                  <span class="spec-label"><Icon name="map-pin" size="14" /> Lab Campus:</span>
                  <span class="spec-val">Paynesville, Liberia</span>
                </div>
                <div class="spec-row">
                  <span class="spec-label"><Icon name="monitor" size="14" /> Workstation:</span>
                  <span class="spec-val">Dedicated PC Seat</span>
                </div>
                <div class="spec-row">
                  <span class="spec-label"><Icon name="award" size="14" /> Credential:</span>
                  <span class="spec-val">SmartEdge Certificate</span>
                </div>
              </div>
            </div>

            <!-- Admissions Process Timeline -->
            <div class="sidebar-card timeline-card">
              <h4 class="timeline-title">
                <Icon name="compass" size="16" />
                Admissions Process
              </h4>
              <ol class="admissions-steps">
                <li class="adm-step-item">
                  <span class="step-num">1</span>
                  <div>
                    <strong class="adm-step-heading">Online Application</strong>
                    <p class="adm-step-text">Admissions committee reviews your profile within 48 hours.</p>
                  </div>
                </li>
                <li class="adm-step-item">
                  <span class="step-num">2</span>
                  <div>
                    <strong class="adm-step-heading">Lab Seat Placement</strong>
                    <p class="adm-step-text">Advising team confirms shift timing and workstation allocation.</p>
                  </div>
                </li>
                <li class="adm-step-item">
                  <span class="step-num">3</span>
                  <div>
                    <strong class="adm-step-heading">Clearance &amp; ID Badge</strong>
                    <p class="adm-step-text">Tuition clearance completed and official student portal ID issued.</p>
                  </div>
                </li>
              </ol>
            </div>

            <!-- Admissions Assistance Card -->
            <div class="sidebar-card contact-card">
              <h4 class="contact-card-title">
                <Icon name="phone" size="16" />
                Admissions Support
              </h4>
              <p class="contact-desc">
                Need help completing your application or prefer in-person registration? Visit our campus or reach our advising team:
              </p>
              <div class="contact-details">
                <div class="c-detail-item">
                  <Icon name="phone" size="14" />
                  <span>+231 770 000 300 / +231 880 000 300</span>
                </div>
                <div class="c-detail-item">
                  <Icon name="mail" size="14" />
                  <span>admissions@smartedgetech-academy.net</span>
                </div>
                <div class="c-detail-item">
                  <Icon name="map-pin" size="14" />
                  <span>Paynesville Commercial Center, Monrovia Bypass, Liberia</span>
                </div>
                <div class="c-detail-item">
                  <Icon name="clock" size="14" />
                  <span>Mon &ndash; Fri: 8:30 AM &ndash; 5:00 PM GMT</span>
                </div>
              </div>

              <div class="sb-tracker-cta">
                <Link href="/admissions/status" class="tracker-btn">
                  Track Application Status &rarr;
                </Link>
              </div>
            </div>
          </aside>
        </div>
      </template>
    </div>
  </main>
</PublicLayout>
</template>

<style scoped>
/* Hero Header */
.app-hero {
  background: linear-gradient(135deg, #071527 0%, #0d223d 60%, #152d4e 100%);
  color: #ffffff;
  padding: 3rem 1.5rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.app-hero-container {
  max-width: 1200px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 2rem;
  flex-wrap: wrap;
}

.app-hero-content {
  max-width: 680px;
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(242, 145, 43, 0.15);
  border: 1px solid rgba(242, 145, 43, 0.3);
  color: #fed7aa;
  font-size: 0.8rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  padding: 0.35rem 0.85rem;
  border-radius: 20px;
  margin-bottom: 1rem;
}

.badge-dot {
  width: 7px;
  height: 7px;
  background: #f2912b;
  border-radius: 50%;
}

.hero-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 2.35rem;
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

.hero-action-box {
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 16px;
  padding: 1.25rem 1.5rem;
  backdrop-filter: blur(8px);
  min-width: 260px;
}

.hero-status-tag {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: #34d399;
  font-size: 0.82rem;
  font-weight: 700;
  margin-bottom: 0.5rem;
}

.hero-subtext {
  font-size: 0.84rem;
  color: rgba(255, 255, 255, 0.7);
  margin-bottom: 0.75rem;
}

.hero-link-btn {
  display: inline-block;
  background: #ffffff;
  color: #071527;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.85rem;
  font-weight: 700;
  padding: 0.5rem 1rem;
  border-radius: 8px;
  text-decoration: none;
  transition: all 0.2s ease;
}

.hero-link-btn:hover {
  background: #f2912b;
  color: #ffffff;
}

/* Main Content */
.app-main {
  background: #f8fafc;
  padding: 2.5rem 1.5rem 5rem;
  min-height: 700px;
}

.app-shell {
  max-width: 1200px;
  margin: 0 auto;
}

/* Submission Success Card */
.app-success-card {
  background: #ffffff;
  border: 2px solid #bbf7d0;
  border-radius: 20px;
  padding: 3.5rem 2rem;
  text-align: center;
  box-shadow: 0 10px 30px rgba(16, 185, 129, 0.08);
  margin-bottom: 2rem;
}

.success-icon-badge {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  background: #ecfdf5;
  color: #10b981;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1.25rem;
  box-shadow: 0 0 0 8px rgba(16, 185, 129, 0.12);
}

.success-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.85rem;
  font-weight: 800;
  color: #065f46;
  margin-bottom: 0.5rem;
}

.success-desc {
  font-size: 1.05rem;
  color: #334155;
  max-width: 580px;
  margin: 0 auto 1.5rem;
  line-height: 1.6;
}

.success-ref-box {
  background: #f0fdf4;
  border: 1.5px dashed #86efac;
  border-radius: 14px;
  padding: 1.25rem;
  max-width: 440px;
  margin: 0 auto 2rem;
}

.ref-label {
  display: block;
  font-size: 0.78rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #047857;
  font-weight: 700;
  margin-bottom: 0.35rem;
}

.ref-code {
  font-family: 'JetBrains Mono', monospace;
  font-size: 1.5rem;
  font-weight: 800;
  color: #064e3b;
  letter-spacing: 0.08em;
  display: block;
}

.ref-hint {
  font-size: 0.8rem;
  color: #059669;
  margin: 0.5rem 0 0;
}

.success-actions {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 1rem;
  flex-wrap: wrap;
}

/* Stepper Navigation */
.stepper-nav {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #ffffff;
  padding: 1.25rem 2rem;
  border-radius: 18px;
  box-shadow: 0 4px 20px rgba(10, 25, 47, 0.04);
  margin-bottom: 2rem;
  border: 1px solid #e2e8f0;
  overflow-x: auto;
}

.stepper-item {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  cursor: pointer;
  user-select: none;
  transition: all 0.2s ease;
}

.step-indicator {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: #f1f5f9;
  color: #64748b;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 800;
  font-size: 0.95rem;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s ease;
}

.step-meta {
  display: flex;
  flex-direction: column;
}

.step-label {
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  font-weight: 700;
  color: #94a3b8;
}

.step-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.92rem;
  font-weight: 700;
  color: #334155;
  white-space: nowrap;
}

.stepper-item.active .step-indicator {
  background: #f2912b;
  color: #ffffff;
  box-shadow: 0 0 0 4px rgba(242, 145, 43, 0.2);
}

.stepper-item.active .step-title {
  color: #071527;
}

.stepper-item.completed .step-indicator {
  background: #10b981;
  color: #ffffff;
}

.stepper-line {
  flex: 1;
  height: 2px;
  background: #e2e8f0;
  margin: 0 1.25rem;
  min-width: 24px;
  transition: background 0.3s ease;
}

.stepper-line.filled {
  background: #10b981;
}

/* Step Error Banner */
.step-error-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  padding: 0.85rem 1.25rem;
  border-radius: 12px;
  font-size: 0.9rem;
  margin-bottom: 1.5rem;
  font-weight: 600;
}

/* 2-Column Grid */
.application-grid {
  display: grid;
  grid-template-columns: 1fr 340px;
  gap: 2rem;
  align-items: start;
}

/* Form Container */
.app-form-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 20px;
  box-shadow: 0 6px 24px rgba(10, 25, 47, 0.05);
  padding: 2.25rem;
}

.step-fieldset {
  border: none;
  padding: 0;
  margin: 0;
}

.step-legend {
  width: 100%;
  margin-bottom: 2rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid #f1f5f9;
}

.legend-badge {
  display: inline-block;
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #d97706;
  background: #fff7ed;
  border: 1px solid #fed7aa;
  padding: 0.2rem 0.6rem;
  border-radius: 12px;
  margin-bottom: 0.5rem;
}

.legend-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.45rem;
  font-weight: 800;
  color: #071527;
  letter-spacing: -0.02em;
  margin-bottom: 0.35rem;
}

.legend-sub {
  font-size: 0.88rem;
  color: #64748b;
  margin: 0;
  line-height: 1.5;
}

/* Form Fields */
.fields-grid {
  display: grid;
  gap: 1.25rem;
  margin-bottom: 1.25rem;
}

.fields-grid.two-col {
  grid-template-columns: repeat(2, 1fr);
}

.fields-grid.three-col {
  grid-template-columns: repeat(3, 1fr);
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.form-label {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.84rem;
  font-weight: 700;
  color: #1e293b;
}

.req {
  color: #ef4444;
}

.form-input,
.form-select,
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

.form-input:focus,
.form-select:focus,
.form-textarea:focus {
  border-color: #f2912b;
  box-shadow: 0 0 0 3px rgba(242, 145, 43, 0.15);
}

.form-input.is-invalid {
  border-color: #ef4444;
  background: #fffafa;
}

.form-error {
  font-size: 0.78rem;
  color: #dc2626;
  font-weight: 600;
}

.form-hint {
  font-size: 0.76rem;
  color: #64748b;
  line-height: 1.35;
}

/* Multi-Course Picker & Cards Grid */
.courses-picker-section {
  margin-top: 1.25rem;
  margin-bottom: 1.5rem;
}

.course-selection-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 0.75rem;
  flex-wrap: wrap;
}

.selection-meta {
  flex: 1;
  min-width: 220px;
}

.selected-counter-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 0.35rem 0.75rem;
  border-radius: 999px;
  font-size: 0.8rem;
  font-weight: 700;
  background: #f1f5f9;
  color: #64748b;
  border: 1px solid #e2e8f0;
  transition: all 0.2s ease;
}

.selected-counter-badge.has-selection {
  background: #ecfdf5;
  color: #047857;
  border-color: #a7f3d0;
}

.selected-courses-summary {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  padding: 0.75rem 1rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  margin-bottom: 1rem;
}

.summary-label {
  font-size: 0.76rem;
  font-weight: 800;
  color: #475569;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.summary-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.selected-course-chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 0.25rem 0.65rem;
  border-radius: 6px;
  font-size: 0.8rem;
  font-weight: 700;
  background: #fff7ed;
  color: #c2410c;
  border: 1px solid #fed7aa;
}

.chip-remove-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #fed7aa;
  color: #9a3412;
  border: none;
  cursor: pointer;
  padding: 0;
  transition: background 0.15s ease;
}

.chip-remove-btn:hover:not(:disabled) {
  background: #fdba74;
  color: #7c2d12;
}

.chip-remove-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.courses-selection-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 1rem;
}

.course-select-card {
  display: flex;
  align-items: flex-start;
  gap: 0.85rem;
  padding: 1rem 1.15rem;
  border-radius: 14px;
  border: 2px solid #e2e8f0;
  background: #ffffff;
  cursor: pointer;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  user-select: none;
  position: relative;
}

.course-select-card:hover {
  border-color: #cbd5e1;
  background: #f8fafc;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
}

.course-select-card.is-selected {
  border-color: #f2912b;
  background: #fffbf6;
  box-shadow: 0 6px 16px rgba(242, 145, 43, 0.14);
  transform: translateY(-2px);
}

.course-select-card.is-at-capacity {
  border-style: dashed;
}

.course-select-card.is-selected.is-at-capacity {
  border-style: solid;
  border-color: #d97706;
  background: #fffdf5;
}

.card-checkbox-circle {
  width: 22px;
  height: 22px;
  border-radius: 6px;
  border: 2px solid #cbd5e1;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 2px;
  transition: all 0.15s;
  color: #ffffff;
  background: #ffffff;
}

.course-select-card.is-selected .card-checkbox-circle {
  background: #f2912b;
  border-color: #f2912b;
}

.card-body {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.card-top-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
}

.card-cat-badge {
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  color: #d97706;
  letter-spacing: 0.03em;
}

.card-capacity-badge {
  font-size: 0.68rem;
  font-weight: 700;
  border-radius: 999px;
  padding: 0.15rem 0.5rem;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.card-capacity-badge.open {
  background: #ecfdf5;
  color: #047857;
}

.card-capacity-badge.waitlist {
  background: #fef3c7;
  color: #b45309;
}

.card-course-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.96rem;
  font-weight: 750;
  color: #0f172a;
  margin: 0;
  line-height: 1.3;
}

.card-course-desc {
  font-size: 0.78rem;
  color: #64748b;
  line-height: 1.4;
  margin: 0;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.card-footer-meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.75rem;
  color: #64748b;
  margin-top: 0.35rem;
  padding-top: 0.4rem;
  border-top: 1px dashed #f1f5f9;
}

.card-footer-meta .tuition {
  font-weight: 700;
  color: #0f172a;
}

/* Review Step Multi-Course Summary */
.s-value-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  justify-content: flex-end;
}

.review-course-pill {
  background: #fff7ed;
  border: 1px solid #fed7aa;
  color: #c2410c;
  padding: 0.2rem 0.55rem;
  border-radius: 6px;
  font-size: 0.78rem;
  font-weight: 700;
}

/* Sidebar Multi-Courses List */
.sb-multi-courses-list {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  margin-bottom: 0.6rem;
}

.sb-multi-course-item {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 0.65rem 0.8rem;
}

.sb-multi-course-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
}

.sb-multi-course-name {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.88rem;
  font-weight: 750;
  color: #0f172a;
}

.sb-waitlist-badge {
  background: #fef3c7;
  color: #b45309;
  font-size: 0.65rem;
  font-weight: 800;
  text-transform: uppercase;
  padding: 0.1rem 0.4rem;
  border-radius: 4px;
}

.sb-multi-course-meta {
  font-size: 0.75rem;
  color: #64748b;
  margin-top: 0.2rem;
}

/* Course Spotlight */
.course-spotlight {
  background: linear-gradient(135deg, rgba(242, 145, 43, 0.08) 0%, rgba(217, 119, 6, 0.02) 100%);
  border: 1px solid rgba(242, 145, 43, 0.25);
  border-radius: 14px;
  padding: 1.25rem;
  margin-bottom: 1.75rem;
}

.spotlight-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 0.5rem;
}

.spotlight-badge {
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  color: #d97706;
  letter-spacing: 0.04em;
}

.spotlight-name {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.15rem;
  font-weight: 800;
  color: #071527;
  margin: 0.2rem 0 0;
}

.spotlight-duration {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: #ffffff;
  border: 1px solid rgba(242, 145, 43, 0.3);
  color: #b45309;
  font-size: 0.78rem;
  font-weight: 700;
  padding: 0.25rem 0.65rem;
  border-radius: 20px;
  white-space: nowrap;
}

.spotlight-desc {
  font-size: 0.85rem;
  color: #475569;
  line-height: 1.45;
  margin-bottom: 0.75rem;
}

.spotlight-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.chip-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  color: #334155;
  font-size: 0.75rem;
  font-weight: 600;
  padding: 0.2rem 0.6rem;
  border-radius: 6px;
}

/* Preferred Shift Selection */
.shift-selection-section {
  margin-top: 1.25rem;
}

.shifts-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
}

.shift-card {
  border: 2px solid #e2e8f0;
  border-radius: 12px;
  padding: 1rem;
  cursor: pointer;
  background: #ffffff;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  transition: all 0.2s ease;
}

.shift-card:hover {
  border-color: #cbd5e1;
  background: #f8fafc;
}

.shift-card.selected {
  border-color: #f2912b;
  background: #fff7ed;
  box-shadow: 0 4px 12px rgba(242, 145, 43, 0.15);
}

.shift-icon-box {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.shift-icon-box.morning {
  background: #fef3c7;
  color: #d97706;
}

.shift-icon-box.afternoon {
  background: #e0f2fe;
  color: #0284c7;
}

.shift-icon-box.weekend {
  background: #f3e8ff;
  color: #7c3aed;
}

.shift-details {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.shift-name {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 700;
  font-size: 0.9rem;
  color: #071527;
}

.shift-hours {
  font-size: 0.78rem;
  font-weight: 600;
  color: #334155;
}

.shift-days {
  font-size: 0.74rem;
  color: #64748b;
}

/* Upload Cards */
.upload-section {
  margin-top: 1.5rem;
}

.upload-section-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.95rem;
  font-weight: 700;
  color: #071527;
  margin-bottom: 0.25rem;
}

.uploads-grid {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.upload-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  border: 2px dashed #cbd5e1;
  border-radius: 14px;
  padding: 1rem 1.25rem;
  background: #f8fafc;
  cursor: pointer;
  transition: all 0.2s ease;
}

.upload-card:hover {
  border-color: #f2912b;
  background: #fffbf6;
}

.upload-card.file-attached {
  border-style: solid;
  border-color: #10b981;
  background: #f0fdf4;
}

.upload-icon-circle {
  flex-shrink: 0;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #64748b;
}

.upload-card.file-attached .upload-icon-circle {
  border-color: #10b981;
  color: #10b981;
  background: #ffffff;
}

.upload-meta {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.upload-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 700;
  font-size: 0.88rem;
  color: #1e293b;
}

.upload-desc {
  font-size: 0.78rem;
  color: #64748b;
}

.upload-file-info {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.8rem;
}

.file-name {
  font-weight: 600;
  color: #065f46;
  max-width: 220px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.file-size {
  color: #047857;
  font-size: 0.75rem;
}

.change-file-btn {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #475569;
  font-size: 0.75rem;
  font-weight: 600;
  padding: 0.35rem 0.75rem;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.change-file-btn:hover {
  border-color: #f2912b;
  color: #f2912b;
}

/* Review Summary Card */
.review-summary-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 1.25rem;
}

.summary-head {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 0.85rem;
}

.text-emerald {
  color: #10b981;
}

.summary-heading {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1rem;
  font-weight: 700;
  color: #071527;
  margin: 0;
}

.summary-grid {
  display: grid;
  gap: 0.6rem;
}

.summary-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.85rem;
  padding-bottom: 0.4rem;
  border-bottom: 1px dashed #e2e8f0;
}

.summary-item.highlight {
  font-weight: 700;
  color: #071527;
}

.s-label {
  color: #64748b;
  font-weight: 600;
}

.s-value {
  color: #0f172a;
  text-align: right;
}

/* Declaration Box */
.declaration-box {
  background: #f0fdf4;
  border: 1.5px solid #bbf7d0;
  border-radius: 14px;
  padding: 1.25rem;
  margin: 1.5rem 0 1rem;
  transition: all 0.2s ease;
}

.declaration-box.is-checked {
  background: #ecfdf5;
  border-color: #10b981;
}

.declaration-label {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  cursor: pointer;
}

.declaration-checkbox {
  width: 18px;
  height: 18px;
  accent-color: #10b981;
  margin-top: 3px;
  flex-shrink: 0;
  cursor: pointer;
}

.declaration-text {
  font-size: 0.85rem;
  line-height: 1.5;
  color: #1e293b;
}

.decl-title {
  display: block;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 700;
  color: #065f46;
  margin-bottom: 0.25rem;
}

.decl-p {
  margin: 0;
  color: #334155;
  font-size: 0.82rem;
}

/* Button Navigation Row */
.button-row {
  margin-top: 2rem;
  padding-top: 1.25rem;
  border-top: 1px solid #f1f5f9;
  display: flex;
  gap: 1rem;
}

.button-row.end-aligned {
  justify-content: flex-end;
}

.button-row.split-aligned {
  justify-content: space-between;
}

.btn-action {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.92rem;
  font-weight: 700;
  padding: 0.75rem 1.5rem;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.2s ease;
  border: none;
}

.prev-btn {
  background: #f1f5f9;
  color: #334155;
}

.prev-btn:hover {
  background: #e2e8f0;
  color: #0f172a;
}

.next-btn {
  background: #071527;
  color: #ffffff;
}

.next-btn:hover {
  background: #0f284a;
  transform: translateX(2px);
}

.submit-app-btn {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  color: #ffffff;
  box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35);
}

.submit-app-btn:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 6px 20px rgba(16, 185, 129, 0.45);
}

.submit-app-btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.btn-spinner {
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

/* Sidebar Styles */
.sidebar-container {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  position: sticky;
  top: 90px;
}

.sidebar-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  padding: 1.5rem;
  box-shadow: 0 4px 16px rgba(10, 25, 47, 0.04);
}

.course-summary-card {
  background: linear-gradient(145deg, #ffffff 0%, #fdfbf7 100%);
  border-top: 4px solid #f2912b;
}

.sb-card-badge {
  display: inline-block;
  font-size: 0.7rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #d97706;
  margin-bottom: 0.4rem;
}

.sb-card-title {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.15rem;
  font-weight: 800;
  color: #071527;
  margin-bottom: 0.3rem;
  line-height: 1.3;
}

.sb-card-sub {
  font-size: 0.82rem;
  color: #64748b;
  margin-bottom: 1rem;
  line-height: 1.4;
}

.sb-specs-list {
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
  border-top: 1px solid #f1f5f9;
  padding-top: 0.85rem;
}

.spec-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.82rem;
}

.spec-label {
  display: flex;
  align-items: center;
  gap: 5px;
  color: #64748b;
}

.spec-val {
  font-weight: 700;
  color: #1e293b;
}

/* Admissions Timeline Card */
.timeline-title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.95rem;
  font-weight: 800;
  color: #071527;
  margin-bottom: 1rem;
}

.admissions-steps {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.adm-step-item {
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
}

.step-num {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: #f1f5f9;
  color: #071527;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 800;
  font-size: 0.75rem;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 2px;
}

.adm-step-heading {
  display: block;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.84rem;
  font-weight: 700;
  color: #1e293b;
}

.adm-step-text {
  font-size: 0.76rem;
  color: #64748b;
  margin: 0.15rem 0 0;
  line-height: 1.4;
}

/* Contact Card */
.contact-card-title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.95rem;
  font-weight: 800;
  color: #071527;
  margin-bottom: 0.5rem;
}

.contact-desc {
  font-size: 0.8rem;
  color: #64748b;
  line-height: 1.45;
  margin-bottom: 0.85rem;
}

.contact-details {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  margin-bottom: 1.25rem;
}

.c-detail-item {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  font-size: 0.78rem;
  color: #334155;
  line-height: 1.35;
}

.c-detail-item :deep(svg) {
  flex-shrink: 0;
  color: #f2912b;
  margin-top: 2px;
}

.sb-tracker-cta {
  border-top: 1px solid #f1f5f9;
  padding-top: 1rem;
}

.tracker-btn {
  display: block;
  text-align: center;
  background: #f8fafc;
  border: 1px solid #cbd5e1;
  color: #0284c7;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.82rem;
  font-weight: 700;
  padding: 0.5rem 0.75rem;
  border-radius: 8px;
  text-decoration: none;
  transition: all 0.2s ease;
}

.tracker-btn:hover {
  background: #0284c7;
  color: #ffffff;
  border-color: #0284c7;
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

/* Responsive */
@media (max-width: 1024px) {
  .application-grid {
    grid-template-columns: 1fr;
  }

  .sidebar-container {
    position: static;
  }
}

@media (max-width: 768px) {
  .hero-title {
    font-size: 1.85rem;
  }

  .app-hero-container {
    flex-direction: column;
    align-items: flex-start;
  }

  .stepper-nav {
    padding: 1rem;
  }

  .step-meta {
    display: none;
  }

  .stepper-line {
    margin: 0 0.5rem;
  }

  .app-form-card {
    padding: 1.5rem 1.25rem;
  }

  .fields-grid.two-col,
  .fields-grid.three-col,
  .shifts-grid {
    grid-template-columns: 1fr;
  }
}

.waitlist-banner-notice {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  background: #fef3c7;
  border: 1px solid #fde68a;
  border-radius: 12px;
  padding: 0.85rem 1rem;
  margin-top: 1rem;
  color: #92400e;
  line-height: 1.45;
}

@media (max-width: 540px) {
  .button-row {
    flex-direction: column-reverse;
  }
  .button-row .btn-action {
    width: 100%;
    justify-content: center;
  }
}
</style>
