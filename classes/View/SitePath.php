<?php

// Maakt links die vanuit elke map werken (klant/, admin/, pechverhelper/ ...).
// Voorbeeld: SitePath::url('klant/privacy.php') geeft '/roadly/pechverhelping_roadly/klant/privacy.php'.
class SitePath
{
    public static function url(string $pathFromProjectRoot): string
    {
        return self::getBasePath() . '/' . ltrim($pathFromProjectRoot, '/');
    }

    // Het deel van de URL tussen de domeinnaam en de projectmap, bv. '/roadly/pechverhelping_roadly'.
    // We halen de map van de webserver (htdocs) van de projectmap af.
    private static function getBasePath(): string
    {
        $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/../..'));
        $documentRoot = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');

        // Geen webservermap gevonden: nooit een schijfpad zoals 'C:/xampp/...' in een link zetten.
        // stripos: op Windows kan 'C:' en 'c:' door elkaar staan.
        if ($documentRoot === '' || stripos($projectRoot, $documentRoot) !== 0) {
            return '';
        }

        return substr($projectRoot, strlen($documentRoot));
    }
}
