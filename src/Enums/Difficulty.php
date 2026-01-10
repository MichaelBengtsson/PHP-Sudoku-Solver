<?php

declare(strict_types=1);

namespace Sudoku\Enums;

/**
 * Difficulty levels for Sudoku puzzle generation.
 *
 * Each difficulty level corresponds to a target number of clues (filled cells)
 * that will remain in the generated puzzle.
 */
enum Difficulty: string
{
    case EASY = 'easy';
    case MEDIUM = 'medium';
    case HARD = 'hard';
    case EXPERT = 'expert';

    /**
     * Get the target number of clues for this difficulty level.
     *
     * @return int The number of cells that should remain filled.
     */
    public function getTargetClues(): int
    {
        return match ($this) {
            self::EASY => 40,    // ~45 cells removed
            self::MEDIUM => 32,  // ~53 cells removed
            self::HARD => 27,    // ~58 cells removed
            self::EXPERT => 23,  // ~62 cells removed
        };
    }

    /**
     * Get a human-readable description of the difficulty level.
     *
     * @return string The description.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::EASY => 'Easy - suitable for beginners',
            self::MEDIUM => 'Medium - requires some strategy',
            self::HARD => 'Hard - requires advanced techniques',
            self::EXPERT => 'Expert - very challenging',
        };
    }
}
