{{--
    Messages after an action, for every page in the app layout. Controllers set them with
    ->with('success', '...') or ->with('error', '...').

    - success: a toast in the corner that closes on its own (x-toasts). It only confirms what the
      user just did, so it should not push the page down or stay in the way.
    - error: a banner at the top of the page that stays, because the action did not happen and the
      user has to read why (role="alert").

    Without JavaScript the success message is a banner too. Breeze's own session('status') codes
    (e.g. 'profile-updated') are shown by its views, not here.
--}}
@if (session('success'))
    <noscript>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
            <div role="status" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                {{ session('success') }}
            </div>
        </div>
    </noscript>
@endif

@if (session('error'))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
        <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    </div>
@endif
