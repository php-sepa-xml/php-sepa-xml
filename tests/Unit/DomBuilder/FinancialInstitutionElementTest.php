<?php

namespace Digitick\Sepa\Tests\Unit\DomBuilder;

use Digitick\Sepa\DomBuilder\CustomerCreditTransferDomBuilder;
use Digitick\Sepa\DomBuilder\CustomerDirectDebitTransferDomBuilder;
use Digitick\Sepa\GroupHeader;
use Digitick\Sepa\PaymentInformation;
use Digitick\Sepa\TransferFile\CustomerCreditTransferFile;
use Digitick\Sepa\TransferFile\CustomerDirectDebitTransferFile;
use Digitick\Sepa\TransferInformation\CustomerCreditTransferInformation;
use Digitick\Sepa\TransferInformation\CustomerDirectDebitTransferInformation;
use Digitick\Sepa\Util\MessageFormat;
use PHPUnit\Framework\TestCase;

/**
 * Exercises the three branches of BaseDomBuilder::getFinancialInstitutionElement:
 *  - legacy <BIC>
 *  - <BICFI> (SCT variant 1 v>=4, SDD variant 1 v>=3)
 *  - <Othr><Id>NOTPROVIDED</Id></Othr> fallback when BIC is null or ''
 *
 * Read it together with IMPROVEMENTS.md #4 and open issue #233: when the
 * NOTPROVIDED strategy becomes pluggable these tests stake out the current
 * behaviour.
 */
class FinancialInstitutionElementTest extends TestCase
{
    /**
     * @dataProvider sctLegacyBicProvider
     */
    public function testSCTEmitsLegacyBicForVariant1BeforeV4(string $painFormat): void
    {
        $xpath = $this->sctXpath($painFormat, 'DEUTDEFF');

        $this->assertSame(1, $xpath->query('//ns:CdtTrfTxInf/ns:CdtrAgt/ns:FinInstnId/ns:BIC')->length);
        $this->assertSame(0, $xpath->query('//ns:CdtTrfTxInf/ns:CdtrAgt/ns:FinInstnId/ns:BICFI')->length);
        $this->assertSame(
            'DEUTDEFF',
            $xpath->evaluate('string(//ns:CdtTrfTxInf/ns:CdtrAgt/ns:FinInstnId/ns:BIC)')
        );
    }

    /**
     * @dataProvider sctBicfiProvider
     */
    public function testSCTEmitsBicfiForVariant1V4Plus(string $painFormat): void
    {
        $xpath = $this->sctXpath($painFormat, 'DEUTDEFF');

        $this->assertSame(1, $xpath->query('//ns:CdtTrfTxInf/ns:CdtrAgt/ns:FinInstnId/ns:BICFI')->length);
        $this->assertSame(0, $xpath->query('//ns:CdtTrfTxInf/ns:CdtrAgt/ns:FinInstnId/ns:BIC')->length);
        $this->assertSame(
            'DEUTDEFF',
            $xpath->evaluate('string(//ns:CdtTrfTxInf/ns:CdtrAgt/ns:FinInstnId/ns:BICFI)')
        );
    }

    /**
     * @dataProvider sctLegacyBicProvider
     * @dataProvider sctBicfiProvider
     */
    public function testSCTFallsBackToNotProvidedWhenBicIsNull(string $painFormat): void
    {
        $xpath = $this->sctXpath($painFormat, null);

        $this->assertSame(
            'NOTPROVIDED',
            $xpath->evaluate('string(//ns:CdtTrfTxInf/ns:CdtrAgt/ns:FinInstnId/ns:Othr/ns:Id)'),
            'NOTPROVIDED fallback expected for ' . $painFormat
        );
        $this->assertSame(0, $xpath->query('//ns:CdtTrfTxInf/ns:CdtrAgt/ns:FinInstnId/ns:BIC')->length);
        $this->assertSame(0, $xpath->query('//ns:CdtTrfTxInf/ns:CdtrAgt/ns:FinInstnId/ns:BICFI')->length);
    }

