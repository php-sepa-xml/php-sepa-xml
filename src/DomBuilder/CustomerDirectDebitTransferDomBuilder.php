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

namespace Digitick\Sepa\DomBuilder;

use Digitick\Sepa\Exception\InvalidTransferFileConfiguration;
use Digitick\Sepa\GroupHeader;
use Digitick\Sepa\PaymentInformation;
use Digitick\Sepa\TransferFile\TransferFileInterface;
use Digitick\Sepa\TransferInformation\CustomerDirectDebitTransferInformation;
use Digitick\Sepa\TransferInformation\TransferInformationInterface;

class CustomerDirectDebitTransferDomBuilder extends BaseDomBuilder
{
    public function __construct(string $painFormat = 'pain.008.001.09', bool $withSchemaLocation = true)
    {
        parent::__construct($painFormat, $withSchemaLocation);
    }

    /**
     * Build the root of the document
     */
    public function visitTransferFile(TransferFileInterface $transferFile): void
    {
        $this->currentTransfer = $this->doc->createElement('CstmrDrctDbtInitn');
        $this->root->appendChild($this->currentTransfer);
    }

    /**
     * Crawl PaymentInformation containing the Transactions
     */
    public function visitPaymentInformation(PaymentInformation $paymentInformation): void
    {
        $this->currentPayment = $this->createElement('PmtInf');
        $this->currentPayment->appendChild($this->createElement('PmtInfId', $paymentInformation->getId()));
        $this->currentPayment->appendChild($this->createElement('PmtMtd', $paymentInformation->getPaymentMethod()));

        if ($paymentInformation->getBatchBooking() !== null) {
            $this->currentPayment->appendChild($this->createElement('BtchBookg', $paymentInformation->getBatchBooking() ? 'true' : 'false'));
        }

        $this->currentPayment->appendChild(
            $this->createElement('NbOfTxs', (string) $paymentInformation->getNumberOfTransactions())
        );

        $this->currentPayment->appendChild(
            $this->createElement('CtrlSum', $this->intToCurrency($paymentInformation->getControlSumCents()))
        );

        $paymentTypeInformation = $this->createElement('PmtTpInf');
        if ($paymentInformation->getInstructionPriority()
            && $this->messageFormat->isDirectDebit()
            && $this->messageFormat->getVariant() == 1
        ) {
            $instructionPriority = $this->createElement('InstrPrty', $paymentInformation->getInstructionPriority());
            $paymentTypeInformation->appendChild($instructionPriority);
        }
        $serviceLevel = $this->createElement('SvcLvl');
        $serviceLevel->appendChild($this->createElement('Cd', 'SEPA'));
        $paymentTypeInformation->appendChild($serviceLevel);
        $this->currentPayment->appendChild($paymentTypeInformation);
        $localInstrument = $this->createElement('LclInstrm');
        if ($paymentInformation->getLocalInstrumentCode()) {
            $localInstrument->appendChild($this->createElement('Cd', $paymentInformation->getLocalInstrumentCode()));
        } else {
            $localInstrument->appendChild($this->createElement('Cd', 'CORE'));
        }
        $paymentTypeInformation->appendChild($localInstrument);

        $paymentTypeInformation->appendChild($this->createElement('SeqTp', $paymentInformation->getSequenceType()));

        $this->currentPayment->appendChild($this->createElement('ReqdColltnDt', $paymentInformation->getDueDate()));
        $creditor = $this->createElement('Cdtr');
        $creditor->appendChild($this->createElement('Nm', $paymentInformation->getOriginName()));

        // Creditor postal address is supported starting with pain.008 version 2.
        if ($this->messageFormat->isDirectDebit() && $this->messageFormat->getVersion() >= 2) {
            $this->appendOriginAddress($creditor, $paymentInformation);
        }

        $this->currentPayment->appendChild($creditor);

        // <CdtrAcct>
        $creditorAccount = $this->createElement('CdtrAcct');
        $id = $this->getIbanElement($paymentInformation->getOriginAccountIBAN());
        $creditorAccount->appendChild($id);
        $this->currentPayment->appendChild($creditorAccount);

        // <CdtrAgt>
        $originBic = $paymentInformation->getOriginAgentBIC();
        if (!$this->shouldOmitAgentElementFor($originBic)) {
            $creditorAgent = $this->createElement('CdtrAgt');
            $creditorAgent->appendChild($this->getFinancialInstitutionElement($originBic));
            $this->currentPayment->appendChild($creditorAgent);
        }

        $this->currentPayment->appendChild($this->createElement('ChrgBr', 'SLEV'));

        $creditorSchemeId = $this->createElement('CdtrSchmeId');
        $id = $this->createElement('Id');
        $privateId = $this->createElement('PrvtId');
        $other = $this->createElement('Othr');
        $other->appendChild($this->createElement('Id', $paymentInformation->getCreditorId()));
        $schemeName = $this->createElement('SchmeNm');
        $schemeName->appendChild($this->createElement('Prtry', 'SEPA'));
        $other->appendChild($schemeName);
        $privateId->appendChild($other);
        $id->appendChild($privateId);
        $creditorSchemeId->appendChild($id);
        $this->currentPayment->appendChild($creditorSchemeId);

        $this->currentTransfer->appendChild($this->currentPayment);
    }

