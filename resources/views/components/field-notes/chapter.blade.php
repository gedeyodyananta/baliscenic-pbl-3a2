@props(['number', 'tone' => 'forest', 'class' => ''])

<div class="field-notes-chapter field-notes-chapter--{{ $tone }} {{ $class }}">
    <p class="field-notes-chapter__number">
        <span class="field-notes-chapter__prefix">N°</span>
        <span>{{ $number }}</span>
    </p>

</div>
