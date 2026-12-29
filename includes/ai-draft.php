<?php
/**
 * AI drafting of lesson notes.
 *
 * The school chooses the AI service in Settings > AI drafting (stored in the
 * app_settings table). The keys for each service live only in the server's
 * .env file, never in the database or in the code:
 *   Claude (Anthropic):     ANTHROPIC_API_KEY
 *   OpenAI:                 OPENAI_API_KEY
 *   Cloudflare Workers AI:  CLOUDFLARE_ACCOUNT_ID and CLOUDFLARE_API_TOKEN
 *
 * Calls are plain HTTPS with PHP's cURL, as this project has no Composer.
 * A draft only fills the form; nothing is saved until the teacher saves.
 */

require_once __DIR__ . '/table-make.php';

if (!function_exists('ai_providers')) {

    function ai_providers(): array
    {
        return [
            'anthropic' => ['name' => 'Claude (Anthropic)', 'keys' => ['ANTHROPIC_API_KEY'], 'model' => 'claude-opus-5-5',
                'help' => 'Get a key at console.anthropic.com (API keys).'],
            'openai' => ['name' => 'OpenAI', 'keys' => ['OPENAI_API_KEY'], 'model' => 'gpt-4o-mini',
                'help' => 'Get a key at platform.openai.com (API keys).'],
            'cloudflare' => ['name' => 'Cloudflare Workers AI', 'keys' => ['CLOUDFLARE_ACCOUNT_ID', 'CLOUDFLARE_API_TOKEN'], 'model' => '@cf/meta/llama-3.1-8b-instruct',
                'help' => 'Account ID and an API token with Workers AI permission, from dash.cloudflare.com.'],
        ];
    }

    /** Value from the server .env (loaded by includes/config.php). Never shown to anyone. */
    function ai_env(string $k): string
    {
        static $env = null;
        $env ??= $GLOBALS['_ENV_CONFIG'] ?? (function_exists('load_env') ? load_env(__DIR__ . '/../.env') : []);
        $v = $env[$k] ?? getenv($k);
        $v = trim((string) ($v ?: ''));
        // The example file ships placeholders like "your_openai_api_key".
        return preg_match('/^your_/i', $v) ? '' : $v;
    }

    function ai_ensure(PDO $pdo): void
    {
        if (!empty($_SESSION['ai_schema_v'])) {
            return;
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS app_settings (
            name VARCHAR(64) NOT NULL PRIMARY KEY,
            value TEXT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $_SESSION['ai_schema_v'] = 1;
    }

    function ai_setting(PDO $pdo, string $name, string $default = ''): string
    {
        ai_ensure($pdo);
        $st = $pdo->prepare('SELECT value FROM app_settings WHERE name = ?');
        $st->execute([$name]);
        $v = $st->fetchColumn();
        return $v === false || $v === null ? $default : (string) $v;
    }

    function ai_setting_set(PDO $pdo, string $name, string $value): void
    {
        ai_ensure($pdo);
        $pdo->prepare('INSERT INTO app_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)')->execute([$name, $value]);
    }

    /** ['provider' => key or '', 'model' => ..., 'name' => ...] */
    function ai_config(PDO $pdo): array
    {
        $all = ai_providers();
        $p = ai_setting($pdo, 'ai_provider');
        if (!isset($all[$p])) {
            return ['provider' => '', 'model' => '', 'name' => ''];
        }
        $m = trim(ai_setting($pdo, 'ai_model'));
        return ['provider' => $p, 'model' => $m !== '' ? $m : $all[$p]['model'], 'name' => $all[$p]['name']];
    }

    /** Keys of a provider that are missing from .env. */
    function ai_missing_keys(string $provider): array
    {
        $out = [];
        foreach (ai_providers()[$provider]['keys'] ?? [] as $k) {
            if (ai_env($k) === '') {
                $out[] = $k;
            }
        }
        return $out;
    }

    /** True when a service is chosen and its keys are in .env. */
    function ai_ready(PDO $pdo): bool
    {
        if (demo_quiet()) {
            return false; // each draft costs the school money
        }
        $c = ai_config($pdo);
        return $c['provider'] !== '' && !ai_missing_keys($c['provider']) && function_exists('curl_init');
    }

    function ai_http(string $url, array $headers, array $body, int $timeout = 120): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $headers),
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => $timeout,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($raw === false) {
            error_log("ai: request failed: $err");
            throw new RuntimeException('Could not reach the AI service. Check the server\'s internet connection and try again.');
        }
        $json = json_decode((string) $raw, true);
        if ($code < 200 || $code >= 300) {
            $msg = is_array($json) ? (string) ($json['error']['message'] ?? ($json['errors'][0]['message'] ?? '')) : '';
            error_log("ai: HTTP $code " . substr($msg !== '' ? $msg : (string) $raw, 0, 500));
            if ($code === 401 || $code === 403) {
                throw new RuntimeException('The AI service refused the key in .env. Check the key in Settings > AI drafting.');
            }
            if ($code === 429) {
                throw new RuntimeException('The AI service is busy or the account has run out of credit. Try again in a minute.');
            }
            if ($code === 404 || $code === 400) {
                throw new RuntimeException('The AI service did not accept the request. Check the model name in Settings > AI drafting.' . ($msg !== '' ? ' (' . substr($msg, 0, 160) . ')' : ''));
            }
            throw new RuntimeException('The AI service had a problem. Try again in a minute.');
        }
        if (!is_array($json)) {
            throw new RuntimeException('The AI service sent back something unexpected. Try again.');
        }
        return $json;
    }

    /** Pull the JSON object out of model text (handles ```json fences and chatter around it). */
    function ai_json_from_text(string $text): array
    {
        $text = trim($text);
        $a = strpos($text, '{');
        $b = strrpos($text, '}');
        $obj = $a !== false && $b !== false && $b > $a ? json_decode(substr($text, $a, $b - $a + 1), true) : null;
        if (!is_array($obj)) {
            error_log('ai: no JSON in reply: ' . substr($text, 0, 300));
            throw new RuntimeException('The AI reply could not be read. Try again.');
        }
        return $obj;
    }

    /**
     * One request to the chosen service. $fields: [key => description]; the reply
     * is an object with those keys, all strings. Returns that object.
     */
    function ai_complete_json(PDO $pdo, string $system, string $user, array $fields): array
    {
        if (demo_quiet()) {
            throw new RuntimeException('AI drafting is switched off in the demo.');
        }
        $c = ai_config($pdo);
        if ($c['provider'] === '') {
            throw new RuntimeException('AI drafting is switched off. The school can switch it on in Settings > AI drafting.');
        }
        if ($miss = ai_missing_keys($c['provider'])) {
            throw new RuntimeException('AI drafting is not set up yet: ' . implode(' and ', $miss) . ' must be added to the server\'s .env file.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('This server is missing PHP\'s cURL extension, which AI drafting needs.');
        }
        $props = [];
        foreach ($fields as $k => $desc) {
            $props[$k] = ['type' => 'string', 'description' => $desc];
        }
        $schema = ['type' => 'object', 'properties' => $props, 'required' => array_keys($fields), 'additionalProperties' => false];
        $model = $c['model'];

        if ($c['provider'] === 'anthropic') {
            $body = [
                'model' => $model,
                'max_tokens' => 16000,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $user]],
                'output_config' => ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => $schema]],
            ];
            $headers = ['x-api-key: ' . ai_env('ANTHROPIC_API_KEY'), 'anthropic-version: 2026-10-21'];
            // If a safety check declines the request, let the API retry it on a
            // suitable model instead of failing (only these models accept it).
            if (in_array($model, ['claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5', 'claude-fable-5-2', 'claude-fable-5-1'], true)) {
                $body['fallbacks'] = 'default';
                $headers[] = 'anthropic-beta: server-side-fallback-2026-07-01';
            }
            $r = ai_http('https://api.anthropic.com/v1/messages', $headers, $body);
            $stop = (string) ($r['stop_reason'] ?? '');
            if ($stop === 'refusal') {
                throw new RuntimeException('The AI service declined to draft this. Try rewording the topic.');
            }
            if ($stop === 'max_tokens') {
                throw new RuntimeException('The AI reply was cut off. Try a narrower sub-topic.');
            }
            $text = '';
            foreach ((array) ($r['content'] ?? []) as $blk) {
                if (($blk['type'] ?? '') === 'text') {
                    $text .= (string) $blk['text'];
                }
            }
            return ai_json_from_text($text);
        }

        $sys = $system . "\n\nReply with only a JSON object with these keys, each a string: " . implode(', ', array_keys($fields)) . '.';
        $messages = [['role' => 'system', 'content' => $sys], ['role' => 'user', 'content' => $user]];

        if ($c['provider'] === 'openai') {
            $r = ai_http('https://api.openai.com/v1/chat/completions', ['Authorization: Bearer ' . ai_env('OPENAI_API_KEY')],
                ['model' => $model, 'messages' => $messages, 'response_format' => ['type' => 'json_object']]);
            if (($r['choices'][0]['finish_reason'] ?? '') === 'length') {
                throw new RuntimeException('The AI reply was cut off. Try a narrower sub-topic.');
            }
            return ai_json_from_text((string) ($r['choices'][0]['message']['content'] ?? ''));
        }

        // Cloudflare Workers AI
        $acct = rawurlencode(ai_env('CLOUDFLARE_ACCOUNT_ID'));
        $path = str_replace('%40', '@', implode('/', array_map('rawurlencode', explode('/', ltrim($model, '/')))));
        $r = ai_http("https://api.cloudflare.com/client/v4/accounts/$acct/ai/run/$path", ['Authorization: Bearer ' . ai_env('CLOUDFLARE_API_TOKEN')],
            ['messages' => $messages, 'max_tokens' => 3000]);
        $res = $r['result']['response'] ?? '';
        return is_array($res) ? $res : ai_json_from_text((string) $res);
    }

    /**
     * Draft the sections of a lesson note. $ctx: subject, class, term, week, topic,
     * subtopic, duration, scheme (the scheme-of-work details for the week).
     * Returns [section key => text] for LN_SECTIONS.
     */
    function ai_draft_lesson_note(PDO $pdo, array $ctx): array
    {
        $fields = [];
        foreach (LN_SECTIONS as $k => [$label, $ph]) {
            $fields[$k] = "$label. $ph";
        }
        $system = 'You help teachers in Nigerian primary and secondary schools write weekly lesson notes in the usual format used for approval by the head teacher. '
            . 'Follow the NERDC curriculum where it applies. Match the language and difficulty to the class level. '
            . 'Write plain text only: no Markdown, no asterisks, no headings inside a section. Use numbered lines (1. 2. 3.) for lists and steps. '
            . 'Behavioural objectives must be measurable ("pupils should be able to state/identify/solve…"). '
            . 'The presentation section is the longest: give the teacher\'s and pupils\' activities step by step, with worked examples where the subject needs them. '
            . 'Evaluation: 3 to 5 questions. Assignment: 2 to 4 short tasks pupils can do at home. Use Nigerian names, places and money (naira) in examples.';
        $lines = [
            'Subject: ' . $ctx['subject'],
            'Class: ' . $ctx['class'],
            'Term ' . (int) $ctx['term'] . ', week ' . (int) $ctx['week'],
            'Topic: ' . $ctx['topic'],
        ];
        if (trim((string) ($ctx['subtopic'] ?? '')) !== '') {
            $lines[] = 'Sub-topic: ' . $ctx['subtopic'];
        }
        if (trim((string) ($ctx['duration'] ?? '')) !== '') {
            $lines[] = 'Lesson length: ' . $ctx['duration'];
        }
        if (trim((string) ($ctx['scheme'] ?? '')) !== '') {
            $lines[] = 'Scheme of work for this week: ' . $ctx['scheme'];
        }
        $out = ai_complete_json($pdo, $system, "Draft the lesson note.\n\n" . implode("\n", $lines), $fields);
        $clean = [];
        foreach (array_keys(LN_SECTIONS) as $k) {
            $v = $out[$k] ?? '';
            if (is_array($v)) {
                $v = implode("\n", array_map(fn($x) => is_scalar($x) ? (string) $x : '', $v));
            }
            $v = trim(str_replace(["\r\n", '**'], ["\n", ''], (string) $v));
            $clean[$k] = mb_substr($v, 0, 8000);
        }
        if (implode('', $clean) === '') {
            throw new RuntimeException('The AI reply was empty. Try again.');
        }
        return $clean;
    }
}
