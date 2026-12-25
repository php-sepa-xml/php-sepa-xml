---
title: "Sanitizer"
description: "Public surface of Digitick\\Sepa\\Util\\Sanitizer — install, swap, or disable the string sanitiser."
---

# Sanitizer

**Namespace:** `Digitick\Sepa\Util\Sanitizer`
**File:** `src/Util/Sanitizer.php`

Global, static-state sanitiser for user-supplied text. The constructors and setters of `GroupHeader`, `PaymentInformation` and the transfer information classes call `Sanitizer::sanitize()` on some of their string fields and store the result. The DomBuilders do not sanitise; they write the stored values. Replace the default if you have stricter rules (or want to be more permissive).

- **Not every field is sanitised.** See [Which fields are sanitised](#which-fields-are-sanitised).
- **The sanitiser that counts is the one installed when the constructor or setter runs.** Changing it later does not affect values that are already set.
- **Getters return the sanitised value**, not the string you passed in.

## Static methods

### `setSanitizer(callable $callback): void`

Install a custom sanitiser. The callable must accept a `string` and return a `string`.

```php
Sanitizer::setSanitizer(function (string $value): string {
    // your rules
    return $cleaned;
});
```

Global state — affects every sanitised field set afterwards in the process. Install it before you create the group header, payments and transfers. Call `resetSanitizer()` at the end of a test or short-lived script.

### `getSanitizer(): callable`

Returns the currently-installed callable. Falls back to `[StringHelper::class, 'sanitizeString']` if none has been set.

### `sanitize(string $value): string`

Apply the current sanitiser. The constructors and setters listed below call this on your behalf — you only need to call it directly for fields that are not sanitised, or if you're prepping strings for a custom flow.

### `disableSanitizer(): void`

Install a no-op callable. Use with care: values set afterwards are stored unchanged. Mostly useful for tests that need to verify XML escaping behaviour.

### `resetSanitizer(): void`

Restore the default. Equivalent to clearing the override and letting `getSanitizer()` fall back to `StringHelper::sanitizeString`.

## Which fields are sanitised

The facades pass their array values to these constructors and setters, so the same lists apply to them.

### `GroupHeader`

Sanitised:

| Field                                  | Set by                                     |
|----------------------------------------|--------------------------------------------|
| Initiating party name                  | constructor, `setInitiatingPartyName()`    |
| Initiating party identification scheme | `setInitiatingPartyIdentificationScheme()` |

Not sanitised:

| Field               | Set by                                    |
|---------------------|-------------------------------------------|
| Message ID          | constructor, `setMessageIdentification()` |
| Initiating party ID | `setInitiatingPartyId()`                  |
| Issuer              | `setIssuer()`                             |

### `PaymentInformation`

Sanitised:

| Field                                   | Set by                                     |
|-----------------------------------------|--------------------------------------------|
| Origin name                             | constructor, `setOriginName()`             |
| Origin bank party identification        | `setOriginBankPartyIdentification()`       |
| Origin bank party identification scheme | `setOriginBankPartyIdentificationScheme()` |
| Creditor ID                             | `setCreditorId()`                          |
| Origin street name                      | `setOriginStreetName()`                    |
| Origin building number                  | `setOriginBuildingNumber()`                |
| Origin post code                        | `setOriginPostCode()`                      |
| Origin town name                        | `setOriginTownName()`                      |

Not sanitised:

| Field                        | Set by                                    |
|------------------------------|-------------------------------------------|
| Payment ID                   | constructor, `setId()`                    |
| Origin IBAN                  | constructor, `setOriginAccountIBAN()`     |
| Origin BIC                   | constructor, `setOriginAgentBIC()`        |
| Origin account currency      | constructor, `setOriginAccountCurrency()` |
| Origin country               | `setOriginCountry()` (uppercased only)    |
| Category purpose code        | `setCategoryPurposeCode()`                |
| Local instrument proprietary | `setLocalInstrumentProprietary()`         |
| Sequence type                | `setSequenceType()`                       |

### Transfer information classes

`CustomerCreditTransferInformation` and `CustomerDirectDebitTransferInformation` inherit these from `BaseTransferInformation`, except where noted.

Sanitised:

| Field                                   | Set by                                     |
|-----------------------------------------|--------------------------------------------|
| Name                                    | constructor, `setName()`                   |
| End-to-end ID                           | constructor, `setEndToEndIdentification()` |
| Remittance information                  | `setRemittanceInformation()`               |
| Creditor reference                      | `setCreditorReference()`                   |
| Creditor reference type                 | `setCreditorReferenceType()`               |
| Street name                             | `setStreetName()`                          |
| Building number                         | `setBuildingNumber()`                      |
| Floor number                            | `setFloorNumber()`                         |
| Post code                               | `setPostCode()`                            |
| Town name                               | `setTownName()`                            |
| Ultimate debtor name                    | `setUltimateDebtorName()`                  |
| Mandate ID (direct debit only)          | `setMandateId()`                           |
| Original mandate ID (direct debit only) | `setOriginalMandateId()`                   |

Not sanitised:

| Field                                    | Set by                            |
|------------------------------------------|-----------------------------------|
| IBAN                                     | constructor                       |
| BIC                                      | `setBic()`                        |
| Instruction ID                           | `setInstructionId()`              |
| UUID (UETR)                              | `setUUID()`                       |
| Currency                                 | `setCurrency()`                   |
| Country                                  | `setCountry()`                    |
| Unstructured address lines               | `setPostalAddress()`              |
| Purpose code                             | `setPurposeCode()`                |
| Category purpose code                    | `setCategoryPurposeCode()`        |
| Local instrument proprietary             | `setLocalInstrumentProprietary()` |
| Original debtor IBAN (direct debit only) | `setOriginalDebtorIban()`         |

A few setters don't sanitise but reject values that are not on an allowed list: `setPaymentMethod()` (its list is set when the payment is added to a transfer file), `setInstructionPriority()` and `setLocalInstrumentCode()` on `PaymentInformation`, and `setLocalInstrumentCode()` and `setServiceLevelCode()` on the transfer information classes.

Unsanitised values keep any unsupported characters you pass in. Clean them yourself, for example with `Sanitizer::sanitize()`, if they can contain any.

## Default behaviour

The default sanitiser is `Digitick\Sepa\Util\StringHelper::sanitizeString`. It transliterates many accented Latin characters (`ä` becomes `ae`, `é` becomes `e`) and replaces everything else outside its allowed set with spaces. It works on bytes, not characters: `&` becomes one space, a cyrillic letter two, `€` three and most emoji four or more. A sanitised value can therefore have more characters than the text you passed in, which matters for fields with a length limit. The exact mapping lives in `StringHelper`; consult that file if you need the precise rules.

## Related

- [Guide: Custom sanitization](../../guides/custom-sanitization.md) — when and how to swap the default
- [Gotchas](../../gotchas.md) — character-set notes
