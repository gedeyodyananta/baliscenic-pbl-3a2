@props(['review'])
@if(auth()->user()?->isCustomer())
    @php $reportErrors = $errors->getBag('reviewReport'.$review->id); @endphp
    <details class="review-report" @if($reportErrors->any()) open @endif>
        <summary>{{ __('review.report_review') }}</summary>
        <form method="POST" action="{{ route('reviews.reports.store', $review) }}">
            @csrf
            <label>
                {{ __('review.report_category') }}
                <select name="category" required>
                    <option value="">{{ __('review.report_select') }}</option>
                    @foreach(\App\Models\ReviewReport::CATEGORIES as $category)
                        <option value="{{ $category }}">{{ __('review.category.'.$category) }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                {{ __('review.report_detail') }}
                <textarea name="comment" rows="3" maxlength="1000"></textarea>
            </label>
            @if($reportErrors->any())
                <p role="alert">{{ $reportErrors->first() }}</p>
            @endif
            <button type="submit">{{ __('review.report_send') }}</button>
        </form>
    </details>
@endif
