(() => {
    const dialog = document.getElementById('citizen-form');
    const open = document.getElementById('citizen-open-form');
    if (!dialog || !window.L) return;
    const center = [0.906, 97.36];
    const tiles = map => L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);
    const map = L.map('citizen-map').setView(center, 10); tiles(map);
    const district = document.getElementById('citizen-district');
    const village = document.getElementById('citizen-village');
    const villages = window.citizenVillages || [];
    const addOption = (select, value) => select.add(new Option(value, value));
    [...new Set(villages.map(item => item.district))].sort().forEach(name => addOption(district, name));
    const refreshVillages = () => {
        village.replaceChildren(new Option(district.value ? 'Pilih desa' : 'Pilih kecamatan dahulu', ''));
        villages.filter(item => item.district === district.value).forEach(item => addOption(village, item.village));
        village.disabled = !district.value;
    };
    district.addEventListener('change', () => { refreshVillages(); village.value = ''; });
    if (district.dataset.old) { district.value = district.dataset.old; refreshVillages(); village.value = village.dataset.old || ''; }
    const colors = { Infrastruktur:'#ad1d30', 'Air Bersih & Sanitasi':'#2387b3', Lingkungan:'#31905b', Pendidikan:'#c28c10', Kesehatan:'#8b54b4', Lainnya:'#64748b' };
    (window.citizenPoints || []).forEach(point => {
        const marker = L.circleMarker([point.lat, point.lng], { radius: 8, color:point.status === 'pending' ? '#d4a017' : '#fff', weight:3, fillColor:colors[point.category] || '#64748b', fillOpacity:1 }).addTo(map);
        const content = document.createElement('div');
        const title = document.createElement('strong'); title.textContent = point.title; content.append(title, document.createElement('br'));
        const location = document.createElement('span'); location.textContent = point.village + ' · ' + point.category; content.append(location, document.createElement('br')); if (point.status === 'pending') { const badge = document.createElement('em'); badge.textContent = 'Belum ditinjau'; content.append(badge, document.createElement('br')); }
        const link = document.createElement('a'); link.href = window.citizenShowBase + '/' + encodeURIComponent(point.id); link.textContent = 'Lihat usulan →'; content.append(link);
        marker.bindPopup(content);
    });
    let picker, pin, villageLayer, geojson;
    const setPosition = latlng => {
        document.getElementById('citizen-latitude').value = latlng.lat.toFixed(7);
        document.getElementById('citizen-longitude').value = latlng.lng.toFixed(7);
        if (pin) pin.setLatLng(latlng); else pin = L.marker(latlng).addTo(picker);
    };
    const focusVillage = async () => {
        if (!picker || !district.value || !village.value) return;
        try {
            geojson ||= await fetch(window.citizenGeojsonUrl).then(response => { if (!response.ok) throw new Error('Peta desa gagal dimuat'); return response.json(); });
            const feature = geojson.features.find(item => item.properties.WADMKC === district.value && item.properties.WADMKD === village.value);
            if (!feature) return;
            if (villageLayer) picker.removeLayer(villageLayer);
            villageLayer = L.geoJSON(feature, { style: { color: '#ad1d30', weight: 3, fillColor: '#d4a017', fillOpacity: .12 } }).addTo(picker);
            picker.fitBounds(villageLayer.getBounds(), { padding: [22, 22], maxZoom: 14, animate: true });
            setPosition(villageLayer.getBounds().getCenter());
        } catch (_) { /* The marker can still be placed manually. */ }
    };
    village.addEventListener('change', focusVillage);
    open.addEventListener('click', () => {
        dialog.showModal();
        document.body.style.overflow = 'hidden';
        if (!picker) {
            picker = L.map('citizen-pick-map').setView(center, 10); tiles(picker);
            picker.on('click', event => setPosition(event.latlng));
        }
        setTimeout(() => picker.invalidateSize(), 60);
        focusVillage();
    });
    document.getElementById('citizen-close-form').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { document.body.style.overflow = ''; open.focus(); });
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    if (document.querySelector('.citizen-errors')) open.click();
})();
