@if (session('status') || session('error') || $errors->any())
    <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6" x-data="{ open: true }" x-show="open" x-transition>
        @if (session('status'))
            <div class="flex items-start justify-between gap-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                <span>{{ session('status') }}</span><button type="button" @click="open=false" class="text-emerald-600">&times;</button>
            </div>
        @endif
        @if (session('error'))
            <div class="flex items-start justify-between gap-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <span>{{ session('error') }}</span><button type="button" @click="open=false" class="text-rose-600">&times;</button>
            </div>
        @endif
        @if ($errors->any() && ! session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Please check the form.</p>
                <ul class="mt-1 list-inside list-disc text-rose-700">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
    </div>
@endif
