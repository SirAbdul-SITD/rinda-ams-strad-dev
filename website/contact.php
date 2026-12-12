<?php
require __DIR__ . '/includes/layout.php';
$topic = (string) ($_GET['topic'] ?? 'general');
site_header('contact', 'Contact', 'Contact the Rinda team in Kaduna, Nigeria. Book a demo, ask about pricing or get help with your account.');
page_hero('we\'d love to hear from you', $topic === 'demo' ? 'Book a ' . underline('free demo') : 'Let\'s ' . underline('talk'), 'Send us a message and a real person from our team will reply, usually within one working day.');
?>
<section class="section" style="padding-top:30px">
  <div class="wrap form-wrap">
    <div class="reveal">
      <h2 style="font-size:1.8rem">Reach us directly</h2>
      <ul class="info-list">
        <li><span class="ic c-blue"><?= icon('mail') ?></span><span><b>Email</b><a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></span></li>
        <li><span class="ic c-pink"><?= icon('pin') ?></span><span><b>Where we are</b><?= e(SITE_LOCATION) ?></span></li>
        <li><span class="ic c-mint"><?= icon('clock') ?></span><span><b>When we reply</b>Monday to Friday, usually within one working day</span></li>
      </ul>
      <h3>In a demo we'll</h3>
      <ul class="checks">
        <li>Show you every portal with a demo school</li>
        <li>Talk through how your school runs today</li>
        <li>Explain setup, training and pricing</li>
      </ul>
    </div>
    <div class="form-card reveal d2">
      <h2 style="font-size:1.8rem">Send a message</h2>
      <?php contact_form($topic); ?>
    </div>
  </div>
</section>
<?php site_footer(); ?>
