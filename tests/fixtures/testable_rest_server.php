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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/webservice/lib.php');
require_once($CFG->dirroot . '/webservice/rest/locallib.php');

/**
 * The REST server of token web services (used by the Moodle app) without HTTP and token handling.
 *
 * call() runs core's execute(), which offers the call to override_webservice_execution callbacks
 * before the real function, and turns an exception into the JSON error a client receives.
 *
 * @package    quizaccess_messaginglock
 * @category   test
 * @copyright  2026 Shotte
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class testable_rest_server extends \webservice_rest_server {
    /**
     * Creates a JSON REST server.
     */
    public function __construct() {
        parent::__construct(WEBSERVICE_AUTHMETHOD_PERMANENT_TOKEN);
        $this->restformat = 'json';
    }

    /**
     * Executes one web service function the way the REST server does after authentication.
     *
     * @param string $functionname
     * @param array $params named parameters
     * @return array ['returns' => result] or ['error' => decoded JSON error]
     */
    public function call(string $functionname, array $params): array {
        $this->function = \core_external\external_api::external_function_info($functionname);
        $this->parameters = $params;
        try {
            $this->execute();
            return ['returns' => $this->returns];
        } catch (\Throwable $e) {
            return ['error' => json_decode($this->generate_error($e), true)];
        }
    }
}
