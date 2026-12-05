@extends('layouts.dashboard')

@section('content')
  <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
    <h1 class="text-3xl font-bold text-slate-800 tracking-tight">Available Tools</h1>
    <a href="{{ route('home') }}"
      class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition shadow-xs">
      <span>Public Landing Page</span>
      <span aria-hidden="true">&rarr;</span>
    </a>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    @foreach ($tools as $tool)
      @php
        $target = $tool['target'] ?? '_self';
        $icon = $tool['icon'] ?? '⚡';
        $toolUrl = isset($tool['route']) ? route($tool['route']) : ($tool['path'] ?? '#');
      @endphp
      <a href="{{ $toolUrl }}" target="{{ $target }}"
        @if ($target === '_blank') rel="noopener noreferrer" @endif
        class="p-5 bg-white rounded-xl border border-slate-200/80 shadow-sm hover:shadow-md hover:border-slate-300/80 transition-all active:scale-[0.99] flex flex-col justify-between">
        <div>
          <div class="flex items-center space-x-3 mb-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-50 border border-slate-100 text-lg shadow-sm text-slate-700 shrink-0">
              {{ $icon }}
            </div>
            <h5 class="text-base font-bold tracking-tight text-slate-900 leading-snug">
              {{ $tool['name'] }}
            </h5>
          </div>

          <p class="font-normal text-xs text-slate-500 leading-relaxed line-clamp-3">
            {{ $tool['desc'] }}
          </p>
        </div>
      </a>
    @endforeach
  </div>
@endsection
