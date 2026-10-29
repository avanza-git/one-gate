<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Tokens\RevokeTokens;
use App\Actions\Users\ListAuthorizedApplications;
use App\Http\Controllers\Controller;
use App\Models\Passport\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passport\Token;

class ApplicationController extends Controller
{
    /**
     * Show the applications the user has granted access to.
     */
    public function index(Request $request, ListAuthorizedApplications $listAuthorizedApplications): Response
    {
        return Inertia::render('settings/applications', [
            'applications' => $listAuthorizedApplications->handle($request->user()),
        ]);
    }

    /**
     * Revoke the application's access to the user's account.
     */
    public function destroy(Request $request, Client $client, RevokeTokens $revokeTokens): RedirectResponse
    {
        $revokeTokens->handle(Token::query()
            ->where('user_id', $request->user()->id)
            ->where('client_id', $client->id));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Access revoked.')]);

        return to_route('applications.index');
    }
}
