<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PortfolioPhoto extends Model
{
    protected $fillable = [
        'portfolio_entry_id',
        'photo_type',
        'path',
    ];

    protected $appends = ['url'];

    public function entry()
    {
        return $this->belongsTo(PortfolioEntry::class, 'portfolio_entry_id');
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
