<?php
require __DIR__ . '/includes/layout.php';
site_header('index', 'Home', 'Rinda is a joyful, all-in-one school management system from Kaduna, Nigeria: admissions, results, fees, staff, lessons with AI lesson plans, and a parent portal that works on any phone.');
?>
<section class="hero">
  <?php hero_doodles(); ?>
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <span class="pill"><span class="dot"></span><span data-greet>Hello!</span>&nbsp;Welcome to Rinda</span>
      <h1>Run your whole school with <?= underline('joy') ?></h1>
      <p class="lead">Rinda brings admissions, classes, results, fees, staff, lessons and parents together in one friendly place, so your team spends less time on paperwork and more time on children.</p>
      <div class="hero-cta">
        <a class="btn btn-sun btn-lg" href="contact.php?topic=demo">Book a free demo</a>
        <a class="btn btn-ghost btn-lg" href="features.php">See every feature</a>
      </div>
      <ul class="ticks">
        <li>Built for Nigerian schools</li>
        <li>Works on any phone</li>
        <li>Setup and training included</li>
      </ul>
    </div>
    <div class="hero-art">
      <?= browser_shot('dash.jpg', 'Rinda dashboard showing students, teachers, classes and parents at a glance') ?>
      <?= phone_shot('parent.jpg', 'Rinda parent portal on a phone') ?>
      <div class="sticker bob" style="left:-26px;bottom:18%;--r:-4deg"><span class="ic c-mint"><?= icon('award') ?></span><span>Report cards<small>compiled in one click</small></span></div>
      <div class="sticker bob2" style="right:16%;top:-22px;--r:3deg"><span class="ic c-pink"><?= icon('wallet') ?></span><span>Fees &amp; invoices<small>always up to date</small></span></div>
    </div>
  </div>
  <?= hero_wave() ?>
</section>

