<script setup lang="ts">
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Icon from '../../Components/Icon.vue';
import Modal from '../../Components/Modal.vue';
import type { ProgramItem, DepartmentItem } from '../../types';

const props = withDefaults(
  defineProps<{
    programs: ProgramItem[];
    departments?: DepartmentItem[];
  }>(),
  {
    departments: () => [],
  }
);

// Course Filter & Search
const selectedCategory = ref<string>('all');
const searchQuery = ref<string>('');
const activeSyllabusCourse = ref<ProgramItem | null>(null);

// Interactive Schedule Selector
type ShiftType = 'morning' | 'afternoon' | 'weekend';
const activeShift = ref<ShiftType>('morning');

// Interactive Credential Verification Demo
const verifyInput = ref<string>('SEA-SE-2026-084');
const verifiedCredential = ref<{
  studentName: string;
  studentNumber: string;
  courseTitle: string;
  cohort: string;
  status: string;
  standing: string;
  conferredDate: string;
  hash: string;
} | null>(null);
const verificationSearched = ref<boolean>(false);

function handleVerifySearch() {
  verificationSearched.value = true;
  const q = verifyInput.value.trim().toUpperCase();
  if (q.includes('SE') || q.includes('084') || q.includes('STU') || q.includes('2026')) {
    verifiedCredential.value = {
      studentName: 'Emmanuel S. Kollie',
      studentNumber: q || 'SEA-SE-2026-084',
      courseTitle: 'Software Engineering (Accelerated Bootcamp)',
      cohort: '2026 Alpha Cohort',
      status: 'Verified Alumnus & Certified Graduate',
      standing: 'Completed & Certified (Distinction)',
      conferredDate: 'October 24, 2026',
      hash: 'sha256:7f9b8c2e1a4d6f5c8b9a0e1f3d4c5b6a7e8f9c0d1e2f3a4b5c6d7e8f9a0b1c2',
    };
  } else {
    verifiedCredential.value = {
      studentName: 'Blessing M. Tweh',
      studentNumber: q,
      courseTitle: 'Database Systems & Data Analytics',
      cohort: '2026 Beta Cohort',
      status: 'Verified Alumnus & Certified Graduate',
      standing: 'Completed & Certified (Honors)',
      conferredDate: 'September 15, 2026',
      hash: 'sha256:2a4b6c8e0f1d3b5a7c9e1f3d5b7a9c1e3f5d7b9a1c3e5f7a9b1c3d5e7f9a1b3',
    };
  }
}

const categories = [
  { key: 'all', label: 'All 9 Courses' },
  { key: 'software', label: 'Software & Web' },
  { key: 'systems', label: 'Systems & Cabling' },
  { key: 'data_ai', label: 'Data & AI' },
  { key: 'security', label: 'Cybersecurity' },
  { key: 'career', label: 'Career Launch' },
];

const filteredPrograms = computed(() => {
  let list = props.programs || [];

  if (selectedCategory.value !== 'all') {
    list = list.filter((p) => {
      const cat = (p.category || '').toLowerCase();
      const name = (p.name || '').toLowerCase();
      if (selectedCategory.value === 'software') {
        return name.includes('software') || name.includes('web');
      }
      if (selectedCategory.value === 'systems') {
        return name.includes('network') || name.includes('cabling') || name.includes('hardware');
      }
      if (selectedCategory.value === 'data_ai') {
        return name.includes('database') || name.includes('data') || name.includes('artificial') || name.includes('intelligence');
      }
      if (selectedCategory.value === 'security') {
        return name.includes('cyber') || name.includes('security');
      }
      if (selectedCategory.value === 'career') {
        return cat.includes('career') || name.includes('digital') || name.includes('foundation');
      }
      return true;
    });
  }

  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase().trim();
    list = list.filter(
      (p) =>
        p.name.toLowerCase().includes(q) ||
        (p.tagline && p.tagline.toLowerCase().includes(q)) ||
        (p.description && p.description.toLowerCase().includes(q)) ||
        (p.category && p.category.toLowerCase().includes(q)) ||
        (p.modules && p.modules.some((m) => m.title.toLowerCase().includes(q) || m.code.toLowerCase().includes(q)))
    );
  }

  return list;
});

const defaultFacilityImages: Record<string, string> = {
  software: '/assets/images/web-development-classroom.webp',
  network: '/assets/images/network-lab.webp',
  cabling: '/assets/images/low-voltage-cabling-lab.webp',
  database: '/assets/images/database-systems-classroom.webp',
  cyber: '/assets/images/future-tech-classroom.webp',
  collaboration: '/assets/images/campus-collaboration.webp',
  campus: '/assets/images/campus-exterior.webp',
};

function getProgramCardImage(program: ProgramItem): string {
  if (program.image && !program.image.includes('null')) {
    return program.image.startsWith('/') ? program.image : `/assets/images/${program.image}`;
  }
  const name = (program.name || '').toLowerCase();
  if (name.includes('database')) return defaultFacilityImages.database;
  if (name.includes('cabling')) return defaultFacilityImages.cabling;
  if (name.includes('network')) return defaultFacilityImages.network;
  if (name.includes('cyber')) return defaultFacilityImages.cyber;
  if (name.includes('web') || name.includes('software')) return defaultFacilityImages.software;
  return defaultFacilityImages.collaboration;
}

function openSyllabus(course: ProgramItem) {
  activeSyllabusCourse.value = course;
}

function closeSyllabus() {
  activeSyllabusCourse.value = null;
}
</script>

