<?php
require __DIR__ . '/includes/layout.php';
site_header('features', 'Features', 'Every Rinda feature: admissions, academics, promotion, results and report cards, fees and invoices, HR and fingerprint attendance, lessons and AI lesson plans, messages, transport, meals, hostel, school shop, parent portal and settings.');

$toc = [
    'academics' => 'Academics',
    'results'   => 'Results',
    'finance'   => 'Finance',
    'hr'        => 'Staff & HR',
    'lms'       => 'Lessons',
    'messages'  => 'Messages',
    'services'  => 'Services',
    'shop'      => 'Shop',
    'parents'   => 'Parent portal',
    'settings'  => 'Settings',
];
$tocHtml = '<nav class="toc" aria-label="Features on this page">';
foreach ($toc as $id => $label) {
    $tocHtml .= '<a href="#' . e($id) . '">' . e($label) . '</a>';
}
$tocHtml .= '</nav>';

page_hero('the whole toolbox', 'Everything your school needs, ' . underline('nicely') . ' organised', 'Rinda is made of friendly modules that work together. Here is a tour of each one, with screenshots from a demo school.', $tocHtml);

function mods(array $items): void
{
    echo '<div class="mod-grid">';
    foreach ($items as $i => [$em, $t, $d]) {
        echo '<div class="mod reveal d' . ($i % 4) . '"><span class="em">' . $em . '</span><div><b>' . e($t) . '</b><span>' . e($d) . '</span></div></div>';
    }
    echo '</div>';
}
?>

