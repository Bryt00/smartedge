;(function () {
  'use strict'
  const D = window.SmartEdgeData || {}
  if (Array.isArray(window.SmartEdgeInitialDepartments) && window.SmartEdgeInitialDepartments.length) {
    D.departments = window.SmartEdgeInitialDepartments
  }
  if (Array.isArray(window.SmartEdgeInitialStaff) && window.SmartEdgeInitialStaff.length) {
    D.staff = window.SmartEdgeInitialStaff
  }
  const app = document.getElementById('app')
  const page = document.body.dataset.page || 'home'
  const isMvcRendered = document.body.dataset.mvcRendered === 'true'
  const q = new URLSearchParams(location.search)
  const protectedPages = new Set([
    'super-admin',
    'academy-director',
    'admissions-control',
    'department',
    'finance',
    'student',
    'instructor',
    'change-password'
  ])
  let session = window.SmartEdgeServerSession || null
  let cases = Array.isArray(window.SmartEdgeInitialCases) ? window.SmartEdgeInitialCases : []
  let assignments = Array.isArray(window.SmartEdgeInitialAssignments) ? window.SmartEdgeInitialAssignments : []
  let csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  let lastFocus = null
  let recognition = null
  let voiceOutput = localStorage.getItem('smartedge_voice_output') === 'true'
  const esc = (v = '') =>
    String(v).replace(
      /[&<>"']/g,
      c =>
        ({
          '&': '&amp;',
          '<': '&lt;',
          '>': '&gt;',
          '"': '&quot;',
          "'": '&#039;'
        }[c])
    )
  const img = n => `assets/images/${encodeURIComponent(n).replace(/%2F/g, '/')}`
  const slug = s =>
    String(s || '')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-|-$/g, '')

  async function getCsrf () {
    if (csrf) return csrf
    const r = await fetch('api/csrf.php', {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' }
    })
    const j = await r.json()
    csrf = j.token || ''
    return csrf
  }
  async function api (url, options = {}) {
    const init = {
      credentials: 'same-origin',
      headers: { Accept: 'application/json', ...(options.headers || {}) },
      ...options
    }
    if (init.method && init.method !== 'GET') {
      init.headers['Content-Type'] = 'application/json'
      init.headers['X-CSRF-Token'] = await getCsrf()
    }
    const r = await fetch(url, init)
    let j = {}
    try {
      j = await r.json()
    } catch (_) {
      j = { ok: false, error: 'The server returned an invalid response.' }
    }
    if (!r.ok) throw new Error(j.error || `Request failed (${r.status}).`)
    return j
  }
  async function loadSecure () {
    if (!protectedPages.has(page)) return
    if (isMvcRendered && (cases.length || assignments.length || session)) return
    try {
      const j = await api('api/secure-data.php')
      session = j.session || session
      Object.assign(D, j)
      cases = j.cases || []
      assignments = j.assignments || []
    } catch (e) {
      if (!isMvcRendered) renderServiceError(e.message)
      throw e
    }
  }
  function currentRole () {
    return session?.role || 'public'
  }
  function currentDeptSlug () {
    return (
      session?.department_slug ||
      session?.department ||
      (currentRole() === 'finance' ? 'finance-student-accounts' : '')
    )
  }
  function deptBySlug (s) {
    return (
      (D.departments || []).find(d => d.slug === s) || (D.departments || [])[0]
    )
  }
  function staffById (id) {
    return (D.staff || []).find(s => s.id === id)
  }
  function assignmentsFor (s) {
    return assignments
      .filter(a => a.department === s)
      .map(a => ({ ...a, staff: a.staff || staffById(a.staffId) }))
      .filter(a => a.staff)
  }
  function casesFor (s) {
    return s === '*' ? cases : cases.filter(c => c.department === s)
  }
  function statusClass (s) {
    return slug(s)
  }
  function canAssign () {
    return ['super_admin', 'academy_director'].includes(currentRole())
  }
  function canDecide (dept) {
    const role = currentRole()
    return (
      role === 'academy_director' ||
      (role === 'admissions_leadership' && dept === 'admissions-enrollment') ||
      (role === 'department_lead' && currentDeptSlug() === dept) ||
      (role === 'finance' && dept === 'finance-student-accounts')
    )
  }
  function canAdvance (dept) {
    const role = currentRole()
    return (
      canDecide(dept) ||
      role === 'super_admin' ||
      (['department_lead', 'department_officer', 'finance'].includes(role) &&
        currentDeptSlug() === dept)
    )
  }
  function canViewAll () {
    return [
      'super_admin',
      'academy_director',
      'admissions_leadership'
    ].includes(currentRole())
  }

  function toast (message, type = 'info') {
    let t = document.querySelector('.toast')
    if (!t) {
      t = document.createElement('div')
      t.className = 'toast'
      t.setAttribute('role', 'status')
      t.setAttribute('aria-live', 'polite')
      document.body.appendChild(t)
    }
    t.textContent = message
    t.dataset.type = type
    t.classList.add('show')
    clearTimeout(window.__toast)
    window.__toast = setTimeout(() => t.classList.remove('show'), 3200)
  }
  function openModal (title, html) {
    lastFocus = document.activeElement
    const m = document.getElementById('modal')
    if (!m) return
    document.getElementById('modal-title').textContent = title
    document.getElementById('modal-body').innerHTML = html
    m.classList.add('open')
    m.setAttribute('aria-hidden', 'false')
    setTimeout(
      () => m.querySelector('button,input,select,textarea,a[href]')?.focus(),
      0
    )
  }
  function closeModal () {
    ;['modal', 'mobile-modal'].forEach(id => {
      const m = document.getElementById(id)
      m?.classList.remove('open')
      m?.setAttribute('aria-hidden', 'true')
    })
    if (lastFocus instanceof HTMLElement) lastFocus.focus()
  }
  function trapDialog (e) {
    const m = e.target.closest('.modal.open,.chat-panel.open')
    if (!m || e.key !== 'Tab') return
    const f = [
      ...m.querySelectorAll(
        'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])'
      )
    ].filter(x => x.offsetParent !== null)
    if (!f.length) return
    const first = f[0],
      last = f[f.length - 1]
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault()
      last.focus()
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault()
      first.focus()
    }
  }

  function siteHeader (active) {
    return `<header class="site-header"><a class="brand" href="index.html"><img class="brand-logo" src="${img(
      'smartedge-logo.png'
    )}" alt="SmartEdge Tech Academy logo"><span class="brand-copy"><strong>SmartEdge Tech Academy</strong><small>CODE · INNOVATE · ELEVATE</small></span></a><nav class="top-nav" aria-label="Main navigation"><a class="${
      active === 'home' ? 'active' : ''
    }" href="index.html">Home</a><a class="${
      active === 'programs' ? 'active' : ''
    }" href="programs.html">Programs</a><div class="dropdown"><button class="nav-trigger" type="button" aria-expanded="false" aria-controls="portal-submenu">Portals <span aria-hidden="true">▾</span></button><div class="submenu" id="portal-submenu"><a href="portal-management.html">Management Portal</a><a href="portal-instructor.html">Instructor Portal</a><a href="portal-student.html">Student Portal</a><a href="portals.html">Department Services</a></div></div><a class="${
      active === 'contact' ? 'active' : ''
    }" href="contact.html">Contact</a><a href="apply.html">Start your future</a></nav><div class="header-actions"><button class="btn btn-install btn-sm" type="button" data-install-app>Install SmartEdge</button><a class="btn btn-primary btn-sm" href="apply.html">Apply now</a><button class="menu-toggle" type="button" aria-label="Open navigation">☰</button></div></header>`
  }
  function footer () {
    const phones = (D.contact?.phoneLinks || [])
      .map(p => `<a href="${p.href}">${esc(p.label)}</a>`)
      .join('<br>')
    return `<footer class="footer"><div class="footer-grid"><div><a class="brand" href="index.html"><img class="brand-logo" src="${img(
      'smartedge-logo.png'
    )}" alt="SmartEdge logo"><span class="brand-copy"><strong>SmartEdge Tech Academy</strong><small>BUILDING LIBERIA'S DIGITAL FUTURE</small></span></a><p>Practical technology education, responsive student services and connected institutional support.</p><a class="btn btn-primary btn-sm" href="apply.html">Start your future</a></div><div><h2 class="footer-heading">Programs</h2><p><a href="programs.html">Software Engineering</a><br><a href="programs.html">Web Development</a><br><a href="programs.html">Network Administration</a><br><a href="programs.html">Database Systems</a></p></div><div><h2 class="footer-heading">Portals</h2><p><a href="portal-management.html">Management</a><br><a href="portal-student.html">Student</a><br><a href="portal-instructor.html">Instructor</a><br><a href="portals.html">Department Services</a></p></div><div><h2 class="footer-heading">Get in touch</h2><p><a href="mailto:${
      D.contact?.email || ''
    }">${D.contact?.email || ''}</a><br>${phones}<br>${esc(
      D.contact?.address || ''
    )}</p></div></div><div class="footer-bottom"><span>© 2026 SmartEdge Tech Academy</span><span><a href="contact.html">Privacy, accessibility and support contacts</a></span></div></footer>`
  }
  function mobileMenu () {
    return `<div class="modal" id="mobile-modal" role="dialog" aria-modal="true" aria-labelledby="mobile-title" aria-hidden="true"><div class="modal-card"><div class="modal-head"><h2 id="mobile-title">SmartEdge Navigation</h2><button class="btn btn-secondary btn-sm" type="button" data-close-mobile>Close</button></div><div class="modal-body"><nav class="mobile-links" aria-label="Mobile navigation"><a class="btn btn-secondary" href="index.html">Home</a><a class="btn btn-secondary" href="programs.html">Programs</a><a class="btn btn-secondary" href="portals.html">Department Services</a><a class="btn btn-secondary" href="portal-management.html">Management Portal</a><a class="btn btn-secondary" href="portal-instructor.html">Instructor Portal</a><a class="btn btn-secondary" href="portal-student.html">Student Portal</a><a class="btn btn-secondary" href="contact.html">Contact</a><button class="btn btn-install" type="button" data-install-app>Install SmartEdge</button><a class="btn btn-primary" href="apply.html">Start your future</a></nav></div></div></div>`
  }
  function modal () {
    return `<div class="modal" id="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title" aria-hidden="true"><div class="modal-card"><div class="modal-head"><h2 id="modal-title">Details</h2><button class="btn btn-secondary btn-sm" type="button" data-close-modal>Close</button></div><div class="modal-body" id="modal-body"></div></div></div>`
  }
  function chatWidget () {
    return `<button class="chat-launch" type="button" data-chat-open aria-label="Open SmartEdge assistant"></button><section class="chat-panel" id="chat-panel" role="dialog" aria-modal="false" aria-labelledby="chat-title" aria-hidden="true"><div class="chat-head"><div class="chat-title"><img src="${img(
      'chat-agent.webp'
    )}" alt="SmartEdge customer service"><div><strong id="chat-title">SmartEdge Assistant</strong><small>Programs, applications, portals and services</small></div></div><div class="chat-actions"><button class="chat-control" type="button" data-chat-voice aria-label="Toggle spoken responses">${
      voiceOutput ? '🔊' : '🔇'
    }</button><button class="chat-control" type="button" data-chat-minimize aria-label="Minimize chat">—</button><button class="chat-control" type="button" data-chat-maximize aria-label="Maximize chat">□</button><button class="chat-control" type="button" data-chat-close aria-label="Close chat">×</button></div></div><div class="chat-quick"><button class="chip" type="button" data-prompt="How do I apply?">Apply</button><button class="chip" type="button" data-prompt="Show programs">Programs</button><button class="chip" type="button" data-prompt="Open department services">Departments</button><button class="chip" type="button" data-prompt="Accessibility services">Accessibility</button><button class="chip" type="button" data-prompt="Contact SmartEdge">Contact</button></div><div class="chat-messages" id="chat-messages" aria-live="polite" aria-relevant="additions"><div class="message bot">Welcome to SmartEdge Tech Academy. Ask about programs, applications, department services or portal access.</div></div><p class="voice-privacy">Voice input is optional and handled by your browser. Review the transcript before sending.</p><form class="chat-form" id="chat-form"><button type="button" class="voice-button" data-voice-input aria-label="Speak your question">🎤</button><label class="sr-only" for="chat-input">Ask SmartEdge</label><input id="chat-input" placeholder="Ask a question…" autocomplete="off" required><button aria-label="Send question">➤</button></form></section>`
  }
  function publicShell (content, active) {
    return `${siteHeader(
      active
    )}<main id="main-content">${content}</main>${footer()}${chatWidget()}${modal()}${mobileMenu()}`
  }

  function programCards (limit = 0) {
    const list = limit ? D.programs.slice(0, limit) : D.programs
    return `<div class="program-grid">${list
      .map(
        p =>
          `<article class="program-card" style="background-image:linear-gradient(180deg,rgba(4,19,39,.04),rgba(4,19,39,.24) 42%,rgba(4,19,39,.96)),url('${img(
            p.image
          )}')"><span class="emboss-rim"></span><div class="program-content"><span class="badge badge-new">${esc(
            p.duration
          )} · ${esc(p.mode)}</span><p class="program-tagline">${esc(
            p.tagline
          )}</p><h3>${esc(p.name)}</h3><p>${esc(
            p.description
          )}</p><div class="btn-row"><a class="btn btn-primary btn-sm" href="${
            p.apply
          }">Apply now</a><button class="btn btn-secondary btn-sm" type="button" data-program="${esc(
            p.name
          )}">Explore</button></div></div></article>`
      )
      .join('')}</div>`
  }
  function serviceCards (list = D.departments, secure = false) {
    return `<div class="department-grid">${list
      .map(
        d =>
          `<article class="portal-card textile-card"><img class="portal-card-image" loading="lazy" src="${img(
            d.image
          )}" alt="${esc(d.name)}"><span class="badge badge-active">${esc(
            d.category
          )}</span><h3>${esc(d.name)}</h3><p>${esc(d.mission)}</p>${
            secure
              ? `<div class="portal-meta"><span class="badge badge-new">${
                  d.openCases || 0
                } open</span><span class="badge badge-pending">${
                  d.pending || d.pending_cases || 0
                } pending</span><span class="badge badge-active">${
                  d.health || 0
                }% health</span></div><a class="btn btn-blue" href="department.php?dept=${encodeURIComponent(
                  d.slug
                )}">Open dashboard</a>`
              : `<div class="portal-meta"><span>${esc(
                  d.leadPosition
                )}</span></div><a class="btn btn-blue" href="portal-management.html?department=${encodeURIComponent(
                  d.slug
                )}">Authorized staff sign in</a>`
          }</article>`
      )
      .join('')}</div>`
  }
  function stats (items) {
    return `<div class="stats-grid">${items
      .map(
        x =>
          `<article class="stat-card textile-card"><div class="stat-head"><span class="stat-icon" aria-hidden="true">${
            x[0]
          }</span><span class="badge ${x[4] || 'badge-new'}">${
            x[3]
          }</span></div><div class="stat-value">${
            x[1]
          }</div><div class="stat-label">${x[2]}</div></article>`
      )
      .join('')}</div>`
  }

  function assignmentTable (dept = null, manage = false) {
    const list = dept
      ? assignmentsFor(dept)
      : assignments
          .map(a => ({ ...a, staff: a.staff || staffById(a.staffId) }))
          .filter(a => a.staff)
    return `<div class="table-wrap"><table><caption class="sr-only">Staff department assignments</caption><thead><tr><th>Staff member</th><th>Department</th><th>Assigned role</th><th>Assignment type</th><th>Assigned by</th>${
      manage ? '<th>Action</th>' : ''
    }</tr></thead><tbody>${
      list
        .map(a => {
          const d = deptBySlug(a.department),
            s = a.staff
          return `<tr><td><div class="person"><img class="person-avatar" loading="lazy" src="${img(
            s.photo || 'campus-collaboration.webp'
          )}" alt=""><div><strong>${esc(s.name)}</strong><small>${esc(
            s.position
          )}</small></div></div></td><td>${esc(
            a.departmentName || d?.name || a.department
          )}</td><td>${esc(a.assignedRole)}</td><td>${esc(
            a.assignmentType
          )}</td><td>${esc(a.assignedBy)}</td>${
            manage
              ? `<td><button class="btn btn-secondary btn-sm" type="button" data-remove-assignment="${a.department}|${a.staffId}">Remove</button></td>`
              : ''
          }</tr>`
        })
        .join('') || '<tr><td colspan="6">No assignments found.</td></tr>'
    }</tbody></table></div>`
  }
  function caseTable (list, dept, forceAllowDecision = null, forceAllowAdvance = null) {
    const allowDecision = forceAllowDecision !== null ? forceAllowDecision : canDecide(dept),
      allowAdvance = forceAllowAdvance !== null ? forceAllowAdvance : canAdvance(dept)
    return `<div class="table-wrap"><table><caption class="sr-only">Department workflow cases</caption><thead><tr><th>Case</th><th>Request</th><th>Status</th><th>Stage</th><th>Assigned</th><th>Priority</th><th>Action</th></tr></thead><tbody>${
      list
        .map(
          c => {
            const isFinal = ['Approved', 'Denied', 'Closed'].includes(c.status)
            const isApp = c.isApplication || (c.id && c.id.startsWith('APP-'))
            const enrolledBadge = c.isEnrolled && c.studentNumber
              ? `<div style="margin-top:4px;"><span class="badge badge-approved" style="font-size:0.72rem; padding:2px 6px;">✓ ${esc(c.studentNumber)}</span></div>`
              : ''
            const invoiceText = c.tuitionInvoice
              ? `<div style="font-size:0.78rem; opacity:0.85; margin-top:2px;">Tuition: <strong>${esc(c.tuitionInvoice)}</strong> ($${Number(c.tuitionAmount || 0).toFixed(2)} ${esc(c.currency || 'USD')})</div>`
              : ''
            const credentialsBtn = c.isEnrolled && c.studentNumber
              ? `<button class="btn btn-blue btn-sm" type="button" data-view-credentials="${esc(c.studentNumber)}">Credentials</button>`
              : ''
            const advanceBtns = !isFinal && allowAdvance
              ? `<button class="btn btn-secondary btn-sm" type="button" data-case-action="next" data-case-id="${c.id}">Next</button><button class="btn btn-secondary btn-sm" type="button" data-case-action="pending" data-case-id="${c.id}">Hold</button>`
              : ''
            const decisionBtns = !isFinal && allowDecision
              ? `<button class="btn btn-primary btn-sm" type="button" data-case-action="approve" data-case-id="${c.id}">${isApp ? '🎓 Admit &amp; Enroll' : 'Approve'}</button><button class="btn btn-danger btn-sm" type="button" data-case-action="deny" data-case-id="${c.id}">Deny</button>`
              : ''

            return `<tr data-case-row data-search="${esc(
              (c.id + ' ' + c.title + ' ' + c.assigned).toLowerCase()
            )}" data-status="${esc(c.status)}"><td><strong>${esc(
              c.id
            )}</strong><br><small>${esc(c.updated)}</small>${enrolledBadge}</td><td><div>${esc(
              c.title
            )}</div>${invoiceText}</td><td><span class="badge badge-${statusClass(c.status)}">${esc(
              c.status
            )}</span></td><td>${esc(c.stage)}</td><td>${esc(
              c.assigned
            )}</td><td>${esc(
              c.priority
            )}</td><td><div class="actions" style="display:flex; flex-wrap:wrap; gap:4px;"><button class="btn btn-secondary btn-sm" type="button" data-view-case="${
              c.id
            }">View</button>${credentialsBtn}${advanceBtns}${decisionBtns}</div></td></tr>`
          }
        )
        .join('') || '<tr><td colspan="7">No cases are available.</td></tr>'
    }</tbody></table></div>`
  }
  function assignmentModal (defaultDept = '') {
    return `<form id="assignment-form" class="form-grid"><div class="form-group"><label for="assign-department">Department</label><select id="assign-department" name="department" required>${(D.departments || [])
      .map(
        d =>
          `<option value="${d.slug}" ${
            d.slug === defaultDept ? 'selected' : ''
          }>${esc(d.name)}</option>`
      )
      .join(
        ''
      )}</select></div><div class="form-group"><label for="assign-staff">Staff member</label><select id="assign-staff" name="staffId" required>${(D.staff || [])
      .map(
        s =>
          `<option value="${s.id}">${esc(s.name)} — ${esc(s.position)}</option>`
      )
      .join(
        ''
      )}</select></div><div class="form-group"><label for="assign-role">Assigned role</label><input id="assign-role" name="assignedRole" required></div><div class="form-group"><label for="assign-type">Assignment type</label><select id="assign-type" name="assignmentType"><option>Department Lead</option><option>Supporting Assignment</option><option>Reviewer</option><option>Liaison</option></select></div><button class="btn btn-primary" type="submit">Save authorized assignment</button></form>`
  }

  function renderServiceError (message) {
    if (!app) return
    app.innerHTML = `<main class="service-error"><img src="${img(
      'smartedge-logo.png'
    )}" alt="SmartEdge logo"><h1>Secure portal setup required</h1><p>${esc(
      message
    )}</p><p>Configure the database and account roles, then try again. Contact <a href="mailto:helpdesk@smartedgetech-academy.net">SmartEdge Helpdesk</a>.</p><a class="btn btn-blue" href="portal-management.html">Return to sign in</a></main>`
  }

  function refreshMvcHosts () {
    document.querySelectorAll('[data-case-host]').forEach(host => {
      const dept = host.dataset.dept || '*'
      const allowDecision = host.dataset.allowDecision === 'true'
      const allowAdvance = host.dataset.allowAdvance !== 'false'
      const list = dept === '*' ? cases : casesFor(dept)
      host.innerHTML = caseTable(list, dept, allowDecision, allowAdvance)
    })
    document.querySelectorAll('[data-assignment-host]').forEach(host => {
      const dept = host.dataset.dept || null
      const manage = host.dataset.manage === 'true'
      host.innerHTML = assignmentTable(dept, manage)
    })
    bindDynamicRows()
  }

  function bindDynamicRows () {
    document.querySelectorAll('[data-remove-assignment]').forEach(b => {
      if (b.dataset.bound) return
      b.dataset.bound = '1'
      b.addEventListener('click', () => removeAssignment(b.dataset.removeAssignment))
    })
    document.querySelectorAll('[data-case-action]').forEach(b => {
      if (b.dataset.bound) return
      b.dataset.bound = '1'
      b.addEventListener('click', () => caseActionPrompt(b.dataset.caseId, b.dataset.caseAction))
    })
    document.querySelectorAll('[data-view-case]').forEach(b => {
      if (b.dataset.bound) return
      b.dataset.bound = '1'
      b.addEventListener('click', () => viewCase(b.dataset.viewCase))
    })
    document.querySelectorAll('[data-view-credentials]').forEach(b => {
      if (b.dataset.bound) return
      b.dataset.bound = '1'
      b.addEventListener('click', () => viewCredentials(b.dataset.viewCredentials))
    })
  }

  function validateStepFields (stepEl) {
    if (!stepEl) return true
    const fields = [...stepEl.querySelectorAll('input,select,textarea')].filter(
      el => !el.disabled && el.type !== 'hidden'
    )
    for (const field of fields) {
      if (!field.checkValidity()) {
        field.reportValidity()
        field.focus()
        return false
      }
    }
    return true
  }

  function updateWizardSummary (form) {
    if (!form) return
    const fd = new FormData(form)
    const val = k => String(fd.get(k) || '').trim()
    const setSummary = (key, text) => {
      const el = form.querySelector(`[data-summary-field="${key}"]`)
      if (el) el.textContent = text || '—'
    }
    const fullName = [val('firstName'), val('middleName'), val('lastName')].filter(Boolean).join(' ')
    setSummary('applicant', fullName || 'Not entered')
    setSummary('contact', [val('email'), val('phone')].filter(Boolean).join(' · ') || '—')
    setSummary('location', [val('city'), val('county')].filter(Boolean).join(', ') || '—')
    setSummary('nationality', [val('nationality'), val('gender'), val('dob')].filter(Boolean).join(' · ') || '—')
    setSummary('program', val('program') || '—')
    setSummary(
      'track',
      [val('awardLevel'), val('deliveryMode'), val('studySchedule'), val('intake')].filter(Boolean).join(' · ') || '—'
    )
    setSummary('education', [val('highestEducation'), val('institution')].filter(Boolean).join(' — ') || '—')
    setSummary(
      'funding',
      [val('fundingType'), val('emergencyContact') ? `Emergency: ${val('emergencyContact')}` : '']
        .filter(Boolean)
        .join(' · ') || '—'
    )
  }

  function showWizardStep (form, targetStep, options = {}) {
    const steps = [...form.querySelectorAll('[data-wizard-step]')]
    if (!steps.length) return
    const total = steps.length
    const stepNum = Math.max(1, Math.min(total, Number(targetStep) || 1))
    const currentStepEl = form.querySelector('[data-wizard-step].is-active')
    const currentNum = Number(currentStepEl?.dataset.wizardStep || 1)

    if (options.validate && stepNum > currentNum) {
      for (let s = currentNum; s < stepNum; s++) {
        const sEl = form.querySelector(`[data-wizard-step="${s}"]`)
        if (!validateStepFields(sEl)) return false
      }
    }

    steps.forEach(sEl => {
      const n = Number(sEl.dataset.wizardStep)
      sEl.classList.toggle('is-active', n === stepNum)
    })

    form.querySelectorAll('[data-wizard-goto]').forEach(btn => {
      const n = Number(btn.dataset.wizardGoto)
      btn.classList.toggle('is-active', n === stepNum)
      btn.classList.toggle('is-complete', n < stepNum)
      if (n === stepNum) btn.setAttribute('aria-current', 'step')
      else btn.removeAttribute('aria-current')
    })

    const activeStepEl = form.querySelector(`[data-wizard-step="${stepNum}"]`)
    const badge = document.getElementById('wizard-step-badge')
    const heading = document.getElementById('wizard-step-heading')
    const subtitle = document.getElementById('wizard-step-subtitle')
    const shortLabels = {
      1: 'Personal Details',
      2: 'Program & Track',
      3: 'Background & Support',
      4: 'Goals & Review'
    }
    if (badge) badge.textContent = `Step ${stepNum} of ${total} · ${shortLabels[stepNum] || ''}`
    if (heading && activeStepEl?.dataset.stepTitle) heading.textContent = activeStepEl.dataset.stepTitle
    if (subtitle && activeStepEl?.dataset.stepSubtitle) subtitle.textContent = activeStepEl.dataset.stepSubtitle

    if (stepNum === total) {
      updateWizardSummary(form)
    }

    if (options.scroll !== false) {
      form.scrollIntoView({ behavior: 'smooth', block: 'start' })
    }
    return true
  }

  function initApplicationWizard () {
    const form = document.querySelector('[data-wizard-form]')
    if (!form || form.dataset.wizardBound) return
    form.dataset.wizardBound = '1'

    form.querySelectorAll('[data-wizard-next]').forEach(btn => {
      btn.addEventListener('click', () => {
        showWizardStep(form, Number(btn.dataset.wizardNext), { validate: true })
      })
    })
    form.querySelectorAll('[data-wizard-prev]').forEach(btn => {
      btn.addEventListener('click', () => {
        showWizardStep(form, Number(btn.dataset.wizardPrev), { validate: false })
      })
    })
    form.querySelectorAll('[data-wizard-goto]').forEach(btn => {
      btn.addEventListener('click', () => {
        showWizardStep(form, Number(btn.dataset.wizardGoto), { validate: true })
      })
    })
    form.addEventListener('input', () => {
      const activeStep = form.querySelector('[data-wizard-step].is-active')
      if (activeStep?.dataset.wizardStep === '4') updateWizardSummary(form)
    })
    updateWizardSummary(form)
  }

  function bind () {
    document.querySelector('.menu-toggle')?.addEventListener('click', () => {
      lastFocus = document.activeElement
      const m = document.getElementById('mobile-modal')
      m?.classList.add('open')
      m?.setAttribute('aria-hidden', 'false')
      m?.querySelector('a,button')?.focus()
    })
    document
      .querySelector('[data-close-mobile]')
      ?.addEventListener('click', closeModal)
    document
      .querySelector('[data-close-modal]')
      ?.addEventListener('click', closeModal)
    const trigger = document.querySelector('.nav-trigger'),
      dropdown = trigger?.closest('.dropdown')
    trigger?.addEventListener('click', () => {
      const open = dropdown.classList.toggle('open')
      trigger.setAttribute('aria-expanded', String(open))
    })
    document.addEventListener('click', e => {
      if (dropdown && !dropdown.contains(e.target)) {
        dropdown.classList.remove('open')
        trigger?.setAttribute('aria-expanded', 'false')
      }
    })
    if (!window.__smartedgeKeyBound) {
      document.addEventListener('keydown', e => {
        trapDialog(e)
        if (e.key === 'Escape') {
          document.querySelector('.dropdown.open')?.classList.remove('open')
          document
            .getElementById('chat-panel')
            ?.classList.remove('open', 'maximized', 'minimized')
          closeModal()
        }
      })
      window.__smartedgeKeyBound = true
    }
    document.querySelectorAll('[data-chat-open]').forEach(b =>
      b.addEventListener('click', () => {
        lastFocus = b
        const c = document.getElementById('chat-panel')
        c?.classList.add('open')
        c?.classList.remove('minimized')
        c?.setAttribute('aria-hidden', 'false')
        c?.querySelector('input')?.focus()
      })
    )
    document
      .querySelector('[data-chat-close]')
      ?.addEventListener('click', () => {
        const c = document.getElementById('chat-panel')
        c?.classList.remove('open', 'maximized', 'minimized')
        c?.setAttribute('aria-hidden', 'true')
        lastFocus?.focus?.()
      })
    document
      .querySelector('[data-chat-minimize]')
      ?.addEventListener('click', () =>
        document.getElementById('chat-panel')?.classList.toggle('minimized')
      )
    document
      .querySelector('[data-chat-maximize]')
      ?.addEventListener('click', () =>
        document.getElementById('chat-panel')?.classList.toggle('maximized')
      )
    document
      .querySelector('[data-chat-voice]')
      ?.addEventListener('click', toggleVoiceOutput)
    document
      .querySelector('[data-voice-input]')
      ?.addEventListener('click', startVoiceInput)
    document
      .querySelectorAll('.chip')
      .forEach(b =>
        b.addEventListener('click', () => sendChat(b.dataset.prompt))
      )
    document.getElementById('chat-form')?.addEventListener('submit', e => {
      e.preventDefault()
      const i = e.target.querySelector('input')
      const t = i.value.trim()
      if (t) {
        sendChat(t)
        i.value = ''
      }
    })
    document.querySelectorAll('[data-program]').forEach(b =>
      b.addEventListener('click', () => {
        const p = (D.programs || []).find(x => x.name === b.dataset.program)
        if (!p) return
        openModal(
          p.name,
          `<img src="${img(p.image)}" alt="${esc(
            p.name
          )}" style="width:100%;max-height:360px;object-fit:cover;border-radius:18px"><h3>${esc(
            p.tagline
          )}</h3><p>${esc(
            p.description
          )}</p><p><strong>Duration:</strong> ${esc(
            p.duration
          )}<br><strong>Mode:</strong> ${esc(
            p.mode
          )}</p><a class="btn btn-primary" href="${
            p.apply
          }">Apply for this program</a>`
        )
      })
    )
    document
      .querySelectorAll('.secure-login,[data-login-form]')
      .forEach(f => f.addEventListener('submit', login))
    document
      .querySelectorAll('#apply-form,[data-application-form]')
      .forEach(f => f.addEventListener('submit', submitApplication))
    initApplicationWizard()
    document
      .querySelectorAll('#contact-form,[data-contact-form]')
      .forEach(f => f.addEventListener('submit', submitContact))
    document
      .querySelectorAll('#change-password-form,[data-password-change-form]')
      .forEach(f => f.addEventListener('submit', changePassword))
    document
      .querySelectorAll('[data-assign-staff],[data-open-assign]')
      .forEach(b =>
        b.addEventListener('click', () =>
          openModal(
            'Assign staff to department',
            assignmentModal(b.dataset.defaultDept || q.get('dept') || '')
          )
        )
      )
    document.querySelectorAll('[data-dept-select]').forEach(s =>
      s.addEventListener('change', e => {
        location.href = `department.php?dept=${encodeURIComponent(e.target.value)}`
      })
    )
    document.removeEventListener('submit', dynamicSubmit)
    document.addEventListener('submit', dynamicSubmit)
    bindDynamicRows()
    document
      .querySelectorAll('[data-open-side],[data-sidebar-toggle]')
      .forEach(b =>
        b.addEventListener('click', () =>
          document.getElementById('sidebar')?.classList.toggle('open')
        )
      )
    document
      .querySelectorAll('#case-search,[data-case-search]')
      .forEach(el => el.addEventListener('input', filterCases))
    document
      .querySelectorAll('#case-status,[data-status-filter]')
      .forEach(el => el.addEventListener('change', filterCases))
    document.querySelector('[data-logout]')?.addEventListener('click', logout)
  }

  async function login (e) {
    e.preventDefault()
    const f = e.currentTarget,
      s = f.querySelector('.form-status'),
      fd = Object.fromEntries(new FormData(f).entries())
    if (s) s.textContent = 'Signing in…'
    try {
      const j = await api('api/login.php', {
        method: 'POST',
        body: JSON.stringify({ ...fd, portal: f.dataset.portal || fd.portal || 'management' })
      })
      location.href = j.redirect
    } catch (err) {
      if (s) s.textContent = err.message
      else toast(err.message, 'error')
    }
  }
  async function submitApplication (e) {
    e.preventDefault()
    const f = e.currentTarget,
      button = f.querySelector('[type="submit"]')
    const steps = [...f.querySelectorAll('[data-wizard-step]')]
    if (steps.length) {
      for (const sEl of steps) {
        const sNum = Number(sEl.dataset.wizardStep)
        const fields = [...sEl.querySelectorAll('input,select,textarea')].filter(
          el => !el.disabled && el.type !== 'hidden'
        )
        for (const field of fields) {
          if (!field.checkValidity()) {
            showWizardStep(f, sNum, { validate: false, scroll: false })
            field.reportValidity()
            field.focus()
            return
          }
        }
      }
    }
    if (button) {
      button.disabled = true
      button.textContent = 'Submitting…'
    }
    try {
      const data = Object.fromEntries(new FormData(f).entries())
      const j = await api('api/application.php', {
        method: 'POST',
        body: JSON.stringify(data)
      })
      f.reset()
      if (steps.length) {
        showWizardStep(f, 1, { validate: false, scroll: false })
      }
      openModal(
        'Application received',
        `<span class="badge badge-approved">Received securely</span><h3>Thank you for applying</h3><p>Your application reference is <strong>${esc(
          j.reference
        )}</strong>.</p><p>Keep this reference and contact <a href="mailto:applications@smartedgetech-academy.net">Applications</a> if you need help.</p>`
      )
    } catch (err) {
      openModal(
        'Application could not be submitted',
        `<p>${esc(err.message)}</p>`
      )
    } finally {
      if (button) {
        button.disabled = false
        button.textContent = 'Submit Admissions Application'
      }
    }
  }
  async function submitContact (e) {
    e.preventDefault()
    const f = e.currentTarget
    try {
      const j = await api('api/contact.php', {
        method: 'POST',
        body: JSON.stringify(Object.fromEntries(new FormData(f).entries()))
      })
      f.reset()
      openModal(
        'Inquiry received',
        `<p>${esc(j.message)}</p><p>Reference: <strong>${esc(
          j.reference
        )}</strong></p>`
      )
    } catch (err) {
      openModal('Message not sent', `<p>${esc(err.message)}</p>`)
    }
  }
  async function changePassword (e) {
    e.preventDefault()
    const f = e.currentTarget,
      s = f.querySelector('.form-status'),
      data = Object.fromEntries(new FormData(f).entries())
    if (data.newPassword !== data.confirmPassword) {
      if (s) s.textContent = 'The new passwords do not match.'
      else toast('The new passwords do not match.', 'error')
      return
    }
    try {
      const j = await api('api/change-password.php', {
        method: 'POST',
        body: JSON.stringify(data)
      })
      if (s) s.textContent = 'Password updated. Redirecting…'
      location.href = j.redirect
    } catch (err) {
      if (s) s.textContent = err.message
      else toast(err.message, 'error')
    }
  }
  async function dynamicSubmit (e) {
    if (e.target.id !== 'assignment-form') return
    e.preventDefault()
    try {
      await api('api/assignment-action.php', {
        method: 'POST',
        body: JSON.stringify(
          Object.fromEntries(new FormData(e.target).entries())
        )
      })
      closeModal()
      toast('Staff assignment saved.')
      await refreshSecure()
    } catch (err) {
      toast(err.message, 'error')
    }
  }
  async function removeAssignment (v) {
    const [department, staffId] = v.split('|')
    if (!confirm('Remove this department assignment?')) return
    try {
      await api('api/assignment-action.php', {
        method: 'POST',
        body: JSON.stringify({ department, staffId, operation: 'remove' })
      })
      toast('Assignment removed.')
      await refreshSecure()
    } catch (err) {
      toast(err.message, 'error')
    }
  }
  function caseActionPrompt (id, action) {
    const isApp = id.startsWith('APP-')
    const labels = {
      approve: isApp ? 'Admit & Enroll Student' : 'Approve case',
      deny: isApp ? 'Deny Admission' : 'Deny case',
      pending: 'Place case in pending',
      next: 'Advance case stage'
    }
    const notePlaceholder = isApp && action === 'approve'
      ? 'Applicant dossier vetted; approved for official enrollment and billing generation.'
      : 'Record the reason, evidence or follow-up required.'
    const explainer = isApp && action === 'approve'
      ? `<div style="background:rgba(56,189,248,0.1); border:1px solid rgba(56,189,248,0.25); border-radius:6px; padding:10px; margin-bottom:12px; font-size:0.85rem;">
          <strong>One-Click Admission:</strong> Approving this application will automatically generate the official student number, student portal credentials with temporary password, and initial tuition ledger entry.
        </div>`
      : ''

    openModal(
      labels[action] || 'Update case',
      `<form id="case-action-form" class="form-grid" data-case-id="${esc(
        id
      )}" data-action="${esc(action)}"><p>Case: <strong>${esc(
        id
      )}</strong></p>${explainer}<div class="form-group"><label for="decision-reason">Reason or action note</label><textarea id="decision-reason" name="reason" ${
        action === 'next' ? '' : 'required minlength="8"'
      } placeholder="${notePlaceholder}">${isApp && action === 'approve' ? 'Applicant dossier vetted and approved for enrollment.' : ''}</textarea></div><button class="btn ${
        action === 'deny' ? 'btn-danger' : 'btn-primary'
      }" type="submit">Confirm ${esc(
        labels[action] || 'update'
      )}</button></form>`
    )
    document
      .getElementById('case-action-form')
      ?.addEventListener('submit', submitCaseAction)
  }
  async function submitCaseAction (e) {
    e.preventDefault()
    const f = e.currentTarget
    try {
      const res = await api('api/case-action.php', {
        method: 'POST',
        body: JSON.stringify({
          caseId: f.dataset.caseId,
          action: f.dataset.action,
          reason:
            new FormData(f).get('reason') ||
            'Stage advanced by authorized user.'
        })
      })
      closeModal()
      toast(res.message || 'Case updated and audit history recorded.')
      if (res.enrollment) {
        showEnrollmentModal(res.enrollment)
      }
      await refreshSecure()
    } catch (err) {
      toast(err.message, 'error')
    }
  }

  function showEnrollmentModal (student) {
    if (!student) return
    const tempPass = student.temporaryPassword
    const tempPassHtml = tempPass
      ? `<div style="background:rgba(234,179,8,0.12); border:1px solid rgba(234,179,8,0.3); border-radius:6px; padding:12px; margin:14px 0;">
          <div style="font-size:0.8rem; font-weight:600; text-transform:uppercase; color:#eab308; margin-bottom:4px;">Temporary Portal Password</div>
          <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
            <code style="font-size:1.15rem; font-weight:700; color:#fff; letter-spacing:1px;">${esc(tempPass)}</code>
            <button class="btn btn-secondary btn-sm" type="button" id="copy-temp-pass-btn">Copy Password</button>
          </div>
          <small style="color:var(--text-muted,#94a3b8); display:block; margin-top:6px;">First-time login will prompt password change.</small>
        </div>`
      : `<p style="font-size:0.9rem; color:var(--text-muted,#94a3b8); margin:12px 0;">Student account already provisioned; active portal credentials preserved.</p>`

    const slipText = 'SmartEdge Tech Academy - Admission & Enrollment Slip\n------------------------------------------------------\nStudent: ' + (student.fullName || '') + '\nStudent Number: ' + (student.studentNumber || '') + '\nPortal Username: ' + (student.email || '') + '\nTemporary Password: ' + (student.temporaryPassword || '(Existing Password)') + '\nProgram: ' + (student.program || '') + '\nAward Level: ' + (student.awardLevel || 'Certificate') + '\nTuition Invoice: ' + (student.invoiceNumber || 'Pending') + '\nTuition Amount: $' + Number(student.totalAmount || 0).toFixed(2) + ' ' + (student.currency || 'USD') + '\nDue Date: ' + (student.dueDate || '30 days from issuance') + '\n------------------------------------------------------'

    const html = `
      <div style="text-align:left;">
        <div style="display:flex; align-items:center; gap:12px; margin-bottom:14px;">
          <div style="width:44px; height:44px; border-radius:50%; background:rgba(34,197,94,0.15); color:#22c55e; display:flex; align-items:center; justify-content:center; font-size:1.4rem;">✓</div>
          <div>
            <h4 style="margin:0; font-size:1.05rem; color:#fff;">Student Admitted &amp; Enrolled</h4>
            <div style="color:var(--text-muted,#94a3b8); font-size:0.82rem;">Official student number, portal account and tuition invoice generated.</div>
          </div>
        </div>

        <div style="background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:8px; padding:14px; margin-bottom:12px;">
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:0.88rem;">
            <div>
              <span style="color:var(--text-muted,#94a3b8); display:block; font-size:0.75rem; text-transform:uppercase;">Student Number</span>
              <strong style="color:#38bdf8; font-size:1rem;">${esc(student.studentNumber || 'Pending')}</strong>
            </div>
            <div>
              <span style="color:var(--text-muted,#94a3b8); display:block; font-size:0.75rem; text-transform:uppercase;">Student Name</span>
              <strong>${esc(student.fullName || '')}</strong>
            </div>
            <div>
              <span style="color:var(--text-muted,#94a3b8); display:block; font-size:0.75rem; text-transform:uppercase;">Portal Login (Email)</span>
              <span>${esc(student.email || '')}</span>
            </div>
            <div>
              <span style="color:var(--text-muted,#94a3b8); display:block; font-size:0.75rem; text-transform:uppercase;">Program / Track</span>
              <span>${esc(student.program || '')}</span>
            </div>
            <div>
              <span style="color:var(--text-muted,#94a3b8); display:block; font-size:0.75rem; text-transform:uppercase;">Tuition Invoice</span>
              <strong style="color:#22c55e;">${esc(student.invoiceNumber || 'Pending')}</strong>
            </div>
            <div>
              <span style="color:var(--text-muted,#94a3b8); display:block; font-size:0.75rem; text-transform:uppercase;">Billing Amount</span>
              <strong>$${Number(student.totalAmount || 0).toFixed(2)} ${esc(student.currency || 'USD')}</strong>
            </div>
          </div>
        </div>

        ${tempPassHtml}

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:16px;">
          <button class="btn btn-secondary btn-sm" type="button" id="copy-slip-btn">Copy Enrollment Slip</button>
          <button class="btn btn-primary btn-sm" type="button" onclick="closeModal()">Done</button>
        </div>
      </div>
    `

    openModal('Admissions Enrollment Slip', html)

    if (tempPass) {
      document.getElementById('copy-temp-pass-btn')?.addEventListener('click', function () {
        navigator.clipboard.writeText(tempPass).then(() => {
          this.textContent = 'Copied!'
        })
      })
    }

    document.getElementById('copy-slip-btn')?.addEventListener('click', function () {
      navigator.clipboard.writeText(slipText).then(() => {
        this.textContent = 'Copied to Clipboard!'
      })
    })
  }

  async function viewCredentials (studentNumber) {
    try {
      const res = await api(`api/admissions/credentials/${encodeURIComponent(studentNumber)}`)
      if (!res.ok || !res.student) {
        throw new Error(res.error || 'Student credentials record not found.')
      }
      showEnrollmentModal(res.student)
    } catch (err) {
      toast(err.message, 'error')
    }
  }
  function viewCase (id) {
    const c = cases.find(x => x.id === id)
    if (!c) return
    const d = deptBySlug(c.department)
    openModal(
      `${c.id} — ${d?.name || c.department}`,
      `<span class="badge badge-${statusClass(c.status)}">${esc(
        c.status
      )}</span><h3>${esc(c.title)}</h3><p><strong>Stage:</strong> ${esc(
        c.stage
      )}<br><strong>Assigned:</strong> ${esc(
        c.assigned
      )}<br><strong>Priority:</strong> ${esc(
        c.priority
      )}<br><strong>Requester:</strong> ${esc(
        c.requester
      )}<br><strong>Updated:</strong> ${esc(c.updated)}</p>`
    )
  }
  function filterCases () {
    const searchInput = document.querySelector('#case-search,[data-case-search],[data-case-filter]')
    const statusSelect = document.querySelector('#case-status,[data-status-filter]')
    const text = (searchInput?.value || '').toLowerCase()
    const status = statusSelect?.value || ''
    document
      .querySelectorAll('[data-case-row]')
      .forEach(
        r =>
          (r.style.display =
            (!text || (r.dataset.search || '').includes(text)) &&
            (!status || status === 'all' || r.dataset.status === status)
              ? ''
              : 'none')
      )
  }
  async function logout () {
    try {
      const j = await api('api/logout.php', { method: 'POST', body: '{}' })
      location.href = j.redirect
    } catch (err) {
      toast(err.message, 'error')
    }
  }
  async function refreshSecure () {
    const j = await api('api/secure-data.php')
    session = j.session || session
    Object.assign(D, j)
    cases = j.cases || []
    assignments = j.assignments || []
    if (isMvcRendered) {
      refreshMvcHosts()
    }
  }
  function sendChat (text) {
    const box = document.getElementById('chat-messages')
    if (!box) return
    box.insertAdjacentHTML(
      'beforeend',
      `<div class="message user">${esc(text)}</div>`
    )
    setTimeout(() => {
      const reply = window.SmartEdgeChat.responseFor(text)
      box.insertAdjacentHTML(
        'beforeend',
        `<div class="message bot">${reply}</div>`
      )
      box.scrollTop = box.scrollHeight
      if (voiceOutput) speakHtml(reply)
    }, 180)
  }
  function toggleVoiceOutput () {
    voiceOutput = !voiceOutput
    localStorage.setItem('smartedge_voice_output', String(voiceOutput))
    const b = document.querySelector('[data-chat-voice]')
    if (b) b.textContent = voiceOutput ? '🔊' : '🔇'
    toast(`Spoken responses ${voiceOutput ? 'enabled' : 'disabled'}.`)
  }
  function speakHtml (html) {
    if (!('speechSynthesis' in window)) {
      toast('Spoken responses are not supported in this browser.')
      return
    }
    const t = document.createElement('div')
    t.innerHTML = html
    const u = new SpeechSynthesisUtterance(t.textContent || '')
    u.lang = 'en-US'
    u.rate = 0.95
    speechSynthesis.cancel()
    speechSynthesis.speak(u)
  }
  function startVoiceInput () {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition
    if (!SR) {
      toast('Voice input is not supported. Type your question instead.')
      return
    }
    const input = document.getElementById('chat-input'),
      btn = document.querySelector('[data-voice-input]')
    recognition = new SR()
    recognition.lang = 'en-US'
    recognition.interimResults = false
    btn?.classList.add('listening')
    toast('Listening. Review the transcript before sending.')
    recognition.onresult = e => {
      input.value = e.results[0][0].transcript
      input.focus()
    }
    recognition.onerror = () =>
      toast('Voice input could not be completed. Please type your question.')
    recognition.onend = () => btn?.classList.remove('listening')
    recognition.start()
  }

  async function init () {
    try {
      await getCsrf()
      await loadSecure()
      bind()
    } catch (_) {
      bind()
    }
  }
  init()
})()
