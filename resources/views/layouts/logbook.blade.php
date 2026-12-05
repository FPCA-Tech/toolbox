<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noai, noimageai">
  <title>@yield('title', 'Tech Team Logbook — FPCA Tech')</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📋</text></svg>">
</head>

<body class="min-h-screen flex flex-col bg-slate-100/80 text-slate-800 antialiased">

  <header class="bg-gray-900 text-white shadow-sm">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3.5">
        <a href="{{ route('home') }}" title="Back to FPCA Tech Tools">
          <img src="{{ asset('assets/images/logo.png') }}" alt="FPCA Tech" class="h-10 w-auto">
        </a>
        <div class="border-l border-gray-700 pl-3.5">
          <h1 class="text-base sm:text-lg font-bold tracking-tight leading-tight">@yield('heading', 'Tech Team Logbook')</h1>
          <p class="text-xs text-slate-400">@yield('subheading', 'Service & Rehearsal Notes')</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-3 text-xs">
        @yield('header-actions')
      </div>
    </div>
  </header>

  <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8 @yield('main-classes')">
    @yield('content')
  </main>

  <footer class="bg-white border-t border-slate-200 py-4 px-6 text-xs text-slate-400">
    <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
      <span>&copy; {{ now()->year }} First Presbyterian Church Allentown — Tech Team</span>
      <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('home') }}" class="text-slate-500 hover:text-slate-800 font-medium transition">
          All Public Tools
        </a>
        <span class="text-slate-300" aria-hidden="true">&middot;</span>
        <a href="{{ route('admin.logbook.index') }}" class="text-slate-500 hover:text-slate-800 font-medium transition">
          Manage Issues (Admin)
        </a>
        <span class="text-slate-300" aria-hidden="true">&middot;</span>
        <a href="{{ route('dashboard') }}" class="text-slate-500 hover:text-slate-800 font-medium transition">
          Admin Dashboard
        </a>
      </div>
    </div>
  </footer>

  @stack('scripts')
</body>

</html>
