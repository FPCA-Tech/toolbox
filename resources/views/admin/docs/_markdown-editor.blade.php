@php
  $editorRows = $rows ?? 18;
  $editorValue = $value ?? '';
  $editorName = $name ?? 'content';
  $docPageId = $docPageId ?? null;
  $recentImages = $recentImages ?? collect();
@endphp

<div data-markdown-editor
  data-doc-image-upload-url="{{ route('admin.docs.images.store') }}"
  data-doc-image-list-url="{{ route('admin.docs.images.index') }}"
  data-doc-page-id="{{ $docPageId ?? '' }}"
  data-csrf-token="{{ csrf_token() }}"
  class="space-y-2">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <label for="doc-content-textarea" class="block text-xs font-bold uppercase tracking-wider text-slate-500">
      Page Content (Markdown)
    </label>
    <span class="text-[11px] text-slate-400">
      Tip: Drag &amp; drop or paste (<kbd class="px-1 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px]">Ctrl+V</kbd>) screenshots directly into the editor
    </span>
  </div>

  <div data-doc-dropzone class="relative rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:ring-2 focus-within:ring-blue-500/25 focus-within:border-blue-400 transition">
    <!-- Drag & Drop Overlay -->
    <div data-doc-drop-overlay
      class="hidden pointer-events-none absolute inset-0 z-20 bg-blue-50/90 border-2 border-dashed border-blue-500 rounded-xl flex items-center justify-center">
      <div class="bg-white/95 px-4 py-2.5 rounded-lg shadow-sm border border-blue-200 text-sm font-bold text-blue-700 flex items-center gap-2">
        <span aria-hidden="true">📷</span>
        <span>Drop photo to upload &amp; insert</span>
      </div>
    </div>

    <!-- Toolbar Row -->
    <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-2 bg-slate-50 border-b border-slate-200">
      <!-- Write / Preview Tabs -->
      <div class="inline-flex items-center rounded-md bg-slate-200/70 p-0.5 text-xs font-semibold" role="tablist">
        <button type="button" role="tab" aria-selected="true" data-markdown-tab="write"
          class="px-3 py-1 rounded bg-white text-slate-900 shadow-xs transition cursor-pointer">
          Write
        </button>
        <button type="button" role="tab" aria-selected="false" data-markdown-tab="preview"
          class="px-3 py-1 rounded text-slate-500 hover:text-slate-800 transition cursor-pointer">
          Preview
        </button>
      </div>

      <!-- Formatting + Image Toolbar -->
      <div data-markdown-toolbar class="flex flex-wrap items-center gap-0.5 text-xs text-slate-600">
        <button type="button" data-markdown-action="bold" title="Bold (Ctrl+B)"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-bold transition cursor-pointer">
          B
        </button>
        <button type="button" data-markdown-action="italic" title="Italic (Ctrl+I)"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 italic font-serif transition cursor-pointer">
          I
        </button>
        <button type="button" data-markdown-action="h2" title="Section Heading (H2)"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-bold transition cursor-pointer">
          H2
        </button>
        <button type="button" data-markdown-action="heading" title="Subheading (H3)"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-bold transition cursor-pointer">
          H3
        </button>
        <span class="w-px h-4 bg-slate-300 mx-1" aria-hidden="true"></span>
        <button type="button" data-markdown-action="ul" title="Bullet list"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-medium transition cursor-pointer">
          &bull; List
        </button>
        <button type="button" data-markdown-action="ol" title="Numbered list"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-medium transition cursor-pointer">
          1. List
        </button>
        <button type="button" data-markdown-action="task" title="Checklist"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-medium transition cursor-pointer">
          &#9745;
        </button>
        <button type="button" data-markdown-action="quote" title="Callout / Quote"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-medium transition cursor-pointer">
          &ldquo; Quote
        </button>
        <span class="w-px h-4 bg-slate-300 mx-1" aria-hidden="true"></span>
        <button type="button" data-markdown-action="link" title="Insert link"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-medium transition cursor-pointer">
          Link
        </button>
        <button type="button" data-markdown-action="code" title="Inline code or code block"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-mono transition cursor-pointer">
          &lt;&gt;
        </button>
        <span class="w-px h-4 bg-slate-300 mx-1" aria-hidden="true"></span>
        <button type="button" data-doc-upload-trigger title="Upload photo from your device"
          class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold transition cursor-pointer">
          <span aria-hidden="true">📷</span>
          <span>Add Photo</span>
        </button>
        <button type="button" data-doc-library-toggle title="Insert a previously uploaded photo"
          class="inline-flex items-center gap-1 px-2.5 py-1 rounded hover:bg-slate-200/70 text-slate-700 font-semibold transition cursor-pointer">
          <span aria-hidden="true">🖼️</span>
          <span>Library</span>
        </button>
        <input type="file" accept="image/png,image/jpeg,image/gif,image/webp" multiple class="hidden" data-doc-image-input>
      </div>
    </div>

    <!-- Upload Status Bar -->
    <div data-doc-upload-status class="hidden px-3.5 py-2 text-xs font-medium border-b"></div>

    <!-- Collapsible Media Library Drawer -->
    <div data-doc-library-panel class="hidden border-b border-slate-200 bg-slate-50/90 p-3.5 space-y-2.5">
      <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-bold text-slate-700">Photo Library — click any photo to insert into your page</span>
        <button type="button" data-doc-library-toggle class="text-xs font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">
          Close &times;
        </button>
      </div>

      <div data-doc-library-grid class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 gap-2.5 max-h-56 overflow-y-auto pr-1">
        @forelse ($recentImages as $img)
          @php $imgData = $img->toApiArray(); @endphp
          <div data-doc-library-item="{{ $img->id }}" class="group relative rounded-lg border border-slate-200 bg-white overflow-hidden">
            <button type="button"
              data-doc-insert-markdown="{{ $imgData['markdown'] }}"
              class="block w-full text-left cursor-pointer focus:outline-none">
              <div class="aspect-video bg-slate-100 overflow-hidden">
                <img src="{{ $imgData['url'] }}" alt="{{ $imgData['alt_text'] }}" class="w-full h-full object-cover group-hover:scale-105 transition">
              </div>
              <div class="px-2 py-1.5">
                <p class="text-[10px] font-semibold text-slate-700 truncate" title="{{ $imgData['original_name'] }}">{{ $imgData['original_name'] }}</p>
                <p class="text-[10px] text-blue-600 font-semibold">Click to insert</p>
              </div>
            </button>
            <button type="button"
              data-doc-delete-image="{{ $imgData['delete_url'] }}"
              data-doc-image-id="{{ $img->id }}"
              title="Delete photo"
              class="absolute top-1 right-1 h-5 w-5 rounded-full bg-slate-900/75 hover:bg-red-600 text-white text-xs leading-none flex items-center justify-center opacity-0 group-hover:opacity-100 transition cursor-pointer">
              &times;
            </button>
          </div>
        @empty
          <p data-doc-library-empty class="col-span-full text-xs text-slate-500 italic py-4 text-center">
            No photos uploaded yet. Click <strong>Add Photo</strong>, drag an image here, or paste a screenshot!
          </p>
        @endforelse
      </div>
    </div>

    <!-- Write Panel -->
    <div data-markdown-panel="write">
      <textarea id="doc-content-textarea" name="{{ $editorName }}" rows="{{ $editorRows }}" data-markdown-textarea
        placeholder="Write your documentation in Markdown...&#10;&#10;## Getting Started&#10;1. Power on the audio rack&#10;2. Load the **Sunday Default** scene&#10;&#10;Drag & drop or paste screenshots directly here to upload and embed photos."
        class="block w-full px-4 py-3.5 text-sm text-slate-800 bg-white border-0 focus:outline-none focus:ring-0 font-mono leading-relaxed resize-y">{{ $editorValue }}</textarea>
    </div>

    <!-- Preview Panel -->
    <div data-markdown-panel="preview" data-markdown-preview data-preview-style="docs"
      class="hidden min-h-[320px] px-5 py-4 bg-white">
      <p class="text-slate-400 italic text-sm">Nothing to preview yet.</p>
    </div>
  </div>
</div>
