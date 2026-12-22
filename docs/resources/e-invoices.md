<!-- Source: https://www.billomat.com/api/e-rechnungen/, https://www.billomat.com/billomat-api/e-gutschriften/ -->

# E-invoices (E-Rechnungen)

Validate and download the e-invoice (XRechnung/ZUGFeRD, EN 16931) that Billomat builds from an invoice or a credit note. Billomat generates it from the invoice and its master data; there is no separate e-invoice object to create.

Since its release on 3 December 2026 Billomat produces e-invoices in the formats XRechnung 3.0 (CII) and ZUGFeRD 2 (profile EN16931/XRECHNUNG). In Germany, companies with more than €800,000 turnover in the previous year have to issue e-invoices for B2B sales from 1 January 2027, all companies from 2028.

## Access

```php
$billomat->eInvoices      // invoices and recurring invoices
$billomat->eCreditNotes   // credit notes
```

`Justpilot\Billomat\Api\EInvoicesApi` and `Justpilot\Billomat\Api\ECreditNotesApi`.

Billomat answers with 403 (`AuthenticationException`, "feature not allowed") if e-invoices aren't enabled for the account. Since 9 December 2026 there is a switch for them in the Billomat UI under *Mein Konto › Firma*.

## Endpoints

### `$billomat->eInvoices`

| Method | HTTP | Path |
|---|---|---|
| `validate($invoiceId)` | GET | `/e-invoice/{id}/validate` |
| `validateRecurring($recurringId)` | GET | `/e-invoice/{id}/validate-recurring` |
| `xml($invoiceId)` | GET | `/e-invoice/{id}/xml` |
| `zugferd($invoiceId)` | GET | `/e-invoice/{id}/zugferd` |

### `$billomat->eCreditNotes`

| Method | HTTP | Path |
|---|---|---|
| `validate($creditNoteId)` | GET | `/e-credit-note/{id}/validate` |
| `xml($creditNoteId)` | GET | `/e-credit-note/{id}/xml` |
| `zugferd($creditNoteId)` | GET | `/e-credit-note/{id}/zugferd` |

## Workflow

```php
use Justpilot\Billomat\Api\InvoiceCreateOptions;
use Justpilot\Billomat\Api\InvoiceItemCreateOptions;
use Justpilot\Billomat\Exception\ValidationException;
use Justpilot\Billomat\Model\Enum\PaymentType;
use Justpilot\Billomat\Model\Money;

$invoice = $billomat->invoices->create(new InvoiceCreateOptions(
    clientId: $clientId,
    supplyDateStart: new DateTimeImmutable('2027-01-01'),   // BT-73 (alone: BT-72)
    supplyDateEnd: new DateTimeImmutable('2027-01-31'),     // BT-74
    paymentTypes: [PaymentType::BANK_TRANSFER],             // BT-81
    items: [new InvoiceItemCreateOptions(
        quantity: 8.0,
        unitPrice: Money::of('95.00'),
        unit: 'Stunde',                                     // BT-130 via the unit code
        title: 'Consulting',
        taxId: $taxId,                                      // BT-151, BT-118 to BT-121
    )],
));

try {
    $billomat->eInvoices->validate($invoice->id);
} catch (ValidationException $e) {
    // e.g. "Buyer electronic address details must not be empty." → set the client's email
    echo $e->getMessage();

    return;
}

$billomat->invoices->complete($invoice->id);

$xml = $billomat->eInvoices->xml($invoice->id);
file_put_contents($xml->filename, file_get_contents($xml->url));   // the link is valid for 20 minutes
```

## Methods

### `validate(int $invoiceId): void`

Asks Billomat whether a valid e-invoice can be built from the invoice; works on drafts. Billomat creates no document. If everything is fine, the method returns; otherwise it throws `ValidationException` (HTTP 422) whose message lists Billomat's findings.

### `validateRecurring(int $recurringId): void`

The same for a [recurring invoice](recurrings.md). An invalid supply-period formula made Billomat answer with HTTP 500 (`HttpException`) in the sandbox instead of a finding.

