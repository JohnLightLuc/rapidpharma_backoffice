@if (session('status'))<div class="note ok"><span class="ms">check_circle</span><span>{{ session('status') }}</span></div>@endif
@if ($errors->any())<span class="error" role="alert"><span class="ms">error</span>{{ $errors->first() }}</span>@endif
