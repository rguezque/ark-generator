<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use rguezque\ArkGenerator\ArkGenerator;
use rguezque\ArkGenerator\Charset;

final class ArkGeneratorTest extends TestCase {
    public function testShoulderIsNormalized(): void {
        $generator = new ArkGenerator('12345');
        $result = $generator->generate(' Ab-C ', 'Z');

        self::assertSame('abc', $result['shoulder']);
    }

    public function testCustomBladeIsNormalized(): void {
        $generator = new ArkGenerator('12345');
        $result = $generator->setBlade(' X-Y ')->generate(' Ab-C ', '');

        self::assertSame('XY', $result['blade']);
        self::assertSame('12345/abcXY', $result['identifier']);
    }

    public function testGeneratedBladeUsesMaskCharacters(): void {
        $generator = new ArkGenerator('12345', ' ARK ');
        $result = $generator->generate(' Ab-C ', ' dcbs-Z ');

        self::assertSame('ark', $result['scheme']);
        self::assertSame(5, strlen($result['blade']));
        self::assertStringContainsString($result['blade'][0], Charset::DIGITS);
        self::assertStringContainsString($result['blade'][1], Charset::LCASE_CONSONANTIC);
        self::assertStringContainsString($result['blade'][2], Charset::BETA_NUMERIC);
        self::assertStringContainsString($result['blade'][3], Charset::SPECIAL_CHARS);
        self::assertSame('z', substr($result['blade'], 4));
        self::assertSame('12345/abc' . $result['blade'], $result['identifier']);
    }

    public function testResetBladeRestoresMaskGeneration(): void {
        $generator = new ArkGenerator('12345');
        $generator->setBlade(' X-Y ')->resetBlade();

        self::assertSame('z', $generator->generate('', 'Z')['blade']);
    }

    public function testGenerateBladeRejectsAnEmptyMask(): void {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Mask cannot be empty');

        (new ArkGenerator('12345'))->generateBlade('   ');
    }

    public function testGeneratedArkIsImmutable(): void {
        $generator = (new ArkGenerator('12345'))->setBlade('initial');

        $first = $generator->generate('first');
        $second = $generator->setBlade('changed')->generate('second', 'dddd');

        self::assertSame($first, $second);
        self::assertSame('12345/firstinitial', $second['identifier']);
    }

    public function testCheckCharacterUsesArkComponentsAndExtendsFullScheme(): void {
        $generator = (new ArkGenerator('12345'))->setBlade('blade');

        $result = $generator->generate('shoulder', null, true);

        self::assertArrayHasKey('check_character', $result);
        self::assertSame(1, strlen($result['check_character']));
        self::assertStringContainsString(
            $result['check_character'],
            $result['scheme'] . $result['prefix'] . $result['suffix']
        );
        self::assertSame(
            $result['scheme'] . ':' . $result['identifier'] . $result['check_character'],
            $result['full_scheme']
        );
    }

    public function testCheckCharacterIsNotAddedByDefault(): void {
        $result = (new ArkGenerator('12345'))->generate('shoulder', 'dddd');

        self::assertArrayNotHasKey('check_character', $result);
        self::assertSame('ark:' . $result['identifier'], $result['full_scheme']);
    }
}