### `xml(int $invoiceId): EInvoiceDocument` / `zugferd(int $invoiceId): EInvoiceDocument`

The download link of the e-invoice of a **completed** invoice: `xml()` for the CII XML, `zugferd()` for the ZUGFeRD PDF (PDF/A-3 with the XML embedded). For a draft Billomat answers with 400 (`ValidationException`, "INVOICE must be completed"); for an unknown ID with 404 (`NotFoundException`).

`zugferd()` needs an invoice template that produces PDF/A; otherwise Billomat answers with 400 ("ZUGFeRD PDF requires PDF/A format").

### Credit notes

`$billomat->eCreditNotes` has the same `validate()`, `xml()` and `zugferd()` with the ID of the [credit note](credit-notes.md): `validate()` works on drafts, the other two need a completed credit note, and `zugferd()` needs a credit note template that produces PDF/A.

```php
$billomat->eCreditNotes->validate($creditNote->id);
$billomat->creditNotes->complete($creditNote->id);

$xml = $billomat->eCreditNotes->xml($creditNote->id);
```

Billomat creates the document on the first call and stores it, so it doesn't change afterwards. Once it is stored, `$billomat->creditNotes->email()` attaches the ZUGFeRD PDF instead of the normal PDF, or the XML if there is no ZUGFeRD PDF.

## Read model: `EInvoiceDocument`

`final readonly`.

| Property | Billomat field | Type | Notes |
|---|---|---|---|
| `elementId` | `element_id` | `int` | ID of the invoice or credit note |
| `type` | `type` | `?EInvoiceType` | `E_INVOICE` (`e-invoice`, XML) or `ZUGFERD` (`zugferd`); `null` for a value the SDK doesn't know |
| `filename` | `filename` | `string` | File name Billomat suggests, e.g. `Rechnung RE00694.xml` |
| `url` | `url` | `string` | Signed link to Billomat's file storage |
| `extra` | | `array<string, mixed>` | Fields the model doesn't know |

The link needs no API key and expires after 20 minutes (sandbox, December 2026); call the method again for a fresh one. Treat it like the document itself: don't log it.

## What goes into the e-invoice

Billomat fills the e-invoice from the invoice and the related master data. The table lists the business terms (BT) you can influence through the API; Billomat's [field availability page](https://support.aifinyo.de/hc/de/articles/32316934781468) has the complete list, including the terms it doesn't support (e.g. registration numbers BT-30/BT-47, document-level charges, attachments).

