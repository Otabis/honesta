// Kontaktseite: Formular-Status und Karte (erst nach Klick)
(function () {
  var t = document.getElementById('t'); if (t) t.value = Date.now();
  var s = new URLSearchParams(location.search).get('status');
  if (s === 'ok') document.getElementById('status-ok').hidden = false;
  if (s === 'fehler') document.getElementById('status-fehler').hidden = false;
  document.getElementById('karte-laden').addEventListener('click', function () {
    var f = document.createElement('iframe');
    f.title = 'Karte: Weinbergstrasse 79, 8006 Zürich';
    f.loading = 'lazy';
    f.src = 'https://www.openstreetmap.org/export/embed.html?bbox=8.5375%2C47.3805%2C8.5487%2C47.3866&layer=mapnik&marker=47.38356%2C8.54311';
    var k = document.getElementById('karte'); k.innerHTML = ''; k.appendChild(f);
  });
})();
