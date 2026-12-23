<fieldset class="usr-form-group flex flex-col gap-[6px] usr-rating-fieldset min-w-0 m-0 p-0 border-0"
          @if($errors->has($field)) aria-describedby="{{ $field }}-error" @endif>
    <legend class="mb-2 text-[#303030] font-sans text-[12px] font-bold">{{ $label }}</legend>
    <div class="usr-rating-options">
        @for($rating = 1; $rating <= 5; $rating++)
            <label class="usr-rating-option inline-flex flex-col items-center justify-center gap-1 min-w-[48px] min-h-[52px] max-[560px]:flex-1 max-[560px]:min-w-0 max-[560px]:max-w-[72px] border border-[rgba(18,60,36,0.18)] rounded-[8px] bg-[#FBFBF9] text-[#5A625C] cursor-pointer font-sans text-[12px]">
                <input class="sr-only" type="radio" name="{{ $field }}" value="{{ $rating }}"
                       @checked(old($field, $selected ?? null) == $rating) @required($required ?? true)
                       aria-label="{{ __('app.review_rating_option', ['count' => $rating]) }}">
                <i data-lucide="star" class="usr-rating-star" data-star="{{ $rating }}" aria-hidden="true"></i>
                <span>{{ $rating }}</span>
            </label>
        @endfor
    </div>
    @error($field)<span class="text-[12px] text-[#b91c1c] font-sans" id="{{ $field }}-error">{{ $message }}</span>@enderror
</fieldset>
