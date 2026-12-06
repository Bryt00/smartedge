<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Modal from '../../Components/Modal.vue';
import Icon from '../../Components/Icon.vue';
import type { ProgramItem, SiteContact } from '../../types';

const props = defineProps<{
  programs: ProgramItem[];
  contact?: SiteContact;
}>();

// Filter & Search State
const searchQuery = ref('');
const selectedTrack = ref('all');
const selectedMode = ref('all');
const activeSyllabusProgram = ref<ProgramItem | null>(null);
const showSyllabusModal = ref(false);

// Track Classification Helper
function getTrack(name: string): string {
  const n = (name || '').toLowerCase();
  if (n.includes('software') || n.includes('web')) return 'software';
  if (n.includes('network') || n.includes('cloud')) return 'cloud';
  if (n.includes('cyber') || n.includes('security')) return 'cyber';
  if (n.includes('data') || n.includes('ai') || n.includes('intelligence')) return 'data-ai';
  if (n.includes('hardware') || n.includes('graphic') || n.includes('design') || n.includes('multimedia')) return 'hardware';
  return 'other';
}

// Key tool stacks for curriculum display
const programToolStacks: Record<string, string[]> = {
  'Software Engineering': ['Python', 'Algorithms', 'Clean Code', 'Git & GitHub', 'System Architecture', 'CI/CD'],
  'Web Development': ['HTML5 & CSS3', 'JavaScript / TypeScript', 'Vue.js', 'Laravel & PHP', 'REST APIs', 'PostgreSQL'],
  'Network Administration': ['Cisco Packet Tracer', 'TCP/IP & Subnetting', 'Switching & Routing', 'DNS / DHCP', 'Linux Networking', 'Firewalls'],
  'Database Systems': ['PostgreSQL', 'MySQL', 'Relational Schema Design', 'Query Optimization', 'Indexes & Backups', 'Data Modeling'],
  'Graphic Design & Multimedia': ['Adobe Illustrator', 'Photoshop', 'Figma & UI Systems', 'Typography', 'Brand Identity', 'Print Layouts'],
  'Cloud Computing & DevOps': ['AWS Cloud', 'Docker Containers', 'Linux Servers', 'Terraform', 'Kubernetes Basics', 'Bash Automation'],
  'Cybersecurity & Ethical Hacking': ['Kali Linux', 'Wireshark', 'Vulnerability Assessment', 'OWASP Top 10', 'Penetration Testing', 'Incident Response'],
  'Hardware & Maintenance': ['Motherboard Architecture', 'BIOS / UEFI Configuration', 'PC Assembly', 'Soldering & Diagnostics', 'Component Repair', 'Power Supplies'],
  'Artificial Intelligence & Productivity': ['Prompt Engineering', 'LLM Integration', 'Python for ML', 'Workflow Automation', 'Vector Databases', 'Ethics & AI'],
};

// Shift Schedules
const shiftOptions = [
  { name: 'Morning Cohort', time: '8:30 AM – 11:30 AM', days: 'Monday – Thursday' },
  { name: 'Afternoon Cohort', time: '1:30 PM – 4:30 PM', days: 'Monday – Thursday' },
  { name: 'Weekend Intensive', time: '9:00 AM – 3:30 PM', days: 'Saturdays Only' },
];

function getProgramImage(p: ProgramItem): string {
  if (p.image) {
    if (p.image.startsWith('/') || p.image.startsWith('http')) return p.image;
    return `/assets/images/${p.image}`;
  }
  const n = (p.name || '').toLowerCase();
  if (n.includes('web')) return '/assets/images/web-development-2026.webp';
  if (n.includes('software')) return '/assets/images/web-development-classroom.webp';
  if (n.includes('network') || n.includes('cabling')) return '/assets/images/low-voltage-cabling-lab.webp';
  if (n.includes('database')) return '/assets/images/program-database-systems.webp';
  if (n.includes('cloud')) return '/assets/images/network-support-lab.webp';
  if (n.includes('cyber') || n.includes('security')) return '/assets/images/innovation-lab.webp';
  if (n.includes('hardware')) return '/assets/images/future-tech-classroom.webp';
  if (n.includes('graphic') || n.includes('design') || n.includes('multimedia')) return '/assets/images/campus-collaboration.webp';
  if (n.includes('ai') || n.includes('intelligence')) return '/assets/images/classroom.webp';
  return '/assets/images/web-development-2026.webp';
}

// Computed Filtered Programs
const filteredPrograms = computed(() => {
  return props.programs.filter((p) => {
    // Track filter
    if (selectedTrack.value !== 'all' && getTrack(p.name) !== selectedTrack.value) {
      return false;
    }

    // Mode filter
    if (selectedMode.value !== 'all') {
      const modeText = `${p.mode || ''} ${p.duration || ''}`.toLowerCase();
      if (!modeText.includes(selectedMode.value)) {
        return false;
      }
    }

    // Search query filter
    if (searchQuery.value.trim() !== '') {
      const q = searchQuery.value.toLowerCase().trim();
      const nameMatch = (p.name || '').toLowerCase().includes(q);
      const tagMatch = (p.tagline || '').toLowerCase().includes(q);
      const descMatch = (p.description || '').toLowerCase().includes(q);
      const modulesMatch = (p.modules || []).some(m =>
        (m.title || '').toLowerCase().includes(q) || (m.code || '').toLowerCase().includes(q)
      );
      const toolsMatch = (programToolStacks[p.name] || []).some(t => t.toLowerCase().includes(q));

      if (!nameMatch && !tagMatch && !descMatch && !modulesMatch && !toolsMatch) {
        return false;
      }
    }

    return true;
  });
});

