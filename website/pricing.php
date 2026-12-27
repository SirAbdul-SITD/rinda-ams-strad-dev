<?php
require __DIR__ . '/includes/layout.php';
site_header('pricing', 'Pricing', 'Rinda pricing is tailored to your school\'s size and the modules you need. Tell us about your school for a clear quote.');
page_hero('Pricing that fits your school', 'Every school is different. Tell us about yours and we\'ll send a clear quote, usually within one working day.');
?>
<section class="section tight">
  <div class="wrap form-wrap">
    <div>
      <h2 class="h-sm">What shapes your quote</h2>
      <dl class="defs single">
        <div><dt>Number of students</dt><dd>Small schools and large groups are priced fairly for their size.</dd></div>
        <div><dt>The modules you need</dt><dd>Start with academics, results and fees, and add HR, lessons, services or the shop when you're ready.</dd></div>
        <div><dt>One school or several</dt><dd>Running more than one campus? We set up each one and price them together.</dd></div>
        <div><dt>Setup and training</dt><dd>Bringing in your records, your logo and details, and training for your team.</dd></div>
      </dl>
      <h2 class="h-sm">Every school gets</h2>
      <?= checks(['All five portals: owners, admins, teachers, parents, applicants', 'Free updates and new features', 'Friendly support from our team in Kaduna', 'Your data stays yours']) ?>
    </div>
    <div class="form-card">
      <h2 class="h-sm">Get a quote</h2>
      <?php contact_form('pricing'); ?>
    </div>
  </div>
</section>
<?php site_footer(); ?>
