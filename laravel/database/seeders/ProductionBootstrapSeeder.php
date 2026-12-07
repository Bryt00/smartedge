<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProductionBootstrapSeeder extends Seeder
{
    /**
     * Clean production bootstrap: roles, permissions, 22 departments, 9 programs,
     * institutional settings, courses, and a single secure Super Administrator account
     * (zero fake students, zero fake applications, zero demo passwords).
     */
    public function run(): void
    {
        $now = now();

        // 1. Official Institutional Roles
        $roles = [
            ['slug' => 'super_admin', 'name' => 'Super Administrator', 'priority' => 100, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'academy_director', 'name' => 'Academy Director', 'priority' => 95, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'admissions_leadership', 'name' => 'Admissions Leadership', 'priority' => 80, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'department_lead', 'name' => 'Department Lead', 'priority' => 60, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'finance', 'name' => 'Finance Team', 'priority' => 55, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'department_officer', 'name' => 'Department Officer', 'priority' => 50, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'instructor', 'name' => 'Instructor', 'priority' => 30, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'student', 'name' => 'Student', 'priority' => 20, 'created_at' => $now, 'updated_at' => $now],
        ];
        DB::table('roles')->upsert($roles, ['slug'], ['name', 'priority', 'updated_at']);

        // 2. Permissions & Role-Permission Matrix
        $this->call(PermissionSeeder::class);

        // 3. Official Programs Catalog
        $programs = [
            ['name' => 'Software Engineering', 'tagline' => 'Build Your Future in Tech.', 'category' => 'Technology', 'duration' => '15 to 60 weeks', 'delivery_modes' => 'In-person,Online,Hybrid', 'mode_label' => 'In-person or online', 'image' => 'web-development-2026.webp', 'description' => 'Develop programming, problem-solving, version control, teamwork, testing and deployment skills through project-based learning.', 'status' => 'active', 'intake_capacity' => 40, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Web Development', 'tagline' => 'Turn ideas into digital reality.', 'category' => 'Technology', 'duration' => 'Flexible schedule', 'delivery_modes' => 'In-person,Online,Hybrid', 'mode_label' => 'Hybrid', 'image' => 'web-development-2026.webp', 'description' => 'Design, develop and deploy responsive digital experiences with modern front-end and web-production practices.', 'status' => 'active', 'intake_capacity' => 40, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'IT Network System Administration', 'tagline' => 'Connect. Configure. Secure. Succeed.', 'category' => 'Technology', 'duration' => 'Certificate track', 'delivery_modes' => 'In-person,Hybrid', 'mode_label' => 'Practical', 'image' => 'database-network-2026.webp', 'description' => 'Gain practical experience in network setup, Cisco configuration, troubleshooting, systems support and infrastructure monitoring.', 'status' => 'active', 'intake_capacity' => 35, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Low Voltage Cabling', 'tagline' => 'Plan. Install. Test. Perform.', 'category' => 'Technology', 'duration' => 'Practical laboratory', 'delivery_modes' => 'In-person', 'mode_label' => 'Workshop', 'image' => 'database-network-2026.webp', 'description' => 'Install and test CAT5e/CAT6 structured cabling, patch panels, connectors and professional network infrastructure.', 'status' => 'active', 'intake_capacity' => 30, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Database Systems & Data Analytics', 'tagline' => 'Data. Analyze. Lead.', 'category' => 'Technology', 'duration' => 'Certificate track', 'delivery_modes' => 'In-person,Online,Hybrid', 'mode_label' => 'Hybrid', 'image' => 'program-database-systems.webp', 'description' => 'Build data models, write SQL, administer databases, create reports and transform information into decisions.', 'status' => 'active', 'intake_capacity' => 40, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Digital Foundations & Career Launch', 'tagline' => 'Create. Build. Launch.', 'category' => 'Career Development', 'duration' => 'Flexible pathway', 'delivery_modes' => 'In-person,Online,Hybrid', 'mode_label' => 'Collaborative', 'image' => 'campus-collaboration.webp', 'description' => 'Develop foundational digital skills, professional confidence, teamwork and career-readiness in a supportive learning community.', 'status' => 'active', 'intake_capacity' => 45, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cybersecurity', 'tagline' => 'Protect systems. Build trust.', 'category' => 'Technology', 'duration' => 'Certificate track', 'delivery_modes' => 'In-person,Online,Hybrid', 'mode_label' => 'Hybrid', 'image' => 'database-network-2026.webp', 'description' => 'Explore cyber-risk awareness, defensive practices, secure access, network protection and incident-response fundamentals.', 'status' => 'active', 'intake_capacity' => 35, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Hardware & Maintenance', 'tagline' => 'Diagnose. Repair. Support.', 'category' => 'Technology', 'duration' => 'Flexible schedule', 'delivery_modes' => 'In-person,Hybrid', 'mode_label' => 'Hands-on', 'image' => 'future-tech-classroom.webp', 'description' => 'Learn computer assembly, preventive maintenance, troubleshooting and professional technical support.', 'status' => 'active', 'intake_capacity' => 30, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Artificial Intelligence & Productivity', 'tagline' => 'Think smarter. Create faster.', 'category' => 'Technology', 'duration' => 'Specialized track', 'delivery_modes' => 'In-person,Online,Hybrid', 'mode_label' => 'Hybrid', 'image' => 'program-database-systems.webp', 'description' => 'Discover AI concepts and responsible applications for learning, business, productivity and digital innovation.', 'status' => 'active', 'intake_capacity' => 40, 'created_at' => $now, 'updated_at' => $now],
        ];
        DB::table('programs')->upsert($programs, ['name'], ['tagline', 'category', 'duration', 'delivery_modes', 'mode_label', 'image', 'description', 'status', 'intake_capacity', 'updated_at']);

        // 4. Official 22 Departments (Clean 0 case counters)
        $departments = [
            ['id' => 'DEP-001', 'slug' => 'academic-advising', 'name' => 'Academic Advising', 'category' => 'Academic Services', 'lead_position' => 'Academic Advisor', 'email' => 'academicaffairs@smartedgetech-academy.net', 'image' => 'academic-affairs-2026.webp', 'mission' => 'Guide every learner toward a clear, achievable academic pathway.', 'functions_json' => '["Advising appointments","Study-plan reviews","Academic risk referrals","Progress interventions","Registration guidance"]'],
            ['id' => 'DEP-002', 'slug' => 'counseling-wellness', 'name' => 'Counseling & Wellness', 'category' => 'Student Support', 'lead_position' => 'Counseling Officer', 'email' => 'counseling@smartedgetech-academy.net', 'image' => 'student-affairs-2026.webp', 'mission' => 'Provide confidential, compassionate support that strengthens student wellbeing and persistence.', 'functions_json' => '["Confidential counseling intake","Wellness referrals","Crisis-support escalation","Group support sessions","Case follow-up"]'],
            ['id' => 'DEP-003', 'slug' => 'academy-affairs', 'name' => 'Academy Affairs', 'category' => 'Governance', 'lead_position' => 'Academy Director', 'email' => 'director@smartedgetech-academy.net', 'image' => 'deans-office-2026.webp', 'mission' => 'Coordinate academy-wide priorities, policy alignment, and executive governance.', 'functions_json' => '["Executive directives","Cross-department alignment","Policy approvals","Quality assurance"]'],
            ['id' => 'DEP-004', 'slug' => 'academic-affairs', 'name' => 'Academic Affairs', 'category' => 'Academic Services', 'lead_position' => 'Head of Academic Affairs', 'email' => 'academicaffairs@smartedgetech-academy.net', 'image' => 'academic-affairs-2026.webp', 'mission' => 'Uphold curriculum standards, faculty instruction quality, and assessment integrity.', 'functions_json' => '["Curriculum governance","Faculty evaluation","Assessment moderation","Academic calendar"]'],
            ['id' => 'DEP-005', 'slug' => 'admissions-enrollment', 'name' => 'Admissions & Enrollment', 'category' => 'Admissions', 'lead_position' => 'Admissions Manager', 'email' => 'admissions@smartedgetech-academy.net', 'image' => 'department-admissions.webp', 'mission' => 'Evaluate candidates fairly and onboard new cohorts smoothly.', 'functions_json' => '["Application vetting","Document verification","Cohort seating","Admission offers"]'],
            ['id' => 'DEP-006', 'slug' => 'registrar-records', 'name' => 'Registration & Records', 'category' => 'Academic Services', 'lead_position' => 'Registrar', 'email' => 'registrar@smartedgetech-academy.net', 'image' => 'registration-records-2026.webp', 'mission' => 'Safeguard official student records, transcripts, index numbers, and credentials.', 'functions_json' => '["Matriculation registry","Transcript issuance","Credential verification","Enrollment status"]'],
            ['id' => 'DEP-007', 'slug' => 'finance-student-accounts', 'name' => 'Finance & Student Accounts', 'category' => 'Finance', 'lead_position' => 'Finance Manager', 'email' => 'finance@smartedgetech-academy.net', 'image' => 'finance-student-accounts-2026.webp', 'mission' => 'Manage transparent tuition billing, receipts, and financial clearance.', 'functions_json' => '["Tuition invoicing","MoMo reconciliation","Bursary clearance","Official receipts"]'],
            ['id' => 'DEP-008', 'slug' => 'student-affairs', 'name' => 'Student Affairs', 'category' => 'Student Support', 'lead_position' => 'Dean of Students', 'email' => 'studentaffairs@smartedgetech-academy.net', 'image' => 'student-affairs-2026.webp', 'mission' => 'Foster a vibrant, disciplined, and inclusive campus community.', 'functions_json' => '["Student orientation","Conduct governance","Campus clubs","Student advocacy"]'],
            ['id' => 'DEP-009', 'slug' => 'career-advisory', 'name' => 'Career Advisory & Placement', 'category' => 'Career Services', 'lead_position' => 'Career Services Lead', 'email' => 'careers@smartedgetech-academy.net', 'image' => 'career-advisory-2026.webp', 'mission' => 'Connect certified graduates with internships, apprenticeships, and tech employers.', 'functions_json' => '["Portfolio reviews","Mock interviews","Employer matching","Alumni tracking"]'],
            ['id' => 'DEP-010', 'slug' => 'helpdesk-technology', 'name' => 'IT Support & Helpdesk', 'category' => 'Technology & Labs', 'lead_position' => 'IT Support Lead', 'email' => 'helpdesk@smartedgetech-academy.net', 'image' => 'helpdesk-it-support-2026.webp', 'mission' => 'Maintain portal access, campus Wi-Fi, fiber uptime, and workstation readiness.', 'functions_json' => '["Account recovery","Workstation support","Incident management","Fiber & Wi-Fi uptime","Lab software"]'],
            ['id' => 'DEP-011', 'slug' => 'computer-labs', 'name' => 'Physical Computer Labs', 'category' => 'Technology & Labs', 'lead_position' => 'Lab Operations Coordinator', 'email' => 'itsupport@smartedgetech-academy.net', 'image' => 'innovation-lab.webp', 'mission' => 'Operate uninterrupted solar-backed hands-on workstation laboratories.', 'functions_json' => '["Lab scheduling","Hardware maintenance","Solar continuity","Equipment inventory"]'],
            ['id' => 'DEP-012', 'slug' => 'library-resources', 'name' => 'Digital Library & Learning Resources', 'category' => 'Academic Services', 'lead_position' => 'Learning Resources Officer', 'email' => 'records@smartedgetech-academy.net', 'image' => 'library-resources-2026.webp', 'mission' => 'Curate technical e-books, lab manuals, and reference repositories.', 'functions_json' => '["Reference access","Lab guides","Repository curation","Study spaces"]'],
            ['id' => 'DEP-013', 'slug' => 'software-engineering-dept', 'name' => 'Software & Web Engineering', 'category' => 'Academic Faculties', 'lead_position' => 'Lead Faculty — Software', 'email' => 'academicaffairs@smartedgetech-academy.net', 'image' => 'web-development-classroom.webp', 'mission' => 'Deliver intensive practical software and full-stack web engineering instruction.', 'functions_json' => '["Code labs","Capstone supervision","Technical quizzes","Code reviews"]'],
            ['id' => 'DEP-014', 'slug' => 'networking-cabling-dept', 'name' => 'Networking & Low Voltage Cabling', 'category' => 'Academic Faculties', 'lead_position' => 'Lead Faculty — Infrastructure', 'email' => 'academicaffairs@smartedgetech-academy.net', 'image' => 'low-voltage-cabling-lab.webp', 'mission' => 'Train field-ready network administrators and structured cabling technicians.', 'functions_json' => '["Rack & patch labs","Cisco routing","Cable certification","Safety compliance"]'],
            ['id' => 'DEP-015', 'slug' => 'data-cyber-dept', 'name' => 'Data Systems & Cybersecurity', 'category' => 'Academic Faculties', 'lead_position' => 'Lead Faculty — Data & Cyber', 'email' => 'academicaffairs@smartedgetech-academy.net', 'image' => 'database-systems-classroom.webp', 'mission' => 'Develop skilled database analysts and defensive cybersecurity practitioners.', 'functions_json' => '["SQL workshops","Security labs","Threat analysis","Data modeling"]'],
            ['id' => 'DEP-016', 'slug' => 'quality-assurance', 'name' => 'Quality Assurance & Accreditation', 'category' => 'Governance', 'lead_position' => 'Quality Assurance Officer', 'email' => 'records@smartedgetech-academy.net', 'image' => 'deans-office-2026.webp', 'mission' => 'Monitor instructional SLAs, learner outcomes, and institutional standards.', 'functions_json' => '["SLA audits","Course evaluations","Outcome metrics","Compliance reviews"]'],
            ['id' => 'DEP-017', 'slug' => 'facilities-operations', 'name' => 'Campus Facilities & Power', 'category' => 'Operations', 'lead_position' => 'Facilities Supervisor', 'email' => 'info@smartedgetech-academy.net', 'image' => 'campus-exterior.webp', 'mission' => 'Ensure safe classrooms, solar-hybrid power continuity, and campus security.', 'functions_json' => '["Solar & generator ops","Classroom readiness","Campus safety","Maintenance"]'],
            ['id' => 'DEP-018', 'slug' => 'human-resources', 'name' => 'Human Resources & Faculty Onboarding', 'category' => 'Operations', 'lead_position' => 'HR Coordinator', 'email' => 'admin@smartedgetech-academy.net', 'image' => 'campus-collaboration.webp', 'mission' => 'Recruit, onboard, and support high-performing instructors and staff.', 'functions_json' => '["Staff onboarding","Role assignments","Training","Performance support"]'],
            ['id' => 'DEP-019', 'slug' => 'scholarships-aid', 'name' => 'Scholarships & Financial Aid', 'category' => 'Finance', 'lead_position' => 'Financial Aid Officer', 'email' => 'studentaccounts@smartedgetech-academy.net', 'image' => 'finance-student-accounts-2026.webp', 'mission' => 'Administer merit scholarships, sponsor grants, and installment plans.', 'functions_json' => '["Sponsor billing","Aid review","Installment plans","Grant reporting"]'],
            ['id' => 'DEP-020', 'slug' => 'communications-media', 'name' => 'Communications & Public Relations', 'category' => 'External Relations', 'lead_position' => 'Communications Officer', 'email' => 'communications@smartedgetech-academy.net', 'image' => 'communications-media-2026.webp', 'mission' => 'Deliver clear, accurate communications with students, partners, and the public.', 'functions_json' => '["Public inquiries","Announcements","Events media","Brand governance"]'],
            ['id' => 'DEP-021', 'slug' => 'partnerships', 'name' => 'Partnerships & Institutional Relations', 'category' => 'External Relations', 'lead_position' => 'Partnerships Manager', 'email' => 'partnerships@smartedgetech-academy.net', 'image' => 'career-advisory-2026.webp', 'mission' => 'Build trusted partnerships that expand learning, employment, and impact.', 'functions_json' => '["MOU tracking","Corporate training","Donor relations","Industry advisory"]'],
            ['id' => 'DEP-022', 'slug' => 'safeguarding-compliance', 'name' => 'Safeguarding & Compliance', 'category' => 'Governance', 'lead_position' => 'Safeguarding Officer', 'email' => 'privacy@smartedgetech-academy.net', 'image' => 'student-affairs-2026.webp', 'mission' => 'Protect people, uphold policy, and manage institutional risk with integrity.', 'functions_json' => '["Safeguarding reports","Data privacy","Policy compliance","Risk escalation"]'],
        ];

        foreach ($departments as &$d) {
            $d['health'] = 98;
            $d['open_cases'] = 0;
            $d['pending_cases'] = 0;
            $d['service_level'] = 98;
            $d['portal_status'] = 'Active';
            $d['created_at'] = $now;
            $d['updated_at'] = $now;
        }
        unset($d);
        DB::table('departments')->upsert($departments, ['id'], ['slug', 'name', 'category', 'lead_position', 'email', 'image', 'mission', 'functions_json', 'portal_status', 'updated_at']);

        // 5. Institutional Settings, Official Courses, and Open Intake Cohorts
        $this->call([
            SystemSettingsSeeder::class,
            AcademicCourseSeeder::class,
            CohortSeeder::class,
        ]);

        // 6. Provision Single Initial Super Administrator Account
        $adminEmail = strtolower(trim((string) config('smartedge.security.bootstrap_admin_email', 'admin@smartedgetech-academy.net')));
        $configuredPassword = trim((string) config('smartedge.security.bootstrap_admin_password', ''));
        $generatedPassword = null;

        if ($configuredPassword === '') {
            $generatedPassword = 'SE!' . Str::random(10) . random_int(10, 99) . '#';
            $configuredPassword = $generatedPassword;
        }

        $existingAdmin = User::query()->whereRaw('LOWER(email) = ?', [$adminEmail])->first();
        if (! $existingAdmin) {
            $admin = User::query()->create([
                'full_name' => 'Super Administrator',
                'email' => $adminEmail,
                'password_hash' => Hash::make($configuredPassword),
                'status' => 'active',
                'force_password_change' => false,
            ]);

            $superRole = Role::query()->where('slug', 'super_admin')->first();
            if ($superRole) {
                $admin->roles()->sync([
                    $superRole->id => ['is_primary' => true, 'assigned_at' => $now],
                ]);
            }

            StaffProfile::query()->updateOrCreate(
                ['staff_id' => 'SEA-STF-001'],
                [
                    'full_name' => 'Super Administrator',
                    'position' => 'Super Administrator',
                    'department_name' => 'Academy Governance',
                    'email' => $adminEmail,
                    'bio' => 'Platform-wide governance and institutional oversight.',
                    'status' => 'Active',
                    'supervisor' => 'Academy Board',
                    'photo' => 'campus-exterior.webp',
                ]
            );

            if ($this->command && $generatedPassword !== null) {
                $this->command->warn("==================================================================");
                $this->command->info(" INITIAL SUPER ADMIN CREATED: {$adminEmail}");
                $this->command->warn(" INITIAL BOOTSTRAP PASSWORD: {$generatedPassword}");
                $this->command->info(" (Store this credential safely or change it anytime in Account Security)");
                $this->command->warn("==================================================================");
            }
        }
    }
}
