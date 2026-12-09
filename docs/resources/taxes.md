<!-- Source: https://www.billomat.com/api/einstellungen/steuersaetze/ -->

# Taxes (Steuersätze / tax rates)

API wrapper for managing tax rates at `/taxes`. These are the account-wide tax rates (e.g. "MwSt 19 %"). The tax actually applied to a document item is stored on the item itself (`InvoiceItemCreateOptions::$taxRate`).

## Access

```php
$billomat->taxes
```

`Justpilot\Billomat\Api\TaxesApi`.

## Endpoints

| Method | HTTP | Path |
|---|---|---|
| `list($filters?)` | GET | `/taxes` |
| `listPage($filters?)` | GET | `/taxes` (page with metadata) |
| `iterateAll($filters?, $pageSize?)` | GET | `/taxes` (lazy over all pages) |
| `get($id)` | GET | `/taxes/{id}` |
| `getOrFail($id)` | GET | `/taxes/{id}` |
| `create($options)` | POST | `/taxes` |
| `update($id, $options)` | PUT | `/taxes/{id}` |
| `delete($id)` | DELETE | `/taxes/{id}` |

## Methods

### `list(array $filters = []): list<TaxRate>`

```php
$rates = $billomat->taxes->list();

foreach ($rates as $rate) {
    printf("#%d %s — %.2f %% %s\n",
        $rate->id,
        $rate->name,
        $rate->rate,
        $rate->isDefault ? '(default)' : '',
    );
}
```

`$filters` takes pagination parameters (`page`, `per_page`). `listPage()` and `iterateAll()` work as described in [Pagination](../advanced/pagination.md).

### `get(int $id): ?TaxRate`

Returns `null` on 404.

### `getOrFail(int $id): TaxRate`

Like `get()`, but throws `NotFoundException` instead of returning `null`.

### `create(TaxRateCreateOptions $options): TaxRate`

```php
use Justpilot\Billomat\Api\TaxRateCreateOptions;

$opts = new TaxRateCreateOptions(name: 'Ermäßigt 7%', rate: 7.0, isDefault: false);
$created = $billomat->taxes->create($opts);
```

### `update(int $id, TaxRateUpdateOptions $options): TaxRate`

Partial update: only the fields you set are sent, so renaming a rate leaves `is_default` untouched.

```php
use Justpilot\Billomat\Api\TaxRateUpdateOptions;

$billomat->taxes->update(10, new TaxRateUpdateOptions(name: 'MwSt 19 %'));
```

### `delete(int $id): void`

Deletes a tax rate. Note: this fails while the rate is still used on documents or articles (see `TaxRate::$canDelete`).

## Write model: `TaxRateCreateOptions`

Constructor: `new TaxRateCreateOptions(string $name, float $rate, bool $isDefault = false, …)`. The object is `final readonly`; the `with*()` methods (e.g. `$opts->withRate(7.0)`) return a modified copy.

| Property | Billomat field | Type | Notes |
|---|---|---|---|
| `name` | `name` | `string` | Required (e.g. `MwSt`) |
| `rate` | `rate` | `float` | Required, percentage (e.g. `19.0`) |
| `isDefault` | `is_default` | `bool` | Defaults to `false`. Serialized as `1`/`0`. |
| `vatCategoryCode` | `vat_category_code` | `?string` | VAT category for e-invoices, code list UNCL5305 (e.g. `S` standard rate, `Z` zero rate, `E` exempt, `AE` reverse charge) |
| `vatExemptionReasonCode` | `vat_exemption_reason_code` | `?string` | Exemption reason for e-invoices, code list VATEX (e.g. `VATEX-EU-132`) |
| `vatExemptionReasonText` | `vat_exemption_reason_text` | `?string` | Exemption reason as text |

`name`, `rate` and `isDefault` are always sent; the e-invoice fields only when set. The SDK keeps the three `vat_*` fields as strings.

