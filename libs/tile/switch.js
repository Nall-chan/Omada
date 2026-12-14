/* Omada – Kachel der Switches (Switch und Agile Series Switch): Frontpanel mit Link und PoE-Leistung je Port.
   Klick auf einen Port öffnet ein Fenster mit „Port aktivieren/deaktivieren“, „PoE ein/aus“ (nur mit Statusvariable, es wird
   deren Aktion ausgeführt) und „PoE neu starten“ (je mit Sicherheitsabfrage).
   Daten (GetTileData): status, cpu, mem, clients, poePower, poeRemain, led (Statusvariablen) und
   ports: [{port, name, link, poe, poeEnable, enable ({ident, value, action}; ident leer ohne Variable, oder null), protected, poePort, rx, tx}],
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

  // Firmware-Update (nur wenn verfügbar), mit Sicherheitsabfrage
  const firmwareButton = d => (d.firmware && d.firmware.update && !(d.status && d.status.value === 6)) ?
    '<button class="tool" title="' + OT.esc(OT.F('Firmware update available: %s', d.firmware.latest || '')) + '" data-act="TileFirmwareUpdate" data-value="true" data-confirm="' +
      OT.esc(OT.F('Update the firmware to %s? The device restarts and is unavailable for a few minutes.', d.firmware.latest || '')) + '">' + OT.icon('download') + ' ' + OT.esc(OT.T('Update firmware')) + '</button>' : '';

  // Port-Fenster: Zustand und die beiden Aktionen getrennt (Port / PoE)
  OT.handlers.port = el => {
    const p = (OT.data.ports || []).find(x => String(x.port) === el.dataset.port);
    if (!p) return;
    const label = portLabel(p);
    const active = p.enable ? !!p.enable.value : true;
    const poeOn = p.poeEnable ? !!p.poeEnable.value : null;
    let html = '<div class="sheethead">' + OT.esc(OT.F('Port %d', p.port)) + (label !== OT.F('Port %d', p.port) ? ' · ' + OT.esc(label) : '') + '</div><div class="facts">' +
      '<span>' + OT.esc(OT.T('Link')) + '</span><span><span class="dot' + (p.link ? ' ok' : '') + '"></span> ' + OT.esc(p.link ? OT.T('Connected') : OT.T('No link')) + '</span>';
    if (p.enable) html += '<span>' + OT.esc(OT.T('Port active')) + '</span><span>' + OT.esc(active ? OT.T('On') : OT.T('Off')) + '</span>';
    if (poeOn !== null) html += '<span>PoE</span><span>' + OT.esc(poeOn ? (typeof p.poe === 'number' ? W(p.poe) : OT.T('PoE on')) : OT.T('PoE off')) + '</span>';
    html += '</div><div class="acts">';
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

  function portTile(p, size) {
    const on = p.poeEnable ? !!p.poeEnable.value : null;
    const inactive = p.enable && !p.enable.value;
    const cls = ['port', p.link ? 'ok' : '', (on === true && p.poe > 0) ? 'poe' : '', on === false ? 'poeoff' : '', inactive ? 'inactive' : ''].join(' ');
    let pw = '';
    if (on === false) {
      pw = OT.icon('bolt') + OT.esc(size === 'compact' ? OT.T('Off') : OT.T('PoE off'));
    } else if (typeof p.poe === 'number') {
      // Kompakt nur die Zahl (Einheit steht in der Kopfzeile)
      pw = OT.icon('bolt') + OT.esc(size === 'compact' ? OT.num(p.poe, 1) : W(p.poe));
    }
    if (inactive) pw = OT.icon('ban') + OT.esc(OT.T('Off'));
    const title = portLabel(p) + (inactive ? ' – ' + OT.T('Port inactive') : (p.link ? '' : ' – ' + OT.T('No link')));
    const inner = '<span class="jack"></span><span class="num">' + p.port + '</span><span class="pname">' + OT.esc(portLabel(p)) + '</span><span class="pw">' + pw + '</span>';
    if (hasActions(p)) {
      return '<button class="' + cls + '" title="' + OT.esc(title) + '" data-on="port" data-port="' + p.port + '">' + inner + '</button>';
    }
    return '<div class="' + cls + '" title="' + OT.esc(title) + '">' + inner + '</div>';
  }

  function portRow(p) {
    const on = p.poeEnable ? !!p.poeEnable.value : null;
    const side = [];
    if (typeof p.rx === 'number') side.push('↓ ' + OT.esc(M(p.rx)));
    if (typeof p.tx === 'number') side.push('↑ ' + OT.esc(M(p.tx)));
    if (on === false) side.push(OT.icon('bolt') + OT.esc(OT.T('PoE off')));
    else if (typeof p.poe === 'number') side.push(OT.icon('bolt') + OT.esc(W(p.poe)));
    const inactive = p.enable && !p.enable.value;
    const state = inactive ? OT.T('Port inactive') : (p.link ? '' : OT.T('No link'));
    const clickable = hasActions(p);
    return '<li class="row' + (p.link ? '' : ' off') + (clickable ? ' click" data-on="port" data-port="' + p.port : '') + '"><span class="dot' + (p.link ? ' ok' : '') + '"></span>' +
      '<div class="main"><span class="l1">' + OT.esc(portLabel(p)) + '</span><span class="l2">' + OT.esc(OT.F('Port %d', p.port)) + (state ? ' · ' + OT.esc(state) : '') + '</span></div>' +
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
    let html = head + '<div class="panel">' + ports.map(p => portTile(p, size)).join('') + '</div>';
    if (size === 'wide' || size === 'full') {
      html += controls(d) + '<div class="group grow"><div class="ghead"><span>' + OT.esc(OT.T('Ports')) + '</span></div><ul class="list">' + ports.map(portRow).join('') + '</ul></div>';
    }
    return html;
  };
})();
