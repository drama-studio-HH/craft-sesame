<?php

namespace thedrama\craftsesame\records;

use CraftCms\Cms\Shared\BaseModel;

/**
 * The settings of one site (see database/migrations/Install.php for the table).
 *
 * @property int $id
 * @property int $siteId
 * @property bool $allowUserRegistration
 * @property string|null $allowedHosts one host per line
 * @property string $logoSource JSON, e.g. `{"type":"asset","elements":["12"]}`
 * @property int $lifetime in seconds
 * @property string|null $redirectUrl
 */
class SettingsRecord extends BaseModel
{
    public const string TABLE = 'sesame_settings';

    protected $table = self::TABLE;

    protected $attributes = [
        'allowUserRegistration' => true,
        'logoSource' => '{"type":"asset"}',
        'lifetime' => 15 * 60,
    ];

    protected function casts(): array
    {
        return [
            'siteId' => 'integer',
            'allowUserRegistration' => 'boolean',
            'lifetime' => 'integer',
        ];
    }
}
