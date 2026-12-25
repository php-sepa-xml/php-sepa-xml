---
title: "Exceptions"
description: "Catalogue of library exception classes, what they extend, and where they are thrown."
---

# Exceptions

All library exceptions live under `Digitick\Sepa\Exception`. They extend the namespaced base `Digitick\Sepa\Exception\Exception`, which in turn extends PHP's `\Exception`. A small number of code paths also throw the PHP built-ins `\LogicException` and `\InvalidArgumentException` — those are listed at the end.

## `Digitick\Sepa\Exception\Exception`

**Extends:** `\Exception`

Base class for everything in the namespace. Catch this when you want a single catch-all for SEPA-side failures.

## `Digitick\Sepa\Exception\InvalidArgumentException`

**Extends:** `Digitick\Sepa\Exception\Exception`

Thrown when caller-supplied data is rejected before any XML is written. Typical triggers:

- Invalid pain message name passed to `MessageFormat::__construct` (does not match `pain.NNN.NNN.NN`).
- Transfer amount below 1 cent passed to a transfer information constructor.
- Invalid `paymentMethod`, `localInstrumentCode`, or `instructionPriority` on `PaymentInformation`.
- Reusing a `$paymentName` already added on a facade (`CustomerCreditFacade::addPaymentInfo` / `CustomerDirectDebitFacade::addPaymentInfo`).
- `addTransfer` called with a `$paymentName` that doesn't exist on the facade.
- Invalid `dueDate` passed to `BaseCustomerTransferFileFacade::createDueDateFromPaymentInformation` (wraps the underlying `DateTime` failure).
- `DomBuilderFactory::createDomBuilder` called with an object that isn't a recognised `TransferFile` subclass.
- `validateSchema()` / `getSchemaValidationErrors()` (on `BaseDomBuilder` or a facade) given an XSD path that doesn't exist, or called without one for a pain format that has no bundled XSD.

## `Digitick\Sepa\Exception\InvalidPaymentMethodException`

**Extends:** `Digitick\Sepa\Exception\Exception`

Defined but currently unreferenced from production code paths. Reserved for future strict-mode payment-method validation.

## `Digitick\Sepa\Exception\InvalidTransferFileConfiguration`

**Extends:** `Digitick\Sepa\Exception\Exception`

Thrown by `validate()` on the transfer files when the assembled object graph is incomplete or invalid:

- `BaseTransferFile::validate` — no `PaymentInformation` attached.
- `CustomerCreditTransferFile::validate` — a `PaymentInformation` has zero transfers.
- `CustomerDirectDebitTransferFile::validate` — `PaymentInformation` missing `sequenceType` or `creditorId`, a `PaymentInformation` with zero transfers, or a transfer missing `mandateId` or `mandateSignDate`.
- Both files — a EUR transfer above `99999999999` cents (999999999.99 EUR). Amounts in other currencies are not checked.

> ⚠️ **Gotcha**
>
> `validate()` is invoked automatically by `BaseTransferFile::accept()` (called from `DomBuilderFactory::createDomBuilder` and from facade `asXML()`/`asDOC()`), so the throw happens at render time, not at object-graph build time. See [Gotchas: validate() runs automatically](../gotchas.md#validate-runs-automatically--but-only-at-render-time).

## `Digitick\Sepa\Exception\InvalidTransferTypeException`

**Extends:** `Digitick\Sepa\Exception\Exception`

Thrown when a `PaymentInformation` declares a payment method incompatible with the enclosing transfer file (e.g. a `PaymentInformation` with `paymentMethod=DD` added to a `CustomerCreditTransferFile`, or vice versa). Surfaced via the same `validate()` call.

## PHP built-ins thrown by the library

- `\LogicException` — `BaseCustomerTransferFileFacade::asDOC` if the facade is asked for output before any payment info is added; `CustomerDirectDebitTransferDomBuilder` when transaction info is visited before its parent payment info.
- `\InvalidArgumentException` (PHP built-in, not the namespaced one) — `CustomerDirectDebitTransferDomBuilder` for some inner-state assertions.

Catch `\Throwable` if you want a guarantee of total coverage; otherwise catch `Digitick\Sepa\Exception\Exception` plus `\LogicException`.

## Related

- [Guide: Output and validation](../guides/output-and-validation.md)
- [Gotchas](../gotchas.md)
