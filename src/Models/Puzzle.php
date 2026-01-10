<?php

declare(strict_types=1);

namespace Sudoku\Models;

/**
 * Represents a Sudoku puzzle.
 */
class Puzzle
{
    /**
     * The fields for each row of the puzzle to help with lookup.
     *
     * @var array<int, array<Field>>
     */
    private array $rows = [];

    /**
     * The fields for each column of the puzzle to help with lookup.
     *
     * @var array<int, array<Field>>
     */
    private array $columns = [];

    /**
     * The size of each box in the puzzle.
     *
     * @var int
     */
    private int $boxSize;

    /**
     * Class constructor.
     *
     * @param int            $size    The size of the Sudoku puzzle (e.g., 9 for a 9x9 puzzle).
     * @param array<Field[]> $grid    A 2D array representing the Sudoku grid. Optional,
     *                                if not provided, an empty grid will be created.
     * @param int            $boxSize The size of each box (default 3 for standard 9x9 Sudoku).
     *
     * @return void
     */
    public function __construct(private int $size, private array $grid = [], int $boxSize = 3)
    {
        $this->boxSize = $boxSize;

        if (count($this->grid) === 0) {
            $this->generateEmptyGrid();
        }
    }

    /**
     * Get the size of the Sudoku puzzle.
     *
     * @return int The size of the puzzle.
     */
    public function getSize(): int
    {
        return $this->size;
    }

    /**
     * Get the box size.
     *
     * @return int The box size.
     */
    public function getBoxSize(): int
    {
        return $this->boxSize;
    }

    /**
     * Get the Sudoku grid.
     *
     * @return array<Field[]> A 2D array representing the Sudoku grid.
     */
    public function getGrid(): array
    {
        return $this->grid;
    }

    /**
     * Set the Sudoku grid.
     *
     * @param array<Field[]> $grid A 2D array representing the Sudoku grid.
     *
     * @return void
     */
    public function setGrid(array $grid): void
    {
        $this->grid = $grid;
    }

    /**
     * Get all fields in a specific row.
     *
     * @param int $rowNr The row index.
     *
     * @return Field[] An array of fields in the specified row.
     */
    public function getRow(int $rowNr): array
    {
        return $this->rows[ $rowNr ];
    }

    /**
     * Get all fields in a specific column.
     *
     * @param int $colNr The column index.
     *
     * @return Field[] An array of fields in the specified column.
     */
    public function getColumn(int $colNr): array
    {
        return $this->columns[ $colNr ];
    }

    /**
     * Get the box containing the field at the specified position.
     *
     * @param int $row The row index.
     * @param int $col The column index.
     *
     * @return Box The box containing the specified position.
     */
    public function getBox(int $row, int $col): Box
    {
        $boxRow = (int) floor($row / $this->boxSize) * $this->boxSize;
        $boxCol = (int) floor($col / $this->boxSize) * $this->boxSize;

        $origin = new Coordinate($boxRow, $boxCol);
        $fields = [];

        for ($r = 0; $r < $this->boxSize; $r++) {
            for ($c = 0; $c < $this->boxSize; $c++) {
                $field = $this->getField($boxRow + $r, $boxCol + $c);
                if ($field !== null) {
                    $fields[] = $field;
                }
            }
        }

        return new Box($origin, $this->boxSize, $fields);
    }

    /**
     * Get a field at a specific position.
     *
     * @param int $row The row index.
     * @param int $col The column index.
     *
     * @return ?Field The field at the specified position.
                */
    public function getField(int $row, int $col): ?Field
    {
        return $this->grid[ $row ][ $col ] ?? null;
    }

    /**
     * Update the value of a field.
     *
     * Since all data structures (grid, rows, columns) share the same Field instances,
     * updating the field value once propagates to all references automatically.
     *
     * @param Field $field The field to update.
     * @param int   $value The new value for the field.
     *
     * @return void
     */
    public function updateFieldValue(Field $field, int $value): void
    {
        $field->setValue($value);
    }

    /**
     * Display the Sudoku grid.
     *
     * @return void
     */
    public function display(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            for ($j = 0; $j < $this->size; $j++) {
                echo (string) $this->grid[ $i ][ $j ]->getValue() . ' ';
            }
            echo PHP_EOL;
        }
    }

    /**
     * Generate an empty Sudoku grid.
     *
     * @return void
     */
    public function generateEmptyGrid(): void
    {
        $this->grid    = [];
        $this->rows    = [];
        $this->columns = [];

        for ($i = 0; $i < $this->size; $i++) {
            $row = [];
            for ($j = 0; $j < $this->size; $j++) {
                $field = new Field($i, $j, 0);
                $row[] = $field;

                $this->rows[ $i ][]    = $field;
                $this->columns[ $j ][] = $field;
            }

            $this->grid[] = $row;
        }
    }

    /**
     * Get the first empty field in the Sudoku grid.
     *
     * @return ?Field The first empty field, or null if none found.
     */
    public function getFirstEmptyField(): ?Field
    {
        for ($i = 0; $i < $this->size; $i++) {
            for ($j = 0; $j < $this->size; $j++) {
                $field = $this->getField($i, $j);

                if ($field !== null && $field->isEmpty()) {
                    return $field;
                }
            }
        }
        return null;
    }

    /**
     * Create a Sudoku puzzle from a 2D array.
     *
     * @param array<int, array<int, int>> $array A 2D array representing the Sudoku puzzle.
     *
     * @return Puzzle The created Sudoku puzzle.
     */
    public static function fromArray(array $array): Puzzle
    {
        $size   = count($array);
        $puzzle = new Puzzle($size);
        for ($i = 0; $i < $size; $i++) {
            for ($j = 0; $j < $size; $j++) {
                $field = $puzzle->getField($i, $j);

                if ($field === null) {
                    continue;
                }

                /** @var int $value */
                $value = $array[ $i ][ $j ];
                $puzzle->updateFieldValue($field, $value);
            }
        }

        return $puzzle;
    }

    /**
     * Convert the Sudoku puzzle to a 2D array.
     *
     * @return array<int, array<int, int>> A 2D array representing the Sudoku puzzle.
     */
    public function toArray(): array
    {
        $array = [];
        for ($i = 0; $i < $this->size; $i++) {
            $row = [];
            for ($j = 0; $j < $this->size; $j++) {
                $field = $this->getField($i, $j);
                $row[] = $field !== null ? $field->getValue() : 0;
            }
            $array[] = $row;
        }
        return $array;
    }
}
