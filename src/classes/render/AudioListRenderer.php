<?php

namespace iutnc\deefy\render;

use iutnc\deefy\audio\lists\AudioList;

class AudioListRenderer implements Renderer
{
    protected $list;

    public function __construct(AudioList $list)
    {
        $this->list = $list;
    }

    // Formate une durée en secondes sous la forme m:ss
    private function formaterDuree($secondes): string
    {
        return sprintf('%d:%02d', floor($secondes / 60), $secondes % 60);
    }

    // HTML d'une piste : numéro, infos, lecteur audio personnalisé
    private function renderPiste($piste, int $index): string
    {
        $html = '<div class="audio-track">';
        $html .= '<div class="track-number">#' . ($index + 1) . '</div>';
        $html .= '<div class="track-info">';

        // Informations de la piste
        $html .= '<h3 class="track-title">' . htmlspecialchars($piste->titre) . '</h3>';

        if ($piste->auteur) {
            $html .= '<p class="track-artist">🎤 ' . htmlspecialchars($piste->auteur) . '</p>';
        }

        $details = [];
        if ($piste->genre) {
            $details[] = '<span class="badge secondary">' . htmlspecialchars($piste->genre) . '</span>';
        }
        if ($piste->duree) {
            $details[] = '<span class="track-duration">⏱️ ' . $this->formaterDuree($piste->duree) . '</span>';
        }
        if ($piste->date) {
            $details[] = '<span class="track-date">📅 ' . htmlspecialchars($piste->date) . '</span>';
        }

        if (!empty($details)) {
            $html .= '<div class="track-details">' . implode(' ', $details) . '</div>';
        }

        // Lecteur audio personnalisé (bouton play/pause uniquement)
        $cheminAudio = 'audio/' . htmlspecialchars($piste->fichier);
        $idAudio = 'audio-' . $index;
        $html .= '<div class="custom-audio-player">';
        $html .= '<audio id="' . $idAudio . '" preload="metadata">';
        $html .= '<source src="' . $cheminAudio . '" type="audio/mpeg">';
        $html .= '</audio>';
        $html .= '<div class="audio-controls">';
        $html .= '<button class="play-btn" onclick="togglePlay(\'' . $idAudio . '\')">▶</button>';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '</div>'; // track-info
        $html .= '</div>'; // audio-track

        return $html;
    }

    public function render(?int $selector = null): string
    {
        $html = '<div class="audiolist">';
        $html .= '<h2>' . htmlspecialchars($this->list->nom) . '</h2>';

        foreach ($this->list->pistes as $index => $piste) {
            $html .= $this->renderPiste($piste, $index);
        }

        // Résumé de la playlist
        $html .= '<div class="summary">';
        $html .= '<strong>' . $this->list->nbPistes . ' piste(s)</strong> - ';
        $html .= 'Durée totale : <strong>' . $this->formaterDuree($this->list->dureeTotale) . '</strong>';
        $html .= '</div>';

        $html .= '</div>'; // audiolist
        return $html;
    }
}
