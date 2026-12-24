<?php
namespace App\Services;

use App\Models\User;

/** Compatibilidade com instaladores anteriores; não contém indicadores ou painel. */
final class PharmacyDashboard
{
    public static function navigation(User $user): array
    {
        return PharmacyNavigation::navigation($user);
    }
}
