@php
    // Sort link for one column heading. $sort/$direction/$filterParams come from
    // Admin\UserController::index(); $column and $label from the include.
    $nextDirection = ($sort === $column && $direction === 'asc') ? 'desc' : 'asc';
    $isActive = $sort === $column;
@endphp
<th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase whitespace-nowrap">
    <a href="{{ route('admin.users.index', array_merge($filterParams, ['sort' => $column, 'direction' => $nextDirection])) }}"
       class="inline-flex items-center gap-1 {{ $isActive ? 'text-blue-800' : 'hover:text-blue-700' }}"
       title="Sort by {{ $label }} ({{ $nextDirection === 'asc' ? 'A–Z' : 'Z–A' }})">
        {{ $label }}
        <i class="fas {{ $isActive ? ($direction === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort' }} text-[10px] {{ $isActive ? '' : 'text-gray-400' }}"></i>
    </a>
</th>
