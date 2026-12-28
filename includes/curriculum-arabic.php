<?php
/**
 * Many Arabic lines of the curriculum file (includes/data/nerdc-curriculum.json, Primary 1 to JSS 3) were damaged
 * when they were copied: letters are missing or wrong, and nobody can read them. The headings and the SSS lines are right.
 * The damaged lines are listed here by fingerprint and left out where the curriculum is shown, and where a lesson note or
 * scheme of work filled from it is read. Nothing is deleted: with a clean copy of the file the lines show again by themselves.
 */
if (!function_exists('cur_broken')) {
    define('CUR_BROKEN_NOTE', 'The Arabic lines under these headings are not shown: their letters were damaged when the curriculum was copied. The headings are right.');

    function cur_print(string $line): string
    {
        return substr(md5(trim(preg_replace('/\s+/u', ' ', $line) ?? $line)), 0, 12);
    }

    /** Is this one of the damaged lines? */
    function cur_broken(string $line): bool
    {
        static $bad = null;
        if ($bad === null) {
            $bad = array_flip(explode(' ', '2f773e0ed000 774c085dba06 d7c91413d528 e122ea7cda23 c8ea0407ab72 5d8e7d78132e 8c3c0dcc5330 a9cccd408619 e00e7fea9d86 b1131f9896a8 '
                . '5dcd0fb44dda eeb5d726dd0d 44156271752c c82b9735fde4 ac249c3487bf 3fac3ae6cea5 52c098db0dec 36e76cfb9b8d e07d15000ab5 b5f7eabc2c54 '
                . '6b08db69017a f7d1b6fd1c2d 414bdedbeb5d 010d33c2c03a b24d8ac74a16 537744fc4fc8 68689fda4cfe c7a2acad22f0 df1df02b4fb9 388854f8944b '
                . 'fbf4cf56c550 108b173f95ac 63e50a1e2e15 f8e1fa489877 98388fa5dd89 d1b94d9628f8 61bc8f266af4 11c31443acd7 b8385e3ac4fe 1a5383897eb7 '
                . '497de9dea74f 22c496cd1e23 c62f9cc82639 afa2c45e91ae 196f77519b28 1dff0c7a38f7 a8f299b864ca cb18422bc900 05292fb50f9f 1a1a336646a1 '
                . '961202fe5a32 d0ef04caf9a3 7a6c7a34d051 ce03cf1f7984 327f6b801a84 803ea5c4f373 097249ac2d04 5747868d0b95 ba073101c518 ab2507dce6d7 '
                . 'f10120f8139a 47ed11e2fe97 35b53dc40d84 18120d54b7f9 c142fd079267 9aff4272def1 934a849052a8 a3292f5e607c'));
        }
        return isset($bad[cur_print($line)]);
    }

    /** A text without its damaged lines. */
    function cur_clean(string $text): string
    {
        if ($text === '' || !preg_match('/\p{Arabic}/u', $text)) {
            return $text;
        }
        return trim(implode("\n", array_filter(explode("\n", str_replace("\r", '', $text)), static fn($l) => !cur_broken($l))));
    }
}
