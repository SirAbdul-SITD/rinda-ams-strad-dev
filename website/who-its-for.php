<?php
require __DIR__ . '/includes/layout.php';
site_header('who', 'Who it\'s for', 'Rinda gives school owners, administrators, teachers, parents and applicants each their own portal.');
page_hero('made for people', 'Something for ' . underline('everyone') . ' at school', 'Rinda has a portal for each person in your school community, so everyone sees what matters to them and nothing they don\'t need.');

$people = [
    ['c-indigo', 'school', 'Proprietors & head teachers', 'See the whole school at a glance and make decisions with real numbers.', [
        'Dashboards for students, staff, finance and learning',
        'Settings, school details, logo and terms',
        'Permissions for every staff account',
        'End-of-session promotion with preview and undo',
    ], 'dash.jpg', 'Super admin dashboard'],
    ['c-blue', 'briefcase', 'Administrators & bursars', 'Keep money and services running smoothly.', [
        'Fees, invoices, payments and reminders',
        'Expenses with a clear breakdown',
        'Calendar, notice board and messages',
        'Transport, meals, hostel and special programmes',
    ], 'admin-dash.jpg', 'Administrator finance dashboard'],
    ['c-mint', 'book', 'Teachers', 'Spend less time on records and more time teaching.', [
        'Your classes, students and subjects',
        'Student attendance and marks entry',
        'Assignments, materials and question bank',
        'AI lesson plans from the NERDC curriculum',
    ], 'staff.jpg', 'Teacher portal'],
];
?>
<section class="section" style="padding-top:30px">
  <div class="wrap">
    <?php foreach ($people as $i => [$c, $ic, $t, $lead, $list, $img, $alt]): ?>
      <div class="show<?= $i % 2 ? ' flip' : '' ?>">
        <div class="reveal">
          <div class="ic <?= $c ?>"><?= icon($ic) ?></div>
          <h2 style="margin-top:16px"><?= e($t) ?></h2>
          <p><?= e($lead) ?></p>
          <ul class="checks"><?php foreach ($list as $li): ?><li><?= e($li) ?></li><?php endforeach; ?></ul>
        </div>
        <div class="art reveal d2"><?= browser_shot($img, $alt) ?></div>
      </div>
    <?php endforeach; ?>

    <div class="show flip">
      <div class="reveal">
        <div class="ic c-pink"><?= icon('heart') ?></div>
        <h2 style="margin-top:16px">Parents</h2>
        <p>Follow every child's learning journey from a phone, with no app to install.</p>
        <ul class="checks">
          <li>Results, performance and the academic timeline</li>
          <li>Invoices and how to pay</li>
          <li>Transport, meals and programme subscriptions</li>
          <li>The school store and messages from school</li>
        </ul>
      </div>
      <div class="art phones reveal d2">
        <?= phone_shot('parent.jpg', 'Parent dashboard on a phone') ?>
        <?= phone_shot('pinv.jpg', 'Parent invoices on a phone') ?>
      </div>
    </div>

    <div class="show">
      <div class="reveal">
        <div class="ic c-sun"><?= icon('form') ?></div>
        <h2 style="margin-top:16px">New families</h2>
        <p>Applying to your school is easy and paper-free.</p>
        <ul class="checks">
          <li>Apply online for one or more children</li>
          <li>Upload birth certificates and past results</li>
          <li>Check application status at any time</li>
          <li>Your team reviews and admits in a few clicks</li>
        </ul>
      </div>
      <div class="art reveal d2">
        <div class="cards" style="grid-template-columns:1fr">
          <div class="card"><div class="ic c-sun"><?= icon('form') ?></div><h3>Online applications</h3><p>New families apply on the web, your team gets notified by email, and every application shows up under Admissions → Applications for review.</p></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">any kind of school</span>
      <h2>Ready for the way you teach</h2>
    </div>
    <div class="cards">
      <div class="card reveal"><div class="ic c-cyan"><?= icon('school') ?></div><h3>Nursery &amp; primary</h3><p>Creche to Primary Six, with parents kept close every step of the way.</p></div>
      <div class="card reveal d1"><div class="ic c-indigo"><?= icon('award') ?></div><h3>Secondary schools</h3><p>JSS and SSS classes, subjects, results and report cards that scale.</p></div>
      <div class="card reveal d2"><div class="ic c-mint"><?= icon('book') ?></div><h3>Islamiyyah &amp; boarding</h3><p>Islamiyyah classes and fees, hostel rooms and boarders, all in one system.</p></div>
    </div>
  </div>
</section>

<section class="section" style="padding-bottom:0">
  <div class="wrap">
    <div class="cta reveal">
      <?php hero_doodles(false); ?>
      <div style="position:relative;z-index:2">
        <h2>Let's find the right setup for your school</h2>
        <div class="hero-cta"><a class="btn btn-sun btn-lg" href="contact.php?topic=demo">Talk to us</a></div>
      </div>
    </div>
  </div>
</section>
<?php site_footer(); ?>