// Modal Actions
function openSyllabus(program: ProgramItem) {
  activeSyllabusProgram.value = program;
  showSyllabusModal.value = true;
}

function closeSyllabus() {
  showSyllabusModal.value = false;
  activeSyllabusProgram.value = null;
}

// Check URL parameters on mount
onMounted(() => {
  if (typeof window !== 'undefined') {
    const params = new URLSearchParams(window.location.search);
    const trackParam = params.get('track');
    const qParam = params.get('q');
    const progParam = params.get('program');

    if (trackParam && ['software', 'cloud', 'cyber', 'data-ai', 'hardware'].includes(trackParam)) {
      selectedTrack.value = trackParam;
    }
    if (qParam) {
      searchQuery.value = qParam;
    }
    if (progParam) {
      const match = props.programs.find(p => p.name.toLowerCase() === progParam.toLowerCase());
      if (match) {
        openSyllabus(match);
      }
    }
  }
});

// FAQ Accordion State
const activeFaq = ref<number | null>(null);
function toggleFaq(index: number) {
  activeFaq.value = activeFaq.value === index ? null : index;
}

const faqs = [
  {
    q: 'Do I need prior programming or computer science experience?',
    a: 'No prior experience is necessary for our introductory and foundational tracks (such as Web Development, Software Engineering, Hardware, or Graphic Design). We start with terminal fundamentals, clean logic, and foundational concepts before moving into advanced capstones.',
  },
  {
    q: 'Can I study while working full-time or attending university?',
    a: 'Yes. We run three flexible shift options: Morning (8:30 AM – 11:30 AM), Afternoon (1:30 PM – 4:30 PM), and a dedicated Weekend Intensive (Saturdays 9:00 AM – 3:30 PM) so working professionals and university students can attend without scheduling conflict.',
  },
  {
    q: 'What kind of certificate will I receive upon completion?',
    a: 'Graduates who successfully complete all lab assessments and pass their capstone project receive the official SmartEdge Academy Certificate of Technical Competence. Each certificate features a verifiable cryptographic credential ID and QR code lookup through our public /verify registry.',
  },
  {
    q: 'What payment options and installment plans are supported?',
    a: 'We accept Liberian Dollars (LRD) and US Dollars (USD). Payments can be completed in installments via Lonestar MTN MoMo, Orange Money, or physical bank transfer at our Paynesville Campus Bursar office. Flexible 2-part and 3-part tuition plans are available upon registration.',
  },
  {
    q: 'What equipment is provided in the campus labs?',
    a: 'Our Paynesville physical campus provides dedicated high-speed workstation PCs equipped with dual monitors, fiber broadband, Linux/Windows development environments, hardware diagnostics benches, and uninterrupted 24/7 solar backup power.',
  },
];
</script>

