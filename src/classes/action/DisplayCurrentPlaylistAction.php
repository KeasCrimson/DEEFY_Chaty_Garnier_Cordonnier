<?php

namespace iutnc\deefy\action;

use iutnc\deefy\auth\Authz;
use iutnc\deefy\exception\AuthnException;
use iutnc\deefy\render\AudioListRenderer;

class DisplayCurrentPlaylistAction extends Action
{
    public function execute(): string
    {
        session_start();

        // Il faut une playlist courante en session
        if (!isset($_SESSION['current_playlist']) || !isset($_SESSION['current_playlist_id'])) {
            return "<h3>Aucune playlist courante</h3>
                    <p>Aucune playlist n'est actuellement sélectionnée.</p>
                    <p><a href='?action=default'>Voir mes playlists</a></p>";
        }

        $idPlaylist = $_SESSION['current_playlist_id'];
        $playlist = $_SESSION['current_playlist'];

        try {
            // L'utilisateur doit toujours avoir accès à cette playlist
            Authz::checkPlaylistOwner($idPlaylist);

            $rendu = new AudioListRenderer($playlist);
            $html = "<h2>Playlist courante : " . htmlspecialchars($playlist->nom) . "</h2>";

            if (isset($_SESSION['message'])) {
                $html .= '<div style="color: green; font-weight: bold; margin-bottom: 10px;">'
                        . htmlspecialchars($_SESSION['message']) . '</div>';
                unset($_SESSION['message']);
            }

            $html .= $rendu->render(2);
            $html .= '<br><br>';
            $html .= '<p><a href="?action=add-track&playlist_id=' . $idPlaylist . '">Ajouter une piste à cette playlist</a></p>';
            $html .= '<p><a href="?action=default">Retour à l\'accueil</a></p>';

            return $html;
        } catch (AuthnException $erreur) {
            // Plus d'accès : on oublie la playlist courante
            unset($_SESSION['current_playlist']);
            unset($_SESSION['current_playlist_id']);

            return "<h3>Accès refusé</h3>
                    <p style='color: red;'>" . htmlspecialchars($erreur->getMessage()) . "</p>
                    <p><a href='?action=signin'>Se connecter</a></p>
                    <p><a href='?action=default'>Retour à l'accueil</a></p>";
        } catch (\Exception $erreur) {
            return "<h3>Erreur</h3>
                    <p style='color: red;'>" . htmlspecialchars($erreur->getMessage()) . "</p>
                    <p><a href='?action=default'>Retour à l'accueil</a></p>";
        }
    }
}
