/**
 * Hill on campus: the Special Collections "Find us" banner's drawing.
 *
 * Draws Hill Memorial Library from the outside among its neighbors, from
 * OpenStreetMap footprints (osm-extract.json, made by extract.js), in the
 * Hill floor map's projection: north runs up-right at -25deg, east
 * down-right at +30deg, heights straight up. Buildings are painted back to
 * front with surface-filled faces (painter's algorithm); the edges fade out
 * into the column. Names stand (rotate -25 skewX -25) or lie (rotate -25
 * skewX 35) as on the floor map; street names lie along their streets.
 *
 * Writes templates/includes/hill-campus-map.svg.twig. The template takes
 * uid (unique per page: its masks and patterns are ids). Colors are CSS
 * custom properties (scss/components/_campus-map.scss), so the drawing
 * takes the page's colors and reading theme.
 *
 *   node build/hill-campus-map/build.js
 *
 * Map data (c) OpenStreetMap contributors, ODbL 1.0; the drawing credits it.
 */
const fs = require('fs');
const path = require('path');

const { ways } = JSON.parse(fs.readFileSync(path.join(__dirname, 'osm-extract.json'), 'utf8'));
const OUT = path.resolve(__dirname, '../../templates/includes/hill-campus-map.svg.twig');

// Ground: meters east (e) and north (n) of Hill's middle, turned -1.96deg so
// Hill's long walls lie on the map's north axis.
const LAT0 = 30.41440, LON0 = -91.18150;
const ROT = -1.96 * Math.PI / 180;
const C25 = Math.cos(25 * Math.PI / 180), S25 = Math.sin(25 * Math.PI / 180);
const C30 = Math.cos(30 * Math.PI / 180), S30 = Math.sin(30 * Math.PI / 180);
function ground([lat, lon]) {
  const e0 = (lon - LON0) * 111320 * Math.cos(LAT0 * Math.PI / 180);
  const n0 = (lat - LAT0) * 110574;
  return [e0 * Math.cos(ROT) - n0 * Math.sin(ROT), e0 * Math.sin(ROT) + n0 * Math.cos(ROT)];
}

// Heights in meters (OSM has few): measured off photos, else levels x 4.2,
// else 13.
const HEIGHTS = {
  'Hill Memorial Library': 16, 'Memorial Tower': 53, 'Middleton Library': 19, 'Allen Hall': 15,
  'Peabody Hall': 15, 'Foster Hall': 17, 'Huey P. Long Fieldhouse': 12, 'Pete Maravich Assembly Center': 24,
  'Dodson Auditorium': 11, 'Coates Hall': 16, 'Himes Hall': 15, 'Thomas Boyd Hall': 16, 'David Boyd Hall': 16,
  'LSU Student Union': 16, 'Nicholson Hall': 16, 'Journalism Building': 14, 'Locket Hall': 15,
};

// The names. Stand: on a building's roof (at: ground point, h: height, else
// its middle and roof). Stacked names split on |, left-aligned; start: the
// block starts at the point rather than centering on it. Lie: flat on the
// ground; road: along that street. Names drop "Hall"; Middleton is "Main
// Library"; OSM's "Locket Hall" is Lockett. key: drawn in the banner. At the
// banner's 200-420 px only the nearest names can be read, so the others
// (placed for a ~660 px drawing) are kept here but left out.
const LABELS = [
  { kind: 'stand', key: true, name: 'Hill Memorial Library', text: 'Hill|Memorial|Library', at: [-19.3, -35.1], h: 17, start: true, cls: ' is-hill' },
  { kind: 'stand', key: true, name: 'Middleton Library', text: 'Main|Library' },
  { kind: 'stand', key: true, name: 'Allen Hall', text: 'Allen' },
  { kind: 'stand', key: true, name: 'Peabody Hall', text: 'Peabody' },
  { kind: 'stand', name: 'Memorial Tower', text: 'Memorial|Tower', at: [256.0, -21.6], h: -26, start: true },
  // Huey P. Long Field House, on the roof of its long east spine.
  { kind: 'stand', name: 'Huey P. Long Fieldhouse', at: [-131, 60], h: 9, text: 'Field|House' },
  // LSU Academic Center for Student-Athletes (OSM way 155026564).
  { kind: 'stand', id: '155026564', at: [-140, -14], text: 'Academic|Center' },
  { kind: 'stand', name: 'Journalism Building', at: [-121, -82], h: 6.4, text: 'Journalism' },
  { kind: 'stand', name: 'Locket Hall', at: [-28.5, -119.5], h: 9.2, text: 'Lockett' },
  { kind: 'stand', name: 'Foster Hall', text: 'Foster' },
  { kind: 'stand', name: 'Coates Hall', at: [258, -143], h: 12, text: 'Coates' },
  { kind: 'stand', name: 'Himes Hall', at: [228, -62.5], h: 7.4, text: 'Himes' },
  { kind: 'stand', name: 'Thomas Boyd Hall', at: [218, 61], h: 9, text: 'Thomas|Boyd' },
  { kind: 'lie', key: true, at: [140.5, -136], text: 'The Quad' },
  { kind: 'lie', key: true, road: 'Field House Drive', at: [-230, -15], text: 'Field House Dr' },
  { kind: 'lie', road: 'Tower Drive', at: [313, -120], text: 'Tower Dr' },
];

// The frame: D meters across, centered on `center`, drawn on a 1000 x 720
// board; the banner shows its middle (crop, the viewBox), where the fade
// leaves the drawing whole. Plan-view trees in the lawns.
// Wide screens (campus-map.scss) show the drawing at a fixed size, Hill
// pinned in the column, so a bigger column shows more campus rather than a
// bigger drawing: the sheet is the campus around Hill drawn past the crop
// (left, up, right, down of Hill, in drawing units; enough for a tall
// or zoomed-out window, about 1450 x 2500 units of column; past it the
// column fades the drawing out, campus-map.scss), reach takes in the data
// that far out. Phones still see
// only the crop, unchanged.
const CFG = { D: 330, center: [40, -20], crop: [150, 95, 700, 504], sheet: [700, 1250, 950, 1250], reach: 5, labels: LABELS.filter((l) => l.key), trees: 'plan', id: '{{ uid }}' };

