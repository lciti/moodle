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
     * On unpatched Moodle, this test will fail because the 11th question
     * overwrites the 1st (both clean to 'q11700'), resulting in only 10 keys.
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
}
