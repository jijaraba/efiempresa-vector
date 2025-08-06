<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentPage extends Model
{
    use HasFactory;
    protected $fillable = [
        'document_id',
        'page_number',
        'content',
        'embedding',
    ];

    protected $casts = [
        'page_number' => 'integer',
        'embedding' => 'array',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function scopeWithEmbedding($query)
    {
        return $query->whereNotNull('embedding');
    }

    public function scopeSimilarTo($query, array $embedding, $limit = 5)
    {
        return $query->selectRaw('*, (embedding <=> ?) as distance', [json_encode($embedding)])
            ->orderBy('distance')
            ->limit($limit);
    }
}
