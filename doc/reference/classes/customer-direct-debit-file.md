---
title: "CustomerDirectDebitTransferFile"
description: "Public surface of the pain.008.* root container class."
---

# CustomerDirectDebitTransferFile

**Namespace:** `Digitick\Sepa\TransferFile\CustomerDirectDebitTransferFile`
**File:** `src/TransferFile/CustomerDirectDebitTransferFile.php`

Root container for a `pain.008.*` direct debit message. Wraps a `GroupHeader` plus one or more `PaymentInformation` blocks. Extends `BaseTransferFile`.

## Constructor

```php
public function __construct(GroupHeader $groupHeader)
```

Inherited from `BaseTransferFile`.

## Key methods

### `addPaymentInformation(PaymentInformation $paymentInformation): void`

Force-sets `paymentMethod` to `DD` on the payment (and restricts the valid set to `['DD']`) before delegating to the parent's accumulator. Note this means a single `PaymentInformation` instance cannot be attached to both a CT file and a DD file in the same session — the valid-methods list gets clobbered.

### `validate(): void`

Runs as part of `accept(DomBuilder)`. Enforces, in addition to the inherited "at least one `PaymentInformation`" check:

- Every `PaymentInformation` has a non-empty sequence type (`setSequenceType` was called). Throws `InvalidTransferFileConfiguration` with message `"Payment must contain a SequenceType"`.
- Every `PaymentInformation` has a non-empty creditor ID (`setCreditorId`). Throws `InvalidTransferFileConfiguration` with `"Payment must contain a CreditorSchemeId"`.
- Every `PaymentInformation` contains at least one transfer. Throws `InvalidTransferFileConfiguration` with `"PaymentInformation must at least contain one payment"`.
- Every transfer is an instance of `CustomerDirectDebitTransferInformation`. Throws `InvalidTransferTypeException` if a credit-transfer instance leaks in.
- No EUR transfer exceeds `99999999999` cents (999999999.99 EUR). Throws `InvalidTransferFileConfiguration` otherwise. Amounts in other currencies are not checked.
- Every transfer has a mandate ID that isn't empty or only whitespace (`setMandateId`) and a mandate sign date (`setMandateSignDate`). Throws `InvalidTransferFileConfiguration` with a message that names the missing field and the transfer's `EndToEndId`.

### `accept(DomBuilderInterface $domBuilder): void`

Inherited. Same walk as the credit-transfer variant, including the recomputed `GroupHeader` totals.

## Related

- [Reference: PaymentInformation](payment-information.md)
- [Reference: CustomerDirectDebitTransferInformation](customer-direct-debit-transfer-information.md)
- [Reference: DomBuilder](dom-builder.md)
- [Guide: Direct Debit](../../guides/direct-debit.md)
- [Guide: Amendments](../../guides/amendments.md)
