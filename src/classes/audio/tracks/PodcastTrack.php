<?php

namespace iutnc\deefy\audio\tracks;

class PodcastTrack extends AudioTrack
{
    public function __construct($titre, $fichier)
    {
        parent::__construct($titre, $fichier);
    }
}
