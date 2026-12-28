<?php
namespace App\Http\Middleware;

use App\Services\PharmacyAccess;
use Closure;
use Illuminate\Http\Request;

final class RequirePharmacyAccess
{
    public function handle(Request $request, Closure $next, string $permission = 'pharmacy.view')
    {
        $user = $request->user();
        abort_unless($user && PharmacyAccess::allows($user, $permission), 403,
            'Farmácia indisponível ou sem permissão no contexto ativo.');
        // Futuras rotas com unidade explícita não podem escapar do contexto.
        $unit = $request->route('unit');
        if ($unit !== null) {
            abort_unless((int)(is_object($unit) ? $unit->id : $unit)
                === (int)\App\Services\WorkContext::current($user)->unit_id, 403);
        }
        return $next($request);
    }
}
