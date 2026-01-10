# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

A Sudoku puzzle solver implemented in PHP using a backtracking algorithm. The project uses strict typing (PHP 8.4+) and enforces high code quality standards through PHPStan level 10 with extensive strict rules.

## Development Commands

### Testing
```bash
# Run all tests
composer test
# Or directly with PHPUnit
./vendor/bin/phpunit

# Run a specific test class
./vendor/bin/phpunit tests/Unit/SolverTest.php

# Run a specific test method
./vendor/bin/phpunit --filter testCanSolveSudokuPuzzle

# Run tests with coverage report (requires Xdebug)
composer test:coverage
```

### Static Analysis
```bash
# Run PHPStan (level 10 with strict rules)
composer analyse

# Run code style check (PSR-12)
composer lint

# Auto-fix code style issues
composer lint:fix
```

### Benchmarking
```bash
# Run performance benchmarks
composer benchmark
```

### Installing Dependencies
```bash
composer install
```

## Code Architecture

### Core Components

**Solver** ([src/Solver.php](src/Solver.php))
- Main solver class that implements a recursive backtracking algorithm
- `solveSudoku()`: Recursively solves the puzzle by finding empty fields and trying valid numbers
- Delegates validation to a `ValidatorInterface` (defaults to `StandardValidator`)
- The solver modifies the Puzzle object in place

**Puzzle** ([src/Models/Puzzle.php](src/Models/Puzzle.php))
- Represents a Sudoku puzzle as a 2D grid of Field objects
- Maintains separate row/column arrays for efficient lookups during solving
- `fromArray()`: Static factory method to create a Puzzle from a 2D integer array
- `toArray()`: Converts the Puzzle back to a 2D integer array
- `getFirstEmptyField()`: Used by the solver to find the next field to fill
- `getBox()`: Returns a Box object for the 3x3 region containing a given position
- Grid uses 0 to represent empty fields

**Field** ([src/Models/Field.php](src/Models/Field.php))
- Represents a single cell in the Sudoku grid
- Contains a `Coordinate` object for position and an integer value
- `isEmpty()`: Returns true if value is 0

**Coordinate** ([src/Models/Coordinate.php](src/Models/Coordinate.php))
- Immutable value object (`readonly class`) representing row/column position
- `getBoxOrigin()`: Calculates the top-left corner of the containing box

**Box** ([src/Models/Box.php](src/Models/Box.php))
- Represents a 3x3 sub-grid region
- `containsValue()`: Checks if a value exists in the box

**ValidatorInterface** ([src/Contracts/ValidatorInterface.php](src/Contracts/ValidatorInterface.php))
- Contract for validation strategies
- `canPlace()`: Determines if a value can be placed in a field

**StandardValidator** ([src/Services/StandardValidator.php](src/Services/StandardValidator.php))
- Default validator checking row, column, and box constraints
- Can be swapped for custom validators in the Solver constructor

### Algorithm Flow

1. Solver receives a Puzzle object with some pre-filled values (0 for empty)
2. `solveSudoku()` finds the first empty field
3. For each empty field, tries numbers 1-9
4. For each number, validator checks row, column, and 3x3 box constraints
5. If valid, places the number and recursively solves the rest
6. If recursion fails (dead end), backtracks by resetting the field to 0
7. Returns true when puzzle is completely solved, false if unsolvable

### Key Design Decisions

- **Strategy pattern for validation**: Validation logic is extracted into `ValidatorInterface`, allowing custom validators to be injected
- **Object-oriented approach**: Each field is a Field object rather than a primitive int, allowing for richer behavior and clearer code
- **Immutable coordinates**: `Coordinate` is a readonly class to prevent accidental mutation
- **Redundant storage**: The Puzzle maintains both a grid array and separate rows/columns arrays. This trades memory for faster validation lookups during solving
- **In-place mutation**: The solver modifies the original Puzzle object rather than creating a new one
- **Strict typing**: All code uses strict types (`declare(strict_types=1)`) and follows PSR-4 autoloading

## Code Quality Standards

### PHPStan Configuration

This project uses **PHPStan level 10** (maximum strictness) with additional strict rules enabled in [phpstan.neon](phpstan.neon):

- 100% type coverage required (all parameters, returns, properties, constants must be typed)
- Strict comparisons only (no `==`, must use `===`)
- No loose type operations
- No variable variables
- No empty() function allowed
- Strict array filtering and function calls

When adding new code, ensure it passes these strict standards. PHPStan will fail on any type ambiguity or loose comparison.

### PHPUnit Configuration

Tests use PHPUnit 12.5 with strict settings ([phpunit.xml](phpunit.xml)):
- All issues cause test failures
- Strict about output during tests
- Coverage metadata required (use `#[CoversClass]` and `#[UsesClass]` attributes)
- Tests located in `tests/Unit/`

## Namespace Structure

```
Sudoku\
├── Solver                    (main solver logic)
├── Contracts\
│   └── ValidatorInterface    (validation contract)
├── Services\
│   └── StandardValidator     (default validation implementation)
└── Models\
    ├── Puzzle                (puzzle representation)
    ├── Field                 (individual cell)
    ├── Coordinate            (row/column position)
    └── Box                   (3x3 sub-grid)

Sudoku\Tests\Unit\            (unit tests)
Sudoku\Tests\Benchmark\       (performance benchmarks)
```
