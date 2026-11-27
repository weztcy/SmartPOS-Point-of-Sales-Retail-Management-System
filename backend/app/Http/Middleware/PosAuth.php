<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosAuth
{
    public function handle(Request $r, Closure $next)
    {
        $token = $r->bearerToken();
        abort_unless($token, 401, 'Silakan masuk kembali.');
        $session = DB::table('api_tokens')->where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first();
        abort_unless($session, 401, 'Sesi tidak valid atau kedaluwarsa.');
        $user = DB::table('users')->where('id', $session->user_id)->where('active', true)->first();
        abort_unless($user, 401, 'Akun tidak aktif.');
        $r->attributes->set('actor', $user);
        $r->attributes->set('session_id', $session->id);

        return $next($r);
    }
}
