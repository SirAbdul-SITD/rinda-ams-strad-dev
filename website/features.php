<?php
require __DIR__ . '/includes/layout.php';
site_header('features', 'Features', 'Every Rinda feature: admissions, academics, promotion, results and report cards, fees and invoices, HR and payroll, lesson notes, messages, transport, meals, hostel, school shop, parent and student portals, and settings.');
page_hero('Everything in Rinda', 'A tour of each part, with screens from a demo school. Start with what you need and add the rest when you are ready.');

$toc = [
    'academics' => 'Students',
    'results'   => 'Results',
    'finance'   => 'Fees',
    'hr'        => 'Staff',
    'lms'       => 'Lessons',
    'messages'  => 'Messages',
    'calendar'  => 'Calendar',
    'services'  => 'Services',
    'shop'      => 'Shop',
    'parents'   => 'Parents',
    'student-portal' => 'Student portal',
    'settings'  => 'Settings',
];
?>
<div class="wrap tour">
  <nav class="toc" aria-label="Features on this page">
    <?php foreach ($toc as $id => $label): ?><a href="#<?= e($id) ?>"><?= e($label) ?></a><?php endforeach; ?>
  </nav>
  <div class="tour-body">

    <section class="feat" id="academics">
      <h2>Students, classes and admissions</h2>
      <p>Every student record in one place, from the first application to graduation.</p>
      <?= screen('students', 'Student list with admission numbers, classes and addresses') ?>
      <?= checks(['Online applications, with review and admission', 'Import your student list from Excel', 'Classes, sections, subjects and class teachers', 'Student profiles linked to their parents', 'Printable ID cards', 'Leavers kept on record, not lost']) ?>
      <h3>A timetable everyone can see</h3>
      <p>Set your periods once and fill in each class. Teachers see their own lessons, and parents see their child's week.</p>
      <?= screen('timetable', 'Weekly class timetable with periods, subjects and teachers') ?>
      <h3>Promote the whole school in minutes</h3>
      <p>Choose where each class goes, preview who will move, then confirm. You are warned before anyone moves up twice in a year, Islamiyyah classes move alongside, and the latest promotion can be undone.</p>
      <?= screen('promotion', 'Promotion page showing which class each group moves to') ?>
    </section>

    <section class="feat" id="results">
      <h2>Results and report cards</h2>
      <p>Teachers enter marks. Rinda adds, grades, ranks and prints the report cards.</p>
      <?= screen('builder', 'Report card designer with parts to drag onto the page') ?>
      <h3>Design your own report card</h3>
      <p>Drag your logo, marks table, comments, signatures and stamp into place. You can trace a photo of the card you use today, and give Nursery, Islamiyyah or any class a format of its own.</p>
      <?= checks(['Marks by subject or by pupil, saved by themselves', 'Your own C.A. columns and grading scale', 'Behaviour and skills ratings', 'Teacher and head comments', 'Broadsheet for each class, with Excel export', 'A whole class printed at once']) ?>
      <h3>Release results when you are ready</h3>
      <p>Hold a term's results, see what each class still has to finish, then release. Parents are told, and earlier terms stay available to them.</p>
      <?= screen('release', 'Release Results page listing each class, what is finished and a Release button') ?>
    </section>

    <section class="feat" id="finance">
      <h2>Fees, invoices and expenses</h2>
      <p>What was expected, what came in, and what is still owed, for any term.</p>
      <?= screen('invoices', 'Student invoices with paid and outstanding totals') ?>
      <?= checks(['Fees by class and term', 'Invoices for a whole class at once', 'Part payments with a full history', 'Receipts parents can open and print', 'Reminders to parents who owe', 'School expenses, and what is left after them']) ?>
    </section>

    <section class="feat" id="hr">
      <h2>Staff, attendance, leave and payroll</h2>
      <p>One record for each member of staff, from their first day to their monthly payslip.</p>
      <?= screen('hr', 'HR dashboard with staff in today, payroll and an attendance chart') ?>
      <?= checks(['Attendance by hand, or imported from your fingerprint device', 'Late arrivals and monthly summaries', 'Leave requests, approvals and balances', 'Departments and designations']) ?>
      <h3>Payroll with the deductions worked out</h3>
      <p>Pension, PAYE, loans and penalties are taken off for you. Download the bank schedule, mark salaries paid, and staff open their payslips in their own portal.</p>
      <?= screen('payroll', 'Monthly payroll with gross pay, deductions and net pay for each member of staff') ?>
    </section>

    <section class="feat" id="lms">
      <h2>Lessons, homework and the curriculum</h2>
      <p>The NERDC curriculum from Primary One to SSS Three is built in, so planning starts from the right topics.</p>
      <?= screen('curriculum', 'National curriculum subjects for Primary 1') ?>
      <h3>Lesson notes, from draft to approval</h3>
      <p>AI can draft a note from the topic and your scheme of work. The teacher corrects it and submits it, and the head approves it or sends it back with a comment.</p>
      <?= screen('notes', 'Lesson notes waiting for approval') ?>
      <?= checks(['Scheme of work for each class and subject', 'A weekly check of who has submitted', 'Homework handed in from the parent portal', 'Homework marks that can count towards C.A.', 'Video, audio and document library']) ?>
    </section>

    <section class="feat" id="messages">
      <h2>Messages that reach parents</h2>
      <p>Write to all parents, one class, your teachers or a single person. Every message is also kept in the parent portal.</p>
      <?= screen('compose', 'Message to parents with email, WhatsApp and SMS ticked') ?>
      <?= checks(['Email, WhatsApp and SMS from one page', 'Each parent\'s and child\'s name filled in', 'Attachments', 'Send now, or later', 'See the SMS cost before you send', 'Help requests from parents, tracked to an answer']) ?>
      <p class="small">WhatsApp and SMS use your school's own WhatsApp Business and SMS accounts. We help you connect them.</p>
    </section>

    <section class="feat" id="calendar">
      <h2>Calendar and notice board</h2>
      <p>Tests, holidays, meetings and events on one calendar, with notices for staff and parents.</p>
      <?= screen('calendar', 'Academic calendar with tests, meetings and events') ?>
    </section>

    <section class="feat" id="services">
      <h2>School services</h2>
      <p>Parents can sign up for the bus, meals, Islamiyyah and learning support from their portal. You see members, plans and payments.</p>
      <dl class="defs">
        <?php foreach ([
          'School bus' => 'Vehicles, drivers, routes and members.',
          'Breakfast and lunch' => 'Meal plans, and who has paid.',
          'Hostel' => 'Hostels, rooms, beds and boarders.',
          'Islamiyyah' => 'Enrolment, classes, fees and promotion.',
          'Learning support plans (IEP)' => 'Programmes, members and payments.',
          'Support teachers (Shadow)' => 'Programmes, members and payments.',
        ] as $t => $d): ?><div><dt><?= e($t) ?></dt><dd><?= e($d) ?></dd></div><?php endforeach; ?>
      </dl>
    </section>

    <section class="feat" id="shop">
      <h2>School shop</h2>
      <p>Sell uniforms, books and bags. Parents order from their phone, and you follow each order until it is completed.</p>
      <?= screen('shop', 'Shop dashboard with monthly sales and best sellers') ?>
      <?= checks(['Products with pictures, prices and stock', 'Orders tracked until they are completed', 'Sales by month and best sellers']) ?>
    </section>

    <section class="feat" id="parents">
      <h2>The parent portal</h2>
      <p>One account for all of a parent's children. It works in any phone browser and can sit on the home screen like an app.</p>
      <div class="phones">
        <?= phone('m-parent', 'Parent home screen with fees, homework and children') ?>
        <?= phone('m-results', 'Results for one child, subject by subject') ?>
        <?= phone('m-store', 'School store in the parent portal') ?>
      </div>
      <?= checks(['Results and printable report cards', 'Fees, bank details and receipts', 'Homework, handed in online', 'Attendance and timetable', 'Messages, and a way to ask for help', 'Bus, meals, Islamiyyah and the store']) ?>
    </section>

    <section class="feat" id="student-portal">
      <h2>The student portal</h2>
      <p>Students learn and revise in one safe place, on a phone or a school computer. You switch it on for the classes you choose.</p>
      <div class="phones">
        <?= phone('m-tests', 'Tests open now and coming up for a JSS 2 student') ?>
        <?= phone('m-practice', 'Starting an exam practice round') ?>
        <?= phone('m-progress', 'A student\'s average by term, homework on time and badges') ?>
      </div>
      <?= checks(['Online tests with a timer', 'Practice questions for exams', 'Homework handed in and marked', 'Online classes with one tap to join', 'Results once you release them', 'Progress and badges', 'Library, clubs and school elections', 'Messages to their own teachers']) ?>
      <h3>Made with children in mind</h3>
      <p>Each student signs in with an admission number and a private PIN. Students never see fees, home addresses or health details, they cannot write to each other, and the school can read what is sent to teachers.</p>
    </section>

    <section class="feat" id="settings">
      <h2>Make it your school's</h2>
      <p>Your logo appears on every portal, sign-in page and report card. Keep a colour for each portal, or use your school colour everywhere.</p>
      <?= screen('look', 'Look and colours settings, with menu styles and colour choices') ?>
      <?= checks(['Academic years, terms and grading', 'Choose who can open each portal', 'Email designs', 'Activity log of who changed what', 'Database backup you can download', 'Light and dark mode']) ?>
    </section>

  </div>
</div>
<?php
closing('See Rinda for yourself', 'Try the demo school now, or book a call and we\'ll show you around.', [['Try the demo', SITE_DEMO], ['Book a free demo', 'contact.php?topic=demo']]);
site_footer();
