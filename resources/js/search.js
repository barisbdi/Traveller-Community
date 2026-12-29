const LETTERS = { ı: 'i', ø: 'o', ł: 'l', đ: 'd', ð: 'd', ə: 'e', æ: 'ae', œ: 'oe', ß: 'ss', þ: 'th' };
const LIMIT = 20;

/** "Şanlıurfa" ve "sanliurfa" aynı aranır: küçük harf, işaretsiz. */
export const fold = (text) => text.toLocaleLowerCase('tr').normalize('NFD').replace(/\p{M}/gu, '')
    .replace(/[ıøłđðəæœßþ]/g, (letter) => LETTERS[letter]).replace(/[^\p{L}\p{N}]+/gu, ' ').trim();

/** Yazım hatası sayısı: eksik, fazla, yanlış veya yer değiştirmiş harf. Adın başını ve tamamını ayrı ölçer. */
function distance(query, name) {
    let [older, last] = [[], Array.from({ length: name.length + 1 }, (_, j) => j)];
    for (let i = 1; i <= query.length; i++) {
        const row = [i];
        for (let j = 1; j <= name.length; j++) {
            const same = query[i - 1] === name[j - 1];
            row[j] = Math.min(last[j] + 1, row[j - 1] + 1, last[j - 1] + (same ? 0 : 1));
            if (i > 1 && j > 1 && query[i - 1] === name[j - 2] && query[i - 2] === name[j - 1]) row[j] = Math.min(row[j], older[j - 2] + 1);
        }
        [older, last] = [last, row];
    }
    return { start: Math.min(...last), whole: last[name.length] };
}

/**
 * @param names kod -> ad; il, ülke ve bölgeler
 * @param aliases kod -> haritada ayrı durmayan bilinen şehirler ve kısa adlar (DE-BY -> Münih)
 */
export function createSearch(names, aliases) {
    const index = Object.entries(names).flatMap(([plate, name]) => [name, ...(aliases[plate] ?? [])].map((text, order) => ({
        plate, text, folded: fold(text), joined: fold(text).replaceAll(' ', ''), alias: order > 0,
        kind: /^\d/.test(plate) ? 0 : plate.includes('-') ? 2 : 1,
    })));

    /** Başı tutan adlar önce, sonra içindeki bir sözcüğü tutanlar; eşitlikte il, ülke, bölge. */
    const rank = ({ folded, joined }, query) => {
        if (folded === query) return 0;
        if (folded.startsWith(query) || joined.startsWith(query.replaceAll(' ', ''))) return 1; // "newyork" da bulunur
        if (folded.includes(` ${query}`)) return 2;
        return folded.includes(query) ? 3 : null;
    };

    return (text) => {
        const query = fold(text);
        if (!query) return [];

        /** Hiç sonuç yoksa en yakın yazılan adlar: "istnabul" -> İstanbul */
        const similar = () => {
            const joined = query.replaceAll(' ', '');
            if (joined.length < 4) return [];
            const allowed = joined.length < 8 ? 1 : 2;
            const seen = new Set();
            return index
                .map((entry) => ({ entry, ...distance(joined, entry.joined) }))
                .filter(({ start }) => start <= allowed)
                .sort((a, b) => Math.min(a.whole, allowed + 1) - Math.min(b.whole, allowed + 1) || a.start - b.start
                    || a.entry.kind - b.entry.kind || a.entry.text.localeCompare(b.entry.text, 'tr'))
                .filter(({ entry }) => !seen.has(entry.plate) && seen.add(entry.plate))
                .slice(0, 5)
                .map(({ entry }) => ({ plate: entry.plate, text: entry.text, alias: entry.alias, similar: true }));
        };

        const typed = text.trim().toLocaleLowerCase('tr');
        const exact = (entry) => entry.text.toLocaleLowerCase('tr').startsWith(typed); // "mün": Münih, Munastır'dan önce
        const seen = new Set();
        const found = index
            .map((entry) => ({ entry, rank: rank(entry, query) }))
            .filter((match) => match.rank !== null)
            .sort((a, b) => a.rank - b.rank || exact(b.entry) - exact(a.entry) || a.entry.kind - b.entry.kind || a.entry.text.localeCompare(b.entry.text, 'tr'))
            .filter(({ entry }) => !seen.has(entry.plate) && seen.add(entry.plate))
            .slice(0, LIMIT)
            .map(({ entry }) => ({ plate: entry.plate, text: entry.text, alias: entry.alias }));
        return found.length ? found : similar();
    };
}
