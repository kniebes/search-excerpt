<?php declare(strict_types=1);

namespace Kniebes\SearchExcerpt;

use \Transliterator;

class SearchExcerpt
{
    private const int MAX_WORDS = 45;
    private const int LEADING_WORDS = 10;
    private const int MIN_TERM_LENGTH = 3;
    private const string WORD_PATTERN = '/[\p{L}\p{N}\p{M}]+/u';
    private const string BLOCK_TAG_PATTERN = '/<\/?(?:p|div|br|hr|li|ul|ol|dl|dt|dd|h[1-6]|blockquote|pre|figure|table|tr|td|th|section|article|aside)\b[^>]*>/i';

    private Transliterator $transliterator;
    private array $terms;

    public function __construct(string $searchTerm)
    {
        $this->transliterator = Transliterator::create('NFD; [:Nonspacing Mark:] Remove; Latin-ASCII; Lower()');
        $this->terms = $this->extractTerms($searchTerm);
    }

    public function create(string $html): string
    {
        $text = $this->extractText($html);
        preg_match_all(self::WORD_PATTERN, $text, $matches, PREG_OFFSET_CAPTURE);
        $words = $matches[0];
        if (empty($words)) {
            return '';
        }

        $hits = $this->findHits($words);
        $first = $this->findFirstWord(hits: $hits, wordCount: count($words));
        $last = min($first + self::MAX_WORDS, count($words)) - 1;

        return $this->render(text: $text, words: $words, hits: $hits, first: $first, last: $last);
    }

    private function extractTerms(string $searchTerm): array
    {
        $terms = [];
        foreach (preg_split('/[^\p{L}\p{N}]+/u', $searchTerm, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if (mb_strlen($word) >= self::MIN_TERM_LENGTH) {
                $terms[] = $this->normalize($word);
            }
        }

        return array_values(array_unique($terms));
    }

    private function extractText(string $html): string
    {
        $html = preg_replace('/<(figcaption|script|style)\b[^>]*>.*?<\/\1>/is', ' ', $html);
        $html = preg_replace(self::BLOCK_TAG_PATTERN, ' ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    private function findHits(array $words): array
    {
        $hits = [];
        foreach ($words as $index => [$word]) {
            $normalizedWord = $this->normalize($word);
            foreach ($this->terms as $term) {
                if (str_starts_with($normalizedWord, $term)) {
                    $hits[$index][] = $term;
                }
            }
        }

        return $hits;
    }

    private function findFirstWord(array $hits, int $wordCount): int
    {
        $bestFirst = 0;
        $bestScore = 0;
        foreach (array_keys($hits) as $hitIndex) {
            $first = max(0, $hitIndex - self::LEADING_WORDS);
            $termsInWindow = [];
            foreach ($hits as $index => $terms) {
                if ($index >= $first && $index < $first + self::MAX_WORDS) {
                    array_push($termsInWindow, ...$terms);
                }
            }
            $score = count(array_unique($termsInWindow));
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestFirst = $first;
            }
        }

        return max(0, min($bestFirst, $wordCount - self::MAX_WORDS));
    }

    private function render(string $text, array $words, array $hits, int $first, int $last): string
    {
        $isCutAtStart = $first > 0;
        $isCutAtEnd = $last < count($words) - 1;
        $position = $isCutAtStart ? $words[$first][1] : 0;
        $end = $isCutAtEnd ? $words[$last][1] + strlen($words[$last][0]) : strlen($text);

        $excerpt = $isCutAtStart ? '… ' : '';
        for ($i = $first; $i <= $last; $i++) {
            if (!isset($hits[$i])) {
                continue;
            }
            [$word, $offset] = $words[$i];
            $excerpt .= htmlspecialchars(substr($text, $position, $offset - $position));
            $excerpt .= '<mark>' . htmlspecialchars($word) . '</mark>';
            $position = $offset + strlen($word);
        }
        $excerpt .= htmlspecialchars(substr($text, $position, $end - $position));

        return $excerpt . ($isCutAtEnd ? ' …' : '');
    }

    private function normalize(string $word): string
    {
        return $this->transliterator->transliterate($word);
    }
}