<template>
  <PublicLayout active-nav="programs" title="Accelerated Hands-On Short Courses Built for Immediate Practical Mastery">
    <!-- Hero Banner with Responsive Typography -->
    <section class="page-banner">
      <div class="container banner-container">
        <span class="eyebrow banner-eyebrow">
          <Icon name="zap" size="14" style="color: #f2912b;" />
          <span>Accelerated In-House Catalog &middot; 2026 Cohorts</span>
        </span>
        <h1 class="banner-title">Accelerated Hands-On Short Courses</h1>
        <p class="banner-desc">
          Intensive, project-driven practical training tracks designed for rapid skill mastery in Liberia. Master hands-on competencies in dedicated physical computer labs and gain your official verifiable Certificate of Completion.
        </p>

        <!-- Stat Highlights Strip -->
        <div class="banner-highlights">
          <div class="highlight-item">
            <span class="highlight-val">9</span>
            <span class="highlight-lbl">Intensive Tracks</span>
          </div>
          <div class="highlight-divider" />
          <div class="highlight-item">
            <span class="highlight-val">100%</span>
            <span class="highlight-lbl">Practical Lab Work</span>
          </div>
          <div class="highlight-divider" />
          <div class="highlight-item">
            <span class="highlight-val">24/7</span>
            <span class="highlight-lbl">Solar &amp; Fiber Labs</span>
          </div>
          <div class="highlight-divider" />
          <div class="highlight-item">
            <span class="highlight-val">QR</span>
            <span class="highlight-lbl">Verifiable Certificates</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Main Course Catalog Section -->
    <section class="section catalog-section">
      <div class="container">
        <!-- Interactive Search & Filtering Bar -->
        <div class="filter-card">
          <div class="filter-top-row">
            <div class="search-box-wrap">
              <Icon name="search" size="18" class="search-icon" />
              <input
                v-model="searchQuery"
                type="text"
                class="catalog-search-input"
                placeholder="Search courses by keyword, tools (e.g. Python, SQL, Cisco, Docker)..."
              >
              <button
                v-if="searchQuery"
                type="button"
                class="search-clear-btn"
                aria-label="Clear search"
                @click="searchQuery = ''"
              >
                <Icon name="x" size="14" />
              </button>
            </div>

            <div class="mode-select-wrap">
              <label for="mode-filter" class="mode-label">Delivery Mode:</label>
              <select id="mode-filter" v-model="selectedMode" class="mode-select">
                <option value="all">All Delivery Modes</option>
                <option value="in-person">In-Person Labs (Campus)</option>
                <option value="hybrid">Hybrid (Labs + Online)</option>
                <option value="bootcamp">Bootcamp Intensive</option>
              </select>
            </div>
          </div>

          <!-- Track Filter Pills -->
          <div class="track-pills-row">
            <button
              type="button"
              :class="['track-pill', { active: selectedTrack === 'all' }]"
              @click="selectedTrack = 'all'"
            >
              All Courses ({{ props.programs.length }})
            </button>
            <button
              type="button"
              :class="['track-pill', { active: selectedTrack === 'software' }]"
              @click="selectedTrack = 'software'"
            >
              <Icon name="code" size="14" />
              <span>Software &amp; Web</span>
            </button>
            <button
              type="button"
              :class="['track-pill', { active: selectedTrack === 'cloud' }]"
              @click="selectedTrack = 'cloud'"
            >
              <Icon name="server" size="14" />
              <span>Cloud &amp; Networks</span>
            </button>
            <button
              type="button"
              :class="['track-pill', { active: selectedTrack === 'cyber' }]"
              @click="selectedTrack = 'cyber'"
            >
              <Icon name="shield" size="14" />
              <span>Cyber &amp; Defense</span>
            </button>
            <button
              type="button"
              :class="['track-pill', { active: selectedTrack === 'data-ai' }]"
              @click="selectedTrack = 'data-ai'"
            >
              <Icon name="database" size="14" />
              <span>Data &amp; AI</span>
            </button>
            <button
              type="button"
              :class="['track-pill', { active: selectedTrack === 'hardware' }]"
              @click="selectedTrack = 'hardware'"
            >
              <Icon name="cpu" size="14" />
              <span>Hardware &amp; Design</span>
            </button>
          </div>

          <!-- Results Summary Meta Bar -->
          <div class="filter-results-meta">
            <div class="meta-count">
              Showing <strong>{{ filteredPrograms.length }}</strong> of {{ props.programs.length }} specialized offerings
            </div>
            <div v-if="selectedTrack !== 'all' || selectedMode !== 'all' || searchQuery" class="meta-clear">
              <button
                type="button"
                class="reset-filters-btn"
                @click="selectedTrack = 'all'; selectedMode = 'all'; searchQuery = ''"
              >
                <Icon name="refresh-cw" size="12" />
                <span>Reset Filters</span>
              </button>
            </div>
          </div>
        </div>

        <!-- No Results Fallback -->
        <div v-if="filteredPrograms.length === 0" class="empty-results-box">
          <div class="empty-icon-wrap">
            <Icon name="search" size="32" class="empty-icon" />
          </div>
          <h3>No matching courses found</h3>
          <p>We could not find any training tracks matching your current search or filter criteria.</p>
          <button
            type="button"
            class="btn btn-secondary"
            @click="selectedTrack = 'all'; selectedMode = 'all'; searchQuery = ''"
          >
            Show All Courses
          </button>
        </div>

        <!-- Course Cards Grid -->
        <div v-else class="program-grid">
          <article
            v-for="p in filteredPrograms"
            :key="p.name"
            class="program-card"
          >
            <!-- 1. Top Image Banner (Dedicated Media Header) -->
            <div
              class="program-card-media"
              :style="`background-image: linear-gradient(180deg, rgba(6, 28, 57, 0.25) 0%, rgba(6, 28, 57, 0.72) 100%), url('${getProgramImage(p)}');`"
            >
              <div class="card-badges-top">
                <span class="badge badge-duration">
                  <Icon name="clock" size="12" />
                  <span>{{ p.duration || '8-12 Weeks' }}</span>
                </span>
                <span class="badge badge-mode">
                  {{ p.mode || 'Hands-On Labs' }}
                </span>
              </div>
              <div class="media-track-badge">
                <Icon name="zap" size="12" style="color: #f2912b;" />
                <span>Paynesville Campus &middot; Hands-On Lab</span>
              </div>
            </div>

            <!-- 2. Clean Surface Body (100% Contrast & Breathing Room) -->
            <div class="program-card-body">
              <div class="program-header">
                <h3 class="program-title">{{ p.name }}</h3>
                <p class="program-tagline">
                  <Icon name="arrow-right" size="13" class="tagline-icon" />
                  <span>{{ p.tagline }}</span>
                </p>
              </div>

              <p v-if="p.description" class="program-desc">
                {{ p.description }}
              </p>

              <!-- Tool Stack Chips -->
              <div v-if="programToolStacks[p.name]" class="tool-chips-row">
                <span
                  v-for="tool in programToolStacks[p.name].slice(0, 4)"
                  :key="tool"
                  class="tool-chip"
                >
                  {{ tool }}
                </span>
                <span v-if="programToolStacks[p.name].length > 4" class="tool-chip more">
                  +{{ programToolStacks[p.name].length - 4 }}
                </span>
              </div>

              <!-- Curriculum & Certificate Meta Strip -->
              <div class="program-meta-strip">
                <div v-if="p.modules && p.modules.length > 0" class="meta-strip-item">
                  <Icon name="book-open" size="13" class="text-blue" />
                  <span>{{ p.modules.length }} Core Modules</span>
                </div>
                <div class="meta-strip-item">
                  <Icon name="award" size="13" class="text-emerald" />
                  <span>Verifiable Certificate</span>
                </div>
              </div>

              <!-- Capacity Indicator -->
              <div class="capacity-indicator">
                <div class="capacity-text">
                  <span class="capacity-status">
                    <span class="status-dot" :class="{ 'warning': (p.capacity_percentage || 0) > 80 }" />
                    Cohort Intake: <strong>{{ p.enrolled_count || 18 }} / {{ p.intake_capacity || 40 }}</strong> Seats
                  </span>
                  <span class="seats-left">
                    {{ Math.max(0, (p.intake_capacity || 40) - (p.enrolled_count || 18)) }} seats left
                  </span>
                </div>
                <div class="capacity-bar">
                  <div
                    class="capacity-fill"
                    :style="`width: ${Math.min(100, p.capacity_percentage || 45)}%;`"
                  />
                </div>
              </div>

              <!-- Action Buttons Row -->
              <div class="card-action-row">
                <button
                  type="button"
                  class="btn-syllabus"
                  @click="openSyllabus(p)"
                >
                  <Icon name="book-open" size="14" />
                  <span>Syllabus</span>
                </button>

                <Link
                  class="btn-enroll"
                  :href="`/apply?program=${encodeURIComponent(p.name)}`"
                >
                  <span>Enroll in Course</span>
                  <Icon name="arrow-right" size="13" />
                </Link>
              </div>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- Lab Facilities & Institutional Guarantees -->
    <section class="section section-facilities">
      <div class="container">
        <div class="section-head text-center">
          <span class="eyebrow">Physical Campus Infrastructure</span>
          <h2>Engineered for Serious Practical Technology Training</h2>
          <p class="section-lead">
            Every SmartEdge student trains on enterprise-grade hardware in our dedicated Paynesville physical facility.
          </p>
        </div>

        <div class="facilities-grid">
          <div class="facility-card">
            <div class="facility-icon">
              <Icon name="cpu" size="24" />
            </div>
            <h4>Dedicated Workstations</h4>
            <p>Every student receives a designated dual-monitor PC pod. No sharing laptops, no software licensing bottlenecks.</p>
          </div>

          <div class="facility-card">
            <div class="facility-icon">
              <Icon name="zap" size="24" />
            </div>
            <h4>24/7 Redundant Solar Power</h4>
            <p>High-capacity solar backup battery banks keep all lab equipment, monitors, and servers running through municipal outages.</p>
          </div>

          <div class="facility-card">
            <div class="facility-icon">
              <Icon name="server" size="24" />
            </div>
            <h4>High-Speed Fiber Internet</h4>
            <p>Unrestricted fiber broadband for instant package installs, git deployments, cloud testing, and ISO container downloads.</p>
          </div>

          <div class="facility-card">
            <div class="facility-icon">
              <Icon name="award" size="24" />
            </div>
            <h4>Verifiable Digital Credentials</h4>
            <p>Graduates receive tamper-proof certificates with public QR lookup on our official registry at <code>/verify</code>.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Tuition & Flexible Shifts Banner -->
    <section class="section section-shifts-info">
      <div class="container">
        <div class="shifts-card">
          <div class="shifts-content">
            <span class="eyebrow" style="background: rgba(255, 255, 255, 0.15); color: #ffd188;">
              Flexible Schedules &middot; In-Person &amp; Hybrid
            </span>
            <h3>Train on Shifts That Fit Your Life</h3>
            <p>
              Whether you are balancing full-time employment, university classes, or job hunting, our three structured shifts ensure you master practical skills on your schedule.
            </p>

            <div class="shift-badges-grid">
              <div v-for="shift in shiftOptions" :key="shift.name" class="shift-pill-item">
                <Icon name="clock" size="16" class="text-gold" />
                <div>
                  <strong>{{ shift.name }}</strong>
                  <div class="shift-subtext">{{ shift.time }} &bull; {{ shift.days }}</div>
                </div>
              </div>
            </div>
          </div>

          <div class="shifts-cta-box">
            <h4>Ready to secure your seat?</h4>
            <p>Cohorts are strictly limited to 25–40 students per lab session to maintain 1-on-1 mentorship quality.</p>
            <Link class="btn btn-primary" href="/apply" style="width: 100%; justify-content: center;">
              Start Application
            </Link>
            <Link class="btn btn-outline" href="/admissions/status" style="width: 100%; justify-content: center; margin-top: 0.65rem; color: #fff; border-color: rgba(255,255,255,0.3);">
              Track Application Status
            </Link>
          </div>
        </div>
      </div>
    </section>

    <!-- FAQ Accordion Section -->
    <section class="section section-faqs">
      <div class="container faq-container">
        <div class="section-head text-center">
          <span class="eyebrow">Admissions &amp; Course FAQ</span>
          <h2>Frequently Asked Questions</h2>
          <p class="section-lead">
            Everything you need to know about joining our technical cohorts in Liberia.
          </p>
        </div>

        <div class="faq-list">
          <div
            v-for="(faq, i) in faqs"
            :key="i"
            class="faq-item"
            :class="{ open: activeFaq === i }"
          >
            <button
              type="button"
              class="faq-question-btn"
              :aria-expanded="activeFaq === i"
              @click="toggleFaq(i)"
            >
              <span>{{ faq.q }}</span>
              <Icon :name="activeFaq === i ? 'x' : 'chevron-down'" size="16" class="faq-toggle-icon" />
            </button>
            <div v-if="activeFaq === i" class="faq-answer">
              <p>{{ faq.a }}</p>
            </div>
          </div>
        </div>

        <div class="faq-contact-callout">
          <Icon name="helpdesk" size="20" class="text-gold" />
          <span>Have a specific question about course prerequisites or billing?</span>
          <Link href="/contact" class="callout-link">Speak with Academic Advising &rarr;</Link>
        </div>
      </div>
    </section>

    <!-- Interactive Course Syllabus Modal -->
    <Modal
      :show="showSyllabusModal"
      :title="activeSyllabusProgram?.name || 'Course Syllabus'"
      max-width="740px"
      @close="closeSyllabus"
    >
      <div v-if="activeSyllabusProgram" class="syllabus-modal-body">
        <!-- Tagline & Meta Strip -->
        <div class="modal-tagline-strip">
          <p class="modal-tagline">{{ activeSyllabusProgram.tagline }}</p>
          <div class="modal-badges-row">
            <span class="badge badge-duration">
              <Icon name="clock" size="12" />
              <span>{{ activeSyllabusProgram.duration }}</span>
            </span>
            <span class="badge badge-mode">
              <Icon name="landmark" size="12" />
              <span>{{ activeSyllabusProgram.mode || 'Physical Labs' }}</span>
            </span>
            <span class="badge badge-seats">
              <Icon name="users" size="12" />
              <span>Capacity: {{ activeSyllabusProgram.intake_capacity || 40 }} seats</span>
            </span>
          </div>
        </div>

        <!-- Description -->
        <div class="modal-section">
          <h4>Course Overview</h4>
          <p class="modal-desc">{{ activeSyllabusProgram.description }}</p>
        </div>

        <!-- Tool Stack -->
        <div v-if="programToolStacks[activeSyllabusProgram.name]" class="modal-section">
          <h4>Tools, Languages &amp; Environments</h4>
          <div class="modal-tools-grid">
            <span
              v-for="tool in programToolStacks[activeSyllabusProgram.name]"
              :key="tool"
              class="modal-tool-pill"
            >
              <Icon name="check" size="12" class="text-success" />
              <span>{{ tool }}</span>
            </span>
          </div>
        </div>

        <!-- Modules Breakdown -->
        <div class="modal-section">
          <h4>Curriculum Modules &amp; Lab Units</h4>
          <div v-if="activeSyllabusProgram.modules && activeSyllabusProgram.modules.length > 0" class="modules-modal-list">
            <div
              v-for="(mod, idx) in activeSyllabusProgram.modules"
              :key="mod.code"
              class="module-modal-item"
            >
              <div class="module-number">{{ idx + 1 }}</div>
              <div class="module-details">
                <div class="module-code-badge">{{ mod.code }}</div>
                <div class="module-name">{{ mod.title }}</div>
                <div class="module-type">Practical Lab &middot; Continuous Code Assessment</div>
              </div>
            </div>
          </div>
          <div v-else class="empty-modules-note">
            <p>Complete project blueprint and module syllabus will be provided in your student workspace onboarding portal.</p>
          </div>
        </div>

        <!-- Shift Schedule Info -->
        <div class="modal-section">
          <h4>Available Shifts for this Course</h4>
          <div class="modal-shifts-row">
            <div v-for="s in shiftOptions" :key="s.name" class="modal-shift-box">
              <strong>{{ s.name }}</strong>
              <small>{{ s.time }}</small>
            </div>
          </div>
        </div>

        <!-- Modal Bottom Actions -->
        <div class="modal-footer-action">
          <button type="button" class="btn btn-secondary" @click="closeSyllabus">
            Close
          </button>
          <Link
            class="btn btn-primary"
            :href="`/apply?program=${encodeURIComponent(activeSyllabusProgram.name)}`"
            @click="closeSyllabus"
          >
            <Icon name="zap" size="14" />
            <span>Apply for this Course Now</span>
          </Link>
        </div>
      </div>
    </Modal>
  </PublicLayout>