<section class="section" style="padding-top:40px">
  <div class="wrap center">
    <p class="muted reveal">Everything a school runs on, in one place</p>
    <div class="strip">
      <?php foreach ([['🎒', 'Admissions'], ['📚', 'Classes & subjects'], ['📝', 'Results'], ['💳', 'Fees'], ['🧑‍🏫', 'Staff & HR'], ['🖐️', 'Fingerprint attendance'], ['🤖', 'AI lesson plans'], ['🚌', 'Transport'], ['🍲', 'Meals'], ['🏠', 'Hostel'], ['🛍️', 'School shop'], ['💬', 'Messages']] as $i => [$em, $t]): ?>
        <span class="chip reveal d<?= $i % 5 ?>"><span class="em"><?= $em ?></span><?= e($t) ?></span>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">one school, five doors</span>
      <h2>A portal for everyone in your school</h2>
      <p>Each person signs in to their own portal and sees only what they need. The school decides who can do what.</p>
    </div>
    <div class="portals">
      <?php foreach ([
        ['c-indigo', 'school', 'Owners & heads', 'The full picture: every module, settings and permissions.'],
        ['c-blue', 'briefcase', 'Administrators', 'Fees, invoices, expenses, calendar, notices and services.'],
        ['c-mint', 'book', 'Teachers', 'Classes, attendance, marks, lessons and assignments.'],
        ['c-pink', 'heart', 'Parents', 'Results, invoices, timeline and the school store on their phone.'],
        ['c-sun', 'form', 'Applicants', 'Apply online, upload documents and track the application.'],
      ] as $i => [$c, $ic, $t, $d]): ?>
        <div class="portal reveal d<?= $i ?>"><div class="ic <?= $c ?>"><?= icon($ic) ?></div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div>
      <?php endforeach; ?>
    </div>
    <p class="center" style="margin-top:28px"><a class="btn btn-outline" href="who-its-for.php">How each portal helps →</a></p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="show">
      <div class="reveal">
        <span class="eyebrow">results day, sorted</span>
        <h2>From marks to report cards without the late nights</h2>
        <p>Teachers enter continuous assessment and exam marks by subject or by student. Rinda adds them up, ranks, and compiles printable report cards with remarks, ready for parents to see online.</p>
        <ul class="checks">
          <li>Mark by subject or by student, with your own assessment columns</li>
          <li>Teacher and head teacher remarks on every report card</li>
          <li>Past results stay available, term after term</li>
          <li>Question bank for building tests</li>
        </ul>
        <a href="features.php#results" class="btn btn-outline">More about results</a>
      </div>
      <div class="art reveal d2">
        <?= browser_shot('assess.jpg', 'Assigned subjects ready for marking in Rinda', 'school.rinda.app/assessments') ?>
        <span class="scribble hide-sm" style="left:-10px;bottom:-46px">click, mark, done! <svg viewBox="0 0 60 40"><path d="M2 30C20 34 40 26 52 8M44 8h8v8"/></svg></span>
      </div>
    </div>

    <div class="show flip">
      <div class="reveal">
        <span class="eyebrow">money matters</span>
        <h2>Fees, invoices and expenses that add up</h2>
        <p>Set fees per class and term, raise invoices for every student, record payments and see what is still owed. Track school expenses and watch collections grow on the finance dashboard.</p>
        <ul class="checks">
          <li>Fee plans for each class, term and service</li>
          <li>Invoices and reminders parents can see on their phone</li>
          <li>Expense tracking with a clear breakdown</li>
          <li>Bank details and payment links set once in Settings</li>
        </ul>
        <a href="features.php#finance" class="btn btn-outline">More about finance</a>
      </div>
      <div class="art reveal d2">
        <?= browser_shot('admin-dash.jpg', 'Rinda finance dashboard with fees collection trend and expenses breakdown', 'school.rinda.app/administration') ?>
      </div>
    </div>

    <div class="show">
      <div class="reveal">
        <span class="eyebrow">lesson magic ✨</span>
        <h2>Lessons, curriculum and AI lesson plans</h2>
        <p>Browse the NERDC curriculum from Primary One to SSS Three, generate lesson plans and notes with AI, and share video, audio and documents with your classes.</p>
        <ul class="checks">
          <li>Nigerian curriculum built in, class by class</li>
          <li>AI-assisted lesson plans and lesson content</li>
          <li>Video, audio and document library with a file manager</li>
        </ul>
        <a href="features.php#lms" class="btn btn-outline">More about lessons</a>
      </div>
      <div class="art reveal d2">
        <?= browser_shot('curr.jpg', 'NERDC curriculum classes in the Rinda learning module', 'school.rinda.app/lms/curriculum') ?>
      </div>
    </div>

    <div class="show flip">
      <div class="reveal">
        <span class="eyebrow">parents, in the loop</span>
        <h2>A parent portal that fits in a pocket</h2>
        <p>Parents see each of their children, results, invoices and the school timeline from their phone. They can apply for admission, subscribe to transport or meals, and order from the school store.</p>
        <ul class="checks">
          <li>All their children in one account</li>
          <li>Invoices, results and notices in one tap</li>
          <li>Messages and announcements from the school</li>
        </ul>
        <a href="features.php#parents" class="btn btn-outline">More about the parent portal</a>
      </div>
      <div class="art phones reveal d2">
        <?= phone_shot('parent.jpg', 'Parent dashboard listing two children and their invoices') ?>
        <?= phone_shot('pinv.jpg', 'Parent view of their children\'s invoices') ?>
      </div>
    </div>
  </div>
</section>

