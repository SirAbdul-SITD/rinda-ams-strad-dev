<?php
require __DIR__ . '/includes/layout.php';
site_header('about', 'About', 'Rinda is made by STRAD Africa in Kaduna, Nigeria, to make school management simple and joyful.');
page_hero('our story', 'Made in Kaduna, for ' . underline('schools'), 'Rinda is built by ' . SITE_COMPANY . ', a team in Kaduna, Nigeria, that believes school admin should feel light, so teachers and leaders can focus on children.');
?>
<section class="section" style="padding-top:30px">
  <div class="wrap">
    <div class="show">
      <div class="reveal">
        <span class="eyebrow">why we built Rinda</span>
        <h2>Schools deserve tools that feel good to use</h2>
        <p>Too many schools juggle registers, spreadsheets, receipt books and WhatsApp groups. Results take weeks, fees are hard to follow, and parents are left guessing.</p>
        <p>We built Rinda inside real schools to fix that: one friendly system for admissions, results, fees, staff, lessons and parents, designed for the way Nigerian schools actually work, from Islamiyyah classes to school shuttles.</p>
      </div>
      <div class="art reveal d2"><?= browser_shot('calendar.jpg', 'Rinda academic calendar') ?></div>
    </div>
  </div>
</section>

<section class="section tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">what we care about</span>
      <h2>Our values</h2>
    </div>
    <div class="values">
      <div class="card reveal"><div class="ic c-sun"><?= icon('spark') ?></div><h3>Joy</h3><p>Software for schools should be cheerful, clear and kind.</p></div>
      <div class="card reveal d1"><div class="ic c-blue"><?= icon('users') ?></div><h3>Close support</h3><p>We train your team and stay close after launch.</p></div>
      <div class="card reveal d2"><div class="ic c-mint"><?= icon('shield') ?></div><h3>Trust</h3><p>Children's data is precious. We guard it carefully.</p></div>
      <div class="card reveal d3"><div class="ic c-pink"><?= icon('heart') ?></div><h3>Local first</h3><p>Built for Nigerian schools, curricula and families.</p></div>
    </div>
  </div>
</section>

<section class="section" style="padding-bottom:0">
  <div class="wrap">
    <div class="cta reveal">
      <?php hero_doodles(false); ?>
      <div style="position:relative;z-index:2">
        <h2>Come and say hello</h2>
        <p><?= e(SITE_EMAIL) ?> · <?= e(SITE_LOCATION) ?></p>
        <div class="hero-cta"><a class="btn btn-sun btn-lg" href="contact.php">Contact us</a></div>
      </div>
    </div>
  </div>
</section>
<?php site_footer(); ?>
