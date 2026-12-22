# Sesame

Sesame is a lightweight Craft CMS plugin that enables password-less authentication via magic links. Users receive a one-time, time-limited login link directly to their inbox, with no password required. This not only streamlines the login experience but also eliminates the risk of weak or compromised credentials. *Open Sesame* — just click the link and you're in.

## Requirements

| Sesame | Craft CMS | PHP | Branch |
|---|---|---|---|
| 2.x | 6.0 (currently beta) | 8.5 or later | `2.x` |
| 1.x | 5.0 or later | 8.2 or later | `main` |

Sesame requires the **Pro** edition of Craft CMS.

Sesame 2.x is a native Craft 6 plugin (a Laravel service provider). It doesn't need the [Yii2 adapter](https://craftcms.com/docs/6.x/extend/adapter.html).

> [!WARNING]
> Craft 6 is still in beta. Do not use Sesame 2.x in production before Craft 6 is stable.

## Installation

Require the plugin with Composer, then install it.

**Craft 6 (Sesame 2.x)**

```bash
composer require thedrama/craft-sesame:^2.0
php artisan craft:plugin:install sesame
```

**Craft 5 (Sesame 1.x)**

```bash
composer require thedrama/craft-sesame:^1.0
php craft plugin/install sesame
```

Sesame's CSS, JS and logo are published to `public/vendor/thedrama/craft-sesame/` when the plugin is installed, and again by `php artisan craft:setup:publish`, which Craft projects run after every `composer install`.

Sesame 2.x registers new users itself, independent of Craft's public registration settings: a new user is created as pending (in the default user group, if one is set) and activated with their first login, since the login link proves that they own the email address.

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

Sesame ships its own templates for the error page (`sesame/login-failure`) and for the email (`sesame/email/login`). You can override them by placing a template with the same path in your site's templates folder.

Your own templates can add Sesame's CSS and JS with `{% do craft.sesame.registerAssets('form') %}` (or `'frontend'` for the standalone page styles), and show the login messages with `craft.sesame.toasts`.

### Template variable

`craft.sesame` provides:

| Method / property | Description |
|---|---|
| `renderLoginForm(options)` | Renders the login/registration form (see above). |
| `renderLoginButton(options)` | Renders the login button for a token (see above). |
| `registerAssets(bundle)` | Adds Sesame's CSS and JS to the page: `form` (default) or `frontend`. |
| `toasts` | The messages of the last login request, by key (`register__success`, `register__danger`, `alreadyLoggedIn`). |
| `settings` | The plugin settings for the current site. |
| `logoUrl` | The URL of the configured logo, or the Sesame logo. |

## Settings

Go to **Settings → Plugins → Sesame** in the control panel (`admin/sesame/settings`). Only admins can open it. Settings are stored per site in the database, not in the project config, so they can be changed on environments where `allowAdminChanges` is off.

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

Sesame dispatches these Laravel events. Listeners can change the public properties.

| Event class | When | Use |
|---|---|---|
| `RegisterAllowedHostsEvent` | Before an email address is checked | Modify the allowed hosts (`$event->hosts`). |
| `ModifyTemplateEvent` | After the login mail was rendered | Modify the email HTML (`$event->template`). |
| `MailEvent` | Before the login mail is sent | Modify the mail (`$event->mail`, a Laravel mailable), e.g. its subject. |
| `LoginEvent` | After a user was logged in | React to a login (`$event->user`), or reject it by setting `$event->success` to `false`. |

All of them are in the `thedrama\craftsesame\events` namespace. Listen to them in a service provider:

```php
use Illuminate\Support\Facades\Event;
use thedrama\craftsesame\events\RegisterAllowedHostsEvent;

Event::listen(function (RegisterAllowedHostsEvent $event) {
    $event->hosts[] = 'example.org';
});
```

## Upgrading from 1.x to 2.x

1. Upgrade your project to Craft 6 (see [Upgrading to Craft 6](https://craftcms.com/docs/6.x/upgrade.html)).
2. Require Sesame 2.x: `composer require thedrama/craft-sesame:^2.0 -W`
3. Move your site templates (including `sesame/login`) to `resources/views/`, and a `config/sesame.php` to `config/craft/sesame.php`.
4. Update your event listeners: they are Laravel events now (see [Events](#events)). The `AuthenticationService::EVENT_*` constants and `yii\base\Event::on()` no longer work.
5. Update your overrides of Sesame's templates, if you have any:
   - `{% do view.registerAssetBundle('thedrama\\craftsesame\\assetbundles\\FormAsset') %}` → `{% do craft.sesame.registerAssets('form') %}` (`FrontendAsset` → `'frontend'`)
   - `craft.app.session.getFlash('mail')` → `session('mail')`
   - `craft.app.session.getAllFlashes(true)` → `craft.sesame.toasts`
   - `craft.app.request.csrfToken` / `craft.app.config.general.csrfTokenName` → `csrfInput()`, or `csrf_token()` and `_token`

Sesame 2.x has no database changes compared to 1.x, so existing settings, users and login links keep working. The login form keeps posting to `sesame/sesame/register` and `sesame/sesame/login`, and the login links keep the `/sesame/<token>` URL.

## Development

```bash
composer install
composer phpstan    # static analysis
composer check-cs   # coding standard (composer fix-cs to fix)
```
