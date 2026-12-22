<?php

declare(strict_types=1);

namespace Justpilot\Billomat\Api;

use Justpilot\Billomat\Exception\NotFoundException;
use Justpilot\Billomat\Exception\UnexpectedResponseException;
use Justpilot\Billomat\Exception\ValidationException;
use Justpilot\Billomat\Model\EInvoiceDocument;
use NoDiscard;

/**
 * E-Gutschriften (XRechnung/ZUGFeRD) prüfen und abrufen: GET /e-credit-note/{id}/….
 *
 * Gegenstück zu {@see EInvoicesApi} für Gutschriften. Typischer Ablauf:
 *
 *  1. {@see validate()} auf dem Entwurf; Fehler kommen als {@see ValidationException}
 *  2. `$billomat->creditNotes->complete($id)`
 *  3. {@see xml()} oder {@see zugferd()} für den Download-Link
 *
 * Billomat erzeugt das Dokument beim ersten Abruf und speichert es; danach ändert es sich nicht mehr und
 * hängt an E-Mails, die über `$billomat->creditNotes->email()` verschickt werden.
 *
 * Doku: https://www.billomat.com/billomat-api/e-gutschriften/
 */
final class ECreditNotesApi extends AbstractApi
{
    /**
     * Prüft, ob aus der Gutschrift eine gültige E-Gutschrift entstehen kann (GET /e-credit-note/{id}/validate).
     *
     * Billomat erzeugt dabei kein Dokument. Ist alles in Ordnung, kehrt die Methode ohne Ergebnis zurück.
     *
     * @throws ValidationException wenn Angaben fehlen oder nicht passen (HTTP 422); die Message enthält
     *                             Billomats Befunde
     * @throws NotFoundException   wenn es die Gutschrift nicht gibt
     */
    public function validate(int $creditNoteId): void
    {
        $this->getJson("/e-credit-note/{$creditNoteId}/validate");
    }

    /**
     * Download-Link des CII-XML einer abgeschlossenen Gutschrift (GET /e-credit-note/{id}/xml).
     *
     * @throws ValidationException         wenn die Gutschrift noch ein Entwurf ist (HTTP 400)
     * @throws NotFoundException           wenn es die Gutschrift nicht gibt
     * @throws UnexpectedResponseException wenn die Antwort nicht die erwartete Hülle hat
     */
    #[NoDiscard]
    public function xml(int $creditNoteId): EInvoiceDocument
    {
        return $this->fetchDocument("/e-credit-note/{$creditNoteId}/xml", 'fetching e-credit-note XML');
    }

    /**
     * Download-Link des ZUGFeRD-PDF (PDF/A-3 mit eingebettetem CII-XML) einer abgeschlossenen Gutschrift
     * (GET /e-credit-note/{id}/zugferd).
     *
     * Billomat verlangt eine Dokumentvorlage, die PDF/A erzeugt; sonst antwortet es mit HTTP 400
     * („ZUGFeRD PDF requires PDF/A format“).
     *
     * @throws ValidationException         wenn die Gutschrift noch ein Entwurf ist oder die Vorlage kein PDF/A erzeugt (HTTP 400)
     * @throws NotFoundException           wenn es die Gutschrift nicht gibt
     * @throws UnexpectedResponseException wenn die Antwort nicht die erwartete Hülle hat
     */
    #[NoDiscard]
    public function zugferd(int $creditNoteId): EInvoiceDocument
    {
        return $this->fetchDocument("/e-credit-note/{$creditNoteId}/zugferd", 'fetching e-credit-note ZUGFeRD PDF');
    }

    private function fetchDocument(string $path, string $context): EInvoiceDocument
    {
        return EInvoiceDocument::fromArray($this->unwrapEnvelope($this->getJson($path), 'e-credit-note', $context));
    }
}