</template>

<style scoped>
/* Page Banner Adjustments */
.banner-container {
  max-width: 960px;
}

.banner-title {
  margin: 0.6rem 0 0.85rem !important;
  font-family: 'Plus Jakarta Sans', sans-serif !important;
  font-weight: 850 !important;
  color: #ffffff !important;
  letter-spacing: -0.035em !important;
}

.banner-desc {
  max-width: 760px;
  margin-bottom: 1.5rem !important;
  font-size: 1.05rem !important;
  line-height: 1.65 !important;
  color: #e2edf8 !important;
}

.banner-highlights {
  display: inline-flex;
  align-items: center;
  gap: 1.5rem;
  background: rgba(4, 20, 42, 0.75);
  backdrop-filter: blur(12px);
  padding: 0.75rem 1.4rem;
  border-radius: 16px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
  margin-top: 0.5rem;
  flex-wrap: wrap;
}

.highlight-item {
  display: flex;
  flex-direction: column;
}

.highlight-val {
  font-size: 1.35rem;
  font-weight: 900;
  color: #f2912b;
  line-height: 1.1;
  font-family: 'JetBrains Mono', monospace;
}

.highlight-lbl {
  font-size: 0.75rem;
  color: #cbd5e1;
  font-weight: 650;
  margin-top: 2px;
}

