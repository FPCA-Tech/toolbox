@extends('layouts.logbook')

@php
  $deepLinkPageTitle = 'Tech Team Logbook — FPCA Tech';
  if ($deepLinkLocation !== null) {
      $locationTitle = \App\Models\TechLog::serviceLabelFor($deepLinkLocation);
      if ($deepLinkRole !== null) {
          $locationTitle .= ' · '.\App\Models\TechLog::postLabelFor($deepLinkLocation, $deepLinkRole);
      }
      $deepLinkPageTitle = $locationTitle.' — Tech Team Logbook';
  }
@endphp

@section('title', $deepLinkPageTitle)
@section('heading', 'Tech Team Logbook')
@section('subheading', 'Service & Rehearsal Notes')

@section('header-actions')
  <a href="{{ route('logbook.history') }}" class="inline-flex items-center gap-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-100 font-semibold px-3 py-1.5 rounded-lg transition">
    <span>Logbook History</span>
    <span>&rarr;</span>
  </a>
@endsection

@section('content')
  @php
    $isIssueOld = (bool) old('is_issue', false);
    $outcomeOld = old('outcome', 'good');
    $severityOld = old('severity', 'normal');
    $serviceDateOld = old('service_date', now()->toDateString());
  @endphp

  @if ($submittedSuccess)
    <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-900 p-4 rounded-r-xl shadow-sm flex items-start justify-between gap-4">
      <div class="flex items-start gap-3">
        <span class="text-xl leading-none">✅</span>
        <div>
          <p class="font-bold text-sm">Thanks! Your logbook entry has been recorded.</p>
          <p class="text-xs text-emerald-800 mt-1">
            {{ $submittedFlagged
              ? 'Your flagged issue was added to the active issue list and sent to the Tech Director.'
              : 'Thank you for serving on the FPCA Tech Team!' }}
          </p>
        </div>
      </div>
      <a href="{{ $resetUrl }}" class="text-emerald-700 hover:text-emerald-900 font-bold text-lg leading-none px-1">&times;</a>
    </div>
  @endif

  @if ($errors->any())
    <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-900 p-4 rounded-r-xl shadow-sm">
      <p class="font-bold text-sm mb-1">Please fix the following before submitting:</p>
      <ul class="list-disc list-inside text-xs space-y-0.5 text-red-800">
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Submission Form -->
    <section class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-slate-200/90 p-5 sm:p-7">
      <div class="border-b border-slate-100 pb-4 mb-5">
        <h2 class="text-lg font-bold text-slate-900">Log a Service or Rehearsal</h2>
        <p class="text-xs text-slate-500 mt-1">No login needed. Pick your location, role, and let us know how everything ran.</p>
        @if ($deepLinkActive && ! $errors->any())
          @php
            $presetParts = [];
            if ($deepLinkLocation !== null) {
                $presetParts[] = \App\Models\TechLog::serviceLabelFor($deepLinkLocation);
            }
            if ($deepLinkRole !== null) {
                $presetParts[] = \App\Models\TechLog::postLabelFor($deepLinkLocation ?? $selectedService, $deepLinkRole);
            }
          @endphp
          <div id="deepLinkBanner" class="mt-3 inline-flex flex-wrap items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50/70 px-3 py-1.5 text-xs text-blue-900">
            <span class="font-semibold">Pre-filled for {{ implode(' · ', $presetParts) }}</span>
            <span class="text-blue-700/80">&bull; You can change this below anytime.</span>
          </div>
        @endif
      </div>

      <form method="POST" action="{{ route('logbook.store') }}" id="logbookForm" class="space-y-6">
        @csrf
        <input type="hidden" name="_form_token" value="{{ $formToken }}">
        <input type="hidden" name="deep_link_location" id="deepLinkLocationInput" value="{{ $deepLinkLocation ?? '' }}">
        <input type="hidden" name="deep_link_role" id="deepLinkRoleInput" value="{{ $deepLinkRole ?? '' }}">

        <!-- Off-screen honeypot field -->
        <div style="position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden;" aria-hidden="true">
          <label for="website">Website</label>
          <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
        </div>

        <!-- 1. Location -->
        <div>
          <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2.5">
            1. Location <span class="text-red-500">*</span>
          </label>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @foreach ($services as $key => $svc)
              <label class="cursor-pointer group">
                <input type="radio" name="service_key" value="{{ $key }}"
                  class="peer sr-only service-radio"
                  @checked($selectedService === $key) required>
                <div class="h-full p-4 rounded-xl border-2 border-slate-200 bg-white peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:border-slate-300 transition-all">
                  <div class="text-sm font-bold text-slate-900 leading-snug">{{ $svc['label'] }}</div>
                  <div class="text-xs text-slate-500 mt-1">{{ $svc['description'] }}</div>
                </div>
              </label>
            @endforeach
          </div>
        </div>

        <!-- 2. Role -->
        <div>
          <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2.5">
            2. Role <span class="text-red-500">*</span>
          </label>
          <div id="techPostContainer" class="flex flex-wrap gap-2.5">
            @foreach ($selectedPosts as $postKey => $postLabel)
              <label class="cursor-pointer">
                <input type="radio" name="tech_post" value="{{ $postKey }}"
                  class="peer sr-only" @checked($selectedPost === $postKey) required>
                <span class="inline-flex items-center px-4 py-2.5 rounded-xl border-2 border-slate-200 bg-white text-sm font-semibold text-slate-700 peer-checked:border-gray-900 peer-checked:bg-gray-900 peer-checked:text-white hover:border-slate-300 transition-all">
                  {{ $postLabel }}
                </span>
              </label>
            @endforeach
          </div>
        </div>

        <!-- 3. Date & Name -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="service_date" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">
              3. Date <span class="text-red-500">*</span>
            </label>
            <input type="date" name="service_date" id="service_date" required
              value="{{ $serviceDateOld }}"
              class="block w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-800 bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">
          </div>

          <div>
            <label for="volunteer_name" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">
              4. Your Name <span class="text-red-500">*</span>
            </label>
            <input type="text" name="volunteer_name" id="volunteer_name" required maxlength="120"
              placeholder="e.g. Alex M."
              value="{{ old('volunteer_name') }}"
              class="block w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-800 bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">
          </div>
        </div>

        <!-- 4. Outcome -->
        <div>
          <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2.5">
            5. How did it go? <span class="text-red-500">*</span>
          </label>
          <div class="grid grid-cols-2 gap-3">
            <label class="cursor-pointer">
              <input type="radio" name="outcome" value="good" class="peer sr-only outcome-radio"
                @checked($outcomeOld === 'good') required>
              <div class="p-3.5 rounded-xl border-2 border-slate-200 bg-white peer-checked:border-emerald-600 peer-checked:bg-emerald-50/70 hover:border-slate-300 transition-all flex items-center gap-3">
                <span class="text-2xl">👍</span>
                <div>
                  <div class="text-sm font-bold text-slate-900">Went Well</div>
                  <div class="text-[11px] text-slate-500">Smooth service / rehearsal</div>
                </div>
              </div>
            </label>

            <label class="cursor-pointer">
              <input type="radio" name="outcome" value="bad" class="peer sr-only outcome-radio"
                @checked($outcomeOld === 'bad') required>
              <div class="p-3.5 rounded-xl border-2 border-slate-200 bg-white peer-checked:border-rose-600 peer-checked:bg-rose-50/70 hover:border-slate-300 transition-all flex items-center gap-3">
                <span class="text-2xl">⚠️</span>
                <div>
                  <div class="text-sm font-bold text-slate-900">Had Issues</div>
                  <div class="text-[11px] text-slate-500">Problems or rough spots</div>
                </div>
              </div>
            </label>
          </div>
        </div>

        <!-- 5. Notes -->
        <div>
          <label for="notes" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">
            6. Notes <span class="text-red-500">*</span>
          </label>
          <textarea name="notes" id="notes" rows="4" required
            placeholder="Share what worked well, anything odd you noticed, mic/ProPresenter/stream notes, or details about an issue..."
            class="block w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm text-slate-800 bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">{{ old('notes') }}</textarea>
        </div>

        <!-- 6. Flag Issue -->
        <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4">
          <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" name="is_issue" id="isIssueCheckbox" value="1"
              @checked($isIssueOld)
              class="mt-0.5 h-4 w-4 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
            <div>
              <span class="text-sm font-bold text-slate-900">🚩 Flag an issue &amp; notify the Tech Director</span>
              <p class="text-xs text-slate-600 mt-0.5">
                Automatically sends an email alert and adds this to the issue tracker for follow-up.
              </p>
            </div>
          </label>

          <div id="issueDetailsGroup" class="mt-4 pt-4 border-t border-amber-200/80 space-y-3 {{ $isIssueOld ? '' : 'hidden' }}">
            <div>
              <label for="issue_summary" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                Short Issue Title <span class="font-normal text-slate-400">(optional)</span>
              </label>
              <input type="text" name="issue_summary" id="issue_summary" maxlength="255"
                placeholder="e.g. Handheld Mic 2 cutting out during sermon"
                value="{{ old('issue_summary') }}"
                class="block w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-amber-500 outline-none">
            </div>

            <div>
              <label for="severity" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                Priority
              </label>
              <select name="severity" id="severity"
                class="block w-full sm:w-80 border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-amber-500 outline-none">
                <option value="low" @selected($severityOld === 'low')>Low (Minor / FYI)</option>
                <option value="normal" @selected($severityOld === 'normal')>Normal (Needs Attention)</option>
                <option value="urgent" @selected($severityOld === 'urgent')>Urgent (Broken / Blocking)</option>
              </select>
            </div>
          </div>
        </div>

        <button type="submit" id="submitBtn"
          class="w-full bg-gray-900 hover:bg-gray-800 text-white font-bold py-3.5 px-5 rounded-xl shadow-sm active:scale-[0.99] transition-all text-sm tracking-wide cursor-pointer">
          {{ $isIssueOld ? 'Submit Log & Flag Issue' : 'Submit Logbook Entry' }}
        </button>
      </form>
    </section>

    <!-- Known Active Issues & Recent Entries -->
    <aside class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-slate-200/90 overflow-hidden">
      <div class="flex border-b border-slate-200 bg-slate-50/70 px-4 sm:px-5 pt-3 gap-4" role="tablist">
        <button type="button" id="tabRecentEntries" role="tab" aria-selected="true"
          onclick="switchAsideTab('recent')"
          class="pb-3 text-xs sm:text-sm font-bold border-b-2 border-blue-600 text-blue-700 flex items-center gap-1.5 cursor-pointer transition">
          <span>Recent Entries</span>
          <span class="px-2 py-0.5 rounded-full text-[11px] bg-slate-200 text-slate-700">
            {{ $recentLogs->count() }}
          </span>
        </button>

        <button type="button" id="tabActiveIssues" role="tab" aria-selected="false"
          onclick="switchAsideTab('issues')"
          class="pb-3 text-xs sm:text-sm font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-1.5 cursor-pointer transition">
          <span>Active Issues</span>
          <span class="px-2 py-0.5 rounded-full text-[11px] {{ $activeIssues->isNotEmpty() ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
            {{ $activeIssues->count() }}
          </span>
        </button>
      </div>

      <div class="p-5 sm:p-6">
        <!-- Panel 1: Active Issues -->
        <div id="panelActiveIssues" class="hidden">
          <p class="text-xs text-slate-500 mb-4">Check here before flagging something already reported.</p>

          @if ($loadIssuesError)
            <div class="bg-red-50 text-red-800 text-xs p-3.5 rounded-xl border border-red-200">
              Could not load current issues right now. You can still submit a new log entry.
            </div>
          @elseif ($activeIssues->isEmpty())
            <div class="text-center py-10 px-4 bg-emerald-50/50 border border-emerald-100 rounded-xl">
              <div class="text-3xl mb-2">✨</div>
              <p class="text-sm font-bold text-emerald-900">All clear!</p>
              <p class="text-xs text-emerald-700 mt-1">There are no open or in-progress tech issues right now.</p>
            </div>
          @else
            <div class="space-y-3 max-h-[620px] overflow-y-auto pr-1">
              @foreach ($activeIssues as $issue)
                <article class="rounded-xl border border-slate-200 p-4 bg-slate-50/40">
                  <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide {{ $issue->status_badge_classes }}">
                        {{ $issue->status_label }}
                      </span>
                      @if ($issue->severity === 'urgent')
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide {{ \App\Models\TechLog::severityBadgeClassesFor('urgent') }}">
                          Urgent
                        </span>
                      @endif
                    </div>

                    <span class="text-[11px] font-mono text-slate-400">
                      {{ $issue->service_date->format('M j, Y') }}
                    </span>
                  </div>

                  <h3 class="text-sm font-bold text-slate-900 leading-snug">
                    {{ $issue->issue_summary ?: 'Reported Tech Issue' }}
                  </h3>

                  <div class="flex flex-wrap items-center gap-1.5 mt-2">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $issue->service_badge_classes }}">
                      {{ $issue->service_short_label }}
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-white border border-slate-200 text-slate-700">
                      {{ $issue->post_label }}
                    </span>
                  </div>

                  <p class="text-xs text-slate-600 mt-2.5 leading-relaxed whitespace-pre-line">{{ $issue->notes }}</p>

                  @if (filled($issue->public_admin_notes))
                    <a href="{{ route('logbook.show', ['techLog' => $issue->id, 'from' => 'index']) }}"
                      class="mt-2.5 flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-blue-50 hover:bg-blue-100/80 border border-blue-100 text-xs text-blue-800 transition">
                      <span class="font-semibold">Tech Director note available</span>
                      <span class="font-bold shrink-0">Read &rarr;</span>
                    </a>
                  @endif

                  <div class="mt-2.5 flex items-center justify-between gap-2 text-[11px] text-slate-400">
                    <span>Logged by <span class="font-semibold text-slate-600">{{ $issue->volunteer_name }}</span></span>
                    <a href="{{ route('logbook.show', ['techLog' => $issue->id, 'from' => 'index']) }}" class="font-semibold text-blue-600 hover:text-blue-800 transition">
                      View Details &rarr;
                    </a>
                  </div>
                </article>
              @endforeach
            </div>
          @endif
        </div>

        <!-- Panel 2: Recent Entries (Last 2 Weeks, up to 25) -->
        <div id="panelRecentEntries">
          <p class="text-xs text-slate-500 mb-4">Showing notes from the last 2 weeks (up to 25 most recent).</p>

          @if ($loadRecentError)
            <div class="bg-red-50 text-red-800 text-xs p-3.5 rounded-xl border border-red-200">
              Could not load recent logbook entries right now.
            </div>
          @elseif ($recentLogs->isEmpty())
            <div class="text-center py-10 px-4 bg-slate-50 border border-slate-200 rounded-xl">
              <p class="text-sm font-bold text-slate-700">No entries in the last 2 weeks</p>
              <p class="text-xs text-slate-500 mt-1">Submitted notes appear here, or check the full logbook history below.</p>
            </div>
          @else
            <div class="space-y-3 max-h-[620px] overflow-y-auto pr-1">
              @foreach ($recentLogs as $entry)
                <article class="rounded-xl border border-slate-200 p-4 bg-slate-50/40">
                  <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $entry->outcome_meta['badge_classes'] }}">
                        {{ $entry->outcome_meta['label'] }}
                      </span>

                      @if ($entry->is_issue)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide {{ $entry->status_badge_classes }}">
                          {{ $entry->status_label }}
                        </span>
                      @endif
                    </div>

                    <span class="text-[11px] font-mono text-slate-400">
                      {{ $entry->service_date->format('M j, Y') }}
                    </span>
                  </div>

                  <div class="flex flex-wrap items-center gap-1.5">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $entry->service_badge_classes }}">
                      {{ $entry->service_short_label }}
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-white border border-slate-200 text-slate-700">
                      {{ $entry->post_label }}
                    </span>
                  </div>

                  <p class="text-xs text-slate-700 mt-2.5 leading-relaxed whitespace-pre-line">{{ $entry->notes }}</p>

                  @if (filled($entry->public_admin_notes))
                    <a href="{{ route('logbook.show', ['techLog' => $entry->id, 'from' => 'index']) }}"
                      class="mt-2.5 flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-blue-50 hover:bg-blue-100/80 border border-blue-100 text-xs text-blue-800 transition">
                      <span class="font-semibold">Tech Director note available</span>
                      <span class="font-bold shrink-0">Read &rarr;</span>
                    </a>
                  @endif

                  <div class="mt-2.5 flex items-center justify-between gap-2 text-[11px] text-slate-400">
                    <span>Logged by <span class="font-semibold text-slate-600">{{ $entry->volunteer_name }}</span></span>
                    <a href="{{ route('logbook.show', ['techLog' => $entry->id, 'from' => 'index']) }}" class="font-semibold text-blue-600 hover:text-blue-800 transition">
                      View Details &rarr;
                    </a>
                  </div>
                </article>
              @endforeach
            </div>
          @endif
        </div>

        <div class="mt-4 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
          <span class="text-slate-400">Looking for older notes?</span>
          <a href="{{ route('logbook.history') }}" class="font-semibold text-blue-600 hover:text-blue-800 transition">
            View Full Logbook History &rarr;
          </a>
        </div>
      </div>
    </aside>

  </div>
