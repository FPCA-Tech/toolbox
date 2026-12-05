<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noai, noimageai">
  <title>Admin Login — FPCA Tech Tools</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full flex flex-col justify-center items-center px-6 py-12 bg-slate-100/60 font-sans antialiased">

  <div class="w-full max-w-md">
    <div class="text-center mb-4">
      <a href="{{ route('home') }}" class="inline-flex items-center justify-center rounded-xl bg-gray-900 text-white text-2xl font-bold shadow-md mb-3 p-2 hover:bg-gray-800 transition">
        <img src="{{ asset('assets/images/logo.png') }}" alt="FPCA Tech Tools" class="h-20 w-auto">
      </a>
      <h1 class="text-2xl font-extrabold tracking-tight text-gray-900 sr-only">FPCA Tech Tools Admin Login</h1>
    </div>

    <div class="bg-white p-8 rounded-2xl shadow-sm border border-slate-200/80">

      @if ($errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 mb-5 text-xs font-semibold rounded-r shadow-inner flex items-center space-x-2">
          <span>⚠️</span>
          <span>{{ $errors->first() }}</span>
        </div>
      @endif

      <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5">
        @csrf

        <div>
          <label for="username" class="block text-xs font-bold text-slate-500 uppercase tracking-wide">Username</label>
          <div class="mt-1.5 relative rounded-md shadow-sm">
            <input type="text" name="username" id="username" value="{{ old('username') }}" required autocomplete="username" autofocus
              placeholder="admin"
              class="block w-full border-slate-300 rounded-lg shadow-sm p-3 border focus:ring-2 focus:ring-blue-500 outline-none text-sm bg-white font-medium text-slate-800 transition">
          </div>
        </div>

        <div>
          <label for="password" class="block text-xs font-bold text-slate-500 uppercase tracking-wide">Password</label>
          <div class="mt-1.5 relative rounded-md shadow-sm">
            <input type="password" name="password" id="password" required autocomplete="current-password"
              placeholder="••••••••"
              class="block w-full border-slate-300 rounded-lg shadow-sm p-3 border focus:ring-2 focus:ring-blue-500 outline-none text-sm bg-white font-medium text-slate-800 transition">
          </div>
        </div>

        <div class="pt-2">
          <button type="submit"
            class="w-full bg-gray-900 text-white font-bold py-3 px-4 rounded-lg hover:bg-gray-800 transition-all shadow-md active:scale-[0.98] text-sm tracking-wide flex items-center justify-center space-x-2 cursor-pointer">
            <span>Sign In</span>
            <span class="opacity-60 text-xs">➔</span>
          </button>
        </div>
      </form>
    </div>

    <div class="text-center mt-5">
      <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-800 transition">
        <span aria-hidden="true">&larr;</span>
        <span>Back to Public Tools</span>
      </a>
    </div>

    <div class="text-center mt-4 text-xs text-slate-400 font-medium">
      <a href="https://fpcallentown.org" target="_blank" rel="noopener noreferrer" class="hover:text-slate-600 transition hover:underline">
        &copy; {{ now()->year }} First Presbyterian Church Allentown
      </a>
    </div>
  </div>

</body>

</html>
