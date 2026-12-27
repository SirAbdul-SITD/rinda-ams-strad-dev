<?php
require __DIR__ . '/includes/layout.php';
site_header('about', 'About', 'Rinda is made by STRAD Africa in Kaduna, Nigeria, to make running a school simpler.');
page_hero('Made in Kaduna, for schools', 'Rinda is built by ' . SITE_COMPANY . ', a team in Kaduna, Nigeria, that believes school admin should feel light, so teachers and leaders can focus on children.');
?>
<section class="section tight">
  <div class="wrap split story">
    <div class="prose">
      <h2>Why we built it</h2>
      <p>Too many schools juggle registers, spreadsheets, receipt books and WhatsApp groups. Results take weeks, fees are hard to follow, and parents are left guessing.</p>
      <p>We built Rinda inside real schools to fix that: one system for admissions, results, fees, staff, lessons and parents, designed for the way Nigerian schools actually work, from Islamiyyah classes to the school bus.</p>
    </div>
    <?= screen('calendar', 'Rinda academic calendar for a demo school') ?>
  </div>
</section>

<section class="section white">
  <div class="wrap">
    <div class="head"><h2>What we care about</h2></div>
    <div class="trio four">
      <div><h3>Joy</h3><p>Software for schools should be cheerful, clear and kind.</p></div>
      <div><h3>Close support</h3><p>We train your team and stay close after launch.</p></div>
      <div><h3>Trust</h3><p>Children's data is precious. We guard it carefully.</p></div>
      <div><h3>Local first</h3><p>Built for Nigerian schools, curricula and families.</p></div>
    </div>
  </div>
</section>
<?php
closing('Come and say hello', SITE_EMAIL . ', ' . SITE_LOCATION, [['Contact us', 'contact.php']]);
site_footer();
