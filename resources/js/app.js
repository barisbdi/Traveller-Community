import Alpine from 'alpinejs';
import { createGlobe } from './globe';
import { request } from './http';
import { createSearch } from './search';
import { continentOf } from './continents';

const data = JSON.parse(document.getElementById('app-data').textContent);

const storage = {
    get(key) {
        try { return localStorage.getItem(`rotam.${key}`); } catch { return null; }
    },
    set(key, value) {
        try {
            localStorage.setItem(`rotam.${key}`, value);
            return true;
        } catch {
            return false; // gizli sekmede kapalı olabilir
        }
    },
};

/** Kodlar: il 34, ülke DE, ülkenin bölgesi DE-BY. */
const isCountry = (plate) => /^[A-Z]{2}$/.test(plate);
const isProvince = (plate) => /^\d/.test(plate);
const countryOf = (plate) => (plate.includes('-') ? plate.slice(0, 2) : null);
/** Listede bir üst adım: ilin veya bölgenin ülkesi */
const parentOf = (plate) => (isCountry(plate) ? null : countryOf(plate) ?? 'TR');
const EMPTY = Object.freeze({ is_visited: false, is_starred: false, color: null, visited_at: null, memories_count: 0, advice_count: 0, saved_count: 0 });
const wideScreen = matchMedia('(min-width: 48rem)');
const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

const localToday = () => new Date().toLocaleDateString('sv-SE'); // YYYY-MM-DD
const monthFormat = new Intl.DateTimeFormat('tr-TR', { month: 'long', year: 'numeric' });
const momentFormat = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const dateFormat = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'long', year: 'numeric' });

// Alpine'ın proxy'lemesine gerek olmayan nesneler.
let map = null; // küre verisi yüklenince hazır olur
let mutations = Promise.resolve();
let edits = 0; // kullanıcının yaptığı işaretleme/renk değişikliği sayısı
let placeIndex = null; // arama ilk açılınca yüklenir
let historyDepth = 0; // geçmişe eklenen adım sayısı
let shareFile = null;
const adviceTexts = {}; // gönderilmeden kapatılan tavsiyeler: yer -> metin
let shareTurn = 0; // hızlı geçişte yalnızca en son istenen resim gösterilir
let pendingMarks = 0; // sunucuya henüz ulaşmamış işaretlemeler
let visitDate = null; // yazılıp henüz kaydedilmemiş ziyaret tarihi
let traversing = false; // geçmişte kendi başlattığımız gezinme sürüyor

/** Yarım kalan anılar: "yer:anı" -> metin; yeni anıda iki noktanın sağı boştur. */
const DRAFTS = `drafts.${data.userId}`;
const readDrafts = () => {
    try { return JSON.parse(storage.get(DRAFTS)) ?? {}; } catch { return {}; }
};

/** Sıradaki tüm işaretleme istekleri bitene kadar bekler; o anki değişiklik sayısını döndürür. */
async function settled() {
    let pending;
    do {
        pending = mutations;
        await pending;
    } while (pending !== mutations); // beklerken yenisi eklenmiş olabilir
    return edits;
}

