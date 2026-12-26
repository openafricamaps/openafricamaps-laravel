// Records what the Google Maps and Mapbox adapters of the TypeScript SDK send
// and answer, for `tests/AdaptersTest.php`. Run it after any change to them,
// with Node.js 22.15 or later:
//   node --experimental-transform-types sdks/laravel/tool/record-adapters.mjs
import { readFileSync, writeFileSync } from 'node:fs';
import { registerHooks } from 'node:module';
import { join, resolve } from 'node:path';

const here = resolve(import.meta.dirname, '..');

// The sources import './errors', without the extension Node.js wants.
registerHooks({
  resolve: (specifier, context, next) =>
    next(
      /^\.\.?\//.test(specifier) && !/\.[a-z]+$/.test(specifier) ? `${specifier}.ts` : specifier,
      context,
    ),
});
const sdk = join(here, '../sdk/src');
const load = (file) => import(`file:///${join(sdk, file).replaceAll('\\', '/')}`);
const { OamClient } = await load('client.ts');
const { GoogleMapsAdapter } = await load('adapters/google-maps.ts');
const { MapboxAdapter } = await load('adapters/mapbox.ts');

const samples = JSON.parse(readFileSync(join(here, 'src/Testing/samples.json'), 'utf8'));
const answer = (name, change = (data) => data, meta = {}) => ({
  data: change(structuredClone(samples[name].data)),
  meta: { ...samples[name].meta, ...meta },
  attribution: [],
});

const found = (items) => {
  const [first] = items;
  return [
    first,
    { ...first, name: 'Rue 14', displayName: 'Rue 14, Hamdallaye, Bamako', source: 'osm' },
    { ...first, name: '7C4HJXQW+MV', type: 'plus_code' },
    { ...first, name: 'Nowhere', location: null },
  ];
};
const suggestions = (items) => [
  ...items,
  { ...items[0], name: 'Mosquée', displayName: 'Grande Mosquée, Bamako', matchedSubstrings: undefined },
  { ...items[0], id: null, displayName: undefined },
];
const places = (items) => [
  { ...items[0], address: 'Rue 14', isOpenNow: true },
  { ...items[0], isOpenNow: false, category: null },
  { ...items[0], geo: { country: null, area: null, locality: null } },
];
const fallback = {
  modeFallback: { requested: 'motorcycle', used: 'driving', message: 'Computed for a car.' },
};
const holes = (data) => ({ ...data, durations: [[0, null], [95.5, 0]], distances: [[0, null], [874, 0]] });
const doubt = (data) => ({
  ...data,
  verdict: 'TO_CONFIRM',
  place: null,
  parts: [
    { ...data.parts[0], status: 'CORRECTED' },
    { ...data.parts[0], status: 'AMBIGUOUS' },
  ],
});

const A = { lat: 12.6392, lng: -8.0028 };
const B = { lat: 12.65, lng: -7.98 };
const a = [-8.0028, 12.6392];
const b = [-7.98, 12.65];
const c = [-7.99, 12.645];

