@php
  $editorRows = $rows ?? 4;
  $editorValue = $value ?? '';
  $editorLabel = $label ?? 'Tech Director Notes / Resolution';
@endphp

<div data-markdown-editor data-preview-url="{{ route('admin.logbook.preview-markdown') }}" data-csrf-token="{{ csrf_token() }}" class="space-y-1.5">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
      {{ $editorLabel }}
    </label>
    <span class="text-[10px] font-medium text-slate-400">Markdown supported</span>
  </div>

  <div class="rounded-lg border border-slate-300 bg-white overflow-hidden focus-within:ring-2 focus-within:ring-blue-500/30 focus-within:border-blue-400 transition">
    <div class="flex flex-wrap items-center justify-between gap-2 px-2 py-1.5 bg-slate-50 border-b border-slate-200">
      <!-- Write / Preview Tabs -->
      <div class="inline-flex items-center rounded-md bg-slate-200/70 p-0.5 text-[11px] font-semibold" role="tablist">
        <button type="button" role="tab" aria-selected="true" data-markdown-tab="write"
          class="px-2.5 py-1 rounded bg-white text-slate-900 shadow-xs transition cursor-pointer">
          Write
        </button>
        <button type="button" role="tab" aria-selected="false" data-markdown-tab="preview"
          class="px-2.5 py-1 rounded text-slate-500 hover:text-slate-800 transition cursor-pointer">
          Preview
        </button>
      </div>

      <!-- Formatting Toolbar -->
      <div data-markdown-toolbar class="flex flex-wrap items-center gap-0.5 text-[11px] text-slate-600">
        <button type="button" data-markdown-action="bold" title="Bold (Ctrl+B)"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-bold transition cursor-pointer">
          B
        </button>
        <button type="button" data-markdown-action="italic" title="Italic (Ctrl+I)"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 italic font-serif transition cursor-pointer">
          I
        </button>
        <button type="button" data-markdown-action="heading" title="Heading"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-bold transition cursor-pointer">
          H
        </button>
        <span class="w-px h-3.5 bg-slate-300 mx-0.5" aria-hidden="true"></span>
        <button type="button" data-markdown-action="ul" title="Bullet list"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-medium transition cursor-pointer">
          &bull; List
        </button>
        <button type="button" data-markdown-action="ol" title="Numbered list"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-medium transition cursor-pointer">
          1. List
        </button>
        <button type="button" data-markdown-action="task" title="Checklist item"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-medium transition cursor-pointer">
          &#9745; Task
        </button>
        <span class="w-px h-3.5 bg-slate-300 mx-0.5" aria-hidden="true"></span>
        <button type="button" data-markdown-action="link" title="Insert link"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-medium transition cursor-pointer">
          Link
        </button>
        <button type="button" data-markdown-action="code" title="Inline code or code block"
          class="px-2 py-1 rounded hover:bg-slate-200/70 hover:text-slate-900 font-mono transition cursor-pointer">
          &lt;&gt;
        </button>
      </div>
    </div>

    <!-- Write Panel -->
    <div data-markdown-panel="write">
      <textarea name="admin_notes" rows="{{ $editorRows }}" data-markdown-textarea
        placeholder="Troubleshooting steps, parts ordered, fix applied... Supports **bold**, lists, checklists (- [x] Done), links, and `code`."
        class="block w-full px-3 py-2.5 text-xs sm:text-sm text-slate-800 bg-white border-0 focus:outline-none focus:ring-0 font-mono leading-relaxed resize-y">{{ $editorValue }}</textarea>
    </div>

    <!-- Preview Panel -->
    <div data-markdown-panel="preview" data-markdown-preview class="hidden min-h-[104px] px-3.5 py-3 bg-slate-50/50">
      <p class="text-slate-400 italic text-xs">Nothing to preview yet.</p>
    </div>
  </div>
</div>
