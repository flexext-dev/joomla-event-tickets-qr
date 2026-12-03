(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    // 1. Studio Tab Switching (supports URL &tab=... or button click)
    var tabBtns = document.querySelectorAll('.flexevtp-tab-btn[data-tab]');
    var tabPanes = document.querySelectorAll('.flexevtp-tab-pane[data-pane]');

    function activateTab(tabId) {
      tabBtns.forEach(function (btn) {
        btn.classList.toggle('is-active', btn.getAttribute('data-tab') === tabId);
      });
      tabPanes.forEach(function (pane) {
        pane.classList.toggle('is-active', pane.getAttribute('data-pane') === tabId);
      });
      try {
        var url = new URL(window.location.href);
        url.searchParams.set('tab', tabId);
        window.history.replaceState({}, '', url.toString());
      } catch (e) {}
    }

    tabBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        activateTab(btn.getAttribute('data-tab'));
      });
    });

    document.querySelectorAll('[data-jump-tab]').forEach(function (el) {
      el.addEventListener('click', function (ev) {
        var target = el.getAttribute('data-jump-tab');
        if (target) {
          ev.preventDefault();
          activateTab(target);
        }
      });
    });

    // 2. Dynamic Ticket Tiers Repeater in Event Builder + Sync to Seating Zones
    var tiersBody = document.getElementById('flexevtp-tiers-tbody');
    var addTierBtn = document.getElementById('flexevtp-add-tier-btn');

    function getCurrentTierLabels() {
      var list = [];
      if (!tiersBody) return list;
      tiersBody.querySelectorAll('tr').forEach(function (tr, idx) {
        var nmInp = tr.querySelector('input[name="tier_name[]"]');
        var prInp = tr.querySelector('input[name="tier_price[]"]');
        var nm = nmInp && nmInp.value ? nmInp.value.trim() : ('Tier #' + (idx + 1));
        var pr = prInp && prInp.value ? parseFloat(prInp.value || '0').toFixed(2) : '0.00';
        list.push({ idx: idx, label: '#' + (idx + 1) + ': ' + nm + ' (' + pr + ')' });
      });
      return list;
    }

    function refreshZoneTierSelects() {
      var zonesBody = document.getElementById('flexevtp-zones-tbody');
      if (!zonesBody) return;
      var tiers = getCurrentTierLabels();
      if (!tiers.length) {
        tiers = [{ idx: 0, label: '#1: Default Pass' }];
      }
      zonesBody.querySelectorAll('select[name="zone_tier_idx[]"]').forEach(function (sel) {
        var cur = parseInt(sel.getAttribute('data-selected') || sel.value || '0', 10) || 0;
        sel.innerHTML = '';
        tiers.forEach(function (t) {
          var o = document.createElement('option');
          o.value = String(t.idx);
          o.textContent = t.label;
          if (t.idx === cur) o.selected = true;
          sel.appendChild(o);
        });
        sel.setAttribute('data-selected', sel.value);
      });
    }

    if (tiersBody && addTierBtn) {
      addTierBtn.addEventListener('click', function () {
        var tr = document.createElement('tr');
        tr.innerHTML =
          '<td><input type="text" name="tier_name[]" value="" placeholder="VIP / Standard" required></td>' +
          '<td><input type="number" step="0.01" min="0" name="tier_price[]" value="99.00" required></td>' +
          '<td><input type="number" min="0" name="tier_quota[]" value="50"></td>' +
          '<td><input type="text" name="tier_sector[]" value="" placeholder="Sector A"></td>' +
          '<td><input type="text" name="tier_perks[]" value="" placeholder="Coffee + Certificate"></td>' +
          '<td style="text-align:center;"><input type="checkbox" name="tier_vip_idx[]" value="1" class="flexevtp-vip-chk"><input type="hidden" name="tier_is_vip[]" value="0"></td>' +
          '<td><button type="button" class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-danger flexevtp-del-row">&times;</button></td>';
        tiersBody.appendChild(tr);
        refreshZoneTierSelects();
      });

      tiersBody.addEventListener('input', refreshZoneTierSelects);
      tiersBody.addEventListener('change', function (ev) {
        if (ev.target && ev.target.classList.contains('flexevtp-vip-chk')) {
          var hid = ev.target.parentNode.querySelector('input[name="tier_is_vip[]"]');
          if (hid) {
            hid.value = ev.target.checked ? '1' : '0';
          }
        }
        refreshZoneTierSelects();
      });

      tiersBody.addEventListener('click', function (ev) {
        if (ev.target && ev.target.classList.contains('flexevtp-del-row')) {
          if (tiersBody.querySelectorAll('tr').length > 1) {
            ev.target.closest('tr').remove();
            refreshZoneTierSelects();
          }
        }
      });
    }

    // 2B. Interactive Auditorium / Numbered Seating Builder in Event Builder
    var seatingModeSel = document.getElementById('flexevtp-seating-mode');
    var seatingBuilder = document.getElementById('flexevtp-seating-builder');
    var zonesBody = document.getElementById('flexevtp-zones-tbody');
    var addZoneBtn = document.getElementById('flexevtp-add-zone-btn');
    var seatCountBadge = document.getElementById('flexevtp-seat-count-badge');

    function updateAuditoriumSeatCount() {
      if (!zonesBody || !seatCountBadge) return;
      var totalSeats = 0;
      var totalRows = 0;
      zonesBody.querySelectorAll('tr').forEach(function (tr) {
        var rInp = tr.querySelector('input[name="zone_rows[]"]');
        var sInp = tr.querySelector('input[name="zone_seats_per_row[]"]');
        var rows = (rInp && rInp.value ? rInp.value : '').split(',').map(function (x) { return x.trim(); }).filter(Boolean);
        var perRow = sInp ? Math.max(1, Math.min(30, parseInt(sInp.value || '10', 10) || 10)) : 10;
        totalRows += rows.length;
        totalSeats += rows.length * perRow;
      });
      seatCountBadge.textContent = totalSeats + ' numbered seats across ' + totalRows + ' row(s)';
    }

    function appendZoneRow(zName, tierIdx, rowsCsv, perRow) {
      if (!zonesBody) return;
      var tr = document.createElement('tr');
      tr.innerHTML =
        '<td><input type="text" name="zone_name[]" value="" placeholder="VIP Front Orchestra"></td>' +
        '<td><select name="zone_tier_idx[]" data-selected="' + String(tierIdx || 0) + '"></select></td>' +
        '<td><input type="text" name="zone_rows[]" value="" placeholder="A,B"></td>' +
        '<td><input type="number" min="2" max="26" name="zone_seats_per_row[]" value="12"></td>' +
        '<td><button type="button" class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-danger flexevtp-del-zone">&times;</button></td>';
      tr.querySelector('input[name="zone_name[]"]').value = zName || '';
      tr.querySelector('input[name="zone_rows[]"]').value = rowsCsv || 'A,B';
      tr.querySelector('input[name="zone_seats_per_row[]"]').value = String(perRow || 12);
      zonesBody.appendChild(tr);
      refreshZoneTierSelects();
      updateAuditoriumSeatCount();
    }

    if (seatingModeSel && seatingBuilder) {
      seatingModeSel.addEventListener('change', function () {
        seatingBuilder.style.display = seatingModeSel.value === 'numbered' ? 'block' : 'none';
      });
    }

    if (zonesBody) {
      zonesBody.addEventListener('change', function (ev) {
        if (ev.target && ev.target.name === 'zone_tier_idx[]') {
          ev.target.setAttribute('data-selected', ev.target.value);
        }
        updateAuditoriumSeatCount();
      });
      zonesBody.addEventListener('input', updateAuditoriumSeatCount);
      zonesBody.addEventListener('click', function (ev) {
        if (ev.target && ev.target.classList.contains('flexevtp-del-zone')) {
          if (zonesBody.querySelectorAll('tr').length > 1) {
            ev.target.closest('tr').remove();
            updateAuditoriumSeatCount();
          }
        }
      });
      refreshZoneTierSelects();
      updateAuditoriumSeatCount();
    }

    if (addZoneBtn) {
      addZoneBtn.addEventListener('click', function () {
        appendZoneRow('Balcony Sector', 0, 'H,J', 12);
      });
    }

    document.querySelectorAll('[data-hall-preset]').forEach(function (pBtn) {
      pBtn.addEventListener('click', function (ev) {
        ev.preventDefault();
        if (!zonesBody) return;
        var kind = pBtn.getAttribute('data-hall-preset');
        var stageInp = document.querySelector('input[name="stage_label"]');
        var aisleInp = document.querySelector('input[name="aisle_after"]');
        var capInp = document.querySelector('input[name="capacity"]');
        var tierCount = tiersBody ? tiersBody.querySelectorAll('tr').length : 1;
        var vipIdx = tierCount >= 3 ? 2 : (tierCount >= 2 ? 1 : 0);
        var midIdx = tierCount >= 2 ? 1 : 0;
        zonesBody.innerHTML = '';

        if (kind === 'symphony') {
          if (stageInp) stageInp.value = 'ORCHESTRA STAGE & CONDUCTOR PODIUM';
          if (aisleInp) aisleInp.value = '7';
          appendZoneRow('Royal VIP Box & Front Row', vipIdx, 'A,B', 14);
          appendZoneRow('Golden Circle Stalls', midIdx, 'C,D,E', 14);
          appendZoneRow('Grand Tier Balcony', 0, 'F,G', 14);
          if (capInp) capInp.value = '98';
        } else if (kind === 'workshop') {
          if (stageInp) stageInp.value = 'INSTRUCTOR SCREEN & LIVE CODING STAGE';
          if (aisleInp) aisleInp.value = '4';
          appendZoneRow('VIP Mentor Front Tables', vipIdx, 'A', 8);
          appendZoneRow('Hands-On Workstation Rows', 0, 'B,C,D,E', 8);
          if (capInp) capInp.value = '40';
        } else {
          if (stageInp) stageInp.value = 'MAIN STAGE & KEYNOTE SCREEN';
          if (aisleInp) aisleInp.value = '6';
          appendZoneRow('VIP Front Orchestra', vipIdx, 'A,B', 12);
          appendZoneRow('Business Center Hall', midIdx, 'C,D,E', 12);
          appendZoneRow('Standard / Early Bird Stalls', 0, 'F,G', 12);
          if (capInp) capInp.value = '84';
        }
        if (seatingModeSel) {
          seatingModeSel.value = 'numbered';
          if (seatingBuilder) seatingBuilder.style.display = 'block';
        }
      });
    });

    // 3. Dynamic Entrance Gates Repeater
    var gatesBody = document.getElementById('flexevtp-gates-tbody');
    var addGateBtn = document.getElementById('flexevtp-add-gate-btn');
    if (gatesBody && addGateBtn) {
      addGateBtn.addEventListener('click', function () {
        var tr = document.createElement('tr');
        tr.innerHTML =
          '<td><input type="text" name="gate_name[]" value="" placeholder="Gate D — Balcony" required></td>' +
          '<td><input type="text" name="gate_pin[]" value="" placeholder="8899" required></td>' +
          '<td style="text-align:center;"><input type="checkbox" class="flexevtp-gate-vip-chk"><input type="hidden" name="gate_vip_only[]" value="0"></td>' +
          '<td><button type="button" class="flexevtl-btn flexevtl-btn-sm flexevtl-btn-danger flexevtp-del-row">&times;</button></td>';
        gatesBody.appendChild(tr);
      });

      gatesBody.addEventListener('change', function (ev) {
        if (ev.target && ev.target.classList.contains('flexevtp-gate-vip-chk')) {
          var hid = ev.target.parentNode.querySelector('input[name="gate_vip_only[]"]');
          if (hid) {
            hid.value = ev.target.checked ? '1' : '0';
          }
        }
      });

      gatesBody.addEventListener('click', function (ev) {
        if (ev.target && ev.target.classList.contains('flexevtp-del-row')) {
          if (gatesBody.querySelectorAll('tr').length > 1) {
            ev.target.closest('tr').remove();
          }
        }
      });
    }

    // 4. Box Office Event -> Tier Selector Sync
    var boEvt = document.getElementById('flexevtp-bo-event');
    var boTier = document.getElementById('flexevtp-bo-tier');
    if (boEvt && boTier) {
      function syncBoTiers() {
        var opt = boEvt.options[boEvt.selectedIndex];
        var raw = opt ? opt.getAttribute('data-tiers') : '[]';
        var tiers = [];
        try { tiers = JSON.parse(raw || '[]'); } catch (e) { tiers = []; }
        boTier.innerHTML = '';
        tiers.forEach(function (t, idx) {
          var o = document.createElement('option');
          o.value = String(idx);
          o.textContent = t.name + ' (' + parseFloat(t.price || 0).toFixed(2) + ')';
          boTier.appendChild(o);
        });
      }
      boEvt.addEventListener('change', syncBoTiers);
      syncBoTiers();
    }

    // 5. Color Picker <-> Hex Input Sync
    document.querySelectorAll('.flexevtp-color-picker').forEach(function (picker) {
      var targetSel = picker.getAttribute('data-hex-target');
      var hexInput = targetSel ? document.querySelector(targetSel) : null;
      if (!hexInput) {
        return;
      }
      picker.addEventListener('input', function () {
        hexInput.value = picker.value.toUpperCase();
      });
      hexInput.addEventListener('input', function () {
        var v = hexInput.value.trim();
        if (/^#[0-9A-Fa-f]{6}$/.test(v)) {
          picker.value = v;
        }
      });
    });

    // 6. Graphic Presets, Clear Graphic Button, WP Media Library & Local File Upload Preview
    document.querySelectorAll('[data-preset-input]').forEach(function (btn) {
      btn.addEventListener('click', function (ev) {
        ev.preventDefault();
        var inp = document.querySelector(btn.getAttribute('data-preset-input'));
        var prv = document.querySelector(btn.getAttribute('data-preset-prev'));
        var val = btn.getAttribute('data-preset-val') || '';
        var src = btn.getAttribute('data-preset-src') || val;
        if (inp) { inp.value = val; }
        if (prv) {
          if (src) {
            prv.src = src;
            prv.style.display = 'block';
          } else {
            prv.removeAttribute('src');
            prv.style.display = 'none';
          }
        }
      });
    });

    document.querySelectorAll('[data-media-target]').forEach(function (btn) {
      btn.addEventListener('click', function (ev) {
        ev.preventDefault();
        var inputSel = btn.getAttribute('data-media-target');
        var prevSel = btn.getAttribute('data-media-preview');
        var urlInput = inputSel ? document.querySelector(inputSel) : null;
        var prevImg = prevSel ? document.querySelector(prevSel) : null;
        if (!window.wp || !window.wp.media) {
          if (urlInput) {
            urlInput.focus();
          }
          return;
        }
        var frame = window.wp.media({
          title: btn.getAttribute('data-media-title') || 'Select Event Graphic',
          button: { text: 'Use Selected Graphic' },
          library: { type: 'image' },
          multiple: false
        });
        frame.on('select', function () {
          var att = frame.state().get('selection').first().toJSON();
          if (att && att.url) {
            if (urlInput) {
              urlInput.value = att.url;
            }
            if (prevImg) {
              prevImg.src = att.url;
              prevImg.style.display = 'block';
            }
          }
        });
        frame.open();
      });
    });

    document.querySelectorAll('input[type="file"][data-preview-target]').forEach(function (fInput) {
      fInput.addEventListener('change', function () {
        var prevSel = fInput.getAttribute('data-preview-target');
        var prevImg = prevSel ? document.querySelector(prevSel) : null;
        if (prevImg && fInput.files && fInput.files[0]) {
          prevImg.src = URL.createObjectURL(fInput.files[0]);
          prevImg.style.display = 'block';
        }
      });
    });
  });
})();
