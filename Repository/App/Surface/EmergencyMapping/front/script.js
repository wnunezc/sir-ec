const DEFAULT_CENTER = { lat: 8.9824, lng: -79.5199 };

function leaflet() {
    if (!window.L) {
        throw new Error('Leaflet no está disponible. Verifique los assets locales del mapa.');
    }

    return window.L;
}

function mapConfig(root) {
    return {
        tileUrl: root.dataset.sirEcTileUrl || '',
        attribution: root.dataset.sirEcTileAttribution || '',
        reverseGeocodeUrl: root.dataset.sirEcReverseGeocodeUrl || '',
        geocodeUrl: root.dataset.sirEcGeocodeUrl || '',
    };
}

function optionalNumber(value) {
    const normalized = String(value ?? '').trim();
    if (normalized === '') return null;
    const number = Number(normalized);
    return Number.isFinite(number) ? number : null;
}

function validLatLng(lat, lng) {
    return lat !== null && lng !== null && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
}

function validZoom(zoom) {
    return zoom !== null && zoom >= 3 && zoom <= 19;
}

function createMap(mapNode, root, zoom = 13) {
    const L = leaflet();
    const config = mapConfig(root);
    const map = L.map(mapNode, {
        center: [DEFAULT_CENTER.lat, DEFAULT_CENTER.lng],
        zoom,
        zoomControl: false,
    });

    if (config.tileUrl !== '') {
        L.tileLayer(config.tileUrl, {
            attribution: config.attribution,
            maxZoom: 19,
        }).addTo(map);
    } else {
        mapNode.classList.add('sir-ec-map-no-tiles');
    }

    setTimeout(() => map.invalidateSize(), 0);
    return { L, map, config };
}

function showMapMessage(container, message) {
    if (!container) return;
    container.innerHTML = '';
    const box = document.createElement('div');
    box.className = 'sir-ec-map-message text-muted';
    box.textContent = message;
    container.appendChild(box);
}

function setPosition(form, position, source, accuracy = '') {
    const lat = form.querySelector('[data-sir-ec-lat]');
    const lng = form.querySelector('[data-sir-ec-lng]');
    const acc = form.querySelector('[data-sir-ec-accuracy]');
    const src = form.querySelector('[data-sir-ec-source]');
    if (lat) lat.value = String(position.lat.toFixed(7));
    if (lng) lng.value = String(position.lng.toFixed(7));
    if (acc) acc.value = accuracy === '' ? '' : String(Number(accuracy).toFixed(2));
    if (src) src.value = source;
}

function clearPosition(form) {
    const lat = form.querySelector('[data-sir-ec-lat]');
    const lng = form.querySelector('[data-sir-ec-lng]');
    const acc = form.querySelector('[data-sir-ec-accuracy]');
    const src = form.querySelector('[data-sir-ec-source]');
    if (lat) lat.value = '';
    if (lng) lng.value = '';
    if (acc) acc.value = '';
    if (src) src.value = '';
}

function setCoordinates(root, position, accuracy = '') {
    const output = root.querySelector('[data-sir-ec-coordinates]');
    if (!output) return;
    const accuracyText = accuracy === '' ? '' : ` · ±${Number(accuracy).toFixed(0)} m`;
    output.textContent = `${position.lat.toFixed(7)}, ${position.lng.toFixed(7)}${accuracyText}`;
}

function addressInput(form) {
    return form.querySelector('[data-sir-ec-address]');
}

function buildReverseGeocodeUrl(template, latLng) {
    return template
        .replace('{lat}', encodeURIComponent(String(latLng.lat)))
        .replace('{lng}', encodeURIComponent(String(latLng.lng)))
        .replace('{lon}', encodeURIComponent(String(latLng.lng)));
}

function buildGeocodeUrl(template, query) {
    return template.replace('{query}', encodeURIComponent(query));
}

function addressFromReversePayload(payload) {
    if (!payload || typeof payload !== 'object') return '';
    if (typeof payload.display_name === 'string' && payload.display_name.trim() !== '') {
        return payload.display_name.trim();
    }
    if (typeof payload.name === 'string' && payload.name.trim() !== '') {
        return payload.name.trim();
    }
    return '';
}

function reverseGeocode(config, latLng) {
    if (config.reverseGeocodeUrl === '') {
        return Promise.resolve('');
    }

    return fetch(buildReverseGeocodeUrl(config.reverseGeocodeUrl, latLng), {
        headers: { Accept: 'application/json' },
    })
        .then((response) => (response.ok ? response.json() : null))
        .then(addressFromReversePayload)
        .catch(() => '');
}

