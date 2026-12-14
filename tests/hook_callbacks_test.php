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

use PHPUnit\Framework\Attributes\CoversClass;
use tool_certificate\local\variable;
use tool_certificate\local\variables;

/**
 * Tests of the `{{enrolment:startdate}}` certificate variable.
 *
 * @package    certificateelement_enrolstart
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(hook_callbacks::class)]
#[CoversClass(element::class)]
final class hook_callbacks_test extends \advanced_testcase {
    /**
     * The certificate tool's generator.
     *
     * @return \tool_certificate_generator
     */
    private function generator(): \tool_certificate_generator {
        return $this->getDataGenerator()->get_plugin_generator('tool_certificate');
    }

    /**
     * The variable as the certificate tool collects it.
     *
     * @return variable
     */
    private function variable(): variable {
        $all = variables::get_all();
        $this->assertArrayHasKey('enrolment:startdate', $all);
        return $all['enrolment:startdate'];
    }

    /**
     * A certificate issued for a course to a user enrolled at a given time.
     *
     * @param int $timestart When the user's enrolment started.
     * @return array The user, then the issue, then the course.
     */
    private function issue_for(int $timestart): array {
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student', 'manual', $timestart);
        $template = $this->generator()->create_template((object) ['name' => 'Certificate']);
        $this->redirectMessages();
        $issue = $this->generator()->issue($template, $user, null, [], 'mod_coursecertificate', (int) $course->id);
        return [$user, $issue, $course];
    }

    /**
     * A date as the element's default format writes it.
     *
     * @param int $time Unix time.
     * @param string $format A langconfig format name.
     * @return string
     */
    private function written(int $time, string $format = 'strftimedate'): string {
        return userdate($time, get_string($format, 'langconfig'));
    }

    /**
     * An administrator generating somebody else's certificate reads the issued user's recorded date.
     */
    public function test_it_prints_the_issued_users_recorded_date(): void {
        global $DB, $USER;

        $this->resetAfterTest();
        [$user, $issue, $course] = $this->issue_for(1700000000);
        $this->setAdminUser();
        $this->getDataGenerator()->enrol_user($USER->id, $course->id, 'editingteacher', 'manual', 1600000000);
        // Changed after the certificate was issued: the issue keeps the date it was given.
        $DB->set_field('user_enrolments', 'timestart', 1650000000, ['userid' => $user->id]);

        $this->assertSame($this->written(1700000000), $this->variable()->resolve($user, $issue, false));
    }

    /**
     * A format of the element's list writes the date its way, and the certificate tool accepts it in a text.
     */
    public function test_it_takes_the_elements_date_formats(): void {
        $this->resetAfterTest();
        [$user, $issue] = $this->issue_for(1700000000);

        $expected = $this->written(1700000000, 'strftimedaydate');
        $this->assertNotSame($expected, $this->written(1700000000));
        $this->assertSame($expected, $this->variable()->resolve($user, $issue, false, 'strftimedaydate'));
        $this->assertSame(array_keys(element::get_date_formats()), array_keys($this->variable()->get_formats()));
        $this->assertSame(
            [],
            variables::find_invalid('{{enrolment:startdate}} {{enrolment:startdate|strftimedaydate}}', variables::get_all())
        );
    }

    /**
     * A preview prints today, as the element's preview does.
     */
    public function test_a_preview_prints_today(): void {
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(1720000000);
        $user = $this->getDataGenerator()->create_user();

        $this->assertSame($this->written(1720000000), $this->variable()->resolve($user, null, true));
    }

    /**
     * An issue with no enrolment behind it prints nothing.
     */
    public function test_it_prints_nothing_without_an_enrolment(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $template = $this->generator()->create_template((object) ['name' => 'Certificate']);
        $this->redirectMessages();
        $issue = $this->generator()->issue($template, $user, null, [], 'mod_coursecertificate', (int) $course->id);

        $this->assertSame('', $this->variable()->resolve($user, $issue, false));
    }

    /**
     * A paragraph element prints the date inside its text.
     */
    public function test_a_paragraph_prints_it(): void {
        $this->resetAfterTest();
        [$user, $issue] = $this->issue_for(1700000000);
        $template = $this->generator()->create_template((object) ['name' => 'Paragraph']);
        $pageid = $this->generator()->create_page($template)->get_id();
        $element = $this->generator()->create_element($pageid, 'paragraph', [
            'text' => 'Since {{enrolment:startdate|strftimedaydate}}.',
        ]);

        $this->assertStringContainsString(
            'Since ' . $this->written(1700000000, 'strftimedaydate') . '.',
            $element->get_html($user, $issue, false)
        );
    }
}
