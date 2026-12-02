@extends('layouts.logbook', ['logoLinksHome' => true])

@section('title', 'Logbook History — FPCA Tech')
@section('heading', 'Tech Team Logbook History')
@section('subheading', 'Read-only archive of service & rehearsal notes')
@section('main-classes', 'space-y-6')

@section('header-actions')
  <a href="{{ route('logbook.index') }}" class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold px-3.5 py-1.5 rounded-lg transition">
    <span>+ New Log Entry</span>
  </a>
@endsection

@section('content')
  <!-- Filter Bar -->
  <form method="GET" action="{{ route('logbook.history') }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
    <div>
      <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Location</label>
      <select name="location" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
        <option value="">All Locations</option>
        @foreach ($services as $sKey => $svc)
          <option value="{{ $sKey }}" @selected($filterLocation === $sKey)>
            {{ $svc['label'] }}
          </option>
        @endforeach
      </select>
    </div>

    <div>
      <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Role</label>
      <select name="role" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
        <option value="">All Roles</option>
        @foreach ($allPosts as $pKey => $pLabel)
          <option value="{{ $pKey }}" @selected($filterRole === $pKey)>
            {{ $pLabel }}
          </option>
        @endforeach
      </select>
    </div>

    <div>
      <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Outcome</label>
      <select name="outcome" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
        <option value="">All Outcomes</option>
        <option value="good" @selected($filterOutcome === 'good')>Went Well</option>
        <option value="bad" @selected($filterOutcome === 'bad')>Had Issues</option>
      </select>
    </div>

    <div>
      <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Type</label>
      <select name="issues" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
        <option value="">All Entries</option>
        <option value="1" @selected($filterOnlyIssues)>Flagged Issues Only</option>
      </select>
    </div>

    <div>
      <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Search</label>
      <input type="text" name="q" value="{{ $filterSearch }}" placeholder="Name, note, keyword..."
        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
    </div>

    <div class="flex items-end gap-2">
      <button type="submit" class="flex-1 bg-gray-900 hover:bg-gray-800 text-white font-semibold text-xs py-2 px-3 rounded-lg transition cursor-pointer">
        Filter
      </button>
      <a href="{{ route('logbook.history') }}" class="px-3 py-2 border border-slate-300 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
        Reset
      </a>
    </div>
  </form>

  <!-- Entries List -->
  <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/60">
      <h2 class="text-sm font-bold text-slate-900">
        Logbook Entries
        <span class="ml-1.5 text-xs font-semibold text-slate-500">({{ $entries ? $entries->total() : 0 }} total)</span>
      </h2>
      @if ($entries && $entries->lastPage() > 1)
        <span class="text-xs text-slate-500">Page {{ $entries->currentPage() }} of {{ $entries->lastPage() }}</span>
      @endif
    </div>

    @if ($loadError)
      <div class="p-6 text-sm text-red-700 bg-red-50">
        Could not load logbook history right now. Please try again shortly.
      </div>
    @elseif ($entries->isEmpty())
      <div class="text-center py-12 px-4 text-slate-500">
        <p class="text-sm font-bold text-slate-700">No logbook entries match your filters.</p>
        <p class="text-xs text-slate-400 mt-1">Try resetting the filters or submit a new entry.</p>
      </div>
    @else
      <div class="divide-y divide-slate-100">
        @foreach ($entries as $entry)
          <article class="p-5 hover:bg-slate-50/50 transition-colors">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-slate-900">
                  {{ $entry->service_date->format('D, M j, Y') }}
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $entry->service_badge_classes }}">
                  {{ $entry->service_label }}
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700">
                  {{ $entry->post_label }}
                </span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $entry->outcome_meta['badge_classes'] }}">
                  {{ $entry->outcome_meta['label'] }}
                </span>

                @if ($entry->is_issue)
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide {{ $entry->status_badge_classes }}">
                    Issue: {{ $entry->status_label }}
                  </span>
                @endif
              </div>

              <span class="text-xs text-slate-400">
                Logged by <strong class="text-slate-600">{{ $entry->volunteer_name }}</strong>
              </span>
            </div>

            @if ($entry->is_issue && $entry->issue_summary)
              <h3 class="text-sm font-bold text-slate-900 mb-1">{{ $entry->issue_summary }}</h3>
            @endif

            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $entry->notes }}</p>

            @if (filled($entry->public_admin_notes))
              <a href="{{ route('logbook.show', ['techLog' => $entry->id, 'from' => 'history']) }}"
                class="mt-3 inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100/80 border border-blue-100 text-xs text-blue-800 transition">
                <span class="font-semibold">Tech Director note available</span>
                <span class="font-bold">Read full note &rarr;</span>
              </a>
            @endif

            <div class="mt-3 flex justify-end">
              <a href="{{ route('logbook.show', ['techLog' => $entry->id, 'from' => 'history']) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition">
                View Entry &rarr;
              </a>
            </div>
          </article>
        @endforeach
      </div>

      @if ($entries->lastPage() > 1)
        <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between text-xs">
          @if ($entries->onFirstPage())
            <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400">&larr; Newer</span>
          @else
            <a href="{{ $entries->previousPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-slate-700">
              &larr; Newer
            </a>
          @endif

          <span class="text-slate-500 font-medium">Page {{ $entries->currentPage() }} of {{ $entries->lastPage() }}</span>

          @if ($entries->hasMorePages())
            <a href="{{ $entries->nextPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-slate-700">
              Older &rarr;
            </a>
          @else
            <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400">Older &rarr;</span>
          @endif
        </div>
      @endif
    @endif
  </section>
@endsection
