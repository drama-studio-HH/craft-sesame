<?php

namespace thedrama\craftsesame\records;

use craft\db\ActiveRecord;

// see migrations/Install.php for which fields this record has
/**
 * @property int $id
 * @property int $siteId
 * @property bool $allowUserRegistration
 * @property string|null $allowedHosts
 * @property string $logoSource
 * @property int $lifetime
 * @property string|null $redirectUrl
 * @property string $dateCreated
 * @property string $dateUpdated
 */
class SettingsRecord extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%sesame_settings}}';
    }
}
