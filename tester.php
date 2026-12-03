<?php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'AiDetectiveChatbot.php';

$bot = new AiDetectiveChatbot();

$resultat = $bot->start();
echo $resultat['reply'] . PHP_EOL . PHP_EOL;

while (!$resultat['finished']) {
    echo 'Vous : ';
    $message = fgets(STDIN);

    if ($message === false) {
        break;
    }

    $resultat = $bot->respond(trim($message));
    echo 'Détective : ' . $resultat['reply'] . PHP_EOL . PHP_EOL;
}