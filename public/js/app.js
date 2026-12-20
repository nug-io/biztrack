'use strict';

document.addEventListener('DOMContentLoaded', function () {
    var category = document.getElementById('category');
    var hint = document.getElementById('stock-hint');

    if (category && hint) {
        var toggleHint = function () {
            hint.hidden = category.value !== 'stock_purchase';
        };

        category.addEventListener('change', toggleHint);
        toggleHint();
    }

    var deleteForms = document.querySelectorAll('form[data-confirm]');

    deleteForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });
});