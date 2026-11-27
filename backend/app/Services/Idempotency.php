<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Idempotency
{
    public function run(Request $r, callable $callback)
    {
        $key = $r->header('Idempotency-Key');
        abort_unless(is_string($key) && strlen($key) >= 8 && strlen($key) <= 120, 422, 'Idempotency-Key wajib berisi 8–120 karakter.');
        $uid = $r->attributes->get('actor')->id;
        $hash = hash('sha256', $r->method().$r->path().json_encode($r->all()));

        return DB::transaction(function () use ($uid, $key, $hash, $callback) {
            DB::table('idempotency_records')->insertOrIgnore(['user_id' => $uid, 'request_key' => $key, 'request_hash' => $hash, 'created_at' => now()]);
            $record = DB::table('idempotency_records')->where('user_id', $uid)->where('request_key', $key)->lockForUpdate()->first();
            abort_unless($record->request_hash === $hash, 409, 'Kunci request sudah digunakan untuk data berbeda.');
            if ($record->response !== null) {
                return json_decode($record->response, true);
            }
            $result = $callback();
            DB::table('idempotency_records')->where('id', $record->id)->update(['response' => json_encode($result)]);

            return $result;
        }, 5);
    }
}
