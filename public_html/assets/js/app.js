/* Artisanat DZ — petit JavaScript (sans dépendance) */
(function () {
  'use strict';

  // 1. Inscription : afficher « pays » pour un client, « wilaya » pour un artisan
  var roleInputs = document.querySelectorAll('input[name="role"]');
  function toggleRoleFields() {
    var checked = document.querySelector('input[name="role"]:checked');
    var isArtisan = checked && checked.value === 'artisan';
    var c = document.getElementById('field-country');
    var w = document.getElementById('field-wilaya');
    if (c) c.classList.toggle('d-none', isArtisan);
    if (w) w.classList.toggle('d-none', !isArtisan);
  }
  roleInputs.forEach(function (i) { i.addEventListener('change', toggleRoleFields); });
  if (roleInputs.length) toggleRoleFields();

  // 2. Galerie produit : clic sur une miniature → grande image
  document.querySelectorAll('.gallery-thumb').forEach(function (t) {
    t.addEventListener('click', function () {
      var main = document.getElementById('gallery-main');
      if (!main) return;
      main.src = t.dataset.full;
      document.querySelectorAll('.gallery-thumb').forEach(function (x) { x.classList.remove('active'); });
      t.classList.add('active');
    });
  });

  // 3. Paiement : formatage du numéro de carte (groupes de 4) et de la date MM/AA
  var cardInput = document.getElementById('card_number');
  if (cardInput) {
    cardInput.addEventListener('input', function () {
      var digits = cardInput.value.replace(/\D/g, '').slice(0, 19);
      cardInput.value = digits.replace(/(.{4})/g, '$1 ').trim();
    });
  }
  var expInput = document.getElementById('card_exp');
  if (expInput) {
    expInput.addEventListener('input', function () {
      var d = expInput.value.replace(/\D/g, '').slice(0, 4);
      expInput.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
    });
  }

  // 4. Confirmation avant suppression
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.dataset.confirm)) ev.preventDefault();
    });
  });

  // 5. Empêcher le double envoi du paiement
  document.querySelectorAll('form[data-once]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('button[type="submit"]');
      if (b) { b.disabled = true; b.innerHTML = 'Traitement en cours…'; }
    });
  });

  // 6. PWA : enregistrement du service worker
  if ('serviceWorker' in navigator) {
    var base = document.body.dataset.base || '/';
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(base + 'sw.js').catch(function () {});
    });
  }
})();
