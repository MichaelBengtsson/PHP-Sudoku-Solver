<?php

declare(strict_types=1);

namespace Sudoku;

use Sudoku\Enums\Difficulty;
use Sudoku\Models\Puzzle;

/**
 * Generates Sudoku puzzles at various difficulty levels.
 *
 * The generator creates puzzles by:
 * 1. Generating a complete, valid solution
 * 2. Removing cells based on the difficulty level
 * 3. Optionally ensuring the puzzle has a unique solution (future feature)
 */
class Generator
{
    /**
     * Generate a new Sudoku puzzle.
     *
     * @param Difficulty $difficulty The desired difficulty level.
     * @param bool $ensureUnique Whether to ensure the puzzle has a unique solution (future feature).
     *
     * @return Puzzle The generated puzzle.
     */
    public function generate(Difficulty $difficulty, bool $ensureUnique = false): Puzzle
    {
        $maxAttempts = 10;

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $puzzle = $this->generateSolvedPuzzle();
            $targetClues = $difficulty->getTargetClues();

            $this->removeCells($puzzle, $targetClues, $ensureUnique);

            // Verify the generated puzzle is valid and solvable
            if ($this->isValidGeneratedPuzzle($puzzle)) {
                return $puzzle;
            }

            // If validation failed, retry
        }

