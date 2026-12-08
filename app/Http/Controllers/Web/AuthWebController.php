<?php

namespace App\Http\Controllers\Web;

use App\Constants\PharmacyConstants;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class AuthWebController extends Controller
{
    /**
     * GET /login
     * Dedicated Station Authentication & 2-Step Verification page.
     */
    public function showLogin(): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            if (($user->role ?? PharmacyConstants::USER_ROLES['ADMIN']) !== PharmacyConstants::USER_ROLES['ADMIN']) {
                return redirect()->route('pos.index');
            }

            return redirect()->route('home');
        }

        return view('auth.login', [
            'pageTitle' => 'Station Sign In',
        ]);
    }
}
