<?php

namespace iutnc\deefy\repository;

use PDO;
use iutnc\deefy\audio\lists\Playlist;
use iutnc\deefy\audio\tracks\AlbumTrack;
use iutnc\deefy\audio\tracks\PodcastTrack;

class DeefyRepository
{
    protected static ?array $config = null;
    protected static ?DeefyRepository $instance = null;
    protected ?PDO $pdo = null;

    public static function setConfig(string $file): void
    {
        self::$config = parse_ini_file($file);
    }

    public static function getInstance(): DeefyRepository
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    protected function __construct()
    {
        if (!self::$config) {
            throw new \Exception("Configuration non définie. Appeler setConfig() d'abord.");
        }

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8',
            self::$config['host'],
            self::$config['database']
        );

        $this->pdo = new PDO($dsn, self::$config['user'], self::$config['password']);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * Prépare et exécute une requête, puis renvoie le statement.
     */
    private function executer(string $sql, array $parametres = []): \PDOStatement
    {
        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);
        return $requete;
    }

    // ------------------------------------------------------------------
    //  Playlists
    // ------------------------------------------------------------------

    public function findPlaylistById(int $id): ?Playlist
    {
        $ligne = $this->executer("SELECT id, nom FROM playlist WHERE id = ?", [$id])
            ->fetch(PDO::FETCH_ASSOC);

        if (!$ligne) {
            return null;
        }

        // Objet Playlist (vide pour l'instant)
        $playlist = new Playlist($ligne['nom']);
        $playlist->id = $ligne['id'];

        // Chargement des pistes associées, dans l'ordre de la liste
        $sqlPistes = "
            SELECT t.* 
            FROM track t 
            JOIN playlist2track p2t ON t.id = p2t.id_track 
            WHERE p2t.id_pl = ? 
            ORDER BY p2t.no_piste_dans_liste
        ";
        $lignesPistes = $this->executer($sqlPistes, [$id])->fetchAll(PDO::FETCH_ASSOC);

        foreach ($lignesPistes as $lignePiste) {
            $piste = $this->createTrackFromData($lignePiste);
            if ($piste) {
                $playlist->addTrack($piste);
            }
        }

        return $playlist;
    }

    // Construit la bonne sous-classe de piste (podcast 'P' ou piste d'album) à partir d'une ligne SQL
    private function createTrackFromData(array $donnees)
    {
        if ($donnees['type'] === 'P') {
            // PodcastTrack
            $piste = new PodcastTrack($donnees['titre'], $donnees['filename']);
            if ($donnees['auteur_podcast']) $piste->setAuteur($donnees['auteur_podcast']);
            if ($donnees['date_posdcast']) $piste->setDate($donnees['date_posdcast']);
        } else {
            // AlbumTrack
            $piste = new AlbumTrack(
                $donnees['titre'],
                $donnees['filename'],
                $donnees['titre_album'] ?? '',
                $donnees['numero_album'] ?? 0
            );
            if ($donnees['artiste_album']) $piste->setArtiste($donnees['artiste_album']);
            if ($donnees['annee_album']) $piste->setAnnee($donnees['annee_album']);
        }

        if ($donnees['genre']) $piste->setGenre($donnees['genre']);
        if ($donnees['duree']) $piste->setDuree($donnees['duree']);

        return $piste;
    }

    public function findAllPlaylists(): array
    {
        $requete = $this->executer("SELECT id, nom FROM playlist");
        $playlists = [];

        while ($ligne = $requete->fetch(PDO::FETCH_ASSOC)) {
            $playlists[] = [
                'id' => $ligne['id'],
                'nom' => $ligne['nom']
            ];
        }

        return $playlists;
    }

    public function saveEmptyPlaylist(Playlist $playlist): int
    {
        $this->executer("INSERT INTO playlist (nom) VALUES (?)", [$playlist->nom]);
        return $this->pdo->lastInsertId();
    }

    public function findPlaylistWithTracks(int $playlistId): ?array
    {
        $ligne = $this->executer("SELECT id, nom FROM playlist WHERE id = ?", [$playlistId])
            ->fetch(PDO::FETCH_ASSOC);

        if (!$ligne) {
            return null;
        }

        $sqlPistes = "
            SELECT t.*, p2t.no_piste_dans_liste 
            FROM track t 
            JOIN playlist2track p2t ON t.id = p2t.id_track 
            WHERE p2t.id_pl = ? 
            ORDER BY p2t.no_piste_dans_liste
        ";
        $pistes = $this->executer($sqlPistes, [$playlistId])->fetchAll(PDO::FETCH_ASSOC);

        return [
            'playlist' => $ligne,
            'tracks' => $pistes
        ];
    }

    // ------------------------------------------------------------------
    //  Pistes
    // ------------------------------------------------------------------

    public function saveTrack($track): int
    {
        $type = ($track instanceof PodcastTrack) ? 'P' : 'A';

        if ($type === 'P') {
            $sql = "INSERT INTO track (titre, genre, duree, filename, type, auteur_podcast, date_posdcast) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $valeurs = [
                $track->titre,
                $track->genre ?? null,
                $track->duree ?? null,
                $track->fichier,
                $type,
                $track->auteur ?? null,
                $track->date ?? null
            ];
        } else {
            $sql = "INSERT INTO track (titre, genre, duree, filename, type, artiste_album, titre_album, annee_album, numero_album) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $valeurs = [
                $track->titre,
                $track->genre ?? null,
                $track->duree ?? null,
                $track->fichier,
                $type,
                $track->artiste ?? null,
                $track->album ?? null,
                $track->annee ?? null,
                $track->numero ?? null
            ];
        }

        $this->executer($sql, $valeurs);

        return $this->pdo->lastInsertId();
    }

    public function addTrackToPlaylist(int $playlistId, int $trackId): void
    {
        $dernierNumero = $this->executer(
            "SELECT MAX(no_piste_dans_liste) FROM playlist2track WHERE id_pl = ?",
            [$playlistId]
        )->fetchColumn() ?: 0;

        $this->executer(
            "INSERT INTO playlist2track (id_pl, id_track, no_piste_dans_liste) VALUES (?, ?, ?)",
            [$playlistId, $trackId, $dernierNumero + 1]
        );
    }

    public function findTrackById(int $trackId): ?array
    {
        return $this->executer("SELECT * FROM track WHERE id = ?", [$trackId])
            ->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
