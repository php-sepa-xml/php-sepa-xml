---
title: "Gotchas"
description: "Curated catalogue of subtle pitfalls in php-sepa-xml — read before shipping to production."
---

# Gotchas

Subtle things that bite. Read this before you debug your first "but the bank rejected my file" ticket.

Every section below is a `⚠️ Gotcha` — sharp edges the library does not protect you from. Other pages link back here using inline `⚠️ **Gotcha**` callouts; this page is the canonical list.

## Amounts are integer cents, not floats

`BaseTransferInformation::__construct` takes `int $amount` as its first arg. `500` means 5.00 EUR. Passing `5.00` is silently truncated to `5`. In the facade form the same rule applies to the `amount` array key.

## Sequence type lives on the PaymentInformation, not the transfer

For direct debits, `S_FIRST` / `S_RECURRING` / `S_ONEOFF` / `S_FINAL` are set with `PaymentInformation::setSequenceType($constant)`. All transfers grouped under one `PaymentInformation` share that type. If you need a mix, create separate `PaymentInformation` blocks.

## Currency defaults to EUR; set it on each transfer

The currency of an amount (`<InstdAmt Ccy="...">`) comes from the transfer: call `setCurrency()` on each one. The `$originAccountCurrency` argument of `PaymentInformation::__construct` only sets the currency of the debtor account in credit transfers, and doesn't affect the amounts. The facades have no array key for the currency, so call `setCurrency()` on the object that `addTransfer()` returns.

## `validate()` runs automatically — but only at render time

Both flows call `validate()` for you: `DomBuilderFactory::createDomBuilder($file, ...)` invokes `$file->accept($builder)` which validates first, and the facade does the same inside its `asXML()` / `asDOC()`. So you don't need to call `validate()` explicitly — but the throw happens at the moment you ask for output, not when you build the object graph. See [Reference: Exceptions](reference/exceptions.md).

## BIC is optional in newer pain versions but the XML still emits the element

When the BIC is missing (`null` or an empty string), the agent element is still written, with `NOTPROVIDED` as a placeholder. If your bank refuses files because of that, flip `setOmitAgentElementIfBicMissing(true)` on the facade or DomBuilder. See [Bank profiles](guides/bank-profiles.md).

## Group header control sum may need to be omitted

Some banks reject the `<CtrlSum>` element in the group header (only accepting per-PmtInf control sums). Set `setOmitGroupHeaderControlSum(true)` on the facade or DomBuilder.

## `mandateSignDate` accepts two different types depending on entry point

- **Facade array form** (`addTransfer(['debtorMandateSignDate' => '13.10.2012'])`): accepts a string in `d.m.Y` format.
- **Direct construction** (`$transfer->setMandateSignDate(...)`): requires a `DateTimeInterface`.

Mixing these is a common source of "why is my date 1970-01-01" output.

## DD non-EEA addresses need the full setter cascade

For SEPA Direct Debit to a non-EEA debtor, the XML requires a structured `<PstlAdr>` block. You must call `setCountry`, `setPostCode`, `setTownName`, `setStreetName`, `setBuildingNumber`, and `setFloorNumber` on the `CustomerDirectDebitTransferInformation`. Setting only some of them emits a partial address that some banks reject. See [Addresses](guides/addresses.md).

## Character set: ISO 20022 has a SEPA-approved subset

Non-conforming characters (cyrillic, accented variants, emoji, ...) in names, remittance information and other text fields are sanitised via `Digitick\Sepa\Util\Sanitizer` when the constructor or setter runs, not when the XML is built. Some fields are not sanitised, including the message ID, payment ID, instruction ID, IBAN, BIC and the address lines from `setPostalAddress()`; see [Which fields are sanitised](reference/classes/sanitizer.md#which-fields-are-sanitised). The default sanitiser is `StringHelper::sanitizeString`. Override with `Sanitizer::setSanitizer(callable)` if you need custom rules, before you set any values. See [Custom sanitization](guides/custom-sanitization.md).

## `endToEndId` vs `instructionId` vs `UUID`

Three different identifiers travel with each transfer; they're not interchangeable.

- **`endToEndId`** — caller-supplied, round-trips through the banking network end-to-end. Use this to correlate rejects/returns to your records.
- **`instructionId`** — caller-supplied, ID used by your bank's processing systems.
- **`UUID`** (UETR) — auto-generated UUIDv4 since v2.3.0, retrievable via `$transfer->getUUID()`. Store it if you want to track the SWIFT-side journey.

## Facades are single-shot — `asXML()` finalises them

After the first call to `asXML()` or `asDOC()` the facade is frozen: subsequent `addPaymentInfo` / `addTransfer` calls throw `\LogicException`. Subsequent `asXML()` calls return a cached string. If you need to amend the output, build a new facade rather than reusing one.

A render that throws, for example an `InvalidTransferFileConfiguration` from validation, doesn't freeze the facade. Fix the input and call `asXML()` again: each payment is still written once.

## A DomBuilder builds one document

If you use a DomBuilder directly instead of through a facade, use a new one for every `accept()`. Each call adds a complete payment initiation to the same document, so accepting a second transfer file, or the same file a second time, gives a document with two of them. Banks reject that, and `validateSchema()` returns `false` for it.

The same applies after an exception: a render that throws part-way leaves what it had built in the DomBuilder. Create a new DomBuilder before you try again. The facades handle this for you.

## `MsgId` is a bank-side duplicate-submission key

Banks use the `<MsgId>` value to detect re-submission of the same file. Two files with the same `MsgId` submitted to the same bank on the same day may have one silently dropped. Use a timestamp or a unique reference per submission rather than a hard-coded constant.

## `amendedDebtorAccount` vs `originalMandateId` mean different things

In a direct debit amendment, `amendedDebtorAccount => true` signals that the debtor's bank account changed (combine with `originalDebtorIban`). `originalMandateId` signals that the mandate itself was reissued (e.g. signed afresh). The two flags carry different operational meaning at the receiving bank — combining them describes both kinds of change.

## `setNumberOfTransactions` and `setControlSumCents` are overwritten when rendering

The transfer file recomputes the group header's number of transactions and control sum from its payments when generating the XML. Values you set manually with `GroupHeader::setNumberOfTransactions` or `setControlSumCents` don't reach the output, so leave them alone.

## Related

- [Reference: Exceptions](reference/exceptions.md)
- [Reference: pain version matrix](reference/pain-version-matrix.md)
- [Bank profiles](guides/bank-profiles.md)
