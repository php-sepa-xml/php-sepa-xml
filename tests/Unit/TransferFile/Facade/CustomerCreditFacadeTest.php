<?php

namespace Digitick\Sepa\Tests\Unit\TransferFile\Facade;

use Digitick\Sepa\TransferFile\Factory\TransferFileFacadeFactory;
use DomDocument;
use PHPUnit\Framework\TestCase;

/**
 * Class CustomerCreditFacadeTest
 */
class CustomerCreditFacadeTest extends TestCase
{
    /**
     * Test creation of file via Factory and Facade
     *
     * @dataProvider schemaProvider
     */
    public function testValidFileCreationWithFacade(string $schema): void
    {
        $credit = TransferFileFacadeFactory::createCustomerCredit('test123', 'Me', $schema);
        $paymentInformation = $credit->addPaymentInfo(
            'firstPayment',
            [
                'id' => 'firstPayment',
                'debtorName' => 'My Company',
                'debtorAccountIBAN' => 'FI1350001540000056',
                'debtorAgentBIC' => 'PSSTFRPPMON',
            ]
        );
        $paymentInformation->setBatchBooking(true);

        $credit->addTransfer(
            'firstPayment',
            [
                'amount' => 500,
                'creditorIban' => 'FI1350001540000056',
                'creditorBic' => 'OKOYFIHH',
                'creditorName' => 'Their Company',
                'remittanceInformation' => 'Purpose of this credit',
                'instructionId' => 'Instruction Identification',
            ]
        );

        $xml = $credit->asXML();
        $this->assertInstanceOf(DomDocument::class, $credit->asDOC());

        $domDoc = new DOMDocument('1.0', 'UTF-8');
        $domDoc->loadXML($xml);
        $this->assertTrue($domDoc->schemaValidate(XSD_DIR . $schema . '.xsd'));

    }

    /**
     * Test creation of file via Factory and Facade
     *
     * @dataProvider schemaProviderEmptyBic
     */
    public function testValidFileCreationWithFacadeWithoutDebtorBic(string $schema): void
    {
        $dom = new DOMDocument('1.0', 'UTF-8');

        $credit = TransferFileFacadeFactory::createCustomerCredit('test123', 'Me', $schema);
        $paymentInformation = $credit->addPaymentInfo(
            'firstPayment',
            [
                'id' => 'firstPayment',
                'debtorName' => 'My Company',
                'debtorAccountIBAN' => 'FI1350001540000056',
            ]
        );
        $paymentInformation->setBatchBooking(true);

        $credit->addTransfer(
            'firstPayment',
            [
                'amount' => 500,
                'creditorIban' => 'FI1350001540000056',
                'creditorName' => 'Their Company',
                'remittanceInformation' => 'Purpose of this credit',
                'instructionId' => 'Instruction Identification',
            ]
        );

        $dom->loadXML($credit->asXML());
        $this->assertTrue($dom->schemaValidate(XSD_DIR . $schema . '.xsd'));
    }

    public static function schemaProvider(): iterable
    {
        return [
            'pain.001.001.03' => ['pain.001.001.03'],
            'pain.001.001.04' => ['pain.001.001.04'],
            'pain.001.001.05' => ['pain.001.001.05'],
            'pain.001.001.06' => ['pain.001.001.06'],
            'pain.001.001.07' => ['pain.001.001.07'],
            'pain.001.001.08' => ['pain.001.001.08'],
            'pain.001.001.09' => ['pain.001.001.09'],
            'pain.001.001.10' => ['pain.001.001.10'],
            'pain.001.001.11' => ['pain.001.001.11'],
            'pain.001.001.12' => ['pain.001.001.12'],
            'pain.001.001.13' => ['pain.001.001.13'],
            'pain.001.002.03' => ['pain.001.002.03'],
            'pain.001.003.03' => ['pain.001.003.03'],
        ];
    }

    public static function schemaProviderEmptyBic(): iterable
    {
        return [
            'pain.001.001.03' => ['pain.001.001.03'],
            'pain.001.001.04' => ['pain.001.001.04'],
            'pain.001.001.05' => ['pain.001.001.05'],
            'pain.001.001.06' => ['pain.001.001.06'],
            'pain.001.001.07' => ['pain.001.001.07'],
            'pain.001.001.08' => ['pain.001.001.08'],
            'pain.001.001.09' => ['pain.001.001.09'],
            'pain.001.001.10' => ['pain.001.001.10'],
            'pain.001.001.11' => ['pain.001.001.11'],
            'pain.001.001.12' => ['pain.001.001.12'],
            'pain.001.001.13' => ['pain.001.001.13'],
        ];
    }

