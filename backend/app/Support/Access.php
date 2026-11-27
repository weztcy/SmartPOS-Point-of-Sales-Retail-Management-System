<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Access
{
    public const ROLES = ['owner', 'admin', 'manager', 'cashier', 'inventory', 'auditor'];

    public static function permissions(string $role): array
    {
        $read = ['catalog.read', 'sales.read', 'inventory.read'];

        return match ($role) {
            'owner' => ['*'],
            'admin' => [...$read, 'catalog.write', 'people.write', 'users.write', 'branches.write', 'settings.write', 'sales.write', 'sales.reverse', 'inventory.write', 'reports.read', 'audit.read', 'cost.read'],
            'manager' => [...$read, 'sales.write', 'sales.reverse', 'inventory.write', 'people.write', 'reports.read', 'audit.read', 'cost.read'],
            'cashier' => ['catalog.read', 'sales.read', 'sales.write', 'customers.write'],
            'inventory' => ['catalog.read', 'inventory.read', 'inventory.write', 'cost.read'],
            'auditor' => [...$read, 'reports.read', 'audit.read', 'cost.read'],
            default => []
        };
    }

    public static function can(Request $r, string $permission): bool
    {
        $p = self::permissions($r->attributes->get('actor')->role);

        return in_array('*', $p) || in_array($permission, $p);
    }

    public static function need(Request $r, string $permission): void
    {
        abort_unless(self::can($r, $permission), 403, 'Anda tidak memiliki izin untuk tindakan ini.');
    }

    public static function ids(Request $r): array
    {
        if ($r->attributes->get('actor')->role === 'owner') {
            return DB::table('branches')->pluck('id')->map(fn ($x) => (int) $x)->all();
        }

return DB::table('user_branches')->where('user_id', $r->attributes->get('actor')->id)->pluck('branch_id')->map(fn ($x) => (int) $x)->all();
    }

    public static function branch(Request $r, ?int $id = null, bool $requireActive = false): object
    {
        $id = $id ?? (int) $r->input('branch_id');
        abort_unless(in_array($id, self::ids($r)), 403, 'Cabang berada di luar cakupan akun Anda.');
        $branch = DB::table('branches')->find($id) ?? abort(404);
        abort_if($requireActive && ! $branch->active, 422, 'Cabang tidak aktif.');

        return $branch;
    }

    public static function filterIds(Request $r): array
    {
        if ($r->filled('branch_id') && $r->input('branch_id') !== 'all') {
            self::branch($r);

            return [(int) $r->input('branch_id')];
        }

return self::ids($r);
    }

    public static function user(object $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'active' => (bool) $u->active, 'permissions' => self::permissions($u->role), 'branch_ids' => DB::table('user_branches')->where('user_id', $u->id)->pluck('branch_id')];
    }
}
