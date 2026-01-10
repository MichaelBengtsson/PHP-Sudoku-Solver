<?php

declare(strict_types=1);

namespace Sudoku\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Sudoku\Models\Coordinate;

#[CoversClass(Coordinate::class)]
final class CoordinateTest extends TestCase
{
    public function testCanInstantiateCoordinate(): void
    {
        $coordinate = new Coordinate(0, 0);

        $this->assertInstanceOf(Coordinate::class, $coordinate);
    }

    public function testGetRowReturnsCorrectRow(): void
    {
        $coordinate = new Coordinate(3, 5);

        $this->assertSame(3, $coordinate->getRow());
    }

    public function testGetColReturnsCorrectColumn(): void
    {
        $coordinate = new Coordinate(3, 5);

        $this->assertSame(5, $coordinate->getCol());
    }

    public function testGetBoxOriginReturnsTopLeftForTopLeftBox(): void
    {
        // Coordinates (0,0), (0,1), (1,0), (2,2) should all return (0,0) as box origin
        $testCases = [
            [0, 0],
            [0, 1],
            [0, 2],
            [1, 0],
            [1, 1],
            [2, 2],
        ];

        foreach ($testCases as [$row, $col]) {
            $coordinate = new Coordinate($row, $col);
            $origin = $coordinate->getBoxOrigin(3);

            $this->assertSame(0, $origin->getRow(), "Row {$row}, Col {$col} should have box origin row 0");
            $this->assertSame(0, $origin->getCol(), "Row {$row}, Col {$col} should have box origin col 0");
        }
    }

    public function testGetBoxOriginReturnsCorrectOriginForCenterBox(): void
    {
        // Coordinates in the center box (3,3) to (5,5) should return (3,3) as origin
        $testCases = [
            [3, 3],
            [3, 4],
            [4, 3],
            [5, 5],
        ];

        foreach ($testCases as [$row, $col]) {
            $coordinate = new Coordinate($row, $col);
            $origin = $coordinate->getBoxOrigin(3);

            $this->assertSame(3, $origin->getRow(), "Row {$row}, Col {$col} should have box origin row 3");
            $this->assertSame(3, $origin->getCol(), "Row {$row}, Col {$col} should have box origin col 3");
        }
    }

    public function testGetBoxOriginReturnsCorrectOriginForBottomRightBox(): void
    {
        // Coordinates in the bottom-right box (6,6) to (8,8) should return (6,6) as origin
        $testCases = [
            [6, 6],
            [7, 7],
            [8, 8],
        ];

        foreach ($testCases as [$row, $col]) {
            $coordinate = new Coordinate($row, $col);
            $origin = $coordinate->getBoxOrigin(3);

            $this->assertSame(6, $origin->getRow(), "Row {$row}, Col {$col} should have box origin row 6");
            $this->assertSame(6, $origin->getCol(), "Row {$row}, Col {$col} should have box origin col 6");
        }
    }

    public function testGetBoxOriginWorksWithDifferentBoxSizes(): void
    {
        // Test with box size 2 (for a 4x4 puzzle)
        $coordinate = new Coordinate(3, 3);
        $origin = $coordinate->getBoxOrigin(2);

        $this->assertSame(2, $origin->getRow());
        $this->assertSame(2, $origin->getCol());
    }

    public function testEqualsReturnsTrueForSameCoordinates(): void
    {
        $coord1 = new Coordinate(3, 5);
        $coord2 = new Coordinate(3, 5);

        $this->assertTrue($coord1->equals($coord2));
    }

    public function testEqualsReturnsFalseForDifferentRows(): void
    {
        $coord1 = new Coordinate(3, 5);
        $coord2 = new Coordinate(4, 5);

        $this->assertFalse($coord1->equals($coord2));
    }

    public function testEqualsReturnsFalseForDifferentColumns(): void
    {
        $coord1 = new Coordinate(3, 5);
        $coord2 = new Coordinate(3, 6);

        $this->assertFalse($coord1->equals($coord2));
    }

    public function testEqualsReturnsFalseForCompletelyDifferentCoordinates(): void
    {
        $coord1 = new Coordinate(3, 5);
        $coord2 = new Coordinate(7, 2);

        $this->assertFalse($coord1->equals($coord2));
    }
}
