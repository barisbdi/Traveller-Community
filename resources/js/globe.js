import { clamp, contains, createProjection, createShape, decode, RADIANS, toVector } from './geometry';
import { createLabels, MARK } from './labels';

const MAX_ZOOM = 10;
const DRAG_THRESHOLD = 6; // px: bunun altındaki hareket tıklama sayılır
const LABEL_SCALE = 1.45; // ekran pikseli / harita birimi: geniş ekranda il adlarının tamamının sığdığı ölçek
const MAX_LATITUDE = 65; // küre kutbun üzerinden devrilip ters dönmesin
const PROVINCE_ZOOM = 0.7; // bundan uzakta il adları okunmaz; Türkiye tek parça görünür ve seçilir
const REGION_SIZE = [14, 24]; // px: bölgeler ortalama bu boya gelirken belirir
const regionFiles = import.meta.glob('../data/regions/*.json');

const easeOut = (t) => 1 - (1 - t) ** 3;
const easeInOut = (t) => (t < 0.5 ? 4 * t ** 3 : 1 - (-2 * t + 2) ** 3 / 2);
const DRIFT = 0.0028; // derece/ms: bir tur yaklaşık iki dakika
const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const wrap = (degrees) => ((((degrees + 180) % 360) + 360) % 360) - 180;

/** Kürenin döndüğünü belli eden 30 derecelik enlem ve boylam çizgileri */
function graticule() {
    const lines = [];
    for (let lon = -180; lon < 180; lon += 30) {
        const line = [];
        for (let lat = -80; lat <= 80; lat += 4) line.push(...toVector(lon + 0.01, lat));
        lines.push(line);
    }
    for (let lat = -60; lat <= 60; lat += 30) {
        const line = [];
        for (let lon = -180; lon <= 180; lon += 4) line.push(...toVector(lon, lat));
        lines.push(line);
    }
    return lines;
}

/** Kürenin arkasındaki yıldızlar; konumları alanın oranıdır, `depth` küre dönerken ne kadar kaydıklarıdır. */
function createStars(count) {
    return Array.from({ length: count }, () => {
        const bright = Math.random() ** 4;
        return {
            x: Math.random(), y: Math.random(), depth: Math.random() < 0.3 ? 2 : 1, radius: 0.45 + bright * 1.1,
            alpha: 0.3 + 0.35 * Math.random() + 0.35 * bright, color: ['#ffffff', '#cfdcff', '#ffe9cf'][Math.floor(Math.random() ** 2 * 3)],
        };
    });
}

/** CSS değişkenlerini canvas renklerine çevirir. */
function readColors(element) {
    const style = getComputedStyle(element);
    const read = (name) => style.getPropertyValue(name).trim();
    return {
        deep: read('--globe-ocean'), sea: read('--sea'), land: read('--land'), country: read('--globe-land'),
        territory: read('--globe-territory'), border: read('--border-map'), gap: read('--globe-gap'), ink: read('--ink'), halo: read('--surface'),
    };
}

/**
 * Elle döndürülen dünya küresi: Türkiye'nin 81 ili, diğer ülkeler ve gidilen ülkelerin bölgeleri.
 *
 * `view` kürenin ekrana bakan noktası ve yakınlığıdır; zoom 1, Türkiye'nin `stage` alanına
 * tam sığdığı ölçektir. Çizim yalnızca bir şey değişince yapılır.
 */