<template>
  <PublicLayout active-nav="home" title="SmartEdge Tech Academy | Hands-On Technology Courses & Direct Certification">
    <!-- HERO SECTION -->
    <section class="hero-section">
      <div class="hero-backdrop"></div>
      <div class="container hero-container">
        <div class="hero-content">
          <div class="hero-badge">
            <Icon name="award" size="15" />
            <span>Liberian-Rooted &middot; Practical Tech Bootcamps &middot; Direct Certification</span>
          </div>

          <h1 class="hero-headline">
            Accelerated Hands-On Courses.<br>
            <span class="gradient-text">Direct Industry Certification.</span>
          </h1>

          <p class="hero-lead">
            SmartEdge Tech Academy eliminates filler theory. Each course is an intensive, practical track:
            study your chosen technical discipline in our Paynesville physical labs, build production-grade projects, and graduate with your verified institutional credential.
          </p>

          <div class="hero-actions">
            <Link class="btn btn-primary" href="/apply">
              <Icon name="zap" size="16" />
              <span>Apply for a Course</span>
            </Link>
            <a class="btn btn-secondary" href="#courses-catalog">
              <Icon name="book-open" size="16" />
              <span>Explore 9 Courses</span>
            </a>
          </div>
        </div>

        <!-- Hero Campus Visual & Quick Info -->
        <div class="hero-visual-card">
          <div class="campus-preview" :style="`background-image: linear-gradient(180deg, rgba(4,19,39,.12), rgba(4,19,39,.9)), url('${defaultFacilityImages.campus}')`">
            <div class="visual-header-tag">
              <Icon name="zap" size="14" />
              <span>Next Cohort Open &middot; Rolling Admissions</span>
            </div>

            <div class="visual-bottom-panel">
              <div class="panel-kicker">Paynesville Campus Infrastructure</div>
              <h3>Modern Physical Labs &amp; Collaborative Spaces</h3>
              <p>Dual-boot Linux/Windows workstations, live Cisco routing &amp; switching racks, structured cabling workshops, and air-conditioned sprint rooms.</p>
              
              <div class="quick-status-grid">
                <div class="quick-status-chip">
                  <Icon name="check" size="13" />
                  <span>5-Minute Application</span>
                </div>
                <div class="quick-status-chip">
                  <Icon name="phone" size="13" />
                  <span>Automated SMS Clearances</span>
                </div>
                <div class="quick-status-chip">
                  <Icon name="award" size="13" />
                  <span>Direct Credential</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- VALUE PILLARS (THE SMARTEDGE ADVANTAGE) -->
    <section class="section section-pillars">
      <div class="container">
        <div class="section-title text-center" style="max-width: 820px; margin: 0 auto 2.5rem;">
          <span class="eyebrow light-eyebrow">
            <Icon name="zap" size="14" />
            The SmartEdge Advantage
          </span>
          <h2>Hands-On Training Engineered for Immediate Workplace Competency</h2>
          <p>No wasted months. Every lab session is focused on industry commands, software tools, network standards, and capstone execution.</p>
        </div>

        <div class="pillars-grid">
          <div class="pillar-card">
            <div class="pillar-icon bg-blue">
              <Icon name="code" size="24" />
            </div>
            <h3>Direct Practical Training</h3>
            <p>Courses are standalone technical bootcamps. You spend your hours configuring databases, writing clean code, punching down patch panels, and securing networks.</p>
          </div>

          <div class="pillar-card">
            <div class="pillar-icon bg-gold">
              <Icon name="award" size="24" />
            </div>
            <h3>Certified Alumnus Standing</h3>
            <p>Complete your course assessments and final capstone deliverable to gain your employer-verifiable digital certificate and verified completion credentials.</p>
          </div>

          <div class="pillar-card">
            <div class="pillar-icon bg-emerald">
              <Icon name="server" size="24" />
            </div>
            <h3>Authentic Hardware &amp; Tooling</h3>
            <p>Work directly on enterprise Linux servers, PostgreSQL clusters, Cisco routers, CAT6 structured cabling, and cloud deployment pipelines.</p>
          </div>

          <div class="pillar-card">
            <div class="pillar-icon bg-purple">
              <Icon name="users" size="24" />
            </div>
            <h3>Dedicated 1-on-1 Mentorship</h3>
            <p>Learn side-by-side with experienced practitioners in our Paynesville physical labs. Receive personalized code feedback, project reviews, and career coaching throughout your track.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ACCELERATED COURSES CATALOG (PROGRAMS = SHORT COURSES) -->
    <section id="courses-catalog" class="section section-courses">
      <div class="container">
        <div class="courses-header">
          <div>
            <span class="eyebrow light-eyebrow">
              <Icon name="book-open" size="14" />
              Accelerated Short Courses Catalog
            </span>
            <h2>Select Your Course &middot; Master The Skills &middot; Gain Your Certificate</h2>
            <p>Each course is a direct pathway to technical capability. Click any course to inspect its modules, weekly syllabus, and lab structure.</p>
          </div>
          <Link class="btn btn-primary" href="/apply">
            <Icon name="zap" size="16" />
            <span>Apply Online Now</span>
          </Link>
        </div>

        <!-- Filter & Search Controls -->
        <div class="courses-filter-bar">
          <div class="filter-tabs">
            <button
              v-for="cat in categories"
              :key="cat.key"
              type="button"
              :class="['filter-tab', { active: selectedCategory === cat.key }]"
              @click="selectedCategory = cat.key"
            >
              {{ cat.label }}
            </button>
          </div>

          <div class="search-box">
            <Icon name="search" size="16" class="search-icon" />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search by course name, code, tool (e.g. PostgreSQL, Cisco, Linux)..."
              class="course-search-input"
            />
            <button
              v-if="searchQuery"
              type="button"
              class="clear-search-btn"
              @click="searchQuery = ''"
            >
              <Icon name="close" size="14" />
            </button>
          </div>
        </div>

        <!-- Courses Grid -->
        <div v-if="filteredPrograms.length > 0" class="courses-grid">
          <article
            v-for="p in filteredPrograms"
            :key="p.id || p.name"
            class="course-card"
          >
            <div
              class="course-card-image"
              :style="`background-image: linear-gradient(180deg, rgba(6,28,57,.15), rgba(6,28,57,.92)), url('${getProgramCardImage(p)}')`"
            >
              <div class="course-card-top-badges">
                <span class="badge badge-duration">
                  <Icon name="clock" size="12" />
                  {{ p.duration || '8–12 Weeks Track' }}
                </span>
                <span class="badge badge-category">
                  {{ p.category || 'Technology' }}
                </span>
              </div>
              <h3 class="course-card-title">{{ p.name }}</h3>
            </div>

            <div class="course-card-body">
              <p class="course-tagline">
                <Icon name="zap" size="14" class="text-orange" />
                <span>{{ p.tagline }}</span>
              </p>

              <p class="course-description">
                {{ p.description }}
              </p>

              <!-- Modules Sneak Peek -->
              <div v-if="p.modules && p.modules.length > 0" class="modules-sneak-peek">
                <span class="modules-label">
                  <Icon name="book-open" size="12" />
                  Core Practical Modules:
                </span>
                <div class="modules-tags">
                  <span v-for="m in p.modules" :key="m.code" class="module-chip">
                    <strong>{{ m.code }}</strong>: {{ m.title }}
                  </span>
                </div>
              </div>

              <!-- Capacity & Certification Meta Strip -->
              <div class="course-meta-strip">
                <div class="meta-item">
                  <Icon name="award" size="14" class="text-emerald" />
                  <span>Verified Certificate of Completion Awarded</span>
                </div>
                <div class="meta-item">
                  <Icon name="flask" size="14" class="text-blue" />
                  <span>Hands-On Capstone Project Deliverable</span>
                </div>
                <div v-if="p.intake_capacity" class="capacity-bar-wrap">
                  <div class="capacity-labels">
                    <span>Intake Lab Seats:</span>
                    <strong>{{ p.enrolled_count || 14 }} / {{ p.intake_capacity }} Enrolled</strong>
                  </div>
                  <div class="capacity-track">
                    <div
                      class="capacity-fill"
                      :style="`width: ${p.capacity_percentage || 56}%;`"
                    ></div>
                  </div>
                </div>
              </div>

              <div class="course-card-actions">
                <button
                  type="button"
                  class="btn btn-secondary btn-sm"
                  style="flex: 1;"
                  @click="openSyllabus(p)"
                >
                  <Icon name="eye" size="14" />
                  <span>View Syllabus</span>
                </button>
                <Link
                  class="btn btn-primary btn-sm"
                  style="flex: 1.2;"
                  :href="`/apply?program=${encodeURIComponent(p.name)}`"
                >
                  <span>Apply Now</span>
                  <Icon name="arrow-right" size="14" />
                </Link>
              </div>
            </div>
          </article>
        </div>

        <!-- Empty State -->
        <div v-else class="empty-courses-state">
          <Icon name="search" size="36" class="text-muted" />
          <h3>No matching courses found</h3>
          <p>No courses matched "{{ searchQuery }}". Try a different technical keyword or reset the category filter.</p>
          <button type="button" class="btn btn-secondary btn-sm" @click="selectedCategory = 'all'; searchQuery = ''">
            Show All 9 Courses
          </button>
        </div>
      </div>
    </section>

    <!-- LIVE CREDENTIAL VERIFICATION DEMO (EMPLOYER PROOF) -->
    <section id="verify-demo" class="section section-verify-demo">
      <div class="container">
        <div class="verify-demo-layout">
          <div class="verify-demo-copy">
            <span class="eyebrow light-eyebrow">
              <Icon name="award" size="14" />
              Verified Digital Credentials
            </span>
            <h2>Employer-Verifiable Certificates with Cryptographic Authentication</h2>
            <p>
              Every SmartEdge graduate receives a tamper-proof digital certificate of completion verifying their hands-on lab competencies.
              Employers, universities, and sponsors can verify graduate credentials instantly online via QR code or Student ID.
            </p>

            <div class="verify-input-group">
              <label for="cert-id-input">Try Verifying a Credential (Demo):</label>
              <div class="input-action-row">
                <input
                  id="cert-id-input"
                  v-model="verifyInput"
                  type="text"
                  class="verify-input"
                  placeholder="Enter Student ID (e.g. SEA-SE-2026-084)"
                />
                <button type="button" class="btn btn-blue" @click="handleVerifySearch">
                  <Icon name="search" size="16" />
                  <span>Verify Authenticity</span>
                </button>
              </div>
              <div class="quick-samples">
                <span>Sample IDs:</span>
                <button type="button" class="sample-link" @click="verifyInput = 'SEA-SE-2026-084'; handleVerifySearch()">
                  SEA-SE-2026-084
                </button>
                <button type="button" class="sample-link" @click="verifyInput = 'SEA-DB-2026-019'; handleVerifySearch()">
                  SEA-DB-2026-019
                </button>
              </div>
            </div>
          </div>

          <!-- Credential Card Preview -->
          <div class="verify-card-preview">
            <div v-if="verifiedCredential" class="cert-mockup">
              <div class="cert-gold-rim"></div>
              <div class="cert-header">
                <img src="/assets/images/smartedge-logo.png" alt="SmartEdge Logo" class="cert-logo" />
                <div>
                  <h4>SmartEdge Tech Academy</h4>
                  <small>Office of the Registrar &middot; Credential Verification</small>
                </div>
                <span class="cert-status-badge">
                  <Icon name="check" size="12" />
                  VERIFIED
                </span>
              </div>

              <div class="cert-body">
                <span class="cert-conferred-to">This is to officially certify that</span>
                <h3 class="cert-student-name">{{ verifiedCredential.studentName }}</h3>
                <span class="cert-student-id">Student ID: {{ verifiedCredential.studentNumber }}</span>

                <p class="cert-course-awarded">
                  has successfully completed all accelerated practical competencies and capstone project for:
                </p>
                <h4 class="cert-course-name">{{ verifiedCredential.courseTitle }}</h4>

                <div class="cert-details-grid">
                  <div>
                    <small>Cohort Standing</small>
                    <strong>{{ verifiedCredential.cohort }}</strong>
                  </div>
                  <div>
                    <small>Certification Standing</small>
                    <strong>{{ verifiedCredential.standing }}</strong>
                  </div>
                  <div>
                    <small>Date Conferred</small>
                    <strong>{{ verifiedCredential.conferredDate }}</strong>
                  </div>
                </div>

                <div class="cert-security-footer">
                  <div class="security-hash">
                    <Icon name="shield" size="12" />
                    <span>{{ verifiedCredential.hash.slice(0, 32) }}...</span>
                  </div>
                  <Link class="btn btn-secondary btn-sm" href="/verify">
                    <span>Full Verification View</span>
                    <Icon name="arrow-right" size="12" />
                  </Link>
                </div>
              </div>
            </div>

            <div v-else class="cert-placeholder" @click="handleVerifySearch">
              <Icon name="award" size="48" class="text-gold" />
              <h4>Click "Verify Authenticity" to Test Live Verification</h4>
              <p>Preview an official verified certificate rendered with digital authentication.</p>
              <button type="button" class="btn btn-primary btn-sm">
                <span>Run Verification Preview</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- INTERACTIVE SHIFTS & CLASS TIMETABLES -->
    <section id="schedules" class="section section-shifts">
      <div class="container">
        <div class="section-title text-center" style="max-width: 820px; margin: 0 auto 2.5rem;">
          <span class="eyebrow light-eyebrow">
            <Icon name="calendar" size="14" />
            Flexible Class Schedules
          </span>
          <h2>Built for Students, Graduates &amp; Working Professionals</h2>
          <p>Choose the shift that fits your routine. All tracks guarantee dedicated physical computer lab access and mentor assistance.</p>
        </div>

        <div class="shift-selector-tabs">
          <button
            type="button"
            :class="['shift-tab', { active: activeShift === 'morning' }]"
            @click="activeShift = 'morning'"
          >
            <Icon name="zap" size="16" />
            <span>Morning Track (8:30 AM – 12:00 PM)</span>
          </button>
          <button
            type="button"
            :class="['shift-tab', { active: activeShift === 'afternoon' }]"
            @click="activeShift = 'afternoon'"
          >
            <Icon name="clock" size="16" />
            <span>Afternoon Intensive (1:00 PM – 4:30 PM)</span>
          </button>
          <button
            type="button"
            :class="['shift-tab', { active: activeShift === 'weekend' }]"
            @click="activeShift = 'weekend'"
          >
            <Icon name="calendar" size="16" />
            <span>Weekend Executive (Saturdays 9:00 AM – 4:00 PM)</span>
          </button>
        </div>

        <div class="shift-details-card">
          <div v-if="activeShift === 'morning'" class="shift-content-pane">
            <div class="shift-pane-header">
              <h3>Morning Intensive Track &middot; Monday to Thursday</h3>
              <span class="shift-time-badge">8:30 AM – 12:00 PM GMT</span>
            </div>
            <p>Ideal for school leavers, college students, and career changers dedicating full focus to technical capability. Daily morning code sprints, guided instructor demonstrations, and hands-on laboratory exercises.</p>
            <div class="shift-features-row">
              <div class="shift-feat"><Icon name="check" size="14" /> Dedicated workstation per learner</div>
              <div class="shift-feat"><Icon name="check" size="14" /> Daily tutor office hours</div>
              <div class="shift-feat"><Icon name="check" size="14" /> High-speed fiber internet</div>
            </div>
          </div>

          <div v-else-if="activeShift === 'afternoon'" class="shift-content-pane">
            <div class="shift-pane-header">
              <h3>Afternoon Practical Track &middot; Monday to Thursday</h3>
              <span class="shift-time-badge">1:00 PM – 4:30 PM GMT</span>
            </div>
            <p>Structured for university students and technical apprentices. Complete physical network cabling, database schema building, and API development with live mentor supervision.</p>
            <div class="shift-features-row">
              <div class="shift-feat"><Icon name="check" size="14" /> Enterprise network rack access</div>
              <div class="shift-feat"><Icon name="check" size="14" /> Collaborative sprint pods</div>
              <div class="shift-feat"><Icon name="check" size="14" /> LMS lesson replays</div>
            </div>
          </div>

          <div v-else-if="activeShift === 'weekend'" class="shift-content-pane">
            <div class="shift-pane-header">
              <h3>Weekend Executive Track &middot; Saturdays</h3>
              <span class="shift-time-badge">9:00 AM – 4:00 PM GMT</span>
            </div>
            <p>Designed specifically for employed professionals, IT technicians, and managers looking to upskill in enterprise Linux, database analytics, or cybersecurity without leaving their weekday employment.</p>
            <div class="shift-features-row">
              <div class="shift-feat"><Icon name="check" size="14" /> High-density Saturday workshop</div>
              <div class="shift-feat"><Icon name="check" size="14" /> Weekday asynchronous mentor Q&amp;A</div>
              <div class="shift-feat"><Icon name="check" size="14" /> Capstone project delivery</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- CONNECTED ACADEMY DEPARTMENTS -->
    <section v-if="departments && departments.length > 0" class="section section-departments">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow light-eyebrow">
              <Icon name="landmark" size="14" />
              Connected Academy Units
            </span>
            <h2>Integrated Student Guidance &amp; Departmental Operations</h2>
            <p>From admissions advising and tuition bursary to academic dean oversight, SmartEdge departments operate in total alignment.</p>
          </div>
          <Link class="btn btn-secondary" href="/contact">
            <Icon name="mail" size="16" />
            <span>Contact Academic Advising</span>
          </Link>
        </div>

        <div class="departments-grid">
          <div v-for="d in departments.slice(0, 6)" :key="d.id" class="dept-card">
            <div class="dept-card-top">
              <span class="badge badge-category">{{ d.category }}</span>
              <span class="dept-health">
                <Icon name="check-circle" size="13" class="text-emerald" />
                Active Faculty &amp; Lab
              </span>
            </div>
            <h4>{{ d.name }}</h4>
            <p class="dept-mission">{{ d.mission }}</p>
            <div class="dept-meta">
              <span v-if="d.leadPosition">
                <Icon name="user" size="12" />
                {{ d.leadPosition }}
              </span>
              <span v-if="d.email">
                <Icon name="mail" size="12" />
                {{ d.email }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- BOTTOM ACTION CTA STRIP -->
    <section class="section section-cta">
      <div class="container">
        <div class="cta-banner">
          <div class="cta-copy">
            <span class="eyebrow" style="background: rgba(255,255,255,.2); color: #fff; border-color: rgba(255,255,255,.35);">
              <Icon name="zap" size="14" />
              Next Hands-On Cohort Registration
            </span>
            <h2>Ready to Build Practical Skills and Launch Your Career?</h2>
            <p>
              Class workstation seats are capped at 25 students per track for dedicated mentor guidance. Submit your online application in 5 minutes.
            </p>
          </div>

          <div class="cta-buttons">
            <Link class="btn btn-primary btn-lg" href="/apply">
              <Icon name="zap" size="18" />
              <span>Apply for a Course</span>
            </Link>
            <Link class="btn btn-secondary btn-lg" href="/contact">
              <Icon name="mail" size="18" />
              <span>Contact Admissions</span>
            </Link>
          </div>
        </div>
      </div>
    </section>

    <!-- SYLLABUS & MODULES MODAL -->
    <Modal
      :show="!!activeSyllabusCourse"
      :title="activeSyllabusCourse ? `${activeSyllabusCourse.name} — Syllabus &amp; Modules` : ''"
      max-width="740px"
      @close="closeSyllabus"
    >
      <div v-if="activeSyllabusCourse" class="syllabus-modal-body">
        <div class="syllabus-header-strip">
          <div>
            <span class="badge badge-duration">
              <Icon name="clock" size="12" />
              {{ activeSyllabusCourse.duration || 'Accelerated Bootcamp' }}
            </span>
            <span class="badge badge-category" style="margin-left: 0.5rem;">
              {{ activeSyllabusCourse.category || 'Technology' }}
            </span>
          </div>
          <span class="text-emerald" style="font-weight: 750; font-size: 0.85rem;">
            <Icon name="award" size="14" /> Verified Certificate Conferred
          </span>
        </div>

        <p class="syllabus-tagline">
          <strong>Key Focus:</strong> {{ activeSyllabusCourse.tagline }}
        </p>

        <p class="syllabus-description">
          {{ activeSyllabusCourse.description }}
        </p>

        <div class="syllabus-section-box">
          <h4>
            <Icon name="book-open" size="16" class="text-blue" />
            <span>Course Practical Competencies &amp; Modules</span>
          </h4>

          <div v-if="activeSyllabusCourse.modules && activeSyllabusCourse.modules.length > 0" class="syllabus-modules-list">
            <div v-for="m in activeSyllabusCourse.modules" :key="m.code" class="syllabus-module-row">
              <span class="s-module-code">{{ m.code }}</span>
              <div class="s-module-info">
                <strong>{{ m.title }}</strong>
                <small>Intensive practical laboratory work, code reviews &amp; instructor demos</small>
              </div>
              <span class="s-module-badge">Required</span>
            </div>
          </div>
          <div v-else class="syllabus-fallback">
            <p>Comprehensive curriculum covering core tools, system architecture, clean coding practices, and physical laboratory workflows.</p>
          </div>
        </div>

        <div class="syllabus-section-box">
          <h4>
            <Icon name="flask" size="16" class="text-emerald" />
            <span>Graduation &amp; Evaluation Structure</span>
          </h4>
          <div class="evaluation-grid">
            <div class="eval-box">
              <strong>Midterm Practical Lab</strong>
              <span>40 Maximum Points</span>
              <small>Hands-on technical assessment in the computer lab</small>
            </div>
            <div class="eval-box">
              <strong>Final Capstone Deliverable</strong>
              <span>60 Maximum Points</span>
              <small>End-to-end production project &amp; live mentor review</small>
            </div>
          </div>
        </div>

        <div class="syllabus-modal-actions">
          <button type="button" class="btn btn-secondary" @click="closeSyllabus">
            <span>Close Window</span>
          </button>
          <Link
            class="btn btn-primary"
            :href="`/apply?program=${encodeURIComponent(activeSyllabusCourse.name)}`"
          >
            <span>Apply for this Course</span>
            <Icon name="arrow-right" size="14" />
          </Link>
        </div>
      </div>
    </Modal>
  </PublicLayout>
</template>

<style scoped>
/* HERO SECTION STYLES */
.hero-section {
  position: relative;
  min-height: 85vh;
  display: flex;
  align-items: center;
  background-color: #041327;
  background-image:
    radial-gradient(ellipse at 15% 25%, rgba(13, 95, 188, 0.45) 0%, transparent 55%),
    radial-gradient(ellipse at 85% 75%, rgba(242, 145, 43, 0.18) 0%, transparent 60%);
  color: #fff;
  padding: 4.5rem 0 3.5rem;
  overflow: hidden;
}

.hero-backdrop {
  position: absolute;
  inset: 0;
  background: url('/assets/images/campus-exterior.webp') center/cover no-repeat;
  opacity: 0.12;
  mix-blend-mode: overlay;
  pointer-events: none;
}

.hero-container {
  display: grid;
  grid-template-columns: 1.15fr 0.85fr;
  gap: 2.5rem;
  align-items: center;
  position: relative;
  z-index: 2;
}

.hero-content {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.45rem 0.9rem;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.22);
  color: #ffc878;
  font-size: 0.8rem;
  font-weight: 750;
  letter-spacing: 0.04em;
  width: fit-content;
}

