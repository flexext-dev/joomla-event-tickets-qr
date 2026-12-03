(function () {
  'use strict';

  function playTone(ok) {
    try {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      var ctx = new Ctx();
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.type = ok ? 'sine' : 'sawtooth';
      osc.frequency.setValueAtTime(ok ? 880 : 210, ctx.currentTime);
      gain.gain.setValueAtTime(0.08, ctx.currentTime);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + (ok ? 0.14 : 0.28));
    } catch (e) {}
  }

  function escHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  document.addEventListener('DOMContentLoaded', function () {
    var cfg = window.flexevtpFront || {};
    if ((!cfg || !cfg.ajaxUrl) && document.body && document.body.getAttribute('data-flexevtp-cfg')) {
      try {
        cfg = JSON.parse(document.body.getAttribute('data-flexevtp-cfg')) || {};
      } catch (eCfg) {
        cfg = {};
      }
    }

    // 1. Multi-Event Catalog Category Filter
    document.querySelectorAll('.flexevtp-catalog-wrap').forEach(function (wrap) {
      var pills = wrap.querySelectorAll('.flexevtp-cat-pill[data-cat]');
      var cards = wrap.querySelectorAll('.flexevtp-event-card[data-cat]');
      pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
          var cat = pill.getAttribute('data-cat');
          pills.forEach(function (p) { p.classList.toggle('is-active', p === pill); });
          cards.forEach(function (c) {
            c.style.display = (cat === 'all' || c.getAttribute('data-cat') === cat) ? '' : 'none';
          });
        });
      });
    });

    // 2. Interactive Event Checkout Forms & Numbered Auditorium Seat Picker
    document.querySelectorAll('.flexevtl-reg-form').forEach(function (form) {
      var seatingMode = form.getAttribute('data-seating-mode') || 'general';
      var maxPerOrder = Math.max(1, parseInt(form.getAttribute('data-max-per-order') || '6', 10) || 6);
      var tierRadios = form.querySelectorAll('input[name="tier_index"]');
      var tierLabels = form.querySelectorAll('.flexevtp-tier-option');
      var qtyInput = form.querySelector('input[name="qty"], select[name="qty"]');
      var selectedSeatsInput = form.querySelector('input[name="selected_seats"]');
      var seatBtns = form.querySelectorAll('.flexevtp-seat-btn[data-seat-id]');
      var selectedTray = form.querySelector('.flexevtp-selected-tray');
      var promoInput = form.querySelector('input[name="coupon_code"]');
      var promoBtn = form.querySelector('.flexevtp-apply-promo');
      var promoMsg = form.querySelector('.flexevtp-promo-msg');
      var totalEl = form.querySelector('.flexevtp-live-total');
      var invToggle = form.querySelector('.flexevtp-inv-toggle');
      var invFields = form.querySelector('.flexevtp-inv-fields');
      var submitBtn = form.querySelector('button[type="submit"]');
      var activeDiscount = { type: '', value: 0 };
      var chosenSeats = [];

      function markSeatsOccupied(occList) {
        if (!Array.isArray(occList) || !occList.length) return;
        var lookup = {};
        occList.forEach(function (id) { lookup[String(id)] = true; });
        chosenSeats = chosenSeats.filter(function (s) { return !lookup[s.id]; });
        seatBtns.forEach(function (btn) {
          var sid = btn.getAttribute('data-seat-id');
          if (lookup[sid]) {
            btn.classList.remove('is-selected');
            btn.classList.add('is-occupied');
            btn.disabled = true;
            btn.setAttribute('aria-disabled', 'true');
            btn.setAttribute('aria-pressed', 'false');
            btn.textContent = '\u00d7';
          }
        });
        renderSeatTray();
        recalc();
      }

      function renderSeatTray() {
        if (selectedSeatsInput) {
          selectedSeatsInput.value = chosenSeats.map(function (s) { return s.id; }).join(',');
        }
        if (seatingMode === 'numbered' && qtyInput) {
          qtyInput.value = String(Math.max(1, chosenSeats.length));
        }
        if (!selectedTray) return;
        var curr = form.getAttribute('data-currency') || 'EUR';
        var emptyHint = selectedTray.getAttribute('data-empty-label') || 'Click available seat(s) on the auditorium map above.';
        var prefixLbl = selectedTray.getAttribute('data-selected-label') || 'Selected Seats';
        var hdr = '<strong>' + escHtml(prefixLbl) + ' (' + chosenSeats.length + ' / ' + maxPerOrder + '):</strong> ';
        if (!chosenSeats.length) {
          selectedTray.innerHTML = hdr + '<span class="flexevtl-muted">' + escHtml(emptyHint) + '</span>';
          return;
        }
        var chips = chosenSeats.map(function (s) {
          var prTxt = s.price > 0 ? (s.price.toFixed(2) + ' ' + curr) : 'Free';
          return '<span class="flexevtp-seat-chip">' +
            escHtml(s.id + ' \u2022 ' + s.label + ' (' + prTxt + ')') +
            ' <button type="button" data-remove-seat="' + escHtml(s.id) + '" aria-label="Remove ' + escHtml(s.id) + '">&times;</button>' +
          '</span>';
        }).join(' ');
        selectedTray.innerHTML = hdr + chips;
      }

      function recalc() {
        var curr = form.getAttribute('data-currency') || 'EUR';
        var subtotal = 0;

        if (seatingMode === 'numbered' && seatBtns.length > 0) {
          chosenSeats.forEach(function (s) {
            subtotal += s.price;
          });
          if (submitBtn) {
            submitBtn.disabled = chosenSeats.length === 0;
          }
        } else {
          var unit = 0;
          tierRadios.forEach(function (r) {
            var card = r.closest('.flexevtp-tier-option');
            if (card) card.classList.toggle('is-selected', r.checked);
            if (r.checked) {
              unit = parseFloat(r.getAttribute('data-price') || '0') || 0;
            }
          });
          var qty = qtyInput ? Math.max(1, parseInt(qtyInput.value || '1', 10) || 1) : 1;
          subtotal = unit * qty;
        }

        var disc = 0;
        if (subtotal > 0 && activeDiscount.value > 0) {
          if (activeDiscount.type === 'percent') {
            disc = subtotal * (activeDiscount.value / 100.0);
          } else {
            disc = activeDiscount.value;
          }
        }
        var total = Math.max(0, subtotal - disc);
        if (totalEl) {
          totalEl.textContent = total.toFixed(2) + ' ' + curr;
        }
      }

      if (seatingMode === 'numbered' && seatBtns.length > 0) {
        seatBtns.forEach(function (btn) {
          if (btn.disabled || btn.classList.contains('is-occupied')) return;
          btn.addEventListener('click', function () {
            var sid = btn.getAttribute('data-seat-id');
            var sNum = btn.getAttribute('data-seat-num') || sid;
            var isVip = btn.classList.contains('is-vip');
            var idx = -1;
            for (var i = 0; i < chosenSeats.length; i++) {
              if (chosenSeats[i].id === sid) { idx = i; break; }
            }
            if (idx >= 0) {
              chosenSeats.splice(idx, 1);
              btn.classList.remove('is-selected');
              btn.setAttribute('aria-pressed', 'false');
              btn.textContent = (isVip ? '\u2605' : '') + sNum;
            } else {
              if (chosenSeats.length >= maxPerOrder) {
                return;
              }
              chosenSeats.push({
                id: sid,
                num: sNum,
                isVip: isVip,
                label: btn.getAttribute('data-seat-label') || sid,
                tierIdx: parseInt(btn.getAttribute('data-tier-idx') || '0', 10) || 0,
                price: parseFloat(btn.getAttribute('data-price') || '0') || 0
              });
              btn.classList.add('is-selected');
              btn.setAttribute('aria-pressed', 'true');
              btn.textContent = '\u2713' + sNum;
            }
            renderSeatTray();
            recalc();
          });
        });

        if (selectedTray) {
          selectedTray.addEventListener('click', function (ev) {
            var rmBtn = ev.target && ev.target.closest ? ev.target.closest('[data-remove-seat]') : null;
            if (!rmBtn) return;
            var sid = rmBtn.getAttribute('data-remove-seat');
            seatBtns.forEach(function (b) {
              if (b.getAttribute('data-seat-id') === sid && b.classList.contains('is-selected')) {
                b.click();
              }
            });
          });
        }
        renderSeatTray();
      }

      tierRadios.forEach(function (r) { r.addEventListener('change', recalc); });
      tierLabels.forEach(function (lbl) {
        lbl.addEventListener('click', function () {
          var rad = lbl.querySelector('input[type="radio"]');
          if (rad) {
            rad.checked = true;
            recalc();
          }
        });
      });
      if (qtyInput) qtyInput.addEventListener('change', recalc);
      if (invToggle && invFields) {
        invToggle.addEventListener('change', function () {
          invFields.style.display = invToggle.checked ? 'block' : 'none';
        });
      }
      recalc();

      if (promoBtn && promoInput) {
        promoBtn.addEventListener('click', function () {
          var code = (promoInput.value || '').trim();
          if (!code) return;
          var fd = new FormData();
          fd.append('action', 'flexevtp_check_coupon');
          if (cfg.csrfName) { fd.append(cfg.csrfName, '1'); } if (cfg.flxLang) { fd.append('flx_lang', cfg.flxLang); }
          fd.append('event_id', form.querySelector('input[name="event_id"]').value);
          fd.append('coupon_code', code);
          fetch(cfg.ajaxUrl, { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (res) {
              if (res && res.success && res.data) {
                activeDiscount = { type: res.data.discount_type, value: parseFloat(res.data.discount_value || 0) };
                if (promoMsg) {
                  promoMsg.className = 'flexevtl-badge flexevtl-badge-ok flexevtp-promo-msg';
                  promoMsg.textContent = res.data.message || 'OK';
                }
              } else {
                activeDiscount = { type: '', value: 0 };
                if (promoMsg) {
                  promoMsg.className = 'flexevtl-badge flexevtl-badge-err flexevtp-promo-msg';
                  promoMsg.textContent = (res && res.data && res.data.message) ? res.data.message : 'Invalid code';
                }
              }
              recalc();
            });
        });
      }

      form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var out = form.parentNode.querySelector('.flexevtl-pass-output');
        if (seatingMode === 'numbered' && seatBtns.length > 0 && chosenSeats.length === 0) {
          if (out) {
            out.style.display = 'block';
            out.innerHTML = '<div class="flexevtl-scan-result flexevtl-scan-invalid">Please select at least 1 seat on the auditorium map above.</div>';
          }
          return;
        }
        if (submitBtn) submitBtn.disabled = true;

        var fd = new FormData(form);
        fd.append('action', 'flexevtl_register');
        if (cfg.csrfName) { fd.append(cfg.csrfName, '1'); } if (cfg.flxLang) { fd.append('flx_lang', cfg.flxLang); }

        fetch(cfg.ajaxUrl, { method: 'POST', body: fd })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (submitBtn) submitBtn.disabled = false;
            if (!res || !res.success || !res.data) {
              if (res && res.data && Array.isArray(res.data.occupiedSeats)) {
                markSeatsOccupied(res.data.occupiedSeats);
              }
              var msg = (res && res.data && res.data.message) ? res.data.message : 'Error';
              if (out) {
                out.style.display = 'block';
                out.innerHTML = '<div class="flexevtl-scan-result flexevtl-scan-invalid">' + escHtml(msg) + '</div>';
              }
              return;
            }
            if (res.data.redirectUrl) {
              window.location.href = res.data.redirectUrl;
              return;
            }
            var d = res.data;
            if (Array.isArray(d.occupiedSeats)) {
              markSeatsOccupied(d.occupiedSeats);
            }
            if (out) {
              var extraOrderBtn = d.orderPdfUrl
                ? ' <a class="flexevtl-btn flexevtl-btn-secondary" href="' + escHtml(d.orderPdfUrl) + '" target="_blank" rel="noopener">' + escHtml(d.labelOrderPdf || 'Order PDF (3/A4)') + '</a>'
                : '';
              var codesHtml = (d.allCodes && d.allCodes.length > 1)
                ? '<div class="flexevtl-muted" style="margin-top:6px;font-size:13px;">Codes (' + d.allCodes.length + '): <code>' + d.allCodes.map(escHtml).join('</code>, <code>') + '</code></div>'
                : '<div style="margin-top:6px;">Code: <code>' + escHtml(d.ticketCode) + '</code></div>';
              var seatsHtml = (d.seatLabels && d.seatLabels.length)
                ? '<div style="margin-top:6px;"><span class="flexevtl-badge flexevtl-badge-info">Seats: ' + d.seatLabels.map(escHtml).join(' | ') + '</span></div>'
                : '';
              out.style.display = 'block';
              out.innerHTML =
                '<div class="flexevtl-pass-card">' +
                  '<div>' +
                    '<span class="flexevtl-badge flexevtl-badge-ok">' + escHtml(d.statusLabel || 'PASS READY') + '</span>' +
                    '<h4 style="margin:8px 0 4px;">' + escHtml(d.eventTitle || '') + '</h4>' +
                    '<div class="flexevtl-muted">' + escHtml(d.tierLabel || '') + ' &bull; ' + escHtml(d.attendee || '') + '</div>' +
                    seatsHtml +
                    codesHtml +
                    '<div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;">' +
                      '<a class="flexevtl-btn" href="' + escHtml(d.pdfUrl) + '" target="_blank" rel="noopener">' + escHtml(d.labelSinglePdf || 'PDF (1/3 A4)') + '</a>' +
                      extraOrderBtn +
                      (d.walletUrl ? '<a class="flexevtl-btn flexevtl-btn-secondary" href="' + escHtml(d.walletUrl) + '" target="_blank" rel="noopener">' + escHtml(d.labelWallet || 'Mobile Wallet') + '</a>' : '') +
                      (d.icsUrl ? '<a class="flexevtl-btn flexevtl-btn-secondary" href="' + escHtml(d.icsUrl) + '">' + escHtml(d.labelIcs || '.ics') + '</a>' : '') +
                    '</div>' +
                  '</div>' +
                  '<div class="flexevtl-qr-frame">' + (d.qrSvg || '') + '</div>' +
                '</div>';
            }
          })
          .catch(function () {
            if (submitBtn) submitBtn.disabled = false;
          });
      });
    });

    // 3. Self-Service Ticket Lookup ([flexext_my_tickets])
    document.querySelectorAll('.flexevtp-lookup-form').forEach(function (lForm) {
      lForm.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var out = lForm.parentNode.querySelector('.flexevtp-lookup-out');
        var fd = new FormData(lForm);
        fd.append('action', 'flexevtp_lookup_ticket');
        if (cfg.csrfName) { fd.append(cfg.csrfName, '1'); } if (cfg.flxLang) { fd.append('flx_lang', cfg.flxLang); }
        fetch(cfg.ajaxUrl, { method: 'POST', body: fd })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (!out) return;
            out.style.display = 'block';
            if (res && res.success && res.data && res.data.html) {
              out.innerHTML = res.data.html;
            } else {
              out.innerHTML = '<div class="flexevtl-scan-result flexevtl-scan-invalid">' +
                escHtml((res && res.data && res.data.message) ? res.data.message : 'Not found') + '</div>';
            }
          });
      });
    });

    // 4. Dedicated Staff Gate QR Check-in Scanner ([flexext_ticket_scanner] & view=scanner)
    document.querySelectorAll('.flexevtl-scanner-box').forEach(function (box) {
      var startBtn = box.querySelector('.flexevtl-cam-start');
      var stopBtn = box.querySelector('.flexevtl-cam-stop');
      var photoInput = box.querySelector('.flexevtl-photo-input');
      var videoWrap = box.querySelector('.flexevtl-video-wrap');
      var video = box.querySelector('video');
      var canvas = box.querySelector('canvas');
      var pinInput = box.querySelector('input[name="gate_pin"]');
      var eventFilter = box.querySelector('select[name="scan_event_id"]');
      var manualInput = box.querySelector('input[name="manual_code"]');
      var manualBtn = box.querySelector('.flexevtl-manual-btn');
      var resultBox = box.querySelector('.flexevtl-scan-output');
      var historyBody = box.querySelector('.flexevtp-scan-history-tbody');
      var kpiInEl = box.querySelector('[data-scan-kpi="checked_in"]');
      var isMobileTpl = !!(document.body && document.body.classList.contains('flexevtl-mobile-scanner-body'));
      var stream = null;
      var scanning = false;
      var lastCode = '';
      var lastTime = 0;

      function verifyPayload(payload) {
        var pin = pinInput ? pinInput.value.trim() : '';
        var fd = new FormData();
        fd.append('action', 'flexevtl_scan');
        if (cfg.csrfName) { fd.append(cfg.csrfName, '1'); } if (cfg.flxLang) { fd.append('flx_lang', cfg.flxLang); }
        fd.append('gate_pin', pin);
        fd.append('qr_payload', payload);
        if (eventFilter && eventFilter.value) {
          fd.append('scan_event_id', eventFilter.value);
        }

        fetch(cfg.ajaxUrl, { method: 'POST', body: fd })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            var ok = !!(res && res.success);
            playTone(ok);
            var d = (res && res.data) ? res.data : {};
            if (ok && kpiInEl) {
              kpiInEl.textContent = String((parseInt(kpiInEl.textContent || '0', 10) || 0) + 1);
            }
            if (resultBox) {
              var seatPill = d.seatLabel
                ? '<div><span class="flexevtp-scan-seat-pill">SEAT: ' + escHtml(d.seatLabel) + (d.seatId ? ' [' + escHtml(d.seatId) + ']' : '') + '</span></div>'
                : '';
              var baseCls = isMobileTpl ? 'flexevtl-scan-output flexevtl-m-verdict flexevtl-scan-result ' : 'flexevtl-scan-output flexevtl-scan-result ';
              var hdrSize = isMobileTpl ? '22px' : '17px';
              var subSize = isMobileTpl ? '18px' : '14.5px';
              resultBox.className = baseCls + (ok ? 'flexevtl-scan-valid' : 'flexevtl-scan-invalid');
              resultBox.style.display = 'block';
              resultBox.innerHTML =
                '<div style="font-size:' + hdrSize + ';font-weight:800;line-height:1.25;">' + (ok ? '\u2713 ' : '\u2717 ') + escHtml(d.message || '') + '</div>' +
                (d.attendee ? '<div style="margin-top:8px;font-size:' + subSize + ';font-weight:700;">' + escHtml(d.attendee) + ' &bull; ' + escHtml(d.tier || '') + ' &bull; <code>' + escHtml(d.code || '') + '</code></div>' : '') +
                seatPill +
                (d.gateStats ? '<div style="margin-top:8px;font-size:15px;font-weight:700;">' + escHtml(d.gateStats) + '</div>' : '');
            }
            if (historyBody) {
              var emptyRow = historyBody.querySelector('.flexevtp-scan-empty');
              if (emptyRow) emptyRow.remove();
              var tr = document.createElement('tr');
              var timeStr = new Date().toLocaleTimeString();
              var seatInfo = d.seatLabel ? (d.seatLabel + (d.seatId ? ' [' + d.seatId + ']' : '')) : (d.tier || '—');
              tr.innerHTML =
                '<td>' + escHtml(timeStr) + '</td>' +
                '<td><code>' + escHtml(d.code || payload) + '</code></td>' +
                '<td>' + escHtml(d.attendee || '—') + '</td>' +
                '<td>' + escHtml(seatInfo) + '</td>' +
                '<td><span class="flexevtl-badge ' + (ok ? 'flexevtl-badge-ok' : 'flexevtl-badge-err') + '">' + escHtml(ok ? 'ADMITTED' : (d.status || 'REJECTED').toUpperCase()) + '</span></td>';
              historyBody.insertBefore(tr, historyBody.firstChild);
            }
          });
      }

      box.querySelectorAll('[data-demo-scan-code]').forEach(function (qBtn) {
        qBtn.addEventListener('click', function (ev) {
          ev.preventDefault();
          var code = qBtn.getAttribute('data-demo-scan-code') || '';
          var pin = qBtn.getAttribute('data-demo-scan-pin') || '';
          if (pin && pinInput) pinInput.value = pin;
          if (manualInput) manualInput.value = code;
          if (code) verifyPayload(code);
        });
      });

      function tick() {
        if (!scanning || !video || !canvas) return;
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
          canvas.width = video.videoWidth;
          canvas.height = video.videoHeight;
          var ctx2d = canvas.getContext('2d');
          ctx2d.drawImage(video, 0, 0, canvas.width, canvas.height);
          if (typeof window.jsQR === 'function') {
            var img = ctx2d.getImageData(0, 0, canvas.width, canvas.height);
            var qr = window.jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
            if (qr && qr.data) {
              var now = Date.now();
              if (qr.data !== lastCode || now - lastTime > 4000) {
                lastCode = qr.data;
                lastTime = now;
                verifyPayload(qr.data);
              }
            }
          }
        }
        if (scanning) window.requestAnimationFrame(tick);
      }

      if (startBtn) {
        startBtn.addEventListener('click', function () {
          if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (resultBox) {
              resultBox.style.display = 'block';
              resultBox.className = 'flexevtl-scan-output flexevtl-scan-result flexevtl-scan-invalid';
              resultBox.textContent = 'Camera API requires HTTPS and browser permission.';
            }
            return;
          }
          navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
            .then(function (s) {
              stream = s;
              scanning = true;
              if (videoWrap) videoWrap.style.display = 'flex';
              if (startBtn) startBtn.style.display = 'none';
              if (stopBtn) stopBtn.style.display = 'inline-flex';
              video.srcObject = s;
              video.setAttribute('playsinline', 'true');
              video.play();
              window.requestAnimationFrame(tick);
            })
            .catch(function (err) {
              if (resultBox) {
                resultBox.style.display = 'block';
                resultBox.className = 'flexevtl-scan-output flexevtl-scan-result flexevtl-scan-invalid';
                resultBox.textContent = 'Camera access denied: ' + (err && err.message ? err.message : '');
              }
            });
        });
      }

      if (stopBtn) {
        stopBtn.addEventListener('click', function () {
          scanning = false;
          if (stream) {
            stream.getTracks().forEach(function (t) { t.stop(); });
            stream = null;
          }
          if (videoWrap) videoWrap.style.display = 'none';
          if (stopBtn) stopBtn.style.display = 'none';
          if (startBtn) startBtn.style.display = 'inline-flex';
        });
      }

      if (photoInput) {
        photoInput.addEventListener('change', function () {
          var file = photoInput.files && photoInput.files[0];
          if (!file || typeof window.jsQR !== 'function') return;
          var reader = new FileReader();
          reader.onload = function (evLoad) {
            var imgEl = new Image();
            imgEl.onload = function () {
              var off = document.createElement('canvas');
              var maxDim = 1400;
              var w = imgEl.width;
              var h = imgEl.height;
              if (w > maxDim || h > maxDim) {
                var ratio = Math.min(maxDim / w, maxDim / h);
                w = Math.round(w * ratio);
                h = Math.round(h * ratio);
              }
              off.width = w;
              off.height = h;
              var ctxOff = off.getContext('2d');
              ctxOff.drawImage(imgEl, 0, 0, w, h);
              var imgData = ctxOff.getImageData(0, 0, w, h);
              var qrRes = window.jsQR(imgData.data, imgData.width, imgData.height);
              if (qrRes && qrRes.data) {
                verifyPayload(qrRes.data);
              } else if (resultBox) {
                resultBox.style.display = 'block';
                resultBox.className = 'flexevtl-scan-output flexevtl-m-verdict flexevtl-scan-result flexevtl-scan-invalid';
                resultBox.textContent = 'No readable QR code detected in photo.';
              }
              photoInput.value = '';
            };
            imgEl.src = evLoad.target.result;
          };
          reader.readAsDataURL(file);
        });
      }

      if (manualBtn && manualInput) {
        manualBtn.addEventListener('click', function () {
          var val = manualInput.value.trim();
          if (val) verifyPayload(val);
        });
        manualInput.addEventListener('keydown', function (ev) {
          if (ev.key === 'Enter') {
            ev.preventDefault();
            var val = manualInput.value.trim();
            if (val) verifyPayload(val);
          }
        });
      }
    });
  });
})();
