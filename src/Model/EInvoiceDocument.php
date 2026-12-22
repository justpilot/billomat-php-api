<?php

declare(strict_types=1);

namespace Justpilot\Billomat\Model;

use Justpilot\Billomat\Exception\UnexpectedResponseException;
use Justpilot\Billomat\Internal\ScalarCaster;
use Justpilot\Billomat\Model\Enum\EInvoiceType;

/**
 * Download-Link einer E-Rechnung oder E-Gutschrift: GET /e-invoice/{id}/xml und /zugferd sowie
 * GET /e-credit-note/{id}/xml und /zugferd.
 *
 * Billomat liefert die Datei nicht selbst, sondern einen signierten Link auf seinen Dateispeicher. Der Link
 * braucht keinen API-Key und läuft nach 20 Minuten ab (in der Sandbox geprüft, Dezember 2026); danach die
 * Methode erneut aufrufen.
 *
 * Erwartete Struktur (Wrapper "e-invoice" bzw. "e-credit-note" schon entfernt):
 *
 * [
 *   "element_id" => 27400569,
 *   "type"       => "e-invoice",
 *   "filename"   => "Rechnung RE00694.xml",
 *   "url"        => "https://files.example.com/e-invoice_27400569.xml?X-Amz-Expires=1200",
 * ]
 */
final readonly class EInvoiceDocument
{
    private const array FIELDS = ['element_id', 'type', 'filename', 'url'];

    /**
     * @param int                  $elementId ID der Rechnung oder Gutschrift (Billomat-Feld `element_id`)
     * @param EInvoiceType|null    $type      Format; null bei einem Wert, den das SDK nicht kennt
     * @param string               $filename  Dateiname, unter dem Billomat die Datei anbietet
     * @param string               $url       signierter Download-Link, 20 Minuten gültig
     * @param array<string, mixed> $extra     Felder, die dieses Model nicht kennt
     */
    public function __construct(
        public int $elementId,
        public ?EInvoiceType $type,
        public string $filename,
        public string $url,
        public array $extra = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws UnexpectedResponseException wenn `element_id`, `filename` oder `url` fehlt
     */
    public static function fromArray(array $data): self
    {
        return new self(
            elementId: ScalarCaster::required(ScalarCaster::toIntOrNull($data['element_id'] ?? null), self::class, 'element_id'),
            type: EInvoiceType::fromApi(ScalarCaster::toStringOrNull($data['type'] ?? null)),
            filename: ScalarCaster::required(ScalarCaster::toStringOrNull($data['filename'] ?? null), self::class, 'filename'),
            url: ScalarCaster::required(ScalarCaster::toStringOrNull($data['url'] ?? null), self::class, 'url'),
            extra: array_diff_key($data, array_flip(self::FIELDS)),
        );
    }

    /**
     * Für Debug- und Log-Ausgaben. Achtung: `url` ist ohne API-Key abrufbar, solange sie gültig ist.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->extra,
            'element_id' => $this->elementId,
            'type' => $this->type?->value,
            'filename' => $this->filename,
            'url' => $this->url,
        ];
    }
}
