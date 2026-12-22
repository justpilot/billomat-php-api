# Billomat-API-Spec ↔ SDK-Code: Audit

Generiert von `composer audit:spec` auf Basis von `docs/spec/billomat.json`
und der aktuellen `src/Api/` + `src/Model/Enum/` + `docs/resources/`.

Legende: ✓ vorhanden · ✗ fehlt · — nicht erwartet

## Ressourcen-Matrix

| Slug | Titel | Api | Model | CreateOpts | UpdateOpts | Doku | Notiz |
|---|---|:-:|:-:|:-:|:-:|:-:|---|
| `abo-rechnungen` | Abo-Rechnungen | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `abo-rechnungen/empfaenger` | E-Mail-Empfänger | ✓ | — | — | — | ✓ |  |
| `abo-rechnungen/positionen` | Positionen | ✓ | — | — | — | ✓ |  |
| `abo-rechnungen/schlagworte` | Schlagworte | ✓ | — | — | — | ✓ |  |
| `account` | Account | ✓ | ✓ | — | — | ✓ |  |
| `aktivitaeten` | Aktivitäten | ✓ | ✓ | — | — | ✓ |  |
| `angebote` | Angebote | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `angebote/kommentare` | Kommentare | ✓ | ✓ | ✓ | — | ✓ |  |
| `angebote/positionen` | Positionen | ✓ | ✓ | ✓ | — | ✓ |  |
| `angebote/schlagworte` | Schlagworte | ✓ | ✓ | ✓ | — | ✓ |  |
| `artikel` | Artikel | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `artikel/attribute` | Attribute | ✓ | — | — | — | ✓ |  |
| `artikel/schlagworte` | Schlagworte | ✓ | ✓ | ✓ | — | ✓ |  |
| `auftragsbestaetigungen` | Auftragsbestätigungen | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `benutzer` | Benutzer | ✓ | ✓ | — | — | ✓ | Read-only; Billomat exponiert kein POST/PUT/DELETE für /users — Benutzerverwaltung ist UI-only. |
| `benutzerdefinierte-attribute-filtern` | Benutzerdefinierte Attribute filtern | — | — | — | — | — | Konzept-Doku, kein Api erwartet. |
| `briefe` | Briefe | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `e-gutschriften` | E-Gutschriften | ✓ | ✓ | — | — | ✓ | Wie e-rechnungen; Billomat führt die Seite unter /billomat-api/ statt /api/. |
| `e-rechnungen` | E-Rechnungen | ✓ | ✓ | — | — | ✓ | validate()/validateRecurring() liefern nichts (Befunde als ValidationException); xml()/zugferd() einen signierten Download-Link. |
| `eingangsrechnungen` | Eingangsrechnungen | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `eingangsrechnungen/attribute` | Attribute | ✓ | — | — | — | ✓ |  |
| `eingangsrechnungen/inbox` | Inbox | ✓ | ✓ | ✓ | — | ✓ |  |
| `eingangsrechnungen/kategorien` | Kategorien | ✓ | ✓ | — | — | ✓ | Read-only; Mutations-Endpunkte sind in der Spec nicht dokumentiert. |
| `eingangsrechnungen/kommentare` | Kommentare | ✓ | ✓ | ✓ | — | ✓ |  |
| `eingangsrechnungen/posten` | Posten | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `eingangsrechnungen/schlagworte` | Schlagworte | ✓ | ✓ | ✓ | — | ✓ |  |
| `eingangsrechnungen/zahlungen` | Zahlungen | ✓ | ✓ | ✓ | — | ✓ |  |
| `einstellungen` | Einstellungen | ✓ | — | — | — | ✓ |  |
| `einstellungen/artikel-attribute` | Artikel-Attribute | ✓ | — | — | — | ✓ |  |
| `einstellungen/benutzer-attribute` | Benutzer-Attribute | ✓ | ✓ | — | — | ✓ | Fünfter Parent neben article-/client-/supplier-/incoming-properties; nutzt geteilte PropertyCreateOptions. |
| `einstellungen/eingangsrechnung-attribute` | Eingansgrechnung-Attribute | ✓ | — | — | — | ✓ |  |
| `einstellungen/einheiten` | Einheiten | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `einstellungen/email-vorlagen` | E-Mail-Vorlagen | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `einstellungen/freitexte` | Freitexte | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `einstellungen/kunden-attribute` | Kunden-Attribute | ✓ | — | — | — | ✓ |  |
| `einstellungen/lieferanten-attribute` | Lieferanten-Attribute | ✓ | — | — | — | ✓ |  |
| `einstellungen/mahnstufen` | Mahnstufen | ✓ | ✓ | ✓ | ✓ | ✓ | Billomat verlangt beim Anlegen nur `name`, die Spec nennt alle Felder als Pflicht (Sandbox). |
| `einstellungen/rollen` | Rollen | ✓ | ✓ | ✓ | ✓ | ✓ | Handgeschriebene Options mit Rechte-Map; unbekannte Bereiche lehnt das SDK ab, weil Billomat sie ignoriert. |
| `einstellungen/steuerfreie-laender` | Steuerfreie Länder | ✓ | ✓ | ✓ | ✓ | ✓ | PUT geht auf /country-taxes (Spec: /country_taxes) und verlangt country_code (Sandbox). |
| `einstellungen/steuersaetze` | Steuersätze | ✓ | — | — | — | ✓ |  |
| `einstellungen/vorlagen` | Vorlagen | ✓ | — | ✓ | ✓ | ✓ |  |
| `grundlagen` | Grundlagen | — | — | — | — | — | Konzept-Doku, kein Api erwartet. |
| `grundlagen/api-sicherheit` | Sicherheit | — | — | — | — | — | Konzept-Doku, kein Api erwartet. |
| `grundlagen/authentifizierung` | Authentifizierung | — | — | — | — | — | Konzept-Doku, kein Api erwartet. |
| `grundlagen/daten-lesen` | Daten lesen | — | — | — | — | — | Konzept-Doku, kein Api erwartet. |
| `grundlagen/daten-schreiben` | Daten schreiben | — | — | — | — | — | Konzept-Doku, kein Api erwartet. |
| `grundlagen/eigene-meta-daten` | Eigene Meta-Daten | — | — | — | — | ✓ | `getCustomField()`/`setCustomField()` auf jeder Api, deren Datensätze `customfield` haben (Sandbox: auch Unterressourcen; Rollen, Freitexte und E-Mail-Vorlagen antworten mit 405). |
| `grundlagen/fehler` | Fehler | — | — | — | — | — | Konzept-Doku, kein Api erwartet. |
| `grundlagen/tools` | Tools | — | — | — | — | — | Konzept-Doku, kein Api erwartet. |
| `grundlagen/zugriffsbegrenzung` | Zugriffsbegrenzung | — | — | — | — | — | Konzept-Doku, kein Api erwartet. |
| `gutschriften` | Gutschriften | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `gutschriften/kommentare` | Kommentare | ✓ | ✓ | ✓ | — | ✓ |  |
| `gutschriften/positionen` | Positionen | ✓ | ✓ | ✓ | — | ✓ |  |
| `gutschriften/schlagworte` | Schlagworte | ✓ | ✓ | ✓ | — | ✓ |  |
| `gutschriften/zahlungen` | Zahlungen | ✓ | ✓ | ✓ | — | ✓ |  |
| `kunden` | Kunden | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `kunden/attribute` | Attribute | ✓ | ✓ | ✓ | — | ✓ | Attribut-Werte (/client-property-values); Definitionen siehe einstellungen/kunden-attribute. |
| `kunden/kontakte` | Kontakte | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `kunden/schlagworte` | Schlagworte | ✓ | ✓ | ✓ | — | ✓ |  |
| `laender` | Länder | ✓ | ✓ | — | — | ✓ |  |
| `lieferadressen` | Lieferadressen | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `lieferanten` | Lieferanten | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `lieferanten/attribute` | Attribute | ✓ | — | — | — | ✓ |  |
| `lieferanten/schlagworte` | Schlagworte | ✓ | ✓ | ✓ | — | ✓ |  |
| `lieferscheine` | Lieferscheine | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `mahnungen` | Mahnungen | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `mahnungen/positionen` | Positionen | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `mahnungen/schlagworte` | Schlagworte | ✓ | ✓ | ✓ | — | ✓ |  |
| `rechnungen` | Rechnungen | ✓ | ✓ | ✓ | ✓ | ✓ |  |
| `rechnungen/kommentare` | Kommentare | ✓ | ✓ | ✓ | — | ✓ |  |
| `rechnungen/positionen` | Positionen | ✓ | ✓ | ✓ | — | ✓ |  |
| `rechnungen/schlagworte` | Schlagworte | ✓ | ✓ | ✓ | — | ✓ |  |
| `rechnungen/zahlungen` | Zahlungen | ✓ | ✓ | ✓ | — | ✓ |  |
| `suche` | Suche | ✓ | ✓ | — | — | ✓ |  |
| `waehrungen` | Währungen | ✓ | ✓ | — | — | ✓ |  |
| `webhooks` | Webhooks | — | — | — | — | ✓ | Kein REST-Endpunkt; Empfang über `src/Webhook/` (`WebhookEvent`, `WebhookHeaders`, `WebhookPayload`), siehe docs/concepts/webhooks.md. |

## Feld-Lücken in `*Options`-Klassen

_Keine Lücken auf Basis der aktuellen Spec gefunden._

## Enum-Lücken

_Keine Enum-Lücken erkannt._
