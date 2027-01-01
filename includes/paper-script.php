<?php
/**
 * Printing in the app on an iPhone or iPad. An app opened from the home screen there has no print
 * window: window.print() does nothing. On those phones only, ui/paper.js makes a PDF of the page and
 * opens the phone's own share window, which has Print, Save to Files, WhatsApp and the rest.
 * Goes in the <head> of every page with a Print button (ui_app_head() has it already).
 */
require_once __DIR__ . '/ui.php';

if (!function_exists('paper_script')) {
    function paper_script(): string
    {
        $here = ui_here();
        if ($here['portal'] === '') {
            return '';
        }
        $v = (int) @filemtime(dirname(__DIR__) . '/' . $here['portal'] . '/ui/paper.js');
        return '<script>if(navigator.standalone===true)(function(s){s.src="' . $here['prefix'] . 'ui/paper.js?v=' . $v . '";document.head.appendChild(s)})(document.createElement("script"))</script>' . "\n";
    }
}
