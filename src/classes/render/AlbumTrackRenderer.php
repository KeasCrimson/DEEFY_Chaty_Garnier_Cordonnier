<?php

namespace iutnc\deefy\render;

use iutnc\deefy\audio\tracks\AlbumTrack;

class AlbumTrackRenderer extends AudioTrackRenderer
{
    public function __construct(AlbumTrack $track)
    {
        parent::__construct($track);
    }

    protected function renderCompact(): string
    {
        $piste = $this->track;
        return '<div class="track compact">'
            . htmlspecialchars($piste->numero) . '. '
            . htmlspecialchars($piste->titre) . ' - '
            . htmlspecialchars($piste->artiste) . ' ('
            . htmlspecialchars($piste->album) . ') '
            . '<audio controls src="' . htmlspecialchars($piste->fichier) . '"></audio>'
            . '</div>';
    }

    protected function renderLong(): string
    {
        $piste = $this->track;
        $annee = $piste->annee ? htmlspecialchars($piste->annee) : '';
        $genre = $piste->genre ? htmlspecialchars($piste->genre) : '';
        $duree = $piste->duree ? htmlspecialchars($piste->duree) : '';
        return '<div class="track long">'
            . '<h2>' . htmlspecialchars($piste->titre) . '</h2>'
            . '<ul>'
            . '<li>Artiste : ' . htmlspecialchars($piste->artiste) . '</li>'
            . '<li>Album : ' . htmlspecialchars($piste->album) . '</li>'
            . '<li>Année : ' . $annee . '</li>'
            . '<li>Numéro : ' . htmlspecialchars($piste->numero) . '</li>'
            . '<li>Genre : ' . $genre . '</li>'
            . '<li>Durée : ' . $duree . ' s</li>'
            . '<li>Fichier : ' . htmlspecialchars($piste->fichier) . '</li>'
            . '</ul>'
            . '<audio controls src="' . htmlspecialchars($piste->fichier) . '"></audio>'
            . '</div>';
    }
}
