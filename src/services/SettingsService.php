<?php

namespace thedrama\craftsesame\services;

use CraftCms\Cms\Asset\Elements\Asset;
use CraftCms\Cms\Cms;
use CraftCms\Cms\Support\Facades\Sites;
use CraftCms\Cms\Support\Json;
use CraftCms\Cms\Support\Url;
use thedrama\craftsesame\models\Settings;
use thedrama\craftsesame\records\SettingsRecord;
use thedrama\craftsesame\Sesame;

class SettingsService
{
    // return settings from the settings record, or the default settings record if it doesn't exist
    public function getSettings(): Settings
    {
        $settingsRecord = $this->getSettingsRecord();

        return new Settings(
            allowUserRegistration: $settingsRecord->allowUserRegistration,
            allowedHosts: $settingsRecord->allowedHosts,
            logoSource: $settingsRecord->logoSource,
            lifetime: $settingsRecord->lifetime,
            redirectUrl: $settingsRecord->redirectUrl,
        );
    }

    // return the settings record for the current or primary site if it exists, else a new record with the default values
    public function getSettingsRecord(): SettingsRecord
    {
        $siteId = Sites::getCurrentSite()->id;

        return SettingsRecord::query()->firstOrNew(['siteId' => $siteId]);
    }

    /**
     * Saves the settings from the settings screen.
     *
     * @param array{allowUserRegistration: bool, allowedHosts: ?string, logoId: int[], lifetime: int, redirectUrl: ?string} $settings
     */
    public function saveSettings(array $settings): bool
    {
        $settingsRecord = $this->getSettingsRecord();

        $settingsRecord->allowUserRegistration = $settings['allowUserRegistration'];
        $settingsRecord->allowedHosts = $settings['allowedHosts'];
        $settingsRecord->logoSource = Json::encode([
            'type' => 'asset',
            // stored as a list of ID strings, as Sesame 1.x did
            'elements' => array_map('strval', $settings['logoId']),
        ]);
        $settingsRecord->lifetime = $settings['lifetime'];
        $settingsRecord->redirectUrl = $settings['redirectUrl'];

        return $settingsRecord->save();
    }

    // return the user-configured logo URL, or the published Sesame logo
    public function getLogoUrl(): string
    {
        $logoId = $this->getSettings()->getLogoId();
        $logo = $logoId ? Asset::find()->id($logoId)->status(null)->first() : null;

        return $logo?->getUrl() ?? Sesame::getInstance()->asset('dist/svg/icon.svg');
    }

    // redirect URL from the settings, else the postLoginRedirect config setting, else the base URL of the current site
    public function getRedirectUrl(): string
    {
        $url = $this->getSettings()->redirectUrl ?: Cms::config()->getPostLoginRedirect();

        return Url::isAbsoluteUrl($url) ? $url : Url::siteUrl($url);
    }
}
