<?php

declare(strict_types=1);

namespace Walid1508\FilamentTweak\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string $user_type
 * @property int|string $user_id
 * @property string $panel_id
 * @property array<string, string> $preferences
 */
class FilamentTweakPreference extends Model
{
    protected $table = 'filament_tweak_preferences';

    protected $fillable = [
        'user_type',
        'user_id',
        'panel_id',
        'preferences',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'preferences' => 'array',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function user(): MorphTo
    {
        return $this->morphTo();
    }
}
