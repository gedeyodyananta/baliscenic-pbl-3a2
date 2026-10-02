<div class="adm-repeater-row" data-index="{{ $index }}">
    <div class="adm-repeater-row-head">
        <span class="adm-repeater-num">#{{ is_numeric($index) ? $index + 1 : '' }}</span>
        <button type="button" class="adm-btn adm-btn-sm adm-btn-danger adm-repeater-remove" title="Remove row">
            <i class="fa-solid fa-trash"></i>
        </button>
    </div>
    <div class="adm-form-grid">
        @foreach($fields as $key => $field)
            @php
                $inputName = $name . '[' . $index . '][' . $key . ']';
                $value = old(str_replace(['[', ']'], ['.', ''], $name) . '.' . $index . '.' . $key, $row[$key] ?? '');
                $type = $field['type'] ?? 'text';
                $label = $field['label'] ?? ucfirst($key);
                $full = ($field['width'] ?? '') === 'full';
            @endphp
            <div class="adm-form-group {{ $full ? 'full' : '' }}">
                <label>{{ $label }}</label>
                @if($type === 'textarea')
                    <textarea name="{{ $inputName }}" class="adm-form-control" rows="{{ $field['rows'] ?? 2 }}" placeholder="{{ $field['placeholder'] ?? '' }}">{{ $value }}</textarea>
                @elseif($type === 'select')
                    <select name="{{ $inputName }}" class="adm-form-control">
                        @foreach($field['options'] ?? [] as $optVal => $optLabel)
                            <option value="{{ $optVal }}" @selected((string)$value === (string)$optVal)>{{ $optLabel }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="text" name="{{ $inputName }}" class="adm-form-control" value="{{ $value }}" placeholder="{{ $field['placeholder'] ?? '' }}">
                @endif
                @if(!empty($field['help']))
                    <small class="adm-field-help">{{ $field['help'] }}</small>
                @endif
            </div>
        @endforeach
    </div>
</div>
