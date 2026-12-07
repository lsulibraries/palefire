/**
 * OSM extract for the campus map (build/hill-campus-map/build.js).
 *
 * Reads an OpenStreetMap XML download of the area around Hill Memorial
 * Library and keeps only what the drawing uses: buildings, parks and lawns,
 * parking lots and roads within ~1300 m of Hill (the wide-screen sheet's reach), with the tags the build
 * reads. Writes osm-extract.json next to this file.
 *
 * Refresh (OSM API, no key; the bbox is lon/lat, west,south,east,north):
 *   curl -o map.osm "https://api.openstreetmap.org/api/0.6/map?bbox=-91.1930,30.4045,-91.1695,30.4250"
 *   node build/hill-campus-map/extract.js map.osm
 *   node build/hill-campus-map/build.js
 *
 * Map data (c) OpenStreetMap contributors, ODbL 1.0
 * (https://www.openstreetmap.org/copyright). The drawing credits it.
 */
const fs = require('fs');
const path = require('path');

const src = process.argv[2];
if (!src) {
  console.error('Usage: node build/hill-campus-map/extract.js <map.osm>');
  process.exit(1);
}
const xml = fs.readFileSync(src, 'utf8');

const nodes = {};
for (const m of xml.matchAll(/<node id="(\d+)"[^>]*lat="([-\d.]+)" lon="([-\d.]+)"/g)) {
  nodes[m[1]] = [+(+m[2]).toFixed(7), +(+m[3]).toFixed(7)];
}

const ROADS = ['primary', 'primary_link', 'tertiary', 'unclassified', 'residential', 'service'];
const KEEP = ['name', 'building', 'building:levels', 'leisure', 'landuse', 'amenity', 'highway', 'service', 'area', 'junction', 'oneway'];
// Hill's middle, and ~1300 m around it (the sheet's far corners).
const LAT0 = 30.41440, LON0 = -91.18150;
const near = ([lat, lon]) => Math.hypot((lat - LAT0) * 110574, (lon - LON0) * 111320 * Math.cos(LAT0 * Math.PI / 180)) < 1300;

const ways = [];
for (const m of xml.matchAll(/<way id="(\d+)"[^>]*>([\s\S]*?)<\/way>/g)) {
  const tags = {};
  for (const t of m[2].matchAll(/<tag k="([^"]+)" v="([^"]*)"/g)) {
    tags[t[1]] = t[2].replace(/&amp;/g, '&');
  }
  const wanted = tags.building
    || (tags.leisure === 'park') || (tags.landuse === 'grass') || (tags.amenity === 'parking')
    || ROADS.includes(tags.highway);
  // Stadiums that are only grounds (Tiger Stadium, the track) are left out;
  // a stadium that is a building (the Maravich Assembly Center) is drawn.
  if (!wanted || tags.leisure === 'stadium' && !tags.building) {
    continue;
  }
  const nd = [...m[2].matchAll(/<nd ref="(\d+)"/g)].map((a) => nodes[a[1]]).filter(Boolean);
  if (nd.length < 2 || !nd.some(near)) {
    continue;
  }
  const kept = {};
  for (const k of KEEP) {
    if (k in tags) {
      kept[k] = tags[k];
    }
  }
  ways.push({ id: m[1], nd, tags: kept });
}

const out = path.join(__dirname, 'osm-extract.json');
fs.writeFileSync(out, JSON.stringify({
  source: 'OpenStreetMap contributors, ODbL 1.0, https://www.openstreetmap.org/copyright',
  extracted: new Date().toISOString().slice(0, 10),
  ways,
}) + '\n');
console.log(`${ways.length} ways -> ${path.relative(process.cwd(), out)}`);
