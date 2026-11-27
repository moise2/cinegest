<?php

return [
    'session_name'         => env('SESSION_NAME', 'cinegest_session'),
    // Déconnexion automatique après inactivité (secondes)
    'session_idle_timeout' => (int) env('SESSION_IDLE_TIMEOUT', 1800),   // inactivité (secondes)
    'session_max_lifetime' => (int) env('SESSION_MAX_LIFETIME', 28800),  // durée maximale d'une connexion
    // Anti brute-force
    'login_max_attempts'   => (int) env('LOGIN_MAX_ATTEMPTS', 5),
    'login_decay_minutes'  => (int) env('LOGIN_DECAY_MINUTES', 15),
    // Double authentification obligatoire pour l'accès au back-office
    'force_2fa'            => (bool) env('FORCE_2FA', false),
    // Tentatives autorisées sur l'écran de code 2FA avant retour à la connexion
    'two_factor_max_attempts' => 5,
    // Rôle qui contourne toutes les vérifications de permission
    'super_role'           => 'super-admin',
    // Rôles « membres » : accès à l'espace utilisateur du site public (profil, favoris), pas au back-office
    'member_roles'         => ['lecteur'],
];