function pip(pt, poly) {
  let inside = false;
  for (let i = 0, j = poly.length - 1; i < poly.length; j = i++) {
    const [xi, yi] = poly[i], [xj, yj] = poly[j];
    if ((yi > pt[1]) !== (yj > pt[1]) && pt[0] < (xj - xi) * (pt[1] - yi) / (yj - yi) + xi) inside = !inside;
  }
  return inside;
}
const centroid = (p) => [p.reduce((s, q) => s + q[0], 0) / p.length, p.reduce((s, q) => s + q[1], 0) / p.length];
function area2(p) {
  let a = 0;
  for (let i = 0; i < p.length; i++) { const [x1, y1] = p[i], [x2, y2] = p[(i + 1) % p.length]; a += x1 * y2 - x2 * y1; }
  return a;
}
// Visvalingam: drop the vertex whose triangle with its neighbors is smallest
// until every remaining one changes the outline by more than minArea (m^2).
function simplify(poly, minArea) {
  const p = poly.slice();
  const tri = (a, b, c) => Math.abs((b[0] - a[0]) * (c[1] - a[1]) - (c[0] - a[0]) * (b[1] - a[1])) / 2;
  while (p.length > 4) {
    let best = -1, bestA = Infinity;
    for (let i = 0; i < p.length; i++) {
      const A = tri(p[(i - 1 + p.length) % p.length], p[i], p[(i + 1) % p.length]);
      if (A < bestA) { bestA = A; best = i; }
    }
    if (bestA >= minArea) break;
    p.splice(best, 1);
  }
  return p;
}
function rng(seed) { return () => { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; }; }
const f = (v) => Math.round(v);
const f3 = (v) => Math.round(v * 1000) / 1000;

