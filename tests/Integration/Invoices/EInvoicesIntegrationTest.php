<?php

declare(strict_types=1);

namespace Justpilot\Billomat\Tests\Integration\Invoices;

use DateTimeImmutable;
use Justpilot\Billomat\Api\ClientCreateOptions;
use Justpilot\Billomat\Api\CreditNoteCreateOptions;
use Justpilot\Billomat\Api\CreditNoteItemCreateOptions;
use Justpilot\Billomat\Api\InvoiceCreateOptions;
use Justpilot\Billomat\Api\InvoiceItemCreateOptions;
use Justpilot\Billomat\Api\RecurringCreateOptions;
use Justpilot\Billomat\Api\RecurringItemCreateOptions;
use Justpilot\Billomat\BillomatClient;
use Justpilot\Billomat\Exception\ValidationException;
use Justpilot\Billomat\Model\Enum\EInvoiceType;
use Justpilot\Billomat\Model\Enum\PaymentType;
use Justpilot\Billomat\Model\Enum\RecurringAction;
use Justpilot\Billomat\Model\Enum\RecurringCycle;
use Justpilot\Billomat\Model\Money;
use Justpilot\Billomat\Model\TaxRate;
use Justpilot\Billomat\Tests\Integration\AbstractBillomatIntegrationTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * E-Rechnung über die API: Leitweg-ID am Kunden, tax_id an den Positionen, Leistungszeitraum,
 * Prüfung, Abschluss und Download-Link des CII-XML.
 *
 * ZUGFeRD prüft der Test nicht: Billomat verlangt dafür eine PDF/A-Vorlage, die das Sandbox-Konto nicht hat.
 */
#[CoversNothing]
final class EInvoicesIntegrationTest extends AbstractBillomatIntegrationTestCase
{
    #[Test]
    #[Group('integration')]
    public function itValidatesCompletesAndFetchesTheXml(): void
    {
        $billomat = $this->createBillomatClientOrSkip();
        $tax = $this->standardTax($billomat);
        $clientId = $this->createClient($billomat);
        $invoiceId = null;

        try {
            $invoice = $billomat->invoices->create(new InvoiceCreateOptions(
                clientId: $clientId,
                supplyDateStart: new DateTimeImmutable('2026-12-01'),
                supplyDateEnd: new DateTimeImmutable('2026-12-31'),
                title: 'E-Rechnung Integrationstest',
                paymentTypes: [PaymentType::BANK_TRANSFER],
                items: [new InvoiceItemCreateOptions(quantity: 2.0, unitPrice: Money::of('50'), unit: 'Stunde', title: 'Beratung', taxId: $tax->id)],
            ));
            $invoiceId = $invoice->id;

            $items = $billomat->invoices->items->list($invoiceId);
            self::assertCount(1, $items);
            self::assertSame($tax->rate, $items[0]->taxRate, 'tax_id übernimmt die Rate des Steuersatzes');

            $billomat->eInvoices->validate($invoiceId);

            try {
                (void) $billomat->eInvoices->xml($invoiceId);
                self::fail('XML eines Entwurfs sollte Billomat ablehnen');
            } catch (ValidationException $e) {
                self::assertStringContainsString('must be completed', $e->getMessage());
            }

            $billomat->invoices->complete($invoiceId);

            $xml = $billomat->eInvoices->xml($invoiceId);
            self::assertSame($invoiceId, $xml->elementId);
            self::assertSame(EInvoiceType::E_INVOICE, $xml->type);
            self::assertStringEndsWith('.xml', $xml->filename);
            self::assertStringStartsWith('https://', $xml->url);
        } finally {
            if (null !== $invoiceId) {
                $billomat->invoices->delete($invoiceId);
            }
            $billomat->clients->delete($clientId);
        }
    }

    #[Test]
    #[Group('integration')]
    public function itValidatesCompletesAndFetchesTheXmlOfACreditNote(): void
    {
        $billomat = $this->createBillomatClientOrSkip();
        $tax = $this->standardTax($billomat);
        $clientId = $this->createClient($billomat);
        $creditNoteId = null;

        try {
            $creditNoteId = $billomat->creditNotes->create(new CreditNoteCreateOptions(
                clientId: $clientId,
                title: 'E-Gutschrift Integrationstest',
                items: [new CreditNoteItemCreateOptions(quantity: 1.0, unitPrice: Money::of('50'), unit: 'Stunde', title: 'Beratung', taxId: $tax->id)],
            ))->id;

            $billomat->eCreditNotes->validate($creditNoteId);

            try {
                (void) $billomat->eCreditNotes->xml($creditNoteId);
                self::fail('XML eines Entwurfs sollte Billomat ablehnen');
            } catch (ValidationException $e) {
                self::assertStringContainsString('must be completed', $e->getMessage());
            }

            $billomat->creditNotes->complete($creditNoteId);

            $xml = $billomat->eCreditNotes->xml($creditNoteId);
            self::assertSame($creditNoteId, $xml->elementId);
            self::assertSame(EInvoiceType::E_INVOICE, $xml->type);
            self::assertStringEndsWith('.xml', $xml->filename);
            self::assertStringStartsWith('https://', $xml->url);
        } finally {
            if (null !== $creditNoteId) {
                $billomat->creditNotes->delete($creditNoteId);
            }
            $billomat->clients->delete($clientId);
        }
    }

