<?php
/** How class pages look, for every portal: cards of subjects, the banner with its tabs, one line of the stream, comments. */
declare(strict_types=1);

require_once __DIR__ . '/classroom.php';
require_once __DIR__ . '/ui.php';

if (!function_exists('cr_css')) {
    function cr_css(): string
    {
        return '<style>'
            . '.k-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,290px),1fr));gap:1rem;margin-bottom:1.5rem}'
            . '.k-card,a.k-card{position:relative;isolation:isolate;display:flex;flex-direction:column;min-height:140px;padding:1.125rem 1.25rem 1rem;border-radius:24px;overflow:hidden;color:#fff;text-decoration:none;background:linear-gradient(155deg,var(--ka),var(--kb))}'
            . 'a.k-card:hover{color:#fff;text-decoration:none;filter:brightness(1.06)}a.k-card:focus-visible{outline:3px solid var(--accent);outline-offset:3px}'
            . '.k-card .doodles{position:absolute;z-index:-1;left:-60px;right:auto;top:50%;height:120%;width:auto;transform:translateY(-50%);opacity:.14}.k-card:nth-child(3n+2) .doodles{left:-300px}.k-card:nth-child(3n) .doodles{left:-170px}'
            . '.k-card .k-name{margin:0;font-size:1.5rem;line-height:1.25;font-weight:700;letter-spacing:-.02em;color:#fff;overflow-wrap:anywhere}.k-card .k-who{font-size:1rem;color:#fff}'
            . '.k-line{display:flex;align-items:center;gap:.5rem;margin-top:auto;padding-top:.75rem;font-weight:600;font-size:.9375rem}.k-new{margin-left:auto;flex:none;padding:.125rem .75rem;border-radius:99px;background:rgba(255,255,255,.24);font-size:.8125rem}'
            . '.k0{--ka:#3767d8;--kb:#123a9c}.k1{--ka:#b2466c;--kb:#7a1c46}.k2{--ka:#157a5a;--kb:#0a4e3c}.k3{--ka:#7352d9;--kb:#40259c}.k4{--ka:#a85413;--kb:#743405}.k5{--ka:#0e7490;--kb:#0b4a5e}.k6{--ka:#a63d3d;--kb:#6d1f1f}.k7{--ka:#4d5b75;--kb:#28344b}'
            . '.cr{max-width:820px;margin:0 auto}.cr .k-card{margin-bottom:1rem}.cr-back{display:inline-flex;align-items:center;gap:.25rem;min-height:44px;font-weight:600}'
            . '.cr-seg{display:flex;margin:0 0 1rem;padding:4px;border-radius:14px;background:var(--surface-3)}.cr-seg a{flex:1;padding:.5rem;border-radius:11px;text-align:center;font-weight:600;font-size:.9375rem;color:var(--text-2);text-decoration:none}.cr-seg a.active{background:var(--surface);color:var(--text);box-shadow:0 1px 3px rgba(0,0,0,.14)}'
            . 'html[data-theme="dark"] .cr-seg{background:var(--surface)}html[data-theme="dark"] .cr-seg a.active{background:var(--surface-3)}'
            . '.cr-post{margin-bottom:.75rem;padding:1rem;border-radius:20px;background:var(--surface);border:1px solid var(--border)}.cr-post.is-gone{opacity:.75;border-style:dashed}'
            . '.cr-who{display:flex;align-items:center;gap:.75rem}.cr-who>span:nth-child(2){flex:1;min-width:0}.cr-who strong,.cr-work strong{display:block;line-height:1.35;overflow-wrap:anywhere}.cr-who small,.cr-work small{display:block;color:var(--text-2);font-size:.875rem}'
            . '.cr-av{flex:none;width:38px;height:38px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:600;font-size:.8125rem;background:var(--accent-subtle-2);color:var(--accent-text)}.cr-av.is-s{width:30px;height:30px;font-size:.6875rem}.cr-av.is-kid{background:var(--surface-3);color:var(--text-2)}'
            . '.cr-text{margin:.75rem 0 0;line-height:1.55;white-space:pre-line;overflow-wrap:anywhere}'
            . '.cr-foot{display:flex;flex-wrap:wrap;align-items:center;gap:.25rem 1.25rem;margin-top:.75rem;padding-top:.375rem;border-top:1px solid var(--border);font-size:.9375rem}.cr-foot>a,.cr-foot>span{display:inline-flex;align-items:center;gap:.4rem;min-height:40px}.cr-foot>a{font-weight:600}.cr-foot>span{color:var(--text-2)}'
            . 'a.cr-work,div.cr-work{display:flex;align-items:center;gap:.875rem;color:var(--text);text-decoration:none}.cr-work>span:nth-child(2){flex:1;min-width:0}.cr-work .row-ico{width:42px;height:42px;border-radius:12px;font-size:19px}.cr-work>.badge,.cr-work>.fe{flex:none}.cr-work+.cr-work{margin-top:1rem}'
            . '.cr-file{display:inline-flex;align-items:center;gap:.5rem;max-width:100%;min-height:44px;margin-top:.75rem;padding:.5rem .875rem;border-radius:12px;background:var(--surface-2);overflow-wrap:anywhere}'
            . '.cr-bar{display:block;height:6px;margin-top:.75rem;border-radius:9px;background:var(--surface-3);overflow:hidden}.cr-bar i{display:block;height:100%;border-radius:9px;background:var(--accent)}'
            . '.cr-ask{display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem;padding:.375rem .375rem .375rem 1rem;border-radius:20px;background:var(--surface);border:1px solid var(--border)}.cr-ask>a:first-child{flex:1;display:flex;align-items:center;gap:.75rem;min-height:44px;color:var(--text-2);text-decoration:none}'
            . '.cr-plus{width:44px;height:44px;display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:50%;background:none;color:var(--accent-text);font-size:24px}'
            . '.cr h2{margin:1.5rem 0 .625rem;font-size:1.0625rem}.cr-cm{display:flex;gap:.625rem;margin-top:.875rem}.cr-cm>div{flex:1;min-width:0;padding:.5rem .75rem;border-radius:4px 16px 16px;background:var(--surface-2);font-size:.9375rem;line-height:1.45;overflow-wrap:anywhere}.cr-cm p{margin:0;white-space:pre-line}.cr-cm small{color:var(--text-2)}.cr-cm.is-gone p{text-decoration:line-through}'
            . '.cr-cm form{flex:none}.cr-x{width:40px;height:40px;border:0;border-radius:50%;background:none;color:var(--text-2)}.cr-x:hover{background:var(--surface-2);color:var(--text)}'
            . '.cr-say{margin-top:1rem}.cr-say:first-child{margin-top:0}.cr-say textarea{border-radius:18px}.cr-say .btn{margin-top:.5rem}.cr-modal .rows>a{min-height:64px}'
            . '</style>';
    }

    /** One of eight colours, always the same for a subject's name. */
    function cr_colour(string $subject): string
    {
        $s = mb_strtolower($subject);
        foreach (['math' => 0, 'english' => 1, 'literature' => 1, 'science' => 2, 'biology' => 2, 'agric' => 2, 'computer' => 3, 'ict' => 3, 'digital' => 3, 'physics' => 5, 'chemistry' => 4, 'business' => 4, 'econom' => 4,
            'history' => 6, 'social' => 5, 'civic' => 6] as $word => $n) {
            if (strpos($s, $word) !== false) {
                return 'k' . $n;
            }
        }
        return 'k' . (crc32($s) % 8);
    }

    function cr_av(string $name, string $class = ''): string
    {
        return '<span class="cr-av' . ($class !== '' ? ' ' . $class : '') . '" aria-hidden="true">' . sp_h(ui_initials($name)) . '</span>';
    }

    /** A subject as a card. $line: [icon, text]. Without $href it is the banner of the page. */
    function cr_card(array $subject, string $who, array $line, string $href = '', int $new = 0): string
    {
        $in = ui_doodles() . ($href === '' ? '<h1 class="k-name">' . sp_h($subject['subject']) . '</h1>' : '<span class="k-name">' . sp_h($subject['subject']) . '</span>') . '<span class="k-who">' . sp_h($who) . '</span>'
            . '<span class="k-line">' . ($line ? '<i class="fe fe-' . $line[0] . '" aria-hidden="true"></i><span>' . sp_h($line[1]) . '</span>' : '') . ($new ? '<span class="k-new">' . ($new > 99 ? '99+' : $new) . ' new</span>' : '') . '</span>';
        $class = 'k-card ' . cr_colour($subject['subject']);
        return $href === '' ? '<div class="' . $class . '">' . $in . '</div>' : '<a class="' . $class . '" href="' . sp_h($href) . '">' . $in . '</a>';
    }

    function cr_teacher_names(array $subject): string
    {
        $t = array_values($subject['teachers']);
        return !$t ? $subject['class'] : ($t[0] . (count($t) > 1 ? ' and ' . (count($t) === 2 ? $t[1] : (count($t) - 1) . ' others') : ''));
    }

    /** The most pressing thing of a subject: [icon, text]. */
    function cr_pressing(array $items): array
    {
        foreach ($items as $i) {
            if ($i['live']) {
                return ['video', 'Online class on now'];
            }
        }
        $todo = array_filter($items, static fn($i) => $i['todo']);
        usort($todo, static fn($a, $b) => [$a['due'] !== null && $a['due'] < time(), $a['due'] ?? PHP_INT_MAX] <=> [$b['due'] !== null && $b['due'] < time(), $b['due'] ?? PHP_INT_MAX]); // late ones last
        $i = $todo[0] ?? null;
        if (!$i) {
            return ['check', 'Nothing due'];
        }
        if ($i['kind'] === 'test') {
            return ['edit-3', $i['due'] !== null ? 'Test closes ' . oc_when($i['due']) : 'A test is open'];
        }
        return ['clipboard', $i['due'] !== null && $i['due'] < time() ? 'Late homework' : 'Homework ' . lcfirst(asg_due($i['due'] === null ? null : date('Y-m-d', $i['due']))[0])];
    }

    /** $tabs: [key => label]. */
    function cr_tabs(array $tabs, string $now, string $url): string
    {
        $out = '<nav class="cr-seg" aria-label="Parts of this class">';
        foreach ($tabs as $k => $label) {
            $out .= '<a href="' . sp_h($url . ($k === 'stream' ? '' : '&tab=' . $k)) . '"' . ($k === $now ? ' class="active" aria-current="page"' : '') . '>' . $label . '</a>';
        }
        return $out . '</nav>';
    }

    function cr_work_html(array $i): string
    {
        $link = $i['href'] !== ''; // a teacher sees that a colleague gave something, without opening it
        return ($link ? '<a class="cr-work" href="' . sp_h($i['href']) . '"' . ($i['out'] ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' : '<div class="cr-work">') . '<span class="row-ico' . ($i['tone'] !== '' ? ' is-' . $i['tone'] : '') . '"><i class="fe fe-' . sp_h($i['icon']) . '" aria-hidden="true"></i></span>'
            . '<span><strong>' . sp_h($i['title']) . '</strong><small>' . sp_h($i['sub']) . '</small></span>'
            . ($i['badge'] ? '<span class="badge badge-' . $i['badge'][1] . '">' . sp_h($i['badge'][0]) . '</span>' : ($link ? '<i class="fe fe-chevron-right" aria-hidden="true"></i>' : '')) . ($link ? '</a>' : '</div>');
    }

    /** The words of a teacher, with web addresses made into links. */
    function cr_body(string $text): string
    {
$out = '';
        foreach ((array) preg_split('#(https?://[^\s<>"\']+[^\s<>"\'.,;:!?)\]])#iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $n => $part) {
            $part = sp_h($part);
            $out .= $n % 2 ? '<a href="' . $part . '" target="_blank" rel="noopener noreferrer">' . $part . '</a>' : $part;
        }
        return $out;
    }

    /** An announcement. $menu: ready-made HTML at its right. $foot: list of ready-made lines. */
    function cr_post_html(array $p, string $fileUrl, array $foot = [], string $menu = '', string $name = ''): string
    {
        return '<article class="cr-post' . ($p['deleted_at'] ? ' is-gone' : '') . '"><div class="cr-who">' . cr_av($p['author']) . '<span><strong>' . sp_h($name ?: $p['author']) . '</strong><small>' . sp_h(ucfirst(oc_when(strtotime($p['created_at'])))) . ($p['edited_at'] ? ' · changed' : '')
            . ($p['deleted_at'] ? ' · removed by ' . sp_h($p['deleted_by']) . ', only the office sees it' : '') . '</small></span>' . $menu . '</div><p class="cr-text">' . cr_body($p['body']) . '</p>'
            . ($p['file_path'] ? '<a class="cr-file" href="' . sp_h($fileUrl . (int) $p['id']) . '" target="_blank" rel="noopener"><i class="fe fe-paperclip" aria-hidden="true"></i>' . sp_h($p['file_name'] ?: 'Open the file') . '</a>' : '')
            . ($foot ? '<div class="cr-foot">' . implode('', $foot) . '</div>' : '') . '</article>';
    }

    /** The comments under one. $can($c): may this viewer remove it? $hidden: hidden form fields. */
    function cr_comments_html(array $list, callable $can, string $hidden): string
    {
        $out = '';
        foreach ($list as $c) {
            $gone = (bool) $c['deleted_at'];
            $out .= '<div class="cr-cm' . ($gone ? ' is-gone' : '') . '">' . cr_av($c['author'], 'is-s' . ($c['student_id'] ? ' is-kid' : '')) . '<div><strong>' . sp_h($c['author']) . '</strong> <small>' . ($c['staff_id'] ? 'Teacher · ' : '') . sp_h(oc_when(strtotime($c['created_at'])))
                . ($gone ? ' · removed by ' . sp_h($c['deleted_by']) : '') . '</small><p>' . sp_h($c['body']) . '</p></div>'
                . (!$gone && $can($c) ? '<form method="post" onsubmit="return confirm(\'Remove this comment?\')">' . $hidden . '<input type="hidden" name="do" value="uncomment"><input type="hidden" name="comment" value="' . (int) $c['id'] . '"><button class="cr-x" aria-label="Remove this comment"><i class="fe fe-trash-2" aria-hidden="true"></i></button></form>' : '') . '</div>';
        }
        return $out;
    }

    function cr_say_html(string $hidden, string $do, string $label, string $button, int $max, string $keep, string $draft = '', string $note = ''): string
    {
        require_once __DIR__ . '/keep-message.php';
        return '<form method="post" class="cr-say" autocomplete="off">' . $hidden . '<input type="hidden" name="do" value="' . $do . '"><label for="crSay">' . sp_h($label) . '</label>'
            . '<textarea class="form-control" id="crSay" name="body" rows="3" maxlength="' . $max . '" required data-keep="' . sp_h($keep) . '">' . sp_h($draft) . '</textarea>'
            . ($note !== '' ? '<small class="form-text text-muted">' . sp_h($note) . '</small>' : '') . '<button class="btn btn-primary" type="submit"><i class="fe fe-send mr-1" aria-hidden="true"></i>' . $button . '</button></form>' . keep_message();
    }

    /** The Classwork tab. */
    function cr_classwork_html(PDO $pdo, array $subject, array $items, bool $todo, string $empty): string
    {
        $card = static fn(array $list): string => '<div class="cr-post">' . implode('', array_map('cr_work_html', $list)) . '</div>';
        $out = '';
        $first = $todo ? array_values(array_filter($items, static fn($i) => $i['todo'])) : [];
        if ($first) {
            usort($first, static fn($a, $b) => ($a['due'] ?? PHP_INT_MAX) <=> ($b['due'] ?? PHP_INT_MAX));
            $out .= '<h2>To do</h2>' . $card($first);
            $keys = array_flip(array_column($first, 'key'));
            $items = array_filter($items, static fn($i) => !isset($keys[$i['key']]));
        }
        foreach (cr_weeks($pdo, $subject, $items) as $w) {
            $out .= '<h2>' . sp_h($w['title']) . '</h2>' . $card($w['items']);
        }
        return $out !== '' ? $out : '<section class="block">' . ui_empty('No classwork yet', $empty, 'folder') . '</section>';
    }

    /** "Show earlier" under a cut stream. */
    function cr_more_html(array $items, bool $all, string $url): string
    {
        return !$all && count($items) > CR_SHOWN ? '<p class="text-center"><a class="btn btn-secondary" href="' . sp_h($url) . '&amp;all=1">Show earlier</a></p>' : '';
    }
}
