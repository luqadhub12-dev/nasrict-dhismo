/* NASRICT: read-only polygon viewer for the computer records screen.
 * Does not participate in certificate rendering or printing.
 */
(function () {
  'use strict';

  if (window.__NASRICT_RECORD_POLYGON_VIEW__) return;
  window.__NASRICT_RECORD_POLYGON_VIEW__ = true;

  const STYLE_ID = 'nas-gis-record-view-style';
  let modal = null;
  let map = null;
  let lastTrigger = null;

  function addStyles() {
    if (document.getElementById(STYLE_ID)) return;
    const style = document.createElement('style');
    style.id = STYLE_ID;
    style.textContent = `
      #nas-gis-record-view{position:fixed;inset:0;z-index:10050;background:rgba(8,24,40,.72);display:flex;align-items:center;justify-content:center;padding:22px}
      #nas-gis-record-view .nas-gis-dialog{width:min(1120px,96vw);max-height:94vh;display:flex;flex-direction:column;background:#fff;color:#18334d;border:1px solid #cbd7e2;border-radius:14px;box-shadow:0 18px 60px rgba(0,0,0,.28);overflow:hidden}
      #nas-gis-record-view .nas-gis-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;padding:16px 18px;border-bottom:1px solid #e0e7ee}
      #nas-gis-record-view .nas-gis-head h2{font-size:18px;margin:0;color:#173b5c}
      #nas-gis-record-view .nas-gis-head p{margin:4px 0 0;color:#607489;font-size:12px}
      #nas-gis-record-view .nas-gis-close{border:1px solid #cbd7e2;background:#f7f9fb;border-radius:8px;padding:7px 12px;font-weight:700;cursor:pointer;color:#18334d}
      #nas-gis-record-view .nas-gis-meta{display:flex;gap:9px;flex-wrap:wrap;padding:12px 18px;background:#f7f9fb;border-bottom:1px solid #e0e7ee}
      #nas-gis-record-view .nas-gis-chip{padding:7px 10px;border:1px solid #d6e0e9;border-radius:8px;background:#fff;font-size:12px;color:#29445d}
      #nas-gis-record-view .nas-gis-status{margin:12px 18px 0;padding:9px 11px;border-radius:8px;background:#eef5fb;color:#29445d;font-size:13px}
      #nas-gis-record-view .nas-gis-status.bad{background:#fff0ef;color:#8d2520;border:1px solid #f0c5c1}
      #nas-gis-record-view .nas-gis-status.good{background:#edf8f0;color:#17633a;border:1px solid #c5e6d0}
      #nas-gis-record-view .nas-gis-map{height:min(64vh,660px);min-height:300px;margin:12px 18px 18px;border:1px solid #d5dfe8;border-radius:10px;background:#eef2f5}
      #nas-gis-record-view .nas-gis-foot{padding:0 18px 14px;font-size:11px;color:#718296}
      @media(max-width:640px){#nas-gis-record-view{padding:7px}#nas-gis-record-view .nas-gis-dialog{width:100%;max-height:98vh}#nas-gis-record-view .nas-gis-map{height:56vh;min-height:260px;margin:10px}#nas-gis-record-view .nas-gis-meta{padding:9px 10px}#nas-gis-record-view .nas-gis-head{padding:12px}}
      @media print{#nas-gis-record-view{display:none!important}}
    `;
    document.head.appendChild(style);
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, ch => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));
  }

  function setStatus(text, kind) {
    const node = modal && modal.querySelector('[data-nas-gis-status]');
    if (!node) return;
    node.className = 'nas-gis-status' + (kind ? ' ' + kind : '');
    node.textContent = text;
  }

  function closeModal() {
    if (map) {
      map.remove();
      map = null;
    }
    if (modal) {
      modal.remove();
      modal = null;
    }
    document.removeEventListener('keydown', onKeyDown);
    if (lastTrigger && typeof lastTrigger.focus === 'function') lastTrigger.focus();
    lastTrigger = null;
  }

  function onKeyDown(event) {
    if (event.key === 'Escape') closeModal();
  }

  function createModal(houseId, plusCode, lat, lng) {
    addStyles();
    closeModal();
    lastTrigger = document.activeElement;
    modal = document.createElement('div');
    modal.id = 'nas-gis-record-view';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-labelledby', 'nas-gis-record-view-title');
    modal.innerHTML = `
      <div class="nas-gis-dialog">
        <div class="nas-gis-head">
          <div><h2 id="nas-gis-record-view-title">Polygon-ka Diiwaanka</h2><p>House ID: ${escapeHtml(houseId)}. Plus Code: ${escapeHtml(plusCode || 'Lama hayo')}. GPS: ${escapeHtml(lat || '—')}, ${escapeHtml(lng || '—')}. Muuqaalka computer-ka oo keliya, shahaadada waxba kama beddelayo.</p></div>
          <button type="button" class="nas-gis-close" data-nas-gis-close> Xir </button>
        </div>
        <div class="nas-gis-meta" data-nas-gis-meta><span class="nas-gis-chip">Diiwaanka: ${escapeHtml(houseId)}</span></div>
        <div class="nas-gis-status" data-nas-gis-status>Polygon-ka kaydsan ayaa la soo akhrinayaa…</div>
        <div class="nas-gis-map" data-nas-gis-map></div>
        <div class="nas-gis-foot">Xuduudda cagaaran: saqafka dhismaha. Xuduudda buluugga ah: dhulka, haddii lala xiriiriyey diiwaanka.</div>
      </div>`;
    modal.addEventListener('click', event => {
      if (event.target === modal || event.target.closest('[data-nas-gis-close]')) closeModal();
    });
    document.body.appendChild(modal);
    document.addEventListener('keydown', onKeyDown);
    modal.querySelector('[data-nas-gis-close]').focus();
  }

  function addMeta(footprints, houseId) {
    const root = modal.querySelector('[data-nas-gis-meta]');
    root.replaceChildren();
    const first = footprints[0] || {};
    const chips = [
      ['House ID', houseId],
      ['Footprints', footprints.length],
      ['Plus Code', first.plus_code || 'Lama hayo'],
      ['Bedka saqafka', first.area_m2 != null ? Number(first.area_m2).toFixed(1) + ' m²' : 'Lama hayo'],
      ['AI confidence', first.confidence != null ? (Number(first.confidence) * 100).toFixed(1) + '%' : 'Lama hayo'],
      ['Xaaladda GIS', first.status === 'active' ? 'La xaqiijiyey' : 'AI candidate, sugaya xaqiijin']
    ];
    chips.forEach(([label, value]) => {
      const chip = document.createElement('span');
      chip.className = 'nas-gis-chip';
      chip.textContent = label + ': ' + value;
      root.appendChild(chip);
    });
  }

  function renderMap(footprints, gpsLat, gpsLng) {
    const mapNode = modal.querySelector('[data-nas-gis-map]');
    if (!window.L || !mapNode) throw new Error('Leaflet khariidadda lama helin. Dib u cusboonaysii bogga NASRICT.');
    map = L.map(mapNode, { scrollWheelZoom: true }).setView([2.0469, 45.3182], 17);
    // SATELLITE PRIMARY PATCH 20261229 V2
    const arcgisToken = sessionStorage.getItem('nasrict_gis_arcgis_token') || '';
    const roadProviders = [
      {
        url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        options: {maxZoom: 22, maxNativeZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap contributors</a>'}
      },
      {
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
        options: {maxZoom: 19, attribution: 'Tiles &copy; Esri and its data providers'}
      },
      {
        url: 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
        options: {maxZoom: 20, subdomains: 'abcd', attribution: '&copy; OpenStreetMap contributors &copy; CARTO'}
      }
    ];

    const roadLayerGroup = L.layerGroup();
    let roadProviderIndex = 0;
    const addRoadProvider = (index, activate = true) => {
      const provider = roadProviders[index];
      if (!provider) return;
      const layer = L.tileLayer(provider.url, provider.options);
      let loadedTiles = 0;
      let failedTiles = 0;
      let switched = false;
      layer.on('tileload', () => { loadedTiles += 1; });
      layer.on('tileerror', () => {
        failedTiles += 1;
        if (!switched && loadedTiles === 0 && failedTiles >= 4 && index < roadProviders.length - 1) {
          switched = true;
          if (roadLayerGroup.hasLayer(layer)) roadLayerGroup.removeLayer(layer);
          roadProviderIndex = index + 1;
          addRoadProvider(roadProviderIndex, map.hasLayer(roadLayerGroup));
        }
      });
      layer.addTo(roadLayerGroup);
      if (activate && !map.hasLayer(roadLayerGroup)) roadLayerGroup.addTo(map);
    };

    let satelliteLayer = null;
    let imageryLabels = null;
    const baseLayers = {'OSM / Streets': roadLayerGroup};
    const overlayLayers = {};

    if (arcgisToken && L.esri && typeof L.esri.tiledMapLayer === 'function' && L.esri.Static && typeof L.esri.Static.staticBasemapTileLayer === 'function') {
      satelliteLayer = L.esri.tiledMapLayer({url: 'https://ibasemaps-api.arcgis.com/arcgis/rest/services/World_Imagery/MapServer', token: arcgisToken});
      let imageryLoaded = 0;
      let imageryFailed = 0;
      let fallbackDone = false;
      satelliteLayer.on('tileload', () => { imageryLoaded += 1; });
      satelliteLayer.on('tileerror', () => {
        imageryFailed += 1;
        if (!fallbackDone && imageryLoaded === 0 && imageryFailed >= 4 && map.hasLayer(satelliteLayer)) {
          fallbackDone = true;
          map.removeLayer(satelliteLayer);
          if (imageryLabels && map.hasLayer(imageryLabels)) map.removeLayer(imageryLabels);
          if (!map.hasLayer(roadLayerGroup)) roadLayerGroup.addTo(map);
          setStatus('Satellite-ku ma soo degin ama ArcGIS key-ga lama aqbalin. OSM / Streets ayaa si otomaatig ah loo hawlgeliyey.', 'bad');
        }
      });
      satelliteLayer.addTo(map);
      baseLayers['Satellite (Esri)'] = satelliteLayer;

      try {
        imageryLabels = L.esri.Static.staticBasemapTileLayer('arcgis/imagery/labels', {token: arcgisToken});
        imageryLabels.addTo(map);
        overlayLayers['Magacyada waddooyinka iyo goobaha'] = imageryLabels;
      } catch (_) {
        imageryLabels = null;
      }
      addRoadProvider(0, false);
    } else {
      addRoadProvider(0, true);
      if (arcgisToken) {
        setStatus('Esri Leaflet lama soo dejin. OSM / Streets ayaa shaqaynaya; hubi internet-ka oo dib u cusboonaysii.', 'bad');
      }
    }

    L.control.layers(baseLayers, overlayLayers, {collapsed: true, position: 'topright'}).addTo(map);
    const mapFoot = modal.querySelector('.nas-gis-foot');
    if (mapFoot) {
      mapFoot.textContent += arcgisToken
        ? ' Satellite (Esri) waa default marka key-gu shaqaynayo; OSM / Streets waa beddel. Labels-ka waa overlay gooni ah.'
        : ' OSM / Streets ayaa hadda muuqda. Satellite wuxuu u baahan yahay ArcGIS API key lagu kaydiyey isla browser tab-kan.';
    }
    const boundsLayers = [];
    const hasGps = gpsLat !== '' && gpsLng !== ''
      && Number.isFinite(Number(gpsLat)) && Number.isFinite(Number(gpsLng));
    const gpsPoint = hasGps ? [Number(gpsLat), Number(gpsLng)] : null;
    let gpsTargetIndex = -1;
    let gpsTargetDistance = null;

    // Dooro hal polygon oo keliya, kan ugu dhow GPS-ka diiwaanka.
    // distance_m wuxuu ka yimaadaa ST_Distance(PostGIS), sidaas darteed waa cabbirka la doorbidayo.
    if (hasGps) {
      const ranked = footprints.map((item, index) => {
        if (!item.geometry) return null;
        let distance = null;
        if (item.distance_m !== null && item.distance_m !== undefined && item.distance_m !== '') {
          const value = Number(item.distance_m);
          if (Number.isFinite(value)) distance = value;
        }
        // Fallback keliya haddii API uusan soo celin distance_m.
        if (distance === null) {
          const probe = L.geoJSON({type: 'Feature', properties: {}, geometry: item.geometry});
          const probeBounds = probe.getBounds();
          if (probeBounds.isValid()) distance = map.distance(gpsPoint, probeBounds.getCenter());
        }
        return distance === null ? null : {index, distance};
      }).filter(Boolean).sort((a, b) => a.distance - b.distance);

      if (ranked.length && ranked[0].distance <= 50) {
        gpsTargetIndex = ranked[0].index;
        gpsTargetDistance = ranked[0].distance;
      }
    }

    if (hasGps) {
      const gpsMarker = L.circleMarker(gpsPoint, {radius: 8, color: '#1d4ed8', weight: 3, fillColor: '#60a5fa', fillOpacity: 0.95})
        .bindPopup('GPS-ka diiwaanka: ' + escapeHtml(Number(gpsLat).toFixed(6)) + ', ' + escapeHtml(Number(gpsLng).toFixed(6)))
        .addTo(map);
      boundsLayers.push(gpsMarker);
    }

    footprints.forEach((item, index) => {
      if (item.parcel && item.parcel.geometry) {
        const parcelLayer = L.geoJSON({type: 'Feature', properties: {}, geometry: item.parcel.geometry}, {
          style: {color: '#2563eb', weight: 3, dashArray: '7 5', fillColor: '#60a5fa', fillOpacity: 0.08}
        }).addTo(map);
        boundsLayers.push(parcelLayer);
      }
      if (item.geometry) {
        const popup = [
          '<b>Footprint ' + escapeHtml(item.id) + '</b>',
          'House ID: ' + escapeHtml(item.house_id || ''),
          'Plus Code: ' + escapeHtml(item.plus_code || 'Lama hayo'),
          'Bedka: ' + (Number(item.area_m2) || 0).toFixed(1) + ' m²',
          'AI: ' + (Number(item.confidence) * 100).toFixed(1) + '%',
          'Xaalad: ' + (item.status === 'active' ? 'La xaqiijiyey' : 'AI candidate, sugaya xaqiijin')
        ].join('<br>');
        const isGpsTarget = index === gpsTargetIndex;
        // Halka GPS-ku tilmaamay ayaa noqoneysa cagaar muuqaal ahaan.
        // Polygons-ka kale waxay haystaan style-koodii hore ee active/candidate.
        const originalStyle = item.status === 'active'
          ? {color: '#15803d', weight: 3, fillColor: '#22c55e', fillOpacity: 0.28}
          : {color: '#b45309', weight: 3, fillColor: '#f59e0b', fillOpacity: 0.28};
        const targetStyle = {color: '#15803d', weight: 4, fillColor: '#22c55e', fillOpacity: 0.48};
        const roofLayer = L.geoJSON({type: 'Feature', properties: {id: item.id}, geometry: item.geometry}, {
          style: isGpsTarget ? targetStyle : originalStyle
        }).bindPopup((isGpsTarget ? '<b>Dhismaha GPS-ku tilmaamay</b><br>' : '') + popup).addTo(map);
        boundsLayers.push(roofLayer);

        // Halka GPS-ku tilmaamay oo keliya ayaa leh label.
        // Label-kaas wuxuu muujinayaa coordinates-ka diiwaanka iyo Plus Code-ka dhismahaas.
        // Dhismayaasha kale Plus Code label laguma dul qoro si waddooyinka iyo polygons-ku u caddaadaan.
        if (isGpsTarget && hasGps) {
          let labelLat = Number(item.center_lat);
          let labelLng = Number(item.center_lng);
          if (!Number.isFinite(labelLat) || !Number.isFinite(labelLng)) {
            const center = roofLayer.getBounds().getCenter();
            labelLat = center.lat;
            labelLng = center.lng;
          }
          const plusCodeText = item.plus_code ? escapeHtml(item.plus_code) : 'Plus Code lama hayo';
          const labelHtml = '<span style="display:block;padding:4px 7px;border:1px solid #15803d;border-radius:6px;background:#dcfce7;color:#14532d;font:700 10px/13px Arial,sans-serif;white-space:nowrap;box-shadow:0 1px 4px rgba(0,0,0,.28)">' + plusCodeText + '</span>';
          L.marker([labelLat, labelLng], {
            icon: L.divIcon({className: '', html: labelHtml, iconSize: [130, 25], iconAnchor: [65, 12]}),
            interactive: false,
            keyboard: false,
            zIndexOffset: 1300
          }).addTo(map);
        }
      }
    });

    if (!boundsLayers.length) throw new Error('Diiwaankan ma laha geometry Polygon la kaydiyey.');
    const group = L.featureGroup(boundsLayers);
    const bounds = group.getBounds();
    if (bounds.isValid()) map.fitBounds(bounds.pad(0.25), {maxZoom: 20});
    setTimeout(() => map && map.invalidateSize(), 120);
    return {
      targetId: gpsTargetIndex >= 0 ? footprints[gpsTargetIndex].id : null,
      distanceM: gpsTargetDistance
    };
  }

  async function viewPolygon(houseId, plusCode, lat, lng, button) {
    const id = String(houseId || '').trim();
    if (!id) return;
    createModal(id, plusCode, lat, lng);
    if (button) {
      button.disabled = true;
      button.dataset.oldText = button.textContent;
      button.textContent = 'La furayaa…';
    }
    try {
      const token = sessionStorage.getItem('nasrict_api_token') || '';
      if (!token) throw new Error('Marka hore ku xir NASRICT iyo Neon. Polygon-ka server-ka lagama akhrin karo token la’aan.');
      const lookup = new URLSearchParams();
      if (plusCode) lookup.set('plus_code', plusCode);
      if (lat !== '' && lng !== '' && Number.isFinite(Number(lat)) && Number.isFinite(Number(lng))) {
        lookup.set('lat', String(lat));
        lookup.set('lng', String(lng));
      }
      const query = lookup.toString();
      const response = await fetch('/api/gis/footprints/house/' + encodeURIComponent(id) + (query ? '?' + query : ''), {
        method: 'GET',
        headers: {Accept: 'application/json', Authorization: 'Bearer ' + token},
        credentials: 'same-origin',
        cache: 'no-store'
      });
      let data = {};
      try { data = await response.json(); } catch (_) {}
      if (!response.ok) throw new Error(data.message || 'GIS API error (' + response.status + ').');
      const footprints = Array.isArray(data.footprints) ? data.footprints : [];
      if (!footprints.length) {
        setStatus(data.message || 'Polygon Active ah laguma xiriirin House ID-kan. Marka hore xaqiiji saqafka GIS.', 'bad');
        modal.querySelector('[data-nas-gis-map]').style.display = 'none';
        return;
      }
      addMeta(footprints, id);
      const visualSelection = renderMap(footprints, lat, lng);
      if (visualSelection.targetId !== null) {
        setStatus('Hal dhisme oo GPS-ka ugu dhow (' + visualSelection.distanceM.toFixed(1) + ' m) ayaa cagaar lagu muujiyey. Kuwa kale midabkoodii hore ayay haystaan. Waxaa korka lagu qoray GPS coordinates-ka: ' + Number(lat).toFixed(6) + ', ' + Number(lng).toFixed(6) + '. Tani waa muujin shaashadeed oo keliya, database status lama beddelin.', 'good');
      } else {
        setStatus('GPS-ku ma tilmaamin polygon 50 mitir gudahood ah. Midkoodna si otomaatig ah cagaar looguma dooran; midabada kale sidii hore ayay u jiraan.', 'good');
      }
    } catch (error) {
      setStatus(error && error.message ? error.message : 'Polygon-ka lama soo bandhigi karin.', 'bad');
      const mapNode = modal && modal.querySelector('[data-nas-gis-map]');
      if (mapNode) mapNode.style.display = 'none';
    } finally {
      if (button) {
        button.disabled = false;
        button.textContent = button.dataset.oldText || 'View Polygon';
      }
    }
  }

  document.addEventListener('click', event => {
    const button = event.target.closest && event.target.closest('button[data-view-footprint]');
    if (!button) return;
    event.preventDefault();
    viewPolygon(button.getAttribute('data-view-footprint'), button.getAttribute('data-plus-code') || '', button.getAttribute('data-lat') || '', button.getAttribute('data-lng') || '', button);
  });
})();