    public function testDebtorAndCreditorAddressesEndUpOnTheRightParty(): void
    {
        $xpath = $this->renderWithAddressKeys(
            [
                'debtorStreetName' => 'Main Street',
                'debtorBuildingNumber' => '14',
                'debtorPostCode' => '1010',
                'debtorTownName' => 'Vienna',
                'debtorCountry' => 'AT',
            ],
            ['creditorCountry' => 'FI', 'creditorAdrLine' => ['Line 1', 'Line 2']]
        );

        $this->assertSame('Main Street141010ViennaAT', $this->compact($xpath, '//ns:Dbtr/ns:PstlAdr'));
        $this->assertSame('FILine 1Line 2', $this->compact($xpath, '//ns:Cdtr/ns:PstlAdr'));
    }

    public function testMisnamedDebtorKeysStillSetTheCreditorAddress(): void
    {
        $xpath = $this->renderWithAddressKeys([], ['debtorCountry' => 'FI', 'debtorAdrLine' => 'Line 1']);

        $this->assertSame(0, $xpath->query('//ns:Dbtr/ns:PstlAdr')->length);
        $this->assertSame('FILine 1', $this->compact($xpath, '//ns:Cdtr/ns:PstlAdr'));
    }

    public function testCreditorKeysWinOverMisnamedDebtorKeys(): void
    {
        $xpath = $this->renderWithAddressKeys([], [
            'creditorCountry' => 'FI',
            'debtorCountry' => 'AT',
            'creditorAdrLine' => 'New',
            'debtorAdrLine' => 'Old',
        ]);

        $this->assertSame('FINew', $this->compact($xpath, '//ns:Cdtr/ns:PstlAdr'));
    }

    private function renderWithAddressKeys(array $paymentKeys, array $transferKeys): \DOMXPath
    {
        $credit = TransferFileFacadeFactory::createCustomerCredit('test123', 'Me', 'pain.001.001.09');
        $credit->addPaymentInfo('firstPayment', [
            'id' => 'firstPayment',
            'debtorName' => 'My Company',
            'debtorAccountIBAN' => 'FI1350001540000056',
            'debtorAgentBIC' => 'PSSTFRPPMON',
        ] + $paymentKeys);
        $credit->addTransfer('firstPayment', [
            'amount' => 500,
            'creditorIban' => 'FI1350001540000056',
            'creditorBic' => 'OKOYFIHH',
            'creditorName' => 'Their Company',
            'remittanceInformation' => 'Purpose of this credit',
        ] + $transferKeys);

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->loadXML($credit->asXML());
        $this->assertTrue($doc->schemaValidate(XSD_DIR . 'pain.001.001.09.xsd'));

        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('ns', 'urn:iso:std:iso:20022:tech:xsd:pain.001.001.09');

        return $xpath;
    }

    private function compact(\DOMXPath $xpath, string $path): string
    {
        return (string) preg_replace('/\s*\n\s*/', '', $xpath->evaluate("string($path)"));
    }

    public function testAddPaymentInfoThrowsWhenNameAlreadyExists(): void
    {
        $credit = TransferFileFacadeFactory::createCustomerCredit('test123', 'Me', 'pain.001.001.09');
        $credit->addPaymentInfo('firstPayment', [
            'id' => 'firstPayment',
            'debtorName' => 'Me',
            'debtorAccountIBAN' => 'FI1350001540000056',
            'debtorAgentBIC' => 'PSSTFRPPMON',
        ]);

        $this->expectException(\Digitick\Sepa\Exception\InvalidArgumentException::class);
        $this->expectExceptionMessage('Payment with the name firstPayment already exists');
        $credit->addPaymentInfo('firstPayment', [
            'id' => 'firstPayment',
            'debtorName' => 'Me',
            'debtorAccountIBAN' => 'FI1350001540000056',
        ]);
    }

    public function testAddTransferThrowsWhenPaymentDoesNotExist(): void
    {
        $credit = TransferFileFacadeFactory::createCustomerCredit('test123', 'Me', 'pain.001.001.09');

        $this->expectException(\Digitick\Sepa\Exception\InvalidArgumentException::class);
        $this->expectExceptionMessage('Payment with the name missing does not exists');
        $credit->addTransfer('missing', [
            'amount' => 500,
            'creditorIban' => 'FI1350001540000056',
            'creditorName' => 'Their Company',
            'remittanceInformation' => 'x',
        ]);
    }
}
