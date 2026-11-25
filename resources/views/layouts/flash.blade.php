@if(session('success'))
    <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 text-emerald-700 px-4 py-3 text-sm font-semibold">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 text-rose-700 px-4 py-3 text-sm">
        <p class="font-semibold mb-1">{{ __('messages.flash_check_errors') }}</p>
        <ul class="list-disc ml-5 space-y-0.5">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
