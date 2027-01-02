<?php
/**
 * Every kind of notice, as the school sees them in Settings > Notifications.
 * 'bell': true = kept as a line in the bell (includes/notices.php). A text = the bell already shows it from somewhere else
 *         (an inbox, a waiting list), so only the phone can be switched.
 * 'phone' => false: the phone notice starts switched off.
 */
$inbox = 'Always, in the inbox';
$waiting = 'Always, until it is dealt with';
$k = static fn(string $group, string $label, string $icon, $bell = true, bool $phone = true): array => compact('group', 'label', 'icon', 'bell', 'phone');

return [
    // ---------- Students
    'library_answer' => $k('Students', 'Library: a book is ready, a request was refused, or a new return date', 'book'),
    'library_due' => $k('Students', 'Library: a book is due tomorrow or late', 'book', $waiting),
    'homework_new' => $k('Students', 'New homework', 'clipboard', $waiting),
    'homework_change' => $k('Students', 'Homework changed or cancelled', 'clipboard'),
    'homework_due' => $k('Students', 'Homework due tomorrow and not handed in', 'clipboard', $waiting),
    'homework_marked' => $k('Students', 'Homework marked', 'check-circle'),
    'test_new' => $k('Students', 'New online test', 'edit-3', $waiting),
    'test_change' => $k('Students', 'Online test: new time, another try or more time', 'edit-3'),
    'test_scores' => $k('Students', 'Online test scores are out', 'award'),
    'results_student' => $k('Students', 'Results are out', 'award'),
    'club_answer' => $k('Students', 'Clubs: request answered, new role, meeting changed', 'users'),
    'vote_open' => $k('Students', 'An election is open', 'check-circle', $waiting),
    'vote_results' => $k('Students', 'Election results, or being named as a candidate', 'check-circle'),
    'student_message' => $k('Students', 'Message from a teacher', 'mail', $waiting),
    'class_post' => $k('Students', 'New announcement in a class page', 'message-square'),
    'class_reply' => $k('Students', 'A teacher commented where the student did', 'message-circle'),

    // ---------- Students and parents
    'online_class' => $k('Students, parents and teachers', 'Online class set, changed or cancelled', 'video'),
    'online_class_soon' => $k('Students, parents and teachers', 'Online class starts in 10 minutes', 'video', $waiting),
    'online_class_after' => $k('Students, parents and teachers', 'Recording or notes of an online class', 'video', true, false),
    'material_new' => $k('Students, parents and teachers', 'New learning material', 'folder', true, false),
    'school_event' => $k('Students, parents and teachers', 'School event or meeting: new, changed or cancelled', 'calendar'),
    'school_event_soon' => $k('Students, parents and teachers', 'School event or meeting tomorrow', 'calendar'),
    'school_notice' => $k('Students, parents and teachers', 'Notice board (parents and staff also get it in the inbox)', 'bell'),

    // ---------- Parents
    'child_absent' => $k('Parents', 'Child marked absent today, or the mark was corrected', 'user-x', true, false),
    'results_parent' => $k('Parents', 'Results are out (when "tell parents" is ticked)', 'award', $inbox),
    'test_scores_parent' => $k('Parents', 'Online test scores of a child are out', 'award'),
    'homework_parent' => $k('Parents', 'New or marked homework', 'clipboard', true, false),
    'fees' => $k('Parents', 'Fees: new invoice, payment, payment slip not accepted, discount, charge, reminder', 'credit-card', $waiting),
    'service' => $k('Parents', 'Meals, shuttle and other services: signed up, removed, paid', 'coffee', $waiting),
    'order' => $k('Parents', 'Shop order: news and receipt', 'shopping-bag', $waiting),
    'library_late' => $k('Parents', 'Library: a child has a late book', 'book'),
    'class_post_parent' => $k('Parents', 'New announcement in a class page of a child', 'message-square', true, false),
    'child_club' => $k('Parents', 'Child joined or left a club, or its meeting changed', 'users', true, false),
    'child_class' => $k('Parents', 'Child moved to another class', 'fast-forward', true, false),
    'child_linked' => $k('Parents', 'Child linked to or removed from the account', 'user-plus'),
    'child_ask_answer' => $k('Parents', 'Request to link a child was not accepted', 'user-x'),
    'child_portal' => $k('Parents', 'Child\'s student portal: new PIN, closed or opened', 'key'),
    'application_answer' => $k('Parents', 'Admission application: new status', 'file-text'),
    'parent_message' => $k('Parents', 'Message from the school', 'mail', $inbox),
    'help_answer' => $k('Parents', 'Help request answered or closed (parents and staff)', 'life-buoy', $waiting),

    // ---------- Teachers and staff
    'staff_message' => $k('Teachers and staff', 'Message from the school', 'mail', $inbox),
    'message_from_student' => $k('Teachers and staff', 'Message from a student', 'message-circle'),
    'class_comment' => $k('Teachers and staff', 'A student comments under an announcement', 'message-circle', true, false),
    'homework_in' => $k('Teachers and staff', 'Homework handed in', 'clipboard'),
    'test_done' => $k('Teachers and staff', 'Online test handed in with answers to mark', 'edit-3', true, false),
    'club_ask' => $k('Teachers and staff', 'A student asks to join a club, or leaves it', 'users'),
    'library_ask' => $k('Teachers and staff', 'A student asks for a library book (librarians, or the office when none is chosen)', 'book'),
    'duty' => $k('Teachers and staff', 'Given or taken off a class, subject, club or other duty, and homework the office set for them', 'briefcase'),
    'timetable' => $k('Teachers and staff', 'Own timetable changed', 'clock'),
    'marks_week' => $k('Teachers and staff', 'Marks: a new assessment or a new week for it', 'check-square', true, false),
    'marks_missing' => $k('Teachers and staff', 'Marks: a reminder that some are still missing', 'edit-3', $inbox),
    'lesson_answer' => $k('Teachers and staff', 'Lesson note approved or returned, and reminders', 'book-open', $inbox),
    'leave_answer' => $k('Teachers and staff', 'Leave approved, refused or entered by the office', 'sun', $inbox),
    'payslip' => $k('Teachers and staff', 'Payslip is ready', 'credit-card', $inbox),
    'penalty' => $k('Teachers and staff', 'Penalty or loan: new, changed or closed', 'alert-triangle'),

    // ---------- The office
    'application_new' => $k('The office', 'New admission application, or a document for one', 'file-plus', $waiting),
    'parent_new' => $k('The office', 'A new parent registered', 'user-plus'),
    'child_ask' => $k('The office', 'A parent asks to link their child', 'user-plus'),
    'service_new' => $k('The office', 'A parent signed a child up for a service', 'coffee'),
    'order_new' => $k('The office', 'New shop order', 'shopping-bag'),
    'stock_low' => $k('The office', 'Shop: a product is running out', 'package', true, false),
    'slip_new' => $k('The office', 'A parent sent a payment slip ("I have paid")', 'credit-card', $waiting),
    'help_new' => $k('The office', 'New help request or reply, also from WhatsApp', 'life-buoy', $waiting),
    'leave_ask' => $k('The office', 'A staff member asks for leave', 'sun', $waiting),
    'lesson_ask' => $k('The office', 'A lesson note waits for approval (reviewers and office)', 'book-open'),
    'staff_change' => $k('The office', 'A staff member changed their bank details, email or phone', 'user-check'),
    'send_failed' => $k('The office', 'A planned message could not be sent', 'alert-triangle'),
    'vote_over' => $k('The office', 'An election is over: results can be published', 'check-circle'),
    'account_change' => $k('The office', 'A super admin account was added, changed or switched off', 'shield'),
];
