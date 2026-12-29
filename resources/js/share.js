import qrcode from 'qrcode-generator';

/** Paylaşılan resim: gezi defteri sayfası gibi 1080 x 1920 (telefon hikâyesi boyu) bir PNG. */
const WIDTH = 1080;
const HEIGHT = 1920;
const MIDDLE = WIDTH / 2;
const PAPER = '#faf5e8';
const CARD = '#fffcf3';
const EDGE = '#e0c27a';
const NAVY = '#161b29';
const TEXT = '#161b29';
const GOLD = '#96690f';
const SEPIA = '#8f6a22';
const SAND = '#f2e5c3';
const RADIANS = Math.PI / 180;

const SANS = 'Figtree';
const SERIF = 'Young Serif';

/** Her resimde aynı kalan, ama düzenli görünmeyen sayılar */
function random(seed) {
    let state = seed;
    return () => {
        state = (state * 16807) % 2147483647;
        return state / 2147483647;
    };
}

/** Ülkeleri düz haritaya açan "Natural Earth" izdüşümü; [-1, 1] dışına taşabilir. */
function flatten(lon, lat) {
    const lambda = (lon - 11) * RADIANS;
    const phi = lat * RADIANS;
    const p2 = phi * phi;
    const p4 = p2 * p2;
    return [
        lambda * (0.8707 - 0.131979 * p2 + p4 * (-0.013791 + p4 * (0.003971 * p2 - 0.001529 * p4))),
        -phi * (1.007226 + p2 * (0.015085 + p4 * (-0.044475 + 0.028874 * p2 - 0.005916 * p4))),
    ];
}

// ---- Çizim yardımcıları ----

function text(c, value, x, y, { size, weight = 400, family = SANS, color = TEXT, align = 'center', max = Infinity }) {
    c.font = `${weight} ${size}px "${family}"`;
    const width = c.measureText(value).width;
    if (width > max) c.font = `${weight} ${(size * max) / width}px "${family}"`;
    c.fillStyle = color;
    c.textAlign = align;
    c.textBaseline = 'middle';
    c.fillText(value, x, y);
    return Math.min(width, max);
}

function box(c, x, y, width, height, radius, { fill = CARD, edge = EDGE, shadow = true } = {}) {
    c.save();
    if (shadow) Object.assign(c, { shadowColor: 'rgb(110 80 40 / 0.22)', shadowBlur: 14, shadowOffsetY: 6 });
    c.beginPath();
    c.roundRect(x, y, width, height, radius);
    c.fillStyle = fill;
    c.fill();
    c.restore();
    if (!edge) return;
    c.strokeStyle = edge;
    c.lineWidth = 2.5;
    c.stroke();
}

const PIN = new Path2D('M12 23s7.5-7.6 7.5-13.2a7.5 7.5 0 1 0-15 0C4.5 15.4 12 23 12 23Z');

function pin(c, x, y, size, color) {
    const scale = size / 24;
    c.save();
    c.translate(x - 12 * scale, y - 23 * scale);
    c.scale(scale, scale);
    c.shadowColor = 'rgb(60 40 20 / 0.35)';
    c.shadowBlur = 5;
    c.shadowOffsetY = 2;
    c.fillStyle = color;
    c.fill(PIN);
    c.shadowColor = 'transparent';
    c.strokeStyle = NAVY;
    c.lineWidth = 1.1;
    c.stroke(PIN);
    c.beginPath();
    c.arc(12, 9.6, 2.9, 0, Math.PI * 2);
    c.fillStyle = '#fff';
    c.fill();
    c.stroke();
    c.restore();
}

