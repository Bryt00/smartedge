<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';
import type { SiteContact } from '../types';

defineProps<{
  contact?: SiteContact;
}>();

function openCookieSettings() {
  if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('open-cookie-settings'));
  }
}

function triggerPwaInstall() {
  if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('open-pwa-install'));
  }
}
</script>

<template>
  <footer class="site-footer">
    <div class="footer-container">
      <div class="footer-grid">
        <!-- Brand & Academy Identity -->
        <div class="footer-col brand-col">
          <Link class="footer-brand" href="/">
            <div class="brand-logo-frame">
              <img class="brand-logo" src="/assets/images/smartedge-logo.png" alt="SmartEdge Tech Academy logo">
            </div>
            <div class="brand-copy">
              <span class="brand-name">SmartEdge <span class="brand-highlight">Academy</span></span>
              <span class="brand-tagline">CODE &middot; INNOVATE &middot; ELEVATE</span>
            </div>
          </Link>

          <p class="brand-desc">
            Liberia's premier in-house practical technology training academy. Hands-on physical computer labs, dedicated workstation seats, and direct industry certification.
          </p>

          <div class="campus-badge">
            <Icon name="map-pin" size="14" class="text-gold" />
            <span>Paynesville Physical Campus &middot; Liberia</span>
          </div>

          <div class="footer-cta-wrap">
            <Link class="footer-cta-btn" href="/apply">
              <Icon name="zap" size="15" />
              <span>Apply for a Course</span>
            </Link>
          </div>
        </div>

        <!-- Column 2: Short Courses -->
        <div class="footer-col">
          <h3 class="footer-col-title">Short Courses</h3>
          <ul class="footer-link-list">
            <li>
              <Link href="/programs">Software Engineering</Link>
            </li>
            <li>
              <Link href="/programs">Full-Stack Web Development</Link>
            </li>
            <li>
              <Link href="/programs">Database Management Systems</Link>
            </li>
            <li>
              <Link href="/programs">Network Administration</Link>
            </li>
            <li>
              <Link href="/programs">Cybersecurity &amp; Defense</Link>
            </li>
            <li>
              <Link href="/programs">Cloud &amp; Server Infrastructure</Link>
            </li>
          </ul>
        </div>

        <!-- Column 3: Academic Services (NO Portals) -->
        <div class="footer-col">
          <h3 class="footer-col-title">Academic Services</h3>
          <ul class="footer-link-list">
            <li>
              <Link href="/verify">
                <Icon name="award" size="14" class="text-gold" />
                <span>Verify Credential</span>
              </Link>
            </li>
            <li>
              <Link href="/admissions/status">
                <Icon name="clipboard" size="14" class="text-gold" />
                <span>Track Admissions Status</span>
              </Link>
            </li>
            <li>
              <a href="/#schedules">
                <Icon name="calendar" size="14" class="text-gold" />
                <span>Class Shifts &amp; Schedules</span>
              </a>
            </li>
            <li>
              <Link href="/login">
                <Icon name="lock" size="14" class="text-gold" />
                <span>Student &amp; Staff Sign In</span>
              </Link>
            </li>
            <li>
              <Link href="/contact">
                <Icon name="mail" size="14" class="text-gold" />
                <span>Contact Academic Advising</span>
              </Link>
            </li>
          </ul>
        </div>

        <!-- Column 4: Campus & Contact -->
        <div class="footer-col contact-col">
          <h3 class="footer-col-title">Campus &amp; Contact</h3>
          <div class="contact-details">
            <div class="contact-item">
              <Icon name="map-pin" size="15" class="contact-icon text-gold" />
              <div>
                <strong>Physical Campus</strong>
                <p>{{ contact?.location || 'Paynesville Commercial District, Montserrado County, Liberia' }}</p>
              </div>
            </div>

            <div class="contact-item">
              <Icon name="phone" size="15" class="contact-icon text-gold" />
              <div>
                <strong>Direct Lines</strong>
                <p>
                  <a :href="`tel:${contact?.phone || '+231770000000'}`">
                    {{ contact?.phone || '+231 770 000 000' }}
                  </a>
                </p>
              </div>
            </div>

            <div class="contact-item">
              <Icon name="mail" size="15" class="contact-icon text-gold" />
              <div>
                <strong>Admissions &amp; Registrar</strong>
                <p>
                  <a :href="`mailto:${contact?.email || 'info@smartedgetech-academy.net'}`">
                    {{ contact?.email || 'info@smartedgetech-academy.net' }}
                  </a>
                </p>
              </div>
            </div>

            <div class="contact-item">
              <Icon name="clock" size="15" class="contact-icon text-gold" />
              <div>
                <strong>Training Hours</strong>
                <p>Mon &ndash; Sat &middot; 8:30 AM &ndash; 5:00 PM GMT</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer Bottom Sub-Bar -->
      <div class="footer-bottom">
        <div class="footer-copyright">
          &copy; 2026 SmartEdge Tech Academy. All rights reserved.
        </div>

        <div class="footer-badge">
          <Icon name="check-circle" size="13" class="text-emerald" />
          <span>Accredited In-House Technical Institute &middot; Paynesville, Liberia</span>
        </div>

        <div class="footer-legal">
          <Link href="/policies">Institutional Policies</Link>
          <span class="sep">&middot;</span>
          <Link href="/policies#academic">Academic Conduct</Link>
          <span class="sep">&middot;</span>
          <Link href="/policies#privacy">Privacy Notice</Link>
          <span class="sep">&middot;</span>
          <button type="button" class="cookie-settings-btn" @click="openCookieSettings">
            <Icon name="shield" size="12" />
            <span>Cookie Preferences</span>
          </button>
          <span class="sep">&middot;</span>
          <button type="button" class="pwa-install-footer-btn" @click="triggerPwaInstall">
            <Icon name="download" size="12" />
            <span>Install App</span>
          </button>
        </div>
      </div>
    </div>
  </footer>
