<?php

namespace thedrama\craftsesame\models;

use CraftCms\Cms\Support\Json;

/**
 * The settings of the current site, read from the sesame_settings table.
 */
class Settings
{
    public function __construct(
        public bool $allowUserRegistration = true,
        // one host per line
        public array|string|null $allowedHosts = [],
        // TODO: the logo source should be able to be configured to a static URL instead of an asset
        // for now, the logo is either the Sesame logo, or a user-uploaded Asset
        public string $logoSource = '{"type":"asset"}',
        // lifetime, in seconds
        public int $lifetime = 15 * 60,
        public ?string $redirectUrl = null,
    ) {
    }

    // some settings are configured as multiline strings
    // credit: https://github.com/verbb/knock-knock/blob/craft-5/src/models/Settings.php#L77
    public function getSettingAsMultiline(string $setting): string
    {
        if (is_array($this->$setting)) {
            return implode(PHP_EOL, $this->$setting);
        }

        return (string)$this->$setting;
    }

    /** @return string[] */
    public function getAllowedHosts(): array
    {
        return $this->normalizeList($this->allowedHosts);
    }

    public function getLogoSourceAsArray(): array
    {
        // Sesame 1.x stored the JSON encoded twice (a JSON string in a JSON column), so decode until it's an array
        $value = $this->logoSource;
        for ($i = 0; is_string($value) && $i < 3; $i++) {
            $value = Json::decodeIfJson($value);
        }

        return is_array($value) ? $value : [];
    }

    /** @return int|null The ID of the logo asset, if one is selected */
    public function getLogoId(): ?int
    {
        $elements = $this->getLogoSourceAsArray()['elements'] ?? null;
        $id = is_array($elements) ? reset($elements) : $elements;

        return $id ? (int)$id : null;
    }

    // credit: https://github.com/verbb/knock-knock/blob/craft-5/src/models/Settings.php#L114
    private function normalizeList(array|string|null $value): array
    {
        if (is_array($value)) {
            // Handle legacy format: array with a single multi-line string
            if (count($value) === 1 && is_string($value[0] ?? null) && str_contains($value[0], "\n")) {
                return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $value[0]))));
            }

            return array_values(array_filter($value));
        }

        if (is_string($value)) {
            return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $value))));
        }

        return [];
    }
}