.hero-headline {
  font-size: clamp(2.3rem, 4.8vw, 3.8rem);
  line-height: 1.08;
  letter-spacing: -0.04em;
  font-weight: 900;
  margin: 0;
}

.gradient-text {
  background: linear-gradient(135deg, #ffc878 15%, #f2912b 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.hero-lead {
  font-size: 1.1rem;
  line-height: 1.65;
  color: #d1e2f3;
  margin: 0;
  max-width: 650px;
}

.hero-actions {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
  margin-top: 0.5rem;
}

.hero-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
  gap: 0.75rem;
  margin-top: 1.5rem;
  padding-top: 1.5rem;
  border-top: 1px solid rgba(255, 255, 255, 0.12);
}

.stat-pill {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.stat-icon-wrap {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: rgba(13, 95, 188, 0.35);
  border: 1px solid rgba(13, 95, 188, 0.5);
  color: #60a5fa;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.stat-copy {
  display: flex;
  flex-direction: column;
}

.stat-copy strong {
  font-size: 0.92rem;
  color: #fff;
  line-height: 1.15;
}

.stat-copy span {
  font-size: 0.75rem;
  color: #9cb6d3;
}

/* HERO VISUAL CARD */
.hero-visual-card {
  position: relative;
}

.campus-preview {
  min-height: 480px;
  border-radius: 28px;
  background-size: cover;
  background-position: center;
  border: 1px solid rgba(255, 255, 255, 0.22);
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 1.5rem;
  position: relative;
  overflow: hidden;
}

.visual-header-tag {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.45rem 0.85rem;
  background: rgba(6, 28, 57, 0.85);
  backdrop-filter: blur(8px);
  border: 1px solid rgba(242, 145, 43, 0.4);
  border-radius: 999px;
  color: #ffc878;
  font-size: 0.78rem;
  font-weight: 750;
  width: fit-content;
}

.visual-bottom-panel {
  background: rgba(4, 19, 39, 0.9);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 20px;
  padding: 1.35rem;
}

.panel-kicker {
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #ffc878;
  font-weight: 800;
  margin-bottom: 0.35rem;
}

.visual-bottom-panel h3 {
  font-size: 1.25rem;
  color: #fff;
  margin: 0 0 0.45rem;
}

.visual-bottom-panel p {
  font-size: 0.85rem;
  line-height: 1.5;
  color: #c4d7ec;
  margin: 0 0 1rem;
}

.quick-status-grid {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.quick-status-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.35rem 0.65rem;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 8px;
  font-size: 0.74rem;
  color: #e2edf8;
}

/* VALUE PILLARS */
.section-pillars {
  background: #f7fafe;
  border-bottom: 1px solid #e1ecf8;
}

.pillars-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 250px), 1fr));
  gap: 1.25rem;
}