Alpine.data('rotam', () => ({
    names: data.names,
    palette: data.palette,
    states: data.states,
    mapColor: data.mapColor,
    today: localToday(),

    dark: document.documentElement.dataset.theme === 'dark',
    menuOpen: false,
    regions: {}, // yüklenen ülkeler: kod -> bölge kodları
    away: false, // Türkiye odağından uzaklaşıldı mı
    farthest: false,
    near: false, // kürenin çevresindeki uzay görünmeyecek kadar yakın
    tip: { show: false, name: '', detail: '', x: 0, y: 0 },
    toast: '',
    toastOpen: false,

    active: null, // paneli açık ilin plakası veya ülkenin kodu
    shown: '01', // panel kapanırken içeriği kaybolmasın diye son açılan il
    memories: [],
    loading: false,
    loadError: '',
    form: null,
    busy: false,
    confirmingDelete: null,
    drafts: data.authenticated ? readDrafts() : {},
    draftSafe: true, // tarayıcı taslağı saklayabildi mi
    resuming: null, // yer yüklenince açılacak taslak
    marking: false, // hızlı işaretleme: dokunulan yer hemen boyanır
    user: data.user ?? { name: '', email: '' },
    account: { section: '', saved: false, name: '', email: '', current_password: '', password: '', password_confirmation: '', errors: {}, busy: false },
    share: {
        open: false, scope: 'world', whole: true, url: '', busy: false, error: '', native: false,
    },
    placeTab: 'advice', // yer panelinde açık alan: tavsiyeler veya üyenin anıları (memories)
    placeAdvice: { items: [], loading: false, error: '' }, // yer panelindeki tavsiyeler
    visitors: null, // açık yere giden üye sayısı; yüklenene kadar null
    advice: { open: false, plate: null, mode: 'all', text: '', items: [], places: [], more: false, loading: false, busy: false, error: '', errors: {} },
    advised: data.advised.split(' ').filter(Boolean), // yayında tavsiyesi olan yerler
    newDecisions: data.newDecisions, // Tavsiyelerim'de henüz görülmemiş onay ve retler
    profile: { open: false, username: '', ready: false, tab: null, bio: null, photo: null, links: {}, edit: null, is_mine: false, is_liked: false, likes: 0, countries: [], items: [], loading: false, busy: false, error: '', copied: false },
    review: { open: false, status: 'pending', ...data.reviews, items: [], loading: false, busy: false, error: '' },
    search: { open: false, query: '', results: [], cursor: 0, ready: false, error: '' },
    listOpen: false,
    adviceZone: 'all', // ana sayfadaki tavsiye kartları: all, tr, world
    detail: { plate: null, memories: [], loading: false, error: '' }, // listede içine girilen il
    target: null, // listeden seçilen, panel yüklenince gösterilecek anı

    auth: { open: false, mode: 'login', plate: null, profile: '', name: '', username: '', suggested: '', email: '', password: '', password_confirmation: '', remember: true, sent: false, errors: {}, busy: false },

    isMember: data.authenticated,
    isCountry,
    countryOf,
    stateOf(plate) {
        const state = this.states[plate] ?? EMPTY;
        return plate === 'TR' ? { ...state, is_visited: state.is_visited || this.visitedProvinces > 0 } : state; // ili gezildiyse de gidilmiştir
    },
    /** Aynı adlı bölgeler karışmasın diye ülkesiyle birlikte */
    placeName(plate) { return countryOf(plate) ? `${this.names[plate]}, ${this.names[countryOf(plate)]}` : this.names[plate]; },
    get map() { return map; },
    get current() { return this.stateOf(this.shown); },
    get visitedProvinces() { return this.countVisited(isProvince); },
    /** Türkiye, kendisi işaretlendiyse veya en az bir ili gezildiyse sayılır. */
    get visitedCountries() { return this.countVisited(isCountry); },
    /** İller ve gidilen ülkelerdeki bölgeler; işareti kalkan ülkenin gizlenen bölgeleri sayılmaz. */
    get visitedCities() {
        return this.visitedProvinces + this.countVisited((plate) => countryOf(plate) && this.stateOf(countryOf(plate)).is_visited);
    },
    get visitedAbroad() { return this.visitedCountries - (this.stateOf('TR').is_visited ? 1 : 0); },
    get counterText() { return `${this.visitedCountries} ülke, ${this.visitedCities} şehir`; },
    get shownRegions() {
        return Object.keys(this.regions).filter((code) => this.stateOf(code).is_visited).flatMap((code) => this.regions[code]);
    },
    /** Haritada adının yanında yıldız duran yerler: yıldızlanan veya tavsiyesi kaydedilen yer ve ülkesi */
    get starredPlaces() {
        const saved = Object.keys(this.states).filter((plate) => this.states[plate].is_starred || this.states[plate].saved_count > 0);
        return [...new Set(saved.flatMap((plate) => [plate, parentOf(plate) ?? plate]))];
    },
    /** Haritada tavsiye balonu duran yerler; bölgesinde tavsiye olan ülke de işaretlenir. */
    get advisedPlaces() { return [...new Set(this.advised.flatMap((plate) => [plate, countryOf(plate) ?? plate]))]; },
    /** Hesap düğmesindeki nokta: üyenin veya yöneticinin bakması gereken bir şey var */
    get hasNews() { return this.newDecisions + this.review.pending + this.review.reported + data.unreadMessages > 0; },
    /** Gidilen, anısı veya tavsiyesi olan yerler. */
    get listedPlaces() {
        return Object.keys(this.states).filter((plate) => this.stateOf(plate).is_visited || this.states[plate].memories_count > 0 || this.states[plate].advice_count > 0);
    },
    /** Listenin açık adımı: önce ülkeler (Türkiye en üstte), ülke seçilince orada gidilen il veya bölgeler. */
    get listRows() {
        const { plate: opened } = this.detail;
        const plates = opened
            ? this.listedPlaces.filter((plate) => parentOf(plate) === opened)
            : [...new Set(this.listedPlaces.map((plate) => parentOf(plate) ?? plate))];
        return plates.sort((a, b) => (b === 'TR') - (a === 'TR') || this.names[a].localeCompare(this.names[b], 'tr'));
    },
    /** Satırın notu. Ülkede "3 şehir · 5 anı · 2 tavsiye" (ülkenin kendi kayıtları dahil), şehirde "2 anı · 1 tavsiye". */
    placeSummary(code) {
        const places = isCountry(code) ? this.listedPlaces.filter((plate) => parentOf(plate) === code) : [];
        const cities = places.filter((plate) => this.stateOf(plate).is_visited).length;
        const sum = (key) => [code, ...places].reduce((total, plate) => total + this.stateOf(plate)[key], 0);
        const [memories, advice] = [sum('memories_count'), sum('advice_count')];
        return [cities && `${cities} şehir`, memories && `${memories} anı`, advice && `${advice} tavsiye`].filter(Boolean).join(' · ');
    },
    /** En son yazılan ve şu an formda açık olmayan taslak */
    get pendingDraft() {
        const [key, draft] = Object.entries(this.drafts).sort(([, a], [, b]) => b.at - a.at)[0] ?? [];
        return key ? { key, ...draft } : null;
    },
    get notice() {
        if (this.marking) return 'marking';
        if (this.active || this.listOpen) return null;
        return this.pendingDraft ? 'draft' : null;
    },
    get draftText() { return this.form ? this.formText() : ''; },
    get saveLabel() { return this.busy ? 'Kaydediliyor…' : 'Anıyı kaydet'; },

    init() {
        history.scrollRestoration = 'manual'; // pencereler geçmişte adım tutar; kapanınca sayfa zıplamasın
        this.loadMap();

        this.$watch('counterText', () => {
            if (reducedMotion()) return;
            this.$refs.count.animate([{ scale: 1.1 }, { scale: 1 }], { duration: 450, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' });
        });
        this.$watch('dark', (value) => {
            document.documentElement.dataset.theme = value ? 'dark' : 'light';
            storage.set('theme', value ? 'dark' : 'light');
        });

        window.addEventListener('beforeunload', (event) => {
            if (this.busy || visitDate || pendingMarks || (this.isDirty() && !this.draftSafe)) event.preventDefault();
        });
        this.$watch('starredPlaces', () => map?.setMarks(this.starredPlaces, this.advisedPlaces));
        this.$watch('advisedPlaces', () => map?.setMarks(this.starredPlaces, this.advisedPlaces));
        this.$watch('draftText', () => this.saveDraft());
        try { indexedDB.deleteDatabase('rotam'); } catch { /* eski taslak fotoğrafları; kapalıysa zaten yok */ }

        const flash = storage.get('flash');
        if (flash) {
            storage.set('flash', '');
            this.notify(flash);
        }

        historyDepth = history.state?.layer ?? 0;
        window.addEventListener('popstate', (event) => this.onPopState(event));
        this.$watch('depth', () => this.syncHistory());
        this.$nextTick(() => this.syncHistory());

        if (!data.authenticated && data.authMode) this.$nextTick(() => {
            if (data.authMode === 'reset') this.auth.email = data.reset.email;
            this.openAuth(data.authMode);
        });

        // Mobilde küre, içeriği kadar yükselen il panelinin üstünde kalan alana sığar.
        const covered = new ResizeObserver(() => {
            const { drawer, hero } = this.$refs;
            const below = innerHeight - hero.offsetTop - hero.offsetHeight; // kürenin altında görünen sayfa
            document.documentElement.style.setProperty('--drawer-h', `${Math.max(0, drawer.offsetHeight - below)}px`);
        });
        covered.observe(this.$refs.drawer);
        covered.observe(this.$refs.hero);
        window.addEventListener('scroll', () => this.closeBelowSlogan(), { passive: true });

        // Girişten önce tıklanan il, giriş sonrası doğrudan açılır.
        const plate = new URLSearchParams(location.search).get('il');
        if (plate) {
            history.replaceState(history.state, '', '/');
            this.openPlace(plate);
        }

        // Paylaşılan profil bağlantısı: /@ayse
        if (data.profile) {
            history.replaceState(history.state, '', '/');
            this.$nextTick(() => this.openProfile(data.profile));
        }
    },

    // ---- Harita ----

    async loadMap() {
        const root = document.documentElement;
        const reveal = () => root.removeAttribute('data-intro');

        try {
            map = await createGlobe(this.$refs.globe, this.$refs.stage, {
                names: data.names,
                onTap: (plate) => this.onMapTap(plate),
                onHover: (plate, x, y) => this.hover(plate, x, y),
                onView: (state) => Object.assign(this, state),
                onRegions: (code, names) => {
                    Object.assign(this.names, names);
                    this.regions[code] = Object.keys(names);
                },
            });
        } catch {
            reveal();
            this.notify('Harita yüklenemedi. Bağlantını kontrol edip sayfayı yenile.');
            return;
        }

        Object.keys(this.states).filter((plate) => this.states[plate].is_visited).forEach((plate) => this.paint(plate));
        map.setMarks(this.starredPlaces, this.advisedPlaces);
        if (this.active) {
            map.select(this.active);
            map.reveal(this.active);
        }
        if ('intro' in root.dataset) map.intro(reveal);
    },

    /** Klavyeyle gezinirken yeri kürede öne getirir ve adını gösterir. */
    focusPlace(plate) {
        if (!map) return;
        map.reveal(plate);
        map.highlight(plate);
        clearTimeout(this.focusTimer);
        this.focusTimer = setTimeout(() => {
            const point = map.highlight(plate);
            if (point) this.hover(plate, point[0], point[1]);
        }, 950);
    },

    blurPlace() {
        clearTimeout(this.focusTimer);
        map?.highlight(null);
        this.hover(null);
    },

    countVisited(kind) {
        return Object.keys(this.states).filter((plate) => kind(plate) && this.stateOf(plate).is_visited).length;
    },

    get hasMemoryTab() { return this.isMember && (this.current.is_visited || this.current.memories_count > 0); },
    get showsMemories() { return !!this.form || (this.hasMemoryTab && this.placeTab === 'memories'); },
    /** Pencerede yer adının altındaki not */
    get visitorsNote() {
        if (this.visitors === null) return '\u00a0'; // yüklenince pencere zıplamasın
        const place = isCountry(this.shown) ? 'Bu ülkeye' : 'Bu şehre';
        return this.visitors ? `${place} ${this.visitors} kişi gitti` : `${place} henüz kimse gitmedi`;
    },

    colorOf(plate) {
        return this.stateOf(plate).color ?? this.mapColor;
    },

    paint(plate) {
        map?.paint(plate, this.stateOf(plate).is_visited ? this.colorOf(plate) : null);
        if (isProvince(plate)) this.paint('TR');
    },

    applyState(plate, state) {
        this.states[plate] = state;
        this.paint(plate);
    },

    /**
     * Sunucudan gelen durumu uygular. İstek yoldayken kullanıcı işaretleme veya renk
     * değiştirdiyse o alanlarda ekrandaki değer daha yenidir; yalnızca sayılar alınır.
     */
    applyServerState(plate, state, editsAtStart) {
        const { memories_count, advice_count, saved_count } = state;
        this.applyState(plate, edits === editsAtStart ? state : { ...(this.states[plate] ?? EMPTY), memories_count, advice_count, saved_count });
    },

    hover(plate, x = 0, y = 0) {
        if (!plate) {
            this.tip.show = false;
            return;
        }

        const detail = plate === 'TR' && this.visitedProvinces ? `${this.visitedProvinces} il` : this.stateOf(plate).memories_count ? `${this.stateOf(plate).memories_count} anı` : '';
        const flip = x > innerWidth - 180;
        Object.assign(this.tip, { show: true, name: this.placeName(plate), detail, x: flip ? x - 150 : x + 14, y: y > innerHeight - 80 ? y - 56 : y + 16 });
    },

    select(plate) {
        if (plate === this.active || this.busy || !this.confirmDiscard()) return;

        this.closeForm();
        this.marking = false;
        this.target = null;
        this.placeTab = 'advice';
        this.active = this.shown = plate;
        this.memories = [];
        Object.assign(this.placeAdvice, { items: [], error: '' });
        this.visitors = null;
        this.confirmingDelete = null;
        this.menuOpen = false;
        this.today = localToday();
        this.hover(null);
        map?.select(plate);
        map?.reveal(plate);
        this.showGlobe();
        this.$refs.drawerScroll.scrollTop = 0;
        this.$nextTick(() => this.$refs.drawer.focus({ preventScroll: true }));
        this.load();
    },

    /** Sayfanın altındayken yer seçilince küre yeniden görünür. */
    showGlobe() {
        window.scrollTo({ top: 0, behavior: 'instant' });
    },

    /** Mobilde panel açıkken haritaya dokunmak onu kapatır; sürükleme ve yakınlaştırma açık bırakır. */
    onMapTap(plate) {
        if (this.marking) this.markPlace(plate);
        else if (this.active && !wideScreen.matches) this.close();
        else if (plate) this.select(plate);
    },

    /** Klavyeyle kapatılınca odak yerine döner; dokunuşta dönmez, yoksa harita gezilen yerden geri uçar. */
    close(viaKeyboard = false) {
        if (!this.active || this.busy || !this.confirmDiscard()) return;

        const plate = this.active;
        this.closeForm();
        this.active = null;
        map?.select(null);
        if (viaKeyboard) document.querySelector(`[data-plate-code="${plate}"]`)?.focus({ preventScroll: true });
    },

    /** Karttaki çarpı: kart kapanır, dünya ilk açıldığı boyuta döner. */
    closeAndZoomOut(viaKeyboard = false) {
        this.close(viaKeyboard);
        if (!this.active && !viaKeyboard) map?.overview();
    },

    /** Telefonda sayfa sloganın altına inince yer paneli kapanır, yoksa alttaki bölümleri örter. Yazılan anı açık kalır. */
    closeBelowSlogan() {
        if (!this.active || this.form || wideScreen.matches || document.querySelector('dialog[open]')) return;
        const panelTop = innerHeight - this.$refs.drawer.offsetHeight;
        if (this.$refs.slogan.getBoundingClientRect().bottom < panelTop) this.closeAndZoomOut();
    },

    onEscape() {
        if (document.querySelector('dialog[open]')) return; // <dialog> kendi kapanır
        if (this.listOpen && this.detail.plate) this.backToProvinces();
        else if (this.listOpen) this.closeList(true);
        else if (this.menuOpen) this.menuOpen = false;
        else if (this.marking) this.marking = false;
        else this.close(true);
    },

    // ---- Geri tuşu ----

    /** Açık pencerelerin adım sayısı; telefonun geri tuşu her basışta birini kapatır. */
    get depth() {
        const { plate } = this.detail;
        const list = this.listOpen ? 1 + (plate ? (parentOf(plate) ? 2 : 1) : 0) : 0;
        return list + [this.auth.open, this.search.open, this.share.open, this.advice.open, this.review.open, this.profile.open, this.profile.edit, this.marking, this.menuOpen, this.active, this.form].filter(Boolean).length;
    },

    /** Geçmişteki adım sayısını açık pencerelerle eşitler; düğmeyle kapatılanlar boşa geri basışı bırakmaz. */
    syncHistory() {
        if (traversing) return;
        while (historyDepth < this.depth) history.pushState({ layer: ++historyDepth }, '');
        this.travel(this.depth);
    },

    travel(target) {
        if (historyDepth === target) return;
        traversing = true;
        history.go(target - historyDepth);
    },

    onPopState({ state }) {
        historyDepth = state?.layer ?? 0;
        if (traversing) {
            traversing = false;
            this.syncHistory(); // gezinirken yeni pencere açılmış olabilir
            return;
        }
        while (this.depth > historyDepth && this.goBack());
        this.travel(this.depth); // kaydedilmemiş anı yüzünden kapanmadıysa adım geri gelir
    },

    /** En üstteki pencereyi kapatır; kapanmadıysa false döner. */
    goBack() {
        const before = this.depth;
        if (this.auth.open) {
            this.$refs.auth.close();
            this.auth.open = false;
        } else if (this.profile.edit) { // düzenlemeden profile dönülür
            if (!this.profile.busy && !this.account.busy) this.profile.edit = null;
        } else if (this.profile.open) { // tavsiye penceresinin üstünde açılabilir
            this.$refs.profile.close();
            this.profile.open = false;
        } else if (this.share.open) {
            this.$refs.share.close();
            this.share.open = false;
        } else if (this.advice.open) {
            this.$refs.advice.close();
            this.advice.open = false;
        } else if (this.review.open) {
            this.$refs.review.close();
            this.review.open = false;
        } else if (this.search.open) this.closeSearch();
        else if (this.menuOpen) this.menuOpen = false;
        else if (this.marking) this.marking = false;
        else if (this.listOpen && this.detail.plate) this.backToProvinces();
        else if (this.listOpen) this.closeList();
        else if (this.form) { if (!this.busy) this.discardForm(); }
        else this.close();
        return this.depth < before;
    },

    // ---- Arama ----

    async openSearch() {
        Object.assign(this.search, { open: true, query: '', results: [], cursor: 0 });
        this.menuOpen = false;
        this.$refs.search.showModal(); // odak kutuya hemen gider, telefonda klavye açılır
        try {
            await this.loadPlaces();
            this.runSearch();
        } catch {
            this.search.error = 'Yer adları yüklenemedi. Bağlantını kontrol edip tekrar dene.';
        }
    },

    closeSearch() {
        this.search.open = false;
        this.$refs.search.close();
    },

    async loadPlaces() {
        if (placeIndex) return;
        this.search.error = '';
        const [{ default: regions }, { default: aliases }] = await Promise.all([
            import('../data/region-names.json'), import('../data/aliases.json'),
        ]);
        placeIndex = { regions, find: createSearch({ ...data.names, ...regions }, aliases) };
        this.search.ready = true;
    },

    runSearch() {
        this.search.results = placeIndex?.find(this.search.query) ?? [];
        this.search.cursor = 0;
    },

    moveCursor(step) {
        const { results, cursor } = this.search;
        this.search.cursor = Math.max(0, Math.min(results.length - 1, cursor + step));
        this.$nextTick(() => this.$refs.searchResults.children[this.search.cursor]?.scrollIntoView({ block: 'nearest' }));
    },

    /** Sonucun alt satırı: "İl", "Ülke" veya bölgenin ülkesi; bilinen şehirde bağlı olduğu yer de yazar. */
    placeNote({ plate, alias }) {
        const name = placeIndex.regions[plate] ?? this.names[plate];
        const kind = countryOf(plate) ? this.names[countryOf(plate)] : isCountry(plate) ? 'Ülke' : 'İl';
        return alias ? `${name} · ${kind}` : kind;
    },

    pickPlace(result) {
        if (!result) return;
        this.closeSearch();
        this.openPlace(result.plate);
    },

    /** Yeri panelde açar; henüz yüklenmemiş bir bölgeyse önce adını bulur. */
    async openPlace(plate) {
        if (!(plate in this.names) && countryOf(plate)) {
            await this.loadPlaces().catch(() => {});
            if (placeIndex?.regions[plate]) this.names[plate] = placeIndex.regions[plate];
        }
        if (plate in this.names) this.select(plate);
    },

    async load() {
        const plate = this.active;
        this.loading = true;
        this.loadError = '';
        this.loadPlaceAdvice();

        try {
            const startedAt = await settled();
            const { state, memories, visitors_count } = await request('GET', `/iller/${plate}`);
            if (this.active !== plate) return; // bu arada başka yer açıldı
            this.applyServerState(plate, state, startedAt);
            this.memories = memories;
            this.visitors = visitors_count;
            this.$nextTick(() => this.showTarget());
            this.openResumed();
        } catch (error) {
            if (this.active === plate) this.loadError = error.message;
        } finally {
            if (this.active === plate) this.loading = false;
        }
    },

    // ---- Anı listesi ----

    openList() {
        this.detail.plate = null;
        this.marking = false;
        this.listOpen = true;
        this.menuOpen = false;
        this.$nextTick(() => this.$refs.memoryList.focus({ preventScroll: true }));
    },

    closeList(returnFocus = false) {
        if (!this.listOpen) return;
        this.listOpen = false;
        if (returnFocus) this.$refs.listToggle.focus({ preventScroll: true });
    },

    async openProvinceMemories(plate) {
        this.detail = { plate, memories: [], loading: true, error: '' };
        this.$refs.listScroll.scrollTop = 0;
        this.$refs.memoryList.focus({ preventScroll: true });

        const { detail } = this;
        try {
            await settled();
            detail.memories = (await request('GET', `/iller/${plate}`)).memories;
        } catch (error) {
            detail.error = error.message;
        } finally {
            detail.loading = false;
        }
    },

    /** Anılardan şehirlere, şehirlerden ülkelere döner. */
    backToProvinces() {
        const { plate } = this.detail;
        const parent = parentOf(plate);
        if (parent) this.openProvinceMemories(parent);
        else this.detail.plate = null;
        this.$nextTick(() => this.$refs.listScroll.querySelector(`[data-list-plate="${plate}"]`)?.focus());
    },

    /** Mobilde başlığından aşağı çekilen paneli kapatır. */
    dragSheet(event, sheet, close) {
        if (event.target.closest('button') || wideScreen.matches) return;

        const start = event.clientY;
        let distance = 0;
        const controller = new AbortController();
        const on = (type, handler) => window.addEventListener(type, handler, { signal: controller.signal });
        const end = (dismissed) => {
            controller.abort();
            sheet.style.translate = '';
            sheet.style.transition = '';
            if (dismissed) close();
        };

        sheet.style.transition = 'none';
        on('pointermove', (move) => {
            distance = Math.max(0, move.clientY - start);
            sheet.style.translate = `0 ${distance}px`;
        });
        on('pointerup', () => end(distance > 80));
        on('pointercancel', () => end(false));
    },

    openMemory(plate, id) {
        this.closeList();
        const alreadyOpen = this.active === plate;
        this.select(plate);
        if (this.active !== plate) return; // kaydedilmemiş form yüzünden vazgeçildi
        this.target = id;
        this.placeTab = 'memories';
        if (alreadyOpen && !this.loading) this.$nextTick(() => this.showTarget());
    },

    /** Listeden bir yerin anı formunu açar. */
    addMemory(plate) {
        this.closeList();
        this.select(plate);
        if (this.active === plate && !this.form) this.openForm();
    },

    showTarget() {
        const element = this.target && document.getElementById(`memory-${this.target}`);
        this.target = null;
        if (!element) return;
        element.scrollIntoView({ block: 'start' });
        element.focus({ preventScroll: true });
    },

    // ---- İşaretleme ve renk ----

    toggleMarking() {
        if (this.marking) {
            this.marking = false;
            return;
        }
        this.close();
        if (this.active) return; // kaydedilmemiş anı yüzünden kapanmadı
        this.closeList();
        this.menuOpen = false;
        this.marking = true;
    },

    /** Ülkenin işaretli şehir sayısı */
    markedCities(plate) {
        return isCountry(plate) ? this.listedPlaces.filter((other) => parentOf(other) === plate && this.stateOf(other).is_visited).length : 0;
    },

    /** Hızlı işaretlemede dokunulan yer. Anısı, tavsiyesi veya şehirleri olan yerin işareti yanlış dokunuşla kalkmaz. */
    markPlace(plate) {
        if (!plate) return;
        const { is_visited: visited, memories_count: memories, advice_count: advice } = this.stateOf(plate);
        if (visited && (memories || advice || this.markedCities(plate))) {
            this.notify(`${this.names[plate]} zaten işaretli`);
            return;
        }
        this.updateProvince({ is_visited: !visited }, plate);
        this.notify(`${this.names[plate]} ${visited ? 'kaldırıldı' : 'işaretlendi'}`);
    },

    /** İl penceresindeki "gittim" düğmesi; içinde kayıt olan yerin işareti sorularak kaldırılır. */
    setVisited(input) {
        if (!this.requireMember()) {
            input.checked = false;
            return;
        }
        const plate = this.shown;
        const { memories_count: memories, advice_count: advice } = this.current;
        const cities = this.markedCities(plate);
        if (plate === 'TR' && !input.checked && cities) {
            input.checked = true;
            this.notify(`Türkiye'de ${cities} ilin işaretli. Önce illerin işaretini kaldır.`);
            return;
        }
        if (!input.checked && (memories || cities || advice)) {
            const kept = [memories && `${memories} anın`, cities && `${cities} şehir işaretin`].filter(Boolean).join(' ve ');
            const question = [
                `${this.names[plate]} işareti kaldırılsın mı?`,
                advice && `Buraya verdiğin ${advice > 1 ? `${advice} tavsiye` : 'tavsiye'} de kalıcı olarak silinecek.`,
                kept && `${kept} silinmez, ama burası haritada boş görünür.`,
            ].filter(Boolean).join('\n\n');
            if (!confirm(question)) {
                input.checked = true;
                return;
            }
        }
        this.updateProvince({ is_visited: input.checked, ...(!input.checked && advice ? { delete_advice: true } : {}) });
    },

    /**
     * Tarih elle yazılırken tarayıcı her rakamda yeni bir tarih bildirir (önce 0002, sonra 0020 yılı gibi).
     * Yalnızca tamamlanmış tarih, yazma bitince kaydedilir.
     */
    queueVisitDate(input) {
        clearTimeout(visitDate?.timer);
        visitDate = null;
        if (!input.validity.valid) return;
        visitDate = { plate: this.shown, value: input.value || null, timer: setTimeout(() => this.saveVisitDate(), 800) };
    },

    saveVisitDate() {
        if (!visitDate) return;
        const { plate, value, timer } = visitDate;
        clearTimeout(timer);
        visitDate = null;
        if (value !== this.stateOf(plate).visited_at) this.updateProvince({ visited_at: value }, plate);
    },

    /** Alandan çıkınca bekleyen tarih kaydedilir; yarım veya geçersiz tarih yerine kayıtlı olan geri gelir. */
    finishVisitDate(input) {
        this.saveVisitDate();
        if (input.validity.valid) return;
        this.notify(input.validity.rangeOverflow ? 'Ziyaret tarihi gelecekte olamaz' : 'Tarih tamamlanmadı, kaydedilmedi');
        input.value = '';
        input.value = this.current.visited_at ?? '';
    },

    /** Haritayı hemen günceller; istekleri sırayla gönderir, hata olursa geri alır. */
    updateProvince({ delete_advice, ...changes }, plate = this.shown) {
        // Aramayla açılan bölge işaretlenince ülkesi de gidilmiş olur; yoksa bölge haritada gizli kalır.
        const country = countryOf(plate);
        if (changes.is_visited && country && !this.stateOf(country).is_visited) this.updateProvince({ is_visited: true }, country);

        const previous = { ...(this.states[plate] ?? EMPTY) };
        edits++;
        this.applyState(plate, { ...previous, ...changes });
        // Ülke işaretlenince bölgeleri görünecek kadar yaklaşır.
        if (changes.is_visited && isCountry(plate) && plate === this.active) map?.reveal(plate);

        pendingMarks++;
        mutations = mutations.then(async () => {
            try {
                const { state, visitors_count } = await request('PATCH', `/iller/${plate}`, { ...changes, delete_advice });
                if (delete_advice) this.forgetAdvice(plate, state);
                if (this.shown === plate) this.visitors = visitors_count;
            } catch (error) {
                const reverted = Object.fromEntries(Object.keys(changes).map((key) => [key, previous[key]]));
                this.applyState(plate, { ...this.states[plate], ...reverted });
                this.notify(error.message);
            } finally {
                pendingMarks--;
            }
        });
    },

    /** İşareti kaldırılan yerdeki kendi tavsiyeleri sunucuda silindi; açık listelerden de çıkar. */
    forgetAdvice(plate, { advice_count, saved_count }) {
        const gone = (item) => item.is_mine && item.plate === plate;
        if (this.user.is_admin) this.review.pending -= this.placeAdvice.items.filter((item) => gone(item) && item.status === 'pending').length;
        for (const list of [this.advice, this.placeAdvice, this.profile]) list.items = list.items.filter((item) => !gone(item));
        this.setCount(plate, 'advice_count', advice_count);
        this.setCount(plate, 'saved_count', saved_count);
    },

    /** Gidilen veya gitmek istenen yeri yıldızlar; Kaydettiklerim'de ve haritada görünür. */
    togglePlaceStar(plate) {
        if (!this.requireMember()) return;
        this.updateProvince({ is_starred: !this.stateOf(plate).is_starred }, plate);
    },

    previewColor(color) {
        map?.paint(this.shown, color);
    },

    // ---- Anı formu ----

    openForm(memory = null, key = `${this.active}:${memory?.id ?? ''}`) {
        if (this.form && !this.confirmDiscard()) return;

        this.closeForm();
        this.confirmingDelete = null;
        this.placeTab = 'memories';
        this.form = {
            id: memory?.id ?? null,
            title: memory?.title ?? '',
            note: memory?.note ?? '',
            visited_at: memory?.visited_at ?? '',
            errors: {},
            draft: key,
        };
        this.form.initial = this.formText();
        this.restoreDraft();
    },

    // ---- Taslak ----

    /** Bu anı için yarım kalan bir taslak varsa forma yükler. */
    restoreDraft() {
        const { form } = this;
        const draft = this.drafts[form.draft];
        if (!draft) return;

        const { title, note, visited_at } = draft;
        Object.assign(form, { title, note, visited_at });
    },

    /** Formu her değişiklikte tarayıcıda saklar; değişiklik kalmadıysa taslağı siler. */
    saveDraft() {
        if (!this.form) return;
        const { draft: key, title, note, visited_at } = this.form;
        this.drafts = readDrafts(); // başka sekmede yazılan taslaklar kaybolmasın
        if (this.isDirty()) this.drafts[key] = { name: this.placeName(this.active), title, note, visited_at, at: Date.now() };
        else delete this.drafts[key];
        this.draftSafe = storage.set(DRAFTS, JSON.stringify(this.drafts));
    },

    dropDraft(key) {
        this.drafts = readDrafts();
        delete this.drafts[key];
        storage.set(DRAFTS, JSON.stringify(this.drafts));
    },

    async resumeDraft(key) {
        const [plate] = key.split(':');
        this.resuming = key;
        await this.openPlace(plate);
        if (this.active !== plate) this.resuming = null;
    },

    /** Düzenlenen anı bu arada silindiyse taslak yeni anı olarak açılır. */
    openResumed() {
        const key = this.resuming;
        this.resuming = null;
        if (!key || !key.startsWith(`${this.active}:`)) return;
        this.openForm(this.memories.find(({ id }) => `${this.active}:${id}` === key) ?? null, key);
    },

    /** Ortak bilgisayarda taslak kalmasın diye çıkışta silinir. */
    onLogout(event) {
        const keys = Object.keys(this.drafts);
        if (keys.length && !confirm('Yarım kalan bir anın var. Çıkış yaparsan silinir. Devam edilsin mi?')) {
            event.preventDefault();
            return;
        }
        keys.forEach((key) => this.dropDraft(key));
    },

    formText() {
        return JSON.stringify([this.form.title, this.form.note, this.form.visited_at]);
    },

    isDirty() {
        return !!this.form && this.formText() !== this.form.initial;
    },

    confirmDiscard() {
        if (!this.isDirty()) return true;
        const discarded = confirm(this.form.id
            ? 'Değişikliklerin kaydedilmedi. Yine de kapatılsın mı?'
            : 'Bu anı henüz kaydedilmedi. Yine de kapatılsın mı?');
        if (discarded) this.dropDraft(this.form.draft);
        return discarded;
    },

    discardForm() {
        if (this.confirmDiscard()) this.closeForm();
    },

    closeForm() {
        this.form = null;
    },

    async saveMemory() {
        const plate = this.active;
        const { form } = this;
        form.errors = {};
        if (!form.note.trim()) {
            form.errors.note = 'Bir not yaz.';
            return;
        }

        const body = { title: form.title || null, note: form.note, visited_at: form.visited_at || null };
        this.busy = true;
        try {
            const startedAt = await settled();
            const { memory, state } = form.id
                ? await request('PATCH', `/anilar/${form.id}`, body)
                : await request('POST', `/iller/${plate}/anilar`, body);
            this.applyServerState(plate, state, startedAt);
            this.putMemory(memory);
            this.dropDraft(form.draft);
            this.closeForm();
            this.notify('Anı kaydedildi');
        } catch (error) {
            form.errors = Object.keys(error.errors ?? {}).length ? error.errors : { form: error.message };
        } finally {
            this.busy = false;
        }
    },

    /** Listeyi sunucudaki sırayla (yeni tarih önce, tarihsizler sonda) günceller. */
    putMemory(memory) {
        this.memories = [memory, ...this.memories.filter((other) => other.id !== memory.id)]
            .sort((a, b) => (b.visited_at ?? '').localeCompare(a.visited_at ?? '') || b.id - a.id);
    },

    async deleteMemory(memory) {
        this.busy = true;
        try {
            const startedAt = await settled();
            const { state } = await request('DELETE', `/anilar/${memory.id}`);
            this.memories = this.memories.filter((other) => other.id !== memory.id);
            this.applyServerState(this.shown, state, startedAt);
            this.notify('Anı silindi');
        } catch (error) {
            this.notify(error.message);
        } finally {
            this.busy = false;
            this.confirmingDelete = null;
        }
    },

    // ---- Hesap ----

    /** Bölüm açar veya kapatır; yarım kalan yazılar öbür bölüme taşınmaz. */
    toggleAccount(section) {
        Object.assign(this.account, {
            ...this.user, section: this.account.section === section ? '' : section, saved: false,
            current_password: '', password: '', password_confirmation: '', errors: {},
        });
    },

    async submitAccount() {
        const { section, name, username, email, current_password, password, password_confirmation } = this.account;
        if (section === 'delete' && !confirm('Hesabın ve bütün anıların kalıcı olarak silinsin mi?')) return;

        this.account.busy = true;
        this.account.errors = {};
        try {
            if (section === 'profile') {
                const old = this.user.username;
                Object.assign(this.user, await request('PATCH', '/hesap', { name, username, email, current_password }));
                this.syncAuthor(old, { username: this.user.username });
                if (this.profile.username === old) this.profile.username = this.user.username;
                this.toggleAccount(section);
                this.account.saved = true;
            } else if (section === 'password') {
                await request('PUT', '/hesap/sifre', { current_password, password, password_confirmation });
                storage.set('flash', 'Şifren değişti');
                location.replace('/'); // oturum yenilendi
            } else {
                await request('DELETE', '/hesap', { current_password });
                Object.keys(this.drafts).forEach((key) => this.dropDraft(key));
                storage.set('member', '');
                storage.set('flash', 'Hesabın silindi');
                location.replace('/');
            }
        } catch (error) {
            this.account.errors = Object.keys(error.errors ?? {}).length ? error.errors : { form: error.message };
        } finally {
            this.account.busy = false;
        }
    },

    // ---- Tavsiyeler ----

    get adviceTitle() {
        const { mode } = this.advice;
        if (mode === 'all') return 'Tüm tavsiyeler';
        if (mode === 'mine') return 'Tavsiyelerim';
        if (mode === 'saved') return 'Kaydettiklerim';
        return 'Tavsiyen';
    },

    /** Tavsiye yazma (yalnızca gidilen yerde) veya yerin tavsiyelerini okuma */
    openAdvice() {
        const plate = this.shown;
        Object.assign(this.advice, {
            open: true, plate, mode: 'write', items: [], places: [], error: '', errors: {},
            text: adviceTexts[plate] ?? '',
        });
        this.$refs.advice.showModal();
    },

    /** Hesap menüsündeki "Tavsiyelerim" (mine) ve "Kaydettiklerim" (saved); herkese açık "Tüm tavsiyeler" (all) */
    openMyAdvice(mode) {
        this.menuOpen = false;
        // Yıldızı burada kaldırılan yer, geri alınabilsin diye pencere kapanana kadar listede kalır.
        const places = mode === 'saved' ? Object.keys(this.states).filter((plate) => this.states[plate].is_starred)
            .sort((a, b) => this.placeName(a).localeCompare(this.placeName(b), 'tr')) : [];
        Object.assign(this.advice, { open: true, plate: null, mode, items: [], places, more: false, error: '', errors: {} });
        this.$refs.advice.showModal();
        this.loadAdvice();
    },

    /** Gönderilmeden kapatılan metin, sayfa açık kaldıkça durur. */
    onAdviceClosed() {
        const { mode, plate, text } = this.advice;
        this.advice.open = false;
        if (mode === 'write') adviceTexts[plate] = text;
        else this.loadPlaceAdvice(); // pencerede silinen veya yıldızı değişen, panelde de güncellensin
    },

    /** Yer panelinin içindeki tavsiye listesi */
    async loadPlaceAdvice() {
        const plate = this.active;
        if (!plate) return;
        Object.assign(this.placeAdvice, { loading: true, error: '' });
        try {
            const items = await request('GET', `/iller/${plate}/tavsiyeler`);
            if (this.shown !== plate) return;
            Object.assign(this.placeAdvice, { items, loading: false });
        } catch (error) {
            if (this.shown === plate) Object.assign(this.placeAdvice, { error: error.message, loading: false });
        }
    },

    /** Hata, işlemin yapıldığı yerde görünür: pencere açıksa içinde, değilse kısa bildirim olarak. */
    adviceFailed(message) {
        if (this.profile.open) this.profile.error = message;
        else if (this.advice.open) this.advice.error = message;
        else this.notify(message);
    },

    async loadAdvice() {
        const { plate, mode } = this.advice;
        const current = () => this.advice.plate === plate && this.advice.mode === mode;
        Object.assign(this.advice, { loading: true, error: '' });
        try {
            if (mode === 'all') {
                const last = this.advice.items.at(-1)?.id;
                const { items, more } = await request('GET', `/tavsiyeler${last ? `?before=${last}` : ''}`);
                if (current()) Object.assign(this.advice, { items: [...this.advice.items, ...items], more });
                items.forEach((item) => { this.names[item.plate] ??= item.place; });
                return;
            }
            const items = await request('GET', { mine: '/tavsiyelerim', saved: '/kaydettiklerim' }[mode]);
            if (current()) this.advice.items = items;
            if (mode === 'mine' && this.newDecisions) {
                await request('PUT', '/tavsiyelerim/goruldu');
                this.newDecisions = 0;
            }
        } catch (error) {
            if (current()) this.advice.error = error.message;
        } finally {
            if (current()) this.advice.loading = false;
        }
    },

    openFromAdvice(plate) {
        this.closeReading();
        this.openPlace(plate);
    },

    /** Yerin sayılarından birini günceller; listedeki not ve haritadaki yıldız buna göre değişir. */
    setCount(plate, key, value) {
        this.applyState(plate, { ...(this.states[plate] ?? EMPTY), [key]: Math.max(0, value) });
    },

    /** Yıldız, tavsiyeyi kaydeder. Kaydettiklerim'de kaldırılan, pencere kapanana kadar geri alınabilsin diye listede kalır. */
    async toggleStar(item) {
        if (!this.requireMember(item.plate)) return;
        item.busy = true;
        try {
            await request(item.is_saved ? 'DELETE' : 'PUT', `/tavsiyeler/${item.id}/yildiz`);
            item.is_saved = !item.is_saved;
            this.setCount(item.plate, 'saved_count', (this.states[item.plate]?.saved_count ?? 0) + (item.is_saved ? 1 : -1));
        } catch (error) {
            this.adviceFailed(error.message);
        } finally {
            item.busy = false;
        }
    },

    /** Uygunsuz tavsiyeyi yöneticiye iletir. */
    async reportAdvice(item) {
        if (!this.requireMember(item.plate) || !confirm('Bu tavsiye uygunsuz olarak yöneticiye bildirilsin mi?')) return;
        item.busy = true;
        try {
            await request('PUT', `/tavsiyeler/${item.id}/bildirim`);
            item.is_reported = true;
        } catch (error) {
            this.adviceFailed(error.message);
        } finally {
            item.busy = false;
        }
    },

    async saveAdvice() {
        const { plate, text: body } = this.advice;
        Object.assign(this.advice, { busy: true, errors: {} });
        try {
            await settled(); // "gittim" işareti sunucuya ulaşmış olsun
            await request('POST', `/iller/${plate}/tavsiyeler`, { body });
            this.setCount(plate, 'advice_count', (this.states[plate]?.advice_count ?? 0) + 1);
            this.advice.text = '';
            this.$refs.advice.close();
            this.placeTab = 'advice'; // anıları açıkken de gönderdiğini listede "onay sürecinde" olarak görür
            this.loadPlaceAdvice().then(() => this.$nextTick(() => this.$refs.placeAdvice.scrollIntoView({ block: 'nearest', behavior: reducedMotion() ? 'auto' : 'smooth' })));
            this.notify('Tavsiyen gönderildi');
            if (this.user.is_admin) this.review.pending++;
        } catch (error) {
            this.advice.errors = Object.keys(error.errors ?? {}).length ? error.errors : { form: error.message };
        } finally {
            this.advice.busy = false;
        }
    },

    async deleteAdvice(item) {
        if (!confirm('Tavsiyen kalıcı olarak silinsin mi?')) return;
        this.advice.busy = true;
        try {
            await request('DELETE', `/tavsiyeler/${item.id}`);
            if (this.user.is_admin && item.status === 'pending') this.review.pending--;
            this.setCount(item.plate, 'advice_count', this.states[item.plate].advice_count - 1);
            if (item.is_saved && item.status === 'approved') this.setCount(item.plate, 'saved_count', this.states[item.plate].saved_count - 1);
            for (const list of [this.advice, this.placeAdvice, this.profile]) list.items = list.items.filter(({ id }) => id !== item.id);
        } catch (error) {
            this.adviceFailed(error.message);
        } finally {
            this.advice.busy = false;
        }
    },

    /** Aynı düğmeye ikinci dokunuş oyu geri alır. */
    async vote(item, value) {
        if (!this.requireMember(item.plate)) return;
        item.busy = true;
        try {
            Object.assign(item, await request('PUT', `/tavsiyeler/${item.id}/oy`, { value: item.my_vote === value ? 0 : value }));
        } catch (error) {
            this.adviceFailed(error.message);
        } finally {
            item.busy = false;
        }
    },

    // ---- Üye profili ----

    openProfile(username) {
        this.menuOpen = false;
        Object.assign(this.profile, { open: true, username, ready: false, tab: 'places', bio: null, photo: null, links: {}, edit: null, likes: 0, countries: [], items: [], copied: false });
        this.$refs.profile.showModal();
        this.loadProfile();
    },

    async loadProfile() {
        const { username } = this.profile;
        Object.assign(this.profile, { loading: true, error: '' });
        try {
            await settled(); // az önce işaretlenen yer kendi profilinde görünsün
            const { places, items, ...details } = await request('GET', `/profil/${username}`);
            if (this.profile.username !== username) return;
            for (const { plate, name } of places) this.names[plate] ??= name;
            for (const item of items) this.names[item.plate] ??= item.place;
            Object.assign(this.profile, { ...details, countries: this.groupPlaces(places), items, ready: true });
        } catch (error) {
            if (this.profile.username === username) this.profile.error = error.status === 404 ? 'Bu profil bulunamadı.' : error.message;
        } finally {
            if (this.profile.username === username) this.profile.loading = false;
        }
    },

    /** Profilin adresini gönderir: telefonda paylaşma penceresi açılır, bilgisayarda bağlantı kopyalanır. */
    async shareProfile() {
        const { username } = this.profile;
        const url = `${location.origin}/@${username}`;
        try {
            if (navigator.share && matchMedia('(pointer: coarse)').matches) {
                await navigator.share({ title: `@${username} · ${data.brand}`, url });
                return;
            }
            await navigator.clipboard.writeText(url);
            this.profile.copied = true;
            clearTimeout(this.copiedTimer);
            this.copiedTimer = setTimeout(() => { this.profile.copied = false; }, 4000);
        } catch (error) {
            if (error.name !== 'AbortError') prompt('Profil bağlantısını kopyala:', url);
        }
    },

    /** Ülkeler (Türkiye en üstte) ve şehirleri; işareti kalkan ülkenin bölgeleri, haritadaki gibi gösterilmez. */
    groupPlaces(places) {
        const byName = (a, b) => a.name.localeCompare(b.name, 'tr');
        const marked = new Set(places.map(({ plate }) => plate));
        if (places.some(({ plate }) => isProvince(plate))) marked.add('TR');
        return [...marked].filter(isCountry)
            .map((plate) => ({ plate, name: this.names[plate], cities: places.filter((place) => parentOf(place.plate) === plate).sort(byName) }))
            .sort((a, b) => (b.plate === 'TR') - (a.plate === 'TR') || byName(a, b));
    },

    get profileSummary() {
        const { countries } = this.profile;
        return `${countries.reduce((total, { cities }) => total + cities.length, 0)} şehir · ${countries.length} ülke`;
    },

    /** Düzenlerken seçilen fotoğraf, kaydedilmeden de görünür. */
    get profilePhoto() {
        const { edit, photo } = this.profile;
        return edit && edit.photo !== undefined ? edit.photo : photo;
    },

    /** Aynı düğmeye ikinci dokunuş alanı kapatır. */
    toggleProfileTab(tab) {
        this.profile.tab = this.profile.tab === tab ? null : tab;
    },

    editProfile() {
        // Kutularda tam adres yerine kısa hali durur: https://x.com/gezgin -> gezgin
        const short = (network) => (this.profile.links[network] ?? '')
            .replace(network === 'website' ? /^https:\/\// : /^https:\/\/(www\.)?[a-z]+\.com\/(in\/)?/, '');
        const links = Object.fromEntries(['x', 'instagram', 'facebook', 'linkedin', 'website'].map((network) => [network, short(network)]));
        this.profile.edit = { bio: this.profile.bio ?? '', photo: undefined, links, errors: {} };
        this.account.section = '';
        this.account.saved = false;
    },

    /** Fotoğrafı cihazda ortadan kare kırpar ve küçültür; özgün dosya sunucuya gönderilmez. */
    async pickPhoto(input) {
        const [file] = input.files;
        const { edit } = this.profile;
        input.value = '';
        if (!file) return;
        edit.errors = {};
        try {
            const image = await createImageBitmap(file);
            const side = Math.min(image.width, image.height);
            const canvas = Object.assign(document.createElement('canvas'), { width: 400, height: 400 });
            const context = canvas.getContext('2d');
            context.fillStyle = '#fff';
            context.fillRect(0, 0, 400, 400);
            context.imageSmoothingQuality = 'high';
            context.drawImage(image, (image.width - side) / 2, (image.height - side) / 2, side, side, 0, 0, 400, 400);
            image.close();
            edit.photo = canvas.toDataURL('image/jpeg', 0.88);
        } catch {
            edit.errors = { photo: 'Bu resim açılamadı. Başka bir fotoğraf dene.' };
        }
    },

    /** Açık listelerdeki kullanıcı adı ve küçük resim de yenilenir. */
    syncAuthor(username, changes) {
        if (username === this.user?.username) Object.assign(this.user, changes);
        for (const { items } of [this.placeAdvice, this.advice, this.review, this.profile]) {
            items.forEach((item) => { if (item.username === username) Object.assign(item, changes); });
        }
    },

    async saveProfile() {
        const { edit } = this.profile;
        this.profile.busy = true;
        edit.errors = {};
        try {
            const details = await request('PATCH', '/profil', { bio: edit.bio.trim() || null, photo: edit.photo, links: edit.links }); // undefined gönderilmez
            if (this.profile.edit === edit) Object.assign(this.profile, { ...details, edit: null });
            this.syncAuthor(this.user.username, { photo: details.photo });
        } catch (error) {
            edit.errors = Object.keys(error.errors ?? {}).length ? error.errors : { form: error.message };
        } finally {
            this.profile.busy = false;
        }
    },

    async toggleProfileLike() {
        const { username, is_liked } = this.profile;
        if (!this.requireMember(null, username)) return;
        Object.assign(this.profile, { busy: true, error: '' });
        try {
            const result = await request(is_liked ? 'DELETE' : 'PUT', `/profil/${username}/begeni`);
            if (this.profile.username === username) Object.assign(this.profile, result);
        } catch (error) {
            this.profile.error = error.message;
        } finally {
            this.profile.busy = false;
        }
    },

    /** Yönetici: uygunsuz fotoğrafı ('foto'), biyografiyi ('biyografi') veya bağlantıları ('baglantilar') kaldırır. */
    async removeFromProfile(part) {
        const { username } = this.profile;
        if (!confirm(`@${username} üyesinin ${{ foto: 'fotoğrafı', biyografi: 'biyografisi', baglantilar: 'bağlantıları' }[part]} kalıcı olarak kaldırılsın mı?`)) return;
        Object.assign(this.profile, { busy: true, error: '' });
        try {
            const details = await request('DELETE', `/yonetim/profiller/${username}/${part}`);
            if (this.profile.username === username) Object.assign(this.profile, details);
            this.syncAuthor(username, { photo: details.photo });
        } catch (error) {
            this.profile.error = error.message;
        } finally {
            this.profile.busy = false;
        }
    },

    /** Profilde verilen oy ve yıldız, altındaki listelerde de güncellenir. */
    onProfileClosed() {
        this.profile.open = false;
        this.profile.edit = null;
        if (data.profile) document.title = `${data.brand}: gezginlerin haritası ve tavsiyeleri`; // bağlantıyla açılan sayfanın başlığı üyenin adıdır
        for (const { id, likes, dislikes, my_vote, is_saved, is_reported } of this.profile.items) {
            for (const list of [this.advice, this.placeAdvice]) {
                const same = list.items.find((item) => item.id === id);
                if (same) Object.assign(same, { likes, dislikes, my_vote, is_saved, is_reported });
            }
        }
    },

    openFromProfile(plate) {
        this.closeReading();
        this.openPlace(plate);
    },

    /** Üst üste açılabilen tavsiye, onay ve profil pencerelerini kapatır. */
    closeReading() {
        for (const name of ['profile', 'advice', 'review']) {
            if (this[name].open) this.$refs[name].close();
            this[name].open = false;
        }
    },

    // ---- Tavsiye onayı (yönetici) ----

    openReview() {
        this.menuOpen = false;
        this.review.open = true;
        this.$refs.review.showModal();
        this.loadReview('pending');
    },

    async loadReview(status) {
        Object.assign(this.review, { status, items: [], loading: true, error: '' });
        try {
            const { items, pending, reported } = await request('GET', `/yonetim/tavsiyeler?status=${status}`);
            if (this.review.status === status) Object.assign(this.review, { items, pending, reported });
        } catch (error) {
            if (this.review.status === status) this.review.error = error.message;
        } finally {
            if (this.review.status === status) this.review.loading = false;
        }
    },

    /** "İstanbul, Türkiye"; ülkeye yazıldıysa yalnızca ülke adı */
    reviewPlace: ({ plate, place }) => (isCountry(plate) ? place : `${place}, ${data.names[parentOf(plate)]}`),

    /** Tavsiyenin yazıldığı yeri haritada ve panelde açar. */
    openFromReview({ plate, place }) {
        this.$refs.review.close();
        this.review.open = false;
        this.names[plate] ??= place;
        this.closeList();
        this.select(plate);
    },

    async decide(item, status) {
        Object.assign(this.review, { busy: true, error: '' });
        try {
            Object.assign(this.review, await request('PATCH', `/yonetim/tavsiyeler/${item.id}`, { status }));
            if (status === 'approved' && !this.advised.includes(item.plate)) this.advised.push(item.plate);
            this.review.items = this.review.items.filter(({ id }) => id !== item.id);
        } catch (error) {
            this.review.error = error.message;
        } finally {
            this.review.busy = false;
        }
    },

    // ---- Paylaşma ----

    /** Haritanın tamamı; Türkiye ile dünya arasında geçilebilir. */
    openShare() {
        this.showShare(this.visitedAbroad ? 'world' : 'TR', true);
    },

    /** Tek bir ülke veya şehir */
    sharePlace(plate) {
        this.showShare(plate, false);
    },

    showShare(scope, whole) {
        this.menuOpen = false;
        Object.assign(this.share, { open: true, whole });
        this.$refs.share.showModal();
        this.setShareScope(scope);
    },

    setShareScope(scope) {
        shareTurn++; // hazırlanmakta olan önceki yerin resmi artık gösterilmez
        URL.revokeObjectURL(this.share.url);
        Object.assign(this.share, { scope, url: '', busy: true });
        this.renderShare();
    },

    /** Resimdeki yazılar, sayılar ve yerler */
    async shareCard() {
        const { scope } = this.share;
        const world = scope === 'world';
        const parent = world ? null : parentOf(scope);
        const visited = this.listedPlaces.filter((plate) => this.stateOf(plate).is_visited && !isCountry(plate)
            && (!countryOf(plate) || this.stateOf(countryOf(plate)).is_visited));
        const cities = world ? visited : parent ? [scope] : visited.filter((plate) => parentOf(plate) === scope);
        const countries = Object.keys(this.states).filter((plate) => isCountry(plate) && this.stateOf(plate).is_visited);
        const sum = (key) => (world ? this.listedPlaces : [...cities, ...(parent ? [] : [scope])]).reduce((total, plate) => total + this.stateOf(plate)[key], 0);
        const memories = sum('memories_count');
        const date = world ? null : this.stateOf(scope).visited_at;
        const month = date && monthFormat.format(new Date(`${date}T00:00`));
        const upper = (value) => value.toLocaleUpperCase('tr');

        // Dünya haritasında yalnızca ülkeler görünür; şehirlerin anıları ve tarihleri ülkesine sayılır.
        const pinned = world ? countries : cities.length ? cities : [scope];
        const places = (await Promise.all(pinned.map(async (plate) => {
            const label = await map.locate(plate);
            const states = [plate, ...(world ? cities.filter((city) => parentOf(city) === plate) : [])].map((place) => this.stateOf(place));
            return label && { plate, name: this.names[plate], color: this.colorOf(plate), lon: label[0], lat: label[1], date: states.map((state) => state.visited_at).filter(Boolean).sort()[0], weight: states.reduce((total, state) => total + state.memories_count, 0) };
        }))).filter(Boolean).sort((a, b) => b.weight - a.weight);

        const share = (count, total) => [`%${Math.max(1, Math.round((100 * count) / total))}`, 'KEŞFEDİLDİ'];
        const regions = world || parent || scope === 'TR' ? 0 : this.regions[scope]?.length ?? 0;
        const continents = new Set(countries.map((plate) => continentOf[plate])).size;
        return {
            scope: world ? 'world' : parent ?? scope,
            only: parent ? scope : null,
            title: world ? 'DÜNYA HARİTAM' : scope === 'TR' ? 'TÜRKİYE HARİTAM' : countryOf(scope) ? this.names[scope] : upper(this.names[scope]),
            subtitle: world ? 'Dünyayı adım adım geziyorum' : scope === 'TR' && cities.length ? "Türkiye'yi il il geziyorum" : [parent && this.names[parent], 'Gittim, gördüm!'].filter(Boolean).join(' • '),
            person: this.user.name,
            brand: data.brand,
            site: data.site,
            stamp: world ? share(this.visitedCountries, Object.keys(continentOf).length)
                : scope === 'TR' && cities.length ? share(cities.length, 81)
                    : regions && cities.length ? share(cities.length, regions) : month ? upper(month).split(' ') : ['GİTTİM', 'GÖRDÜM'],
            stats: [
                world && { icon: 'globe', value: this.visitedCountries, label: 'Ülke' },
                !parent && cities.length && { icon: 'pin', value: cities.length, label: scope === 'TR' ? 'İl' : 'Şehir' },
                memories && { icon: 'note', value: memories, label: 'Anı' },
                world && { icon: 'compass', value: `${continents}/7`, label: 'Kıta' },
                month && { icon: 'date', value: month, label: 'İlk ziyaret' },
            ].filter(Boolean),
            places,
        };
    },

    /** Resim önceden hazırlanır; paylaşma penceresi ancak dokunuşun hemen ardından açılabilir. */
    async renderShare() {
        const turn = ++shareTurn;
        Object.assign(this.share, { busy: true, error: '' });
        try {
            const { createShareImage } = await import('./share');
            const file = await createShareImage(map, await this.shareCard());
            if (turn !== shareTurn) return;
            shareFile = file;
            URL.revokeObjectURL(this.share.url);
            this.share.url = URL.createObjectURL(file);
            this.share.native = !!navigator.canShare?.({ files: [file] });
        } catch {
            if (turn === shareTurn) this.share.error = 'Resim hazırlanamadı. Bağlantını kontrol edip tekrar dene.';
        } finally {
            if (turn === shareTurn) this.share.busy = false;
        }
    },

    async sendShare() {
        try {
            await navigator.share({ files: [shareFile] });
        } catch (error) {
            if (error.name !== 'AbortError') this.share.error = 'Paylaşılamadı. Resmi indirip gönderebilirsin.';
        }
    },

    // ---- Giriş / kayıt ----

    /** Giriş penceresinin moda göre değişen yazıları; alttaki bağlantı `other` moduna geçirir. */
    get authText() {
        return {
            login: { title: 'Giriş yap', submit: 'Giriş Yap', hint: 'Hesabın yok mu?', link: 'Kayıt ol', other: 'register' },
            register: { title: 'Hesap oluştur', submit: 'Kayıt Ol', hint: 'Zaten hesabın var mı?', link: 'Giriş yap', other: 'login' },
            forgot: { title: 'Şifreni yenile', submit: 'Bağlantı Gönder', hint: 'Şifreni hatırladın mı?', link: 'Giriş yap', other: 'login' },
            reset: { title: 'Yeni şifre belirle', submit: 'Şifreyi Kaydet', hint: 'Bağlantı çalışmıyor mu?', link: 'Yenisini iste', other: 'forgot' },
        }[this.auth.mode];
    },

    /** Üyelik isteyen işlemden önce sorulur; üye değilse kayıt penceresi açılır, sonrasında aynı yere veya profile dönülür. */
    requireMember(plate = this.active, profile = '') {
        if (data.authenticated) return true;
        this.closeReading();
        this.openAuth(storage.get('member') ? 'login' : 'register', plate, profile);
        return false;
    },

    openAuth(mode, plate = null, profile = '') {
        Object.assign(this.auth, { mode, plate, profile, password: '', password_confirmation: '', sent: false, errors: {} });
        this.auth.open = true;
        if (!this.$refs.auth.open) this.$refs.auth.showModal();
        this.$nextTick(() => document.getElementById({ register: 'auth-name', reset: 'auth-password' }[mode] ?? 'auth-email')?.focus());
    },

    /** Ad yazılırken kullanıcı adı önerilir: "Ayşe Yılmaz" -> ayse. Üye kendisi yazdıysa dokunulmaz. */
    suggestUsername() {
        const { auth } = this;
        if (auth.username !== auth.suggested) return;
        const first = auth.name.trim().split(/\s/)[0].toLocaleLowerCase('tr').replaceAll('ı', 'i').normalize('NFD').replace(/[^a-z0-9_]/g, '').slice(0, 15);
        auth.username = auth.suggested = first.length < 3 ? '' : first;
        auth.errors.username = '';
    },

    async submitAuth() {
        const { mode, plate, profile, name, username, email, password, password_confirmation, remember } = this.auth;
        this.auth.busy = true;
        this.auth.errors = {};

        try {
            await {
                login: () => request('POST', '/giris', { email, password, remember }),
                register: () => request('POST', '/kayit', { name, username, email, password, password_confirmation }),
                forgot: () => request('POST', '/sifremi-unuttum', { email }),
                reset: () => request('POST', '/sifre-yenile', { token: data.reset.token, email, password, password_confirmation }),
            }[mode]();
            if (mode === 'forgot') {
                Object.assign(this.auth, { sent: true, busy: false });
                return;
            }
            storage.set('member', '1');
            location.replace(plate ? `/?il=${plate}` : profile ? `/@${profile}` : '/');
        } catch (error) {
            this.auth.errors = Object.keys(error.errors ?? {}).length ? error.errors : { form: error.message };
            this.auth.busy = false;
        }
    },

    // ---- Yardımcılar ----

    /** Kartta kısaltılarak gösterilen not */
    isLong: (note) => note.length > 90 || note.split('\n').length > 2,
    /** Ziyaretçinin kendi saatine göre: 29 Ara 2026 14:05 */
    formatMoment: (value) => momentFormat.format(new Date(value)),
    formatDate: (value) => (value ? dateFormat.format(new Date(`${value}T00:00`)) : ''),

    notify(message) {
        this.toast = message;
        this.toastOpen = true;
        clearTimeout(this.toastTimer);
        this.toastTimer = setTimeout(() => { this.toastOpen = false; }, 4000);
    },
}));

Alpine.start();
