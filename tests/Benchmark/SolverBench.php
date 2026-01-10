<?php

declare(strict_types=1);

namespace Sudoku\Tests\Benchmark;

use PhpBench\Attributes\{Iterations};
use Sudoku\Solver;
use Sudoku\Models\Puzzle;

class SolverBench
{
    #[Iterations(10)]
    public function benchSolveSudoku(): void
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
        $solver->solve();
    }
}
