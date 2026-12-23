<?php

declare(strict_types=1);

namespace rguezque\ArkGenerator;

/**
 * Generates Archival Resource Key (ARK) identifiers.
 *
 * A generated identifier is immutable: the first call to generate() fixes the
 * returned data for the lifetime of this generator instance.
 */
class ArkGenerator
{
    /** @var string Identifier scheme */
    private string $scheme;

    /** @var string Name Assigning Authority Number */
    private string $naan;

    /** @var string|null Custom blade */
    private ?string $blade = null;

    /** @var array{scheme:string,prefix:string,bow:string,shoulder:string,blade:string,suffix:string,identifier:string,full_scheme:string,check_character?:string,created_at:int}|null Generated ARK data */
    private ?array $ark = null;

    /**
     * Creates an identifier generator.
     *
     * @param string $naan The NAAN (Name Assigning Authority Number, assigned to the organization)
     * @param string $scheme Identifier scheme (`ark`, `doi`, `urn` or `hdl`)
     * @throws \InvalidArgumentException if the NAAN is not a valid 5-digit number
     */
    public function __construct(string $naan, string $scheme = Scheme::ARK_SCHEME)
    {
        $naan = $this->trimWhitespace($naan);
        if (!$this->isValidNaan($naan)) {
            throw new \InvalidArgumentException('Invalid NAAN: must be a 5-digit number');
        }
        $this->naan = $naan;
        $this->scheme = strtolower($this->trimWhitespace($scheme));
    }

    /**
     * Set a custom _blade_. Whitespaces will be trimmed and hyphens removed.
     *
     * @param string $blade The string suffix
     * @return self
     * @throws \InvalidArgumentException if the blade contains diacritical marks, is not ASCII printable or if the resulting blade is empty after cleaning
     */
    public function setBlade(string $blade): self
    {
        if ($this->hasDiacriticalMarks($blade)) {
            throw new \InvalidArgumentException('Blade cannot contain diacritical marks');
        }

        if (!$this->isAscii($blade)) {
            throw new \InvalidArgumentException('Blade must contain only ASCII printable characters');
        }

        $blade = $this->trimWhitespace($this->cleanHyphens($blade));
        if ($blade === '') {
            throw new \InvalidArgumentException('Blade cannot be empty');
        }

        $this->blade = $blade;
        return $this;
    }

    /**
     * Reset the _blade_ to `null`
     *
     * @return self
     */
    public function resetBlade(): self
    {
        $this->blade = null;
        return $this;
    }

    /**
     * Generates the ARK identifier and returns its generated data.
     *
     * The result is generated once. Subsequent calls return the same data,
     * regardless of new shoulder, mask or blade values.
     *
     * @param string $shoulder Text prepended to the blade
     * @param string|null $mask Mask used to generate the blade
     * @param bool $check_character Whether to append a pseudo-random check character
     * @return array{scheme:string,prefix:string,bow:string,shoulder:string,blade:string,suffix:string,identifier:string,full_scheme:string,check_character?:string,created_at:int}
     * @throws \InvalidArgumentException If neither a mask nor a custom blade is provided
     */
    public function generate(string $shoulder, ?string $mask = null, bool $check_character = false): array
    {
        if ($this->ark) {
            return $this->ark;
        }

        if ($mask === null && !$this->blade) {
            throw new \InvalidArgumentException('Either mask or blade must be provided');
        }

        $shoulder = strtolower($this->trimWhitespace($this->cleanHyphens($shoulder)));
        $blade = $this->blade !== null
            ? $this->blade
            : $this->generateBlade($mask ?? '');

        $bow = $this->scheme . ':' . $this->naan;
        $suffix = $shoulder . $blade;
        $identifier = $this->naan . '/' . $suffix;
        $full_scheme = $this->scheme . ':' . $identifier;
        $generated_check_character = $check_character
            ? $this->generateCheckCharacter($this->scheme . $this->naan . $suffix)
            : null;
        $check_character = $generated_check_character ?? '';

        $this->ark = [
            'scheme' => $this->scheme,
            'prefix' => $this->naan,
            'bow' => $bow,
            'shoulder' => $shoulder,
            'blade' => $blade . $check_character,
            'suffix' => $suffix . $check_character,
            'identifier' => $identifier . $check_character,
            'full_scheme' => $full_scheme . $check_character,
            'created_at' => time()
        ];

        if ($generated_check_character !== null) {
            $this->ark['check_character'] = $generated_check_character;
        }

        return $this->ark;
    }

    /**
     * Selects one pseudo-random character from a non-empty character map.
     *
     * @param string $character_map Characters available for the check character
     * @throws \InvalidArgumentException If the character map is empty
     */
    private function generateCheckCharacter(string $character_map): string
    {
        $characters = preg_split('//u', $character_map, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) {
            throw new \InvalidArgumentException('Character map must be valid UTF-8');
        }

        if ($characters === []) {
            throw new \InvalidArgumentException('Character map cannot be empty');
        }

        return $characters[random_int(0, count($characters) - 1)];
    }

