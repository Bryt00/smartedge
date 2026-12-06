<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Icon from './Icon.vue';
import NotificationBell from './NotificationBell.vue';
import type { PageProps } from '../types';

const props = defineProps<{
  activeNav?: string;
}>();

const page = usePage<PageProps>();
const user = computed(() => page.props.auth?.user);
const portalUrl = computed(() => user.value?.role === 'student' ? '/student' : '/workspace');

const mobileMenuOpen = ref(false);

function toggleMobileMenu() {
  mobileMenuOpen.value = !mobileMenuOpen.value;
}

function closeMobileMenu() {
  mobileMenuOpen.value = false;
}

function onKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape' && mobileMenuOpen.value) {
    mobileMenuOpen.value = false;
  }
}

onMounted(() => {
  window.addEventListener('keydown', onKeydown);
});

onUnmounted(() => {
  window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
  <header class="site-header">
    <div class="header-inner">
      <!-- Left: Prominent Brand Logo & Title -->
      <div class="header-left">
        <Link class="brand" href="/" @click="closeMobileMenu">
          <div class="brand-logo-frame">
            <img class="brand-logo" src="/assets/images/smartedge-logo.png" alt="SmartEdge Tech Academy Logo">
          </div>
          <div class="brand-copy">
            <span class="brand-name">SmartEdge <span class="brand-highlight">Academy</span></span>
            <span class="brand-tagline">CODE &middot; INNOVATE &middot; ELEVATE</span>
          </div>
        </Link>
      </div>

      <!-- Center: Main Desktop Navigation Links -->
      <nav class="header-center desktop-nav" aria-label="Main navigation">
        <Link
          :class="['nav-link', { active: props.activeNav === 'home' }]"
          href="/"
        >
          Home
        </Link>
        <Link
          :class="['nav-link', { active: props.activeNav === 'programs' }]"
          href="/programs"
        >
          Courses
        </Link>
        <Link
          :class="['nav-link', { active: props.activeNav === 'policies' }]"
          href="/policies"
        >
          Policies
        </Link>
        <Link
          :class="['nav-link', { active: props.activeNav === 'verify' }]"
          href="/verify"
        >
          Verify Credential
        </Link>
      </nav>

      <!-- Right: Secondary Links & Primary CTA Action -->
      <div class="header-right">
        <!-- Text Link: Contact -->
        <Link
          :class="['action-text-link', { active: props.activeNav === 'contact' }]"
          href="/contact"
        >
          Contact
        </Link>

        <!-- Authenticated State vs Public Sign In -->
        <template v-if="user">
          <NotificationBell />
          <Link
            class="action-text-link sign-in-link"
            :href="portalUrl"
          >
            <Icon name="grid" size="13" />
            <span>{{ user.role === 'student' ? 'My Portal' : 'Workspace' }}</span>
          </Link>
        </template>
        <template v-else>
          <Link
            class="action-text-link sign-in-link"
            href="/login"
          >
            <Icon name="lock" size="13" />
            <span>Sign In</span>
          </Link>
        </template>

        <!-- Primary CTA Button (matches "Talk to an Expert" in reference) -->
        <Link class="primary-cta-btn" href="/apply">
          <span>Apply Now</span>
        </Link>

        <!-- Mobile Menu Toggle Button -->
        <button
          type="button"
          class="menu-toggle-btn"
          :aria-expanded="mobileMenuOpen"
          aria-label="Toggle navigation menu"
          @click="toggleMobileMenu"
        >
          <Icon :name="mobileMenuOpen ? 'x' : 'menu'" size="20" />
        </button>
      </div>
    </div>

    <!-- Mobile Slide-Down Navigation Drawer -->
    <transition name="drawer-fade">
      <div v-if="mobileMenuOpen" class="mobile-drawer">
        <nav class="mobile-nav-links" aria-label="Mobile navigation">
          <Link
            :class="['mobile-nav-link', { active: props.activeNav === 'home' }]"
            href="/"
            @click="closeMobileMenu"
          >
            <Icon name="home" size="16" />
            <span>Home</span>
          </Link>
          <Link
            :class="['mobile-nav-link', { active: props.activeNav === 'programs' }]"
            href="/programs"
            @click="closeMobileMenu"
          >
            <Icon name="book-open" size="16" />
            <span>Courses</span>
          </Link>
          <Link
            :class="['mobile-nav-link', { active: props.activeNav === 'policies' }]"
            href="/policies"
            @click="closeMobileMenu"
          >
            <Icon name="shield" size="16" />
            <span>Institutional Policies</span>
          </Link>
          <Link
            :class="['mobile-nav-link', { active: props.activeNav === 'verify' }]"
            href="/verify"
            @click="closeMobileMenu"
          >
            <Icon name="award" size="16" />
            <span>Verify Credential</span>
          </Link>
          <Link
            :class="['mobile-nav-link', { active: props.activeNav === 'contact' }]"
            href="/contact"
            @click="closeMobileMenu"
          >
            <Icon name="mail" size="16" />
            <span>Contact</span>
          </Link>
        </nav>

        <div class="mobile-actions-divider" />

        <div class="mobile-drawer-actions">
          <Link class="mobile-action-btn secondary full" href="/login" @click="closeMobileMenu">
            <Icon name="lock" size="14" />
            <span>Sign In (Institutional Portal)</span>
          </Link>
          <Link class="mobile-action-btn primary full" href="/apply" @click="closeMobileMenu">
            <Icon name="zap" size="15" />
            <span>Apply for a Course</span>
          </Link>
        </div>
      </div>
    </transition>
  </header>
</template>

<style scoped>
.site-header {
  position: sticky;
  top: 0;
  z-index: 90;
  display: flex !important;
  flex-direction: column !important;
  align-items: stretch !important;
  width: 100% !important;
  margin: 0 !important;
  padding: 0 !important;
  background: rgba(5, 21, 43, 0.97);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  box-shadow: 0 4px 24px rgba(0, 0, 0, 0.28);
  transition: all 0.2s ease;
}

.header-inner {
  width: 100%;
  max-width: 1360px;
  margin: 0 auto;
  padding: 0.5rem 1.75rem;
  display: flex !important;
  align-items: center !important;
  justify-content: space-between !important;
  gap: 1rem;
  box-sizing: border-box;
}

/* Left: Prominent Brand Logo */
.header-left {
  flex: 0 0 auto;
}

.brand {
  display: inline-flex;
  align-items: center;
  gap: 0.85rem;
  text-decoration: none;
  transition: transform 0.2s ease;
}

.brand:hover {
  transform: translateY(-1px);
}

.brand-logo-frame {
  width: 42px;
  height: 42px;
  background: #ffffff;
  border-radius: 10px;
  padding: 3px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35),
              0 0 14px rgba(242, 145, 43, 0.22);
  border: 1.5px solid rgba(255, 255, 255, 0.55);
  flex-shrink: 0;
  transition: all 0.2s ease;
}

.brand:hover .brand-logo-frame {
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.45),
              0 0 18px rgba(242, 145, 43, 0.38);
}

