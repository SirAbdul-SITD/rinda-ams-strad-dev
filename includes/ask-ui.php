<?php
/**
 * The question window of every portal (super-admin/ui/ask.js, copied to the other portals by includes/ui-sync.php).
 * The few lines printed here are for a page where that file did not load: rindaAsk() and data-confirm then use the browser's own box.
 */
function ask_head_script(string $uiPath, string $version): string
{
    return '<script>window.rindaAsk=function(o,m){m=typeof o==="string"?o:o.title+(o.text?"\n\n"+o.text:"");return Promise.resolve(o.input!=null?prompt(m,o.input):confirm(m))};'
        . '["click","submit"].forEach(function(t){document.addEventListener(t,function(e){if(rindaAsk.own)return;var x=t==="submit"?e.target:e.target.closest&&e.target.closest("[data-confirm]"),q=x&&x.getAttribute&&x.getAttribute("data-confirm");'
        . 'if(q&&!(t==="click"&&x.tagName==="FORM")&&!confirm(q)){e.preventDefault();e.stopImmediatePropagation()}},true)})</script>' . "\n"
        . '<script defer src="' . $uiPath . 'ask.js?v=' . $version . '"></script>' . "\n";
}
