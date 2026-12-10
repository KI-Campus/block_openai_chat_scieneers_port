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
 * Standalone fullscreen chat page, opened in a new tab from the block.
 *
 * @package    block_openai_chat_scieneers
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$contextid = required_param('contextid', PARAM_INT);

$instance = $DB->get_record('block_instances', ['id' => $id, 'blockname' => 'openai_chat_scieneers'], '*', MUST_EXIST);

$position = $DB->get_record('block_positions', ['blockinstanceid' => $instance->id, 'contextid' => $contextid],
    'id, visible', IGNORE_MULTIPLE);
$instance->blockpositionid = $position ? $position->id : null;
$instance->visible = $position ? (int) $position->visible : 1;
if (!$instance->visible) {
    throw new moodle_exception('invalidblockinstance', 'error', '', 'openai_chat_scieneers');
}
[$context, $course, $cm] = get_context_info_array($contextid);
if (!$context) {
    throw new moodle_exception('invalidcontext');
}

require_login($course, false, $cm);

if ($context->contextlevel !== CONTEXT_MODULE && $context->contextlevel !== CONTEXT_COURSE) {
    $PAGE->set_context($context);
}

require_capability('moodle/block:view', context_block::instance($instance->id));

$PAGE->set_url(new moodle_url('/blocks/openai_chat_scieneers/chat.php', ['id' => $id, 'contextid' => $contextid]));
$PAGE->set_pagelayout('embedded');

$block = block_instance('openai_chat_scieneers', $instance, $PAGE);
if (!$block) {
    throw new moodle_exception('invalidblockinstance', 'error', '', 'openai_chat_scieneers');
}
$block->standalone = true;

$PAGE->set_title($block->get_title());

$bc = $block->get_content_for_output($OUTPUT);
$bc->attributes['class'] = trim(($bc->attributes['class'] ?? '') . ' scieneers-fullscreen');

echo $OUTPUT->header();
echo $OUTPUT->block($bc, BLOCK_POS_LEFT);
echo $OUTPUT->footer();
