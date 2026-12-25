<?php

namespace Digitick\Sepa\Tests\Unit\TransferFile;

use DateTimeImmutable;
use Digitick\Sepa\DomBuilder\BaseDomBuilder;
use Digitick\Sepa\DomBuilder\CustomerCreditTransferDomBuilder;
use Digitick\Sepa\DomBuilder\CustomerDirectDebitTransferDomBuilder;
use Digitick\Sepa\GroupHeader;
use Digitick\Sepa\PaymentInformation;
use Digitick\Sepa\TransferFile\BaseTransferFile;
use Digitick\Sepa\TransferFile\CustomerCreditTransferFile;
use Digitick\Sepa\TransferFile\CustomerDirectDebitTransferFile;
use Digitick\Sepa\TransferFile\Factory\TransferFileFacadeFactory;
use Digitick\Sepa\TransferInformation\BaseTransferInformation;
use Digitick\Sepa\TransferInformation\CustomerCreditTransferInformation;
use Digitick\Sepa\TransferInformation\CustomerDirectDebitTransferInformation;
use PHPUnit\Framework\TestCase;

/**
 * The group header totals must equal the sum of the attached payments, whatever
 * the order in which payments and transfers were added.
 */
class GroupHeaderTotalsTest extends TestCase
{
    private const IBAN = 'DE12500105170648489890';

    /**
     * @dataProvider painFormatProvider
     */
    public function testTotalsWhenTransfersAreAddedBeforeThePaymentIsAttached(string $painFormat): void
    {
        $file = $this->newFile($painFormat);
        foreach ([[500, 700], [1050]] as $index => $amounts) {
            $payment = $this->newPayment('pay' . $index);
            $this->addTransfers($painFormat, $payment, $amounts);
            $file->addPaymentInformation($payment);
        }

        $this->assertRenderedTotals('3', '22.50', $this->render($file, $painFormat));
    }

    /**
     * @dataProvider painFormatProvider
     */
    public function testTotalsWhenTransfersAreAddedAfterThePaymentIsAttached(string $painFormat): void
    {
        $file = $this->newFile($painFormat);
        foreach ([[500, 700], [1050]] as $index => $amounts) {
            $payment = $this->newPayment('pay' . $index);
            $file->addPaymentInformation($payment);
            $this->addTransfers($painFormat, $payment, $amounts);
        }

        $this->assertRenderedTotals('3', '22.50', $this->render($file, $painFormat));
    }

    /**
     * @dataProvider painFormatProvider
     */
    public function testTotalsWhenTransfersAreAddedBeforeAndAfterThePaymentIsAttached(string $painFormat): void
    {
        $file = $this->newFile($painFormat);
        $payment = $this->newPayment('pay1');
        $this->addTransfers($painFormat, $payment, [500]);
        $file->addPaymentInformation($payment);
        $this->addTransfers($painFormat, $payment, [700]);

        $this->assertRenderedTotals('2', '12.00', $this->render($file, $painFormat));
    }

    /**
     * @dataProvider painFormatProvider
     */
    public function testRenderingTwiceDoesNotAccumulateTotals(string $painFormat): void
    {
        $file = $this->newFile($painFormat);
        $payment = $this->newPayment('pay1');
        $this->addTransfers($painFormat, $payment, [500, 700]);
        $file->addPaymentInformation($payment);

        $this->assertRenderedTotals('2', '12.00', $this->render($file, $painFormat));
        $this->assertRenderedTotals('2', '12.00', $this->render($file, $painFormat));

        $this->addTransfers($painFormat, $payment, [300]);
        $this->assertRenderedTotals('3', '15.00', $this->render($file, $painFormat));
    }

