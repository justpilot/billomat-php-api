<?php

declare(strict_types=1);

namespace Justpilot\Billomat\Api;

use Justpilot\Billomat\Exception\NotFoundException;
use Justpilot\Billomat\Exception\UnexpectedResponseException;
use Justpilot\Billomat\Exception\ValidationException;
use Justpilot\Billomat\Model\EInvoiceDocument;
use NoDiscard;

/**
 * E-Rechnungen (XRechnung/ZUGFeRD) prüfen und abrufen: GET /e-invoice/{id}/….
 *
 * Billomat erzeugt die E-Rechnung aus der Rechnung selbst; welche Daten in welches Feld der EN 16931
 * (BT-…) fließen, steht in docs/resources/e-invoices.md. Typischer Ablauf:
 *
 *  1. {@see validate()} auf dem Entwurf; Fehler kommen als {@see ValidationException}
 *  2. `$billomat->invoices->complete($id)`
 *  3. {@see xml()} oder {@see zugferd()} für den Download-Link
 *
 * Doku: https://www.billomat.com/api/e-rechnungen/
 */
final class EInvoicesApi extends AbstractApi
{
    /**
     * Prüft, ob aus der Rechnung eine gültige E-Rechnung entstehen kann (GET /e-invoice/{id}/validate).
     *
     * Billomat erzeugt dabei kein Dokument. Ist alles in Ordnung, kehrt die Methode ohne Ergebnis zurück.
     *
     * @throws ValidationException wenn Angaben fehlen oder nicht passen (HTTP 422); die Message enthält
     *                             Billomats Befunde, z. B. „Buyer electronic address details must not be empty.“
     * @throws NotFoundException   wenn es die Rechnung nicht gibt
     */
    public function validate(int $invoiceId): void
    {
        $this->getJson("/e-invoice/{$invoiceId}/validate");
    }

    /**
     * Prüft, ob aus der Abo-Rechnung gültige E-Rechnungen entstehen können
     * (GET /e-invoice/{id}/validate-recurring).
     *
     * Billomat prüft dabei die Formeln des Leistungszeitraums mit; eine ungültige Formel beantwortete die
     * Sandbox mit HTTP 500 (`HttpException`) statt mit einem Prüfbefund.
     *
     * @throws ValidationException wenn Angaben fehlen oder nicht passen (HTTP 422)
     * @throws NotFoundException   wenn es die Abo-Rechnung nicht gibt
     */
    public function validateRecurring(int $recurringId): void
    {
        $this->getJson("/e-invoice/{$recurringId}/validate-recurring");
    }

    /**
     * Download-Link des CII-XML einer abgeschlossenen Rechnung (GET /e-invoice/{id}/xml).
     *
     * @throws ValidationException         wenn die Rechnung noch ein Entwurf ist (HTTP 400, „INVOICE must be completed“)
     * @throws NotFoundException           wenn es die Rechnung nicht gibt
     * @throws UnexpectedResponseException wenn die Antwort nicht die erwartete Hülle hat
     */
    #[NoDiscard]
    public function xml(int $invoiceId): EInvoiceDocument
    {
        return $this->fetchDocument("/e-invoice/{$invoiceId}/xml", 'fetching e-invoice XML');
    }

    /**
     * Download-Link des ZUGFeRD-PDF (PDF/A-3 mit eingebettetem CII-XML) einer abgeschlossenen Rechnung
     * (GET /e-invoice/{id}/zugferd).
     *
     * Billomat verlangt eine Dokumentvorlage, die PDF/A erzeugt; sonst antwortet es mit HTTP 400
     * („ZUGFeRD PDF requires PDF/A format“).
     *
     * @throws ValidationException         wenn die Rechnung noch ein Entwurf ist oder die Vorlage kein PDF/A erzeugt (HTTP 400)
     * @throws NotFoundException           wenn es die Rechnung nicht gibt
     * @throws UnexpectedResponseException wenn die Antwort nicht die erwartete Hülle hat
     */
    #[NoDiscard]
    public function zugferd(int $invoiceId): EInvoiceDocument
    {
        return $this->fetchDocument("/e-invoice/{$invoiceId}/zugferd", 'fetching e-invoice ZUGFeRD PDF');
    }

    private function fetchDocument(string $path, string $context): EInvoiceDocument
    {
        return EInvoiceDocument::fromArray($this->unwrapEnvelope($this->getJson($path), 'e-invoice', $context));
    }
}
