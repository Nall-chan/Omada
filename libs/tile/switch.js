/* Omada – Kachel der Switches (Switch und Agile Series Switch): Frontpanel mit Link und PoE-Leistung je Port.
   Klick auf einen Port öffnet ein Fenster mit „Port aktivieren/deaktivieren“, „PoE ein/aus“ (nur mit Statusvariable, es wird
   deren Aktion ausgeführt) und „PoE neu starten“ (je mit Sicherheitsabfrage).
   Daten (GetTileData): status, cpu, mem, clients, poePower, poeRemain, led (Statusvariablen) und
   ports: [{port, name, link, speed (Mbit/s), duplex, phys, lag, lagPorts, lagType (siehe ports.js), poe,
            poeEnable, enable ({ident, value, action}; ident leer ohne Variable, oder null), protected, poePort, rx, tx}],
   firmware: {latest, update} */
(function () {
  'use strict';
  const OT = window.OT;
  const W = v => OT.num(v, 1) + ' W';
  const M = v => OT.num(v, 2) + ' Mbit/s';

  // Schaltbar nur mit Statusvariable; ohne Variable liefert die Instanz nur den Zustand (ident leer)
  const switchable = v => !!(v && v.ident);
  // Port-Fenster mit Aktionen: Schalter mit Variable oder PoE-Neustart (eingeschaltetes PoE, nicht geschützt)
  const hasActions = p => switchable(p.enable) || switchable(p.poeEnable) || (p.poePort && !p.protected && !(p.poeEnable && p.poeEnable.value === false));

  function portLabel(p) {
    return p.name && p.name !== ('Port' + p.port) ? p.name : OT.F('Port %d', p.port);
  }

  // Beschreibung für die gemeinsame Port-Anzeige (ports.js)
  const desc = p => ({
    port: p.port, kind: '', phys: p.phys, link: !!p.link, speed: p.speed, duplex: p.duplex, lag: p.lag, lagPorts: p.lagPorts, lagType: p.lagType,
    enable: p.enable ? !!p.enable.value : null, off: !!p.enable && !p.enable.value
  });
  const poeState = p => p.poeEnable ? !!p.poeEnable.value : null;

  // Details für Port-Fenster und Tooltip
  function details(p) {
    const label = portLabel(p), d = desc(p), on = poeState(p);
    const rows = OT.ports.facts(d);
    if (on !== null) rows.push([on ? 'on' : '', OT.T('PoE'), on ? (typeof p.poe === 'number' ? W(p.poe) : OT.T('On')) : OT.T('Off')]);
    else if (typeof p.poe === 'number') rows.push([p.poe > 0 ? 'on' : '', OT.T('PoE'), W(p.poe)]);
    if (d.link && !d.off) {
      if (typeof p.rx === 'number') rows.push(['neutral', OT.T('Receive'), M(p.rx)]);
      if (typeof p.tx === 'number') rows.push(['neutral', OT.T('Transmit'), M(p.tx)]);
    }
    return { head: OT.F('Port %d', p.port) + (label !== OT.F('Port %d', p.port) ? ' · ' + label : ''), rows: rows };
  }
  const findPort = port => (OT.data.ports || []).find(x => String(x.port) === port);
  OT.ports.tip = port => {
    const p = findPort(port);
    return p ? details(p) : null;
  };

  // Firmware-Update (nur wenn verfügbar), mit Sicherheitsabfrage
  const firmwareButton = d => (d.firmware && d.firmware.update && !(d.status && d.status.value === 6)) ?
    '<button class="tool" title="' + OT.esc(OT.F('Firmware update available: %s', d.firmware.latest || '')) + '" data-act="TileFirmwareUpdate" data-value="true" data-confirm="' +
      OT.esc(OT.F('Update the firmware to %s? The device restarts and is unavailable for a few minutes.', d.firmware.latest || '')) + '">' + OT.icon('download') + ' ' + OT.esc(OT.T('Update firmware')) + '</button>' : '';

  // Port-Fenster: Zustand und die beiden Aktionen getrennt (Port / PoE)
  OT.handlers.port = el => {
    const p = findPort(el.dataset.port);
    if (!p) return;
    const label = portLabel(p);
    const active = p.enable ? !!p.enable.value : true;
    const poeOn = poeState(p);
    const info = details(p);
    let html = '<div class="sheethead">' + OT.esc(info.head) + '</div>' + OT.ports.factsHtml(info.rows) + '<div class="acts">';
    // Schalter nur mit Statusvariable (ident); ausgeführt wird deren Aktion
    if (switchable(p.enable)) {
      const blocked = active && p.protected;
      html += '<button class="tool' + (active ? ' danger' : '') + '"' + ((p.enable.action && !blocked) ? '' : ' disabled') + OT.vact(p.enable, !active) +
        ' data-confirm="' + OT.esc(OT.F(active ? 'Disable port %d (%s)? Connected devices lose their connection.' : 'Enable port %d (%s)?', p.port, label)) + '">' +
        OT.icon('network-wired') + ' ' + OT.esc(OT.T(active ? 'Disable port' : 'Enable port')) + '</button>';
      if (blocked) html += '<div class="muted hint">' + OT.icon('lock') + ' ' + OT.esc(OT.T('Protected: connection to the controller or entered as protected port')) + '</div>';
    }
    if (switchable(p.poeEnable)) {
      html += '<button class="tool"' + (p.poeEnable.action ? '' : ' disabled') + OT.vact(p.poeEnable, !poeOn) +
        ' data-confirm="' + OT.esc(OT.F(poeOn ? 'Switch PoE off at port %d (%s)?' : 'Switch PoE on at port %d (%s)?', p.port, label)) + '">' +
        OT.icon('bolt') + ' ' + OT.esc(OT.T(poeOn ? 'Switch PoE off' : 'Switch PoE on')) + '</button>';
    }
    // PoE-Neustart: nur PoE-Ports mit eingeschaltetem PoE, nicht an geschützten Ports
    if (p.poePort && poeOn !== false && !p.protected) {
      html += '<button class="tool" data-act="TilePoeRecovery" data-value="' + OT.esc(String(p.port)) +
        '" data-confirm="' + OT.esc(OT.F('Restart PoE at port %d (%s)? The connected device is switched off briefly.', p.port, label)) + '">' +
        OT.icon('rotate') + ' ' + OT.esc(OT.T('Restart PoE')) + '</button>';
    }
    OT.sheet(html + '</div>');
  };

  // withPoe: Das Panel hat PoE-Ports. Dann haben alle Ports zwei feste Zeilen (Geschwindigkeit, PoE), damit die Buchsen auf einer Höhe bleiben
  function portTile(p, size, withPoe) {
    const on = poeState(p);
    const d = desc(p);
    const cls = [OT.ports.classes(d), (on === true && p.poe > 0) ? 'poe' : '', on === false ? 'poeoff' : ''].filter(Boolean).join(' ');
    const speed = d.link ? OT.speed(p.speed, true) : '';
    let first = OT.esc(speed), second = '';
    if (on === false) {
      second = OT.icon('bolt') + OT.esc(size === 'compact' ? OT.T('Off') : OT.T('PoE off'));
    } else if (typeof p.poe === 'number') {
      // Kompakt nur die Zahl (Einheit steht in der Kopfzeile)
      second = OT.icon('bolt') + OT.esc(size === 'compact' ? OT.num(p.poe, 1) : W(p.poe));
    }
    if (d.off) {
      first = OT.icon('ban') + OT.esc(OT.T('Off'));
      second = '';
    }
    const inner = OT.ports.jack(d) + '<span class="num">' + p.port + '</span><span class="pname">' + OT.esc(portLabel(p)) + '</span><span class="pw">' + first + '</span>' +
      (withPoe ? '<span class="pw pwr">' + second + '</span>' : '');
    const tip = ' data-tip="' + p.port + '"';
    if (hasActions(p)) {
      return '<button class="' + cls + '"' + tip + ' data-on="port" data-port="' + p.port + '">' + inner + '</button>';
    }
    return '<div class="' + cls + '"' + tip + '>' + inner + '</div>';
  }

  // Zeile der Portliste (nur verbundene oder abgeschaltete Ports)
  function portRow(p) {
    const on = poeState(p);
    const d = desc(p);
    const side = [];
    if (d.link && !d.off) {
      if (typeof p.rx === 'number') side.push('↓ ' + OT.esc(M(p.rx)));
      if (typeof p.tx === 'number') side.push('↑ ' + OT.esc(M(p.tx)));
    }
    if (on === false) side.push(OT.icon('bolt') + OT.esc(OT.T('PoE off')));
    else if (typeof p.poe === 'number' && !d.off) side.push(OT.icon('bolt') + OT.esc(W(p.poe)));
    const l2 = [OT.F('Port %d', p.port)].concat(OT.ports.line(d));
    if (d.off) l2.push(OT.T('Port inactive'));
    const state = OT.ports.state(d);
    const clickable = hasActions(p);
    return '<li class="row' + (d.off ? ' off' : '') + (clickable ? ' click" data-on="port" data-port="' + p.port : '') + '">' + OT.ports.dot(state === 'inactive' ? '' : state) +
      '<div class="main"><span class="l1">' + OT.esc(portLabel(p)) + '</span><span class="l2">' + OT.esc(l2.join(' · ')) + '</span></div>' +
      '<div class="side">' + side.join('<span class="muted">·</span>') + '</div></li>';
  }

  // LED und Neustart (große Kachel)
  function controls(d) {
    let html = '<div class="ctrls">';
    if (d.led) {
      html += '<span class="muted">' + OT.icon('lightbulb') + ' ' + OT.esc(OT.T('LED')) + '</span><span class="seg">' +
        [[0, 'Off'], [1, 'On'], [2, 'Site setting']].map(([v, t]) => '<button class="' + (d.led.value === v ? 'on' : '') + '"' + (d.led.action ? '' : ' disabled') +
          OT.vact(d.led, v) + '>' + OT.esc(OT.T(t)) + '</button>').join('') + '</span>';
    }
    html += '<button class="tool" data-act="TileReboot" data-value="true" data-confirm="' + OT.esc(OT.T('Reboot the switch?')) + '">' + OT.icon('rotate') + ' ' + OT.esc(OT.T('Reboot')) + '</button>';
    html += firmwareButton(d);
    return html + '</div>';
  }

  OT.render = (d, size) => {
    const ports = Array.isArray(d.ports) ? d.ports : [];
    if (ports.length === 0) {
      return '<div class="empty">' + OT.esc(OT.T('No port data yet')) + '</div>';
    }
    const up = ports.filter(p => p.link).length;
    const poeUsed = d.poePower ? d.poePower.value : null;
    const poeFree = d.poeRemain ? d.poeRemain.value : null;
    if (size === 'mini') {
      return '<div class="kpi"><div class="big">' + up + '/' + ports.length + '</div><div class="sub">' + OT.esc(OT.T('Ports')) + '</div></div>';
    }
    let head = '<div class="head">' + OT.badge(d.status) +
      '<span class="badge" title="' + OT.esc(OT.T('Ports up')) + '">' + up + '/' + ports.length + (size === 'compact' ? '' : ' ' + OT.esc(OT.T('Ports up'))) + '</span>';
    if (typeof poeUsed === 'number') {
      head += '<span class="badge" title="' + OT.esc(OT.T('PoE')) + '">' + OT.icon('bolt') + OT.esc(W(poeUsed)) +
        ((typeof poeFree === 'number' && size !== 'compact') ? ' / ' + OT.esc(W(poeUsed + poeFree)) : '') + '</span>';
    }
    if (size !== 'compact') {
      if (d.cpu) head += '<span class="badge">' + OT.esc(OT.T('CPU')) + ' ' + OT.esc(OT.vtext(d.cpu)) + '</span>';
      if (d.mem) head += '<span class="badge">' + OT.esc(OT.T('Memory')) + ' ' + OT.esc(OT.vtext(d.mem)) + '</span>';
      if (d.clients) head += '<span class="badge">' + OT.esc(OT.T('Clients')) + ' ' + OT.esc(OT.vtext(d.clients)) + '</span>';
    }
    head += '</div>';
    // Abweichung vom Zwei-Spalten-Aufbau: Das Frontpanel braucht die volle Breite der Kachel,
    // Kennzahlen stehen deshalb als Kennzeichen in der Kopfzeile.
    const withPoe = ports.some(p => typeof p.poe === 'number' || poeState(p) !== null);
    const listed = ports.filter(p => p.link || desc(p).off);
    let html = head + '<div class="panel">' + ports.map(p => portTile(p, size, withPoe)).join('') + '</div>';
    if (size === 'wide' || size === 'full') {
      html += controls(d) + '<div class="group grow"><div class="ghead"><span>' + OT.esc(OT.T('Ports')) + '</span></div><ul class="list">' +
        (listed.length ? listed.map(portRow).join('') : '<li class="empty">' + OT.esc(OT.T('No link')) + '</li>') + '</ul></div>';
    }
    return html;
  };
})();
