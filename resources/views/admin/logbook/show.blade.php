@extends('layouts.dashboard')

@section('content')
  <div class="max-w-4xl mx-auto space-y-6">

    <!-- Top Navigation & Actions -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <a href="{{ $backUrl }}"
        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition shadow-sm">
        <span>&larr;</span>
        <span>{{ $backLabel }}</span>
      </a>

      @if ($entry !== null)
        @php
          $publicEntryShareUrl = $publicEntryUrl ?? route('logbook.show', ['techLog' => $entry->id]);
          $publicEntryOpenUrl = route('logbook.show', ['techLog' => $entry->id]);
        @endphp
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" data-copy-url="{{ $publicEntryShareUrl }}" onclick="copyPublicEntryUrl(this)"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer">
            <span>Copy Public Link</span>
          </button>
          <a href="{{ $publicEntryOpenUrl }}" target="_blank" rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-xs font-semibold text-white transition">
            <span>Open Public View</span>
            <span>&nearr;</span>
          </a>
        </div>
      @endif
    </div>

    @if (session('status'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-900 p-4 rounded-r-xl shadow-sm flex items-center justify-between text-sm">
        <span>{{ session('status') }}</span>
        @if ($entry !== null)
          <a href="{{ route('admin.logbook.show', array_filter(['techLog' => $entry->id, 'from' => $from])) }}" class="font-bold text-emerald-700 hover:text-emerald-900 px-2">&times;</a>
        @endif
      </div>
    @endif

    @if (session('error') || $dbLoadError !== '')
      <div class="bg-red-50 border-l-4 border-red-500 text-red-900 p-4 rounded-r-xl shadow-sm text-sm">
        {{ session('error') ?: $dbLoadError }}
      </div>
    @endif

    @if ($entry === null)
      @if ($dbLoadError === '')
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-10 text-center space-y-3">
          <div class="text-3xl">🔍</div>
          <h2 class="text-lg font-bold text-slate-900">Logbook entry not found</h2>
          <p class="text-xs text-slate-500">This entry may have been deleted or the ID is invalid.</p>
          <div class="pt-2">
            <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-xs font-semibold transition">
              &larr; {{ $backLabel }}
            </a>
          </div>
        </div>
      @endif
    @else
      @php
        $status = $entry->issue_status ?? 'open';
        $severity = $entry->severity ?? 'normal';
      @endphp
      <article class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 sm:p-6 space-y-5">

          <!-- Header & Quick Status Actions -->
          <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 border-b border-slate-100 pb-4">
            <div class="space-y-1">
              <div class="text-xs font-mono font-bold text-slate-400">Entry #{{ $entry->id }}</div>
              <h2 class="text-xl font-bold text-slate-900 leading-snug">
                {{ $entry->is_issue ? ($entry->issue_summary ?: 'Reported Issue') : $entry->display_title }}
              </h2>
            </div>

            @if ($entry->is_issue)
              <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if ($status !== 'in_progress')
                  <form method="POST" action="{{ route('admin.logbook.status', $entry) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="return_to" value="show">
                    <input type="hidden" name="from" value="{{ $from }}">
                    <input type="hidden" name="new_status" value="in_progress">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition cursor-pointer">
                      Mark In Progress
                    </button>
                  </form>
                @endif

                @if ($status !== 'resolved')
                  <form method="POST" action="{{ route('admin.logbook.status', $entry) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="return_to" value="show">
                    <input type="hidden" name="from" value="{{ $from }}">
                    <input type="hidden" name="new_status" value="resolved">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition cursor-pointer">
                      Mark Resolved
                    </button>
                  </form>
                @else
                  <form method="POST" action="{{ route('admin.logbook.status', $entry) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="return_to" value="show">
                    <input type="hidden" name="from" value="{{ $from }}">
                    <input type="hidden" name="new_status" value="open">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition cursor-pointer">
                      Reopen
                    </button>
                  </form>
                @endif
              </div>
            @endif
          </div>

          <!-- Notes -->
          <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Volunteer Notes</div>
            <div class="text-sm text-slate-800 whitespace-pre-line bg-slate-50 rounded-xl p-4 border border-slate-200/70 leading-relaxed">{{ $entry->notes }}</div>
          </div>

          @if ($entry->rendered_admin_notes)
            <div>
              <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Tech Director Notes / Resolution</div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide {{ $entry->show_admin_notes_public ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-600' }}">
                  {{ $entry->show_admin_notes_public ? 'Visible on Public Logbook' : 'Internal Only' }}
                </span>
              </div>
              <div class="markdown-content markdown-content--callout text-sm text-blue-950 bg-blue-50/80 rounded-xl p-4 sm:p-5 border border-blue-200/70 leading-relaxed">{{ $entry->rendered_admin_notes }}</div>
            </div>
          @endif

          <!-- Metadata Grid -->
          <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 bg-slate-50/70 rounded-xl p-4 sm:p-5 border border-slate-200/80 text-xs">
            <div>
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Location</dt>
              <dd class="mt-1.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $entry->service_badge_classes }}">
                  {{ $entry->service_label }}
                </span>
              </dd>
            </div>
            <div>
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Role</dt>
              <dd class="mt-1.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-white border border-slate-200 text-slate-700">
                  {{ $entry->post_label }}
                </span>
              </dd>
            </div>
            <div>
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Outcome</dt>
              <dd class="mt-1.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $entry->outcome_meta['badge_classes'] }}">
                  {{ $entry->outcome_meta['label'] }}
                </span>
              </dd>
            </div>
            @if ($entry->is_issue)
              <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Issue Status</dt>
                <dd class="mt-1.5">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $entry->status_badge_classes }}">
                    {{ $entry->status_label }}
                  </span>
                </dd>
              </div>
              <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Priority</dt>
                <dd class="mt-1.5">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $entry->severity_badge_classes }}">
                    {{ $entry->severity_label }}
                  </span>
                </dd>
              </div>
            @endif
            <div>
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Service / Rehearsal Date</dt>
              <dd class="mt-1.5 font-semibold text-slate-800">{{ $entry->service_date->format('D, M j, Y') }}</dd>
            </div>
            <div>
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Reported By</dt>
              <dd class="mt-1.5 font-semibold text-slate-800">{{ $entry->volunteer_name }}</dd>
            </div>
            <div>
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Logged At</dt>
              <dd class="mt-1.5 text-slate-700">{{ $entry->created_at?->format('M j, Y g:i a') }}</dd>
            </div>
            <div>
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Last Updated</dt>
              <dd class="mt-1.5 text-slate-700">{{ $entry->updated_at?->format('M j, Y g:i a') }}</dd>
            </div>
            @if ($entry->is_issue)
              <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Email Alert</dt>
                <dd class="mt-1.5">
                  @if ($entry->notified_at)
                    <span class="text-emerald-700 font-medium">Emailed {{ $entry->notified_at->format('M j, Y g:i a') }}</span>
                  @elseif ($entry->notification_error)
                    <span class="text-rose-600 font-medium">Failed: {{ $entry->notification_error }}</span>
                  @else
                    <span class="text-slate-500">Not emailed</span>
                  @endif
                </dd>
              </div>
              @if ($entry->resolved_at)
                <div>
                  <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Closed At</dt>
                  <dd class="mt-1.5 text-emerald-700 font-medium">{{ $entry->resolved_at->format('M j, Y g:i a') }}</dd>
                </div>
              @endif
            @endif
          </dl>

        </div>

        <!-- Management Actions Footer -->
        <div class="bg-slate-50 border-t border-slate-200 p-5 sm:p-6 space-y-4">
          @if ($entry->is_issue)
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Issue Management</h3>
            <form method="POST" action="{{ route('admin.logbook.update', $entry) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
              @csrf
              @method('PATCH')
              <input type="hidden" name="return_to" value="show">
              <input type="hidden" name="from" value="{{ $from }}">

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
                <input type="text" name="issue_summary" maxlength="255" value="{{ $entry->issue_summary }}"
                  class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
              </div>

              <div class="md:col-span-4">
                @include('admin.logbook._markdown-editor', [
                  'value' => old('admin_notes', $entry->admin_notes),
                  'rows' => 5,
                ])
              </div>

              <div class="md:col-span-4 flex flex-wrap items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                  <input type="checkbox" name="show_admin_notes_public" value="1"
                    @checked($entry->show_admin_notes_public)
                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                  <span>Show this note to volunteers on the public logbook</span>
                </label>

                <button type="submit" class="px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold transition cursor-pointer">
                  Save Changes
                </button>
              </div>
            </form>
          @else
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
              <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Flag This Entry</h3>
                <p class="text-xs text-slate-500 mt-0.5">Promote this logbook note to an open issue if it needs follow-up.</p>
              </div>

              <form method="POST" action="{{ route('admin.logbook.promote', $entry) }}" class="flex items-center gap-2">
                @csrf
                <input type="hidden" name="return_to" value="show">
                <input type="hidden" name="from" value="{{ $from }}">
                <select name="severity" class="border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                  @foreach ($severities as $svKey => $svLabel)
                    <option value="{{ $svKey }}" @selected($svKey === 'normal')>{{ $svLabel }}</option>
                  @endforeach
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition cursor-pointer">
                  Flag as Issue
                </button>
              </form>
            </div>
          @endif

          <div class="pt-3 border-t border-slate-200/80 flex justify-end">
            <form method="POST" action="{{ route('admin.logbook.destroy', $entry) }}" onsubmit="return confirm('Permanently delete this entry?');">
              @csrf
              @method('DELETE')
              <input type="hidden" name="return_to" value="show">
              <input type="hidden" name="from" value="{{ $from }}">
              <button type="submit" class="text-xs font-semibold text-slate-400 hover:text-red-600 transition cursor-pointer">
                Delete Entry
              </button>
            </form>
          </div>
        </div>
      </article>
    @endif

  </div>
@endsection

@push('scripts')
  <script>
    function copyPublicEntryUrl(buttonEl) {
      const urlText = buttonEl.dataset.copyUrl || '';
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
  </script>
@endpush
