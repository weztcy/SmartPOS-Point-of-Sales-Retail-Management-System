<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class Audit
{
    public static function record(?int $actor, ?int $branch, string $action, string $entity, $id, $before = null, $after = null, ?string $reason = null): void
    {
        DB::table('audit_logs')->insert(['user_id' => $actor, 'branch_id' => $branch, 'action' => $action, 'entity' => $entity, 'entity_id' => (string) $id, 'before_data' => $before === null ? null : json_encode($before), 'after_data' => $after === null ? null : json_encode($after), 'reason' => $reason, 'created_at' => now()]);
    }
}
