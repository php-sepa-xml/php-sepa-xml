<?php

/**
 * SEPA file generator.
 *
 * @copyright © Digitick <www.digitick.net> 2012-2013
 * @copyright © Blage <www.blage.net> 2013
 * @license GNU Lesser General Public License v3.0
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Lesser Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace Digitick\Sepa\TransferFile;

use Digitick\Sepa\DomBuilder\DomBuilderInterface;
use Digitick\Sepa\Exception\InvalidTransferFileConfiguration;
use Digitick\Sepa\GroupHeader;
use Digitick\Sepa\PaymentInformation;
use Digitick\Sepa\TransferInformation\TransferInformationInterface;

abstract class BaseTransferFile implements TransferFileInterface
{
    /**
     * Maximum amount of a single EUR transfer in cents (999999999.99 EUR), as defined by the EPC guidelines
     */
    private const MAX_EUR_AMOUNT_CENTS = 99999999999;

    /**
     * @var GroupHeader
     */
    protected $groupHeader;

    /**
     * @var PaymentInformation[]
     */
    protected $paymentInformations = [];

    public function __construct(GroupHeader $groupHeader)
    {
        $this->groupHeader = $groupHeader;
    }

    public function getGroupHeader(): GroupHeader
    {
        return $this->groupHeader;
    }

    public function addPaymentInformation(PaymentInformation $paymentInformation): void
    {
        $numberOfTransactions = $this->getGroupHeader()->getNumberOfTransactions()
            + $paymentInformation->getNumberOfTransactions();
        $transactionTotal = $this->getGroupHeader()->getControlSumCents()
            + $paymentInformation->getControlSumCents();
        $this->groupHeader->setNumberOfTransactions($numberOfTransactions);
        $this->groupHeader->setControlSumCents($transactionTotal);
        $this->paymentInformations[] = $paymentInformation;
    }

    /**
     * @throws InvalidTransferFileConfiguration
     */
    public function accept(DomBuilderInterface $domBuilder): void
    {
        $this->validate();
        $this->updateGroupHeaderTotals();
        $domBuilder->visitTransferFile($this);
        $this->groupHeader->accept($domBuilder);

        foreach ($this->paymentInformations as $paymentInformation) {
            $paymentInformation->accept($domBuilder);
        }
    }

    /**
     * Transfers can be added to a payment after it was attached, so the totals collected by
     * addPaymentInformation() may be outdated when the file is rendered.
     */
    private function updateGroupHeaderTotals(): void
    {
        $numberOfTransactions = 0;
        $controlSumCents = 0;
        foreach ($this->paymentInformations as $paymentInformation) {
            $numberOfTransactions += $paymentInformation->getNumberOfTransactions();
            $controlSumCents += $paymentInformation->getControlSumCents();
        }
        $this->groupHeader->setNumberOfTransactions($numberOfTransactions);
        $this->groupHeader->setControlSumCents($controlSumCents);
    }

    /**
     * Update the group header with transaction information collected by PaymentInformation
     *
     * @throws InvalidTransferFileConfiguration
     */
    public function validate(): void
    {
        if (count($this->paymentInformations) === 0) {
            throw new InvalidTransferFileConfiguration('No PaymentInformation available, add a PaymentInformation via addPaymentInformation()');
        }
    }

    /**
     * The limit only applies to EUR, the ISO 20022 schemas have no fixed maximum for other currencies.
     *
     * @throws InvalidTransferFileConfiguration
     */
    protected function validateTransferAmount(TransferInformationInterface $transfer): void
    {
        if ($transfer->getCurrency() === 'EUR' && $transfer->getTransferAmount() > self::MAX_EUR_AMOUNT_CENTS) {
            throw new InvalidTransferFileConfiguration(sprintf(
                'EUR transfer amount must not exceed %d cents, got: %d',
                self::MAX_EUR_AMOUNT_CENTS,
                $transfer->getTransferAmount()
            ));
        }
    }
}
