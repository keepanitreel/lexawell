<?php

namespace App\Services\Indexing;

class TextChunker
{
    /**
     * Split text into token-aware chunks with overlap.
     *
     * @return list<array{content: string, position: int, token_count: int}>
     */
    public function chunk(string $text, int $maxTokens = 500, int $overlap = 50): array
    {
        $text = trim($text);

        if ($text === '') {
            return [];
        }

        $paragraphs = preg_split('/\n\s*\n/', $text);
        $chunks = [];
        $currentChunk = '';
        $position = 0;

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '') {
                continue;
            }

            $combined = $currentChunk === ''
                ? $paragraph
                : $currentChunk."\n\n".$paragraph;

            if ($this->estimateTokens($combined) <= $maxTokens) {
                $currentChunk = $combined;
            } else {
                // Current chunk is full — flush it if non-empty
                if ($currentChunk !== '') {
                    $chunks[] = $this->buildChunk($currentChunk, $position++);
                }

                // If single paragraph exceeds max, split by sentences
                if ($this->estimateTokens($paragraph) > $maxTokens) {
                    $sentenceChunks = $this->splitBySentences($paragraph, $maxTokens);

                    foreach ($sentenceChunks as $sentenceChunk) {
                        $chunks[] = $this->buildChunk($sentenceChunk, $position++);
                    }

                    $currentChunk = '';
                } else {
                    $currentChunk = $paragraph;
                }
            }
        }

        if ($currentChunk !== '') {
            $chunks[] = $this->buildChunk($currentChunk, $position);
        }

        if ($overlap > 0 && count($chunks) > 1) {
            $chunks = $this->applyOverlap($chunks, $overlap, $maxTokens);
        }

        return $chunks;
    }

    /**
     * @return list<string>
     */
    private function splitBySentences(string $text, int $maxTokens): array
    {
        $sentences = preg_split('/(?<=[.!?])\s+/', $text);
        $chunks = [];
        $currentChunk = '';

        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);

            if ($sentence === '') {
                continue;
            }

            $combined = $currentChunk === ''
                ? $sentence
                : $currentChunk.' '.$sentence;

            if ($this->estimateTokens($combined) <= $maxTokens) {
                $currentChunk = $combined;
            } else {
                if ($currentChunk !== '') {
                    $chunks[] = $currentChunk;
                }

                // If a single sentence exceeds max, force-split at token boundary
                if ($this->estimateTokens($sentence) > $maxTokens) {
                    $chunks = array_merge($chunks, $this->forceSplit($sentence, $maxTokens));
                    $currentChunk = '';
                } else {
                    $currentChunk = $sentence;
                }
            }
        }

        if ($currentChunk !== '') {
            $chunks[] = $currentChunk;
        }

        return $chunks;
    }

    /**
     * Force-split text at word boundaries when it exceeds max tokens.
     *
     * @return list<string>
     */
    private function forceSplit(string $text, int $maxTokens): array
    {
        $words = preg_split('/\s+/', $text);
        $chunks = [];
        $currentChunk = '';

        foreach ($words as $word) {
            $combined = $currentChunk === ''
                ? $word
                : $currentChunk.' '.$word;

            if ($this->estimateTokens($combined) <= $maxTokens) {
                $currentChunk = $combined;
            } else {
                if ($currentChunk !== '') {
                    $chunks[] = $currentChunk;
                }
                $currentChunk = $word;
            }
        }

        if ($currentChunk !== '') {
            $chunks[] = $currentChunk;
        }

        return $chunks;
    }

    /**
     * Apply overlap by prepending the tail of the previous chunk to the next.
     *
     * @param  list<array{content: string, position: int, token_count: int}>  $chunks
     * @return list<array{content: string, position: int, token_count: int}>
     */
    private function applyOverlap(array $chunks, int $overlap, int $maxTokens): array
    {
        $result = [$chunks[0]];

        for ($i = 1; $i < count($chunks); $i++) {
            $previousWords = preg_split('/\s+/', $chunks[$i - 1]['content']);
            $overlapWordCount = (int) ceil($overlap / 1.3);
            $overlapWords = array_slice($previousWords, -$overlapWordCount);
            $overlapText = implode(' ', $overlapWords);

            $combined = $overlapText.' '.$chunks[$i]['content'];

            if ($this->estimateTokens($combined) <= $maxTokens) {
                $result[] = $this->buildChunk($combined, $chunks[$i]['position']);
            } else {
                $result[] = $chunks[$i];
            }
        }

        return $result;
    }

    /**
     * @return array{content: string, position: int, token_count: int}
     */
    private function buildChunk(string $content, int $position): array
    {
        return [
            'content' => $content,
            'position' => $position,
            'token_count' => $this->estimateTokens($content),
        ];
    }

    /**
     * Approximate token count: word_count * 1.3
     */
    public function estimateTokens(string $text): int
    {
        return (int) ceil(str_word_count($text) * 1.3);
    }
}
