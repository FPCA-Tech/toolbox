<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noai, noimageai">
  <title>FPCA Tech Tools</title>
  <meta name="description" content="Public tools and quick links for First Presbyterian Church Allentown Tech Team and congregation.">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🛠️</text></svg>">
</head>

<body class="min-h-screen flex flex-col bg-slate-100/80 text-slate-800 antialiased">

  <header class="bg-gray-900 text-white shadow-sm">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3.5">
        <a href="{{ route('home') }}" class="shrink-0">
          <img src="{{ asset('assets/images/logo.png') }}" alt="FPCA Tech Tools" class="h-10 w-auto">
        </a>
        <div class="border-l border-gray-700 pl-3.5">
          <h1 class="text-base sm:text-lg font-bold tracking-tight leading-tight">FPCA Tech Tools</h1>
          <p class="text-xs text-slate-400">Public Tools &amp; Quick Links</p>
        </div>
      </div>

      <div class="flex items-center gap-2.5 text-xs">
        @auth
          <a href="{{ route('dashboard') }}"
            class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold px-3.5 py-1.5 rounded-lg transition">
            <span>Admin Dashboard</span>
            <span>&rarr;</span>
          </a>
        @else
          <a href="{{ route('login') }}"
            class="inline-flex items-center gap-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 hover:text-white font-semibold px-3.5 py-1.5 rounded-lg transition">
            <span>Admin Login</span>
          </a>
        @endauth
      </div>
    </div>
  </header>

  <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-10">

    <!-- Hero Intro -->
    <section class="space-y-2">
      <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
        Welcome to FPCA Tech Tools
      </h2>
      <p class="text-sm text-slate-600 max-w-2xl leading-relaxed">
        Quick access to public tools and permanent shareable links for the First Presbyterian Church Allentown Tech Team and congregation — no account login required.
      </p>
    </section>

    <!-- Public Tools -->
    <section aria-labelledby="public-tools-heading" class="space-y-4">
      <div class="flex items-center justify-between gap-4">
        <h3 id="public-tools-heading" class="text-xs font-bold uppercase tracking-wider text-slate-500">
          Public Tools
        </h3>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @foreach ($publicTools as $tool)
          @php
            $target = $tool['target'] ?? '_self';
            $isExternal = $target === '_blank';
          @endphp
          <article class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 flex flex-col justify-between gap-5 hover:border-slate-300/90 hover:shadow-md transition-all">
            <div class="space-y-4">
              <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                  <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-50 border border-slate-200/80 text-xl shadow-xs shrink-0">
                    {{ $tool['icon'] ?? '⚡' }}
                  </div>
                  <div>
                    <h4 class="text-base font-bold tracking-tight text-slate-900 leading-snug">
                      {{ $tool['name'] }}
                    </h4>
                    @if (! empty($tool['badge']))
                      <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">
                        {{ $tool['badge'] }}
                      </span>
                    @endif
                  </div>
                </div>
              </div>

              <p class="text-sm text-slate-600 leading-relaxed">
                {{ $tool['desc'] }}
              </p>

              @if (! empty($tool['access_note']))
                <div class="rounded-xl bg-amber-50/90 border border-amber-200/80 px-3.5 py-3 text-xs text-amber-950 leading-relaxed flex items-start gap-2.5">
                  <span class="text-sm leading-none mt-0.5 shrink-0" aria-hidden="true">🔑</span>
                  <div>
                    <span class="font-bold">Access Note:</span>
                    {{ $tool['access_note'] }}
                  </div>
                </div>
              @endif

              @if (! empty($tool['info_note']))
                <div class="rounded-xl bg-blue-50/70 border border-blue-200/80 px-3.5 py-3 text-xs text-blue-950 leading-relaxed flex items-start gap-2.5">
                  <span class="text-sm leading-none mt-0.5 shrink-0" aria-hidden="true">🌐</span>
                  <div>
                    @if (! empty($tool['info_note']['label']))
                      <span class="font-bold">{{ $tool['info_note']['label'] }}</span>
                    @endif
                    {{ $tool['info_note']['text'] ?? '' }}
                    @if (! empty($tool['info_note']['link_url']))
                      <a href="{{ $tool['info_note']['link_url'] }}" target="_blank" rel="noopener noreferrer"
                        class="font-semibold text-blue-700 hover:text-blue-900 underline underline-offset-2 transition">
                        {{ $tool['info_note']['link_label'] ?? $tool['info_note']['link_url'] }}</a>.
                    @endif
                  </div>
                </div>
              @endif
            </div>

            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2.5">
              <a href="{{ $tool['url'] }}"
                target="{{ $target }}"
                @if ($isExternal) rel="noopener noreferrer" @endif
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gray-900 hover:bg-gray-800 text-white text-xs font-semibold transition shadow-xs">
                <span>{{ $tool['cta'] ?? 'Open Tool' }}</span>
                <span aria-hidden="true">{!! $isExternal ? '&nearr;' : '&rarr;' !!}</span>
              </a>

              @if (! empty($tool['secondary_url']))
                <a href="{{ $tool['secondary_url'] }}"
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                  <span>{{ $tool['secondary_label'] ?? 'View More' }}</span>
                </a>
              @endif

              @if (! empty($tool['copyable']))
                <button type="button"
                  onclick="copyLandingLink(@js($tool['url']), this)"
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                  </svg>
                  <span data-copy-label>Copy Link</span>
                </button>
              @endif
            </div>
          </article>
        @endforeach
      </div>
    </section>

    <!-- Shareable Redirect Links & Website Embeds (Collapsed Panel) -->
    @if (! empty($quickLinks) || ! empty($publicEmbeds))
      @php
        $totalCollapsedLinks = count($quickLinks) + count($publicEmbeds);
      @endphp
      <section aria-labelledby="shareable-links-panel-heading">
        <details class="group bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
          <summary class="list-none [&::-webkit-details-marker]:hidden px-5 sm:px-6 py-4 flex items-center justify-between gap-4 cursor-pointer select-none hover:bg-slate-50/80 transition-colors">
            <div class="flex items-center gap-3 min-w-0">
              <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-50 border border-slate-200/80 text-base shrink-0" aria-hidden="true">
                🔗
              </div>
              <div class="min-w-0">
                <h3 id="shareable-links-panel-heading" class="text-sm font-bold text-slate-900 leading-snug">
                  Shareable Redirect Links &amp; Website Embeds
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                  Permanent livestream shortlinks and embeddable links used on the church website.
                </p>
              </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
              <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">
                {{ $totalCollapsedLinks }} {{ $totalCollapsedLinks === 1 ? 'link' : 'links' }}
              </span>
              <svg xmlns="http://www.w3.org/2000/svg"
                class="h-4 w-4 text-slate-400 group-hover:text-slate-600 transition-transform duration-200 group-open:rotate-180"
                fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </div>
          </summary>

          <div class="border-t border-slate-200/80 divide-y divide-slate-100">
            @if (! empty($quickLinks))
              <div class="bg-slate-50/80 px-5 sm:px-6 py-2.5">
                <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                  Shareable Redirect Links
                </h4>
              </div>

              @foreach ($quickLinks as $link)
                <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 transition-colors">
                  <div class="flex items-start gap-3 min-w-0">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-50 border border-slate-200/80 text-base shrink-0 mt-0.5">
                      {{ $link['icon'] }}
                    </div>
                    <div class="min-w-0 space-y-1">
                      <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                        <span class="text-sm font-bold text-slate-900">{{ $link['label'] }}</span>
                        <code class="text-[11px] font-mono text-slate-500 bg-slate-100 border border-slate-200/80 px-2 py-0.5 rounded-md truncate max-w-full">
                          {{ $link['url'] }}
                        </code>
                      </div>
                      <p class="text-xs text-slate-500 leading-relaxed">
                        {{ $link['description'] }}
                      </p>
                      <p class="text-xs text-slate-500 flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                        <span class="font-semibold text-slate-600">
                          {{ $link['is_fallback'] ? 'Currently falls back to:' : 'Currently points to:' }}
                        </span>
                        <a href="{{ $link['effective_target_url'] }}" target="_blank" rel="noopener noreferrer"
                          class="font-mono text-[11px] text-blue-700 hover:text-blue-900 underline underline-offset-2 break-all transition">
                          {{ $link['effective_target_url'] }}
                        </a>
                      </p>
                    </div>
                  </div>

                  <div class="flex items-center gap-2 shrink-0 sm:pl-4">
                    <button type="button"
                      onclick="copyLandingLink(@js($link['url']), this)"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer"
                      title="Copy {{ $link['label'] }} link">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                      </svg>
                      <span data-copy-label>Copy</span>
                    </button>
                  </div>
                </div>
              @endforeach
            @endif

            @if (! empty($publicEmbeds))
              <div class="bg-slate-50/80 px-5 sm:px-6 py-2.5">
                <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                  Website Embeds
                </h4>
              </div>

              @foreach ($publicEmbeds as $embed)
                <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 transition-colors">
                  <div class="flex items-start gap-3 min-w-0">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-50 border border-slate-200/80 text-base shrink-0 mt-0.5">
                      {{ $embed['icon'] ?? '🌐' }}
                    </div>
                    <div class="min-w-0 space-y-1">
                      <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                        <span class="text-sm font-bold text-slate-900">{{ $embed['name'] }}</span>
                        <code class="text-[11px] font-mono text-slate-500 bg-slate-100 border border-slate-200/80 px-2 py-0.5 rounded-md truncate max-w-full">
                          {{ $embed['url'] }}
                        </code>
                      </div>
                      @if (! empty($embed['info_note']))
                        <p class="text-xs text-slate-500 leading-relaxed">
                          @if (! empty($embed['info_note']['label']))
                            <span class="font-semibold text-slate-600">{{ $embed['info_note']['label'] }}</span>
                          @endif
                          {{ $embed['info_note']['text'] ?? '' }}
                          @if (! empty($embed['info_note']['link_url']))
                            <a href="{{ $embed['info_note']['link_url'] }}" target="_blank" rel="noopener noreferrer"
                              class="font-semibold text-blue-700 hover:text-blue-900 underline underline-offset-2 transition">
                              {{ $embed['info_note']['link_label'] ?? $embed['info_note']['link_url'] }}</a>.
                          @endif
                        </p>
                      @endif
                    </div>
                  </div>

                  <div class="flex items-center gap-2 shrink-0 sm:pl-4">
                    <button type="button"
                      onclick="copyLandingLink(@js($embed['url']), this)"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer"
                      title="Copy {{ $embed['name'] }} embed link">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                      </svg>
                      <span data-copy-label>Copy</span>
                    </button>
                  </div>
                </div>
              @endforeach
            @endif
          </div>
        </details>
      </section>
    @endif

  </main>

  <footer class="bg-white border-t border-slate-200 py-4 px-6 text-xs text-slate-400">
    <div class="max-w-5xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
      <span>&copy; {{ now()->year }} First Presbyterian Church Allentown — Tech Team</span>
      <div class="flex items-center gap-4">
        <a href="https://fpcallentown.org" target="_blank" rel="noopener noreferrer" class="text-slate-500 hover:text-slate-800 font-medium transition">
          fpcallentown.org
        </a>
        <span class="text-slate-300" aria-hidden="true">&middot;</span>
        @auth
          <a href="{{ route('dashboard') }}" class="text-slate-500 hover:text-slate-800 font-medium transition">
            Admin Dashboard
          </a>
        @else
          <a href="{{ route('login') }}" class="text-slate-500 hover:text-slate-800 font-medium transition">
            Admin Login
          </a>
        @endauth
      </div>
    </div>
  </footer>

  <script>
    function copyLandingLink(url, buttonElement) {
      const labelEl = buttonElement.querySelector('[data-copy-label]');
      const originalText = labelEl ? labelEl.textContent : '';

      window.copyTextToClipboard(url, () => {
        if (labelEl) {
          labelEl.textContent = 'Copied!';
        }
        buttonElement.classList.remove('border-slate-300', 'bg-white', 'text-slate-700', 'hover:bg-slate-50');
        buttonElement.classList.add('border-emerald-300', 'bg-emerald-50', 'text-emerald-700');

        clearTimeout(buttonElement._copyTimer);
        buttonElement._copyTimer = setTimeout(() => {
          if (labelEl) {
            labelEl.textContent = originalText;
          }
          buttonElement.classList.remove('border-emerald-300', 'bg-emerald-50', 'text-emerald-700');
          buttonElement.classList.add('border-slate-300', 'bg-white', 'text-slate-700', 'hover:bg-slate-50');
        }, 2000);
      });
    }
  </script>
</body>

</html>
