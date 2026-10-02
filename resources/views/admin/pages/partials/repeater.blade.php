@props(['name', 'fields', 'items', 'title', 'hint' => null])

@php
    $rows = old($name, $items ?? []);
    if (!is_array($rows) || count($rows) === 0) {
        $rows = [[]];
    }
@endphp

<div class="adm-repeater" data-repeater="{{ $name }}">
    <div class="adm-repeater-head">
        <div>
            <strong>{{ $title }}</strong>
            @if($hint)<p class="adm-hint">{{ $hint }}</p>@endif
        </div>
        <button type="button" class="adm-btn adm-btn-outline adm-btn-sm adm-repeater-add" data-target="{{ $name }}">
            <i class="fa-solid fa-plus"></i> Add Row
        </button>
    </div>
    <div class="adm-repeater-list" id="rep-list-{{ $name }}">
        @foreach($rows as $i => $row)
            @include('admin.pages.partials.repeater-row', ['name' => $name, 'fields' => $fields, 'row' => $row, 'index' => $i])
        @endforeach
    </div>
    <template id="rep-tpl-{{ $name }}">
        @include('admin.pages.partials.repeater-row', ['name' => $name, 'fields' => $fields, 'row' => [], 'index' => '__INDEX__'])
    </template>
</div>
