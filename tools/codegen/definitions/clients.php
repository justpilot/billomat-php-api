<?php

declare(strict_types=1);

/*
 * Codegen-Definition für die Ressource „Kunden“ (/clients).
 *
 * Die Spec (docs/spec/billomat.json, Slug `kunden`) liefert für jedes schreibbare
 * Feld Typ, Default und Enum-Werte. Hier steht nur, was die Spec nicht weiß:
 * Reihenfolge, deutsche Beschreibungen, Felder aus den API-Antworten (read-only)
 * und Abweichungen, die aus BC-Gründen erhalten bleiben.
 *
 * Feld-Schlüssel (alle optional):
 *   doc         Ein-Satz-Beschreibung (deutsch). Fehlt sie, wird description_de aus der Spec genommen.
 *   details     Weitere Doku-Zeilen (z. B. „Beispiel: …“).
 *   type        string|int|float|bool|date|datetime|mixed – Pflicht für Felder, die nicht in der Spec stehen.
 *               Dazu die read-only Listen `taxes` (Steuerzeilen unter taxes.tax) und `list`
 *               (verschachtelte Objekte, z. B. Positionen; braucht 'list').
 *   list        ['class' => 'InvoiceItem', 'item' => 'invoice-item'] → Element-Klasse und innerer Schlüssel
 *               einer `list` (der Feldname ist der äußere Schlüssel, z. B. 'invoice-items').
 *   readOnly    true = nur im Read-Model, nicht in den Options.
 *   optionsOnly true = nur in den Options, nicht im Read-Model.
 *   writable    true = in den Options, obwohl die Spec das Feld nicht beim Anlegen nennt.
 *   deprecated  Text für @deprecated am Read-Model.
 *   enum        Name eines Enums aus src/Model/Enum/ (z. B. 'NetGross') als Typ in Model und Options.
 *               Pflicht, wenn die Spec eine feste Wertemenge nennt; false = bewusst String.
 *   enumList    true = kommaseparierte Werte (z. B. Zahlarten) als list<Enum>.
 *               Typ `map` mit 'enum': Objekt Schlüssel → Enum-Wert als array<string, Enum>
 *               (read-only; leere und unbekannte Werte fallen heraus).
 *   model       ['required' => true]  → Billomat liefert das Feld immer (z. B. `id`): nicht-nullbarer Typ ohne Default;
 *                                       fehlt es, wirft fromArray() eine UnexpectedResponseException
 *                                       (nicht für Enums: unbekannte Werte werden immer zu null).
 *                                       Ohne 'required' ist das Feld nullable; einen stillen Ersatzwert
 *                                       (''/0/false) gibt es nicht.
 *               ['type' => 'int']     → abweichender Typ im Read-Model
 *               ['fromApi' => true]   → Enum über Enum::fromApi() statt tryFrom() hydrieren (eigene Toleranz)
 *               ['sources' => [...]]  → Billomat-Felder, die beim Hydrieren der Reihe nach probiert werden
 *               ['property' => 'x']   → abweichender Property-Name im Read-Model
 *               ['key' => 'x']        → abweichender Schlüssel in toArray() des Read-Models
 *   create      ['nonNull' => true, 'default' => <wert>] → nicht-nullbare Property mit Default
 *               ['constructor' => true] → Pflicht-Parameter im Konstruktor der Create-Options
 *               ['constructor' => true, 'default' => <wert>] → Konstruktor-Parameter mit Default
 *               ['type' => 'int']     → abweichender Typ in den Create-Options
 *   update      ['skip' => true]      → fehlt in den Update-Options
 *               ['type' => 'float']   → abweichender Typ in den Update-Options
 *
 * Ressourcen-Schlüssel: 'createOptions' und 'updateOptions' sind optional. Fehlen sie,
 * entsteht nur das Read-Model; 'specEndpoint' nennt dann den Endpunkt für den Drift-Abgleich.
 * Ohne 'specResource' (Ressource fehlt in der Billomat-Doku) entfällt der Drift-Abgleich;
 * jedes Feld braucht dann 'type' und 'readOnly' oder 'writable'.
 * Eine Definitionsdatei darf statt einer Definition eine Liste von Definitionen zurückgeben.
 * 'boolAsInt' => true an 'model' oder an den Options gibt Bool-Felder in toArray() als 1/0 aus.
 * 'filterNulls' => true an 'model' lässt Null-Felder in toArray() des Read-Models weg.
 * 'toArray' => [...] an 'model' oder an den Options legt Auswahl und Reihenfolge der
 * toArray()-Schlüssel fest (Billomat-Feldnamen); ohne die Liste gilt die Feldreihenfolge.
 * 'dateObjects' => true an den Options führt Datumsfelder als DateTimeImmutable statt als String.
 * 'fromArray' => true (oder eine Liste von Doku-Zeilen) an den Create-Options erzeugt ein statisches
 * fromArray(), das die Options aus einem Billomat-Datensatz baut (z. B. GET /invoices/preset).
 * 'items' => ['class' => …, 'wire' => …, 'item' => …] an den Create-Options erzeugt den Konstruktor-Parameter `items` und withItem()
 * und sendet die gesammelten Positionen verschachtelt mit (z. B. invoice-items.invoice-item).
 *
 * Nach Änderungen: composer generate
 */

