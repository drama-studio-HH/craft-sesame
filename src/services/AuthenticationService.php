<?php

namespace thedrama\craftsesame\services;

use CraftCms\Cms\Cms;
use CraftCms\Cms\Edition;
use CraftCms\Cms\Support\Facades\Elements;
use CraftCms\Cms\Support\Facades\Sites;
use CraftCms\Cms\Support\Facades\Users;
use CraftCms\Cms\Support\Str;
use CraftCms\Cms\User\Elements\User;
use CraftCms\Cms\View\TemplateMode;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Support\Facades\Log;
use thedrama\craftsesame\events\LoginEvent;
use thedrama\craftsesame\events\MailEvent;
use thedrama\craftsesame\events\ModifyTemplateEvent;
use thedrama\craftsesame\events\RegisterAllowedHostsEvent;
use thedrama\craftsesame\mail\LoginMail;
use thedrama\craftsesame\models\AuthenticationResponse;
use thedrama\craftsesame\models\LoginRequestResponse;
use thedrama\craftsesame\records\AuthenticationRecord;
use Throwable;
use function CraftCms\Cms\craftAuth;
use function CraftCms\Cms\t;
use function CraftCms\Cms\template;

class AuthenticationService
{
    public function __construct(
        private readonly SettingsService $settingsService,
    ) {
    }

    // random URL-safe token, for the login links
    public function getToken(int $length = 32): string
    {
        return Str::random($length);
    }

    // check if a given email can login or register
    public function requestLogin(string $email): LoginRequestResponse
    {
        // a user could already exist for the given email
        $user = Users::getUserByUsernameOrEmail($email);

        // a user could have previously registered with a domain which since then has been removed from the allowed hosts list
        // in this case, they should still be allowed to log in
        if ($user) {
            return new LoginRequestResponse(success: true, user: $user);
        }

        $settings = $this->settingsService->getSettings();

        // if the email does not have an associated user, and user registration is not allowed, fail
        if (!$settings->allowUserRegistration) {
            return new LoginRequestResponse(success: false);
        }

        // allow other plugins or modules to modify the allowed hosts
        $event = new RegisterAllowedHostsEvent(
            hosts: array_values(array_unique(array_merge(
                (array)config('craft.sesame.allowedHosts', []),
                $settings->getAllowedHosts(),
            ))),
            email: $email,
        );
        event($event);

        return new LoginRequestResponse(success: $this->isAllowedHost($email, $event->hosts));
    }

    // empty list for allowed hosts implies that any email domain is allowed
    public function isAllowedHost(string $email, array $allowedHosts): bool
    {
        if ($allowedHosts === []) {
            return true;
        }

        // compare the last two labels of the email's domain (e.g. `mail.thedrama.de` → `thedrama.de`) with the configured hosts
        $hostParts = explode('.', mb_strtolower(substr($email, strrpos($email, '@') + 1)));
        $host = implode('.', array_slice($hostParts, -2, 2));

        return in_array($host, array_map('mb_strtolower', $allowedHosts), true);
    }

    /**
     * Creates a pending user for the email. The user is activated with their first login,
     * which proves that the email belongs to them. Returns null if the user couldn't be saved.
     */
    public function registerUser(string $email): ?User
    {
        $user = new User();
        $user->email = $email;
        if (!Cms::config()->users->useEmailAsUsername) {
            $user->username = $email;
        }
        $user->pending = true;
        // keep track of which site they registered from, as Craft's own registration does
        $user->affiliatedSiteId = Sites::getCurrentSite()->id;

        if (Edition::isAtLeast(Edition::Pro)) {
            // the default user group, so that conditions based on user groups apply to them right away
            $user->setGroups(Users::getDefaultUserGroups($user));
        }

        if (!Elements::saveElement($user)) {
            Log::warning('Sesame couldn’t register a user: ' . $user->errors()->toJson());

            return null;
        }

        if (Edition::isAtLeast(Edition::Pro)) {
            Users::assignUserToDefaultGroup($user);
        }

        return $user;
    }

    // persist the authentication request to the database, and send the login mail
    public function storeAuth(string $email): void
    {
        $user = Users::getUserByUsernameOrEmail($email);

        if (!$user || !$user->email) {
            return;
        }

        $settings = $this->settingsService->getSettings();
        $token = $this->getToken();

        $template = template('sesame/email/login', [
            'token' => $token,
        ], TemplateMode::Site);

        // allow other plugins to make modifications to the email template
        event($templateEvent = new ModifyTemplateEvent(template: $template, token: $token));

        $mail = new LoginMail(
            body: $templateEvent->template,
            subject: t('Your Login for {siteName}', ['siteName' => Sites::getCurrentSite()->getName()], 'sesame'),
        );
        $mail->to($user->email);
        $mail->siteId = Sites::getCurrentSite()->id;

        // allow other plugins to make modifications to the sent mail
        event($mailEvent = new MailEvent(mail: $mail));

        $mailEvent->mail->send(app(MailFactory::class));

        $record = new AuthenticationRecord();
        $record->userId = $user->id;
        $record->token = $token;
        $record->lifetime = $settings->lifetime;
        $record->save();
    }

    // for a given auth record, check if it can authenticate
    public function handleAuthRequest(?AuthenticationRecord $authRecord): AuthenticationResponse
    {
        if (!$authRecord) {
            return new AuthenticationResponse(errors: [['message' => t('The specified token does not exist.', category: 'sesame')]]);
        }

        if ($authRecord->tokenUsed) {
            return new AuthenticationResponse(errors: [['message' => t('The specified token is already used.', category: 'sesame')]]);
        }

        if ($authRecord->getIsExpired()) {
            return new AuthenticationResponse(errors: [['message' => t('The specified token is expired.', category: 'sesame')]]);
        }

        return new AuthenticationResponse(success: true, redirectUrl: $this->settingsService->getRedirectUrl());
    }

    // log the user in, and consume the token if the login was successful
    public function login(AuthenticationRecord $authRecord): bool
    {
        $user = Users::getUserById($authRecord->userId);
        $guard = craftAuth();

        if (!$user || $user->suspended || !$guard instanceof StatefulGuard) {
            return false;
        }

        // the login link proves that the email belongs to the user, so a pending (or deactivated) user can be activated
        if (!$user->active) {
            try {
                Users::activateUser($user);
            } catch (Throwable $e) {
                Log::warning("Sesame couldn’t activate user $user->id: {$e->getMessage()}");

                return false;
            }
        }

        $success = $guard->loginUsingId($user->id) !== false;

        // let plugins decide if the login attempt should be successful or not
        event($loginEvent = new LoginEvent(user: $user, success: $success));

        if ($loginEvent->success) {
            $authRecord->tokenUsed = true;
            $authRecord->save();

            return true;
        }

        // log the user out if they were successfully logged in but deemed a failure by an event
        if ($guard->check()) {
            $guard->logout();
        }

        // TODO: decide if logging the user in but failing to do so should consume the token
        return false;
    }
}
