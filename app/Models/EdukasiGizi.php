<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EdukasiGizi extends Model
{
    use HasFactory;

    protected $table = 'edukasi_gizis';

    protected $fillable = [
        'title',
        'full_title',
        'phase',
        'author',
        'read_time',
        'status',
        'summary',
        'image',
        'views',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'views' => 'integer',
            'published_at' => 'datetime',
        ];
    }
}