    /**
     * @dataProvider sddLegacyBicProvider
     */
    public function testSDDEmitsLegacyBicForVariant1BeforeV3(string $painFormat): void
    {
        $xpath = $this->sddXpath($painFormat, 'DEUTDEFF');

        $this->assertSame(1, $xpath->query('//ns:DrctDbtTxInf/ns:DbtrAgt/ns:FinInstnId/ns:BIC')->length);
        $this->assertSame(0, $xpath->query('//ns:DrctDbtTxInf/ns:DbtrAgt/ns:FinInstnId/ns:BICFI')->length);
    }

    /**
     * @dataProvider sddBicfiProvider
     */
    public function testSDDEmitsBicfiForVariant1V3Plus(string $painFormat): void
    {
        $xpath = $this->sddXpath($painFormat, 'DEUTDEFF');

        $this->assertSame(1, $xpath->query('//ns:DrctDbtTxInf/ns:DbtrAgt/ns:FinInstnId/ns:BICFI')->length);
        $this->assertSame(0, $xpath->query('//ns:DrctDbtTxInf/ns:DbtrAgt/ns:FinInstnId/ns:BIC')->length);
    }

    /**
     * @dataProvider sddBicfiProvider
     */
    public function testSDDFallsBackToNotProvidedWhenBicIsNull(string $painFormat): void
    {
        $xpath = $this->sddXpath($painFormat, null);

        $this->assertSame(
            'NOTPROVIDED',
            $xpath->evaluate('string(//ns:DrctDbtTxInf/ns:DbtrAgt/ns:FinInstnId/ns:Othr/ns:Id)')
        );
    }

    /**
     * @dataProvider allFormatsWithOmitFlagProvider
     */
    public function testEmptyStringBicRendersLikeNull(string $painFormat, bool $omitAgent): void
    {
        $cases = [
            'transfer' => [['', 'DEUTDEFFXXX'], [null, 'DEUTDEFFXXX']],
            'origin' => [['DEUTDEFF', ''], ['DEUTDEFF', null]],
            'both' => [['', ''], [null, null]],
        ];

        foreach ($cases as $level => [$empty, $null]) {
            $xml = $this->render($painFormat, $empty[0], $empty[1], $omitAgent);

            $this->assertSame(
                $this->render($painFormat, $null[0], $null[1], $omitAgent),
                $xml,
                sprintf("'' and null must render the same (%s BIC)", $level)
            );

            $xpath = $this->xpath($xml, $painFormat);
            $this->assertSame(0, $xpath->query('//ns:BIC[not(text())] | //ns:BICFI[not(text())]')->length);
            $this->assertSame(
                $omitAgent ? 0 : ($level === 'both' ? 2 : 1),
                $xpath->query('//ns:FinInstnId/ns:Othr/ns:Id[. = "NOTPROVIDED"]')->length
            );
        }
    }

    /**
     * The literal string is a BIC as far as the library is concerned.
     *
     * @dataProvider allFormatsWithOmitFlagProvider
     */
    public function testLiteralNotProvidedBicIsRenderedAsPassed(string $painFormat, bool $omitAgent): void
    {
        $xpath = $this->xpath($this->render($painFormat, 'NOTPROVIDED', 'NOTPROVIDED', $omitAgent), $painFormat);

        $this->assertSame(
            2,
            $xpath->query('//ns:FinInstnId/ns:BIC[. = "NOTPROVIDED"] | //ns:FinInstnId/ns:BICFI[. = "NOTPROVIDED"]')->length
        );
        $this->assertSame(0, $xpath->query('//ns:FinInstnId/ns:Othr')->length);
    }

    public static function allFormatsWithOmitFlagProvider(): iterable
    {
        foreach ((new MessageFormat('pain.001.001.09'))->getSupportedMessageFormats() as $painFormat) {
            yield $painFormat . ', flag off' => [$painFormat, false];
            yield $painFormat . ', flag on' => [$painFormat, true];
        }
    }

    public static function sctLegacyBicProvider(): iterable
    {
        return [
            'pain.001.001.03' => ['pain.001.001.03'],
        ];
    }

    public static function sctBicfiProvider(): iterable
    {
        return [
            'pain.001.001.09' => ['pain.001.001.09'],
            'pain.001.001.10' => ['pain.001.001.10'],
            'pain.001.001.11' => ['pain.001.001.11'],
            'pain.001.001.12' => ['pain.001.001.12'],
            'pain.001.001.13' => ['pain.001.001.13'],
        ];
    }

