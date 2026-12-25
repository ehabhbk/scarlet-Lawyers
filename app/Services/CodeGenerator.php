<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CodeGenerator
{
    /**
     * Atomic, year-scoped sequential code: PREFIX-YYYY-0001
     */
    public function next(string $prefix, ?string $scope = null): string
    {
        $year = now()->year;
        $key = 'seq.' . strtolower($prefix) . '.' . $year . ($scope ? '.' . $scope : '');

        $number = DB::transaction(function () use ($key) {
            $row = DB::table('settings')->where('key', $key)->lockForUpdate()->first();

            if ($row) {
                $next = (int) $row->value + 1;
                DB::table('settings')->where('key', $key)->update([
                    'value' => (string) $next,
                    'updated_at' => now(),
                ]);

                return $next;
            }

            DB::table('settings')->insert([
                'key' => $key,
                'value' => '1',
                'group' => 'sequences',
                'type' => 'integer',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return 1;
        });

        return sprintf('%s-%d-%04d', strtoupper($prefix), $year, $number);
    }
}
