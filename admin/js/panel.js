(function () {
  var burger = document.getElementById('burger');
  burger.addEventListener('click', function () {
    var mobile = window.matchMedia('(max-width: 900px)').matches;
    document.body.classList.toggle(mobile ? 'side-open' : 'side-mini');
  });
  document.addEventListener('click', function (e) {
    var open = e.target.closest('[data-open]');
    if (open) {
      var dlg = document.getElementById(open.dataset.open);
      var data = JSON.parse(open.dataset.fill || '{}');
      var form = dlg.querySelector('form');
      form.reset();
      Object.keys(data).forEach(function (k) {
        var el = form.elements[k];
        if (el) el.value = data[k] === null ? '' : data[k];
      });
      dlg.showModal();
    }
    if (e.target.closest('[data-close]')) e.target.closest('dialog').close();
  });
  document.addEventListener('submit', function (e) {
    var msg = e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
  });
  var search = document.querySelector('[data-filter]');
  if (search) search.addEventListener('input', function () {
    var q = search.value.toLowerCase();
    document.querySelectorAll(search.dataset.filter + ' tbody tr').forEach(function (tr) {
      tr.hidden = tr.textContent.toLowerCase().indexOf(q) === -1;
    });
  });
})();
