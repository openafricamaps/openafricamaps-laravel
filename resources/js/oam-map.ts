/**
 * Opens an `OamMap` in each `<x-oam-map>` of the page.
 *
 * `pnpm build:laravel` turns this file, the JavaScript SDK and its map engine
 * into `resources/dist/oam-map.js`.
 */
import {
  OamClient,
  type CoordinateInput,
  type OamMapTheme,
} from '../../../sdk/src';
import {
  OamMap,
  type LineGeometry,
  type OamLine,
  type OamMarker,
  type OamZone,
  type ZoneGeometry,
} from '../../../sdk/src/map';

/** What `View/Map.php` writes in the page. */
interface Settings {
  url: string;
  /** The public key. */
  key: string | null;
  theme: OamMapTheme;
  lang: string | null;
  label: string | null;
  center: [latitude: number, longitude: number] | null;
  zoom: number | null;
  markers: Array<OamMarker & { point: [number, number] }>;
  lines: Array<OamLine & { points: LineGeometry }>;
  zones: Array<OamZone & { rings: ZoneGeometry }>;
  position: [latitude: number, longitude: number] | null;
}

type MapElement = HTMLElement & { oamMap?: OamMap };

/** The whole continent, for a map told nothing. */
const AFRICA = { center: [2, 17], zoom: 2.5 } as const;
/** Closer, a map of one point would show no street name around it. */
const CLOSEST = 15;

const opened = new Set<MapElement>();

function open(element: MapElement): void {
  const settings = JSON.parse(element.dataset.oamMap!) as Settings;
  const { center, zoom, markers, lines, zones, position } = settings;
  const content = [
    ...markers.map(({ point }) => [point[1], point[0]]),
    ...lines.flatMap(({ points }) => points.coordinates),
    ...zones.flatMap(({ rings }) =>
      rings.type === 'Polygon'
        ? rings.coordinates.flat()
        : rings.coordinates.flat(2),
    ),
    ...(position ? [[position[1], position[0]]] : []),
  ] as LineGeometry['coordinates'];
  const around = !center && content.length > 0;

  const map = new OamMap(
    element.querySelector<HTMLElement>('.oam-map-canvas')!,
    {
      client: new OamClient({
        baseUrl: settings.url,
        apiKey: settings.key ?? undefined,
      }),
      center:
        center ??
        (around
          ? ([content[0][1], content[0][0]] satisfies CoordinateInput)
          : AFRICA.center),
      zoom: zoom ?? (center || around ? undefined : AFRICA.zoom),
      theme: settings.theme,
      lang: settings.lang ?? undefined,
      label: settings.label ?? undefined,
    },
  );
  element.oamMap = map;
  opened.add(element);
  map.setZones(zones);
  map.setLines(lines);
  map.setMarkers(markers);
  map.setPosition(position);
  map.maplibre?.addControl(zoomButtons(map, element), 'top-right');
  if (around) {
    void map.fit(
      { type: 'LineString', coordinates: content },
      { durationMs: 0 },
    );
    const closest = zoom ?? CLOSEST;
    if (map.maplibre && map.maplibre.getZoom() > closest) {
      map.maplibre.setZoom(closest);
    }
  }
  element.dispatchEvent(
    new CustomEvent('oam-map:created', { bubbles: true, detail: { map } }),
  );
}

/** For those who have no wheel and no second finger. */
function zoomButtons(map: OamMap, element: HTMLElement) {
  const box = document.createElement('div');
  box.className = 'maplibregl-ctrl maplibregl-ctrl-group';
  const lang =
    element.closest('[lang]')?.getAttribute('lang') ?? navigator.language;
  const french = /^fr\b/i.test(lang);
  for (const [name, levels, title] of [
    ['in', 1, french ? 'Zoomer' : 'Zoom in'],
    ['out', -1, french ? 'Dézoomer' : 'Zoom out'],
  ] as const) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = `maplibregl-ctrl-zoom-${name}`;
    button.title = title;
    button.setAttribute('aria-label', title);
    const icon = document.createElement('span');
    icon.className = 'maplibregl-ctrl-icon';
    icon.setAttribute('aria-hidden', 'true');
    button.append(icon);
    button.addEventListener('click', () => void map.zoomBy(levels));
    box.append(button);
  }
  return { onAdd: () => box, onRemove: () => box.remove() };
}

/**
 * Opens the maps added to the page, and closes those taken out of it: a browser
 * only keeps a few maps alive.
 */
function refresh(): void {
  for (const element of opened) {
    if (element.isConnected) continue;
    element.oamMap?.destroy();
    opened.delete(element);
  }
  for (const element of document.querySelectorAll<MapElement>(
    '[data-oam-map]',
  )) {
    if (opened.has(element)) continue;
    try {
      open(element);
    } catch (error) {
      // One map that cannot open does not stop the others.
      console.error(error);
    }
  }
}

Object.assign(globalThis, { OamMaps: { refresh, OamMap, OamClient } });
// A module runs once the page is read.
refresh();
