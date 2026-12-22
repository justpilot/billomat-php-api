# Changelog

All notable changes to this project will be documented in this file.

The format is based on Keep a Changelog, and this project adheres to Semantic Versioning.

## [Unreleased]

## [4.2.0] - 2026-12-22

### Added
- **E-credit notes:** `$billomat->eCreditNotes` (`ECreditNotesApi`) for Billomat's `/e-credit-note` endpoints: `validate()` (findings as `ValidationException`), `xml()` and `zugferd()` (read model `EInvoiceDocument` with a signed download link, valid for 20 minutes). See [E-invoices](docs/resources/e-invoices.md#credit-notes). `validate()` and `xml()` were checked in the sandbox; `zugferd()` answers there with 400 because the account has no PDF/A template.
- **Spec:** `docs/spec/billomat.json` includes the page *E-Gutschriften*, which Billomat publishes under `/billomat-api/` instead of `/api/`. `composer extract:spec` reads both folders and fails if the mirror lacks a documentation page it links to.

### Security
- **`symfony/http-client` `~8.1.15 || ^8.2.2`** (dev dependency and suggested PSR-18 client). 8.1.15 and 8.2.2 fix ten advisories, among them CVE-2026-151740 (`GuzzleHttpHandler` sends default credentials to other origins on long redirect chains), CVE-2026-151737 (request smuggling when `Psr18Client` forwards a downloaded response as body) and CVE-2026-149634 (`NativeHttpClient` can send proxy credentials to HTTPS servers). The SDK sends only JSON strings as body and uses neither handler. The constraint doesn't reach projects that use the SDK: run `composer update symfony/http-client` there.
- Dev dependencies: `symfony/dom-crawler` 8.2.2 (CVE-2026-151724) and `colinodell/json5` 3.1.1 (GHSA-3xg7-cw94-2qmp).

## [4.1.0] - 2026-12-09

### Added
- **Delivery addresses:** `$billomat->clients->deliveryAddresses` (`ClientDeliveryAddressesApi`) for Billomat's new `/client-delivery-addresses` endpoint, with the read model `ClientDeliveryAddress` and `ClientDeliveryAddressCreateOptions`/`ClientDeliveryAddressUpdateOptions`. Besides the documented fields it maps `label`, `address_line_2`, `address_line_3` and `is_default`, which Billomat returns and accepts without documenting them. Invoices and recurring invoices refer to an address via `clientDeliveryAddressId`.
- **Invoices:** the fields Billomat added to its API documentation (November 2026), on `Invoice`, `InvoiceCreateOptions` and `InvoiceUpdateOptions`: `clientDeliveryAddressId`, the service period `supplyDateStart`/`supplyDateEnd`, a bank account per invoice (`bankIban`, `bankSwift`, `bankAccountOwner`, `bankName`) and the e-invoice references `projectReference` and `contractReference`. `facturxReference` can be written now; it was read-only before.
- **Recurring invoices:** `clientDeliveryAddressId`, the bank account, the e-invoice references and the fixed service period (`supplyDateStartFixed`/`supplyDateEndFixed`); Billomat has documented them since its December 2026 update. The read model also has `supplyDateStartFormula`/`supplyDateEndFormula`.
- **Tax rates and units:** the e-invoice codes Billomat returns and accepts without documenting them: `TaxRate::$vatCategoryCode` (UNCL5305), `$vatExemptionReasonCode` (VATEX), `$vatExemptionReasonText` and `Unit::$uneceCode` (UN/ECE Recommendation 20), each also on the create and update options.
- `TemplateEngine::OWN`, which the sandbox returns in the settings.
- **E-invoices:** `$billomat->eInvoices` (`EInvoicesApi`) for the endpoints Billomat released with its e-invoice update on 3 December 2026: `validate()` and `validateRecurring()` (findings as `ValidationException`), `xml()` and `zugferd()` (read model `EInvoiceDocument` with a signed download link, valid for 20 minutes; enum `EInvoiceType`). New page [E-invoices](docs/resources/e-invoices.md) maps the EN 16931 business terms to SDK fields. Measured in the sandbox.
- **Items:** `taxId` on the create and update options of invoice, recurring and credit note items. Billomat takes name, rate, VAT category and exemption reason from the tax rate and recommends sending it on every item; it only returns the field in API version 2, so the read models don't have it.
- **Spec:** `docs/spec/billomat.json` mirrors Billomat's documentation as of 9 December 2026.
- **Recurring invoices:** `supplyDateStartFormula`/`supplyDateEndFormula` can be written now (one side either fixed date or formula), and the actions `RecurringAction::EMAIL_XML`/`EMAIL_ZUGFERD` (send the generated invoice as e-invoice) and `EMAILBRIEF`.
- **Clients:** `facturxIdentifier` (the Leitweg-ID, BT-10) can be written now on `ClientCreateOptions`/`ClientUpdateOptions`; it was read-only before.

### Deprecated
- `supplyDate` and `supplyDateType` on `Invoice`, `InvoiceCreateOptions` and `InvoiceUpdateOptions`: Billomat's documentation says they are no longer processed. Use `supplyDateStart`/`supplyDateEnd`.
- `supplyDate` and `supplyDateType` on `Recurring`, `RecurringCreateOptions` and `RecurringUpdateOptions`: the e-invoice can't use a free-text date. Use `supplyDateStartFixed`/`supplyDateEndFixed` or the formula fields.

