@extends('layouts.dashboard')

@section('content')
  <div class="max-w-6xl mx-auto space-y-6">

    @if (session('status'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 px-4 py-3.5 shadow-xs flex items-center justify-between gap-4 rounded-r-lg text-sm">
        <span>{{ session('status') }}</span>
        <a href="{{ route('admin.docs.index', array_filter(['tab' => $tab === 'media' ? 'media' : null])) }}"
          class="text-emerald-700 hover:text-emerald-900 font-bold px-1">&times;</a>
      </div>
    @endif

    @if ($errors->any())
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3.5 shadow-xs rounded-r-lg text-sm">
        {{ $errors->first() }}
      </div>
    @endif

    <!-- Header Bar -->
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Documentation Manager</h1>
        <p class="text-xs text-slate-500 mt-1">
          Create and organize public pages at
          <a href="{{ route('docs.index') }}" target="_blank" rel="noopener noreferrer"
            class="font-mono text-blue-600 hover:text-blue-800 underline underline-offset-2">/docs</a>
          with WordPress-style hierarchy, custom slugs, Markdown, and photos.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <a href="{{ route('docs.index') }}" target="_blank" rel="noopener noreferrer"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition shadow-xs">
          <span>View Public Docs</span>
          <span aria-hidden="true">&nearr;</span>
        </a>
        <a href="{{ route('admin.docs.create') }}"
          class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition shadow-sm">
          <span aria-hidden="true">+</span>
          <span>New Page</span>
        </a>
      </div>
    </div>

    <!-- Tabs & Summary Pills -->
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-3">
      <div class="inline-flex items-center rounded-lg bg-slate-200/70 p-1 text-xs font-semibold">
        <a href="{{ route('admin.docs.index') }}"
          class="px-3.5 py-1.5 rounded-md transition {{ $tab === 'pages' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
          Pages
          <span class="ml-1 text-[11px] font-bold {{ $tab === 'pages' ? 'text-blue-600' : 'text-slate-400' }}">{{ $stats['total'] }}</span>
        </a>
        <a href="{{ route('admin.docs.index', ['tab' => 'media']) }}"
          class="px-3.5 py-1.5 rounded-md transition {{ $tab === 'media' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
          Uploaded Photos
          <span class="ml-1 text-[11px] font-bold {{ $tab === 'media' ? 'text-blue-600' : 'text-slate-400' }}">{{ $stats['images'] }}</span>
        </a>
      </div>

      @if ($tab === 'pages')
        <div class="flex flex-wrap items-center gap-2 text-xs">
          <a href="{{ route('admin.docs.index', array_filter(['q' => $search !== '' ? $search : null])) }}"
            class="px-2.5 py-1 rounded-full font-semibold transition {{ $statusFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            All ({{ $stats['total'] }})
          </a>
          <a href="{{ route('admin.docs.index', array_filter(['status' => 'published', 'q' => $search !== '' ? $search : null])) }}"
            class="px-2.5 py-1 rounded-full font-semibold transition {{ $statusFilter === 'published' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Published ({{ $stats['published'] }})
          </a>
          <a href="{{ route('admin.docs.index', array_filter(['status' => 'draft', 'q' => $search !== '' ? $search : null])) }}"
            class="px-2.5 py-1 rounded-full font-semibold transition {{ $statusFilter === 'draft' ? 'bg-amber-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Drafts ({{ $stats['drafts'] }})
          </a>
        </div>
      @endif
    </div>

    @if ($tab === 'pages')
      <!-- Search Filter -->
      <form method="GET" action="{{ route('admin.docs.index') }}" class="flex flex-wrap items-center gap-2.5">
        @if ($statusFilter !== 'all')
          <input type="hidden" name="status" value="{{ $statusFilter }}">
        @endif
        <div class="relative flex-1 min-w-[220px] max-w-md">
          <input type="search" name="q" value="{{ $search }}" placeholder="Search pages by title, slug, or content..."
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none">
        </div>
        <button type="submit"
          class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold transition cursor-pointer">
          Search
        </button>
        @if ($isFiltered)
          <a href="{{ route('admin.docs.index') }}"
            class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 transition">
            Clear
          </a>
        @endif
      </form>

      <!-- Pages Hierarchy Table -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 font-bold text-[10px] uppercase tracking-widest">
              <tr>
                <th class="px-5 py-3.5">Page Title &amp; Hierarchy</th>
                <th class="px-5 py-3.5">Public URL</th>
                <th class="px-5 py-3.5 w-32">Status</th>
                @if (! $isFiltered)
                  <th class="px-5 py-3.5 w-28 text-center">Order</th>
                @endif
                <th class="px-5 py-3.5 w-36">Updated</th>
                <th class="px-5 py-3.5 text-right w-52">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
              @forelse ($rows as $row)
                @php
                  $doc = $row['page'];
                  $depth = $row['depth'];
                  $publicUrl = $doc->publicUrl();
                @endphp
                <tr class="hover:bg-slate-50/70 transition-colors">
                  <td class="px-5 py-3.5">
                    <div class="flex items-center gap-1.5" style="padding-left: {{ $depth * 1.25 }}rem;">
                      @if ($depth > 0)
                        <span class="text-slate-300 font-mono select-none shrink-0" aria-hidden="true">{{ str_repeat('—', $depth) }}</span>
                      @endif
                      <div class="min-w-0">
                        <a href="{{ route('admin.docs.edit', $doc) }}"
                          class="font-semibold text-slate-900 hover:text-blue-600 transition">
                          {{ $doc->title }}
                        </a>
                        @if ($row['has_draft_ancestor'])
                          <span class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200"
                            title="Hidden from public docs until its parent page is published">
                            Parent is Draft
                          </span>
                        @endif
                      </div>
                    </div>
                  </td>

                  <td class="px-5 py-3.5">
                    <div class="flex items-center gap-1.5 max-w-xs">
                      <code class="text-[11px] font-mono text-slate-600 bg-slate-100 border border-slate-200/80 px-2 py-0.5 rounded truncate">
                        /docs/{{ $doc->full_path }}
                      </code>
                      <button type="button" onclick="copyDocUrl(@js($publicUrl), this)"
                        class="text-slate-400 hover:text-blue-600 transition cursor-pointer shrink-0"
                        title="Copy public link">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                        </svg>
                      </button>
                    </div>
                  </td>

                  <td class="px-5 py-3.5 whitespace-nowrap">
                    @if ($doc->is_published)
                      <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Published
                      </span>
                    @else
                      <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        Draft
                      </span>
                    @endif
                  </td>

                  @if (! $isFiltered)
                    <td class="px-5 py-3.5 whitespace-nowrap text-center">
                      <div class="inline-flex items-center gap-1">
                        <form method="POST" action="{{ route('admin.docs.reorder', $doc) }}">
                          @csrf
                          <input type="hidden" name="direction" value="up">
                          <button type="submit"
                            @disabled($row['sibling_index'] === 0)
                            title="Move up"
                            class="px-1.5 py-0.5 rounded border border-slate-200 text-[11px] leading-none transition {{ $row['sibling_index'] === 0 ? 'text-slate-300 bg-slate-50 cursor-not-allowed' : 'text-slate-600 bg-white hover:bg-slate-100 cursor-pointer' }}">
                            &uarr;
                          </button>
                        </form>
                        <form method="POST" action="{{ route('admin.docs.reorder', $doc) }}">
                          @csrf
                          <input type="hidden" name="direction" value="down">
                          <button type="submit"
                            @disabled($row['sibling_index'] >= $row['sibling_count'] - 1)
                            title="Move down"
                            class="px-1.5 py-0.5 rounded border border-slate-200 text-[11px] leading-none transition {{ $row['sibling_index'] >= $row['sibling_count'] - 1 ? 'text-slate-300 bg-slate-50 cursor-not-allowed' : 'text-slate-600 bg-white hover:bg-slate-100 cursor-pointer' }}">
                            &darr;
                          </button>
                        </form>
                      </div>
                    </td>
                  @endif

                  <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-500">
                    <div>{{ $doc->updated_at->format('M j, Y') }}</div>
                    <div class="text-[10px] text-slate-400">{{ $doc->updated_at->format('g:i a') }}</div>
                  </td>

                  <td class="px-5 py-3.5 whitespace-nowrap text-right">
                    <div class="inline-flex items-center gap-1.5 text-xs font-semibold">
                      <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer"
                        class="px-2.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 transition"
                        title="{{ $doc->is_published ? 'View public page' : 'Preview draft page' }}">
                        {{ $doc->is_published ? 'View' : 'Preview' }}
                      </a>
                      <a href="{{ route('admin.docs.edit', $doc) }}"
                        class="px-2.5 py-1 rounded-md bg-blue-50 hover:bg-blue-100 text-blue-700 transition">
                        Edit
                      </a>
                      <a href="{{ route('admin.docs.create', ['parent' => $doc->id]) }}"
                        class="px-2 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 transition"
                        title="Create a child page under {{ $doc->title }}">
                        + Child
                      </a>
                      <form method="POST" action="{{ route('admin.docs.destroy', $doc) }}" class="inline"
                        onsubmit="return confirm(@js($row['has_children'] ? 'Delete "' . $doc->title . '"? Its child pages will automatically move up one level.' : 'Delete "' . $doc->title . '"? This cannot be undone.'));">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                          class="px-2 py-1 rounded-md text-slate-400 hover:text-red-600 hover:bg-red-50 transition cursor-pointer"
                          title="Delete page">
                          &times;
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="{{ $isFiltered ? 5 : 6 }}" class="px-6 py-12 text-center">
                    @if ($isFiltered)
                      <p class="text-sm font-semibold text-slate-700">No documentation pages match your filter.</p>
                      <p class="text-xs text-slate-500 mt-1">Try a different search term or reset your filters.</p>
                    @else
                      <p class="text-sm font-semibold text-slate-700">No documentation pages yet.</p>
                      <p class="text-xs text-slate-500 mt-1 mb-4">Create your first guide, manual, or top-level section to start building your public docs.</p>
                      <a href="{{ route('admin.docs.create') }}"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                        <span>+ Create First Page</span>
                      </a>
                    @endif
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    @else
      <!-- Uploaded Photos Library Tab -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-base font-bold text-slate-900">Uploaded Documentation Photos</h2>
            <p class="text-xs text-slate-500 mt-0.5">
              Photos uploaded inside the page editor appear here. Copy Markdown to reuse any photo, or remove unused files.
            </p>
          </div>
          <label class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition cursor-pointer shadow-xs">
            <span>+ Upload Photo</span>
            <input type="file" accept="image/png,image/jpeg,image/gif,image/webp" class="hidden"
              data-standalone-image-upload
              data-upload-url="{{ route('admin.docs.images.store') }}"
              data-csrf-token="{{ csrf_token() }}">
          </label>
        </div>

        <div id="standalone-upload-status" class="hidden rounded-lg px-3.5 py-2.5 text-xs font-medium"></div>

        @if ($images->isEmpty())
          <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 py-12 px-6 text-center">
            <p class="text-sm font-semibold text-slate-700">No photos uploaded yet</p>
            <p class="text-xs text-slate-500 mt-1">
              You can upload photos here, or simply drag &amp; drop, paste screenshots, or click "Photo" while editing any documentation page.
            </p>
          </div>
        @else
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @foreach ($images as $image)
              @php
                $apiData = $image->toApiArray();
              @endphp
              <div class="rounded-xl border border-slate-200 overflow-hidden bg-white flex flex-col">
                <a href="{{ $image->url }}" target="_blank" rel="noopener noreferrer"
                  class="block aspect-video bg-slate-100 overflow-hidden border-b border-slate-100">
                  <img src="{{ $image->url }}" alt="{{ $apiData['alt_text'] }}" class="w-full h-full object-cover hover:scale-[1.02] transition">
                </a>
                <div class="p-3 flex-1 flex flex-col justify-between gap-2.5">
                  <div>
                    <p class="text-xs font-semibold text-slate-800 truncate" title="{{ $image->original_name }}">
                      {{ $image->original_name }}
                    </p>
                    <p class="text-[11px] text-slate-400 mt-0.5">
                      {{ $image->formatted_size }} &middot; {{ $image->created_at->format('M j, Y') }}
                    </p>
                  </div>
                  <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="copyDocMarkdown(@js($apiData['markdown']), this)"
                      class="flex-1 px-2.5 py-1 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-[11px] font-semibold text-slate-700 transition cursor-pointer">
                      Copy Markdown
                    </button>
                    <form method="POST" action="{{ route('admin.docs.images.destroy', $image) }}"
                      onsubmit="return confirm('Delete this photo from the server? Any pages linking to it will show a broken image.');">
                      @csrf
                      @method('DELETE')
                      <button type="submit"
                        class="px-2 py-1 rounded-md text-[11px] font-semibold text-red-600 hover:bg-red-50 transition cursor-pointer">
                        Delete
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    @endif

  </div>
@endsection

@push('scripts')
  <script>
    function copyDocUrl(url, buttonElement) {
      window.copyTextToClipboard(url, () => {
        const original = buttonElement.innerHTML;
        buttonElement.classList.remove('text-slate-400', 'hover:text-blue-600');
        buttonElement.classList.add('text-emerald-600');
        buttonElement.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>';
        setTimeout(() => {
          buttonElement.classList.remove('text-emerald-600');
          buttonElement.classList.add('text-slate-400', 'hover:text-blue-600');
          buttonElement.innerHTML = original;
        }, 1800);
      });
    }

    function copyDocMarkdown(markdown, buttonElement) {
      const originalText = buttonElement.textContent;
      window.copyTextToClipboard(markdown, () => {
        buttonElement.textContent = 'Copied!';
        buttonElement.classList.add('border-emerald-300', 'bg-emerald-50', 'text-emerald-700');
        setTimeout(() => {
          buttonElement.textContent = originalText;
          buttonElement.classList.remove('border-emerald-300', 'bg-emerald-50', 'text-emerald-700');
        }, 1800);
      });
    }

    const standaloneInput = document.querySelector('[data-standalone-image-upload]');
    if (standaloneInput) {
      standaloneInput.addEventListener('change', async (event) => {
        const file = event.target.files?.[0];
        if (!file) return;

        const statusEl = document.getElementById('standalone-upload-status');
        statusEl.className = 'rounded-lg px-3.5 py-2.5 text-xs font-medium bg-blue-50 text-blue-800 border border-blue-200';
        statusEl.textContent = `Uploading ${file.name}...`;

        const formData = new FormData();
        formData.append('image', file);

        try {
          const response = await fetch(standaloneInput.dataset.uploadUrl, {
            method: 'POST',
            headers: {
              'X-CSRF-TOKEN': standaloneInput.dataset.csrfToken,
              'Accept': 'application/json',
            },
            body: formData,
          });
          const payload = await response.json();
          if (!response.ok) {
            throw new Error(payload?.errors?.image?.[0] || payload?.message || 'Upload failed.');
          }
          window.location.reload();
        } catch (err) {
          statusEl.className = 'rounded-lg px-3.5 py-2.5 text-xs font-medium bg-red-50 text-red-800 border border-red-200';
          statusEl.textContent = err.message || 'Could not upload photo.';
        } finally {
          standaloneInput.value = '';
        }
      });
    }
  </script>
@endpush
