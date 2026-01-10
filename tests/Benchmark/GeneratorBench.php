<?php

declare(strict_types=1);

namespace Sudoku\Tests\Benchmark;

use PhpBench\Attributes\{Iterations};
use Sudoku\Generator;
use Sudoku\Enums\Difficulty;

class GeneratorBench {
    private Generator $generator;
    public function __construct() {
        $this->generator = new Generator();
    }

    #[Iterations(10)]
    public function benchGenerateEasy(): void {
        $this->generator->generate(Difficulty::EASY);
    }

    #[Iterations(10)]
    public function benchGenerateMedium(): void {
        $this->generator->generate(Difficulty::MEDIUM);
    }

    #[Iterations(10)]
    public function benchGenerateHard(): void {
        $this->generator->generate(Difficulty::HARD);
    }

    #[Iterations(10)]
    public function benchGenerateExpert(): void {
        $this->generator->generate(Difficulty::EXPERT);
    }
}
