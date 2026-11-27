<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Crypt;
use App\Support\Totp;
use App\Support\Upload;

/**
 * Profil de l'utilisateur connecté : informations, mot de passe, double authentification.
 */
final class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        $user = Auth::user();
        $setupSecret = Session::get('2fa_setup');

        return $this->view('admin/profile/show', [
            'user'          => $user,
            'roles'         => Auth::roles(),
            'tab'           => (string) $request->query('tab', 'infos'),
            'setupSecret'   => $setupSecret,
            'otpauth'       => $setupSecret ? Totp::uri($setupSecret, $user['email'], (string) Config::get('app.name')) : null,
            'recoveryCodes' => flash('recovery_codes'),
            'recoveryLeft'  => count(json_decode((string) $user['two_factor_recovery_codes'], true) ?: []),
            'logs'          => ActivityLog::where(['t.user_id' => Auth::id()], null, 8),
        ]);
    }

    public function update(Request $request): Response
    {
        $user = Auth::user();
        $data = $this->validate($request, [
            'name'  => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email,' . $user['id'],
            'phone' => 'nullable|string|max:40',
        ], ['name' => 'Nom complet', 'email' => 'Adresse e-mail', 'phone' => 'Téléphone']);

        $data['email'] = mb_strtolower($data['email']);
        if ($path = Upload::image($request->file('avatar'), 'avatar', 'avatars', 2048)) {
            Upload::delete($user['avatar']);
            $data['avatar'] = $path;
        }

        User::update((int) $user['id'], $data);
        ActivityLog::record('update', 'Mise à jour du profil', 'users', (int) $user['id']);
        $this->success('Votre profil a été mis à jour.');
        return $this->redirect('/admin/profil');
    }

    public function password(Request $request): Response
    {
        $user = Auth::user();
        $data = $this->validate($request, [
            'current_password' => 'required|string',
            'password'         => 'required|strong_password|confirmed',
        ], ['current_password' => 'Mot de passe actuel', 'password' => 'Nouveau mot de passe']);

        if (!password_verify($data['current_password'], $user['password'])) {
            throw ValidationException::withMessage('current_password', 'Le mot de passe actuel est incorrect.');
        }

        User::update((int) $user['id'], ['password' => password_hash($data['password'], PASSWORD_DEFAULT)]);
        Session::regenerate();
        ActivityLog::record('security', 'Mot de passe modifié', 'users', (int) $user['id']);
        $this->success('Votre mot de passe a été modifié.');
        return $this->redirect('/admin/profil?tab=securite');
    }

    // ---- Double authentification ----------------------------------------

    public function enableTwoFactor(Request $request): Response
    {
        Session::set('2fa_setup', Totp::generateSecret());
        return $this->redirect('/admin/profil?tab=securite');
    }

    public function cancelTwoFactor(Request $request): Response
    {
        Session::forget('2fa_setup');
        return $this->redirect('/admin/profil?tab=securite');
    }

    public function confirmTwoFactor(Request $request): Response
    {
        $secret = Session::get('2fa_setup');
        if (!$secret) {
            return $this->redirect('/admin/profil?tab=securite');
        }

        $data = $this->validate($request, ['code' => 'required|string|max:10'], ['code' => 'Code de vérification']);
        $slice = Totp::verify($secret, $data['code']);
        if ($slice === null) {
            throw ValidationException::withMessage('code', "Code incorrect. Vérifiez l'heure de votre téléphone et réessayez.");
        }

        $codes = Totp::recoveryCodes();
        User::update((int) Auth::id(), [
            'two_factor_enabled'        => 1,
            'two_factor_secret'         => Crypt::encrypt($secret),
            'two_factor_recovery_codes' => self::hashCodes($codes),
            'two_factor_confirmed_at'   => date('Y-m-d H:i:s'),
            'two_factor_last_slice'     => $slice,
        ]);
        Session::forget('2fa_setup');
        Session::flash('recovery_codes', $codes);
        ActivityLog::record('security', 'Double authentification activée', 'users', Auth::id());
        $this->success('La double authentification est activée. Conservez précieusement vos codes de secours.');
        return $this->redirect('/admin/profil?tab=securite');
    }

    public function disableTwoFactor(Request $request): Response
    {
        $this->confirmPassword($request);
        if (Config::get('security.force_2fa')) {
            $this->error('La politique de sécurité impose la double authentification.');
            return $this->redirect('/admin/profil?tab=securite');
        }
        User::update((int) Auth::id(), [
            'two_factor_enabled'        => 0,
            'two_factor_secret'         => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at'   => null,
            'two_factor_last_slice'     => null,
        ]);
        ActivityLog::record('security', 'Double authentification désactivée', 'users', Auth::id());
        $this->success('La double authentification a été désactivée.');
        return $this->redirect('/admin/profil?tab=securite');
    }

    public function regenerateCodes(Request $request): Response
    {
        $this->confirmPassword($request);
        $codes = Totp::recoveryCodes();
        User::update((int) Auth::id(), ['two_factor_recovery_codes' => self::hashCodes($codes)]);
        Session::flash('recovery_codes', $codes);
        ActivityLog::record('security', 'Codes de secours régénérés', 'users', Auth::id());
        $this->success('De nouveaux codes de secours ont été générés.');
        return $this->redirect('/admin/profil?tab=securite');
    }

    private function confirmPassword(Request $request): void
    {
        $password = (string) $request->input('password', '');
        if (!password_verify($password, (string) Auth::user()['password'])) {
            throw ValidationException::withMessage('confirm_password', 'Mot de passe incorrect.');
        }
    }

    private static function hashCodes(array $codes): string
    {
        return (string) json_encode(array_map(
            static fn (string $c) => password_hash(str_replace('-', '', $c), PASSWORD_DEFAULT),
            $codes
        ));
    }
}
