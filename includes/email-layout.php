<?php
/**
 * School-branded email designs, used by every email the system sends.
 *
 * The school picks one of five designs, an accent colour and an optional
 * footer line in Settings > Email design. Every email gets the school's logo
 * (embedded in the email, so it shows even when remote images are blocked),
 * name, address and contact email.
 *
 * Two ways in:
 *   1. Senders that know what they are sending build it from parts:
 *        [$headers, $body] = email_build([
 *            'title' => 'Reset your password', 'greeting' => 'Dear Ada,',
 *            'text' => "Plain text, blank lines become paragraphs",   // or 'html' => trusted HTML
 *            'button' => ['label' => 'Choose a new password', 'url' => $link],
 *            'rows' => [['Email', $email], ['Password', $tmp]],      // a small details card
 *            'note' => 'If you did not ask for this, ignore this email.',
 *        ], $files);
 *        app_mail($to, $subject, $body, "From: ...\r\n" . $headers);
 *   2. Anything else that goes through app_mail() (older pages that write
 *      their own plain text or HTML) is wrapped automatically by
 *      email_auto_wrap(), so no email leaves unbranded.
 */

if (!function_exists('email_designs')) {
    /** key => [name, one-line description] */
    function email_designs(): array
    {
        return [
            'classic' => ['Classic', 'Logo and school name on top, a clean white card with a coloured top edge.'],
            'modern' => ['Modern', 'A gradient header in your colour with the logo in a circle and a floating card.'],
            'minimal' => ['Minimal', 'Plain and quiet: small logo, lots of white space, an outlined button.'],
            'bold' => ['Bold', 'A dark header band with a big headline and a strong full-width button.'],
            'friendly' => ['Friendly', 'Warm colours, rounded corners and a pill button. Good for parents.'],
        ];
    }

    /** Colour presets offered in Settings (any #rrggbb works). */
    function email_accents(): array
    {
        return ['#1b68ff' => 'Blue', '#0f9d58' => 'Green', '#7c3aed' => 'Purple', '#e11d48' => 'Red',
            '#ea580c' => 'Orange', '#0e7490' => 'Teal', '#b45309' => 'Gold', '#111827' => 'Black'];
    }

    function email_h($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    /** Add the settings columns if this database doesn't have them yet. */
    function email_settings_ensure(PDO $pdo): void
    {
        foreach (['email_design' => 'VARCHAR(20) NULL', 'email_accent' => 'VARCHAR(7) NULL', 'email_footer' => 'VARCHAR(300) NULL'] as $col => $def) {
            try {
                $st = $pdo->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'general_settings' AND COLUMN_NAME = ?");
                $st->execute([$col]);
                if (!$st->fetchColumn()) {
                    $pdo->exec("ALTER TABLE general_settings ADD COLUMN `$col` $def");
                }
            } catch (PDOException $e) {
                error_log('email_settings_ensure: ' . $e->getMessage());
            }
        }
    }

    /** '#abc' / 'abc' / '#aabbcc' -> '#aabbcc', or null. */
    function email_colour(?string $c): ?string
    {
        $c = ltrim(trim((string) $c), '#');
        if (preg_match('/^[0-9a-f]{3}$/i', $c)) {
            $c = $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2];
        }
        return preg_match('/^[0-9a-f]{6}$/i', $c) ? '#' . strtolower($c) : null;
    }

    /** Mix a colour with white (amount > 0) or black (amount < 0). */
    function email_shade(string $hex, float $amount): string
    {
        $hex = email_colour($hex) ?? '#1b68ff';
        $out = '#';
        foreach ([1, 3, 5] as $i) {
            $v = hexdec(substr($hex, $i, 2));
            $v = $amount >= 0 ? $v + (255 - $v) * $amount : $v * (1 + $amount);
            $out .= str_pad(dechex((int) round(max(0, min(255, $v)))), 2, '0', STR_PAD_LEFT);
        }
        return $out;
    }

    /** True when white text reads well on this colour. */
    function email_is_dark(string $hex): bool
    {
        $hex = email_colour($hex) ?? '#1b68ff';
        [$r, $g, $b] = [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
        return (0.299 * $r + 0.587 * $g + 0.114 * $b) < 170;
    }

    /**
     * School details for the email frame. $override (used by the Settings
     * preview) replaces design / accent / footer without saving them.
     */
    function email_brand(array $override = []): array
    {
        static $base = null;
        if ($base === null) {
            $S = $GLOBALS['SCH'] ?? null;
            if (!is_array($S) || !array_key_exists('email_design', $S)) {
                $S = null;
                try {
                    require_once __DIR__ . '/school-info.php';
                    $pdo = ($GLOBALS['pdo'] ?? null) instanceof PDO ? $GLOBALS['pdo'] : (function_exists('create_pdo') ? create_pdo() : null);
                    if ($pdo instanceof PDO) {
                        $S = school_info($pdo);
                    }
                } catch (Throwable $e) {
                    error_log('email_brand: ' . $e->getMessage());
                }
                if (!is_array($S)) {
                    require_once __DIR__ . '/school-info.php';
                    $S = school_info_defaults();
                }
            }
            $base = [
                'name' => (string) ($S['name'] ?? 'Our school'),
                'address' => (string) ($S['address'] ?? ''),
                'email' => (string) ($S['email'] ?? ''),
                'site_url' => rtrim((string) ($S['site_url'] ?? ''), '/'),
                'design' => (string) ($S['email_design'] ?? 'classic'),
                'accent' => (string) ($S['email_accent'] ?? '#1b68ff'),
                'footer' => (string) ($S['email_footer'] ?? ''),
            ];
        }
        $b = array_merge($base, array_filter($override, fn($v) => $v !== null));
        $b['design'] = isset(email_designs()[$b['design']]) ? $b['design'] : 'classic';
        $b['accent'] = email_colour($b['accent']) ?? '#1b68ff';
        $words = preg_split('/\s+/', trim(preg_replace('/[^\p{L}\p{N}\s]/u', '', $b['name']))) ?: [];
        $b['initials'] = mb_strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(array_filter($words), 0, 2)))) ?: 'S';
        return $b;
    }

    /** Small JPEG of the school logo for embedding (max 160 px), or null. */
    function email_logo_bytes(): ?string
    {
        static $bytes = false;
        if ($bytes !== false) {
            return $bytes;
        }
        $bytes = null;
        require_once __DIR__ . '/school-logo.php';
        $file = school_logo_path('super-admin');
        if (!is_file($file) || filesize($file) > 5 * 1024 * 1024) {
            return null;
        }
        $raw = (string) @file_get_contents($file);
        if ($raw === '') {
            return null;
        }
        if (function_exists('imagecreatefromstring') && ($src = @imagecreatefromstring($raw))) {
            $w = imagesx($src);
            $h = imagesy($src);
            $scale = min(1, 160 / max($w, $h));
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            ob_start();
            imagejpeg($dst, null, 88);
            $bytes = (string) ob_get_clean();
            imagedestroy($src);
            imagedestroy($dst);
        } else {
            $bytes = strlen($raw) <= 200 * 1024 ? $raw : null;
        }
        return $bytes ?: null;
    }

    /** Plain text -> safe HTML paragraphs with clickable links. */
    function email_text_html(string $text, string $linkColour): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if ($text === '') {
            return '';
        }
        $out = '';
        foreach (preg_split('/\n\s*\n/', $text) as $para) {
            $html = nl2br(email_h(trim($para)), false);
            $html = preg_replace_callback('~\bhttps?://[^\s<>"\']+[^\s<>"\'.,;:!?)]~i', fn($m) => '<a href="' . $m[0] . '" style="color:'
                . $linkColour . ';text-decoration:underline;word-break:break-all">' . $m[0] . '</a>', $html);
            $out .= '<p style="margin:0 0 16px">' . $html . '</p>';
        }
        return $out;
    }

    /** Plain-text version of the parts (the text/plain alternative). */
    function email_plain(array $p, array $brand): string
    {
        $lines = [];
        if (!empty($p['title'])) {
            $lines[] = (string) $p['title'];
            $lines[] = str_repeat('=', min(60, mb_strlen((string) $p['title'])));
            $lines[] = '';
        }
        if (!empty($p['greeting'])) {
            $lines[] = (string) $p['greeting'];
            $lines[] = '';
        }
        if (isset($p['text']) && trim((string) $p['text']) !== '') {
            $lines[] = trim((string) $p['text']);
            $lines[] = '';
        } elseif (!empty($p['html'])) {
            $lines[] = email_html_to_text((string) $p['html']);
            $lines[] = '';
        }
        foreach ($p['rows'] ?? [] as $r) {
            $lines[] = $r[0] . ': ' . $r[1];
        }
        if (!empty($p['rows'])) {
            $lines[] = '';
        }
        if (!empty($p['button']['url'])) {
            $lines[] = ($p['button']['label'] ?? 'Open') . ': ' . $p['button']['url'];
            $lines[] = '';
        }
        if (!empty($p['note'])) {
            $lines[] = (string) $p['note'];
            $lines[] = '';
        }
        if (!empty($p['signoff'])) {
            $lines[] = (string) $p['signoff'];
            $lines[] = '';
        }
        $lines[] = '--';
        $lines[] = $brand['name'];
        foreach (['address', 'email'] as $k) {
            if ($brand[$k] !== '') {
                $lines[] = $brand[$k];
            }
        }
        if ($brand['footer'] !== '') {
            $lines[] = $brand['footer'];
        }
        return implode("\n", $lines) . "\n";
    }

    function email_html_to_text(string $html): string
    {
        $html = preg_replace('~<(script|style|head)\b.*?</\1>~is', '', $html);
        $html = preg_replace('~<br\s*/?>~i', "\n", $html);
        $html = preg_replace('~</(p|div|h[1-6]|tr|li|table)>~i', "\n\n", $html);
        $html = preg_replace('~</t[dh]>~i', '  ', $html);
        $html = preg_replace_callback('~<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>~is', function ($m) {
            $label = trim(strip_tags($m[2]));
            return $label === $m[1] || $label === '' ? $m[1] : "$label ({$m[1]})";
        }, $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text);
        $text = preg_replace("/ *\n */", "\n", $text);
        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    /**
     * The HTML email. $logoSrc is the image address for the logo ('cid:...'
     * when sending, a data: URL for previews, '' for the initials badge).
     */
    function email_render(array $p, array $brand, string $logoSrc = ''): string
    {
        $d = $brand['design'];
        $a = $brand['accent'];
        $onA = email_is_dark($a) ? '#ffffff' : '#111827';
        $font = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
        $t = [ // per-design tokens
            'classic' => ['bg' => '#f3f4f6', 'card' => '#ffffff', 'text' => '#374151', 'head' => '#111827', 'muted' => '#6b7280', 'radius' => 8, 'btnRadius' => 6, 'box' => '#f9fafb', 'line' => '#e5e7eb'],
            'modern' => ['bg' => '#eef2f7', 'card' => '#ffffff', 'text' => '#334155', 'head' => '#0f172a', 'muted' => '#64748b', 'radius' => 14, 'btnRadius' => 10, 'box' => email_shade($a, 0.92), 'line' => '#e2e8f0'],
            'minimal' => ['bg' => '#ffffff', 'card' => '#ffffff', 'text' => '#3f3f46', 'head' => '#18181b', 'muted' => '#71717a', 'radius' => 0, 'btnRadius' => 4, 'box' => '#fafafa', 'line' => '#e4e4e7'],
            'bold' => ['bg' => '#e5e7eb', 'card' => '#ffffff', 'text' => '#1f2937', 'head' => '#111827', 'muted' => '#6b7280', 'radius' => 4, 'btnRadius' => 4, 'box' => '#f3f4f6', 'line' => '#d1d5db'],
            'friendly' => ['bg' => '#fff7ed', 'card' => '#ffffff', 'text' => '#44403c', 'head' => '#292524', 'muted' => '#78716c', 'radius' => 22, 'btnRadius' => 999, 'box' => email_shade($a, 0.9), 'line' => '#fde7d2'],
        ][$d];
        $h = 'email_h';
        $title = trim((string) ($p['title'] ?? ''));
        $school = $brand['name'];

        // Logo: the image, or a round badge with the school's initials.
        $logo = function (int $size, bool $round, string $ring = '') use ($logoSrc, $brand, $a, $onA, $h, $font): string {
            $r = $round ? 'border-radius:50%;' : 'border-radius:8px;';
            $ringCss = $ring !== '' ? "border:3px solid $ring;" : '';
            if ($logoSrc !== '') {
                return '<img src="' . $h($logoSrc) . '" width="' . $size . '" height="' . $size . '" alt="' . $h($brand['name'])
                    . '" style="display:block;width:' . $size . 'px;height:' . $size . 'px;' . $r . $ringCss . 'background:#ffffff;object-fit:contain;border-style:solid;outline:none;text-decoration:none">';
            }
            return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate"><tr><td width="' . $size . '" height="' . $size
                . '" align="center" valign="middle" bgcolor="' . $a . '" style="width:' . $size . 'px;height:' . $size . 'px;' . $r . $ringCss
                . 'background:' . $a . ';color:' . $onA . ';font-family:' . $font . ';font-size:' . (int) round($size * 0.38) . 'px;font-weight:700;letter-spacing:1px">'
                . $h($brand['initials']) . '</td></tr></table>';
        };

        // Body pieces shared by all designs.
        $body = '';
        if (!empty($p['greeting'])) {
            $gSize = $d === 'friendly' ? 20 : 16;
            $body .= '<p style="margin:0 0 16px;font-size:' . $gSize . 'px;font-weight:' . ($d === 'friendly' ? '700' : '600') . ';color:' . $t['head'] . '">' . $h($p['greeting']) . '</p>';
        }
        if (isset($p['text']) && trim((string) $p['text']) !== '') {
            $body .= email_text_html((string) $p['text'], $a);
        } elseif (!empty($p['html'])) {
            $body .= '<div class="rinda-html">' . $p['html'] . '</div>';
        }
        if (!empty($p['rows'])) {
            $rows = '';
            foreach ($p['rows'] as $i => $r) {
                $border = $i ? 'border-top:1px solid ' . $t['line'] . ';' : '';
                $rows .= '<tr><td style="' . $border . 'padding:10px 14px;font-size:13px;color:' . $t['muted'] . ';white-space:nowrap;vertical-align:top">' . $h($r[0]) . '</td>'
                    . '<td style="' . $border . 'padding:10px 14px;font-size:14px;color:' . $t['head'] . ';font-weight:600;word-break:break-word">' . $h($r[1]) . '</td></tr>';
            }
            $boxBorder = $d === 'friendly' || $d === 'modern' ? 'none' : '1px solid ' . $t['line'];
            $accentEdge = $d === 'bold' ? 'border-left:4px solid ' . $a . ';' : '';
            $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 20px;border-collapse:separate;background:'
                . $t['box'] . ';border:' . $boxBorder . ';' . $accentEdge . 'border-radius:' . min(12, $t['radius']) . 'px">' . $rows . '</table>';
        }
        if (!empty($p['button']['url'])) {
            $url = (string) $p['button']['url'];
            $label = (string) ($p['button']['label'] ?? 'Open');
            $btnBg = $d === 'minimal' ? '#ffffff' : $a;
            $btnFg = $d === 'minimal' ? $a : $onA;
            $btnBorder = $d === 'minimal' ? '2px solid ' . $a : '0';
            $full = $d === 'bold';
            $text = $d === 'bold' ? mb_strtoupper($label) : $label;
            $body .= '<table role="presentation" ' . ($full ? 'width="100%" ' : '') . 'cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px' . ($d === 'friendly' || $d === 'modern' || $d === 'classic' ? ';margin-left:auto;margin-right:auto' : '') . '"><tr>'
                . '<td align="center" bgcolor="' . $btnBg . '" style="border-radius:' . $t['btnRadius'] . 'px;background:' . $btnBg . ';border:' . $btnBorder . '">'
                . '<a href="' . $h($url) . '" target="_blank" style="display:' . ($full ? 'block' : 'inline-block') . ';padding:' . ($d === 'friendly' ? '14px 34px' : '13px 28px')
                . ';font-family:' . $font . ';font-size:15px;font-weight:700;' . ($d === 'bold' ? 'letter-spacing:1px;' : '') . 'color:' . $btnFg . ';text-decoration:none;border-radius:' . $t['btnRadius'] . 'px">'
                . $h($text) . '</a></td></tr></table>'
                . '<p style="margin:0 0 20px;font-size:12px;line-height:18px;color:' . $t['muted'] . ($d === 'minimal' || $d === 'bold' ? '' : ';text-align:center') . '">Button not working? Copy this link into your browser:<br>'
                . '<a href="' . $h($url) . '" style="color:' . $a . ';word-break:break-all">' . $h($url) . '</a></p>';
        }
        if (!empty($p['note'])) {
            $body .= '<p style="margin:0 0 16px;font-size:13px;line-height:20px;color:' . $t['muted'] . '">' . nl2br($h($p['note']), false) . '</p>';
        }
        if (!empty($p['signoff'])) {
            $body .= '<p style="margin:8px 0 0">' . nl2br($h($p['signoff']), false) . '</p>';
        }

        // Footer
        $contact = [];
        if ($brand['address'] !== '') {
            $contact[] = $h($brand['address']);
        }
        if ($brand['email'] !== '') {
            $contact[] = '<a href="mailto:' . $h($brand['email']) . '" style="color:' . ($d === 'bold' ? '#e5e7eb' : $t['muted']) . ';text-decoration:underline">' . $h($brand['email']) . '</a>';
        }
        if ($brand['site_url'] !== '' && preg_match('~^https?://~', $brand['site_url'])) {
            $contact[] = '<a href="' . $h($brand['site_url']) . '" style="color:' . ($d === 'bold' ? '#e5e7eb' : $t['muted']) . ';text-decoration:underline">'
                . $h(preg_replace('~^https?://(www\.)?~', '', $brand['site_url'])) . '</a>';
        }
        $footColour = $d === 'bold' ? '#9ca3af' : $t['muted'];
        $footer = '<p style="margin:0 0 6px;font-size:13px;font-weight:700;color:' . ($d === 'bold' ? '#ffffff' : $t['head']) . '">' . $h($school) . '</p>'
            . ($contact ? '<p style="margin:0 0 6px;font-size:12px;line-height:18px;color:' . $footColour . '">' . implode(' &nbsp;&middot;&nbsp; ', $contact) . '</p>' : '')
            . ($brand['footer'] !== '' ? '<p style="margin:8px 0 0;font-size:12px;line-height:18px;color:' . $footColour . '">' . nl2br($h($brand['footer']), false) . '</p>' : '')
            . ($d === 'friendly' ? '<p style="margin:10px 0 0;font-size:12px;color:' . $footColour . '">Sent with care from all of us at ' . $h($school) . '</p>' : '');

        $titleHtml = fn(int $size, string $colour, string $align = 'left') => $title === '' ? '' :
            '<h1 style="margin:0 0 18px;font-family:' . $font . ';font-size:' . $size . 'px;line-height:' . (int) round($size * 1.25) . 'px;font-weight:800;color:' . $colour . ';text-align:' . $align . '">' . $h($title) . '</h1>';

        // Design frames
        $pad = 'padding:32px 36px';
        switch ($d) {
            case 'modern':
                $dark = email_shade($a, -0.35);
                $frame = '<tr><td align="center" bgcolor="' . $a . '" style="background:' . $a . ';background-image:linear-gradient(135deg,' . $a . ' 0%,' . $dark . ' 100%);padding:36px 24px 76px;border-radius:16px 16px 0 0">'
                    . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center"><tr><td align="center">' . $logo(68, true, '#ffffff') . '</td></tr></table>'
                    . '<p style="margin:14px 0 0;font-size:18px;font-weight:700;color:' . $onA . ';letter-spacing:.3px">' . $h($school) . '</p></td></tr>'
                    . '<tr><td style="padding:0 16px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:-52px;background:#ffffff;border-radius:' . $t['radius'] . 'px;box-shadow:0 10px 30px rgba(15,23,42,.10)">'
                    . '<tr><td class="rinda-pad" style="' . $pad . '">' . $titleHtml(24, $t['head'], 'center') . $body . '</td></tr></table></td></tr>'
                    . '<tr><td align="center" style="padding:24px 24px 8px">' . $footer . '</td></tr>';
                break;
            case 'minimal':
                $frame = '<tr><td style="padding:28px 36px 0" class="rinda-pad"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>'
                    . '<td valign="middle">' . $logo(40, false) . '</td><td valign="middle" style="padding-left:12px;font-size:15px;font-weight:600;color:' . $t['head'] . '">' . $h($school) . '</td></tr></table>'
                    . '<div style="height:1px;line-height:1px;background:' . $t['line'] . ';margin:22px 0 28px">&nbsp;</div></td></tr>'
                    . '<tr><td class="rinda-pad" style="padding:0 36px 8px">' . $titleHtml(22, $t['head']) . $body . '</td></tr>'
                    . '<tr><td class="rinda-pad" style="padding:8px 36px 28px"><div style="height:1px;line-height:1px;background:' . $t['line'] . ';margin:0 0 20px">&nbsp;</div>' . $footer . '</td></tr>';
                break;
            case 'bold':
                $frame = '<tr><td bgcolor="#111827" style="background:#111827;padding:28px 36px 32px;border-radius:4px 4px 0 0" class="rinda-pad">'
                    . '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td valign="middle">' . $logo(44, true) . '</td>'
                    . '<td valign="middle" style="padding-left:12px;font-size:13px;font-weight:700;letter-spacing:2px;color:#d1d5db;text-transform:uppercase">' . $h($school) . '</td></tr></table>'
                    . ($title !== '' ? '<h1 style="margin:26px 0 0;font-size:30px;line-height:36px;font-weight:900;color:#ffffff">' . $h($title) . '</h1>' : '')
                    . '</td></tr><tr><td height="6" bgcolor="' . $a . '" style="height:6px;line-height:6px;font-size:0;background:' . $a . '">&nbsp;</td></tr>'
                    . '<tr><td bgcolor="#ffffff" class="rinda-pad" style="background:#ffffff;' . $pad . '">' . $body . '</td></tr>'
                    . '<tr><td bgcolor="#111827" class="rinda-pad" style="background:#111827;padding:24px 36px;border-radius:0 0 4px 4px">' . $footer . '</td></tr>';
                break;
            case 'friendly':
                $frame = '<tr><td align="center" style="padding:8px 0 18px">' . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center"><tr><td align="center">'
                    . $logo(76, true, email_shade($a, 0.75)) . '</td></tr></table>'
                    . '<p style="margin:12px 0 0;font-size:16px;font-weight:700;color:' . $t['head'] . '">' . $h($school) . '</p></td></tr>'
                    . '<tr><td bgcolor="#ffffff" style="background:#ffffff;border-radius:' . $t['radius'] . 'px;border:1px solid ' . $t['line'] . ';overflow:hidden">'
                    . '<div style="height:8px;line-height:8px;font-size:0;background:' . $a . ';background-image:linear-gradient(90deg,' . $a . ',' . email_shade($a, 0.45) . ')">&nbsp;</div>'
                    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="rinda-pad" style="' . $pad . '">'
                    . $titleHtml(24, $t['head'], 'center') . $body . '</td></tr></table></td></tr>'
                    . '<tr><td align="center" style="padding:22px 24px 8px">' . $footer . '</td></tr>';
                break;
            default: // classic
                $frame = '<tr><td align="center" style="padding:4px 0 22px"><table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center"><tr><td align="center">'
                    . $logo(60, false) . '</td></tr></table>'
                    . '<p style="margin:12px 0 0;font-size:17px;font-weight:700;color:' . $t['head'] . '">' . $h($school) . '</p></td></tr>'
                    . '<tr><td bgcolor="#ffffff" style="background:#ffffff;border-top:4px solid ' . $a . ';border-radius:' . $t['radius'] . 'px;box-shadow:0 1px 3px rgba(0,0,0,.08)">'
                    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="rinda-pad" style="' . $pad . '">'
                    . $titleHtml(22, $t['head']) . $body . '</td></tr></table></td></tr>'
                    . '<tr><td align="center" style="padding:22px 24px 8px">' . $footer . '</td></tr>';
        }

        $pre = trim((string) ($p['preheader'] ?? ''));
        if ($pre === '') {
            $src = isset($p['text']) && trim((string) $p['text']) !== '' ? (string) $p['text'] : email_html_to_text((string) ($p['html'] ?? ''));
            $pre = mb_substr(trim(preg_replace('/\s+/', ' ', $src)), 0, 110);
        }
        $outerPad = $d === 'minimal' ? '0' : '28px 12px';
        return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="x-apple-disable-message-reformatting"><meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light">'
            . '<title>' . $h($title !== '' ? $title : $school) . '</title><style>'
            . 'body{margin:0;padding:0;-webkit-text-size-adjust:100%}table{border-collapse:collapse}img{border:0;-ms-interpolation-mode:bicubic}'
            . '.rinda-html table{border-collapse:collapse;margin:0 0 16px;max-width:100%}.rinda-html td,.rinda-html th{border:1px solid ' . $t['line'] . ';padding:8px 10px;text-align:left;font-size:14px}'
            . '.rinda-html th{background:' . $t['box'] . '}.rinda-html p{margin:0 0 16px}.rinda-html a{color:' . $a . '}.rinda-html h1,.rinda-html h2,.rinda-html h3{color:' . $t['head'] . ';margin:0 0 12px}'
            . '@media only screen and (max-width:620px){.rinda-wrap{width:100%!important}.rinda-pad{padding-left:20px!important;padding-right:20px!important}}'
            . '</style></head><body style="margin:0;padding:0;background:' . $t['bg'] . '">'
            . '<!--rinda-email:' . $d . '-->'
            . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;font-size:1px;line-height:1px">' . $h($pre) . str_repeat('&#8204;&nbsp;', 30) . '</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . $t['bg'] . '" style="background:' . $t['bg'] . '"><tr><td align="center" style="padding:' . $outerPad . '">'
            . '<table role="presentation" class="rinda-wrap" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;font-family:' . $font . ';font-size:15px;line-height:24px;color:' . $t['text'] . '">'
            . $frame
            . '</table></td></tr></table></body></html>';
    }

    /**
     * A ready-to-send email: [extra headers, body]. Headers carry the MIME
     * type and X-Rinda-Email (so app_mail doesn't wrap it again); add From /
     * Reply-To yourself. $files: [['path' => ..., 'name' => ..., 'mime' => ...]].
     */
    function email_build(array $parts, array $files = [], array $override = []): array
    {
        $brand = email_brand($override);
        $logo = email_logo_bytes();
        $cid = 'school-logo-' . bin2hex(random_bytes(4)) . '@rinda';
        $html = email_render($parts, $brand, $logo ? 'cid:' . $cid : '');
        $text = email_plain($parts, $brand);
        $enc = fn(string $s) => rtrim(chunk_split(base64_encode($s), 76, "\n"));
        $bnd = fn(string $k) => 'rinda-' . $k . '-' . bin2hex(random_bytes(8));

        $alt = $bnd('alt');
        $body = "--$alt\nContent-Type: text/plain; charset=UTF-8\nContent-Transfer-Encoding: base64\n\n" . $enc($text) . "\n"
            . "--$alt\nContent-Type: text/html; charset=UTF-8\nContent-Transfer-Encoding: base64\n\n" . $enc($html) . "\n--$alt--\n";
        $type = "multipart/alternative; boundary=\"$alt\"";

        if ($logo) {
            $rel = $bnd('rel');
            $body = "--$rel\nContent-Type: $type\n\n" . $body
                . "--$rel\nContent-Type: image/jpeg; name=\"logo.jpg\"\nContent-Transfer-Encoding: base64\nContent-ID: <$cid>\nContent-Disposition: inline; filename=\"logo.jpg\"\n\n"
                . $enc($logo) . "\n--$rel--\n";
            $type = "multipart/related; type=\"multipart/alternative\"; boundary=\"$rel\"";
        }

        $attached = 0;
        $mixed = $bnd('mix');
        $extra = '';
        foreach ($files as $f) {
            $path = (string) ($f['path'] ?? '');
            if ($path === '' || !is_file($path)) {
                continue;
            }
            $fn = str_replace(['"', "\r", "\n", '\\'], '', (string) ($f['name'] ?? basename($path))) ?: 'file';
            $mime = preg_match('~^[\w.+-]+/[\w.+-]+$~', (string) ($f['mime'] ?? '')) ? $f['mime'] : 'application/octet-stream';
            $extra .= "--$mixed\nContent-Type: $mime; name=\"$fn\"\nContent-Transfer-Encoding: base64\nContent-Disposition: attachment; filename=\"$fn\"\n\n"
                . $enc((string) file_get_contents($path)) . "\n";
            $attached++;
        }
        if ($attached) {
            $body = "--$mixed\nContent-Type: $type\n\n" . $body . $extra . "--$mixed--\n";
            $type = "multipart/mixed; boundary=\"$mixed\"";
        }
        $headers = "MIME-Version: 1.0\r\nContent-Type: $type\r\nX-Rinda-Email: " . $brand['design'] . "\r\n";
        return [$headers, str_replace("\n", "\r\n", $body)];
    }

    /** Header lines (string or array, as mail() takes them) -> list of "Name: value". */
    function email_header_lines($headers): array
    {
        if (is_array($headers)) {
            $lines = [];
            foreach ($headers as $k => $v) {
                $lines[] = is_int($k) ? (string) $v : "$k: $v";
            }
            return $lines;
        }
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) $headers) as $line) {
            if ($line === '') {
                continue;
            }
            if (($line[0] === ' ' || $line[0] === "\t") && $out) {
                $out[count($out) - 1] .= ' ' . trim($line); // folded header
            } else {
                $out[] = $line;
            }
        }
        return $out;
    }

    /** '=?UTF-8?B?...?=' -> text. */
    function email_decode_subject(string $s): string
    {
        if (str_contains($s, '=?') && function_exists('iconv_mime_decode')) {
            $d = @iconv_mime_decode($s, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
            if (is_string($d) && $d !== '') {
                return $d;
            }
        }
        return $s;
    }

    /** Pick a button label from a link. */
    function email_link_label(string $url): string
    {
        $u = strtolower($url);
        return match (true) {
            str_contains($u, 'reset') || str_contains($u, 'token=') => 'Reset password',
            str_contains($u, 'login') || str_contains($u, 'signin') => 'Sign in',
            str_contains($u, 'invoice') || str_contains($u, 'pay') => 'View and pay',
            str_contains($u, 'application') => 'View application',
            default => 'Open link',
        };
    }

    /** A plain-text email -> parts (greeting, paragraphs, the one stand-alone link as a button). */
    function email_parts_from_text(string $subject, string $text, string $school): array
    {
        $lines = explode("\n", trim(str_replace(["\r\n", "\r"], "\n", $text)));
        $p = ['title' => $subject];
        if ($lines && preg_match('/^(dear|hello|hi|good (morning|afternoon|day))\b.{0,80}[,!]?$/i', trim($lines[0]))) {
            $p['greeting'] = trim(array_shift($lines));
        }
        // Closing lines: drop a trailing school name; keep "Regards, X" as the sign-off.
        while ($lines && trim(end($lines)) === '') {
            array_pop($lines);
        }
        if ($lines && strcasecmp(trim(end($lines)), trim($school)) === 0) {
            array_pop($lines);
            while ($lines && trim(end($lines)) === '') {
                array_pop($lines);
            }
        }
        $n = count($lines);
        if ($n >= 2 && preg_match('/^(kind |best |warm )?regards,?$|^(yours )?sincerely,?$|^thank you,?$|^thanks,?$/i', trim($lines[$n - 2]))) {
            $p['signoff'] = trim($lines[$n - 2]) . "\n" . trim($lines[$n - 1]);
            array_splice($lines, $n - 2);
        } elseif ($n >= 1 && preg_match('/^(kind |best |warm )?regards,?$|^(yours )?sincerely,?$/i', trim($lines[$n - 1]))) {
            $p['signoff'] = trim($lines[$n - 1]);
            array_pop($lines);
        }
        // A link alone on its line becomes the button (only when there's exactly one).
        $alone = [];
        foreach ($lines as $i => $l) {
            if (preg_match('~^\s*(https?://\S+)\s*$~i', $l, $m)) {
                $alone[$i] = $m[1];
            }
        }
        if (count($alone) === 1) {
            $i = array_key_first($alone);
            $p['button'] = ['label' => email_link_label($alone[$i]), 'url' => $alone[$i]];
            $lines[$i] = '';
        }
        $p['text'] = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
        return $p;
    }

    /** An HTML email written by an older page -> parts (its heading becomes the title, its own frame is dropped). */
    function email_parts_from_html(string $subject, string $html): array
    {
        $p = ['title' => $subject];
        if (!class_exists('DOMDocument')) {
            $p['html'] = preg_replace('~<(script|style|head)\b.*?</\1>~is', '', $html);
            return $p;
        }
        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?>' . (stripos($html, '<body') === false ? '<html><body>' . $html . '</body></html>' : $html), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xp = new DOMXPath($doc);
        foreach ($xp->query('//script|//style|//head') as $n) {
            $n->parentNode?->removeChild($n);
        }
        $cls = fn(string $c) => '//*[contains(concat(" ", normalize-space(@class), " "), " ' . $c . ' ")]';
        // The old footer often holds the sign-off ("Yours faithfully, ... Head of School"): keep its text, drop its box.
        $signoff = '';
        foreach ($xp->query($cls('footer')) as $n) {
            foreach ($n->childNodes as $c) {
                $signoff .= $doc->saveHTML($c);
            }
            $n->parentNode?->removeChild($n);
        }
        $head = $xp->query($cls('header') . '//h1|' . $cls('header') . '//h2')->item(0)
            ?? $xp->query('//body//h1|//body//h2')->item(0);
        if ($head) {
            $t = trim($head->textContent);
            if ($t !== '') {
                $p['title'] = $t;
            }
            // Drop the heading (and an otherwise empty .header) so it isn't shown twice.
            $parent = $head->parentNode;
            $parent?->removeChild($head);
            foreach ($xp->query($cls('header')) as $hd) {
                if (trim($hd->textContent) === '' && !$xp->query('.//img', $hd)->length) {
                    $hd->parentNode?->removeChild($hd);
                }
            }
        }
        $root = $xp->query($cls('content'))->item(0) ?? $xp->query($cls('container'))->item(0) ?? $doc->getElementsByTagName('body')->item(0);
        $inner = '';
        if ($root) {
            foreach ($root->childNodes as $c) {
                $inner .= $doc->saveHTML($c);
            }
        }
        // Strip page-level styling (backgrounds, widths) from the old frame; keep the content's own markup.
        $inner = preg_replace('~\s(bgcolor|background)="[^"]*"~i', '', $inner);
        if (trim(strip_tags($signoff)) !== '') {
            $inner .= '<div style="margin-top:24px">' . preg_replace('~\s(bgcolor|background)="[^"]*"~i', '', $signoff) . '</div>';
        }
        $p['html'] = trim($inner);
        return $p;
    }

    /**
     * Used by app_mail(): give any not-yet-designed email the school's design.
     * Returns [message, headers]; leaves multipart or already-designed emails alone.
     */
    function email_auto_wrap(string $subject, string $message, $headers): array
    {
        $lines = email_header_lines($headers);
        $isHtml = false;
        $kept = [];
        foreach ($lines as $l) {
            if (!str_contains($l, ':')) {
                continue;
            }
            [$name, $value] = array_map('trim', explode(':', $l, 2));
            $ln = strtolower($name);
            if ($ln === 'x-rinda-email' || ($ln === 'content-type' && stripos($value, 'multipart/') === 0)) {
                return [$message, $headers];
            }
            if ($ln === 'content-transfer-encoding' && !in_array(strtolower($value), ['7bit', '8bit', 'quoted-printable', 'base64'], true)) {
                return [$message, $headers];
            }
            if ($ln === 'content-transfer-encoding') {
                if (strtolower($value) === 'base64') {
                    $message = (string) base64_decode($message);
                } elseif (strtolower($value) === 'quoted-printable') {
                    $message = quoted_printable_decode($message);
                }
                continue;
            }
            if ($ln === 'content-type') {
                $isHtml = stripos($value, 'text/html') === 0;
                continue;
            }
            if ($ln === 'mime-version') {
                continue;
            }
            $kept[] = $l;
        }
        if (!$isHtml && preg_match('~<(html|body|p|br|div|table|h[1-6])\b~i', $message)) {
            $isHtml = true;
        }
        try {
            $brand = email_brand();
            $title = email_decode_subject($subject);
            $parts = $isHtml ? email_parts_from_html($title, $message) : email_parts_from_text($title, $message, $brand['name']);
            [$h, $body] = email_build($parts);
        } catch (Throwable $e) {
            error_log('email_auto_wrap: ' . $e->getMessage());
            return [$message, $headers];
        }
        return [$body, implode("\r\n", array_merge($kept, array_filter(explode("\r\n", $h)))) . "\r\n"];
    }

    /** Sample content for the Settings previews and the test email. */
    function email_sample_parts(string $which = 'message'): array
    {
        $b = email_brand();
        return match ($which) {
            'reset' => ['title' => 'Reset your password', 'greeting' => 'Dear Amina,',
                'text' => 'Someone asked to reset the password for your ' . $b['name'] . " account.\n\nTo choose a new password, use the button below within the next hour.",
                'button' => ['label' => 'Choose a new password', 'url' => ($b['site_url'] ?: 'https://example.com') . '/reset-password.php?token=example'],
                'note' => 'If you did not ask for this, you can ignore this email. Your password has not changed.'],
            'staff' => ['title' => 'Welcome to the staff portal', 'greeting' => 'Dear Mr. Okafor,',
                'text' => 'An account has been created for you on the ' . $b['name'] . ' staff portal.',
                'rows' => [['Email', 'teacher@example.com'], ['Temporary password', 'Sun-Lake-42']],
                'button' => ['label' => 'Sign in to the staff portal', 'url' => ($b['site_url'] ?: 'https://example.com') . '/staffs/login.php'],
                'note' => 'You will be asked to choose your own password when you sign in.'],
            default => ['title' => 'Mid-term break', 'greeting' => 'Dear Parent,',
                'text' => "School closes for the mid-term break on Friday at 12 noon. Classes resume on Monday, 3 November.\n\nPlease make sure your child takes home all books and uniforms.",
                'button' => ['label' => 'Open the parent portal', 'url' => ($b['site_url'] ?: 'https://example.com') . '/parent/'],
                'signoff' => "Warm regards,\nThe School Office"],
        };
    }
}
