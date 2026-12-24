<?php
namespace App\Services;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

final class PharmacyNavigation
{
    public static function isActive(?User $user): bool
    {
        return $user !== null && PharmacyAccess::isRole(WorkContext::current($user)?->slug);
    }

    public static function navigation(User $user): array
    {
        if (!PharmacyAccess::allows($user,'pharmacy.view')) return [];
        $items=[];
        if (Route::has('pharmacy.medications.index') && PharmacyAccess::allows($user,'pharmacy.medications.view')) $items['medications']=true;
        if (Route::has('pharmacy.catalog.index') && PharmacyAccess::allows($user,'pharmacy.catalog.view')) $items['catalog']=PharmacyCatalog::KINDS;
        return $items;
    }

    public static function redirect(User $user): RedirectResponse
    {
        $nav=self::navigation($user);
        if(isset($nav['medications'])) return redirect()->route('pharmacy.medications.index');
        if(!empty($nav['catalog'])) return redirect()->route('pharmacy.catalog.index',array_key_first($nav['catalog']));
        if($ops=PharmacyOperations::visible($user)) return redirect()->route('pharmacy.operations.index',array_key_first($ops));
        // Sem tela autorizada: escolha de contexto, jamais dashboard ou a rota antiga.
        return redirect()->route('context.index');
    }
}