/* Omada – Kachel der Site: Topologie (Baum von oben nach unten), Kennzahlen, SSID-Schalter und letzter Alarm.
   Daten (GetTileData): topology {nodes, edges}, Statusvariablen apsConnected, apsDisconnected, switchesConnected,
   switchesDisconnected, alerts, alertsOpen, lastAlert, lastEvent und ssids (Liste von Statusvariablen),
   alertList {open, recent} mit [{id, time, text, level, key}] für das Alarmfenster. */
(function () {
  'use strict';
  const OT = window.OT;
  // Symbole je Gerätetyp (Font Awesome)
  const ICONS = { gateway: 'router', switch: 'network-wired', ap: 'wifi', 'omada controller': 'server', olt: 'network-wired' };
  // Reihenfolge der Wurzeln: Gateway oben links, dann Switches
  const ORDER = { gateway: 0, switch: 1, ap: 2, 'omada controller': 3, other: 4 };
  // Gerätestatus (Protocol::DeviceStatus): 1 = verbunden, 0 = getrennt, 3–6 = Heartbeat/isoliert/Neustart/Update, 2/7 = ausstehend/Einrichtung
  const statusClass = s => s === 1 ? 'ok' : (s === 0 ? 'error' : (s >= 3 && s <= 6 ? 'warning' : ''));
  const STATUS = ['Disconnected', 'Connected', 'Pending', 'Heartbeat missed', 'Isolated', 'Rebooting', 'Upgrading', 'Provisioning'];

  // Baum aufbauen und Positionen berechnen: Blätter der Reihe nach, Eltern mittig über ihren Kindern
  function layout(topo) {
    const nodes = new Map((topo.nodes || []).map(n => [n.mac, Object.assign({ kids: [], parent: null }, n)]));
    (topo.edges || []).forEach(([up, down, wireless]) => {
      const p = nodes.get(up), c = nodes.get(down);
      if (!p || !c || c.parent) return;
      c.parent = p;
      c.wirelessLink = !!wireless;
      p.kids.push(c);
    });
    const sort = list => list.sort((a, b) => (ORDER[a.type] ?? 9) - (ORDER[b.type] ?? 9) || a.name.localeCompare(b.name));
    const roots = sort(Array.from(nodes.values()).filter(n => !n.parent));
    let leaf = 0, depth = 0;
    const place = (n, d) => {
      n.depth = d;
      depth = Math.max(depth, d);
      sort(n.kids);
      if (n.kids.length === 0) {
        n.x = leaf++;
      } else {
        n.kids.forEach(k => place(k, d + 1));
        n.x = (n.kids[0].x + n.kids[n.kids.length - 1].x) / 2;
      }
    };
    roots.forEach(r => place(r, 0));
    return { list: Array.from(nodes.values()), leaves: Math.max(leaf, 1), levels: depth + 1 };
  }

  function nodeHtml(n, pos, size) {
    const icon = ICONS[n.type] || 'circle-question';
    const sub = [];
    if (size === 'wide' || size === 'full') {
      if (typeof n.clients === 'number') sub.push(OT.F('%d clients', n.clients));
      if (n.channels && n.channels.length) sub.push(OT.T('Ch.') + ' ' + n.channels.join('/'));
    }
    const title = n.name + (n.model ? ' (' + n.model + ')' : '') + (STATUS[n.status] ? ' – ' + OT.T(STATUS[n.status]) : '') +
      (typeof n.clients === 'number' ? ' – ' + OT.F('%d clients', n.clients) : '') +
      (n.missing ? ' – ' + OT.T('Not in the topology') : '');
    // Hängt ein Kind direkt unter dem Knoten (weniger als eine Spalte entfernt), ist darunter kein Platz:
    // Name und Zusatzzeile stehen dann rechts neben dem Symbol.
    const side = (n.kids || []).some(k => Math.abs(k.x - n.x) < 1);
    return '<div class="node ' + statusClass(n.status) + (n.type === 'other' ? ' other' : '') + (side ? ' side' : '') + '" style="left:' + pos.x + '%;top:' + pos.y + '%" title="' + OT.esc(title) + '">' +
      '<span class="nicon">' + OT.icon(icon) + '</span><span class="ntext"><span class="nname">' + OT.esc(n.name) + '</span>' +
      (sub.length ? '<span class="nsub">' + OT.esc(sub.join(' · ')) + '</span>' : '') + '</span></div>';
  }

  function diagram(topo, size) {
    const t = layout(topo);
    if (t.list.length === 0) return '<div class="empty">' + OT.esc(OT.T('No topology data yet')) + '</div>';
    // Symbol auf dem Punkt, Name darunter: Ebenen etwas nach oben versetzt, damit die unterste Beschriftung Platz hat
    const pos = n => ({ x: (n.x + 0.5) / t.leaves * 100, y: (n.depth + 0.35) / t.levels * 100 });
    let lines = '', labels = '', nodes = '';
    t.list.forEach(n => {
      const c = pos(n);
      nodes += nodeHtml(n, c, size);
      if (!n.parent) return;
      const p = pos(n.parent);
      // Querlinie näher an der unteren Ebene: Unter dem oberen Knoten stehen Name und Zusatzzeile
      const mid = p.y + (c.y - p.y) * 0.62;
      lines += '<path d="M' + p.x + ' ' + p.y + ' V' + mid + ' H' + c.x + ' V' + c.y + '"' + (n.wirelessLink ? ' class="mesh"' : '') + '/>';
      if (size !== 'compact') {
        const text = [n.port ? OT.F('Port %d', n.port) : '', OT.speed(n.speed, true)].filter(Boolean).join(' · ');
        if (text) labels += '<span class="elabel" style="left:' + c.x + '%;top:' + mid + '%">' + OT.esc(text) + '</span>';
      }
    });
    return '<div class="topo" style="--leaves:' + t.leaves + '"><svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">' + lines + '</svg>' + labels + nodes + '</div>';
  }

  function ssidBar(ssids) {
    if (!Array.isArray(ssids) || ssids.length === 0) return '';
    // Schalter je SSID (einheitlicher Baustein .toggle), mit Sicherheitsabfrage
    return '<div class="ssids">' + ssids.map(v => OT.toggle(v, v.name, OT.F(v.value ? 'Switch off %s?' : 'Switch on %s?', v.name))).join('') + '</div>';
  }

  // Alarmfenster: ungelöste Alarme getrennt von den gelösten der letzten 24 h
  const when = t => t ? new Date(t * 1000).toLocaleString(undefined, { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }) : '';
  const levelClass = l => /error|critical|emergency|alert/i.test(l) ? 'error' : (/warn/i.test(l) ? 'warning' : '');
  function alertRows(list, empty) {
    if (!Array.isArray(list) || list.length === 0) return '<div class="muted">' + OT.esc(OT.T(empty)) + '</div>';
    return list.map(a => '<div class="alert ' + levelClass(a.level) + '" title="' + OT.esc(a.key) + '">' + OT.icon('circle-exclamation') +
      '<time>' + OT.esc(when(a.time)) + '</time><span>' + OT.esc(a.text) + '</span></div>').join('');
  }
  OT.handlers.alerts = () => {
    const l = OT.data.alertList || {};
    OT.sheet('<div class="sheethead">' + OT.esc(OT.T('Alerts')) + '</div><div class="alertlist">' +
      '<div class="alerthead">' + OT.esc(OT.T('Unresolved')) + '</div>' + alertRows(l.open, 'No unresolved alerts') +
      '<div class="alerthead">' + OT.esc(OT.T('Resolved (last 24 h)')) + '</div>' + alertRows(l.recent, 'No resolved alerts in the last 24 h') + '</div>');
  };
  // Gesundheit: Kennzeichen mit dem Netzwerkwert (Farbe der Variable), Klick zeigt alle Werte
  function healthBadge(d) {
    const list = d.health || [];
    if (!list.length) return '';
    const main = list[0];
    const style = main.color >= 0 ? ' style="background:' + OT.color(main.color) + ';color:' + OT.textOn(main.color) + '"' : '';
    return '<button class="badge" data-on="health"' + style + ' title="' + OT.esc(list.map(v => v.name + ': ' + OT.vtext(v)).join(', ')) + '">' +
      OT.icon('circle-check') + OT.esc(OT.vtext(main)) + '</button>';
  }
  OT.handlers.health = () => {
    const list = OT.data.health || [];
    OT.sheet('<div class="sheethead">' + OT.esc(OT.T('Health')) + '</div><div class="facts">' +
      list.map(v => '<span>' + OT.esc(v.name) + '</span><span' + (v.color >= 0 ? ' style="color:' + OT.color(v.color) + '"' : '') + '>' + OT.esc(OT.vtext(v)) + '</span>').join('') + '</div>');
  };

  // Kennzeichen in der Kopfzeile: ungelöste Alarme (Farbe der Variable), sonst grau die Alarme der letzten 24 h
  function alertBadge(d) {
    const open = d.alertsOpen && d.alertsOpen.value > 0 ? d.alertsOpen : null;
    const v = open || (d.alerts && d.alerts.value > 0 ? d.alerts : null);
    if (!v) return '';
    const color = open ? OT.color(v.color) : '';
    return '<button class="badge" data-on="alerts"' + (color ? ' style="background:' + color + ';color:' + OT.textOn(v.color) + '"' : '') +
      ' title="' + OT.esc(v.name) + '">' + OT.icon('circle-exclamation') + OT.esc(OT.vtext(v)) + '</button>';
  }

  OT.render = (d, size) => {
    const topo = d.topology || { nodes: [], edges: [] };
    const nodes = topo.nodes || [];
    const devices = nodes.filter(n => n.status !== null && n.status !== undefined);
    const online = devices.filter(n => n.status === 1).length;
    const clients = nodes.reduce((s, n) => s + (typeof n.clients === 'number' ? n.clients : 0), 0);
    if (size === 'mini') {
      return '<div class="kpi"><div class="big">' + online + '/' + devices.length + '</div><div class="sub">' + OT.esc(OT.T('Devices')) + '</div></div>';
    }
    let head = '<div class="head"><span class="badge' + (online < devices.length ? ' error' : '') + '">' + online + '/' + devices.length + ' ' + OT.esc(OT.T('Devices connected')) + '</span>' +
      '<span class="badge">' + OT.esc(OT.F('%d clients', clients)) + '</span>';
    head += healthBadge(d) + alertBadge(d);
    head += '</div>';
    // Abweichung vom Zwei-Spalten-Aufbau: Die Topologie braucht die volle Breite der Kachel,
    // Kennzahlen stehen deshalb als Kennzeichen in der Kopfzeile, die SSID-Schalter darunter.
    let html = head + diagram(topo, size);
    if (size === 'wide' || size === 'full') {
      html += ssidBar(d.ssids);
      const last = d.lastAlert && d.lastAlert.value ? d.lastAlert : null;
      // Symbol in der Farbe aus der Darstellung der Variable (Vorrang), sonst Ereignisfarbe (CSS)
      const lastColor = last ? OT.color(last.color) : '';
      if (last) html += '<div class="lastalert" data-on="alerts" title="' + OT.esc(last.name) + '"' + (lastColor ? ' style="--event:' + lastColor + '"' : '') + '>' + OT.icon('circle-exclamation') + '<span>' + OT.esc(OT.vtext(last)) + '</span></div>';
    }
    return html;
  };
})();
