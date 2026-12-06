<?php

namespace App\Models;

use App\Enums\CheckResult;
use App\Support\RevisionChecklist;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Un punto de la pauta de una revisión precompra, con su resultado y fotos. */
class RevisionCheck extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = ['revision_id', 'section', 'label', 'critical', 'result', 'note', 'sort_order'];

    protected $touches = ['revision'];

    protected function casts(): array
    {
        return [
            'result' => CheckResult::class,
            'critical' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Revision, $this> */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(Revision::class);
    }

    public function sectionLabel(): string
    {
        return RevisionChecklist::label($this->section);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('fotos')
            ->useDisk(config('media-library.disk_name'))
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        Revision::registerRevisionConversions($this);
    }
}