/** 24 birimlik çizimler: [yol, dolgu] */
const ICONS = {
    globe: [
        ['M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Z', '#b3caff'],
        ['M4.2 6.2c2-.6 3.6-.4 5 .4 1.2.8.6 2.2-.6 2.8s-1.4 1.8-2.6 2-2.4-.6-3.9-.8c.2-1.7 1-3.2 2.1-4.4Z', '#8fb487'],
        ['M13 3.2c1.8-.2 4.8 1.2 6.3 3.4-.8 1.2-2.7.8-3.7 1.6s-2.5.2-2.8-1.2.8-2.2.2-3.8Z', '#8fb487'],
        ['M13.5 12.2c1.7-1 4.4-.6 5.4.6s-.4 3.2-1.4 4.2-1.6 2.7-2.8 2.5-1-2.2-1.4-3.5-1.2-2.9.2-3.8Z', '#8fb487'],
    ],
    note: [
        ['M6 3h12a1.5 1.5 0 0 1 1.5 1.5v15A1.5 1.5 0 0 1 18 21H6a1.5 1.5 0 0 1-1.5-1.5v-15A1.5 1.5 0 0 1 6 3Z', '#fffcf3'],
        ['M6 3h2.5v18H6a1.5 1.5 0 0 1-1.5-1.5v-15A1.5 1.5 0 0 1 6 3Z', '#e0ae45'],
        ['M11.5 8h5M11.5 12h5M11.5 16h3', null],
    ],
    compass: [
        ['M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Z', '#f1d9a7'],
        ['m17 7-3.3 6.7-3.4-3.4Z', '#96690f'],
        ['m7 17 3.3-6.7 3.4 3.4Z', '#8eaef4'],
    ],
    date: [
        ['M4 5h16a1.5 1.5 0 0 1 1.5 1.5v13A1.5 1.5 0 0 1 20 21H4a1.5 1.5 0 0 1-1.5-1.5v-13A1.5 1.5 0 0 1 4 5Z', '#fffcf3'],
        ['M4 5h16a1.5 1.5 0 0 1 1.5 1.5V10h-19V6.5A1.5 1.5 0 0 1 4 5Z', '#e0ae45'],
        ['M7.5 2.5v4M16.5 2.5v4M8 15.5l2.7 2.7 5.3-5.2', null],
    ],
};

function icon(c, name, x, y, size) {
    if (name === 'pin') return pin(c, x, y + size / 2, size, '#e0ae45');
    c.save();
    c.translate(x - size / 2, y - size / 2);
    c.scale(size / 24, size / 24);
    c.lineWidth = 1.2;
    c.strokeStyle = NAVY;
    for (const [data, fill] of ICONS[name]) {
        const path = new Path2D(data);
        if (fill) {
            c.fillStyle = fill;
            c.fill(path);
        }
        c.stroke(path);
    }
    c.restore();
}

/** Suluboya gibi lekeli kum rengi; yalnızca verilen şeklin içine sürülür. */
function watercolor(c, path, area) {
    c.save();
    c.fillStyle = SAND;
    c.fill(path);
    c.clip(path);
    const next = random(7);
    const tones = ['242 222 170', '248 234 196', '236 214 160', '252 244 222', '230 206 150'];
    for (let i = 0; i < 46; i++) {
        const x = area.x + next() * area.width;
        const y = area.y + next() * area.height;
        const radius = 60 + next() * 130;
        const stain = c.createRadialGradient(x, y, 0, x, y, radius);
        const tone = tones[Math.floor(next() * tones.length)];
        stain.addColorStop(0, `rgb(${tone} / 0.42)`);
        stain.addColorStop(0.75, `rgb(${tone} / 0.26)`);
        stain.addColorStop(1, `rgb(${tone} / 0)`);
        c.fillStyle = stain;
        c.fillRect(x - radius, y - radius, radius * 2, radius * 2);
    }
    c.restore();
}

function tint(c, path, color) {
    c.save();
    c.globalAlpha = 0.82;
    c.fillStyle = color;
    c.fill(path);
    c.restore();
}

function outline(c, path, width) {
    c.strokeStyle = '#8a6726';
    c.lineWidth = width;
    c.lineJoin = 'round';
    c.stroke(path);
}

