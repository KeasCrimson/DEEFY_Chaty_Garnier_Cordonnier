<?php

namespace iutnc\deefy\audio\lists;

use iutnc\deefy\exception\InvalidPropertyNameException;

class Playlist extends AudioList
{
    // Vrai si cette instance de piste est déjà dans la playlist
    private function contientPiste($piste): bool
    {
        foreach ($this->pistes as $existante) {
            if ($existante === $piste) {
                return true;
            }
        }
        return false;
    }

    public function addTrack($track)
    {
        if ($this->contientPiste($track)) {
            return;
        }
        $this->pistes[] = $track;
        $this->nbPistes++;
        $this->dureeTotale += $track->duree ?? 0;
    }

    public function removeTrack($index)
    {
        if (isset($this->pistes[$index])) {
            $this->dureeTotale -= $this->pistes[$index]->duree ?? 0;
            array_splice($this->pistes, $index, 1);
            $this->nbPistes = count($this->pistes);
        }
    }

    public function addTracks($tracks)
    {
        foreach ($tracks as $track) {
            if (!$this->contientPiste($track)) {
                $this->pistes[] = $track;
                $this->nbPistes++;
                $this->dureeTotale += $track->duree ?? 0;
            }
        }
    }

    public function __get($attr)
    {
        if (!property_exists($this, $attr)) {
            throw new InvalidPropertyNameException("invalid property : $attr");
        }
        return $this->$attr;
    }
}
