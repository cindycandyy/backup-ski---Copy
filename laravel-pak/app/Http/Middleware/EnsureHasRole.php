<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC sentral -- menggantikan pola if($_SESSION['akses']==...) di index.php lama
 * yang hanya mengontrol tampilan menu, bukan guard akses endpoint.
 * Dipasang eksplisit di setiap route yang butuh role tertentu: middleware('role:admin,user').
 */
class EnsureHasRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->akses, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