function compassRose(c, x, y, radius) {
    c.save();
    c.translate(x, y);
    c.strokeStyle = SEPIA;
    c.lineWidth = 2;
    for (const r of [0.72, 0.62]) {
        c.beginPath();
        c.arc(0, 0, radius * r, 0, Math.PI * 2);
        c.stroke();
    }
    for (let i = 0; i < 8; i++) {
        c.save();
        c.rotate((i * Math.PI) / 4);
        const length = radius * (i % 2 ? 0.55 : 0.98);
        const half = radius * 0.13;
        c.beginPath();
        c.moveTo(0, -length);
        c.lineTo(half, -half);
        c.lineTo(0, 0);
        c.closePath();
        c.fillStyle = SEPIA;
        c.fill();
        c.beginPath();
        c.moveTo(0, -length);
        c.lineTo(-half, -half);
        c.lineTo(0, 0);
        c.closePath();
        c.fillStyle = CARD;
        c.fill();
        c.stroke();
        c.restore();
    }
    ['K', 'D', 'G', 'B'].forEach((letter, i) => {
        const angle = (i * Math.PI) / 2;
        text(c, letter, Math.sin(angle) * radius * 1.22, -Math.cos(angle) * radius * 1.22, { size: 22, weight: 600, color: SEPIA });
    });
    c.restore();
}

function stamp(c, x, y, lines) {
    c.save();
    c.translate(x, y);
    c.rotate(-0.12);
    c.font = `700 22px "${SANS}"`;
    const width = Math.max(...lines.map((line) => c.measureText(line).width)) + 42;
    const height = lines.length * 28 + 30;
    c.globalAlpha = 0.92;
    c.fillStyle = 'rgb(250 238 224 / 0.94)';
    c.strokeStyle = '#96690f';
    c.lineWidth = 4;
    c.beginPath();
    c.roundRect(-width / 2, -height / 2, width, height, 12);
    c.fill();
    c.stroke();
    c.lineWidth = 1.5;
    c.beginPath();
    c.roundRect(-width / 2 + 8, -height / 2 + 8, width - 16, height - 16, 7);
    c.stroke();
    lines.forEach((line, i) => text(c, line, 0, (i - (lines.length - 1) / 2) * 28 + 1, { size: 22, weight: 700, color: '#96690f' }));
    // Mürekkebin tutmadığı küçük boşluklar
    const next = random(31);
    c.fillStyle = 'rgb(250 238 224 / 0.8)';
    for (let i = 0; i < 90; i++) {
        c.beginPath();
        c.arc((next() - 0.5) * width, (next() - 0.5) * height, 0.6 + next() * 1.5, 0, Math.PI * 2);
        c.fill();
    }
    c.restore();
}

// ---- Harita ----

/** Dünya haritası; [boylam, enlem] -> resimdeki nokta fonksiyonunu döndürür. */
function drawWorld(c, map, area, scope) {
    const { lands, territories } = map.geography();
    const [left] = flatten(-169, 0);
    const [right] = flatten(191, 0);
    const [, north] = flatten(0, 81);
    const [, south] = flatten(0, -56);
    const scale = Math.min((area.width + 90) / (right - left), area.height / (south - north)); // boş okyanus kenardan taşabilir
    const originY = area.y + (area.height - (south - north) * scale) / 2 - north * scale;
    const project = (lon, lat) => {
        const [x, y] = flatten(lon < -169 ? lon + 360 : lon, lat);
        return [MIDDLE + x * scale, originY + y * scale];
    };

    c.strokeStyle = 'rgb(214 178 134 / 0.42)';
    c.lineWidth = 1.2;
    c.beginPath();
    for (let lon = -169; lon <= 191; lon += 30) {
        for (let lat = -60; lat <= 84; lat += 6) c[lat === -60 ? 'moveTo' : 'lineTo'](...project(lon, lat));
    }
    for (let lat = -60; lat <= 84; lat += 24) {
        c.moveTo(...project(-169, lat));
        c.lineTo(...project(191, lat));
    }
    c.stroke();

    const trace = (shapes) => {
        const path = new Path2D();
        for (const { points, bounds } of shapes) {
            if (bounds.north < -58) continue;
            const turn = (bounds.west + bounds.east) / 2 < -169 ? 360 : 0;
            let last = null;
            for (let i = 0; i < points.length; i += 2) {
                const [fx, fy] = flatten(points[i] + turn, points[i + 1]);
                const point = [MIDDLE + fx * scale, originY + fy * scale];
                if (last && i < points.length - 2 && Math.hypot(point[0] - last[0], point[1] - last[1]) < 0.8) continue;
                path[last ? 'lineTo' : 'moveTo'](...point);
                last = point;
            }
            path.closePath();
        }
        return path;
    };

    const all = new Path2D();
    all.addPath(trace(territories));
    lands.forEach((land) => all.addPath(land.path = trace(land.shapes)));
    watercolor(c, all, area);
    lands.forEach(({ plate, path, color }) => { if (color && (scope === 'world' || plate === scope)) tint(c, path, color); });
    outline(c, all, 1);
    return project;
}