Billomat lists the categories `S` standard, `Z` zero rate, `E` exempt, `AE` reverse charge, `K` intra-community supply, `G` export outside the EU and `O` not taxable. Every tax rate an e-invoice uses needs a category (rates above 0 % are already `S`), and every category except `S` and `Z` needs `vatExemptionReasonText` (max. 255 characters); `vatExemptionReasonCode` is optional (max. 50 characters). Every category except `S` requires a rate of 0 %: Billomat rejects, say, `E` on a 7 % rate with HTTP 400 and an empty error message, so send `rate: 0.0` along when you change the category. Link items to the tax rate with `taxId`, see [E-invoices](e-invoices.md).

## Write model: `TaxRateUpdateOptions`

All fields are optional named arguments (`?string $name`, `?float $rate`, `?bool $isDefault`, `?string $vatCategoryCode`, `?string $vatExemptionReasonCode`, `?string $vatExemptionReasonText`); `null` fields are not sent. Like every update options class it accepts `Clear::Field` to send an empty value, which Billomat rejects for these required fields.

## Read model: `TaxRate`

`final readonly class TaxRate`.

| Property | Type | Notes |
|---|---|---|
| `id` | `int` | |
| `name` | `string` | |
| `rate` | `float` | Percentage |
| `isDefault` | `bool` | |
| `created`, `updated` | `?\DateTimeImmutable` |  |
| `vatCategoryCode`, `vatExemptionReasonCode`, `vatExemptionReasonText` | `?string` | E-invoice VAT category and exemption reason, see above |
| `canDelete` | `?bool` | Whether the tax rate can be deleted; `false` while it is used on documents or articles |
| `customField` | `?string` | Free extra field, see [Custom meta attributes](../concepts/custom-meta-attributes.md) |
| `extra` | `array<string,mixed>` | Fields the SDK doesn't map yet, raw (see [Read models](../concepts/models.md)) |

## Enums

None. `name` is free text and `rate` a `float`; the `vat_*` codes stay strings (see above). Tax rates are percentages, not amounts, so they stay `float` rather than `Money`.

<!-- json-examples:start (generated by tools/generate-json-examples.php, run `composer docs:json`) -->
## JSON on the wire

Billomat's API documentation only shows XML. These are the JSON bodies the SDK sends and receives: requests as the SDK serializes them, responses recorded in the Billomat sandbox and anonymized ([contract fixtures](../../tests/Fixtures/Contract)). Billomat sends every value as a string; the read models cast them (see [Read models](../concepts/models.md)).

::: code-group
<<< @/snippets/json/taxes.create.json [POST /taxes]
<<< @/../tests/Fixtures/Contract/taxes/get.json [GET /taxes/{id} (response)]
<<< @/../tests/Fixtures/Contract/taxes/list.json [GET /taxes (response)]
:::
<!-- json-examples:end -->

## Pitfalls

- **`isDefault = true` is exclusive.** When you make a tax rate the default, the others lose the flag automatically on the server.
- **Deleting a rate that is in use fails.** If `delete()` throws a `ValidationException` (422), the rate is still used. Check `canDelete` first, or deactivate the rate in the Billomat UI instead of deleting it.
- **Single-item list quirk.** With only one tax rate in the account Billomat returns an object instead of a list; `list()` normalizes this.

## End-to-end example

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Justpilot\Billomat\Api\TaxRateCreateOptions;
use Justpilot\Billomat\Api\TaxRateUpdateOptions;
use Justpilot\Billomat\BillomatClient;

$billomat = BillomatClient::create(
    billomatId: 'mycompany',
    apiKey: getenv('BILLOMAT_API_KEY'),
);

// Current tax rates
foreach ($billomat->taxes->list() as $rate) {
    printf("[#%d] %s — %.2f %%%s\n",
        $rate->id,
        $rate->name,
        $rate->rate,
        $rate->isDefault ? ' (default)' : '',
    );
}

// Create a new tax rate
$new = $billomat->taxes->create(new TaxRateCreateOptions(
    name: 'Reverse-Charge',
    rate: 0.0,
    isDefault: false,
));
printf("Created: #%d %s\n", $new->id, $new->name);

// Make it the default (partial update: only is_default is sent)
$updated = $billomat->taxes->update($new->id, new TaxRateUpdateOptions(isDefault: true));
var_dump($updated->isDefault); // true

// Delete
$billomat->taxes->delete($new->id);
```
