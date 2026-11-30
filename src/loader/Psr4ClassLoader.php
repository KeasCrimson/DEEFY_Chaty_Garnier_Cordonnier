<?php

namespace loader;

class Psr4ClassLoader
{
    private $prefix;
    private $baseDir;

    public function __construct($prefix, $baseDir)
    {
        $this->prefix = $prefix;
        $this->baseDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;
    }

    public function register()
    {
        spl_autoload_register(array($this, 'loadClass'));
    }

    public function loadClass($nomClasse)
    {
        $longueurPrefixe = strlen($this->prefix);
        if (strncmp($this->prefix, $nomClasse, $longueurPrefixe) !== 0) {
            return;
        }

        $classeRelative = substr($nomClasse, $longueurPrefixe);

        $fichier = $this->baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $classeRelative) . '.php';

        if (file_exists($fichier)) {
            require_once $fichier;
        }
    }
}
