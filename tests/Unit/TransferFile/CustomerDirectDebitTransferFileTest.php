<?php

namespace Digitick\Sepa\Tests\Unit\TransferFile;

use DateTimeImmutable;
use Digitick\Sepa\DomBuilder\CustomerDirectDebitTransferDomBuilder;
use Digitick\Sepa\Exception\InvalidTransferFileConfiguration;
use Digitick\Sepa\Exception\InvalidTransferTypeException;
use Digitick\Sepa\GroupHeader;
use Digitick\Sepa\PaymentInformation;
use Digitick\Sepa\TransferFile\CustomerDirectDebitTransferFile;
use Digitick\Sepa\TransferInformation\CustomerCreditTransferInformation;
use Digitick\Sepa\TransferInformation\CustomerDirectDebitTransferInformation;
use PHPUnit\Framework\TestCase;

class CustomerDirectDebitTransferFileTest extends TestCase
{
    public function testAddPaymentInformationForcesDdPaymentMethod(): void
    {
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $payment = $this->newValidPayment();

        $file->addPaymentInformation($payment);

        $this->assertSame('DD', $payment->getPaymentMethod());
    }

    public function testAddPaymentInformationAccumulatesGroupHeaderCounters(): void
    {
        $header = new GroupHeader('MSG', 'Acme');
        $file = new CustomerDirectDebitTransferFile($header);

        $payment = $this->newValidPayment();
        $payment->addTransfer($this->newValidTransfer(100));
        $payment->addTransfer($this->newValidTransfer(250));

        $file->addPaymentInformation($payment);

        $this->assertSame(2, $header->getNumberOfTransactions());
        $this->assertSame(350, $header->getControlSumCents());
    }

