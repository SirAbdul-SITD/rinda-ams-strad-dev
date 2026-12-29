<?php
require __DIR__ . '/includes/layout.php';
site_header('who', 'Who it\'s for', 'Rinda gives school owners, administrators, teachers, parents, students and applicants each their own portal.');
page_hero('A portal for each person at school', 'Everyone sees what matters to them, and nothing they don\'t need.');

$people = [
    ['Owners and head teachers', 'See the whole school at a glance and decide with real numbers.', [
        'Fees, invoices, expenses and payroll',
        'A list of what needs your attention today',
        'Calendar, messages, transport, meals and hostel',
        'Who can open each portal, and what admins may change',
    ], screen('invoices', 'Student invoices with paid and outstanding totals')],
    ['Administrators', 'Keep classes, records and results in order.', [
        'Students, parents, classes and subjects',
        'Class timetables',
        'Marks, broadsheets and report cards',
        'Lesson notes, scheme of work and assignments',
    ], screen('timetable', 'Weekly class timetable with periods, subjects and teachers')],
    ['Teachers', 'Spend less time on records and more time teaching.', [
        'Today\'s lessons, and a register that takes a minute',
        'Marks that save by themselves',
        'Lesson notes, with an AI draft if you want one',
        'Homework, materials, leave and payslips',
    ], screen('teacher', 'Teacher dashboard with today\'s lessons and class attendance')],
    ['Parents', 'Follow every child from one phone.', [
        'Results and report cards',
        'What is owed, how to pay, and receipts',
        'Homework, timetable and attendance',
        'Messages from school, and the school store',
    ], '<div class="phones two">' . phone('m-parent', 'Parent home screen') . phone('m-fees', 'Fees page in the parent portal') . '</div>'],
    ['Students', 'Learn, practise and keep up, in one safe place.', [
        'Homework, notes and online classes',
        'Online tests and exam practice',
        'Common Entrance practice for Primary 5 and 6',
        'Results, progress and badges',
        'Library, clubs and messages to their teachers',
    ], '<div class="phones two">' . phone('m-student', 'Student home screen') . phone('m-online', 'Online classes for today in the student portal') . '</div>'],
    ['New families', 'Applying to your school is easy and paper-free.', [
        'Apply online for one or more children',
        'Upload birth certificates and past results',
        'Check the application at any time',
        'Your team reviews and admits in a few taps',
    ], '<div class="phones one">' . phone('m-apps', 'Applications waiting for review on a phone') . '</div>'],
];
?>
<div class="wrap people">
  <?php foreach ($people as [$t, $lead, $list, $art]): ?>
    <section class="person">
      <div>
        <h2><?= e($t) ?></h2>
        <p><?= e($lead) ?></p>
        <?= checks($list) ?>
      </div>
      <div><?= $art ?></div>
    </section>
  <?php endforeach; ?>
</div>

<section class="section white">
  <div class="wrap">
    <div class="head"><h2>Built for the kinds of school we know</h2></div>
    <div class="trio">
      <div><h3>Nursery and primary</h3><p>Creche to Primary Six, with report cards made for small children and parents kept close.</p></div>
      <div><h3>Secondary</h3><p>JSS and SSS classes, many subjects and teachers, broadsheets and report cards.</p></div>
      <div><h3>Islamiyyah and boarding</h3><p>Islamiyyah classes, results and fees, and hostel rooms and boarders, in the same system.</p></div>
    </div>
  </div>
</section>
<?php
closing('Find the right setup for your school', 'Tell us how your school runs today and we\'ll show you how it would look on Rinda.', [['Talk to us', 'contact.php?topic=demo'], ['Try the demo', SITE_DEMO]]);
site_footer();
