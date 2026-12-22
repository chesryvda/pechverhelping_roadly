<?php
// Vult een lege databank met schema.sql (tabellen) en seed.sql (testgegevens).
// Draait vanzelf bij elke start op Railway (docker/start.sh).
// Staan de tabellen er al, dan gebeurt er NIETS: de gegevens online blijven bewaard.
// Alleen via de terminal, nooit via de browser (de map database/ is ook afgeschermd in .htaccess).

if (PHP_SAPI !== 'cli') {
    exit('Alleen uitvoeren via de terminal.');
}

require_once __DIR__ . '/../bootstrap.php';

use Roadly\Db;

$conn = Db::getConnection();

// Bestaat de tabel customers al? Dan is de databank al gevuld.
$tableExists = $conn->query("SHOW TABLES LIKE 'customers'")->fetchColumn();
if ($tableExists) {
    echo "De databank is al gevuld: er verandert niets.\n";
    exit(0);
}

// Een SQL-bestand uitvoeren: commentaarregels weg, dan opdelen in losse opdrachten.
// Elke opdracht eindigt op een ; op het einde van een regel.
foreach (['schema.sql', 'seed.sql'] as $fileName) {
    echo "Importeren: $fileName\n";
    $sql = file_get_contents(__DIR__ . '/' . $fileName);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = preg_split('/;\s*$/m', $sql);

    foreach ($statements as $statement) {
        if (trim($statement) !== '') {
            $conn->exec($statement);
        }
    }
}

echo "Klaar: de tabellen en de testgegevens staan in de databank.\n";
