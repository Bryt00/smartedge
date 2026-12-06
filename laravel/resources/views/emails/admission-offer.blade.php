@php
  $logoSrc = null;
  $logoFile = public_path('assets/images/smartedge-email-logo.jpg');
  if (! file_exists($logoFile)) {
      $logoFile = public_path('assets/images/smartedge-logo.png');
  }
  if (isset($message) && is_object($message) && method_exists($message, 'embed') && file_exists($logoFile)) {
      try {
          $logoSrc = $message->embed($logoFile);
      } catch (\Throwable) {
          $logoSrc = asset('assets/images/smartedge-logo.png');
      }
  } else {
      $logoSrc = asset('assets/images/smartedge-logo.png');
  }

  $portalDownloadUrl = url('/admissions/status?reference=' . urlencode($application->application_reference) . '&identifier=' . urlencode($student->personal_email ?: $application->email));
  $studentLoginUrl = route('login', ['portal' => 'student', 'index' => $student->student_number]);
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="x-apple-disable-message-reformatting">
  <meta name="color-scheme" content="light">
  <meta name="supported-color-schemes" content="light">
  <title>Official Admission Offer — SmartEdge Tech Academy</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif; color:#0f172a; -webkit-font-smoothing:antialiased;">
  <!-- Preheader Preview Text -->
  <div style="display:none; max-height:0; overflow:hidden; opacity:0; font-size:1px; line-height:1px; color:#f1f5f9;">
    Congratulations {{ $student->full_name }}! Your admission to {{ $student->program_name }} has been approved (Index: {{ $student->student_number }}). Download your official admission letter inside.
  </div>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f5f9; width:100%; margin:0; padding:32px 12px;">
    <tr>
      <td align="center">
        <!-- Main 600px Paper Card -->
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px; background-color:#ffffff; border:1px solid #dbe3ee; border-radius:14px; overflow:hidden; box-shadow:0 8px 28px rgba(15,23,42,0.06);">

          <!-- Signature Brand Accent Strip -->
          <tr>
            <td style="height:5px; background-color:#f2912b; font-size:0; line-height:0;">&nbsp;</td>
          </tr>

          <!-- Institutional Header Masthead -->
          <tr>
            <td style="background-color:#071d3a; padding:24px 32px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td valign="middle" width="56" style="padding-right:14px;">
                    <div style="width:48px; height:48px; background-color:#ffffff; border-radius:10px; text-align:center; overflow:hidden;">
                      <img src="{{ $logoSrc }}" alt="SmartEdge" width="48" height="48" style="display:block; width:48px; height:48px; border:0; border-radius:10px;">
                    </div>
                  </td>
                  <td valign="middle">
                    <div style="font-size:18px; font-weight:800; color:#ffffff; letter-spacing:-0.01em; line-height:1.25;">
                      SmartEdge Tech Academy
                    </div>
                    <div style="font-size:12px; color:#94a3b8; margin-top:3px; line-height:1.3;">
                      Office of Academic Admissions &amp; Registrar
                    </div>
                  </td>
                  <td valign="middle" align="right" style="padding-left:10px;">
                    <span style="display:inline-block; background-color:#064e3b; border:1px solid #10b981; color:#a7f3d0; font-size:11px; font-weight:800; letter-spacing:0.06em; text-transform:uppercase; padding:5px 11px; border-radius:999px; white-space:nowrap;">
                      Admitted
                    </span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Greeting & Offer Copy -->
          <tr>
            <td style="padding:32px 32px 16px 32px; background-color:#ffffff;">
              <div style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.08em; color:#0284c7; margin-bottom:8px;">
                Official Offer of Admission &middot; Ref {{ $application->application_reference }}
              </div>
              <h1 style="margin:0 0 14px 0; font-size:22px; line-height:1.3; font-weight:800; color:#0f172a; letter-spacing:-0.02em;">
                Congratulations, {{ $student->full_name }}!
              </h1>
              <p style="margin:0; font-size:15px; line-height:1.65; color:#334155;">
                We are delighted to inform you that the Admissions Committee has reviewed and approved your application. You have been formally admitted into <strong style="color:#0f172a;">{{ $student->program_name }}</strong> under <strong style="color:#0f172a;">{{ $student->cohort ?? '2026 Academic Cohort' }}</strong>.
              </p>
            </td>
          </tr>

          <!-- Official Credentials Card (Crisp High-Contrast Light Surface) -->
          <tr>
            <td style="padding:8px 32px 20px 32px; background-color:#ffffff;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f8fafc; border:1px solid #cbd5e1; border-left:4px solid #0284c7; border-radius:10px; overflow:hidden;">
                <tr>
                  <td colspan="2" style="padding:14px 20px 10px 20px; border-bottom:1px solid #e2e8f0; background-color:#f1f5f9;">
                    <span style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.08em; color:#0f172a;">
                      Official Student Credentials
                    </span>
                  </td>
                </tr>

                <!-- Row 1: Index Number (First-Time Login Username) -->
                <tr>
                  <td width="42%" valign="middle" style="padding:13px 12px 13px 20px; font-size:13px; font-weight:600; color:#475569; border-bottom:1px solid #e2e8f0;">
                    Index Number <span style="font-size:11px; color:#64748b; font-weight:500;">(Login ID)</span>
                  </td>
                  <td width="58%" valign="middle" align="right" style="padding:13px 20px 13px 12px; border-bottom:1px solid #e2e8f0;">
                    <span style="display:inline-block; background-color:#e0f2fe; border:1px solid #bae6fd; color:#0369a1; font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,monospace; font-size:14px; font-weight:800; padding:4px 10px; border-radius:6px; letter-spacing:0.03em;">
                      {{ $student->student_number }}
                    </span>
                  </td>
                </tr>

                <!-- Row 2: Official Student Domain Email (Gmail-Proof Explicit Link Color) -->
                <tr>
                  <td width="38%" valign="middle" style="padding:13px 12px 13px 20px; font-size:13px; font-weight:600; color:#475569; {{ $temporaryPassword ? 'border-bottom:1px solid #e2e8f0;' : '' }}">
                    Official Student Email
                  </td>
                  <td width="62%" valign="middle" align="right" style="padding:13px 20px 13px 12px; {{ $temporaryPassword ? 'border-bottom:1px solid #e2e8f0;' : '' }}">
                    <a href="mailto:{{ $student->email }}" style="color:#0f172a !important; text-decoration:none !important; font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,monospace; font-size:13px; font-weight:700; background-color:#ffffff; border:1px solid #cbd5e1; padding:5px 10px; border-radius:6px; display:inline-block; word-break:break-all;">
                      <span style="color:#0f172a; text-decoration:none;">{{ $student->email }}</span>
                    </a>
                  </td>
                </tr>

                <!-- Row 3: Temporary Default Password -->
                @if($temporaryPassword)
                <tr>
                  <td width="38%" valign="middle" style="padding:13px 12px 13px 20px; font-size:13px; font-weight:600; color:#475569;">
                    Temporary Password
                  </td>
                  <td width="62%" valign="middle" align="right" style="padding:13px 20px 13px 12px;">
                    <span style="display:inline-block; background-color:#fef3c7; border:1px solid #fcd34d; color:#92400e; font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,monospace; font-size:14px; font-weight:800; padding:4px 11px; border-radius:6px; letter-spacing:0.04em;">
                      {{ $temporaryPassword }}
                    </span>
                  </td>
                </tr>
                <tr>
                  <td colspan="2" style="padding:10px 20px; background-color:#fffbeb; border-top:1px solid #fde68a; font-size:12px; line-height:1.5; color:#92400e;">
                    <strong>First-Login Security:</strong> For your protection, you will be prompted to set a confidential permanent password upon your first sign-in.
                  </td>
                </tr>
                @endif
              </table>
            </td>
          </tr>

          <!-- Primary & Secondary Action Buttons -->
          <tr>
            <td style="padding:4px 32px 24px 32px; background-color:#ffffff;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td align="center">
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto;">
                      <tr>
                        <td align="center" bgcolor="#0284c7" style="border-radius:8px; background-color:#0284c7;">
                          <a href="{{ $portalDownloadUrl }}" target="_blank" style="display:inline-block; padding:13px 22px; font-size:14px; font-weight:700; color:#ffffff !important; text-decoration:none !important; border-radius:8px;">
                            <span style="color:#ffffff; text-decoration:none;">Download Admission Letter &rarr;</span>
                          </a>
                        </td>
                        <td width="12" style="font-size:0; line-height:0;">&nbsp;</td>
                        <td align="center" bgcolor="#071d3a" style="border-radius:8px; background-color:#071d3a;">
                          <a href="{{ $studentLoginUrl }}" target="_blank" style="display:inline-block; padding:13px 20px; font-size:14px; font-weight:700; color:#ffffff !important; text-decoration:none !important; border-radius:8px;">
                            <span style="color:#ffffff; text-decoration:none;">Sign In to Portal</span>
                          </a>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Enrollment & Financial Summary Table -->
          <tr>
            <td style="padding:0 32px 24px 32px; background-color:#ffffff;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                <tr>
                  <td colspan="2" style="padding:11px 18px; background-color:#f8fafc; border-bottom:1px solid #e2e8f0; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.07em; color:#475569;">
                    Enrollment &amp; Bursary Summary
                  </td>
                </tr>
                <tr>
                  <td width="42%" style="padding:10px 18px; font-size:13px; color:#64748b; border-bottom:1px solid #f1f5f9;">Program Track</td>
                  <td width="58%" align="right" style="padding:10px 18px; font-size:13px; font-weight:700; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ $student->program_name }}</td>
                </tr>
                <tr>
                  <td width="42%" style="padding:10px 18px; font-size:13px; color:#64748b; border-bottom:1px solid #f1f5f9;">Assigned Cohort</td>
                  <td width="58%" align="right" style="padding:10px 18px; font-size:13px; font-weight:700; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ $student->cohort ?? '2026 Academic Cohort' }}</td>
                </tr>
                <tr>
                  <td width="42%" style="padding:10px 18px; font-size:13px; color:#64748b; border-bottom:1px solid #f1f5f9;">Award &amp; Delivery</td>
                  <td width="58%" align="right" style="padding:10px 18px; font-size:13px; font-weight:600; color:#334155; border-bottom:1px solid #f1f5f9;">{{ $application->award_level ?: 'Certificate' }} &middot; {{ $application->delivery_mode ?: 'In-person' }}</td>
                </tr>
                @if($finance)
                <tr>
                  <td width="42%" style="padding:10px 18px; font-size:13px; color:#64748b; border-bottom:1px solid #f1f5f9;">Tuition Invoice</td>
                  <td width="58%" align="right" style="padding:10px 18px; font-size:13px; font-weight:700; color:#059669; border-bottom:1px solid #f1f5f9;">{{ $finance->invoice_number }} &middot; ${{ number_format((float) $finance->total_amount, 2) }} {{ $finance->currency ?? 'USD' }}</td>
                </tr>
                <tr>
                  <td width="42%" style="padding:10px 18px; font-size:13px; color:#64748b;">Payment Due Date</td>
                  <td width="58%" align="right" style="padding:10px 18px; font-size:13px; font-weight:700; color:#0f172a;">{{ $finance->due_date?->format('F d, Y') ?? 'Within 30 days' }}</td>
                </tr>
                @endif
              </table>
            </td>
          </tr>

          <!-- 3 Quick Steps Box -->
          <tr>
            <td style="padding:0 32px 28px 32px; background-color:#ffffff;">
              <div style="font-size:13px; font-weight:800; color:#0f172a; margin-bottom:10px;">
                Three Quick Steps to Complete Onboarding:
              </div>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td width="26" valign="top" style="padding:2px 0 8px 0;">
                    <span style="display:inline-block; width:20px; height:20px; line-height:20px; text-align:center; border-radius:999px; background-color:#e0f2fe; color:#0284c7; font-size:11px; font-weight:800;">1</span>
                  </td>
                  <td valign="top" style="padding:2px 0 8px 6px; font-size:13px; line-height:1.5; color:#475569;">
                    Click <strong>Download Admission Letter</strong> above to save your official signed offer letter.
                  </td>
                </tr>
                <tr>
                  <td width="26" valign="top" style="padding:2px 0 8px 0;">
                    <span style="display:inline-block; width:20px; height:20px; line-height:20px; text-align:center; border-radius:999px; background-color:#e0f2fe; color:#0284c7; font-size:11px; font-weight:800;">2</span>
                  </td>
                  <td valign="top" style="padding:2px 0 8px 6px; font-size:13px; line-height:1.5; color:#475569;">
                    Sign in for the first time using your <strong>Index Number</strong> (<code>{{ $student->student_number }}</code>) and generated <strong>Temporary Password</strong>.
                  </td>
                </tr>
                <tr>
                  <td width="26" valign="top" style="padding:2px 0 0 0;">
                    <span style="display:inline-block; width:20px; height:20px; line-height:20px; text-align:center; border-radius:999px; background-color:#e0f2fe; color:#0284c7; font-size:11px; font-weight:800;">3</span>
                  </td>
                  <td valign="top" style="padding:2px 0 0 6px; font-size:13px; line-height:1.5; color:#475569;">
                    Create your permanent password on first login to unlock your Student Portal, timetable, and LMS classroom.
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Clean Institutional Footer -->
          <tr>
            <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:20px 32px; text-align:center;">
              <div style="font-size:12px; font-weight:700; color:#0f172a; margin-bottom:4px;">
                SmartEdge Tech Academy &middot; Office of Admissions &amp; Records
              </div>
              <div style="font-size:12px; color:#64748b; line-height:1.6;">
                Paynesville Commercial Center, Monrovia Bypass, Liberia<br>
                Questions? Contact <a href="mailto:admissions@smartedgetech-academy.net" style="color:#0284c7; text-decoration:none; font-weight:600;">admissions@smartedgetech-academy.net</a> &middot; +231 770 000 300
              </div>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
