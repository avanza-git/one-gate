<?php

namespace App\Http\Controllers\Oidc;

use App\Actions\Oidc\EndSession;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class EndSessionController extends Controller
{
    /**
     * OpenID Connect end_session_endpoint.
     */
    public function __invoke(Request $request, EndSession $endSession): RedirectResponse
    {
        try {
            $redirectUri = $endSession->handle($request);
        } catch (InvalidArgumentException $exception) {
            abort(400, $exception->getMessage());
        }

        return $redirectUri !== null
            ? redirect()->away($redirectUri)
            : redirect()->route('login')->with('status', __('You have been signed out.'));
    }
}
