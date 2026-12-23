<?php

namespace App\Models\Admin\Student;

use Illuminate\Database\Eloquent\Model;

class CertificateNumberSequence extends Model
{
    protected $table = 'certificate_number_sequence';

    protected $fillable = [
        'year', 'last_number',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_number' => 'integer',
        ];
    }

    public static function nextNumber(int $year): string
    {
        static::query()->insertOrIgnore([
            'year' => $year,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = static::where('year', $year)->lockForUpdate()->first();

        $sequence->increment('last_number');
        $num = $sequence->fresh()->last_number;

        return $year.'-'.str_pad($num, 5, '0', STR_PAD_LEFT);
    }

    public static function currentNumber(int $year): int
    {
        return (int) static::where('year', $year)->value('last_number');
    }

    public static function reserveRange(int $year, int $count, int $expectedLastNumber): array
    {
        static::query()->insertOrIgnore([
            'year' => $year, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $sequence = static::where('year', $year)->lockForUpdate()->firstOrFail();
        if ($sequence->last_number !== $expectedLastNumber) {
            throw new \RuntimeException('تغيّر تسلسل أرقام الشهادات منذ المعاينة. أعد المعاينة للحصول على أرقام حديثة.');
        }

        $numbers = collect(range(1, $count))
            ->map(fn (int $offset) => $year.'-'.str_pad($expectedLastNumber + $offset, 5, '0', STR_PAD_LEFT))
            ->all();
        $sequence->update(['last_number' => $expectedLastNumber + $count]);

        return $numbers;
    }
}
