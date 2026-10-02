@if(session('success'))
    <div class="adm-alert adm-alert-success"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="adm-alert adm-alert-error"><i class="fa-solid fa-circle-xmark"></i> {{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="adm-alert adm-alert-error">
        <i class="fa-solid fa-circle-exclamation"></i>
        Please fix the form errors below.
    </div>
@endif