.highlight-divider {
  width: 1px;
  height: 28px;
  background: rgba(255, 255, 255, 0.15);
}

/* Catalog Filter Card */
.catalog-section {
  padding-top: 2rem !important;
}

.filter-card {
  background: #ffffff;
  border: 1px solid var(--line);
  border-radius: 20px;
  padding: 1.25rem 1.5rem;
  box-shadow: 0 10px 30px rgba(5, 29, 57, 0.06);
  margin-bottom: 2rem;
}

.filter-top-row {
  display: flex;
  gap: 1rem;
  align-items: center;
  flex-wrap: wrap;
}

.search-box-wrap {
  position: relative;
  flex: 1;
  min-width: 260px;
}

.search-icon {
  position: absolute;
  left: 0.95rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--muted);
  pointer-events: none;
}

.catalog-search-input {
  width: 100%;
  min-height: 44px;
  padding: 0.65rem 2.4rem 0.65rem 2.6rem;
  border: 1.5px solid var(--line);
  border-radius: 12px;
  font-size: 0.92rem;
  color: var(--ink);
  background: #f8fbfe;
  transition: all 0.2s;
  box-sizing: border-box;
}

.catalog-search-input:focus {
  outline: none;
  border-color: var(--blue);
  background: #ffffff;
  box-shadow: 0 0 0 4px rgba(13, 95, 188, 0.12);
}