function geocode(config, query) {
    if (config.geocodeUrl === '' || query.trim() === '') {
        return Promise.resolve(null);
    }

    return fetch(buildGeocodeUrl(config.geocodeUrl, query.trim()), {
        headers: { Accept: 'application/json' },
    })
        .then((response) => (response.ok ? response.json() : null))
        .then((payload) => {
            const item = Array.isArray(payload) ? payload[0] : payload;
            if (!item || typeof item !== 'object') return null;
            const lat = optionalNumber(item.lat);
            const lng = optionalNumber(item.lon ?? item.lng);
            if (!validLatLng(lat, lng)) return null;
            return {
                lat,
                lng,
                label: String(item.display_name || item.name || query).trim(),
            };
        })
        .catch(() => null);
}

function copyText(value) {
    if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(value);
    }

    const textarea = document.createElement('textarea');
    textarea.value = value;
    textarea.setAttribute('readonly', 'readonly');
    textarea.style.position = 'fixed';
    textarea.style.left = '-9999px';
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand('copy');
    textarea.remove();

    return Promise.resolve();
}

function initConnectivity() {
    const node = document.querySelector('[data-sir-ec-connectivity]');
    if (!node) return;
    const update = () => {
        if (navigator.onLine) {
            node.className = 'alert alert-success';
            node.textContent = 'Con conexión. Puede registrar una estructura.';
        } else {
            node.className = 'alert alert-danger';
            node.textContent = 'Sin conexión. Para registrar una estructura necesitas cobertura de datos o Wi-Fi.';
        }
    };
    window.addEventListener('online', update);
    window.addEventListener('offline', update);
    update();
}

function initTrappedControls() {
    const form = document.querySelector('[data-sir-ec-report-form]');
    if (!form) return;
    const trapped = form.querySelector('[data-sir-ec-trapped]');
    const details = [...form.querySelectorAll('[data-sir-ec-trapped-detail]')];
    const numberInputs = [...form.querySelectorAll('input[name="alive_confirmed_count"], input[name="deceased_confirmed_count"]')];
    const update = () => {
        const enabled = Boolean(trapped && trapped.checked);
        [...details, ...numberInputs].forEach((input) => {
            input.disabled = !enabled;
            if (!enabled) {
                if (input.type === 'checkbox') input.checked = false;
                else input.value = '';
            }
        });
    };
    trapped?.addEventListener('change', update);
    update();
}

