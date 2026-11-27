<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\ActivityLog;
use App\Support\Crypt;
use App\Support\Totp;

/**
 * Deuxième étape de connexion : code TOTP (application d'authentification) ou code de secours.
 */
final class TwoFactorController extends Controller
{
    private function pending(): ?array
    {
        $pending = Session::get('2fa');
        if (!is_array($pending) || ($pending['expires'] ?? 0) < time()) {
            Session::forget('2fa');
            return null;
        }
        return $pending;
    }

    public function show(Request $request): Response
    {
        if ($this->pending() === null) {
            $this->error('Votre session de vérification a expiré. Reconnectez-vous.');
            return $this->redirect('/connexion');
        }
        return $this->view('auth/two-factor', ['recovery' => $request->query('mode') === 'recovery']);
    }

    public function verify(Request $request): Response
    {
        $pending = $this->pending();
        if ($pending === null) {
            $this->error('Votre session de vérification a expiré. Reconnectez-vous.');
            return $this->redirect('/connexion');
        }

        $user = Database::first('SELECT * FROM users WHERE id = ? AND is_active = 1', [$pending['user_id']]);
        if ($user === null || !(int) $user['two_factor_enabled']) {
            Session::forget('2fa');
            return $this->redirect('/connexion');
        }

        $code = trim((string) $request->input('code', ''));
        $recovery = trim((string) $request->input('recovery_code', ''));
        $ok = false;

        if ($recovery !== '') {
            $ok = self::useRecoveryCode($user, $recovery);
            if ($ok) {
                ActivityLog::record('security', 'Connexion avec un code de secours', 'user', (int) $user['id'], (int) $user['id']);
            }
        } elseif ($code !== '') {
            $secret = Crypt::decrypt($user['two_factor_secret']);
            $last = $user['two_factor_last_slice'] !== null ? (int) $user['two_factor_last_slice'] : null;
            $slice = $secret ? Totp::verify($secret, $code, 1, $last) : null;
            if ($slice !== null) {
                Database::update('users', ['two_factor_last_slice' => $slice], ['id' => (int) $user['id']]);
                $ok = true;
            }
        }

        if (!$ok) {
            $pending['attempts']++;
            $max = (int) Config::get('security.two_factor_max_attempts', 5);
            if ($pending['attempts'] >= $max) {
                Session::forget('2fa');
                ActivityLog::record('login_failed', 'Trop de codes 2FA invalides', 'user', (int) $user['id'], (int) $user['id']);
                \App\Models\Notification::toUser((int) $user['id'], 'securite', 'Tentative de connexion bloquée',
                    'Plusieurs codes de vérification erronés ont été saisis sur votre compte. Si ce n\'était pas vous, changez votre mot de passe.',
                    '/admin/profil?tab=securite');
                $this->error('Trop de codes invalides. Veuillez vous reconnecter.');
                return $this->redirect('/connexion');
            }
            Session::set('2fa', $pending);
            $field = $recovery !== '' ? 'recovery_code' : 'code';
            throw ValidationException::withMessage($field, 'Code invalide. Il vous reste ' . ($max - $pending['attempts']) . ' tentative(s).');
        }

        Session::forget('2fa');
        Auth::login($user, $request->ip());
        ActivityLog::record('login', 'Connexion réussie (double authentification)', 'user', (int) $user['id'], (int) $user['id']);

        return LoginController::redirectAfterLogin($user);
    }

    /** Vérifie puis consomme un code de secours (usage unique). */
    public static function useRecoveryCode(array $user, string $input): bool
    {
        $input = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input) ?? '');
        $hashes = json_decode((string) $user['two_factor_recovery_codes'], true) ?: [];
        foreach ($hashes as $i => $hash) {
            if (password_verify($input, $hash)) {
                unset($hashes[$i]);
                Database::update('users', ['two_factor_recovery_codes' => json_encode(array_values($hashes))], ['id' => (int) $user['id']]);
                return true;
            }
        }
        return false;
    }
}