    public static function sddLegacyBicProvider(): iterable
    {
        return [
            'pain.008.001.02' => ['pain.008.001.02'],
        ];
    }

    public static function sddBicfiProvider(): iterable
    {
        return [
            'pain.008.001.09' => ['pain.008.001.09'],
            'pain.008.001.10' => ['pain.008.001.10'],
            'pain.008.001.11' => ['pain.008.001.11'],
            'pain.008.001.12' => ['pain.008.001.12'],
        ];
    }

    private function sctXpath(string $painFormat, ?string $transferBic): \DOMXPath
    {
        return $this->xpath($this->sctXml($painFormat, $transferBic), $painFormat);
    }

    private function sddXpath(string $painFormat, ?string $transferBic): \DOMXPath
    {
        return $this->xpath($this->sddXml($painFormat, $transferBic), $painFormat);
    }

    private function render(string $painFormat, ?string $transferBic, ?string $originBic, bool $omitAgent): string
    {
        return (new MessageFormat($painFormat))->isCreditTransfer()
            ? $this->sctXml($painFormat, $transferBic, $originBic, $omitAgent)
            : $this->sddXml($painFormat, $transferBic, $originBic, $omitAgent);
    }

    private function sctXml(
        string $painFormat,
        ?string $transferBic,
        ?string $originBic = 'DEUTDEFFXXX',
        bool $omitAgent = false
    ): string {
        $builder = new CustomerCreditTransferDomBuilder($painFormat);
        $builder->setOmitAgentElementIfBicMissing($omitAgent);

        $groupHeader = new GroupHeader('MSG', 'Init');
        $groupHeader->setCreationDateTimeFormat('2022-05-15\T10:00:00'); // constant, so output is comparable
        $transferFile = new CustomerCreditTransferFile($groupHeader);
        $payment = new PaymentInformation('P1', 'DE88500105173441451911', $originBic, 'Origin');
        $payment->setDueDate(new \DateTimeImmutable('2022-05-20'));
        $transferFile->addPaymentInformation($payment);

        $transfer = new CustomerCreditTransferInformation(100, 'DE40500105174181777145', 'Bob');
        if ($transferBic !== null) {
            $transfer->setBic($transferBic);
        }
        $payment->addTransfer($transfer);

        $transferFile->accept($builder);

        return $builder->asXml();
    }

    private function sddXml(
        string $painFormat,
        ?string $transferBic,
        ?string $originBic = 'DEUTDEFFXXX',
        bool $omitAgent = false
    ): string {
        $builder = new CustomerDirectDebitTransferDomBuilder($painFormat);
        $builder->setOmitAgentElementIfBicMissing($omitAgent);

        $groupHeader = new GroupHeader('MSG', 'Init');
        $groupHeader->setCreationDateTimeFormat('2022-05-15\T10:00:00'); // constant, so output is comparable
        $transferFile = new CustomerDirectDebitTransferFile($groupHeader);
        $payment = new PaymentInformation('P1', 'DE88500105173441451911', $originBic, 'Origin');
        $payment->setDueDate(new \DateTimeImmutable('2022-05-20'));
        $payment->setSequenceType(PaymentInformation::S_ONEOFF);
        $payment->setCreditorId('DE67ZZZ00000123456');
        $transferFile->addPaymentInformation($payment);

        $transfer = new CustomerDirectDebitTransferInformation(100, 'DE40500105174181777145', 'Bob');
        $transfer->setMandateId('M1');
        $transfer->setMandateSignDate(new \DateTimeImmutable('2022-05-15'));
        if ($transferBic !== null) {
            $transfer->setBic($transferBic);
        }
        $payment->addTransfer($transfer);

        $transferFile->accept($builder);

        return $builder->asXml();
    }

    private function xpath(string $xml, string $painFormat): \DOMXPath
    {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $doc->loadXML($xml);
        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('ns', sprintf('urn:iso:std:iso:20022:tech:xsd:%s', $painFormat));

        return $xpath;
    }
}
