<?php

declare(strict_types=1);

namespace Sudoku\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\{CoversClass, UsesClass};
use Sudoku\Models\{Puzzle, Field, Coordinate, Box};

#[
    CoversClass(Puzzle::class),
    UsesClass(Field::class),
    UsesClass(Coordinate::class),
    UsesClass(Box::class),
]
final class PuzzleTest extends TestCase
{
    public function testCanInstantiatePuzzle(): void
    {
        $puzzle = new Puzzle(9);

        $this->assertInstanceOf(Puzzle::class, $puzzle);
    }

    public function testGetSizeReturnsCorrectSize(): void
    {
        $puzzle = new Puzzle(9);

        $this->assertSame(9, $puzzle->getSize());
    }

    public function testGenerateEmptyGridCreatesCorrectSizeGrid(): void
    {
        $puzzle = new Puzzle(9);
        $grid   = $puzzle->getGrid();

        $this->assertCount(9, $grid);
        foreach ($grid as $row) {
            $this->assertCount(9, $row);
        }
    }

    public function testGenerateEmptyGridCreatesAllEmptyFields(): void
    {
        $puzzle = new Puzzle(9);
        $grid   = $puzzle->getGrid();

        foreach ($grid as $row) {
            foreach ($row as $field) {
                $this->assertInstanceOf(Field::class, $field);
                $this->assertTrue($field->isEmpty());
            }
        }
    }

    public function testFromArrayCreatesCorrectPuzzle(): void
    {
        $inputArray = [
            [1, 2, 3, 4, 5, 6, 7, 8, 9],
            [4, 5, 6, 7, 8, 9, 1, 2, 3],
            [7, 8, 9, 1, 2, 3, 4, 5, 6],
            [2, 3, 4, 5, 6, 7, 8, 9, 1],
            [5, 6, 7, 8, 9, 1, 2, 3, 4],
            [8, 9, 1, 2, 3, 4, 5, 6, 7],
            [3, 4, 5, 6, 7, 8, 9, 1, 2],
            [6, 7, 8, 9, 1, 2, 3, 4, 5],
            [9, 1, 2, 3, 4, 5, 6, 7, 8],
        ];

        $puzzle = Puzzle::fromArray($inputArray);

        $this->assertSame($inputArray, $puzzle->toArray());
    }

    public function testToArrayReturnsCorrectIntegerArray(): void
    {
        $inputArray = [
            [6, 0, 0, 0, 3, 0, 0, 0, 0],
            [4, 0, 3, 8, 0, 5, 0, 0, 0],
            [0, 2, 8, 7, 0, 0, 0, 0, 0],
            [8, 0, 0, 0, 0, 4, 3, 6, 0],
            [0, 0, 0, 0, 2, 0, 0, 0, 0],
            [0, 3, 4, 6, 0, 0, 0, 0, 1],
            [0, 0, 0, 0, 0, 3, 6, 5, 0],
            [0, 0, 0, 5, 0, 8, 7, 0, 2],
            [0, 0, 0, 0, 1, 0, 0, 0, 9],
        ];

        $puzzle      = Puzzle::fromArray($inputArray);
        $outputArray = $puzzle->toArray();

        $this->assertSame($inputArray, $outputArray);
    }

    public function testGetFieldReturnsCorrectField(): void
    {
        $inputArray = [
            [6, 0, 0, 0, 3, 0, 0, 0, 0],
            [4, 0, 3, 8, 0, 5, 0, 0, 0],
            [0, 2, 8, 7, 0, 0, 0, 0, 0],
            [8, 0, 0, 0, 0, 4, 3, 6, 0],
            [0, 0, 0, 0, 2, 0, 0, 0, 0],
            [0, 3, 4, 6, 0, 0, 0, 0, 1],
            [0, 0, 0, 0, 0, 3, 6, 5, 0],
            [0, 0, 0, 5, 0, 8, 7, 0, 2],
            [0, 0, 0, 0, 1, 0, 0, 0, 9],
        ];

        $puzzle = Puzzle::fromArray($inputArray);

        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);
        $this->assertSame(6, $field->getValue());

        $field = $puzzle->getField(1, 2);
        $this->assertNotNull($field);
        $this->assertSame(3, $field->getValue());

