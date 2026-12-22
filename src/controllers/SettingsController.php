<?php

namespace thedrama\craftsesame\controllers;

use Craft;
use craft\web\Controller;
use thedrama\craftsesame\Sesame;
use yii\web\Response;

class SettingsController extends Controller
{
    public function actionSettings(): Response
    {
        // admins only; `false`: the settings are stored in the database, not in the project config,
        // so they can be edited where allowAdminChanges is disabled
        $this->requireAdmin(false);

        $settings = Sesame::getInstance()->settingsService->getSettings();

        // render the control panel settings
        return $this->renderTemplate('sesame/settings', [
            'settings' => $settings,
        ]);
    }

    public function actionSaveSettings(): Response
    {
        $this->requireAdmin(false);
        $this->requirePostRequest();
        $bodySettings = $this->request->getRequiredBodyParam('settings');
        $settingsService = Sesame::getInstance()->settingsService;

        // persist the settings to the database
        if ($settingsService->saveSettings($bodySettings)) {
            Craft::$app->getSession()->setNotice('Settings saved.');
        }

        return $this->redirectToPostedUrl();
    }
}