<section class="section tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">and so much more</span>
      <h2>Everything your school runs on</h2>
      <p>Rinda grew up inside real schools, so it covers the everyday jobs that other systems forget.</p>
    </div>
    <div class="cards">
      <?php foreach ([
        ['c-indigo', 'users', 'Students & admissions', 'Online applications, admission numbers, classes, sections, groups and parent links.'],
        ['c-mint', 'trend', 'Promotion in minutes', 'Move the whole school to the next class at the end of the session, with a preview and undo.'],
        ['c-cyan', 'finger', 'Staff attendance', 'Mark attendance by hand or sync fingerprint devices, then report by department.'],
        ['c-orange', 'briefcase', 'HR & payroll', 'Staff directory, departments, leave requests, payroll and penalties.'],
        ['c-blue', 'calendar', 'Calendar & notices', 'Classes, exams, holidays, meetings and online events, plus a notice board.'],
        ['c-pink', 'chat', 'Messages & live chat', 'Notify parents, teachers, staff or students, or chat with them directly.'],
        ['c-sun', 'bus', 'Transport, meals & hostel', 'Routes, vehicles, drivers, breakfast and lunch plans, rooms and members.'],
        ['c-violet', 'bag', 'School shop', 'Sell uniforms and books. Parents order from the store, you track orders.'],
        ['c-indigo', 'cog', 'Your school, your way', 'Your logo, school details, terms, payment links and staff permissions.'],
      ] as $i => [$c, $ic, $t, $d]): ?>
        <div class="card reveal d<?= $i % 3 ?>"><div class="ic <?= $c ?>"><?= icon($ic) ?></div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div>
      <?php endforeach; ?>
    </div>
    <p class="center" style="margin-top:34px"><a class="btn btn-primary" href="features.php">Explore all features</a></p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">easy as 1, 2, 3, 4</span>
      <h2>Getting started is simple</h2>
    </div>
    <div class="steps">
      <div class="step reveal"><h3>Say hello</h3><p>Tell us about your school using the contact form. We'll set up a call at a time that suits you.</p></div>
      <div class="step reveal d1"><h3>See it live</h3><p>We walk you through Rinda with a demo school, and answer every question.</p></div>
      <div class="step reveal d2"><h3>We set you up</h3><p>We bring in your classes, students, staff and fees, and add your logo and colours.</p></div>
      <div class="step reveal d3"><h3>Train &amp; launch</h3><p>Your admins, teachers and parents learn the ropes, and we stay close for support.</p></div>
    </div>
  </div>
</section>

<section class="section tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">good questions</span>
      <h2>Frequently asked questions</h2>
    </div>
    <div class="faq reveal">
      <details><summary>How much does Rinda cost?</summary><p>Every school is different, so we price by school size and the modules you need. <a href="pricing.php">Tell us about your school</a> and we'll send you a clear quote.</p></details>
      <details><summary>Do parents need to install an app?</summary><p>No. The parent portal works in any phone browser. Parents sign in with the email and password the school gives them.</p></details>
      <details><summary>Can we bring our existing records?</summary><p>Yes. We help you bring in students, classes, staff and fee structures so you start with your real data, not a blank page.</p></details>
      <details><summary>Does it follow the Nigerian curriculum?</summary><p>Yes. The learning module includes the NERDC curriculum from Primary One to SSS Three, and you can add your own subjects such as Islamiyyah studies.</p></details>
      <details><summary>Who can see what?</summary><p>Each person has their own portal: owners, administrators, teachers, parents and applicants. Owners can set permissions for every staff account.</p></details>
      <details><summary>Will you train our staff?</summary><p>Yes. Setup and training are part of getting started, and our team in Kaduna is a message away when you need help.</p></details>
    </div>
  </div>
</section>

<section class="section" style="padding-bottom:0">
  <div class="wrap">
    <div class="cta reveal">
      <?php hero_doodles(false); ?>
      <div style="position:relative;z-index:2">
        <span class="eyebrow light">ready when you are</span>
        <h2>Bring a little joy to school admin</h2>
        <p>Book a free demo and see how Rinda would work for your school.</p>
        <div class="hero-cta">
          <a class="btn btn-sun btn-lg" href="contact.php?topic=demo">Book a free demo</a>
          <a class="btn btn-ghost btn-lg" href="pricing.php">Ask for pricing</a>
        </div>
      </div>
    </div>
  </div>
</section>
<?php site_footer(); ?>
