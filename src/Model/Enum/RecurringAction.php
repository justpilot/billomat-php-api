<?php

declare(strict_types=1);

namespace Justpilot\Billomat\Model\Enum;

/**
 * Aktion, die Billomat bei jedem Lauf einer Abo-Rechnung ausführt.
 *
 *  - CREATE   → erstellt nur eine Entwurfs-Rechnung
 *  - COMPLETE → erstellt und schließt die Rechnung ab (PDF wird generiert)
 *  - EMAIL    → erstellt, schließt ab und versendet per E-Mail
 *  - MAIL     → erstellt, schließt ab und versendet postalisch (Pixelletter)
 *  - EMAILBRIEF    → laut Billomat-Doku zulässig, aber nicht beschrieben (der Name deutet auf
 *                    E-Mail-Versand plus Brief hin)
 *  - EMAIL_XML     → wie EMAIL, versendet die Rechnung als E-Rechnung im XML-Format (CII)
 *  - EMAIL_ZUGFERD → wie EMAIL, versendet die Rechnung als ZUGFeRD-PDF; Billomat verlangt dafür
 *                    eine Vorlage (template_id), die PDF/A-3b erzeugt, sonst lehnt es den Wert ab
 *
 * EMAIL_XML und EMAIL_ZUGFERD gibt es nur mit aktivierter E-Rechnung.
 *
 * Doku: https://www.billomat.com/api/abo-rechnungen/
 */
enum RecurringAction: string
{
    use FromApi;

    case CREATE = 'CREATE';
    case COMPLETE = 'COMPLETE';
    case EMAIL = 'EMAIL';
    case MAIL = 'MAIL';
    case EMAILBRIEF = 'EMAILBRIEF';
    case EMAIL_XML = 'EMAIL_XML';
    case EMAIL_ZUGFERD = 'EMAIL_ZUGFERD';
}
