<?php

declare(strict_types=1);

namespace Justpilot\Billomat\Tests\Api;

use Justpilot\Billomat\Api\AbstractApi;
use Justpilot\Billomat\Api\EInvoicesApi;
use Justpilot\Billomat\Config\BillomatConfig;
use Justpilot\Billomat\Config\RetryPolicy;
use Justpilot\Billomat\Exception\BillomatException;
use Justpilot\Billomat\Exception\HttpException;
use Justpilot\Billomat\Exception\NotFoundException;
use Justpilot\Billomat\Exception\UnexpectedResponseException;
use Justpilot\Billomat\Exception\ValidationException;
use Justpilot\Billomat\Http\BillomatHttpClient;
use Justpilot\Billomat\Internal\ScalarCaster;
use Justpilot\Billomat\Model\EInvoiceDocument;
use Justpilot\Billomat\Model\Enum\EInvoiceType;
use Justpilot\Billomat\Tests\Support\CapturedRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpClient\Response\MockResponse;

use const JSON_THROW_ON_ERROR;

#[CoversClass(EInvoicesApi::class)]
#[CoversClass(EInvoiceDocument::class)]
#[CoversClass(EInvoiceType::class)]
#[UsesClass(AbstractApi::class)]
#[UsesClass(BillomatConfig::class)]
#[UsesClass(RetryPolicy::class)]
#[UsesClass(BillomatHttpClient::class)]
#[UsesClass(ScalarCaster::class)]
#[UsesClass(BillomatException::class)]
#[UsesClass(HttpException::class)]
#[UsesClass(ValidationException::class)]
#[UsesClass(NotFoundException::class)]
#[UsesClass(UnexpectedResponseException::class)]
final class EInvoicesApiTest extends TestCase
{
    private const string URL = 'https://billomat-live-customer-data.s3.eu-central-1.amazonaws.com/100000/e-invoice_4711.xml?X-Amz-Expires=1200';

    #[Test]
    public function validatePassesWhenBillomatReportsNoFindings(): void
    {
        $captured = new CapturedRequest();
        $api = $this->api($captured, ['e-invoice' => []]);

        $api->validate(4711);

        self::assertSame('GET', $captured->method);
        self::assertSame('https://mycompany.billomat.net/api/e-invoice/4711/validate', $captured->url);
    }

    #[Test]
    public function validateRecurringCallsTheRecurringEndpoint(): void
    {
        $captured = new CapturedRequest();
        $api = $this->api($captured, ['e-invoice' => []]);

        $api->validateRecurring(815);

        self::assertSame('GET', $captured->method);
        self::assertSame('https://mycompany.billomat.net/api/e-invoice/815/validate-recurring', $captured->url);
    }

    #[Test]
    public function validateThrowsValidationExceptionWithBillomatsFindings(): void
    {
        $api = $this->api(new CapturedRequest(), ['errors' => ['error' => [
            'Value error, Buyer electronic address details must not be empty.',
            'String should have at least 1 character',
        ]]], 422);

        try {
            $api->validate(4711);
            self::fail('ValidationException erwartet');
        } catch (ValidationException $e) {
            self::assertSame(422, $e->getStatusCode());
            self::assertStringContainsString('Buyer electronic address details must not be empty.', $e->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string, string, EInvoiceType}>
     */
    public static function documentEndpoints(): iterable
    {
        yield 'xml' => ['xml', 'Rechnung RE00694.xml', EInvoiceType::E_INVOICE];
        yield 'zugferd' => ['zugferd', 'Rechnung RE00694.pdf', EInvoiceType::ZUGFERD];
    }

    #[Test]
    #[DataProvider('documentEndpoints')]
    public function itFetchesTheDownloadLink(string $endpoint, string $filename, EInvoiceType $type): void
    {
        $captured = new CapturedRequest();
        $api = $this->api($captured, ['e-invoice' => [
            'element_id' => '4711',
            'type' => $type->value,
            'filename' => $filename,
            'url' => self::URL,
        ]]);

        $document = 'xml' === $endpoint ? $api->xml(4711) : $api->zugferd(4711);

        self::assertSame('GET', $captured->method);
        self::assertSame("https://mycompany.billomat.net/api/e-invoice/4711/{$endpoint}", $captured->url);
        self::assertSame(4711, $document->elementId);
        self::assertSame($type, $document->type);
        self::assertSame($filename, $document->filename);
        self::assertSame(self::URL, $document->url);
        self::assertSame([], $document->extra);
        self::assertSame(
            ['element_id' => 4711, 'type' => $type->value, 'filename' => $filename, 'url' => self::URL],
            $document->toArray(),
        );
    }

    #[Test]
    public function unknownTypeAndExtraFieldsArePreserved(): void
    {
        $api = $this->api(new CapturedRequest(), ['e-invoice' => [
            'element_id' => 1,
            'type' => 'ubl',
            'filename' => 'a.xml',
            'url' => self::URL,
            'expires' => '1200',
        ]]);

        $document = $api->xml(1);

        self::assertNull($document->type);
        self::assertSame(['expires' => '1200'], $document->extra);
        self::assertSame(
            ['expires' => '1200', 'element_id' => 1, 'type' => null, 'filename' => 'a.xml', 'url' => self::URL],
            $document->toArray(),
        );
    }

    #[Test]
    public function draftInvoiceIsRejectedWithValidationException(): void
    {
        $api = $this->api(new CapturedRequest(), ['errors' => ['error' => 'INVOICE must be completed']], 400);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageIsOrContains('INVOICE must be completed');

        (void) $api->xml(4711);
    }

    #[Test]
    public function missingInvoiceThrowsNotFoundException(): void
    {
        $api = $this->api(new CapturedRequest(), ['errors' => ['error' => 'item not found']], 404);

        $this->expectException(NotFoundException::class);

        (void) $api->zugferd(4711);
    }

    #[Test]
    public function responseWithoutEnvelopeIsUnexpected(): void
    {
        $api = $this->api(new CapturedRequest(), ['pdf' => ['id' => 1]]);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessageIsOrContains('fetching e-invoice ZUGFeRD PDF');

        (void) $api->zugferd(4711);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function requiredFields(): iterable
    {
        yield 'element_id' => ['element_id'];
        yield 'filename' => ['filename'];
        yield 'url' => ['url'];
    }

    #[Test]
    #[DataProvider('requiredFields')]
    public function missingRequiredFieldIsUnexpected(string $field): void
    {
        $data = ['element_id' => 1, 'type' => 'e-invoice', 'filename' => 'a.xml', 'url' => self::URL];
        unset($data[$field]);
        $api = $this->api(new CapturedRequest(), ['e-invoice' => $data]);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessageIsOrContains($field);

        (void) $api->xml(1);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function api(CapturedRequest $captured, array $body, int $status = 200): EInvoicesApi
    {
        $mock = new MockHttpClient(static function (string $method, string $url, array $options) use ($captured, $body, $status): MockResponse {
            $captured->record($method, $url, $options);

            return new MockResponse(json_encode($body, JSON_THROW_ON_ERROR), ['http_code' => $status]);
        });

        return new EInvoicesApi(new BillomatHttpClient(new Psr18Client($mock), new BillomatConfig(billomatId: 'mycompany', apiKey: 'k')));
    }
}
