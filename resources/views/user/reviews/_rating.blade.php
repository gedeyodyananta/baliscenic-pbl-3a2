<fieldset class="usr-form-group usr-rating-fieldset"
          @if($errors->has($field)) aria-describedby="{{ $field }}-error" @endif>
    <legend>{{ $label }}</legend>
    <div class="usr-rating-options">
        @for($rating = 1; $rating <= 5; $rating++)
            <label class="usr-rating-option">
                <input class="sr-only" type="radio" name="{{ $field }}" value="{{ $rating }}"
                       @checked(old($field, $selected ?? null) == $rating) @required($required ?? true)
                       aria-label="{{ __('app.review_rating_option', ['count' => $rating]) }}">
                <i class="fa-solid fa-star usr-rating-star" data-star="{{ $rating }}" aria-hidden="true"></i>
                <span>{{ $rating }}</span>
            </label>
        @endfor
    </div>
    @error($field)<span class="usr-error" id="{{ $field }}-error">{{ $message }}</span>@enderror
</fieldset>
