<?php

namespace iutnc\deefy\action;

use iutnc\deefy\auth\AuthnProvider;
use iutnc\deefy\exception\AuthnException;
use iutnc\deefy\repository\DeefyRepository;

class DefaultAction extends Action
{
    // Liste des playlists dont l'utilisateur est propriétaire
    private function playlistsDe(array $utilisateur): array
    {
        $pdo = DeefyRepository::getInstance()->getPdo();

        $requete = $pdo->prepare("
                SELECT p.id, p.nom 
                FROM playlist p
                JOIN user2playlist u2p ON p.id = u2p.id_pl
                WHERE u2p.id_user = ?
                ORDER BY p.nom
            ");
        $requete->execute([$utilisateur['id']]);

        return $requete->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function execute(): string
    {
        session_start();

        $html = '<h2>Bienvenue sur DeefyApp !</h2>';
        $html .= '<p>Votre gestionnaire de playlists audio personnel.</p>';

        // Le contenu dépend de la connexion de l'utilisateur
        try {
            $utilisateur = AuthnProvider::getSignedInUser();
            $html .= '<p>Connecté en tant que : <strong>' . htmlspecialchars($utilisateur['email']) . '</strong></p>';

            // Playlists de l'utilisateur
            $playlists = $this->playlistsDe($utilisateur);

            if (count($playlists) > 0) {
                $html .= '<h3>Mes playlists :</h3><ul>';
                foreach ($playlists as $playlist) {
                    $html .= '<li><a href="?action=display-playlist&id=' . $playlist['id'] . '">'
                          . htmlspecialchars($playlist['nom']) . '</a></li>';
                }
                $html .= '</ul>';
            } else {
                $html .= '<p>Vous n\'avez pas encore de playlist.</p>';
            }

            $html .= '<h3>Actions :</h3><ul>';
            $html .= '<li><a href="?action=add-playlist">Créer une nouvelle playlist</a></li>';

            // Lien vers la playlist courante si elle existe
            if (isset($_SESSION['current_playlist']) && isset($_SESSION['current_playlist_id'])) {
                $nomCourante = htmlspecialchars($_SESSION['current_playlist']->nom);
                $html .= '<li><a href="?action=playlist">Afficher la playlist courante (' . $nomCourante . ')</a></li>';
            }

            $html .= '</ul>';
        } catch (AuthnException $erreur) {
            // Utilisateur non connecté
            $html .= '<h3>Que souhaitez-vous faire ?</h3>';
            $html .= '<ul>';
            $html .= '<li><a href="?action=signin">Se connecter</a></li>';
            $html .= '<li><a href="?action=add-user">S\'inscrire</a></li>';
            $html .= '</ul>';
        }

        return $html;
    }
}
