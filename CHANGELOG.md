# Changelog

## [Unreleased](https://github.com/php-sepa-xml/php-sepa-xml/compare/3.3.0...HEAD)

## [3.3.0](https://github.com/php-sepa-xml/php-sepa-xml/compare/3.2.0...3.3.0) - 2026-12-25

### Highlights

- New formats: `pain.001.001.11`, `pain.001.001.13` and `pain.008.001.12`.
- The debtor's postal address is written on credit transfers.
- Several inputs that produced a wrong or schema-invalid file now give a correct file or throw.

### Upgrade notes

No public or protected method signature changes. The following inputs behave differently than in 3.2.0.

**Now throws**

- A transfer amount of zero or below, and a EUR amount above 999999999.99 (#265).
- A direct debit `PaymentInformation` without transfers, and a direct debit transfer without a mandate ID or mandate sign date: `InvalidTransferFileConfiguration` (#282). A mandate ID that is blank counts as missing. With the default sanitiser this includes an ID made only of characters it replaces, such as `'___'` or `'€'`.
- In `pain.008.002.02` and `pain.008.003.02`, an amended debtor account without the original IBAN (#271).

**Output changes**

- Group header totals (`NbOfTxs`, `CtrlSum`) are computed from the attached payments when the file is rendered. Totals set by hand with `GroupHeader::setNumberOfTransactions()` or `setControlSumCents()` on a header that belongs to a transfer file are overwritten (#284).
- Credit transfers: `setOrigin*` address values are now written as `PstlAdr` in `Dbtr`, and a creditor town, street etc. without a country now gives a `PstlAdr` in `Cdtr` (#267).
- Address values of `'0'` are written, for example `<Flr>0</Flr>` for a ground floor. This applies to street, building, floor, post code and town, and to address lines. A country of `'0'` is still left out (#283).
- An address line of `'0'` counts towards the number of `<AdrLine>` elements. The `002` and `003` variants allow two, so `['A', '0', 'B']` now fails XSD validation there (#283).
- Empty address lines are skipped in direct debits, as they already were in credit transfers (#280).
- A BIC of `''` behaves like `null` (#281).
- Fixed element order in `InitgPty/OrgId/Othr` and `AmdmntInfDtls` (#266), and the initiating party ID in `pain.001.002.03` and `pain.001.003.03` (#270).

**Other**

- A facade can be rendered again after a render that threw: each payment is written once (#284).
- `setServiceLevelCode()` rejects a value with the message `Invalid Service Level Code: <value>`. It said `Invalid Local Instrument Code` before (#286).

### What's Changed

* Update CHANGELOG.md by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/257
* docs: list pain.001.001.10 and pain.008.001.09 in README by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/258
* Fix Rector config for Rector 2.9+ by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/263
* Add pain.001.001.11, pain.001.001.13 and pain.008.001.12 support by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/264
* Add pain.001.001.11, pain.001.001.13 and pain.008.001.12 support by @guillaume-sainthillier in https://github.com/php-sepa-xml/php-sepa-xml/pull/252
* Validate transfer amounts: at least 1 cent, EUR up to 999999999.99 by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/265
* Reject transfer amounts outside 1 to 99999999999 cents by @SashaMIT in https://github.com/php-sepa-xml/php-sepa-xml/pull/259
* Fix XSD element order in InitgPty/OrgId/Othr and AmdmntInfDtls by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/266
* Support the debtor's postal address on credit transfers by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/267
* Fix invalid initiating party ID in pain.001.002.03 and pain.001.003.03 by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/270
* Fix amended debtor account in pain.008.002.02 and pain.008.003.02 by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/271
* Fix duplicate 3.2.0 changelog entry and the workflow that caused it by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/272
* docs: correct where string sanitisation happens by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/279
* docs: correct two statements in the Sanitizer reference by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/285
* Skip empty address lines in direct debits by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/280
* Treat an empty-string BIC as missing by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/281
* Reject direct debits without transfers or mandate data by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/282
* Write address values of '0' instead of dropping them by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/283
* Fix group header totals when transfers are added after the payment is attached by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/284
* Fix the setServiceLevelCode() exception message; cover '0' address values in all formats by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/286

### New Contributors

* @guillaume-sainthillier made their first contribution in https://github.com/php-sepa-xml/php-sepa-xml/pull/252
* @SashaMIT made their first contribution in https://github.com/php-sepa-xml/php-sepa-xml/pull/259

**Full Changelog**: https://github.com/php-sepa-xml/php-sepa-xml/compare/3.2.0...3.3.0

## [3.2.0](https://github.com/php-sepa-xml/php-sepa-xml/compare/3.1.0...3.2.0) - 2026-09-14

### What's Changed

* GHAs: (deps): Bump actions/checkout from 3 to 6 by @dependabot\[bot\] in https://github.com/php-sepa-xml/php-sepa-xml/pull/241
* Update dependabot-auto-merge.yml to also commit. Note: this workflow … by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/243
* GHAs: (deps): Bump stefanzweifel/git-auto-commit-action from 4 to 7 by @dependabot\[bot\] in https://github.com/php-sepa-xml/php-sepa-xml/pull/239
* Readd `<PmtTpInf>` with necessary conditions, which was dropped in v3.0 by @mkszepp in https://github.com/php-sepa-xml/php-sepa-xml/pull/245
* Move ramsey/uuid to require-dev (#246) by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/247
* GHAs: (deps): Bump actions/cache from 5 to 6 by @dependabot\[bot\] in https://github.com/php-sepa-xml/php-sepa-xml/pull/249
* Update phpunit.yml to generate the locales required by the test suite by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/251
* Add creditor postal address support for Direct Debit (pain.008) by @sergcms in https://github.com/php-sepa-xml/php-sepa-xml/pull/250
* GHAs: (deps): Bump actions/checkout from 6 to 7 by @dependabot\[bot\] in https://github.com/php-sepa-xml/php-sepa-xml/pull/248
* Docs/restructure phase 1 by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/254
* Move some properties to protected to even the API surface out by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/255
* Add optional XSD validation by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/256

### New Contributors

* @mkszepp made their first contribution in https://github.com/php-sepa-xml/php-sepa-xml/pull/245
* @sergcms made their first contribution in https://github.com/php-sepa-xml/php-sepa-xml/pull/250

**Full Changelog**: https://github.com/php-sepa-xml/php-sepa-xml/compare/3.1.0...3.2.0

## [3.1.0](https://github.com/php-sepa-xml/php-sepa-xml/compare/2.3.2...3.1.0) - 2026-05-04

### What's Changed

* Fix spelling of Raiffeisenbank and Volksbank by @markusramsak in https://github.com/php-sepa-xml/php-sepa-xml/pull/221
* Update SECURITY.md by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/224
* Add the "Ultimate Debitor Name" field by @MarkusBauer in https://github.com/php-sepa-xml/php-sepa-xml/pull/228
* Expand unit-test coverage to 568 tests by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/235
* #229: In the SEPA credit PAIN file there should be customer information on the transfer by @MTijn in https://github.com/php-sepa-xml/php-sepa-xml/pull/230
* Feature/as xml idempotency by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/236
* Feature/issue 233 dk compliance by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/237
* Update DEV tooling by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/238
* GHAs: (deps): Bump dependabot/fetch-metadata from 2.4.0 to 3.1.0 by @dependabot\[bot\] in https://github.com/php-sepa-xml/php-sepa-xml/pull/242
* GHAs: (deps): Bump actions/cache from 3 to 5 by @dependabot\[bot\] in https://github.com/php-sepa-xml/php-sepa-xml/pull/240

### New Contributors

* @MarkusBauer made their first contribution in https://github.com/php-sepa-xml/php-sepa-xml/pull/228
* @dependabot\[bot\] made their first contribution in https://github.com/php-sepa-xml/php-sepa-xml/pull/242

**Full Changelog**: https://github.com/php-sepa-xml/php-sepa-xml/compare/3.0.0...3.1.0

## [2.3.2](https://github.com/php-sepa-xml/php-sepa-xml/tree/2.3.2)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/2.3.1...2.3.2)

## Changed

* Update docs by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/203
* Fix purpose code usage example by @BorislavSabev in https://github.com/php-sepa-xml/php-sepa-xml/pull/204
* Allow id in $paymentInformation to be a string by @derrabus in https://github.com/php-sepa-xml/php-sepa-xml/pull/205
* Allow debtorAdrLine in `$transferInformation` to be an array by @derrabus in https://github.com/php-sepa-xml/php-sepa-xml/pull/206

## [2.3.1](https://github.com/php-sepa-xml/php-sepa-xml/tree/2.3.1)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/2.3.0...2.3.1)

### Fixed

- HotFix ramsey/uuid version constraint definition which was preventing v2.3.0 from installing on platforms with php >= 8.1 as explained in #200

## [2.3.0](https://github.com/php-sepa-xml/php-sepa-xml/tree/2.3.0)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/2.2.1...2.3.0)

### Added

- Added support for `pain.001.001.09`, `pain.001.001.10`, `pain.001.001.12`
- Added retrofitted support for `pain.001.001.04`,`pain.001.001.05`, `pain.001.001.06`, `pain.001.001.07`, `pain.001.001.08` (Provided as "should work")
- Added support for `pain.008.001.09`, `pain.008.001.10`, `pain.008.001.11`
- Added retrofitted support for `pain.008.001.03`, `pain.008.001.04`,`pain.008.001.05`, `pain.008.001.06`, `pain.008.001.07`, `pain.008.001.08` (Provided as "should work")
- Added `MessageFormat` class that eases checking the exact format version used
- Added support for `Purpose Code` to Customer Credit Transfers (`CdtTrfTxInf->Purp`) when using `pain.001.xxx.nn`
- Added `Flr` (floor) in Customer addresses for DirectDebit & CreditTransfer (standards' version support varies)
- Added `StrtNm`, `BldgNb`, `PstCd` and `TwnNm` in Customer addresses for CreditTransfer (standards' version support varies)
- Added `UETR` (UUIDv4) in the PaymentIdentification. The UUID is automatically generated or can be set externally. A getter and a setter are available.
- Added `localInstrumentProprietary` support in SCTs
- Added `setCategoryPurposeCode()` & `getCategoryPurposeCode()` to be able to pass the payment category in TransferInformation
- Added an `asDom()` method in the DomBuilder allowing to get the built DomDocument object for further manipulation
- Added a `Sanitizer` class with the capability to replace the default sanitization logic or fully disable it. Check [the docs](doc/string_sanitization.md) for more info
- Added Dependabot support
- Added phpfaker/faker as a dev dependency. We are going to migrate all tests to use Faker data in the future.

### Changed

- Changed the default format to `pain.001.001.09` for CreditTransfers (was `pain.001.002.03`) and `pain.008.001.09` for DirectDebits (was `pain.008.002.02`)
- Changed the way we check which element should exist in what standards' version
- Updated most test cases to run against all supported pain format versions

### Fixed

- Fixed XML file placement order for `LocalInstrumentCode`
- Converted all interfaces using DateTime to use DateTimeInterface
- Switched from using DateTime instances internally to DateTimeImmutable instances
- Fixed PHPUnit config file
- Fixed PHPUnit deprecations
- Small changes in PHPUnit Fixtures
- Updated GitHub actions
  -- Run phpstan, phpunit on PR against master
  -- Prepare to automatically run `rector`, check for changes and commit them
- Updated all dependencies to their latest versions
  -- Updated rector/rector and phpstan/phpstan to version 2.x
  -- Updated phpunit/phpunit to version 10.x
- Ran rector/rector manually and integrated the changes
- Fixed all PHPStan errors up to level 4

Special thanks to our new contributors  @mkszepp, @larsiinger & @fidelodz for their submissions!

## [2.2.1](https://github.com/php-sepa-xml/php-sepa-xml/tree/2.2.1)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/2.2.0...2.2.1)

**Closed issues:**

- Add apostrophe to StringHelper.php as per the Extended Character Set [#162](https://github.com/php-sepa-xml/php-sepa-xml/issues/162)

## [2.0.0](https://github.com/php-sepa-xml/php-sepa-xml/tree/2.0.0)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/2.0.0...HEAD)

**Closed issues:**

- PaymentInformation::getLocalInstrumentCode() must be of the type int or null, string returned [#105](https://github.com/php-sepa-xml/php-sepa-xml/issues/105)

## [2.0-rc2](https://github.com/php-sepa-xml/php-sepa-xml/tree/2.0-rc2) (2020-08-12)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/2.0-rc1...2.0-rc2)

**Closed issues:**

- Question about this project [#103](https://github.com/php-sepa-xml/php-sepa-xml/issues/103)

**Merged pull requests:**

- fix local instrument code return type [#106](https://github.com/php-sepa-xml/php-sepa-xml/pull/106) ([monofone](https://github.com/monofone))
- Added support for creditorReferenceType to CustomerCreditFacade [#104](https://github.com/php-sepa-xml/php-sepa-xml/pull/104) ([ttaelman](https://github.com/ttaelman))
- Rebase of pull request #66 [#102](https://github.com/php-sepa-xml/php-sepa-xml/pull/102) ([mogilvie](https://github.com/mogilvie))

## [2.0-rc1](https://github.com/php-sepa-xml/php-sepa-xml/tree/2.0-rc1) (2020-06-19)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.6.2...2.0-rc1)

**Closed issues:**

- Payment Info CIF/NIF (id) Required [#98](https://github.com/php-sepa-xml/php-sepa-xml/issues/98)
- \[Question\] Schema pain.008.002.02 is inofficial? [#91](https://github.com/php-sepa-xml/php-sepa-xml/issues/91)
- Debitor name and end-to-end id not sanitized [#90](https://github.com/php-sepa-xml/php-sepa-xml/issues/90)
- Impossible to add PstlAdr in format pain.008.001.02 [#88](https://github.com/php-sepa-xml/php-sepa-xml/issues/88)

**Merged pull requests:**

- Php 7.2 / Phpunit 9 / PSR-4 / Refacto tests [#101](https://github.com/php-sepa-xml/php-sepa-xml/pull/101) ([VincentLanglet](https://github.com/VincentLanglet))
- Add throws tag [#100](https://github.com/php-sepa-xml/php-sepa-xml/pull/100) ([VincentLanglet](https://github.com/VincentLanglet))
- Increase php versions to run tests for [#97](https://github.com/php-sepa-xml/php-sepa-xml/pull/97) ([monofone](https://github.com/monofone))

**Important changes:**

- The direct debit transfer amount has been changed from string to int. You must add the amount as integer cent values, otherwise the SEPA export may contain wrong amounts.

## [1.6.2](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.6.2) (2020-02-13)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.6.1...1.6.2)

**Merged pull requests:**

- Add additional pain format for PstlAdr [#89](https://github.com/php-sepa-xml/php-sepa-xml/pull/89) ([monofone](https://github.com/monofone))
- remove php 5.4 and 5.5 [#87](https://github.com/php-sepa-xml/php-sepa-xml/pull/87) ([dakira](https://github.com/dakira))

## [1.6.1](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.6.1) (2019-11-04)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.6.0...1.6.1)

**Closed issues:**

- Batch Booking [#81](https://github.com/php-sepa-xml/php-sepa-xml/issues/81)
- \[PAIN.008.001.02\] Dutch validation issues [#72](https://github.com/php-sepa-xml/php-sepa-xml/issues/72)

**Merged pull requests:**

- Init $paymentInformations value [#86](https://github.com/php-sepa-xml/php-sepa-xml/pull/86) ([VincentLanglet](https://github.com/VincentLanglet))

## [1.6.0](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.6.0) (2019-06-06)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.5.0...1.6.0)

**Closed issues:**

- Version bump? [#80](https://github.com/php-sepa-xml/php-sepa-xml/issues/80)
- PHP 5.1 [#79](https://github.com/php-sepa-xml/php-sepa-xml/issues/79)

**Merged pull requests:**

- Update CustomerDirectDebitFacade.php [#82](https://github.com/php-sepa-xml/php-sepa-xml/pull/82) ([ouraios](https://github.com/ouraios))

## [1.5.0](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.5.0) (2019-02-11)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.4.0...1.5.0)

**Merged pull requests:**

- Update StringHelper.php [#78](https://github.com/php-sepa-xml/php-sepa-xml/pull/78) ([mrgarry](https://github.com/mrgarry))
- Small additions for Finnish banks compatibility [#77](https://github.com/php-sepa-xml/php-sepa-xml/pull/77) ([joosev](https://github.com/joosev))
- Add unstructured creditor address to credit transfer xml. [#76](https://github.com/php-sepa-xml/php-sepa-xml/pull/76) ([ghrichrist](https://github.com/ghrichrist))

## [1.4.0](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.4.0) (2018-11-16)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.3.0...1.4.0)

**Closed issues:**

- Amount is always divided by 100 [#73](https://github.com/php-sepa-xml/php-sepa-xml/issues/73)
- CreDtTm bad string length [#70](https://github.com/php-sepa-xml/php-sepa-xml/issues/70)
- BIC optional [#69](https://github.com/php-sepa-xml/php-sepa-xml/issues/69)
- Output is not ISO 20022 XSD comliant [#65](https://github.com/php-sepa-xml/php-sepa-xml/issues/65)
- Add pain.008.003.02 support [#59](https://github.com/php-sepa-xml/php-sepa-xml/issues/59)
- Make sure <ReqdColltnDt> is a TARGET2 day [#58](https://github.com/php-sepa-xml/php-sepa-xml/issues/58)

**Merged pull requests:**

- Add option to set due date for credit transfer [#74](https://github.com/php-sepa-xml/php-sepa-xml/pull/74) ([aquariuz](https://github.com/aquariuz))
- Add instruction priority to payment information [#71](https://github.com/php-sepa-xml/php-sepa-xml/pull/71) ([mludvik](https://github.com/mludvik))

## [1.3.0](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.3.0) (2018-01-30)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.2.1...1.3.0)

**Closed issues:**

- Not working with PHP 5.6, debian 8 [#56](https://github.com/php-sepa-xml/php-sepa-xml/issues/56)

**Merged pull requests:**

- ability to set instructionId in "CreditTransfer with Factory" [#62](https://github.com/php-sepa-xml/php-sepa-xml/pull/62) ([mwenghi](https://github.com/mwenghi))
- Added support for pain.008.003.02 [#61](https://github.com/php-sepa-xml/php-sepa-xml/pull/61) ([monofone](https://github.com/monofone))
- Readme improvements [#57](https://github.com/php-sepa-xml/php-sepa-xml/pull/57) ([ArneTR](https://github.com/ArneTR))

## [1.2.1](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.2.1) (2017-08-31)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.2.0...1.2.1)

**Closed issues:**

- Format of PaymentInformation->getDueDate() [#54](https://github.com/php-sepa-xml/php-sepa-xml/issues/54)
- Is the BIC required? [#32](https://github.com/php-sepa-xml/php-sepa-xml/issues/32)

## [1.2.0](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.2.0) (2017-08-31)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.1.4...1.2.0)

**Closed issues:**

- Filter out characters like _ [#43](https://github.com/php-sepa-xml/php-sepa-xml/issues/43)
- Support for pain.001.003.03? [#27](https://github.com/php-sepa-xml/php-sepa-xml/issues/27)

**Merged pull requests:**

- Allow common slashes in sanitized strings [#60](https://github.com/php-sepa-xml/php-sepa-xml/pull/60) ([keltuo](https://github.com/keltuo))
- Setters for organization id and identification scheme [#53](https://github.com/php-sepa-xml/php-sepa-xml/pull/53) ([Jontsa](https://github.com/Jontsa))
- Better headers formatting [#51](https://github.com/php-sepa-xml/php-sepa-xml/pull/51) ([caseycs](https://github.com/caseycs))
- Update README.md [#50](https://github.com/php-sepa-xml/php-sepa-xml/pull/50) ([BorislavSabev](https://github.com/BorislavSabev))
- Update Util\\StringHelper - add some more chars [#48](https://github.com/php-sepa-xml/php-sepa-xml/pull/48) ([BorislavSabev](https://github.com/BorislavSabev))
- Update string helper [#46](https://github.com/php-sepa-xml/php-sepa-xml/pull/46) ([monofone](https://github.com/monofone))
- Directdebit bic optional [#45](https://github.com/php-sepa-xml/php-sepa-xml/pull/45) ([monofone](https://github.com/monofone))
- Fix #43 [#44](https://github.com/php-sepa-xml/php-sepa-xml/pull/44) ([amenk](https://github.com/amenk))
- Don't add RemittanceElement when there is no RemittanceInformation [#41](https://github.com/php-sepa-xml/php-sepa-xml/pull/41) ([gertvr](https://github.com/gertvr))
- Update amendments with compliance to SDD Rulebook v9 [#39](https://github.com/php-sepa-xml/php-sepa-xml/pull/39) ([jarnovanleeuwen](https://github.com/jarnovanleeuwen))

## [1.1.4](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.1.4) (2017-01-01)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.1.3...1.1.4)

**Closed issues:**

- BtchBookg element [#36](https://github.com/php-sepa-xml/php-sepa-xml/issues/36)

**Merged pull requests:**

- Update PaymentInformation.php [#38](https://github.com/php-sepa-xml/php-sepa-xml/pull/38) ([andreasschroth](https://github.com/andreasschroth))

## [1.1.3](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.1.3) (2016-11-18)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.1.2...1.1.3)

**Closed issues:**

- How to set <ReqdColltnDt> [#35](https://github.com/php-sepa-xml/php-sepa-xml/issues/35)

**Merged pull requests:**

- Check for value to be not null [#37](https://github.com/php-sepa-xml/php-sepa-xml/pull/37) ([monofone](https://github.com/monofone))

## [1.1.2](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.1.2) (2016-11-02)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.1.1...1.1.2)

**Closed issues:**

- No luck getting diaeresis/trema in the XML [#30](https://github.com/php-sepa-xml/php-sepa-xml/issues/30)
- CustomerCreditFacade missing from current stable [#25](https://github.com/php-sepa-xml/php-sepa-xml/issues/25)
- Actual status? [#13](https://github.com/php-sepa-xml/php-sepa-xml/issues/13)
- Referenced XSD version should be updated to 008.003.02 for direct debit [#12](https://github.com/php-sepa-xml/php-sepa-xml/issues/12)

**Merged pull requests:**

- Fixed amounts with decimals [#31](https://github.com/php-sepa-xml/php-sepa-xml/pull/31) ([vaites](https://github.com/vaites))
- Extended string sanitizer with many characters [#29](https://github.com/php-sepa-xml/php-sepa-xml/pull/29) ([naitsirch](https://github.com/naitsirch))

## [1.1.1](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.1.1) (2015-12-14)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.1.0...1.1.1)

**Implemented enhancements:**

- Improved Jarnovanleeuwen amendments [#20](https://github.com/php-sepa-xml/php-sepa-xml/pull/20) ([monofone](https://github.com/monofone))

**Fixed bugs:**

- Add: Missing CustomerCreditFacade [#16](https://github.com/php-sepa-xml/php-sepa-xml/pull/16) ([BenjaminPaap](https://github.com/BenjaminPaap))

**Closed issues:**

- Refactor Documentation [#21](https://github.com/php-sepa-xml/php-sepa-xml/issues/21)
- Missing class CustomerCreditFacade [#14](https://github.com/php-sepa-xml/php-sepa-xml/issues/14)
- Excess data in pain.008.001.02 [#10](https://github.com/php-sepa-xml/php-sepa-xml/issues/10)

**Merged pull requests:**

- Install compatible PHPUnit version and use it on Travis CI [#24](https://github.com/php-sepa-xml/php-sepa-xml/pull/24) ([xabbuh](https://github.com/xabbuh))
- Tests for all schemas [#23](https://github.com/php-sepa-xml/php-sepa-xml/pull/23) ([BenjaminPaap](https://github.com/BenjaminPaap))
- Split the docs into two parts to get a better overview [#22](https://github.com/php-sepa-xml/php-sepa-xml/pull/22) ([monofone](https://github.com/monofone))
- Updated README with CreditTransfer facade example [#19](https://github.com/php-sepa-xml/php-sepa-xml/pull/19) ([monofone](https://github.com/monofone))
- Remove PHP7 from allow_failures [#17](https://github.com/php-sepa-xml/php-sepa-xml/pull/17) ([soullivaneuh](https://github.com/soullivaneuh))

## [1.1.0](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.1.0) (2015-11-25)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/1.0.0...1.1.0)

**Closed issues:**

- Documentation [#9](https://github.com/php-sepa-xml/php-sepa-xml/issues/9)
- New release tag [#8](https://github.com/php-sepa-xml/php-sepa-xml/issues/8)
- Travis build state "unknown" [#7](https://github.com/php-sepa-xml/php-sepa-xml/issues/7)

**Merged pull requests:**

- Added DirectDebit and Credit from custom GroupHeader [#11](https://github.com/php-sepa-xml/php-sepa-xml/pull/11) ([eusonlito](https://github.com/eusonlito))

## [1.0.0](https://github.com/php-sepa-xml/php-sepa-xml/tree/1.0.0) (2014-12-15)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/0.10.1...1.0.0)

**Merged pull requests:**

- Fixed: Custom EndToEndId in DirectDebits [#6](https://github.com/php-sepa-xml/php-sepa-xml/pull/6) ([BenjaminPaap](https://github.com/BenjaminPaap))
- \[TASK\] Fixed travis build state [#5](https://github.com/php-sepa-xml/php-sepa-xml/pull/5) ([monofone](https://github.com/monofone))
- \[TASK\] Changed the order for creating the timestamp [#3](https://github.com/php-sepa-xml/php-sepa-xml/pull/3) ([monofone](https://github.com/monofone))
- Allow setting an optional EndToEndId [#1](https://github.com/php-sepa-xml/php-sepa-xml/pull/1) ([BenjaminPaap](https://github.com/BenjaminPaap))

## [0.10.1](https://github.com/php-sepa-xml/php-sepa-xml/tree/0.10.1) (2013-12-19)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/0.10.0...0.10.1)

## [0.10.0](https://github.com/php-sepa-xml/php-sepa-xml/tree/0.10.0) (2013-10-24)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/0.9.3...0.10.0)

## [0.9.3](https://github.com/php-sepa-xml/php-sepa-xml/tree/0.9.3) (2013-09-05)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/0.9.2...0.9.3)

## [0.9.2](https://github.com/php-sepa-xml/php-sepa-xml/tree/0.9.2) (2013-09-05)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/0.9.1...0.9.2)

## [0.9.1](https://github.com/php-sepa-xml/php-sepa-xml/tree/0.9.1) (2013-07-12)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/0.9...0.9.1)

## [0.9](https://github.com/php-sepa-xml/php-sepa-xml/tree/0.9) (2013-05-13)

[Full Changelog](https://github.com/php-sepa-xml/php-sepa-xml/compare/d5b0151981907723cdf3dc53294d641a8060104f...0.9)
