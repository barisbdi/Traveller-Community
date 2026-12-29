export const RADIANS = Math.PI / 180;
export const clamp = (value, min = 0, max = 1) => Math.min(max, Math.max(min, value));

/** Boylam/enlem (derece) -> birim küre üzerindeki nokta */
export function toVector(lon, lat) {
    const cos = Math.cos(lat * RADIANS);
    return [cos * Math.sin(lon * RADIANS), Math.sin(lat * RADIANS), cos * Math.cos(lon * RADIANS)];
}

/** planet.json halkasını (ilk nokta + farklar) derece dizisine açar. */
export function decode(ring, scale) {
    const points = new Array(ring.length);
    let lon = 0;
    let lat = 0;
    for (let i = 0; i < ring.length; i += 2) {
        let step = ring[i];
        // 180. meridyeni geçen sınır dünyayı dolaşmasın; boylam 180'i aşarak sürer.
        if (i && Math.abs(step) > 180 * scale) step -= Math.sign(step) * 360 * scale;
        points[i] = (lon += step) / scale;
        points[i + 1] = (lat += ring[i + 1]) / scale;
    }
    return points;
}

/** Noktaları kaba bir ızgaraya oturtur. Komşu sınırlar aynı noktaya oturduğu için arada boşluk kalmaz. */
function simplify(points, step) {
    const result = [];
    for (let i = 0; i < points.length; i += 2) {
        const lon = Math.round(points[i] / step) * step;
        const lat = Math.round(points[i + 1] / step) * step;
        const last = result.length;
        if (!last || result[last - 2] !== lon || result[last - 1] !== lat) result.push(lon, lat);
    }
    return result;
}

/**
 * Bir halkanın küre üzerindeki hali. Uzaktan bakarken az noktalı sürümü kullanılır.
 * @param steps uzaktan bakışta kullanılacak ızgara aralıkları (derece), kabadan inceye
 */
export function createShape(points, steps) {
    const vectors = (source) => {
        const out = [];
        for (let i = 0; i < source.length; i += 2) {
            if (i) {
                // Uzun düz sınırlar (ör. 49. paralel) kürede kavisli görünsün diye bölünür.
                const parts = Math.ceil(Math.max(Math.abs(source[i] - source[i - 2]), Math.abs(source[i + 1] - source[i - 1])) / 3);
                for (let part = 1; part < parts; part++) {
                    const t = part / parts;
                    out.push(...toVector(source[i - 2] + (source[i] - source[i - 2]) * t, source[i - 1] + (source[i + 1] - source[i - 1]) * t));
                }
            }
            out.push(...toVector(source[i], source[i + 1]));
        }
        return Float32Array.from(out);
    };

    const full = vectors(points);
    const center = [0, 0, 0];
    for (let i = 0; i < full.length; i++) center[i % 3] += full[i];
    const length = Math.hypot(...center) || 1;
    center.forEach((value, i) => { center[i] = value / length; });
    let nearest = 1;
    for (let i = 0; i < full.length; i += 3) {
        nearest = Math.min(nearest, full[i] * center[0] + full[i + 1] * center[1] + full[i + 2] * center[2]);
    }

    let west = Infinity, east = -Infinity, south = Infinity, north = -Infinity;
    for (let i = 0; i < points.length; i += 2) {
        west = Math.min(west, points[i]);
        east = Math.max(east, points[i]);
        south = Math.min(south, points[i + 1]);
        north = Math.max(north, points[i + 1]);
    }

    return {
        points,
        center,
        radius: Math.acos(clamp(nearest, -1, 1)), // merkezden en uzak noktaya açı
        bounds: { west, east, south, north },
        levels: [...steps.map((step) => {
            const coarse = simplify(points, step);
            return coarse.length >= 8 ? vectors(coarse) : null; // bu uzaklıkta görünmeyecek kadar küçük
        }), full],
    };
}

