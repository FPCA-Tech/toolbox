@extends('layouts.logbook')

@section('title', 'Team Access — FPCA Tech Logbook')
@section('heading', 'Tech Team Logbook')
@section('subheading', 'Team Member Verification')

@section('content')
  <div class="max-w-md mx-auto py-8 sm:py-12">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/90 p-6 sm:p-8 space-y-5">
      <div class="text-center space-y-1.5">
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-slate-900 text-white text-xl shadow-xs mb-1">
          🔐
        </div>
        <h2 class="text-lg font-bold text-slate-900">Enter Team PIN</h2>
        <p class="text-xs text-slate-500 leading-relaxed">
          Enter the FPCA Tech Team PIN once to unlock the logbook on this device. No account or login is required.
        </p>
      </div>

      @if (! empty($invalidPin) || $errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 text-red-900 p-3.5 rounded-r-xl text-xs font-medium">
          {{ $errors->first() ?: 'That team PIN was not recognized. Please check the booth card and try again.' }}
        </div>
      @endif

      <form method="POST" action="{{ route('logbook.unlock') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="redirect_to" value="{{ $redirectTo ?? route('logbook.index', [], false) }}">

        <div>
          <label for="code" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">
            Team PIN
          </label>
          <input type="password" name="code" id="code" inputmode="numeric" pattern="[0-9]*" required autofocus autocomplete="off"
            placeholder="Enter team PIN"
            class="block w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-900 bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">
        </div>

        <button type="submit"
          class="w-full bg-gray-900 hover:bg-gray-800 text-white font-bold py-3 px-4 rounded-xl shadow-sm active:scale-[0.99] transition-all text-sm tracking-wide cursor-pointer">
          Unlock Logbook
        </button>
      </form>

      <p class="text-[11px] text-center text-slate-400">
        Need the PIN? Check the QR code or card at the sound booth, or ask the Tech Director.
      </p>
    </div>
  </div>
@endsection
