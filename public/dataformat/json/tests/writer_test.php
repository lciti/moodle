<?php

// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle. If not, see <http://www.gnu.org/licenses/>.

namespace dataformat_json\tests;

use core\dataformat;

/**
 * Tests for the dataformat_json writer.
 *
 * @package    dataformat_json
 * @copyright  2026 Luca Citi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class writer_test extends \advanced_testcase {

    /**
     * Test that no data is lost when exporting columns that clean to the same key.
     *
     * Regression test: Before this fix, when multiple columns cleaned to the same key
     * (e.g., both q1 and q11 cleaned to 'q11700'), the later column would overwrite
     * the earlier one, resulting in data loss. This test ensures all columns are preserved.
    */
    public function test_no_data_lost_on_key_collision(): void {
        $columns = [
            'Q. 1 /17.00',
            'Q. 2 /1.00',
            'Q. 3 /1.00',
            'Q. 4 /1.00',
            'Q. 5 /1.00',
            'Q. 6 /1.00',
            'Q. 7 /1.00',
            'Q. 8 /1.00',
            'Q. 9 /1.00',
            'Q. 10 /1.00',
            'Q. 11 /7.00',
        ];

        $rows = [
            [
                'Answer to Q1',
                'A2',
                'A3',
                'A4',
                'A5',
                'A6',
                'A7',
                'A8',
                'A9',
                'A10',
                'Answer to Q11',
            ],
        ];

        // Export to file.
        $exportfile = dataformat::write_data('My export', 'json', $columns, $rows);

        // Read and decode the file.
        $jsonstr = file_get_contents($exportfile);
        $data = json_decode($jsonstr, true, 512, JSON_THROW_ON_ERROR);

        // The JSON dataformat exports an array of sheets, and each sheet is an array of records.
        $record = $data[0][0];

        // 1. Verify we got 11 distinct keys in the JSON object.
        // Moodle code (as of v5.2.0) fails here: Failed asserting that actual size 10 matches expected size 11.
        $this->assertCount(11, array_keys($record));

        // 2. Verify that both the first and last values survived the export.
        $values = array_values($record);
        $this->assertContains('Answer to Q1', $values);
        $this->assertContains('Answer to Q11', $values);
    }

    /**
     * Test that non-colliding columns pass through unchanged.
     */
    public function test_no_collision_backward_compatible(): void {
        $columns = ['Name', 'Q. 1 /1.00', 'Q. 2 /2.00'];
        $rows = [['Alice', '1.00', '2.00']];

        $exportfile = dataformat::write_data('My export', 'json', $columns, $rows);
        $data = json_decode(file_get_contents($exportfile), true, 512, JSON_THROW_ON_ERROR);
        $record = $data[0][0];

        $this->assertSame(['name', 'q1100', 'q2200'], array_keys($record));
        $this->assertSame('1.00', $record['q1100']);
        $this->assertSame('2.00', $record['q2200']);
    }

    /**
     * Test that key insertion order is preserved, not alphabetic order.
     *
     * Example:
     * 'Q. 1 /21.00'   → q12100
     * 'Q. 11 /7.00'   → q11700
     *
     * Alphabetically q11700 < q12100, but insertion order must win
     * because downstream parsers rely on position to disambiguate
     * question number from max grade and avoid confusing the above
     * with:
     * 'Q. 1 /17.00'   → q11700
     * 'Q. 12 /1.00'   → q12100
     */
    public function test_insertion_order_preserved(): void {
        $columns = [
            'Q. 1 /21.00',   // q12100 — column 1
            'Q. 11 /7.00',   // q11700 — column 2
        ];
        $rows = [['A1', 'A11']];

        $exportfile = dataformat::write_data('My export', 'json', $columns, $rows);
        $data = json_decode(file_get_contents($exportfile), true, 512, JSON_THROW_ON_ERROR);
        $record = $data[0][0];

        // Insertion order, NOT alphabetic order.
        $this->assertSame(['q12100', 'q11700'], array_keys($record));
        $this->assertSame('A1', $record['q12100']);
        $this->assertSame('A11', $record['q11700']);
    }

    /**
     * Test that the disambiguation suffix convention is q{n}~1, q{n}~2, ...
     *
     * This locks in the output format so a future refactor cannot silently
     * change the suffix without breaking this test.
     */
    public function test_collision_suffix_convention(): void {
        // Three identical normalized keys: q11700, q11700, q11700
        $columns = [
            'Q. 1 /17.00',
            'Q. 11 /7.00',
            'Q. 1 /17.00',
        ];
        $rows = [['v1', 'v11', 'v1_again']];

        $exportfile = dataformat::write_data('My export', 'json', $columns, $rows);
        $data = json_decode(file_get_contents($exportfile), true, 512, JSON_THROW_ON_ERROR);
        $record = $data[0][0];

        $this->assertSame([
            'q11700',
            'q11700~1',
            'q11700~2',
        ], array_keys($record));

        $this->assertSame('v1', $record['q11700']);
        $this->assertSame('v11', $record['q11700~1']);
        $this->assertSame('v1_again', $record['q11700~2']);
    }
}
