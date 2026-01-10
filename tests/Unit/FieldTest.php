<?php

declare(strict_types=1);

namespace Sudoku\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\{CoversClass, UsesClass};
use Sudoku\Models\{Field, Coordinate};

#[CoversClass(Field::class), UsesClass(Coordinate::class)]
final class FieldTest extends TestCase
{
    public function testCanInstantiateField(): void
    {
        $field = new Field(0, 0, 5);

        $this->assertInstanceOf(Field::class, $field);
    }

    public function testGetRowReturnsCorrectRow(): void
    {
        $field = new Field(3, 5, 7);

        $this->assertSame(3, $field->getRow());
    }

    public function testGetColReturnsCorrectColumn(): void
    {
        $field = new Field(3, 5, 7);

        $this->assertSame(5, $field->getCol());
    }

    public function testGetValueReturnsCorrectValue(): void
    {
        $field = new Field(0, 0, 9);

        $this->assertSame(9, $field->getValue());
    }

    public function testSetValueUpdatesValue(): void
    {
        $field = new Field(0, 0, 0);

        $field->setValue(5);

        $this->assertSame(5, $field->getValue());
    }

    public function testIsEmptyReturnsTrueForZeroValue(): void
    {
        $field = new Field(0, 0, 0);

        $this->assertTrue($field->isEmpty());
    }

    public function testIsEmptyReturnsFalseForNonZeroValue(): void
    {
        $field = new Field(0, 0, 5);

        $this->assertFalse($field->isEmpty());
    }

    public function testSetValueToZeroMakesFieldEmpty(): void
    {
        $field = new Field(0, 0, 5);

        $field->setValue(0);

        $this->assertTrue($field->isEmpty());
    }

    public function testFieldStoresAllValidSudokuValues(): void
    {
        for ($value = 1; $value <= 9; $value++) {
            $field = new Field(0, 0, $value);

            $this->assertSame($value, $field->getValue());
            $this->assertFalse($field->isEmpty());
        }
    }

    public function testGetCoordinateReturnsCorrectCoordinate(): void
    {
        $field = new Field(3, 5, 7);
        $coordinate = $field->getCoordinate();

        $this->assertInstanceOf(Coordinate::class, $coordinate);
        $this->assertSame(3, $coordinate->getRow());
        $this->assertSame(5, $coordinate->getCol());
    }
}
