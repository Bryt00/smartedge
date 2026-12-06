<script setup lang="ts">
import { computed, type StyleValue } from 'vue';

const props = withDefaults(
  defineProps<{
    name: string;
    size?: string | number;
    class?: string;
    style?: StyleValue;
    strokeWidth?: number | string;
  }>(),
  {
    size: '1em',
    class: '',
    style: undefined,
    strokeWidth: 2,
  }
);

const canonicalName = computed(() => {
  const n = String(props.name).trim();
  switch (n) {
    case '\u{1F393}':
    case 'academic-cap':
    case 'graduation-cap':
    case 'graduate':
      return 'graduation-cap';
    case '\u{1F6E1}':
    case 'shield':
    case 'security':
    case 'mfa':
      return 'shield';
    case '\u{1F4C2}':
    case 'folder':
    case 'cases':
      return 'folder';
    case '\u{1F4B3}':
    case 'credit-card':
    case 'card':
    case 'billing':
      return 'credit-card';
    case '\u{1F5A8}':
    case '\u{1F5A8}\u{FE0F}':
    case 'printer':
    case 'print':
      return 'printer';
    case '\u{1F4CE}':
    case 'paperclip':
    case 'attachment':
      return 'paperclip';
    case '\u{2715}':
    case '\u{274C}':
    case 'x':
    case 'close':
    case 'cancel':
    case 'deny':
      return 'x';
    case '\u{2713}':
    case 'check':
    case 'checkmark':
    case 'approved':
    case 'success':
      return 'check';
    case 'check-circle':
      return 'check-circle';
    case '\u{26A0}':
    case '\u{26A0}\u{FE0F}':
    case 'warning':
    case 'alert':
    case 'advisory':
      return 'alert-triangle';
    case '\u{1F6A8}':
    case 'siren':
    case 'breach':
    case 'urgent':
    case 'critical':
      return 'alert-circle';
    case '\u{1F4AC}':
    case 'chat':
    case 'message':
    case 'comment':
      return 'message-square';
    case '\u{1F465}':
    case 'users':
    case 'students':
    case 'learners':
    case 'team':
      return 'users';
    case '\u{1F464}':
    case 'user':
    case 'person':
    case 'profile':
    case 'staff':
      return 'user';
    case 'user-check':
    case '\u{265F}':
      return 'user-check';
    case '\u{1F4E2}':
    case 'megaphone':
    case 'broadcast':
    case 'announcement':
      return 'megaphone';
    case '\u{23F1}':
    case 'clock':
    case 'timer':
    case 'quiz':
    case 'time':
      return 'clock';
    case '\u{1F3DB}':
    case 'landmark':
    case 'building':
    case 'institution':
    case 'departments':
      return 'landmark';
    case '\u{1F4DA}':
    case 'book-open':
    case 'courses':
    case 'curriculum':
      return 'book-open';
    case '\u{1F4D6}':
    case 'book':
    case 'reading':
    case 'lecture':
      return 'book';
    case '\u{1F4CB}':
    case 'clipboard':
    case 'records':
    case 'dossier':
    case 'checklist':
      return 'clipboard';
    case '\u{1F4C5}':
    case 'calendar':
    case 'timetable':
    case 'schedule':
      return 'calendar';
    case '\u{1F517}':
    case 'link':
    case 'credential':
    case 'url':
      return 'link';
    case '\u{1F4F1}':
    case 'mobile':
    case 'phone':
    case 'momo':
      return 'phone';
    case '\u{1F512}':
    case 'lock':
    case 'padlock':
    case 'secure':
      return 'lock';
    case '\u{1F310}':
    case 'globe':
    case 'sitewide':
    case 'online':
      return 'globe';
    case '\u{26A1}':
    case 'zap':
    case 'bolt':
    case 'quick':
      return 'zap';
    case '\u{2709}\u{FE0F}':
    case '\u{2709}':
    case 'mail':
    case 'email':
      return 'mail';
    case '\u{1F9EA}':
    case 'flask':
    case 'lab':
    case 'assessment':
      return 'flask';
    case '\u{1F3C5}':
    case 'award':
    case 'certificate':
    case 'honor':
      return 'award';
    case '\u{1F3F7}':
    case 'tag':
    case 'discount':
    case 'category':
      return 'tag';
    case '\u{1F441}':
    case 'eye':
    case 'preview':
    case 'view':
      return 'eye';
    case 'eye-off':
    case 'hide':
      return 'eye-off';
    case '\u{1F50D}':
    case 'search':
    case 'inspect':
    case 'lookup':
      return 'search';
    case '\u{270E}':
    case 'edit':
    case 'pencil':
    case 'modify':
      return 'edit';
    case '\u{1F3AC}':
    case 'video':
    case 'play':
    case 'stream':
      return 'video';
    case 'youtube':
      return 'youtube';
    case 'external-link':
      return 'external-link';
    case '\u{1F4E4}':
    case 'upload':
    case 'deliverable':
      return 'upload';
    case '\u{1F4E5}':
    case 'download':
      return 'download';
    case '\u{1F511}':
    case 'key':
    case 'token':
    case 'recovery':
    case '\u{26BF}':
      return 'key';
    case '\u{1F3A4}':
    case 'mic':
    case 'microphone':
    case 'voice':
      return 'mic';
    case '\u{1F507}':
    case 'volume-x':
    case 'mute':
      return 'volume-x';
    case '\u{1F50A}':
    case 'volume-2':
    case 'speak':
      return 'volume-2';
    case '\u{27A4}':
    case '\u{2708}':
    case 'send':
      return 'send';
    case '\u{21E5}':
    case 'log-out':
    case 'logout':
    case 'signout':
      return 'log-out';
    case '\u{2318}':
    case 'help-circle':
    case 'life-buoy':
    case 'helpdesk':
      return 'life-buoy';
    case '\u{25A6}':
    case 'grid':
    case 'workspace':
    case 'dashboard':
      return 'grid';
    case '\u{25C8}':
    case 'crown':
    case 'super-admin':
      return 'crown';
    case '\u{2605}':
    case 'star':
    case 'director':
      return 'star';
    case '\u{25A4}':
    case 'file-text':
    case 'registrar':
      return 'file-text';
    case 'menu':
    case 'hamburger':
      return 'menu';
    case 'settings':
    case 'config':
    case 'gear':
      return 'settings';
    case 'sliders':
    case 'adjust':
      return 'sliders';
    case '\u{23F3}':
    case 'hourglass':
    case 'pending':
      return 'hourglass';
    case '\u{1F389}':
    case 'trophy':
      return 'trophy';
    case '\u{1F4CC}':
    case 'pin':
      return 'pin';
    case '\u{21BB}':
    case 'refresh':
    case 'refresh-cw':
      return 'refresh-cw';
    case '\u{1F49A}':
    case 'activity':
    case 'heart':
    case 'health':
      return 'activity';
    case '\u{1F4D1}':
    case 'receipt':
    case 'cheque':
      return 'receipt';
    case '\u{1F3EB}':
    case 'school':
    case 'classroom':
    case 'facility':
      return 'school';
    case '\u{23F8}':
    case 'pause':
      return 'pause';
    case '\u{1F4BC}':
    case 'briefcase':
      return 'briefcase';
    case '$':
    case 'dollar-sign':
    case 'finance':
      return 'dollar-sign';
    case '\u{1F514}':
    case 'bell':
    case 'notification':
    case 'notifications':
      return 'bell';
    default:
      return n || 'grid';
  }
});

