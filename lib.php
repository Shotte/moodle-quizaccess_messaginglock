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
 * Legacy callbacks for quizaccess_messaginglock.
 *
 * @package    quizaccess_messaginglock
 * @copyright  2026 Shotte
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use quizaccess_messaginglock\lock_manager;

/**
 * Replaces core's technical refusal of a locked student's send attempt with a readable message.
 *
 * Called by core for every web service call (AJAX and token web services, i.e. also the mobile app)
 * before the function runs. It never sends anything and never blocks more than core would: it only
 * acts on the two send functions, only while messaging is enabled, and only for a user whose send
 * capability is already removed by this plugin's lock. Core would refuse exactly these calls anyway.
 *
 * @param stdClass $function external function info (name, classname, methodname, ...)
 * @param array $params validated parameters
 * @return false always, so that core runs the real function
 * @throws moodle_exception sendlocked, instead of core's technical error, for a locked student
 */
function quizaccess_messaginglock_override_webservice_execution($function, $params) {
    global $CFG, $USER;

    if (
        in_array($function->name, lock_manager::SEND_FUNCTIONS, true)
        && !empty($CFG->messaging)
        && lock_manager::locked_quizids((int) $USER->id) !== []
    ) {
        throw new moodle_exception('sendlocked', 'quizaccess_messaginglock');
    }
    return false;
}
