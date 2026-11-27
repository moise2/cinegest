<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\ActivityLog;
use App\Models\LoginAttempt;

final class LoginController extends Controller
{
    public function show(Request $request): Response
    {
        return $this->view('auth/login');
    }

    public function login(Request $request): Response
    {
        $data = $this->validate($request, [
            'email'    => 'required|email|max:190',
            'password' => 'required|string|max:255',
        ], ['email' => 'Adresse e-mail', 'password' => 'Mot de passe']);

        $email = mb_strtolower($data['email']);
        $ip = $request->ip();

        if (LoginAttempt::tooMany($email, $ip)) {
            $minutes = (int) Config::get('security.login_decay_minutes', 15);
            throw ValidationException::withMessage(
                'email',
                "Trop de tentatives de connexion. Réessayez dans {$minutes} minutes.",
                ['email' => $email]
            );
        }

        $user = Auth::validateCredentials($email, $data['password']);

        if ($user === null) {
            LoginAttempt::hit($email, $ip);
            ActivityLog::record('login_failed', "Échec de connexion pour {$email}");
            throw ValidationException::withMessage('email', 'Ces identifiants ne correspondent à aucun compte.', ['email' => $email]);
        }

        if (!(int) $user['is_active']) {
            throw ValidationException::withMessage('email', 'Ce compte est désactivé. Contactez un administrateur.', ['email' => $email]);
        }

        LoginAttempt::clear($email);

        // Double authentification : étape intermédiaire
        if ((int) $user['two_factor_enabled'] === 1) {
            Session::regenerate();
            Session::set('2fa', [
                'user_id'  => (int) $user['id'],
                'expires'  => time() + 300,
                'attempts' => 0,
            ]);
            return $this->redirect('/connexion/2fa');
        }

        Auth::login($user, $ip);
        ActivityLog::record('login', 'Connexion réussie', 'user', (int) $user['id'], (int) $user['id']);

        return self::redirectAfterLogin($user);
    }

    public function logout(Request $request): Response
    {
        if (Auth::check()) {
            ActivityLog::record('logout', 'Déconnexion', 'user', Auth::id());
        }
        Auth::logout();
        Session::flash('success', 'Vous êtes maintenant déconnecté. À bientôt !');
        return $this->redirect('/connexion');
    }

    public static function redirectAfterLogin(array $user): Response
    {
        Session::flash('success', 'Bienvenue, ' . explode(' ', (string) $user['name'])[0] . ' !');
        $staff = Auth::isStaff();
        $intended = (string) Session::pull('url.intended', '');
        // Un membre n'est jamais renvoyé vers le back-office
        if ($intended !== '' && str_starts_with($intended, '/') && !str_starts_with($intended, '//')
            && ($staff || !str_contains($intended, '/admin'))) {
            return Response::redirect($intended);
        }
        if (!$staff) {
            return Response::redirect(url('/')); // un membre retrouve le site ; son espace reste accessible via « Espace pro »
        }
        return Response::redirect(url(Auth::can('dashboard.view') ? '/admin' : '/admin/profil'));
    }
}