.brand-logo {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}

.brand-copy {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
}

.brand-name {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 1.18rem;
  font-weight: 850;
  color: #ffffff;
  letter-spacing: -0.025em;
}

.brand-highlight {
  color: #f2912b;
}

.brand-tagline {
  margin-top: 0.15rem;
  font-size: 0.62rem;
  font-weight: 800;
  letter-spacing: 0.14em;
  color: #fdba74;
  font-family: 'JetBrains Mono', monospace;
}

/* Center: Centered Desktop Navigation */
.header-center {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
}

.desktop-nav {
  display: flex;
}

.nav-link {
  display: inline-flex;
  align-items: center;
  padding: 0.45rem 0.9rem;
  border-radius: 8px;
  color: #cbd5e1;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.9rem;
  font-weight: 650;
  text-decoration: none;
  transition: all 0.18s ease;
  white-space: nowrap;
}

.nav-link:hover {
  color: #ffffff;
  background: rgba(255, 255, 255, 0.08);
}

.nav-link.active {
  color: #ffffff;
  background: rgba(255, 255, 255, 0.14);
  box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.18);
}

/* Right: Actions (Contact text link + Sign In + Primary CTA) */
.header-right {
  flex: 0 0 auto;
  display: flex;
  align-items: center;
  gap: 1.15rem;
}

.action-text-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  color: #e2e8f0;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.9rem;
  font-weight: 650;
  text-decoration: none;
  padding: 0.35rem 0.55rem;
  border-radius: 6px;
  transition: all 0.18s ease;
  white-space: nowrap;
}

