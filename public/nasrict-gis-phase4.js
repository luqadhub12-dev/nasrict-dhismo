/* NASRICT GIS Phase 4: field GPS -> nearby roof footprints -> explicit confirmation.
 * Uses existing NASRICT Leaflet, GPS form fields, Neon session token and registration storage.
 * Satellite imagery requires an ArcGIS Location Platform key supplied by the user.
 */
(function () {
  'use strict';

  const $ = (id) => document.getElementById(id);
  const state = {
    map: null,
    osm: null,
    imagery: null,
    imageryLabels: null,
    imageryToken: sessionStorage.getItem('nasrict_gis_arcgis_token') || '',
    overlays: null,
    gpsMarker: null,
    candidates: [],
    selectedId: null,
    search: null,
    layersById: new Map(),
    editingLayers: [],
    editMode: null,
    editDirty: false,
  };

  const panel = $('nas-gis-match-card');
  if (!panel) return;

  const message = (text, kind = 'info') => {
    const node = $('nas-gis-message');
    if (!node) return;
    node.className = 'msg ' + (kind === 'success' ? 'good' : kind === 'error' ? 'bad' : kind === 'warning' ? 'warn' : '');
    node.textContent = text;
  };

  const api = async (path, options = {}) => {
    const token = sessionStorage.getItem('nasrict_api_token') || '';
    if (!token) throw new Error('Marka hore ku xir NASRICT iyo Neon, kadibna mar kale isku day.');
    const headers = { Accept: 'application/json', Authorization: 'Bearer ' + token };
    if (options.body !== undefined) headers['Content-Type'] = 'application/json';
    const response = await fetch('/api' + path, {
      method: options.method || 'GET',
      headers,
      credentials: 'same-origin',
      body: options.body === undefined ? undefined : JSON.stringify(options.body),
    });
    let data = {};
    try { data = await response.json(); } catch (_) {}
    if (!response.ok) {
      const errors = data.errors ? Object.values(data.errors).flat().join(' ') : '';
      throw new Error(data.message || errors || ('GIS API error (' + response.status + ').'));
    }
    return data;
  };

  function initMap() {
    if (state.map) return true;
    const node = $('nas-gis-map');
    if (!node || !window.L) {
      message('Leaflet lama helin. Hubi in khariidadda NASRICT ay si sax ah u soo gashay.', 'error');
      return false;
    }
    state.map = L.map(node, { scrollWheelZoom: true, zoomControl: true }).setView([2.0469, 45.3182], 15);
    state.osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 22,
      maxNativeZoom: 19,
      attribution: '&copy; OpenStreetMap contributors',
    });
    state.overlays = L.layerGroup().addTo(state.map);
    state.map.attributionControl.setPrefix('');
    if (state.imageryToken) useImagery();
    else state.osm.addTo(state.map);
    setTimeout(() => state.map && state.map.invalidateSize(), 120);
    return true;
  }

  function useImagery() {
    if (!state.map) return false;
    if (!state.imageryToken) {
      message('Satellite-ku wuxuu u baahan yahay ArcGIS API key leh Basemaps privilege. OSM ayaa sii shaqaynaya ilaa key la geliyo.', 'warning');
      return false;
    }
    if (!window.L || !L.esri || typeof L.esri.tiledMapLayer !== 'function' || !L.esri.Static || typeof L.esri.Static.staticBasemapTileLayer !== 'function') {
      message('Esri Leaflet lama soo dejin. OSM ayaa sii shaqaynaya; hubi internet-ka oo dib u cusboonaysii.', 'warning');
      if (state.osm && !state.map.hasLayer(state.osm)) state.osm.addTo(state.map);
      return false;
    }

    if (state.imagery && state.map.hasLayer(state.imagery)) state.map.removeLayer(state.imagery);
    if (state.imageryLabels && state.map.hasLayer(state.imageryLabels)) state.map.removeLayer(state.imageryLabels);

    const layer = L.esri.tiledMapLayer({url: 'https://ibasemaps-api.arcgis.com/arcgis/rest/services/World_Imagery/MapServer', token: state.imageryToken});
    let loadedTiles = 0;
    let failedTiles = 0;
    let fallbackDone = false;
    layer.on('tileload', () => { loadedTiles += 1; });
    layer.on('tileerror', () => {
      failedTiles += 1;
      if (!fallbackDone && loadedTiles === 0 && failedTiles >= 4 && state.imagery === layer) {
        fallbackDone = true;
        if (state.map.hasLayer(layer)) state.map.removeLayer(layer);
        if (state.imageryLabels && state.map.hasLayer(state.imageryLabels)) state.map.removeLayer(state.imageryLabels);
        if (state.osm && !state.map.hasLayer(state.osm)) state.osm.addTo(state.map);
        message('Satellite-ka ma soo degin ama ArcGIS key-ga lama aqbalin. OSM ayaa si otomaatig ah loo hawlgeliyey.', 'warning');
      }
    });

    state.imagery = layer;
    if (state.osm && state.map.hasLayer(state.osm)) state.map.removeLayer(state.osm);
    layer.addTo(state.map);

    try {
      state.imageryLabels = L.esri.Static.staticBasemapTileLayer('arcgis/imagery/labels', {token: state.imageryToken});
      state.imageryLabels.addTo(state.map);
    } catch (_) {
      state.imageryLabels = null;
    }
    message('Satellite-ka Esri ayaa la doortay. Labels-ka waa overlay; OSM waa fallback.', 'info');
    return true;
  }

  function useStreets() {
    if (!state.map) return;
    if (state.imagery && state.map.hasLayer(state.imagery)) state.map.removeLayer(state.imagery);
    if (state.imageryLabels && state.map.hasLayer(state.imageryLabels)) state.map.removeLayer(state.imageryLabels);
    if (state.osm && !state.map.hasLayer(state.osm)) state.osm.addTo(state.map);
    message('OSM Standard ayaa shaqaynaya. Riix Satellite si aad ugu noqoto sawirka Esri.', 'info');
  }

  function clearOverlays() {
    stopLayerEditing();
    if (state.overlays) state.overlays.clearLayers();
    state.layersById.clear();
    state.gpsMarker = null;
    state.selectedId = null;
  }

  function addGps(lat, lng, accuracy) {
    if (!state.map) return;
    const marker = L.circleMarker([lat, lng], {
      radius: 8, color: '#fff', weight: 2, fillColor: '#1459d9', fillOpacity: 1,
    }).bindPopup('GPS-ka shaqaalaha' + (accuracy ? '<br>Saxnaan: ' + Number(accuracy).toFixed(1) + ' m' : ''));
    marker.addTo(state.overlays);
    state.gpsMarker = marker;
    state.map.setView([lat, lng], 19);
  }

  function selectCandidate(id) {
    if (state.editMode && state.editDirty && Number(id) !== state.selectedId) {
      message('Marka hore kaydi sixitaanka ama dooro “Jooji / Dib u celi”.', 'warning');
      return;
    }
    if (state.editMode && Number(id) !== state.selectedId) stopLayerEditing();
    state.selectedId = Number(id);
    for (const [key, layer] of state.layersById.entries()) {
      const chosen = Number(key) === state.selectedId;
      layer.setStyle({
        color: chosen ? '#b45309' : '#b45309',
        weight: chosen ? 4 : 2,
        fillColor: chosen ? '#facc15' : '#f59e0b',
        fillOpacity: chosen ? 0.38 : 0.20
      });
    }
    const candidate = state.candidates.find(x => Number(x.id) === state.selectedId);
    const confirm = $('nas-gis-confirm');
    const isBuilding = $('f-kind')?.value === 'dhisme';
    if (confirm) confirm.disabled = !candidate || !isBuilding || candidate.status === 'active';
    if (candidate) {
      message('Saqafka ' + candidate.id + ' ayaa la doortay. Isbarbar dhig cabbirka iyo Top View ka hor xaqiijinta.', 'warning');
      const layer = state.layersById.get(state.selectedId);
      if (layer && layer.getBounds && layer.getBounds().isValid()) layer.openPopup && layer.openPopup();
    }
    updateEditControls();
    renderCandidates();
  }

  function renderCandidates() {
    const list = $('nas-gis-candidates');
    if (!list) return;
    list.replaceChildren();
    if (!state.candidates.length) {
      const p = document.createElement('p');
      p.className = 'st';
      p.textContent = 'Weli lama helin saqafyo ku dhow GPS-kan. Hubi coordinates-ka ama kordhi raadinta.';
      list.appendChild(p);
      return;
    }
    state.candidates.forEach((c, index) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 's';
      b.style.cssText = 'display:block;width:100%;text-align:left;margin:6px 0;padding:10px;white-space:normal;';
      const selected = Number(c.id) === state.selectedId;
      b.style.border = selected ? '2px solid #d6a900' : '1px solid var(--line)';
      const areaMatch = Number.isFinite(Number(c.area_ratio)) ? ' · Cabbirka ' + (Number(c.area_ratio) * 100).toFixed(0) + '% la jaanqaaday' : '';
      b.textContent = '#' + (index + 1) + ' · Footprint ' + c.id + ' · ' + Number(c.roof_distance_m).toFixed(1) + ' m · Score ' + Number(c.match_score).toFixed(1) + '/100 · AI ' + (Number(c.confidence) * 100).toFixed(1) + '% · ' + Number(c.detected_area_m2).toFixed(1) + ' m²' + areaMatch;
      b.addEventListener('click', () => selectCandidate(c.id));
      list.appendChild(b);
    });
  }

  // ROOF EDITOR FREE 20261229: edits only the selected candidate roof layer.
  function updateEditControls() {
    const candidate = state.candidates.find(x => Number(x.id) === state.selectedId);
    const canEdit = !!candidate && candidate.status !== 'active' && !!window.L?.PM;
    const vertices = $('nas-gis-edit-vertices');
    const drag = $('nas-gis-drag-roof');
    const cancel = $('nas-gis-cancel-edit');
    const save = $('nas-gis-save-edit');
    const summary = $('nas-gis-edit-summary');
    if (vertices) vertices.disabled = !canEdit || state.editMode === 'vertices';
    if (drag) drag.disabled = !canEdit || state.editMode === 'drag';
    if (cancel) cancel.disabled = !state.editMode;
    if (save) save.disabled = !state.editMode || !state.editDirty;
    if (summary) {
      summary.textContent = !candidate
        ? 'Dooro polygon si qalabka editing-ku u furmo.'
        : (!window.L?.PM
          ? 'Leaflet-Geoman lama soo gelin. Hubi internetka iyo CDN-ka.'
          : (state.editDirty ? 'Sixitaan cusub ayaa jira, wali database lama kaydin.' : 'Footprint ' + candidate.id + ' · ' + Number(candidate.detected_area_m2 || 0).toFixed(1) + ' m² · Candidate'));
    }
  }

  function stopLayerEditing() {
    (state.editingLayers || []).forEach(layer => {
      try { if (layer.pm && layer.pm.enabled()) layer.pm.disable(); } catch (_) {}
      try { if (layer.pm && layer.pm.layerDragEnabled()) layer.pm.disableLayerDrag(); } catch (_) {}
    });
    (state.editingLayers || []).forEach(layer => {
      layer.off('pm:edit pm:vertexadded pm:vertexremoved pm:markerdragend', markRoofEdited);
      layer.off('pm:dragend pm:change', markRoofEdited);
    });
    state.editingLayers = [];
    state.editMode = null;
    updateEditControls();
  }

  function selectedEditableParts() {
    const group = state.layersById.get(Number(state.selectedId));
    const parts = [];
    if (group && typeof group.eachLayer === 'function') {
      group.eachLayer(layer => { if (layer && layer.pm) parts.push(layer); });
    }
    return parts;
  }

  function markRoofEdited() {
    state.editDirty = true;
    const summary = $('nas-gis-edit-summary');
    if (summary) summary.textContent = 'Sixitaan ayaa la sameeyey. Riix “Kaydi sixitaanka” si loogu kaydiyo GIS Development.';
    updateEditControls();
  }

  function startVertexEdit() {
    const candidate = state.candidates.find(x => Number(x.id) === state.selectedId);
    if (!candidate || candidate.status === 'active') {
      message('Dooro roof Candidate ah ka hor editing.', 'warning');
      return;
    }
    if (!window.L?.PM) {
      message('Leaflet-Geoman ma soo degin. Hubi internetka, kadib refresh samee.', 'error');
      return;
    }
    stopLayerEditing();
    const parts = selectedEditableParts();
    if (!parts.length) {
      message('Polygon-kan ma laha layer la sixi karo.', 'error');
      return;
    }
    state.editingLayers = parts;
    state.editMode = 'vertices';
    parts.forEach(layer => {
      layer.pm.enable({ allowSelfIntersection: false, snappable: false });
      layer.on('pm:edit pm:vertexadded pm:vertexremoved pm:markerdragend', markRoofEdited);
    });
    message('Editing waa diyaar. Jiid geesaha saqafka; waxaad ku dari kartaa ama ka saari kartaa geesaha.', 'success');
    updateEditControls();
  }

  function startRoofDrag() {
    const candidate = state.candidates.find(x => Number(x.id) === state.selectedId);
    if (!candidate || candidate.status === 'active') {
      message('Dooro roof Candidate ah ka hor dhaqaajinta.', 'warning');
      return;
    }
    if (!window.L?.PM) {
      message('Leaflet-Geoman ma soo degin. Hubi internetka, kadib refresh samee.', 'error');
      return;
    }
    stopLayerEditing();
    const parts = selectedEditableParts();
    if (!parts.length) {
      message('Polygon-kan ma laha layer la dhaqaajin karo.', 'error');
      return;
    }
    state.editingLayers = parts;
    state.editMode = 'drag';
    parts.forEach(layer => {
      layer.pm.enableLayerDrag();
      layer.on('pm:dragend pm:change', markRoofEdited);
    });
    message('Dhaqaajin ayaa diyaar ah. Jiid gudaha saqafka si aad u dhaqaajiso polygon-ka oo dhan.', 'success');
    updateEditControls();
  }

  function geometryFromEditingLayers() {
    const geometries = state.editingLayers.map(layer => layer.toGeoJSON().geometry).filter(Boolean);
    const polygons = [];
    geometries.forEach(geometry => {
      if (geometry.type === 'Polygon') polygons.push(geometry.coordinates);
      else if (geometry.type === 'MultiPolygon') polygons.push(...geometry.coordinates);
      else throw new Error('Qaabka la sixay waa inuu noqdaa Polygon ama MultiPolygon.');
    });
    if (!polygons.length) throw new Error('Geometry sax ah lama helin.');
    return polygons.length === 1
      ? { type: 'Polygon', coordinates: polygons[0] }
      : { type: 'MultiPolygon', coordinates: polygons };
  }

  async function cancelRoofEdit() {
    if (!state.search) return;
    stopLayerEditing();
    state.editDirty = false;
    message('Sixitaanka aan la kaydin waa la tuurayaa, geometry-ga server-ka ayaa dib loo soo akhrinayaa.', 'info');
    await findRoofs();
  }

  async function saveRoofEdit() {
    const candidate = state.candidates.find(x => Number(x.id) === state.selectedId);
    if (!candidate || !state.search || !state.editMode || !state.editDirty) {
      message('Wax sixitaan cusub ah ma jiro. Marka hore dooro roof oo wax ka beddel.', 'warning');
      return;
    }
    const record = findSyncedRegistration(state.search);
    if (!record) {
      message('Diiwaanka House ID-ga lama helin. Marka hore kaydi oo Neon sync-garee diiwaanka.', 'warning');
      return;
    }
    const button = $('nas-gis-save-edit');
    if (button) { button.disabled = true; button.textContent = 'Sixitaanka waa la kaydinayaa…'; }
    try {
      if (record.syncStatus !== 'synced' && typeof pushRegistrationToNeon === 'function') {
        await pushRegistrationToNeon(record);
      }
      if (record.syncStatus !== 'synced' && typeof pushRegistrationToNeon !== 'function') {
        throw new Error('Diiwaanka Neon wali lama xaqiijin. Sync samee ka hor kaydinta polygon-ka.');
      }
      const geometry = geometryFromEditingLayers();
      const data = await api('/gis/footprints/' + candidate.id + '/geometry', {
        method: 'PUT',
        body: { client_ref: record.clientRef, house_id: record.id, geometry },
      });
      candidate.geometry = data.geometry || geometry;
      candidate.detected_area_m2 = Number(data.area_m2 || candidate.detected_area_m2 || 0);
      candidate.area_ratio = data.area_ratio == null ? candidate.area_ratio : Number(data.area_ratio);
      candidate.manual_edited = true;
      stopLayerEditing();
      state.editDirty = false;
      const ratioText = data.area_ratio == null ? '' : ' · cabbir is-waafaqid ' + (Number(data.area_ratio) * 100).toFixed(0) + '%';
      const parcelText = data.parcel_check === 'outside' ? ' Xuduudda parcel-ka lama waafaqin.' : (data.parcel_check === 'unavailable' ? ' Xuduud GIS oo la xaqiijiyey wali lama hayo.' : '');
      message('Sixitaanka Footprint ' + candidate.id + ' waa la kaydiyey (' + Number(data.area_m2).toFixed(1) + ' m²)' + ratioText + '. Weli waa Candidate, Active lama noqon.' + parcelText, 'success');
      renderCandidates();
      updateEditControls();
    } catch (error) {
      message(error.message || 'Sixitaanka polygon-ka lama kaydin karin.', 'error');
      updateEditControls();
    } finally {
      if (button) { button.textContent = 'Kaydi sixitaanka'; button.disabled = !state.editDirty; }
    }
  }

  function readAccuracy() {
    try {
      if (typeof gps !== 'undefined' && gps && Number.isFinite(Number(gps.acc))) return Number(gps.acc);
    } catch (_) {}
    return null;
  }

  async function findRoofs() {
    if (!initMap()) return;
    const latInput = $('f-lat')?.value.trim();
    const lngInput = $('f-lng')?.value.trim();
    const lat = Number(latInput), lng = Number(lngInput);
    if (!latInput || !lngInput || !Number.isFinite(lat) || !Number.isFinite(lng) || lat < 1.8 || lat > 2.3 || lng < 45.0 || lng > 45.6) {
      message('Geli ama isticmaal GPS sax ah oo ku jira gobolka Banaadir.', 'error');
      return;
    }
    const isBuilding = $('f-kind')?.value === 'dhisme';
    const width = Number($('f-width')?.value);
    const height = Number($('f-length')?.value);
    if (isBuilding && (!(width > 0) || !(height > 0))) {
      message('Geli ballaca iyo dhererka guriga si AI-gu uga caawiyo kala doorashada saqafka.', 'warning');
      return;
    }
    const accuracy = readAccuracy();
    const query = new URLSearchParams({ lat: String(lat), lng: String(lng), radius_m: '100' });
    if (accuracy !== null && accuracy > 0) query.set('accuracy_m', String(accuracy));
    if (isBuilding) {
      query.set('width_m', String(width));
      query.set('height_m', String(height));
    }
    const btn = $('nas-gis-find');
    btn.disabled = true;
    btn.textContent = 'AI ayaa raadinaya saqafyada…';
    message('Waxaa la baarayaa footprints-ka ku dhow goobta GPS-ka…', 'info');
    try {
      const data = await api('/gis/footprints/match?' + query.toString());
      state.search = { lat, lng, accuracy, width: isBuilding ? width : null, height: isBuilding ? height : null, recordType: $('f-kind')?.value || '' };
      state.candidates = data.candidates || [];
      clearOverlays();
      addGps(lat, lng, accuracy);
      state.candidates.forEach(c => {
        if (!c.geometry) return;
        const feature = { type: 'Feature', properties: { id: c.id }, geometry: c.geometry };
        const layer = L.geoJSON(feature, {
          style: { color: '#b45309', weight: 2, fillColor: '#f59e0b', fillOpacity: 0.20 },
        });
        layer.bindPopup('Footprint ' + c.id + '<br>AI confidence: ' + (Number(c.confidence) * 100).toFixed(1) + '%<br>Bedka saqafka: ' + Number(c.detected_area_m2).toFixed(1) + ' m²');
        layer.eachLayer(part => part.on('click', () => selectCandidate(c.id)));
        layer.addTo(state.overlays);
        state.layersById.set(Number(c.id), layer);
      });
      renderCandidates();
      if (state.candidates.length) {
        message(state.candidates.length + ' saqaf ayaa la helay. Midkoodna si otomaatig ah looma dooran. Adigu dooro saqafka saxda ah, hubi Top View iyo cabbirka.', 'success');
        updateEditControls();
      } else {
        message('Footprint lama helin meel u dhow GPS-kan. Hubi GPS-ka, ama diiwaanka u sii wad iyadoo aan AI roof lagu xirin.', 'warning');
      }
      setTimeout(() => state.map && state.map.invalidateSize(), 100);
    } catch (error) {
      message(error.message || 'GIS matching wuu fashilmay.', 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Raadi saqafka GPS-kan';
    }
  }

  function findSyncedRegistration(search) {
    try {
      if (typeof houses === 'undefined' || !Array.isArray(houses)) return null;
      const close = houses.filter(h => {
        const dLat = Math.abs(Number(h.lat) - search.lat);
        const dLng = Math.abs(Number(h.lng) - search.lng);
        const closeGps = dLat <= 0.00002 && dLng <= 0.00002;
        const sameType = !search.recordType || h.recordType === search.recordType;
        return closeGps && sameType && h.clientRef && h.id;
      }).reverse();
      return close.find(h => h.syncStatus === 'synced') || close[0] || null;
    } catch (_) { return null; }
  }

  async function confirmSelected() {
    const candidate = state.candidates.find(x => Number(x.id) === state.selectedId);
    const search = state.search;
    if (!candidate || !search) {
      message('Marka hore raadi saqafyada, kadib dooro saqafka saxda ah.', 'warning');
      return;
    }
    if (search.recordType !== 'dhisme') {
      message('Diiwaanka Dhul: cabbirka dhulka looma adeegsan karo inuu xaqiijiyo saqafka. Footprint-ka dhismaha iyo xuduudda dhulka si gooni ah ayaa loo xaqiijinayaa.', 'warning');
      return;
    }
    if (!(search.accuracy > 0 && search.accuracy <= 50)) {
      message('GPS accuracy waa in ay noqotaa 50 mitir ama ka yar si saqafka Active looga dhigo. GPS sax ah dib uga soo qaad guriga.', 'error');
      return;
    }
    const record = findSyncedRegistration(search);
    if (!record) {
      message('Diiwaanka guriga weli lama helin. Marka hore buuxi oo Kaydi foomka, sug in Neon sync guulaysto, kadib dib u xaqiiji saqafka.', 'warning');
      return;
    }
    const btn = $('nas-gis-confirm');
    btn.disabled = true;
    btn.textContent = 'Xaqiijin ayaa socota…';
    try {
      if (record.syncStatus !== 'synced' && typeof pushRegistrationToNeon === 'function') {
        await pushRegistrationToNeon(record);
      }
      const data = await api('/gis/footprints/' + candidate.id + '/confirm', {
        method: 'POST',
        body: {
          client_ref: record.clientRef,
          house_id: record.id,
          lat: search.lat,
          lng: search.lng,
          accuracy_m: search.accuracy,
          width_m: Number(record.width || search.width),
          height_m: Number(record.length || search.height),
          radius_m: 100,
        },
      });
      candidate.status = 'active';
      message('Saqafka ' + data.footprint_id + ' waxaa loo xaqiijiyey ' + data.house_id + ', status: ACTIVE. Fadlan hubi inuu yahay guriga saxda ah.', 'success');
      const layer = state.layersById.get(Number(candidate.id));
      if (layer) layer.setStyle({ color: '#2563eb', weight: 4, fillColor: '#3b82f6', fillOpacity: 0.35 });
      btn.textContent = 'Saqafka waa Active';
    } catch (error) {
      message(error.message || 'Xaqiijinta saqafka way fashilantay.', 'error');
      btn.disabled = false;
      btn.textContent = 'Xaqiiji saqafkan (Active)';
    }
  }

  $('nas-gis-find')?.addEventListener('click', findRoofs);
  $('nas-gis-confirm')?.addEventListener('click', confirmSelected);
  $('nas-gis-edit-vertices')?.addEventListener('click', startVertexEdit);
  $('nas-gis-drag-roof')?.addEventListener('click', startRoofDrag);
  $('nas-gis-cancel-edit')?.addEventListener('click', cancelRoofEdit);
  $('nas-gis-save-edit')?.addEventListener('click', saveRoofEdit);
  $('nas-gis-streets')?.addEventListener('click', useStreets);
  $('nas-gis-satellite')?.addEventListener('click', useImagery);
  $('nas-gis-save-key')?.addEventListener('click', () => {
    const key = $('nas-gis-arcgis-key')?.value.trim() || '';
    if (!key) {
      message('Geli ArcGIS API key-ga.', 'warning');
      return;
    }
    state.imageryToken = key;
    sessionStorage.setItem('nasrict_gis_arcgis_token', key);
    $('nas-gis-arcgis-key').value = '';
    useImagery();
  });

  if (state.imageryToken) {
    const keyInput = $('nas-gis-arcgis-key');
    if (keyInput) keyInput.placeholder = 'ArcGIS key waa lagu kaydiyey session-kan';
  }

  message('Diyaar. Qabo GPS-ka guriga, geli cabbirka, kadib riix “Raadi saqafka GPS-kan”. Satellite imagery wuxuu u baahan yahay ArcGIS API key.', 'info');
})();