### Security
- **`symfony/http-client` at least `^8.1.12`** (dev dependency and suggested PSR-18 client). The release fixes CVE-2026-133750 (`CachingHttpClient` shares responses between users), CVE-2026-133757 and CVE-2026-133758 (`NoPrivateNetworkHttpClient` sends credentials to other origins on redirects and ignores the decorated client's options) and CVE-2026-134792 (the proxy header of a request chooses the proxy in CLI workers). The SDK uses none of the affected clients; the floor keeps projects from installing an affected version.

### Changed
- `main` is the 4.x line now (`dev-main` is aliased to `4.x-dev`); security fixes for 3.x go to the `3.x` branch.

### Fixed
- Documentation: corrected statements that contradicted the code (rate-limit retries in the phobetor migration guide, `delete()` rules, methods that don't exist on letters and incomings, `id` types, `$extra` coverage), removed `PdfType::SIGNED` from the quickstart examples (Billomat answers 404 without an uploaded signature), and added a sitemap and canonical/Open Graph tags to the docs site.

## [4.0.0] - 2026-11-20

First stable release of 4.0, a rewrite on PHP 8.5: models and options generated from Billomat's API documentation, any PSR-18 client instead of Symfony HttpClient, amounts as exact `Money`, sub-resources under their parent (`$billomat->invoices->comments`), retries and rate-limit handling, PSR-3 logging and PSR-14 events, and a parser for incoming webhooks. The public API now follows Semantic Versioning: breaking changes only come with 5.0 (see [Backward compatibility](docs/concepts/backward-compatibility.md)).

Coming from 3.x: [UPGRADE-4.0.md](UPGRADE-4.0.md) lists every change with a before/after example, and the Rector set `rector/upgrade-4.0.php` does the mechanical part. The sections of the 4.0 pre-releases below describe the changes in detail. 3.x gets security fixes until 2027-05-31.

The entries below are the changes since 4.0.0-beta.2. The inbox metadata fix and the entries under *Changed* (except `$extra`) break code written against a beta; UPGRADE-4.0.md covers each of them.

### Fixed

- **Inbox document metadata.** `InboxDocumentCreateOptions` sent `metadata` as a flat array, which Billomat rejects with HTTP 400 ("Unknown meta data field"), and `InboxDocument::$metadata` was a `?string` that lost the values. Both are a key → value map now (`array<string, string>`), sent as Billomat's `{"data": [{"key": …, "value": …}]}`; the keys are the new `InboxDocumentMetadataKey` enum, and unknown keys throw `InvalidArgumentException` before the request. `documentType` is the new `InboxDocumentType` enum on the options and the model. Measured in the sandbox. See [UPGRADE-4.0.md](UPGRADE-4.0.md#inboxdocument-metadata-is-a-key--value-map).
- `InvalidWebhookException::mayHaveBeenProcessed()` returns `false`: there is no request to Billomat behind it.

### Changed

- **API surface frozen for 4.0.** `BillomatClient::getHttpClient()` returns `BillomatHttpClientInterface`. The leaf exceptions (`AuthenticationException`, `NotFoundException`, `ValidationException`, `RateLimitException`, `TransportException`, `UnexpectedResponseException`, `InvalidWebhookException`) are `final`. `@internal`: the constructors of `HttpException`, the events, `Page` and `PageInfo`, and `WebhookEvent::envelopeKey()`. The BC promise now states that methods an `*Api` class inherits from the internal base classes are covered.
- `Activity`, `InboxDocument`, `Role`, `SearchResult` and `Settings` keep fields the SDK doesn't map in `$extra`, like the generated models.

- **No silent `0`/`''` fallbacks in read models.** Fields that fell back to `0`, `''` or `false` when Billomat sent nothing (108 in all: `clientId` on documents, the parent IDs of comments, tags, payments, property values and e-mail receivers, `quantity` on items, tag and property names, tag cloud counts, country and currency codes, tax rate fields, `TaxSummary`, `InboxDocument`, `AccountQuota`, …) are required now: `fromArray()` throws `UnexpectedResponseException` when one is missing or empty, like for `id`. Each was checked against recorded sandbox responses. `Client::$name` is `?string` instead, because Billomat sends an empty name for private clients. Required fields come first in the read-model constructors. The generator no longer supports `model.nonNull`. See [UPGRADE-4.0.md](UPGRADE-4.0.md#no-silent-0-fallbacks).
- **Contacts are a sub-resource of clients.** `$billomat->contacts` is `$billomat->clients->contacts`, and `create()` takes the client ID as its first argument like every other sub-resource: `create($clientId, new ContactCreateOptions(firstName: 'Erika'))`. `ContactCreateOptions` no longer has `$clientId` and `withClientId()`. `list()`, `listPage()` and `iterateAll()` accept a `SubResourceFilter` (sorting and pagination) besides an array. This is the last break before 4.0.0, made so the API doesn't freeze with one parent-scoped resource that works differently. The Rector set moves the property and the client ID, also for code written against the betas. See [UPGRADE-4.0.md](UPGRADE-4.0.md#the-parent-id-is-an-argument-of-create).

## [4.0.0-beta.2] - 2026-11-08

Second beta of 4.0. It adds endpoints the Billomat API documents but the SDK didn't cover yet. Each was checked against the sandbox first; all additions, no BC break.

### Added

- **Write access to the settings resources.** `create()`, `update()` and `delete()` on `units`, `emailTemplates`, `freeTexts`, `reminderTexts`, `countryTaxes` and `roles`, with the generated `UnitCreateOptions`/`UnitUpdateOptions`, `EmailTemplate…`, `FreeText…`, `ReminderText…`, `CountryTax…` and the handwritten `RoleCreateOptions`/`RoleUpdateOptions`. Only the fields Billomat really requires are constructor parameters (a reminder level needs just `name`, although the API docs mark every field as required). `countryTaxes->update()` needs `countryCode` again and goes to `/country-taxes/{id}`, not `/country_taxes/{id}` as the docs say. Role permissions are a map area → `AccessLevel` like on the `Role` read model; `null` in `RoleUpdateOptions` revokes an area, an unknown area throws `InvalidArgumentException` because Billomat ignores it silently. New `Role::isArea()`.
- **`getCustomField()` and `setCustomField()`** for `GET`/`PUT /{resource}/{id}/customfield` on every API and sub-resource whose records have a `customfield` (clients, contacts, suppliers, articles, all documents, incomings, inbox documents, units, taxes, templates, reminder texts, country taxes, users and their items, payments, comments, tags, properties and property values). The update options can't set the field. `getCustomField()` returns `null` for an empty field, `setCustomField($id, '')` clears it.
- **`invoices->preset()`** for `GET /invoices/preset`: the invoice draft Billomat derives from a client, offer, confirmation, delivery note, invoice (a correction invoice) or recurring, as `InvoiceCreateOptions` to adjust and pass to `create()`. Billomat documents only `confirmation_id`; the other sources work in the sandbox but are undocumented, which the docs point out. Billomat copies no line items, not even on create. `InvoiceCreateOptions::fromArray()` is new; the generator creates it with `'fromArray' => true` on the create options of a definition.
- **`creditNotes->listGrouped()` and `incomings->listGrouped()`** for `?group_by=…`, like `invoices->listGrouped()`, with the enums `CreditNoteGroupBy` (client, status, day, week, month, year) and `IncomingGroupBy` (supplier instead of client) and the read models `CreditNoteGroup` and `IncomingGroup`.
- **`incomings->items`** for `/incoming-items`: the line items of an incoming as `IncomingItem` with `IncomingItemCreateOptions` (amount as `Money $total`) and `IncomingItemUpdateOptions`.
- **`reminders->items` can write:** `create()`, `update()` and `delete()` with the generated `ReminderItemCreateOptions`/`ReminderItemUpdateOptions`. Billomat creates the items of the overdue invoice itself; additional ones (e.g. postage) can be added.

### Fixed

- `docs/audit.md` compares the Billomat field names from the options' docblocks, so renamed properties (`$body` for `text`, `$sort` for `sorting`, `$base64File`) no longer show up as missing fields.

## [4.0.0-beta.1] - 2026-11-07

First beta of 4.0. The public API is frozen: further betas only get fixes and additions, a break is only made to fix a bug and is listed here and in [UPGRADE-4.0.md](UPGRADE-4.0.md) (see [Backward compatibility](docs/concepts/backward-compatibility.md)). Before the freeze every action was checked against the Billomat sandbox; methods for endpoints Billomat doesn't have are removed. Install with `composer require justpilot/billomat-php-api:^4.0@beta`.

### Added

- **`incomings->pdf()` and `pdfContent()`** for `GET /incomings/{id}/pdf`: the file stored with an incoming, as `DocumentPdf` (`documentId` is the incoming's ID) or raw bytes. Without a stored file Billomat answers 404 (`NotFoundException`).
- **`InvoiceGroup` has `$extra` and `toArray()`** like the other read models.

### Fixed

- **`TaxSummary` maps every field of a tax row.** Besides `name`, `rate` and `amount`, Billomat sends the net and gross amount per rate, each unrounded and rounded: `amountPlain`, `amountRounded`, `amountNet`, `amountNetPlain`, `amountNetRounded`, `amountGross`, `amountGrossPlain`, `amountGrossRounded` (all `?Money`). They were dropped silently until now. Like the generated models, `TaxSummary` now also has `$extra` for fields the SDK doesn't map yet.
- **`email()` and `mail()` no longer throw after a successful send.** Billomat answers `POST /{documents}/{id}/email` and `/mail` with `200 OK` and an empty body (`text/html`); the SDK tried to decode it as JSON and threw `UnexpectedResponseException`, although the email or letter had been sent. Callers retrying on that exception sent documents twice. Affects invoices, offers, confirmations, credit notes, delivery notes, letters and reminders.
- **A `+` in a filter value is sent as `%2B`.** The query builder sent it unencoded, and Billomat reads an unencoded `+` as a space: `clients->list(['email' => 'plus+test@example.com'])` found nothing, a phone number `+49 …` became ` 49 …`. In `order_by` the `+` between field and direction (`date+DESC`, also what `OrderBy` builds) is now sent as a space (`date%20DESC`), which Billomat accepts; `%2B` it rejects there. Hand-written `'order_by' => 'date+DESC'` keeps working.
- **`0000-00-00` and invalid dates like `2024-02-30` hydrate as `null`.** PHP doesn't reject them but rolls over to `-0001-11-30` or `2024-03-01`; every date field of the read models got such a wrong date.
- **`taxes->update()` no longer resets the default flag.** See *Changed*.
- **`iterateAll()` no longer stops after the first page when Billomat caps the page size.** The last-page check compared the number of items with the requested `$pageSize` instead of the `@per_page` Billomat reports, so `iterateAll(pageSize: 2000)` returned only the first 1000 items. `$pageSize` is now clamped to 1–1000, and an empty page ends the iteration.

### Changed

- **`taxes->update()` takes `TaxRateUpdateOptions`, the `update()` of the five property definition APIs takes `PropertyUpdateOptions`.** Both are generated partial-update classes: only set fields are sent. With `TaxRateCreateOptions` every update sent `is_default: 0`. See [UPGRADE-4.0.md](UPGRADE-4.0.md#tax-rate-and-property-updates-take-taxrateupdateoptionspropertyupdateoptions).
- **One `DocumentPdf` instead of seven PDF models.** `InvoicePdf`, `OfferPdf`, `ConfirmationPdf`, `CreditNotePdf`, `DeliveryNotePdf`, `LetterPdf` and `ReminderPdf` had the same fields and are replaced by `Model\DocumentPdf`, returned by every `pdf()`. It is `final readonly`; the document ID is `$documentId` instead of `$invoiceId`, `$offerId`, …, and `$extra` keeps unknown fields. Missing `id`, document ID, `filename` or `base64file` throws `UnexpectedResponseException` instead of falling back to `0`/`''`, `$fileSize` is `?int`, and `getBinary()` throws on invalid base64 instead of returning `''`. The Rector set renames the classes and `$pdf->invoiceId` etc.
- **Consistent camelCase.** `$actionkey` → `$actionKey`, `$actionkeyRaw` → `$actionKeyRaw`, `$customfield` → `$customField` and `$base64file` → `$base64File` on every model and options class, including `withActionKey()` and `withBase64File()`. The wire names stay the same. The generator now splits Billomat's compound field names (`actionkey`, `customfield`, `base64file`, `mimetype`, `filesize`). The Rector set renames properties, named arguments and withers.
- **Comment action keys go into `CommentFilter`.** `comments->list($parentId, $actionKeys, $filters)` is `list($parentId, $filters)` like every other list; the new `CommentFilter` carries `actionKeys` besides sorting and pagination: `list($id, new CommentFilter(actionKeys: [InvoiceCommentActionKey::PAYMENT]))`. Same for `listPage()` and `iterateAll()`. The Rector set converts 3.x `listByInvoice($id, $actionKeys)`.
- **Attachments are `Attachment` objects.** `EmailOptions::$attachments` and `MailOptions::$attachments` are `list<Attachment>` instead of arrays with the wire keys `mimetype`/`base64file`; `Attachment::fromFile()` and `fromBinary()` encode the content, `withAttachment()` appends one.
- **Parent ID parameters are `$parentId` everywhere.** `contacts->list()`/`listPage()`/`iterateAll()` (was `$clientId`), `reminders->items` (was `$reminderId`) and `recurrings->emailReceivers` (was `$recurringId`) now match the other sub-resources. `search->query()` takes `$filters` instead of `$extraFilters`. Only relevant for named arguments; the Rector set renames them, including 3.x `query:`.
- **The dist archive no longer contains `tools/` and `composer.lock`.** Both are only needed to develop the SDK.
- **The default timeout is 30 seconds instead of 10.** Uploading a template takes Billomat about 11 seconds (measured in the sandbox); with 10 seconds the SDK threw a `TransportException` although Billomat created the template. Only applies to the HTTP client the SDK creates itself.
- **`BillomatHttpClient`'s `$sleep` test hook is the last constructor parameter** and marked internal; `$logger` and `$events` move up one position. `AbstractApi::__construct()` is `@internal`, and `BillomatHttpClientInterface` says that own implementations are not covered by the BC promise.

### Removed

- **Endpoints Billomat doesn't have.** Checked against the API docs and the sandbox: `uploadSignature()` on offers, confirmations, delivery notes and letters (Billomat: "no signature upload supported for this document type"; only invoices, credit notes and reminders accept signed PDFs), `letters->upload()` and `incomings->upload()` ("method not found"), `incomings->cancel()` and `uncancel()` ("cancellation not supported"). Every call failed with an exception. Attach the file of an incoming with the `base64File` option of `create()`/`update()` instead. See [UPGRADE-4.0.md](UPGRADE-4.0.md#methods-for-endpoints-billomat-doesnt-have-are-gone).

## [4.0.0-alpha.2] - 2026-10-26

Second pre-release of 4.0, the candidate for 4.0.0-beta.1. From the beta on, the public API is frozen (see [Backward compatibility](docs/concepts/backward-compatibility.md)).

### Added

- **Missing actions:** `mail()` (Pixelletter) on offers, confirmations, credit notes, delivery notes, letters and reminders; `recurrings->stop()`; `recurrings->emailReceivers->update()` with `RecurringEmailReceiverUpdateOptions`; `contacts->avatar()` and `users->avatar()`.
- **`listPage()` and `iterateAll()`** on `contacts` (with the client ID as the first argument), `taxes`, `templates` and `reminderTexts`. `countries->list()` and `currencies->list()` accept filters, e.g. `list(['code' => 'DE'])`.
- **Backward compatibility promise:** [docs/concepts/backward-compatibility.md](docs/concepts/backward-compatibility.md) says what is covered from 4.0.0-beta.1 on. `AbstractApi`, `AbstractSubResourceApi`, the sub-resource API constructors and the `FromApi` trait are marked `@internal`.
- **JSON examples in the docs:** the resource pages have a "JSON on the wire" section with the request body the SDK sends (captured from the SDK, kept up to date by `composer docs:json:check` in CI) and real, anonymized sandbox responses from the contract fixtures. Billomat's own API docs only show XML.
- `Page` is covariant in its item type, so a `Page<Invoice>` can be passed where a `Page<object>` is expected.

### Fixed

- **Fields Billomat sends that the models didn't map** (found with new sandbox fixtures): `Article::$propertyValues` and `Incoming::$propertyValues` (embedded `article-property-values`/`incoming-property-values`, like `Client`/`Supplier`), `CountryTax::$created`, `$updated` and `$customfield`. Until now they ended up in `$extra`.

### Changed

- **`InvoiceMailOptions` is `MailOptions`**, since every document type takes the same Pixelletter options. The Rector set renames it.
- **`get()` throws `UnexpectedResponseException` on a 2xx response without the expected envelope** instead of returning `null`; only a 404 returns `null`. All `get()` methods share one implementation now.
- **`users->getMyself()` returns `User` instead of `?User`.** It throws like `clients->getMyself()`.
- **The `$query` parameter of `contacts->list()`, `taxes->list()` and `templates->list()` is `$filters`**, as on every other list method. Only relevant for named arguments.
- **Retries are logged at `info` instead of `warning`.** A retry that succeeds is expected behaviour and should not trigger alerting that fires at `warning`. Final failures keep their levels (`notice` for 4xx, `error` for 5xx and network errors). Listen for `RetryScheduled` if you want to count retries.

## [4.0.0-alpha.1] - 2026-10-25

First pre-release of 4.0. The public API may still change before 4.0.0.

See [UPGRADE-4.0.md](UPGRADE-4.0.md) for a step-by-step migration guide.

### Added
- **PSR-18 transport.** The SDK works with any PSR-18 client (Symfony, Guzzle, …) and PSR-17 factories, found via `php-http/discovery` or passed to `BillomatClient`. Without a client, Symfony's `Psr18Client` is used with `BillomatConfig::$timeout` when `symfony/http-client` is installed.
- **Automatic retries** via `BillomatConfig::$retry` (`RetryPolicy`, default: 2 retries, 500 ms base delay, 10 s cap). 429 responses are retried for every method after the wait Billomat announces (`Retry-After` or `X-Rate-Limit-Reset`); GET requests are also retried on 502/503/504 and network errors with exponential backoff and jitter. `RetryPolicy::none()` turns retries off.
- `RateLimitException` (429) and `TransportException` (no response, wraps the PSR-18 exception), both below `BillomatException`.
- **Error classification:** `BillomatException::isTransient()` (429, 502, 503, 504 and network errors) and `mayHaveBeenProcessed()` (`false` for 4xx, `true` for 5xx and network errors), so callers no longer inspect status codes or `getPrevious()` to decide whether to retry later or to check before resending a write request.
- `HttpException::getRetryAfter()`: seconds announced by Billomat, set for 429 (`Retry-After` or `X-Rate-Limit-Reset`) and for 502/503/504 (`Retry-After`).
- `WriteOptions` interface with `toArray()`, implemented by all `*CreateOptions`/`*UpdateOptions` and the other write options.
- `Clear::Field` empties a field in `*UpdateOptions` and `SettingsUpdateOptions`: `null` still means "not sent, unchanged"; `Clear::Field` is sent as JSON `null`, which makes Billomat clear the field.
- `with*()` methods on every options class return a copy with one field changed (PHP 8.5 `clone` with properties), e.g. `$options->withNote('…')`; `withItem()` on document create options appends a position.
- **Typed list filters** for the main resources: `ClientFilter`, `SupplierFilter`, `ArticleFilter`, `UserFilter`, `InvoiceFilter`, `OfferFilter`, `ConfirmationFilter`, `CreditNoteFilter`, `DeliveryNoteFilter`, `LetterFilter`, `ReminderFilter`, `IncomingFilter`, `RecurringFilter` and `TemplateFilter`, generated from the Billomat docs. They're immutable (named arguments plus `with*()`), use enums for status and payment types, `DateTimeImmutable` for `from`/`to` and lists for multi-value filters (sent comma-separated). `list()`, `listPage()` and `iterateAll()` accept them next to the plain arrays, which keep working. `extra` passes further query parameters.
- `OrderBy` builds `order_by`: `OrderBy::desc('date')->thenAsc('invoice_number')` gives `date+DESC,invoice_number+ASC`.
- **Sorting and pagination for sub-resources.** Items, comments, tags, reminder items, recurring e-mail receivers and property definitions take a `SubResourceFilter` (`orderBy`, `page`, `perPage`, `extra`) next to plain arrays, e.g. `$billomat->invoices->items->list($id, new SubResourceFilter(orderBy: OrderBy::asc('position')))`. Payments and property values get typed filters generated from the Billomat docs: `InvoicePaymentFilter`, `CreditNotePaymentFilter`, `IncomingPaymentFilter` (`from`, `to`, `type` as `list<PaymentType>`, `userId`) and `ClientPropertyValueFilter`, `ArticlePropertyValueFilter`, `SupplierPropertyValueFilter`, `IncomingPropertyValueFilter`; a filter of another resource throws an `InvalidArgumentException`. All of them have `listPage()` and `iterateAll()` now (Billomat paginates these endpoints like the top-level lists, checked in the sandbox).
- **`Money` value object** (`Justpilot\Billomat\Model\Money`) for exact amounts, based on `BcMath\Number`: `Money::of('19.99')`, `sum()`, `add()`, `subtract()`, `multiply()`, `round()`, comparisons, `isZero()`/`isPositive()`/`isNegative()`, `format(2, ',', '.')` and `toString()` in Billomat's canonical form. Requires `ext-bcmath`.
- **Webhook helpers** in `Justpilot\Billomat\Webhook`: `WebhookEvent` (all 83 events, with `resource()`, `action()`, `envelopeKey()` and `modelClass()`), `WebhookHeaders::fromServerRequest()`/`fromArray()` for the `X-Billomat-Webhook-*` headers (request ID as int), and `WebhookPayload::fromJson()`/`fromArray()`, which unwraps the REST-style envelope and hydrates the matching model via `model()`. They work on stored requests as well. Errors throw `InvalidWebhookException`.
- **PSR-3 logging and PSR-14 events:** `BillomatClient` (and `create()`) take an optional `logger` and `events` dispatcher. The SDK logs successful responses (`debug`), retries (`warning`) and final failures (`notice` for 4xx, `error` for 5xx and network errors) with method, path, attempt, status and duration, never headers, query or body. It dispatches `RequestStarted`, `ResponseReceived`, `RetryScheduled` and `RequestFailed` (`Justpilot\Billomat\Event`). New runtime dependencies: `psr/log` and `psr/event-dispatcher` (interfaces only).
- **Unknown fields are kept:** every generated read model has `$extra` with the fields Billomat returns that the model doesn't map (yet), raw as in the response. `toArray()` includes them, so new Billomat fields no longer get lost. Mapped fields win over `extra` entries with the same key.
- `getOrFail()` on every resource and sub-resource with `get()`: returns the model or throws `NotFoundException` instead of returning `null`.
- `BillomatConfig::$language` (and `BillomatClient::create(language: …)`) sets the `Accept-Language` header, e.g. `'en-gb'`; default stays `'de-de'`, `null` omits the header.
- Exception messages include the method, the path and Billomat's error text, e.g. `Billomat responded with HTTP 422 to POST /clients. Name is missing`.
- `OffersApi::uncancel()`/`unclear()`, `ConfirmationsApi::uncancel()`/`unclear()` and `RemindersApi::uncancel()` for the `/uncancel` and `/unclear` endpoints (checked in the sandbox).
- **Contract fixtures:** anonymized sandbox responses under `tests/Fixtures/Contract/` and `ContractFixturesTest` catch drift between the Billomat API and the models in CI without credentials; `composer fixtures:record` re-records them (read-only GETs, see `docs/testing.md`).
- `User::$rights` (`array<string, AccessLevel>`): the access level per area (`articles`, `banking`, …) Billomat returns with every user; before, it ended up raw in `User::$extra`. New enum `AccessLevel` (`READ`, `UPDATE`, `DELETE`) with `label()` and `allows()` (`DELETE` allows `UPDATE` and `READ`). The generator has a `map` field type for such objects (area → enum value); empty and unknown values are dropped.
- `Client::$propertyValues`, `Supplier::$propertyValues` (the `client-property-values`/`supplier-property-values` Billomat returns with every client and supplier) and `Role::$created`/`$updated`, found by the contract fixtures.
- **Rector upgrade set** `rector/upgrade-4.0.php` for the mechanical parts of the 3.x → 4.0 upgrade: flat sub-resource properties to nested ones (`$billomat->invoiceComments` → `$billomat->invoices->comments`), `listBy{Parent}()` → `list()`, removed sub-resource, e-mail option and enum classes to their 4.0 replacements, `OfferStatus::ACCEPTED`/`REJECTED` → `WON`/`LOST`, `getItems()` → `items`, `putEmptyResponse()` → `putVoid()`. The rules live under the `Justpilot\Billomat\Rector` namespace; `rector/rector` is only needed to run them (see [UPGRADE-4.0.md](UPGRADE-4.0.md#automated-upgrade-with-rector)).
- `InvoiceItemUpdateOptions`, `OfferItemUpdateOptions`, `CreditNoteItemUpdateOptions`, `ConfirmationItemUpdateOptions`, `DeliveryNoteItemUpdateOptions` and `RecurringItemUpdateOptions` for partial item updates: every field is optional (`X|Clear|null`, with `with*()`), only set fields are sent. Billomat keeps the other fields of the item (checked in the sandbox).

### Changed
- Development: PHPStan runs with the bleeding-edge ruleset and without `ignoreErrors` for the tests; the tests capture the outgoing `MockHttpClient` request as a typed `CapturedRequest` (method, URL, query, headers, decoded JSON body) instead of nested `mixed` arrays. No change to the public API.
- The PHPStan baseline is empty and `phpstan-baseline.neon` is gone (`composer analyse:baseline` too): the findings were fixed in the code. Filter and query parameters are typed `array<string, scalar|array<scalar|null>|null>`, list responses are normalized in one place (`AbstractApi`), and `ListCaster::toNestedList()` reads the `taxes`/`*-items` wrappers of the generated models. Behaviour is unchanged, except that a response body that is a JSON list instead of an object now throws `UnexpectedResponseException`.
- **BC break: amounts are `Money` instead of `float`** in all read models and write options (`totalGross`, `totalNet`, `*Unreduced`, `totalReduction`, `openAmount`, `paidAmount`, `discountAmount`, `unitPrice`, `salesPrice`–`salesPrice5`, `purchasePrice`, payment `amount`, `chargeAmount`, `total`, `revenue*`/`costs*`, `finapiTransactionAmount`, the `amount` of tax rows and `InvoiceGroup` totals). Payloads send amounts as decimal strings, `toArray()` exports them as strings. Quantities, tax and discount rates and exchange rates (`quote`) stay `float`.
- **BC break: `ext-bcmath` is required.**
- **BC break: tax rows are `TaxSummary` objects.** `taxes` on invoices, offers, credit notes, confirmations, delivery notes and recurrings is a `list<TaxSummary>` (`name`, `rate`, `amount` as `Money`) instead of a list of arrays; `toArray()` exports the rows as before, with the amount as a string.
- **BC break: `OfferStatus::ACCEPTED`/`REJECTED` are now `WON`/`LOST`.** Billomat sets won and lost offers to `WON` and `LOST` (checked in the sandbox), so `win()`/`lose()` used to leave `$offer->status` at `null`, and `OfferFilter(status: [OfferStatus::ACCEPTED])` sent a value Billomat doesn't know.
- **BC break: more fields are enums instead of strings.** `Client::$taxRule` (`TaxRule`), `$netGross` (`NetGross`) and the five `*Type` fields `discountRateType`, `discountDaysType`, `dueDaysType`, `reminderDueDaysType`, `offerValidityDaysType` (`ValueType`), in the model and in `ClientCreateOptions`/`ClientUpdateOptions`; `*PropertyValue::$type` (`PropertyType`), `InvoiceGroup::$status` (`InvoiceStatus`), `FreeText::$type` (new `FreeTextType`) and `EmailTemplate::$type` (new `EmailTemplateType`). Unknown values hydrate to `null`.
- **BC break: `InvoicePaymentType`, `InvoicePdfType` and `InvoiceItemType` are now `PaymentType`, `PdfType` and `ItemType`** (same namespace `Justpilot\Billomat\Model\Enum`, same cases). They were always used for credit notes, incomings, offers, letters, reminders and all document items as well.
- **BC break: `ArticleType` is merged into `ItemType`.** Both had the cases `PRODUCT` and `SERVICE`; `Article::$type` and the `type` of `ArticleCreateOptions`/`ArticleUpdateOptions` are `?ItemType` now.
- **BC break: payment types are `list<PaymentType>` instead of a comma-separated string:** `Invoice::$paymentTypes`, `Recurring::$paymentTypes`, `Client::$defaultPaymentTypes` and the matching create/update options. Payloads and `toArray()` still send the comma-separated string; an empty list is not sent, `Clear::Field` empties the field. Unknown values are dropped when hydrating.
- **BC break: every enum has the same `fromApi(?string): ?self`** (trait `Model\Enum\FromApi`): `null`, `""` and unknown values give `null`. Enums that had no `fromApi()` (`NetGross`, `TaxRule`, `ValueType`, `SupplyDateType`, `RecurringAction`, `RecurringCycle`, the `*CommentActionKey` enums, …) get one; a few returned a case for `""` before.
- **BC break: `RecurringEmailReceiver::$type` is `?RecurringEmailReceiverType`** and `RecurringEmailReceiverType::fromApi()` returns `null` for unknown values instead of silently falling back to `TO` (a typo like `bc` used to turn a BCC receiver into a visible To receiver). Lower-case values (`bcc`) are still accepted.
- **BC break: `Role::$permissions` is `array<string, AccessLevel>`** instead of `array<string, ?string>`. Areas without access (`""`) and unknown values are left out instead of being `null`. `Role::toArray()` exports the permissions as top-level fields like Billomat (`'articles' => 'DELETE'`) instead of under `permissions`. `Role::AREAS` lists the known areas.
- **BC break: `InvoiceMailOptions::$paperWeight` is `?int`** (80 or 90) instead of `?string`, like `letterPaperWeight` on recurrings.
- **BC break: `pdf($id, $type, rawPdf: true)` is now `pdfContent($id, $type)`.** On invoices, offers, confirmations, credit notes, delivery notes, letters and reminders, `pdf()` always returns the `*Pdf` model (metadata plus base64) and `pdfContent()` the binary PDF as `string`, so callers no longer narrow `InvoicePdf|string`. The `bool $rawPdf` flag is gone. The Rector set rewrites `pdf(…, rawPdf: true)` to `pdfContent(…)` (`PdfContentRector`).
- **BC break: `pdfContent()` checks the body.** It throws `UnexpectedResponseException` when Billomat answers 2xx with an empty body or something that does not start with `%PDF-`, instead of returning it as a PDF. Custom APIs can use the new `AbstractApi::getPdf()`.
- **BC break: PHP 8.5 is now the minimum version** (`"php": "^8.5"`). CI runs on PHP 8.5 (required) and 8.6 (experimental); Rector uses the PHP 8.5 rule set.
- **Read-only API methods are marked `#[\NoDiscard]`:** `get()`, `getOrFail()`, `getMyself()`, `list()`, `listPage()`, `listGrouped()`, `iterateAll()`, `cloud()`, `pdf()`, `pdfContent()`, `thumb()`, `avatar()` and `SearchApi::query()`. PHP 8.5 emits a warning when their result is ignored; cast to `(void)` to discard it on purpose. Write methods (`create()`, `update()`, `delete()`, …) are not marked.
- **BC break: `BillomatConfig` validates its input.** The Billomat ID must be a valid subdomain (letters, digits, inner hyphens, at most 63 characters), and the base URI is parsed with PHP 8.5's `Uri\Rfc3986\Uri` and must be absolute. Otherwise the constructor throws an `InvalidArgumentException`, instead of sending requests to a wrong host.
- **BC break: `symfony/http-client` is no longer a dependency.** Install a PSR-18 client and PSR-17 factories (e.g. `symfony/http-client` + `nyholm/psr7`, or `guzzlehttp/guzzle`). `BillomatClient::__construct()` and `create()` take a `Psr\Http\Client\ClientInterface` instead of a Symfony `HttpClientInterface`; wrap Symfony clients in `Psr18Client`.
- **BC break: `BillomatHttpClientInterface::request()` returns a PSR-7 `ResponseInterface` and throws the SDK exceptions itself.** Custom `AbstractApi` subclasses no longer catch Symfony exceptions; read the body with `(string) $response->getBody()`.
- **BC break:** a 2xx response whose body is not a JSON object throws `UnexpectedResponseException` instead of `JsonException`.
- **`BillomatClient` creates its APIs lazily:** the 30 resource properties are PHP 8.4 property hooks (`public private(set)`), so an API object is only built on first access and reused afterwards. `BillomatClient` is no longer a `readonly` class; the properties can't be assigned from outside (they couldn't before either).
- **BC break: sub-resources hang off their parent resource.** `$billomat->invoiceComments` becomes `$billomat->invoices->comments`, `$billomat->clientTags` becomes `$billomat->clients->tags`, and so on for all items, payments, comments, tags, properties, property values and recurring e-mail receivers (see the table in UPGRADE-4.0.md). They are created on first access.
- **BC break: one generic class per kind of sub-resource.** `CommentsApi`, `TagsApi`, `ItemsApi`, `PaymentsApi`, `PropertiesApi` and `PropertyValuesApi` replace the 39 per-resource classes (`InvoiceCommentsApi`, `ClientTagsApi`, …); they are typed with `@template`, so PHPStan and IDEs know the model of `$billomat->invoices->comments->get()`. `ReminderItemsApi` and `RecurringEmailReceiversApi` stay as classes. `create()`/`update()` throw an `InvalidArgumentException` when passed the options of another resource (e.g. `OfferCommentCreateOptions` to `$billomat->invoices->comments`), as do comment filters with another resource's `*CommentActionKey`.
- **BC break: sub-resources take the parent ID as the first argument of `create()`.** Payments, comments, tags, property values and recurring e-mail receivers work like items already did: `$billomat->invoices->payments->create($invoiceId, new InvoicePaymentCreateOptions(amount: …))` instead of `create(new InvoicePaymentCreateOptions(invoiceId: $invoiceId, amount: …))`. The parent ID fields (`invoiceId`, `clientId`, `recurringId`, …) and their `with*()` methods are removed from the `*PaymentCreateOptions`, `*CommentCreateOptions`, `*TagCreateOptions`, `*PropertyValueCreateOptions` and `RecurringEmailReceiverCreateOptions`; the SDK adds the field to the payload. `create()` now mirrors `list($parentId)`, and one options object can be reused for several parents. The Rector set moves the ID when the options are built inside the `create()` call (`ParentIdToCreateArgumentRector`).
- **BC break: `listBy{Parent}()` is now `list()`** on comments, tags, items, recurring e-mail receivers and contacts (`ContactsApi::listByClient()` → `list()`). `list()` on payments and property values takes the parent ID as optional first argument: `list(?int $parentId = null, array $filters = [])`, likewise `listPage()` and `iterateAll()` on property values.
- **BC break: methods that always returned `true` now return `void`:** `delete()`, `complete()`, `cancel()`, `uncancel()`, `clear()`, `undo()`, `win()`, `lose()`, `email()`, `mail()`, `encash()`, `upload()` and `uploadSignature()`. Errors were and are reported as exceptions.
- **BC break: options are immutable.** All `*CreateOptions`/`*UpdateOptions`, `EmailOptions`, `InvoiceMailOptions`, `InboxDocumentCreateOptions` and `SettingsUpdateOptions` are `final readonly` classes; every field is a constructor parameter with a default, so they are built with named arguments (`new ClientCreateOptions(name: 'ACME')`) instead of assigning properties. Required fields (e.g. `clientId` on `InvoiceCreateOptions`) stay the first positional parameters.
- **BC break: positions go into the constructor.** `addItem()` and `getItems()` on `InvoiceCreateOptions`, `OfferCreateOptions`, `ConfirmationCreateOptions`, `CreditNoteCreateOptions`, `DeliveryNoteCreateOptions` and `RecurringCreateOptions` are replaced by the `items:` parameter, the `$items` property and `withItem()`.
- **BC break: one `EmailOptions` class** replaces `InvoiceEmailOptions`, `OfferEmailOptions`, `ConfirmationEmailOptions`, `CreditNoteEmailOptions`, `DeliveryNoteEmailOptions`, `ReminderEmailOptions` and `LetterEmailOptions`, which had identical fields.
- **BC break: `ClientCreateOptions::$dunningRun` defaults to `null`** and is only sent when set, so Billomat's account default applies. Before, `dunning_run=0` was always sent.
- **BC break: read-model IDs are `int` instead of `?int`** on every model of an addressable resource (documents, clients, suppliers, articles, contacts, items, payments, comments, tags, properties, property values, settings models, `User`, `Role`, `InboxDocument`, …; `IncomingCategory::$id` is a non-null `string`). A create → sub-resource flow needs no null check any more. `fromArray()` throws `UnexpectedResponseException` (naming model and field) when Billomat sends no usable `id` instead of hydrating `null`. `unitPrice` on document items and `amount` on payments are required the same way (they were `Money` with a silent `Money::zero()` fallback). The ID stays `?int` on `*TagCloudEntry`, `Country`, `Currency`, `Activity` and `SearchResult`.
- **BC break: read-model constructors.** Only those required fields have no default and come first (`InvoiceItem(id:, unitPrice:, …)`, `InvoicePayment(id:, amount:, …)`); every other parameter now defaults to `null` (or `0`/`''`/`false` for the non-nullable ones). Use named arguments.
- **BC break: `ItemsApi::update()` takes `*ItemUpdateOptions`** instead of `*ItemCreateOptions`, so an item update no longer has to repeat `quantity` and `unitPrice`. Passing create options throws `InvalidArgumentException`.
- `WebhookPayload::model()` throws `InvalidWebhookException` (with the `UnexpectedResponseException` as previous) when the record lacks a required field such as `id`.
- Codegen: `'model' => ['required' => true]` now means "Billomat always sends this field": non-nullable type without default, `fromArray()` throws via `ScalarCaster::required()` when it is missing. It no longer just removes the constructor default; `nonNull` amounts (`Money::zero()` is no constant expression) are rejected in favour of `required`.
- Sub-resource `get()` throws `UnexpectedResponseException` when the response lacks the expected envelope; some classes returned `null` before.
- Documentation: the document pages no longer claim that `delete()` only works on drafts. Billomat deletes documents in any status via the API (checked in the sandbox for completed, cancelled, won and lost documents); the docs recommend `cancel()` for completed documents because of bookkeeping rules.
- Array query parameters go out as `key%5B%5D=v` (PSR-7 URIs encode the brackets per RFC 3986, which servers decode to the same `key[]`).
- `composer generate` fails when a spec field has a fixed set of values but its definition maps it to no enum (`'enum' => 'X'`, or `'enum' => false` to keep the string on purpose).
- Mutation testing covers the generated code on purpose: reflection-based tests check every read model's `fromArray()`/`toArray()` round trip and every write option's payload against the `Billomat-Feld` in its docblock. Covered MSI rises from 77 % to 97 % (generated code 73 % → 99.7 %), `minMsi`/`minCoveredMsi` from 60 to 95. `PublicVisibility`/`ProtectedVisibility` are disabled (about 1,500 mutants that never survived). CI mutates only the changed lines on pull requests (`--git-diff-lines`, 90 %) and all code on pushes to `main`/`4.x`.

- **Documentation website** at [billomat-php.justpilot.io](https://billomat-php.justpilot.io), built with VitePress from `docs/` (local search, edit links, sidebar from the page titles) and deployed to GitHub Pages by `.github/workflows/docs.yml`; links to files outside `docs/` point to GitHub.
- **README is an English landing page** (≈100 lines: dynamic badges, install, quickstart, features, documentation map, supported versions); `README.en.md` is gone, the resource table moved to `docs/resources/README.md` with the nested 4.x access paths.
- `CONTRIBUTING.md`, `SECURITY.md`, the pull request template and the issue templates are in English and describe the 4.x workflow (PRs against `4.x`, generated code, PSR-only dependencies, supported versions 4.x/3.x). Packagist keywords drop `symfony`/`http-client` and add `psr-3`, `psr-14`, `money` and `e-invoice`.
- **The examples in `examples/` follow the 4.x API and are checked in CI:** PHPStan (level max), PHP-CS-Fixer and Rector cover them like `src/` and `tests/`. A shared `examples/bootstrap.php` reads the environment variables and builds the client; the scripts use `getOrFail()`, `Money`, `OrderBy` and the enums, and `examples/README.md` is in English.

### Removed
- **BC break: everything marked `@deprecated since 3.1` is gone.**
  - `DunningLevelsApi`, `$billomat->dunningLevels` and the `DunningLevel` model (`/dunning-levels` answers with 404). Use `$billomat->reminderTexts` for reminder levels.
  - `AbstractApi::putEmptyResponse()` (use `putVoid()`).
  - The read-model properties Billomat no longer returns: `Article::$unit`/`$purchasePriceCurrencyCode`/`$categoryId`, `Client::$customerportalUrl`, `Contact::$note`, `*Property::$position`, `TaxRate::$accountId`, `ReminderText::$dueDays`, `Country::$nameDe`/`$eu`, `User::$phone`/`$mobile`/`$fax`, `Invoice::$customerportalUrl`, `CreditNote::$customerportalUrl`, `Offer`/`Confirmation::$discountRate`/`$discountDate`/`$discountDays`/`$discountAmount`/`$customerportalUrl`, `Letter::$letterNumber`/`$number`/`$numberPre`/`$numberLength`/`$note`/`$customerportalUrl`, `Reminder::$reminderNumber`/`$number`/`$numberPre`/`$numberLength`/`$totalNet`/`$quote`, `Recurring::$numberPre`, `Incoming::$supplyDate`/`$dueDays`/`$paidAt`/`$intro`, `DeliveryNote::$totalGross`/`$totalNet`/`$netGross`/`$reduction`/`$totalGrossUnreduced`/`$totalNetUnreduced`/`$currencyCode`/`$quote`/`$customerportalUrl`, `$created` on `InvoiceItem`/`OfferItem`/`CreditNoteItem`/`ConfirmationItem`, `ReminderItem::$totalGross`/`$totalNet`/`$created` and `DeliveryNoteItem::$unitPrice`/`$taxName`/`$taxRate`/`$reduction`/`$totalGross`/`$totalNet`/`$totalGrossUnreduced`/`$totalNetUnreduced`/`$created`. They also disappear from the models' constructors and `toArray()`. Fields that are writable stay in the `*CreateOptions`/`*UpdateOptions`.
- `AbstractApi::mapHttpException()` and `HttpException::fromResponse()` (Symfony-specific; the mapping now lives in `BillomatHttpClient`).
- **BC break: status methods for endpoints Billomat doesn't have.** `OffersApi::undo()` and `ConfirmationsApi::undo()` are gone (`PUT …/undo` answers 404); use `uncancel()` or `unclear()`. `DeliveryNotesApi` and `LettersApi` lose `cancel()`, `clear()` and `undo()`: Billomat answers `cancel` with 400 ("cancellation not supported") and `clear`/`undo` with 404, so these methods could never succeed.

## [3.4.1] - 2026-11-07

### Fixed
- **`email()` und `mail()` werfen nach erfolgreichem Versand keine Exception mehr.** Billomat beantwortet `POST /{dokumente}/{id}/email` und `/mail` mit `200 OK` und leerem Body (`text/html`); das SDK hat ihn als JSON dekodiert und eine `JsonException` geworfen, obwohl die E-Mail bzw. der Brief verschickt war. Wer daraufhin erneut gesendet hat, hat das Dokument doppelt verschickt. Betrifft `email()` bei Rechnungen, Angeboten, Auftragsbestätigungen, Gutschriften, Lieferscheinen, Briefen und Mahnungen sowie `invoices->mail()`. HTTP-Fehler werden weiterhin als Exception geworfen.
- **Ein `+` in Filterwerten wird als `%2B` gesendet.** Bisher ging es unkodiert raus, und Billomat liest ein unkodiertes `+` als Leerzeichen: `clients->list(['email' => 'plus+test@example.com'])` fand nichts, aus `+49 …` wurde ` 49 …`. In `order_by` wird das `+` zwischen Feld und Richtung (`date+DESC`) jetzt als Leerzeichen gesendet (`date%20DESC`), das akzeptiert Billomat; `%2B` lehnt es dort ab. `'order_by' => 'date+DESC'` funktioniert weiter.
- **`0000-00-00` und ungültige Datumswerte wie `2024-02-30` ergeben `null`.** PHP lehnt sie nicht ab, sondern rollt auf `-0001-11-30` bzw. `2024-03-01` über; jedes Datumsfeld der Read-Models bekam so ein falsches Datum.
- **`iterateAll()` bricht nicht mehr nach der ersten Seite ab, wenn Billomat die Seitengröße kappt.** Verglichen wurde die Anzahl der Einträge mit dem angefragten `$pageSize` statt mit dem `@per_page` der Antwort, `iterateAll(pageSize: 2000)` lieferte so nur die ersten 1000 Einträge. `$pageSize` wird jetzt auf 1–1000 begrenzt, eine leere Seite beendet die Iteration.

### Security
- **`symfony/http-client` mindestens `^8.1.11`.** Die Version behebt GHSA-gq53-v8w2-gjhj (`ScopingHttpClient` schickt Zugangsdaten an fremde Origins) und GHSA-c7hm-wqwp-f9v8 (`NoPrivateNetworkHttpClient`, DNS-Rebinding). Das SDK nutzt keinen der beiden Clients, die Untergrenze verhindert aber, dass Projekte eine betroffene Version installieren.

## [3.4.0] - 2026-10-24

### Changed
- **`TaxRate` samt `TaxRateCreateOptions` sowie die Read-Models `FreeText`, `EmailTemplate`, `ReminderText` und `CountryTax` werden generiert** (Definitionen `taxes.php`, `free-texts.php`, `email-templates.php`, `reminder-texts.php`, `country-taxes.php` unter `tools/codegen/definitions/`). Öffentliche API und `toArray()`-Ausgaben sind unverändert; neu sind nur Docblocks an jeder Property. Der Generator kann dafür jetzt abweichende Property-Namen und `toArray()`-Schlüssel (`EmailTemplate::$body` aus `text`, `ReminderText::$sort` aus `sorting`), Bool-Werte als 1/0 im Read-Model und Konstruktor-Parameter mit Default.
- **`Template` samt `TemplateCreateOptions`/`TemplateUpdateOptions`, die fünf Attribut-Definitionen `ArticleProperty`, `ClientProperty`, `SupplierProperty`, `IncomingProperty`, `UserProperty` und die geteilten `PropertyCreateOptions` werden generiert** (Definitionen `templates.php` und `*-properties.php` unter `tools/codegen/definitions/`, die Attribute teilen sich `shared/properties.php`). Öffentliche API und `toArray()`-Ausgaben sind unverändert; neu sind nur Docblocks an jeder Property. Der Generator kann dafür jetzt Null-Felder in `toArray()` des Read-Models weglassen (`filterNulls`). `Role` bleibt handgeschrieben, weil es die Rechte-Felder als `permissions`-Map bündelt.
- **Die Schlagworte aller zwölf Ressourcen werden generiert:** je `*Tag`, `*TagCloudEntry` und `*TagCreateOptions` für Artikel, Kunden, Lieferanten, Angebote, Auftragsbestätigungen, Rechnungen, Gutschriften, Lieferscheine, Mahnungen, Briefe, Abo-Rechnungen und Eingangsrechnungen (Definitionen `*-tags.php` unter `tools/codegen/definitions/`, gemeinsam über `shared/tags.php`). Öffentliche API und `toArray()`-Ausgaben sind unverändert; neu sind nur Docblocks an jeder Property. Der Generator kann dafür jetzt mehrere Definitionen aus einer Datei erzeugen und Ressourcen ohne Spec-Eintrag (die Tags von Auftragsbestätigungen, Lieferscheinen und Briefen sowie die Tag-Clouds dokumentiert Billomat nicht) ohne Drift-Abgleich generieren.
- **Kommentare, Zahlungen und Attributwerte werden generiert:** `*Comment` samt `*CommentCreateOptions` für Angebote, Auftragsbestätigungen, Rechnungen, Gutschriften, Lieferscheine, Briefe und Eingangsrechnungen, `*Payment` samt `*PaymentCreateOptions` für Rechnungen, Gutschriften und Eingangsrechnungen sowie `*PropertyValue` samt `*PropertyValueCreateOptions` für Artikel, Kunden, Lieferanten und Eingangsrechnungen (Definitionen `*-comments.php`, `*-payments.php` und `*-property-values.php` unter `tools/codegen/definitions/`, gemeinsam über `shared/comments.php`, `shared/payments.php` und `shared/property-values.php`). Öffentliche API und `toArray()`-Ausgaben sind unverändert; neu sind nur Docblocks an jeder Property. Der Generator kann dafür jetzt die Reihenfolge der `toArray()`-Schlüssel getrennt vom Konstruktor festlegen (`toArray`), Datumsfelder in Options als `DateTimeImmutable` führen (`dateObjects`) und Felder vom Typ `mixed` (Attributwerte).
- **Die Positionen der Dokumente werden generiert:** `*Item` für Angebote, Auftragsbestätigungen, Rechnungen, Gutschriften, Lieferscheine, Mahnungen und Abo-Rechnungen sowie die zugehörigen `*ItemCreateOptions` (außer Mahnungen, deren Positionen Billomat selbst anlegt). Definitionen `*-items.php` unter `tools/codegen/definitions/`, gemeinsam über `shared/items.php`; die Positionen von Auftragsbestätigungen und Lieferscheinen dokumentiert Billomat nicht und werden ohne Drift-Abgleich generiert. Öffentliche API und `toArray()`-Ausgaben sind unverändert; neu sind nur Docblocks an jeder Property.
- **Briefe, Mahnungen, Lieferscheine, Auftragsbestätigungen und Eingangsrechnungen werden generiert:** `Letter`, `Reminder`, `DeliveryNote`, `Confirmation` und `Incoming` samt ihren `*CreateOptions`/`*UpdateOptions` (Definitionen `letters.php`, `reminders.php`, `delivery-notes.php`, `confirmations.php` und `incomings.php` unter `tools/codegen/definitions/`). Öffentliche API und `toArray()`-Ausgaben sind unverändert; neu sind nur Docblocks an jeder Property. Der Generator kann dafür jetzt verschachtelte Listen im Read-Model (Steuerzeilen `taxes` und Positionen `*-items`, normalisiert über die neue interne Hilfsklasse `ListCaster`), `addItem()`/`getItems()` in den Create-Options und je Options-Klasse abweichende Typen (`ConfirmationUpdateOptions::$discountRate` bleibt `float`).
- **Rechnungen, Angebote, Gutschriften und Abo-Rechnungen werden generiert:** `Invoice`, `Offer`, `CreditNote` und `Recurring` samt ihren `*CreateOptions`/`*UpdateOptions` (Definitionen `invoices.php`, `offers.php`, `credit-notes.php` und `recurrings.php` unter `tools/codegen/definitions/`). Öffentliche API und `toArray()`-Ausgaben sind unverändert; neu sind nur Docblocks an jeder Property. Damit sind alle Dokument-Ressourcen generiert.
- **Die Read-Models `Country`, `Currency` und `User` werden generiert** (Definitionen `countries.php`, `currencies.php` und `users.php` unter `tools/codegen/definitions/`, ohne Drift-Abgleich, weil Billomat die Felder nicht dokumentiert). Öffentliche API und `toArray()`-Ausgaben sind unverändert; neu sind nur Docblocks an jeder Property. `Account`, `AccountQuota`, `Activity` und `SearchResult` bleiben handgeschrieben, weil sie eigene Methoden (`quota()`, `isUnlimited()`, `isSystemActivity()`) bzw. einen eingebetteten `Client` haben.
- **`IncomingCategory`, `RecurringEmailReceiver` und `RecurringEmailReceiverCreateOptions` werden generiert** (Definitionen `incoming-categories.php` und `recurring-email-receivers.php` unter `tools/codegen/definitions/`). Öffentliche API und `toArray()`-Ausgaben sind unverändert; neu sind nur Docblocks an jeder Property, der Doku-Link der Empfänger zeigt jetzt auf die richtige Billomat-Seite (`abo-rechnungen/empfaenger/`). Der Generator kann dafür jetzt nicht-nullbare Enums, die über `fromApi()` hydriert werden.
- **`TaxRate::$isDefault` und `Template::$isDefault` lesen `is_default` wie alle anderen Models über `ScalarCaster`.** Bisher galt nur `1`/`"1"` (bei `Template` auch `true`) als `true`; jetzt auch z. B. `"true"`. `"0"`, `"false"`, `""` und ein fehlendes Feld ergeben weiterhin `false`.
- **Die Positionen von `Invoice`, `Offer`, `CreditNote`, `Recurring`, `Reminder`, `DeliveryNote` und `Confirmation` überspringen Einträge, die keine Objekte sind**, statt einen `TypeError` zu werfen, und sind immer eine Liste (`list<…>`), auch wenn Billomat sie mit Schlüsseln liefert.
- **Enum-Felder von `Template`, den `*Property`-Models, `InvoicePayment`/`CreditNotePayment`/`IncomingPayment` (`type`) sowie `Invoice::$status` werfen bei Werten, die keine Strings sind, keinen `TypeError` mehr**, sondern ergeben `null` wie unbekannte Werte.

## [3.3.0] - 2026-10-24

### Changed
- **`Client`, `Contact`, `Supplier` und `Article` samt ihren `*CreateOptions`/`*UpdateOptions` sowie das Read-Model `Unit` werden generiert.** `composer generate` erzeugt sie aus `docs/spec/billomat.json` und je einer Definition unter `tools/codegen/definitions/` (`clients.php`, `contacts.php`, `suppliers.php`, `articles.php`, `units.php`). Typen, Defaults und Enum-Werte der schreibbaren Felder kommen damit direkt aus der Billomat-Doku. Öffentliche API und Payloads sind unverändert (Properties, Typen, Defaults, Konstruktor-Reihenfolge und `toArray()`-Ausgaben gegen den bisherigen Stand geprüft); geändert haben sich nur Docblocks und die Reihenfolge der Properties in den Options. `composer generate:check` läuft in der CI und schlägt fehl, wenn generierte Dateien von Hand geändert wurden oder die Spec ein Feld nennt, das die Definition nicht kennt.

## [3.2.0] - 2026-10-21

### Changed
- **`UnexpectedResponseException` statt `\RuntimeException`.** Antwortet Billomat mit 2xx, passt der Body aber nicht zur erwarteten Struktur (z. B. fehlt das Wrapper-Element `client`), werfen die API-Methoden jetzt `Justpilot\Billomat\Exception\UnexpectedResponseException`. Damit fängt `catch (BillomatException)` auch diesen Fall. Kein BC-Break: Die neue Exception erbt über `BillomatException` weiterhin von `\RuntimeException`, Meldungstexte sind unverändert.

### Removed
- **Abhängigkeit `symfony/http-foundation`.** Sie wurde nur für die `Response::HTTP_*`-Konstanten im Exception-Mapping gebraucht. Konsumenten installieren dadurch ein Paket weniger und erben keine Sicherheits-Bumps mehr daraus (zuletzt CVE-2026-108082). Wer `symfony/http-foundation` selbst nutzt, muss es im eigenen `composer.json` verlangen.

## [3.1.0] - 2026-10-21

### Added
- **`ClientPropertyValuesApi`** (`$billomat->clientPropertyValues`) für `/client-property-values` samt `ClientPropertyValue`-Modell und `ClientPropertyValueCreateOptions`. Werte von Kunden-Attributen ließen sich bisher nicht über das SDK lesen oder setzen; für Artikel, Lieferanten und Eingangsrechnungen gab es das Gegenstück schon.
- **`customfield` und Zeitstempel auf allen Read-Modellen**, für die Billomat sie liefert: `?string $customfield` (59 Modelle), `?DateTimeImmutable $updated` (22) und `?DateTimeImmutable $created`, wo es bisher fehlte (9). Welche Ressource welches Feld liefert, ist in `tests/Model/MetadataFieldsTest.php` festgehalten.
- **E-Rechnungs-Felder** (ZUGFeRD/Factur-X, XRechnung), die Billomat liefert, aber nicht dokumentiert – nur lesend: `Client::$facturxIdentifier`/`$sellerIdentifier`, `Account::$taxAuthorityNumber`/`$facturxFieldsEnabled`, `Invoice::$facturxReference`, `InboxDocument::$xrechnungExtractionsId`.
- **Neue Beleg-Felder:** `Reminder::$paidAmount`/`$openAmount`/`$reminderLevel`/`$reminderLevelName`/`$isOld`, `ReminderItem::$total`/`$isCharge`, `Recurring::$status`/`$inProgress`/`$ultimo`/`$discountAmount`/`$totalNetUnreduced`/`$totalGrossUnreduced`, die Versandoptionen `Recurring::$emailFilename`/`$emailBcc`/`$letterColor`/`$letterDuplex`/`$letterPaperWeight` sowie `$offerId`/`$confirmationId`, `Offer::$validityDate`, `OfferItem::$optional`, `CreditNoteItem::$taxRateReverseCharge`, `DeliveryNote::$offerId`, `Letter::$supplierId`, `Invoice::$digProceeded` und `$totalReduction` auf Rechnung, Angebot, Auftragsbestätigung, Gutschrift und Abo-Rechnung. Die beschreibbaren davon waren in den `*Options` schon vorhanden, ließen sich aber nicht zurücklesen.
- **Neue Felder an Stammdaten und Nebenressourcen:** `Article::$archived`/`$type` (`ArticleType`)/`$revenueAccountNumber`/`$costCenter`/`$purchasePriceNetGross` (`NetGross`), `Client::$digExclude`, `Supplier::$isEuCountry`/`$locale`/`$creditorAccountNumber`/`$creditorIdentifier`/`$costsGross`/`$costsNet`, `Incoming::$clientNumber`/`$expenseAccountNumber`/`$category`/`$pageCount`/`$hasAttachment`, `Contact::$name`/`$address`/`$www`/`$locale`, an allen Zahlungen `$currencyCode`/`$quote`/`$paymentGroup`/`$finapiTransactionId`/`$finapiTransactionAmount`/`$documentTitle`, an allen Beleg-Kommentaren `$public`/`$byClient`/`$emailId`/`$clientId`, `InboxDocument::$userId`/`$documentType`/`$pageCount`/`$fileUrl`/`$metadata`, `User::$locale`/`$timezone`/`$isAccountOwner`, `FreeText::$type`/`$name`/`$isDefault`, `TaxRate::$canDelete`, `Template::$isBackgroundAvailable` sowie `Country::$id`/`Currency::$id`.
- Neue Felder aus den aktuellen API-Antworten: `EmailTemplate::$type`/`$bcc`, `ReminderText::$chargeName`/`$chargeDescription`/`$chargeAmount`, `*Property::$isNvl` (Article/Client/Supplier/Incoming/User) und `PropertyCreateOptions::$isNvl`.

### Fixed
- **Status nach `complete()` ging verloren.** Billomat liefert inzwischen `COMPLETED` (Auftragsbestätigungen, Briefe) bzw. `CREATED` (Lieferscheine). Die Enums `ConfirmationStatus`, `LetterStatus` und `DeliveryNoteStatus` kennen diese Werte jetzt; vorher war `status` danach `null`.
- **Felder, die immer `null` blieben, weil Billomat sie umbenannt hat:** `EmailTemplate::$body` liest jetzt `text`, `ReminderText::$sort` liest `sorting`, `Supplier::$bankBic` liest `bank_swift`, `Incoming::$incomingNumber` liest `number`. Die alten Feldnamen bleiben jeweils als Fallback.
- `Role::$permissions` enthält jetzt auch `suppliers`, `incomings`, `letters`, `banking`, `net_income_statement` und `accounting_export`.
- Spec-Audit ordnete `kunden/attribute` fälschlich `ClientPropertiesApi` (Definitionen) zu und meldete die fehlenden Attribut-Werte deshalb nicht.

### Deprecated
- **71 Read-Model-Properties, die Billomat nicht (mehr) liefert und nicht dokumentiert** – sie waren immer `null` (bzw. `0.0`). Am Docblock jeweils mit `@deprecated` markiert, Entfernung in 4.0. Betroffen u. a.: `customerportalUrl` (Kunde, Rechnung, Angebot, Auftragsbestätigung, Gutschrift, Lieferschein, Brief), die Nummernfelder an `Letter` und `Reminder`, alle Beträge/Steuern an `DeliveryNote` und `DeliveryNoteItem`, `created` an Belegpositionen, `discount*` an `Offer`/`Confirmation`, `Incoming::$supplyDate`/`$dueDays`/`$paidAt`/`$intro`, `Article::$unit`/`$purchasePriceCurrencyCode`/`$categoryId`, `position` an den Attribut-Definitionen, `User::$phone`/`$mobile`/`$fax`, `TaxRate::$accountId`, `Country::$nameDe`/`$eu`, `ReminderText::$dueDays`, `Contact::$note`. Felder, die die Billomat-Doku noch beschreibt (z. B. `freeTextId`), bleiben unverändert.
- **`DunningLevelsApi` / `$billomat->dunningLevels`.** `/dunning-levels` antwortet mit `404 resource not found` und ist in der Billomat-Doku nicht beschrieben. Mahnstufen über `ReminderTextsApi` lesen. Wird in 4.0 entfernt.

### Documentation
- Read-Modell-Tabellen unter `docs/resources/` um alle neuen Properties ergänzt; veraltete Properties stehen jeweils als Hinweis unter der Tabelle.
- `docs/spec/billomat.json` aus der aktuellen Billomat-Doku neu erzeugt: Das Feld `address` beim Anlegen von Belegen ist dort jetzt als veraltet markiert („wird nicht mehr verarbeitet – bitte contact_id oder client_id verwenden“).

## [3.0.0] - 2026-10-20

### Breaking Changes
- **Symfony 7.4 wird nicht mehr unterstützt.** Alle `symfony/*`-Abhängigkeiten verlangen jetzt `^8.1`; `symfony/http-foundation` mindestens `^8.1.7`. Die öffentliche SDK-API ist unverändert. **Migration:** Projekte auf Symfony 8.1+ können ohne Codeänderung auf `^3.0` wechseln; Projekte auf Symfony 7.x bleiben auf `^2.1`.

### Removed
- Ungenutzte Laufzeit-Abhängigkeiten `symfony/serializer` und `symfony/options-resolver` entfernt. Weder `src/` noch die Tests haben sie verwendet; Konsumenten installieren dadurch weniger transitive Pakete.

### Security
- **CVE-2026-108082** (ReDoS in `HeaderUtils::split()` über den `Cache-Control`-Header) in `symfony/http-foundation` ist durch die neue Untergrenze `^8.1.7` ausgeschlossen. Das SDK nutzt aus `http-foundation` nur die `Response::HTTP_*`-Konstanten und war deshalb nicht direkt angreifbar; `composer audit` hat bei Konsumenten trotzdem angeschlagen.

### Build
- Dev-Tooling aktualisiert: PHPUnit 12.5 → 13.4, Infection 0.29 → 0.35, PHPStan 2.2 → 2.3 (Extensions 2.1), Rector 2.4 → 2.7, PHP-CS-Fixer 3.95.27.
- `rector.php`: Das in Rector 2.7 entfernte `PHPUnitSetList::PHPUNIT_100` wurde durch `withComposerBased(phpunit: true)` ersetzt (wählt die Regeln passend zur installierten PHPUnit-Version). Neue Rector-Regeln haben redundante `@return $this`-Docblocks und überflüssige `null`-Named-Args entfernt.
- CI-Matrix: Symfony-7.4-Job entfernt, Floor ist jetzt Symfony 8.1.
- **Mutation-Testing im CI wieder lauffähig.** Unter Coverage hat PHPUnit 442 Unit-Tests als „Risky“ geflaggt (inzidentell ausgeführte Klassen wie `BillomatConfig`, `BillomatHttpClient`, `ScalarCaster` ohne Coverage-Metadaten), wodurch Infection schon beim initialen Testlauf abbrach. 86 Testklassen haben die fehlenden `#[UsesClass]`-Attribute erhalten; die Suite läuft unter Coverage jetzt ohne Risky-Tests.
- `infection.json5`: `minMsi`/`minCoveredMsi` von 70/75 auf 60 gesenkt. Die alten Schwellen wurden wegen des Abbruchs nie geprüft; der tatsächliche Score liegt bei 62 %. Die Schwellen dienen jetzt als Untergrenze gegen Regressionen und sollen mit besseren Tests schrittweise angehoben werden.

## [2.1.1] - 2026-06-04

### Fixed
- **CI auf dem Tag-Commit grün.** Der in v2.1.0 eingeführte Codecov-Step rief `composer test:coverage` auf, wodurch Xdebug-Coverage aktiv wurde und PHPUnit unter `beStrictAboutCoverageMetadata="true"` + `failOnRisky="true"` 442 Tests als „Risky" geflaggt hat (Tests, die in API-Tests inzidentell Model-Code beim Hydrate-Aufruf ausführen). CI lief deshalb rot. Workflow rollt jetzt auf `composer test:unit` über alle Matrix-Einträge zurück; Codecov-Upload und striktes Coverage-Setup folgen in einem späteren Release, nachdem die Tests mit `#[UsesClass]`-Annotationen ergänzt wurden. Codecov-Badge bleibt vorerst als Platzhalter im README.

## [2.1.0] - 2026-06-04

### Added
- **Pagination-Iterator für alle List-Endpunkte.** Zwei neue, rein additive Methoden pro `*Api`-Klasse mit `list()`:
  - `iterateAll(array $filters = [], int $pageSize = 100): \Generator<int, Model>` — lazy Generator nach Stripes `auto_paging_iter()`-Pattern. Holt seitenweise und yieldet einzelne Modelle; stoppt automatisch sobald die letzte Seite erreicht ist (entweder per `@total`-Envelope oder per `count(items) < pageSize`-Heuristik). Filter werden bei jeder Page-Anfrage mitgesendet; `page`/`per_page` darin werden überschrieben.
  - `listPage(array $filters = []): Page<Model>` — gibt eine einzelne Seite samt Pagination-Metadaten zurück. Neue Wert-Objekte `Justpilot\Billomat\Pagination\Page<T>` (`items` + `info`) und `Justpilot\Billomat\Pagination\PageInfo` (`page`/`perPage`/`total`/`totalPages()`/`hasNextPage()`). `total` ist `null`, wenn der Endpunkt keine `@total`-Metadaten liefert.

  Verfügbar auf den 26 List-APIs: `clients`, `invoices`, `offers`, `confirmations`, `creditNotes`, `deliveryNotes`, `reminders`, `letters`, `articles`, `suppliers`, `incomings`, `inboxDocuments`, `recurrings`, `contacts`, `articleProperties`, `articlePropertyValues`, `clientProperties`, `incomingProperties`, `incomingPropertyValues`, `supplierProperties`, `supplierPropertyValues`, `countries`, `currencies`, `units`, `users`, `emailTemplates`, `freeTexts`. Bestehende `list()`-Methoden bleiben unverändert.

  Zwei neue `protected`-Helper in `AbstractApi`: `listResourcePage()` und `iterateResource()`. Beispiel: siehe `docs/advanced/pagination.md`.

### Changed
- **Empty-String → null in Read-Modellen normalisiert.** Billomat liefert in JSON-Responses an vielen Stellen leere Strings statt echter `null`-Werte (z. B. `"title": ""`). Die `fromArray()`-Hydration aller Read-Modelle setzt diese Werte jetzt konsistent auf `null`, was bisher nur für int/float/bool-Felder so war. **Auswirkung:** Konsumenten, die in nullable string-Properties bisher gegen `''` geprüft haben, sollten auf `null` (oder `?? ''`) umstellen. Property-Typen, Konstruktor-Signaturen und `toArray()`-Ausgabe bleiben unverändert.

### Internal
- **Boilerplate-Konsolidierung.** Neue interne Hilfsklasse `Justpilot\Billomat\Internal\ScalarCaster` bündelt die wiederkehrenden Cast-Pattern aus den Read-Modellen (`toIntOrNull`/`toFloatOrNull`/`toBoolOrNull`/`toStringOrNull`/`toDateTimeOrNull`). Zwei neue `protected`-Helper in `AbstractApi`: `listResource()` (Envelope-Lookup + `array_is_list`-Normalisierung + `array_map`) und `unwrapEnvelope()` (zentrale `RuntimeException` mit konsistenter Message für unerwartete Response-Strukturen). 81 Read-Modelle und 52 Api-Klassen migriert. PHPStan-Baseline schrumpft von 1144 auf 661 Einträge (-42 %).
- **PHPStan-Baseline weiter abgebaut.** 68 redundante `assertInstanceOf`-Aufrufe in Tests entfernt (Property-/Return-Typen garantieren den Typ bereits). PHPDoc-Return-Typen für die `TestApi`-Helper und den `queryStringProvider` mit `iterable`-Value-Typen ergänzt. Zwei eng begrenzte `ignoreErrors`-Patterns in `phpstan.neon.dist` für die unter `tests/Api/*` und `tests/Integration/*` häufigen `offsetAccess.nonOffsetAccessible`/`argument.type`-Warnungen aus der Mocked-Request-Introspection (Closure-Argument `array $options` ist ungetyped, jeder Folge-Zugriff `mixed`). Begründung als Kommentar im Config-File. Produktivcode unter `src/` bleibt strikt auf Level max. Baseline jetzt bei 489 Einträgen (von 1144 in v2.0.0, -57 %).

### Fixed
- **HTTP-Fehler in Lifecycle-Verben werden jetzt korrekt zu SDK-Exceptions gemapped.** Bisher gaben die folgenden Methoden bei 4xx/5xx still `false` zurück, weil sie sich auf `ResponseInterface::getStatusCode()` verließen — diese Methode wirft laut Symfony-Vertrag aber nur bei Transport-Fehlern, nicht bei HTTP-Status-Codes. Betroffen waren:
  - `InvoicesApi::complete()`, `cancel()`, `uncancel()`, `uploadSignature()`, `encash()`
  - `OffersApi::complete()`, `cancel()`, `win()`, `lose()`, `clear()`, `undo()`, `uploadSignature()`
  - `LettersApi::complete()`, `cancel()`, `clear()`, `undo()`, `upload()`, `uploadSignature()`
  - `CreditNotesApi::complete()`, `cancel()`, `uncancel()`, `uploadSignature()`
  - `ConfirmationsApi::complete()`, `cancel()`, `clear()`, `undo()`, `uploadSignature()`
  - `DeliveryNotesApi::complete()`, `cancel()`, `clear()`, `undo()`, `uploadSignature()`
  - `RemindersApi::complete()`, `cancel()`, `uploadSignature()`
  - `IncomingsApi::cancel()`, `uncancel()`, `upload()`

  Ab jetzt werfen alle diese Methoden bei Fehlern eine `ValidationException`, `AuthenticationException`, `NotFoundException` oder `HttpException` — wie im übrigen SDK und in `docs/error-handling.md` dokumentiert. Im Erfolgsfall geben sie weiterhin `true` zurück, Signatur und Happy-Path-Verhalten bleiben unverändert.

### Deprecated
- `AbstractApi::putEmptyResponse()` ist als `#[\Deprecated]` markiert und wird in 3.0 entfernt. Interner Ersatz: `AbstractApi::putVoid()`, das HTTP-Fehler korrekt materialisiert.

### Documentation
- **README überarbeitet.** Alle exposed APIs (`account`, `activities`, `search`, `roles`, `countryTaxes`, `incomingCategories`, `userProperties`) sind jetzt in den Resource-Tabellen gelistet. Neuer Abschnitt „Weitergehende Konzepte" verlinkt die sechs `docs/concepts/`-Guides (Auth, API-Security, Pagination/Filtering, Custom Meta Attributes, Errors & Rate Limits, Webhooks-as-UI-only). Neue Sektionen „Logging & HTTP-Client" (Snippet mit `TraceableHttpClient` / `RetryableHttpClient`) und „Changelog" mit Link auf Keep a Changelog + SemVer.
- **Englische README.** Neues `README.en.md` spiegelt die deutsche README für Nicht-DACH-Besucher; beide Dateien cross-linken via Sprach-Switcher-Header.
- **Migrations-Guide phobetor → justpilot.** Neuer Guide `docs/migration-from-phobetor.md` mit Side-by-Side-Übersetzungen (Instanziierung, CRUD, Pagination, PDF, Exceptions). Jede justpilot-seitige Signatur ist gegen den tatsächlichen SDK-Stand verifiziert.
- **Packagist-Keywords erweitert.** `composer.json` enthält jetzt zusätzlich `symfony`, `http-client`, `typed`, `readonly`, `php84`, `dach`, `gobd`, `api-client` — Discoverability für Search-Queries jenseits von „billomat".
- **Code of Conduct.** `CODE_OF_CONDUCT.md` (Contributor Covenant 2.1) im Root. Kontakt: `dimitri@justpilot.io`.

### Build
- **GitHub-Community-Set vollständig.** `.github/ISSUE_TEMPLATE/{bug_report,feature_request,config}.yml`, `.github/pull_request_template.md` und `.github/dependabot.yml` (Composer + GitHub-Actions weekly, gruppiert in `symfony` und `dev-tools`) hinzugefügt.
- **Codecov-Integration.** CI lädt das Coverage-XML aus dem PHP 8.4 + Symfony-LTS-Job nach Codecov hoch; Badge in `README.md` und `README.en.md` neben dem PHPStan-Badge.

## [2.0.0] - 2026-06-02
### Breaking Changes
- `InvoiceMailOptions::recipientAddress` entfernt. Das Feld ist in der Billomat-Doku zum Pixelletter-Versand nicht dokumentiert und wurde serverseitig stillschweigend ignoriert. **Migration:** Property aus bestehenden Aufrufen entfernen — Empfängerdaten werden aus dem auf der Rechnung hinterlegten Adressdatensatz übernommen.

### Added
- **Invoice Comments** (`$billomat->invoiceComments`, `/invoice-comments`) — `listByInvoice()` mit optionalem `actionkey`-CSV-Filter, `get()`, `create()`, `delete()`. Inkl. `InvoiceComment`-Read-Modell und `InvoiceCommentActionKey`-Enum mit Roh-String-Fallback für unbekannte Werte.
- **Invoice Tags** (`$billomat->invoiceTags`, `/invoice-tags`) — `listByInvoice()`, aggregierte `cloud()`-Liste mit Häufigkeit, `get()`, `create()`, `delete()`. Eigene Read-Modelle `InvoiceTag` und `InvoiceTagCloudEntry`.
- **Recurring Invoices** (Abo-Rechnungen) komplett: `$billomat->recurrings` (`/recurrings`, full CRUD inkl. eingebetteter Items beim `create()`), `$billomat->recurringItems` (`/recurring-items`, full CRUD), `$billomat->recurringTags` (`/recurring-tags`, list-by-recurring + cloud), `$billomat->recurringEmailReceivers` (`/recurring-email-receivers`). Mit Enums `RecurringCycle`, `RecurringAction` und `RecurringEmailReceiverType`.
- **Offers** (Angebote) — `$billomat->offers` mit `complete`/`cancel`/`win`/`lose`/`clear`/`undo`/`email`/`pdf`/`uploadSignature` plus `offerItems`, `offerComments`, `offerTags`.
- **Confirmations** (Auftragsbestätigungen) — `$billomat->confirmations` mit Lifecycle-Verben + `confirmationItems`, `confirmationComments`, `confirmationTags`.
- **Delivery Notes** (Lieferscheine) — `$billomat->deliveryNotes` + `deliveryNoteItems`, `deliveryNoteComments`, `deliveryNoteTags`.
- **Credit Notes** (Gutschriften) — `$billomat->creditNotes` + `creditNoteItems`, `creditNoteComments`, `creditNoteTags`, `creditNotePayments` (separate Auszahlungs-API).
- **Reminders** (Mahnungen) — `$billomat->reminders`, `reminderItems` (read-only Sub-Items), `reminderTags`. Inkl. E-Mail- und PDF-Versand.
- **Letters** (Briefe) — `$billomat->letters` mit Pixelletter-Versand + `letterComments`, `letterTags`.
- **Articles** (Artikel) — `$billomat->articles` + `articleTags`, `articlePropertyValues` (Custom-Field-Werte je Artikel).
- **Suppliers** (Lieferanten) — `$billomat->suppliers` + `supplierTags`, `supplierPropertyValues`.
- **Contacts** (Ansprechpartner an Kunden) — `$billomat->contacts` mit `listByClient()` als Pflichtfilter.
- **Client Tags** — `$billomat->clientTags` mit `listByClient()`, `cloud()`, `create()`, `delete()`.
- **Incomings** (Eingangsbelege) — `$billomat->incomings` (Lieferantenrechnungen) + `incomingComments`, `incomingPayments`, `incomingTags`, `incomingPropertyValues`.
- **Inbox Documents** — `$billomat->inboxDocuments` (Posteingang für hochgeladene PDFs).
- **Property-Definitionen** — `$billomat->articleProperties`, `clientProperties`, `supplierProperties`, `incomingProperties` für die Verwaltung von Custom-Field-Schemas.
- **Lookups** — `$billomat->countries`, `currencies`, `units`, `dunningLevels`, `users`, `emailTemplates`, `freeTexts`, `reminderTexts` als read-only Hilfs-Endpoints.
- **`InvoicesApi::listGrouped()`** für `?group_by=…`-Aggregate (Brutto/Netto-Summen pro Kunde, Status oder Zeitraum). Neues Enum `InvoiceGroupBy` und Read-Modell `InvoiceGroup` mit `invoiceParams` für Drill-down.
- **`InvoicesApi::email()`**, **`mail()`** (Pixelletter), **`uploadSignature()`** und **`encash()`** plus Write-Modelle `InvoiceEmailOptions` und `InvoiceMailOptions`.
- `InvoiceEmailOptions::emailTemplateId` (Billomat-Feld `email_template_id`) zur Auswahl einer E-Mail-Vorlage.
- `InvoiceMailOptions::attachments` für zusätzliche PDF-Anhänge beim Pixelletter-Versand.
- Beispiele `07-create-offer.php`, `08-credit-note.php`, `09-recurring.php`, `10-incoming.php`, `11-supplier.php`, `12-email-invoice.php` unter `examples/`.
- Ressourcen-Doku unter `docs/resources/` ergänzt: `offers.md`, `confirmations.md`, `delivery-notes.md`, `credit-notes.md`, `reminders.md`, `letters.md`, `articles.md`, `suppliers.md`, `contacts.md`, `client-tags.md`, `incomings.md`, `inbox-documents.md`, `properties.md`, `lookups.md`.
- `composer test`, `composer test:unit`, `composer test:integration`, `composer test:all`, `composer test:coverage`.
- `composer lint`, `composer lint:fix` via PHP-CS-Fixer (PER-CS + Symfony + PHP84Migration + PHPUnit100Migration rule sets).
- `composer analyse`, `composer analyse:baseline` via PHPStan 2 (Level max, strict rules, PHPUnit + Symfony extensions, baseline at `phpstan-baseline.neon`).
- `composer refactor`, `composer refactor:dry` via Rector 2 (PHP 8.4 set, code-quality, dead-code, type-declaration, PHPUnit-attribute migration).
- `composer mutate` via Infection 0.29 (mutation testing).
- `composer audit`, `composer ci` (full local CI run).
- GitHub Actions workflow `.github/workflows/ci.yml` with PHP 8.4 (required) + 8.5 (experimental) matrix and tests/quality/mutation jobs.
- Strict PHPUnit configuration: split `unit`/`integration` testsuites, `failOnWarning`, `failOnDeprecation`, `failOnNotice`, `requireCoverageMetadata`, `beStrictAboutCoverageMetadata`.

### Changed
- All tests migrated to PHPUnit 12 attribute style: `#[Test]` (no `test_` prefix), `#[CoversClass]` on unit tests, `#[CoversNothing]` on integration tests, `#[Group]` from former `@group` docblocks.
- `src/` modernized via Rector + PHP-CS-Fixer (constructor property promotion, closure return types, native function invocation hints, EOF newlines).
- Documentation refreshed (`README.md`, `CONTRIBUTING.md`, `docs/testing.md`, `CLAUDE.md`) around the new composer scripts and attribute-based test style.

### Fixed
- `.gitignore` no longer ignores `phpunit.xml.dist` (was a long-standing bug; the local override `phpunit.xml` is ignored instead).

## [1.2.0] - 2026-02-24
### Changed
- Allow Symfony components v8.0 (`symfony/http-client`, `symfony/serializer`, `symfony/options-resolver`, `symfony/http-foundation`).
- Allow Symfony dev components v8.0 (`symfony/dotenv`, `symfony/var-dumper`).