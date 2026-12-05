@extends('layouts.docs')

@section('title', $page->title . ' — Documentation — FPCA Tech Tools')
@section('meta_description', $page->plainExcerpt(155) ?: $page->title . ' — FPCA Tech Documentation')

@section('content')
  <article class="space-y-6">

    @if ($isDraftPreview)
      <div class="rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-xs sm:text-sm text-amber-950 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
          <span class="font-bold uppercase tracking-wide text-[11px] px-2 py-0.5 rounded bg-amber-200 text-amber-900">Draft Preview</span>
          <span>
            @if (! $page->is_published)
              This page is a draft and is only visible to logged-in admins.
            @else
              A parent page in this path is still a draft, so this page is hidden from the public.
            @endif
          </span>
        </div>
        <a href="{{ route('admin.docs.edit', $page) }}" class="font-semibold text-amber-900 underline underline-offset-2">
          Edit in Admin &rarr;
        </a>
      </div>
    @endif

    <!-- Main Article Card -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6 sm:p-8 lg:p-10 space-y-6">

      <!-- Breadcrumbs -->
      <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
        <a href="{{ route('docs.index') }}" class="hover:text-blue-600 font-medium transition">Docs</a>
        @foreach ($breadcrumbs as $crumb)
          <span class="text-slate-300" aria-hidden="true">/</span>
          <a href="{{ $crumb->publicUrl() }}" class="hover:text-blue-600 font-medium transition">
            {{ $crumb->title }}
          </a>
        @endforeach
        <span class="text-slate-300" aria-hidden="true">/</span>
        <span class="text-slate-800 font-semibold">{{ $page->title }}</span>
      </nav>

      <!-- Title & Meta Header -->
      <header class="border-b border-slate-100 pb-5 flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
          <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 leading-tight">
            {{ $page->title }}
          </h1>
          <p class="text-xs text-slate-400">
            Last updated {{ $page->updated_at->format('F j, Y') }}
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <button type="button" onclick="copyCurrentDocLink(@js($page->publicUrl()), this)"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 transition cursor-pointer">
            <span data-copy-label>Copy Link</span>
          </button>

          @auth
            <a href="{{ route('admin.docs.edit', $page) }}"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-xs font-semibold text-blue-700 transition">
              <span>Edit Page</span>
            </a>
          @endauth
        </div>
      </header>

      <!-- Rendered Markdown Body -->
      @if ($page->rendered_content)
        <div class="markdown-content markdown-content--docs text-slate-800">
          {{ $page->rendered_content }}
        </div>
      @elseif ($childPages->isEmpty())
        <p class="text-sm text-slate-400 italic">This page does not have any content yet.</p>
      @endif

      <!-- Child Pages / Subpages Section -->
      @if ($childPages->isNotEmpty())
        <section aria-labelledby="subpages-heading" class="pt-6 border-t border-slate-100 space-y-3">
          <h2 id="subpages-heading" class="text-xs font-bold uppercase tracking-wider text-slate-500">
            In This Section
          </h2>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            @foreach ($childPages as $child)
              @php $childExcerpt = $child->plainExcerpt(110); @endphp
              <a href="{{ $child->publicUrl() }}"
                class="group rounded-xl border border-slate-200 hover:border-blue-300 bg-slate-50/50 hover:bg-blue-50/30 p-4 transition block">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-sm font-bold text-slate-900 group-hover:text-blue-700 transition">
                    {{ $child->title }}
                  </span>
                  <span class="text-slate-400 group-hover:text-blue-600 transition text-xs" aria-hidden="true">&rarr;</span>
                </div>
                @if (! $child->is_published)
                  <span class="inline-block mt-1 text-[10px] font-semibold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">Draft</span>
                @endif
                @if ($childExcerpt !== '')
                  <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                    {{ $childExcerpt }}
                  </p>
                @endif
              </a>
            @endforeach
          </div>
        </section>
      @endif

    </div>

    <!-- Previous / Next Navigation -->
    @if ($previousPage !== null || $nextPage !== null)
      <nav aria-label="Page pagination" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          @if ($previousPage !== null)
            <a href="{{ $previousPage->publicUrl() }}"
              class="block bg-white rounded-xl border border-slate-200/90 hover:border-blue-300 shadow-xs p-4 transition">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">&larr; Previous</div>
              <div class="text-sm font-bold text-slate-900 mt-0.5 truncate">{{ $previousPage->title }}</div>
            </a>
          @endif
        </div>

        <div>
          @if ($nextPage !== null)
            <a href="{{ $nextPage->publicUrl() }}"
              class="block bg-white rounded-xl border border-slate-200/90 hover:border-blue-300 shadow-xs p-4 text-right transition">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Next &rarr;</div>
              <div class="text-sm font-bold text-slate-900 mt-0.5 truncate">{{ $nextPage->title }}</div>
            </a>
          @endif
        </div>
      </nav>
    @endif

  </article>
@endsection

@push('scripts')
  <script>
    function copyCurrentDocLink(url, buttonElement) {
      const labelEl = buttonElement.querySelector('[data-copy-label]');
      const original = labelEl ? labelEl.textContent : 'Copy Link';

      window.copyTextToClipboard(url, () => {
        if (labelEl) labelEl.textContent = 'Copied!';
        buttonElement.classList.add('border-emerald-300', 'bg-emerald-50', 'text-emerald-700');
        setTimeout(() => {
          if (labelEl) labelEl.textContent = original;
          buttonElement.classList.remove('border-emerald-300', 'bg-emerald-50', 'text-emerald-700');
        }, 1800);
      });
    }
  </script>
@endpush
