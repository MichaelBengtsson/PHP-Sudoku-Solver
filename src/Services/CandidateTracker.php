<?php

declare(strict_types=1);

namespace Sudoku\Services;

use Sudoku\Models\Field;
use Sudoku\Models\Puzzle;

/**
 * Tracks candidate values for each empty field in a Sudoku puzzle.
 *
 * This service maintains a set of possible values (candidates) for each cell,
 * enabling efficient constraint propagation and MRV (Minimum Remaining Values) heuristics.
 */
class CandidateTracker
{
    /**
     * Candidates for each field, indexed by "row,col".
     *
     * @var array<string, array<int, bool>>
     */
    private array $candidates = [];

    /**
     * The puzzle being tracked.
     */
    private Puzzle $puzzle;

    /**
     * The box size for the puzzle.
     */
    private int $boxSize;

    /**
     * Class constructor.
     *
     * @param Puzzle $puzzle The puzzle to track candidates for.
     */
    public function __construct(Puzzle $puzzle)
    {
        $this->puzzle = $puzzle;
        $this->boxSize = $puzzle->getBoxSize();
        $this->initializeCandidates();
    }

    /**
     * Initialize candidates for all empty fields based on current puzzle state.
     *
     * @return void
     */
    private function initializeCandidates(): void
    {
        $size = $this->puzzle->getSize();

        // First, initialize all empty fields with all possible candidates
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                $field = $this->puzzle->getField($row, $col);
                if ($field !== null && $field->isEmpty()) {
                    $key = $this->getKey($row, $col);
                    $this->candidates[$key] = [];
                    for ($val = 1; $val <= $size; $val++) {
                        $this->candidates[$key][$val] = true;
                    }
                }
            }
        }

        // Then, eliminate candidates based on existing values
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                $field = $this->puzzle->getField($row, $col);
                if ($field !== null && !$field->isEmpty()) {
                    $this->eliminateFromPeers($row, $col, $field->getValue());
                }
            }
        }
    }

    /**
     * Get the key for a field position.
     *
     * @param int $row The row index.
     * @param int $col The column index.
     *
     * @return string The key string.
     */
    private function getKey(int $row, int $col): string
    {
        return "{$row},{$col}";
    }

    /**
     * Get candidates for a specific field.
     *
     * @param Field $field The field to get candidates for.
     *
     * @return array<int> Array of candidate values.
     */
    public function getCandidates(Field $field): array
    {
        $key = $this->getKey($field->getRow(), $field->getCol());
        if (!isset($this->candidates[$key])) {
            return [];
        }
        return array_keys(array_filter($this->candidates[$key]));
    }

    /**
     * Get the number of candidates for a specific field.
     *
     * @param Field $field The field to count candidates for.
     *
     * @return int The number of candidates.
     */
    public function getCandidateCount(Field $field): int
    {
        return count($this->getCandidates($field));
    }

    /**
     * Check if a value is a candidate for a field.
     *
     * @param Field $field The field to check.
     * @param int   $value The value to check.
     *
     * @return bool True if the value is a candidate.
     */
    public function isCandidate(Field $field, int $value): bool
    {
        $key = $this->getKey($field->getRow(), $field->getCol());
        return isset($this->candidates[$key][$value]) && $this->candidates[$key][$value];
    }

    /**
     * Place a value in a field and update candidates for all affected peers.
     *
     * @param Field $field The field to place the value in.
     * @param int   $value The value to place.
     *
     * @return void
     */
    public function placeValue(Field $field, int $value): void
    {
        $row = $field->getRow();
        $col = $field->getCol();
        $key = $this->getKey($row, $col);

        // Remove this field from candidate tracking (it's no longer empty)
        unset($this->candidates[$key]);

        // Eliminate this value from all peers
        $this->eliminateFromPeers($row, $col, $value);
    }

    /**
     * Remove a value from a field (backtracking) and restore candidates.
     *
     * @param Field $field The field to clear.
     * @param int   $value The value being removed.
     *
     * @return void
     */
    public function removeValue(Field $field, int $value): void
    {
        $row = $field->getRow();
        $col = $field->getCol();
        $key = $this->getKey($row, $col);

        // Reinitialize candidates for this field
        $size = $this->puzzle->getSize();
        $this->candidates[$key] = [];
        for ($val = 1; $val <= $size; $val++) {
            $this->candidates[$key][$val] = true;
        }

        // Eliminate based on current row values
        foreach ($this->puzzle->getRow($row) as $f) {
            if (!$f->isEmpty()) {
                $this->candidates[$key][$f->getValue()] = false;
            }
        }

        // Eliminate based on current column values
        foreach ($this->puzzle->getColumn($col) as $f) {
            if (!$f->isEmpty()) {
                $this->candidates[$key][$f->getValue()] = false;
            }
        }

        // Eliminate based on current box values
        $box = $this->puzzle->getBox($row, $col);
        foreach ($box->getFields() as $f) {
            if (!$f->isEmpty()) {
                $this->candidates[$key][$f->getValue()] = false;
            }
        }

        // Restore the removed value as a candidate for peers
        $this->restoreCandidateForPeers($row, $col, $value);
    }

    /**
     * Eliminate a value from all peers of a cell (row, column, box).
     *
     * @param int $row   The row of the placed value.
     * @param int $col   The column of the placed value.
     * @param int $value The value to eliminate.
     *
     * @return void
     */
    private function eliminateFromPeers(int $row, int $col, int $value): void
    {
        $size = $this->puzzle->getSize();

        // Eliminate from row
        for ($c = 0; $c < $size; $c++) {
            $key = $this->getKey($row, $c);
            if (isset($this->candidates[$key])) {
                $this->candidates[$key][$value] = false;
            }
        }

        // Eliminate from column
        for ($r = 0; $r < $size; $r++) {
            $key = $this->getKey($r, $col);
            if (isset($this->candidates[$key])) {
                $this->candidates[$key][$value] = false;
            }
        }

        // Eliminate from box
        $boxRowStart = (int) floor($row / $this->boxSize) * $this->boxSize;
        $boxColStart = (int) floor($col / $this->boxSize) * $this->boxSize;

        for ($r = $boxRowStart; $r < $boxRowStart + $this->boxSize; $r++) {
            for ($c = $boxColStart; $c < $boxColStart + $this->boxSize; $c++) {
                $key = $this->getKey($r, $c);
                if (isset($this->candidates[$key])) {
                    $this->candidates[$key][$value] = false;
                }
            }
        }
    }

    /**
     * Restore a value as a candidate for peers when backtracking.
     *
     * Only restores if the value doesn't conflict with other placed values.
     *
     * @param int $row   The row of the removed value.
     * @param int $col   The column of the removed value.
     * @param int $value The value to potentially restore.
     *
     * @return void
     */
    private function restoreCandidateForPeers(int $row, int $col, int $value): void
    {
        $size = $this->puzzle->getSize();

        // Check each cell in the row
        for ($c = 0; $c < $size; $c++) {
            if ($c === $col) {
                continue;
            }
            $this->tryRestoreCandidate($row, $c, $value);
        }

        // Check each cell in the column
        for ($r = 0; $r < $size; $r++) {
            if ($r === $row) {
                continue;
            }
            $this->tryRestoreCandidate($r, $col, $value);
        }

        // Check each cell in the box
        $boxRowStart = (int) floor($row / $this->boxSize) * $this->boxSize;
        $boxColStart = (int) floor($col / $this->boxSize) * $this->boxSize;

        for ($r = $boxRowStart; $r < $boxRowStart + $this->boxSize; $r++) {
            for ($c = $boxColStart; $c < $boxColStart + $this->boxSize; $c++) {
                if ($r === $row && $c === $col) {
                    continue;
                }
                $this->tryRestoreCandidate($r, $c, $value);
            }
        }
    }

    /**
     * Try to restore a candidate for a specific cell if it doesn't conflict.
     *
     * @param int $row   The row of the cell.
     * @param int $col   The column of the cell.
     * @param int $value The value to try to restore.
     *
     * @return void
     */
    private function tryRestoreCandidate(int $row, int $col, int $value): void
    {
        $key = $this->getKey($row, $col);
        if (!isset($this->candidates[$key])) {
            return;
        }

        // Check if value conflicts with any peer
        if ($this->valueConflictsWithPeers($row, $col, $value)) {
            return;
        }

        $this->candidates[$key][$value] = true;
    }

    /**
     * Check if a value conflicts with any peers of a cell.
     *
     * @param int $row   The row of the cell.
     * @param int $col   The column of the cell.
     * @param int $value The value to check.
     *
     * @return bool True if there's a conflict.
     */
    private function valueConflictsWithPeers(int $row, int $col, int $value): bool
    {
        // Check row
        foreach ($this->puzzle->getRow($row) as $field) {
            if ($field->getCol() !== $col && $field->getValue() === $value) {
                return true;
            }
        }

        // Check column
        foreach ($this->puzzle->getColumn($col) as $field) {
            if ($field->getRow() !== $row && $field->getValue() === $value) {
                return true;
            }
        }

        // Check box
        $box = $this->puzzle->getBox($row, $col);
        foreach ($box->getFields() as $field) {
            if (
                ($field->getRow() !== $row || $field->getCol() !== $col)
                && $field->getValue() === $value
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the field with minimum remaining candidates (MRV heuristic).
     *
     * Returns null if no empty fields exist or if any field has zero candidates
     * (indicating the puzzle is unsolvable from this state).
     *
     * @return Field|null The field with fewest candidates, or null.
     */
    public function getFieldWithMinimumCandidates(): ?Field
    {
        $minCount = PHP_INT_MAX;
        $bestField = null;

        foreach ($this->candidates as $key => $candidateMap) {
            $count = count(array_filter($candidateMap));

            // If any field has zero candidates, puzzle is unsolvable
            if ($count === 0) {
                return null;
            }

            if ($count < $minCount) {
                $minCount = $count;
                [$row, $col] = explode(',', $key);
                $bestField = $this->puzzle->getField((int) $row, (int) $col);
            }
        }

        return $bestField;
    }

    /**
     * Apply constraint propagation techniques.
     *
     * This method applies:
     * 1. Naked singles: If a cell has only one candidate, place it.
     * 2. Hidden singles: If a value can only go in one place in a row/col/box, place it.
     *
     * @return bool True if propagation succeeded, false if a contradiction was found.
     */
    public function propagate(): bool
    {
        $changed = true;

        while ($changed) {
            $changed = false;

            // Apply naked singles
            $nakedResult = $this->applyNakedSingles();
            if ($nakedResult === false) {
                return false;
            }
            if ($nakedResult === true) {
                $changed = true;
            }

            // Apply hidden singles
            $hiddenResult = $this->applyHiddenSingles();
            if ($hiddenResult === false) {
                return false;
            }
            if ($hiddenResult === true) {
                $changed = true;
            }
        }

        return true;
    }

    /**
     * Apply naked singles: place values in cells that have only one candidate.
     *
     * @return bool|null True if changes were made, false if contradiction, null if no changes.
     */
    private function applyNakedSingles(): ?bool
    {
        $changed = false;

        foreach ($this->candidates as $key => $candidateMap) {
            $validCandidates = array_keys(array_filter($candidateMap));

            if (count($validCandidates) === 0) {
                return false; // Contradiction
            }

            if (count($validCandidates) === 1) {
                [$row, $col] = explode(',', $key);
                $field = $this->puzzle->getField((int) $row, (int) $col);

                if ($field !== null) {
                    $value = $validCandidates[0];
                    $this->puzzle->updateFieldValue($field, $value);
                    $this->placeValue($field, $value);
                    $changed = true;
                }
            }
        }

        return $changed ? true : null;
    }

    /**
     * Apply hidden singles: find values that can only go in one place in a unit.
     *
     * @return bool|null True if changes were made, false if contradiction, null if no changes.
     */
    private function applyHiddenSingles(): ?bool
    {
        $changed = false;
        $size = $this->puzzle->getSize();

        // Check rows
        for ($row = 0; $row < $size; $row++) {
            $result = $this->findHiddenSingleInUnit($this->puzzle->getRow($row));
            if ($result === false) {
                return false;
            }
            if ($result === true) {
                $changed = true;
            }
        }

        // Check columns
        for ($col = 0; $col < $size; $col++) {
            $result = $this->findHiddenSingleInUnit($this->puzzle->getColumn($col));
            if ($result === false) {
                return false;
            }
            if ($result === true) {
                $changed = true;
            }
        }

        // Check boxes
        for ($boxRow = 0; $boxRow < $size; $boxRow += $this->boxSize) {
            for ($boxCol = 0; $boxCol < $size; $boxCol += $this->boxSize) {
                $box = $this->puzzle->getBox($boxRow, $boxCol);
                $result = $this->findHiddenSingleInUnit($box->getFields());
                if ($result === false) {
                    return false;
                }
                if ($result === true) {
                    $changed = true;
                }
            }
        }

        return $changed ? true : null;
    }

    /**
     * Find and place hidden singles in a unit (row, column, or box).
     *
     * @param array<Field> $fields The fields in the unit.
     *
     * @return bool|null True if a value was placed, false if contradiction, null otherwise.
     */
    private function findHiddenSingleInUnit(array $fields): ?bool
    {
        $size = $this->puzzle->getSize();

        for ($value = 1; $value <= $size; $value++) {
            $possibleFields = [];

            foreach ($fields as $field) {
                if ($field->getValue() === $value) {
                    // Value already placed in this unit
                    $possibleFields = [];
                    break;
                }

                if ($field->isEmpty() && $this->isCandidate($field, $value)) {
                    $possibleFields[] = $field;
                }
            }

            if (count($possibleFields) === 1) {
                $field = $possibleFields[0];
                $this->puzzle->updateFieldValue($field, $value);
                $this->placeValue($field, $value);
                return true;
            }
        }

        return null;
    }

    /**
     * Check if the puzzle is in a valid state (no cells with zero candidates).
     *
     * @return bool True if valid, false if any empty cell has no candidates.
     */
    public function isValid(): bool
    {
        foreach ($this->candidates as $candidateMap) {
            if (count(array_filter($candidateMap)) === 0) {
                return false;
            }
        }
        return true;
    }

    /**
     * Check if the puzzle is solved (no more candidates to track).
     *
     * @return bool True if solved.
     */
    public function isSolved(): bool
    {
        return count($this->candidates) === 0;
    }

    /**
     * Create a snapshot of the current state for backtracking.
     *
     * @return array<string, array<int, bool>> The current candidates state.
     */
    public function getSnapshot(): array
    {
        $snapshot = [];
        foreach ($this->candidates as $key => $candidateMap) {
            $snapshot[$key] = $candidateMap;
        }
        return $snapshot;
    }

    /**
     * Restore state from a snapshot.
     *
     * @param array<string, array<int, bool>> $snapshot The snapshot to restore.
     *
     * @return void
     */
    public function restoreSnapshot(array $snapshot): void
    {
        $this->candidates = [];
        foreach ($snapshot as $key => $candidateMap) {
            $this->candidates[$key] = $candidateMap;
        }
    }
}