| BT | Business term | Where it comes from in the SDK |
|---|---|---|
| BT-1, BT-2, BT-9 | Number, issue date, due date | `Invoice::$invoiceNumber`, `date`, `dueDate`/`dueDays` |
| BT-3 | Type code | 380 invoice, 384 [correction invoice](invoices.md#correction-invoices) (`invoiceId`) |
| BT-10 | Buyer reference | Client `facturxIdentifier` (Leitweg-ID), otherwise the client number |
| BT-11, BT-12, BT-13 | Project, contract, purchase order reference | Invoice/recurring `projectReference`, `contractReference`, `facturxReference` |
| BT-20 | Payment terms | Only the cash discount (`discountRate`, `discountDays`) in the `#SKONTO#` format |
| BT-22 | Invoice note | `intro`, `note` |
| BT-25, BT-26 | Preceding invoice | The invoice referenced by `invoiceId` |
| BT-27 to BT-43 | Seller | Your own company (`$billomat->clients->getMyself()`): name, VAT ID, tax number, address, email, contact person, phone |
| BT-44 to BT-58 | Buyer | The client (or contact): name, `vatNumber` (reverse charge, intra-community supply), `email` (BT-49, required), address |
| BG-13, BG-15 | Delivery | `clientDeliveryAddressId` on invoices and recurring invoices, see [delivery addresses](client-delivery-addresses.md) |
| BT-72, BT-73, BT-74 | Delivery date / period | `supplyDateStart`, `supplyDateEnd` (recurring: `supplyDateStartFixed`/`…Formula`, `supplyDateEndFixed`/`…Formula`); without a date Billomat uses the invoice date |
| BT-81 to BT-86 | Payment means, account | `paymentTypes` (one is chosen, see below); own bank account or the invoice's `bankIban`, `bankSwift`, `bankAccountOwner` |
| BT-89 to BT-91 | Direct debit | Client `sepaMandate`, `bankIban`; settings `sepaCreditorId` |
| BT-92 to BT-98 | Document discount | `reduction`, split per VAT rate |
| BT-113 | Paid amount | Payments booked before the e-invoice was generated |
| BT-118 to BT-121 | VAT breakdown | The [tax rate](taxes.md): `vatCategoryCode`, `vatExemptionReasonText`, `vatExemptionReasonCode` |
| BT-129 to BT-131, BT-146 | Quantity, unit, line amount, net price | Item `quantity` (negative in corrections), `unit` via the [unit code](settings-units.md), `unitPrice` (never negative) |
| BT-136 to BT-140 | Line discount | Item `reduction` |
| BT-151, BT-152 | Item VAT category and rate | Item `taxId`; without it Billomat derives `S` (rate above 0 %) or `Z` (0 %) |
| BT-153 to BT-155 | Item name, description, seller's ID | Item `title`, `description`, the article number of `articleId` |

### Checklist before `complete()`

From Billomat's e-invoice guide:

- **Tax rates:** every tax rate an invoice uses needs a `vatCategoryCode`; every category except `S` and `Z` also needs `vatExemptionReasonText`. Without a category Billomat can't create the e-invoice.
- **Items:** send `taxId` on every item, so the category and exemption reason come from the tax rate.
- **Delivery/service date:** always required; use `supplyDateStart` (and `supplyDateEnd` for a period). Don't rely on a free-text date: Billomat only takes it over if the text is a valid date or period (since 9 December 2026).
- **Delivery address:** required for intra-community supplies (with country), otherwise only if it differs from the invoice address; it needs `city`, `zip` and `countryCode`.
- **Units:** set `uneceCode` on your own units (e.g. "licence"); known units are mapped automatically, all others go out as `C62` (piece).
- **Payment:** an e-invoice carries exactly one payment means. Billomat picks direct debit if it is selected and mandate reference, creditor ID and the client's IBAN are set; otherwise bank transfer if selected; otherwise the first selected payment type. The PDF still shows all of them. If direct debit is the only payment type and data is missing, there is no e-invoice.
- **Client:** an email address (BT-49) is required; for public authorities the Leitweg-ID (`facturxIdentifier`).

<!-- json-examples:start (generated by tools/generate-json-examples.php, run `composer docs:json`) -->
## JSON on the wire

Billomat's API documentation only shows XML. These are the JSON bodies the SDK sends and receives: requests as the SDK serializes them, responses recorded in the Billomat sandbox and anonymized ([contract fixtures](../../tests/Fixtures/Contract)). Billomat sends every value as a string; the read models cast them (see [Read models](../concepts/models.md)).

::: code-group
<<< @/../tests/Fixtures/Contract/e-invoices/get.json [GET /e-invoice/{id}/xml (response)]
<<< @/../tests/Fixtures/Contract/e-credit-notes/get.json [GET /e-credit-note/{id}/xml (response)]
:::
<!-- json-examples:end -->

## Pitfalls

- **E-invoice only after `complete()`.** `validate()` works on drafts; `xml()` and `zugferd()` only on completed invoices. Changes after `complete()` aren't possible, so validate first.
- **Recurring invoices** attach the e-invoice when their `action` is `RecurringAction::EMAIL_XML` or `EMAIL_ZUGFERD` (see [recurring invoices](recurrings.md#enums)). A free-text supply date can't go into the e-invoice; switch to fixed dates or formulas.
- **Correction invoices** are e-invoices of type 384 with positive amounts and a negative quantity; Billomat only creates them for corrections of e-invoices.
- **Credit notes** have their own endpoints: `$billomat->eCreditNotes`, not `eInvoices` with a credit note ID.
- **The sandbox may lack a PDF/A template**, so `zugferd()` fails there with 400 while `xml()` works.