.search-clear-btn {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: var(--muted);
  cursor: pointer;
  padding: 4px;
  display: flex;
}

.mode-select-wrap {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.mode-label {
  font-size: 0.85rem;
  font-weight: 750;
  color: var(--navy);
  white-space: nowrap;
}

.mode-select {
  min-height: 44px;
  padding: 0.65rem 1rem;
  border: 1.5px solid var(--line);
  border-radius: 12px;
  background: #f8fbfe;
  font-size: 0.88rem;
  font-weight: 650;
  color: var(--ink);
  cursor: pointer;
}

.track-pills-row {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
  margin-top: 1.15rem;
  padding-top: 1.15rem;
  border-top: 1px solid var(--line);
}

.track-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.55rem 1rem;
  border-radius: 999px;
  font-size: 0.84rem;
  font-weight: 700;
  border: 1px solid var(--line);
  background: #f4f8fc;
  color: var(--ink);
  cursor: pointer;
  transition: all 0.18s;
  white-space: nowrap;
}

.track-pill:hover {
  background: #eaf2fa;
  border-color: #cbdbee;
}

.track-pill.active {
  background: #061c39;
  color: #ffffff;
  border-color: #061c39;
  box-shadow: 0 4px 14px rgba(6, 28, 57, 0.25);
}

.filter-results-meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 1rem;
  font-size: 0.85rem;
  color: var(--muted);
}

.meta-count strong {
  color: var(--ink);
  font-weight: 800;
}

.reset-filters-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  background: none;
  border: none;
  color: var(--blue);
  font-weight: 750;
  cursor: pointer;
  padding: 0;
}

.reset-filters-btn:hover {
  text-decoration: underline;
}

/* Empty State */
.empty-results-box {
  background: #ffffff;
  border: 1px solid var(--line);
  border-radius: 20px;
  padding: 4rem 2rem;
  text-align: center;
}

.empty-icon-wrap {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  background: #eef5fc;
  color: var(--blue);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1rem;
}

.empty-results-box h3 {
  font-size: 1.3rem;
  margin: 0.5rem 0;
  color: var(--ink);
}

.empty-results-box p {
  color: var(--muted);
  max-width: 460px;
  margin: 0 auto 1.5rem;
}

/* Program Card Modern Split Design */
.program-card {
  display: flex !important;
  flex-direction: column !important;
  position: relative !important;
  min-height: auto !important;
  background: #ffffff !important;
  border: 1px solid #dce8f6 !important;
  border-radius: 22px !important;
  overflow: hidden !important;
  box-shadow: 0 10px 30px rgba(6, 28, 57, 0.07), 0 2px 6px rgba(6, 28, 57, 0.04) !important;
  transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease !important;
}

.program-card:hover {
  transform: translateY(-5px) !important;
  box-shadow: 0 20px 48px rgba(6, 28, 57, 0.13), 0 4px 12px rgba(6, 28, 57, 0.06) !important;
  border-color: #cbdbee !important;
}

.program-card-media {
  position: relative;
  width: 100%;
  height: 200px;
  min-height: 200px;
  background-size: cover;
  background-position: center;
  padding: 1rem 1.15rem;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  overflow: hidden;
}

.card-badges-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
  z-index: 2;
}

.badge-duration {
  background: rgba(6, 28, 57, 0.88);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  color: #ffc26c;
  border: 1px solid rgba(255, 255, 255, 0.22);
  font-size: 0.74rem;
  font-weight: 800;
  padding: 0.35rem 0.65rem;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  gap: 5px;
}

.badge-mode {
  background: rgba(13, 95, 188, 0.9);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  color: #ffffff;
  border: 1px solid rgba(255, 255, 255, 0.25);
  font-size: 0.72rem;
  font-weight: 800;
  padding: 0.32rem 0.65rem;
  border-radius: 999px;
}

.media-track-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: rgba(4, 20, 42, 0.82);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  color: #e2edf8;
  font-size: 0.72rem;
  font-weight: 750;
  padding: 0.3rem 0.65rem;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.16);
  width: fit-content;
  z-index: 2;
}

.program-card-body {
  padding: 1.35rem 1.35rem 1.45rem;
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
  flex: 1;
  background: #ffffff;
}

.program-header {
  margin-bottom: 0.15rem;
}

.program-title {
  font-size: 1.25rem;
  font-weight: 850;
  color: #061c39;
  margin: 0 0 0.35rem;
  line-height: 1.25;
  letter-spacing: -0.025em;
}

.program-tagline {
  font-size: 0.85rem;
  font-weight: 750;
  color: #d97706;
  margin: 0;
  line-height: 1.45;
  display: flex;
  align-items: flex-start;
  gap: 5px;
}

.tagline-icon {
  color: #f2912b;
  flex-shrink: 0;
  margin-top: 3px;
}

