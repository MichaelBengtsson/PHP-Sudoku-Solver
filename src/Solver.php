<?php

declare(strict_types=1);

namespace Sudoku;

use Sudoku\Models\Puzzle;
use Sudoku\Services\CandidateTracker;

/**
 * Sudoku solver using advanced techniques.
 *
 * This solver implements:
 * - Constraint propagation (naked singles, hidden singles)
 * - MRV (Minimum Remaining Values) heuristic for cell selection
 * - Efficient candidate tracking to avoid redundant validation
 */
class Solver
{
    /**
     * The candidate tracker for managing possible values.
     */
    private CandidateTracker $tracker;

    /**
     * Class constructor.
     *
     * @param Puzzle $puzzle The puzzle to solve.
     */
    public function __construct(private Puzzle $puzzle)
    {
        $this->tracker = new CandidateTracker($puzzle);
    }

    /**
     * Solves the Sudoku puzzle.
     *
     * @return bool True if the puzzle was solved, false if unsolvable.
     */
    public function solve(): bool
    {
        // First, apply constraint propagation
        if (!$this->tracker->propagate()) {
            return false;
        }

        // Check if solved after propagation
        if ($this->tracker->isSolved()) {
            return true;
        }

        // Use backtracking with MRV heuristic
        return $this->solveRecursive();
    }

    /**
     * Recursive backtracking solver with MRV heuristic.
     *
     * @return bool True if solved, false if unsolvable.
     */
    private function solveRecursive(): bool
    {
        // Get the field with minimum remaining candidates (MRV)
        $field = $this->tracker->getFieldWithMinimumCandidates();

        if ($field === null) {
            // Either solved or contradiction
            return $this->tracker->isSolved();
        }

        // Get candidates for this field
        $candidates = $this->tracker->getCandidates($field);

        if (\count($candidates) === 0) {
            return false; // No valid candidates, backtrack
        }

        // Save state for backtracking (both puzzle values and tracker state)
        $puzzleSnapshot = $this->puzzle->toArray();
        $trackerSnapshot = $this->tracker->getSnapshot();

        foreach ($candidates as $value) {
            // Place the value
            $this->puzzle->updateFieldValue($field, $value);
            $this->tracker->placeValue($field, $value);

            // Apply constraint propagation
            if ($this->tracker->propagate()) {
                // Check if solved
                if ($this->tracker->isSolved()) {
                    return true;
                }

                // Recurse
                if ($this->solveRecursive()) {
                    return true;
                }
            }

            // Backtrack: restore both puzzle and tracker state
            $this->restorePuzzleState($puzzleSnapshot);
            $this->tracker->restoreSnapshot($trackerSnapshot);
        }

        return false;
    }

    /**
     * Restore puzzle state from a snapshot.
     *
     * @param array<int, array<int, int>> $snapshot The puzzle values snapshot.
     *
     * @return void
     */
    private function restorePuzzleState(array $snapshot): void
    {
        $size = $this->puzzle->getSize();
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                $field = $this->puzzle->getField($row, $col);
                if ($field !== null) {
                    $field->setValue($snapshot[$row][$col]);
                }
            }
        }
    }

    /**
     * Gets the puzzle.
     *
     * @return Puzzle The puzzle.
     */
    public function getPuzzle(): Puzzle
    {
        return $this->puzzle;
    }

    /**
     * Gets the candidate tracker.
     *
     * @return CandidateTracker The tracker.
     */
    public function getTracker(): CandidateTracker
    {
        return $this->tracker;
    }
}
