<?php

namespace thedrama\craftsesame\variables;

use CraftCms\Cms\Support\Facades\HtmlStack;
use InvalidArgumentException;
use thedrama\craftsesame\models\Settings;
use thedrama\craftsesame\Sesame as SesamePlugin;
use Twig\Markup;

/**
 * `craft.sesame` in templates.
 */
class Sesame
{
    /** The session flash messages that the login form shows as toasts. */
    public const array TOAST_KEYS = ['register__success', 'register__danger', 'alreadyLoggedIn'];

    /** The CSS and JS files of the built front-end assets, by bundle. */
    private const array BUNDLES = [
        'form' => ['css/form.css', 'js/form.js'],
        'frontend' => ['css/frontend.css', 'js/frontend.js'],
    ];

    public function getSettings(): Settings
    {
        return SesamePlugin::getInstance()->getSettingsService()->getSettings();
    }

    public function getLogoUrl(): string
    {
        return SesamePlugin::getInstance()->getSettingsService()->getLogoUrl();
    }

    public function renderLoginForm(array $options = []): Markup
    {
        return SesamePlugin::getInstance()->getRenderService()->renderLoginForm([
            'applyFloatLabels' => $options['applyFloatLabels'] ?? true,
            'renderFlashes' => $options['renderFlashes'] ?? false,
            'toastBg' => $options['toastBg'] ?? '',
        ]);
    }

    public function renderLoginButton(array $options): Markup
    {
        return SesamePlugin::getInstance()->getRenderService()->renderLoginButton([
            'token' => $options['token'],
            'renderFlashes' => $options['renderFlashes'] ?? false,
            'toastBg' => $options['toastBg'] ?? '',
        ]);
    }

    /**
     * Adds the CSS and JS of a bundle (`form` or `frontend`) to the page, like an asset bundle did on Craft 5.
     *
     * ```twig
     * {% do craft.sesame.registerAssets('form') %}
     * ```
     */
    public function registerAssets(string $bundle = 'form'): void
    {
        if (!isset(self::BUNDLES[$bundle])) {
            throw new InvalidArgumentException("Unknown Sesame asset bundle: $bundle");
        }

        [$css, $js] = self::BUNDLES[$bundle];

        HtmlStack::cssFile($this->assetUrl($css), [], "sesame-$bundle-css");
        HtmlStack::jsFile($this->assetUrl($js), ['type' => 'module'], "sesame-$bundle-js");
    }

    /**
     * The flash messages of the last login request, by key, for the login form's toasts.
     *
     * @return array<string, string>
     */
    public function getToasts(): array
    {
        return array_filter(
            array_combine(self::TOAST_KEYS, array_map(fn(string $key) => session($key), self::TOAST_KEYS)),
            fn(mixed $message) => is_string($message) && $message !== '',
        );
    }

    // URL of a published asset, with the file's modification time to bust caches after an update
    private function assetUrl(string $path): string
    {
        $plugin = SesamePlugin::getInstance();
        $file = $plugin->getBasePath() . "/resources/dist/$path";

        return $plugin->asset("dist/$path") . (is_file($file) ? '?v=' . filemtime($file) : '');
    }
}
