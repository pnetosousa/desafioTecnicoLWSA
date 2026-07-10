<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogIngestionState extends Model
{
    protected $fillable = [
        'file_path',
        'bytes_processed',
        'lines_processed',
        'lines_skipped',
        'last_processed_at',
    ];

    protected function casts(): array
    {
        return [
            'bytes_processed' => 'integer',
            'lines_processed' => 'integer',
            'lines_skipped' => 'integer',
            'last_processed_at' => 'datetime',
        ];
    }
}
