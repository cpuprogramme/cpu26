<?php

declare(strict_types=1);

namespace Dotclear\Plugin\cpuSearch;

/**
 * Mots cherchés et comparaison de texte, sans accents ni majuscules.
 */
class Query
{
    private const ACCENTS = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c', 'ð' => 'd',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'œ' => 'oe', 'š' => 's', 'ß' => 'ss',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y', 'ž' => 'z',
    ];

    /** @var string[] */
    public readonly array $words;

    /**
     * Uniquement des mots de moins de 3 lettres (« IA », « Go ») : Dotclear ne les
     * indexe pas, on les cherche donc comme mots entiers, dans les noms seulement.
     */
    public readonly bool $short;

    public function __construct(string $search)
    {
        $words = self::split(self::fold(html_entity_decode($search, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $long  = array_values(array_filter($words, fn (string $w): bool => mb_strlen($w) >= 3));

        $this->short = $long === [];
        $this->words = $this->short ? $words : $long;
    }

    public static function fold(string $text): string
    {
        // Les accents « décomposés » (e + accent combinant, octets CC ou CD) sont d'abord retirés
        if (str_contains($text, "\xCC") || str_contains($text, "\xCD")) {
            $text = (string) preg_replace('/\p{Mn}+/u', '', $text);
        }

        // Bien plus rapide que Text::deaccent() sur des milliers de billets
        return strtr(mb_strtolower($text), self::ACCENTS);
    }

    /**
     * @return string[]
     */
    private static function split(string $text): array
    {
        return preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * Vrai si tous les mots cherchés sont présents dans le texte.
     */
    public function matches(string $text): bool
    {
        if ($this->words === []) {
            return false;
        }

        $text  = self::fold($text);
        $whole = $this->short ? self::split($text) : [];

        foreach ($this->words as $word) {
            if ($this->short ? !in_array($word, $whole, true) : !str_contains($text, $word)) {
                return false;
            }
        }

        return true;
    }
}
