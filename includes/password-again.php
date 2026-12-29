<?php
/**
 * "Type your password again": asked before a signed-in person changes something that must not be
 * changed by somebody else at an open computer, such as the account their salary is paid into.
 * Wrong tries are counted as on the sign-in pages (includes/login-guard.php), on a count of their
 * own, so that they do not keep the person from signing in.
 */
require_once __DIR__ . '/login-guard.php';

if (!function_exists('password_again_problem')) {

    /** Why a member of staff may not go on ('' = the password is right). $for: a short word for what is changed, e.g. "bank". */
    function password_again_problem(PDO $pdo, int $staffId, $typed, string $for, string $ask, string $else): string
    {
        $typed = is_string($typed) ? $typed : '';
        if ($typed === '') {
            return $ask;
        }
        $key = "$for of $staffId";
        if (($wait = login_guard_wait('staff', $key)) > 0) {
            return login_guard_message($wait, $else);
        }
        $st = $pdo->prepare('SELECT password FROM staffs WHERE id = ?');
        $st->execute([$staffId]);
        if (!password_verify($typed, (string) $st->fetchColumn())) {
            login_guard_fail('staff', $key);
            return 'That password is not correct, so nothing was saved. Please type the password you sign in with.';
        }
        login_guard_clear('staff', $key);
        return '';
    }

    /** "ending 6789": enough to know an account by, never the whole number. */
    function account_number_tail($number): string
    {
        $n = preg_replace('/\D+/', '', (string) $number);
        return $n === '' ? 'none' : 'ending ' . (strlen($n) > 5 ? substr($n, -4) : '**');
    }

    /** One line for the activity log: what changed, without the full account numbers. */
    function bank_change_words(array $old, array $new): string
    {
        $parts = [];
        foreach (['bank_name' => 'bank', 'account_name' => 'account name'] as $f => $label) {
            if (array_key_exists($f, $new)) {
                $parts[] = "$label: " . (trim((string) $old[$f]) ?: 'none') . ' to ' . (trim((string) $new[$f]) ?: 'none');
            }
        }
        if (array_key_exists('account_number', $new)) {
            $parts[] = 'account number: ' . account_number_tail($old['account_number']) . ' to ' . account_number_tail($new['account_number']);
        }
        return implode(', ', $parts);
    }

    /**
     * The password box under the bank fields of "Edit profile" (staffs and admin). It shows once one
     * of the bank fields is changed; without scripts it is always there. $open: show it from the start; $column: its place in a row of columns.
     */
    function bank_password_box(bool $open, string $column = ''): string
    {
        return '<div class="form-group ' . $column . '" id="bankAgain">'
            . '<label for="bank_password">Your password</label>'
            . '<input type="password" class="form-control" id="bank_password" name="bank_password" maxlength="200" autocomplete="new-password" style="max-width:26rem" aria-describedby="bankAgainHelp">'
            . '<small class="form-text text-muted" id="bankAgainHelp">Needed only when you change your bank details, because your salary is paid there. The school is told about the change.</small></div>'
            . '<script>(function(){var box=document.getElementById("bankAgain"),form=box.closest("form"),open=' . ($open ? 'true' : 'false') . ';'
            . 'var fields=["bank_name","account_name","account_number"].map(function(n){return form.elements[n]}).filter(Boolean);'
            . 'function look(){var changed=fields.some(function(f){return f.value.trim()!==f.defaultValue.trim()});'
            . 'box.hidden=!open&&!changed;form.elements.bank_password.required=changed}'
            . 'fields.forEach(function(f){f.addEventListener("input",look);f.addEventListener("change",look)});look()})()</script>';
    }
}
