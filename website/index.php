<?php
require __DIR__ . '/includes/layout.php';
site_header('index', 'Home', 'Rinda is an all-in-one school management system: admissions, results and report cards, fees, staff and payroll, lesson notes, and parent and student portals that work on any phone.');

$day = [
    ['7:45', 'The register is done before assembly ends', 'A teacher opens the class on a phone, taps Absent for anyone missing, and saves. The office sees the count straight away.', 'm-attendance', 'Class register on a teacher\'s phone, with Present and Absent for each pupil'],
    ['9:20', 'A lesson note, drafted and checked', 'Choose the class, subject and topic. AI can draft the note from the scheme of work. The teacher corrects it, then sends it for approval.', 'm-note', 'Lesson note form with a Draft with AI button'],
    ['13:30', 'Marks go in once', 'Each mark saves by itself as the teacher moves to the next. Totals, grades and positions are worked out for you.', 'm-marks', 'Marks entry for a Mathematics class on a phone'],
    ['15:00', 'One message reaches every parent', 'Write it once. Parents get it in their portal, and by email, WhatsApp or SMS if your school uses them.', 'm-messages', 'A school message about an open day in the parent portal'],
    ['18:30', 'A parent reads the results at home', 'When you release the results, parents are told. They open the report card on their phone and can print it.', 'm-results', 'A child\'s results in the parent portal'],
];
?>
<section class="hero">
  <div class="wrap hero-top">
    <h1>Run your whole school from one place</h1>
    <div>
      <p class="lead">Rinda brings admissions, results, fees, staff, lessons and parents together, so your team spends less time on paperwork and more time on children.</p>
      <div class="actions">
        <a class="btn" href="<?= e(SITE_DEMO) ?>">Try the demo</a>
        <a class="btn btn-line" href="contact.php?topic=demo">Book a free demo</a>
      </div>
      <p class="small hero-note">The demo is a made-up school. Open any portal, no sign-up needed.</p>
    </div>
  </div>
  <div class="stage">
    <div class="wrap stage-in">
      <?= screen('finance', 'Rinda dashboard for a demo school: fees expected, collected and outstanding, students, staff and classes', '', true, '(max-width: 700px) 150vw, 1100px', 2200) ?>
      <?= phone('m-parent', 'The parent portal on a phone, with fees, homework and two children', '', true) ?>
    </div>
  </div>
</section>

<section class="section day" aria-labelledby="day-h">
  <div class="wrap">
    <div class="head">
      <h2 id="day-h">A school day on Rinda</h2>
      <p>These are real screens from a demo school. All of this works on the phones your teachers and parents already have.</p>
    </div>
    <div class="day-grid">
      <ol class="day-list">
        <?php foreach ($day as $i => [$time, $t, $d, $img, $alt]): ?>
          <li data-step="<?= $i ?>"<?= $i ? '' : ' class="on"' ?>>
            <span class="time"><?= e($time) ?></span>
            <div>
              <h3><?= e($t) ?></h3>
              <p><?= e($d) ?></p>
              <?= phone($img, $alt) ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
      <div class="day-stage" aria-hidden="true">
        <div class="phone">
          <?php foreach ($day as $i => [, , , $img]): ?>
            <?= str_replace('<img ', '<img data-shot="' . $i . '"' . ($i ? '' : ' class="on"') . ' ', shot_img($img, '', 420, 780, '320px', 390, 844)) ?>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section dark" aria-labelledby="res-h">
  <div class="wrap">
    <div class="head">
      <h2 id="res-h">Your report card, in your own design</h2>
      <p>Start from a ready-made format or copy the one you print today. Drag things where you want them, then print a whole class at once.</p>
    </div>
  </div>
  <div class="cards-row" role="group" tabindex="0" aria-label="Four report card designs">
    <?php foreach ([['classic', 'Classic'], ['modern', 'Modern'], ['islamiyyah', 'Islamiyyah'], ['nursery', 'Nursery']] as [$k, $label]): ?>
      <figure><?= shot_img("card-$k", "$label report card for a demo pupil", 480, 900, '(max-width: 700px) 74vw, 25vw', 900, 1273) ?><figcaption><?= e($label) ?></figcaption></figure>
    <?php endforeach; ?>
  </div>
  <div class="wrap trio">
    <div><h3>Totals without a calculator</h3><p>Use your own C.A. columns and grading scale. Rinda adds, grades and ranks.</p></div>
    <div><h3>Mistakes caught early</h3><p>Before results go out, you see which classes are not finished and any mark above the maximum.</p></div>
    <div><h3>Out when you say so</h3><p>Hold results until you are ready, then release a class with one tap. Parents are told.</p></div>
  </div>
  <div class="wrap"><a class="more" href="features.php#results">More about results</a></div>
</section>

<section class="section">
  <div class="wrap split">
    <div>
      <h2>Know who has paid, and who has not</h2>
      <p>Set fees by class and term, create invoices for everyone at once, and record each payment. Parents see their balance, your bank details and every receipt.</p>
      <?= checks(['Receipts and full payment history', 'Reminders to parents who still owe', 'Expenses, so you see what is really left', 'Export to Excel for your accountant']) ?>
      <a class="more" href="features.php#finance">More about finance</a>
    </div>
    <div class="duo">
      <?= screen('invoices', 'Student invoices with amounts paid and outstanding') ?>
      <?= phone('m-fees', 'A parent\'s fees page with the balance, bank details and a button to tell the school they have paid', '', false, '(max-width: 700px) 30vw, 190px', 240) ?>
    </div>
  </div>
