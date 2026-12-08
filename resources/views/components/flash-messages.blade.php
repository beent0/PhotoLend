{{--
    One-off messages after an action, for every page in the app layout.
    Controllers set them with ->with('success', '...') or ->with('error', '...').
    Breeze's own session('status') codes (e.g. 'profile-updated') are shown by its views, not here.
--}}
@if (session('success') || session('error'))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 space-y-3">
        @if (session('success'))
            <div role="status" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ session('error') }}
            </div>
        @endif
    </div>
@endif
