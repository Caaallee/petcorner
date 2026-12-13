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

// Tombol kurang / tambah pada kolom jumlah barang.
document.querySelectorAll('.qty-form input[type=number]').forEach(function (input) {
    var form = input.form;
    var auto = form.classList.contains('auto'); // di keranjang, langsung disimpan
    function step(label, delta) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'qty-step';
        button.textContent = label;
        button.setAttribute('aria-label', delta < 0 ? 'Kurangi jumlah' : 'Tambah jumlah');
        button.addEventListener('click', function () {
            var next = (parseInt(input.value, 10) || 1) + delta;
            if (next < Number(input.min) || next > Number(input.max)) return;
            input.value = next;
            if (auto) form.submit();
        });
        return button;
    }
    input.parentNode.insertBefore(step('−', -1), input);
    input.parentNode.insertBefore(step('+', 1), input.nextSibling);
    if (auto) input.addEventListener('input', function () { form.classList.add('typed'); });
});