.pillar-card {
  background: #fff;
  border: 1px solid #e0ecf7;
  border-radius: 20px;
  padding: 1.75rem 1.45rem;
  box-shadow: 0 8px 24px rgba(6, 28, 57, 0.05);
  transition: transform 0.2s, box-shadow 0.2s;
}

.pillar-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 16px 36px rgba(6, 28, 57, 0.09);
}

.pillar-icon {
  width: 52px;
  height: 52px;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1.2rem;
}

.bg-blue {
  background: #e8f3ff;
  color: #0d5fbc;
}

.bg-gold {
  background: #fff4e5;
  color: #d97706;
}

.bg-emerald {
  background: #ecfdf5;
  color: #059669;
}

.bg-purple {
  background: #f3e8ff;
  color: #7c3aed;
}

.pillar-card h3 {
  font-size: 1.15rem;
  color: #061c39;
  margin: 0 0 0.55rem;
}

.pillar-card p {
  font-size: 0.9rem;
  line-height: 1.6;
  color: #50647a;
  margin: 0;
}

/* COURSES SHOWCASE SECTION */
.section-courses {
  background: #fff;
}

.courses-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 1.5rem;
  margin-bottom: 2rem;
  flex-wrap: wrap;
}

.courses-header h2 {
  font-size: clamp(1.8rem, 3.2vw, 2.5rem);
  color: #061c39;
  margin: 0.4rem 0 0.4rem;
  letter-spacing: -0.03em;
}

