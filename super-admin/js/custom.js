/**
 * Custom JavaScript for Super Admin Panel
 * Handles responsive behavior, scrolling, and UI components
 */

$(document).ready(function() {
    // Close any open menu accordions when window is resized below 768px
    let resizeTimer;
    $(window).on('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            if ($(window).width() < 768) {
                $('.sidebar .collapse').collapse('hide');
            }
        }, 250);
    });

    // Prevent content wrapper from scrolling when hovering over fixed sidebar
    $('body.fixed-nav .sidebar').on('mousewheel DOMMouseScroll wheel', function(e) {
        if ($(window).width() > 768) {
            var e0 = e.originalEvent,
                delta = e0.wheelDelta || -e0.detail;
            this.scrollTop += (delta < 0 ? 1 : -1) * 30;
            e.preventDefault();
        }
    });

    // Show/hide scroll to top button based on scroll position
    function toggleScrollTopButton() {
        if ($(this).scrollTop() > 100) {
            $('.scroll-to-top').fadeIn();
        } else {
            $('.scroll-to-top').fadeOut();
        }
    }

    // Initial check on page load
    toggleScrollTopButton();
    
    // Update on scroll
    $(document).on('scroll', toggleScrollTopButton);

    // Smooth scrolling for anchor links
    $(document).on('click', 'a.scroll-to-top', function(e) {
        var $anchor = $(this);
        $('html, body').stop().animate({
            scrollTop: ($($anchor.attr('href')).offset().top)
        }, 1000, 'easeInOutExpo');
        e.preventDefault();
    });

    // Initialize tooltips
    $('[data-toggle="tooltip"]').tooltip();

    // Initialize popovers
    $('[data-toggle="popover"]').popover();
});
