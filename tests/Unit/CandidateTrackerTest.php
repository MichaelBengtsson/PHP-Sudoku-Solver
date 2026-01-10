<?php

declare(strict_types=1);

namespace Sudoku\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\{CoversClass, UsesClass};
use Sudoku\Models\{Puzzle, Field, Coordinate, Box};
use Sudoku\Services\CandidateTracker;

#[
    CoversClass(CandidateTracker::class),
    UsesClass(Puzzle::class),
    UsesClass(Field::class),
    UsesClass(Coordinate::class),
    UsesClass(Box::class),
]
final class CandidateTrackerTest extends TestCase
{
    public function testCanInstantiateCandidateTracker(): void
    {
        $puzzle = new Puzzle(9);
        $tracker = new CandidateTracker($puzzle);

        $this->assertInstanceOf(CandidateTracker::class, $tracker);
    }

    public function testEmptyPuzzleHasAllCandidatesForEachField(): void
    {
        $puzzle = new Puzzle(9);
        $tracker = new CandidateTracker($puzzle);

        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);

        $candidates = $tracker->getCandidates($field);
        $this->assertCount(9, $candidates);
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8, 9], $candidates);
    }

    public function testCandidatesEliminatedBasedOnExistingValues(): void
    {
        $puzzle = Puzzle::fromArray([
            [1, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);

        // Field at (0,1) should not have 1 as candidate (same row)
        $field = $puzzle->getField(0, 1);
        $this->assertNotNull($field);
        $this->assertFalse($tracker->isCandidate($field, 1));
        $this->assertTrue($tracker->isCandidate($field, 2));

        // Field at (1,0) should not have 1 as candidate (same column)
        $field = $puzzle->getField(1, 0);
        $this->assertNotNull($field);
        $this->assertFalse($tracker->isCandidate($field, 1));

        // Field at (1,1) should not have 1 as candidate (same box)
        $field = $puzzle->getField(1, 1);
        $this->assertNotNull($field);
        $this->assertFalse($tracker->isCandidate($field, 1));

        // Field at (3,3) should have 1 as candidate (different row, col, box)
        $field = $puzzle->getField(3, 3);
        $this->assertNotNull($field);
        $this->assertTrue($tracker->isCandidate($field, 1));
    }

    public function testGetCandidateCount(): void
    {
        $puzzle = Puzzle::fromArray([
            [1, 2, 3, 4, 5, 6, 7, 8, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);

        // Field at (0,8) should only have 9 as candidate
        $field = $puzzle->getField(0, 8);
        $this->assertNotNull($field);
        $this->assertSame(1, $tracker->getCandidateCount($field));
        $this->assertSame([9], $tracker->getCandidates($field));
    }

    public function testPlaceValueEliminatesCandidatesFromPeers(): void
    {
        $puzzle = new Puzzle(9);
        $tracker = new CandidateTracker($puzzle);

        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);

        // Before placing, all peers should have 5 as candidate
        $peerInRow = $puzzle->getField(0, 5);
        $peerInCol = $puzzle->getField(5, 0);
        $peerInBox = $puzzle->getField(1, 1);

        $this->assertNotNull($peerInRow);
        $this->assertNotNull($peerInCol);
        $this->assertNotNull($peerInBox);

        $this->assertTrue($tracker->isCandidate($peerInRow, 5));
        $this->assertTrue($tracker->isCandidate($peerInCol, 5));
        $this->assertTrue($tracker->isCandidate($peerInBox, 5));

        // Place value 5 at (0,0)
        $puzzle->updateFieldValue($field, 5);
        $tracker->placeValue($field, 5);

        // After placing, peers should not have 5 as candidate
        $this->assertFalse($tracker->isCandidate($peerInRow, 5));
        $this->assertFalse($tracker->isCandidate($peerInCol, 5));
        $this->assertFalse($tracker->isCandidate($peerInBox, 5));
    }

    public function testRemoveValueRestoresCandidates(): void
    {
        $puzzle = new Puzzle(9);
        $tracker = new CandidateTracker($puzzle);

        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);

        // Place value
        $puzzle->updateFieldValue($field, 5);
        $tracker->placeValue($field, 5);

        // Verify candidate is eliminated
        $peerInRow = $puzzle->getField(0, 5);
        $this->assertNotNull($peerInRow);
        $this->assertFalse($tracker->isCandidate($peerInRow, 5));

        // Remove value
        $puzzle->updateFieldValue($field, 0);
        $tracker->removeValue($field, 5);

        // Verify candidate is restored
        $this->assertTrue($tracker->isCandidate($peerInRow, 5));
        $this->assertTrue($tracker->isCandidate($field, 5));
    }

    public function testGetFieldWithMinimumCandidates(): void
    {
        $puzzle = Puzzle::fromArray([
            [1, 2, 3, 4, 5, 6, 7, 8, 0],  // Only 9 can go here
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);
        $mrvField = $tracker->getFieldWithMinimumCandidates();

        $this->assertNotNull($mrvField);
        $this->assertSame(0, $mrvField->getRow());
        $this->assertSame(8, $mrvField->getCol());
        $this->assertSame(1, $tracker->getCandidateCount($mrvField));
    }

    public function testGetFieldWithMinimumCandidatesReturnsNullWhenSolved(): void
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

        $tracker = new CandidateTracker($puzzle);
        $mrvField = $tracker->getFieldWithMinimumCandidates();

        $this->assertNull($mrvField);
        $this->assertTrue($tracker->isSolved());
    }

    public function testPropagateNakedSingles(): void
    {
        // Create a puzzle where (0,8) is a naked single (only 9 can go)
        $puzzle = Puzzle::fromArray([
            [1, 2, 3, 4, 5, 6, 7, 8, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);
        $result = $tracker->propagate();

        $this->assertTrue($result);

        // The field at (0,8) should now have value 9
        $field = $puzzle->getField(0, 8);
        $this->assertNotNull($field);
        $this->assertSame(9, $field->getValue());
    }

    public function testPropagateHiddenSingles(): void
    {
        // Create a puzzle where a value can only go in one place in a row
        $puzzle = Puzzle::fromArray([
            [0, 2, 3, 4, 5, 6, 7, 8, 9],  // 1 can only go at (0,0)
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);
        $result = $tracker->propagate();

        $this->assertTrue($result);

        // The field at (0,0) should now have value 1
        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);
        $this->assertSame(1, $field->getValue());
    }

    public function testIsValidReturnsTrueForValidState(): void
    {
        $puzzle = new Puzzle(9);
        $tracker = new CandidateTracker($puzzle);

        $this->assertTrue($tracker->isValid());
    }

    public function testSnapshotAndRestore(): void
    {
        $puzzle = new Puzzle(9);
        $tracker = new CandidateTracker($puzzle);

        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);

        // Take snapshot before placing
        $snapshot = $tracker->getSnapshot();

        // Place value
        $puzzle->updateFieldValue($field, 5);
        $tracker->placeValue($field, 5);

        // Verify state changed
        $peerInRow = $puzzle->getField(0, 5);
        $this->assertNotNull($peerInRow);
        $this->assertFalse($tracker->isCandidate($peerInRow, 5));

        // Restore snapshot
        $puzzle->updateFieldValue($field, 0);
        $tracker->restoreSnapshot($snapshot);

        // Verify state restored
        $this->assertTrue($tracker->isCandidate($peerInRow, 5));
    }

    public function testFilledFieldReturnsEmptyCandidates(): void
    {
        $puzzle = Puzzle::fromArray([
            [5, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);

        // Filled field should return empty candidates
        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);
        $this->assertSame([], $tracker->getCandidates($field));
        $this->assertSame(0, $tracker->getCandidateCount($field));
    }

    public function testRemoveValueDoesNotRestoreConflictingCandidates(): void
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
            [5, 0, 0, 0, 0, 0, 0, 0, 0],  // 5 in column 0
        ]);

        $tracker = new CandidateTracker($puzzle);

        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);

        // Place 1 at (0,0)
        $puzzle->updateFieldValue($field, 1);
        $tracker->placeValue($field, 1);

        // Remove 1
        $puzzle->updateFieldValue($field, 0);
        $tracker->removeValue($field, 1);

        // 5 should still not be a candidate at (0,0) because of (8,0)
        $this->assertFalse($tracker->isCandidate($field, 5));
        $this->assertTrue($tracker->isCandidate($field, 1));
    }

    public function testHiddenSingleInColumn(): void
    {
        // Create a puzzle where a value can only go in one place in a column
        $puzzle = Puzzle::fromArray([
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [1, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 1, 0, 0, 0, 0, 0],
            [0, 1, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);

        // Check candidates for (0,0) - it should have 1 eliminated from box
        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);
        $this->assertFalse($tracker->isCandidate($field, 1));
    }

    public function testHiddenSingleInBox(): void
    {
        // Create situation where 9 can only go in one place in the top-left box
        $puzzle = Puzzle::fromArray([
            [0, 0, 0, 9, 0, 0, 0, 0, 0],  // 9 eliminates from row 0
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [9, 0, 0, 0, 0, 0, 0, 0, 0],  // 9 eliminates from column 0
            [0, 9, 0, 0, 0, 0, 0, 0, 0],  // 9 eliminates from column 1
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);

        // In the top-left box, only (1,2) and (2,2) can have 9
        // Let's check which positions can have 9
        $field02 = $puzzle->getField(0, 2);
        $field12 = $puzzle->getField(1, 2);
        $field22 = $puzzle->getField(2, 2);

        $this->assertNotNull($field02);
        $this->assertNotNull($field12);
        $this->assertNotNull($field22);

        // (0,2) is in same row as (0,3)=9, so 9 is eliminated
        $this->assertFalse($tracker->isCandidate($field02, 9));

        // (1,2) and (2,2) should still have 9 as candidate
        $this->assertTrue($tracker->isCandidate($field12, 9));
        $this->assertTrue($tracker->isCandidate($field22, 9));
    }

    public function testGetFieldWithMinimumCandidatesReturnsNullWhenZeroCandidates(): void
    {
        // Create puzzle where a cell has no valid candidates
        $puzzle = Puzzle::fromArray([
            [0, 1, 2, 3, 4, 5, 6, 7, 8],  // (0,0) needs 9
            [9, 0, 0, 0, 0, 0, 0, 0, 0],  // but 9 is in column 0
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);
        $result = $tracker->getFieldWithMinimumCandidates();

        // Should return null because (0,0) has zero candidates
        $this->assertNull($result);
    }

    public function testIsValidReturnsFalseWhenZeroCandidates(): void
    {
        $puzzle = Puzzle::fromArray([
            [0, 1, 2, 3, 4, 5, 6, 7, 8],
            [9, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);

        $this->assertFalse($tracker->isValid());
    }

    public function testPropagateReturnsFalseOnContradiction(): void
    {
        $puzzle = Puzzle::fromArray([
            [0, 1, 2, 3, 4, 5, 6, 7, 8],
            [9, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);
        $result = $tracker->propagate();

        $this->assertFalse($result);
    }

    public function testPropagateWithMultipleIterations(): void
    {
        // Create a puzzle that requires multiple rounds of propagation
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

        $tracker = new CandidateTracker($puzzle);
        $result = $tracker->propagate();

        $this->assertTrue($result);
    }

    public function testIsCandidateReturnsFalseForInvalidValue(): void
    {
        $puzzle = new Puzzle(9);
        $tracker = new CandidateTracker($puzzle);

        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);

        // Place a value to eliminate it
        $puzzle->updateFieldValue($field, 5);
        $tracker->placeValue($field, 5);

        // Now field is filled, so nothing is a candidate
        $this->assertFalse($tracker->isCandidate($field, 5));
    }

    public function testCandidateCountForFilledField(): void
    {
        $puzzle = Puzzle::fromArray([
            [5, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
            [0, 0, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $tracker = new CandidateTracker($puzzle);

        $field = $puzzle->getField(0, 0);
        $this->assertNotNull($field);
        $this->assertSame(0, $tracker->getCandidateCount($field));
    }
}