return [
    'specResource' => 'kunden',
    'docUrl' => 'https://www.billomat.com/en/api/clients/',

    'model' => [
        'class' => 'Client',
        'doc' => [
            'Repräsentiert einen Kunden (Client) aus der Billomat-API.',
            '',
            'Dieses Model bildet die Struktur von GET /clients bzw. GET /clients/{id} ab.',
            'Es ist als Read-Model gedacht: Die Erstellung erfolgt über ClientCreateOptions.',
        ],
    ],

    'createOptions' => [
        'class' => 'ClientCreateOptions',
        'endpoint' => 'POST /api/clients',
        'doc' => [
            'Typisierter Payload für POST /clients gemäß Billomat-API.',
            '',
            'Null-Werte bedeuten "nicht gesetzt" und werden beim Serialisieren ignoriert.',
        ],
    ],

    'updateOptions' => [
        'class' => 'ClientUpdateOptions',
        'endpoint' => 'PUT /api/clients/{id}',
        // Billomat erwartet beim Update 1/0 statt true/false.
        'boolAsInt' => true,
        'doc' => [
            'Typisierter Payload für PUT /clients/{id} gemäß Billomat-API.',
            '',
            'Nur gesetzte (nicht-null) Felder werden serialisiert (Partial Update).',
            '',
            'Hinweis: Ein Kunde kann laut Billomat nur bearbeitet werden, wenn er nicht',
            'archiviert ist. Über das Feld `archived` selbst lässt sich der Archivstatus',
            'aber umschalten.',
        ],
    ],

    'filter' => [
        'class' => 'ClientFilter',
        'endpoint' => 'GET /api/clients',
    ],

    'fields' => [
        'id' => ['type' => 'int', 'readOnly' => true, 'model' => ['required' => true], 'doc' => 'Interne Billomat-ID des Kunden.'],
        'name' => ['doc' => 'Firmenname des Kunden; leer bei Privatpersonen.'],
        'created' => ['type' => 'datetime', 'readOnly' => true, 'doc' => 'Erstellungszeitpunkt des Kunden.'],
        'client_number' => ['type' => 'string', 'writable' => true, 'doc' => 'Kundennummer (frei wählbar).'],
        'number' => ['doc' => 'Laufende Nummer (ohne Präfix).'],
        'number_pre' => ['doc' => 'Präfix der Kundennummer.'],
        'number_length' => ['doc' => 'Mindestlänge der Kundennummer.'],
        'street' => ['doc' => 'Straße.'],
        'zip' => ['doc' => 'Postleitzahl.'],
        'city' => ['doc' => 'Ort.'],
        'state' => ['doc' => 'Bundesland / Bezirk / Region.'],
        'country_code' => ['doc' => 'Ländercode des Kunden (ISO 3166-1 Alpha-2).', 'details' => ['Beispiel: "DE", "AT", "CH"']],
        'address' => ['type' => 'string', 'readOnly' => true, 'doc' => 'Von Billomat zusammengesetzte Adresse (mehrzeilig).'],
        'first_name' => ['doc' => 'Vorname.'],
        'last_name' => ['doc' => 'Nachname.'],
        'salutation' => ['doc' => 'Anrede.'],
        'email' => ['doc' => 'E-Mail-Adresse.'],
        'phone' => ['doc' => 'Telefonnummer.'],
        'fax' => ['doc' => 'Faxnummer.'],
        'mobile' => ['doc' => 'Mobilnummer.'],
        'www' => ['doc' => 'Website (ohne Schema).', 'details' => ['Beispiel: "example.com"']],
        'note' => ['doc' => 'Notiz zum Kunden.'],
        'locale' => ['doc' => 'Gebietsschema des Kunden.', 'details' => ['Beispiel: "de_DE"']],
        'tax_number' => ['doc' => 'Steuernummer.'],
        'vat_number' => ['doc' => 'Umsatzsteuer-ID (USt-IdNr.).'],
        'tax_rule' => ['doc' => 'Steuerregel.', 'enum' => 'TaxRule'],
        'net_gross' => ['doc' => 'Preisbasis.', 'enum' => 'NetGross'],
        'currency_code' => ['doc' => 'Währung des Kunden (ISO-Währungscode).', 'details' => ['Beispiel: "EUR"']],
        'debitor_account_number' => ['doc' => 'Debitorennummer.', 'details' => ['Wird häufig als Referenz zur FIBU verwendet.']],
        'price_group' => [
            'doc' => 'Preisgruppe.',
            'details' => ['Artikel können mehrere Preise haben – die Preisgruppe legt fest,', 'welcher Preis für den Kunden verwendet wird.'],
        ],
        'archived' => ['doc' => 'Archivierungsstatus.', 'details' => ['true = archiviert, false = aktiv.']],
        'dunning_run' => [
            'doc' => 'Automatischer Mahnlauf.',
            'details' => ['true = Kunde wird in automatischem Mahnlauf berücksichtigt.'],
        ],
        'reduction' => ['doc' => 'Rabatt in Prozent.'],
        'discount_rate_type' => ['doc' => 'Typ des Skonto-Satzes.', 'enum' => 'ValueType'],
        'discount_rate' => ['doc' => 'Skonto-Satz.'],
        'discount_days_type' => ['doc' => 'Typ des Skonto-Zeitraums.', 'enum' => 'ValueType'],
        'discount_days' => ['doc' => 'Skonto-Tage.'],
        'due_days_type' => ['doc' => 'Typ der Fälligkeit.', 'enum' => 'ValueType'],
        'due_days' => ['doc' => 'Fälligkeit in Tagen nach Rechnungsdatum.'],
        'reminder_due_days_type' => ['doc' => 'Typ der Mahnfälligkeit.', 'enum' => 'ValueType'],
        'reminder_due_days' => ['doc' => 'Mahnfälligkeit in Tagen.'],
        'offer_validity_days_type' => ['doc' => 'Typ der Angebotsgültigkeit.', 'enum' => 'ValueType'],
        'offer_validity_days' => ['doc' => 'Angebotsgültigkeit in Tagen.'],
        'bank_account_owner' => ['doc' => 'Kontoinhaber.'],
        'bank_number' => ['doc' => 'Bankleitzahl.'],
        'bank_name' => ['doc' => 'Bankname.'],
        'bank_account_number' => ['doc' => 'Kontonummer.'],
        'bank_swift' => ['doc' => 'SWIFT / BIC.'],
        'bank_iban' => ['doc' => 'IBAN.'],
        'sepa_mandate' => ['doc' => 'SEPA-Mandatsreferenz.'],
        'sepa_mandate_date' => ['doc' => 'Ausstelldatum des SEPA-Mandats.'],
        'default_payment_types' => [
            'doc' => 'Standard-Zahlarten.',
            'details' => ['Billomat überträgt sie kommasepariert, z. B. "CASH,BANK_TRANSFER".'],
            'enum' => 'PaymentType',
            'enumList' => true,
        ],
        'enable_customerportal' => ['type' => 'bool', 'readOnly' => true, 'doc' => 'Kundenportal aktiviert?'],
        'revenue_gross' => ['type' => 'float', 'readOnly' => true, 'doc' => 'Brutto-Umsatz (read-only Auswertungsfeld).'],
        'revenue_net' => ['type' => 'float', 'readOnly' => true, 'doc' => 'Netto-Umsatz (read-only Auswertungsfeld).'],
        'updated' => ['type' => 'datetime', 'readOnly' => true, 'doc' => 'Zeitpunkt der letzten Änderung.'],
        'customfield' => ['type' => 'string', 'readOnly' => true, 'doc' => 'Freies Zusatzfeld (siehe Custom-Meta-Attribute).'],
        'facturx_identifier' => [
            'type' => 'string',
            'writable' => true,
            'doc' => 'Leitweg-ID des Kunden für E-Rechnungen (BT-10 Buyer reference).',
            'details' => [
                'Pflicht bei Rechnungen an öffentliche Auftraggeber (XRechnung); ohne sie sendet Billomat die Kundennummer.',
                'In der Oberfläche: Kundendaten › Leitweg-ID. Von Billomat geliefert und angenommen, aber nicht dokumentiert',
                '(Sandbox, Dezember 2026: landet in der E-Rechnung als BuyerReference).',
            ],
        ],
        'seller_identifier' => ['type' => 'string', 'readOnly' => true, 'doc' => 'Verkäufer-Kennung für E-Rechnungen (ZUGFeRD/Factur-X).', 'details' => ['Von Billomat geliefert, aber nicht dokumentiert.']],
        'dig_exclude' => ['type' => 'bool', 'readOnly' => true, 'doc' => 'Von Billomat geliefert, aber nicht dokumentiert.'],
        'client-property-values' => [
            'type' => 'list',
            'readOnly' => true,
            'list' => ['class' => 'ClientPropertyValue', 'item' => 'client-property-value'],
            'model' => ['property' => 'propertyValues'],
            'doc' => 'Attributwerte des Kunden.',
            'details' => ['Von Billomat geliefert, aber nicht dokumentiert (leer: "").'],
        ],
    ],
];