.courses-header p {
  color: #556982;
  margin: 0;
  max-width: 680px;
  font-size: 1rem;
}

.courses-filter-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  margin-bottom: 2rem;
  flex-wrap: wrap;
  padding: 0.85rem;
  background: #f4f8fd;
  border: 1px solid #dfe9f5;
  border-radius: 16px;
}

.filter-tabs {
  display: flex;
  gap: 0.4rem;
  flex-wrap: wrap;
}

.filter-tab {
  padding: 0.5rem 1rem;
  border-radius: 10px;
  border: 1px solid transparent;
  background: transparent;
  color: #4b617b;
  font-weight: 750;
  font-size: 0.85rem;
  cursor: pointer;
  transition: all 0.2s;
}

.filter-tab:hover {
  background: rgba(13, 95, 188, 0.08);
  color: #0d5fbc;
}

.filter-tab.active {
  background: #0d5fbc;
  color: #fff;
  border-color: #0d5fbc;
  box-shadow: 0 4px 12px rgba(13, 95, 188, 0.25);
}

.search-box {
  position: relative;
  display: flex;
  align-items: center;
  min-width: 280px;
}

.search-icon {
  position: absolute;
  left: 0.85rem;
  color: #7890a8;
  pointer-events: none;
}

.course-search-input {
  width: 100%;
  padding: 0.55rem 2.2rem 0.55rem 2.4rem;
  border: 1px solid #d0deec;
  border-radius: 10px;
  background: #fff;
  color: #061c39;
  font-size: 0.86rem;
}

