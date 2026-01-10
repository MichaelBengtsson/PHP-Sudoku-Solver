<?php

declare(strict_types=1);

namespace Sudoku\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\{CoversClass, UsesClass};
use Sudoku\Solver;
use Sudoku\Models\{Puzzle, Field, Coordinate, Box};
use Sudoku\Services\CandidateTracker;

#[
    CoversClass(Solver::class),
    UsesClass(Puzzle::class),
    UsesClass(Field::class),
    UsesClass(Coordinate::class),
    UsesClass(Box::class),
    UsesClass(CandidateTracker::class),
]
final class SolverTest extends TestCase
{
    public function testCanInstantiateSolver(): void
    {
        $puzzle = new Puzzle(9);
        $solver = new Solver($puzzle);

        $this->assertInstanceOf(Solver::class, $solver);
    }

    public function testCanSolveSudokuPuzzle(): void
    {
        $puzzle = Puzzle::fromArray([
            [6, 0, 0, 0, 3, 0, 0, 0, 0],
            [4, 0, 3, 8, 0, 5, 0, 0, 0],
            [0, 2, 8, 7, 0, 0, 0, 0, 0],
            [8, 0, 0, 0, 0, 4, 3, 6, 0],
            [0, 0, 0, 0, 2, 0, 0, 0, 0],
            [0, 3, 4, 6, 0, 0, 0, 0, 1],
            [0, 0, 0, 0, 0, 3, 6, 5, 0],
            [0, 0, 0, 5, 0, 8, 7, 0, 2],
            [0, 0, 0, 0, 1, 0, 0, 0, 9],
        ]);

        $solver = new Solver($puzzle);
        $result = $solver->solve();

        $this->assertTrue($result);
        $this->assertValidSolution($puzzle);
    }

    public function testCanSolveEasyPuzzle(): void
    {
        // Easy puzzle that can be solved mostly with constraint propagation
        $puzzle = Puzzle::fromArray([
            [5, 3, 0, 0, 7, 0, 0, 0, 0],
            [6, 0, 0, 1, 9, 5, 0, 0, 0],
            [0, 9, 8, 0, 0, 0, 0, 6, 0],
            [8, 0, 0, 0, 6, 0, 0, 0, 3],
            [4, 0, 0, 8, 0, 3, 0, 0, 1],
            [7, 0, 0, 0, 2, 0, 0, 0, 6],
            [0, 6, 0, 0, 0, 0, 2, 8, 0],
            [0, 0, 0, 4, 1, 9, 0, 0, 5],
            [0, 0, 0, 0, 8, 0, 0, 7, 9],
        ]);

        $solver = new Solver($puzzle);
        $result = $solver->solve();

        $this->assertTrue($result);

        // Verify solution is valid
        $this->assertValidSolution($puzzle);
    }

    public function testCanSolveHardPuzzle(): void
    {
        // Hard puzzle that requires backtracking
        $puzzle = Puzzle::fromArray([
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 3, 0, 8, 5],
            [0, 0, 1, 0, 2, 0, 0, 0, 0],
            [0, 0, 0, 5, 0, 7, 0, 0, 0],
            [0, 0, 4, 0, 0, 0, 1, 0, 0],
            [0, 9, 0, 0, 0, 0, 0, 0, 0],
            [5, 0, 0, 0, 0, 0, 0, 7, 3],
            [0, 0, 2, 0, 1, 0, 0, 0, 0],
            [0, 0, 0, 0, 4, 0, 0, 0, 9],
        ]);

        $solver = new Solver($puzzle);
        $result = $solver->solve();