export async function createGlobe(canvas, stage, { names, onTap, onHover, onView, onRegions }) {
    const { default: planet } = await import('../data/planet.json');
    const context = canvas.getContext('2d');
    const [homeLon, homeLat] = planet.center;

    // ---- Veri ----

    const places = new Map(); // plaka veya ülke kodu -> { shapes, label, dot }
    for (const [plate, { rings, label }] of Object.entries(planet.provinces)) {
        const shapes = rings.map((ring) => createShape(decode(ring, planet.scale.province), [0.1, 0.02]));
        places.set(plate, { plate, province: true, shapes, label });
    }
    for (const [plate, { rings, label, dot }] of Object.entries(planet.countries)) {
        const shapes = (rings ?? []).map((ring) => createShape(decode(ring, planet.scale.country), [0.5, 0.15]));
        places.set(plate, { plate, province: false, shapes, label: label ?? dot, dot: dot && toVector(...dot) });
    }
    const provinces = [...places.values()].filter((place) => place.province);
    const turkey = places.get('TR');
    const countries = [...places.values()].filter((place) => !place.province && place !== turkey);
    const dots = countries.filter((place) => place.dot);
    const territories = { shapes: planet.territories.map((ring) => createShape(decode(ring, planet.scale.country), [0.5, 0.15])) };
    const borders = planet.border.map((ring) => decode(ring, planet.scale.country));
    const landBorder = { shapes: borders.map((points) => createShape(points, [0.5, 0.15])) };
    // Denizden uzak doğu kesiminde iki veri kaynağı daha çok ayrışır, orada daha geniş örtülür.
    const eastBorder = { shapes: borders
        .map((points) => points.filter((_, i) => points[i - (i % 2)] > 42))
        .filter((points) => points.length > 4)
        .map((points) => createShape(points, [0.5, 0.15])) };
    const grid = graticule();
    const sky = createStars(420);
    const regions = new Map(); // ülke kodu -> { list, labels, size }
    const regionRequests = new Map();
    let stars = new Set(); // adının yanında yıldız duran yerler
    let advised = new Set(); // adının yanında tavsiye balonu duran yerler

    const fontFamily = getComputedStyle(document.body).fontFamily;
    const provinceLabels = createLabels(
        provinces.map(({ plate, label: [lon, lat] }) => ({ plate, name: names[plate], lon, lat, vector: toVector(lon, lat) })), fontFamily,
    );
    const countryLabels = createLabels([turkey, ...countries].map(({ plate, label: [lon, lat, span], dot }) => ({
        plate, name: names[plate], short: planet.countries[plate].short, lon, lat, span, dot: !!dot, vector: toVector(lon, lat),
    })), fontFamily);

    /** Ülkenin il/eyalet sınırlarını ilk gerektiğinde yükler. */
    function loadRegions(code) {
        const file = regionFiles[`../data/regions/${code}.json`];
        if (!file) return Promise.resolve();
        if (regionRequests.has(code)) return regionRequests.get(code);

        const request = file().then(({ default: { scale, regions: source } }) => {
            const list = Object.entries(source).map(([plate, { rings, label }]) => ({
                plate, region: code, shapes: rings.map((ring) => createShape(decode(ring, scale), [0.1, 0.03])), label,
            }));
            const sizes = list.map(({ shapes }) => 2 * Math.max(...shapes.map(({ radius }) => radius))).sort((a, b) => a - b);
            list.forEach((place) => places.set(place.plate, place));
            regions.set(code, {
                code,
                list,
                size: sizes[sizes.length >> 1], // ortanca bölge çapı (radyan)
                labels: createLabels(list.map(({ plate, label: [lon, lat, span] }) => ({
                    plate, name: source[plate].name, lon, lat, span, slack: 1.6, vector: toVector(lon, lat),
                })), fontFamily),
            });
            regions.get(code).labels.setMarks(stars, advised);
            onRegions(code, Object.fromEntries(Object.entries(source).map(([plate, { name }]) => [plate, name])));
            requestDraw();
        }).catch(() => {
            setTimeout(() => regionRequests.delete(code), 5000); // bağlantı gelince yeniden denenir
        });
        regionRequests.set(code, request);
        return request;
    }

    /** Ülkenin ana parçası ile yakınındaki adalar; denizaşırı topraklar şekli küçültmesin diye dışarıda kalır. */
    function mainShapes(shapes) {
        const largest = shapes.reduce((a, b) => (b.radius > a.radius ? b : a));
        return shapes.filter(({ center, radius }) => {
            const distance = Math.acos(clamp(center.reduce((dot, value, i) => dot + value * largest.center[i], 0), -1, 1));
            if (radius < 0.035 * largest.radius && distance > largest.radius) return false; // açıktaki minik ada
            return distance < Math.min(1.5 * largest.radius, 28 * RADIANS) || (radius > 0.35 * largest.radius && distance < Math.min(3 * largest.radius, 30 * RADIANS));
        });
    }

    /** Şekilleri verilen kutuya sığdıran izdüşüm */
    function fitProjection(shapes, box) {
        const [x, y, z] = shapes.reduce((a, b) => (b.radius > a.radius ? b : a)).center;
        const facing = { lon: Math.atan2(x, z) / RADIANS, lat: Math.asin(clamp(y, -1, 1)) / RADIANS };
        const unit = createProjection({ ...facing, radius: 1, x: 0, y: 0 });
        let west = Infinity, east = -Infinity, north = Infinity, south = -Infinity;
        for (const { levels } of shapes) {
            const points = levels.at(-1);
            for (let i = 0; i < points.length; i += 3) {
                const [px, py] = unit.project(points.subarray(i, i + 3));
                west = Math.min(west, px);
                east = Math.max(east, px);
                north = Math.min(north, py);
                south = Math.max(south, py);
            }
        }
        const radius = Math.min(box.width / (east - west), box.height / (south - north));
        return createProjection({
            ...facing, radius, x: box.x + box.width / 2 - ((west + east) / 2) * radius, y: box.y + box.height / 2 - ((north + south) / 2) * radius,
        });
    }

    /** Resimde ayırt edilemeyecek kadar sık noktalar atlanır; ayrıntılı kıyılarda çizimi çok hızlandırır. */
    function tracePath(globe, shapes, method = 'traceFill') {
        const path = new Path2D();
        for (const { levels } of shapes) {
            const source = levels.at(-1);
            const points = [];
            let last = null;
            for (let i = 0; i < source.length; i += 3) {
                const point = source.subarray(i, i + 3);
                const [x, y] = globe.project(point);
                if (last && i < source.length - 3 && Math.hypot(x - last[0], y - last[1]) < 1) continue;
                points.push(...point);
                last = [x, y];
            }
            globe[method](path, points);
        }
        return path;
    }

    /** 0: ülke tek parça, 1: bölgeleri tümüyle görünür. Yalnızca gidilen ülkelerde açılır. */
    function regionDetail({ code, size: extent }) {
        const opened = fills.has(code) || (selected !== code && selected?.startsWith(`${code}-`));
        return opened ? clamp((extent * layout.radius * view.zoom - REGION_SIZE[0]) / (REGION_SIZE[1] - REGION_SIZE[0])) : 0;
    }

    // ---- Durum ----

    const fills = new Map(); // işaretli yerlerin rengi
    const view = { lon: homeLon, lat: homeLat, zoom: 0 }; // ilk ölçümde kürenin tamamı alana sığar
    const pointers = new Map();
    const compact = matchMedia('(max-width: 47.99rem)');
    let colors = readColors(canvas);
    let size = { width: 0, height: 0 };
    let layout = { x: 0, y: 0, fit: 1, radius: 1, minZoom: 0.1 };
    let selected = null;
    let hovered = null;
    let motion = null; // sürmekte olan uçuş, savrulma veya açılış
    let wantedZoom = null; // alan geçici olarak daraldığında dönülecek yakınlık
    let opacity = 1;
    let moved = false;
    let frame = 0;
    let lastReport = '';
    let drift = null; // kendiliğinden dönüş: { last, pace }
    let restUntil = Infinity; // bu ana kadar kendiliğinden dönmez
    let mouse = null; // farenin küre üstündeki ekran konumu
    let focused = false; // klavyeyle bir yerin üstünde duruluyor

    const projection = () => createProjection({ lon: view.lon, lat: view.lat, radius: layout.radius * view.zoom, x: layout.x, y: layout.y });
    const requestDraw = () => { frame ||= requestAnimationFrame(tick); };

    /** Küre sayfanın bir bölümünde durur; ekran konumları tuvalin sol üst köşesine göre çevrilir. */
    function local(x, y) {
        const { left, top } = canvas.getBoundingClientRect();
        return [x - left, y - top];
    }

    function stageBox() {
        const { left, top, width, height } = stage.getBoundingClientRect();
        const [x, y] = local(left, top);
        return new DOMRect(x, y, width, height);
    }

    function measure() {
        const rect = stageBox();
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        const density = Math.min(window.devicePixelRatio || 1, 2);
        if (width !== size.width || height !== size.height || density !== size.density) {
            size = { width, height, density };
            canvas.width = Math.round(width * density);
            canvas.height = Math.round(height * density);
        }

        const whole = !motion && !selected && view.zoom <= layout.minZoom * 1.001; // tamamı görünüyorsa öyle kalır
        layout = createLayout(rect);
        const target = whole ? layout.minZoom : motion ? view.zoom : wantedZoom ?? view.zoom;
        view.zoom = clamp(target, layout.minZoom, MAX_ZOOM);
        // Dar alan yakınlığı zorla artırdıysa (ör. pencere açıkken telefon dönünce) alan açılınca geri alınır.
        if (!motion) wantedZoom = view.zoom === target ? null : target;
        requestDraw();
    }

    /** Türkiye'nin verilen alana sığdığı yerleşim */
    function createLayout(rect) {
        const fit = Math.min(rect.width / planet.size[0], rect.height / planet.size[1]);
        const radius = (planet.unitsPerDegree * fit) / (RADIANS * Math.cos(homeLat * RADIANS));
        const whole = Math.max(60, Math.min(rect.width * 0.47, rect.height * 0.46)); // kürenin tamamının sığdığı yarıçap
        return { x: rect.left + rect.width / 2, y: rect.top + rect.height / 2, fit, radius, minZoom: whole / radius };
    }

    // ---- Çizim ----

    function draw() {
        const globe = projection();
        const { radius, x, y } = globe;
        const pixelsPerDegree = radius * RADIANS;
        const { width, height, density } = size;

        // Görüş alanı: ekranın en uzak köşesine kadar olan açı
        const reach = Math.hypot(Math.max(x, width - x), Math.max(y, height - y));
        const sight = reach >= radius ? Math.PI / 2 : Math.asin(reach / radius);
        const visible = ({ center, radius: extent }) => {
            const limit = sight + extent;
            if (limit >= Math.PI) return true;
            const [cx, cy, cz] = globe.center;
            return center[0] * cx + center[1] * cy + center[2] * cz > Math.cos(limit);
        };
        const countryLevel = pixelsPerDegree < 5 ? 0 : pixelsPerDegree < 14 ? 1 : 2;
        const provinceLevel = pixelsPerDegree < 14 ? 0 : pixelsPerDegree < 60 ? 1 : 2;
        const trace = (list, level, method) => {
            const path = new Path2D();
            for (const { shapes } of list) {
                for (const shape of shapes) {
                    if (shape.levels[level] && visible(shape)) globe[method](path, shape.levels[level]);
                }
            }
            return path;
        };

        // 0: kürenin tamamı görünüyor, 1: Türkiye ekrana sığıyor
        const near = clamp(Math.log(view.zoom / layout.minZoom) / Math.log(1 / layout.minZoom));
        const shade = 1 - clamp(near / 0.75);
        const disc = () => {
            context.beginPath();
            context.arc(x, y, radius, 0, Math.PI * 2);
        };

        context.setTransform(density, 0, 0, density, 0, 0);
        context.clearRect(0, 0, width, height);
        context.lineJoin = 'round';

        if (reach > radius) {
            // Yıldızlar küreyle birlikte, ondan yavaş döner.
            const turned = view.lon / 360;
            const count = Math.min(sky.length, Math.round((width * height) / 2400));
            for (const star of sky.slice(0, count)) {
                const left = (star.x - turned * star.depth + 4) % 1;
                const top = (star.y + (view.lat / 400) * star.depth + 1) % 1;
                context.globalAlpha = star.alpha;
                context.fillStyle = star.color;
                context.beginPath();
                context.arc(left * width, top * height, star.radius, 0, Math.PI * 2);
                context.fill();
            }
            context.globalAlpha = 1;
        }

        if (shade > 0) {
            // Atmosfer: kenarda parlak, dışa doğru sönen ışık
            const glow = context.createRadialGradient(x, y, radius * 0.98, x, y, radius * 1.22);
            glow.addColorStop(0, `rgb(150 190 255 / ${0.85 * shade})`);
            glow.addColorStop(0.12, `rgb(110 155 255 / ${0.42 * shade})`);
            glow.addColorStop(0.45, `rgb(80 120 230 / ${0.13 * shade})`);
            glow.addColorStop(1, 'rgb(80 120 230 / 0)');
            context.fillStyle = glow;
            context.beginPath();
            context.arc(x, y, radius * 1.22, 0, Math.PI * 2);
            context.fill();
        }

        // Deniz uzaktan koyu, yaklaştıkça haritanın kendi rengi
        disc();
        context.fillStyle = colors.deep;
        context.fill();
        context.globalAlpha = clamp((near - 0.25) / 0.65);
        context.fillStyle = colors.sea;
        context.fill();
        context.globalAlpha = 1;

        if (shade > 0) {
            const lines = new Path2D();
            grid.forEach((line) => globe.traceLine(lines, line));
            context.strokeStyle = `rgb(255 255 255 / ${0.14 * shade})`;
            context.lineWidth = 0.75;
            context.stroke(lines);
        }

        // ---- Ülkeler ----
        context.fillStyle = colors.territory;
        context.fill(trace([territories], countryLevel, 'traceFill'));

        // Türkiye'nin kara sınırında iki veri kaynağı arasında kalan ince boşluğu kapatır.
        context.strokeStyle = colors.country;
        context.lineWidth = pixelsPerDegree * 0.3;
        context.stroke(trace([landBorder], countryLevel, 'traceLine'));
        context.lineWidth = pixelsPerDegree * 0.9;
        context.stroke(trace([eastBorder], countryLevel, 'traceLine'));

        const fillPlaces = (list, level, base) => {
            context.fillStyle = base;
            context.fill(trace(list.filter(({ plate }) => !fills.has(plate)), level, 'traceFill'));
            const groups = {};
            list.forEach((place) => { if (fills.has(place.plate)) (groups[fills.get(place.plate)] ??= []).push(place); });
            Object.entries(groups).forEach(([color, group]) => {
                context.fillStyle = color;
                context.fill(trace(group, level, 'traceFill'));
            });
            const hover = hovered && list.find(({ plate }) => plate === hovered);
            if (hover) {
                context.globalAlpha = fills.has(hovered) ? 0.16 : 0.08;
                context.fillStyle = colors.ink;
                context.fill(trace([hover], level, 'traceFill'));
                context.globalAlpha = 1;
            }
        };

        // Gidilen ülkeye yaklaşınca bölgeleri istenir.
        for (const place of countries) {
            if (!fills.has(place.plate) || regionRequests.has(place.plate) || !place.shapes.length) continue;
            const largest = place.shapes.reduce((a, b) => (b.radius > a.radius ? b : a));
            if (motion?.type !== 'intro' && largest.radius * radius > 45 && visible(largest)) loadRegions(place.plate);
        }

        fillPlaces(countries, countryLevel, colors.country);
        context.strokeStyle = colors.border;
        context.lineWidth = clamp(0.02 * pixelsPerDegree + 0.35, 0.4, 1);
        context.globalAlpha = 0.75;
        context.stroke(trace(countries, countryLevel, 'traceLine'));
        context.globalAlpha = 1;

        // ---- Gidilen ülkelerin bölgeleri ----
        const regionLevel = pixelsPerDegree < 14 ? 0 : pixelsPerDegree < 45 ? 1 : 2;
        const shownRegions = [...regions.values()]
            .map((set) => ({ ...set, alpha: regionDetail(set) }))
            .filter(({ alpha, list }) => alpha > 0 && list.some(({ shapes }) => shapes.some(visible)));
        for (const { code, list, alpha } of shownRegions) {
            // Gidilmeyen bölgeler açık kalır; ülkenin rengi altından hafifçe görünür.
            context.globalAlpha = alpha * 0.8;
            context.fillStyle = colors.land;
            context.fill(trace([places.get(code)], countryLevel, 'traceFill'));
            for (const place of list) {
                if (!fills.has(place.plate) && place.plate !== hovered) continue;
                const path = trace([place], regionLevel, 'traceFill');
                if (fills.has(place.plate)) {
                    context.globalAlpha = alpha;
                    context.fillStyle = fills.get(place.plate);
                    context.fill(path);
                }
                if (place.plate === hovered) {
                    context.globalAlpha = fills.has(place.plate) ? 0.16 : 0.08;
                    context.fillStyle = colors.ink;
                    context.fill(path);
                }
            }
            context.globalAlpha = alpha;
            context.strokeStyle = colors.border;
            context.lineWidth = clamp(0.012 * pixelsPerDegree + 0.4, 0.6, 1.3);
            context.stroke(trace(list, regionLevel, 'traceLine'));
            context.globalAlpha = 1;
        }

        // ---- İller ----
        const detail = clamp(1 - (provinceZoom() - view.zoom) / 0.25); // uzaktan il çizgileri silinir
        if (detail < 1) {
            context.fillStyle = colors.land;
            context.globalAlpha = 1 - detail;
            context.fill(trace([turkey], countryLevel, 'traceFill'));
            context.globalAlpha = 1;
        }
        // Kaynak çizimde iller arasında ince boşluklar var; alttaki kalın çizgi bunları kapatır.
        // Uzaktan yalnızca gidilen iller çizilir; gerisi zaten tek parça Türkiye olarak durur.
        const shown = detail > 0 ? provinces : provinces.filter(({ plate }) => fills.has(plate));
        const provinceLines = trace(detail > 0 ? provinces : [], provinceLevel, 'traceLine');
        context.strokeStyle = detail < 0.5 ? colors.land : colors.gap;
        context.lineWidth = Math.max(0.8, 1.8 * layout.fit * view.zoom);
        context.stroke(provinceLines);
        fillPlaces(shown, provinceLevel, colors.land);
        if (detail > 0) {
            context.globalAlpha = detail;
            context.strokeStyle = colors.border;
            context.lineWidth = 1.3;
            context.stroke(provinceLines);
            context.globalAlpha = 1;
        }
        // Uzaktan Türkiye de diğer ülkeler gibi tek parça boyanır; gidilen iller kendi renkleriyle üstünde kalır.
        if (detail < 1 && fills.has('TR')) {
            context.globalAlpha = 1 - detail;
            context.fillStyle = fills.get('TR');
            context.fill(trace([turkey], countryLevel, 'traceFill'));
            context.globalAlpha = 1;
            fillPlaces(provinces.filter(({ plate }) => fills.has(plate)), provinceLevel, colors.land);
        }
        if (hovered === 'TR') {
            context.globalAlpha = fills.has('TR') ? 0.16 : 0.08;
            context.fillStyle = colors.ink;
            context.fill(trace([turkey], countryLevel, 'traceFill'));
            context.globalAlpha = 1;
        }

        drawDots(globe);

        const chosen = places.get(selected); // bölgeyse henüz yüklenmemiş olabilir
        if (chosen && !chosen.dot) {
            context.strokeStyle = colors.ink;
            context.lineWidth = chosen.province ? 2.5 : clamp(0.06 * pixelsPerDegree + 1, 1.2, 2.5);
            context.stroke(trace([chosen], chosen.province ? provinceLevel : chosen.region ? regionLevel : countryLevel, 'traceLine'));
        }

        if (shade > 0) {
            // Sol üstten gelen ışık, sağ altta gölge
            const light = context.createRadialGradient(
                x - radius * 0.4, y - radius * 0.45, radius * 0.1,
                x - radius * 0.1, y - radius * 0.1, radius * 1.15,
            );
            light.addColorStop(0, `rgb(255 255 255 / ${0.18 * shade})`);
            light.addColorStop(0.45, 'rgb(255 255 255 / 0)');
            light.addColorStop(0.7, 'rgb(6 12 32 / 0)');
            light.addColorStop(1, `rgb(6 12 32 / ${0.45 * shade})`);
            disc();
            context.fillStyle = light;
            context.fill();
        }

        if (motion?.type !== 'intro') drawLabels(globe, pixelsPerDegree, shownRegions);
        canvas.style.opacity = String(opacity);
    }

    const dotRadius = () => clamp(1.6 * Math.sqrt((layout.radius * view.zoom) / 160), 1.6, 5.5);

    /** Çok küçük ülkeler, ekranda boyu neredeyse sabit kalan noktalardır. */
    function drawDots(globe) {
        const r = dotRadius();
        for (const { plate, dot } of dots) {
            const [px, py, depth] = globe.project(dot);
            if (depth <= 0.05) continue;
            context.beginPath();
            context.arc(px, py, plate === hovered ? r + 1.5 : r, 0, Math.PI * 2);
            context.fillStyle = fills.get(plate) ?? colors.country;
            context.fill();
            context.strokeStyle = colors.border;
            context.lineWidth = 1;
            context.stroke();
            if (plate !== selected) continue;
            context.beginPath();
            context.arc(px, py, r + 3, 0, Math.PI * 2);
            context.strokeStyle = colors.ink;
            context.lineWidth = 2;
            context.stroke();
        }
    }

    /** Yıldızlanmış tavsiyesi olan yerin işareti */
    function drawStar(x, y, radius) {
        context.save();
        context.beginPath();
        for (let i = 0; i < 10; i++) {
            const angle = (i * Math.PI) / 5 - Math.PI / 2;
            const r = i % 2 ? radius * 0.45 : radius;
            context.lineTo(x + r * Math.cos(angle), y + r * Math.sin(angle));
        }
        context.closePath();
        context.lineJoin = 'round';
        context.stroke();
        context.fillStyle = '#f0a91b';
        context.fill();
        context.restore();
    }

    /** Yayında tavsiyesi olan yerin işareti: küçük konuşma balonu */
    function drawBubble(x, y, radius) {
        context.save();
        context.beginPath();
        context.roundRect(x - radius, y - radius * 0.9, radius * 2, radius * 1.45, radius * 0.45);
        context.moveTo(x - radius * 0.55, y + radius * 0.4);
        context.lineTo(x - radius * 0.55, y + radius * 1.1);
        context.lineTo(x + radius * 0.25, y + radius * 0.4);
        context.closePath();
        context.lineJoin = 'round';
        context.stroke();
        context.fillStyle = '#5f8ae0';
        context.fill();
        context.restore();
    }

    function drawLabels(globe, pixelsPerDegree, shownRegions) {
        const { zoom } = view;
        const scale = layout.fit * zoom; // ekran pikseli / harita birimi
        context.textAlign = 'center';
        context.textBaseline = 'middle';

        /** Yazılan adların kutularını döndürür; `avoid` içindekilere değen ad yazılmaz. */
        const write = (labels, fontSize, avoid = []) => {
            const boxes = [];
            context.font = `600 ${fontSize}px ${fontFamily}`;
            context.lineWidth = fontSize * 0.25;
            context.strokeStyle = colors.halo;
            context.fillStyle = colors.ink;
            for (const { vector, text, offset, width, star, advice } of labels) {
                const [px, py, depth] = globe.project(vector);
                if (depth < 0.3 || px < -60 || py < -20 || px > size.width + 60 || py > size.height + 20) continue;
                const box = { x: px, y: py + offset, w: (width * fontSize) / 2, h: fontSize / 2 };
                if (avoid.some(({ x, y, w, h }) => Math.abs(x - box.x) < w + box.w && Math.abs(y - box.y) < h + box.h)) continue;
                boxes.push(box);
                const alpha = clamp((depth - 0.3) / 0.2); // kenara yaklaşan ad solar
                context.globalAlpha = 0.8 * alpha;
                const textX = px - ((star + advice) * MARK * fontSize) / 2;
                context.strokeText(text, textX, py + offset);
                context.globalAlpha = alpha;
                context.fillText(text, textX, py + offset);
                const markX = px + (width * fontSize) / 2 - fontSize * 0.42;
                if (advice) drawBubble(markX, py + offset, fontSize * 0.4);
                if (star) drawStar(markX - (advice ? MARK * fontSize : 0), py + offset - fontSize * 0.04, fontSize * 0.52);
            }
            context.globalAlpha = 1;
            return boxes;
        };

        const full = !compact.matches && scale >= LABEL_SCALE; // daha küçükken yalnızca sığan adlar yazılır
        const showProvinces = zoom >= provinceZoom();
        const countrySize = clamp(8 * (pixelsPerDegree / 3) ** 0.2, 8, 13);
        // İller seçilebilecek kadar yakındayken "Türkiye" yazısı onların üstünü örtmesin.
        const opened = new Set(shownRegions.filter(({ alpha }) => alpha >= 0.5).map(({ code }) => code));
        const countryBoxes = write(countryLabels.place(pixelsPerDegree, countrySize)
            .filter(({ plate }) => (plate === 'TR' ? !showProvinces : !opened.has(plate))), countrySize);
        const regionSize = clamp(7.5 * Math.sqrt(pixelsPerDegree / 23), 7.5, 13);
        shownRegions.forEach(({ code, labels }) => { if (opened.has(code)) write(labels.place(pixelsPerDegree, regionSize), regionSize, countryBoxes); });
        if (showProvinces) {
            const fontSize = compact.matches ? Math.min(14, 8 * zoom ** 0.65) : clamp(7.5 * scale, 8, 14);
            write(provinceLabels.place(pixelsPerDegree, fontSize, full), fontSize);
        }
    }

    function report() {
        const state = {
            away: Math.abs(view.zoom - 1) > 0.01 || Math.abs(wrap(view.lon - homeLon)) > 0.3 || Math.abs(view.lat - homeLat) > 0.3,
            farthest: view.zoom <= layout.minZoom * 1.001,
            near: Math.log(view.zoom / layout.minZoom) / Math.log(1 / layout.minZoom) > 0.5,
        };
        const key = JSON.stringify(state);
        if (key === lastReport) return;
        lastReport = key;
        onView(state);
    }

    /** Dokunulan küre bir süre yerinde kalır. */
    function rest(duration = 2500) {
        restUntil = performance.now() + duration;
        drift = null;
    }

    /** Kürenin tamamı görünürken ve kimse onunla ilgilenmiyorken yavaşça döner. */
    function canDrift(now) {
        return now >= restUntil && !motion && !selected && !focused && !pointers.size && !document.hidden
            && view.zoom <= layout.minZoom * 1.001 && canvas.getBoundingClientRect().bottom > 80
            && !reducedMotion() && !document.querySelector('dialog[open]');
    }

    function tick(now) {
        frame = 0;
        if (drift && canDrift(now)) {
            const elapsed = now - drift.last;
            if (elapsed < 28) return requestDraw(); // saniyede 30 kare yeter, pili yormaz
            drift.pace = Math.min(1, drift.pace + elapsed / 2000); // yumuşak kalkış
            view.lon = wrap(view.lon - DRIFT * drift.pace * Math.min(elapsed, 100));
            drift.last = now;
            requestDraw();
        } else if (drift) rest();
        if (motion) {
            motion.startedAt ??= now;
            const current = motion;
            const running = current.step(now - current.startedAt);
            if (!running && motion === current) {
                motion = null;
                current.done?.();
            }
        }
        draw();
        if (motion?.type !== 'intro') report();
        if (motion) requestDraw();
    }

    // ---- Hareket ----

    function fly(target, duration = 900) {
        const from = { ...view };
        const lonDistance = wrap(target.lon - from.lon);
        const zoomTo = clamp(target.zoom ?? from.zoom, layout.minZoom, MAX_ZOOM);
        wantedZoom = target.zoom ?? wantedZoom;
        const apply = (t) => {
            view.lon = wrap(from.lon + lonDistance * t);
            view.lat = from.lat + (target.lat - from.lat) * t;
        };
        if (reducedMotion()) {
            motion = null;
            apply(1);
            view.zoom = zoomTo;
            return requestDraw();
        }

        // Uzak yolculuklarda önce biraz uzaklaşır, sonra yaklaşır.
        const lift = clamp(Math.hypot(lonDistance, target.lat - from.lat) / 45, 0, 1.4) * clamp(Math.log(Math.min(from.zoom, zoomTo) / layout.minZoom));
        motion = {
            type: 'fly',
            zoomTo,
            step(elapsed) {
                const t = clamp(elapsed / duration);
                const eased = easeInOut(t);
                apply(eased);
                const end = clamp(target.zoom ?? from.zoom, layout.minZoom, MAX_ZOOM); // kart kapanınca alan değişmiş olabilir
                view.zoom = clamp(from.zoom * (end / from.zoom) ** eased * Math.exp(-lift * Math.sin(Math.PI * eased)), layout.minZoom, MAX_ZOOM);
                return t < 1;
            },
        };
        requestDraw();
    }

    /** Geniş ekranda il adları daha uzaktan da okunur. */
    function provinceZoom() {
        return compact.matches ? PROVINCE_ZOOM : Math.min(PROVINCE_ZOOM, 0.6 / layout.fit);
    }

    const flyHome = () => fly({ lon: homeLon, lat: homeLat, zoom: 1 });

    function turn(dx, dy) {
        const radius = layout.radius * view.zoom * RADIANS;
        view.lon = wrap(view.lon - dx / (radius * Math.max(0.35, Math.cos(view.lat * RADIANS))));
        view.lat = clamp(view.lat + dy / radius, -MAX_LATITUDE, MAX_LATITUDE);
    }

    /** İşaretçinin altındaki yer yakınlaştıktan sonra da aynı noktada kalır. */
    function zoomAt(x, y, factor) {
        wantedZoom = null;
        const before = projection().invert(x, y);
        view.zoom = clamp(view.zoom * factor, layout.minZoom, MAX_ZOOM);
        const after = before && projection().invert(x, y);
        if (after) {
            view.lon = wrap(view.lon + clamp(wrap(before[0] - after[0]), -20, 20));
            view.lat = clamp(view.lat + before[1] - after[1], -MAX_LATITUDE, MAX_LATITUDE);
        }
        requestDraw();
    }

    /** Parmak kalkınca küre kısa süre dönmeye devam eder. */
    function spin(vx, vy) {
        if (reducedMotion() || Math.hypot(vx, vy) < 0.08) return;
        let last = 0;
        motion = {
            type: 'spin',
            step(elapsed) {
                const delta = elapsed - last;
                last = elapsed;
                turn(vx * delta, vy * delta);
                const friction = Math.exp(-delta / 220);
                vx *= friction;
                vy *= friction;
                return Math.hypot(vx, vy) > 0.02;
            },
        };
        requestDraw();
    }

    // ---- Tıklama ----

    /** @param tolerance px: parmakla dokununca küçük yerleri kaçırmamak için */
    function placeAt(x, y, tolerance = 0) {
        const globe = projection();
        const r = dotRadius() + (view.zoom > 0.4 ? tolerance : tolerance / 3) + 1;
        let nearest = null;
        for (const { plate, dot } of dots) {
            const [px, py, depth] = globe.project(dot);
            const distance = Math.hypot(px - x, py - y);
            if (depth > 0 && distance <= r && distance < (nearest?.distance ?? Infinity)) nearest = { plate, distance };
        }
        if (nearest) return nearest.plate;

        const steps = tolerance ? [[0, 0], [5, 0], [-5, 0], [0, 5], [0, -5]] : [[0, 0]];
        for (const [dx, dy] of steps) {
            const point = globe.invert(x + dx, y + dy);
            if (!point) continue;
            const inside = ({ shapes }) => contains(shapes, ...point);
            const province = provinces.find(inside);
            if (province) return view.zoom < provinceZoom() ? 'TR' : province.plate;
            if (view.zoom < provinceZoom() && inside(turkey)) return 'TR';
            for (const set of regions.values()) {
                const region = regionDetail(set) >= 0.5 && set.list.find(inside);
                if (region) return region.plate;
            }
            const country = countries.find(inside);
            if (country) return country.plate;
        }
        return null;
    }

    function hover(plate, x, y) {
        if (plate !== hovered) {
            hovered = plate;
            canvas.style.cursor = plate ? 'pointer' : '';
            requestDraw();
        }
        onHover(plate, x, y);
    }

    // Düz tekerlek sayfayı kaydırır; Ctrl ile veya dokunmatik yüzeyde iki parmakla küre yakınlaşır.
    canvas.addEventListener('wheel', (event) => {
        if (!event.ctrlKey && !event.metaKey) return;
        event.preventDefault();
        motion = null;
        const delta = event.deltaMode === 1 ? event.deltaY * 16 : event.deltaY;
        zoomAt(...local(event.clientX, event.clientY), Math.exp(-delta * (Math.abs(delta) < 40 ? 0.01 : 0.0022)));
    }, { passive: false });

    canvas.addEventListener('pointerdown', (event) => {
        if (event.pointerType === 'mouse' && event.button !== 0) return;
        if (!pointers.size) moved = false;
        if (motion) {
            moved = motion.type === 'spin'; // dönen küreyi durduran dokunuş seçim yapmasın
            motion = null;
        }
        pointers.set(event.pointerId, {
            x: event.clientX, y: event.clientY, startX: event.clientX, startY: event.clientY, vx: 0, vy: 0, time: event.timeStamp,
        });
    });

    window.addEventListener('pointermove', (event) => {
        const pointer = pointers.get(event.pointerId);
        if (!pointer) return;

        moved ||= pointers.size > 1
            || Math.hypot(event.clientX - pointer.startX, event.clientY - pointer.startY) > DRAG_THRESHOLD;
        if (!moved) return;

        const summary = () => {
            const [a, b] = [...pointers.values()];
            return b
                ? { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2, distance: Math.hypot(a.x - b.x, a.y - b.y) || 1 }
                : { x: a.x, y: a.y, distance: 1 };
        };
        const before = summary();
        const elapsed = Math.max(1, event.timeStamp - pointer.time);
        pointer.vx = pointer.vx * 0.6 + ((event.clientX - pointer.x) / elapsed) * 0.4;
        pointer.vy = pointer.vy * 0.6 + ((event.clientY - pointer.y) / elapsed) * 0.4;
        Object.assign(pointer, { x: event.clientX, y: event.clientY, time: event.timeStamp });
        const after = summary();

        if (hovered) hover(null);
        canvas.style.cursor = 'grabbing';
        turn(after.x - before.x, after.y - before.y);
        if (pointers.size > 1) zoomAt(...local(after.x, after.y), after.distance / before.distance);
        requestDraw();
    });

    const release = (event) => {
        const pointer = pointers.get(event.pointerId);
        if (!pointer) return;
        pointers.delete(event.pointerId);
        rest();
        if (pointers.size) return;
        canvas.style.cursor = '';
        const resting = event.timeStamp - pointer.time > 80; // parmak durup öyle kalktı

        if (event.type !== 'pointerup') return;
        if (moved) {
            if (!resting) spin(clamp(pointer.vx, -1.2, 1.2), clamp(pointer.vy, -1.2, 1.2) * 0.6);
            return;
        }
        const plate = event.target === canvas ? placeAt(...local(event.clientX, event.clientY), event.pointerType === 'mouse' ? 0 : 7) : null;
        pick = { plate };
    };
    // Seçim "click" ile yapılır: panel daha parmak kalkarken açılırsa aynı dokunuş paneli kapatır.
    let pick = null;
    canvas.addEventListener('click', () => {
        const tap = pick;
        pick = null;
        if (tap) onTap(tap.plate); // boş yerde null, uzaktan Türkiye'de 'TR'
    });
    window.addEventListener('pointerup', release);
    window.addEventListener('pointercancel', release);

    canvas.addEventListener('pointermove', (event) => {
        if (event.pointerType !== 'mouse' || pointers.size) return;
        mouse = [event.clientX, event.clientY];
        hover(placeAt(...local(...mouse)), ...mouse);
    });
    canvas.addEventListener('pointerleave', () => {
        mouse = null;
        hover(null);
    });

    // ---- Yaşam döngüsü ----

    setInterval(() => {
        const now = performance.now();
        if (motion || selected) rest();
        if (drift || !canDrift(now)) return;
        drift = { last: now, pace: 0 };
        requestDraw();
    }, 400);
    // Küre duran farenin altından geçerken yazan ad da değişir.
    setInterval(() => { if (drift && mouse) hover(placeAt(...local(...mouse)), ...mouse); }, 150);

    const sizes = new ResizeObserver(measure);
    sizes.observe(stage);
    sizes.observe(canvas);
    window.addEventListener('resize', measure);
    new MutationObserver(() => {
        colors = readColors(canvas);
        requestDraw();
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    // Genişlikler yazı tipi yüklenince değişir.
    document.fonts.ready.then(() => {
        provinceLabels.measure();
        countryLabels.measure();
        regions.forEach(({ labels }) => labels.measure());
        requestDraw();
    });
    measure();
    rest();

    return {
        zoomBy(factor) {
            fly({ lon: view.lon, lat: view.lat, zoom: (motion?.zoomTo ?? view.zoom) * factor }, 350); // art arda basışlar birikir
        },
        home: flyHome,
        /** Kürenin tamamı görünene kadar uzaklaşır; bakılan taraf önde kalır. */
        overview: () => fly({ lon: view.lon, lat: homeLat, zoom: 0 }),
        paint(plate, color) {
            if (color) fills.set(plate, color);
            else fills.delete(plate);
            requestDraw();
        },
        setMarks(starred, withAdvice) {
            stars = new Set(starred);
            advised = new Set(withAdvice);
            [provinceLabels, countryLabels, ...[...regions.values()].map(({ labels }) => labels)].forEach((labels) => labels.setMarks(stars, advised));
            requestDraw();
        },
        select(plate) {
            selected = plate;
            requestDraw();
        },

        /** Ülkeye her zaman yakınlaşır; il ve bölge rahat görünüyorsa olduğu gibi bırakır. */
        async reveal(plate) {
            if (plate === 'TR') {
                flyHome();
                return;
            }

            const code = plate.slice(0, 2);
            if (!places.has(plate) || fills.has(plate)) {
                await loadRegions(code);
                if (selected && selected !== plate) return; // beklerken başka yer seçildi
            }
            if (!places.has(plate)) return;

            const { province, region, shapes, label: [lon, lat] } = places.get(plate);
            const [x, y, depth] = projection().project(toVector(lon, lat));
            const rect = stageBox();
            const inside = depth > 0 && x > rect.left && x < rect.right && y > rect.top && y < rect.bottom;
            const set = regions.get(region ?? code);
            if (region && inside && regionDetail(set) >= 0.5) return;
            if (province) {
                if (view.zoom < provinceZoom() || (view.zoom <= 1 && !inside)) flyHome();
                else if (!inside) fly({ lon, lat });
                return;
            }

            const largest = shapes.reduce((best, shape) => (shape.radius > (best?.radius ?? 0) ? shape : best), null);
            const extent = Math.max(largest?.radius ?? 0, 0.02);
            const room = Math.min(stage.clientWidth, stage.clientHeight) / 2;
            const fitted = (0.6 * room) / (extent * layout.radius); // çevresi de görünecek kadar yakın
            let zoom = region ? Math.max(view.zoom, fitted) : fitted;
            if (set && (region || fills.has(plate))) {
                // Bölgeler seçilebilecek kadar yaklaş, ama ülke ekrandan taşmasın.
                const readable = REGION_SIZE[1] / (set.size * layout.radius);
                zoom = Math.max(zoom, region ? readable : Math.min(readable, (1.05 * room) / (extent * layout.radius)));
            }
            fly({ lon, lat: clamp(lat, -MAX_LATITUDE, MAX_LATITUDE), zoom: Math.min(zoom, region ? 6 : 4) });
        },

        /**
         * Paylaşım resminde kullanılacak yer şekli. Ülkede bölge çizgileri ve gidilen bölgeler de gelir.
         * @returns {{ body: Path2D, parts: { plate: string, path: Path2D, color: string }[], lines: ?Path2D, project: (lon, lat) => [x, y], count: number }}
         */
        async silhouette(plate, box) {
            if (plate !== 'TR' && !/^\d/.test(plate)) await loadRegions(plate.slice(0, 2));
            const place = places.get(plate);
            if (!place) throw new Error('Yerin şekli yüklenemedi.');
            if (!place.shapes.length) { // çok küçük ada ülkeleri haritada noktadır
                const body = new Path2D();
                body.arc(box.x + box.width / 2, box.y + box.height / 2, box.height * 0.3, 0, Math.PI * 2);
                return { body, parts: [], lines: null, count: 0, project: () => [box.x + box.width / 2, box.y + box.height / 2] };
            }

            const inner = plate === 'TR' ? provinces : regions.get(plate)?.list ?? [];
            const main = mainShapes(place.shapes);
            const globe = fitProjection(main, box);
            const kept = inner.filter(({ shapes }) => shapes.some(({ center }) => {
                const [x, y, depth] = globe.project(center);
                return depth > 0 && x > box.x - 40 && x < box.x + box.width + 40 && y > box.y - 40 && y < box.y + box.height + 40;
            }));
            return {
                body: tracePath(globe, main),
                parts: kept.filter((part) => fills.has(part.plate)).map((part) => ({ plate: part.plate, path: tracePath(globe, part.shapes), color: fills.get(part.plate) })),
                lines: kept.length > 1 ? tracePath(globe, kept.flatMap(({ shapes }) => shapes), 'traceLine') : null,
                project: (lon, lat) => globe.project(toVector(lon, lat)).slice(0, 2),
                count: inner.length,
            };
        },

        /** Düz haritaya çizmek için tüm ülkeler ve işaretlilerin rengi */
        geography: () => ({
            lands: [turkey, ...countries].map(({ plate, shapes }) => ({ plate, shapes, color: fills.get(plate) })),
            territories: territories.shapes,
        }),

        /** Yerin adının yazıldığı [boylam, enlem]; bölgeyse önce ülkesi yüklenir. */
        async locate(plate) {
            if (plate.includes('-')) await loadRegions(plate.slice(0, 2));
            return places.get(plate)?.label;
        },

        /** Klavyeyle gezinirken yeri vurgular; ekrandaki konumunu döndürür. */
        highlight(plate) {
            hovered = plate;
            focused = !!plate;
            requestDraw();
            if (!places.has(plate)) return null;
            const [x, y] = projection().project(toVector(...places.get(plate).label));
            const { left, top } = canvas.getBoundingClientRect();
            return [x + left, y + top];
        },

        /** Açılış: küre dönerek gelir, tamamı görünürken Türkiye önde durur. Dokunmak veya tuşa basmak atlar. */
        intro(onDone) {
            const DURATION = 2800;
            const controller = new AbortController();
            const finish = () => {
                controller.abort();
                if (motion?.type === 'intro') motion = null;
                Object.assign(view, { lon: homeLon, lat: homeLat, zoom: layout.minZoom });
                opacity = 1;
                rest(1200);
                requestDraw();
                onDone();
            };
            ['pointerdown', 'keydown'].forEach((type) => window.addEventListener(type, finish, { signal: controller.signal }));

            motion = {
                type: 'intro',
                step(elapsed) {
                    opacity = easeOut(clamp(elapsed / 600));
                    const turned = 1 - easeOut(clamp(elapsed / DURATION));
                    view.lon = wrap(homeLon - 230 * turned);
                    view.lat = homeLat - 24 * turned;
                    view.zoom = layout.minZoom * (1 - 0.25 * turned);
                    return elapsed < DURATION;
                },
                done: finish,
            };
            requestDraw();
        },
    };
}
