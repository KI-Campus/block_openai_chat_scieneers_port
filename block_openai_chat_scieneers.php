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
 * Block class
 *
 * @package    block_openai_chat_scieneers
 * @copyright  2022 Bryce Yoder <me@bryceyoder.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

class block_openai_chat_scieneers extends block_base {
    public function init() {
        $this->title = get_string('blocktitle', 'block_openai_chat_scieneers');
    }

    public function has_config() {
        return true;
    }

    public function specialization() {
        if (!empty($this->config->title)) {
            $this->title = $this->config->title;
        }
    }

    public function instance_allow_multiple() {
        return true;
    }

    public function get_content() {
        global $COURSE, $PAGE;
        if ($this->content !== null) {
            return $this->content;
        }

        $sourceoftruth = !empty($this->config) && $this->config->sourceoftruth ? $this->config->sourceoftruth : '';
        $infosource    = !empty($this->config) && $this->config->infosource    ? $this->config->infosource    : '';

        $this->page->requires->js_call_amd(
            'block_openai_chat_scieneers/resizedrawer',
            'init'
        );
        
        $this->page->requires->js('/blocks/openai_chat_scieneers/lib.js');
        $this->page->requires->js_init_call('init', [$sourceoftruth, $infosource, $this->instance->id]);

        // Determine if name labels should be shown.
        $showlabelscss = '';
        if (!empty($this->config) && !$this->config->showlabels) {
            $showlabelscss = '
                .openai_message:before {
                    display: none;
                }
                .openai_message {
                    margin-bottom: 0.5rem;
                }
            ';
        }

        $assistantname = get_config('block_openai_chat_scieneers', 'assistantname') ? get_config('block_openai_chat_scieneers', 'assistantname') : get_string('defaultassistantname', 'block_openai_chat_scieneers');
        $username = get_config('block_openai_chat_scieneers', 'username') ? get_config('block_openai_chat_scieneers', 'username') : get_string('defaultusername', 'block_openai_chat_scieneers');

        $this->content = new stdClass;
        $greeting = get_string('chatbot_greeting', 'block_openai_chat_scieneers');

        /* $this->content->text = '<ul class="chatnavbar" style="list-style: none; display: inline">
            <li class="active-elem" style="display: inline">Chatbot</li>
            <li class="inactive-elem" style="display: inline">
            <a href="https://ki-campus.org/kontakt" target="_blank">Kontaktformular</a></li>
        </ul>'; */

        $this->content->text .= '
            <div class="scieneers-toolbar">
                <button type="button"
                        class="scieneers-toolbar-btn scieneers-expand"
                        id="scieneers-snap-left-' . $this->instance->id . '"
                        title="Expandieren"
                        aria-label="' . get_string('snapleft', 'block_openai_chat_scieneers') . '">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="4" x2="3" y2="20"/>
                        <polyline points="13 8 8 12 13 16"/>
                        <line x1="8" y1="12" x2="20" y2="12"/>
                    </svg>
                </button>
                <button type="button"
                        class="scieneers-toolbar-btn scieneers-collapse"
                        id="scieneers-snap-right-' . $this->instance->id . '"
                        title="Einklappen"
                        aria-label="' . get_string('snapright', 'block_openai_chat_scieneers') . '">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="21" y1="4" x2="21" y2="20"/>
                        <polyline points="11 8 16 12 11 16"/>
                        <line x1="16" y1="12" x2="4" y2="12"/>
                    </svg>
                </button>
                <button type="button"
                        class="scieneers-toolbar-btn scieneers-fullscreen-toggle"
                        id="scieneers-fullscreen-' . $this->instance->id . '"
                        title="Vollbild umschalten"
                        aria-label="Vollbild umschalten">
                    <i class="fa fa-expand" aria-hidden="true"></i>
                </button>
            </div>
        ';

        $this->content->text .= '<div class="greeting-wrapper">
            <div id="chatbotgreeting" style="margin-top: 5px; color: white; padding: 10px; background: #3a2a78; border-radius: 8px;">' . $greeting . '</div>
        </div>';

        if ($COURSE->id > 1 && $PAGE->context->contextlevel === CONTEXT_MODULE) {
            $currentcmid = (int) $PAGE->context->instanceid;

            $modinfo = get_fast_modinfo($COURSE);
            $foundcurrent = false;

            foreach ($modinfo->get_sections() as $sectioncmids) {
                if (!$foundcurrent) {
                    foreach ($sectioncmids as $cmid) {
                        if (!$foundcurrent) {
                            $cmid = (int) $cmid;
                            $cm = $modinfo->get_cm($cmid);

                            if (!$cm->deletioninprogress) {
                                $moduleids[] = $cmid;

                                if ($cmid === $currentcmid) {
                                    $foundcurrent = true;
                                }
                            }
                        }
                    }
                }
            }

            if (!$foundcurrent) {
                $moduleids = [];
            }
        }

        $this->content->text .= '
            <script>
                var assistantName = "' . $assistantname . '";
                var userName = "' . $username . '";
				var kiCampusChatBotCourseID = "' . $COURSE->id . '";
                var kiCampusChatBotModuleIDs = ' . json_encode($moduleids) . ';

            </script>

            <style>
                ' . $showlabelscss . '
                .openai_message.user:before {
                    content: "' . $username . '";
                }
                .openai_message.bot:before {
                    content: "' . $assistantname . '";
                }
            </style>

            <div id="openai_chat_scieneers_log-' . $this->instance->id . '"></div>
        ';

        $this->content->footer .= '
            <div class="scieneers-socratic-toggle">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="scieneers-socratic-toggle-' . $this->instance->id . '">
                    <label class="custom-control-label" for="scieneers-socratic-toggle-' . $this->instance->id . '">&nbsp;</label>
                </div>
                <span class="scieneers-socratic-toggle-label">' . get_string('socraticmode', 'block_openai_chat_scieneers') . '</span>
                <span class="scieneers-socratic-info" id="scieneers-socratic-info-' . $this->instance->id . '" aria-label="Info" role="button" tabindex="0">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="16" height="16">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/>
                    </svg>
                </span>
                <div class="scieneers-socratic-info-popup" id="scieneers-socratic-info-popup-' . $this->instance->id . '">' . get_string('socraticmodeinfo', 'block_openai_chat_scieneers') . '</div>
            </div>
        ';

        $this->content->footer .= '<textarea id="openai_input-' . $this->instance->id . '" placeholder="' . get_string('askaquestion', 'block_openai_chat_scieneers') . '" name="message" rows="1"></textarea>';

        $this->content->footer .= '
            <div class="send-row">
                <button id="openai_send-' . $this->instance->id . '" class="btn btn-primary" type="button">
                    ' . get_string('sendmessage', 'block_openai_chat_scieneers') . ' <i class="fa fa-arrow-right" aria-hidden="true" style="font-size: 0.8rem"></i>
                </button>
                <a href="https://ki-campus.org/kontakt" target="_blank">Kontaktformular</a>
            </div>
        ';
        return $this->content;
    }


}
