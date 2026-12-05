<ul class="{{ $level > 0 ? 'mt-0.5 ml-3 pl-2.5 border-l border-slate-200 space-y-0.5' : 'space-y-0.5' }}">
  @foreach ($nodes as $node)
    @php
      $itemPage = $node['page'];
      $children = $node['children'];
      $isActive = $activePage !== null && $activePage->id === $itemPage->id;
      $isInActiveBranch = in_array($itemPage->id, $activeAncestorIds, true);
    @endphp
    <li>
      <a href="{{ $itemPage->publicUrl() }}"
        @if ($isActive) aria-current="page" @endif
        class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg text-xs sm:text-[13px] leading-snug transition {{ $isActive ? 'bg-blue-50 text-blue-700 font-bold' : ($isInActiveBranch ? 'text-slate-900 font-semibold hover:bg-slate-100' : ($level === 0 ? 'text-slate-700 font-semibold hover:bg-slate-100 hover:text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900')) }}">
        <span class="truncate">{{ $itemPage->title }}</span>
      </a>

      @if (! empty($children))
        @include('docs._nav-tree', [
          'nodes' => $children,
          'activePage' => $activePage,
          'activeAncestorIds' => $activeAncestorIds,
          'level' => $level + 1,
        ])
      @endif
    </li>
  @endforeach
</ul>
