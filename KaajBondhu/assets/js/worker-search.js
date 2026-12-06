/* KaajBondhu - Worker search: live filtering via API with full card rendering & progressive enhancement */
(function () {
  var form = document.getElementById('workerSearchForm');
  var results = document.getElementById('workerResults');
  var countBanner = document.getElementById('workerCountBanner');
  if (!form || !results) return;

  var apiUrl = form.getAttribute('data-api') || 'api/search-workers.php';
  var detailsBase = form.getAttribute('data-details-url') || 'worker-details.php';
  var debounce;

  function esc(str) {
    var d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
  }

  function renderCard(w) {
    var isDemo = Number(w.is_demo) === 1;
    var verified = !isDemo && w.verification_status === 'verified';
    var badgeClass = verified ? 'badge-verified' : 'badge-pending';
    var badgeLabel = verified ? '✓ Verified' : (isDemo ? 'Demo Profile' : 'Unverified');
    var availClass = w.avail_status === 'available' ? 'ok' : (w.avail_status === 'partial' ? 'warn' : 'muted');
    var availLabel = w.avail_status === 'available' ? 'Available'
      : (w.avail_status === 'partial' ? 'Partially Available'
      : (w.avail_status === 'not_available' ? 'Not Available' : 'Availability not confirmed'));
    var timeHtml = ((w.avail_status === 'available' || w.avail_status === 'partial') && (w.start_time || w.end_time))
      ? '<li><strong>Hours:</strong> ' + esc((w.start_time || '').slice(0, 5)) + ' – ' + esc((w.end_time || '').slice(0, 5)) + '</li>'
      : '';
    var demoHtml = isDemo ? '<p class="demo-label">Fictional Demo Profile – Not a Real Service Provider</p>' : '';
    var updatedHtml = w.last_updated_formatted ? '<li class="hint">Updated: ' + esc(w.last_updated_formatted) + '</li>' : '';
    var pinPart = w.pin_code ? ' · PIN ' + esc(w.pin_code) : '';

    return '<article class="worker-card">' +
      '<div class="worker-card-top">' +
        '<img src="' + esc(w.photo_url) + '" alt="Profile photo of ' + esc(w.user_name) + '" loading="lazy" class="worker-photo">' +
        '<div class="worker-head">' +
          '<h3>' + esc(w.user_name) + '</h3>' +
          '<p class="worker-cat">' + esc(w.category_label) + '</p>' +
          '<p class="worker-loc">' + esc(w.location_label) + pinPart + '</p>' +
        '</div>' +
        '<span class="badge ' + badgeClass + '">' + badgeLabel + '</span>' +
      '</div>' +
      demoHtml +
      '<ul class="worker-meta">' +
        '<li><strong>Experience:</strong> ' + Number(w.experience || 0) + ' yr(s)</li>' +
        '<li><strong>Expected wage:</strong> ' + esc(w.wage_formatted) + '</li>' +
        '<li><strong>Availability:</strong> <span class="avail avail-' + availClass + '">' + esc(availLabel) + '</span>' +
          (w.avail_date_formatted ? ' (' + esc(w.avail_date_formatted) + ')' : '') + '</li>' +
        timeHtml +
        updatedHtml +
      '</ul>' +
      '<div class="card-actions">' +
        '<a class="btn btn-primary btn-sm" href="' + esc(detailsBase + '?id=' + encodeURIComponent(w.id)) + '">View Profile</a>' +
        '<a class="btn btn-outline btn-sm" href="' + esc(detailsBase + '?id=' + encodeURIComponent(w.id) + '#contact') + '">Contact Worker</a>' +
      '</div>' +
    '</article>';
  }

  function load(pushUrl) {
    var params = new URLSearchParams(new FormData(form));
    // Remove empty parameters for cleaner URLs
    Array.from(params.keys()).forEach(function (k) {
      if (!params.get(k)) params.delete(k);
    });
    if (pushUrl && window.history && window.history.replaceState) {
      var qs = params.toString();
      window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : ''));
    }
    results.innerHTML = '<div class="empty-state"><span class="spinner" aria-hidden="true"></span><p>Searching local workers…</p></div>';
    fetch(apiUrl + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json.success) {
          results.innerHTML = '<div class="empty-state"><p>' + esc(json.message || 'Search could not be completed.') + '</p></div>';
          return;
        }
        var d = json.data || {};
        var workers = d.workers || [];
        if (countBanner) {
          countBanner.textContent = (d.total || 0) + ' worker(s) matched your criteria';
        }
        if (!workers.length) {
          results.innerHTML = '<div class="empty-state"><div class="big">🔍</div><h3>No Matching Workers Found</h3><p>No workers matched your selected category, location or date/time criteria. Try broadening your filters or clearing the date filter.</p><a class="btn btn-outline btn-sm" href="find-worker.php">Clear All Filters</a></div>';
          return;
        }
        results.innerHTML = '<div class="grid grid-3">' + workers.map(renderCard).join('') + '</div>';
      })
      .catch(function () {
        // Fallback to standard server-rendered GET submission
        form.submit();
      });
  }

  form.addEventListener('change', function () {
    clearTimeout(debounce);
    debounce = setTimeout(function () { load(true); }, 250);
  });
})();