.course-search-input:focus {
  outline: none;
  border-color: #0d5fbc;
  box-shadow: 0 0 0 3px rgba(13, 95, 188, 0.15);
}

.clear-search-btn {
  position: absolute;
  right: 0.65rem;
  background: transparent;
  border: none;
  color: #7890a8;
  cursor: pointer;
  display: flex;
  align-items: center;
  padding: 0.2rem;
}

.courses-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 310px), 1fr));
  gap: 1.5rem;
}

.course-card {
  display: flex;
  flex-direction: column;
  background: #fff;
  border: 1px solid #e1ecf8;
  border-radius: 22px;
  overflow: hidden;
  box-shadow: 0 10px 30px rgba(6, 28, 57, 0.06);
  transition: transform 0.25s, box-shadow 0.25s;
}

.course-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 18px 45px rgba(6, 28, 57, 0.12);
}

.course-card-image {
  min-height: 190px;
  background-size: cover;
  background-position: center;
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  color: #fff;
}

.course-card-top-badges {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
  align-items: center;
}

.badge-duration {
  background: rgba(6, 28, 57, 0.85);
  backdrop-filter: blur(6px);
  border: 1px solid rgba(255, 255, 255, 0.25);
  color: #ffc878;
  font-weight: 750;
  font-size: 0.74rem;
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.35rem 0.65rem;
  border-radius: 999px;
}

.badge-category {
  background: rgba(255, 255, 255, 0.9);
  color: #061c39;
  font-weight: 800;
  font-size: 0.72rem;
  text-transform: uppercase;
  padding: 0.3rem 0.6rem;
  border-radius: 999px;
}

.course-card-title {
  font-size: 1.35rem;
  font-weight: 850;
  color: #fff;
  margin: 0;
  line-height: 1.25;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.6);
}

.course-card-body {
  padding: 1.35rem;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
  flex: 1;
}

.course-tagline {
  font-size: 0.88rem;
  font-weight: 750;
  color: #d97706;
  margin: 0;
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
  line-height: 1.45;
}

.course-description {
  font-size: 0.88rem;
  line-height: 1.6;
  color: #556982;
  margin: 0;
}

.modules-sneak-peek {
  background: #f7fafe;
  border: 1px solid #e2edf8;
  border-radius: 12px;
  padding: 0.65rem 0.85rem;
}

.modules-label {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.75rem;
  font-weight: 800;
  color: #0d5fbc;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 0.45rem;
}

