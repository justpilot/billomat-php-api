<?php

declare(strict_types=1);

namespace Justpilot\Billomat\Tests\Integration\Taxes;

use Justpilot\Billomat\Api\TaxRateCreateOptions;
use Justpilot\Billomat\Api\TaxRateUpdateOptions;
use Justpilot\Billomat\Model\TaxRate;
use Justpilot\Billomat\Tests\Integration\AbstractBillomatIntegrationTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

#[CoversNothing]
final class TaxesIntegrationTest extends AbstractBillomatIntegrationTestCase
{
    #[Group('integration')]
    #[Test]
    public function canListTaxRatesFromSandbox(): void
    {
        $billomat = $this->createBillomatClientOrSkip();

        $taxes = $billomat->taxes->list([
            'per_page' => 10,
        ]);

        self::assertIsArray($taxes);
        self::assertContainsOnlyInstancesOf(TaxRate::class, $taxes);

        if ([] !== $taxes) {
            $first = $taxes[0];

            self::assertGreaterThan(0, $first->id);

            self::assertNotSame('', trim($first->name));
            self::assertIsFloat($first->rate);
        }
    }

    #[Group('integration')]
    #[Test]
    public function canCreateAndDeleteTaxRateInSandbox(): void
    {
        $billomat = $this->createBillomatClientOrSkip();
        $faker = $this->faker();

        // 1) neuen Steuersatz anlegen
        $name = 'SDK Integration Test Tax '.$faker->numberBetween(1000, 9999);
        $rate = $faker->randomElement([7.0, 9.5, 21.0]);
        self::assertIsFloat($rate);
        $isDefault = false;

        $options = new TaxRateCreateOptions(
            name: $name,
            rate: $rate,
            isDefault: $isDefault,
        );

        $created = $billomat->taxes->create($options);

        self::assertGreaterThan(0, $created->id);
        self::assertSame($name, $created->name);
        self::assertSame($rate, $created->rate);
        self::assertFalse($created->isDefault);

        $taxId = $created->id;

        // 2) erneut abrufen
        $fetched = $billomat->taxes->get($taxId);

        self::assertInstanceOf(TaxRate::class, $fetched);
        self::assertSame($taxId, $fetched->id);
        self::assertSame($name, $fetched->name);
        self::assertSame($rate, $fetched->rate);

        // 3) Teil-Update: nur der Name, der Satz muss bleiben
        $renamed = $billomat->taxes->update($taxId, new TaxRateUpdateOptions(name: $name.' (umbenannt)'));
        self::assertSame($name.' (umbenannt)', $renamed->name);
        self::assertSame($rate, $billomat->taxes->getOrFail($taxId)->rate);

        // 4) E-Rechnungs-Codes; jede Kategorie außer S verlangt seit Billomats Update vom 3.12.2026 einen
        //    Satz von 0 % (sonst HTTP 400 mit leerer Fehlermeldung)
        $coded = $billomat->taxes->update($taxId, new TaxRateUpdateOptions(
            rate: 0.0,
            vatCategoryCode: 'E',
            vatExemptionReasonCode: 'VATEX-EU-132',
            vatExemptionReasonText: 'Steuerbefreit',
        ));
        self::assertSame('E', $coded->vatCategoryCode);
        self::assertSame('VATEX-EU-132', $coded->vatExemptionReasonCode);
        self::assertSame('Steuerbefreit', $coded->vatExemptionReasonText);

        // 5) löschen
        $billomat->taxes->delete($taxId);

        // 6) sicherstellen, dass er weg ist (get() gibt null zurück)
        $afterDelete = $billomat->taxes->get($taxId);
        self::assertNull($afterDelete);
    }
}
