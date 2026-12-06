<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('title', 'Error') — SmartEdge Tech Academy</title>
  <link rel="icon" href="{{ asset('assets/images/smartedge-logo.png') }}">
  <style>
    :root {
      color-scheme: light;
      --navy: #061c39;
      --navy-soft: #0b2a52;
      --sky: #38bdf8;
      --orange: #f2912b;
      --ink: #0f172a;
      --muted: #64748b;
      --line: #dbe3ee;
      --surface: #ffffff;
      --canvas: #eef4fb;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 32px 20px;
      font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
      color: var(--ink);
      background:
        radial-gradient(circle at 15% 10%, rgba(56, 189, 248, 0.18), transparent 42%),
        radial-gradient(circle at 85% 90%, rgba(242, 145, 43, 0.16), transparent 40%),
        var(--canvas);
    }

    .error-shell {
      width: 100%;
      max-width: 560px;
    }

    .brand {
      display: inline-flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 22px;
      color: var(--navy);
      font-size: 15px;
      font-weight: 800;
      text-decoration: none;
      letter-spacing: -0.01em;
    }

    .brand img {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: #fff;
      padding: 4px;
      box-shadow: 0 6px 18px rgba(6, 28, 57, 0.12);
    }

    .error-card {
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: 18px;
      padding: 40px 36px 34px;
      box-shadow: 0 24px 60px rgba(6, 28, 57, 0.12);
      overflow: hidden;
      position: relative;
    }

    .error-card::before {
      content: "";
      position: absolute;
      inset: 0 0 auto 0;
      height: 5px;
      background: linear-gradient(90deg, var(--orange), var(--sky));
    }

    .eyebrow {
      margin: 0 0 10px;
      color: var(--muted);
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.12em;
      text-transform: uppercase;
    }

    .code {
      margin: 0;
      color: var(--navy);
      font-family: "JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, monospace;
      font-size: clamp(52px, 12vw, 78px);
      font-weight: 800;
      line-height: 1;
      letter-spacing: -0.04em;
    }

    .title {
      margin: 14px 0 10px;
      color: var(--ink);
      font-size: clamp(22px, 4vw, 28px);
      font-weight: 800;
      letter-spacing: -0.02em;
    }

    .message {
      margin: 0 0 28px;
      color: var(--muted);
      font-size: 15px;
      line-height: 1.65;
      max-width: 44ch;
    }

    .actions {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 44px;
      padding: 11px 20px;
      border-radius: 10px;
      font-size: 14px;
      font-weight: 700;
      text-decoration: none;
      transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .btn:hover { transform: translateY(-1px); }

    .btn.primary {
      color: #fff;
      background: var(--navy);
      box-shadow: 0 10px 22px rgba(6, 28, 57, 0.18);
    }

    .btn.ghost {
      color: var(--navy);
      background: #fff;
      border: 1px solid var(--line);
    }

    .help {
      margin: 26px 0 0;
      padding-top: 18px;
      border-top: 1px solid var(--line);
      color: var(--muted);
      font-size: 12.5px;
      line-height: 1.6;
    }

    .help a { color: var(--navy-soft); font-weight: 700; }

    @media (max-width: 480px) {
      .error-card { padding: 32px 24px 26px; }
      .actions { flex-direction: column; }
      .btn { width: 100%; }
    }
  </style>
</head>
<body>
  <main class="error-shell">
    <a class="brand" href="{{ url('/') }}">
      <img src="{{ asset('assets/images/smartedge-logo.png') }}" alt="SmartEdge Tech Academy">
      <span>SmartEdge Tech Academy</span>
    </a>

    <section class="error-card" role="alert">
      <p class="eyebrow">@yield('eyebrow', 'System Notice')</p>
      <p class="code">@yield('code', 'Error')</p>
      <h1 class="title">@yield('title', 'Something went wrong')</h1>
      <p class="message">@yield('message', 'We could not complete that request. Please try again.')</p>

      <div class="actions">
        <a class="btn primary" href="{{ url('/') }}">Return to homepage</a>
        <a class="btn ghost" href="{{ url('/login') }}">Sign in</a>
      </div>

      <p class="help">
        Still need help? Contact
        <a href="mailto:helpdesk@smartedgetech-academy.net">helpdesk@smartedgetech-academy.net</a>
        and include the page you were trying to reach.
      </p>
    </section>
  </main>
</body>
</html>
