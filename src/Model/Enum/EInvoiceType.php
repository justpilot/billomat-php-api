<?php

declare(strict_types=1);

namespace Justpilot\Billomat\Model\Enum;

/**
 * Format einer von Billomat erzeugten E-Rechnung oder E-Gutschrift (Feld `type` von GET /e-invoice/{id}/xml
 * und /zugferd, GET /e-credit-note/{id}/xml und /zugferd).
 *
 *  - E_INVOICE → reines CII-XML (XRechnung/EN 16931)
 *  - ZUGFERD   → ZUGFeRD-PDF (PDF/A-3 mit eingebettetem CII-XML)
 *
 * Doku: https://www.billomat.com/api/e-rechnungen/
 */
enum EInvoiceType: string
{
    use FromApi;

    case E_INVOICE = 'e-invoice';
    case ZUGFERD = 'zugferd';
}
