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

namespace quizaccess_messaginglock;

use core\hook\output\before_http_headers;
use core_external\external_api;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/mod/quiz/accessrule/messaginglock/lib.php');
require_once(__DIR__ . '/fixtures/testable_rest_server.php');

/**
 * Feedback for locked students (1.0.4): the readable send refusal (lib.php,
 * override_webservice_execution) and the lock notice (hook_callbacks::before_http_headers).
 *
 * Both are information only. Every test also proves that the lock itself, and everything
 * for users who are not locked, behaves exactly as in core.
 *
 * @package    quizaccess_messaginglock
 * @category   test
 * @copyright  2026 Shotte
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('quizaccess_messaginglock_override_webservice_execution')]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(lock_manager::class)]
final class lock_feedback_test extends \advanced_testcase {
    /** @var \stdClass */
    private $course;

    /** @var \mod_quiz_generator */
    private $quizgen;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->quizgen = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
    }

    /**
     * Creates a quiz with a time limit and the lock enabled.
     *
     * @return \stdClass
     */
    private function make_quiz(): \stdClass {
        return $this->quizgen->create_test_quiz(
            [['TF1', 1, 'truefalse']],
            ['course' => $this->course->id, 'messaginglockenabled' => 1, 'timelimit' => HOURSECS]
        )->get_quiz();
    }

    /**
     * Creates an enrolled user.
     *
     * @param string $role
     * @return \stdClass
     */
    private function make_user(string $role = 'student'): \stdClass {
        return $this->getDataGenerator()->create_and_enrol($this->course, $role);
    }

    /**
     * Starts an attempt, which locks the student, and leaves the student logged in.
     *
     * @param \stdClass $quiz
     * @param \stdClass $user
     * @return \stdClass attempt
     */
    private function start(\stdClass $quiz, \stdClass $user): \stdClass {
        $this->setUser($user);
        return $this->quizgen->create_attempt($quiz->id, $user->id);
    }

    /**
     * Parameters for one send function, sending to $to (instant) or into $convid (conversation).
     *
     * @param string $function
     * @param int $to
     * @param int $convid
     * @return array
     */
    private function send_args(string $function, int $to, int $convid): array {
        $message = ['text' => 'B', 'textformat' => FORMAT_PLAIN];
        return $function === 'core_message_send_instant_messages'
            ? ['messages' => [$message + ['touserid' => $to]]]
            : ['conversationid' => $convid, 'messages' => [$message]];
    }

    /**
     * Calls a web service function through the AJAX entry point the message drawer uses.
     *
     * @param string $function
     * @param array $args
     * @return array response with 'error' and 'data' or 'exception'
     */
    private function ajax(string $function, array $args): array {
        $_POST['sesskey'] = sesskey();
        return external_api::call_external_function($function, $args);
    }

    /**
     * Sends one instant message to $to through the AJAX entry point.
     *
     * @param int $to
     * @return array response
     */
    private function ajax_instant(int $to): array {
        $function = 'core_message_send_instant_messages';
        return $this->ajax($function, $this->send_args($function, $to, 0));
    }

    /**
     * Calls the notice hook as core does before sending the HTTP headers of a page.
     *
     * @param string $pagetype
     * @param string $layout
     * @return string[] notification messages queued for this page
     */
    private function page(string $pagetype = 'course-view-topics', string $layout = 'course'): array {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_course::instance($this->course->id));
        $PAGE->set_pagetype($pagetype);
        $PAGE->set_pagelayout($layout);
        hook_callbacks::before_http_headers(new before_http_headers($PAGE->get_renderer('core')));
        return array_map(fn($n) => $n->get_message(), \core\notification::fetch());
    }

    /**
     * Data: both send functions.
     *
     * @return array
     */
    public static function send_functions(): array {
        return array_combine(lock_manager::SEND_FUNCTIONS, array_map(fn($f) => [$f], lock_manager::SEND_FUNCTIONS));
    }

    /**
     * Test 1: Moodle really loads the callback from this quizaccess subplugin's lib.php, and the
     * notice callback is registered for core's before_http_headers hook.
     */
    public function test_callbacks_are_found_by_core(): void {
        $callbacks = get_plugins_with_function('override_webservice_execution');
        $this->assertSame(
            'quizaccess_messaginglock_override_webservice_execution',
            $callbacks['quizaccess']['messaginglock'] ?? null
        );

        $hooks = \core\di::get(\core\hook\manager::class)->get_callbacks_for_hook(before_http_headers::class);
        $ours = array_values(array_filter($hooks, fn($h) => $h['component'] === 'quizaccess_messaginglock'));
        $this->assertCount(1, $ours);
        $this->assertSame(hook_callbacks::class . '::before_http_headers', $ours[0]['callback']);
        $this->assertFalse($ours[0]['disabled']);
    }

    /**
     * Test 2: through the AJAX entry point (message drawer) a locked student gets the readable
     * message with no IDs, and still nothing is stored or delivered.
     *
     * @param string $function
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('send_functions')]
    public function test_ajax_send_shows_readable_message(string $function): void {
        global $DB;
        $quiz = $this->make_quiz();
        [$s1, $s2] = [$this->make_user(), $this->make_user()];
        $conv = \core_message\api::create_conversation(\core_message\api::MESSAGE_CONVERSATION_TYPE_INDIVIDUAL, [$s1->id, $s2->id]);
        $this->start($quiz, $s1);
        $sink = $this->redirectMessages();
        $before = $DB->count_records('messages');

        $response = $this->ajax($function, $this->send_args($function, $s2->id, $conv->id));

        $this->assertTrue($response['error']);
        $this->assertSame('sendlocked', $response['exception']->errorcode);
        $this->assertSame(get_string('sendlocked', 'quizaccess_messaginglock'), $response['exception']->message);
        // Developer debugging adds "Error code: sendlocked"; no user or conversation details may appear.
        $debuginfo = (string) ($response['exception']->debuginfo ?? '');
        $this->assertStringNotContainsString('conversation', $debuginfo);
        $this->assertStringNotContainsString('User ', $debuginfo);
        $this->assertSame($before, $DB->count_records('messages'));
        $this->assertCount(0, $sink->get_messages());
    }

    /**
     * Test 2: through the token web service (REST, used by the Moodle app) a locked student gets
     * the same readable message as JSON error, and nothing is stored.
     *
     * @param string $function
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('send_functions')]
    public function test_token_webservice_send_shows_readable_message(string $function): void {
        global $DB;
        $quiz = $this->make_quiz();
        [$s1, $s2] = [$this->make_user(), $this->make_user()];
        $conv = \core_message\api::create_conversation(\core_message\api::MESSAGE_CONVERSATION_TYPE_INDIVIDUAL, [$s1->id, $s2->id]);
        $this->start($quiz, $s1);
        $before = $DB->count_records('messages');

        $result = (new testable_rest_server())->call($function, $this->send_args($function, $s2->id, $conv->id));

        $this->assertSame([
            'exception' => get_class(new \moodle_exception('sendlocked', 'quizaccess_messaginglock')), // Namespaced from 5.1.
            'errorcode' => 'sendlocked',
            'message' => get_string('sendlocked', 'quizaccess_messaginglock'),
        ], $result['error'] ?? null);
        $this->assertSame($before, $DB->count_records('messages'));
    }

    /**
     * Test 3: every other registered web service function is left to core for a locked student,
     * and reading own conversations keeps working through both entry points.
     */
    public function test_other_functions_are_untouched(): void {
        global $DB;
        $quiz = $this->make_quiz();
        [$s1, $s2] = [$this->make_user(), $this->make_user()];
        $conv = \core_message\api::create_conversation(\core_message\api::MESSAGE_CONVERSATION_TYPE_INDIVIDUAL, [$s1->id, $s2->id]);
        $this->start($quiz, $s1);
        $this->assertNotSame([], lock_manager::locked_quizids($s1->id));

        $others = array_diff($DB->get_fieldset_select('external_functions', 'name', '1 = 1'), lock_manager::SEND_FUNCTIONS);
        $this->assertGreaterThan(100, count($others));
        foreach ($others as $name) {
            $this->assertFalse(quizaccess_messaginglock_override_webservice_execution((object) ['name' => $name], []), $name);
        }

        $args = ['currentuserid' => $s1->id, 'convid' => $conv->id];
        $response = $this->ajax('core_message_get_conversation_messages', $args);
        $this->assertFalse($response['error']);
        $this->assertArrayHasKey('returns', (new testable_rest_server())->call('core_message_get_conversation_messages', [
            'currentuserid' => $s1->id, 'convid' => $conv->id,
        ]));
        $this->assertArrayHasKey('returns', (new testable_rest_server())->call('core_message_get_conversations', [
            'userid' => $s1->id,
        ]));
    }

    /**
     * Test 4: users without a lock send through both entry points; the callback stays out.
     *
     * @param string $function
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('send_functions')]
    public function test_unlocked_user_sends_normally(string $function): void {
        global $DB;
        $this->make_quiz(); // A lock-enabled quiz exists, but s1 never starts it.
        [$s1, $s2] = [$this->make_user(), $this->make_user()];
        $conv = \core_message\api::create_conversation(\core_message\api::MESSAGE_CONVERSATION_TYPE_INDIVIDUAL, [$s1->id, $s2->id]);
        $this->setUser($s1);
        $this->redirectMessages();
        $before = $DB->count_records('messages');

        $response = $this->ajax($function, $this->send_args($function, $s2->id, $conv->id));
        $this->assertFalse($response['error'], json_encode($response));
        $result = (new testable_rest_server())->call($function, $this->send_args($function, $s2->id, $conv->id));
        $this->assertArrayHasKey('returns', $result, json_encode($result));

        $this->assertSame($before + 2, $DB->count_records('messages'));
        $this->assertSame([], $this->page());
    }

    /**
     * Test 5: teachers (preview) and administrators are never treated as locked, even an admin
     * who holds a lock assignment (admins keep every capability).
     */
    public function test_teacher_and_admin_are_unaffected(): void {
        global $DB;
        $quiz = $this->make_quiz();
        $teacher = $this->make_user('editingteacher');
        $s2 = $this->make_user();
        $this->setUser($teacher);
        quiz_prepare_and_start_new_attempt(\mod_quiz\quiz_settings::create($quiz->id, $teacher->id), 1, null); // Preview.
        $this->assertFalse(lock_manager::is_locked($quiz->id, $teacher->id));

        $admin = get_admin();
        lock_manager::lock($quiz->id, $admin->id);
        $this->assertTrue(lock_manager::is_locked($quiz->id, $admin->id));

        $this->redirectMessages();
        foreach ([$teacher, $admin] as $user) {
            $this->setUser($user);
            $this->assertSame([], lock_manager::locked_quizids($user->id));
            $before = $DB->count_records('messages');
            $response = $this->ajax_instant($s2->id);
            $this->assertFalse($response['error'], json_encode($response));
            $this->assertSame($before + 1, $DB->count_records('messages'));
            $this->assertSame([], $this->page());
        }
    }

    /**
     * Test 4 (boundary): the readable message is only used where the plugin's lock is the cause:
     * a refusal for another reason (other role, messaging disabled) keeps core's answer.
     */
    public function test_other_refusal_reasons_keep_core_answer(): void {
        global $CFG, $DB;
        $s1 = $this->make_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/site:sendmessage', CAP_PROHIBIT, $roleid, \context_system::instance()->id);
        role_assign($roleid, $s1->id, \context_system::instance()->id);
        $this->setUser($s1);
        $function = (object) ['name' => 'core_message_send_instant_messages'];
        $this->assertFalse(has_capability('moodle/site:sendmessage', \context_system::instance()));
        $this->assertFalse(quizaccess_messaginglock_override_webservice_execution($function, []));

        $quiz = $this->make_quiz();
        $s2 = $this->make_user();
        $this->start($quiz, $s2);
        $CFG->messaging = 0;
        $this->assertFalse(quizaccess_messaginglock_override_webservice_execution($function, []));
        $CFG->messaging = 1;
        $this->expectException(\moodle_exception::class);
        quizaccess_messaginglock_override_webservice_execution($function, []);
    }

    /**
     * Test 6: the notice appears for a locked student once per lock and session, and on the full
     * messaging page every time; never while answering the quiz or on framed pages.
     */
    public function test_notice_only_for_locked_student(): void {
        $quiz = $this->make_quiz();
        $s1 = $this->make_user();
        $this->setUser($s1);
        $this->assertSame([], $this->page());

        $this->start($quiz, $s1);
        $this->assertSame([], $this->page('mod-quiz-attempt', 'incourse'));
        $this->assertSame([], $this->page('mod-quiz-summary', 'incourse'));
        $this->assertSame([], $this->page('mod-quiz-attempt', 'secure'));
        $this->assertSame([], $this->page('mod-h5pactivity-view', 'embedded'));

        $notice = get_string('locknotice', 'quizaccess_messaginglock');
        $this->assertSame([$notice], $this->page('mod-quiz-review', 'incourse'));
        $this->assertSame([], $this->page());
        $this->assertSame([$notice], $this->page('message-index', 'standard'));
        $this->assertSame([$notice], $this->page('message-index', 'standard'));
        $this->assertSame([], $this->page('site-index', 'frontpage'));
    }

    /**
     * Test 6: the notice uses core's notification markup: announced to screen readers, dismissible
     * with a keyboard-reachable button.
     */
    public function test_notice_is_accessible_core_notification(): void {
        global $PAGE;
        $quiz = $this->make_quiz();
        $this->start($quiz, $this->make_user());
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_course::instance($this->course->id));
        $PAGE->set_pagetype('course-view-topics');
        hook_callbacks::before_http_headers(new before_http_headers($PAGE->get_renderer('core')));

        $notifications = \core\notification::fetch();
        $this->assertCount(1, $notifications);
        $this->assertSame(\core\output\notification::NOTIFY_INFO, $notifications[0]->get_message_type());
        // The HTML renderer a browser gets; under CLI the default target renders plain text.
        $html = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL)->render($notifications[0]);
        $this->assertStringContainsString('role="alert"', $html);
        $this->assertMatchesRegularExpression('/<button[^>]+type="button"/', $html);
        $this->assertStringContainsString(get_string('dismissnotification'), $html);
    }

    /**
     * Test 7: after the release the notice is gone, also on the messaging page, and a later lock
     * is announced again.
     */
    public function test_notice_ends_with_release(): void {
        $quiz = $this->make_quiz();
        $s1 = $this->make_user();
        $this->start($quiz, $s1);
        $this->assertCount(1, $this->page());

        lock_manager::release_ended(null, time() + DAYSECS);
        $this->setUser($s1);
        $this->assertSame([], lock_manager::locked_quizids($s1->id));
        $this->assertSame([], $this->page());
        $this->assertSame([], $this->page('message-index', 'standard'));

        $this->start($this->make_quiz(), $s1);
        $this->assertCount(1, $this->page());
    }

    /**
     * Test 8: parallel exams: each new lock is announced once, the end of one of them is not
     * announced, and the readable message stays until the last lock ends.
     */
    public function test_parallel_locks(): void {
        [$q1, $q2] = [$this->make_quiz(), $this->make_quiz()];
        [$s1, $s2] = [$this->make_user(), $this->make_user()];
        $this->start($q1, $s1);
        $this->assertCount(1, $this->page());
        $this->start($q2, $s1);
        $this->assertCount(1, $this->page(), 'the second lock is new');
        $this->assertSame([], $this->page());
        $this->assertSame([(int) $q1->id, (int) $q2->id], lock_manager::locked_quizids($s1->id));

        // Only q1 ends: q2 keeps s1 locked, nothing new to announce, sending still explained.
        $this->assertSame(1, lock_manager::release_ended($q1->id, time() + DAYSECS));
        $this->assertSame([(int) $q2->id], lock_manager::locked_quizids($s1->id));
        $this->assertSame([], $this->page());
        $response = $this->ajax_instant($s2->id);
        $this->assertSame('sendlocked', $response['exception']->errorcode);
    }
}
