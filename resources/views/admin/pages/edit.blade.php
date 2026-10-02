@extends('layouts.admin')
@section('title', 'Edit ' . $title)
@section('page_title', 'Edit: ' . $title)

@section('top_actions')
    <a href="{{ url('/' . ($slug === 'home' ? '' : $slug)) }}" class="adm-btn adm-btn-outline adm-btn-sm" target="_blank">
        <i class="fa-solid fa-eye"></i> Preview Live Page
    </a>
@endsection

@section('content')
<form action="{{ route('admin.pages.update', $slug) }}" method="POST" class="adm-page-form">
    @csrf
    @method('PUT')

    <div class="adm-page-form-intro">
        <p>Edit the text and images for <strong>{{ $title }}</strong>. Changes appear on the live website after you save.</p>
    </div>

    @include('admin.pages.forms.' . $slug, ['c' => $content])

    <div class="adm-form-actions">
        <button type="submit" class="adm-btn adm-btn-primary"><i class="fa-solid fa-save"></i> Save Changes</button>
        <a href="{{ route('admin.pages.index') }}" class="adm-btn adm-btn-outline">Back to Pages</a>
    </div>
</form>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.adm-repeater-add').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const name = btn.dataset.target;
            const list = document.getElementById('rep-list-' + name);
            const tpl = document.getElementById('rep-tpl-' + name);
            if (!list || !tpl) return;

            const index = list.querySelectorAll('.adm-repeater-row').length;
            const html = tpl.innerHTML.replace(/__INDEX__/g, index);
            list.insertAdjacentHTML('beforeend', html);
            renumberRepeater(list);
        });
    });

    document.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.adm-repeater-remove');
        if (!removeBtn) return;
        const row = removeBtn.closest('.adm-repeater-row');
        const list = row?.closest('.adm-repeater-list');
        if (row && list && list.querySelectorAll('.adm-repeater-row').length > 1) {
            row.remove();
            reindexRepeater(list);
        }
    });

    function renumberRepeater(list) {
        list.querySelectorAll('.adm-repeater-row').forEach(function (row, i) {
            const num = row.querySelector('.adm-repeater-num');
            if (num) num.textContent = '#' + (i + 1);
        });
    }

    function reindexRepeater(list) {
        const repeater = list.closest('.adm-repeater');
        const name = repeater?.dataset.repeater;
        if (!name) return;

        list.querySelectorAll('.adm-repeater-row').forEach(function (row, i) {
            row.dataset.index = i;
            const num = row.querySelector('.adm-repeater-num');
            if (num) num.textContent = '#' + (i + 1);
            row.querySelectorAll('[name]').forEach(function (input) {
                input.name = input.name.replace(new RegExp('^' + name + '\\[\\d+\\]'), name + '[' + i + ']');
            });
        });
    }
});
</script>
@endsection