const dimension = computed(() => {
  if (props.size === undefined || props.size === null || props.size === '') {
    return '1em';
  }
  if (typeof props.size === 'number') {
    return `${props.size}px`;
  }
  const str = String(props.size).trim();
  if (/^[-+]?[0-9]*\.?[0-9]+$/.test(str)) {
    return `${str}px`;
  }
  return str;
});

const svgStyle = computed<Record<string, string>>(() => {
  const d = dimension.value;
  const base: Record<string, string> = {
    display: 'inline-block',
    'vertical-align': '-0.15em',
    fill: 'none',
    stroke: 'currentColor',
    'stroke-width': String(props.strokeWidth ?? 2),
    'stroke-linecap': 'round',
    'stroke-linejoin': 'round',
    width: d,
    height: d,
    'min-width': d,
    'min-height': d,
    'max-width': d,
    'max-height': d,
    'flex-shrink': '0',
  };

  if (props.style) {
    if (typeof props.style === 'string') {
      props.style.split(';').forEach((rule) => {
        const colon = rule.indexOf(':');
        if (colon > 0) {
          const propName = rule.slice(0, colon).trim();
          const propVal = rule.slice(colon + 1).trim();
          if (propName && propVal && propVal !== 'undefined') {
            base[propName] = propVal;
          }
        }
      });
    } else if (typeof props.style === 'object' && props.style !== null) {
      Object.assign(base, props.style);
    }
  }

  return base;
});
</script>

