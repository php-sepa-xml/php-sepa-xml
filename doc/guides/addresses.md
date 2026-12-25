---
title: "Addresses"
description: "Emit structured postal addresses for credit and direct debit transfers, including non-EEA debtors."
---

# Addresses

> **At a glance**
>
> - **Use this when:** a creditor or debtor lives outside the EEA, or your bank requires a structured `<PstlAdr>` block.
> - **Key types:** address setters on `CustomerCreditTransferInformation` / `CustomerDirectDebitTransferInformation`; address keys on the facade `addTransfer` array.
> - **Output:** a `<PstlAdr>` block per transfer in the rendered XML.

If the debtor account belongs to a bank that is not a member of the European
Economic Area (EEA), the address data of the account holder must be added to
the transaction. For sure one must do this for the following countries:
Switzerland, Andorra, Monaco, San Marino, Vatican City and the United Kingdom.
Though it is generally a good practice to add this data anyway.

> ⚠️ **Gotcha**
>
> Setting only some of the address fields emits a partial `<PstlAdr>` block
> that some banks reject. Either fill the whole cascade (`setCountry`,
> `setPostCode`, `setTownName`, `setStreetName`, `setBuildingNumber`,
> `setFloorNumber`) or none of it. See
> [Gotchas: DD non-EEA addresses](../gotchas.md#dd-non-eea-addresses-need-the-full-setter-cascade).

## Direct Debit example

```php
$directDebit->addTransfer('firstPayment', [
    'amount'            => 1499,
    'debtorIban'        => 'CH6089144731137988786',
    'debtorBic'         => 'CRESCHZZXXX',
    'debtorName'        => 'John Doe',
    // ...
    // and the relevant address data
    'debtorCountry'     => 'CH',
    'postCode'          => '8245',
    'townName'          => 'Feuerthalen',
    'streetName'        => 'Example Street',
    'buildingNumber'    => '12',
    'floorNumber'       => '13'
]);
```

## Credit Transfer example

For Credit Transfer the equivalent address setters live on
`CustomerCreditTransferInformation` and are called individually:

```php
$transfer->setCountry('BG');
$transfer->setPostCode('1000');
$transfer->setTownName('Nowhere');
$transfer->setStreetName('Some Street');
$transfer->setBuildingNumber(12);
$transfer->setFloorNumber(13);
```

With the facade, pass `postCode`, `townName`, `streetName`, `buildingNumber`,
`floorNumber`, `creditorCountry` and `creditorAdrLine` to `addTransfer`. The
older `debtorCountry` and `debtorAdrLine` keys are deprecated aliases for the
last two: despite their name they set the creditor's address.

## Your own address

Some banks also require the address of the party that submits the file: the
debtor for credit transfers, the creditor for direct debits. It is set once per
payment, on `PaymentInformation`:

```php
$payment->setOriginStreetName('Main Street');
$payment->setOriginBuildingNumber('14');
$payment->setOriginPostCode('1010');
$payment->setOriginTownName('Vienna');
$payment->setOriginCountry('AT');
```

With the facade, pass the same data to `addPaymentInfo`, prefixed with `debtor`
for credit transfers or `creditor` for direct debits:

```php
$customerCredit->addPaymentInfo('firstPayment', [
    // ...
    'debtorStreetName'     => 'Main Street',
    'debtorBuildingNumber' => '14',
    'debtorPostCode'       => '1010',
    'debtorTownName'       => 'Vienna',
    'debtorCountry'        => 'AT',
]);
```

The `002` and `003` pain variants only support the country.

## Which values count as not set

- **Structured fields** (street name, building number, floor number, post code, town name, for a transfer and for your own address): `null` and `''` are left out. `'0'` is a value and is written, so a ground floor set with `setFloorNumber('0')` gives `<Flr>0</Flr>`.
- **Country:** `null`, `''` and `'0'` are left out. `'0'` is not a country code.
- **Address lines** from `setPostalAddress()`: `null` and `''` entries are skipped, in credit transfers and in direct debits. A line of `'0'` is written.

A line of `'0'` counts towards the number of `<AdrLine>` elements a format allows. The `002` and `003` variants allow two.

## Related

- [Reference: PaymentInformation](../reference/classes/payment-information.md)
- [Reference: CustomerCreditTransferInformation](../reference/classes/customer-credit-transfer-information.md)
- [Reference: CustomerDirectDebitTransferInformation](../reference/classes/customer-direct-debit-transfer-information.md)
- [Gotchas: DD non-EEA addresses](../gotchas.md#dd-non-eea-addresses-need-the-full-setter-cascade)
