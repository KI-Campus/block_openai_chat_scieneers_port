<?php

define('AJAX_SCRIPT', true);

require_once('../../../config.php');

require_login();
require_sesskey();

$contextid = required_param('contextid', PARAM_INT);
$message = required_param('message', PARAM_RAW);

$context = context::instance_by_id($contextid);
\core_external\external_api::validate_context($context);
$PAGE->set_context($context);

// Protect LaTeX from Markdown parsing.
$formulas = [];

$message = preg_replace_callback(
    '~\\\\\(.*?\\\\\)|\\\\\[.*?\\\\\]|\$\$.*?\$\$|(?<![\\\\$])\$(?!\$)(?:\\\\.|[^$\r\n\\\\])+?\$(?!\$)~s',
    function ($matches) use (&$formulas) {
        $formula = $matches[0];

        // Convert inline $...$ to Moodle-compatible \(...\).
        if (substr($formula, 0, 1) === '$' &&
                substr($formula, 0, 2) !== '$$') {
            $formula = '\\(' . substr($formula, 1, -1) . '\\)';
        }

        $key = 'LATEX' . bin2hex(random_bytes(16)) . 'END';

        $formulas[$key] = s($formula);

        return $key;
    },
    $message
);

// Convert Markdown to HTML.
$html = format_text($message, FORMAT_MARKDOWN, [
    'context' => $context,
    'filter' => false,
    'noclean' => false,
    'para' => false,
]);

// Restore LaTeX.
$html = strtr($html, $formulas);

// Apply Moodle filters, including MathJax.
$html = filter_manager::instance()->filter_text(
    $html,
    $context
);

header('Content-Type: application/json; charset=utf-8');

echo json_encode(['html' => $html]);