<?php

namespace iutnc\deefy\auth;

use iutnc\deefy\exception\AuthnException;
use iutnc\deefy\repository\DeefyRepository;

class Authz
{
    const ROLE_USER = 1;
    const ROLE_ADMIN = 100;

    /**
     * Vérifie que l'utilisateur connecté a le rôle attendu
     * @param int $roleAttendu Le rôle minimum requis
     * @throws AuthnException Si l'utilisateur n'a pas le bon rôle
     */
    public static function checkRole(int $roleAttendu): void
    {
        $utilisateur = AuthnProvider::getSignedInUser();

        if ((int) $utilisateur['role'] < $roleAttendu) {
            throw new AuthnException("Accès refusé : rôle insuffisant");
        }
    }

    /**
     * Vérifie que la playlist appartient à l'utilisateur connecté ou que l'utilisateur est admin
     * @param int $idPlaylist L'ID de la playlist
     * @throws AuthnException Si l'utilisateur n'est pas propriétaire et n'est pas admin
     */
    public static function checkPlaylistOwner(int $idPlaylist): void
    {
        $utilisateur = AuthnProvider::getSignedInUser();
        $idUtilisateur = (int) $utilisateur['id'];
        $roleUtilisateur = (int) $utilisateur['role'];

        // Un admin a accès à toutes les playlists
        if ($roleUtilisateur === self::ROLE_ADMIN) {
            return;
        }

        // Sinon, il faut être propriétaire de la playlist
        $pdo = DeefyRepository::getInstance()->getPdo();

        $requete = $pdo->prepare("SELECT COUNT(*) FROM user2playlist WHERE id_user = ? AND id_pl = ?");
        $requete->execute([$idUtilisateur, $idPlaylist]);
        $nombre = $requete->fetchColumn();

        if ($nombre === 0) {
            throw new AuthnException("Accès refusé : vous n'êtes pas propriétaire de cette playlist");
        }
    }
}
