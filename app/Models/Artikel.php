<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Artikel extends Model
{
    use HasFactory;

    protected $table = 'artikels';

    protected $fillable = [
        'title',
        'full_title',
        'summary',
        'content',
        'image',
        'phase',
        'category',
        'author',
        'read_time',
        'status',
        'views',
        'publish_date',
        'publish_time',
    ];

    protected $casts = [
        'views' => 'integer',
    ];

    /**
     * Scope query untuk hanya artikel yang berstatus terbit.
     */
    public function scopeTerbit($query)
    {
        return $query->where('status', 'terbit');
    }

    /**
     * Konfigurasi label, ikon, dan styling badge untuk setiap fase.
     */
    public function getPhaseConfigAttribute(): array
    {
        $configs = [
            'anak' => [
                'label' => 'Anak',
                'icon' => '👶',
                'badge' => 'bg-sky-50 text-sky-700 border border-sky-200/60',
            ],
            'hamil' => [
                'label' => 'Hamil',
                'icon' => '🤰',
                'badge' => 'bg-pink-50 text-pink-700 border border-pink-200/60',
            ],
            'pra-hamil' => [
                'label' => 'Pra-Hamil',
                'icon' => '💙',
                'badge' => 'bg-cyan-50 text-cyan-700 border border-cyan-200/60',
            ],
        ];

        return $configs[$this->phase] ?? [
            'label' => 'Umum',
            'icon' => '🌿',
            'badge' => 'bg-emerald-50 text-emerald-700 border border-emerald-200/60',
        ];
    }
}
