<?php

namespace thedrama\craftsesame\controllers;

use CraftCms\Cms\Asset\Elements\Asset;
use CraftCms\Cms\Cp\Data\ActionItem;
use CraftCms\Cms\Http\RespondsWithFlash;
use CraftCms\Cms\Http\Responses\CpScreenResponse;
use CraftCms\Cms\Support\Url;
use CraftCms\Cms\Ui\Controls\AssetSelect;
use CraftCms\Cms\Ui\Controls\Lightswitch;
use CraftCms\Cms\Ui\Controls\Number;
use CraftCms\Cms\Ui\Controls\Text;
use CraftCms\Cms\Ui\Controls\Textarea;
use CraftCms\Cms\Ui\Nodes\Field;
use CraftCms\Cms\Ui\Ui;
use CraftCms\Cms\Ui\UiContext;
use CraftCms\Cms\Ui\UiPayload;
use CraftCms\Cms\Ui\UiResolver;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use thedrama\craftsesame\services\SettingsService;
use function CraftCms\Cms\t;

/**
 * The settings screen in the control panel (admins only, see routes/cp.php).
 */
class SettingsController
{
    use RespondsWithFlash;

    public function __construct(
        private readonly SettingsService $settingsService,
        private readonly UiResolver $uiResolver,
    ) {
    }

    public function edit(): CpScreenResponse
    {
        return new CpScreenResponse()
            ->title('Sesame')
            ->crumbs([
                new ActionItem()->label(t('Settings'))->href(Url::cpUrl('settings')),
                new ActionItem()->label(t('Plugins'))->href(Url::cpUrl('settings/plugins')),
                new ActionItem()->label('Sesame'),
            ])
            ->redirectUrl('sesame/settings')
            ->ui($this->settingsUi(), props: [
                'readOnly' => false,
                'submit' => [
                    'method' => 'post',
                    'url' => action([self::class, 'update']),
                ],
            ]);
    }

    public function update(Request $request): Response
    {
        $settings = $request->validate([
            'allowUserRegistration' => ['boolean'],
            'allowedHosts' => ['nullable', 'string', 'max:255'],
            'logoId' => ['nullable', 'array', 'max:1'],
            'logoId.*' => ['integer'],
            'lifetime' => ['required', 'integer', 'min:60', 'max:86400'],
            'redirectUrl' => ['nullable', 'string', 'max:255'],
        ]);

        $saved = $this->settingsService->saveSettings([
            'allowUserRegistration' => $request->boolean('allowUserRegistration'),
            'allowedHosts' => $settings['allowedHosts'] ?? null,
            'logoId' => array_map('intval', $settings['logoId'] ?? []),
            'lifetime' => (int)$settings['lifetime'],
            'redirectUrl' => ($settings['redirectUrl'] ?? null) ?: null,
        ]);

        if (!$saved) {
            return $this->asFailure(t('Couldn’t save the settings.', category: 'sesame'));
        }

        return $this->asSuccess(t('Settings saved.', category: 'sesame'));
    }

    private function settingsUi(): UiPayload
    {
        $settings = $this->settingsService->getSettings();
        $logoId = $settings->getLogoId();

        $ui = Ui::make([
            Field::make(t('Allow user registration', category: 'sesame'), Lightswitch::make('allowUserRegistration'))
                ->instructions(t('Whether new users should be allowed to register using the login form or not.', category: 'sesame')),
            Field::make(t('Allowed hosts', category: 'sesame'), Textarea::make('allowedHosts')->rows(10))
                ->instructions(t('Enter the host names (for example \'gmail.com\') for which user registration is allowed. An empty list will allow any emails.', category: 'sesame')),
            Field::make(t('Select logo file', category: 'sesame'), AssetSelect::make('logoId')
                ->elementType(Asset::class)
                ->criteria(['kind' => ['image']])
                ->selectionLabel(t('Select logo file', category: 'sesame'))
                ->viewMode(AssetSelect::VIEW_MODE_THUMBS)
                ->limit(1)),
            Field::make(t('Token Lifetime (in seconds)', category: 'sesame'), Number::make('lifetime')->size(6)->min(60)->max(86400))
                ->instructions(t('Enter the lifetime of the tokens Sesame sends out, in seconds. Defaults to 900 seconds (15 minutes).', category: 'sesame'))
                ->required(),
            Field::make(t('Redirect URL', category: 'sesame'), Text::make('redirectUrl'))
                ->instructions(t('Enter the URL which users should be redirected to after successfully logging in. Defaults to the `postLoginRedirect` general configuration, or the current site\'s base URL.', category: 'sesame')),
        ]);

        return $this->uiResolver->resolve($ui, new UiContext(
            values: [
                'allowUserRegistration' => $settings->allowUserRegistration,
                'allowedHosts' => $settings->getSettingAsMultiline('allowedHosts'),
                'logoId' => $logoId ? [$logoId] : [],
                'lifetime' => $settings->lifetime,
                'redirectUrl' => $settings->redirectUrl,
            ],
        ));
    }
}
