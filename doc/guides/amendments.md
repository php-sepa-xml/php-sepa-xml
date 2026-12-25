---
title: "Amendments"
description: "Mark a direct debit mandate as amended and supply the original mandate references."
---

# Amendments

> **At a glance**
>
> - **Use this when:** a direct-debit mandate has been reissued or the debtor account has changed.
> - **Key types:** `CustomerDirectDebitTransferInformation::setAmendedDebtorAccount` / `setOriginalDebtorIban` / `setOriginalMandateId`; corresponding facade keys.
> - **Output:** `<AmdmntInd>true</AmdmntInd>` block in the per-transfer XML.

Add an amendment to a transfer by passing the amendment fields when calling
`addTransfer` on the named `PaymentInformation` object.

> ⚠️ **Gotcha**
>
> The `amendedDebtorAccount` flag is independent of the original-mandate
> fields. If only the debtor account changed, set `amendedDebtorAccount =>
> true` and `originalDebtorIban`. If the mandate itself was reissued, set
> `originalMandateId`. Combining the two signals different things to the
> receiving bank. See [Gotchas: amendedDebtorAccount vs originalMandateId](../gotchas.md#amendeddebtoraccount-vs-originalmandateid-mean-different-things).

```php
$directDebit->addTransfer('firstPayment', array(
    'amount'                  => 500,
    'debtorIban'              => 'FI1350001540000056',
    'debtorBic'               => 'OKOYFIHH',
    'debtorName'              => 'Their Company',
    'remittanceInformation'   => 'Purpose of this credit transfer',
    'endToEndId'              => 'Invoice-No X' // optional, if you want to provide additional structured info
    // Amendments start here
    'originalMandateId'       => '1234567890',
    'originalDebtorIban'      => 'AT711100015440033700',
    'amendedDebtorAccount'    => true
));
```

In `pain.008.002.02` and `pain.008.003.02`, `originalDebtorIban` is required
when the debtor account changed: those formats only accept the original IBAN.
If only `amendedDebtorAccount` is set, generating the XML throws an
`InvalidTransferFileConfiguration`. All other formats write the code `SMNDA`
(same mandate, new debtor account) instead of the IBAN.

## Related

- [Direct Debit](direct-debit.md)
- [Reference: CustomerDirectDebitTransferInformation](../reference/classes/customer-direct-debit-transfer-information.md)
- [Gotchas: amendedDebtorAccount vs originalMandateId](../gotchas.md#amendeddebtoraccount-vs-originalmandateid-mean-different-things)
