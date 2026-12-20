/* Omada – gemeinsame Anzeige der Ports für Switch und Gateway: Zustand (Farbe), Anschlussart, Schild, Detail-Liste.
   Die Skripte switch.js und gateway.js übergeben je Port eine Beschreibung:
   {port, off (laut Konfiguration abgeschaltet), enable (true/false/null = nicht bekannt), link (null = nicht bekannt), speed (Mbit/s), duplex (1 halb, 2 voll),
    phys (0 RJ45, 1 SFP, 2 SFP+, 3 Combo, null unbekannt), kind ('wan'|'lan'|'usb'|''), internet (nur WAN),
    lag (null = kein LAG, 0 = LAG ohne bekannte Nummer, sonst Nummer), lagPorts, lagType}
   Farben nach Bedeutung: grün = Link, gelb = Link nur mit 10/100 Mbit/s oder Halbduplex, Fehler = WAN mit Link ohne Internet,
   grau = kein Link bzw. abgeschaltet. Keine Farbe je Geschwindigkeit, der Wert steht als Text dabei. */
(function () {
  'use strict';
  const OT = window.OT;
  const P = OT.ports = {};

  // Langsame Verbindung: unter 1 Gbit/s oder Halbduplex. Unbekannte Geschwindigkeit gilt nicht als langsam.
  P.slow = p => !!p.link && ((typeof p.speed === 'number' && p.speed > 0 && p.speed < 1000) || p.duplex === 1);
  // Zustand als Rolle der CSS-Klassen: inactive, '' (kein Link), error, warning, ok
  P.state = p => p.off ? 'inactive' : (!p.link ? '' : ((p.kind === 'wan' && p.internet === false) ? 'error' : (P.slow(p) ? 'warning' : 'ok')));
  P.dot = cls => '<span class="dot' + (cls ? ' ' + cls : '') + '"></span>';
  // Anschlussart, leer wenn der Controller sie nicht liefert
  P.conn = p => p.kind === 'usb' ? OT.T('USB') : (['RJ45', 'SFP', 'SFP+', OT.T('Combo')][p.phys] || '');
  const hasLag = p => typeof p.lag === 'number';
  P.lagText = p => hasLag(p) ? OT.T('LAG') + (p.lag > 0 ? ' ' + p.lag : '') : '';
  const members = p => Array.isArray(p.lagPorts) && p.lagPorts.length ? OT.F('Ports %s', p.lagPorts.join(', ')) : '';
  // Schild über der Buchse nur bei Besonderheiten: WAN, sonst LAG, sonst Anschlussart (RJ45 ohne Schild)
  P.tag = p => p.kind === 'wan' ? OT.T('WAN') : (P.lagText(p) || (p.kind !== 'usb' && p.phys === 0 ? '' : P.conn(p)));
  P.speed = p => p.link && !p.off ? OT.speed(p.speed) + (p.duplex === 1 ? ' ' + OT.T('half duplex') : '') : '';
  // Nebenzeile der Portliste: Anschlussart, Geschwindigkeit, LAG mit Mitgliedern
  P.line = p => [P.conn(p), P.speed(p).trim(), P.lagText(p) + (members(p) ? ' (' + members(p) + ')' : '')].filter(Boolean);

  // Frontpanel: Schild (nur wenn vorhanden) und Buchse; die Ports sind im Panel unten ausgerichtet
  P.jack = p => {
    const tag = P.tag(p);
    return (tag ? '<span class="kind">' + OT.esc(tag) + '</span>' : '') +
      (p.kind === 'usb' ? '<span class="jack usb">' + OT.icon('plug') + '</span>' : '<span class="jack"></span>');
  };
  P.classes = p => ['port', p.kind || '', (p.phys === 1 || p.phys === 2) ? 'sfp' : '', P.state(p)].filter(Boolean).join(' ');

  // Detail-Zeile für Port-Fenster und Tooltip: [Rolle des Punkts, Bezeichnung, Wert]
  // Zeilen, die Switch und Gateway gemeinsam haben
  P.facts = p => {
    const rows = [];
    if (p.kind !== 'usb') {
      if (typeof p.enable === 'boolean') rows.push([p.enable ? 'on' : '', OT.T('Port active'), p.enable ? OT.T('On') : OT.T('Off')]);
      if (!p.off) rows.push([p.link ? 'ok' : '', OT.T('Link'), p.link === null ? OT.T('Unknown') : (p.link ? OT.T('Connected') : OT.T('No link'))]);
      if (P.speed(p).trim()) rows.push([P.slow(p) ? 'warning' : 'ok', OT.T('Speed'), P.speed(p).trim()]);
    }
    const type = [p.kind === 'wan' ? OT.T('WAN') : (p.kind === 'lan' ? OT.T('LAN') : ''), P.conn(p)].filter(Boolean).join(' · ');
    if (type) rows.push([p.kind === 'wan' ? 'info' : 'neutral', OT.T('Type'), type]);
    if (hasLag(p)) {
      rows.push(['neutral', P.lagText(p), [members(p), p.lagType === 1 ? OT.T('Static') : (p.lagType > 1 ? 'LACP' : '')].filter(Boolean).join(' · ') || OT.T('On')]);
    }
    return rows;
  };
  P.factsHtml = rows => '<div class="pfacts">' + rows.map(([cls, label, value]) => P.dot(cls) + '<span class="muted">' + OT.esc(label) + '</span><span>' + OT.esc(value) + '</span>').join('') + '</div>';

  // Tooltip mit den Details des Ports. Das Skript des Moduls liefert über P.tip(Port) Überschrift und Zeilen: {head, rows}.
  // Eigenes Element statt title, weil title keine Farben kann; nur bei Zeigegeräten mit Hover (nicht auf Touch).
  P.tip = () => null;
  const tip = document.createElement('div');
  tip.className = 'tip';
  tip.hidden = true;
  document.body.appendChild(tip);
  let current = null;
  const canHover = !window.matchMedia || window.matchMedia('(hover: hover)').matches;
  const hide = () => { current = null; tip.hidden = true; };
  function show(el) {
    const info = P.tip(el.dataset.tip);
    if (!info) { hide(); return; }
    current = el.dataset.tip;
    tip.innerHTML = '<div class="sheethead">' + OT.esc(info.head) + '</div>' + P.factsHtml(info.rows);
    tip.hidden = false;
    // Unter dem Port, sonst darüber; passt beides nicht, in den sichtbaren Bereich geschoben
    const r = el.getBoundingClientRect(), w = tip.offsetWidth, h = tip.offsetHeight, gap = 6;
    let y = r.bottom + gap;
    if (y + h > window.innerHeight - 4 && r.top - gap - h >= 4) y = r.top - gap - h;
    tip.style.left = Math.max(4, Math.min(r.left + r.width / 2 - w / 2, window.innerWidth - w - 4)) + 'px';
    tip.style.top = Math.max(4, Math.min(y, window.innerHeight - h - 4)) + 'px';
  }
  if (canHover) {
    const app = document.getElementById('app');
    app.addEventListener('mouseover', e => {
      const el = e.target.closest('[data-tip]');
      if (!el || app.querySelector('.dialog')) { hide(); return; }
      if (current !== el.dataset.tip) show(el);
    });
    document.documentElement.addEventListener('mouseleave', hide);
    app.addEventListener('click', hide);
    app.addEventListener('scroll', hide, true);
    // Neue Daten: Tooltip des Ports unter dem Zeiger mit den neuen Werten zeigen
    OT.afterRender = root => {
      if (current === null) return;
      const el = root.querySelector('[data-tip="' + current + '"]');
      if (el) show(el); else hide();
    };
  }
})();
