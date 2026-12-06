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
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Official Staff Account Provisioned — SmartEdge Tech Academy</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif; color:#0f172a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f5f9; width:100%; padding:32px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="580" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:580px; background-color:#ffffff; border:1px solid #dbe3ee; border-radius:14px; overflow:hidden; box-shadow:0 8px 28px rgba(15,23,42,0.06);">
          <tr>
            <td style="height:5px; background-color:#f2912b; font-size:0; line-height:0;">&nbsp;</td>
          </tr>
          <tr>
            <td style="background-color:#071d3a; padding:22px 30px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td width="54" valign="middle" style="padding-right:12px;">
                    <img src="{{ $logoSrc }}" alt="SmartEdge" width="44" height="44" style="display:block; width:44px; height:44px; border:0; border-radius:8px; background:#ffffff;">
                  </td>
                  <td valign="middle">
                    <div style="font-size:17px; font-weight:800; color:#ffffff;">SmartEdge Tech Academy</div>
                    <div style="font-size:12px; color:#94a3b8;">Human Resources &amp; Institutional Governance</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:28px 30px 16px 30px;">
              <div style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.08em; color:#0284c7; margin-bottom:6px;">
                Staff Onboarding &middot; {{ $staffId }}
              </div>
              <h2 style="margin:0 0 12px 0; font-size:20px; font-weight:800; color:#0f172a;">
                Welcome aboard, {{ $fullName }}!
              </h2>
              <p style="margin:0; font-size:14px; line-height:1.6; color:#334155;">
                Your institutional staff account as <strong style="color:#0f172a;">{{ $position }}</strong> has been provisioned. Use the credentials below to sign in to your workspace:
              </p>
            </td>
          </tr>
          <tr>
            <td style="padding:6px 30px 22px 30px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f8fafc; border:1px solid #cbd5e1; border-left:4px solid #0284c7; border-radius:10px;">
                <tr>
                  <td width="38%" style="padding:12px 16px; font-size:13px; font-weight:600; color:#475569; border-bottom:1px solid #e2e8f0;">Staff ID</td>
                  <td width="62%" align="right" style="padding:12px 16px; border-bottom:1px solid #e2e8f0;">
                    <span style="font-family:Consolas,monospace; font-size:13px; font-weight:700; color:#0369a1; background:#e0f2fe; padding:3px 9px; border-radius:5px;">{{ $staffId }}</span>
                  </td>
                </tr>
                <tr>
                  <td width="38%" style="padding:12px 16px; font-size:13px; font-weight:600; color:#475569; border-bottom:1px solid #e2e8f0;">Official Staff Email</td>
                  <td width="62%" align="right" style="padding:12px 16px; border-bottom:1px solid #e2e8f0;">
                    <a href="mailto:{{ $institutionalEmail }}" style="color:#0f172a !important; text-decoration:none !important; font-family:Consolas,monospace; font-size:13px; font-weight:700;">
                      <span style="color:#0f172a; text-decoration:none;">{{ $institutionalEmail }}</span>
                    </a>
                  </td>
                </tr>
                <tr>
                  <td width="38%" style="padding:12px 16px; font-size:13px; font-weight:600; color:#475569;">Temporary Password</td>
                  <td width="62%" align="right" style="padding:12px 16px;">
                    <span style="font-family:Consolas,monospace; font-size:14px; font-weight:800; color:#92400e; background:#fef3c7; border:1px solid #fcd34d; padding:3px 10px; border-radius:5px;">{{ $tempPassword }}</span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td align="center" style="padding:0 30px 28px 30px;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td align="center" bgcolor="#0284c7" style="border-radius:8px; background-color:#0284c7;">
                    <a href="{{ $loginUrl }}" target="_blank" style="display:inline-block; padding:12px 24px; font-size:14px; font-weight:700; color:#ffffff !important; text-decoration:none !important; border-radius:8px;">
                      <span style="color:#ffffff; text-decoration:none;">Sign In to Staff Workspace &rarr;</span>
                    </a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 30px; text-align:center; font-size:12px; color:#64748b;">
              SmartEdge Tech Academy &middot; Paynesville Main Campus, Liberia
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
