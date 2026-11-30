<?php

require_once 'vendor/autoload.php';

use iutnc\deefy\dispatch\Dispatcher;
use iutnc\deefy\repository\DeefyRepository;

DeefyRepository::setConfig(__DIR__ . '/../../db.deefy.config.ini');

$nomAction = $_GET['action'] ?? 'default';
$dispatcher = new Dispatcher($nomAction);

$dispatcher->run();
