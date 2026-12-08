@if(session('success'))
    <div class="adm-alert adm-alert-success adm-alert-auto" role="alert">
        <i class="fa-solid fa-circle-check"></i>
        {{ session('success') }}
        <button type="button" onclick="this.parentElement.remove()" class="adm-alert-close" aria-label="Tutup">&times;</button>
    </div>
@endif
@if(session('error'))
    <div class="adm-alert adm-alert-error adm-alert-auto" role="alert">
        <i class="fa-solid fa-circle-xmark"></i>
        {{ session('error') }}
        <button type="button" onclick="this.parentElement.remove()" class="adm-alert-close" aria-label="Tutup">&times;</button>
    </div>
@endif
@if($errors->any())
    <div class="adm-alert adm-alert-error" role="alert">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div>
            <p>{{ __('review.correct_form') }}</p>
            <ul>
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<script>
// Auto-dismiss alerts after 3.5 seconds
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.adm-alert-auto').forEach(function (el) {
        // Start fade-out at 3s, remove at 3.5s
        setTimeout(function () {
            el.style.transition = 'opacity .4s ease, transform .4s ease';
            el.style.opacity = '0';
            el.style.transform = 'translateY(-8px)';
        }, 3000);
        setTimeout(function () {
            el.remove();
        }, 3500);
    });
});
</script>
