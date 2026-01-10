<?php

declare(strict_types=1);

namespace Sudoku\Models;

/**
 * Represents a coordinate (row, column) in a Sudoku puzzle.
 * Immutable value object.
 */
final readonly class Coordinate
{
    /**
     * Class constructor.
     *
     * @param int $row The row index.
     * @param int $col The column index.
     */
    public function __construct(
        private int $row,
        private int $col
    ) {
    }

    /**
     * Get the row index.
     *
     * @return int The row index.
     */
    public function getRow(): int
    {
        return $this->row;
    }

    /**
     * Get the column index.
     *
     * @return int The column index.
     */
    public function getCol(): int
    {
        return $this->col;
    }

    /**
     * Get the top-left coordinate of the box containing this coordinate.
     *
     * @param int $boxSize The size of a box (e.g., 3 for standard 9x9 Sudoku).
     *
     * @return self The top-left coordinate of the containing box.
     */
    public function getBoxOrigin(int $boxSize): self
    {
        $boxRow = (int) floor($this->row / $boxSize) * $boxSize;
        $boxCol = (int) floor($this->col / $boxSize) * $boxSize;

        return new self($boxRow, $boxCol);
    }

    /**
     * Check equality with another coordinate.
     *
     * @param self $other The coordinate to compare with.
     *
     * @return bool True if coordinates are equal.
     */
    public function equals(self $other): bool
    {
        return $this->row === $other->row && $this->col === $other->col;
    }
}
