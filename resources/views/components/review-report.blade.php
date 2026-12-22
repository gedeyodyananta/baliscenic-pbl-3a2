@props(['review'])
@if(auth()->user()?->isCustomer())
    @php
        $reportErrors = $errors->getBag('reviewReport'.$review->id);
        $controlCls = 'min-w-0 min-h-[var(--task-input-min-height)] px-3 py-2 border border-[var(--task-input-border)] rounded-[var(--task-control-radius)] bg-[var(--task-on-primary)] text-[var(--task-primary)] font-sans text-[15px]/[22px] font-normal';
    @endphp
    <details id="report-review-{{ $review->id }}" data-review-report class="review-report" @if($reportErrors->any()) open @endif>
        <summary class="list-item min-h-[44px] py-3 cursor-pointer">{{ __('review.report_review') }}</summary>
        <p class="review-report__result" data-review-report-result role="status" hidden></p>
        <form method="POST" id="review-report-{{ $review->id }}" action="{{ route('reviews.reports.store', $review, false) }}" class="grid gap-2"
              data-inline-submit data-sending-label="{{ __('review.report_sending') }}"
              data-submit-error="{{ __('review.report_send_error') }}"
              data-session-error="{{ __('review.report_session_error') }}"
              data-unavailable-error="{{ __('review.report_unavailable') }}"
              data-rate-error="{{ __('review.report_rate_error') }}">
            @csrf
            <h3 id="report-review-title-{{ $review->id }}" data-report-title hidden>{{ __('review.report_review') }}</h3>
            <label class="grid gap-2">
                {{ __('review.report_category') }}
                <select name="category" required class="{{ $controlCls }}" data-report-initial-focus>
                    <option value="">{{ __('review.report_select') }}</option>
                    @foreach(\App\Models\ReviewReport::CATEGORIES as $category)
                        <option value="{{ $category }}" @selected($reportErrors->any() && old('category') === $category)>{{ __('review.category.'.$category) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-2">
                {{ __('review.report_detail') }}
                <textarea name="comment" rows="3" maxlength="1000" class="{{ $controlCls }}">{{ $reportErrors->any() ? old('comment') : '' }}</textarea>
            </label>
            @if($reportErrors->any())
                <p role="alert">{{ $reportErrors->first() }}</p>
            @endif
            <p class="sr-only" data-submit-status role="status"></p>
            <p class="review-report__error" data-inline-feedback role="alert" hidden></p>
            <div class="review-report__actions">
                <x-button type="submit" variant="primary" class="disabled:cursor-wait">
                    <span data-submit-idle>{{ __('review.report_send') }}</span>
                    <span data-submit-loading hidden>{{ __('review.report_sending') }}</span>
                </x-button>
                <x-button type="button" variant="cancel" data-report-cancel hidden>{{ __('review.cancel') }}</x-button>
            </div>
        </form>
    </details>
@endif
