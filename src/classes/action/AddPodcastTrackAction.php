<?php

namespace iutnc\deefy\action;

use iutnc\deefy\audio\tracks\PodcastTrack;
use iutnc\deefy\auth\Authz;
use iutnc\deefy\exception\AuthnException;
use iutnc\deefy\repository\DeefyRepository;

class AddPodcastTrackAction extends Action
{
    private function formulaire(int $idPlaylist): string
    {
        return <<<HTML
            <h3>Ajouter une piste podcast</h3>
            <form method="post" action="?action=add-track&playlist_id={$idPlaylist}" enctype="multipart/form-data">
                <label for="titre">Titre * :</label><br>
                <input type="text" id="titre" name="titre" placeholder="Titre de la piste" required><br><br>
                
                <label for="fichier">Fichier audio * (format .mp3) :</label><br>
                <input type="file" id="fichier" name="fichier" accept=".mp3,audio/mpeg" required><br><br>
                
                <label for="auteur">Auteur :</label><br>
                <input type="text" id="auteur" name="auteur" placeholder="Nom de l'auteur"><br><br>
                
                <label for="date">Date de publication :</label><br>
                <input type="date" id="date" name="date"><br><br>
                
                <label for="genre">Genre :</label><br>
                <input type="text" id="genre" name="genre" placeholder="Podcast, Interview, etc."><br><br>
                
                <label for="duree">Durée (en secondes) :</label><br>
                <input type="number" id="duree" name="duree" placeholder="180" min="1"><br><br>
                
                <button type="submit">Ajouter la piste</button>
            </form>
            <br>
            <a href="?action=display-playlist&id={$idPlaylist}">Retour à la playlist</a>
HTML;
    }

    /**
     * Contrôle le fichier envoyé, le range dans le dossier audio/ et renvoie son nouveau nom.
     * En cas de problème, renvoie un tableau ['erreur' => message].
     */
    private function enregistrerFichier(): string|array
    {
        if (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
            return ['erreur' => "Erreur : Vous devez uploader un fichier audio .mp3."];
        }

        $nomOrigine = $_FILES['fichier']['name'];
        $typeMime = $_FILES['fichier']['type'];

        if (substr($nomOrigine, -4) !== '.mp3') {
            return ['erreur' => "Erreur : Seuls les fichiers .mp3 sont autorisés."];
        }

        if ($typeMime !== 'audio/mpeg') {
            return ['erreur' => "Erreur : Type de fichier non autorisé. Seuls les fichiers audio/mpeg sont acceptés."];
        }

        if (stripos($nomOrigine, '.php') !== false) {
            return ['erreur' => "Erreur : Les fichiers .php ne sont pas autorisés."];
        }

        $nouveauNom = uniqid('audio_', true) . '.mp3';

        // Chemin absolu vers le dossier audio (créé s'il n'existe pas)
        $dossierAudio = __DIR__ . '/../../../audio/';
        if (!is_dir($dossierAudio)) {
            mkdir($dossierAudio, 0777, true);
        }

        $destination = $dossierAudio . $nouveauNom;

        if (!move_uploaded_file($_FILES['fichier']['tmp_name'], $destination)) {
            return ['erreur' => "Erreur : Impossible de sauvegarder le fichier audio. Chemin : " . htmlspecialchars($destination)];
        }

        return $nouveauNom;
    }

    private function ajouterPiste(int $idPlaylist): string
    {
        $titre = filter_var($_POST["titre"] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
        $auteur = filter_var($_POST["auteur"] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
        $date = filter_var($_POST["date"] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
        $genre = filter_var($_POST["genre"] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
        $duree = filter_var($_POST["duree"] ?? '', FILTER_VALIDATE_INT);

        $titre = trim($titre);
        $auteur = trim($auteur);
        $genre = trim($genre);

        if (empty($titre)) {
            return "Erreur : Le titre est obligatoire.";
        }

        $resultatFichier = $this->enregistrerFichier();
        if (is_array($resultatFichier)) {
            return $resultatFichier['erreur'];
        }

        $piste = new PodcastTrack($titre, $resultatFichier);

        if (!empty($auteur)) {
            $piste->setAuteur($auteur);
        }
        if (!empty($date)) {
            // La date doit être au format YYYY-MM-DD
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $piste->setDate($date);
            }
        }
        if (!empty($genre)) {
            $piste->setGenre($genre);
        }
        if ($duree !== false && $duree > 0) {
            $piste->setDuree($duree);
        }

        // Sauvegarde de la piste puis rattachement à la playlist
        $depot = DeefyRepository::getInstance();
        $idPiste = $depot->saveTrack($piste);
        $depot->addTrackToPlaylist($idPlaylist, $idPiste);

        // Mise à jour de la playlist courante en session si c'est celle-ci
        if (isset($_SESSION['current_playlist_id']) && $_SESSION['current_playlist_id'] == $idPlaylist) {
            $_SESSION['current_playlist'] = $depot->findPlaylistById($idPlaylist);
        }

        $_SESSION['message'] = "Piste \"" . htmlspecialchars($titre) . "\" ajoutée avec succès !";

        // Redirection vers la playlist courante
        header('Location: ?action=playlist');
        exit();
    }

    public function execute(): string
    {
        session_start();

        // ID de la playlist : paramètre GET, sinon playlist courante en session
        $idPlaylist = filter_input(INPUT_GET, 'playlist_id', FILTER_VALIDATE_INT);

        if (!$idPlaylist && isset($_SESSION['current_playlist_id'])) {
            $idPlaylist = $_SESSION['current_playlist_id'];
        }

        if (!$idPlaylist) {
            return "<h3>Erreur</h3>
                    <p style='color: red;'>Aucune playlist sélectionnée</p>
                    <p>Vous devez d'abord sélectionner une playlist ou en créer une.</p>
                    <p><a href='?action=default'>Voir mes playlists</a></p>
                    <p><a href='?action=add-playlist'>Créer une playlist</a></p>";
        }

        // L'utilisateur doit avoir accès à cette playlist
        try {
            Authz::checkPlaylistOwner($idPlaylist);
        } catch (AuthnException $erreur) {
            return "<h3>Accès refusé</h3>
                    <p style='color: red;'>" . htmlspecialchars($erreur->getMessage()) . "</p>
                    <p><a href='?action=signin'>Se connecter</a></p>
                    <p><a href='?action=default'>Retour à l'accueil</a></p>";
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->ajouterPiste($idPlaylist);
        } elseif ($_SERVER['REQUEST_METHOD'] == 'GET') {
            return $this->formulaire($idPlaylist);
        }

        return "Une erreur est survenue !";
    }
}
