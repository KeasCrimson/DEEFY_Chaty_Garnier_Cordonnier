<?php
// Remarque : fichier historique, jamais chargé par l'autoloader (classe hors namespace).
require_once 'Renderer.php';
require_once 'PodcastTrack.php';

class PodcastRenderer implements Renderer
{
    private $track;

    public function __construct(PodcastTrack $track)
    {
        $this->track = $track;
    }

    public function render(int $selector): string
    {
        if ($selector === self::LONG) {
            return $this->renderLong();
        }
        return $this->renderCompact();
    }

    private function renderCompact(): string
    {
        $piste = $this->track;
        return '<div class="podcast compact">'
            . htmlspecialchars($piste->titre) . ' - '
            . htmlspecialchars($piste->auteur) . ' '
            . '<audio controls src="' . htmlspecialchars($piste->fichier) . '"></audio>'
            . '</div>';
    }

    private function renderLong(): string
    {
        $piste = $this->track;
        $date = $piste->date ? htmlspecialchars($piste->date) : '';
        $genre = $piste->genre ? htmlspecialchars($piste->genre) : '';
        $duree = $piste->duree ? htmlspecialchars($piste->duree) : '';
        return '<div class="podcast long">'
            . '<h2>' . htmlspecialchars($piste->titre) . '</h2>'
            . '<ul>'
            . '<li>Auteur : ' . htmlspecialchars($piste->auteur) . '</li>'
            . '<li>Date : ' . $date . '</li>'
            . '<li>Genre : ' . $genre . '</li>'
            . '<li>Durée : ' . $duree . ' s</li>'
            . '<li>Fichier : ' . htmlspecialchars($piste->fichier) . '</li>'
            . '</ul>'
            . '<audio controls src="' . htmlspecialchars($piste->fichier) . '"></audio>'
            . '</div>';
    }
}
