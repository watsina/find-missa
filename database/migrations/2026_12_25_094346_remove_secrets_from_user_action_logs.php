<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const array SECRETS = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * The log used to store every changed attribute, password hashes included.
     */
    public function up(): void
    {
        DB::table('user_action_logs')->where('entity_type', 'user')->orderBy('id')->each(function (object $log) {
            DB::table('user_action_logs')->where('id', $log->id)->update([
                'before' => $this->withoutSecrets($log->before),
                'after' => $this->withoutSecrets($log->after),
            ]);
        });
    }

    private function withoutSecrets(?string $attributes): ?string
    {
        if ($attributes === null) {
            return null;
        }

        return json_encode(Arr::except(json_decode($attributes, true) ?? [], self::SECRETS));
    }
};
