FPCA Tech Team Logbook — New Tech Issue Flagged (#{{ $log->id }})

Severity: {{ $severityLabel }}
Summary: {{ $log->issue_summary ?: 'Flagged Issue' }}

Location: {{ $log->service_label }}
Date: {{ $dateFormatted }}
Role: {{ $log->post_label }}
Reported By: {{ $log->volunteer_name }}
Outcome: {{ $outcomeLabel }}

Volunteer Notes:
{{ $log->notes }}

Manage Issue in Toolbox:
{{ $trackerUrl }}
