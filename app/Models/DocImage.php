<?php

namespace App\Models;

use Database\Factories\DocImageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocImage extends Model
{
    /** @use HasFactory<DocImageFactory> */
    use HasFactory;

    protected $table = 'doc_images';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'doc_page_id',
        'original_name',
        'disk_path',
        'mime_type',
        'size_bytes',
        'alt_text',
        'uploaded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'doc_page_id' => 'integer',
            'size_bytes' => 'integer',
            'uploaded_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<DocPage, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(DocPage::class, 'doc_page_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return '/uploads/'.ltrim($this->disk_path, '/');
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) $this->size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0).' KB';
        }

        return $bytes.' B';
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        $alt = trim((string) ($this->alt_text ?: pathinfo($this->original_name, PATHINFO_FILENAME)));
        $alt = str_replace(['[', ']'], '', $alt) ?: 'Image';

        return [
            'id' => $this->id,
            'doc_page_id' => $this->doc_page_id,
            'original_name' => $this->original_name,
            'alt_text' => $alt,
            'url' => $this->url,
            'markdown' => "![{$alt}]({$this->url})",
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'formatted_size' => $this->formatted_size,
            'created_at' => $this->created_at?->format('M j, Y'),
            'delete_url' => route('admin.docs.images.destroy', $this),
        ];
    }
}
