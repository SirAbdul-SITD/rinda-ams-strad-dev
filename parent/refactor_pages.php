<?php
/**
 * Script to help refactor all dashboard pages to use the new unified header and sidebar
 * This script provides a template for updating pages
 */

// List of dashboard pages that need to be refactored
$pages_to_refactor = [
    'application.php',
    'breakfast.php',
    'lunch.php',
    'shuttle.php',
    'iep.php',
    'shadow.php',
    'store.php',
    'orders.php',
    'past-results.php',
    'timeline.php',
    'messages.php',
    'students.php',
    'perfomance.php',
    'results.php',
    'student.php',
    'applications.php',
    'application-status.php',
    'apply.php',
    'upload-documents.php',
    'place-order.php',
    'invoice.php',
    'invoices.php',
    'islamiyyah.php',
    'subscribe-breakfast.php',
    'subscribe-lunch.php',
    'subscribe-shuttle.php',
    'subscribe-iep.php',
    'subscribe-shadow.php',
    'subscribe-islamiyyah.php'
];

echo "Dashboard Pages Refactoring Guide\n";
echo "=================================\n\n";

echo "The following pages need to be updated to use the new unified components:\n\n";

foreach ($pages_to_refactor as $page) {
    if (file_exists(__DIR__ . '/dashboard/' . $page)) {
        echo "✓ {$page} - EXISTS\n";
    } else {
        echo "✗ {$page} - NOT FOUND\n";
    }
}

echo "\n\nTo refactor each page, replace:\n\n";

echo "1. HEAD SECTION:\n";
echo "   Replace the entire <head> section with:\n";
echo "   <?php \n";
echo "   require('../settings.php'); \n";
echo "   \$page_title = \"Your Page Title | Grithal Academy\";\n";
echo "   ?>\n";
echo "   <!doctype html>\n";
echo "   <html lang=\"en\">\n";
echo "   <?php include('../includes/head.php'); ?>\n\n";

echo "2. HEADER SECTION:\n";
echo "   Replace the entire <nav class=\"topnav navbar navbar-light\"> section with:\n";
echo "   <?php include('../includes/header.php'); ?>\n\n";

echo "3. SIDEBAR SECTION:\n";
echo "   Replace the entire <aside class=\"sidebar-left\"> section with:\n";
echo "   <?php include('../includes/sidebar.php'); ?>\n\n";

echo "4. FOOTER SECTION:\n";
echo "   Replace all script tags at the end with:\n";
echo "   <?php include('../includes/footer.php'); ?>\n\n";

echo "The active page highlighting will be handled automatically by the sidebar.php component.\n";
echo "Each page will show as active based on its filename.\n\n";

echo "Components created:\n";
echo "- /includes/head.php - Common HTML head with CSS\n";
echo "- /includes/header.php - Top navigation bar\n";
echo "- /includes/sidebar.php - Left sidebar with dynamic active states\n";
echo "- /includes/footer.php - Common JavaScript files\n\n";

echo "Benefits:\n";
echo "- Consistent layout across all pages\n";
echo "- Automatic active page highlighting\n";
echo "- Easier maintenance and updates\n";
echo "- Reduced code duplication\n";
?>
