<?php
namespace App\Http\Controllers;

use App\Services\{PharmacyAccess, PharmacyNavigation};
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

final class PharmacyController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $user=$request->user();
        abort_unless($user && PharmacyAccess::allows($user, 'pharmacy.view'),403);
        return PharmacyNavigation::redirect($user);
    }
}
