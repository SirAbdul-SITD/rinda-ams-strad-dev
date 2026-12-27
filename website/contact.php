<?php
require __DIR__ . '/includes/layout.php';
$topic = is_string($_GET['topic'] ?? null) ? $_GET['topic'] : 'general';
site_header('contact', 'Contact', 'Contact the Rinda team in Kaduna, Nigeria. Book a demo, ask about pricing or get help with your account.');
page_hero($topic === 'demo' ? 'Book a free demo' : 'Talk to us', 'Send us a message and a real person from our team will reply, usually within one working day.');
?>
<section class="section tight">
  <div class="wrap form-wrap">
    <div>
      <h2 class="h-sm">Reach us directly</h2>
      <dl class="defs single">
        <div><dt>Email</dt><dd><a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></dd></div>
        <div><dt>Where we are</dt><dd><?= e(SITE_LOCATION) ?></dd></div>
        <div><dt>When we reply</dt><dd>Monday to Friday, usually within one working day</dd></div>
      </dl>
      <h2 class="h-sm">In a demo we'll</h2>
      <?= checks(['Show you every portal with a demo school', 'Talk through how your school runs today', 'Explain setup, training and pricing']) ?>
    </div>
    <div class="form-card">
      <h2 class="h-sm">Send a message</h2>
      <?php contact_form($topic); ?>
    </div>
  </div>
</section>
<?php site_footer(); ?>
