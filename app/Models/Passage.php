<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Passage extends Model
{
    protected $table = 'passages';

    protected $fillable = ['mata_kuliah_id', 'content'];

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'passage_id')->orderBy('id');
    }

    public function getCuplikanAttribute(): string
    {
        $teks = html_entity_decode(strip_tags((string) $this->content), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return mb_strimwidth(trim(preg_replace('/\s+/', ' ', $teks)), 0, 80, '…');
    }
}
