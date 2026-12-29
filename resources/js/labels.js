const SHORT = { Afyonkarahisar: 'Afyon', Kahramanmaraş: 'K.Maraş', Gaziantep: 'G.Antep', Şanlıurfa: 'Ş.Urfa' };
const FIRST = ['İstanbul', 'Ankara', 'İzmir', 'Antalya', 'Bursa', 'Trabzon', 'Van'];
const SHIFTS = [0, -0.4, 0.4, -0.8, 0.8]; // dikey kaydırma denemeleri (yazı boyu cinsinden); fazlası adı komşu ile taşır
export const MARK = 1.05; // yıldızın veya tavsiye balonunun adın yanında kapladığı yer (yazı boyu cinsinden)
const DOT_LABEL_SCALE = 14; // ekran pikseli / derece: nokta ülkelerin adı bundan yakında çıkar

/**
 * Adları birbirine değmeyecek şekilde seçer; yer bulamayanlar yakınlaştıkça açılır. Yerleşim
 * küre döndükçe değil yalnızca ölçek değişince hesaplanır, böylece adlar kayarken yanıp sönmez.
 *
 * @param places [{ plate, name, short?, lon, lat, span?, dot? }]; span: adın sığması gereken genişlik (derece),
 *   slack: bu genişliği ne kadar aşabileceği
 */
export function createLabels(places, fontFamily) {
    const context = document.createElement('canvas').getContext('2d');
    const labels = places.map((place) => ({ ...place, short: place.short ?? SHORT[place.name] ?? place.name }));
    let stars = new Set();
    let advised = new Set();
    let lastKey = null;
    let placed = [];

    function measure() {
        context.font = `600 100px ${fontFamily}`;
        labels.forEach((label) => {
            label.star = stars.has(label.plate);
            label.advice = advised.has(label.plate);
            const extra = label.star * MARK;
            label.width = context.measureText(label.short).width / 100 + extra;
            label.fullWidth = context.measureText(label.name).width / 100 + extra + label.advice * MARK;
        });
        const rank = ({ name }) => (FIRST.includes(name) ? FIRST.indexOf(name) - FIRST.length : 0);
        labels.sort((a, b) => (b.span ?? 0) - (a.span ?? 0) || b.star - a.star || rank(a) - rank(b) || a.width - b.width);
        lastKey = null;
    }

    measure();

    return {
        measure,

        /** Adının yanında yıldız ve tavsiye balonu duracak yerler */
        setMarks(starred, withAdvice) {
            stars = starred;
            advised = withAdvice;
            measure();
        },

        /** @param scale ekran pikseli / derece  @param size yazı boyu (px)  @param full kısaltma ve eleme yapma */
        place(scale, size, full = false) {
            const key = `${scale.toFixed(3)}/${full}`;
            if (key === lastKey) return placed;
            lastKey = key;

            const taken = [];
            placed = [];
            for (const label of labels) {
                if (full) {
                    placed.push({ ...label, text: label.name, offset: 0 });
                    continue;
                }

                const { width, span, slack = 1.15, dot, lon, lat } = label;
                const across = scale * Math.cos((lat * Math.PI) / 180);
                if (dot ? scale < DOT_LABEL_SCALE : span !== undefined && width * size > span * across * slack) continue;

                const halfWidth = (width * size) / 2 + 1;
                const halfHeight = size * 0.5;
                const x = lon * across;
                const y = -lat * scale + (dot ? size * 1.1 : 0);
                const shift = SHIFTS.find((step) => taken.every((box) => Math.abs(box.x - x) >= box.w + halfWidth
                    || Math.abs(box.y - y - step * size) >= box.h + halfHeight));
                if (shift === undefined) continue;

                placed.push({ ...label, advice: false, text: label.short, offset: shift * size + (dot ? size * 1.1 : 0) });
                taken.push({ x, y: y + shift * size, w: halfWidth, h: halfHeight });
            }

            // Balon adları etkilemez: hepsi yerleştikten sonra, yalnızca yanında yer olanlara eklenir.
            placed.forEach((label, i) => {
                if (full || !advised.has(label.plate)) return;
                const box = taken[i];
                const w = box.w + (MARK * size) / 2;
                if (taken.some((other) => other !== box && Math.abs(other.x - box.x) < other.w + w && Math.abs(other.y - box.y) < other.h + box.h)) return;
                box.w = w;
                label.advice = true;
                label.width += MARK;
            });
            return placed;
        },
    };
}