    /**
     * Crawl Transactions
     */
    public function visitTransferInformation(TransferInformationInterface $transactionInformation): void
    {
        if (!isset($this->currentPayment)) {
            throw new \LogicException('Payment information have to be added before any transaction informations can be added.');
        }

        if (!$transactionInformation instanceof CustomerDirectDebitTransferInformation) {
            throw new \InvalidArgumentException(sprintf(
                'Expected argument to be for type "%s", but "%s" given.',
                CustomerDirectDebitTransferInformation::class,
                get_class($transactionInformation)
            ));
        }

        $directDebitTransactionInformation = $this->createElement('DrctDbtTxInf');

        $paymentId = $this->createElement('PmtId');
        if (!empty($transactionInformation->getInstructionId())) {
            $paymentId->appendChild(
                $this->createElement('InstrId', $transactionInformation->getInstructionId())
            );
        }
        $paymentId->appendChild(
            $this->createElement('EndToEndId', $transactionInformation->getEndToEndIdentification())
        );
        if ($transactionInformation->getUUID() && $this->messageFormat->isDirectDebit() && $this->messageFormat->getVariant() == 1 && $this->messageFormat->getVersion() >= 8) {
            $paymentId->appendChild($this->createElement('UETR', $transactionInformation->getUUID()));
        }

        $directDebitTransactionInformation->appendChild($paymentId);

        $instructedAmount = $this->createElement(
            'InstdAmt',
            $this->intToCurrency($transactionInformation->getTransferAmount())
        );
        $instructedAmount->setAttribute('Ccy', $transactionInformation->getCurrency());
        $directDebitTransactionInformation->appendChild($instructedAmount);

        $directDebitTransaction = $this->createElement('DrctDbtTx');
        $mandateRelatedInformation = $this->createElement('MndtRltdInf');
        $directDebitTransaction->appendChild($mandateRelatedInformation);
        $mandateRelatedInformation->appendChild(
            $this->createElement('MndtId', $transactionInformation->getMandateId())
        );
        $mandateRelatedInformation->appendChild(
            $this->createElement('DtOfSgntr', $transactionInformation->getMandateSignDate()->format('Y-m-d'))
        );
        $directDebitTransactionInformation->appendChild($directDebitTransaction);

        // TODO add the possibility to add CreditorSchemeId on transfer level

        $debtorBic = $transactionInformation->getBic();
        if (!$this->shouldOmitAgentElementFor($debtorBic)) {
            $debtorAgent = $this->createElement('DbtrAgt');
            $debtorAgent->appendChild($this->getFinancialInstitutionElement($debtorBic));
            $directDebitTransactionInformation->appendChild($debtorAgent);
        }

        $debtor = $this->createElement('Dbtr');
        $debtor->appendChild($this->createElement('Nm', $transactionInformation->getDebitorName()));

        // Add address data to debtor node
        if ($this->messageFormat->isDirectDebit() && $this->messageFormat->getVersion() >= 2) {
            $postalAddress = $this->createElement('PstlAdr');

            // Variants 2 and 3 only support Country and AddressLine
            if (!in_array($this->messageFormat->getVariant(), [2,3])) {
                if ((string) $transactionInformation->getStreetName() !== '') {
                    $postalAddress->appendChild($this->createElement('StrtNm', $transactionInformation->getStreetName()));
                }

                if ((string) $transactionInformation->getBuildingNumber() !== '') {
                    $postalAddress->appendChild($this->createElement('BldgNb', $transactionInformation->getBuildingNumber()));
                }

                if ((string) $transactionInformation->getFloorNumber() !== ''
                    && $this->messageFormat->getVariant() == 1
                    && $this->messageFormat->getVersion() >= 8
                ) {
                    $postalAddress->appendChild($this->createElement('Flr', $transactionInformation->getFloorNumber()));
                }

                if ((string) $transactionInformation->getPostCode() !== '') {
                    $postalAddress->appendChild($this->createElement('PstCd', $transactionInformation->getPostCode()));
                }

                if ((string) $transactionInformation->getTownName() !== '') {
                    $postalAddress->appendChild($this->createElement('TwnNm', $transactionInformation->getTownName()));
                }
            }

            // '0' is not a country code, so unlike the other address fields it stays left out.
            if (!empty($transactionInformation->getCountry())) {
                $postalAddress->appendChild($this->createElement('Ctry', $transactionInformation->getCountry()));
            }
            if (!empty($transactionInformation->getPostalAddress()) || $transactionInformation->getPostalAddress() === '0') {
                $postalAddressData = $transactionInformation->getPostalAddress();
                if (is_array($postalAddressData)) {
                    foreach ($postalAddressData as $postalAddressLine) {
                        if ((string) $postalAddressLine !== '') {
                            $postalAddress->appendChild($this->createElement('AdrLine', $postalAddressLine));
                        }
                    }
                } else {
                    $postalAddress->appendChild($this->createElement('AdrLine', $postalAddressData));
                }
            }

            if ($postalAddress->childNodes->length > 0) {
                $debtor->appendChild($postalAddress);
            }
        }
        $directDebitTransactionInformation->appendChild($debtor);

        $debtorAccount = $this->createElement('DbtrAcct');
        $debtorAccount->appendChild($this->getIbanElement($transactionInformation->getIban()));
        $directDebitTransactionInformation->appendChild($debtorAccount);

        if ($transactionInformation->getUltimateDebtorName()) {
            $ultimateDebtor = $this->createElement('UltmtDbtr');
            $nameElement = $this->createElement('Nm', $transactionInformation->getUltimateDebtorName());
            $ultimateDebtor->appendChild($nameElement);
            $directDebitTransactionInformation->appendChild($ultimateDebtor);
        }

        if (strlen((string)$transactionInformation->getCreditorReference()) > 0) {
            $directDebitTransactionInformation->appendChild(
                $this->getStructuredRemittanceElement($transactionInformation)
            );
        } elseif (strlen((string)$transactionInformation->getRemittanceInformation()) > 0) {
            $directDebitTransactionInformation->appendChild(
                $this->getRemittenceElement($transactionInformation->getRemittanceInformation())
            );
        }

        if ($transactionInformation->hasAmendments()) {
            $amendmentIndicator = $this->createElement('AmdmntInd', 'true');
            $mandateRelatedInformation->appendChild($amendmentIndicator);

            $amendmentInformationDetails = $this->createElement('AmdmntInfDtls');

            if ($transactionInformation->getOriginalMandateId() !== null) {
                $originalMandateId = $this->createElement('OrgnlMndtId', $transactionInformation->getOriginalMandateId());
                $amendmentInformationDetails->appendChild($originalMandateId);
            }

            if ($transactionInformation->hasAmendedDebtorAccount() || $transactionInformation->getOriginalDebtorIban() !== null) {
                $amendmentInformationDetails->appendChild($this->getOriginalDebtorAccountElement($transactionInformation));
            }

            $mandateRelatedInformation->appendChild($amendmentInformationDetails);
        }

        $this->currentPayment->appendChild($directDebitTransactionInformation);
    }