.action-text-link:hover {
  color: #ffffff;
}

.action-text-link.active {
  color: #f2912b;
}

.sign-in-link {
  color: #cbd5e1;
}

.sign-in-link:hover {
  color: #ffffff;
  background: rgba(255, 255, 255, 0.08);
}

/* Primary CTA Button (matches "Talk to an Expert") */
.primary-cta-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.48rem 1.15rem;
  border-radius: 8px;
  color: #ffffff;
  background: linear-gradient(135deg, #f2912b 0%, #ea580c 100%);
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.88rem;
  font-weight: 750;
  text-decoration: none;
  border: 1px solid rgba(255, 255, 255, 0.18);
  box-shadow: 0 4px 14px rgba(242, 145, 43, 0.35);
  transition: all 0.2s ease;
  white-space: nowrap;
}

.primary-cta-btn:hover {
  background: linear-gradient(135deg, #fb923c 0%, #f97316 100%);
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(242, 145, 43, 0.48);
  color: #ffffff;
}

/* Mobile Menu Toggle Button */
.menu-toggle-btn {
  display: none;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border-radius: 10px;
  border: 1px solid rgba(255, 255, 255, 0.18);
  background: rgba(255, 255, 255, 0.06);
  color: #ffffff;
  cursor: pointer;
  transition: all 0.2s;
}

.menu-toggle-btn:hover {
  background: rgba(255, 255, 255, 0.14);
}

/* Mobile Drawer */
.mobile-drawer {
  width: 100% !important;
  max-height: calc(100vh - 65px);
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  display: flex !important;
  flex-direction: column !important;
  padding: 1.25rem 1.25rem 2rem !important;
  background: rgba(4, 18, 38, 0.98) !important;
  backdrop-filter: blur(24px);
  -webkit-backdrop-filter: blur(24px);
  border-top: 1px solid rgba(255, 255, 255, 0.1) !important;
  box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5) !important;
}

.mobile-nav-links {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.mobile-nav-link {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.8rem 1rem;
  border-radius: 10px;
  color: #cbd5e1;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.95rem;
  font-weight: 650;
  text-decoration: none;
  transition: all 0.18s;
}

.mobile-nav-link:hover,
.mobile-nav-link.active {
  color: #ffffff;
  background: rgba(255, 255, 255, 0.1);
}

.mobile-actions-divider {
  height: 1px;
  background: rgba(255, 255, 255, 0.1);
  margin: 1.25rem 0;
}

.mobile-drawer-actions {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.mobile-action-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  padding: 0.8rem 1rem;
  border-radius: 10px;
  text-decoration: none;
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 0.92rem;
  font-weight: 750;
  transition: all 0.2s ease;
}

.mobile-action-btn.secondary {
  color: #ffffff;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.2);
}

.mobile-action-btn.primary {
  color: #ffffff;
  background: linear-gradient(135deg, #f2912b 0%, #ea580c 100%);
  box-shadow: 0 4px 14px rgba(242, 145, 43, 0.35);
}

.mobile-action-btn.full {
  width: 100%;
}

/* Drawer Transitions */
.drawer-fade-enter-active,
.drawer-fade-leave-active {
  transition: all 0.25s ease;
}

.drawer-fade-enter-from,
.drawer-fade-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}

/* Responsiveness */
@media (max-width: 1024px) {
  .header-inner {
    padding: 0.55rem 1.25rem;
  }

  .desktop-nav {
    display: none !important;
  }

  .action-text-link {
    display: none !important;
  }

  .menu-toggle-btn {
    display: inline-flex !important;
    flex-shrink: 0 !important;
    min-width: 42px !important;
    min-height: 42px !important;
  }
}

@media (max-width: 640px) {
  .header-inner {
    padding: 0.5rem 1rem;
    gap: 0.5rem;
  }

  .header-right {
    gap: 0.5rem;
  }

  .primary-cta-btn {
    display: none !important;
  }

  .brand {
    gap: 0.65rem;
  }

  .brand-logo-frame {
    width: 38px;
    height: 38px;
  }

  .brand-name {
    font-size: 1.02rem;
  }

  .brand-tagline {
    font-size: 0.56rem;
    letter-spacing: 0.1em;
  }
}

@media (max-width: 380px) {
  .brand-tagline {
    display: none;
  }

  .header-inner {
    padding: 0.45rem 0.75rem;
  }
}
</style>