@endsection

@push('scripts')
  <script>
    const SERVICES_CONFIG = @json($servicesForJs);
    const LOGBOOK_BASE_PATH = @json($logbookBasePath);
    let activeServiceKey = @json($selectedService);
    let selectedPostValue = @json($selectedPost);
    let userTouchedIssueCheckbox = @json($isIssueOld);

    const techPostContainer = document.getElementById('techPostContainer');
    const deepLinkBanner = document.getElementById('deepLinkBanner');
    const deepLinkLocationInput = document.getElementById('deepLinkLocationInput');
    const deepLinkRoleInput = document.getElementById('deepLinkRoleInput');
    const isIssueCheckbox = document.getElementById('isIssueCheckbox');
    const issueDetailsGroup = document.getElementById('issueDetailsGroup');
    const submitBtn = document.getElementById('submitBtn');
    const tabIssues = document.getElementById('tabActiveIssues');
    const tabRecent = document.getElementById('tabRecentEntries');
    const panelIssues = document.getElementById('panelActiveIssues');
    const panelRecent = document.getElementById('panelRecentEntries');

    function hideDeepLinkBanner() {
      if (deepLinkBanner) {
        deepLinkBanner.classList.add('hidden');
      }
    }

    function syncDeepLinkUrl() {
      const checkedService = document.querySelector('input[name="service_key"]:checked')?.value || '';
      const svc = SERVICES_CONFIG[checkedService];
      if (!svc || !svc.slug) return;

      const checkedPost = techPostContainer.querySelector('input[name="tech_post"]:checked')?.value || '';
      const validPost = (checkedPost && Object.prototype.hasOwnProperty.call(svc.posts, checkedPost)) ? checkedPost : '';

      const nextPath = validPost
        ? `${LOGBOOK_BASE_PATH}/${svc.slug}/${validPost}`
        : `${LOGBOOK_BASE_PATH}/${svc.slug}`;

      const params = new URLSearchParams(window.location.search);
      for (const key of ['location', 'service', 'role', 'post', 'area']) {
        params.delete(key);
      }
      const queryStr = params.toString();
      const nextUrl = queryStr ? `${nextPath}?${queryStr}` : nextPath;

      if (window.history && typeof window.history.replaceState === 'function') {
        window.history.replaceState(null, '', nextUrl);
      }

      const titlePrefix = validPost ? `${svc.label} · ${svc.posts[validPost]}` : svc.label;
      document.title = `${titlePrefix} — Tech Team Logbook`;

      if (deepLinkLocationInput) deepLinkLocationInput.value = checkedService;
      if (deepLinkRoleInput) deepLinkRoleInput.value = validPost;
    }

    function renderPostsForService(serviceKey) {
      const svc = SERVICES_CONFIG[serviceKey];
      if (!svc) return;

      const currentChecked = techPostContainer.querySelector('input[name="tech_post"]:checked');
      if (currentChecked) selectedPostValue = currentChecked.value;

      const frag = document.createDocumentFragment();
      for (const [postKey, postLabel] of Object.entries(svc.posts)) {
        const label = document.createElement('label');
        label.className = 'cursor-pointer';

        const input = document.createElement('input');
        input.type = 'radio';
        input.name = 'tech_post';
        input.value = postKey;
        input.className = 'peer sr-only';
        input.required = true;
        input.checked = (postKey === selectedPostValue);
        input.addEventListener('change', () => {
          selectedPostValue = postKey;
          hideDeepLinkBanner();
          syncDeepLinkUrl();
        });
        input.addEventListener('click', () => {
          if (postKey === selectedPostValue) {
            hideDeepLinkBanner();
            syncDeepLinkUrl();
          }
        });

        const span = document.createElement('span');
        span.className = 'inline-flex items-center px-4 py-2.5 rounded-xl border-2 border-slate-200 bg-white text-sm font-semibold text-slate-700 peer-checked:border-gray-900 peer-checked:bg-gray-900 peer-checked:text-white hover:border-slate-300 transition-all';
        span.textContent = postLabel;

        label.append(input, span);
        frag.appendChild(label);
      }

      techPostContainer.replaceChildren(frag);
    }

    function syncIssueUi() {
      const flagged = isIssueCheckbox.checked;
      issueDetailsGroup.classList.toggle('hidden', !flagged);
      submitBtn.textContent = flagged ? 'Submit Log & Flag Issue' : 'Submit Logbook Entry';
    }

    document.querySelectorAll('.service-radio').forEach((radio) => {
      radio.addEventListener('change', (e) => {
        activeServiceKey = e.target.value;
        hideDeepLinkBanner();
        renderPostsForService(e.target.value);
        syncDeepLinkUrl();
      });
      radio.addEventListener('click', (e) => {
        if (e.target.value === activeServiceKey) {
          hideDeepLinkBanner();
          syncDeepLinkUrl();
        }
      });
    });

    techPostContainer.querySelectorAll('input[name="tech_post"]').forEach((radio) => {
      radio.addEventListener('change', (e) => {
        selectedPostValue = e.target.value;
        hideDeepLinkBanner();
        syncDeepLinkUrl();
      });
      radio.addEventListener('click', (e) => {
        if (e.target.value === selectedPostValue) {
          hideDeepLinkBanner();
          syncDeepLinkUrl();
        }
      });
    });

    document.querySelectorAll('.outcome-radio').forEach((radio) => {
      radio.addEventListener('change', (e) => {
        if (!userTouchedIssueCheckbox) {
          isIssueCheckbox.checked = (e.target.value === 'bad');
          syncIssueUi();
        }
      });
    });

    isIssueCheckbox.addEventListener('change', () => {
      userTouchedIssueCheckbox = true;
      syncIssueUi();
    });

    syncIssueUi();

    function switchAsideTab(which) {
      const isIssues = (which === 'issues');
      panelIssues.classList.toggle('hidden', !isIssues);
      panelRecent.classList.toggle('hidden', isIssues);
      tabIssues.setAttribute('aria-selected', String(isIssues));
      tabRecent.setAttribute('aria-selected', String(!isIssues));

      for (const [tab, active] of [[tabIssues, isIssues], [tabRecent, !isIssues]]) {
        tab.classList.toggle('border-blue-600', active);
        tab.classList.toggle('text-blue-700', active);
        tab.classList.toggle('border-transparent', !active);
        tab.classList.toggle('text-slate-500', !active);
      }
    }
  </script>
@endpush
