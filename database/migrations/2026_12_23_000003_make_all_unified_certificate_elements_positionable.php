<?php

use App\Support\Certificates\UnifiedCertificateTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $defaults = UnifiedCertificateTemplate::fields();

        DB::table('certificate_designs')
            ->where('engine', 'unified')
            ->orderBy('id')
            ->each(function (object $design) use ($defaults): void {
                $fields = json_decode($design->fields_config ?: '[]', true) ?: [];
                $signatures = json_decode($design->signatures_config ?: '[]', true) ?: [];

                foreach ($fields as &$field) {
                    if (isset($field['y_mm'])) {
                        $offset = ($field['type'] ?? null) === 'certificate_number' ? -10 : -6;
                        $field['y_mm'] = max(0, (float) $field['y_mm'] + $offset);
                    }
                }
                unset($field);

                foreach ($signatures as &$signature) {
                    if (isset($signature['y_mm'])) {
                        $signature['y_mm'] = max(0, (float) $signature['y_mm'] - 6);
                    }
                }
                unset($signature);

                $types = array_column($fields, 'type');
                $keys = array_filter(array_column($fields, 'key'));
                $nextId = max(array_column($fields, 'id') ?: [0]) + 1;

                foreach ($defaults as $default) {
                    $isMissingText = ($default['type'] ?? null) === 'text' && ! in_array($default['key'] ?? null, $keys, true);
                    $isMissingDynamic = ($default['type'] ?? null) !== 'text' && ! in_array($default['type'] ?? null, $types, true);

                    if ($isMissingText || $isMissingDynamic) {
                        $default['id'] = $nextId++;
                        $default['_added_by_layout_v2'] = true;
                        $fields[] = $default;
                    }
                }

                DB::table('certificate_designs')->where('id', $design->id)->update([
                    'fields_config' => json_encode($fields, JSON_UNESCAPED_UNICODE),
                    'signatures_config' => json_encode($signatures, JSON_UNESCAPED_UNICODE),
                ]);
            });
    }

    public function down(): void
    {
        DB::table('certificate_designs')
            ->where('engine', 'unified')
            ->orderBy('id')
            ->each(function (object $design): void {
                $fields = json_decode($design->fields_config ?: '[]', true) ?: [];
                $signatures = json_decode($design->signatures_config ?: '[]', true) ?: [];
                $fields = array_values(array_filter($fields, fn (array $field): bool => ! ($field['_added_by_layout_v2'] ?? false)));

                foreach ($fields as &$field) {
                    if (isset($field['y_mm'])) {
                        $offset = ($field['type'] ?? null) === 'certificate_number' ? 10 : 6;
                        $field['y_mm'] = (float) $field['y_mm'] + $offset;
                    }
                }
                unset($field);

                foreach ($signatures as &$signature) {
                    if (isset($signature['y_mm'])) {
                        $signature['y_mm'] = (float) $signature['y_mm'] + 6;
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