        // This should rarely happen, but fallback to a safer generation
        throw new \RuntimeException('Failed to generate a valid puzzle after multiple attempts');
    }

    /**
     * Generate a complete, valid Sudoku solution.
     *
     * Starts with an empty grid and uses the solver with random seed values
     * to create a complete, valid solution.
     *
     * @return Puzzle A fully solved puzzle.
     */
    private function generateSolvedPuzzle(): Puzzle
    {
        $maxRetries = 10;

        for ($retry = 0; $retry < $maxRetries; $retry++) {
            $puzzle = new Puzzle(9);

            // Add some random seed values to ensure different puzzles each time
            // We'll add 10-15 random values in valid positions
            $seedCount = random_int(10, 15);
            $attempts = 0;
            $maxAttempts = 100;

            for ($i = 0; $i < $seedCount && $attempts < $maxAttempts; $attempts++) {
                $row = random_int(0, 8);
                $col = random_int(0, 8);
                $value = random_int(1, 9);

                $field = $puzzle->getField($row, $col);

                // Skip if already filled
                if ($field !== null && !$field->isEmpty()) {
                    continue;
                }

                // Try to place the value - use a simple validation
                if ($field !== null && $this->canPlace($puzzle, $row, $col, $value)) {
                    $puzzle->updateFieldValue($field, $value);
                    $i++;
                }
            }

            // Use the solver to complete the puzzle
            $solver = new Solver($puzzle);
            if ($solver->solve()) {
                return $puzzle;
            }

            // If solving failed, retry with a new seed configuration
        }

        // Fallback: generate a puzzle with a single shuffled row to ensure randomness
        $puzzle = new Puzzle(9);

        // Create a shuffled array of 1-9
        $values = range(1, 9);
        shuffle($values);

        // Pick a random row (0-8)
        $randomRow = random_int(0, 8);

        // Fill that row with the shuffled values
        for ($col = 0; $col < 9; $col++) {
            $field = $puzzle->getField($randomRow, $col);
            if ($field !== null) {
                $puzzle->updateFieldValue($field, $values[$col]);
            }
        }

        $solver = new Solver($puzzle);
        $solver->solve();

        return $puzzle;
    }

    /**
     * Remove cells from the puzzle to reach the target number of clues.
     *
     * Cells are removed randomly. If ensureUnique is true (future feature),
     * each removal will be validated to ensure the puzzle still has exactly
     * one unique solution.
     *
     * @param Puzzle $puzzle The puzzle to modify.
     * @param int $targetClues The desired number of remaining clues.
     * @param bool $ensureUnique Whether to ensure uniqueness (not yet implemented).
     *
     * @return void
     */
    private function removeCells(Puzzle $puzzle, int $targetClues, bool $ensureUnique): void
    {
        $size = $puzzle->getSize();
        $currentClues = $size * $size; // Start with all 81 cells filled

        // Build a list of all cell positions
        $positions = [];
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                $positions[] = ['row' => $row, 'col' => $col];
            }
        }

        // Shuffle positions for random removal
        shuffle($positions);

        foreach ($positions as $position) {
            if ($currentClues <= $targetClues) {
                break;
            }

            $row = $position['row'];
            $col = $position['col'];
            $field = $puzzle->getField($row, $col);

            if ($field === null) {
                continue;
            }

            // Save the original value before removing
            $originalValue = $field->getValue();
            $puzzle->updateFieldValue($field, 0);

            // Always check if puzzle is still solvable
            if (!$this->isSolvable($puzzle)) {
                // Restore the value if puzzle becomes unsolvable
                $puzzle->updateFieldValue($field, $originalValue);
                continue;
            }

            // If ensureUnique is true, also check for uniqueness
            if ($ensureUnique) {
                if (!$this->hasUniqueSolution($puzzle)) {
                    // Restore the value if uniqueness is lost
                    $puzzle->updateFieldValue($field, $originalValue);
                    continue;
                }
            }

            $currentClues--;
        }
    }

    /**
     * Check if a value can be placed at the given position.
     *
     * Simple validation that checks row, column, and box constraints.
     *
     * @param Puzzle $puzzle The puzzle to check.
     * @param int $row The row position.
     * @param int $col The column position.
     * @param int $value The value to place.
     *
     * @return bool True if the value can be placed, false otherwise.
     */
    private function canPlace(Puzzle $puzzle, int $row, int $col, int $value): bool
    {
        // Check row
        foreach ($puzzle->getRow($row) as $field) {
            if ($field->getValue() === $value) {
                return false;
            }
        }

        // Check column
        foreach ($puzzle->getColumn($col) as $field) {
            if ($field->getValue() === $value) {
                return false;
            }
        }

        // Check box
        $box = $puzzle->getBox($row, $col);
        if ($box->containsValue($value)) {
            return false;
        }

        return true;
    }

    /**
     * Check if the puzzle is solvable (has at least one solution).
     *
     * @param Puzzle $puzzle The puzzle to check.
     *
     * @return bool True if the puzzle has at least one solution.
     */
    private function isSolvable(Puzzle $puzzle): bool
    {
        // Create a copy to avoid modifying the original
        $puzzleCopy = Puzzle::fromArray($puzzle->toArray());
        $solver = new Solver($puzzleCopy);

        return $solver->solve();
    }

    /**
     * Check if the puzzle has exactly one unique solution.
     *
     * This is a placeholder for future implementation. When implemented,
     * this will use an exhaustive solver to count all possible solutions.
     *
     * @param Puzzle $puzzle The puzzle to check.
     *
     * @return bool True if the puzzle has exactly one solution.
     */
    private function hasUniqueSolution(Puzzle $puzzle): bool
    {
        // TODO: Implement solution counting
        // This would require modifying the solver to count all solutions
        // rather than stopping at the first one
        return true;
    }

    /**
     * Validate that a generated puzzle is correct.
     *
     * Checks that:
     * 1. The puzzle is solvable
     * 2. The solution is valid (no duplicate values in rows/columns/boxes)
     *
     * @param Puzzle $puzzle The puzzle to validate.
     *
     * @return bool True if the puzzle is valid and solvable.
     */
    private function isValidGeneratedPuzzle(Puzzle $puzzle): bool
    {
        // Create a copy to solve
        $puzzleCopy = Puzzle::fromArray($puzzle->toArray());
        $solver = new Solver($puzzleCopy);

        // Check if solvable
        if (!$solver->solve()) {
            return false;
        }

        // Validate the solution
        $size = $puzzleCopy->getSize();

        // Check all cells are filled
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                $field = $puzzleCopy->getField($row, $col);
                if ($field === null || $field->getValue() === 0) {
                    return false;
                }
            }
        }

        // Check rows for duplicates
        for ($row = 0; $row < $size; $row++) {
            $values = [];
            foreach ($puzzleCopy->getRow($row) as $field) {
                $values[] = $field->getValue();
            }
            if (\count(array_unique($values)) !== 9) {
                return false;
            }
        }

        // Check columns for duplicates
        for ($col = 0; $col < $size; $col++) {
            $values = [];
            foreach ($puzzleCopy->getColumn($col) as $field) {
                $values[] = $field->getValue();
            }
            if (\count(array_unique($values)) !== 9) {
                return false;
            }
        }

        // Check boxes for duplicates
        $boxSize = $puzzleCopy->getBoxSize();
        for ($boxRow = 0; $boxRow < $size; $boxRow += $boxSize) {
            for ($boxCol = 0; $boxCol < $size; $boxCol += $boxSize) {
                $box = $puzzleCopy->getBox($boxRow, $boxCol);
                $values = [];
                foreach ($box->getFields() as $field) {
                    $values[] = $field->getValue();
                }
                if (\count(array_unique($values)) !== 9) {
                    return false;
                }
            }
        }

        return true;
    }
}
