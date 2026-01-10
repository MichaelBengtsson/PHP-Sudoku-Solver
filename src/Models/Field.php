<?php

declare(strict_types=1);

namespace Sudoku\Models;

/**
 * Represents a Sudoku puzzle field.
 */
class Field
{
    /**
     * The coordinate of this field.
     *
     * @var Coordinate
     */
    private Coordinate $coordinate;

    /**
     * Class constructor.
     *
     * @param int $row   The row index of the field.
     * @param int $col   The column index of the field.
     * @param int $value The value of the field (0 if empty).
     */
    public function __construct(int $row, int $col, private int $value)
    {
        $this->coordinate = new Coordinate($row, $col);
    }

    /**
     * Get the coordinate of this field.
     *
     * @return Coordinate The field's coordinate.
     */
    public function getCoordinate(): Coordinate
    {
        return $this->coordinate;
    }

    /**
     * Get the row index of the field.
     *
     * @return int The row index.
     */
    public function getRow(): int
    {
        return $this->coordinate->getRow();
    }

    /**
     * Get the column index of the field.
     *
     * @return int The column index.
     */
    public function getCol(): int
    {
        return $this->coordinate->getCol();
    }

    /**
     * Get the value of the field.
     *
     * @return int The value of the field.
     */
    public function getValue(): int
    {
        return $this->value;
    }

    /**
     * Set the value of the field.
     *
     * @param int $value The new value for the field.
     *
     * @return void
     */
    public function setValue(int $value): void
    {
        $this->value = $value;
    }

    /**
     * Check if the field is empty.
     *
     * @return bool True if the field is empty (value is 0), false otherwise.
     */
    public function isEmpty(): bool
    {
        return $this->value === 0;
    }
}
