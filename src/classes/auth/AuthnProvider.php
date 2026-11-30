<?php

namespace iutnc\deefy\auth;

use iutnc\deefy\exception\AuthnException;
use iutnc\deefy\repository\DeefyRepository;

class AuthnProvider
{
    // Vérifie les identifiants et renvoie les infos à garder en session
    public static function signin(string $email, string $password): array
    {
        $pdo = DeefyRepository::getInstance()->getPdo();

        $requete = $pdo->prepare("SELECT id, email, passwd, role FROM User WHERE email = ?");
        $requete->execute([$email]);
        $compte = $requete->fetch(\PDO::FETCH_ASSOC);

        if (!$compte) {
            throw new AuthnException("Identifiants invalides");
        }

        if (!password_verify($password, $compte['passwd'])) {
            throw new AuthnException("Identifiants invalides");
        }

        return [
            'id' => $compte['id'],
            'email' => $compte['email'],
            'role' => $compte['role']
        ];
    }

    // Crée un compte avec le rôle standard (1)
    public static function register(string $email, string $password): void
    {
        if (strlen($password) < 10) {
            throw new AuthnException("Le mot de passe doit contenir au moins 10 caractères");
        }

        $pdo = DeefyRepository::getInstance()->getPdo();

        $requete = $pdo->prepare("SELECT id FROM User WHERE email = ?");
        $requete->execute([$email]);
        if ($requete->fetch()) {
            throw new AuthnException("Un compte existe déjà avec cet email");
        }

        $motDePasseHache = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $requete = $pdo->prepare("INSERT INTO User (email, passwd, role) VALUES (?, ?, 1)");
        $requete->execute([$email, $motDePasseHache]);
    }

    public static function getSignedInUser(): array
    {
        if (!isset($_SESSION)) {
            session_start();
        }

        if (!isset($_SESSION['user'])) {
            throw new AuthnException("Aucun utilisateur authentifié");
        }

        return $_SESSION['user'];
    }
}
