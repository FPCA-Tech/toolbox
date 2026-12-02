<!DOCTYPE html>
<html lang="en">
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f8fafc; color:#0f172a; padding:24px; margin:0;">
  <div style="max-width:600px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden;">
    <div style="background:#111827; color:#ffffff; padding:18px 24px;">
      <div style="font-size:11px; text-transform:uppercase; letter-spacing:0.08em; color:#94a3b8; font-weight:700;">FPCA Tech Team Logbook</div>
      <h1 style="margin:4px 0 0 0; font-size:18px; font-weight:700;">New Tech Issue Flagged (#{{ $log->id }})</h1>
    </div>
    <div style="padding:24px;">
      <div style="margin-bottom:16px;">
        <span style="display:inline-block; background:{{ $badgeBg }}; color:{{ $badgeFg }}; font-size:11px; font-weight:700; padding:4px 10px; border-radius:999px; letter-spacing:0.04em;">
          SEVERITY: {{ $severityLabel }}
        </span>
      </div>

      <h2 style="margin:0 0 16px 0; font-size:16px; color:#0f172a;">{{ $log->issue_summary ?: 'Flagged Issue' }}</h2>

      <table style="width:100%; border-collapse:collapse; font-size:13px; margin-bottom:18px;">
        <tr>
          <td style="padding:6px 0; color:#64748b; width:130px; font-weight:600;">Location:</td>
          <td style="padding:6px 0; color:#0f172a; font-weight:600;">{{ $log->service_label }}</td>
        </tr>
        <tr>
          <td style="padding:6px 0; color:#64748b; font-weight:600;">Date:</td>
          <td style="padding:6px 0; color:#0f172a;">{{ $dateFormatted }}</td>
        </tr>
        <tr>
          <td style="padding:6px 0; color:#64748b; font-weight:600;">Role:</td>
          <td style="padding:6px 0; color:#0f172a; font-weight:600;">{{ $log->post_label }}</td>
        </tr>
        <tr>
          <td style="padding:6px 0; color:#64748b; font-weight:600;">Reported By:</td>
          <td style="padding:6px 0; color:#0f172a;">{{ $log->volunteer_name }}</td>
        </tr>
        <tr>
          <td style="padding:6px 0; color:#64748b; font-weight:600;">Outcome:</td>
          <td style="padding:6px 0; color:#0f172a;">{{ $outcomeLabel }}</td>
        </tr>
      </table>

      <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin-bottom:20px;">
        <div style="font-size:11px; text-transform:uppercase; letter-spacing:0.05em; color:#64748b; font-weight:700; margin-bottom:6px;">Volunteer Notes</div>
        <div style="font-size:14px; line-height:1.5; color:#1e293b;">{!! nl2br(e($log->notes)) !!}</div>
      </div>

      <a href="{{ $trackerUrl }}" style="display:inline-block; background:#2563eb; color:#ffffff; text-decoration:none; font-weight:600; font-size:14px; padding:10px 18px; border-radius:8px;">
        Manage Issue in Toolbox &rarr;
      </a>
    </div>
  </div>
</body>
</html>
