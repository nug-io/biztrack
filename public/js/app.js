'use strict';

document.addEventListener('DOMContentLoaded', function () {
    var category = document.getElementById('category');
    var hint = document.getElementById('stock-hint');

    if (!category || !hint) {
        return;
    }

    var toggleHint = function () {
        hint.hidden = category.value !== 'stock_purchase';
    };

    category.addEventListener('change', toggleHint);
    toggleHint();
});