    public function testValidateThrowsWhenNoPaymentInformationAdded(): void
    {
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));

        $this->expectException(InvalidTransferFileConfiguration::class);
        $file->validate();
    }

    public function testValidateThrowsWhenSequenceTypeMissing(): void
    {
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $payment = $this->newValidPayment();
        // Clear the field the factory helper pre-sets.
        $payment->setSequenceType('');
        $file->addPaymentInformation($payment);

        $this->expectException(InvalidTransferFileConfiguration::class);
        $this->expectExceptionMessage('SequenceType');
        $file->validate();
    }

    public function testValidateThrowsWhenCreditorIdMissing(): void
    {
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $payment = new PaymentInformation('pay1', 'DE12', 'BIC', 'Origin');
        $payment->setSequenceType(PaymentInformation::S_ONEOFF);
        // Deliberately omit setCreditorId().
        $file->addPaymentInformation($payment);

        $this->expectException(InvalidTransferFileConfiguration::class);
        $this->expectExceptionMessage('CreditorSchemeId');
        $file->validate();
    }

    public function testValidateThrowsWhenTransferIsWrongType(): void
    {
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $payment = $this->newValidPayment();
        $payment->addTransfer(new CustomerCreditTransferInformation(100, 'DE12', 'Alice'));
        $file->addPaymentInformation($payment);

        $this->expectException(InvalidTransferTypeException::class);
        $file->validate();
    }

    public function testValidateAcceptsValidFile(): void
    {
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $payment = $this->newValidPayment();
        $payment->addTransfer($this->newValidTransfer(100));
        $file->addPaymentInformation($payment);

        $file->validate();
        $this->addToAssertionCount(1);
    }

    public function testValidateAcceptsMaximumEurAmount(): void
    {
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $payment = $this->newValidPayment();
        $payment->addTransfer($this->newValidTransfer(99999999999));
        $file->addPaymentInformation($payment);

        $file->validate();
        $this->addToAssertionCount(1);
    }

    public function testValidateThrowsWhenEurAmountExceedsMaximum(): void
    {
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $payment = $this->newValidPayment();
        $payment->addTransfer($this->newValidTransfer(100000000000));
        $file->addPaymentInformation($payment);

        $this->expectException(InvalidTransferFileConfiguration::class);
        $this->expectExceptionMessage('EUR transfer amount must not exceed 99999999999 cents, got: 100000000000');
        $file->validate();
    }

    public function testValidateAcceptsAmountAboveEurMaximumForOtherCurrencies(): void
    {
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $transfer = $this->newValidTransfer(150000000000);
        $transfer->setCurrency('HUF');
        $payment = $this->newValidPayment();
        $payment->addTransfer($transfer);
        $file->addPaymentInformation($payment);

        $file->validate();
        $this->addToAssertionCount(1);
    }

    public function testValidateThrowsWhenPaymentHasNoTransfers(): void
    {
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $file->addPaymentInformation($this->newValidPayment());

        $this->expectException(InvalidTransferFileConfiguration::class);
        $this->expectExceptionMessage('PaymentInformation must at least contain one payment');
        $file->validate();
    }

    public function testValidateThrowsWhenSecondPaymentHasNoTransfers(): void
    {
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $payment = $this->newValidPayment();
        $payment->addTransfer($this->newValidTransfer(100));
        $file->addPaymentInformation($payment);
        $file->addPaymentInformation($this->newValidPayment());

        $this->expectException(InvalidTransferFileConfiguration::class);
        $this->expectExceptionMessage('PaymentInformation must at least contain one payment');
        $file->validate();
    }

    public function testValidateThrowsWhenMandateIdMissing(): void
    {
        $transfer = new CustomerDirectDebitTransferInformation(100, 'DE12', 'Debtor', 'E2E-1');
        $transfer->setMandateSignDate(new DateTimeImmutable('2022-05-15'));
        $file = $this->newFileWithTransfers($transfer);

        $this->expectException(InvalidTransferFileConfiguration::class);
        $this->expectExceptionMessage('Transfer must contain a mandate ID, set it via setMandateId (EndToEndId: E2E-1)');
        $file->validate();
    }

    public function testValidateThrowsWhenMandateIdEmpty(): void
    {
        $transfer = new CustomerDirectDebitTransferInformation(100, 'DE12', 'Debtor', 'E2E-1');
        $transfer->setMandateId('');
        $transfer->setMandateSignDate(new DateTimeImmutable('2022-05-15'));
        $file = $this->newFileWithTransfers($transfer);

        $this->expectException(InvalidTransferFileConfiguration::class);
        $this->expectExceptionMessage('Transfer must contain a mandate ID, set it via setMandateId (EndToEndId: E2E-1)');
        $file->validate();
    }

    /**
     * The default sanitiser turns characters such as "_" into spaces, so these
     * all end up as a blank mandate ID.
     *
     * @dataProvider provideBlankMandateIds
     */
    public function testValidateThrowsWhenMandateIdIsBlank(string $mandateId): void
    {
        $transfer = new CustomerDirectDebitTransferInformation(100, 'DE12', 'Debtor', 'E2E-1');
        $transfer->setMandateId($mandateId);
        $transfer->setMandateSignDate(new DateTimeImmutable('2022-05-15'));
        $file = $this->newFileWithTransfers($transfer);

        $this->expectException(InvalidTransferFileConfiguration::class);
        $this->expectExceptionMessage('Transfer must contain a mandate ID, set it via setMandateId (EndToEndId: E2E-1)');
        $file->validate();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideBlankMandateIds(): iterable
    {
        yield 'spaces' => ['   '];
        yield 'tab' => ["\t"];
        yield 'characters the sanitiser replaces' => ['___'];
    }

    public function testValidateAcceptsMandateIdZero(): void
    {
        $transfer = new CustomerDirectDebitTransferInformation(100, 'DE12', 'Debtor', 'E2E-1');
        $transfer->setMandateId('0');
        $transfer->setMandateSignDate(new DateTimeImmutable('2022-05-15'));
        $file = $this->newFileWithTransfers($transfer);

        $file->validate();
        $this->addToAssertionCount(1);
    }

    public function testValidateThrowsWhenMandateSignDateMissing(): void
    {
        $transfer = new CustomerDirectDebitTransferInformation(100, 'DE12', 'Debtor', 'E2E-1');
        $transfer->setMandateId('M1');
        $file = $this->newFileWithTransfers($transfer);

        $this->expectException(InvalidTransferFileConfiguration::class);
        $this->expectExceptionMessage('Transfer must contain a mandate sign date, set it via setMandateSignDate (EndToEndId: E2E-1)');
        $file->validate();
    }

    public function testValidateThrowsWhenSecondTransferIsIncomplete(): void
    {
        $transfer = new CustomerDirectDebitTransferInformation(100, 'DE12', 'Debtor', 'E2E-2');
        $transfer->setMandateSignDate(new DateTimeImmutable('2022-05-15'));
        $file = $this->newFileWithTransfers($this->newValidTransfer(100), $transfer);

        $this->expectException(InvalidTransferFileConfiguration::class);
        $this->expectExceptionMessage('Transfer must contain a mandate ID, set it via setMandateId (EndToEndId: E2E-2)');
        $file->validate();
    }

    public function testMandateIdWithSurroundingSpacesIsAcceptedAndWrittenUnchanged(): void
    {
        $payment = new PaymentInformation('pay1', 'DE88500105173441451911', 'DEUTDEFFXXX', 'Origin');
        $payment->setSequenceType(PaymentInformation::S_ONEOFF);
        $payment->setCreditorId('DE67ZZZ00000123456');
        $transfer = new CustomerDirectDebitTransferInformation(100, 'DE40500105174181777145', 'Debtor', 'E2E-1');
        $transfer->setBic('DEUTDEFF');
        $transfer->setMandateId(' M1 ');
        $transfer->setMandateSignDate(new DateTimeImmutable('2022-05-15'));
        $payment->addTransfer($transfer);
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $file->addPaymentInformation($payment);

        $builder = new CustomerDirectDebitTransferDomBuilder('pain.008.001.08');
        $file->accept($builder);

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertStringContainsString('<MndtId> M1 </MndtId>', $builder->asXml());
    }

    public function testValidFileStillRenders(): void
    {
        $payment = new PaymentInformation('pay1', 'DE88500105173441451911', 'DEUTDEFFXXX', 'Origin');
        $payment->setSequenceType(PaymentInformation::S_ONEOFF);
        $payment->setCreditorId('DE67ZZZ00000123456');
        $transfer = new CustomerDirectDebitTransferInformation(100, 'DE40500105174181777145', 'Debtor', 'E2E-1');
        $transfer->setBic('DEUTDEFF');
        $transfer->setMandateId('M1');
        $transfer->setMandateSignDate(new DateTimeImmutable('2022-05-15'));
        $payment->addTransfer($transfer);
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $file->addPaymentInformation($payment);

        $builder = new CustomerDirectDebitTransferDomBuilder('pain.008.001.08');
        $file->accept($builder);

        $this->assertSame([], $builder->getSchemaValidationErrors());
        $this->assertStringContainsString('<MndtId>M1</MndtId>', $builder->asXml());
    }

    public function testGetGroupHeaderReturnsInjectedInstance(): void
    {
        $header = new GroupHeader('MSG', 'Acme');
        $file = new CustomerDirectDebitTransferFile($header);

        $this->assertSame($header, $file->getGroupHeader());
    }

    private function newValidPayment(): PaymentInformation
    {
        $payment = new PaymentInformation('pay1', 'DE12', 'BIC', 'Origin');
        $payment->setSequenceType(PaymentInformation::S_ONEOFF);
        $payment->setCreditorId('DE67ZZZ00000123456');

        return $payment;
    }

    private function newFileWithTransfers(CustomerDirectDebitTransferInformation ...$transfers): CustomerDirectDebitTransferFile
    {
        $payment = $this->newValidPayment();
        foreach ($transfers as $transfer) {
            $payment->addTransfer($transfer);
        }
        $file = new CustomerDirectDebitTransferFile(new GroupHeader('MSG', 'Acme'));
        $file->addPaymentInformation($payment);

        return $file;
    }

    private function newValidTransfer(int $amount): CustomerDirectDebitTransferInformation
    {
        $transfer = new CustomerDirectDebitTransferInformation($amount, 'DE12', 'Debtor');
        $transfer->setMandateId('M1');
        $transfer->setMandateSignDate(new DateTimeImmutable('2022-05-15'));

        return $transfer;
    }
}
