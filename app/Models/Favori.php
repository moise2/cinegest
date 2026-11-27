<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Favoris des membres : films et acteurs. */
final class Favori
{
    public const TYPES = ['film', 'acteur'];

    /** Ajoute ou retire un favori ; renvoie true si l'élément est désormais en favori. */
    public static function toggle(int $userId, string $type, int $itemId): bool
    {
        if (self::has($userId, $type, $itemId)) {
            Database::execute('DELETE FROM favoris WHERE user_id = ? AND type = ? AND item_id = ?', [$userId, $type, $itemId]);
            return false;
        }
        Database::execute('INSERT IGNORE INTO favoris (user_id, type, item_id, created_at) VALUES (?, ?, ?, NOW())', [$userId, $type, $itemId]);
        return true;
    }

    public static function has(int $userId, string $type, int $itemId): bool
    {
        return (bool) Database::scalar('SELECT COUNT(*) FROM favoris WHERE user_id = ? AND type = ? AND item_id = ?', [$userId, $type, $itemId]);
    }

    /** @return int[] identifiants mis en favori par l'utilisateur */
    public static function ids(int $userId, string $type): array
    {
        return array_map('intval', Database::column('SELECT item_id FROM favoris WHERE user_id = ? AND type = ?', [$userId, $type]));
    }

    public static function films(int $userId): array
    {
        $ids = self::ids($userId, 'film');
        if ($ids === []) {
            return [];
        }
        return Film::published('t.id IN (' . implode(',', $ids) . ')', [], 't.date_sortie DESC', 100);
    }

    public static function acteurs(int $userId): array
    {
        return Database::select(
            "SELECT a.*, (SELECT COUNT(*) FROM jouer j WHERE j.acteur_id = a.id) AS nb_films
             FROM favoris f JOIN acteurs a ON a.id = f.item_id
             WHERE f.user_id = ? AND f.type = 'acteur' ORDER BY f.created_at DESC",
            [$userId]
        );
    }
}
