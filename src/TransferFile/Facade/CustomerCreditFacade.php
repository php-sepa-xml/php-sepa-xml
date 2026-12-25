<?php

namespace Digitick\Sepa\TransferFile\Facade;

use DateTimeInterface;
use Digitick\Sepa\Exception\InvalidArgumentException;
use Digitick\Sepa\PaymentInformation;
use Digitick\Sepa\TransferInformation\CustomerCreditTransferInformation;
use Digitick\Sepa\TransferInformation\TransferInformationInterface;

/**
 * Class CustomerCreditFacade
 */
class CustomerCreditFacade extends BaseCustomerTransferFileFacade
{
    /**
     * @param string $paymentName
     * @param array{
     *     id: string,
     *     debtorName: string,
     *     debtorAccountIBAN: string,
     *     debtorAgentBIC?: string,
     *     dueDate?: string|DateTimeInterface,
     *     batchBooking?: bool,
     *     debtorStreetName?: string|null,
     *     debtorBuildingNumber?: string|null,
     *     debtorPostCode?: string|null,
     *     debtorTownName?: string|null,
     *     debtorCountry?: string|null,
     * } $paymentInformation
     * @throws InvalidArgumentException
     * @return PaymentInformation
     */
    public function addPaymentInfo(string $paymentName, array $paymentInformation): PaymentInformation
    {
        $this->ensureNotFinalized();
        if (isset($this->payments[$paymentName])) {
            throw new InvalidArgumentException(sprintf('Payment with the name %s already exists', $paymentName));
        }

        $originAgentBic = $paymentInformation['debtorAgentBIC'] ?? null;
        $payment = new PaymentInformation(
            $paymentInformation['id'],
            $paymentInformation['debtorAccountIBAN'],
            $originAgentBic,
            $paymentInformation['debtorName']
        );
        $payment->setBatchBooking($paymentInformation['batchBooking'] ?? false);
        $payment->setDueDate($this->createDueDateFromPaymentInformation($paymentInformation));

        if (isset($paymentInformation['debtorStreetName'])) {
            $payment->setOriginStreetName($paymentInformation['debtorStreetName']);
        }
        if (isset($paymentInformation['debtorBuildingNumber'])) {
            $payment->setOriginBuildingNumber($paymentInformation['debtorBuildingNumber']);
        }
        if (isset($paymentInformation['debtorPostCode'])) {
            $payment->setOriginPostCode($paymentInformation['debtorPostCode']);
        }
        if (isset($paymentInformation['debtorTownName'])) {
            $payment->setOriginTownName($paymentInformation['debtorTownName']);
        }
        if (isset($paymentInformation['debtorCountry'])) {
            $payment->setOriginCountry($paymentInformation['debtorCountry']);
        }

        $this->payments[$paymentName] = $payment;

        return $payment;
    }

    /**
     * @param string $paymentName
     * @param array{
     *     amount: int,
     *     creditorIban: string,
     *     creditorName: string,
     *     creditorBic?: string,
     *     creditorReference?: string,
     *     creditorReferenceType?: string,
     *     remittanceInformation: string,
     *     endToEndId?: string,
     *     instructionId?: string,
     *     postCode?: string,
     *     townName?: string,
     *     streetName?: string,
     *     buildingNumber?: string,
     *     floorNumber?: string,
     *     debtorCountry?: string,
     *     debtorAdrLine?: string|string[],
     *     creditorCountry?: string,
     *     creditorAdrLine?: string|string[],
     * } $transferInformation creditorCountry and creditorAdrLine set the creditor's address. debtorCountry and
     *                        debtorAdrLine are deprecated aliases for them; they do not affect the debtor.
     * @return CustomerCreditTransferInformation
     * @throws InvalidArgumentException
     */
    public function addTransfer(string $paymentName, array $transferInformation): TransferInformationInterface
    {
        $this->ensureNotFinalized();
        if (!isset($this->payments[$paymentName])) {
            throw new InvalidArgumentException(sprintf(
                'Payment with the name %s does not exists, create one first with addPaymentInfo',
                $paymentName
            ));
        }

        $transfer = new CustomerCreditTransferInformation(
            $transferInformation['amount'],
            $transferInformation['creditorIban'],
            $transferInformation['creditorName']
        );

        if (isset($transferInformation['creditorBic'])) {
            $transfer->setBic($transferInformation['creditorBic']);
        }

        if (isset($transferInformation['creditorReference'])) {
            $transfer->setCreditorReference($transferInformation['creditorReference']);
        } else {
            $transfer->setRemittanceInformation($transferInformation['remittanceInformation']);
        }

        if (isset($transferInformation['creditorReferenceType'])) {
            $transfer->setCreditorReferenceType($transferInformation['creditorReferenceType']);
        }

        if (isset($transferInformation['endToEndId'])) {
            $transfer->setEndToEndIdentification($transferInformation['endToEndId']);
        } else {
            $transfer->setEndToEndIdentification(
                $this->payments[$paymentName]->getId() . count($this->payments[$paymentName]->getTransfers())
            );
        }

        if (isset($transferInformation['instructionId'])) {
            $transfer->setInstructionId($transferInformation['instructionId']);
        }

        if (isset($transferInformation['postCode'])) {
            $transfer->setPostCode($transferInformation['postCode']);
        }

        if (isset($transferInformation['townName'])) {
            $transfer->setTownName($transferInformation['townName']);
        }

        if (isset($transferInformation['streetName'])) {
            $transfer->setStreetName($transferInformation['streetName']);
        }

        if (isset($transferInformation['buildingNumber'])) {
            $transfer->setBuildingNumber($transferInformation['buildingNumber']);
        }

        if (isset($transferInformation['floorNumber'])) {
            $transfer->setFloorNumber($transferInformation['floorNumber']);
        }

        // debtorCountry and debtorAdrLine are misnamed aliases, kept for backwards compatibility.
        $creditorCountry = $transferInformation['creditorCountry'] ?? $transferInformation['debtorCountry'] ?? null;
        if ($creditorCountry !== null) {
            $transfer->setCountry($creditorCountry);
        }
        $creditorAdrLine = $transferInformation['creditorAdrLine'] ?? $transferInformation['debtorAdrLine'] ?? null;
        if ($creditorAdrLine !== null) {
            $transfer->setPostalAddress($creditorAdrLine);
        }

        $this->payments[$paymentName]->addTransfer($transfer);

        return $transfer;
    }
}
