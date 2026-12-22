<?php

namespace thedrama\craftsesame\services;

use CraftCms\Cms\View\TemplateMode;
use Twig\Markup;
use function CraftCms\Cms\template;

class RenderService
{
    // render the login form as Twig Markup
    public function renderLoginForm(array $variables): Markup
    {
        return new Markup(template('sesame/_partials/login-or-register', $variables, TemplateMode::Site), 'UTF-8');
    }

    public function renderLoginButton(array $variables): Markup
    {
        return new Markup(template('sesame/login-now', $variables, TemplateMode::Site), 'UTF-8');
    }
}
