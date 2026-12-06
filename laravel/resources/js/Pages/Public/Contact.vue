<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Icon from '@/Components/Icon.vue';
import FlashAlert from '@/Components/FlashAlert.vue';

const props = defineProps<{
  contact?: {
    address?: string;
    email?: string;
    phones?: string[];
  };
  contactDirectory?: {
    categories?: Record<string, string[]>;
  };
  flash?: {
    success?: string | null;
    error?: string | null;
  };
}>();

const form = useForm({
  name: '',
  phone: '',
  email: '',
  subject: '',
  message: '',
  website: '', // Honeypot field
});

function submitContact() {
  form.post('/contact', {
    preserveScroll: true,
    onSuccess: () => {
      form.reset('name', 'phone', 'email', 'subject', 'message');
    },
  });
}
</script>

<template>
  <PublicLayout>
    <Head title="Contact | SmartEdge Tech Academy" />

    <section class="page-banner">
      <div class="container">
        <span class="eyebrow">Contact SmartEdge</span>
        <h1>Connect with Admissions, Student Support or Partnerships</h1>
        <p>Reach our team in Paynesville, Montserrado County, Liberia or send a direct message to the relevant academy unit.</p>
      </div>
    </section>

    <section class="section">
      <div class="container split">
        <!-- Contact Directory & Location -->
        <div class="card textile-card">
          <span class="eyebrow">Campus &amp; Direct Channels</span>
          <h2>SmartEdge Tech Academy</h2>
          <p>
            <Icon name="map-pin" style="margin-right:6px; color:var(--blue);" />
            <strong>Location:</strong> {{ props.contact?.address || 'Paynesville, Montserrado County, Liberia' }}
          </p>
          <p>
            <Icon name="mail" style="margin-right:6px; color:var(--blue);" />
            <strong>Email:</strong>
            <a :href="`mailto:${props.contact?.email || 'info@smartedgetech-academy.net'}`" style="color:var(--blue); font-weight:800; margin-left:4px;">
              {{ props.contact?.email || 'info@smartedgetech-academy.net' }}
            </a>
          </p>
          <p>
            <Icon name="phone" style="margin-right:6px; color:var(--blue);" />
            <strong>Phones:</strong> {{ (props.contact?.phones || []).join(' / ') }}
          </p>
          <div class="btn-row" style="margin:1rem 0">
            <Link class="btn btn-primary" href="/apply">
              <Icon name="file-text" style="margin-right:6px;" /> Apply Online
            </Link>
            <Link class="btn btn-blue" href="/programs">
              <Icon name="book-open" style="margin-right:6px;" /> Explore Short Courses
            </Link>
          </div>

          <h3 style="margin-top:1.5rem; font-size:1.15rem; font-weight:800;">Direct Email Directory</h3>
          <div class="table-wrap" style="margin-top:.65rem">
            <table class="directory-table" style="min-width: 100%;">
              <caption class="sr-only">SmartEdge email directory</caption>
              <thead>
                <tr>
                  <th>Office / Category</th>
                  <th>Primary Contacts</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(emails, office) in (props.contactDirectory?.categories || {})" :key="office">
                  <td><strong>{{ office }}</strong></td>
                  <td>
                    <a
                      v-for="email in emails.slice(0, 3)"
                      :key="email"
                      :href="`mailto:${email}`"
                      class="directory-email-link"
                    >
                      {{ email }}
                    </a>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Contact Submission Form -->
        <form class="form-card textile-card" @submit.prevent="submitContact">
          <FlashAlert :flash="props.flash" />

          <span class="eyebrow">Send a Message</span>
          <h2>Request information or support</h2>

          <div v-if="form.recentlySuccessful" class="notice notice-success" style="margin-bottom:1rem">
            <Icon name="check" style="margin-right:6px;" /> Thank you! Your inquiry has been routed to the appropriate department.
          </div>

          <!-- Honeypot -->
          <input v-model="form.website" type="text" style="display:none;" tabindex="-1" autocomplete="off">

          <div class="form-grid">
            <label>
              Full name *
              <input v-model="form.name" class="input" required autocomplete="name">
              <span v-if="form.errors.name" style="color:var(--danger); font-size:0.78rem;">{{ form.errors.name }}</span>
            </label>

            <label>
              Phone or WhatsApp
              <input v-model="form.phone" class="input" autocomplete="tel">
              <span v-if="form.errors.phone" style="color:var(--danger); font-size:0.78rem;">{{ form.errors.phone }}</span>
            </label>

            <label class="full">
              Email address *
              <input v-model="form.email" class="input" type="email" required autocomplete="email">
              <span v-if="form.errors.email" style="color:var(--danger); font-size:0.78rem;">{{ form.errors.email }}</span>
            </label>

            <label class="full">
              Department or subject *
              <select v-model="form.subject" class="input" required>
                <option value="">Select an academy unit</option>
                <option value="Admissions &amp; Enrollment">Admissions &amp; Enrollment</option>
                <option value="Academic Programs &amp; Faculty">Academic Programs &amp; Faculty</option>
                <option value="Student Affairs &amp; Welfare">Student Affairs &amp; Welfare</option>
                <option value="Finance &amp; Tuition Payment">Finance &amp; Tuition Payment</option>
                <option value="Industry Placement &amp; Careers">Industry Placement &amp; Careers</option>
                <option value="General Inquiry">General Inquiry</option>
              </select>
              <span v-if="form.errors.subject" style="color:var(--danger); font-size:0.78rem;">{{ form.errors.subject }}</span>
            </label>

            <label class="full">
              Message *
              <textarea v-model="form.message" class="input" rows="4" required placeholder="Describe your question or how we can help you..." />
              <span v-if="form.errors.message" style="color:var(--danger); font-size:0.78rem;">{{ form.errors.message }}</span>
            </label>

            <div class="full" style="margin-top:0.5rem;">
              <button type="submit" class="btn btn-primary" :disabled="form.processing" style="width:100%;">
                <Icon name="send" style="margin-right:6px;" />
                {{ form.processing ? 'Sending Inquiry...' : 'Send Message' }}
              </button>
            </div>
          </div>
        </form>
      </div>
    </section>
  </PublicLayout>
</template>

<style scoped>
.directory-table {
  min-width: 100% !important;
  width: 100%;
}

.directory-email-link {
  color: var(--blue);
  font-weight: 800;
  display: block;
  line-height: 1.6;
  overflow-wrap: anywhere;
  word-break: break-all;
}

@media (max-width: 768px) {
  .btn-row {
    flex-direction: column;
  }
  .btn-row .btn {
    width: 100%;
    justify-content: center;
  }
}
</style>

