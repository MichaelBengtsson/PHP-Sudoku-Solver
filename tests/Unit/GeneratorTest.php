<?php

declare(strict_types=1);

namespace Sudoku\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\{CoversClass, UsesClass};
use Sudoku\Generator;
use Sudoku\Solver;
use Sudoku\Enums\Difficulty;
use Sudoku\Models\{Puzzle, Field, Coordinate, Box};
use Sudoku\Services\CandidateTracker;

#[
    CoversClass(Generator::class),
    UsesClass(Solver::class),
    UsesClass(Difficulty::class),
    UsesClass(Puzzle::class),
    UsesClass(Field::class),
    UsesClass(Coordinate::class),
    UsesClass(Box::class),
    UsesClass(CandidateTracker::class),
]
final class GeneratorTest extends TestCase
{
    private Generator $generator;

    protected function setUp(): void
    {
        $this->generator = new Generator();
    }

    public function testCanInstantiateGenerator(): void
    {
        $this->assertInstanceOf(Generator::class, $this->generator);
    }

    public function testGenerateCreatesValidPuzzle(): void
    {
        $puzzle = $this->generator->generate(Difficulty::EASY);

        $this->assertInstanceOf(Puzzle::class, $puzzle);
        $this->assertSame(9, $puzzle->getSize());
    }

    public function testGeneratedEasyPuzzleHasCorrectNumberOfClues(): void
    {
        $puzzle = $this->generator->generate(Difficulty::EASY);
        $clueCount = $this->countClues($puzzle);

        // Allow some variance due to random cell removal
        $targetClues = Difficulty::EASY->getTargetClues();
        $this->assertGreaterThanOrEqual($targetClues - 3, $clueCount);
        $this->assertLessThanOrEqual($targetClues + 3, $clueCount);
    }

    public function testGeneratedMediumPuzzleHasCorrectNumberOfClues(): void
    {
        $puzzle = $this->generator->generate(Difficulty::MEDIUM);
        $clueCount = $this->countClues($puzzle);

        $targetClues = Difficulty::MEDIUM->getTargetClues();
        $this->assertGreaterThanOrEqual($targetClues - 3, $clueCount);
        $this->assertLessThanOrEqual($targetClues + 3, $clueCount);
    }

    public function testGeneratedHardPuzzleHasCorrectNumberOfClues(): void
    {
        $puzzle = $this->generator->generate(Difficulty::HARD);
        $clueCount = $this->countClues($puzzle);

        $targetClues = Difficulty::HARD->getTargetClues();
        $this->assertGreaterThanOrEqual($targetClues - 3, $clueCount);
        $this->assertLessThanOrEqual($targetClues + 3, $clueCount);
    }

    public function testGeneratedExpertPuzzleHasCorrectNumberOfClues(): void
    {
        $puzzle = $this->generator->generate(Difficulty::EXPERT);
        $clueCount = $this->countClues($puzzle);

        $targetClues = Difficulty::EXPERT->getTargetClues();
        $this->assertGreaterThanOrEqual($targetClues - 3, $clueCount);
        $this->assertLessThanOrEqual($targetClues + 3, $clueCount);
    }

    public function testGeneratedPuzzleIsSolvable(): void
    {
        $puzzle = $this->generator->generate(Difficulty::MEDIUM);

        // Make a copy to solve
        $puzzleCopy = Puzzle::fromArray($puzzle->toArray());
        $solver = new Solver($puzzleCopy);

        $result = $solver->solve();

        $this->assertTrue($result);
        $this->assertValidSolution($puzzleCopy);
    }

    public function testGeneratedEasyPuzzleIsSolvable(): void
    {
        $puzzle = $this->generator->generate(Difficulty::EASY);
        $puzzleCopy = Puzzle::fromArray($puzzle->toArray());
        $solver = new Solver($puzzleCopy);

        $this->assertTrue($solver->solve());
        $this->assertValidSolution($puzzleCopy);
    }

    public function testGeneratedHardPuzzleIsSolvable(): void
    {
        $puzzle = $this->generator->generate(Difficulty::HARD);
        $puzzleCopy = Puzzle::fromArray($puzzle->toArray());
        $solver = new Solver($puzzleCopy);

        $this->assertTrue($solver->solve());
        $this->assertValidSolution($puzzleCopy);
    }

