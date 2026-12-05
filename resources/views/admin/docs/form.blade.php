@extends('layouts.dashboard', [
  'title' => $isEditing ? 'Edit: ' . $page->title : 'New Documentation Page',
])

@section('content')
  <div class="max-w-6xl mx-auto space-y-6">

    <!-- Top Breadcrumb / Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-2 text-xs text-slate-500">
        <a href="{{ route('admin.docs.index') }}" class="font-semibold text-slate-600 hover:text-blue-600 transition">
          &larr; All Documentation Pages
        </a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-800">{{ $isEditing ? 'Edit Page' : 'New Page' }}</span>
      </div>

      @if ($isEditing)
        <div class="flex flex-wrap items-center gap-2">
          <a href="{{ route('admin.docs.create', ['parent' => $page->id]) }}"
            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
            <span>+ Add Child Page</span>
          </a>
          <a href="{{ $page->publicUrl() }}" target="_blank" rel="noopener noreferrer"
            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
            <span>{{ $page->is_published ? 'View Live Page' : 'Preview Draft' }}</span>
            <span aria-hidden="true">&nearr;</span>
          </a>
        </div>
      @endif
    </div>

    @if (session('status'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 px-4 py-3 shadow-xs rounded-r-lg text-sm flex items-center justify-between gap-4">
        <span>{{ session('status') }}</span>
        @if ($isEditing)
          <a href="{{ $page->publicUrl() }}" target="_blank" rel="noopener noreferrer"
            class="text-xs font-semibold text-emerald-800 underline underline-offset-2 shrink-0">
            {{ $page->is_published ? 'Open public page' : 'Preview draft' }} &nearr;
          </a>
        @endif
      </div>
    @endif

    @if ($errors->any())
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3.5 shadow-xs rounded-r-lg text-sm space-y-1">
        <p class="font-bold">Please fix the following before saving:</p>
        <ul class="list-disc pl-5 text-xs space-y-0.5">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST"
      action="{{ $isEditing ? route('admin.docs.update', $page) : route('admin.docs.store') }}"
      id="doc-page-form">
      @csrf
      @if ($isEditing)
        @method('PATCH')
      @endif

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Main Editor Column -->
        <div class="lg:col-span-8 xl:col-span-9 space-y-5">
          <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-5">
            <!-- Title -->
            <div>
              <label for="doc-title-input" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                Page Title
              </label>
              <input type="text" name="title" id="doc-title-input" required maxlength="200"
                value="{{ old('title', $page->title) }}"
                placeholder="e.g. Fellowship Hall Soundboard Setup"
                class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-base font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none">
            </div>

            <!-- WordPress-Style Permalink / Slug Bar -->
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3.5 space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="doc-slug-input" class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                  URL Slug (Permalink)
                </label>
                <button type="button" id="doc-slug-reset-btn"
                  class="text-[11px] font-semibold text-blue-600 hover:text-blue-800 cursor-pointer">
                  Generate from title
                </button>
              </div>

              <div class="flex flex-wrap sm:flex-nowrap items-center gap-1.5">
                <span class="text-xs font-mono text-slate-500 bg-slate-100 border border-slate-200 rounded-md px-2.5 py-2 truncate max-w-full"
                  id="doc-url-prefix">
                  {{ $docsBaseUrl }}/<span id="doc-parent-path-segment"></span>
                </span>
                <input type="text" name="slug" id="doc-slug-input" maxlength="160"
                  value="{{ old('slug', $page->slug) }}"
                  placeholder="auto-generated-from-title"
                  class="flex-1 min-w-[160px] rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm font-mono text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none">
              </div>

              <p class="text-[11px] text-slate-500">
                Lowercase letters, numbers, and hyphens. Changing a parent page's slug automatically updates all of its child URLs.
              </p>
            </div>

            <!-- Markdown Content Editor -->
            @include('admin.docs._markdown-editor', [
              'name' => 'content',
              'rows' => 20,
              'value' => old('content', $page->content),
              'docPageId' => $isEditing ? $page->id : null,
              'recentImages' => $recentImages,
            ])
          </div>
        </div>

        <!-- Page Settings Sidebar (WordPress-style) -->
        <div class="lg:col-span-4 xl:col-span-3 space-y-5 lg:sticky lg:top-20">

          <!-- Publish Box -->
          <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-2">
              Publish
            </h2>

            @php
              $isPublishedChecked = (bool) old('is_published', $page->is_published ?? true);
            @endphp

            <div class="space-y-2.5">
              <label class="flex items-start gap-2.5 p-2.5 rounded-lg border cursor-pointer transition {{ $isPublishedChecked ? 'border-emerald-300 bg-emerald-50/50' : 'border-slate-200 hover:bg-slate-50' }}"
                data-status-option="published">
                <input type="radio" name="is_published" value="1" @checked($isPublishedChecked) class="mt-0.5 accent-emerald-600">
                <div>
                  <div class="text-xs font-bold text-slate-900">Published</div>
                  <div class="text-[11px] text-slate-500">Visible publicly at /docs</div>
                </div>
              </label>

              <label class="flex items-start gap-2.5 p-2.5 rounded-lg border cursor-pointer transition {{ ! $isPublishedChecked ? 'border-amber-300 bg-amber-50/50' : 'border-slate-200 hover:bg-slate-50' }}"
                data-status-option="draft">
                <input type="radio" name="is_published" value="0" @checked(! $isPublishedChecked) class="mt-0.5 accent-amber-600">
                <div>
                  <div class="text-xs font-bold text-slate-900">Draft</div>
                  <div class="text-[11px] text-slate-500">Hidden from public; admins can preview</div>
                </div>
              </label>
            </div>

            <button type="submit"
              class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm py-2.5 px-4 rounded-lg transition shadow-sm active:scale-[0.99] cursor-pointer">
              {{ $isEditing ? 'Save Changes' : 'Create Page' }}
            </button>

            @if ($isEditing)
              <div class="text-[11px] text-slate-400 space-y-1 pt-1 border-t border-slate-100">
                <div>Created: <span class="text-slate-600 font-medium">{{ $page->created_at->format('M j, Y g:i a') }}</span></div>
                <div>Last updated: <span class="text-slate-600 font-medium">{{ $page->updated_at->format('M j, Y g:i a') }}</span></div>
                @if ($page->updater)
                  <div>Edited by: <span class="text-slate-600 font-medium">{{ $page->updater->name ?: $page->updater->username }}</span></div>
                @endif
              </div>
            @endif
          </div>

          <!-- Page Attributes Box -->
          <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-2">
              Page Attributes
            </h2>

            <div>
              <label for="doc-parent-select" class="block text-xs font-bold text-slate-600 mb-1">
                Parent Page
              </label>
              @php
                $selectedParentId = old('parent_id', $page->parent_id);
              @endphp
              <select name="parent_id" id="doc-parent-select"
                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none">
                <option value="">(No parent — Top level)</option>
                @foreach ($parentOptions as $option)
                  <option value="{{ $option['id'] }}" @selected((string) $selectedParentId === (string) $option['id'])>
                    {{ $option['label'] }}
                  </option>
                @endforeach
              </select>
              <p class="text-[11px] text-slate-400 mt-1">
                Nest this page inside a section (e.g. Audio &rarr; Soundboard).
              </p>
            </div>

            <div>
              <label for="doc-order-input" class="block text-xs font-bold text-slate-600 mb-1">
                Menu Order
              </label>
              <input type="number" name="sort_order" id="doc-order-input" min="-9999" max="9999"
                value="{{ old('sort_order', $page->sort_order ?? 0) }}"
                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none">
              <p class="text-[11px] text-slate-400 mt-1">
                Lower numbers appear first. You can also reorder with &uarr;/&darr; arrows on the Pages list.
              </p>
            </div>
          </div>

          @if ($isEditing)
            <!-- Child Pages Quick List -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-3">
              <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                  Child Pages ({{ $childPages->count() }})
                </h2>
                <a href="{{ route('admin.docs.create', ['parent' => $page->id]) }}"
                  class="text-[11px] font-semibold text-blue-600 hover:text-blue-800">
                  + Add
                </a>
              </div>

              @if ($childPages->isEmpty())
                <p class="text-xs text-slate-400">No subpages yet.</p>
              @else
                <ul class="space-y-1.5 text-xs">
                  @foreach ($childPages as $child)
                    <li class="flex items-center justify-between gap-2">
                      <a href="{{ route('admin.docs.edit', $child) }}" class="text-slate-700 hover:text-blue-600 font-medium truncate">
                        {{ $child->title }}
                      </a>
                      @if (! $child->is_published)
                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold shrink-0">Draft</span>
                      @endif
                    </li>
                  @endforeach
                </ul>
              @endif
            </div>
          @endif

        </div>
      </div>
    </form>

    @if ($isEditing)
      <div class="flex justify-end">
        <form method="POST" action="{{ route('admin.docs.destroy', $page) }}"
          onsubmit="return confirm(@js($childPages->isNotEmpty() ? 'Delete "' . $page->title . '"? Its child pages will automatically move up one level.' : 'Delete "' . $page->title . '"? This cannot be undone.'));">
          @csrf
          @method('DELETE')
          <button type="submit"
            class="px-3.5 py-2 rounded-lg border border-red-200 bg-white hover:bg-red-50 text-xs font-semibold text-red-600 transition cursor-pointer">
            Delete Page
          </button>
        </form>
      </div>
    @endif

  </div>
@endsection

@push('scripts')
  <script>
    (() => {
      const titleInput = document.getElementById('doc-title-input');
      const slugInput = document.getElementById('doc-slug-input');
      const resetSlugBtn = document.getElementById('doc-slug-reset-btn');
      const parentSelect = document.getElementById('doc-parent-select');
      const parentPathEl = document.getElementById('doc-parent-path-segment');
      const parentPaths = @json($parentPaths);
      const isEditing = @json($isEditing);

      const slugify = (text) =>
        String(text || '')
          .toLowerCase()
          .normalize('NFKD')
          .replace(/[\u0300-\u036f]/g, '')
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/^-+|-+$/g, '')
          .slice(0, 160);

      let slugTouched = isEditing || (slugInput.value.trim() !== '');

      titleInput?.addEventListener('input', () => {
        if (!slugTouched) {
          slugInput.value = slugify(titleInput.value);
        }
      });

      slugInput?.addEventListener('input', () => {
        slugTouched = slugInput.value.trim() !== '';
      });

      resetSlugBtn?.addEventListener('click', () => {
        slugInput.value = slugify(titleInput.value);
        slugTouched = false;
        slugInput.focus();
      });

      const syncParentPathPreview = () => {
        if (!parentSelect || !parentPathEl) return;
        const selectedId = parentSelect.value;
        const parentPath = selectedId && parentPaths[selectedId] ? parentPaths[selectedId] : '';
        parentPathEl.textContent = parentPath ? `${parentPath}/` : '';
      };

      parentSelect?.addEventListener('change', syncParentPathPreview);
      syncParentPathPreview();

      // Highlight selected Publish/Draft radio cards
      document.querySelectorAll('input[name="is_published"]').forEach((radio) => {
        radio.addEventListener('change', () => {
          const isPub = document.querySelector('input[name="is_published"]:checked')?.value === '1';
          const pubCard = document.querySelector('[data-status-option="published"]');
          const draftCard = document.querySelector('[data-status-option="draft"]');
          if (pubCard) {
            pubCard.classList.toggle('border-emerald-300', isPub);
            pubCard.classList.toggle('bg-emerald-50/50', isPub);
            pubCard.classList.toggle('border-slate-200', !isPub);
          }
          if (draftCard) {
            draftCard.classList.toggle('border-amber-300', !isPub);
            draftCard.classList.toggle('bg-amber-50/50', !isPub);
            draftCard.classList.toggle('border-slate-200', isPub);
          }
        });
      });
    })();
  </script>
@endpush
