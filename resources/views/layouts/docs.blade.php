<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noai, noimageai">
  <title>@yield('title', 'Documentation — FPCA Tech Tools')</title>
  <meta name="description" content="@yield('meta_description', 'Tech Team documentation, setup guides, and equipment manuals for First Presbyterian Church Allentown.')">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📚</text></svg>">
</head>

<body class="min-h-screen flex flex-col bg-slate-100/80 text-slate-800 antialiased">

  <header class="bg-gray-900 text-white shadow-sm sticky top-0 z-30">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3.5">
        <a href="{{ route('home') }}" title="Back to FPCA Tech Tools" class="shrink-0">
          <img src="{{ asset('assets/images/logo.png') }}" alt="FPCA Tech Tools" class="h-9 w-auto">
        </a>
        <div class="border-l border-gray-700 pl-3.5">
          <a href="{{ route('docs.index') }}" class="text-base sm:text-lg font-bold tracking-tight leading-tight hover:text-blue-300 transition block">
            Documentation
          </a>
          <p class="text-[11px] text-slate-400 hidden sm:block">FPCA Tech Team Guides &amp; Manuals</p>
        </div>
      </div>

      <div class="flex items-center gap-2.5 flex-1 sm:flex-initial justify-end">
        <form method="GET" action="{{ route('docs.index') }}" class="hidden sm:block w-56 md:w-64">
          <label for="header-docs-search" class="sr-only">Search documentation</label>
          <input id="header-docs-search" type="search" name="q" value="{{ $search ?? '' }}"
            placeholder="Search docs..."
            class="w-full rounded-lg bg-slate-800 border border-slate-700 px-3 py-1.5 text-xs text-white placeholder:text-slate-400 focus:border-blue-400 focus:bg-slate-800 focus:outline-none">
        </form>

        <a href="{{ route('home') }}"
          class="hidden md:inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-700 bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200 transition">
          <span>All Tools</span>
        </a>

        @auth
          <a href="{{ route('admin.docs.index') }}"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-xs font-semibold text-white transition">
            <span>Manage Docs</span>
          </a>
        @endauth

        <button type="button"
          onclick="document.getElementById('mobile-docs-nav').classList.toggle('hidden')"
          class="lg:hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-700 bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200 cursor-pointer"
          aria-label="Toggle documentation navigation">
          <span>Pages</span>
          <span aria-hidden="true">&#9776;</span>
        </button>
      </div>
    </div>
  </header>

  <!-- Mobile Navigation Drawer -->
  <div id="mobile-docs-nav" class="hidden lg:hidden bg-white border-b border-slate-200 shadow-sm px-4 py-4 space-y-4">
    <form method="GET" action="{{ route('docs.index') }}">
      <label for="mobile-docs-search" class="sr-only">Search documentation</label>
      <div class="flex gap-2">
        <input id="mobile-docs-search" type="search" name="q" value="{{ $search ?? '' }}"
          placeholder="Search documentation..."
          class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none">
        <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">
          Search
        </button>
      </div>
    </form>

    <nav aria-label="Documentation pages (mobile)" class="space-y-1">
      <a href="{{ route('docs.index') }}"
        class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-sm font-semibold {{ ($activePage ?? null) === null ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-100' }}">
        <span>Documentation Home</span>
      </a>
      @if (! empty($navTree))
        @include('docs._nav-tree', [
          'nodes' => $navTree,
          'activePage' => $activePage ?? null,
          'activeAncestorIds' => $activeAncestorIds ?? [],
          'level' => 0,
        ])
      @endif
    </nav>
  </div>

  <!-- Main Two-Column Docs Container -->
  <div class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

      <!-- Desktop Left Sidebar -->
      <aside class="hidden lg:block lg:col-span-3 xl:col-span-3 sticky top-20">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-4 max-h-[calc(100vh-7rem)] overflow-y-auto space-y-3">
          <div class="flex items-center justify-between px-2">
            <a href="{{ route('docs.index') }}"
              class="text-xs font-bold uppercase tracking-wider {{ ($activePage ?? null) === null ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' }} transition">
              Documentation
            </a>
          </div>

          <nav aria-label="Documentation pages" class="space-y-0.5">
            @if (! empty($navTree))
              @include('docs._nav-tree', [
                'nodes' => $navTree,
                'activePage' => $activePage ?? null,
                'activeAncestorIds' => $activeAncestorIds ?? [],
                'level' => 0,
              ])
            @else
              <p class="px-2 py-2 text-xs text-slate-400 italic">No published pages yet.</p>
            @endif
          </nav>
        </div>
      </aside>

      <!-- Main Article / Hub Column -->
      <main class="lg:col-span-9 xl:col-span-9 min-w-0">
        @yield('content')
      </main>

    </div>
  </div>

  <footer class="bg-white border-t border-slate-200 py-4 px-6 text-xs text-slate-400 mt-auto">
    <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
      <span>&copy; {{ now()->year }} First Presbyterian Church Allentown — Tech Team</span>
      <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('home') }}" class="text-slate-500 hover:text-slate-800 font-medium transition">
          All Public Tools
        </a>
        <span class="text-slate-300" aria-hidden="true">&middot;</span>
        <a href="{{ route('logbook.index') }}" class="text-slate-500 hover:text-slate-800 font-medium transition">
          Tech Team Logbook
        </a>
        <span class="text-slate-300" aria-hidden="true">&middot;</span>
        @auth
          <a href="{{ route('admin.docs.index') }}" class="text-slate-500 hover:text-slate-800 font-medium transition">
            Manage Docs
          </a>
        @else
          <a href="{{ route('login') }}" class="text-slate-500 hover:text-slate-800 font-medium transition">
            Admin Login
          </a>
        @endauth
      </div>
    </div>
  </footer>

  @stack('scripts')
</body>

</html>
