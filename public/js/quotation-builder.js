/**
 * Quotation Builder — Pratinjau real-time, Template Biaya, Kalkulator Solar & Ritase, dan Google Maps.
 * Catatan: Perhitungan otoritatif tetap dilakukan di server (QuotationCalculatorService).
 */
(function () {
  'use strict';

  var cfg = window.BUMIGAS_BUILDER_CONFIG || {};
  var fmt = window.BumigasFmt;

  function num(id) {
    var el = typeof id === 'string' ? document.getElementById(id) : id;
    if (!el) return 0;
    var v = parseFloat(String(el.value || '0').replace(',', '.'));
    return isNaN(v) ? 0 : v;
  }

  function round2(v) {
    return Math.round((v + Number.EPSILON) * 100) / 100;
  }

  function getSelectedMode() {
    var checked = document.querySelector('input[name="input_mode"]:checked');
    return checked ? checked.value : 'fuel';
  }

  function getSelectedSolarMode() {
    var checked = document.querySelector('input[name="solar_mode"]:checked');
    return checked ? checked.value : 'manual';
  }

  function updateModePanels() {
    var mode = getSelectedMode();
    var fuelEl = document.getElementById('fuelModeFields');
    var cngEl = document.getElementById('cngModeFields');
    if (fuelEl) fuelEl.style.display = mode === 'fuel' ? '' : 'none';
    if (cngEl) cngEl.style.display = mode === 'cng_direct' ? '' : 'none';
  }

  function updateSolarPanels() {
    var mode = getSelectedSolarMode();
    var autoEl = document.getElementById('solarAutoFields');
    var manualEl = document.getElementById('solarManualFields');
    if (autoEl) autoEl.style.display = mode === 'otomatis' ? '' : 'none';
    if (manualEl) manualEl.style.display = mode === 'manual' ? '' : 'none';
  }

  function updateFuelUnitAddon() {
    var sel = document.getElementById('fuel_reference_id');
    var addon = document.getElementById('fuelUnitAddon');
    if (!sel || !addon) return;
    var fuel = cfg.fuels && cfg.fuels[sel.value];
    addon.textContent = fuel ? fuel.satuan : 'unit';
  }

  function calcSolarPreview() {
    var mode = getSelectedSolarMode();
    var hari = num('solar_hari');
    if (mode === 'otomatis') {
      var jarak = num('jarak_km');
      var kpl = num('solar_km_per_liter') || 5;
      var harga = num('solar_harga_liter');
      var makan = num('solar_uang_makan');
      var unit = num('solar_jumlah_unit');
      var perRit = (jarak * 2 / kpl) * harga + makan;
      var total = round2(perRit * hari * unit);
      var prev = document.getElementById('solarAutoPreview');
      if (prev) prev.textContent = fmt.rp(total, 0) + ' (' + fmt.rp(perRit, 0) + '/rit)';
      return { qty: round2(hari * unit), tarif: round2(perRit), basis: 'per_rit', total: total };
    } else {
      var tarifHarian = num('solar_tarif_harian');
      var totalM = round2(tarifHarian * hari);
      var prevM = document.getElementById('solarManualPreview');
      if (prevM) prevM.textContent = fmt.rp(totalM, 0);
      return { qty: hari, tarif: round2(tarifHarian), basis: 'per_hari', total: totalM };
    }
  }

  function syncZeroRowsVisibility() {
    var toggle = document.getElementById('toggleZeroRows');
    var showZero = toggle && toggle.checked;
    document.querySelectorAll('#costItemsBody .cost-item-row').forEach(function (row) {
      if (row.classList.contains('is-zero-row')) {
        row.style.display = showZero ? '' : 'none';
      }
    });
  }

  function recalculateAll() {
    updateFuelUnitAddon();

    var mode = getSelectedMode();
    var faktorVol = num('faktor_volume') || 27.85;
    var faktorHarga = num('faktor_harga') || 27.85;
    var kurs = num('kurs_usd') || 19000;
    var hargaJualRpM3 = num('harga_jual_rp_m3');
    var hargaBeliUsd = num('harga_beli_usd_mmbtu');
    var hppUsd = num('hpp_usd_mmbtu');
    var jamOperasi = num('jam_operasi_hari') || 8;
    var hariOperasi = num('hari_operasi_bulan') || 30;

    var mmbtu = 0;
    var m3 = 0;
    var biayaBbmSekarang = null;

    if (mode === 'fuel') {
      var fuelId = document.getElementById('fuel_reference_id')?.value;
      var fuel = cfg.fuels && cfg.fuels[fuelId];
      var btu = fuel ? fuel.btu : 0;
      var vol = num('fuel_volume_bulan');
      var hargaBbm = num('fuel_harga_satuan');
      mmbtu = vol * btu / 1000000;
      m3 = mmbtu * faktorVol;
      biayaBbmSekarang = round2(vol * hargaBbm);
    } else {
      m3 = num('cng_m3_input');
      mmbtu = faktorVol > 0 ? (m3 / faktorVol) : 0;
    }

    var hargaJualUsd = kurs > 0 ? (hargaJualRpM3 * faktorHarga / kurs) : 0;
    var marginUsd = hargaJualUsd - hargaBeliUsd - hppUsd;
    var omzet = round2(mmbtu * hargaJualUsd * kurs);
    var marginKotor = round2(marginUsd * kurs * mmbtu);
    var m3PerJam = (hariOperasi * jamOperasi) > 0 ? (m3 / hariOperasi / jamOperasi) : 0;

    // Solar & cost rows
    var solar = calcSolarPreview();
    var totalBiaya = 0;

    document.querySelectorAll('#costItemsBody .cost-item-row').forEach(function (row) {
      var kat = row.querySelector('.cost-kategori')?.value;
      var basisSel = row.querySelector('.cost-basis');
      var qtyEl = row.querySelector('.cost-qty');
      var tarifEl = row.querySelector('.cost-tarif');
      var totalEl = row.querySelector('.cost-total');
      var overrideEl = row.querySelector('.cost-override');
      var feeWrap = row.querySelector('.fee-recipient-wrap');

      if (feeWrap) feeWrap.style.display = kat === 'fee' ? '' : 'none';

      var isOverride = overrideEl && overrideEl.checked;
      if (totalEl) totalEl.readOnly = !isOverride;

      var rowTotal = 0;
      if (isOverride) {
        rowTotal = round2(num(totalEl));
      } else if (kat === 'solar_ritase') {
        if (basisSel) basisSel.value = solar.basis;
        if (qtyEl) qtyEl.value = solar.qty;
        if (tarifEl) tarifEl.value = solar.tarif;
        rowTotal = solar.total;
        if (totalEl) totalEl.value = rowTotal.toFixed(2);
      } else if (basisSel && basisSel.value === 'per_m3') {
        var tarifM3 = num(tarifEl);
        if (qtyEl) qtyEl.value = m3.toFixed(2);
        rowTotal = round2(tarifM3 * m3);
        if (totalEl) totalEl.value = rowTotal.toFixed(2);
      } else {
        rowTotal = round2(num(qtyEl) * num(tarifEl));
        if (totalEl) totalEl.value = rowTotal.toFixed(2);
      }

      totalBiaya = round2(totalBiaya + rowTotal);
    });

    var tableTotalEl = document.getElementById('tableCostTotal');
    if (tableTotalEl) tableTotalEl.textContent = fmt.rp(totalBiaya, 2);

    var untung = round2(marginKotor - totalBiaya);
    var marginPct = omzet > 0 ? (untung / omzet) * 100 : 0;

    var breakeven = 0;
    if (mmbtu > 0 && faktorHarga > 0) {
      breakeven = round2(((hargaBeliUsd + hppUsd) * kurs + (totalBiaya / mmbtu)) / faktorHarga);
    }

    // Rekomendasi PRS
    if (cfg.prsTariffs && cfg.prsTariffs.length > 0) {
      var rec = cfg.prsTariffs.find(function (p) { return p.kapasitas >= m3PerJam; }) || cfg.prsTariffs[cfg.prsTariffs.length - 1];
      var hint = document.getElementById('prsRecommendHint');
      if (hint && rec) {
        hint.textContent = 'Rekomendasi (' + fmt.number(m3PerJam, 1) + ' m3/jam): ' + rec.nama;
      }
    }

    // Update Simulasi Panel
    var elMmbtu = document.getElementById('simMmbtu');
    var elM3 = document.getElementById('simM3');
    var elM3Jam = document.getElementById('simM3Jam');
    var elHargaUsd = document.getElementById('simHargaUsd');
    var elOmzet = document.getElementById('simOmzet');

    if (elMmbtu) elMmbtu.textContent = fmt.number(mmbtu, 4) + ' MMBTU';
    if (elM3) elM3.textContent = fmt.number(m3, 2) + ' m3';
    if (elM3Jam) elM3Jam.textContent = fmt.number(m3PerJam, 2) + ' m3/jam';
    if (elHargaUsd) elHargaUsd.textContent = fmt.usd(hargaJualUsd, 4) + ' /MMBTU';
    if (elOmzet) elOmzet.textContent = fmt.rp(omzet, 2);

    // Penghematan Klien & Bar Perbandingan
    var savingCard = document.getElementById('simSavingCard');
    var savingLabel = document.getElementById('simSavingLabel');
    var savingValue = document.getElementById('simSavingValue');
    var savingSub = document.getElementById('simSavingSub');
    var compareBars = document.getElementById('simCompareBars');

    if (mode === 'fuel' && biayaBbmSekarang !== null) {
      var hemat = round2(biayaBbmSekarang - omzet);
      var hematPct = biayaBbmSekarang > 0 ? (hemat / biayaBbmSekarang) * 100 : 0;
      var isNeg = hemat < 0;

      if (savingCard) savingCard.classList.toggle('is-negative', isNeg);
      if (savingLabel) savingLabel.textContent = isNeg ? 'PERINGATAN: PENGHEMATAN KLIEN NEGATIF' : 'PENGHEMATAN KLIEN / BULAN';
      if (savingValue) {
        savingValue.textContent = fmt.rp(hemat, 2);
        savingValue.className = 'sim-hero-value num ' + (isNeg ? 'text-danger' : 'text-success');
      }
      if (savingSub) {
        savingSub.textContent = isNeg
          ? 'Biaya CNG lebih mahal ' + fmt.pct(Math.abs(hematPct), 2) + ' dari BBM saat ini!'
          : 'Hemat ' + fmt.pct(hematPct, 2) + ' per bulan (' + fmt.rp(hemat * 12, 0) + ' / tahun)';
      }

      if (compareBars) {
        compareBars.style.display = '';
        var maxVal = Math.max(biayaBbmSekarang, omzet, 1);
        document.getElementById('simBarCurrentVal').textContent = fmt.rp(biayaBbmSekarang, 0);
        document.getElementById('simBarCngVal').textContent = fmt.rp(omzet, 0);
        document.getElementById('simBarCurrentFill').style.width = Math.min(100, (biayaBbmSekarang / maxVal) * 100) + '%';
        document.getElementById('simBarCngFill').style.width = Math.min(100, (omzet / maxVal) * 100) + '%';
      }
    } else {
      if (savingCard) savingCard.classList.remove('is-negative');
      if (savingLabel) savingLabel.textContent = 'ESTIMASI BIAYA CNG KLIEN / BULAN';
      if (savingValue) {
        savingValue.textContent = fmt.rp(omzet, 2);
        savingValue.className = 'sim-hero-value num text-secondary';
      }
      if (savingSub) savingSub.textContent = 'Mode input langsung m3/bulan (tanpa perbandingan BBM lama)';
      if (compareBars) compareBars.style.display = 'none';
    }

    // Internal numbers
    if (cfg.canInternal) {
      var elMarginUsd = document.getElementById('simMarginUsd');
      var elMarginKotor = document.getElementById('simMarginKotor');
      var elTotalBiaya = document.getElementById('simTotalBiaya');
      var elUntung = document.getElementById('simUntung');
      var elMarginPct = document.getElementById('simMarginPct');
      var elBE = document.getElementById('simBreakeven');

      if (elMarginUsd) elMarginUsd.textContent = fmt.usd(marginUsd, 4) + ' /MMBTU';
      if (elMarginKotor) elMarginKotor.textContent = fmt.rp(marginKotor, 2);
      if (elTotalBiaya) elTotalBiaya.textContent = fmt.rp(totalBiaya, 2);
      if (elUntung) {
        elUntung.textContent = fmt.rp(untung, 2);
        elUntung.className = 'num ' + (untung < 0 ? 'text-danger' : 'text-success');
      }
      if (elMarginPct) {
        elMarginPct.textContent = fmt.pct(marginPct, 2);
        elMarginPct.className = 'num ' + (marginPct < 0 ? 'text-danger' : 'text-success');
      }
      if (elBE) elBE.textContent = fmt.rp(breakeven, 2) + ' /m3';
    }

    // Update map distance pill
    var distPill = document.getElementById('mapDistancePill');
    if (distPill) distPill.textContent = fmt.number(num('jarak_km'), 1) + ' km';

    var lat = document.getElementById('lokasi_lat')?.value;
    var lng = document.getElementById('lokasi_lng')?.value;
    var fbCoords = document.getElementById('mapFallbackCoords');
    if (fbCoords) {
      fbCoords.textContent = (lat && lng) ? ('Lat ' + Number(lat).toFixed(5) + ', Lng ' + Number(lng).toFixed(5)) : 'Koordinat klien belum dipilih';
    }
  }

  function createCostRow(index, item) {
    var tr = document.createElement('tr');
    tr.className = 'cost-item-row';
    tr.setAttribute('data-index', index);

    var catOpts = Object.keys(cfg.categories || {}).map(function (k) {
      return '<option value="' + k + '"' + (item.kategori === k ? ' selected' : '') + '>' + cfg.categories[k] + '</option>';
    }).join('');

    var basisOpts = Object.keys(cfg.bases || {}).map(function (k) {
      return '<option value="' + k + '"' + ((item.basis || 'per_bulan') === k ? ' selected' : '') + '>' + cfg.bases[k] + '</option>';
    }).join('');

    tr.innerHTML =
      '<td>' +
        '<select name="cost_items[' + index + '][kategori]" class="form-select form-select-sm cost-kategori" style="margin-bottom:5px;">' + catOpts + '</select>' +
        '<input type="text" name="cost_items[' + index + '][nama]" class="form-control form-control-sm cost-nama" value="' + (item.nama || '') + '" placeholder="Nama item biaya" required>' +
        '<div class="fee-recipient-wrap" style="margin-top:5px;' + (item.kategori === 'fee' ? '' : 'display:none;') + '">' +
          '<input type="text" name="cost_items[' + index + '][penerima_fee]" class="form-control form-control-sm cost-penerima" value="' + (item.penerima_fee || '') + '" placeholder="Penerima fee">' +
        '</div>' +
      '</td>' +
      '<td><select name="cost_items[' + index + '][basis]" class="form-select form-select-sm cost-basis">' + basisOpts + '</select></td>' +
      '<td class="num"><input type="number" step="0.01" min="0" name="cost_items[' + index + '][qty]" class="form-control form-control-sm num cost-qty" value="' + (item.qty !== undefined ? item.qty : 1) + '"></td>' +
      '<td class="num"><input type="number" step="0.01" min="0" name="cost_items[' + index + '][tarif]" class="form-control form-control-sm num cost-tarif" value="' + (item.tarif !== undefined ? item.tarif : 0) + '"></td>' +
      '<td class="num"><input type="number" step="0.01" min="0" name="cost_items[' + index + '][total]" class="form-control form-control-sm num fw-600 cost-total" value="' + (item.total || 0) + '" readonly></td>' +
      '<td class="text-center"><input type="checkbox" name="cost_items[' + index + '][is_manual_override]" value="1" class="cost-override" style="accent-color:var(--color-primary);"></td>' +
      '<td class="text-center"><button type="button" class="btn btn-ghost btn-sm btn-remove-cost" style="padding:0 6px;">&times;</button></td>';

    return tr;
  }

  function nextRowIndex() {
    var max = 0;
    document.querySelectorAll('#costItemsBody .cost-item-row').forEach(function (r) {
      var i = parseInt(r.getAttribute('data-index') || '0', 10);
      if (i >= max) max = i + 1;
    });
    return max;
  }

  // Server-side Google Routes Distance Calculation
  async function requestServerDistance(forceRefresh) {
    var lat = parseFloat(document.getElementById('lokasi_lat')?.value || '');
    var lng = parseFloat(document.getElementById('lokasi_lng')?.value || '');
    var noteEl = document.getElementById('distanceStatusNote');
    var btn = document.getElementById('btnRecalcDistance');

    if (isNaN(lat) || isNaN(lng)) {
      if (noteEl) noteEl.textContent = 'Isi koordinat Latitude & Longitude klien (atau pilih dari Google Places) terlebih dahulu.';
      return;
    }

    if (btn) {
      btn.disabled = true;
      btn.textContent = 'Menghitung...';
    }

    try {
      var resp = await fetch(cfg.distanceUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': cfg.csrfToken
        },
        body: JSON.stringify({ lat: lat, lng: lng, force_refresh: !!forceRefresh })
      });
      var data = await resp.json();

      if (data.ok && data.distance_km !== null) {
        document.getElementById('jarak_km').value = data.distance_km;
        document.getElementById('jarak_source').value = 'google';
        document.getElementById('jarak_calculated_at').value = data.calculated_at || '';
        document.getElementById('route_duration_text').value = data.duration_text || '';
        document.getElementById('route_polyline').value = data.encoded_polyline || '';

        var chip = document.getElementById('jarakSourceChip');
        if (chip) {
          chip.className = 'status-chip status-success';
          chip.textContent = data.cached ? 'Sumber: Google Maps (Cache)' : 'Sumber: Google Maps';
        }
        if (noteEl) noteEl.textContent = data.message + (data.duration_text ? ' Estimasi tempuh: ' + data.duration_text + '.' : '');
        var durEl = document.getElementById('mapFallbackDuration');
        if (durEl && data.duration_text) durEl.textContent = data.duration_text;
        recalculateAll();
      } else {
        if (noteEl) noteEl.textContent = data.message || 'Gagal menghitung otomatis. Gunakan input manual.';
      }
    } catch (err) {
      if (noteEl) noteEl.textContent = 'Gagal menghubungi server perhitungan jarak. Tetap dapat diisi manual.';
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.textContent = 'Hitung Ulang';
      }
    }
  }

  // Optional Google Maps JS + Places Autocomplete
  var gMap = null;
  var gClientMarker = null;
  var gRouteLine = null;

  window.initBumigasGoogleMap = function () {
    if (!window.google || !window.google.maps) return;
    var canvas = document.getElementById('googleMapCanvas');
    if (!canvas) return;

    var oLat = (cfg.origin && cfg.origin.lat) ? Number(cfg.origin.lat) : -6.98448;
    var oLng = (cfg.origin && cfg.origin.lng) ? Number(cfg.origin.lng) : 110.41701;

    gMap = new google.maps.Map(canvas, {
      center: { lat: oLat, lng: oLng },
      zoom: 10,
      mapTypeControl: false,
      streetViewControl: false
    });

    new google.maps.Marker({
      position: { lat: oLat, lng: oLng },
      map: gMap,
      title: (cfg.origin && cfg.origin.nama) || 'Mother Station'
    });

    var addrInput = document.getElementById('lokasi_alamat');
    if (addrInput && google.maps.places) {
      var autocomplete = new google.maps.places.Autocomplete(addrInput, {
        componentRestrictions: { country: 'id' },
        fields: ['formatted_address', 'geometry', 'address_components']
      });
      autocomplete.addListener('place_changed', function () {
        var place = autocomplete.getPlace();
        if (!place.geometry || !place.geometry.location) return;
        var lat = place.geometry.location.lat();
        var lng = place.geometry.location.lng();
        document.getElementById('lokasi_lat').value = lat.toFixed(7);
        document.getElementById('lokasi_lng').value = lng.toFixed(7);

        if (place.address_components) {
          var cityComp = place.address_components.find(function (c) {
            return c.types.indexOf('administrative_area_level_2') !== -1 || c.types.indexOf('locality') !== -1;
          });
          if (cityComp) document.getElementById('lokasi_kota').value = cityComp.long_name;
        }
        plotClientOnGoogleMap(lat, lng, oLat, oLng);
        requestServerDistance(false);
      });
    }

    var initLat = parseFloat(document.getElementById('lokasi_lat')?.value || '');
    var initLng = parseFloat(document.getElementById('lokasi_lng')?.value || '');
    if (!isNaN(initLat) && !isNaN(initLng)) {
      plotClientOnGoogleMap(initLat, initLng, oLat, oLng);
    }
  };

  function plotClientOnGoogleMap(lat, lng, oLat, oLng) {
    if (!gMap || !window.google) return;
    if (gClientMarker) gClientMarker.setMap(null);
    if (gRouteLine) gRouteLine.setMap(null);

    gClientMarker = new google.maps.Marker({
      position: { lat: lat, lng: lng },
      map: gMap,
      title: 'Lokasi Klien'
    });

    var primaryColor = getComputedStyle(document.documentElement).getPropertyValue('--color-primary').trim() || '#0057B8';
    gRouteLine = new google.maps.Polyline({
      path: [{ lat: oLat, lng: oLng }, { lat: lat, lng: lng }],
      geodesic: true,
      strokeColor: primaryColor,
      strokeOpacity: 0.85,
      strokeWeight: 3,
      map: gMap
    });

    var bounds = new google.maps.LatLngBounds();
    bounds.extend({ lat: oLat, lng: oLng });
    bounds.extend({ lat: lat, lng: lng });
    gMap.fitBounds(bounds);
  }

  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('quotationForm');
    if (!form) return;

    // Mode listeners
    document.querySelectorAll('input[name="input_mode"]').forEach(function (r) {
      r.addEventListener('change', function () {
        updateModePanels();
        recalculateAll();
      });
    });

    document.querySelectorAll('input[name="solar_mode"]').forEach(function (r) {
      r.addEventListener('change', function () {
        updateSolarPanels();
        recalculateAll();
      });
    });

    // Sync solar hari inputs
    var hariAuto = document.getElementById('solar_hari_auto');
    var hariManual = document.getElementById('solar_hari_manual');
    var hariHidden = document.getElementById('solar_hari');
    if (hariAuto && hariHidden) {
      hariAuto.addEventListener('input', function () {
        hariHidden.value = hariAuto.value;
        if (hariManual) hariManual.value = hariAuto.value;
        recalculateAll();
      });
    }
    if (hariManual && hariHidden) {
      hariManual.addEventListener('input', function () {
        hariHidden.value = hariManual.value;
        if (hariAuto) hariAuto.value = hariManual.value;
        recalculateAll();
      });
    }

    // Prospect auto-fill location & title when creating new
    var prospectSel = document.getElementById('prospect_id');
    if (prospectSel) {
      prospectSel.addEventListener('change', function () {
        var p = cfg.prospects && cfg.prospects[prospectSel.value];
        if (!p) return;
        var judul = document.getElementById('judul');
        if (judul && !judul.value.trim()) judul.value = 'Penawaran Suplai CNG — ' + p.nama;
        var addr = document.getElementById('lokasi_alamat');
        if (addr && p.alamat) addr.value = p.alamat;
        var kota = document.getElementById('lokasi_kota');
        if (kota && p.kota) kota.value = p.kota;
        var lat = document.getElementById('lokasi_lat');
        var lng = document.getElementById('lokasi_lng');
        if (lat && p.lat) lat.value = p.lat;
        if (lng && p.lng) lng.value = p.lng;
        recalculateAll();
      });
    }

    // Manual edit jarak marks source = manual
    var jarakEl = document.getElementById('jarak_km');
    if (jarakEl) {
      jarakEl.addEventListener('input', function () {
        document.getElementById('jarak_source').value = 'manual';
        var chip = document.getElementById('jarakSourceChip');
        if (chip) {
          chip.className = 'status-chip status-neutral';
          chip.textContent = 'Sumber: Manual';
        }
      });
    }

    // Recalc distance button
    var recalcBtn = document.getElementById('btnRecalcDistance');
    if (recalcBtn) {
      recalcBtn.addEventListener('click', function () {
        requestServerDistance(true);
      });
    }

    // PRS dropdown syncs PRS row
    var prsSel = document.getElementById('prs_tariff_id');
    if (prsSel) {
      prsSel.addEventListener('change', function () {
        var opt = prsSel.options[prsSel.selectedIndex];
        var tarif = opt ? parseFloat(opt.getAttribute('data-tarif') || '0') : 0;
        var nama = opt ? (opt.getAttribute('data-nama') || '') : '';
        if (!tarif) return;

        var prsRow = Array.from(document.querySelectorAll('#costItemsBody .cost-item-row')).find(function (r) {
          return r.querySelector('.cost-kategori')?.value === 'prs';
        });
        if (prsRow) {
          prsRow.classList.remove('is-zero-row');
          prsRow.style.display = '';
          prsRow.querySelector('.cost-nama').value = 'Biaya ' + nama;
          prsRow.querySelector('.cost-qty').value = 1;
          prsRow.querySelector('.cost-tarif').value = tarif;
          prsRow.querySelector('.cost-basis').value = 'per_bulan';
          recalculateAll();
        }
      });
    }

    // Toggle zero rows
    var zeroToggle = document.getElementById('toggleZeroRows');
    if (zeroToggle) {
      zeroToggle.addEventListener('change', syncZeroRowsVisibility);
    }

    // Add cost row
    var addBtn = document.getElementById('btnAddCostRow');
    if (addBtn) {
      addBtn.addEventListener('click', function () {
        var tbody = document.getElementById('costItemsBody');
        var row = createCostRow(nextRowIndex(), { kategori: 'lain_lain', nama: '', qty: 1, tarif: 0, basis: 'per_bulan', total: 0 });
        tbody.appendChild(row);
        recalculateAll();
      });
    }

    // Remove cost row (event delegation)
    document.getElementById('costItemsBody')?.addEventListener('click', function (e) {
      if (e.target.closest('.btn-remove-cost')) {
        e.target.closest('.cost-item-row').remove();
        recalculateAll();
      }
    });

    // Apply Cost Template
    var applyTplBtn = document.getElementById('btnApplyTemplate');
    if (applyTplBtn) {
      applyTplBtn.addEventListener('click', async function () {
        var tplId = document.getElementById('costTemplateSelect')?.value;
        if (!tplId) return;
        applyTplBtn.disabled = true;
        applyTplBtn.textContent = 'Memuat...';
        try {
          var res = await fetch(cfg.templateUrlBase + '/' + tplId + '/items', { headers: { 'Accept': 'application/json' } });
          var data = await res.json();
          if (data.prs_tariff_id && document.getElementById('prs_tariff_id')) {
            document.getElementById('prs_tariff_id').value = data.prs_tariff_id;
          }
          if (data.solar_mode) {
            var radio = document.querySelector('input[name="solar_mode"][value="' + data.solar_mode + '"]');
            if (radio) radio.checked = true;
            updateSolarPanels();
          }
          var tbody = document.getElementById('costItemsBody');
          tbody.innerHTML = '';
          (data.items || []).forEach(function (it, idx) {
            tbody.appendChild(createCostRow(idx, it));
          });
          recalculateAll();
        } finally {
          applyTplBtn.disabled = false;
          applyTplBtn.textContent = 'Terapkan Template';
        }
      });
    }

    // Live recalc on any form input/change
    form.addEventListener('input', recalculateAll);
    form.addEventListener('change', recalculateAll);

    updateModePanels();
    updateSolarPanels();
    syncZeroRowsVisibility();
    recalculateAll();
  });
})();