.modules-tags {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.module-chip {
  font-size: 0.78rem;
  color: #384e66;
  line-height: 1.35;
}

.module-chip strong {
  color: #061c39;
}

.course-meta-strip {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  padding: 0.75rem 0;
  border-top: 1px dashed #e2edf8;
  border-bottom: 1px dashed #e2edf8;
}

.meta-item {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.78rem;
  color: #4b617b;
  font-weight: 650;
}

.capacity-bar-wrap {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  margin-top: 0.2rem;
}

.capacity-labels {
  display: flex;
  justify-content: space-between;
  font-size: 0.75rem;
  color: #556982;
}

.capacity-labels strong {
  color: #061c39;
}

.capacity-track {
  width: 100%;
  height: 6px;
  background: #e2edf8;
  border-radius: 999px;
  overflow: hidden;
}

.capacity-fill {
  height: 100%;
  background: linear-gradient(90deg, #0d5fbc, #f2912b);
  border-radius: 999px;
}

.course-card-actions {
  display: flex;
  gap: 0.6rem;
  margin-top: auto;
  padding-top: 0.5rem;
}

/* CREDENTIAL VERIFICATION DEMO */
.section-verify-demo {
  background: #fff;
  border-bottom: 1px solid #e1ecf8;
}

.verify-demo-layout {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 3rem;
  align-items: center;
}

.verify-demo-copy h2 {
  font-size: clamp(1.8rem, 3.2vw, 2.5rem);
  color: #061c39;
  margin: 0.5rem 0 0.85rem;
  letter-spacing: -0.03em;
}

.verify-demo-copy p {
  color: #556982;
  font-size: 1rem;
  line-height: 1.7;
}

.verify-input-group {
  margin-top: 1.75rem;
  background: #f7fafe;
  border: 1px solid #e0ecf7;
  border-radius: 18px;
  padding: 1.35rem;
}

.verify-input-group label {
  display: block;
  font-size: 0.82rem;
  font-weight: 750;
  color: #061c39;
  margin-bottom: 0.65rem;
}

.input-action-row {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.verify-input {
  flex: 1;
  min-width: 200px;
  padding: 0.65rem 0.95rem;
  border: 1px solid #c9dcec;
  border-radius: 12px;
  font-size: 0.9rem;
  color: #061c39;
  font-weight: 650;
}

.verify-input:focus {
  outline: none;
  border-color: #0d5fbc;
  box-shadow: 0 0 0 3px rgba(13, 95, 188, 0.15);
}

.quick-samples {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-top: 0.75rem;
  font-size: 0.76rem;
  color: #6a7f99;
}

.sample-link {
  background: transparent;
  border: none;
  color: #0d5fbc;
  font-weight: 750;
  text-decoration: underline;
  cursor: pointer;
  padding: 0;
}

.cert-mockup {
  position: relative;
  background: #fff;
  border: 1px solid #d7e2ee;
  border-radius: 20px;
  padding: 2rem 1.75rem;
  box-shadow: 0 16px 45px rgba(6, 28, 57, 0.12);
  display: flex;
  flex-direction: column;
  gap: 1rem;
  overflow: hidden;
}

.cert-gold-rim {
  position: absolute;
  inset: 7px;
  border: 2px solid #eab308;
  border-radius: 14px;
  pointer-events: none;
  opacity: 0.35;
}

.cert-header {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  padding-bottom: 0.85rem;
  border-bottom: 1px solid #edf2f7;
}

.cert-logo {
  width: 44px;
  height: 44px;
  object-fit: contain;
}

.cert-header h4 {
  font-size: 1.05rem;
  color: #061c39;
  margin: 0;
}

.cert-header small {
  color: #718096;
  font-size: 0.75rem;
}

.cert-status-badge {
  margin-left: auto;
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.35rem 0.65rem;
  background: #ecfdf5;
  border: 1px solid #10b981;
  color: #059669;
  border-radius: 999px;
  font-weight: 850;
  font-size: 0.72rem;
  letter-spacing: 0.05em;
}

.cert-conferred-to {
  font-size: 0.78rem;
  text-transform: uppercase;
  color: #718096;
  letter-spacing: 0.08em;
  font-weight: 750;
}

.cert-student-name {
  font-size: 1.45rem;
  color: #061c39;
  margin: 0.25rem 0 0.1rem;
}

.cert-student-id {
  font-size: 0.82rem;
  color: #0d5fbc;
  font-weight: 750;
}

.cert-course-awarded {
  font-size: 0.82rem;
  color: #718096;
  margin: 0.65rem 0 0.2rem;
}

.cert-course-name {
  font-size: 1.15rem;
  color: #0d5fbc;
  margin: 0 0 0.75rem;
}

.cert-details-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.75rem;
  padding: 0.75rem;
  background: #f8fafc;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
}

.cert-details-grid small {
  display: block;
  font-size: 0.7rem;
  color: #718096;
}

.cert-details-grid strong {
  font-size: 0.82rem;
  color: #061c39;
}

.cert-security-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 0.75rem;
  border-top: 1px dashed #e2e8f0;
}

.security-hash {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.72rem;
  color: #64748b;
  font-family: monospace;
}

.cert-placeholder {
  border: 2px dashed #cbd5e1;
  border-radius: 20px;
  padding: 3rem 1.5rem;
  text-align: center;
  cursor: pointer;
  background: #f8fafc;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.75rem;
}

.cert-placeholder h4 {
  color: #061c39;
  margin: 0;
}

.cert-placeholder p {
  color: #64748b;
  font-size: 0.88rem;
  margin: 0;
  max-width: 380px;
}

/* SHIFT TIMETABLE SECTION */
.section-shifts {
  background: #f8fafc;
  border-bottom: 1px solid #e1ecf8;
}

.shift-selector-tabs {
  display: flex;
  justify-content: center;
  gap: 0.6rem;
  flex-wrap: wrap;
  margin-bottom: 1.5rem;
}

.shift-tab {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.65rem 1.15rem;
  border-radius: 12px;
  border: 1px solid #d0deec;
  background: #fff;
  color: #475569;
  font-weight: 750;
  font-size: 0.88rem;
  cursor: pointer;
  transition: all 0.2s;
}

.shift-tab svg,
.shift-tab :deep(svg) {
  width: 1rem !important;
  height: 1rem !important;
  max-width: 1rem !important;
  max-height: 1rem !important;
  flex-shrink: 0 !important;
}

.shift-tab:hover {
  background: #edf5fe;
  color: #0d5fbc;
}

.shift-tab.active {
  background: #0d5fbc;
  color: #fff;
  border-color: #0d5fbc;
  box-shadow: 0 4px 14px rgba(13, 95, 188, 0.25);
}

.shift-details-card {
  max-width: 860px;
  margin: 0 auto;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 22px;
  padding: 2rem;
  box-shadow: 0 10px 30px rgba(6, 28, 57, 0.05);
}

.shift-pane-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  margin-bottom: 0.75rem;
  flex-wrap: wrap;
}

.shift-pane-header h3 {
  font-size: 1.35rem;
  color: #061c39;
  margin: 0;
}

.shift-time-badge {
  padding: 0.35rem 0.75rem;
  background: #fff4e5;
  border: 1px solid #f2912b;
  color: #b45309;
  font-weight: 850;
  border-radius: 999px;
  font-size: 0.78rem;
}

.shift-content-pane p {
  color: #556982;
  font-size: 0.95rem;
  line-height: 1.65;
  margin: 0 0 1.25rem;
}

.shift-features-row {
  display: flex;
  gap: 1.5rem;
  flex-wrap: wrap;
  padding-top: 1rem;
  border-top: 1px solid #f1f5f9;
}

.shift-feat {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.84rem;
  font-weight: 750;
  color: #059669;
}

/* DEPARTMENTS SECTION */
.section-departments {
  background: #fff;
}

.departments-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr));
  gap: 1.25rem;
}

.dept-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  padding: 1.35rem;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
  transition: transform 0.2s, box-shadow 0.2s;
}

.dept-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 25px rgba(6, 28, 57, 0.08);
}

.dept-card-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.dept-health {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.74rem;
  font-weight: 750;
  color: #059669;
}

.dept-card h4 {
  font-size: 1.15rem;
  color: #061c39;
  margin: 0;
}

.dept-mission {
  font-size: 0.85rem;
  line-height: 1.5;
  color: #556982;
  margin: 0;
  flex: 1;
}

.dept-meta {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  padding-top: 0.65rem;
  border-top: 1px dashed #e2e8f0;
  font-size: 0.76rem;
  color: #64748b;
}

