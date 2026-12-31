<?php

namespace Digitick\Sepa\Tests\Unit\Util;

use Digitick\Sepa\Util\StringHelper;
use PHPUnit\Framework\TestCase;

/**
 * Unit test for StringHelper
 */
class StringHelperTest extends TestCase
{
    /**
     * Tests german characters' translation
     */
    public function testGermanCharacters(): void
    {
        $string = 'ÄÖÜäöüß';

        $this->assertEquals('AeOeUeaeoeuess', StringHelper::sanitizeString($string));
    }

    /**
     * Tests some special characters' translation
     */
    public function testSpecialCharacters(): void
    {
        $string = "Az09#_<&*:?,-/(+.)' ";

        $this->assertEquals("Az09     :?,-/(+.)' ", StringHelper::sanitizeString($string));
    }

    /**
     * Tests the letters of other SEPA countries, see the EPC217-08 conversion table
     *
     * @dataProvider latinLetters
     */
    public function testLatinLetters(string $string, string $expected): void
    {
        $this->assertSame($expected, StringHelper::sanitizeString($string));
    }

    public static function latinLetters(): iterable
    {
        yield 'Croatian' => ['ĆČĐŠŽ ćčđšž', 'CCDSZ ccdsz'];
        yield 'Czech' => ['ČĎĚŇŘŠŤŮÝŽ čďěňřšťůýž', 'CDENRSTUYZ cdenrstuyz'];
        yield 'French' => ['ŒŸ œÿ', 'OY oy'];
        yield 'Hungarian' => ['ŐŰ őű', 'OU ou'];
        yield 'Latvian' => ['ĀČĒĢĪĶĻŅŠŪŽ āčēģīķļņšūž', 'ACEGIKLNSUZ acegiklnsuz'];
        yield 'Lithuanian' => ['ĄČĘĖĮŠŲŪŽ ąčęėįšųūž', 'ACEEISUUZ aceeisuuz'];
        yield 'Maltese' => ['ĊĠĦŻ ċġħż', 'CGHZ cghz'];
        yield 'Polish' => ['ĄĆĘŁŃÓŚŹŻ ąćęłńóśźż', 'ACELNOSZZ acelnoszz'];
        yield 'Romanian' => ['ĂÂÎȘȚŞŢ ăâîșțşţ', 'AAISTST aaistst'];
        yield 'Slovak' => ['ĎĹĽŇŔŤ ďĺľňŕť', 'DLLNRT dllnrt'];
        yield 'Turkish' => ['ĞİŞ ğış', 'GIS gis'];
        yield 'Welsh' => ['ŴŶ ŵŷ', 'WY wy'];
        yield 'Names' => ['Dvořák, Łukasz, Erdős', 'Dvorak, Lukasz, Erdos'];
    }

    /**
     * Tests that letters of other scripts are still replaced
     */
    public function testOtherScripts(): void
    {
        $this->assertSame('a  b    c', StringHelper::sanitizeString('aжbΩλc'));
    }
}
