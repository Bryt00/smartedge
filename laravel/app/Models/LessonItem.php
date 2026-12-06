<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LessonItem extends Model
{
    use HasUuidIdentifier;

    protected $appends = [
        'embed_url',
        'youtube_id',
        'direct_video_url',
        'is_youtube',
        'duration_minutes',
        'drive_file_id',
        'drive_kind',
        'drive_preview_url',
        'drive_download_url',
        'is_google_drive',
    ];

    protected $fillable = [
        'uuid',
        'course_module_id',
        'title',
        'item_type',
        'content_body',
        'video_url',
        'drive_url',
        'attachment_path',
        'attachment_original_name',
        'estimated_minutes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'estimated_minutes' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function completions(): HasMany
    {
        return $this->hasMany(LessonCompletion::class, 'lesson_item_id');
    }

    public function hasVideo(): bool
    {
        return ! empty($this->video_url);
    }

    public function hasMaterial(): bool
    {
        return ! empty($this->drive_url) || ! empty($this->attachment_path);
    }

    public function getDriveFileIdAttribute(): ?string
    {
        return $this->parseGoogleDriveMeta()['id'] ?? null;
    }

    public function getDriveKindAttribute(): ?string
    {
        return $this->parseGoogleDriveMeta()['kind'] ?? null;
    }

    public function getIsGoogleDriveAttribute(): bool
    {
        return $this->parseGoogleDriveMeta() !== null;
    }

    public function getDrivePreviewUrlAttribute(): ?string
    {
        $meta = $this->parseGoogleDriveMeta();
        if (! $meta) {
            return null;
        }

        $id = $meta['id'];

        return match ($meta['kind']) {
            'document' => "https://docs.google.com/document/d/{$id}/preview",
            'presentation' => "https://docs.google.com/presentation/d/{$id}/embed",
            'spreadsheets' => "https://docs.google.com/spreadsheets/d/{$id}/preview",
            default => "https://drive.google.com/file/d/{$id}/preview",
        };
    }

    public function getDriveDownloadUrlAttribute(): ?string
    {
        if (empty($this->drive_url)) {
            return null;
        }

        $meta = $this->parseGoogleDriveMeta();
        if (! $meta) {
            return null;
        }

        $id = $meta['id'];

        return match ($meta['kind']) {
            'document' => "https://docs.google.com/document/d/{$id}/export?format=docx",
            'presentation' => "https://docs.google.com/presentation/d/{$id}/export/pptx",
            'spreadsheets' => "https://docs.google.com/spreadsheets/d/{$id}/export?format=xlsx",
            default => "https://drive.google.com/uc?export=download&id={$id}",
        };
    }

    /**
     * Extract Google Drive / Docs / Slides / Sheets file ID and resource kind.
     *
     * @return array{id: string, kind: string}|null
     */
    private function parseGoogleDriveMeta(): ?array
    {
        if (empty($this->drive_url)) {
            return null;
        }

        $url = trim((string) $this->drive_url);

        $parsed = parse_url($url);
        if (! $parsed || ! isset($parsed['host']) || ! isset($parsed['scheme'])) {
            return null;
        }

        if (! in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($parsed['host']);
        if ($host !== 'docs.google.com' && $host !== 'drive.google.com') {
            return null;
        }

        if (preg_match('#docs\.google\.com/(document|presentation|spreadsheets)/d/([A-Za-z0-9_-]{10,})#i', $url, $m)) {
            return ['id' => $m[2], 'kind' => strtolower($m[1])];
        }

        if (preg_match('#drive\.google\.com/file/d/([A-Za-z0-9_-]{10,})#i', $url, $m)) {
            return ['id' => $m[1], 'kind' => 'file'];
        }

        if (preg_match('#drive\.google\.com/(?:open|uc)\?[^\#]*\bid=([A-Za-z0-9_-]{10,})#i', $url, $m)) {
            return ['id' => $m[1], 'kind' => 'file'];
        }

        return null;
    }

    public function getDurationMinutesAttribute(): int
    {
        return (int) ($this->estimated_minutes ?? 45);
    }

    public function getYoutubeIdAttribute(): ?string
    {
        if (empty($this->video_url)) {
            return null;
        }

        $url = trim((string) $this->video_url);

        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?|shorts|live)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    public function getIsYoutubeAttribute(): bool
    {
        return ! empty($this->youtube_id);
    }

    public function getEmbedUrlAttribute(): ?string
    {
        if (empty($this->video_url)) {
            return null;
        }

        $ytId = $this->youtube_id;
        if ($ytId) {
            return 'https://www.youtube-nocookie.com/embed/' . $ytId;
        }

        $url = trim((string) $this->video_url);

        // Vimeo
        if (preg_match('/vimeo\.com\/(?:channels\/(?:\w+\/)?|groups\/([^\/]*)\/videos\/|album\/(\d+)\/video\/|)(\d+)/i', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[3];
        }

        return $url;
    }

    public function getDirectVideoUrlAttribute(): ?string
    {
        if (empty($this->video_url)) {
            return null;
        }

        $ytId = $this->youtube_id;
        if ($ytId) {
            return 'https://www.youtube.com/watch?v=' . $ytId;
        }

        return trim((string) $this->video_url);
    }
}