        $this->assertTrue($result);
        $this->assertValidSolution($puzzle);
    }

    public function testReturnsFalseForUnsolvablePuzzle(): void
    {
        // This puzzle is logically unsolvable - no valid number can go in certain cells
        // The empty cell at (0,0) has no valid candidates due to constraints
        $puzzle = Puzzle::fromArray([
            [0, 1, 2, 3, 4, 5, 6, 7, 8],  // (0,0) needs 9, but...
            [9, 0, 0, 0, 0, 0, 0, 0, 0],  // 9 is in column 0
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $solver = new Solver($puzzle);
        $result = $solver->solve();

        $this->assertFalse($result);
    }

    public function testSolvesAlreadySolvedPuzzle(): void
    {
        $puzzle = Puzzle::fromArray([
            [1, 2, 3, 4, 5, 6, 7, 8, 9],
            [4, 5, 6, 7, 8, 9, 1, 2, 3],
            [7, 8, 9, 1, 2, 3, 4, 5, 6],
            [2, 3, 4, 5, 6, 7, 8, 9, 1],
            [5, 6, 7, 8, 9, 1, 2, 3, 4],
            [8, 9, 1, 2, 3, 4, 5, 6, 7],
            [3, 4, 5, 6, 7, 8, 9, 1, 2],
            [6, 7, 8, 9, 1, 2, 3, 4, 5],
            [9, 1, 2, 3, 4, 5, 6, 7, 8],
        ]);

        $solver = new Solver($puzzle);
        $result = $solver->solve();

        $this->assertTrue($result);
    }

    public function testGetPuzzleReturnsPuzzle(): void
    {
        $puzzle = new Puzzle(9);
        $solver = new Solver($puzzle);

        $this->assertSame($puzzle, $solver->getPuzzle());
    }

    public function testGetTrackerReturnsTracker(): void
    {
        $puzzle = new Puzzle(9);
        $solver = new Solver($puzzle);

        $this->assertInstanceOf(CandidateTracker::class, $solver->getTracker());
    }

    public function testSolvesPuzzleWithOnlyOneSolution(): void
    {
        $puzzle = Puzzle::fromArray([
            [0, 0, 0, 2, 6, 0, 7, 0, 1],
            [6, 8, 0, 0, 7, 0, 0, 9, 0],
            [1, 9, 0, 0, 0, 4, 5, 0, 0],
            [8, 2, 0, 1, 0, 0, 0, 4, 0],
            [0, 0, 4, 6, 0, 2, 9, 0, 0],
            [0, 5, 0, 0, 0, 3, 0, 2, 8],
            [0, 0, 9, 3, 0, 0, 0, 7, 4],
            [0, 4, 0, 0, 5, 0, 0, 3, 6],
            [7, 0, 3, 0, 1, 8, 0, 0, 0],
        ]);

        $solver = new Solver($puzzle);
        $result = $solver->solve();

        $this->assertTrue($result);
        $this->assertValidSolution($puzzle);
    }

    public function testSolvesMinimalPuzzle(): void
    {
        // A puzzle with very few clues but still solvable
        $puzzle = Puzzle::fromArray([
            [0, 0, 0, 0, 0, 0, 0, 1, 0],
            [4, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 2, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 5, 0, 4, 0, 7],
            [0, 0, 8, 0, 0, 0, 3, 0, 0],
            [0, 0, 1, 0, 9, 0, 0, 0, 0],
            [3, 0, 0, 4, 0, 0, 2, 0, 0],
            [0, 5, 0, 1, 0, 0, 0, 0, 0],
            [0, 0, 0, 8, 0, 6, 0, 0, 0],
        ]);

        $solver = new Solver($puzzle);
        $result = $solver->solve();

        $this->assertTrue($result);
        $this->assertValidSolution($puzzle);
    }

    public function testSolvesAnotherHardPuzzle(): void
    {
        // Another puzzle that needs backtracking - same as the hard one in the base solver tests
        $puzzle = Puzzle::fromArray([
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 3, 0, 8, 5],
            [0, 0, 1, 0, 2, 0, 0, 0, 0],
            [0, 0, 0, 5, 0, 7, 0, 0, 0],
            [0, 0, 4, 0, 0, 0, 1, 0, 0],
            [0, 9, 0, 0, 0, 0, 0, 0, 0],
            [5, 0, 0, 0, 0, 0, 0, 7, 3],
            [0, 0, 2, 0, 1, 0, 0, 0, 0],
            [0, 0, 0, 0, 4, 0, 0, 0, 9],
        ]);

        $solver = new Solver($puzzle);
        $result = $solver->solve();

        $this->assertTrue($result);
        $this->assertValidSolution($puzzle);
    }

    public function testSolverWithBacktrackingRequired(): void
    {
        // Puzzle that needs backtracking - not solvable by propagation alone
        $puzzle = Puzzle::fromArray([
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 1],
        ]);

        $solver = new Solver($puzzle);
        $result = $solver->solve();

        $this->assertTrue($result);
        $this->assertValidSolution($puzzle);
    }

    public function testSolverExercisesBacktrackingPath(): void
    {
        // A puzzle designed to exercise the backtracking code path more thoroughly
        $puzzle = Puzzle::fromArray([
            [0, 2, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 6, 0, 0, 0, 0, 3],
            [0, 7, 4, 0, 8, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 3, 0, 0, 2],
            [0, 8, 0, 0, 4, 0, 0, 1, 0],
            [6, 0, 0, 5, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 1, 0, 7, 8, 0],
            [5, 0, 0, 0, 0, 9, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 4, 0],
        ]);

        $solver = new Solver($puzzle);
        $result = $solver->solve();

        $this->assertTrue($result);
        $this->assertValidSolution($puzzle);
    }

    /**
     * Helper to validate a solved puzzle.
     */
    private function assertValidSolution(Puzzle $puzzle): void
    {
        $size = $puzzle->getSize();
        $boxSize = $puzzle->getBoxSize();

        // Check all cells are filled
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                $field = $puzzle->getField($row, $col);
                $this->assertNotNull($field);
                $this->assertNotSame(0, $field->getValue(), "Cell ({$row},{$col}) is empty");
            }
        }

        // Check rows
        for ($row = 0; $row < $size; $row++) {
            $values = [];
            foreach ($puzzle->getRow($row) as $field) {
                $values[] = $field->getValue();
            }
            $this->assertCount(9, array_unique($values), "Row {$row} has duplicate values");
        }

        // Check columns
        for ($col = 0; $col < $size; $col++) {
            $values = [];
            foreach ($puzzle->getColumn($col) as $field) {
                $values[] = $field->getValue();
            }
            $this->assertCount(9, array_unique($values), "Column {$col} has duplicate values");
        }

        // Check boxes
        for ($boxRow = 0; $boxRow < $size; $boxRow += $boxSize) {
            for ($boxCol = 0; $boxCol < $size; $boxCol += $boxSize) {
                $box = $puzzle->getBox($boxRow, $boxCol);
                $values = [];
                foreach ($box->getFields() as $field) {
                    $values[] = $field->getValue();
                }
                $this->assertCount(
                    9,
                    array_unique($values),
                    "Box at ({$boxRow},{$boxCol}) has duplicate values"
                );
            }
        }
    }
}