function initMobileReportMap() {
    const root = document.querySelector('[data-sir-ec-page="mobile-report"] [data-sir-ec-map-root]');
    if (!root) return;
    const mapNode = root.querySelector('[data-sir-ec-map]');
    const form = document.querySelector('[data-sir-ec-report-form]');
    const eventSelect = form?.querySelector('#emergency_event_id');
    const gpsButton = root.querySelector('[data-sir-ec-use-gps]');
    const zoomInButton = root.querySelector('[data-sir-ec-zoom-in]');
    const zoomOutButton = root.querySelector('[data-sir-ec-zoom-out]');
    const refreshAddressButton = root.querySelector('[data-sir-ec-refresh-address]');
    const copyAddressButton = root.querySelector('[data-sir-ec-copy-address]');
    const selectedMarkerNode = root.querySelector('[data-sir-ec-map-selected-marker]');
    const locationState = root.querySelector('[data-sir-ec-location-state]');

    try {
        const { L, map, config } = createMap(mapNode, root, 17);
        const address = addressInput(form);
        let selectedLatLng = null;
        let selectedMarker = null;
        let selectionArmedByDrag = false;

        const updateLocationState = (latLng = null, source = '') => {
            const hasSelection = latLng !== null;
            root.classList.toggle('sir-ec-map-root-selected', hasSelection);
            if (selectedMarkerNode) selectedMarkerNode.hidden = !hasSelection;
            if (!locationState) return;
            if (!hasSelection) {
                locationState.textContent = 'Sin punto seleccionado';
                return;
            }
            const sourceLabel = source === 'gps' ? 'GPS' : (source === 'manual_adjusted' ? 'Ajustado en mapa' : 'Marcado en mapa');
            locationState.textContent = `${sourceLabel}: ${latLng.lat.toFixed(7)}, ${latLng.lng.toFixed(7)}`;
        };

        const updateSelectedMarker = (latLng, source) => {
            if (selectedMarker === null) {
                selectedMarker = L.marker(latLng, { title: 'Punto seleccionado para el registro' }).addTo(map);
            } else {
                selectedMarker.setLatLng(latLng);
            }
            updateLocationState(latLng, source);
        };

        const fillAddress = (latLng, force = false) => {
            if (!address || (!force && address.value.trim() !== '')) {
                return;
            }

            reverseGeocode(config, latLng).then((value) => {
                if (value !== '' && address && (force || address.value.trim() === '')) {
                    address.value = value;
                }
            });
        };

        const place = (latLng, source, accuracy = '', updateAddress = true) => {
            selectedLatLng = L.latLng(latLng.lat, latLng.lng);
            const position = { lat: latLng.lat, lng: latLng.lng };
            map.panTo(selectedLatLng, { animate: true });
            setPosition(form, position, source, accuracy);
            setCoordinates(root, position, accuracy);
            updateSelectedMarker(selectedLatLng, source);
            if (updateAddress) {
                fillAddress(selectedLatLng);
            }
        };

        map.on('click', (event) => {
            const currentSource = form.querySelector('[data-sir-ec-source]')?.value;
            place(event.latlng, currentSource === 'gps' ? 'manual_adjusted' : 'map_pick');
        });

        map.on('dragstart', () => {
            selectionArmedByDrag = true;
        });

        map.on('moveend', () => {
            if (!selectionArmedByDrag) {
                return;
            }
            const currentSource = form.querySelector('[data-sir-ec-source]')?.value || 'map_pick';
            const source = currentSource === 'gps' ? 'manual_adjusted' : currentSource;
            selectedLatLng = map.getCenter();
            setPosition(form, { lat: selectedLatLng.lat, lng: selectedLatLng.lng }, source);
            setCoordinates(root, { lat: selectedLatLng.lat, lng: selectedLatLng.lng });
        });

        zoomInButton?.addEventListener('click', () => map.zoomIn());
        zoomOutButton?.addEventListener('click', () => map.zoomOut());
        eventSelect?.addEventListener('change', () => {
            const option = eventSelect.selectedOptions[0];
            const lat = optionalNumber(option?.dataset.sirEcEventLat);
            const lng = optionalNumber(option?.dataset.sirEcEventLng);
            const zoom = optionalNumber(option?.dataset.sirEcEventZoom);

            selectedLatLng = null;
            selectionArmedByDrag = false;
            clearPosition(form);
            if (selectedMarker !== null) {
                selectedMarker.remove();
                selectedMarker = null;
            }
            updateLocationState(null);
            if (validLatLng(lat, lng)) {
                const center = L.latLng(lat, lng);
                map.setView(center, validZoom(zoom) ? zoom : 17);
                setCoordinates(root, { lat, lng });
            }
        });
        updateLocationState(null);
        refreshAddressButton?.addEventListener('click', () => {
            if (selectedLatLng === null) {
                alert('Seleccione primero la estructura en el mapa.');
                return;
            }
            refreshAddressButton.disabled = true;
            refreshAddressButton.textContent = 'Buscando...';
            reverseGeocode(config, selectedLatLng).then((value) => {
                if (value !== '' && address) {
                    address.value = value;
                }
                refreshAddressButton.disabled = false;
                refreshAddressButton.textContent = 'Dirección';
            });
        });
        copyAddressButton?.addEventListener('click', () => {
            if (selectedLatLng === null) {
                alert('Seleccione primero la estructura en el mapa.');
                return;
            }
            const coordinates = `${selectedLatLng.lat.toFixed(7)}, ${selectedLatLng.lng.toFixed(7)}`;
            const text = address && address.value.trim() !== '' ? `${address.value.trim()} (${coordinates})` : coordinates;
            copyText(text).then(() => {
                copyAddressButton.textContent = 'Copiado';
                setTimeout(() => {
                    copyAddressButton.textContent = 'Copiar';
                }, 1400);
            });
        });

        gpsButton?.addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert('Este navegador no permite obtener ubicación GPS. Puede seleccionar el punto manualmente en el mapa.');
                return;
            }
            gpsButton.disabled = true;
            gpsButton.textContent = 'Buscando...';
            navigator.geolocation.getCurrentPosition(
                (result) => {
                    const latLng = L.latLng(result.coords.latitude, result.coords.longitude);
                    place(latLng, 'gps', result.coords.accuracy || '');
                    map.setView(latLng, 17);
                    gpsButton.disabled = false;
                    gpsButton.textContent = 'GPS';
                },
                () => {
                    alert('No se pudo obtener la ubicación GPS. Puede seleccionar el punto manualmente en el mapa.');
                    gpsButton.disabled = false;
                    gpsButton.textContent = 'GPS';
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 }
            );
        });
    } catch (error) {
        showMapMessage(mapNode, error.message);
    }
}

