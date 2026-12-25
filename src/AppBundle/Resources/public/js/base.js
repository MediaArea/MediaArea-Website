$(document).ready(function() {
    // Dropdown menus opened by the mouse over them, if navbar-toggle is not visible. Only by a mouse: a finger or a pen
    // opens them with a tap, also on a computer which has a mouse and a touch screen.
    $('#nav ul.nav li.dropdown').on('pointerenter pointerleave', function(event) {
        var pointerType = event.originalEvent ? event.originalEvent.pointerType : '';

        if (pointerType !== 'mouse' || $('.navbar-toggle').is(':visible')) {
            return;
        }

        if ((event.type === 'pointerenter') !== $(this).hasClass('open')) {
            $('.dropdown-toggle', this).trigger('click');
        }
    });
});