<template>
  <svg
    :width="dimension"
    :height="dimension"
    viewBox="0 0 24 24"
    aria-hidden="true"
    :class="['icon', props.class]"
    :style="svgStyle"
  >
    <polyline v-if="canonicalName === 'check'" points="20 6 9 17 4 12" />
    <g v-else-if="canonicalName === 'menu'">
      <line x1="3" y1="12" x2="21" y2="12" />
      <line x1="3" y1="6" x2="21" y2="6" />
      <line x1="3" y1="18" x2="21" y2="18" />
    </g>
    <g v-else-if="canonicalName === 'check-circle'">
      <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
      <polyline points="22 4 12 14.01 9 11.01" />
    </g>
    <g v-else-if="canonicalName === 'x'">
      <line x1="18" y1="6" x2="6" y2="18" />
      <line x1="6" y1="6" x2="18" y2="18" />
    </g>
    <g v-else-if="canonicalName === 'x-circle'">
      <circle cx="12" cy="12" r="10" />
      <line x1="15" y1="9" x2="9" y2="15" />
      <line x1="9" y1="9" x2="15" y2="15" />
    </g>
    <g v-else-if="canonicalName === 'alert-triangle'">
      <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
      <line x1="12" y1="9" x2="12" y2="13" />
      <line x1="12" y1="17" x2="12.01" y2="17" />
    </g>
    <g v-else-if="canonicalName === 'alert-circle'">
      <circle cx="12" cy="12" r="10" />
      <line x1="12" y1="8" x2="12" y2="12" />
      <line x1="12" y1="16" x2="12.01" y2="16" />
    </g>
    <g v-else-if="canonicalName === 'graduation-cap'">
      <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
      <path d="M6 12v5c3 3 9 3 12 0v-5" />
    </g>
    <path v-else-if="canonicalName === 'shield'" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
    <path v-else-if="canonicalName === 'folder'" d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z" />
    <g v-else-if="canonicalName === 'credit-card'">
      <rect x="1" y="4" width="22" height="16" rx="2" ry="2" />
      <line x1="1" y1="10" x2="23" y2="10" />
    </g>
    <g v-else-if="canonicalName === 'printer'">
      <polyline points="6 9 6 2 18 2 18 9" />
      <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
      <rect x="6" y="14" width="12" height="8" />
    </g>
    <path v-else-if="canonicalName === 'paperclip'" d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48" />
    <path v-else-if="canonicalName === 'message-square'" d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
    <g v-else-if="canonicalName === 'users'">
      <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
      <circle cx="9" cy="7" r="4" />
      <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
      <path d="M16 3.13a4 4 0 0 1 0 7.75" />
    </g>
    <g v-else-if="canonicalName === 'user'">
      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
      <circle cx="12" cy="7" r="4" />
    </g>
    <g v-else-if="canonicalName === 'user-check'">
      <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
      <circle cx="8.5" cy="7" r="4" />
      <polyline points="17 11 19 13 23 9" />
    </g>
    <g v-else-if="canonicalName === 'megaphone'">
      <path d="M11 16.8a3 3 0 1 1-5.8-1.6" />
      <path d="M19 8c1.5 1.5 1.5 4.5 0 6" />
      <path d="M22 6c3 3 3 9 0 12" />
      <path d="M13 14l-4 4H5l-2-2v-4l2-2h4l4 4V4l7 3v6l-7 3z" />
    </g>
    <g v-else-if="canonicalName === 'clock'">
      <circle cx="12" cy="12" r="10" />
      <polyline points="12 6 12 12 16 14" />
    </g>
    <g v-else-if="canonicalName === 'landmark'">
      <line x1="3" y1="22" x2="21" y2="22" />
      <line x1="6" y1="18" x2="6" y2="11" />
      <line x1="10" y1="18" x2="10" y2="11" />
      <line x1="14" y1="18" x2="14" y2="11" />
      <line x1="18" y1="18" x2="18" y2="11" />
      <polygon points="12 2 20 7 4 7" />
    </g>
    <g v-else-if="canonicalName === 'book-open'">
      <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
      <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
    </g>
    <g v-else-if="canonicalName === 'book'">
      <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
      <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
    </g>
    <g v-else-if="canonicalName === 'clipboard'">
      <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
      <rect x="8" y="2" width="8" height="4" rx="1" ry="1" />
    </g>
    <g v-else-if="canonicalName === 'calendar'">
      <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
      <line x1="16" y1="2" x2="16" y2="6" />
      <line x1="8" y1="2" x2="8" y2="6" />
      <line x1="3" y1="10" x2="21" y2="10" />
    </g>
    <g v-else-if="canonicalName === 'link'">
      <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
      <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
    </g>
    <g v-else-if="canonicalName === 'phone'">
      <rect x="5" y="2" width="14" height="20" rx="2" ry="2" />
      <line x1="12" y1="18" x2="12.01" y2="18" />
    </g>
    <g v-else-if="canonicalName === 'lock'">
      <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
      <path d="M7 11V7a5 5 0 0 1 10 0v4" />
    </g>
    <g v-else-if="canonicalName === 'globe'">
      <circle cx="12" cy="12" r="10" />
      <line x1="2" y1="12" x2="22" y2="12" />
      <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
    </g>
    <polygon v-else-if="canonicalName === 'zap'" points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
    <g v-else-if="canonicalName === 'mail'">
      <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
      <polyline points="22,6 12,13 2,6" />
    </g>
    <g v-else-if="canonicalName === 'flask'">
      <path d="M10 2v7.31L4.17 19.46A2 2 0 0 0 5.86 22h12.28a2 2 0 0 0 1.69-2.54L14 9.31V2" />
      <line x1="8.5" y1="2" x2="15.5" y2="2" />
      <line x1="7" y1="16" x2="17" y2="16" />
    </g>
    <g v-else-if="canonicalName === 'award'">
      <circle cx="12" cy="8" r="7" />
      <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88" />
    </g>
    <g v-else-if="canonicalName === 'tag'">
      <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z" />
      <line x1="7" y1="7" x2="7.01" y2="7" />
    </g>
    <g v-else-if="canonicalName === 'eye'">
      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
      <circle cx="12" cy="12" r="3" />
    </g>
    <g v-else-if="canonicalName === 'eye-off'">
      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
      <line x1="1" y1="1" x2="23" y2="23" />
    </g>
    <g v-else-if="canonicalName === 'search'">
      <circle cx="11" cy="11" r="8" />
      <line x1="21" y1="21" x2="16.65" y2="16.65" />
    </g>
    <g v-else-if="canonicalName === 'edit'">
      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
    </g>
    <g v-else-if="canonicalName === 'video'">
      <polygon points="23 7 16 12 23 17 23 7" />
      <rect x="1" y="5" width="15" height="14" rx="2" ry="2" />
    </g>
    <g v-else-if="canonicalName === 'upload'">
      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
      <polyline points="17 8 12 3 7 8" />
      <line x1="12" y1="3" x2="12" y2="15" />
    </g>
    <g v-else-if="canonicalName === 'download'">
      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
      <polyline points="7 10 12 15 17 10" />
      <line x1="12" y1="15" x2="12" y2="3" />
    </g>
    <g v-else-if="canonicalName === 'key'">
      <path d="M21 2l-2 2m-1.5 1.5L14 9l-3 3-2-2-4 4 2 2-3 3 2 2 5-5-2-2 3-3 3.5-3.5" />
      <circle cx="7.5" cy="16.5" r="1.5" />
    </g>
    <g v-else-if="canonicalName === 'mic'">
      <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z" />
      <path d="M19 10v2a7 7 0 0 1-14 0v-2" />
      <line x1="12" y1="19" x2="12" y2="23" />
      <line x1="8" y1="23" x2="16" y2="23" />
    </g>
    <g v-else-if="canonicalName === 'volume-x'">
      <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" />
      <line x1="23" y1="9" x2="17" y2="15" />
      <line x1="17" y1="9" x2="23" y2="15" />
    </g>
    <g v-else-if="canonicalName === 'send'">
      <line x1="22" y1="2" x2="11" y2="13" />
      <polygon points="22 2 15 22 11 13 2 9 22 2" />
    </g>
    <g v-else-if="canonicalName === 'log-out'">
      <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
      <polyline points="16 17 21 12 16 7" />
      <line x1="21" y1="12" x2="9" y2="12" />
    </g>
    <g v-else-if="canonicalName === 'life-buoy'">
      <circle cx="12" cy="12" r="10" />
      <circle cx="12" cy="12" r="4" />
      <line x1="4.93" y1="4.93" x2="9.17" y2="9.17" />
      <line x1="14.83" y1="14.83" x2="19.07" y2="19.07" />
      <line x1="14.83" y1="9.17" x2="19.07" y2="4.93" />
      <line x1="4.93" y1="19.07" x2="9.17" y2="14.83" />
    </g>
    <g v-else-if="canonicalName === 'crown'">
      <path d="M2 4l3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14v2H5z" />
    </g>
    <polygon v-else-if="canonicalName === 'star'" points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
    <g v-else-if="canonicalName === 'file-text'">
      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
      <polyline points="14 2 14 8 20 8" />
      <line x1="16" y1="13" x2="8" y2="13" />
      <line x1="16" y1="17" x2="8" y2="17" />
      <polyline points="10 9 9 9 8 9" />
    </g>
    <g v-else-if="canonicalName === 'settings'">
      <circle cx="12" cy="12" r="3" />
      <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z" />
    </g>
    <g v-else-if="canonicalName === 'sliders'">
      <line x1="4" y1="21" x2="4" y2="14" />
      <line x1="4" y1="10" x2="4" y2="3" />
      <line x1="12" y1="21" x2="12" y2="12" />
      <line x1="12" y1="8" x2="12" y2="3" />
      <line x1="20" y1="21" x2="20" y2="16" />
      <line x1="20" y1="12" x2="20" y2="3" />
      <line x1="1" y1="14" x2="7" y2="14" />
      <line x1="9" y1="8" x2="15" y2="8" />
      <line x1="17" y1="16" x2="23" y2="16" />
    </g>
    <g v-else-if="canonicalName === 'hourglass'">
      <path d="M5 22h14" />
      <path d="M5 2h14" />
      <path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22" />
      <path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2" />
    </g>
    <g v-else-if="canonicalName === 'trophy'">
      <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6" />
      <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18" />
      <path d="M4 22h16" />
      <path d="M10 14.66V17c0 .55-.45 1-1 1H8c-.55 0-1 .45-1 1v1h10v-1c0-.55-.45-1-1-1h-1c-.55 0-1-.45-1-1v-2.34" />
      <path d="M18 2H6v7a6 6 0 0 0 12 0V2z" />
    </g>
    <g v-else-if="canonicalName === 'dollar-sign'">
      <line x1="12" y1="1" x2="12" y2="23" />
      <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
    </g>
    <g v-else-if="canonicalName === 'bell'">
      <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
      <path d="M13.73 21a2 2 0 0 1-3.46 0" />
    </g>
    <g v-else-if="canonicalName === 'external-link'">
      <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
      <polyline points="15 3 21 3 21 9" />
      <line x1="10" y1="14" x2="21" y2="3" />
    </g>
    <g v-else-if="canonicalName === 'youtube'">
      <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19.1c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.43z" />
      <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02" fill="currentColor" />
    </g>
    <!-- Default: Grid -->
    <g v-else>
      <rect x="3" y="3" width="7" height="7" />
      <rect x="14" y="3" width="7" height="7" />
      <rect x="14" y="14" width="7" height="7" />
      <rect x="3" y="14" width="7" height="7" />
    </g>
  </svg>
</template>

<style scoped>
svg.icon {
  display: inline-block;
  vertical-align: -0.15em;
  flex-shrink: 0;
  box-sizing: content-box;
}
</style>
