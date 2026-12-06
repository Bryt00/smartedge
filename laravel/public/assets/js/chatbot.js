(function(){
  'use strict';
  const D=window.SmartEdgeData||{};
  const links=D.links||{};
  const contact=D.contact||{};
  const directory=D.contactDirectory||{priority:[]};
  const service=(slug)=>D.departments?.find(d=>d.slug===slug);
  const serviceAnswer=(slug)=>{const d=service(slug);if(!d)return '';return `<strong>${d.name}</strong><br>${d.mission}<br><br><a href="mailto:${d.email}">Email ${d.email}</a><br><a href="portals.html#departments">View department services</a>`;};
  function responseFor(text){
    const q=String(text||'').toLowerCase();
    if(/apply|application|admission|enrol|enroll/.test(q))return `Start your application securely here:<br><a href="apply.html">Open the SmartEdge Student Application</a><br><br>Application help: <a href="mailto:applications@smartedgetech-academy.net">applications@smartedgetech-academy.net</a>`;
    if(/program|course|training|study/.test(q))return `Explore SmartEdge programs in software, web development, networks, databases, cybersecurity, hardware, AI and career-launch skills.<br><br><a href="programs.html">Explore all programs</a>`;
    if(/student portal|student login/.test(q))return `<a href="portal-student.html">Open the Student Portal sign-in page</a>.`;
    if(/instructor portal|teacher portal|instructor login/.test(q))return `<a href="portal-instructor.html">Open the Instructor Portal sign-in page</a>.`;
    if(/management|super admin|academy director|admissions leadership|department dashboard/.test(q))return `Management authority is determined by the role assigned to the authenticated account.<br><a href="portal-management.html">Open secure Management sign-in</a>.`;
    if(/registrar|record|transcript|certificate/.test(q))return serviceAnswer('registrar-records');
    if(/academic advising|advisor|academic affairs|course planning/.test(q))return serviceAnswer('academic-advising');
    if(/student affairs|welfare|club|campus life|student service/.test(q))return serviceAnswer('student-affairs');
    if(/career|internship|placement|resume|cv|job/.test(q))return serviceAnswer('career-advisory');
    if(/helpdesk|technical|portal support|password|account help/.test(q))return serviceAnswer('helpdesk-technology');
    if(/accessibility|disability|accommodation/.test(q))return serviceAnswer('accessibility');
    if(/finance|fee|payment|billing|scholarship|financial aid/.test(q))return serviceAnswer('finance-student-accounts');
    if(/contact|phone|address|email/.test(q)){const phones=(contact.phoneLinks||[]).map(p=>`<a href="${p.href}">${p.label}</a>`).join('<br>');return `<strong>SmartEdge Tech Academy</strong><br><a href="mailto:${contact.email}">${contact.email}</a><br>${phones}<br>${contact.address}<br><br><a href="contact.html">Open the full contact directory</a>`;}
    if(/department|service|office/.test(q))return `<a href="portals.html">Explore SmartEdge department services</a>. Operational dashboards require an authorized account.`;
    return `I can help with applications, programs, department services, portal sign-in, contact information and accessibility support.<br><br><a href="apply.html">Apply</a> · <a href="programs.html">Programs</a> · <a href="portals.html">Services</a> · <a href="contact.html">Contact</a>`;
  }
  window.SmartEdgeChat={responseFor};
})();
