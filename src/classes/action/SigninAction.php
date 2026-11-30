<?php

namespace iutnc\deefy\action;

use iutnc\deefy\auth\AuthnProvider;
use iutnc\deefy\exception\AuthnException;

class SigninAction extends Action
{
    public function execute(): string
    {
        session_start();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->connecter();
        }

        return $this->formulaire();
    }

    private function formulaire(): string
    {
        return <<<HTML
            <h3>Connexion</h3>
            <form method="post" action="?action=signin">
                <label for="email">Email :</label><br>
                <input type="email" id="email" name="email" required><br><br>
                
                <label for="password">Mot de passe :</label><br>
                <input type="password" id="password" name="password" required><br><br>
                
                <button type="submit">Connexion</button>
            </form>
            <br>
            <p><small>Pour tester : user1@mail.com / user1</small></p>
HTML;
    }

    private function connecter(): string
    {
        $email = filter_var($_POST["email"] ?? '', FILTER_SANITIZE_EMAIL);
        $motDePasse = $_POST["password"] ?? '';

        try {
            $utilisateur = AuthnProvider::signin($email, $motDePasse);

            $_SESSION['user'] = $utilisateur;

            return "<h3>Authentification réussie</h3>
                        <p>Bienvenue " . htmlspecialchars($utilisateur['email']) . " !</p>
                        <p>Vous êtes maintenant connecté.</p>
                        <p><a href='?action=default'>Retour à l'accueil</a></p>";
        } catch (AuthnException $erreur) {
            return "<h3>Erreur d'authentification</h3>
                        <p style='color: red;'>" . htmlspecialchars($erreur->getMessage()) . "</p>
                        <p><a href='?action=signin'>Réessayer</a></p>";
        }
    }
}
