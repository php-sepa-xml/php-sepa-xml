<?php

namespace Digitick\Sepa\Tests\Unit\DomBuilder;

use Digitick\Sepa\DomBuilder\BaseDomBuilder;
use Digitick\Sepa\DomBuilder\CustomerCreditTransferDomBuilder;
use Digitick\Sepa\DomBuilder\CustomerDirectDebitTransferDomBuilder;
use Digitick\Sepa\GroupHeader;
use Digitick\Sepa\PaymentInformation;
use Digitick\Sepa\TransferFile\CustomerCreditTransferFile;
use Digitick\Sepa\TransferFile\CustomerDirectDebitTransferFile;
use Digitick\Sepa\TransferInformation\CustomerCreditTransferInformation;
use Digitick\Sepa\TransferInformation\CustomerDirectDebitTransferInformation;
use PHPUnit\Framework\TestCase;

/**
 * PHP treats '0' as empty, but it is a valid address value (e.g. the ground
 * floor). For the structured address fields only null and '' mean "not set".
 * Country is the exception: '0' is not a country code and stays left out.
 */
class AddressZeroValueTest extends TestCase
{
    /**
     * @dataProvider creditTransferFormats
     */
    public function testCreditTransferRendersZeroInCreditorAddress(string $painFormat): void
    {
        $builder = $this->renderCreditTransfer($painFormat, function (CustomerCreditTransferInformation $transfer): void {
            $transfer->setBuildingNumber('0');
            $transfer->setFloorNumber('0');
            $transfer->setTownName('Berlin');
            $transfer->setCountry('DE');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame(
            [['BldgNb', '0'], ['Flr', '0'], ['TwnNm', 'Berlin'], ['Ctry', 'DE']],
            $this->address($builder, '//ns:CdtTrfTxInf/ns:Cdtr')
        );
    }

    /**
     * @dataProvider directDebitFormats
     */
    public function testDirectDebitRendersZeroInDebtorAddress(string $painFormat): void
    {
        $builder = $this->renderDirectDebit($painFormat, function (CustomerDirectDebitTransferInformation $transfer): void {
            $transfer->setBuildingNumber('0');
            $transfer->setFloorNumber('0');
            $transfer->setTownName('Berlin');
            $transfer->setCountry('DE');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame(
            [['BldgNb', '0'], ['Flr', '0'], ['TwnNm', 'Berlin'], ['Ctry', 'DE']],
            $this->address($builder, '//ns:DrctDbtTxInf/ns:Dbtr')
        );
    }

    public function testCreditTransferRendersZeroInEveryStructuredField(): void
    {
        $builder = $this->renderCreditTransfer('pain.001.001.09', function (CustomerCreditTransferInformation $transfer): void {
            $this->setAllStructuredFields($transfer, '0');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame(
            [['StrtNm', '0'], ['BldgNb', '0'], ['Flr', '0'], ['PstCd', '0'], ['TwnNm', '0']],
            $this->address($builder, '//ns:CdtTrfTxInf/ns:Cdtr')
        );
    }

    public function testDirectDebitRendersZeroInEveryStructuredField(): void
    {
        $builder = $this->renderDirectDebit('pain.008.001.09', function (CustomerDirectDebitTransferInformation $transfer): void {
            $this->setAllStructuredFields($transfer, '0');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame(
            [['StrtNm', '0'], ['BldgNb', '0'], ['Flr', '0'], ['PstCd', '0'], ['TwnNm', '0']],
            $this->address($builder, '//ns:DrctDbtTxInf/ns:Dbtr')
        );
    }

    /**
     * @dataProvider creditTransferFormats
     */
    public function testCreditTransferRendersZeroInOriginAddress(string $painFormat): void
    {
        $builder = $this->renderCreditTransfer($painFormat, null, function (PaymentInformation $payment): void {
            $payment->setOriginBuildingNumber('0');
            $payment->setOriginCountry('AT');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame([['BldgNb', '0'], ['Ctry', 'AT']], $this->address($builder, '//ns:PmtInf/ns:Dbtr'));
    }

    /**
     * @dataProvider directDebitFormats
     */
    public function testDirectDebitRendersZeroInOriginAddress(string $painFormat): void
    {
        $builder = $this->renderDirectDebit($painFormat, null, function (PaymentInformation $payment): void {
            $payment->setOriginBuildingNumber('0');
            $payment->setOriginCountry('AT');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame([['BldgNb', '0'], ['Ctry', 'AT']], $this->address($builder, '//ns:PmtInf/ns:Cdtr'));
    }

    public function testCreditTransferAddressLinesKeepStringZero(): void
    {
        $builder = $this->renderCreditTransfer('pain.001.001.09', function (CustomerCreditTransferInformation $transfer): void {
            $transfer->setPostalAddress(['0', '', null, 'Main Street 1']);
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame(
            [['AdrLine', '0'], ['AdrLine', 'Main Street 1']],
            $this->address($builder, '//ns:CdtTrfTxInf/ns:Cdtr')
        );
    }

    public function testCreditTransferAddressLinesKeepSkippingOtherEmptyValues(): void
    {
        $builder = $this->renderCreditTransfer('pain.001.001.09', function (CustomerCreditTransferInformation $transfer): void {
            $transfer->setPostalAddress([0, 0.0, false, [], 'Main Street 1']);
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame([['AdrLine', 'Main Street 1']], $this->address($builder, '//ns:CdtTrfTxInf/ns:Cdtr'));
    }

    /**
     * @dataProvider creditTransferFormats
     */
    public function testCreditTransferRendersPlainStringZeroAddressLine(string $painFormat): void
    {
        $builder = $this->renderCreditTransfer($painFormat, function (CustomerCreditTransferInformation $transfer): void {
            $transfer->setPostalAddress('0');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame([['AdrLine', '0']], $this->address($builder, '//ns:CdtTrfTxInf/ns:Cdtr'));
    }

    /**
     * @dataProvider directDebitFormats
     */
    public function testDirectDebitRendersPlainStringZeroAddressLine(string $painFormat): void
    {
        $builder = $this->renderDirectDebit($painFormat, function (CustomerDirectDebitTransferInformation $transfer): void {
            $transfer->setPostalAddress('0');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame([['AdrLine', '0']], $this->address($builder, '//ns:DrctDbtTxInf/ns:Dbtr'));
    }

    /**
     * '0' is not a country code. It keeps being left out, as it would fail the XSD.
     *
     * @dataProvider creditTransferFormats
     */
    public function testCreditTransferOmitsCountryZero(string $painFormat): void
    {
        $builder = $this->renderCreditTransfer($painFormat, function (CustomerCreditTransferInformation $transfer): void {
            $transfer->setCountry('0');
        }, function (PaymentInformation $payment): void {
            $payment->setOriginCountry('0');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame(0, $this->xpath($builder)->query('//ns:PstlAdr')->length);
    }

    /**
     * @dataProvider directDebitFormats
     */
    public function testDirectDebitOmitsCountryZero(string $painFormat): void
    {
        $builder = $this->renderDirectDebit($painFormat, function (CustomerDirectDebitTransferInformation $transfer): void {
            $transfer->setCountry('0');
        }, function (PaymentInformation $payment): void {
            $payment->setOriginCountry('0');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame(0, $this->xpath($builder)->query('//ns:PstlAdr')->length);
    }

    /**
     * @dataProvider notSetValues
     */
    public function testCreditTransferOmitsAddressWhenNotSet(?string $value): void
    {
        $builder = $this->renderCreditTransfer('pain.001.001.09', function (CustomerCreditTransferInformation $transfer) use ($value): void {
            $this->setAllStructuredFields($transfer, $value);
            $transfer->setCountry('');
        }, function (PaymentInformation $payment) use ($value): void {
            $this->setAllOriginFields($payment, $value);
        });

        $this->assertSame(0, $this->xpath($builder)->query('//ns:PstlAdr')->length);
    }

    /**
     * @dataProvider notSetValues
     */
    public function testDirectDebitOmitsAddressWhenNotSet(?string $value): void
    {
        $builder = $this->renderDirectDebit('pain.008.001.09', function (CustomerDirectDebitTransferInformation $transfer) use ($value): void {
            $this->setAllStructuredFields($transfer, $value);
            $transfer->setCountry('');
        }, function (PaymentInformation $payment) use ($value): void {
            $this->setAllOriginFields($payment, $value);
        });

        $this->assertSame(0, $this->xpath($builder)->query('//ns:PstlAdr')->length);
    }

    /**
     * @dataProvider allCreditTransferFormats
     */
    public function testCreditTransferZeroValuesInEverySupportedFormat(string $painFormat): void
    {
        $builder = $this->renderCreditTransfer($painFormat, function (CustomerCreditTransferInformation $transfer): void {
            $this->setAllStructuredFields($transfer, '0');
            $transfer->setCountry('DE');
            $transfer->setPostalAddress(['0', 'Main Street 1']);
        }, function (PaymentInformation $payment): void {
            $this->setAllOriginFields($payment, '0');
            $payment->setOriginCountry('AT');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame(
            $this->expectedAddress($painFormat, 'pain.001.001.09', 'DE', ['0', 'Main Street 1']),
            $this->address($builder, '//ns:CdtTrfTxInf/ns:Cdtr')
        );
        $this->assertSame(
            $this->expectedAddress($painFormat, null, 'AT', []),
            $this->address($builder, '//ns:PmtInf/ns:Dbtr')
        );
    }

    /**
     * @dataProvider allDirectDebitFormats
     */
    public function testDirectDebitZeroValuesInEverySupportedFormat(string $painFormat): void
    {
        $builder = $this->renderDirectDebit($painFormat, function (CustomerDirectDebitTransferInformation $transfer): void {
            $this->setAllStructuredFields($transfer, '0');
            $transfer->setCountry('DE');
            $transfer->setPostalAddress(['0', 'Main Street 1']);
        }, function (PaymentInformation $payment): void {
            $this->setAllOriginFields($payment, '0');
            $payment->setOriginCountry('AT');
        });

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertSame(
            $this->expectedAddress($painFormat, 'pain.008.001.08', 'DE', ['0', 'Main Street 1']),
            $this->address($builder, '//ns:DrctDbtTxInf/ns:Dbtr')
        );
        $this->assertSame(
            $this->expectedAddress($painFormat, null, 'AT', []),
            $this->address($builder, '//ns:PmtInf/ns:Cdtr')
        );
    }

    public static function allCreditTransferFormats(): iterable
    {
        foreach (['03', '04', '05', '06', '07', '08', '09', '10', '11', '12', '13'] as $version) {
            yield 'pain.001.001.' . $version => ['pain.001.001.' . $version];
        }
        yield 'pain.001.002.03' => ['pain.001.002.03'];
        yield 'pain.001.003.03' => ['pain.001.003.03'];
    }

    public static function allDirectDebitFormats(): iterable
    {
        foreach (['02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'] as $version) {
            yield 'pain.008.001.' . $version => ['pain.008.001.' . $version];
        }
        yield 'pain.008.002.02' => ['pain.008.002.02'];
        yield 'pain.008.003.02' => ['pain.008.003.02'];
    }

    public static function creditTransferFormats(): iterable
    {
        foreach (['09', '10', '11', '12', '13'] as $version) {
            yield 'pain.001.001.' . $version => ['pain.001.001.' . $version];
        }
    }

    public static function directDebitFormats(): iterable
    {
        foreach (['08', '09', '10', '11', '12'] as $version) {
            yield 'pain.008.001.' . $version => ['pain.008.001.' . $version];
        }
    }

    public static function notSetValues(): iterable
    {
        return ['null' => [null], 'empty string' => ['']];
    }

    /**
     * @param CustomerCreditTransferInformation|CustomerDirectDebitTransferInformation $transfer
     */
    private function setAllStructuredFields($transfer, ?string $value): void
    {
        $transfer->setStreetName($value);
        $transfer->setBuildingNumber($value);
        $transfer->setFloorNumber($value);
        $transfer->setPostCode($value);
        $transfer->setTownName($value);
    }

    private function setAllOriginFields(PaymentInformation $payment, ?string $value): void
    {
        $payment->setOriginStreetName($value);
        $payment->setOriginBuildingNumber($value);
        $payment->setOriginPostCode($value);
        $payment->setOriginTownName($value);
        $payment->setOriginCountry($value);
    }

    /**
     * The address a party gets when every structured field is '0'.
     *
     * The 002 and 003 variants only take the country and address lines. The
     * floor is written from $firstFormatWithFloor on, and never for the originator.
     *
     * @param string[] $addressLines
     *
     * @return array<int, array{string, string}>
     */
    private function expectedAddress(string $painFormat, ?string $firstFormatWithFloor, string $country, array $addressLines): array
    {
        $fields = [];
        if (preg_match('/^pain\.00[18]\.001\./', $painFormat) === 1) {
            $fields[] = ['StrtNm', '0'];
            $fields[] = ['BldgNb', '0'];
            if ($firstFormatWithFloor !== null && strcmp($painFormat, $firstFormatWithFloor) >= 0) {
                $fields[] = ['Flr', '0'];
            }
            $fields[] = ['PstCd', '0'];
            $fields[] = ['TwnNm', '0'];
        }
        $fields[] = ['Ctry', $country];
        foreach ($addressLines as $addressLine) {
            $fields[] = ['AdrLine', $addressLine];
        }

        return $fields;
    }

    private function renderCreditTransfer(
        string $painFormat,
        ?callable $configureTransfer = null,
        ?callable $configurePayment = null
    ): BaseDomBuilder {
        $payment = new PaymentInformation('P1', 'DE88500105173441451911', 'DEUTDEFFXXX', 'Origin');
        if ($configurePayment !== null) {
            $configurePayment($payment);
        }

        $transfer = new CustomerCreditTransferInformation(100, 'DE40500105174181777145', 'Bob');
        $transfer->setBic('DEUTDEFF');
        if ($configureTransfer !== null) {
            $configureTransfer($transfer);
        }
        $payment->addTransfer($transfer);

        $transferFile = new CustomerCreditTransferFile(new GroupHeader('MSG', 'Init'));
        $transferFile->addPaymentInformation($payment);
        $builder = new CustomerCreditTransferDomBuilder($painFormat);
        $transferFile->accept($builder);

        return $builder;
    }

    private function renderDirectDebit(
        string $painFormat,
        ?callable $configureTransfer = null,
        ?callable $configurePayment = null
    ): BaseDomBuilder {
        $payment = new PaymentInformation('P1', 'DE88500105173441451911', 'DEUTDEFFXXX', 'Origin');
        $payment->setSequenceType(PaymentInformation::S_ONEOFF);
        $payment->setCreditorId('DE67ZZZ00000123456');
        if ($configurePayment !== null) {
            $configurePayment($payment);
        }

        $transfer = new CustomerDirectDebitTransferInformation(100, 'DE40500105174181777145', 'Bob');
        $transfer->setBic('DEUTDEFF');
        $transfer->setMandateId('M1');
        $transfer->setMandateSignDate(new \DateTimeImmutable('2022-05-15'));
        if ($configureTransfer !== null) {
            $configureTransfer($transfer);
        }
        $payment->addTransfer($transfer);

        $transferFile = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Init'));
        $transferFile->addPaymentInformation($payment);
        $builder = new CustomerDirectDebitTransferDomBuilder($painFormat);
        $transferFile->accept($builder);

        return $builder;
    }

    /**
     * @return array<int, array{string, string}> Name and value of every element in the party's PstlAdr
     */
    private function address(BaseDomBuilder $builder, string $partyPath): array
    {
        $fields = [];
        foreach ($this->xpath($builder)->query($partyPath . '/ns:PstlAdr/*') as $node) {
            $fields[] = [$node->nodeName, $node->textContent];
        }

        return $fields;
    }

    private function xpath(BaseDomBuilder $builder): \DOMXPath
    {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $doc->loadXML($builder->asXml());
        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('ns', (string) $doc->documentElement->namespaceURI);

        return $xpath;
    }
}