    /**
     * @dataProvider painFormatProvider
     */
    public function testTotalsSetByHandAreOverwrittenWhenRendering(string $painFormat): void
    {
        $file = $this->newFile($painFormat);
        $payment = $this->newPayment('pay1');
        $this->addTransfers($painFormat, $payment, [500, 700]);
        $file->addPaymentInformation($payment);

        $file->getGroupHeader()->setNumberOfTransactions(99);
        $file->getGroupHeader()->setControlSumCents(99999);

        $this->assertRenderedTotals('2', '12.00', $this->render($file, $painFormat));
        $this->assertSame(2, $file->getGroupHeader()->getNumberOfTransactions());
        $this->assertSame(1200, $file->getGroupHeader()->getControlSumCents());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function painFormatProvider(): iterable
    {
        yield 'credit transfer' => ['pain.001.001.09'];
        yield 'direct debit' => ['pain.008.001.08'];
    }

    public function testCreditTransferFacadeTotals(): void
    {
        $facade = TransferFileFacadeFactory::createCustomerCredit('MSG', 'Acme', 'pain.001.001.09');
        foreach (['pay1' => [500, 700], 'pay2' => [1050]] as $name => $amounts) {
            $facade->addPaymentInfo($name, [
                'id' => $name,
                'debtorName' => 'Origin',
                'debtorAccountIBAN' => self::IBAN,
                'debtorAgentBIC' => 'DEUTDEFF',
            ]);
            foreach ($amounts as $amount) {
                $facade->addTransfer($name, [
                    'amount' => $amount,
                    'creditorIban' => self::IBAN,
                    'creditorName' => 'Alice',
                    'remittanceInformation' => 'Invoice 1',
                ]);
            }
        }

        $this->assertRenderedTotals('3', '22.50', $facade->asXML());
    }

    public function testDirectDebitFacadeTotals(): void
    {
        $facade = TransferFileFacadeFactory::createDirectDebit('MSG', 'Acme', 'pain.008.001.08');
        foreach (['pay1' => [500, 700], 'pay2' => [1050]] as $name => $amounts) {
            $facade->addPaymentInfo($name, [
                'id' => $name,
                'creditorName' => 'Origin',
                'creditorAccountIBAN' => self::IBAN,
                'creditorAgentBIC' => 'DEUTDEFF',
                'seqType' => PaymentInformation::S_ONEOFF,
                'creditorId' => 'DE67ZZZ00000123456',
            ]);
            foreach ($amounts as $amount) {
                $facade->addTransfer($name, [
                    'amount' => $amount,
                    'debtorIban' => self::IBAN,
                    'debtorName' => 'Alice',
                    'debtorMandate' => 'M1',
                    'debtorMandateSignDate' => '2022-05-15',
                    'remittanceInformation' => 'Invoice 1',
                ]);
            }
        }

        $this->assertRenderedTotals('3', '22.50', $facade->asXML());
    }

    private function assertRenderedTotals(string $numberOfTransactions, string $controlSum, string $xml): void
    {
        $doc = new \DOMDocument();
        $doc->loadXML($xml);
        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('sepa', $doc->documentElement->namespaceURI);

        $this->assertSame($numberOfTransactions, $xpath->evaluate('string(//sepa:GrpHdr/sepa:NbOfTxs)'));
        $this->assertSame($controlSum, $xpath->evaluate('string(//sepa:GrpHdr/sepa:CtrlSum)'));
        $this->assertSame((float) $numberOfTransactions, $xpath->evaluate('sum(//sepa:PmtInf/sepa:NbOfTxs)'));
        $this->assertSame((float) $controlSum, $xpath->evaluate('sum(//sepa:PmtInf/sepa:CtrlSum)'));
    }

    private function render(BaseTransferFile $file, string $painFormat): string
    {
        $domBuilder = $this->newDomBuilder($painFormat);
        $file->accept($domBuilder);
        $this->assertSame([], $domBuilder->getSchemaValidationErrors());

        return $domBuilder->asXml();
    }

    private function newDomBuilder(string $painFormat): BaseDomBuilder
    {
        return $this->isDirectDebit($painFormat)
            ? new CustomerDirectDebitTransferDomBuilder($painFormat)
            : new CustomerCreditTransferDomBuilder($painFormat);
    }

    private function newFile(string $painFormat): BaseTransferFile
    {
        $header = new GroupHeader('MSG', 'Acme');

        return $this->isDirectDebit($painFormat)
            ? new CustomerDirectDebitTransferFile($header)
            : new CustomerCreditTransferFile($header);
    }

    private function newPayment(string $id): PaymentInformation
    {
        $payment = new PaymentInformation($id, self::IBAN, 'DEUTDEFF', 'Origin');
        $payment->setSequenceType(PaymentInformation::S_ONEOFF);
        $payment->setCreditorId('DE67ZZZ00000123456');

        return $payment;
    }

    /**
     * @param int[] $amounts
     */
    private function addTransfers(string $painFormat, PaymentInformation $payment, array $amounts): void
    {
        foreach ($amounts as $amount) {
            $payment->addTransfer($this->newTransfer($painFormat, $amount));
        }
    }

    private function newTransfer(string $painFormat, int $amount): BaseTransferInformation
    {
        if ($this->isDirectDebit($painFormat)) {
            $transfer = new CustomerDirectDebitTransferInformation($amount, self::IBAN, 'Alice');
            $transfer->setMandateId('M1');
            $transfer->setMandateSignDate(new DateTimeImmutable('2022-05-15'));
        } else {
            $transfer = new CustomerCreditTransferInformation($amount, self::IBAN, 'Alice');
        }
        $transfer->setRemittanceInformation('Invoice 1');

        return $transfer;
    }

    private function isDirectDebit(string $painFormat): bool
    {
        return strpos($painFormat, 'pain.008') === 0;
    }
}
