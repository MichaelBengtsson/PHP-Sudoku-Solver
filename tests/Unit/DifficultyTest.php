<?php

declare(strict_types=1);

namespace Sudoku\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\{CoversClass};
use Sudoku\Enums\Difficulty;

#[CoversClass(Difficulty::class)]
final class DifficultyTest extends TestCase
{
    public function testEasyDifficultyHasCorrectClues(): void
    {
        $this->assertSame(40, Difficulty::EASY->getTargetClues());
    }

    public function testMediumDifficultyHasCorrectClues(): void
    {
        $this->assertSame(32, Difficulty::MEDIUM->getTargetClues());
    }

    public function testHardDifficultyHasCorrectClues(): void
    {
        $this->assertSame(27, Difficulty::HARD->getTargetClues());
    }

    public function testExpertDifficultyHasCorrectClues(): void
    {
        $this->assertSame(23, Difficulty::EXPERT->getTargetClues());
    }

    public function testEasyDifficultyHasDescription(): void
    {
        $description = Difficulty::EASY->getDescription();
        $this->assertIsString($description);
        $this->assertNotEmpty($description);
    }

    public function testMediumDifficultyHasDescription(): void
    {
        $description = Difficulty::MEDIUM->getDescription();
        $this->assertIsString($description);
        $this->assertNotEmpty($description);
    }

    public function testHardDifficultyHasDescription(): void
    {
        $description = Difficulty::HARD->getDescription();
        $this->assertIsString($description);
        $this->assertNotEmpty($description);
    }

    public function testExpertDifficultyHasDescription(): void
    {
        $description = Difficulty::EXPERT->getDescription();
        $this->assertIsString($description);
        $this->assertNotEmpty($description);
    }

    public function testDifficultyCanBeCompared(): void
    {
        $easy1 = Difficulty::EASY;
        $easy2 = Difficulty::EASY;
        $medium = Difficulty::MEDIUM;

        $this->assertSame($easy1, $easy2);
        $this->assertNotSame($easy1, $medium);
    }

    public function testDifficultyHasStringValue(): void
    {
        $this->assertSame('easy', Difficulty::EASY->value);
        $this->assertSame('medium', Difficulty::MEDIUM->value);
        $this->assertSame('hard', Difficulty::HARD->value);
        $this->assertSame('expert', Difficulty::EXPERT->value);
    }
}
