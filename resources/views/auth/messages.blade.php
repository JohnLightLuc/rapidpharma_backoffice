@if (session('status'))<span style="color:var(--rp-green-700)">{{ session('status') }}</span>@endif
@if ($errors->any())<span class="error">{{ $errors->first() }}</span>@endif
