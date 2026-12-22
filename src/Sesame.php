<?php

namespace thedrama\craftsesame;

use CraftCms\Cms\Edition;
use CraftCms\Cms\Plugin\Plugin;
use CraftCms\Cms\Support\Facades\I18N;
use CraftCms\Cms\Support\Url;
use CraftCms\Cms\Twig\Variables\CraftVariable;
use Override;
use thedrama\craftsesame\services\AuthenticationService;
use thedrama\craftsesame\services\RenderService;
use thedrama\craftsesame\services\SettingsService;
use thedrama\craftsesame\variables\Sesame as SesameVariable;
use Yiisoft\Translator\CategorySource;
use Yiisoft\Translator\IntlMessageFormatter;
use Yiisoft\Translator\Message\Php\MessageSource;

/**
 * Sesame plugin: password-less login with magic links.
 *
 * Routes are loaded from `routes/web.php` (the token link), `routes/actions.php` (the login form actions)
 * and `routes/cp.php` (the settings screen), the install migration from `database/migrations/Install.php`.
 *
 * @property-read AuthenticationService $authenticationService
 * @property-read SettingsService $settingsService
 * @property-read RenderService $renderService
 */
class Sesame extends Plugin
{
    public bool $hasCpSettings = true;
    public Edition $minCmsEdition = Edition::Pro;

    /**
     * The front-end templates, which projects can override in their own `templates/sesame` folder.
     *
     * @var array<string, string|string[]>
     */
    protected array $siteTemplateRoots = ['sesame' => __DIR__ . '/templates/_special'];

    /**
     * The built front-end assets, published to `public/vendor/<package name>/dist`
     * on install and by `craft:setup:publish` (which runs after every `composer install`).
     *
     * @var array<string, string>
     */
    protected array $publishables = [__DIR__ . '/resources/dist' => 'dist'];

    #[Override]
    public function register(): void
    {
        $this->app->singleton(AuthenticationService::class);
        $this->app->singleton(SettingsService::class);
        $this->app->singleton(RenderService::class);
    }

    public function boot(): void
    {
        // craft.sesame
        CraftVariable::macro('sesame', fn() => new SesameVariable());

        // the project's `lang/<locale>/sesame.php` overrides Sesame's own translations, as `translations/` did on Craft 5
        // (added after the plugin's own source, which Craft registers before boot(), and the last added source wins)
        if (is_dir(lang_path())) {
            I18N::addCategorySources(new CategorySource(
                name: $this->t9nCategory ?? $this->handle,
                reader: new MessageSource(lang_path()),
                formatter: new IntlMessageFormatter(),
            ));
        }
    }

    #[Override]
    public function getSettingsResponse(): mixed
    {
        // the settings are stored per site in the database, not in the project config, so they have their own screen
        return redirect(Url::cpUrl('sesame/settings'));
    }

    public function getAuthenticationService(): AuthenticationService
    {
        return $this->app->make(AuthenticationService::class);
    }

    public function getSettingsService(): SettingsService
    {
        return $this->app->make(SettingsService::class);
    }

    public function getRenderService(): RenderService
    {
        return $this->app->make(RenderService::class);
    }

    /**
     * Keeps `Sesame::getInstance()->settingsService` etc. working, as on Craft 5.
     */
    public function __get(string $name): mixed
    {
        return match ($name) {
            'authenticationService' => $this->getAuthenticationService(),
            'settingsService' => $this->getSettingsService(),
            'renderService' => $this->getRenderService(),
            default => trigger_error('Undefined property: ' . static::class . '::$' . $name, E_USER_WARNING),
        };
    }
}
