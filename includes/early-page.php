<?php
/**
 * A page of the bottom bar that the phone loads just before it is tapped (includes/app-worker.js asks with the
 * header X-Rinda-Early). It may never be opened, so loading it must change nothing:
 * - the session is only read, without its lock: a real tap never waits for it, and a message that is waiting
 *   for the next page ("Saved") stays there;
 * - nobody is signed in, signed out or sent elsewhere by it: then the answer is empty and the tap loads the page as usual;
 * - no cookie is set.
 * The phone keeps the page in memory for a minute at most, never in its storage.
 */
declare(strict_types=1);

if (!function_exists('early_page_no')) {
    /** No page this time. */
    function early_page_no(): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code(204);
        header_remove('Location');
        exit;
    }

    final class EarlyPageSession implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
    {
        private string $data;

        public function __construct(string $data)
        {
            $this->data = $data;
        }
        public function open(string $path, string $name): bool
        {
            return true;
        }
        public function close(): bool
        {
            return true;
        }
        #[\ReturnTypeWillChange]
        public function read(string $id)
        {
            return $this->data;
        }
        public function write(string $id, string $data): bool
        {
            return true;
        }
        public function destroy(string $id): bool
        {
            return true;
        }
        #[\ReturnTypeWillChange]
        public function gc(int $max)
        {
            return 0;
        }
        public function validateId(string $id): bool
        {
            return true;
        }
        public function updateTimestamp(string $id, string $data): bool
        {
            return true;
        }
    }

    /** Called by includes/config.php, before the page starts its session. */
    function early_page_start(): void
    {
        $id = $_COOKIE[session_name()] ?? '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || $_GET || session_status() !== PHP_SESSION_NONE || ini_get('session.save_handler') !== 'files'
            || !is_string($id) || !preg_match('/^[A-Za-z0-9,-]{16,256}$/D', $id)) {
            early_page_no();
        }
        // session.save_path may be "N;/folder" or "N;MODE;/folder": the files are then N folders deep
        $parts = explode(';', (string) ini_get('session.save_path'));
        $dir = end($parts) ?: sys_get_temp_dir();
        for ($i = 0, $deep = count($parts) > 1 ? (int) $parts[0] : 0; $i < $deep; $i++) {
            $dir .= '/' . $id[$i];
        }
        $file = "$dir/sess_$id";
        $data = @file_get_contents($file);
        if ($data === false || $data === '') {
            early_page_no();
        }
        @touch($file); // the person is using the app: the server does not forget them while they go from tab to tab
        define('EARLY_PAGE', true);
        header_register_callback(static function (): void {
            header_remove('Set-Cookie');
        });
        session_set_save_handler(new EarlyPageSession($data), true);
        session_start();
        if (empty($_SESSION['user_id'])) {
            early_page_no();
        }
    }
}