/** Tek ülke; gidilen bölgeleri veya yalnızca `only` yeri boyanır. */
async function drawCountry(c, map, code, area, only) {
    const { body, parts, lines, project } = await map.silhouette(code, {
        x: area.x + 60, y: area.y + 20, width: area.width - 120, height: area.height - 50,
    });
    c.save();
    Object.assign(c, { shadowColor: 'rgb(110 80 40 / 0.35)', shadowBlur: 18, shadowOffsetY: 10 });
    c.fillStyle = SAND;
    c.fill(body);
    c.restore();
    watercolor(c, body, area);
    c.save();
    c.clip(body); // şeklin dışında bırakılan uzak bölgeler çizilmez
    parts.forEach(({ plate, path, color }) => { if (!only || plate === only) tint(c, path, color); });
    if (lines) {
        c.globalAlpha = 0.6;
        outline(c, lines, 1);
    }
    c.restore();
    outline(c, body, 2);
    return project;
}

/** Raptiyeler ve sığdığı kadar yer adı. Üst üste binen şehirlerden ilk gelen kalır; dünyada her ülke kalır, yanına sığmayan adı çizgiyle bağlanır. */
function drawPins(c, places, area, project, wide) {
    const gap = wide ? 0 : 36;
    const size = wide ? 34 : 48;
    const pins = [];
    for (const { plate, name, color, lon, lat } of places) {
        const [x, y] = project(lon, lat);
        if (x < area.x || x > area.x + area.width || y < area.y || y > area.y + area.height + 10) continue;
        if (pins.every((other) => Math.hypot(other.x - x, other.y - y) > gap)) pins.push({ plate, name, color, x, y });
    }

    c.font = `500 21px "${SANS}"`;
    const taken = pins.map(({ x, y }) => ({ x: x - size / 2.6, y: y - size, w: size / 1.3, h: size }));
    const labels = [];
    for (const { name, x, y } of pins) {
        if (labels.length >= (wide ? 40 : 8)) break;
        const w = c.measureText(name).width + 26;
        const h = 38;
        const spots = [[x + size / 2, y - size * 0.85], [x - size / 2 - w, y - size * 0.85], [x - w / 2, y + 8], [x - w / 2, y - size - h - 6]];
        if (wide) {
            for (let radius = 70; radius <= 460; radius += 26) {
                for (let i = 0; i < 16; i++) {
                    const angle = (i * Math.PI) / 8;
                    spots.push([x + Math.cos(angle) * radius - w / 2, y - size / 2 + Math.sin(angle) * radius - h / 2]);
                }
            }
        }
        const spot = spots.find(([left, top]) => left > 16 && left + w < WIDTH - 16 && top > area.y + 20 && top + h < area.y + area.height
            && taken.every((other) => left > other.x + other.w || left + w < other.x || top > other.y + other.h || top + h < other.y));
        if (!spot) continue;
        labels.push({ name, x: spot[0], y: spot[1], w, h, tie: spots.indexOf(spot) > 3 && [x, y - size * 0.6] });
        taken.push({ x: spot[0], y: spot[1], w, h });
    }

    c.strokeStyle = NAVY;
    c.lineWidth = 1.5;
    for (const { x, y, w, h, tie } of labels) {
        if (!tie) continue;
        c.beginPath();
        c.moveTo(...tie);
        c.lineTo(x + w / 2, y + h / 2);
        c.stroke();
    }
    [...pins].sort((a, b) => a.y - b.y).forEach(({ x, y, color }) => pin(c, x, y, size, color));
    for (const { name, x, y, w, h } of labels) {
        box(c, x, y, w, h, 9, { edge: null });
        text(c, name, x + w / 2, y + h / 2 + 1, { size: 21, weight: 500 });
    }
}

