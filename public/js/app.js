/* TalentHub : petits comportements sans dépendance. */
(function () {
  'use strict';
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content;
  var lanesBox = document.querySelector('.lanes');
  var moveError = (lanesBox && lanesBox.dataset.error) || 'Error';

  // Fuseau horaire du visiteur, pour afficher les créneaux d'entretien à son heure locale
  try {
    var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
    if (tz && document.cookie.indexOf('th_tz=' + encodeURIComponent(tz)) === -1) {
      document.cookie = 'th_tz=' + encodeURIComponent(tz) + '; path=/; max-age=31536000; SameSite=Lax';
      if (document.querySelector('[data-needs-tz]')) { window.location.reload(); }
    }
  } catch (e) { /* navigateur sans Intl : on garde le fuseau de l'entreprise */ }

  // Afficher ou masquer un mot de passe : <input type="checkbox" data-show-password="id-du-champ">
  document.querySelectorAll('[data-show-password]').forEach(function (box) {
    box.addEventListener('change', function () {
      var field = document.getElementById(box.dataset.showPassword);
      if (field) { field.type = box.checked ? 'text' : 'password'; }
    });
  });

  // Confirmation avant action sensible : <form data-confirm="Texte">
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); }
  });

  // Glisser-déposer du tableau de candidatures
  var dragged = null;
  document.querySelectorAll('.cardapp[draggable]').forEach(function (card) {
    card.addEventListener('dragstart', function (e) { dragged = card; e.dataTransfer.setData('text/plain', card.dataset.id); });
    card.addEventListener('dragend', function () { dragged = null; document.querySelectorAll('.lane.over').forEach(function (l) { l.classList.remove('over'); }); });
  });
  document.querySelectorAll('.lane[data-stage]').forEach(function (lane) {
    lane.addEventListener('dragover', function (e) { e.preventDefault(); lane.classList.add('over'); });
    lane.addEventListener('dragleave', function () { lane.classList.remove('over'); });
    lane.addEventListener('drop', function (e) {
      e.preventDefault(); lane.classList.remove('over');
      if (!dragged) { return; }
      var card = dragged, from = card.parentNode;
      lane.appendChild(card);
      fetch(card.dataset.moveUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ stage_id: lane.dataset.stage })
      }).then(function (r) {
        if (!r.ok) { from.appendChild(card); return r.json().then(function (j) { window.alert(j.error || moveError); }); }
        updateCounts();
      }).catch(function () { from.appendChild(card); });
    });
  });
  function updateCounts() {
    document.querySelectorAll('.lane[data-stage]').forEach(function (l) {
      var c = l.querySelector('[data-count]'); if (c) { c.textContent = l.querySelectorAll('.cardapp').length; }
    });
  }

  // Sélection multiple et barre d'actions groupées
  var bar = document.querySelector('.bulkbar');
  var selected = new Set();
  function refreshBar() {
    if (!bar) { return; }
    bar.classList.toggle('on', selected.size > 0);
    var n = bar.querySelector('[data-selected]'); if (n) { n.textContent = selected.size; }
    var holder = bar.querySelector('[data-ids]');
    if (holder) { holder.innerHTML = ''; selected.forEach(function (id) { var i = document.createElement('input'); i.type = 'hidden'; i.name = 'ids[]'; i.value = id; holder.appendChild(i); }); }
  }
  document.querySelectorAll('[data-select]').forEach(function (box) {
    box.addEventListener('change', function () {
      var id = box.dataset.select;
      if (box.checked) { selected.add(id); } else { selected.delete(id); }
      var card = box.closest('.cardapp, tr'); if (card) { card.classList.toggle('selected', box.checked); }
      refreshBar();
    });
  });

  // Raccourcis clavier : j / k pour parcourir, x pour cocher, Entrée pour ouvrir
  var items = Array.prototype.slice.call(document.querySelectorAll('[data-nav]'));
  var cursor = -1;
  document.addEventListener('keydown', function (e) {
    if (!items.length || /INPUT|TEXTAREA|SELECT/.test(e.target.tagName) || e.metaKey || e.ctrlKey) { return; }
    if (e.key === 'j' || e.key === 'k') {
      cursor = Math.max(0, Math.min(items.length - 1, cursor + (e.key === 'j' ? 1 : -1)));
      var link = items[cursor].querySelector('a'); if (link) { link.focus(); }
    } else if (e.key === 'x' && cursor >= 0) {
      var cb = items[cursor].querySelector('[data-select]'); if (cb) { cb.checked = !cb.checked; cb.dispatchEvent(new Event('change')); }
    }
  });

  // Compte à rebours du test en ligne
  var timer = document.querySelector('[data-seconds]');
  if (timer) {
    var left = parseInt(timer.dataset.seconds, 10);
    var form = document.getElementById('test-form');
    var tick = function () {
      var m = Math.floor(left / 60), s = left % 60;
      timer.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
      if (left <= 0) { if (form) { form.submit(); } return; }
      left--; setTimeout(tick, 1000);
    };
    tick();
  }
})();