/** Nokta halkaların içinde mi? Delikler (ör. Lesotho) dışarıda sayılır. */
export function contains(shapes, longitude, lat) {
    let inside = false;
    for (const { points, bounds } of shapes) {
        // Halka 180. meridyeni aşıyorsa boylamı onun aralığına taşı.
        let lon = longitude;
        if (lon < bounds.west) lon += 360;
        else if (lon > bounds.east) lon -= 360;
        if (lon < bounds.west || lon > bounds.east || lat < bounds.south || lat > bounds.north) continue;
        for (let i = 0, j = points.length - 2; i < points.length; j = i, i += 2) {
            const yi = points[i + 1];
            const yj = points[j + 1];
            if ((yi > lat) !== (yj > lat) && lon < ((points[j] - points[i]) * (lat - yi)) / (yj - yi) + points[i]) inside = !inside;
        }
    }
    return inside;
}

/** Küreyi verilen merkeze döndürüp ekrana düşüren izdüşüm */
export function createProjection({ lon, lat, radius, x, y }) {
    const sinLon = Math.sin(lon * RADIANS);
    const cosLon = Math.cos(lon * RADIANS);
    const sinLat = Math.sin(lat * RADIANS);
    const cosLat = Math.cos(lat * RADIANS);

    return {
        radius,
        x,
        y,
        center: toVector(lon, lat),

        /** @returns [ekran x, ekran y, derinlik]; derinlik 0'dan küçükse nokta arkadadır */
        project([px, py, pz]) {
            const depth = px * sinLon + pz * cosLon;
            return [x + (px * cosLon - pz * sinLon) * radius, y - (py * cosLat - depth * sinLat) * radius, py * sinLat + depth * cosLat];
        },

        /** Ekran noktasının [boylam, enlem] karşılığı; kürenin dışındaysa null */
        invert(screenX, screenY) {
            const px = (screenX - x) / radius;
            const py = (y - screenY) / radius;
            const squared = px * px + py * py;
            if (squared >= 1) return null;
            const pz = Math.sqrt(1 - squared);
            const up = py * cosLat + pz * sinLat;
            const depth = pz * cosLat - py * sinLat;
            const longitude = Math.atan2(px * cosLon + depth * sinLon, depth * cosLon - px * sinLon) / RADIANS;
            return [longitude, Math.asin(clamp(up, -1, 1)) / RADIANS];
        },

        /** Kapalı alan: arkada kalan noktalar kürenin kenarına çekilir. */
        traceFill(path, v) {
            let front = false;
            for (let i = 0; i < v.length && !front; i += 3) {
                front = v[i + 1] * sinLat + (v[i] * sinLon + v[i + 2] * cosLon) * cosLat > 0;
            }
            if (!front) return;

            for (let i = 0; i < v.length; i += 3) {
                const depth = v[i] * sinLon + v[i + 2] * cosLon;
                let px = v[i] * cosLon - v[i + 2] * sinLon;
                let py = v[i + 1] * cosLat - depth * sinLat;
                if (v[i + 1] * sinLat + depth * cosLat <= 0) {
                    const length = Math.hypot(px, py) || 1;
                    px /= length;
                    py /= length;
                }
                if (i) path.lineTo(x + px * radius, y - py * radius);
                else path.moveTo(x + px * radius, y - py * radius);
            }
            path.closePath();
        },

        /** Çizgi: arkada kalan bölümler çizilmez. */
        traceLine(path, v) {
            let drawing = false;
            for (let i = 0; i < v.length; i += 3) {
                const depth = v[i] * sinLon + v[i + 2] * cosLon;
                // Verinin 180. meridyendeki kesiği (x = 0, z < 0) sınır değildir.
                const seam = v[i + 2] < 0 && Math.abs(v[i]) < 1e-5;
                if (seam || v[i + 1] * sinLat + depth * cosLat <= 0) {
                    drawing = false;
                    continue;
                }
                const px = x + (v[i] * cosLon - v[i + 2] * sinLon) * radius;
                const py = y - (v[i + 1] * cosLat - depth * sinLat) * radius;
                if (drawing) path.lineTo(px, py);
                else path.moveTo(px, py);
                drawing = true;
            }
        },
    };
}
