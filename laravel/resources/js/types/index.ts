export interface UserSession {
  id: number;
  uuid?: string;
  name: string;
  email: string;
  role: string;
  roles: string[];
  permissions: string[];
  department?: string | null;
  department_slug?: string | null;
  student_number?: string | null;
  program_name?: string | null;
  cohort?: string | null;
  force_password_change?: boolean;
  mfa_enabled?: boolean;
}

export interface FlashMessages {
  success?: string | null;
  error?: string | null;
  reference?: string | null;
}

export interface Announcement {
  id: number;
  title: string;
  body: string;
  priority: 'normal' | 'urgent' | 'critical';
  target_audience: 'all' | 'staff' | 'student' | 'program' | 'cohort';
  created_at: string;
  author?: {
    full_name: string;
  } | null;
  targetProgram?: {
    id: number;
    name: string;
  } | null;
  target_cohort?: string | null;
}

export interface SiteContact {
  phone?: string;
  email?: string;
  admissions_email?: string;
  support_email?: string;
  location?: string;
  hours?: string;
}

export interface PageProps {
  auth: {
    user: UserSession | null;
  };
  flash: FlashMessages;
  announcements?: Announcement[];
  unreadNotificationsCount?: number;
  recentNotifications?: Array<{
    id: number;
    subject_name: string;
    message: string;
    status: string;
    created_at: string;
  }>;
  siteContact?: SiteContact;
  [key: string]: any;
}

export interface CourseModule {
  code: string;
  title: string;
}

export interface ProgramItem {
  id?: number;
  name: string;
  category?: string;
  tagline?: string;
  duration?: string;
  mode?: string;
  image?: string;
  description?: string;
  apply?: string;
  intake_capacity?: number;
  enrolled_count?: number;
  capacity_percentage?: number;
  is_at_capacity?: boolean;
  tuition_fee?: number | string | null;
  modules?: CourseModule[];
}

export type BadgeType = 'approved' | 'pending' | 'denied' | 'new' | 'normal' | 'info' | 'review';

export type StatItem =
  | [string, string | number, string, string?, string?]
  | {
      icon: string;
      value: string | number;
      label: string;
      subtext?: string;
      type?: BadgeType;
    };

export interface DepartmentItem {
  id?: number | string;
  slug: string;
  name: string;
  category: string;
  leadPosition?: string;
  email?: string;
  image?: string;
  mission?: string;
  functions?: string[];
  openCases?: number;
  pending?: number;
  serviceLevel?: number;
  health?: number;
}

export interface WorkflowCaseItem {
  id: string;
  title: string;
  requesterType?: string;
  applicantEmail?: string;
  applicantPhone?: string;
  status: string;
  stage: string;
  priority: string;
  assigned?: string;
  assignedStaffId?: number | null;
  slaBreached?: boolean;
  notesCount?: number;
  tuitionInvoice?: string | null;
  tuitionAmount?: number | null;
  currency?: string;
  isEnrolled?: boolean;
  studentNumber?: string | null;
  createdAt?: string;
  applicationReference?: string;
}

export interface ApplicationItem {
  id: number;
  application_reference: string;
  full_name: string;
  first_name: string;
  last_name: string;
  email: string;
  phone: string;
  program_name: string;
  status: string;
  nationality?: string | null;
  submitted_at?: string;
  rejection_reason?: string | null;
  admission_notes?: string | null;
  documents?: ApplicationDocItem[];
}

export interface ApplicationDocItem {
  id: number;
  document_type: string;
  type_label?: string;
  original_filename: string;
  verification_status: string;
  rejection_reason?: string | null;
  verified_at?: string | null;
  file_url?: string;
}

export interface StudentProfileItem {
  id: number;
  student_number: string;
  full_name: string;
  email: string;
  phone?: string;
  status: string;
  program_name: string;
  cohort: string;
  photo_url: string;
  certification_status?: string | null;
  cumulative_attendance?: number | null;
}
