<?php

namespace iutnc\deefy\action;

use iutnc\deefy\auth\Authz;
use iutnc\deefy\exception\AuthnException;
use iutnc\deefy\render\AudioListRenderer;
use iutnc\deefy\repository\DeefyRepository;

class DisplayPlaylistAction extends Action
{
    public function execute(): string
    {
        session_start();

        // ID de la playlist demandée (paramètre GET)
        $idPlaylist = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$idPlaylist) {
            return "<h3>Erreur</h3>
                    <p style='color: red;'>ID de playlist invalide ou manquant</p>
                    <p>Utilisez : ?action=display-playlist&id=X</p>
                    <p><a href='?action=default'>Retour à l'accueil</a></p>";
        }

        try {
            // Contrôle d'accès : propriétaire ou admin
            Authz::checkPlaylistOwner($idPlaylist);

            // Playlist et ses pistes
            $playlist = DeefyRepository::getInstance()->findPlaylistById($idPlaylist);

            if (!$playlist) {
                return "<h3>Erreur</h3>
                        <p style='color: red;'>Playlist introuvable</p>
                        <p><a href='?action=default'>Retour à l'accueil</a></p>";
            }

            // Elle devient la playlist courante
            $_SESSION['current_playlist'] = $playlist;
            $_SESSION['current_playlist_id'] = $idPlaylist;

            $rendu = new AudioListRenderer($playlist);
            $html = "<h2>Playlist : " . htmlspecialchars($playlist->nom) . "</h2>";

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
