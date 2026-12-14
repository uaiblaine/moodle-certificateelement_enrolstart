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
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace certificateelement_enrolstart;

use tool_certificate\hook\collect_variables;
use tool_certificate\local\variable;

/**
 * Hook callbacks of the enrolment start date element.
 *
 * @package    certificateelement_enrolstart
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Declares `enrolment:startdate`, read from the issue as the element reads it.
     *
     * @param collect_variables $hook the hook
     */
    public static function collect_variables(collect_variables $hook): void {
        $hook->add(new variable(
            'enrolment:startdate',
            get_string('pluginname', 'certificateelement_enrolstart'),
            get_string('enrolments', 'enrol'),
            function (\stdClass $user, ?\stdClass $issue, bool $preview, string $format): string {
                $time = element::get_start_time($preview, $issue);
                return $time > 0 ? element::format_date($time, $format) : '';
            },
            element::get_date_formats()
        ));
    }
}
