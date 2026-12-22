<?php

namespace thedrama\craftsesame\controllers;

use CraftCms\Cms\Http\RespondsWithFlash;
use CraftCms\Cms\View\TemplateMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use thedrama\craftsesame\records\AuthenticationRecord;
use thedrama\craftsesame\services\AuthenticationService;
use Throwable;
use function CraftCms\Cms\pageTemplate;
use function CraftCms\Cms\t;

/**
 * The login form's actions and the page of the login link (see routes/actions.php and routes/web.php).
 * Users who are already logged in are redirected before any of these run.
 */
class SesameController
{
    use RespondsWithFlash;

    public function __construct(
        private readonly AuthenticationService $authService,
    ) {
    }

    // request a login link, registering a new user if needed
    public function register(Request $request): RedirectResponse
    {
        $email = trim((string)($request->input('email') ?: $request->input('previousEmail')));

        abort_if($email === '', 400, 'Request missing required body param');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->failure();
        }

        // check if the user is allowed to log in or register
        $loginResponse = $this->authService->requestLogin($email);

        if (!$loginResponse->success) {
            return $this->failure();
        }

        try {
            // if the requested user does not exist, we will create it
            if (!$loginResponse->user && !$this->authService->registerUser($email)) {
                return $this->failure();
            }

            // persist the authentication request in the database, and send the mail
            $this->authService->storeAuth($email);
        } catch (Throwable $e) {
            report($e);

            return $this->failure();
        }

        session()->flash('register__success', t('Your login request was handled successfully. If an account with the specified email exists, a mail will be sent to it.', category: 'sesame'));
        session()->flash('mail', $email);

        return $this->redirectBack();
    }

    // render the page where the user confirms their login
    public function show(string $token): Response
    {
        $loginResponse = $this->authService->handleAuthRequest(AuthenticationRecord::findByToken($token));

        if ($loginResponse->success) {
            return response(pageTemplate('sesame/login', ['token' => $token, 'renderFlashes' => false], TemplateMode::Site));
        }

        // if we have any errors, they will be passed to the template
        return response(pageTemplate('sesame/login-failure', ['errors' => $loginResponse->errors], TemplateMode::Site));
    }

    public function login(Request $request): Response
    {
        $token = $request->validate(['token' => ['required', 'string']])['token'];
        $authRecord = AuthenticationRecord::findByToken($token);

        // check if we have a request with such a token
        $loginResponse = $this->authService->handleAuthRequest($authRecord);

        if ($loginResponse->success && $authRecord && $this->authService->login($authRecord)) {
            return redirect($loginResponse->redirectUrl);
        }

        // if we have any errors, they will be passed to the template
        return response(pageTemplate('sesame/login-failure', ['errors' => $loginResponse->errors], TemplateMode::Site));
    }

    private function failure(): RedirectResponse
    {
        session()->flash('register__danger', t('Unfortunately we could not process your request. Please try again later, or with a different mail.', category: 'sesame'));

        return $this->redirectBack();
    }

    // back to the posted `redirect` URL, or to the page with the login form
    private function redirectBack(): RedirectResponse
    {
        return redirect()->to($this->getPostedRedirectUrl() ?? url()->previous());
    }
}
