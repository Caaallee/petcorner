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

// Tombol untuk melihat / menyembunyikan kata sandi.
document.querySelectorAll('input[type=password]').forEach(function (input) {
    var wrap = document.createElement('span');
    var button = document.createElement('button');
    wrap.className = 'pass';
    button.type = 'button';
    button.textContent = 'Lihat';
    button.addEventListener('click', function () {
        var hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        button.textContent = hidden ? 'Sembunyikan' : 'Lihat';
    });
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    wrap.appendChild(button);
});