    /**
     * Variants 2 and 3 only accept the original IBAN in OrgnlDbtrAcct. The other
     * formats get the SMNDA (Same Mandate New Debtor Account) code.
     *
     * @throws InvalidTransferFileConfiguration when the format needs the original IBAN and it isn't set.
     */
    private function getOriginalDebtorAccountElement(CustomerDirectDebitTransferInformation $transactionInformation): \DOMElement
    {
        $originalDebtorAccount = $this->createElement('OrgnlDbtrAcct');

        if (in_array($this->messageFormat->getVariant(), [2, 3], true)) {
            $originalIban = $transactionInformation->getOriginalDebtorIban();
            if ($originalIban === null) {
                throw new InvalidTransferFileConfiguration(sprintf(
                    '%s requires the original debtor IBAN when the debtor account is amended, set it via setOriginalDebtorIban (EndToEndId: %s)',
                    $this->messageFormat->getMessageName(),
                    $transactionInformation->getEndToEndIdentification()
                ));
            }
            $originalDebtorAccount->appendChild($this->getIbanElement($originalIban));

            return $originalDebtorAccount;
        }

        $other = $this->createElement('Othr');
        $other->appendChild($this->createElement('Id', 'SMNDA'));
        $identification = $this->createElement('Id');
        $identification->appendChild($other);
        $originalDebtorAccount->appendChild($identification);

        return $originalDebtorAccount;
    }

    /**
     * Add the specific OrgId element for the format 'pain.008.001.vv'
     */
    public function visitGroupHeader(GroupHeader $groupHeader): void
    {
        parent::visitGroupHeader($groupHeader);

        if ($groupHeader->getInitiatingPartyId() !== null && $this->messageFormat->isDirectDebit()) {
            $newId = $this->createElement('Id');
            $orgId = $this->createElement('OrgId');
            $schmeNm = $this->createElement('SchmeNm');
            $schmeNm->appendChild($this->createElement('Prtry', 'SEPA'));

            $othr = $this->createElement('Othr');
            $othr->appendChild($this->createElement('Id', $groupHeader->getInitiatingPartyId()));
            $othr->appendChild($schmeNm);

            if ($groupHeader->getIssuer()) {
                $othr->appendChild($this->createElement('Issr', $groupHeader->getIssuer()));
            }

            $orgId->appendChild($othr);
            $newId->appendChild($orgId);

            $xpath = new \DOMXpath($this->doc);
            $items = $xpath->query('GrpHdr/InitgPty/Id', $this->currentTransfer);
            $oldId = $items->item(0);

            $oldId->parentNode->replaceChild($newId, $oldId);
        }
    }
}