        $field = $puzzle->getField(8, 8);
        $this->assertNotNull($field);
        $this->assertSame(9, $field->getValue());
    }

    public function testGetFieldReturnsNullForInvalidPosition(): void
    {
        $puzzle = new Puzzle(9);

        $field = $puzzle->getField(10, 10);

        $this->assertNull($field);
    }

    public function testGetRowReturnsCorrectRow(): void
    {
        $inputArray = [
            [6, 0, 0, 0, 3, 0, 0, 0, 0],
            [4, 0, 3, 8, 0, 5, 0, 0, 0],
            [0, 2, 8, 7, 0, 0, 0, 0, 0],
            [8, 0, 0, 0, 0, 4, 3, 6, 0],
            [0, 0, 0, 0, 2, 0, 0, 0, 0],
            [0, 3, 4, 6, 0, 0, 0, 0, 1],
            [0, 0, 0, 0, 0, 3, 6, 5, 0],
            [0, 0, 0, 5, 0, 8, 7, 0, 2],
            [0, 0, 0, 0, 1, 0, 0, 0, 9],
        ];

        $puzzle         = Puzzle::fromArray($inputArray);
        $row            = $puzzle->getRow(1);
        $expectedValues = [4, 0, 3, 8, 0, 5, 0, 0, 0];

        $this->assertCount(9, $row);
        for ($i = 0; $i < 9; $i++) {
            $this->assertSame($expectedValues[$i], $row[$i]->getValue());
        }
    }

    public function testGetColumnReturnsCorrectColumn(): void
    {
        $inputArray = [
            [6, 0, 0, 0, 3, 0, 0, 0, 0],
            [4, 0, 3, 8, 0, 5, 0, 0, 0],
            [0, 2, 8, 7, 0, 0, 0, 0, 0],
            [8, 0, 0, 0, 0, 4, 3, 6, 0],
            [0, 0, 0, 0, 2, 0, 0, 0, 0],
            [0, 3, 4, 6, 0, 0, 0, 0, 1],
            [0, 0, 0, 0, 0, 3, 6, 5, 0],
            [0, 0, 0, 5, 0, 8, 7, 0, 2],
            [0, 0, 0, 0, 1, 0, 0, 0, 9],
        ];

        $puzzle         = Puzzle::fromArray($inputArray);
        $column         = $puzzle->getColumn(0);
        $expectedValues = [6, 4, 0, 8, 0, 0, 0, 0, 0];

        $this->assertCount(9, $column);
        for ($i = 0; $i < 9; $i++) {
            $this->assertSame($expectedValues[$i], $column[$i]->getValue());
        }
    }

    public function testGetFirstEmptyFieldReturnsFirstEmptyField(): void
    {
        $inputArray = [
            [6, 0, 0, 0, 3, 0, 0, 0, 0],
            [4, 0, 3, 8, 0, 5, 0, 0, 0],
            [0, 2, 8, 7, 0, 0, 0, 0, 0],
            [8, 0, 0, 0, 0, 4, 3, 6, 0],
            [0, 0, 0, 0, 2, 0, 0, 0, 0],
            [0, 3, 4, 6, 0, 0, 0, 0, 1],
            [0, 0, 0, 0, 0, 3, 6, 5, 0],
            [0, 0, 0, 5, 0, 8, 7, 0, 2],
            [0, 0, 0, 0, 1, 0, 0, 0, 9],
        ];

        $puzzle     = Puzzle::fromArray($inputArray);
        $emptyField = $puzzle->getFirstEmptyField();

        $this->assertNotNull($emptyField);
        $this->assertSame(0, $emptyField->getRow());
        $this->assertSame(1, $emptyField->getCol());
        $this->assertTrue($emptyField->isEmpty());
    }

    public function testGetFirstEmptyFieldReturnsNullWhenNoEmptyFields(): void
    {
        $inputArray = [
            [1, 2, 3, 4, 5, 6, 7, 8, 9],
            [4, 5, 6, 7, 8, 9, 1, 2, 3],
            [7, 8, 9, 1, 2, 3, 4, 5, 6],
            [2, 3, 4, 5, 6, 7, 8, 9, 1],
            [5, 6, 7, 8, 9, 1, 2, 3, 4],
            [8, 9, 1, 2, 3, 4, 5, 6, 7],
            [3, 4, 5, 6, 7, 8, 9, 1, 2],
            [6, 7, 8, 9, 1, 2, 3, 4, 5],
            [9, 1, 2, 3, 4, 5, 6, 7, 8],
        ];

        $puzzle     = Puzzle::fromArray($inputArray);
        $emptyField = $puzzle->getFirstEmptyField();

        $this->assertNull($emptyField);
    }

    public function testUpdateFieldValueUpdatesField(): void
    {
        $puzzle = Puzzle::fromArray([
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);

        $puzzle->updateFieldValue($field, 5);

        $updatedField = $puzzle->getField(0, 0);
        $this->assertNotNull($updatedField);
        $this->assertSame(5, $updatedField->getValue());
    }

    public function testSetGridReplacesGrid(): void
    {
        $puzzle       = new Puzzle(9);
        $originalGrid = $puzzle->getGrid();

        $newPuzzle = Puzzle::fromArray([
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

        $puzzle->setGrid($newPuzzle->getGrid());

        $this->assertNotSame($originalGrid, $puzzle->getGrid());
        $this->assertSame(1, $puzzle->getGrid()[0][0]->getValue());
    }

    public function testSmallerPuzzleSize(): void
    {
        $puzzle = new Puzzle(4);
        $grid   = $puzzle->getGrid();

        $this->assertSame(4, $puzzle->getSize());
        $this->assertCount(4, $grid);
        foreach ($grid as $row) {
            $this->assertCount(4, $row);
        }
    }

    public function testFieldPositionsAreCorrectAfterFromArray(): void
    {
        $inputArray = [
            [1, 2, 3, 4, 5, 6, 7, 8, 9],
            [4, 5, 6, 7, 8, 9, 1, 2, 3],
            [7, 8, 9, 1, 2, 3, 4, 5, 6],
            [2, 3, 4, 5, 6, 7, 8, 9, 1],
            [5, 6, 7, 8, 9, 1, 2, 3, 4],
            [8, 9, 1, 2, 3, 4, 5, 6, 7],
            [3, 4, 5, 6, 7, 8, 9, 1, 2],
            [6, 7, 8, 9, 1, 2, 3, 4, 5],
            [9, 1, 2, 3, 4, 5, 6, 7, 8],
        ];

        $puzzle = Puzzle::fromArray($inputArray);

        for ($row = 0; $row < 9; $row++) {
            for ($col = 0; $col < 9; $col++) {
                $field = $puzzle->getField($row, $col);
                $this->assertNotNull($field);
                $this->assertSame($row, $field->getRow());
                $this->assertSame($col, $field->getCol());
            }
        }
    }

    public function testGetBoxSizeReturnsDefaultSize(): void
    {
        $puzzle = new Puzzle(9);

        $this->assertSame(3, $puzzle->getBoxSize());
    }

    public function testGetBoxSizeReturnsCustomSize(): void
    {
        $puzzle = new Puzzle(4, [], 2);

        $this->assertSame(2, $puzzle->getBoxSize());
    }

    public function testGetBoxReturnsCorrectBoxForTopLeft(): void
    {
        $puzzle = Puzzle::fromArray([
            [1, 2, 3, 0, 0, 0, 0, 0, 0],
            [4, 5, 6, 0, 0, 0, 0, 0, 0],
            [7, 8, 9, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $box = $puzzle->getBox(0, 0);

        $this->assertInstanceOf(Box::class, $box);
        $this->assertSame(0, $box->getOrigin()->getRow());
        $this->assertSame(0, $box->getOrigin()->getCol());
        $this->assertCount(9, $box->getFields());

        // Check that the box contains values 1-9
        for ($i = 1; $i <= 9; $i++) {
            $this->assertTrue($box->containsValue($i), "Box should contain value {$i}");
        }
    }

    public function testGetBoxReturnsCorrectBoxForCenter(): void
    {
        $puzzle = Puzzle::fromArray([
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 1, 2, 3, 0, 0, 0],
            [0, 0, 0, 4, 5, 6, 0, 0, 0],
            [0, 0, 0, 7, 8, 9, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $box = $puzzle->getBox(4, 4);  // Center of the center box

        $this->assertSame(3, $box->getOrigin()->getRow());
        $this->assertSame(3, $box->getOrigin()->getCol());
        $this->assertCount(9, $box->getFields());

        // Check that the box contains values 1-9
        for ($i = 1; $i <= 9; $i++) {
            $this->assertTrue($box->containsValue($i), "Box should contain value {$i}");
        }
    }

    public function testGetBoxReturnsCorrectBoxForBottomRight(): void
    {
        $puzzle = Puzzle::fromArray([
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 1, 2, 3],
            [0, 0, 0, 0, 0, 0, 4, 5, 6],
            [0, 0, 0, 0, 0, 0, 7, 8, 9],
        ]);

        $box = $puzzle->getBox(8, 8);  // Bottom-right corner

        $this->assertSame(6, $box->getOrigin()->getRow());
        $this->assertSame(6, $box->getOrigin()->getCol());
        $this->assertCount(9, $box->getFields());
    }

    public function testGetBoxReturnsSameBoxForAllCellsInBox(): void
    {
        $puzzle = new Puzzle(9);

        // All cells in the center box (3,3) to (5,5) should return the same box origin
        $expectedOriginRow = 3;
        $expectedOriginCol = 3;

        for ($row = 3; $row <= 5; $row++) {
            for ($col = 3; $col <= 5; $col++) {
                $box = $puzzle->getBox($row, $col);
                $this->assertSame(
                    $expectedOriginRow,
                    $box->getOrigin()->getRow(),
                    "Box origin row for ({$row},{$col})"
                );
                $this->assertSame(
                    $expectedOriginCol,
                    $box->getOrigin()->getCol(),
                    "Box origin col for ({$row},{$col})"
                );
            }
        }
    }

    public function testCanDisplay(): void
    {
        $this->expectOutputRegex('/.*/'); // Expect any output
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

        // Just ensure that calling display does not throw an error
        try {
            $puzzle->display();
        } catch (\Throwable $e) {
            $this->fail("Displaying the puzzle threw an exception: " . $e->getMessage());
        }
    }
}
