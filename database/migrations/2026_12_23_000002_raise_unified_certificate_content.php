<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->shift(-8, -12);
    }

    public function down(): void
    {
        $this->shift(8, 12);
    }

    private function shift(float $contentOffset, float $numberOffset): void
    {
        DB::table('certificate_designs')
            ->where('engine', 'unified')
            ->orderBy('id')
            ->each(function (object $design) use ($contentOffset, $numberOffset): void {
                $fields = json_decode($design->fields_config ?: '[]', true) ?: [];
                $signatures = json_decode($design->signatures_config ?: '[]', true) ?: [];

                foreach ($fields as &$field) {
                    if (isset($field['y_mm'])) {
                        $offset = ($field['type'] ?? null) === 'certificate_number' ? $numberOffset : $contentOffset;
                        $field['y_mm'] = max(0, (float) $field['y_mm'] + $offset);
                    }
                }
                unset($field);

                foreach ($signatures as &$signature) {
                    if (isset($signature['y_mm'])) {
                        $signature['y_mm'] = max(0, (float) $signature['y_mm'] + $contentOffset);
                    }
                }
                unset($signature);

                DB::table('certificate_designs')->where('id', $design->id)->update([
                    'fields_config' => json_encode($fields, JSON_UNESCAPED_UNICODE),
                    'signatures_config' => json_encode($signatures, JSON_UNESCAPED_UNICODE),
                ]);
            });
    }
};
