@extends('layouts.dashboard')

@section('content')
  <div class="max-w-6xl mx-auto">

    @if (session('status'))
      <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-800 p-4 mb-6 shadow-sm flex justify-between rounded-r">
        <span>{{ session('status') }}</span>
        <a href="{{ route('admin.links.index') }}" class="px-2 font-bold hover:text-emerald-600">&times;</a>
      </div>
    @endif

    @if ($errors->any())
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 mb-6 shadow-sm rounded-r text-sm">
        {{ $errors->first() }}
      </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">

      <div class="lg:col-span-1">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
          <h2 class="text-lg font-bold mb-4 text-slate-800 border-b pb-2">Schedule Link</h2>
          <form method="POST" action="{{ route('admin.links.store') }}" enctype="multipart/form-data" class="space-y-4" id="linkForm">
            @csrf

            <div>
              <label for="slugSelect" class="block text-xs font-bold text-slate-500 uppercase">Slug</label>
              <select name="slug" id="slugSelect" required onchange="toggleInputs()" class="mt-1 block w-full border-slate-300 rounded-lg shadow-sm p-2.5 border focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                @foreach ($allowedSlugs as $slugKey => $slugLabel)
                  <option value="{{ $slugKey }}" @selected(old('slug') === $slugKey)>{{ $slugLabel }}</option>
                @endforeach
              </select>
            </div>

            <div id="youtubeInputGroup">
              <label for="youtube_id" class="block text-xs font-bold text-slate-500 uppercase">YouTube Video ID</label>
              <input type="text" name="youtube_id" id="youtube_id" value="{{ old('youtube_id') }}" placeholder="e.g. dQw4w9WgXcQ" class="mt-1 block w-full border-slate-300 rounded-lg shadow-sm p-2.5 border focus:ring-2 focus:ring-blue-500 outline-none text-sm font-mono">
              <p class="text-[10px] text-slate-400 mt-1 italic">Auto-generates the autoplay embed link.</p>
            </div>

            <div id="urlInputGroup" class="hidden">
              <label for="target_url" class="block text-xs font-bold text-slate-500 uppercase">Destination URL</label>
              <input type="url" name="target_url" id="target_url" value="{{ old('target_url') }}" placeholder="https://..." class="mt-1 block w-full border-slate-300 rounded-lg shadow-sm p-2.5 border focus:ring-2 focus:ring-blue-500 outline-none text-sm">
            </div>

            <div id="uploadInputGroup" class="hidden bg-slate-50 p-4 rounded-lg border border-dashed border-slate-300 text-center">
              <label for="pdf" class="block text-xs font-bold text-slate-500 uppercase mb-2 italic">— OR — PDF Upload</label>
              <input type="file" name="pdf" id="pdf" accept="application/pdf" class="block w-full text-xs text-slate-500 cursor-pointer">
            </div>

            <div>
              <label for="active_at" class="block text-xs font-bold text-slate-500 uppercase">Go Live ({{ now()->format('T') }})</label>
              <input type="datetime-local" name="active_at" id="active_at" value="{{ old('active_at') }}" required class="mt-1 block w-full border-slate-300 rounded-lg shadow-sm p-2.5 border focus:ring-2 focus:ring-blue-500 outline-none text-sm">
            </div>

            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-blue-700 transition-all shadow-md active:scale-95 cursor-pointer">
              Update Redirect
            </button>
          </form>
        </div>
      </div>

      <div class="lg:col-span-3">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
          <table class="min-w-full divide-y divide-slate-200 text-sm text-left">
            <thead class="bg-slate-50 text-slate-400 font-bold text-[10px] uppercase tracking-widest">
              <tr>
                <th class="px-6 py-4 w-32">Status</th>
                <th class="px-6 py-4">Slug / Time</th>
                <th class="px-6 py-4">Target Destination</th>
                <th class="px-6 py-4 text-center w-24">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
              @forelse ($links as $item)
                @php
                  $row = $item['model'];
                  $status = $item['status'];
                @endphp
                <tr class="{{ $item['rowBg'] }} transition-colors">
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-3 py-1 text-[10px] font-bold rounded-full {{ $item['badgeClasses'] }} uppercase italic tracking-tighter">
                      {{ $item['badgeLabel'] }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="font-bold {{ $status === 'live' ? 'text-emerald-900' : 'text-blue-900' }}">/{{ $row->slug }}</div>
                    <div class="text-[10px] text-slate-400 font-mono">{{ $row->active_at->format('M j — g:i a') }}</div>
                  </td>
                  <td class="px-6 py-4">
                    <div class="text-[11px] truncate w-48 hover:w-auto hover:whitespace-normal">
                      <a href="{{ $row->target_url }}" target="_blank" rel="noopener noreferrer" class="hover:underline italic {{ $status === 'live' ? 'text-emerald-600' : 'text-blue-400 opacity-70' }}">
                        {{ $row->target_url }}
                      </a>
                    </div>
                  </td>
                  <td class="px-6 py-4 text-center whitespace-nowrap">
                    <div class="flex items-center justify-center space-x-3">
                      <button type="button" onclick="copySlug(@js($row->slug), this)" class="text-slate-400 hover:text-blue-600 cursor-pointer" title="Copy Short Link">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                        </svg>
                      </button>
                      <form method="POST" action="{{ route('admin.links.destroy', $row) }}" class="inline" onsubmit="return confirm('Delete this record?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-slate-300 hover:text-red-500 cursor-pointer" title="Delete Record">
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                          </svg>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="px-6 py-10 text-center text-xs text-slate-400">
                    No redirect links scheduled yet.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    const REDIRECT_BASE_URL = @json($redirectBaseUrl);
    const LIVESTREAM_SLUGS = @json($livestreamSlugs);

    function toggleInputs() {
      const isLivestream = LIVESTREAM_SLUGS.includes(document.getElementById('slugSelect').value);
      document.getElementById('youtubeInputGroup').classList.toggle('hidden', !isLivestream);
      document.getElementById('urlInputGroup').classList.toggle('hidden', isLivestream);
      document.getElementById('uploadInputGroup').classList.toggle('hidden', isLivestream);
    }

    function copySlug(slug, buttonElement) {
      window.copyTextToClipboard(`${REDIRECT_BASE_URL}${slug}`, () => {
        const originalSvg = buttonElement.innerHTML;
        buttonElement.classList.remove('text-slate-400', 'hover:text-blue-600');
        buttonElement.classList.add('text-emerald-500');
        buttonElement.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>';
        setTimeout(() => {
          buttonElement.classList.remove('text-emerald-500');
          buttonElement.classList.add('text-slate-400', 'hover:text-blue-600');
          buttonElement.innerHTML = originalSvg;
        }, 2000);
      });
    }

    toggleInputs();
  </script>
@endpush
