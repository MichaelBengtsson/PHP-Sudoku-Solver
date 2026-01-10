<?php

declare(strict_types=1);

namespace Sudoku\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\{CoversClass, UsesClass};
use Sudoku\Models\{Box, Coordinate, Field};

#[CoversClass(Box::class), UsesClass(Coordinate::class), UsesClass(Field::class)]
final class BoxTest extends TestCase
{
    public function testCanInstantiateBox(): void
    {
        $origin = new Coordinate(0, 0);
        $fields = [];
        $box = new Box($origin, 3, $fields);

        $this->assertInstanceOf(Box::class, $box);
    }

    public function testGetOriginReturnsCorrectCoordinate(): void
    {
        $origin = new Coordinate(3, 6);
        $box = new Box($origin, 3, []);

        $this->assertTrue($origin->equals($box->getOrigin()));
    }

    public function testGetSizeReturnsCorrectSize(): void
    {
        $origin = new Coordinate(0, 0);
        $box = new Box($origin, 3, []);

        $this->assertSame(3, $box->getSize());
    }

    public function testGetFieldsReturnsAllFields(): void
    {
        $origin = new Coordinate(0, 0);
        $fields = [
            new Field(0, 0, 1),
            new Field(0, 1, 2),
            new Field(0, 2, 3),
            new Field(1, 0, 4),
            new Field(1, 1, 5),
            new Field(1, 2, 6),
            new Field(2, 0, 7),
            new Field(2, 1, 8),
            new Field(2, 2, 9),
        ];
        $box = new Box($origin, 3, $fields);

        $this->assertCount(9, $box->getFields());
        $this->assertSame($fields, $box->getFields());
    }

    public function testContainsValueReturnsTrueWhenValueExists(): void
    {
        $origin = new Coordinate(0, 0);
        $fields = [
            new Field(0, 0, 1),
            new Field(0, 1, 5),
            new Field(0, 2, 9),
        ];
        $box = new Box($origin, 3, $fields);

        $this->assertTrue($box->containsValue(1));
        $this->assertTrue($box->containsValue(5));
        $this->assertTrue($box->containsValue(9));
    }

    public function testContainsValueReturnsFalseWhenValueDoesNotExist(): void
    {
        $origin = new Coordinate(0, 0);
        $fields = [
            new Field(0, 0, 1),
            new Field(0, 1, 5),
            new Field(0, 2, 9),
        ];
        $box = new Box($origin, 3, $fields);

        $this->assertFalse($box->containsValue(2));
        $this->assertFalse($box->containsValue(3));
        $this->assertFalse($box->containsValue(7));
    }

    public function testContainsValueReturnsFalseForEmptyBox(): void
    {
        $origin = new Coordinate(0, 0);
        $box = new Box($origin, 3, []);

        $this->assertFalse($box->containsValue(1));
    }

    public function testContainsValueReturnsTrueForZeroWhenFieldIsEmpty(): void
    {
        $origin = new Coordinate(0, 0);
        $fields = [
            new Field(0, 0, 0),  // Empty field
            new Field(0, 1, 5),
        ];
        $box = new Box($origin, 3, $fields);

        $this->assertTrue($box->containsValue(0));
    }

    public function testBoxWithDifferentSize(): void
    {
        $origin = new Coordinate(0, 0);
        $fields = [
            new Field(0, 0, 1),
            new Field(0, 1, 2),
            new Field(1, 0, 3),
            new Field(1, 1, 4),
        ];
        $box = new Box($origin, 2, $fields);

        $this->assertSame(2, $box->getSize());
        $this->assertCount(4, $box->getFields());
    }
}
