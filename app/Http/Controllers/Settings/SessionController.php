<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Users\EndUserSessions;
use App\Actions\Users\ListUserSessions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\LogoutOtherSessionsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    /**
     * Show the user's active browser sessions.
     */
    public function index(Request $request, ListUserSessions $listUserSessions): Response
    {
        return Inertia::render('settings/sessions', [
            'sessions' => $listUserSessions->handle($request->user(), $request->session()->getId()),
        ]);
    }

    /**
     * Log out every other browser session.
     */
    public function destroy(LogoutOtherSessionsRequest $request, EndUserSessions $endUserSessions): RedirectResponse
    {
        Auth::logoutOtherDevices($request->validated('password'));

        $endUserSessions->handle($request->user(), $request->session()->getId());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Other sessions logged out.')]);

        return to_route('sessions.index');
    }
}