    /**
     * Generate and return the _blade_, based on the given mask. Any other non-mask char, is directly added.
     *
     * @param string $mask A string mask containing `d`, `c`, `b`, `s` flags or literal characters
     * @return string
     * @throws \InvalidArgumentException if the mask contains diacritical marks, is not ASCII printable or is empty after cleaning whitespaces and hyphens
     */
    public function generateBlade(string $mask): string
    {
        if ($this->hasDiacriticalMarks($mask)) {
            throw new \InvalidArgumentException('Mask cannot contain diacritical marks');
        }

        if (!$this->isAscii($mask)) {
            throw new \InvalidArgumentException('Mask must contain only ASCII printable characters');
        }

        // Remove hyphens and trim whitespace from the mask string before processing.
        // Is not lowercased, keep the original case for non-mask characters
        $mask = $this->trimWhitespace($this->cleanHyphens($mask));

        $mask_length = strlen($mask);
        if ($mask_length === 0) {
            throw new \InvalidArgumentException('Mask cannot be empty');
        }

        // Charsets availables
        $digits = Charset::DIGITS;
        $lcase_consonantic = Charset::LCASE_CONSONANTIC;
        $betanumeric = Charset::BETA_NUMERIC;
        $special_chars = Charset::SPECIAL_CHARS;

        $d_count = strlen($digits);
        $lc_count = strlen($lcase_consonantic);
        $b_count = strlen($betanumeric);
        $s_count = strlen($special_chars);

        $blade = '';

        // Recorre cada carácter de la máscara
        for ($i = 0; $i < $mask_length; $i++) {
            $mask_char = $mask[$i];
            switch ($mask_char) {
                case 'd':
                    // 'd': Generate a digit (0-9)
                    $blade .= $digits[random_int(0, $d_count - 1)];
                    break;
                case 'c':
                    // 'c': Generate an consonantic alphabet char in lowercase excluding "l" (elle) letter (bcdfghjkmnpqrstvwxz)
                    $blade .= $lcase_consonantic[random_int(0, $lc_count - 1)];
                    break;
                case 'b':
                    // 'b': Generate an betanumeric char (bcdfghjkmnpqrstvwxz0123456789)
                    $blade .= $betanumeric[random_int(0, $b_count - 1)];
                    break;
                case 's':
                    // 's': Generate an special char (=~*+@_$)
                    $blade .= $special_chars[random_int(0, $s_count - 1)];
                    break;
                default:
                    // Any other char is directly added
                    $blade .= strtolower($mask_char);
                    break;
            }
        }

        return $blade;
    }

    /**
     * Get the generated Ark data
     *
     * @return array|null The Ark data or null if not generated yet
     */
    public function getArkData(): ?array
    {
        return $this->ark;
    }

    /**
     * Remove all hyphens from a string
     * 
     * @param string $subject The string to clean
     * @return string
     */
    private function cleanHyphens(string $subject): string
    {
        return str_replace('-', '', $subject);
    }

    /**
     * Remove all whitespace characters from a string
     *
     * @param string $subject The string to clean
     * @return string
     */
    private function trimWhitespace(string $subject): string
    {
        return preg_replace('/\s+/u', '', $subject);
    }

    /**
     * Check if a string contains any diacritical marks (accents, umlauts, tildes, etc.)
     *
     * @param string $subject The string to check
     * @return bool
     */
    private function hasDiacriticalMarks(string $subject): bool
    {
        try {
            // Breaks down characters into base letter + accent mark
            $decomposed = \Normalizer::normalize($subject, \Normalizer::FORM_D);

            // \p{M} detects any diacritical marks (tildes, umlauts, tildes, etc.)
            return preg_match('/\p{M}/u', $decomposed) === 1;
        } catch (\Throwable $e) {
            return preg_match('/[áéíóúäëïöüñÑ]/iu', $subject) === 1;
        }
    }

    /**
     * Check if a string contains only ASCII characters and printable characters
     *
     * @param string $subject The string to check
     * @return bool
     */
    private function isAscii(string $subject): bool
    {
        if (function_exists('mb_check_encoding')) {
            return mb_check_encoding($subject, 'ASCII') && ctype_print($subject);
        }

        return preg_match('/^[\x00-\x7F]*$/', $subject) === 1 && ctype_print($subject);
    }

    /**
     * Validate if a string is a valid NAAN (5-digit number)
     *
     * @param string $naan The NAAN to validate
     * @return bool
     */
    function isValidNaan(string $naan): bool
    {
        return preg_match('/^\d{5}\z/', $naan) === 1;
    }
}