</template>

<style scoped>
.site-footer {
  background: linear-gradient(180deg, #05162d 0%, #030d1c 100%);
  color: #cbd5e1;
  border-top: 1px solid rgba(255, 255, 255, 0.12);
  padding: 4.5rem 0 2rem;
  font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
  position: relative;
  overflow: hidden;
}

.site-footer::before {
  content: '';
  position: absolute;
  top: 0;
  left: 20%;
  right: 20%;
  height: 1px;
  background: linear-gradient(90deg, transparent, rgba(242, 145, 43, 0.45), transparent);
}

.footer-container {
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 1.5rem;
}

.footer-grid {
  display: grid;
  grid-template-columns: 1.35fr 1fr 1.05fr 1.25fr;
  gap: 2.75rem;
  padding-bottom: 3.5rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

/* Brand Column */
.brand-col {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.footer-brand {
  display: inline-flex;
  align-items: center;
  gap: 0.85rem;
  text-decoration: none;
}

.brand-logo-frame {
  width: 44px;
  height: 44px;
  background: #ffffff;
  border-radius: 12px;
  padding: 3px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
  border: 1px solid rgba(255, 255, 255, 0.35);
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
  font-size: 1.05rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.02em;
}

.brand-highlight {
  color: #ffc26c;
}

.brand-tagline {
  margin-top: 0.2rem;
  font-size: 0.62rem;
  font-weight: 800;
  letter-spacing: 0.14em;
  color: #f2912b;
  font-family: 'JetBrains Mono', monospace;
}

.brand-desc {
  font-size: 0.88rem;
  line-height: 1.65;
  color: #94a3b8;
  margin: 0;
}

.campus-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.45rem 0.85rem;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  font-size: 0.76rem;
  font-weight: 700;
  color: #d1d5db;
  width: fit-content;
}

.footer-cta-wrap {
  margin-top: 0.35rem;
}

.footer-cta-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.65rem 1.25rem;
  border-radius: 12px;
  background: linear-gradient(135deg, #ffc26c, #f2912b);
  color: #061c39 !important;
  font-weight: 850;
  font-size: 0.88rem;
  text-decoration: none;
  box-shadow: 0 6px 20px rgba(242, 145, 43, 0.3);
  transition: all 0.2s ease;
  width: fit-content;
}

.footer-cta-btn:hover {
  background: linear-gradient(135deg, #ffd38f, #f59e0b);
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(242, 145, 43, 0.45);
  color: #041226 !important;
}

/* Column Headings */
.footer-col-title {
  color: #ffc26c;
  font-size: 0.8rem;
  font-weight: 850;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  margin: 0 0 1.25rem;
  font-family: 'JetBrains Mono', monospace;
}

/* Link Lists */
.footer-link-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.footer-link-list a {
  color: #94a3b8;
  font-size: 0.88rem;
  text-decoration: none;
  transition: all 0.18s ease;
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
}

.footer-link-list a:hover {
  color: #ffffff;
  transform: translateX(3px);
}

/* Contact Column */
.contact-details {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.contact-item {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
}

.contact-icon {
  margin-top: 3px;
  flex-shrink: 0;
}

.contact-item strong {
  display: block;
  font-size: 0.78rem;
  font-weight: 750;
  color: #e2e8f0;
  margin-bottom: 0.15rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.contact-item p {
  margin: 0;
  font-size: 0.85rem;
  line-height: 1.5;
  color: #94a3b8;
}

.contact-item a {
  color: #94a3b8;
  text-decoration: none;
  transition: color 0.18s;
}

.contact-item a:hover {
  color: #ffffff;
}

/* Footer Bottom Bar */
.footer-bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.5rem;
  padding-top: 1.75rem;
  font-size: 0.82rem;
  color: #64748b;
  flex-wrap: wrap;
}

.footer-copyright {
  color: #94a3b8;
}

.footer-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  color: #94a3b8;
  font-size: 0.8rem;
  font-weight: 600;
}

.footer-legal {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.footer-legal a {
  color: #64748b;
  text-decoration: none;
  transition: color 0.18s;
}

.footer-legal a:hover {
  color: #cbd5e1;
}

.cookie-settings-btn,
.pwa-install-footer-btn {
  background: transparent;
  border: none;
  padding: 0;
  color: #64748b;
  font-family: inherit;
  font-size: inherit;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  transition: color 0.18s;
}

.cookie-settings-btn:hover,
.pwa-install-footer-btn:hover {
  color: #ffc878;
}

.footer-legal .sep {
  color: #475569;
}

/* Accent Utilities */
.text-gold {
  color: #ffc26c !important;
}

.text-emerald {
  color: #10b981 !important;
}

/* Responsive */
@media (max-width: 1024px) {
  .footer-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 2.25rem;
  }
}

@media (max-width: 640px) {
  .site-footer {
    padding: 3.5rem 0 1.5rem;
  }

  .footer-grid {
    grid-template-columns: 1fr;
    gap: 2rem;
  }

  .footer-bottom {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
}
</style>
