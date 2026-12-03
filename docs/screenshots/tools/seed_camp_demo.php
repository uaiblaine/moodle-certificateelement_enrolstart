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

/**
 * Seed the demo data behind the CAMP screenshots (development sites only, CLI).
 *
 * Builds one course (shortname and idnumber "CESDEMO-DL101"), five learners (usernames
 * "cesdemo.*") enrolled manually on different start dates, a certificate template named
 * "Data Literacy completion certificate" carrying the enrolment start date element beside a few
 * ordinary elements, a course certificate activity (idnumber "CESDEMO-CERT") using it, and one
 * issued certificate per learner.
 *
 * Idempotent and additive: every record is found again by the prefix above (course, users,
 * activity), or by the template's name, and a second run creates nothing and changes nothing.
 *
 * Usage, piped to the stack's webserver container:
 *   docker exec -i -u www-data m503-webserver-1 php < docs/screenshots/tools/seed_camp_demo.php
 *
 * @package    certificateelement_enrolstart
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require('/var/www/html/config.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->dirroot . '/course/lib.php');

\core\session\manager::set_user(get_admin());

$generator = new testing_data_generator();
$templatename = 'Data Literacy completion certificate';

// The course.
$course = $DB->get_record('course', ['shortname' => 'CESDEMO-DL101']);
if ($course) {
    mtrace("Course found: {$course->fullname} (id {$course->id})");
} else {
    $course = $generator->create_course([
        'fullname' => 'Data Literacy 101',
        'shortname' => 'CESDEMO-DL101',
        'idnumber' => 'CESDEMO-DL101',
        'summary' => 'Reading charts, cleaning a spreadsheet and asking better questions of data.',
    ]);
    mtrace("Course created: {$course->fullname} (id {$course->id})");
}

// The learners, each enrolled on a different start date.
$learners = [
    ['cesdemo.mchen', 'Maya', 'Chen', '2026-01-12'],
    ['cesdemo.dokafor', 'Daniel', 'Okafor', '2026-02-09'],
    ['cesdemo.spetrova', 'Sofia', 'Petrova', '2026-03-02'],
    ['cesdemo.lbrandt', 'Lucas', 'Brandt', '2026-03-30'],
    ['cesdemo.apatel', 'Aisha', 'Patel', '2026-04-20'],
];
$userids = [];
foreach ($learners as [$username, $first, $last, $start]) {
    $user = $DB->get_record('user', ['username' => $username, 'deleted' => 0]);
    if ($user) {
        mtrace("User found: {$username}");
    } else {
        $user = $generator->create_user([
            'username' => $username,
            'firstname' => $first,
            'lastname' => $last,
            'email' => strtolower($first . '.' . $last) . '@example.com',
        ]);
        mtrace("User created: {$username}");
    }
    $userids[$username] = (int) $user->id;

    $context = context_course::instance($course->id);
    if (is_enrolled($context, $user->id)) {
        mtrace("  Enrolment found for {$username}");
    } else {
        $generator->enrol_user($user->id, $course->id, 'student', 'manual', make_timestamp(
            (int) substr($start, 0, 4),
            (int) substr($start, 5, 2),
            (int) substr($start, 8, 2),
            9
        ));
        mtrace("  Enrolled {$username} from {$start}");
    }
}

// The template.
$existing = $DB->get_record('tool_certificate_templates', ['name' => $templatename]);
if ($existing) {
    $template = \tool_certificate\template::instance((int) $existing->id);
    mtrace("Template found: {$templatename} (id {$existing->id})");
} else {
    $template = \tool_certificate\template::create((object) [
        'name' => $templatename,
        'contextid' => context_system::instance()->id,
        'shared' => 0,
    ]);
    $page = $template->new_page();
    $page->save((object) []);

    $elements = [
        ['Heading', 'text', 'Certificate of completion', 'freesansb', 28, 20, 28, ''],
        ['Awarded to', 'text', 'This certifies that', 'freesans', 14, 20, 52, ''],
        ['Learner name', 'userfield', 'fullname', 'freesansb', 26, 20, 62, ''],
        ['Course intro', 'text', 'has completed the course', 'freesans', 14, 20, 82, ''],
        ['Course name', 'text', 'Data Literacy 101', 'freesansb', 22, 20, 92, ''],
        ['Enrolment start date', 'enrolstart', json_encode(['dateformat' => 'strftimedaydate']), 'freesans', 14, 20, 115, ''],
        ['Issue date', 'date', json_encode(['dateitem' => -1, 'dateformat' => 'strftimedate']), 'freesans', 14, 20, 130, ''],
    ];
    $sequence = 1;
    foreach ($elements as [$name, $type, $data, $font, $size, $posx, $posy]) {
        $record = [
            'pageid' => $page->get_id(),
            'name' => $name,
            'element' => $type,
            'data' => $data,
            'font' => $font,
            'fontsize' => $size,
            'colour' => '#1d2d44',
            'posx' => $posx,
            'posy' => $posy,
            'sequence' => $sequence++,
            'refpoint' => 0,
        ];
        (new \tool_certificate\persistent\element(0, (object) $record))->save();
    }
    mtrace("Template created: {$templatename} (id {$template->get_id()})");
}

// The course certificate activity.
$cmid = $DB->get_field_sql(
    "SELECT cm.id FROM {course_modules} cm WHERE cm.course = ? AND cm.idnumber = ?",
    [$course->id, 'CESDEMO-CERT']
);
if ($cmid) {
    mtrace("Activity found: CESDEMO-CERT (cm {$cmid})");
} else {
    $activity = $generator->create_module('coursecertificate', [
        'course' => $course->id,
        'name' => 'Data Literacy certificate',
        'intro' => 'Awarded to learners who complete Data Literacy 101.',
        'template' => $template->get_id(),
        'idnumber' => 'CESDEMO-CERT',
    ]);
    $cmid = $activity->cmid;
    mtrace("Activity created: CESDEMO-CERT (cm {$cmid})");
}

// One issued certificate per learner.
foreach ($userids as $username => $userid) {
    $issued = $DB->record_exists('tool_certificate_issues', [
        'templateid' => $template->get_id(),
        'userid' => $userid,
        'courseid' => $course->id,
    ]);
    if ($issued) {
        mtrace("Certificate found for {$username}");
        continue;
    }
    $template->issue_certificate($userid, null, [], 'mod_coursecertificate', (int) $course->id);
    mtrace("Certificate issued to {$username}");
}

mtrace("Template id {$template->get_id()}, course id {$course->id}, cm id {$cmid}");