/** Ziyaret tarihi bilinen yerleri gidiş sırasıyla birleştirir. */
function drawRoute(c, places, project) {
    const stops = places.filter(({ date }) => date).sort((a, b) => a.date.localeCompare(b.date)).slice(-9).map(({ lon, lat }) => project(lon, lat));
    c.save();
    c.strokeStyle = '#3c5d9d';
    c.lineWidth = 2.5;
    c.setLineDash([9, 7]);
    for (let i = 1; i < stops.length; i++) {
        const [[ax, ay], [bx, by]] = [stops[i - 1], stops[i]];
        const distance = Math.hypot(bx - ax, by - ay);
        if (distance < 60) continue;
        c.beginPath();
        c.moveTo(ax, ay);
        c.quadraticCurveTo((ax + bx) / 2, (ay + by) / 2 + Math.min(80, distance * 0.22), bx, by);
        c.stroke();
    }
    c.restore();
}

function drawCode(c, url, x, y, size) {
    const code = qrcode(0, 'M');
    code.addData(url);
    code.make();
    const count = code.getModuleCount();
    const cell = size / count;
    c.fillStyle = '#111';
    for (let row = 0; row < count; row++) {
        for (let column = 0; column < count; column++) {
            if (code.isDark(row, column)) c.fillRect(x + column * cell, y + row * cell, cell + 0.4, cell + 0.4);
        }
    }
}

// ---- Sayfa ----

/**
 * @param card {
 *   scope: 'world' | ülke kodu, only?: haritada tek başına gösterilecek şehir,
 *   title, subtitle, person: ad veya null, brand, site: adres veya null, stamp: [satır],
 *   stats: [{ icon, value, label }], places: [{ plate, name, color, lon, lat, date }] (önemliden başlayarak)
 * }
 */
