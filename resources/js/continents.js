/** Ülkelerin kıtaları (Birleşmiş Milletler sınıflaması; Türkiye Asya'da sayılır). */
const CONTINENTS = {
    Afrika: 'AO BF BI BJ BW CD CF CG CI CM CV DJ DZ EG ER ET GA GH GM GN GQ GW KE KM LR LS LY MA MG ML MR MU MW MZ NA NE NG RW SC SD SL SN SO SS ST SZ TD TG TN TZ UG ZA ZM ZW',
    Asya: 'AE AF AM AZ BD BH BN BT CN CY GE ID IL IN IQ IR JO JP KG KH KP KR KW KZ LA LB LK MM MN MV MY NP OM PH PK PS QA SA SG SY TH TJ TL TM TR TW UZ VN XN YE',
    Avrupa: 'AD AL AT BA BE BG BY CH CZ DE DK EE ES FI FR GB GR HR HU IE IS IT LI LT LU LV MC MD ME MK MT NL NO PL PT RO RS RU SE SI SK SM UA VA XK',
    'Kuzey Amerika': 'AG BB BS BZ CA CR CU DM DO GD GT HN HT JM KN LC MX NI PA SV TT US VC',
    'Güney Amerika': 'AR BO BR CL CO EC GY PE PY SR UY VE',
    Okyanusya: 'AU FJ FM KI MH NR NZ PG PW SB TO TV VU WS',
};

export const continentOf = Object.fromEntries(
    Object.entries(CONTINENTS).flatMap(([continent, codes]) => codes.split(' ').map((code) => [code, continent])),
);
