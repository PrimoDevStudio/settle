@if (session('settle.status'))
    <p class="settle-flash is-status" role="status">{{ session('settle.status') }}</p>
@endif
@if (session('settle.error'))
    <p class="settle-flash is-error" role="alert">{{ session('settle.error') }}</p>
@endif
@if ($errors->has('plan'))
    <p class="settle-flash is-error" role="alert">{{ $errors->first('plan') }}</p>
@endif
