<?php
namespace App\Http\Middleware;
use Closure; use Illuminate\Http\Request;
class AdminAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (!session('admin_id')) return redirect()->route('login');

        if (session('admin_password_change_required') && !$request->routeIs('admin.password.edit', 'admin.password.update')) {
            return redirect()->route('admin.password.edit');
        }

        return $next($request);
    }
}
