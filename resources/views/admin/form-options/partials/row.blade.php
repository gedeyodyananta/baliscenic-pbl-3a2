<div class="adm-form-option-row" data-index="{{ $index }}">
    <span class="adm-form-option-num">#{{ is_numeric($index) ? ((int) $index + 1) : '' }}</span>

    @if($sectionType === 'pairs')
        <input
            type="text"
            name="sections[{{ $sectionKey }}][{{ $index }}][value]"
            class="adm-form-control"
            placeholder="Value key (e.g. multi_day)"
            value="{{ $row['value'] ?? '' }}"
        >
        <input
            type="text"
            name="sections[{{ $sectionKey }}][{{ $index }}][label]"
            class="adm-form-control"
            placeholder="Label shown to visitors"
            value="{{ $row['label'] ?? '' }}"
        >
    @else
        <input
            type="text"
            name="sections[{{ $sectionKey }}][{{ $index }}][label]"
            class="adm-form-control adm-form-option-full"
            placeholder="Option label"
            value="{{ $row['label'] ?? '' }}"
        >
    @endif

    <button type="button" class="adm-btn adm-btn-sm adm-btn-danger adm-form-option-remove" title="Remove">
        <i class="fa-solid fa-trash"></i>
    </button>
</div>
