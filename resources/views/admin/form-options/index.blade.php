@extends('layouts.admin')
@section('title', 'Form Choices')
@section('page_title', 'Form Choices')

@section('top_actions')
    <form action="{{ route('admin.form-options.reset') }}" method="POST" onsubmit="admConfirmSubmit(event, 'Kembalikan semua pilihan formulir ke nilai bawaan?', 'Reset Pilihan')">
        @csrf
        <button type="submit" class="adm-btn adm-btn-outline adm-btn-sm">
            <i class="fa-solid fa-rotate-left"></i> Reset Defaults
        </button>
    </form>
@endsection

@section('content')
<p class="adm-page-intro">
    Manage dropdown and checkbox choices used on the <strong>Contact</strong> and <strong>Plan Your Journey</strong> forms.
    Add, edit, or remove options — changes appear on the public website immediately.
</p>

<form action="{{ route('admin.form-options.update') }}" method="POST" id="formOptionsForm">
    @csrf

    <div class="adm-form-options-stack">
        @foreach($sections as $key => $section)
            <section class="adm-card adm-form-option-section" data-section="{{ $key }}" data-type="{{ $section['type'] }}">
                <div class="adm-form-option-head">
                    <div>
                        <h3>{{ $section['label'] }}</h3>
                        @if(!empty($section['help']))
                            <p>{{ $section['help'] }}</p>
                        @endif
                    </div>
                    <button type="button" class="adm-btn adm-btn-gold adm-btn-sm adm-add-option-row" data-section="{{ $key }}">
                        <i class="fa-solid fa-plus"></i> Add Option
                    </button>
                </div>

                <div class="adm-form-option-rows" id="rows-{{ $key }}">
                    @foreach($sectionData[$key] as $index => $row)
                        @include('admin.form-options.partials.row', [
                            'sectionKey' => $key,
                            'sectionType' => $section['type'],
                            'index' => $index,
                            'row' => $row,
                        ])
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <div class="adm-form-options-actions">
        <button type="submit" class="adm-btn adm-btn-primary">
            <i class="fa-solid fa-save"></i> Save All Form Choices
        </button>
    </div>
</form>

<template id="tpl-form-option-pair">
    @include('admin.form-options.partials.row', [
        'sectionKey' => '__KEY__',
        'sectionType' => 'pairs',
        'index' => '__INDEX__',
        'row' => ['value' => '', 'label' => ''],
    ])
</template>

<template id="tpl-form-option-list">
    @include('admin.form-options.partials.row', [
        'sectionKey' => '__KEY__',
        'sectionType' => 'list',
        'index' => '__INDEX__',
        'row' => ['label' => ''],
    ])
</template>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.adm-add-option-row').forEach(btn => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.section;
            const section = document.querySelector(`[data-section="${key}"]`);
            const type = section?.dataset.type || 'list';
            const container = document.getElementById('rows-' + key);
            const index = container.querySelectorAll('.adm-form-option-row').length;
            const tpl = document.getElementById(type === 'pairs' ? 'tpl-form-option-pair' : 'tpl-form-option-list');
            if (!tpl || !container) return;

            const html = tpl.innerHTML
                .replaceAll('__KEY__', key)
                .replaceAll('__INDEX__', String(index));

            container.insertAdjacentHTML('beforeend', html);
            renumberRows(container);
        });
    });

    document.getElementById('formOptionsForm')?.addEventListener('click', e => {
        const btn = e.target.closest('.adm-form-option-remove');
        if (!btn) return;
        const row = btn.closest('.adm-form-option-row');
        const container = row?.parentElement;
        row?.remove();
        if (container) renumberRows(container);
    });

    function renumberRows(container) {
        container.querySelectorAll('.adm-form-option-row').forEach((row, i) => {
            row.dataset.index = i;
            row.querySelector('.adm-form-option-num').textContent = '#' + (i + 1);
            row.querySelectorAll('[name]').forEach(input => {
                input.name = input.name.replace(/sections\[[^\]]+\]\[\d+\]/, (match) => {
                    const section = match.match(/sections\[([^\]]+)\]/)[1];
                    return `sections[${section}][${i}]`;
                });
            });
        });
    }
});
</script>
@endsection