<section class="section" style="padding-top:30px">
  <div class="wrap">

    <div class="show anchor" id="academics">
      <div class="reveal">
        <span class="eyebrow">academics</span>
        <h2>Students, classes and admissions</h2>
        <p>Keep every student record in one place, from the first application to graduation. Organise classes, sections, subjects and groups exactly the way your school works.</p>
        <ul class="checks">
          <li>Student profiles with admission numbers, class, parents and documents</li>
          <li>Online applications with a review and admission workflow</li>
          <li>Classes, sections, subjects, student groups and class teachers</li>
          <li>Disable or remove students safely, and link students to parents</li>
        </ul>
      </div>
      <div class="art reveal d2"><?= browser_shot('students.jpg', 'Active students list with admission numbers, classes and addresses', 'school.rinda.app/academics/students') ?></div>
    </div>

    <div class="show flip">
      <div class="reveal">
        <span class="eyebrow">end of session</span>
        <h2>Promote the whole school in minutes</h2>
        <p>Choose where each class goes, preview who will move, then confirm. Rinda moves every class in the right order so nobody is promoted twice, and the latest promotion can be undone.</p>
        <ul class="checks">
          <li>Whole-school or one-class promotion</li>
          <li>Graduating classes and students who repeat</li>
          <li>Islamiyyah classes promoted alongside</li>
          <li>Your class mapping is remembered for next year</li>
        </ul>
      </div>
      <div class="art reveal d2"><?= browser_shot('promo.jpg', 'Promote students page mapping each class to the next', 'school.rinda.app/academics/promotion') ?></div>
    </div>

    <div class="show anchor" id="results">
      <div class="reveal">
        <span class="eyebrow">assessments</span>
        <h2>Results and report cards</h2>
        <p>Teachers record marks for each subject. Rinda totals the scores, adds remarks and compiles report cards you can print or share with parents online.</p>
        <ul class="checks">
          <li>Mark by subject or by student</li>
          <li>Process and compile results for the whole class</li>
          <li>Teacher and principal remarks</li>
          <li>Edit past results and keep a full history</li>
          <li>Question bank for tests and exams</li>
        </ul>
      </div>
      <div class="art reveal d2"><?= browser_shot('assess.jpg', 'Assessment module listing subjects and assigned teachers', 'school.rinda.app/assessments') ?></div>
    </div>

    <div class="show flip anchor" id="finance">
      <div class="reveal">
        <span class="eyebrow">finance</span>
        <h2>Fees, invoices and expenses</h2>
        <p>Set fees per class and term, invoice every student and record payments. The finance dashboard shows collections by session and term, and where money is being spent.</p>
        <ul class="checks">
          <li>General fees by class with first, second and third term amounts</li>
          <li>Student invoices with paid and outstanding totals</li>
          <li>Invoice reminders for parents</li>
          <li>School expenses with categories and a breakdown chart</li>
        </ul>
      </div>
      <div class="art reveal d2"><?= browser_shot('fees.jpg', 'General fees for each class and term', 'school.rinda.app/administration/fees') ?></div>
    </div>

    <div class="show anchor">
      <div class="reveal">
        <span class="eyebrow">school life</span>
        <h2>Academic calendar and notice board</h2>
        <p>Plan the term on a colourful calendar: classes, exams, holidays, meetings and online events with a meeting link. Post notices for students, staff and parents.</p>
        <ul class="checks">
          <li>Week and term views with event types</li>
          <li>Online events with meeting links</li>
          <li>Notices targeted to students, staff or parents</li>
        </ul>
      </div>
      <div class="art reveal d2"><?= browser_shot('calendar.jpg', 'Academic calendar week view with tests, meetings and holidays', 'school.rinda.app/administration/calendar') ?></div>
    </div>

    <div class="show flip anchor" id="hr">
      <div class="reveal">
        <span class="eyebrow">staff &amp; HR</span>
        <h2>Staff, attendance, leave and payroll</h2>
        <p>Look after your team with a staff directory, departments and designations. Mark attendance or sync it from fingerprint devices, handle leave requests and run payroll.</p>
        <ul class="checks">
          <li>Fingerprint attendance device sync</li>
          <li>Attendance reports by date range and department</li>
          <li>Leave categories, requests and approvals</li>
          <li>Payroll, penalties and penalty types</li>
        </ul>
      </div>
      <div class="art reveal d2"><?= browser_shot('hr.jpg', 'HR dashboard with staff totals, departments and attendance trend', 'school.rinda.app/hr') ?></div>
    </div>

    <div class="show anchor" id="lms">
      <div class="reveal">
        <span class="eyebrow">learning</span>
        <h2>Lessons, curriculum and AI lesson plans</h2>
        <p>Rinda's learning module includes the NERDC curriculum from Primary One to SSS Three. Generate lesson plans and notes with AI, then share videos, audio and documents with students.</p>
        <ul class="checks">
          <li>NERDC curriculum browser, class by class</li>
          <li>AI-generated lesson plans and lesson content you can edit</li>
          <li>Video, audio and document libraries</li>
          <li>Courses and a school-wide file manager</li>
        </ul>
      </div>
      <div class="art reveal d2"><?= browser_shot('curr.jpg', 'Nigerian curriculum list from Primary One to SSS Three', 'school.rinda.app/lms/curriculum') ?></div>
    </div>

    <div class="show flip">
      <div class="reveal">
        <span class="eyebrow">for teachers</span>
        <h2>A teacher portal that saves time</h2>
        <p>Teachers sign in to their own portal to see their classes and subjects, mark student attendance, enter marks, set assignments, upload materials and request leave.</p>
        <ul class="checks">
          <li>My students, subjects and classes</li>
          <li>Student attendance with history</li>
          <li>Assignments, materials and a question bank</li>
        </ul>
      </div>
      <div class="art reveal d2"><?= browser_shot('staff.jpg', 'Teacher portal dashboard with quick actions', 'school.rinda.app/staff') ?></div>
    </div>

    <div class="show anchor" id="messages">
      <div class="reveal">
        <span class="eyebrow">messages</span>
        <h2>Notifications and live chat</h2>
        <p>Send announcements to parents, teachers, staff or students, or start a live chat when someone needs to reply. Support tickets keep requests from getting lost.</p>
        <ul class="checks">
          <li>One-way notifications for announcements</li>
          <li>Two-way live chat</li>
          <li>Email notifications from your school's address</li>
          <li>Support tickets</li>
        </ul>
      </div>
      <div class="art reveal d2"><?= browser_shot('msgs.jpg', 'Messages module with audiences for parents, teachers, staff and students', 'school.rinda.app/messages') ?></div>
    </div>

    <div class="anchor" id="services" style="margin-bottom:110px">
      <div class="section-head reveal" style="margin-bottom:10px">
        <span class="eyebrow">beyond the classroom</span>
        <h2>School services, all handled</h2>
        <p>Parents subscribe from their portal, and you see members, payments and plans in one place.</p>
      </div>
      <?php mods([
        ['🚌', 'Transport', 'Vehicles, drivers, routes, shuttle plans and members.'],
        ['🍳', 'Breakfast', 'Plans, subscriptions and payments.'],
        ['🍲', 'Lunch', 'Meal plans and who has paid.'],
        ['🏠', 'Hostel', 'Room types, rooms and boarders.'],
        ['🌱', 'IEP', 'Individual education programmes and members.'],
        ['🤝', 'Shadow support', 'Shadow teacher programmes and payments.'],
        ['🕌', 'Islamiyyah', 'Enrolment, classes, fees and promotion.'],
        ['📅', 'Teachers\' attendance', 'Daily teacher attendance for administrators.'],
      ]); ?>
    </div>

    <div class="show flip anchor" id="shop">
      <div class="reveal">
        <span class="eyebrow">school shop</span>
        <h2>Uniforms, books and more</h2>
        <p>List products with prices and stock, organise them in categories and manage orders. Parents shop from the store in their portal.</p>
        <ul class="checks">
          <li>Products with images, prices and stock</li>
          <li>Categories and order tracking</li>
          <li>Parents order from their phone</li>
        </ul>
      </div>
      <div class="art reveal d2"><?= browser_shot('shop.jpg', 'School shop products page', 'school.rinda.app/shop') ?></div>
    </div>

    <div class="show anchor" id="parents">
      <div class="reveal">
        <span class="eyebrow">parent portal</span>
        <h2>Parents stay close, from their phone</h2>
        <p>Every parent gets a simple, mobile-friendly portal for all their children. No app to install.</p>
        <ul class="checks">
          <li>Children, results and performance</li>
          <li>Invoices and payment details</li>
          <li>Apply for admission and upload documents</li>
          <li>Subscribe to transport, meals, IEP, shadow and Islamiyyah</li>
          <li>Academic timeline, messages and the school store</li>
        </ul>
      </div>
      <div class="art phones reveal d2">
        <?= phone_shot('parent.jpg', 'Parent portal dashboard') ?>
        <?= phone_shot('plogin.jpg', 'Parent portal sign-in page') ?>
      </div>
    </div>

    <div class="show flip anchor" id="settings">
      <div class="reveal">
        <span class="eyebrow">settings</span>
        <h2>Make it yours</h2>
        <p>Upload your logo and it appears on every sidebar, login page, report card and browser tab. Set your school's name, email, address, current term, bank details, payment links and who can do what.</p>
        <ul class="checks">
          <li>School logo and details</li>
          <li>Academic years and the current term</li>
          <li>Bank details and payment links</li>
          <li>Permissions for every staff account</li>
        </ul>
      </div>
      <div class="art reveal d2"><?= browser_shot('settings.jpg', 'School settings with logo upload, school name, email and address', 'school.rinda.app/settings') ?></div>
    </div>

    <div class="show">
      <div class="reveal">
        <span class="eyebrow">first impressions</span>
        <h2>Sign-in pages that make people smile</h2>
        <p>Every portal opens with a cheerful, animated welcome in your school's name and logo, with a fresh quote to start the day. They work just as well on a phone.</p>
      </div>
      <div class="art reveal d2"><?= browser_shot('login.jpg', 'Animated Rinda sign-in page with classroom doodles', 'school.rinda.app/login') ?></div>
    </div>

  </div>
</section>

<section class="section" style="padding-bottom:0">
  <div class="wrap">
    <div class="cta reveal">
      <?php hero_doodles(false); ?>
      <div style="position:relative;z-index:2">
        <h2>See Rinda with your own eyes</h2>
        <p>We'll show you around a demo school and answer every question.</p>
        <div class="hero-cta"><a class="btn btn-sun btn-lg" href="contact.php?topic=demo">Book a free demo</a></div>
      </div>
    </div>
  </div>
</section>
<?php site_footer(); ?>