    #[Test]
    #[Group('integration')]
    public function invalidInvoiceIsReportedAsValidationException(): void
    {
        $billomat = $this->createBillomatClientOrSkip();
        // Ohne E-Mail-Adresse fehlt BT-49 (Buyer electronic address).
        $clientId = $billomat->clients->create(new ClientCreateOptions(name: $this->faker()->company(), countryCode: 'DE'))->id;
        $invoiceId = null;

        try {
            $invoiceId = $billomat->invoices->create(new InvoiceCreateOptions(
                clientId: $clientId,
                items: [new InvoiceItemCreateOptions(quantity: 1.0, unitPrice: Money::of('10'), title: 'Position')],
            ))->id;

            $this->expectException(ValidationException::class);

            $billomat->eInvoices->validate($invoiceId);
        } finally {
            if (null !== $invoiceId) {
                $billomat->invoices->delete($invoiceId);
            }
            $billomat->clients->delete($clientId);
        }
    }

    #[Test]
    #[Group('integration')]
    public function recurringSupplyPeriodFormulasAndEInvoiceActionsRoundTrip(): void
    {
        $billomat = $this->createBillomatClientOrSkip();
        $tax = $this->standardTax($billomat);
        $clientId = $this->createClient($billomat);
        $recurringIds = [];

        try {
            $withFormula = $billomat->recurrings->create(new RecurringCreateOptions(
                clientId: $clientId,
                supplyDateStartFormula: '[Date.dates-1M]',
                supplyDateEndFormula: '01.[Date.month].[Date.year]',
                title: 'E-Rechnung Abo (Formel)',
                action: RecurringAction::CREATE,
                cycleNumber: 1,
                cycle: RecurringCycle::MONTHLY,
                nextCreationDate: new DateTimeImmutable('+1 year'),
            ));
            $recurringIds[] = $withFormula->id;

            self::assertSame('[Date.dates-1M]', $withFormula->supplyDateStartFormula);
            self::assertSame('01.[Date.month].[Date.year]', $withFormula->supplyDateEndFormula);

            $fixed = $billomat->recurrings->create(new RecurringCreateOptions(
                clientId: $clientId,
                supplyDateStartFixed: new DateTimeImmutable('2027-01-01'),
                supplyDateEndFixed: new DateTimeImmutable('2027-01-31'),
                title: 'E-Rechnung Abo (fest)',
                paymentTypes: [PaymentType::BANK_TRANSFER],
                action: RecurringAction::EMAIL_XML,
                cycleNumber: 1,
                cycle: RecurringCycle::MONTHLY,
                nextCreationDate: new DateTimeImmutable('+1 year'),
                items: [new RecurringItemCreateOptions(quantity: 1.0, unitPrice: Money::of('10'), unit: 'Monat', title: 'Abo', taxId: $tax->id)],
            ));
            $recurringIds[] = $fixed->id;

            self::assertSame(RecurringAction::EMAIL_XML, $fixed->action);
            self::assertSame($tax->rate, $billomat->recurrings->items->list($fixed->id)[0]->taxRate);

            $billomat->eInvoices->validateRecurring($fixed->id);
        } finally {
            foreach ($recurringIds as $id) {
                $billomat->recurrings->delete($id);
            }
            $billomat->clients->delete($clientId);
        }
    }

    /**
     * Ein Steuersatz über 0 %: Billomat führt ihn mit Kategorie S („Standard“).
     */
    private function standardTax(BillomatClient $billomat): TaxRate
    {
        foreach ($billomat->taxes->list() as $tax) {
            if ($tax->rate > 0.0 && 'S' === $tax->vatCategoryCode) {
                return $tax;
            }
        }

        self::markTestSkipped('Kein Steuersatz mit Kategorie S im Sandbox-Konto.');
    }

    /**
     * Kunde mit allen Angaben, die die E-Rechnung verlangt, plus Leitweg-ID (BT-10).
     */
    private function createClient(BillomatClient $billomat): int
    {
        $faker = $this->faker();
        $client = $billomat->clients->create(new ClientCreateOptions(
            name: $faker->company(),
            street: 'Probeweg 1',
            zip: '10115',
            city: 'Berlin',
            countryCode: 'DE',
            email: $faker->unique()->safeEmail(),
            facturxIdentifier: '04011000-12345-67',
        ));

        self::assertSame('04011000-12345-67', $client->facturxIdentifier);

        return $client->id;
    }
}
