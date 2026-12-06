@php
  $logoSrc = asset('assets/images/smartedge-logo.png');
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
  }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Support Ticket Received — SmartEdge Tech Academy</title>
</head>
<body style="margin:0; padding:0; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif; background-color:#f1f5f9; color:#0f172a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f5f9; padding:32px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:560px; background-color:#ffffff; border:1px solid #dbe3ee; border-radius:14px; overflow:hidden; box-shadow:0 8px 28px rgba(15,23,42,0.06);">
          <tr>
            <td style="height:5px; background-color:#f2912b; font-size:0; line-height:0;">&nbsp;</td>
          </tr>
          <tr>
            <td style="background-color:#071d3a; padding:22px 28px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td width="52" valign="middle" style="padding-right:12px;">
                    <img src="{{ $logoSrc }}" alt="SmartEdge" width="42" height="42" style="display:block; width:42px; height:42px; border:0; border-radius:8px; background:#ffffff;">
                  </td>
                  <td valign="middle">
                    <div style="font-size:11px; text-transform:uppercase; letter-spacing:0.08em; color:#38bdf8; font-weight:800;">Student Support</div>
                    <div style="font-size:17px; font-weight:800; color:#ffffff; margin-top:2px;">SmartEdge Tech Academy</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <p style="margin:0 0 12px 0; font-size:15px; color:#0f172a;">Hello <strong>{{ $student->full_name }}</strong>,</p>
              <p style="margin:0 0 20px 0; font-size:14px; line-height:1.6; color:#334155;">
                We received your support request and routed it to the responsible department.
                A staff member will review it and reply through your student portal.
              </p>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px 0; border:1px solid #e2e8f0; border-radius:10px;">
                <tr>
                  <td style="padding:14px 16px; font-size:13px; color:#475569; border-bottom:1px solid #e2e8f0;">Ticket Reference</td>
                  <td style="padding:14px 16px; font-size:13px; font-weight:700; color:#0f172a; border-bottom:1px solid #e2e8f0; text-align:right;">{{ $ticket->case_id }}</td>
                </tr>
                <tr>
                  <td style="padding:14px 16px; font-size:13px; color:#475569; border-bottom:1px solid #e2e8f0;">Department</td>
                  <td style="padding:14px 16px; font-size:13px; font-weight:700; color:#0f172a; border-bottom:1px solid #e2e8f0; text-align:right;">{{ $ticket->department?->name ?? 'Student Services' }}</td>
                </tr>
                <tr>
                  <td style="padding:14px 16px; font-size:13px; color:#475569; border-bottom:1px solid #e2e8f0;">Priority</td>
                  <td style="padding:14px 16px; font-size:13px; font-weight:700; color:#0f172a; border-bottom:1px solid #e2e8f0; text-align:right;">{{ $ticket->priority }}</td>
                </tr>
                <tr>
                  <td style="padding:14px 16px; font-size:13px; color:#475569;">Status</td>
                  <td style="padding:14px 16px; font-size:13px; font-weight:700; color:#0f172a; text-align:right;">{{ $ticket->status }} &middot; {{ $ticket->stage }}</td>
                </tr>
              </table>
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px 0;">
                <tr>
                  <td align="center" bgcolor="#0284c7" style="border-radius:8px; background-color:#0284c7;">
                    <a href="{{ url('/student') }}" target="_blank" style="display:inline-block; padding:12px 24px; font-size:14px; font-weight:700; color:#ffffff !important; text-decoration:none !important; border-radius:8px;">
                      <span style="color:#ffffff; text-decoration:none;">Open My Student Portal &rarr;</span>
                    </a>
                  </td>
                </tr>
              </table>
              <p style="margin:0; font-size:13px; line-height:1.55; color:#475569;">
                Please keep your ticket reference handy. Replies and status updates will appear in the
                support thread on your student dashboard.
              </p>
            </td>
          </tr>
          <tr>
            <td style="background-color:#f8fafc; padding:16px 28px; border-top:1px solid #e2e8f0; font-size:12px; color:#64748b;">
              SmartEdge Tech Academy &middot; Paynesville Campus &middot; student services are available during published office hours.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
