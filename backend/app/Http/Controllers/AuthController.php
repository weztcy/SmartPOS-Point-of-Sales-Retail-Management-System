<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function forgot(Request $r)
    {
        $d = $r->validate(['email' => 'required|email|max:255']);
        $u = DB::table('users')->where('email', strtolower($d['email']))->where('active', true)->first();
        if ($u) {
            Password::sendResetLink(['email' => $u->email]);
            Audit::record($u->id, null, 'password.reset_requested', 'users', $u->id);
        }

return ['message' => 'Jika akun aktif ditemukan, tautan reset akan dikirim ke email tersebut.'];
    }

    public function reset(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'token' => 'required|string', 'password' => 'required|string|min:10|confirmed']);
        $status = Password::reset($d, function ($user, $password) {
            DB::transaction(function () use ($user, $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                DB::table('api_tokens')->where('user_id', $user->id)->delete();
                Audit::record($user->id, null, 'password.reset', 'users', $user->id);
            });
        });
        abort_unless($status === Password::PASSWORD_RESET, 422, 'Tautan reset tidak valid atau sudah kedaluwarsa.');

        return ['message' => 'Kata sandi diperbarui. Silakan masuk kembali.'];
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:200']);
        $key = 'login:'.$r->ip().':'.strtolower($d['email']);
        abort_if(RateLimiter::tooManyAttempts($key, 5), 429, 'Terlalu banyak percobaan. Coba lagi dalam satu menit.');
        $u = DB::table('users')->where('email', strtolower($d['email']))->first();
        if (! $u || ! Hash::check($d['password'], $u->password) || ! $u->active) {
            RateLimiter::hit($key, 60);
            Audit::record(null, null, 'login.failed', 'auth', hash('sha256', $d['email']));
            abort(422, 'Email atau kata sandi tidak valid.');
        }
        RateLimiter::clear($key);
        $token = Str::random(80);
        DB::table('api_tokens')->insert(['user_id' => $u->id, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHours(12), 'created_at' => now()]);
        Audit::record($u->id, null, 'login', 'auth', $u->id);

        return ['token' => $token, 'user' => Access::user($u)];
    }

    public function me(Request $r)
    {
        return Access::user($r->attributes->get('actor'));
    }

    public function logout(Request $r)
    {
        DB::table('api_tokens')->where('id', $r->attributes->get('session_id'))->delete();
        Audit::record($r->attributes->get('actor')->id, null, 'logout', 'auth', $r->attributes->get('actor')->id);

        return ['message' => 'Berhasil keluar.'];
    }

    public function password(Request $r)
    {
        $d = $r->validate(['current_password' => 'required|string', 'password' => 'required|string|min:10|confirmed']);
        $u = $r->attributes->get('actor');
        abort_unless(Hash::check($d['current_password'], $u->password), 422, 'Kata sandi lama tidak cocok.');
        DB::transaction(function () use ($u, $d) {
            DB::table('users')->where('id', $u->id)->update(['password' => Hash::make($d['password'])]);
            DB::table('api_tokens')->where('user_id', $u->id)->delete();
            Audit::record($u->id,null,'password.changed','users',$u->id);
        });

        return ['message' => 'Kata sandi diperbarui. Silakan login kembali.'];
    }
}
