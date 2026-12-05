@extends('layouts.dashboard')

@section('content')
  <div class="max-w-6xl mx-auto space-y-6">

    <!-- Public Link & Notification Bar -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 sm:p-5">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1">
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Public Volunteer Form:</span>
            @if (! empty($pinProtectionEnabled))
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-800">
                PIN Auto-Unlock
              </span>
            @endif
            <code id="publicUrlText" class="text-xs bg-slate-100 text-slate-800 px-2.5 py-1 rounded-md border border-slate-200 font-mono">
              {{ $publicLogbookUrl }}
            </code>
          </div>
          <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <span class="font-semibold text-slate-600">Issue Alerts:</span>
            <span class="{{ $mailerConfigured ? 'text-emerald-700 font-medium' : 'text-amber-700 font-medium' }}">
              {{ $transportSummary }}
            </span>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
          <button type="button" onclick="copyPublicUrl(this)"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer">
            <span>Copy Volunteer Link</span>
          </button>
          <a href="{{ route('logbook.index') }}" target="_blank" rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-xs font-semibold text-white transition">
            <span>Open Public Logbook</span>
            <span>&nearr;</span>
          </a>
          @if ($mailerConfigured)
            <form method="POST" action="{{ route('admin.logbook.test-email') }}" class="inline">
              @csrf
              @include('admin.logbook._filter-hidden-inputs')
              <button type="submit"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-blue-200 bg-blue-50 hover:bg-blue-100 text-xs font-semibold text-blue-700 transition cursor-pointer">
                <span>Send Test Email</span>
              </button>
            </form>
          @endif
        </div>
      </div>

      <!-- Pre-filled Deep Links for QR Codes & Booth Bookmarks -->
      <details class="mt-4 pt-3.5 border-t border-slate-100">
        <summary class="text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer select-none">
          Pre-filled Location &amp; Role Links (for QR codes &amp; booth bookmarks)
        </summary>

        <p class="text-xs text-slate-500 mt-2">
          Copy any location link below to pre-select that room, or choose a specific role link to pre-fill both location and role.@if (! empty($pinProtectionEnabled)) Every copied link automatically includes the <code class="font-mono text-slate-700">?pin=</code> auto-unlock code.@endif
        </p>

        <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-4">
          @foreach ($deepLinkGroups as $group)
            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3.5 flex flex-col gap-3">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold border {{ $group['badge_classes'] }}">
                    {{ $group['label'] }}
                  </span>
                  <p class="text-[11px] text-slate-500 mt-1">{{ $group['description'] }}</p>
                </div>
              </div>

              <!-- Location-only link -->
              <div class="rounded-lg bg-white border border-slate-200 p-2.5 space-y-2">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Location Only</span>
                  <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button"
                      data-copy-url="{{ $group['url'] }}"
                      onclick="copyDeepLink(this)"
                      class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700 transition cursor-pointer">
                      <span>Copy</span>
                    </button>
                    <a href="{{ $group['open_url'] }}" target="_blank" rel="noopener noreferrer"
                      title="Open {{ $group['label'] }} form"
                      class="px-2 py-1 rounded border border-slate-200 bg-slate-50 hover:bg-slate-100 text-[11px] font-semibold text-slate-600 transition">
                      &nearr;
                    </a>
                  </div>
                </div>
                <code class="block text-[11px] text-slate-600 font-mono truncate" title="{{ $group['url'] }}">
                  {{ $group['path'] }}
                </code>
              </div>

              <!-- Role-specific links -->
              <div class="space-y-1.5">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-0.5">Location + Role</div>
                <div class="divide-y divide-slate-200/70 rounded-lg border border-slate-200 bg-white overflow-hidden">
                  @foreach ($group['roles'] as $roleLink)
                    <div class="px-2.5 py-2 flex items-center justify-between gap-2">
                      <div class="min-w-0">
                        <div class="text-xs font-semibold text-slate-800 truncate">{{ $roleLink['label'] }}</div>
                        <code class="block text-[10px] text-slate-400 font-mono truncate" title="{{ $roleLink['url'] }}">
                          {{ $roleLink['path'] }}
                        </code>
                      </div>
                      <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                          data-copy-url="{{ $roleLink['url'] }}"
                          onclick="copyDeepLink(this)"
                          class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700 transition cursor-pointer">
                          <span>Copy</span>
                        </button>
                        <a href="{{ $roleLink['open_url'] }}" target="_blank" rel="noopener noreferrer"
                          title="Open {{ $group['label'] }} — {{ $roleLink['label'] }} form"
                          class="px-2 py-1 rounded border border-slate-200 bg-slate-50 hover:bg-slate-100 text-[11px] font-semibold text-slate-600 transition">
                          &nearr;
                        </a>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
          @endforeach
        </div>
      </details>
    </div>

    @if (session('status'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-900 p-4 rounded-r-xl shadow-sm flex items-center justify-between text-sm">
        <span>{{ session('status') }}</span>
        <a href="{{ route('admin.logbook.index', $filterParams) }}" class="font-bold text-emerald-700 hover:text-emerald-900 px-2">&times;</a>
      </div>
    @endif

    @if (session('error') || $dbLoadError !== '')
      <div class="bg-red-50 border-l-4 border-red-500 text-red-900 p-4 rounded-r-xl shadow-sm text-sm">
        {{ session('error') ?: $dbLoadError }}
      </div>
    @endif

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <a href="{{ route('admin.logbook.index', ['tab' => 'issues', 'status' => 'open']) }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-amber-300 transition block">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Open Issues</div>
        <div class="mt-2 flex items-baseline gap-2">
          <span class="text-2xl font-extrabold text-amber-600">{{ $stats['open_count'] }}</span>
          @if ($stats['urgent_active_count'] > 0)
            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700">
              {{ $stats['urgent_active_count'] }} Urgent
            </span>
          @endif
        </div>
      </a>

      <a href="{{ route('admin.logbook.index', ['tab' => 'issues', 'status' => 'in_progress']) }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-blue-300 transition block">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">In Progress</div>
        <div class="mt-2 text-2xl font-extrabold text-blue-600">{{ $stats['in_progress_count'] }}</div>
      </a>

      <a href="{{ route('admin.logbook.index', ['tab' => 'issues', 'status' => 'resolved']) }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-emerald-300 transition block">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Resolved</div>
        <div class="mt-2 text-2xl font-extrabold text-emerald-600">{{ $stats['resolved_count'] }}</div>
      </a>

      <a href="{{ route('admin.logbook.index', ['tab' => 'logs']) }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-slate-300 transition block">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Last 30 Days</div>
        <div class="mt-2 flex items-baseline gap-2">
          <span class="text-2xl font-extrabold text-slate-800">{{ $stats['good_last_30'] + $stats['bad_last_30'] }}</span>
          <span class="text-xs text-slate-500">
            ({{ $stats['good_last_30'] }} good / {{ $stats['bad_last_30'] }} rough)
          </span>
        </div>
      </a>
    </div>

    <!-- Tabs & Filters -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
      <div class="border-b border-slate-200 px-4 sm:px-6 flex flex-wrap items-center justify-between gap-4 bg-slate-50/60">
        <div class="flex space-x-6">
          <a href="{{ route('admin.logbook.index', ['tab' => 'issues', 'status' => 'active']) }}"
            class="py-3.5 text-sm font-bold border-b-2 transition {{ $tab === 'issues' ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            Issue Tracker
            <span class="ml-1.5 px-2 py-0.5 rounded-full text-[11px] {{ $activeTotal > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600' }}">
              {{ $activeTotal }}
            </span>
          </a>
          <a href="{{ route('admin.logbook.index', ['tab' => 'logs']) }}"
            class="py-3.5 text-sm font-bold border-b-2 transition {{ $tab === 'logs' ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            All Logs
            <span class="ml-1.5 px-2 py-0.5 rounded-full text-[11px] bg-slate-200 text-slate-600">
              {{ $stats['total_logs'] }}
            </span>
          </a>
        </div>
      </div>

      <form method="GET" action="{{ route('admin.logbook.index') }}" class="p-4 sm:p-5 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 bg-white">
        <input type="hidden" name="tab" value="{{ $tab }}">

        @if ($tab === 'issues')
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Issue Status</label>
            <select name="status" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
              <option value="active" @selected($filterStatus === 'active')>Active (Open &amp; In Progress)</option>
              <option value="open" @selected($filterStatus === 'open')>Open Only</option>
              <option value="in_progress" @selected($filterStatus === 'in_progress')>In Progress Only</option>
              <option value="resolved" @selected($filterStatus === 'resolved')>Resolved</option>
              <option value="dismissed" @selected($filterStatus === 'dismissed')>Dismissed</option>
              <option value="all" @selected($filterStatus === 'all')>All Issues</option>
            </select>
          </div>
        @else
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Outcome</label>
            <select name="outcome" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
              <option value="">All Outcomes</option>
              <option value="good" @selected($filterOutcome === 'good')>Went Well</option>
              <option value="bad" @selected($filterOutcome === 'bad')>Had Issues</option>
            </select>
          </div>
        @endif

        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Location</label>
          <select name="service" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
            <option value="">All Locations</option>
            @foreach ($services as $sKey => $svc)
              <option value="{{ $sKey }}" @selected($filterService === $sKey)>
                {{ $svc['short_label'] }}
              </option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Role</label>
          <select name="post" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
            <option value="">All Roles</option>
            @foreach ($allPosts as $pKey => $pLabel)
              <option value="{{ $pKey }}" @selected($filterPost === $pKey)>
                {{ $pLabel }}
              </option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Search</label>
          <input type="text" name="q" value="{{ $filterSearch }}" placeholder="Name, note, keyword..."
            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
        </div>

        <div class="flex items-end gap-2">
          <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs py-2 px-3 rounded-lg transition cursor-pointer">
            Filter
          </button>
          <a href="{{ route('admin.logbook.index', ['tab' => $tab]) }}" class="px-3 py-2 border border-slate-300 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
            Reset
          </a>
        </div>
      </form>

      <!-- Results -->
      <div class="p-4 sm:p-6">
        @if ($rows->isEmpty())
          <div class="text-center py-12 text-slate-500">
            <p class="text-sm font-semibold text-slate-700">No matching {{ $tab === 'issues' ? 'issues' : 'log entries' }} found.</p>
            <p class="text-xs text-slate-400 mt-1">Try adjusting your filters or check the other tab.</p>
          </div>
        @elseif ($tab === 'issues')
          <div class="space-y-4">
            @foreach ($rows as $row)
              @php
                $status = $row->issue_status ?? 'open';
                $severity = $row->severity ?? 'normal';
                $isHighlighted = ($highlightId === $row->id);
              @endphp
              <div class="rounded-xl border {{ $isHighlighted ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200' }} bg-white p-4 sm:p-5 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                  <div class="space-y-2 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                      <a href="{{ route('admin.logbook.show', ['techLog' => $row->id, 'from' => 'issues']) }}" class="text-xs font-mono font-bold text-slate-400 hover:text-blue-600 transition">#{{ $row->id }}</a>
                      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $row->status_badge_classes }}">
                        {{ $row->status_label }}
                      </span>
                      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $row->severity_badge_classes }}">
                        {{ $row->severity_label }}
                      </span>
                      <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold border {{ $row->service_badge_classes }}">
                        {{ $row->service_label }}
                      </span>
                      <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-700">
                        {{ $row->post_label }}
                      </span>
                    </div>

                    <h3 class="text-base font-bold text-slate-900">
                      <a href="{{ route('admin.logbook.show', ['techLog' => $row->id, 'from' => 'issues']) }}" class="hover:text-blue-700 transition">
                        {{ $row->issue_summary ?: 'Reported Issue' }}
                      </a>
                    </h3>

                    <p class="text-sm text-slate-700 whitespace-pre-line bg-slate-50 rounded-lg p-3 border border-slate-100">{{ $row->notes }}</p>

                    @if (filled($row->admin_notes))
                      <a href="{{ route('admin.logbook.show', ['techLog' => $row->id, 'from' => 'issues']) }}"
                        class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-lg bg-blue-50/80 hover:bg-blue-100/80 border border-blue-200/70 text-xs text-blue-900 transition">
                        <span class="inline-flex flex-wrap items-center gap-2">
                          <span class="font-bold text-blue-800">Resolution notes available</span>
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide {{ $row->show_admin_notes_public ? 'bg-blue-100 text-blue-800' : 'bg-white/80 text-slate-600 border border-blue-200/70' }}">
                            {{ $row->show_admin_notes_public ? 'Public' : 'Internal Only' }}
                          </span>
                        </span>
                        <span class="font-semibold text-blue-700 shrink-0">View full note &rarr;</span>
                      </a>
                    @endif

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                      <span>Date: <strong class="text-slate-700">{{ $row->service_date->format('D, M j, Y') }}</strong></span>
                      <span>Reported by: <strong class="text-slate-700">{{ $row->volunteer_name }}</strong></span>
                      <span>Outcome: <strong class="{{ $row->outcome_meta['text_class'] }}">{{ $row->outcome_meta['plain_label'] }}</strong></span>
                      @if ($row->notified_at)
                        <span class="text-emerald-700">Alert emailed {{ $row->notified_at->format('M j, g:i a') }}</span>
                      @elseif ($row->notification_error)
                        <span class="text-rose-600" title="{{ $row->notification_error }}">Email failed: {{ $row->notification_error }}</span>
                      @endif
                      @if ($row->resolved_at)
                        <span class="text-emerald-700">Closed {{ $row->resolved_at->format('M j, Y g:i a') }}</span>
                      @endif
                    </div>
                  </div>

                  <!-- Quick Status Actions -->
                  <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('admin.logbook.show', ['techLog' => $row->id, 'from' => 'issues']) }}"
                      class="px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold transition">
                      View
                    </a>

                    @if ($status !== 'in_progress')
                      <form method="POST" action="{{ route('admin.logbook.status', $row) }}">
                        @csrf
                        @method('PATCH')
                        @include('admin.logbook._filter-hidden-inputs')
                        <input type="hidden" name="new_status" value="in_progress">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition cursor-pointer">
                          Mark In Progress
                        </button>
                      </form>
                    @endif

                    @if ($status !== 'resolved')
                      <form method="POST" action="{{ route('admin.logbook.status', $row) }}">
                        @csrf
                        @method('PATCH')
                        @include('admin.logbook._filter-hidden-inputs')
                        <input type="hidden" name="new_status" value="resolved">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition cursor-pointer">
                          Mark Resolved
                        </button>
                      </form>
                    @else
                      <form method="POST" action="{{ route('admin.logbook.status', $row) }}">
                        @csrf
                        @method('PATCH')
                        @include('admin.logbook._filter-hidden-inputs')
                        <input type="hidden" name="new_status" value="open">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition cursor-pointer">
                          Reopen
                        </button>
                      </form>
                    @endif
                  </div>
                </div>

                <!-- Detailed Management Form -->
                <details class="mt-4 pt-3 border-t border-slate-100" @if ($isHighlighted) open @endif>
                  <summary class="text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer select-none">
                    Edit Status, Priority &amp; Resolution Notes
                  </summary>

                  <form method="POST" action="{{ route('admin.logbook.update', $row) }}" class="mt-3 grid grid-cols-1 md:grid-cols-4 gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200/70">
                    @csrf
                    @method('PATCH')
                    @include('admin.logbook._filter-hidden-inputs')

                    <div>
                      <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status</label>
                      <select name="issue_status" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                        @foreach ($issueStatuses as $stKey => $stLabel)
                          <option value="{{ $stKey }}" @selected($status === $stKey)>{{ $stLabel }}</option>
                        @endforeach
                      </select>
                    </div>

                    <div>
                      <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Priority</label>
                      <select name="severity" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                        @foreach ($severities as $svKey => $svLabel)
                          <option value="{{ $svKey }}" @selected($severity === $svKey)>{{ $svLabel }}</option>
                        @endforeach
                      </select>
                    </div>

                    <div class="md:col-span-2">
                      <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Issue Summary</label>
                      <input type="text" name="issue_summary" maxlength="255" value="{{ $row->issue_summary }}"
                        class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                    </div>

                    <div class="md:col-span-4">
                      @include('admin.logbook._markdown-editor', [
                        'value' => $row->admin_notes,
                        'rows' => 4,
                      ])
                    </div>

                    <div class="md:col-span-4 flex flex-wrap items-center justify-between gap-3">
                      <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="show_admin_notes_public" value="1"
                          @checked($row->show_admin_notes_public)
                          class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Show this note to volunteers on the public logbook while issue is active</span>
                      </label>

                      <button type="submit" class="px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold transition cursor-pointer">
                        Save Changes
                      </button>
                    </div>
                  </form>

                  <form method="POST" action="{{ route('admin.logbook.destroy', $row) }}" onsubmit="return confirm('Permanently delete this entry?');" class="mt-2 text-right">
                    @csrf
                    @method('DELETE')
                    @include('admin.logbook._filter-hidden-inputs')
                    <button type="submit" class="text-[11px] font-semibold text-slate-400 hover:text-red-600 transition cursor-pointer">
                      Delete Entry
                    </button>
                  </form>
                </details>
              </div>
            @endforeach
          </div>
        @else
          <!-- All Service Logs Tab -->
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm text-left">
              <thead class="bg-slate-50 text-slate-400 font-bold text-[10px] uppercase tracking-widest">
                <tr>
                  <th class="px-4 py-3">Date / Location</th>
                  <th class="px-4 py-3">Role / Logged by</th>
                  <th class="px-4 py-3">Outcome</th>
                  <th class="px-4 py-3">Notes</th>
                  <th class="px-4 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 bg-white">
                @foreach ($rows as $row)
                  <tr class="hover:bg-slate-50/70 transition-colors align-top">
                    <td class="px-4 py-3.5 whitespace-nowrap">
                      <div class="font-bold text-slate-900 text-xs">{{ $row->service_date->format('M j, Y') }}</div>
                      <div class="text-[11px] text-slate-500 mt-0.5">{{ $row->service_short_label }}</div>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                      <div class="font-semibold text-slate-800 text-xs">{{ $row->post_label }}</div>
                      <div class="text-[11px] text-slate-500 mt-0.5">{{ $row->volunteer_name }}</div>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $row->outcome_meta['badge_classes'] }}">
                        {{ $row->outcome_meta['label'] }}
                      </span>

                      @if ($row->is_issue)
                        <div class="mt-1">
                          <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $row->status_badge_classes }}">
                            Issue: {{ $row->status_label }}
                          </span>
                        </div>
                      @endif
                    </td>
                    <td class="px-4 py-3.5 text-xs text-slate-700 max-w-md whitespace-pre-line">{{ $row->notes }}</td>
                    <td class="px-4 py-3.5 whitespace-nowrap text-right space-x-2">
                      @if (! $row->is_issue)
                        <form method="POST" action="{{ route('admin.logbook.promote', $row) }}" class="inline">
                          @csrf
                          <button type="submit" class="px-2.5 py-1 rounded bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200 text-xs font-semibold cursor-pointer">
                            Flag as Issue
                          </button>
                        </form>
                      @endif

                      <a href="{{ route('admin.logbook.show', ['techLog' => $row->id, 'from' => 'logs']) }}"
                        class="inline-block px-2.5 py-1 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold">
                        View
                      </a>

                      <form method="POST" action="{{ route('admin.logbook.destroy', $row) }}" class="inline" onsubmit="return confirm('Delete this log entry?');">
                        @csrf
                        @method('DELETE')
                        @include('admin.logbook._filter-hidden-inputs')
                        <button type="submit" class="px-2 py-1 text-slate-400 hover:text-red-600 text-xs font-semibold cursor-pointer">
                          Delete
                        </button>
                      </form>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    function copyWithFeedback(buttonEl, urlText) {
      window.copyTextToClipboard(urlText, () => {
        const span = buttonEl.querySelector('span');
        const original = span.textContent;
        span.textContent = 'Copied!';
        buttonEl.classList.add('border-emerald-400', 'text-emerald-700', 'bg-emerald-50');
        setTimeout(() => {
          span.textContent = original;
          buttonEl.classList.remove('border-emerald-400', 'text-emerald-700', 'bg-emerald-50');
        }, 2000);
      });
    }

    function copyPublicUrl(buttonEl) {
      const urlText = document.getElementById('publicUrlText').textContent.trim();
      copyWithFeedback(buttonEl, urlText);
    }

    function copyDeepLink(buttonEl) {
      const urlText = buttonEl.dataset.copyUrl;
      if (urlText) {
        copyWithFeedback(buttonEl, urlText);
      }
    }
  </script>
@endpush
