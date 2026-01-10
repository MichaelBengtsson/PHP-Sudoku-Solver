<?php

declare(strict_types=1);

namespace Sudoku\Models;

/**
 * Represents a box (sub-grid) in a Sudoku puzzle.
 */
final class Box
{
    /**
     * Class constructor.
     *
     * @param Coordinate    $origin The top-left coordinate of this box.
     * @param int           $size   The size of the box (e.g., 3 for standard Sudoku).
     * @param array<Field>  $fields The fields contained in this box.
     */
    public function __construct(
        private Coordinate $origin,
        private int $size,
        private array $fields
    ) {
    }

    /**
     * Get the origin (top-left coordinate) of this box.
     *
     * @return Coordinate The origin coordinate.
     */
    public function getOrigin(): Coordinate
    {
        return $this->origin;
    }

    /**
     * Get the size of this box.
     *
     * @return int The box size.
     */
    public function getSize(): int
    {
        return $this->size;
    }

    /**
     * Get all fields in this box.
     *
     * @return array<Field> The fields in this box.
     */
    public function getFields(): array
    {
        return $this->fields;
    }

    /**
     * Check if this box contains a specific value.
     *
     * @param int $value The value to check for.
     *
     * @return bool True if the box contains the value.
     */
    public function containsValue(int $value): bool
    {
        foreach ($this->fields as $field) {
            if ($field->getValue() === $value) {
                return true;
            }
        }

        return false;
    }
}
