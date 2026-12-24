<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DocumentSequence extends Model
{
    use HasFactory;

    /**
     * Dígitos por prefijo (D099). Los prefijos de Fase 10 usan 6 dígitos
     * (TKT-000001); el resto conserva 7 (EQ-0000001) para no alterar códigos ya emitidos.
     *
     * @var array<string, int>
     */
    public const PADDING = ['TKT' => 6, 'REQ' => 6, 'CHG' => 6, 'SIT' => 6];

    public const DEFAULT_PADDING = 7;

    protected $fillable = [
        'prefix',
        'next_number',
    ];

    protected function casts(): array
    {
        return [
            'next_number' => 'integer',
        ];
    }

    /**
     * Generate next sequential number atomically.
     * Uses DB::transaction + FOR UPDATE to prevent race conditions.
     * NEVER use SELECT MAX + 1.
     */
    public function nextNumber(): string
    {
        return DB::transaction(function () {
            $sequence = static::where('prefix', $this->prefix)
                ->lockForUpdate()
                ->first();

            $number = $sequence->next_number;
            $sequence->increment('next_number');

            $digits = self::PADDING[$this->prefix] ?? self::DEFAULT_PADDING;

            return sprintf('%s-%0'.$digits.'d', $this->prefix, $number);
        });
    }

    /**
     * Generate next number for a given prefix atomically.
     */
    public static function generateFor(string $prefix): string
    {
        return DB::transaction(function () use ($prefix) {
            return static::where('prefix', $prefix)
                ->lockForUpdate()
                ->firstOrFail()
                ->nextNumber();
        });
    }
}
