@php
  $tools = config('toolbox.tools', []);
  $version = config('toolbox.version', '2.2.0');
  $isHomeActive = request()->routeIs('dashboard');
  $activeToolKey = null;
  $activeTool = null;

  if (request()->routeIs('admin.links.*')) {
      $activeToolKey = 'links';
      $activeTool = $tools['links'] ?? null;
  } elseif (request()->routeIs('admin.logbook.*')) {
      $activeToolKey = 'logbook';
      $activeTool = $tools['logbook'] ?? null;
  } elseif (request()->routeIs('admin.docs.*')) {
      $activeToolKey = 'docs';
      $activeTool = $tools['docs'] ?? null;
  }

  $pageTitle = $title ?? ($activeTool['name'] ?? 'Admin Dashboard');
  $pageDescription = $description ?? ($activeTool['desc'] ?? 'FPCA Tech Tools Admin Dashboard');
  $pageIcon = $icon ?? ($activeTool['icon'] ?? '🛠️');
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noai, noimageai">
  <title>{{ $pageTitle }} — FPCA Tech Tools</title>
  <meta name="description" content="{{ $pageDescription }}">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>{{ $pageIcon }}</text></svg>">
</head>

<body class="bg-gray-100 flex min-h-screen">

  <aside id="sidebar" class="w-64 h-screen bg-gray-900 text-white fixed hidden md:flex flex-col transition-all duration-300 z-20">
    <div class="p-6 flex justify-between items-center">
      <a href="{{ route('dashboard') }}" class="block" id="sidebar-logo">
        <img src="{{ asset('assets/images/logo.png') }}" alt="FPCA Tech Tools" class="w-40 h-auto">
      </a>
      <button type="button" onclick="toggleSidebar()" class="text-gray-400 focus:outline-none cursor-pointer" aria-label="Toggle sidebar">☰</button>
    </div>
    <nav class="mt-6 flex-grow overflow-y-auto">
      <a href="{{ route('dashboard') }}" class="flex items-center py-2.5 px-4 {{ $isHomeActive ? 'bg-gray-700 border-l-4 border-blue-500' : 'hover:bg-gray-700' }} transition-colors">
        <span class="text-xl mr-4 shrink-0">🏠</span>
        <span class="sidebar-text transition-opacity duration-300 opacity-100 whitespace-nowrap overflow-hidden">Dashboard</span>
      </a>

      @foreach ($tools as $toolKey => $tool)
        @php
          $activeClass = $activeToolKey === $toolKey ? 'bg-gray-700 border-l-4 border-blue-500' : 'hover:bg-gray-700';
          $toolUrl = isset($tool['route']) ? route($tool['route']) : ($tool['path'] ?? '#');
        @endphp
        <a href="{{ $toolUrl }}"
          target="{{ $tool['target'] ?? '_self' }}"
          @if (($tool['target'] ?? '_self') === '_blank') rel="noopener noreferrer" @endif
          class="flex items-center py-2.5 px-4 {{ $activeClass }} whitespace-nowrap overflow-hidden transition-colors">
          <span class="text-xl mr-4 shrink-0">{{ $tool['icon'] ?? '⚡' }}</span>
          <span class="sidebar-text transition-opacity duration-300 opacity-100 whitespace-nowrap overflow-hidden truncate">
            {{ $tool['name'] }}
          </span>
        </a>
      @endforeach

      <div class="border-t border-gray-800 mt-4 pt-2">
        <a href="{{ route('home') }}" class="flex items-center py-2.5 px-4 hover:bg-gray-700 transition-colors whitespace-nowrap overflow-hidden">
          <span class="text-xl mr-4 shrink-0">🌐</span>
          <span class="sidebar-text transition-opacity duration-300 opacity-100 whitespace-nowrap overflow-hidden truncate">Public Landing Page</span>
        </a>

        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="w-full text-left flex items-center py-2.5 px-4 hover:bg-gray-700 transition-colors cursor-pointer">
            <span class="text-xl mr-4 shrink-0">🚪</span>
            <span class="sidebar-text transition-opacity duration-300 opacity-100 whitespace-nowrap overflow-hidden">Logout</span>
          </button>
        </form>
      </div>
    </nav>
    <div class="p-4 text-xs text-gray-400 border-t border-gray-800">
      Version: {{ $version }}
    </div>
  </aside>

  <div id="main-content" class="flex-1 md:ml-64 flex flex-col transition-all duration-300">

    <header class="sticky top-0 bg-white shadow-sm p-4 z-10 flex justify-between items-center">
      <span class="font-semibold text-lg flex items-center gap-2">
        <span>{{ $pageIcon }}</span>
        {{ $pageTitle }}
      </span>
      <button type="button" class="md:hidden text-gray-600 hover:text-gray-900 font-medium text-sm border border-gray-200 px-3 py-1.5 rounded-lg bg-gray-50 focus:outline-none"
        onclick="document.getElementById('mobile-menu').classList.toggle('hidden')">
        Menu
      </button>
    </header>

    <nav id="mobile-menu" class="hidden md:hidden bg-gray-900 text-white p-4 shadow-inner">
      <a href="{{ route('dashboard') }}" class="flex items-center px-4 py-2.5 {{ $isHomeActive ? 'bg-gray-700' : 'hover:bg-gray-700' }} transition-colors rounded-md text-sm">
        <span class="mr-3">🏠</span>
        <span>Dashboard</span>
      </a>
      @foreach ($tools as $toolKey => $tool)
        @php
          $toolUrl = isset($tool['route']) ? route($tool['route']) : ($tool['path'] ?? '#');
        @endphp
        <a href="{{ $toolUrl }}"
          target="{{ $tool['target'] ?? '_self' }}"
          @if (($tool['target'] ?? '_self') === '_blank') rel="noopener noreferrer" @endif
          class="flex items-center px-4 py-2.5 {{ $activeToolKey === $toolKey ? 'bg-gray-700' : 'hover:bg-gray-700' }} transition-colors rounded-md text-sm">
          <span class="mr-3 shrink-0">{{ $tool['icon'] ?? '⚡' }}</span>
          <span class="truncate">{{ $tool['name'] }}</span>
        </a>
      @endforeach
      <div class="border-t border-gray-800 mt-2 pt-2 space-y-1">
        <a href="{{ route('home') }}" class="flex items-center px-4 py-2.5 hover:bg-gray-700 transition-colors rounded-md text-sm">
          <span class="mr-3">🌐</span>
          <span>Public Landing Page</span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="w-full text-left flex items-center px-4 py-2.5 hover:bg-red-600 transition-colors rounded-md text-sm text-red-300 hover:text-white cursor-pointer">
            <span class="mr-3">🚪</span>
            <span>Logout</span>
          </button>
        </form>
      </div>
    </nav>

    <main class="p-8 flex-grow">
      @yield('content')
    </main>

    <footer class="sticky bottom-0 bg-white border-t border-slate-200 p-4 shrink-0 text-xs text-slate-400 font-medium z-30 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)]">
      <div class="max-w-6xl mx-auto flex flex-col sm:flex-row sm:flex-wrap items-center justify-between gap-2">

        <div>
          &copy; {{ now()->year }} First Presbyterian Church Allentown.
        </div>

        <div class="flex items-center space-x-2 bg-gray-50 border border-gray-200 px-3 py-1.5 rounded-md text-gray-600 font-mono text-[11px]">
          <span class="relative flex h-2 w-2">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2 w-2 bg-blue-500"></span>
          </span>
          <span>Server Time:</span>
          <span class="font-bold text-blue-900">
            {{ now()->format('l, M j, Y — g:i a T') }}
          </span>
        </div>

        <div class="w-full md:hidden" aria-hidden="true"></div>

        <div class="block basis-full md:hidden text-center w-full mt-2 text-slate-400">
          Version: {{ $version }}
        </div>

      </div>
    </footer>

  </div>

  @stack('scripts')
</body>

</html>