</section>

<section class="section white" aria-labelledby="doors-h">
  <div class="wrap">
    <div class="head">
      <h2 id="doors-h">Everyone signs in to their own Rinda</h2>
      <p>Each person sees what they need and nothing more. You decide which portals each member of staff can open.</p>
    </div>
    <div class="doors" role="group" tabindex="0" aria-label="Four of the portals">
      <div><?= phone('m-admin', 'Owner\'s home screen with fees collected and outstanding') ?><h3>Owners and heads</h3><p>The whole school at a glance, with fees, payroll, services and settings.</p></div>
      <div><?= phone('m-teacher', 'Teacher\'s home screen with today\'s lessons') ?><h3>Teachers</h3><p>Today's lessons, the register, marks, homework and payslips.</p></div>
      <div><?= phone('m-homework', 'Homework due, in the parent portal') ?><h3>Parents</h3><p>Results, fees, homework, timetable and messages for every child.</p></div>
      <div><?= phone('m-student', 'Student\'s home screen with homework, open tests, attendance and online classes') ?><h3>Students</h3><p>Homework, online tests, exam practice, live classes and their own progress.</p></div>
    </div>
    <p class="doors-note"><b>Administrators</b> have a portal for classes, students, results and lessons, and <b>new families</b> can apply online. The owner, administrator, teacher, parent and student portals can each be added to an Android or iPhone home screen, so they open like an app.</p>
    <a class="more" href="who-its-for.php">How each portal helps</a>
  </div>
</section>

<section class="section" aria-labelledby="all-h">
  <div class="wrap">
    <div class="head"><h2 id="all-h">The rest of the school runs here too</h2></div>
    <div class="index">
      <?php foreach ([
        ['Students', 'academics', ['Online applications', 'Import from Excel', 'Class timetables', 'ID cards', 'Whole-school promotion, with undo']],
        ['Staff', 'hr', ['Attendance and late arrivals', 'Fingerprint log import', 'Leave requests and balances', 'Payroll with PAYE and pension', 'Payslips']],
        ['Teaching', 'lms', ['NERDC curriculum, Primary 1 to SSS 3', 'Scheme of work', 'Lesson notes with approval', 'Homework, tests and practice online', 'Common Entrance practice for Primary 5 and 6', 'Learning materials']],
        ['Services', 'services', ['School bus', 'Breakfast and lunch', 'Hostel', 'Islamiyyah', 'Learning support']],
        ['Everything else', 'settings', ['School shop', 'Calendar and notice board', 'Help requests from parents', 'Activity log', 'Database backup']],
      ] as [$t, $id, $list]): ?>
        <div><h3><a href="features.php#<?= e($id) ?>"><?= e($t) ?></a></h3><ul><li><?= implode('</li><li>', array_map('e', $list)) ?></li></ul></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section start" aria-labelledby="start-h">
  <div class="wrap">
    <div class="head"><h2 id="start-h">How you get started</h2></div>
    <ol class="steps">
      <li><h3>Say hello</h3><p>Tell us about your school. We'll set up a call at a time that suits you.</p></li>
      <li><h3>See it live</h3><p><a href="<?= e(SITE_DEMO) ?>">Try the demo school</a> yourself, or let us show you around.</p></li>
      <li><h3>We set you up</h3><p>We bring in your classes, students, staff and fees, and add your logo.</p></li>
      <li><h3>Train and launch</h3><p>We train your team, and stay close for support.</p></li>
    </ol>
  </div>
</section>

<section class="section white">
  <div class="wrap faq-grid">
    <h2>Questions schools ask us</h2>
    <div class="faq">
      <details><summary>How much does Rinda cost?</summary><p>Every school is different, so we price by school size and the modules you need. <a href="pricing.php">Tell us about your school</a> and we'll send you a clear quote.</p></details>
      <details><summary>Do parents need to install an app?</summary><p>No. The parent portal opens in any phone browser. Parents who want an app icon can add it to their home screen on Android or iPhone.</p></details>
      <details><summary>Must students have a portal too?</summary><p>No, it is your choice. The student portal is off until you switch it on, for the classes you choose. Students sign in with their admission number and a private PIN.</p></details>
      <details><summary>Can we keep our own report card format?</summary><p>Yes. You can design it yourself with drag and drop, or upload a photo of your present one and place everything on top of it.</p></details>
      <details><summary>Can we bring our existing records?</summary><p>Yes. We help you bring in students, classes, staff and fees, so you start with your real data and not a blank page.</p></details>
      <details><summary>Does it follow the Nigerian curriculum?</summary><p>Yes. The NERDC curriculum from Primary One to SSS Three is included, and you can add your own subjects, such as Islamiyyah studies.</p></details>
      <details><summary>Who can see what?</summary><p>Owners, administrators, teachers, parents, students and applicants each have their own portal. Owners choose who can open the staff and admin portals, and what administrators may change.</p></details>
      <details><summary>Will you train our staff?</summary><p>Yes. Setup and training are part of getting started, and our team is a message away when you need help.</p></details>
    </div>
  </div>
</section>
<?php
closing('See it with your own school in mind', 'Try the demo school now, or book a call and we\'ll show you around.', [['Try the demo', SITE_DEMO], ['Book a free demo', 'contact.php?topic=demo']]);
site_footer();
