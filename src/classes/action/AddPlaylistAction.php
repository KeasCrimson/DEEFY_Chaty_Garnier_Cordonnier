<?php

namespace iutnc\deefy\action;

use iutnc\deefy\audio\lists\Playlist;
use iutnc\deefy\auth\AuthnProvider;
use iutnc\deefy\exception\AuthnException;
use iutnc\deefy\repository\DeefyRepository;

class AddPlaylistAction extends Action
{
    private function formulaire(): string
    {
        return <<<HTML
            <h3>Créer une nouvelle playlist</h3>
            <form method="post" action="?action=add-playlist">
                <label for="playlist">Nom de votre playlist :</label><br>
                <input type="text" id="playlist" name="playlist" placeholder="Ma super playlist" required><br><br>
                <button type="submit">Créer la playlist</button>
            </form>
            <br>
            <a href="?action=default">Retour à l'accueil</a>
            HTML;
    }

    // Crée la playlist, l'attribue à l'utilisateur et la met en session comme playlist courante
    private function creer(array $utilisateur): string
    {
        $nom = filter_var($_POST["playlist"] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
        $nom = trim($nom);

        if (empty($nom)) {
            return "<h3>Erreur</h3>
                        <p style='color: red;'>Le nom de la playlist ne peut pas être vide.</p>
                        <p><a href='?action=add-playlist'>Réessayer</a></p>";
        }

        $playlist = new Playlist($nom);

        // Sauvegarde en base de données
        $depot = DeefyRepository::getInstance();
        $idPlaylist = $depot->saveEmptyPlaylist($playlist);

        // Association de la playlist à l'utilisateur connecté
        $requete = $depot->getPdo()->prepare("INSERT INTO user2playlist (id_user, id_pl) VALUES (?, ?)");
        $requete->execute([$utilisateur['id'], $idPlaylist]);

        // Rechargement depuis la BD pour avoir l'ID
        $playlist = $depot->findPlaylistById($idPlaylist);

        // Playlist courante en session
        $_SESSION['current_playlist'] = $playlist;
        $_SESSION['current_playlist_id'] = $idPlaylist;

        $_SESSION['message'] = "Playlist \"" . htmlspecialchars($nom) . "\" créée avec succès !";

        // Redirection vers la playlist courante
        header('Location: ?action=playlist');
        exit();
    }

    public function execute(): string
    {
        session_start();

        // L'utilisateur doit être connecté
        try {
            $utilisateur = AuthnProvider::getSignedInUser();
        } catch (AuthnException $erreur) {
            return "<h3>Accès refusé</h3>
                    <p style='color: red;'>Vous devez être connecté pour créer une playlist.</p>
                    <p><a href='?action=signin'>Se connecter</a></p>
                    <p><a href='?action=default'>Retour à l'accueil</a></p>";
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->creer($utilisateur);
        } elseif ($_SERVER['REQUEST_METHOD'] == 'GET') {
            return $this->formulaire();
        }

        return "Une erreur est survenue !";
    }
}