// Same names on both sides: these objects are the named arguments of PHP.
const cases = [
  ['google', 'geocode', { address: 'Rue 14', region: 'ml', language: 'pt-BR' }, answer('geocode', found)],
  ['google', 'geocode', { address: 'nothing' }, answer('geocode', () => [])],
  ['google', 'reverseGeocode', { latlng: A, language: 'fr' }, answer('reverse')],
  ['google', 'placeAutocomplete', { input: 'phar', location: A, region: 'ml', language: 'fr_ML' }, answer('autocomplete', suggestions)],
  ['google', 'placeAutocomplete', { input: 'ph' }, answer('autocomplete', () => [])],
  ['google', 'nearbySearch', { location: A, radius: 500, type: 'pharmacie', keyword: 'fleuve', opennow: true }, answer('places', places)],
  ['google', 'nearbySearch', { location: A }, answer('places', () => [])],
  ['google', 'placeDetails', { place_id: 'n1' }, answer('place')],
  ['google', 'placeDetails', { place_id: 'n1' }, answer('place', (data) => ({ ...data, contact: { phone: '+223 20', website: 'https://example.org' } }))],
  ['google', 'validateAddress', { address: { addressLines: ['Rue 14', 'Bamako'], regionCode: 'ml' } }, answer('validateAddress')],
  ['google', 'validateAddress', { address: { addressLines: ['Rue 14'] } }, answer('validateAddress', doubt)],
  ['google', 'validateAddress', { address: { addressLines: ['x'] } }, answer('validateAddress', (data) => ({ ...data, verdict: 'NOT_FOUND', location: null, suggestedAddress: null, place: null, parts: [{ ...data.parts[0], status: 'NOT_FOUND' }] }))],
  ['google', 'timezone', { location: A, timestamp: 1757000000, language: 'fr-FR' }, answer('timeZone', (data) => ({ ...data, utcOffsetMinutes: 90 }))],
  ['google', 'directions', { origin: A, destination: B, mode: 'motorcycle', language: 'fr' }, answer('navigation', undefined, fallback)],
  ['google', 'directions', { origin: '12.6392,-8.0028', destination: [12.65, -7.98] }, answer('directions')],
  ['google', 'directions', { origin: A, destination: B, mode: 'bicycling' }, answer('navigation', (data) => ({ ...data, routes: [] }))],
  ['google', 'distanceMatrix', { origins: [A, B], destinations: [A, B], mode: 'walking' }, answer('matrix', holes)],
  ['google', 'staticMapUrl', { center: A, zoom: 13, size: '600x400', markers: ['12.6392,-8.0028,#E63946,A', '12.65,-7.98'] }, null],
  ['mapbox', 'forwardGeocode', { query: 'Rue 14', country: 'ml', proximity: a, language: 'fr-FR', limit: 3 }, answer('geocode', found)],
  ['mapbox', 'reverseGeocode', { lngLat: a, language: 'en-US' }, answer('reverse')],
  ['mapbox', 'getDirections', { waypoints: [a, b], profile: 'driving-traffic', language: 'fr' }, answer('navigation')],
  ['mapbox', 'getDirections', { waypoints: [a, b], alternatives: true, language: 'fr' }, answer('directions')],
  ['mapbox', 'getDirections', { waypoints: [a, c, b], profile: 'cycling', language: 'fr' }, answer('directions')],
  ['mapbox', 'getIsochrone', { coordinates: a, contoursMinutes: [5, 10], profile: 'walking' }, answer('isochrone', (data) => ({ ...data, features: [...data.features, { ...data.features[0], geometry: null }] }))],
  ['mapbox', 'getMatrix', { coordinates: [a, b, c], sources: [0], destinations: [2, 1] }, answer('matrix', holes)],
  ['mapbox', 'getMatrix', { coordinates: [a, b], profile: 'cycling' }, answer('matrix')],
  ['mapbox', 'getOptimization', { waypoints: [a, b, c], profile: 'driving-traffic', roundtrip: false }, answer('optimize')],
];

const recorded = [];
for (const [adapter, method, args, given] of cases) {
  let request = null;
  const client = new OamClient({
    baseUrl: 'https://maps.example.org',
    fetch: (url, init) => {
      request = { method: init.method, url, body: init.body ? JSON.parse(init.body) : null };
      return Promise.resolve({ ok: true, json: () => Promise.resolve(structuredClone(given)) });
    },
  });
  const target = adapter === 'google' ? new GoogleMapsAdapter(client) : new MapboxAdapter(client);
  const result = await (args.lngLat ? target[method](args.lngLat, args) : target[method](args));
  recorded.push({ adapter, method, args, answer: given, request, result });
}
writeFileSync(
  join(here, 'tests/fixtures/adapters.json'),
  `[\n${recorded.map((one) => JSON.stringify(one)).join(',\n')}\n]\n`,
);
console.log(`${recorded.length} calls recorded.`);
