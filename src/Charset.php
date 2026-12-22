<?php

declare(strict_types=1);

namespace rguezque\ArkGenerator;

/**
 * Character sets used for generating ARK identifiers
 */
final class Charset
{
    /** @var string Integer digits */
    const DIGITS = '0123456789';

    /** @var string Lowercase consonantic alphabet, excluding "l" (elle) letter */
    const LCASE_CONSONANTIC = 'bcdfghjkmnpqrstvwxyz';

    /** @var string Uppercase alphabet */
    const UCASE_CONSONANTIC = 'BCDFGHJKLMNPQRSTVWXYZ';

    /** @var string Special chars (=~*+@_$) */
    const SPECIAL_CHARS = '=~*+@_$';

    /** @var string Betanumeric digits (bcdfghjkmnpqrstvwxz0123456789) excluding vocals and "l" (elle) letter */
    const BETA_NUMERIC = self::DIGITS . self::LCASE_CONSONANTIC;

    /** @var string Extended betanumeric digits (bcdfghjkmnpqrstvwxz0123456789BCDFGHJKLMNPQRSTVWXYZ) */
    const EXTENDED = self::BETA_NUMERIC . self::UCASE_CONSONANTIC;
}