function build(cfg) {
  const W = 1000, H = 720;
  const D = cfg.D, s = W / (D * (C25 + C30)), Rv = D / 2;
  const [fe, fn] = cfg.center;
  const ox = W / 2 - s * (fn * C25 + fe * C30), oy = H / 2 - s * (-fn * S25 + fe * S30);
  const P = ([e, n], h = 0) => [ox + s * (n * C25 + e * C30), oy + s * (-n * S25 + e * S30 - h)];
  const pts = (arr) => arr.map((p) => f(p[0]) + ' ' + f(p[1])).join(' L');
  // reach: how far out the data is taken (the sheet needs more than the
  // banner's crop). `inner` is the banner's own reach, for thinning.
  const reach = cfg.reach || 1;
  const near = ([e, n], k = 1.5) => Math.hypot(e - fe, n - fn) < Rv * k * reach;
  const inner = ([e, n], k = 1.5) => Math.hypot(e - fe, n - fn) < Rv * k;
  const id = cfg.id;
  // Left out when wholly outside the sheet (the crop, unless a larger sheet
  // is drawn for wide screens): nothing there would show.
  const box = (r) => (xy) => { const xs = xy.map((p) => p[0]), ys = xy.map((p) => p[1]); return Math.max(...xs) > r[0] && Math.min(...xs) < r[0] + r[2] && Math.max(...ys) > r[1] && Math.min(...ys) < r[1] + r[3]; };
  // The pin: Hill's middle, half way up its walls (its footprint is set
  // below, centered here). sheet: [left, up, right, down] of it, in
  // drawing units.
  const pinP = P([-1.25, -1.7], 8);
  const SH = cfg.sheet ? [pinP[0] - cfg.sheet[0], pinP[1] - cfg.sheet[1], cfg.sheet[0] + cfg.sheet[2], cfg.sheet[1] + cfg.sheet[3]] : cfg.crop;
  const shows = box(SH);
  // Inside the crop (what phones see): drawn exactly as before. Outside it
  // (only the wide-screen sheet), shapes are merged into fewer paths to keep
  // the page's node count down.
  const inCrop = box(cfg.crop);
  const out = [];

  // Not the unnamed 0.42 km2 "park" northeast of Hill (OSM way 1503372468,
  // most of that side of campus): hatched, it reads as a lawn with a
  // diagonal edge across the wide-screen sheet. Real lawns here are under
  // 0.02 km2.
  const lawns = ways.filter((w) => (w.tags.leisure === 'park' && !/Parade/.test(w.tags.name || '') || w.tags.landuse === 'grass') && w.nd.length > 3)
    .filter((w) => Math.abs(area2(w.nd.map(ground))) / 2 < 100000);
  const blds = ways.filter((w) => w.tags.building && w.nd.length > 3).map((w) => {
    let g = w.nd.map(ground);
    if (g.length > 1 && g[0][0] === g[g.length - 1][0] && g[0][1] === g[g.length - 1][1]) g = g.slice(0, -1);
    if (area2(g) < 0) g.reverse(); // counter-clockwise in (e, n)
    return { w, g, c: centroid(g), h: HEIGHTS[w.tags.name || ''] || (w.tags['building:levels'] ? +w.tags['building:levels'] * 4.2 : 13) };
  }).filter((b) => near(b.c, 1.6))
    // Bus shelters and other tiny structures: no height in OSM, so they'd be
    // drawn 13 m tall; too small to matter at this scale.
    .filter((b) => b.w.tags.amenity !== 'shelter' && Math.abs(area2(b.g)) / 2 >= 60);
  // Memorial Tower (1923, 175 ft / 53 m): OSM's footprint is the base
  // building, split here into its parts. Central block (projects west) 12 m,
  // north and south wings 7 m, a ~6.5 m square shaft from the block's roof
  // to 49 m and a small lantern to 53 m.
  const mti = blds.findIndex((b) => b.w.tags.name === 'Memorial Tower');
  if (mti > -1) {
    const w = blds[mti].w;
    const box = (e0, e1, n0, n1) => [[e0, n0], [e1, n0], [e1, n1], [e0, n1]];
    const part = (g, h, base = 0) => ({ w, g, c: centroid(g), h, base, exact: true });
    const sc = [248.3, -1], sq = (r) => box(sc[0] - r, sc[0] + r, sc[1] - r, sc[1] + r);
    blds.splice(mti, 1,
      part(box(243.8, 256.1, 7.3, 18.5), 7),
      part(box(243.8, 256.0, -21.6, -9.2), 7),
      part(box(240.3, 256.2, -9.2, 7.3), 12),
      part(sq(3.3), 49, 12),
      part(sq(2.1), 53, 49));
  }
  // Ion Baton Rouge (apartments, about 5 stories, on Alaska St at W Chimes
  // St): OSM has only a point for it, so it was a gap in the drawing.
  // Footprint traced off satellite imagery (Dec 2026), placed against
  // OSM's Alaska St and W Chimes St; the pool court on its southwest corner
  // left open.
  const ionG = [[30.4187973, -91.1851707], [30.4187973, -91.1842203], [30.4184092, -91.1842203], [30.4184092, -91.1844746], [30.4182627, -91.1844746], [30.4182627, -91.1841935], [30.4178397, -91.1841935], [30.4178397, -91.18501], [30.4181419, -91.18501], [30.4181419, -91.1851707]].map(ground);
  if (area2(ionG) < 0) ionG.reverse();
  blds.push({ w: { id: 'ion', tags: { name: 'Ion Baton Rouge', building: 'apartments' } }, g: ionG, c: centroid(ionG), h: 18, exact: true });
  const hill = blds.find((b) => b.w.tags.name === 'Hill Memorial Library');
  hill.h = 16;
  // Hill as a clean C: the north wing mirrors the south wing (14.4 m deep,
  // flush with the main block's end) instead of OSM's narrower, set-back one.
  hill.g = [[-19.3, -35.5], [16.8, -35.5], [16.8, 32.1], [-19.3, 32.1], [-19.3, 17.7], [-6.5, 17.7], [-6.5, -21.1], [-19.3, -21.1]];
  hill.exact = true;

  out.push(`<g class="pf-cm-lawn" mask="url(#${id}-fade)">`);
  for (const l of lawns) {
    const g = l.nd.map(ground);
    if (near(centroid(g), 1.8) && shows(g.map((p) => P(p)))) out.push(`<path d="M${pts(g.map((p) => P(p)))} Z" fill="url(#${id}-lawn)"/>`);
  }
  // The Parade Ground, east of Memorial Tower: one open lawn inside Parade
  // Ground Circle, Dalrymple Dr and Highland Rd, but OSM tags only a sliver
  // of it, so it was bare. Outlined by those streets' OSM centerlines (the
  // roads drawn over it hide the edge). No seeded trees: it is open grass,
  // its oaks along the edges.
  const parade = [[30.4147315, -91.1782782], [30.4150515, -91.1781716], [30.4150823, -91.1781548], [30.415172, -91.1780991], [30.415258, -91.1780322], [30.4153468, -91.1779556], [30.4154348, -91.1778641], [30.4154991, -91.1777855], [30.4155735, -91.1776762], [30.4156764, -91.1775159], [30.4157288, -91.1774478], [30.4157663, -91.1774442], [30.4157663, -91.1774442], [30.4157946, -91.1768835], [30.4157946, -91.1768835], [30.4158106, -91.1767465], [30.4158197, -91.1764959], [30.415813, -91.1763783], [30.4157316, -91.1763769], [30.4150639, -91.1763445], [30.4145829, -91.176313], [30.4133929, -91.1762539], [30.413321, -91.1762503], [30.4133155, -91.1763582], [30.4132937, -91.1767905], [30.4132907, -91.1769755], [30.4132983, -91.1770675], [30.4133112, -91.1771279], [30.4133428, -91.1772518], [30.4133913, -91.1773973], [30.4134306, -91.1775113], [30.4134792, -91.1776065], [30.4135272, -91.1776937], [30.4135918, -91.1777863], [30.413664, -91.1778747], [30.4137473, -91.1779644], [30.4138636, -91.1780656], [30.4139347, -91.1781246], [30.4141275, -91.1782442]].map(ground);
  out.push(`<path d="M${pts(parade.map((p) => P(p)))} Z" fill="url(#${id}-lawn)"/>`);
  out.push('</g>');

  // Parking lots: a dashed outline over a light stipple, all lots' stipple
  // in one path. Without it the lots northwest of Hill (Lot M and its
  // neighbors) were bare column color among the striped lawns and read as
  // a dark hole in the wide-screen sheet; dots rather than the lawns'
  // stripes, so lots read as paving, not grass.
  const lots = ways.filter((w) => w.tags.amenity === 'parking').map((l) => l.nd.map(ground))
    .filter((g) => near(centroid(g), 1.6) && shows(g.map((p) => P(p))))
    .map((g) => `M${pts(g.map((p) => P(p)))} Z`);
  out.push(`<g mask="url(#${id}-fade)">`);
  if (lots.length) out.push(`<path class="pf-cm-lot-ground" d="${lots.join(' ')}" fill="url(#${id}-lot)"/>`);
  for (const d of lots) out.push(`<path class="pf-cm-lot" d="${d}"/>`);
  // Their driving aisles (OSM parking_aisle, left out of the roads), one
  // thin line each, so big lots show their rows.
  const aisles = ways.filter((w) => w.tags.service === 'parking_aisle').map((w) => w.nd.map(ground))
    .filter((g) => near(centroid(g), 1.6) && shows(g.map((p) => P(p))));
  if (aisles.length) out.push(`<path class="pf-cm-aisle" fill="none" d="${aisles.map((g) => `M${pts(g.map((p) => P(p)))}`).join(' ')}"/>`);
  out.push('</g>');

  // Roads as one union: a wide stroke in the line color, then a narrower one
  // in the surface color.
  const roadW = { primary: 14, primary_link: 8, tertiary: 10, unclassified: 8, residential: 7, service: 5 };
  const isRoad = (w) => roadW[w.tags.highway] && w.tags.service !== 'parking_aisle' && w.tags.area !== 'yes';
  const allRoads = ways.filter(isRoad);
  // Roundabouts: OSM draws each as several arcs; drawn here as one true
  // circle fitted to their nodes (center = mean, radius = mean distance).
  const circles = [];
  for (const w of allRoads.filter((x) => x.tags.junction === 'roundabout')) {
    const g = w.nd.map(ground), c = centroid(g);
    let hit = circles.find((k) => Math.hypot(k.sum[0] / k.n - c[0], k.sum[1] / k.n - c[1]) < 40);
    if (!hit) circles.push(hit = { pts: [], sum: [0, 0], n: 0, w });
    for (const p of g) { hit.pts.push(p); hit.sum[0] += p[0]; hit.sum[1] += p[1]; hit.n++; }
  }
  for (const k of circles) {
    k.c = [k.sum[0] / k.n, k.sum[1] / k.n];
    k.r = k.pts.reduce((a, p) => a + Math.hypot(p[0] - k.c[0], p[1] - k.c[1]), 0) / k.pts.length;
  }
  // Small closed service loops (turnarounds) read as dead ends: left out, so
  // the drive into one fades like any other open end.
  const perim = (g) => g.reduce((t, p, i) => (i ? t + Math.hypot(p[0] - g[i - 1][0], p[1] - g[i - 1][1]) : 0), 0);
  const loop = (w) => { const g = w.nd; return w.tags.highway === 'service' && g.length > 3 && g[0][0] === g[g.length - 1][0] && g[0][1] === g[g.length - 1][1] && perim(w.nd.map(ground)) < 220; };
  const roads = allRoads.filter((w) => w.tags.junction !== 'roundabout' && !loop(w));
  const circ = (c, r, nseg = 48) => { const a = []; for (let i = 0; i <= nseg; i++) { const t = i / nseg * Math.PI * 2; a.push([c[0] + r * Math.cos(t), c[1] + r * Math.sin(t)]); } return a; };
  // Divided legs: OSM maps some roads into a roundabout as two one-way
  // carriageways that split apart near the ring, which drew as Y-shaped
  // flares. Each pair that meets again at its far end is drawn as one road
  // along their averaged centerline, running into the ring's centerline.
  const geo = roads.map((w) => ({ w, g: w.nd.map(ground) }));
  const ringOf = (p) => circles.find((k) => Math.hypot(p[0] - k.c[0], p[1] - k.c[1]) < k.r + 6);
  const fromRing = (r) => (ringOf(r.g[0]) ? r.g : ringOf(r.g[r.g.length - 1]) ? r.g.slice().reverse() : null);
  const resample = (g, n) => {
    const d = [0];
    for (let i = 1; i < g.length; i++) d.push(d[i - 1] + Math.hypot(g[i][0] - g[i - 1][0], g[i][1] - g[i - 1][1]));
    const L = d[d.length - 1], o = [];
    for (let j = 0; j <= n; j++) {
      const x = L * j / n; let i = 1;
      while (i < g.length - 1 && d[i] < x) i++;
      const u = (x - d[i - 1]) / ((d[i] - d[i - 1]) || 1);
      o.push([g[i - 1][0] + (g[i][0] - g[i - 1][0]) * u, g[i - 1][1] + (g[i][1] - g[i - 1][1]) * u]);
    }
    return o;
  };
  const key = (p) => p[0].toFixed(2) + ',' + p[1].toFixed(2);
  const legs = geo.filter((r) => r.w.tags.oneway === 'yes' && r.w.tags.name).map((r) => ({ r, g: fromRing(r) })).filter((x) => x.g);
  const used = new Set();
  for (const a of legs) {
    for (const b of legs) {
      if (a === b || used.has(a) || used.has(b) || a.r.w.tags.name !== b.r.w.tags.name || key(a.g[a.g.length - 1]) !== key(b.g[b.g.length - 1])) continue;
      const A = resample(a.g, 24), B = resample(b.g, 24);
      const mid = A.map((p, i) => [(p[0] + B[i][0]) / 2, (p[1] + B[i][1]) / 2]);
      const k = ringOf(mid[0]), v = [mid[0][0] - k.c[0], mid[0][1] - k.c[1]], vl = Math.hypot(...v);
      mid[0] = [k.c[0] + v[0] / vl * k.r, k.c[1] + v[1] / vl * k.r];
      mid[mid.length - 1] = a.g[a.g.length - 1];
      used.add(a); used.add(b);
      geo.splice(geo.indexOf(a.r), 1);
      geo.splice(geo.indexOf(b.r), 1, { w: a.r.w, g: mid });
    }
  }
  const rd = geo.map(({ w, g }) => ({ w, g, wd: roadW[w.tags.highway] * s }))
    .concat(circles.map((k) => ({ w: k.w, g: circ(k.c, k.r), wd: roadW[k.w.tags.highway] * s, ring: true })))
    .filter((r) => r.g.some((p) => near(p, 1.9)) && shows(r.g.map((p) => P(p))));
  for (const r of rd) r.d = 'M' + pts(r.g.map((p) => P(p)));
  // Open ends: a road end that meets no other road (a drive that stops, or
  // the data's edge) fades out over ~22 m instead of closing in a cap that
  // reads as a dead end.
  const seen = new Map();
  for (const r of rd) if (!r.ring) r.g.forEach((p, i) => { const k = key(p); seen.set(k, (seen.get(k) || 0) + (i === 0 || i === r.g.length - 1 ? 1 : 2)); });
  const onRing = (p) => circles.some((k) => Math.abs(Math.hypot(p[0] - k.c[0], p[1] - k.c[1]) - k.r) < 4);
  const ends = [];
  for (const r of rd) {
    if (r.ring) continue;
    for (const p of [r.g[0], r.g[r.g.length - 1]]) if (seen.get(key(p)) === 1 && !onRing(p) && near(p, 1.9)) ends.push(p);
  }
  out.push(`<mask id="${id}-ends" maskUnits="userSpaceOnUse" x="${f(SH[0])}" y="${f(SH[1])}" width="${f(SH[2])}" height="${f(SH[3])}"><rect x="${f(SH[0])}" y="${f(SH[1])}" width="${f(SH[2])}" height="${f(SH[3])}" fill="#fff"/>${ends.map((p) => { const [x, y] = P(p); return `<circle cx="${f(x)}" cy="${f(y)}" r="${f(22 * s)}" fill="url(#${id}-endg)"/>`; }).join('')}</mask>`);
  out.push(`<g class="pf-cm-roads" mask="url(#${id}-fade)"><g mask="url(#${id}-ends)">`);
  // Roads of one width as one path, written once and drawn twice (<use>):
  // the outline, then the inside. Two elements a width instead of two a
  // road. The stroke's look is inherited (campus-map.scss, .pf-cm-roads);
  // non-scaling-stroke is set on the path, as it doesn't inherit.
  const byW = new Map();
  for (const r of rd) byW.set(f(r.wd), [...(byW.get(f(r.wd)) || []), r.d]);
  const widths = [...byW.keys()].sort((a, b) => b - a);
  out.push(`<defs>${widths.map((w) => `<path id="${id}-road${w}" vector-effect="non-scaling-stroke" d="${byW.get(w).join(' ')}"/>`).join('')}</defs>`);
  for (const w of widths) out.push(`<use class="pf-cm-road" href="#${id}-road${w}" stroke-width="${w + 2}"/>`);
  for (const w of widths) out.push(`<use class="pf-cm-road-in" href="#${id}-road${w}" stroke-width="${w}"/>`);
  out.push('</g></g>');

  // Campus Mounds: contour rings, each lifted to its height. Mound A (north)
  // and Mound B (south), about 60 m apart: B ~20 m east of Field House
  // Drive, A further in. Placed from aerial imagery against Hill and the
  // road, checked against the site's published coordinates (30.41506,
  // -91.18222, between the two). Each is sized to stay inside the park,
  // 1.5 m clear of its edge.
  const mpark = ways.find((w) => /Campus Mounds/.test(w.tags.name || ''));
  const mg = mpark.nd.map(ground), mc = centroid(mg);
  const segD = (p, a, b) => { const dx = b[0] - a[0], dy = b[1] - a[1], t = Math.max(0, Math.min(1, ((p[0] - a[0]) * dx + (p[1] - a[1]) * dy) / (dx * dx + dy * dy || 1))); return Math.hypot(p[0] - a[0] - t * dx, p[1] - a[1] - t * dy); };
  const edgeD = (p) => Math.min(...mg.map((a, i) => segD(p, a, mg[(i + 1) % mg.length])));
  const mounds = [[-55, 104], [-68, 47]].map((c) => [c[0], c[1], Math.min(13, edgeD(c) - 1.5) / 16]);
  const ring = (cx, cy, r, h) => { const a = []; for (let i = 0; i < 22; i++) { const t = i / 22 * Math.PI * 2; a.push(P([cx + r * Math.cos(t), cy + r * Math.sin(t)], h)); } return 'M' + pts(a) + ' Z'; };
  out.push(`<g class="pf-cm-mound" mask="url(#${id}-fade)">`);
  for (const [cx, cy, k] of mounds) for (let i = 0; i < 4; i++) out.push(`<path d="${ring(cx, cy, k * (16 - i * 3.6), k * i * 1.6)}"${i === 0 ? ' class="pf-cm-mound-foot"' : ''}/>`);
  out.push('</g>');

  // Trees in plan: seeded points in the lawns, clear of buildings and the
  // mounds' park. Lawns past the banner's own reach (only on the sheet) get
  // an eighth as many, so the far edges stay quiet.
  const trees = [];
  const r = rng(7);
  // The banner's own lawns first, so their seeded trees stay where they were.
  const lawnG = lawns.map((l) => l.nd.map(ground)).filter((x) => near(centroid(x), 1.6));
  for (const g of [...lawnG.filter((x) => inner(centroid(x), 1.6)), ...lawnG.filter((x) => !inner(centroid(x), 1.6))]) {
    if (pip(mc, g)) continue;
    const xs = g.map((p) => p[0]), ys = g.map((p) => p[1]);
    const [x0, x1, y0, y1] = [Math.min(...xs), Math.max(...xs), Math.min(...ys), Math.max(...ys)];
    const want = Math.abs(area2(g)) / 2 / 420 / (inner(centroid(g), 1.6) ? 1 : 8);
    for (let k = 0; k < want * 6 && trees.filter((t) => t.g === g).length < want; k++) {
      const p = [x0 + r() * (x1 - x0), y0 + r() * (y1 - y0)];
      if (!pip(p, g)) continue;
      if (trees.some((t) => Math.hypot(t.p[0] - p[0], t.p[1] - p[1]) < 15)) continue;
      if (blds.some((b) => pip(p, b.g) || Math.hypot(b.c[0] - p[0], b.c[1] - p[1]) < 10)) continue;
      if (mounds.some(([cx, cy]) => Math.hypot(cx - p[0], cy - p[1]) < 22)) continue;
      trees.push({ p, g, r: 5 + r() * 3 });
    }
  }
  // The big unnamed park northwest of Hill (left out of the lawns above):
  // unhatched, it was a dark hole at the top of the wide-screen column.
  // Really a rough box around Northgate's streets, Ion Baton Rouge and
  // West Campus (few of its houses are in OSM): trees in what is left
  // between its streets, buildings and lots, as in the yards there, thinning
  // to none over its last 60 m so its arbitrary border never shows. Its own
  // seed, after the lawns, so their trees stay where they were.
  const lineD = (p, g) => { let m = Infinity; for (let i = 1; i < g.length; i++) m = Math.min(m, segD(p, g[i - 1], g[i])); return m; };
  const roadG = allRoads.map((w) => ({ g: w.nd.map(ground), wd: roadW[w.tags.highway] }));
  const lotG = ways.filter((w) => w.tags.amenity === 'parking').map((w) => w.nd.map(ground));
  const rp = rng(11);
  for (const w of ways.filter((x) => x.tags.leisure === 'park' && !x.tags.name && x.nd.length > 3)) {
    const g = w.nd.map(ground);
    if (Math.abs(area2(g)) / 2 < 100000) continue;
    const xs = g.map((p) => p[0]), ys = g.map((p) => p[1]);
    const [x0, x1, y0, y1] = [Math.min(...xs), Math.max(...xs), Math.min(...ys), Math.max(...ys)];
    const want = Math.abs(area2(g)) / 2 / 420 / 6;
    let n = 0;
    for (let k = 0; k < want * 12 && n < want; k++) {
      const p = [x0 + rp() * (x1 - x0), y0 + rp() * (y1 - y0)];
      if (!pip(p, g) || rp() > Math.min(1, lineD(p, [...g, g[0]]) / 60)) continue;
      if (trees.some((t) => Math.hypot(t.p[0] - p[0], t.p[1] - p[1]) < 15)) continue;
      if (blds.some((b) => pip(p, b.g) || lineD(p, [...b.g, b.g[0]]) < 6)) continue;
      if (lotG.some((l) => pip(p, l) || lineD(p, l) < 6)) continue;
      if (roadG.some((rd) => lineD(p, rd.g) < rd.wd / 2 + 7)) continue;
      trees.push({ p, g, r: 5 + rp() * 3, park: true });
      n++;
    }
  }
  out.push(`<g class="pf-cm-tree" mask="url(#${id}-fade)">`);
  const treeIn = (t) => inCrop([P([t.p[0] - t.r, t.p[1] - t.r]), P([t.p[0] + t.r, t.p[1] + t.r])]);
  for (const t of trees.filter((x) => shows([P(x.p)]) && treeIn(x))) out.push(`<path d="${ring(t.p[0], t.p[1], t.r, 0)}"/>`);
  // Off the crop, one tree in three (picked by position, so the choice is
  // stable from build to build): the sheet's edges stay quiet. The big
  // park's trees are already sparse and reach past that limit, so all of
  // them show; the column's fade softens the far ones.
  const third = (t) => (Math.round(t.p[0] * 7 + t.p[1] * 13) % 3 + 3) % 3 === 0;
  const farTrees = trees.filter((x) => shows([P(x.p)]) && !treeIn(x) && (x.park || third(x) && inner(x.p, 1.6 * 2.6)));
  if (farTrees.length) out.push(`<path d="${farTrees.map((t) => ring(t.p[0], t.p[1], t.r, 0)).join(' ')}"/>`);
  out.push('</g>');

  // Volumes, back to front. --k: distance from Hill (0 to 1), for the
  // draw-in's stagger.
  const items = blds.map((b) => ({ b, depth: P(b.c)[1] + (b.base || 0) * 0.05 })).sort((a, b) => a.depth - b.depth);
  out.push(`<g class="pf-cm-vol" mask="url(#${id}-fade)">`);
  for (const { b } of items) {
    const isHill = b === hill;
    if (!shows(b.g.flatMap((p) => [P(p, b.base || 0), P(p, b.h)]))) continue;
    const g = b.exact ? b.g : simplify(b.g, isHill ? 40 : inner(b.c, 1.6 * 2.6) ? 10 : 60);
    const n = g.length;
    const dir = (i) => { const a = g[(i + n) % n], c = g[(i + 1 + n) % n]; const l = Math.hypot(c[0] - a[0], c[1] - a[1]) || 1; return [(c[0] - a[0]) / l, (c[1] - a[1]) / l]; };
    const vis = (i) => { const [de, dn] = dir(i); return dn * S30 + de * S25 > 0; }; // outward normal (dn, -de) faces the viewer
    // A vertical edge only where the outline turns more than 30deg or a lit
    // wall meets a hidden one.
    const edgeAt = (i) => { if (vis(i - 1) !== vis(i)) return true; const [a1, b1] = dir(i - 1), [a2, b2] = dir(i); return a1 * a2 + b1 * b2 < Math.cos(Math.PI / 6); };
    const walls = [];
    for (let i = 0; i < n; i++) {
      if (!vis(i)) continue;
      const a = g[i], c = g[(i + 1) % n];
      walls.push({ a, c, va: edgeAt(i), vc: edgeAt((i + 1) % n), d: P([(a[0] + c[0]) / 2, (a[1] + c[1]) / 2])[1] });
    }
    walls.sort((x, y) => x.d - y.d);
    const k = Math.round(Math.min(1, Math.hypot(b.c[0] - hill.c[0], b.c[1] - hill.c[1]) / (Rv * 1.5)) * 100) / 100;
    // Off the crop (wide screens only): the block as two paths and no group,
    // so the wide sheet costs two elements a building. Its lit walls filled
    // and outlined as one, then its roof over them, which hides the walls'
    // lines behind it (a notch's back wall). A curved wall split in two
    // shows its joint as a faint line; these blocks are simplified and
    // drawn faint, so it doesn't read.
    if (!isHill && !inCrop(b.g.flatMap((p) => [P(p, b.base || 0), P(p, b.h)]))) {
      const quads = walls.map((wl) => `M${pts([P(wl.a, b.base || 0), P(wl.c, b.base || 0), P(wl.c, b.h), P(wl.a, b.h)])} Z`);
      if (quads.length) out.push(`<path class="pf-cm-b pf-cm-roof" style="--k:${k}" d="${quads.join(' ')}"/>`);
      out.push(`<path class="pf-cm-b pf-cm-roof" style="--k:${k}" d="M${pts(g.map((p) => P(p, b.h)))} Z"/>`);
      continue;
    }
    out.push(`<g class="pf-cm-b${isHill ? ' pf-cm-hill' : ''}" style="--k:${k}">`);
    // Hill's halo: a blurred copy of its block in the ground's color, under
    // it and inside its group so it rises with it. The lines that run up to
    // the gold fade out first; the buildings drawn later (Allen) stay on top.
    if (isHill) out.push(`<use class="pf-cm-halo" href="#${id}-hill" filter="url(#${id}-halo)"/>`, `<g id="${id}-hill">`);
    for (const wl of walls) {
      const q = [P(wl.a, b.base || 0), P(wl.c, b.base || 0), P(wl.c, b.h), P(wl.a, b.h)];
      out.push(`<path class="pf-cm-wall" d="M${pts(q)} Z"/>`);
      // Hill's walls hatched in the accent; its courtyard wall too (only the
      // north wing's shows from this angle), which gives that wing its depth.
      if (isHill) out.push(`<path class="pf-cm-wall-hatch" d="M${pts(q)} Z" fill="url(#${id}-hatch)"/>`);
      let e = `M${pts([q[0], q[1]])}`;
      if (wl.va) e += ` M${pts([q[0], q[3]])}`;
      if (wl.vc) e += ` M${pts([q[1], q[2]])}`;
      out.push(`<path class="pf-cm-edge" d="${e}"/>`);
    }
    const roof = 'M' + pts(g.map((p) => P(p, b.h))) + ' Z';
    out.push(`<path class="pf-cm-roof" d="${roof}"/>`);
    if (isHill) out.push(`<path class="pf-cm-roof-hatch" d="${roof}" fill="url(#${id}-hatch)"/>`, '</g>');
    out.push('</g>');
  }
  out.push('</g>');

  // Names.
  const lab = [];
  let hillName = '';
  const stand = (p, h, text, extra = '', start = false) => {
    const [x, y] = P(p, h);
    // Stacked names are left-aligned, as the floor map's two-line room
    // names; the block is shifted half its longest line left so it stays
    // over the building (unless it starts at the point).
    const lines = text.split('|');
    const size = /is-hill/.test(extra) ? 24 : 19;
    const w = Math.max(...lines.map((t) => t.length)) * size * 0.93;
    const body = lines.length > 1 ? lines.map((t, i) => `<tspan x="${start ? 0 : f(-w / 2)}" dy="${i ? '1.15em' : -(lines.length - 1) * 1.15 + 'em'}">${t}</tspan>`).join('') : text;
    if (lines.length > 1) extra += ' is-stack';
    // Hill's name: the same halo, first in the names, in place of the hard
    // stroke the other names keep (campus-map.scss).
    const hill = /is-hill/.test(extra);
    const tag = `<text${hill ? ` id="${id}-hill-name"` : ''} class="pf-cm-label pf-cm-stand${extra}" transform="translate(${f(x)} ${f(y)}) rotate(-25) skewX(-25)">${body}</text>`;
    // Hill's name rises into place from behind its roof (campus-map.scss):
    // its own group, clipped to what lies above Hill's roofline, ahead of
    // the other names so their strokes stay on top of its halo.
    if (hill) hillName = `<g class="pf-cm-hill-name" clip-path="url(#${id}-hill-clip)"><g class="pf-cm-hill-rise"><use class="pf-cm-halo" href="#${id}-hill-name" filter="url(#${id}-halo)"/>${tag}</g></g>`;
    else lab.push(tag);
  };
  const lie = (p, text, extra = '') => {
    const [x, y] = P(p);
    lab.push(`<text class="pf-cm-label pf-cm-lie${extra}" transform="translate(${f(x)} ${f(y)}) rotate(-25) skewX(35)">${text}</text>`);
  };
  // A street name painted on its street: snapped to the nearest point of the
  // centerline, its baseline along the road's bearing there (over ~30 m, so
  // a kink doesn't tilt it). For a road due north this is exactly
  // rotate(-25) skewX(35).
  const dirP = ([de, dn]) => [dn * C25 + de * C30, -dn * S25 + de * S30];
  const road = (name, at, text, extra = '') => {
    const lines = ways.filter((w) => w.tags.highway && w.tags.name === name).map((w) => w.nd.map(ground));
    let best = null;
    for (const g of lines) {
      for (let i = 0; i < g.length - 1; i++) {
        const [a, c] = [g[i], g[i + 1]], dx = c[0] - a[0], dy = c[1] - a[1], L2 = dx * dx + dy * dy || 1;
        const t = Math.max(0, Math.min(1, ((at[0] - a[0]) * dx + (at[1] - a[1]) * dy) / L2));
        const q = [a[0] + t * dx, a[1] + t * dy], d = Math.hypot(q[0] - at[0], q[1] - at[1]);
        if (!best || d < best.d) best = { d, q, g, i };
      }
    }
    if (!best) return;
    const walk = (g, i, q, dist, step) => {
      let p = q, k = step > 0 ? i + 1 : i, left = dist;
      while (k >= 0 && k < g.length) {
        const seg = Math.hypot(g[k][0] - p[0], g[k][1] - p[1]);
        if (seg >= left) { const rr = left / seg; return [p[0] + (g[k][0] - p[0]) * rr, p[1] + (g[k][1] - p[1]) * rr]; }
        left -= seg; p = g[k]; k += step;
      }
      return p;
    };
    const p0 = walk(best.g, best.i, best.q, 15, -1), p1 = walk(best.g, best.i, best.q, 15, 1);
    let u = [p1[0] - p0[0], p1[1] - p0[1]]; const ul = Math.hypot(...u); u = [u[0] / ul, u[1] / ul];
    if (dirP(u)[0] < 0) u = [-u[0], -u[1]]; // read left to right
    const dn = [u[1], -u[0]]; // down the letters: toward the viewer
    const c1 = dirP(u), c2 = dirP(dn).map((v) => v * 1.22);
    const [x, y] = P(best.q);
    lab.push(`<text class="pf-cm-label pf-cm-lie pf-cm-street${extra}" dy=".36em" transform="matrix(${f3(c1[0])} ${f3(c1[1])} ${f3(c2[0])} ${f3(c2[1])} ${f(x)} ${f(y)})">${text}</text>`);
  };
  const byName = (nm) => blds.find((b) => (b.w.tags.name || '') === nm);
  for (const L of cfg.labels) {
    if (L.kind === 'stand') {
      const b = L.id ? blds.find((x) => x.w.id === L.id) : byName(L.name);
      if (!b) throw new Error(`No building for ${L.text}`);
      stand(L.at || b.c, (L.h ?? b.h) + 5, L.text, L.cls || '', L.start);
    }
    else if (L.road) road(L.road, L.at, L.text, L.cls || '');
    else lie(L.at, L.text, L.cls || '');
  }
  // What lies above Hill's roofline: everything over the top of its block's
  // outline (the upper side of the hull of its roof and base corners), and
  // level with its two ends beyond them. Hill's name is clipped to it.
  const hb = byName('Hill Memorial Library');
  const hp = [...hb.g.map((q) => P(q, hb.h)), ...hb.g.map((q) => P(q))].sort((a, b) => a[0] - b[0] || a[1] - b[1]);
  const up = [];
  for (const q of hp) {
    while (up.length > 1) {
      const [a, b] = up.slice(-2);
      if ((b[0] - a[0]) * (q[1] - a[1]) - (b[1] - a[1]) * (q[0] - a[0]) <= 0) up.pop();
      else break;
    }
    up.push(q);
  }
  const far = W * 4;
  const hillClip = [[-far, -far], [far, -far], [far, up[up.length - 1][1]], ...up.slice().reverse(), [-far, up[0][1]]];
  const fadeC = P([fe, fn]);
  const defs = `<defs>
<pattern id="${id}-lawn" patternUnits="userSpaceOnUse" width="10" height="5"><rect class="pf-cm-lawn-line" y="2" width="10" height="1"/></pattern>
<pattern id="${id}-lot" patternUnits="userSpaceOnUse" width="6" height="6"><circle class="pf-cm-lot-dot" cx="1.5" cy="1.5" r=".8"/><circle class="pf-cm-lot-dot" cx="4.5" cy="4.5" r=".8"/></pattern>
<pattern id="${id}-hatch"patternUnits="userSpaceOnUse" width="10" height="4"><rect class="pf-cm-hatch-line" y="1.4" width="10" height="1.2"/></pattern>
<radialGradient id="${id}-endg"><stop offset=".2" stop-color="#000"/><stop offset="1" stop-color="#fff"/></radialGradient>
<radialGradient id="${id}-fade-g" gradientUnits="userSpaceOnUse" cx="${f(fadeC[0])}" cy="${f(fadeC[1])}" r="${f(W * 0.52)}" gradientTransform="translate(${f(fadeC[0])} ${f(fadeC[1])}) scale(1 .72) translate(${f(-fadeC[0])} ${f(-fadeC[1])})"><stop offset=".5" stop-color="#fff"/><stop offset="1" stop-color="#000"/></radialGradient>
<mask id="${id}-fade" maskUnits="userSpaceOnUse" x="0" y="0" width="${W}" height="${H}"><rect width="${W}" height="${H}" fill="url(#${id}-fade-g)"/></mask>
<clipPath id="${id}-hill-clip" clipPathUnits="userSpaceOnUse"><path d="M${pts(hillClip)} Z"/></clipPath>
<filter id="${id}-halo" x="-40%" y="-40%" width="180%" height="180%" color-interpolation-filters="sRGB"><feMorphology in="SourceAlpha" operator="dilate" radius="5"/><feGaussianBlur stdDeviation="6"/><feComponentTransfer result="a"><feFuncA type="linear" slope="1.8"/></feComponentTransfer><feFlood class="pf-cm-halo-ink"/><feComposite in2="a" operator="in"/></filter>
</defs>`;
  // Where Hill stands in the crop (drawing units from its top left), so the
  // wide-screen column can pin it (campus-map.scss) while the rest of the
  // sheet spills out of the viewBox.
  const [hx, hy] = pinP;
  const pin =cfg.sheet ? ` style="--pf-cm-hx: ${f(hx - cfg.crop[0])}; --pf-cm-hy: ${f(hy - cfg.crop[1])}"` : '';
  return `<svg class="pf-cm${cfg.sheet ? ' pf-cm--sheet' : ''}" viewBox="${cfg.crop.join(' ')}"${pin} aria-hidden="true" focusable="false">${defs}\n${out.join('\n')}\n${hillName}<g class="pf-cm-labels">${lab.join('')}</g></svg>`;
}

const header = `{#
/**
 * @file
 * Hill Memorial Library on the LSU campus: the Special Collections "Find us"
 * banner's drawing (includes/landing.html.twig, hero_map_banner;
 * _palefire_hero_map_banner()). Decoration: the banner's words say it.
 *
 * GENERATED by build/hill-campus-map/build.js from OpenStreetMap data
 * (build/hill-campus-map/osm-extract.json). Edit the script, not this file.
 * Styles: scss/components/_campus-map.scss.
 *
 * Variables:
 * - uid: unique per page; the drawing's masks and patterns are ids.
 *
 * Map data © OpenStreetMap contributors, ODbL 1.0
 * (https://www.openstreetmap.org/copyright): credited on the page, under
 * Hours and directions, where the banner links.
 */
#}
`;
const svg = build(CFG);
fs.writeFileSync(OUT, header + svg + '\n');
console.log(`${path.relative(process.cwd(), OUT)}: ${svg.length} bytes`);
