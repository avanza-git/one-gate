<?php

namespace App\Http\Controllers;

use App\Actions\Users\ListAuthorizedApplications;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ListAuthorizedApplications $listAuthorizedApplications): Response
    {
        return Inertia::render('dashboard', [
            'applications' => $listAuthorizedApplications->handle($request->user()),
        ]);
    }
}
