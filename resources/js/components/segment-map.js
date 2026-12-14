// Mapa do formulário de segmento (livewire/segments/segment-index.blade.php):
// <div wire:ignore x-data="segmentMap()" @open-modal.window="...">. Clicar no mapa (ou arrastar os marcadores) escolhe o
// início (A) e o fim (B); os campos "latitude, longitude" do formulário e o mapa ficam sincronizados nos dois sentidos.
// O Leaflet é carregado só quando o modal abre (não pesa nas outras páginas). Tiles do OpenStreetMap.
const BRAZIL = { center: [-14.235, -51.925], zoom: 4 };
const COORDINATES = /^\s*(-?\d{1,3}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*$/;

const parse = (value) => {
    const m = COORDINATES.exec(String(value ?? ''));
    if (! m) return null;
    const lat = parseFloat(m[1]);
    const lng = parseFloat(m[2]);

    return Math.abs(lat) <= 90 && Math.abs(lng) <= 180 ? [lat, lng] : null;
};

window.segmentMap = () => ({
    L: null,
    map: null,
    points: {},
    tool: 'start',
    query: '',
    status: '',
    internal: false,

    async show() {
        if (! this.L) {
            this.L = (await import('leaflet')).default;
            await import('leaflet/dist/leaflet.css');
        }

        if (! this.map) this.build();

        this.map.invalidateSize();
        this.tool = parse(this.$wire.start) && ! parse(this.$wire.end) ? 'end' : 'start';
        this.sync(true);
    },

    build() {
        const L = this.L;

        this.map = L.map(this.$refs.canvas, { zoomControl: true }).setView(BRAZIL.center, BRAZIL.zoom);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
        }).addTo(this.map);

        this.map.on('click', (event) => this.place(this.tool, event.latlng));

        // Quem digita as coordenadas (ou muda o raio) também move o mapa.
        for (const key of ['start', 'end', 'radius_m']) {
            this.$wire.$watch(key, () => {
                if (! this.internal) this.sync(true);
            });
        }
    },

    place(which, latlng) {
        const value = `${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;

        this.internal = true;
        this.$wire.set(which, value, false);
        this.sync(false);
        this.internal = false;

        if (which === 'start') this.tool = 'end';
    },

    // Redesenha marcadores, círculos de detecção e a linha A-B a partir dos campos do formulário.
    sync(fit) {
        const L = this.L;
        const radius = Math.min(200, Math.max(10, parseInt(this.$wire.radius_m, 10) || 40));
        const spec = {
            start: { label: 'A', color: 'var(--accent-gold)', coordinates: parse(this.$wire.start) },
            end: { label: 'B', color: 'var(--accent-blue)', coordinates: parse(this.$wire.end) },
        };

        for (const [which, { label, color, coordinates }] of Object.entries(spec)) {
            const current = this.points[which];

            if (! coordinates) {
                current?.marker.remove();
                current?.circle.remove();
                delete this.points[which];
                continue;
            }

            if (current) {
                current.marker.setLatLng(coordinates);
                current.circle.setLatLng(coordinates).setRadius(radius);
                continue;
            }

            const marker = L.marker(coordinates, {
                draggable: true,
                keyboard: false,
                icon: L.divIcon({ className: 'segmap-pin-wrap', html: `<span class="segmap-pin segmap-pin-${which}">${label}</span>`, iconSize: [26, 26], iconAnchor: [13, 13] }),
            }).addTo(this.map);
            marker.on('dragend', () => this.place(which, marker.getLatLng()));

            const circle = L.circle(coordinates, { radius, color, weight: 1, fillColor: color, fillOpacity: 0.14, interactive: false }).addTo(this.map);
            this.points[which] = { marker, circle };
        }

        this.line?.remove();
        this.line = null;
        if (this.points.start && this.points.end) {
            this.line = L.polyline([this.points.start.marker.getLatLng(), this.points.end.marker.getLatLng()], {
                color: 'var(--text-muted)', weight: 2, dashArray: '4 6', interactive: false,
            }).addTo(this.map);
        }

        if (! fit) return;

        const layers = Object.values(this.points).map((p) => p.circle);
        if (layers.length) {
            this.map.fitBounds(L.featureGroup(layers).getBounds().pad(0.4), { maxZoom: 17 });
        } else {
            this.map.setView(BRAZIL.center, BRAZIL.zoom);
        }
    },

    async search() {
        const query = this.query.trim();
        if (! query) return;

        this.status = 'Buscando…';

        try {
            const response = await fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=br&q=${encodeURIComponent(query)}`, { headers: { Accept: 'application/json' } });
            const [found] = await response.json();

            if (! found) {
                this.status = 'Lugar não encontrado.';
                return;
            }

            this.map.setView([parseFloat(found.lat), parseFloat(found.lon)], 15);
            this.status = '';
        } catch (error) {
            this.status = 'Não foi possível buscar agora.';
        }
    },

    destroy() {
        this.map?.remove();
    },
});