function initEventFormMap() {
    const root = document.querySelector('[data-sir-ec-page="event-form"] [data-sir-ec-event-map]');
    if (!root) return;
    const mapNode = root.querySelector('[data-sir-ec-map]');
    const form = root.closest('form');
    const gpsButton = root.querySelector('[data-sir-ec-use-gps]');
    const zoomInButton = root.querySelector('[data-sir-ec-zoom-in]');
    const zoomOutButton = root.querySelector('[data-sir-ec-zoom-out]');
    const refreshAddressButton = root.querySelector('[data-sir-ec-refresh-address]');
    const copyAddressButton = root.querySelector('[data-sir-ec-copy-address]');
    const searchInput = root.querySelector('[data-sir-ec-location-query]');
    const searchButton = root.querySelector('[data-sir-ec-search-location]');
    const searchStatus = root.querySelector('[data-sir-ec-search-status]');
    const zoomInput = root.querySelector('[data-sir-ec-zoom]');
    const countryInput = form?.querySelector('[data-sir-ec-country]');
    const provinceInput = form?.querySelector('[data-sir-ec-province]');
    const districtInput = form?.querySelector('[data-sir-ec-district]');
    const corregimientoInput = form?.querySelector('[data-sir-ec-corregimiento]');

    try {
        const initialZoom = validZoom(optionalNumber(zoomInput?.value)) ? optionalNumber(zoomInput?.value) : 15;
        const { L, map, config } = createMap(mapNode, root, initialZoom);
        const latInput = form.querySelector('[data-sir-ec-lat]');
        const lngInput = form.querySelector('[data-sir-ec-lng]');
        const existingLat = optionalNumber(latInput?.value);
        const existingLng = optionalNumber(lngInput?.value);
        const address = addressInput(form);
        let selectedLatLng = null;
        let selectionArmedByDrag = false;
        let autoLocatedFromText = false;

        const eventLocationQuery = () => {
            const parts = [
                address?.value || '',
                corregimientoInput?.value || '',
                districtInput?.value || '',
                provinceInput?.value || '',
                countryInput?.value || '',
            ].map((value) => value.trim()).filter((value) => value !== '');

            return [...new Set(parts)].join(', ');
        };

        const fillAddress = (latLng, force = false) => {
            if (!address || (!force && address.value.trim() !== '')) {
                return;
            }
            reverseGeocode(config, latLng).then((value) => {
                if (value !== '' && address && (force || address.value.trim() === '')) {
                    address.value = value;
                }
            });
        };

        const place = (latLng, source, accuracy = '', updateAddress = true) => {
            selectedLatLng = L.latLng(latLng.lat, latLng.lng);
            const position = { lat: selectedLatLng.lat, lng: selectedLatLng.lng };
            map.panTo(selectedLatLng, { animate: true });
            setPosition(form, position, source, accuracy);
            setCoordinates(root, position, accuracy);
            if (zoomInput) zoomInput.value = String(map.getZoom());
            if (updateAddress) fillAddress(selectedLatLng);
        };

        if (validLatLng(existingLat, existingLng)) {
            selectedLatLng = L.latLng(existingLat, existingLng);
            map.setView(selectedLatLng, initialZoom);
            setCoordinates(root, { lat: existingLat, lng: existingLng });
        }

        map.on('click', (event) => place(event.latlng, 'map_pick'));
        map.on('dragstart', () => {
            selectionArmedByDrag = true;
        });
        map.on('moveend', () => {
            if (!selectionArmedByDrag) return;
            const center = map.getCenter();
            place(center, 'manual_adjusted', '', false);
        });
        map.on('zoomend', () => {
            if (zoomInput) zoomInput.value = String(map.getZoom());
        });

        zoomInButton?.addEventListener('click', () => map.zoomIn());
        zoomOutButton?.addEventListener('click', () => map.zoomOut());
        zoomInput?.addEventListener('change', () => {
            const zoom = optionalNumber(zoomInput.value);
            if (validZoom(zoom)) {
                map.setZoom(zoom);
            }
        });
        const runSearch = () => {
            const typedQuery = searchInput?.value.trim() || '';
            const query = typedQuery !== '' ? typedQuery : eventLocationQuery();
            if (query === '') {
                if (searchStatus) searchStatus.textContent = 'Ingrese un país, región, provincia, distrito o dirección.';
                return;
            }

            if (searchButton) {
                searchButton.disabled = true;
                searchButton.textContent = 'Buscando...';
            }
            if (searchStatus) searchStatus.textContent = '';

            geocode(config, query).then((result) => {
                if (searchButton) {
                    searchButton.disabled = false;
                    searchButton.textContent = 'Buscar';
                }
                if (result === null) {
                    if (searchStatus) searchStatus.textContent = 'No se encontró una ubicación para ese texto.';
                    return;
                }

                const zoom = optionalNumber(zoomInput?.value);
                const targetZoom = validZoom(zoom) ? Math.max(zoom, 10) : 12;
                map.setView(L.latLng(result.lat, result.lng), targetZoom);
                place(L.latLng(result.lat, result.lng), 'map_pick', '', false);
                if (address && address.value.trim() === '') {
                    address.value = result.label;
                }
                if (searchStatus) searchStatus.textContent = result.label;
            });
        };

        searchButton?.addEventListener('click', runSearch);
        searchInput?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                runSearch();
            }
        });
        [countryInput, provinceInput, districtInput, corregimientoInput, address].forEach((input) => {
            input?.addEventListener('change', () => {
                const query = eventLocationQuery();
                if (searchInput && searchInput.value.trim() === '') {
                    searchInput.value = query;
                }
            });
        });
        if (selectedLatLng === null && !autoLocatedFromText) {
            const query = eventLocationQuery();
            if (query !== '') {
                autoLocatedFromText = true;
                if (searchInput && searchInput.value.trim() === '') {
                    searchInput.value = query;
                }
                runSearch();
            }
        }
        refreshAddressButton?.addEventListener('click', () => {
            if (selectedLatLng === null) {
                alert('Seleccione primero el centro operativo en el mapa.');
                return;
            }
            refreshAddressButton.disabled = true;
            refreshAddressButton.textContent = 'Buscando...';
            reverseGeocode(config, selectedLatLng).then((value) => {
                if (value !== '' && address) {
                    address.value = value;
                }
                refreshAddressButton.disabled = false;
                refreshAddressButton.textContent = 'Dirección';
            });
        });
        copyAddressButton?.addEventListener('click', () => {
            if (selectedLatLng === null) {
                alert('Seleccione primero el centro operativo en el mapa.');
                return;
            }
            const coordinates = `${selectedLatLng.lat.toFixed(7)}, ${selectedLatLng.lng.toFixed(7)}`;
            const text = address && address.value.trim() !== '' ? `${address.value.trim()} (${coordinates})` : coordinates;
            copyText(text).then(() => {
                copyAddressButton.textContent = 'Copiado';
                setTimeout(() => {
                    copyAddressButton.textContent = 'Copiar';
                }, 1400);
            });
        });

        gpsButton?.addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert('Este navegador no permite obtener ubicación GPS. Puede seleccionar el punto manualmente en el mapa.');
                return;
            }
            gpsButton.disabled = true;
            gpsButton.textContent = 'Buscando...';
            navigator.geolocation.getCurrentPosition(
                (result) => {
                    const latLng = L.latLng(result.coords.latitude, result.coords.longitude);
                    place(latLng, 'gps', result.coords.accuracy || '');
                    map.setView(latLng, 17);
                    gpsButton.disabled = false;
                    gpsButton.textContent = 'GPS';
                },
                () => {
                    alert('No se pudo obtener la ubicación GPS. Puede seleccionar el punto manualmente en el mapa.');
                    gpsButton.disabled = false;
                    gpsButton.textContent = 'GPS';
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 }
            );
        });
    } catch (error) {
        showMapMessage(mapNode, error.message);
    }
}

