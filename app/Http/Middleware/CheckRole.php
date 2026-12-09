<?php

namespace App\Http\Middleware;

use App\Models\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $role = session('user_role');

        // Pulihkan dari database jika session kosong (misalnya setelah login Remember Me / Google)
        if ($role === null || $role === '') {
            $user = Auth::user();
            $ur = UserRole::where('user_id', $user->user_id)->first();
            $role = $ur ? (int) $ur->role_id : (in_array($user->role, ['staff', 'admin'], true) ? 1 : 2);
            session(['user_role' => $role]);
        }

        if (in_array((string) $role, $roles, true)) {
            return $next($request);
        }

        abort(403, 'Akses ditolak. Anda tidak memiliki hak akses ke halaman ini.');
    }
}