export async function createShareImage(map, card) {
    await Promise.all([`400 80px "${SERIF}"`, `400 30px "${SANS}"`, `500 30px "${SANS}"`, `600 30px "${SANS}"`, `700 30px "${SANS}"`]
        .map((font) => document.fonts.load(font, 'Aığİş')));

    const canvas = document.createElement('canvas');
    canvas.width = WIDTH;
    canvas.height = HEIGHT;
    const c = canvas.getContext('2d');
    c.fillStyle = PAPER;
    c.fillRect(0, 0, WIDTH, HEIGHT);

    // Marka
    let y = 48;
    c.font = `700 28px "${SANS}"`;
    const brandWidth = c.measureText(card.brand).width + 92;
    box(c, MIDDLE - brandWidth / 2, y, brandWidth, 58, 12);
    icon(c, 'globe', MIDDLE - brandWidth / 2 + 38, y + 29, 34);
    text(c, card.brand, MIDDLE - brandWidth / 2 + 66, y + 30, { size: 28, weight: 700, color: NAVY, align: 'left' });
    y += 58 + 38;

    // Kişi
    if (card.person) {
        c.font = `700 38px "${SANS}"`;
        const nameWidth = Math.min(Math.max(c.measureText(card.person).width, 170), 620);
        const width = nameWidth + 168;
        const left = MIDDLE - width / 2;
        box(c, left, y, width, 116, 18);
        c.beginPath();
        c.arc(left + 66, y + 58, 40, 0, Math.PI * 2);
        c.fillStyle = GOLD;
        c.fill();
        text(c, [...card.person.trim()][0].toLocaleUpperCase('tr'), left + 66, y + 61, { size: 44, family: SERIF, color: CARD });
        text(c, card.person, left + 126, y + 44, { size: 38, weight: 700, color: NAVY, align: 'left', max: nameWidth });
        text(c, 'Gezi haritam', left + 126, y + 82, { size: 24, align: 'left' });
        y += 116 + 36;
    }

    // Başlık
    text(c, card.title, MIDDLE, y + 48, { size: 90, family: SERIF, color: GOLD, max: WIDTH - 130 });
    text(c, card.subtitle, MIDDLE, y + 122, { size: 32, max: 580 });
    y += 172;

    // Sayılar
    const cardWidth = 216;
    const total = card.stats.length * cardWidth + (card.stats.length - 1) * 24;
    if (card.stats.length) {
        card.stats.forEach(({ icon: name, value, label }, i) => {
            const left = MIDDLE - total / 2 + i * (cardWidth + 24);
            box(c, left, y, cardWidth, 166, 16);
            icon(c, name, left + cardWidth / 2, y + 40, 44);
            text(c, String(value), left + cardWidth / 2, y + 96, { size: 46, weight: 700, color: NAVY, max: cardWidth - 24 });
            text(c, label, left + cardWidth / 2, y + 137, { size: 23 });
        });
    }
    let stampY = y - 30;
    if (card.stats.length) y += 166;
    if (card.stats.length > 3) { // dört kutu satırı doldurur; damga altına iner
        stampY = y + 66;
        y += 120;
    }
    y += 18;

    // Sayılarla çağrı arasında kalan yer haritanın
    const footer = HEIGHT - 232;
    const area = { x: 0, y, width: WIDTH, height: footer - 40 - y };

    // Haritada nokta olan minik ülkelerin yeri dünya üzerinde gösterilir.
    const wide = card.scope === 'world' || !map.geography().lands.find(({ plate }) => plate === card.scope).shapes.length;
    const project = wide ? drawWorld(c, map, area, card.scope) : await drawCountry(c, map, card.scope, area, card.only);
    if (wide) compassRose(c, 122, area.y + area.height - 74, 64);
    drawRoute(c, card.places, project);
    drawPins(c, card.places, area, project, wide);
    stamp(c, WIDTH - 132, stampY, card.stamp);

    // Çağrı
    const callWidth = card.site ? 610 : 700;
    const callX = card.site ? MIDDLE - 70 : MIDDLE;
    box(c, callX - callWidth / 2, footer + 28, callWidth, 100, 16);
    text(c, 'Sen de gezdiğin yerleri haritala!', callX, footer + 61, { size: 30, weight: 700, color: NAVY });
    text(c, 'İşaretle, anılarını not al.', callX, footer + 99, { size: 24 });
    if (card.site) {
        const host = new URL(card.site).host;
        text(c, host, callX, footer + 168, { size: 32, weight: 700, color: GOLD, max: callWidth });
        box(c, WIDTH - 218, footer + 6, 170, 194, 14);
        drawCode(c, card.site, WIDTH - 200, footer + 24, 134);
        text(c, 'Tara ve başla', WIDTH - 133, footer + 180, { size: 19 });
    } else {
        text(c, card.brand, callX, footer + 168, { size: 32, weight: 700, color: GOLD });
    }

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
    if (!blob) throw new Error('Resim oluşturulamadı.');
    return new File([blob], `${card.title.toLocaleLowerCase('tr')}.png`, { type: 'image/png' });
}