    public function testGeneratedExpertPuzzleIsSolvable(): void
    {
        $puzzle = $this->generator->generate(Difficulty::EXPERT);
        $puzzleCopy = Puzzle::fromArray($puzzle->toArray());
        $solver = new Solver($puzzleCopy);

        $this->assertTrue($solver->solve());
        $this->assertValidSolution($puzzleCopy);
    }

    public function testGeneratedPuzzlesAreDifferent(): void
    {
        $puzzle1 = $this->generator->generate(Difficulty::EASY);
        $puzzle2 = $this->generator->generate(Difficulty::EASY);

        // Convert to arrays for comparison
        $array1 = $puzzle1->toArray();
        $array2 = $puzzle2->toArray();

        $this->assertNotSame($array1, $array2, 'Generated puzzles should be different');
    }

    public function testGenerateWithEnsureUniqueFalse(): void
    {
        $puzzle = $this->generator->generate(Difficulty::MEDIUM, false);

        $this->assertInstanceOf(Puzzle::class, $puzzle);
        $this->assertGreaterThan(0, $this->countClues($puzzle));
    }

    public function testGenerateWithEnsureUniqueTrue(): void
    {
        // This parameter is not yet fully implemented, but should not cause errors
        $puzzle = $this->generator->generate(Difficulty::MEDIUM, true);

        $this->assertInstanceOf(Puzzle::class, $puzzle);
        $this->assertGreaterThan(0, $this->countClues($puzzle));
    }

    public function testGeneratedPuzzleHasNoInvalidValues(): void
    {
        $puzzle = $this->generator->generate(Difficulty::MEDIUM);

        for ($row = 0; $row < 9; $row++) {
            for ($col = 0; $col < 9; $col++) {
                $field = $puzzle->getField($row, $col);
                $this->assertNotNull($field);

                $value = $field->getValue();
                $this->assertGreaterThanOrEqual(0, $value);
                $this->assertLessThanOrEqual(9, $value);
            }
        }
    }

    public function testGeneratedPuzzleInitialCluesAreValid(): void
    {
        $puzzle = $this->generator->generate(Difficulty::MEDIUM);

        // Check that all given clues don't violate Sudoku rules
        for ($row = 0; $row < 9; $row++) {
            for ($col = 0; $col < 9; $col++) {
                $field = $puzzle->getField($row, $col);
                if ($field === null || $field->isEmpty()) {
                    continue;
                }

                $value = $field->getValue();

                // Count occurrences in row
                $rowCount = 0;
                foreach ($puzzle->getRow($row) as $f) {
                    if ($f->getValue() === $value) {
                        $rowCount++;
                    }
                }
                $this->assertSame(1, $rowCount, "Value {$value} appears multiple times in row {$row}");

                // Count occurrences in column
                $colCount = 0;
                foreach ($puzzle->getColumn($col) as $f) {
                    if ($f->getValue() === $value) {
                        $colCount++;
                    }
                }
                $this->assertSame(1, $colCount, "Value {$value} appears multiple times in column {$col}");

                // Check box
                $box = $puzzle->getBox($row, $col);
                $boxCount = 0;
                foreach ($box->getFields() as $f) {
                    if ($f->getValue() === $value) {
                        $boxCount++;
                    }
                }
                $this->assertSame(1, $boxCount, "Value {$value} appears multiple times in box at ({$row},{$col})");
            }
        }
    }

    public function testMultipleGenerationsProduceSolvablePuzzles(): void
    {
        // Generate multiple puzzles to ensure consistency
        for ($i = 0; $i < 5; $i++) {
            $puzzle = $this->generator->generate(Difficulty::EASY);
            $puzzleCopy = Puzzle::fromArray($puzzle->toArray());
            $solver = new Solver($puzzleCopy);

            $this->assertTrue($solver->solve(), "Puzzle {$i} should be solvable");
        }
    }

    /**
     * Count the number of clues (non-empty cells) in a puzzle.
     *
     * @param Puzzle $puzzle The puzzle to count.
     *
     * @return int The number of clues.
     */
    private function countClues(Puzzle $puzzle): int
    {
        $count = 0;
        for ($row = 0; $row < 9; $row++) {
            for ($col = 0; $col < 9; $col++) {
                $field = $puzzle->getField($row, $col);
                if ($field !== null && !$field->isEmpty()) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Helper to validate a solved puzzle.
     *
     * @param Puzzle $puzzle The puzzle to validate.
     *
     * @return void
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
