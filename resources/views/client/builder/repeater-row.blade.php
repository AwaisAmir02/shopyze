{{-- A row of a repeater field: $field, $name and $categories from client.builder.field, plus $index and $row. --}}
<div data-repeater-row class="p-3 rounded-lg border border-line bg-surface space-y-3">
    <div class="flex items-center gap-1 text-xs font-semibold text-muted">
        <span class="mr-auto">{{ $field['item'] }}</span>
        <button type="button" data-repeater-move="up" class="px-1.5 rounded hover:bg-line" aria-label="Move up">↑</button>
        <button type="button" data-repeater-move="down" class="px-1.5 rounded hover:bg-line" aria-label="Move down">↓</button>
        <button type="button" data-repeater-remove class="px-1.5 rounded text-rose-600 hover:bg-rose-100" aria-label="Remove">&times;</button>
    </div>
    @foreach($field['fields'] as $sub)
        @include('client.builder.field', ['field' => $sub, 'name' => "{$name}[{$index}][{$sub['name']}]", 'value' => $row[$sub['name']] ?? null])
    @endforeach
</div>
