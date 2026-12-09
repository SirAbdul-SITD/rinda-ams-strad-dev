<?php
require __DIR__ . '/includes/layout.php';
site_header('pricing', 'Pricing', 'Rinda pricing is tailored to your school\'s size and the modules you need. Tell us about your school for a clear quote.');
page_hero('fair and simple', 'Pricing that fits ' . underline('your school'), 'Every school is different, so we don\'t make you squeeze into a plan. Tell us about yours and we\'ll send a clear quote, usually within one working day.');
?>
<section class="section" style="padding-top:30px">
  <div class="wrap form-wrap">
    <div class="reveal">
      <span class="price-note">What shapes your quote</span>
      <div class="plan-list">
        <div class="plan"><span class="em">🎒</span><div><b>Number of students</b><p>Small schools and large groups are priced fairly for their size.</p></div></div>
        <div class="plan"><span class="em">🧩</span><div><b>The modules you need</b><p>Start with academics, results and fees, and add HR, lessons, services or the shop when you're ready.</p></div></div>
        <div class="plan"><span class="em">🏫</span><div><b>One school or several</b><p>Running more than one campus? We'll set up each one and price them together.</p></div></div>
        <div class="plan"><span class="em">🚀</span><div><b>Setup &amp; training</b><p>Bringing in your records, your logo and details, and training for your team.</p></div></div>
      </div>
      <h3>Every school gets</h3>
      <ul class="checks">
        <li>All five portals: owners, admins, teachers, parents, applicants</li>
        <li>Free updates and new features</li>
        <li>Friendly support from our team in Kaduna</li>
        <li>Your data stays yours</li>
      </ul>
    </div>
    <div class="form-card reveal d2">
      <h2 style="font-size:1.8rem">Get a quote</h2>
      <p class="muted">Answer a few questions and we'll get back to you.</p>
      <?php contact_form('pricing'); ?>
    </div>
  </div>
</section>
<?php site_footer(); ?>
