# Sesame

Sesame is a lightweight Craft CMS plugin that enables password-less authentication via magic links. Users receive a one-time, time-limited login link directly to their inbox, with no password required. This not only streamlines the login experience but also eliminates the risk of weak or compromised credentials. *Open Sesame* — just click the link and you're in.

## Requirements

| Sesame | Craft CMS | PHP | Branch |
|---|---|---|---|
| 2.x | 6.0 (currently beta) | 8.5 or later | `2.x` |
| 1.x | 5.0 or later | 8.2 or later | `main` |

Sesame requires the **Pro** edition of Craft CMS.

Sesame 2.x runs on Craft 6 through the [Yii2 adapter](https://craftcms.com/docs/6.x/extend/adapter.html) (`craftcms/yii2-adapter`), which it requires as a dependency. Note that the adapter requires `symfony/mailer` 7.x, so Composer may downgrade `symfony/mailer` and `symfony/mime` from 8.x to 7.4 when you install Sesame (run `composer require` with `-W` if Composer refuses).

> [!WARNING]
> Craft 6 is still in beta. Do not use Sesame 2.x in production before Craft 6 is stable.

## Installation

Require the plugin with Composer, then install it.

**Craft 6 (Sesame 2.x)**

```bash
composer require thedrama/craft-sesame:^2.0 -W
php artisan craft:plugin:install sesame
```

**Craft 5 (Sesame 1.x)**

```bash
composer require thedrama/craft-sesame:^1.0
php craft plugin/install sesame
```

On installation, Sesame updates Craft's user settings (on Craft Pro): it enables public registration (`allowPublicRegistration`) and turns off email verification (`requireEmailVerification`), since the magic link already proves that the user owns the email address.

## Usage

### 1. Login form

Render the login/registration form in any of your site templates:

```twig
{{ craft.sesame.renderLoginForm({
    applyFloatLabels: true, {# floating labels on the inputs, default: true #}
    renderFlashes: true,    {# show flash messages as toasts, default: false #}
    toastBg: '',            {# optional background for the toasts #}
}) }}
```

The user enters their email address. If the address belongs to an existing user, or if registration is allowed for its domain, Sesame creates the user if necessary and sends a login link to the address.

### 2. Login page (required)

The login link points to `/sesame/<token>`. Sesame renders the site template **`sesame/login`** for it, so your site has to provide that template, e.g. `templates/sesame/login.twig` (Craft 5) or `resources/views/sesame/login.twig` (Craft 6). It receives the variables `token` and `renderFlashes`. Render the login button in it:

```twig
{% extends '_layouts/site' %}

{% block content %}
    {{ craft.sesame.renderLoginButton({
        token: token,
        renderFlashes: renderFlashes,
    }) }}
{% endblock %}
```

The user clicks the button to log in. Afterwards, they are redirected to the configured redirect URL (see [Settings](#settings)).

Sesame ships its own templates for the remaining pages (`sesame/register-success`, `sesame/register-failure`, `sesame/login-failure`) and for the email (`sesame/email/login`). You can override any of them by placing a template with the same path in your site's templates folder.

### Template variable

`craft.sesame` provides:

| Method / property | Description |
|---|---|
| `renderLoginForm(options)` | Renders the login/registration form (see above). |
| `renderLoginButton(options)` | Renders the login button for a token (see above). |
| `settings` | The plugin settings for the current site. |
| `logoUrl` | The URL of the configured logo, or the Sesame logo. |

## Settings

Go to **Sesame → Settings** in the control panel. Settings are stored per site.

| Setting | Description | Default |
|---|---|---|
| Allow user registration | Whether new users can register through the login form. | On |
| Allowed hosts | Email domains that may register, one per line. Leave empty to allow any domain. Existing users can always log in. | Empty |
| Logo | An asset to show in the login form instead of the Sesame logo. | Sesame logo |
| Token lifetime | How long a login link is valid, in seconds. | 900 (15 minutes) |
| Redirect URL | Where users go after logging in. | Craft's `postLoginRedirect`, or the current site's base URL |

Allowed hosts are matched against the last two parts of the email's domain, so `example.com` also allows `name@mail.example.com`.

You can also set allowed hosts in a config file, which are merged with the hosts from the settings: `config/craft/sesame.php` (Craft 6) or `config/sesame.php` (Craft 5).

```php
<?php

return [
    'allowedHosts' => ['example.com'],
];
```

## Events

`thedrama\craftsesame\services\AuthenticationService` triggers these events:

| Constant | Event class | Use |
|---|---|---|
| `EVENT_REGISTER_ALLOWED_HOSTS_EVENT` | `RegisterAllowedHostsEvent` | Modify the allowed hosts (`$event->hosts`). |
| `EVENT_MODIFY_TEMPLATE_EVENT` | `ModifyTemplateEvent` | Modify the rendered email HTML (`$event->template`). |
| `EVENT_BEFORE_SEND_MAIL_EVENT` | `MailEvent` | Modify the email message before it is sent (`$event->mail`). |
| `EVENT_AFTER_LOGIN_EVENT` | `LoginEvent` | React to a login (`$event->user`), or reject it by setting `$event->success` to `false`. |

```php
use thedrama\craftsesame\events\RegisterAllowedHostsEvent;
use thedrama\craftsesame\services\AuthenticationService;
use yii\base\Event;

Event::on(
    AuthenticationService::class,
    AuthenticationService::EVENT_REGISTER_ALLOWED_HOSTS_EVENT,
    function (RegisterAllowedHostsEvent $event) {
        $event->hosts[] = 'example.org';
    }
);
```

## Upgrading from 1.x to 2.x

1. Upgrade your project to Craft 6 (see [Upgrading to Craft 6](https://craftcms.com/docs/6.x/upgrade.html)).
2. Require Sesame 2.x: `composer require thedrama/craft-sesame:^2.0 -W`
3. Move your site templates (including `sesame/login`) to `resources/views/`, and a `config/sesame.php` to `config/craft/sesame.php`.

Sesame 2.x has no database changes compared to 1.x. Its templates, settings and events are unchanged.

## Development

```bash
composer install
composer phpstan    # static analysis
composer check-cs   # coding standard (composer fix-cs to fix)
```
