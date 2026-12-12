<?php
require __DIR__ . '/includes/layout.php';
site_header('privacy', 'Privacy', 'How the Rinda website handles the details you send us.');
page_hero('plain and simple', 'Privacy', 'How this website handles the details you share with us.');
?>
<section class="section" style="padding-top:30px">
  <div class="wrap prose reveal">
    <h2>What we collect</h2>
    <p>When you send the contact or pricing form, we receive the details you type: your name, email, phone number, school, role, school size and message. We also record the date and time of your message.</p>
    <h2>How we use it</h2>
    <ul>
      <li>To reply to you and arrange a demo or quote.</li>
      <li>To keep a record of our conversation with your school.</li>
    </ul>
    <p>We don't sell your details or share them with advertisers.</p>
    <h2>Cookies</h2>
    <p>This website uses one session cookie to protect the contact form from abuse. We don't use tracking or advertising cookies.</p>
    <h2>School data in Rinda</h2>
    <p>Data your school stores in Rinda belongs to your school. We process it only to provide the service, and handle it in line with the Nigeria Data Protection Act. Your agreement with us sets out the details.</p>
    <h2>Your choices</h2>
    <p>You can ask us to see, correct or delete the details you sent us at any time. Email <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>.</p>
    <p class="muted small"><?= e(SITE_COMPANY) ?>, <?= e(SITE_LOCATION) ?>.</p>
  </div>
</section>
<?php site_footer(); ?>
