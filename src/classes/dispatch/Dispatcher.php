<?php

namespace iutnc\deefy\dispatch;

use iutnc\deefy\action\AddPlaylistAction;
use iutnc\deefy\action\AddPodcastTrackAction;
use iutnc\deefy\action\AddUserAction;
use iutnc\deefy\action\DefaultAction;
use iutnc\deefy\action\DisplayCurrentPlaylistAction;
use iutnc\deefy\action\DisplayPlaylistAction;
use iutnc\deefy\action\LogoutAction;
use iutnc\deefy\action\SigninAction;

class Dispatcher
{
    protected $action;

    /** @var array<string, string> table "nom de l'action" => classe à instancier */
    private array $routes = [
        "default" => DefaultAction::class,
        "playlist" => DisplayCurrentPlaylistAction::class,
        "display-playlist" => DisplayPlaylistAction::class,
        "display-current-playlist" => DisplayCurrentPlaylistAction::class,
        "add-playlist" => AddPlaylistAction::class,
        "add-track" => AddPodcastTrackAction::class,
        "add-user" => AddUserAction::class,
        "signin" => SigninAction::class,
        "logout" => LogoutAction::class,
    ];

    public function __construct($a)
    {
        $this->action = $a;
    }

    public function run(): void
    {
        // Action inconnue : on retombe sur la page d'accueil
        $classe = $this->routes[$this->action] ?? DefaultAction::class;

        $this->renderPage((new $classe())->execute());
    }

    private function renderPage(string $html)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $menuUtilisateur = '';
        $menuPlaylist = '';

        if (isset($_SESSION['user'])) {
            $menuUtilisateur = ' | <a href="?action=logout">Se déconnecter</a>';
        }

        // Lien vers la playlist courante, seulement s'il y en a une
        if (isset($_SESSION['current_playlist'])) {
            $menuPlaylist = ' | <a href="?action=playlist">Playlist courante</a>';
        }

        $page = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DeefyApp - Gestionnaire de Playlists</title>
    <link rel="stylesheet" href="index.css">
</head>
<body>

    <video autoplay muted loop playsinline id="bg-video">
        <source src="VinyleQuiTourne.mp4" type="video/mp4">
        Votre navigateur ne supporte pas la vidéo de fond.
    </video>

    <div id="overlay">
        <h1>🎵 DeefyApp</h1>
        
        <nav>
            <a href="?action=default">🏠 Accueil</a>
            <a href="?action=add-playlist">➕ Créer une Playlist</a>{$menuPlaylist}
            <a href="?action=add-user">👤 Inscription</a>
            <a href="?action=signin">🔐 Connexion</a>{$menuUtilisateur}
        </nav>

        <div class="content">
            {$html}
        </div>
    </div>
    
    <script>
        // Gestion du lecteur audio personnalisé
        function togglePlay(audioId) {
            const lecteur = document.getElementById(audioId);
            const bouton = event.target;
            
            if (lecteur.paused) {
                lecteur.play();
                bouton.textContent = '⏸';
            } else {
                lecteur.pause();
                bouton.textContent = '▶';
            }
        }
        
        function toggleMute(audioId) {
            const lecteur = document.getElementById(audioId);
            const bouton = event.target;
            
            lecteur.muted = !lecteur.muted;
            bouton.textContent = lecteur.muted ? '🔇' : '🔊';
        }
        
        function changeVolume(audioId, valeur) {
            const lecteur = document.getElementById(audioId);
            lecteur.volume = valeur / 100;
            
            // Mettre à jour la couleur du slider
            const curseur = event.target;
            curseur.style.setProperty('--volume-percent', valeur + '%');
        }
        
        function seek(event, audioId) {
            const lecteur = document.getElementById(audioId);
            const barre = event.currentTarget;
            const positionClic = event.offsetX;
            const largeur = barre.offsetWidth;
            const duree = lecteur.duration;
            
            lecteur.currentTime = (positionClic / largeur) * duree;
        }
        
        function formatTime(secondes) {
            const minutes = Math.floor(secondes / 60);
            const reste = Math.floor(secondes % 60);
            return minutes + ':' + (reste < 10 ? '0' : '') + reste;
        }
        
        // Initialiser tous les lecteurs audio
        document.addEventListener('DOMContentLoaded', function() {
            const lecteurs = document.querySelectorAll('.custom-audio-player audio');
            
            lecteurs.forEach(lecteur => {
                const audioId = lecteur.id;
                
                // Mettre à jour le temps total quand les métadonnées sont chargées
                lecteur.addEventListener('loadedmetadata', function() {
                    const elementTotal = document.getElementById('total-' + audioId);
                    if (elementTotal) {
                        elementTotal.textContent = formatTime(lecteur.duration);
                    }
                });
                
                // Mettre à jour la progression pendant la lecture
                lecteur.addEventListener('timeupdate', function() {
                    const elementCourant = document.getElementById('current-' + audioId);
                    const elementProgression = document.getElementById('progress-' + audioId);
                    
                    if (elementCourant) {
                        elementCourant.textContent = formatTime(lecteur.currentTime);
                    }
                    
                    if (elementProgression && lecteur.duration) {
                        const pourcentage = (lecteur.currentTime / lecteur.duration) * 100;
                        elementProgression.style.width = pourcentage + '%';
                    }
                });
                
                // Réinitialiser le bouton play à la fin
                lecteur.addEventListener('ended', function() {
                    const bouton = lecteur.parentElement.querySelector('.play-btn');
                    if (bouton) {
                        bouton.textContent = '▶';
                    }
                });
            });
        });
    </script>
</body>
</html>
HTML;
        echo $page;
    }
}
