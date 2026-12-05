@extends('layouts.docs')

@section('title', $search !== '' ? 'Search: ' . $search . ' — Documentation' : 'Documentation — FPCA Tech Tools')

@section('content')
  <div class="space-y-6">

    <!-- Hero / Search Header -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-4">
      <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1.5">
          <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
            FPCA Tech Documentation
          </h1>
          <p class="text-sm text-slate-600 max-w-2xl leading-relaxed">
            Guides, checklists, and equipment manuals for volunteers and staff serving in the Fellowship Hall, Sanctuary, and Chapel.
          </p>
        </div>

        @auth
          <a href="{{ route('admin.docs.create') }}"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition shadow-xs shrink-0">
            <span>+ New Page</span>
          </a>
        @endauth
      </div>

      <form method="GET" action="{{ route('docs.index') }}" class="flex flex-wrap items-center gap-2 pt-1 max-w-xl">
        <label for="docs-hub-search" class="sr-only">Search documentation</label>
        <input id="docs-hub-search" type="search" name="q" value="{{ $search }}"
          placeholder="Search guides, equipment, or troubleshooting steps..."
          class="flex-1 min-w-[200px] rounded-xl border border-slate-300 bg-slate-50/70 focus:bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none transition">
        <button type="submit"
          class="px-4 py-2.5 rounded-xl bg-gray-900 hover:bg-gray-800 text-white text-xs font-semibold transition cursor-pointer">
          Search
        </button>
        @if ($search !== '')
          <a href="{{ route('docs.index') }}"
            class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
            Clear
          </a>
        @endif
      </form>
    </div>

    @if ($search !== '')
      <!-- Search Results -->
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">
            Search Results for &ldquo;{{ $search }}&rdquo; ({{ count($searchResults) }})
          </h2>
        </div>

        @if (empty($searchResults))
          <div class="bg-white rounded-2xl border border-slate-200/90 p-8 text-center space-y-2">
            <p class="text-sm font-semibold text-slate-800">No documentation pages matched &ldquo;{{ $search }}&rdquo;.</p>
            <p class="text-xs text-slate-500">Try searching with a broader term or browse the sections in the sidebar.</p>
          </div>
        @else
          <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs divide-y divide-slate-100 overflow-hidden">
            @foreach ($searchResults as $result)
              @php $doc = $result['page']; @endphp
              <a href="{{ $doc->publicUrl() }}" class="block p-5 hover:bg-slate-50/80 transition">
                @if ($result['ancestors']->isNotEmpty())
                  <div class="text-[11px] font-medium text-slate-400 mb-1">
                    {{ $result['ancestors']->pluck('title')->implode(' / ') }}
                  </div>
                @endif
                <h3 class="text-base font-bold text-slate-900 hover:text-blue-600 transition">
                  {{ $doc->title }}
                </h3>
                @if ($result['excerpt'] !== '')
                  <p class="text-xs sm:text-sm text-slate-600 mt-1 leading-relaxed">
                    {{ $result['excerpt'] }}
                  </p>
                @endif
                <div class="text-[11px] font-mono text-slate-400 mt-2">
                  /docs/{{ $doc->full_path }}
                </div>
              </a>
            @endforeach
          </div>
        @endif
      </div>
    @elseif (! empty($navTree))
      <!-- Section Cards Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @foreach ($navTree as $section)
          @php
            $sectionPage = $section['page'];
            $sectionChildren = $section['children'];
            $excerpt = $sectionPage->plainExcerpt(140);
          @endphp
          <article class="bg-white rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-md hover:border-slate-300/90 transition p-6 flex flex-col justify-between gap-4">
            <div class="space-y-3">
              <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">
                  <a href="{{ $sectionPage->publicUrl() }}" class="hover:text-blue-600 transition">
                    {{ $sectionPage->title }}
                  </a>
                </h2>
                @if ($excerpt !== '')
                  <p class="text-xs sm:text-sm text-slate-600 mt-1.5 leading-relaxed">
                    {{ $excerpt }}
                  </p>
                @endif
              </div>

              @if (! empty($sectionChildren))
                <ul class="pt-2 border-t border-slate-100 space-y-1.5">
                  @foreach (array_slice($sectionChildren, 0, 6) as $childNode)
                    @php $childPage = $childNode['page']; @endphp
                    <li>
                      <a href="{{ $childPage->publicUrl() }}"
                        class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-blue-700 hover:text-blue-900 hover:underline underline-offset-2 transition">
                        <span class="text-slate-300" aria-hidden="true">&rarr;</span>
                        <span>{{ $childPage->title }}</span>
                      </a>
                    </li>
                  @endforeach
                  @if (count($sectionChildren) > 6)
                    <li class="text-xs text-slate-400 pl-4">
                      + {{ count($sectionChildren) - 6 }} more {{ count($sectionChildren) - 6 === 1 ? 'page' : 'pages' }}
                    </li>
                  @endif
                </ul>
              @endif
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
              <a href="{{ $sectionPage->publicUrl() }}"
                class="inline-flex items-center gap-1 font-semibold text-slate-800 hover:text-blue-600 transition">
                <span>Read section</span>
                <span aria-hidden="true">&rarr;</span>
              </a>
              <span class="text-[11px] text-slate-400">
                Updated {{ $sectionPage->updated_at->format('M j, Y') }}
              </span>
            </div>
          </article>
        @endforeach
      </div>
    @else
      <!-- Empty State -->
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-10 text-center space-y-3">
        <div class="text-3xl" aria-hidden="true">📚</div>
        <h2 class="text-lg font-bold text-slate-900">Documentation is coming soon</h2>
        <p class="text-sm text-slate-500 max-w-md mx-auto">
          No public documentation pages have been published yet.
        </p>
        @auth
          <div class="pt-2">
            <a href="{{ route('admin.docs.create') }}"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
              <span>+ Create First Documentation Page</span>
            </a>
          </div>
        @endauth
      </div>
    @endif

  </div>
@endsection
