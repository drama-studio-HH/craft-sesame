<?php

namespace thedrama\craftsesame\records;

use Carbon\CarbonInterface;
use CraftCms\Cms\Shared\BaseModel;

/**
 * A login link sent by mail (see database/migrations/Install.php for the table).
 *
 * @property int $id
 * @property string $token
 * @property int $userId
 * @property CarbonInterface $dateCreated
 * @property CarbonInterface $dateUpdated
 * @property int $lifetime in seconds
 * @property bool $tokenUsed
 */
class AuthenticationRecord extends BaseModel
{
    public const string TABLE = 'sesame_authentication';

    protected $table = self::TABLE;

    protected function casts(): array
    {
        return [
            'userId' => 'integer',
            'lifetime' => 'integer',
            'tokenUsed' => 'boolean',
        ];
    }

    public static function findByToken(string $token): ?self
    {
        return static::query()->where('token', $token)->first();
    }

    public function getIsExpired(): bool
    {
        return $this->tokenUsed || $this->dateCreated->copy()->addSeconds($this->lifetime)->isPast();
    }
}