.program-desc {
  font-size: 0.86rem;
  color: #556982;
  line-height: 1.58;
  margin: 0;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.tool-chips-row {
  display: flex;
  gap: 0.35rem;
  flex-wrap: wrap;
}

.tool-chip {
  padding: 0.22rem 0.55rem;
  border-radius: 6px;
  background: #f1f5f9;
  color: #334155;
  font-size: 0.72rem;
  font-family: 'JetBrains Mono', monospace;
  font-weight: 650;
  border: 1px solid #e2e8f0;
}

.tool-chip.more {
  background: #fef3c7;
  color: #b45309;
  border-color: #fde68a;
  font-weight: 750;
}

.program-meta-strip {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.55rem 0.75rem;
  background: #f8fbfe;
  border: 1px solid #e2edf8;
  border-radius: 10px;
  font-size: 0.78rem;
  font-weight: 700;
  color: #334155;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.meta-strip-item {
  display: flex;
  align-items: center;
  gap: 5px;
}

.capacity-indicator {
  background: #f8fafc;
  padding: 0.65rem 0.85rem;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
}

.capacity-text {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.76rem;
  color: #475569;
  margin-bottom: 0.4rem;
  font-weight: 650;
}

.capacity-status strong {
  color: #061c39;
  font-weight: 800;
}

.status-dot {
  display: inline-block;
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #10b981;
  margin-right: 4px;
}

.status-dot.warning {
  background: #f59e0b;
}

.seats-left {
  color: #d97706;
  font-weight: 800;
  font-size: 0.75rem;
}

.capacity-bar {
  height: 6px;
  border-radius: 999px;
  background: #e2e8f0;
  overflow: hidden;
}

.capacity-fill {
  height: 100%;
  border-radius: inherit;
  background: linear-gradient(90deg, #0d5fbc, #f2912b);
}

.card-action-row {
  display: flex;
  gap: 0.65rem;
  align-items: center;
  margin-top: auto;
  padding-top: 0.5rem;
}

.btn-syllabus {
  flex: 1;
  min-height: 42px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 0.6rem 0.85rem;
  border-radius: 12px;
  border: 1.5px solid #cbd5e1;
  background: #f8fafc;
  color: #0f172a;
  font-size: 0.85rem;
  font-weight: 750;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-syllabus:hover {
  background: #e2e8f0;
  border-color: #94a3b8;
  color: #020617;
}

.btn-enroll {
  flex: 1.35;
  min-height: 42px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 0.6rem 0.85rem;
  border-radius: 12px;
  color: #ffffff !important;
  background: linear-gradient(135deg, #f2912b 0%, #ea580c 100%);
  border: 1px solid rgba(255, 255, 255, 0.2);
  font-size: 0.86rem;
  font-weight: 800;
  text-decoration: none;
  box-shadow: 0 4px 14px rgba(242, 145, 43, 0.35);
  transition: all 0.2s ease;
  white-space: nowrap;
}

.btn-enroll:hover {
  background: linear-gradient(135deg, #fb923c 0%, #f97316 100%);
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(242, 145, 43, 0.48);
  color: #ffffff !important;
}

/* Facilities Section */
.section-facilities {
  background: #f4f8fc;
  border-top: 1px solid var(--line);
  border-bottom: 1px solid var(--line);
}

.text-center {
  text-align: center;
}

.section-head.text-center {
  max-width: 720px;
  margin: 0 auto 2.5rem;
}

.section-lead {
  font-size: 1.05rem;
  color: var(--muted);
  line-height: 1.6;
}

.facilities-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 1.25rem;
}

.facility-card {
  background: #ffffff;
  border: 1px solid var(--line);
  border-radius: 18px;
  padding: 1.5rem;
  box-shadow: var(--soft);
}

.facility-icon {
  width: 50px;
  height: 50px;
  border-radius: 14px;
  background: linear-gradient(145deg, #e7f4ff, #ffffff);
  border: 1px solid #d5e6f7;
  color: var(--blue);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1rem;
}

.facility-card h4 {
  font-size: 1.05rem;
  font-weight: 800;
  margin: 0 0 0.45rem;
  color: var(--ink);
}

.facility-card p {
  font-size: 0.88rem;
  color: var(--muted);
  line-height: 1.55;
  margin: 0;
}

/* Shifts Card */
.shifts-card {
  background: linear-gradient(135deg, #051a35 0%, #082d5b 100%);
  color: #ffffff;
  border-radius: 24px;
  padding: 2.5rem;
  display: grid;
  grid-template-columns: 1.3fr 0.7fr;
  gap: 2.5rem;
  align-items: center;
  box-shadow: var(--shadow);
}

.shifts-content h3 {
  font-size: clamp(1.6rem, 3.5vw, 2.3rem);
  font-weight: 850;
  margin: 0.6rem 0 0.8rem;
  letter-spacing: -0.03em;
}

.shifts-content p {
  color: #d7e4f2;
  font-size: 0.95rem;
  line-height: 1.6;
  margin-bottom: 1.5rem;
}

.shift-badges-grid {
  display: grid;
  gap: 0.75rem;
}

.shift-pill-item {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  padding: 0.75rem 1rem;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 14px;
}

.shift-pill-item strong {
  display: block;
  font-size: 0.94rem;
  color: #ffffff;
}

.shift-subtext {
  font-size: 0.78rem;
  color: #cbd5e1;
}

.shifts-cta-box {
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.15);
  border-radius: 18px;
  padding: 1.75rem;
  text-align: center;
}

.shifts-cta-box h4 {
  margin: 0 0 0.5rem;
  font-size: 1.15rem;
}

.shifts-cta-box p {
  font-size: 0.85rem;
  color: #cbd5e1;
  line-height: 1.5;
  margin-bottom: 1.25rem;
}

/* FAQ Section */
.faq-container {
  max-width: 820px;
}

.faq-list {
  display: grid;
  gap: 0.75rem;
  margin-bottom: 2rem;
}

.faq-item {
  border: 1px solid var(--line);
  border-radius: 16px;
  background: #ffffff;
  overflow: hidden;
  transition: all 0.2s ease;
}

.faq-item.open {
  border-color: #cbdbee;
  box-shadow: 0 8px 24px rgba(5, 29, 57, 0.06);
}

.faq-question-btn {
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.15rem 1.35rem;
  border: none;
  background: transparent;
  color: var(--navy);
  font-weight: 800;
  font-size: 0.98rem;
  text-align: left;
  cursor: pointer;
  gap: 1rem;
}

.faq-toggle-icon {
  color: var(--blue);
  flex-shrink: 0;
}

.faq-answer {
  padding: 0 1.35rem 1.25rem;
  color: var(--muted);
  font-size: 0.92rem;
  line-height: 1.65;
  border-top: 1px solid #f1f5f9;
  padding-top: 0.85rem;
}

.faq-answer p {
  margin: 0;
}

.faq-contact-callout {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.65rem;
  padding: 1rem 1.5rem;
  background: #eef5fc;
  border: 1px solid #d5e5f7;
  border-radius: 14px;
  font-size: 0.9rem;
  color: var(--navy);
  flex-wrap: wrap;
  text-align: center;
}

.callout-link {
  color: var(--blue);
  font-weight: 800;
  text-decoration: underline;
}

/* Modal Body */
.syllabus-modal-body {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.modal-tagline-strip {
  background: #f4f8fc;
  padding: 1rem 1.2rem;
  border-radius: 14px;
  border: 1px solid var(--line);
}

.modal-tagline {
  margin: 0 0 0.65rem;
  font-size: 0.95rem;
  font-weight: 750;
  color: var(--navy);
}

.modal-badges-row {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.badge-seats {
  background: #e0f2fe;
  color: #0369a1;
  gap: 4px;
}

.modal-section h4 {
  font-size: 0.98rem;
  font-weight: 800;
  color: var(--navy);
  margin: 0 0 0.5rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  font-size: 0.82rem;
}

.modal-desc {
  font-size: 0.92rem;
  color: var(--muted);
  line-height: 1.6;
  margin: 0;
}

.modal-tools-grid {
  display: flex;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.modal-tool-pill {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 0.35rem 0.65rem;
  background: #ffffff;
  border: 1px solid var(--line);
  border-radius: 8px;
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--ink);
}

.modules-modal-list {
  display: grid;
  gap: 0.65rem;
}

.module-modal-item {
  display: flex;
  align-items: flex-start;
  gap: 0.85rem;
  padding: 0.85rem 1rem;
  background: #ffffff;
  border: 1px solid var(--line);
  border-radius: 12px;
}

.module-number {
  width: 26px;
  height: 26px;
  border-radius: 8px;
  background: #061c39;
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.8rem;
  font-weight: 800;
  flex-shrink: 0;
}

.module-code-badge {
  display: inline-block;
  font-size: 0.72rem;
  font-weight: 800;
  font-family: 'JetBrains Mono', monospace;
  color: var(--blue);
  background: #e8f3ff;
  padding: 2px 6px;
  border-radius: 4px;
  margin-bottom: 2px;
}

.module-name {
  font-size: 0.92rem;
  font-weight: 750;
  color: var(--ink);
}

.module-type {
  font-size: 0.75rem;
  color: var(--muted);
}

.modal-shifts-row {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.65rem;
}

.modal-shift-box {
  padding: 0.65rem 0.85rem;
  background: #f8fbfe;
  border: 1px solid var(--line);
  border-radius: 10px;
  text-align: center;
}

.modal-shift-box strong {
  display: block;
  font-size: 0.84rem;
  color: var(--navy);
}

.modal-shift-box small {
  font-size: 0.72rem;
  color: var(--muted);
}

.modal-footer-action {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  padding-top: 1rem;
  border-top: 1px solid var(--line);
}

/* Responsiveness */
@media (max-width: 1024px) {
  .facilities-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .shifts-card {
    grid-template-columns: 1fr;
    gap: 1.5rem;
    padding: 1.75rem;
  }
}

@media (max-width: 768px) {
  .banner-highlights {
    gap: 0.85rem;
    padding: 0.65rem 1rem;
    width: 100%;
    justify-content: space-around;
  }
  .highlight-val {
    font-size: 1.15rem;
  }
  .highlight-lbl {
    font-size: 0.68rem;
  }
  .filter-card {
    padding: 1rem;
  }
  .filter-top-row {
    flex-direction: column;
    align-items: stretch;
  }
  .mode-select-wrap {
    flex-direction: column;
    align-items: stretch;
  }
  .mode-select {
    width: 100%;
  }
  .track-pills-row {
    overflow-x: auto;
    flex-wrap: nowrap;
    padding-bottom: 0.5rem;
    -webkit-overflow-scrolling: touch;
  }
  .modal-shifts-row {
    grid-template-columns: 1fr;
  }
  .modal-footer-action {
    flex-direction: column-reverse;
  }
  .modal-footer-action .btn {
    width: 100%;
    justify-content: center;
  }
}

@media (max-width: 640px) {
  .facilities-grid {
    grid-template-columns: 1fr;
  }
  .program-grid {
    grid-template-columns: 1fr !important;
  }
  .card-action-row {
    flex-direction: column;
  }
  .btn-syllabus, .btn-enroll {
    width: 100%;
    min-height: 42px;
  }
}
</style>