.dept-meta span {
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

/* SYLLABUS MODAL CONTENT */
.syllabus-modal-body {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.syllabus-header-strip {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid #e2e8f0;
}

.syllabus-tagline {
  font-size: 0.95rem;
  color: #d97706;
  margin: 0;
}

.syllabus-description {
  font-size: 0.9rem;
  line-height: 1.6;
  color: #556982;
  margin: 0;
}

.syllabus-section-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 1.25rem;
}

.syllabus-section-box h4 {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1rem;
  color: #061c39;
  margin: 0 0 1rem;
}

.syllabus-modules-list {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.syllabus-module-row {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 0.75rem 1rem;
}

.s-module-code {
  padding: 0.25rem 0.55rem;
  background: #eaf3fe;
  color: #0d5fbc;
  font-weight: 850;
  font-size: 0.78rem;
  border-radius: 6px;
}

.s-module-info {
  display: flex;
  flex-direction: column;
  flex: 1;
}

.s-module-info strong {
  font-size: 0.88rem;
  color: #061c39;
}

.s-module-info small {
  font-size: 0.74rem;
  color: #64748b;
}

.s-module-badge {
  font-size: 0.7rem;
  padding: 0.2rem 0.5rem;
  background: #ecfdf5;
  color: #059669;
  font-weight: 750;
  border-radius: 999px;
}

.evaluation-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

.eval-box {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.eval-box strong {
  font-size: 0.92rem;
  color: #061c39;
}

.eval-box span {
  font-size: 0.85rem;
  color: #059669;
  font-weight: 750;
}

.eval-box small {
  font-size: 0.74rem;
  color: #64748b;
}

.syllabus-modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  padding-top: 1rem;
  border-top: 1px solid #e2e8f0;
}

/* CTA BANNER STRIP */
.section-cta {
  background: #f7fafe;
  padding: 4rem 0;
}

.cta-banner {
  background: linear-gradient(135deg, #061c39 0%, #0d5fbc 100%);
  border-radius: 28px;
  padding: clamp(2rem, 5vw, 3.5rem);
  color: #fff;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 2.5rem;
  box-shadow: 0 20px 50px rgba(6, 28, 57, 0.25);
  flex-wrap: wrap;
}

.cta-copy {
  max-width: 650px;
}

.cta-copy h2 {
  font-size: clamp(1.8rem, 3.2vw, 2.4rem);
  color: #fff;
  margin: 0.75rem 0 0.5rem;
  letter-spacing: -0.035em;
}

.cta-copy p {
  font-size: 1rem;
  line-height: 1.6;
  color: #d7e7f7;
  margin: 0;
}

.cta-buttons {
  display: flex;
  gap: 0.85rem;
  flex-wrap: wrap;
}

.btn-lg {
  padding: 0.9rem 1.45rem;
  font-size: 0.98rem;
  border-radius: 14px;
}

/* STRICT ICON SIZE SAFEGUARDS ACROSS BUTTONS & LABELS */
.btn svg,
.btn :deep(svg) {
  width: 1rem !important;
  height: 1rem !important;
  max-width: 1rem !important;
  max-height: 1rem !important;
  flex-shrink: 0 !important;
}

.btn-sm svg,
.btn-sm :deep(svg) {
  width: 0.85rem !important;
  height: 0.85rem !important;
  max-width: 0.85rem !important;
  max-height: 0.85rem !important;
  flex-shrink: 0 !important;
}

.btn-lg svg,
.btn-lg :deep(svg) {
  width: 1.15rem !important;
  height: 1.15rem !important;
  max-width: 1.15rem !important;
  max-height: 1.15rem !important;
  flex-shrink: 0 !important;
}

.eyebrow svg,
.eyebrow :deep(svg) {
  width: 0.85rem !important;
  height: 0.85rem !important;
  max-width: 0.85rem !important;
  max-height: 0.85rem !important;
  flex-shrink: 0 !important;
}

.badge svg,
.badge :deep(svg) {
  width: 0.75rem !important;
  height: 0.75rem !important;
  max-width: 0.75rem !important;
  max-height: 0.75rem !important;
  flex-shrink: 0 !important;
}

/* UTILITY COLORS */
.text-orange { color: #f2912b !important; }
.text-blue { color: #3b82f6 !important; }
.text-emerald { color: #10b981 !important; }
.text-gold { color: #f59e0b !important; }
.text-muted { color: #94a3b8 !important; }

/* RESPONSIVE BREAKPOINTS */
@media (max-width: 1024px) {
  .hero-container {
    gap: 2rem;
  }
}

@media (max-width: 980px) {
  .hero-container,
  .verify-demo-layout {
    grid-template-columns: 1fr;
    gap: 2.25rem;
  }

  .cta-banner {
    flex-direction: column;
    align-items: flex-start;
    gap: 1.75rem;
  }

  .cta-buttons {
    width: 100%;
  }

  .evaluation-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .hero-section {
    padding: 3rem 0 2.5rem;
    min-height: auto;
  }

  .hero-headline {
    font-size: clamp(1.9rem, 6.5vw, 2.75rem);
  }

  .hero-lead {
    font-size: 0.98rem;
  }

  .courses-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }

  .courses-header .btn {
    width: 100%;
    justify-content: center;
  }

  .courses-filter-bar {
    flex-direction: column;
    align-items: stretch;
    gap: 0.75rem;
    padding: 0.75rem;
  }

  .filter-tabs {
    overflow-x: auto;
    flex-wrap: nowrap;
    padding-bottom: 0.35rem;
    -webkit-overflow-scrolling: touch;
    width: 100%;
  }

  .filter-tab {
    flex-shrink: 0;
    white-space: nowrap;
  }

  .search-box {
    width: 100%;
    min-width: 0;
  }

  .shift-selector-tabs {
    flex-direction: column;
    width: 100%;
    gap: 0.5rem;
  }

  .shift-tab {
    width: 100%;
    justify-content: center;
  }

  .shift-details-card {
    padding: 1.5rem 1.25rem;
  }

  .shift-pane-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
  }

  .shift-features-row {
    flex-direction: column;
    gap: 0.65rem;
  }

  .cert-mockup {
    padding: 1.5rem 1.25rem;
  }

  .cert-details-grid {
    grid-template-columns: 1fr;
    gap: 0.5rem;
  }
}

@media (max-width: 640px) {
  .hero-stats {
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem 0.75rem;
  }

  .campus-preview {
    min-height: 360px;
    padding: 1.25rem 1rem;
  }

  .visual-bottom-panel {
    padding: 1rem;
  }

  .visual-bottom-panel h3 {
    font-size: 1.1rem;
  }

  .input-action-row {
    flex-direction: column;
  }

  .input-action-row .btn {
    width: 100%;
    justify-content: center;
  }

  .verify-input {
    width: 100%;
    min-width: 0;
  }

  .cert-security-footer {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.75rem;
  }

  .cert-security-footer .btn {
    width: 100%;
    justify-content: center;
  }

  .cta-buttons .btn {
    width: 100%;
    justify-content: center;
  }

  .syllabus-modal-actions {
    flex-direction: column-reverse;
  }

  .syllabus-modal-actions .btn {
    width: 100%;
    justify-content: center;
  }
}

@media (max-width: 480px) {
  .hero-headline {
    font-size: 1.75rem;
  }

  .hero-actions {
    flex-direction: column;
  }

  .hero-actions .btn {
    width: 100%;
    justify-content: center;
  }

  .hero-stats {
    grid-template-columns: 1fr;
    gap: 0.75rem;
  }

  .course-card-actions {
    flex-direction: column;
  }

  .course-card-actions .btn {
    width: 100%;
    flex: unset !important;
    justify-content: center;
  }

  .cert-student-name {
    font-size: 1.2rem;
  }

  .cert-course-name {
    font-size: 1rem;
  }

  .cert-header {
    flex-wrap: wrap;
    gap: 0.5rem;
  }

  .cert-status-badge {
    margin-left: 0;
  }
}
</style>
