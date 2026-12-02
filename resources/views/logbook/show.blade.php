@extends('layouts.logbook', ['logoLinksHome' => true])

@section('title', $entry ? "Log Entry #{$entry->id} — FPCA Tech" : 'Entry Not Found — FPCA Tech')
@section('heading', 'Tech Team Logbook')
@section('subheading', $entry ? "Log Entry #{$entry->id}" : 'Service & Rehearsal Notes')
@section('main-classes', 'space-y-6')

@section('header-actions')
  <a href="{{ route('logbook.history') }}" class="inline-flex items-center gap-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-100 font-semibold px-3 py-1.5 rounded-lg transition">
    <span>Logbook History</span>
  </a>
  <a href="{{ route('logbook.index') }}" class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold px-3.5 py-1.5 rounded-lg transition">
    <span>+ New Log Entry</span>
  </a>
@endsection

@section('content')
  <div class="max-w-3xl mx-auto space-y-5">
    <div>
      <a href="{{ $backUrl }}"
        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition shadow-sm">
        <span>&larr;</span>
        <span>{{ $backLabel }}</span>
      </a>
    </div>

    @if ($loadError)
      <div class="bg-red-50 border border-red-200 text-red-800 rounded-2xl p-6 text-sm">
        Could not load this logbook entry right now. Please try again shortly.
      </div>
    @elseif ($entry === null)
      <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-10 text-center space-y-3">
        <div class="text-3xl">🔍</div>
        <h2 class="text-lg font-bold text-slate-900">Logbook entry not found</h2>
        <p class="text-xs text-slate-500">This entry may have been removed or the link is invalid.</p>
        <div class="pt-2 flex flex-wrap justify-center gap-2.5">
          <a href="{{ route('logbook.index') }}" class="px-4 py-2 rounded-xl bg-gray-900 hover:bg-gray-800 text-white text-xs font-semibold transition">
            Go to Logbook
          </a>
          <a href="{{ route('logbook.history') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
            Browse History
          </a>
        </div>
      </div>
    @else
      <article class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 sm:p-8 space-y-6">
        <div class="border-b border-slate-100 pb-4 space-y-1">
          <div class="text-xs font-mono font-bold text-slate-400">Entry #{{ $entry->id }}</div>
          <h2 class="text-xl sm:text-2xl font-bold text-slate-900 leading-snug">
            {{ $entry->display_title }}
          </h2>
        </div>

        <div>
          <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Notes</div>
          <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line bg-slate-50/80 rounded-xl p-4 sm:p-5 border border-slate-200/70">{{ $entry->notes }}</div>
        </div>

        @if ($entry->rendered_public_admin_notes)
          <div class="p-4 rounded-xl bg-blue-50 border border-blue-100 text-xs sm:text-sm text-blue-900">
            <div class="font-bold mb-1.5">Tech Director Note</div>
            <div class="markdown-content markdown-content--callout leading-relaxed">{{ $entry->rendered_public_admin_notes }}</div>
          </div>
        @endif

        <!-- Structured Meta Information Box -->
        <dl class="bg-slate-50/70 rounded-xl p-4 sm:p-5 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3.5 text-xs">
          <div class="flex items-center justify-between sm:block gap-2">
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Location</dt>
            <dd class="sm:mt-1.5">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $entry->service_badge_classes }}">
                {{ $entry->service_label }}
              </span>
            </dd>
          </div>

          <div class="flex items-center justify-between sm:block gap-2">
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Role</dt>
            <dd class="sm:mt-1.5">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-white border border-slate-200 text-slate-700">
                {{ $entry->post_label }}
              </span>
            </dd>
          </div>

          <div class="flex items-center justify-between sm:block gap-2">
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Outcome</dt>
            <dd class="sm:mt-1.5">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border border-transparent {{ $entry->outcome_meta['badge_classes'] }}">
                {{ $entry->outcome_meta['label'] }}
              </span>
            </dd>
          </div>

          <div class="flex items-center justify-between sm:block gap-2">
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Service / Rehearsal Date</dt>
            <dd class="sm:mt-1.5 font-semibold text-slate-800">
              {{ $entry->service_date->format('D, M j, Y') }}
            </dd>
          </div>

          @if ($entry->is_issue)
            <div class="flex items-center justify-between sm:block gap-2">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Issue Status</dt>
              <dd class="sm:mt-1.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $entry->status_badge_classes }}">
                  {{ $entry->status_label }}
                </span>
              </dd>
            </div>

            <div class="flex items-center justify-between sm:block gap-2">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Priority</dt>
              <dd class="sm:mt-1.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $entry->severity_badge_classes }}">
                  {{ $entry->severity_label }}
                </span>
              </dd>
            </div>
          @endif

          <div class="flex items-center justify-between sm:block gap-2">
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Logged By</dt>
            <dd class="sm:mt-1.5 font-semibold text-slate-800">
              {{ $entry->volunteer_name }}
            </dd>
          </div>

          <div class="flex items-center justify-between sm:block gap-2">
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Submitted</dt>
            <dd class="sm:mt-1.5 text-slate-700">
              {{ $entry->created_at?->format('M j, Y g:i a') }}
            </dd>
          </div>

          @if ($entry->is_issue && $entry->resolved_at)
            <div class="flex items-center justify-between sm:block gap-2 sm:col-span-2">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Closed</dt>
              <dd class="sm:mt-1.5 text-emerald-700 font-medium">
                {{ $entry->resolved_at->format('M j, Y') }}
              </dd>
            </div>
          @endif
        </dl>
      </article>
    @endif
  </div>
@endsection
