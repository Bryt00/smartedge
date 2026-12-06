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
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Password Reset Request — SmartEdge Tech Academy</title>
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
                    <div style="font-size:11px; text-transform:uppercase; letter-spacing:0.08em; color:#38bdf8; font-weight:800;">Identity &amp; Access Security</div>
                    <div style="font-size:17px; font-weight:800; color:#ffffff; margin-top:2px;">SmartEdge Tech Academy</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <p style="margin:0 0 12px 0; font-size:15px; color:#0f172a;">Hello <strong>{{ $user->full_name }}</strong>,</p>
              <p style="margin:0 0 22px 0; font-size:14px; line-height:1.6; color:#334155;">
                We received a request to reset the password for your SmartEdge Tech Academy account
                (<a href="mailto:{{ $user->email }}" style="color:#0f172a !important; text-decoration:none !important; font-weight:700;"><span>{{ $user->email }}</span></a>).
              </p>
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px 0;">
                <tr>
                  <td align="center" bgcolor="#0284c7" style="border-radius:8px; background-color:#0284c7;">
                    <a href="{{ $resetUrl }}" target="_blank" style="display:inline-block; padding:12px 24px; font-size:14px; font-weight:700; color:#ffffff !important; text-decoration:none !important; border-radius:8px;">
                      <span style="color:#ffffff; text-decoration:none;">Reset My Password &rarr;</span>
                    </a>
                  </td>
                </tr>
              </table>
              <p style="margin:0 0 18px 0; font-size:13px; line-height:1.55; color:#475569;">
                This signed link expires in <strong>{{ $expiresInMinutes ?? 60 }} minutes</strong>. If you did not request a password reset, you can safely ignore this email.
              </p>
              <div style="border-top:1px solid #e2e8f0; padding-top:14px; font-size:12px; color:#64748b; word-break:break-all;">
                Direct URL: <a href="{{ $resetUrl }}" style="color:#0284c7;">{{ $resetUrl }}</a>
              </div>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
