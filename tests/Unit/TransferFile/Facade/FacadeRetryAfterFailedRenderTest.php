<?php

namespace Digitick\Sepa\Tests\Unit\TransferFile\Facade;

use Digitick\Sepa\Exception\InvalidTransferFileConfiguration;
use Digitick\Sepa\PaymentInformation;
use Digitick\Sepa\TransferFile\Facade\BaseCustomerTransferFileFacade;
use Digitick\Sepa\TransferFile\Factory\TransferFileFacadeFactory;
use Digitick\Sepa\TransferInformation\CustomerDirectDebitTransferInformation;
use PHPUnit\Framework\TestCase;

/**
 * A render that fails validation leaves the payments attached to the transfer
 * file. Rendering again after fixing the input must not attach them a second
 * time, otherwise every payment is written twice.
 */
class FacadeRetryAfterFailedRenderTest extends TestCase
{
    public function testCustomerCreditRetryAfterFailedRenderWritesEachPaymentOnce(): void
    {
        $credit = TransferFileFacadeFactory::createCustomerCredit('test123', 'Me', 'pain.001.001.09');
        $credit->addPaymentInfo('firstPayment', $this->creditPaymentInfo('firstPayment'));

        $this->assertRenderFails($credit);

        $credit->addTransfer('firstPayment', $this->creditTransfer(500));

        $this->assertRenderedOnce($credit, 1, 1, '5.00');
    }

    public function testCustomerCreditPaymentAddedAfterFailedRenderIsWritten(): void
    {
        $credit = TransferFileFacadeFactory::createCustomerCredit('test123', 'Me', 'pain.001.001.09');
        $credit->addPaymentInfo('firstPayment', $this->creditPaymentInfo('firstPayment'));

        $this->assertRenderFails($credit);

        $credit->addTransfer('firstPayment', $this->creditTransfer(500));
        $credit->addPaymentInfo('secondPayment', $this->creditPaymentInfo('secondPayment'));
        $credit->addTransfer('secondPayment', $this->creditTransfer(700));
        $credit->addTransfer('secondPayment', $this->creditTransfer(300));

        $this->assertRenderedOnce($credit, 2, 3, '15.00');
    }

    public function testCustomerCreditRepeatedFailedRendersDoNotAccumulate(): void
    {
        $credit = TransferFileFacadeFactory::createCustomerCredit('test123', 'Me', 'pain.001.001.09');
        $credit->addPaymentInfo('firstPayment', $this->creditPaymentInfo('firstPayment'));

        $this->assertRenderFails($credit);
        $this->assertRenderFails($credit);
        $this->assertRenderFails($credit);

        $credit->addTransfer('firstPayment', $this->creditTransfer(500));

        $this->assertRenderedOnce($credit, 1, 1, '5.00');
    }

    public function testDirectDebitRetryAfterFailedRenderWritesEachPaymentOnce(): void
    {
        $directDebit = TransferFileFacadeFactory::createDirectDebit('test123', 'Me', 'pain.008.001.08');
        $payment = $directDebit->addPaymentInfo('firstPayment', [
            'id' => 'firstPayment',
            'creditorName' => 'My Company',
            'creditorAccountIBAN' => 'FI1350001540000056',
            'creditorAgentBIC' => 'PSSTFRPPMON',
            'seqType' => '',
            'creditorId' => 'DE21WVM1234567890',
        ]);
        $directDebit->addTransfer('firstPayment', [
            'amount' => 500,
            'debtorIban' => 'FI1350001540000056',
            'debtorBic' => 'OKOYFIHH',
            'debtorName' => 'Their Company',
            'debtorMandate' => 'AB12345',
            'debtorMandateSignDate' => '13.10.2012',
            'remittanceInformation' => 'x',
        ]);

        $this->assertRenderFails($directDebit);

        $payment->setSequenceType(PaymentInformation::S_ONEOFF);

        $this->assertRenderedOnce($directDebit, 1, 1, '5.00');
    }

    public function testDirectDebitRetryAfterTheDomBuilderThrewStartsFromAnEmptyDocument(): void
    {
        // In pain.008.003.02 an amended debtor account without the original IBAN is only rejected
        // by the DomBuilder, after the group header and the payment were already written.
        $directDebit = TransferFileFacadeFactory::createDirectDebit('test123', 'Me', 'pain.008.003.02');
        $directDebit->addPaymentInfo('firstPayment', [
            'id' => 'firstPayment',
            'creditorName' => 'My Company',
            'creditorAccountIBAN' => 'FI1350001540000056',
            'creditorAgentBIC' => 'PSSTFRPPMON',
            'seqType' => PaymentInformation::S_ONEOFF,
            'creditorId' => 'DE21WVM1234567890',
        ]);
        $transfer = $directDebit->addTransfer('firstPayment', [
            'amount' => 500,
            'debtorIban' => 'FI1350001540000056',
            'debtorBic' => 'OKOYFIHH',
            'debtorName' => 'Their Company',
            'debtorMandate' => 'AB12345',
            'debtorMandateSignDate' => '13.10.2012',
            'remittanceInformation' => 'x',
            'amendedDebtorAccount' => true,
        ]);

        $this->assertRenderFails($directDebit);

        $this->assertInstanceOf(CustomerDirectDebitTransferInformation::class, $transfer);
        $transfer->setOriginalDebtorIban('FI1350001540000056');

        $this->assertRenderedOnce($directDebit, 1, 1, '5.00');
        $this->assertSame(1, substr_count($directDebit->asXML(), '<CstmrDrctDbtInitn>'));
    }

    private function assertRenderFails(BaseCustomerTransferFileFacade $facade): void
    {
        try {
            $facade->asXML();
            $this->fail('The first render was expected to fail validation');
        } catch (InvalidTransferFileConfiguration $exception) {
            $this->addToAssertionCount(1);
        }
    }

    private function assertRenderedOnce(
        BaseCustomerTransferFileFacade $facade,
        int $expectedPayments,
        int $expectedTransfers,
        string $expectedControlSum
    ): void {
        $xml = $facade->asXML();

        $this->assertSame($expectedPayments, substr_count($xml, '<PmtInf>'), 'Number of PmtInf elements');
        $this->assertSame(
            $expectedTransfers,
            substr_count($xml, '<CdtTrfTxInf>') + substr_count($xml, '<DrctDbtTxInf>'),
            'Number of transactions'
        );
        $this->assertSame(1, preg_match('#<GrpHdr>.*?<NbOfTxs>(\d+)</NbOfTxs>.*?<CtrlSum>([\d.]+)</CtrlSum>.*?</GrpHdr>#s', $xml, $matches));
        $this->assertSame((string) $expectedTransfers, $matches[1], 'GrpHdr/NbOfTxs');
        $this->assertSame($expectedControlSum, $matches[2], 'GrpHdr/CtrlSum');
        $this->assertSame([], $facade->getSchemaValidationErrors());
        $this->assertSame($xml, $facade->asXML(), 'Rendering again must return the same document');
    }

    /**
     * @return array<string, string>
     */
    private function creditPaymentInfo(string $id): array
    {
        return [
            'id' => $id,
            'debtorName' => 'My Company',
            'debtorAccountIBAN' => 'FI1350001540000056',
            'debtorAgentBIC' => 'PSSTFRPPMON',
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function creditTransfer(int $amount): array
    {
        return [
            'amount' => $amount,
            'creditorIban' => 'FI1350001540000056',
            'creditorBic' => 'OKOYFIHH',
            'creditorName' => 'Their Company',
            'remittanceInformation' => 'Purpose of this credit',
        ];
    }
}
