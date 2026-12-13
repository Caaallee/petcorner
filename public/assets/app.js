// Buka / tutup menu navigasi di tablet dan HP.
(function () {
    var button = document.querySelector('.menu-toggle');
    var nav = document.getElementById('site-nav');
    if (!button || !nav) return;

    button.addEventListener('click', function () {
        var open = nav.classList.toggle('open');
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
})();

// Di layar lebar, panel filter katalog selalu terbuka.
(function () {
    var box = document.querySelector('.filter-box');
    if (box && window.matchMedia('(min-width: 761px)').matches) box.open = true;
})();