function initEventFormSubmitGuard() {
    const form = document.querySelector('[data-sir-ec-page="event-form"] form');
    if (!form) return;

    form.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') {
            return;
        }

        const target = event.target;
        if (target instanceof HTMLTextAreaElement) {
            return;
        }
        if (target instanceof HTMLButtonElement) {
            return;
        }

        event.preventDefault();
    });
}

function initDetailMap() {
    const root = document.querySelector('[data-sir-ec-page="report-show"]');
    if (!root) return;
    const mapNode = root.querySelector('[data-sir-ec-detail-map]');
    const lat = optionalNumber(root.dataset.sirEcReportLat);
    const lng = optionalNumber(root.dataset.sirEcReportLng);
    if (!validLatLng(lat, lng)) return;

    try {
        const { L, map } = createMap(mapNode, root, 17);
        const center = L.latLng(lat, lng);
        map.setView(center, 17);
        L.marker(center).addTo(map);
    } catch (error) {
        showMapMessage(mapNode, error.message);
    }
}

function initOperationalMap() {
    const root = document.querySelector('[data-sir-ec-page="map"]');
    if (!root) return;
    const mapNode = root.querySelector('[data-sir-ec-operational-map]');
    const params = new URLSearchParams(window.location.search);
    const eventLat = optionalNumber(root.dataset.sirEcEventLat);
    const eventLng = optionalNumber(root.dataset.sirEcEventLng);
    const eventZoom = optionalNumber(root.dataset.sirEcEventZoom);
    const hasEventCenter = validLatLng(eventLat, eventLng);

    try {
        const initialZoom = hasEventCenter && validZoom(eventZoom) ? eventZoom : 8;
        const { L, map } = createMap(mapNode, root, initialZoom);
        const bounds = L.latLngBounds([]);
        if (hasEventCenter) {
            const center = L.latLng(eventLat, eventLng);
            map.setView(center, initialZoom);
            const label = root.dataset.sirEcEventName || 'Centro operativo del evento';
            const address = root.dataset.sirEcEventAddress || '';
            const popup = `<div><strong>${escapeHtml(label)}</strong>${address !== '' ? `<br>${escapeHtml(address)}` : ''}</div>`;
            L.circleMarker(center, {
                radius: 8,
                color: '#0d6efd',
                weight: 2,
                fillColor: '#0d6efd',
                fillOpacity: 0.2,
            }).addTo(map).bindPopup(popup);
        }

        fetch(`/emergency/map/data?${params.toString()}`, { headers: { Accept: 'application/json' } })
            .then((response) => response.json())
            .then((payload) => {
                const reports = Array.isArray(payload.data) ? payload.data : [];

                reports.forEach((report) => {
                    const lat = optionalNumber(report.lat);
                    const lng = optionalNumber(report.lng);
                    if (!validLatLng(lat, lng)) return;

                    const latLng = L.latLng(lat, lng);
                    const trapped = report.has_trapped_people ? 'Sí' : 'No';
                    const popup = `<div><strong>${escapeHtml(report.condition_label || '')}</strong><br>Estado: ${escapeHtml(report.status_label || '')}<br>Atrapados: ${trapped}<br><a href="${encodeURI(report.detail_url)}">Ver detalle</a></div>`;

                    L.marker(latLng, { title: report.condition_label || 'Reporte' }).addTo(map).bindPopup(popup);
                    bounds.extend(latLng);
                });

                if (reports.length > 0 && bounds.isValid()) {
                    map.fitBounds(bounds, { padding: [24, 24] });
                } else if (hasEventCenter) {
                    map.setView(L.latLng(eventLat, eventLng), initialZoom);
                }
            })
            .catch(() => showMapMessage(mapNode, 'No se pudieron cargar los reportes del mapa.'));
    } catch (error) {
        showMapMessage(mapNode, error.message);
    }
}

function initConfirmForms() {
    document.querySelectorAll('[data-sir-ec-confirm]').forEach((form) => {
        if (!(form instanceof HTMLFormElement) || form.dataset.sirEcConfirmBound === '1') {
            return;
        }

        form.dataset.sirEcConfirmBound = '1';
        form.addEventListener('submit', (event) => {
            const message = form.dataset.sirEcConfirm || '';
            if (message !== '' && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
}

function initPrintButtons() {
    document.querySelectorAll('[data-sir-ec-print]').forEach((button) => {
        if (!(button instanceof HTMLButtonElement) || button.dataset.sirEcPrintBound === '1') {
            return;
        }

        button.dataset.sirEcPrintBound = '1';
        button.addEventListener('click', () => window.print());
    });
}

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = String(value);
    return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', () => {
    initConnectivity();
    initTrappedControls();
    initMobileReportMap();
    initEventFormMap();
    initEventFormSubmitGuard();
    initDetailMap();
    initOperationalMap();
    initConfirmForms();
    initPrintButtons();
});
