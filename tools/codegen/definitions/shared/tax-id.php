<?php

declare(strict_types=1);

/*
 * Gemeinsame Feld-Definition für `tax_id` an Rechnungs-, Abo- und Gutschriftpositionen
 * (Billomat-Update vom 3.12.2026, E-Rechnung). Liegt in einem Unterordner, damit der Generator
 * die Datei nicht selbst als Definition lädt.
 *
 * Billomat liefert tax_id nur in API-Version 2 (/api/v2/…) aus; das SDK spricht v1, deshalb
 * steht das Feld nur in den Options.
 *
 * @param string $document Bezeichnung des E-Dokuments, z. B. 'E-Rechnung'
 */
return static fn (string $document): array => [
    'type' => 'int',
    'writable' => true,
    'optionsOnly' => true,
    'doc' => 'ID des Steuersatzes (`$billomat->taxes`).',
    'details' => [
        'Übernimmt Name und Rate des Steuersatzes und verknüpft die Position fest mit ihm; Umsatzsteuer-Kategorie',
        "und Befreiungsgrund der {$document} (BT-118/120/121, BT-151) kommen dann aus diesem Steuersatz.",
        'Ein zusätzlich gesendetes tax_rate muss zur Rate des Steuersatzes passen, sonst antwortet Billomat mit 400.',
        'Billomat liefert das Feld nur in API-Version 2 aus, deshalb fehlt es im Read-Model.',
    ],
];
