(function () {
  if (window.OamMaps) return;

  function draw(map, settings) {
    settings.markers.forEach(function (item) {
      var marker = new maplibregl.Marker({ color: item.color }).setLngLat(item.at);
      if (item.label) {
        // setText(), never setHTML(): the label may come from a visitor.
        marker.setPopup(new maplibregl.Popup({ offset: 32 }).setText(item.label));
      }
      marker.addTo(map);
      if (item.label) marker.getElement().setAttribute('aria-label', item.label);
    });
    if (settings.line.length < 2) return;
    map.on('load', function () {
      map.addSource('oam-line', {
        type: 'geojson',
        data: { type: 'Feature', properties: {}, geometry: { type: 'LineString', coordinates: settings.line } },
      });
      map.addLayer({
        id: 'oam-line',
        type: 'line',
        source: 'oam-line',
        layout: { 'line-cap': 'round', 'line-join': 'round' },
        paint: { 'line-color': settings.lineColor, 'line-width': 5 },
      });
    });
  }

  function isFrom(origin, url) {
    try {
      return new URL(url, origin).origin === origin;
    } catch (error) {
      return false; // malformed address
    }
  }

  function show(element) {
    var settings = JSON.parse(element.getAttribute('data-oam-map'));
    var origin = new URL(settings.style).origin;
    var options = {
      container: element.querySelector('.oam-map-canvas'),
      style: settings.style,
      attributionControl: false, // written in the page, where no script can fail to show them
      transformRequest: function (url) {
        // The key goes to the OpenAfricaMaps server only.
        return settings.key && isFrom(origin, url)
          ? { url: url, headers: { Authorization: 'Bearer ' + settings.key } }
          : { url: url };
      },
    };
    if (settings.center) {
      options.center = settings.center;
      options.zoom = settings.zoom === null ? 12 : settings.zoom;
    } else if (settings.bounds) {
      options.bounds = settings.bounds;
      options.fitBoundsOptions = { padding: 48, maxZoom: settings.zoom === null ? 15 : settings.zoom };
    } else if (settings.zoom !== null) {
      options.zoom = settings.zoom;
    }
    var map = new maplibregl.Map(options);
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');
    draw(map, settings);
    element.oamMap = map;
    element.dispatchEvent(new CustomEvent('oam-map:created', { bubbles: true, detail: { map: map } }));
  }

  window.OamMaps = {
    // Call it after adding a map to the page with a script.
    refresh: function () {
      if (!window.maplibregl) {
        console.error('OpenAfricaMaps: MapLibre GL JS is not loaded.');
        return;
      }
      document.querySelectorAll('[data-oam-map]').forEach(function (element) {
        if (!element.oamMap) show(element);
      });
    },
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.OamMaps.refresh);
  } else {
    window.OamMaps.refresh();
  }
})();
