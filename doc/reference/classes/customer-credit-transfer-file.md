---
title: "CustomerCreditTransferFile"
description: "Public surface of the pain.001.* root container class."
---

# CustomerCreditTransferFile

**Namespace:** `Digitick\Sepa\TransferFile\CustomerCreditTransferFile`
**File:** `src/TransferFile/CustomerCreditTransferFile.php`

Root container for a `pain.001.*` credit transfer message. Wraps a `GroupHeader` plus one or more `PaymentInformation` blocks. Extends `BaseTransferFile`.

## Constructor

```php
public function __construct(GroupHeader $groupHeader)
```

Inherited from `BaseTransferFile`. Holds the `GroupHeader` you pass in; aggregated counters (number of transactions, control sum) are accumulated on it as you call `addPaymentInformation`, and recomputed from the attached payments when the file is rendered.

## Key methods

### `addPaymentInformation(PaymentInformation $paymentInformation): void`

Force-sets `paymentMethod` to `TRF` on the payment (and restricts the valid set to `['TRF']`) before delegating to the parent's accumulator. The payment's current number of transactions and control sum are added to the `GroupHeader` here. You can still call `addTransfer()` on the `PaymentInformation` after attaching it: `accept()` recomputes the header totals. Until then, the totals you read from `getGroupHeader()` don't include those later transfers.

### `getGroupHeader(): GroupHeader`

Inherited. Returns the same `GroupHeader` instance you constructed with.

### `validate(): void`

Runs as part of `accept(DomBuilder)` — you don't normally call it directly. Enforces:

- At least one `PaymentInformation` is attached (inherited check).
- Each `PaymentInformation` contains at least one transfer. Throws `InvalidTransferFileConfiguration` otherwise.
- Every transfer is an instance of `CustomerCreditTransferInformation`. Throws `InvalidTransferTypeException` if a direct-debit transfer leaks in.
- No EUR transfer exceeds `99999999999` cents (999999999.99 EUR). Throws `InvalidTransferFileConfiguration` otherwise. Amounts in other currencies are not checked.

### `accept(DomBuilderInterface $domBuilder): void`

Inherited. Invokes `validate()`, sets the number of transactions and control sum on the `GroupHeader` to the sum of the attached payments, then walks the file → group header → payment infos, dispatching to the builder.

## Related

- [Reference: PaymentInformation](payment-information.md)
- [Reference: CustomerCreditTransferInformation](customer-credit-transfer-information.md)
- [Reference: DomBuilder](dom-builder.md)
- [Guide: Credit Transfer](../../guides/credit-transfer.md)
