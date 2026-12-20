/* Omada – Kachel des Gateways: Frontpanel mit WAN/LAN je Port, WAN-Verbindungen mit Raten und Auslastung.
   Klick auf einen Port öffnet ein Fenster mit den Details und den Aktionen (Internetverbindung, Port, PoE, PoE-Neustart; je mit Sicherheitsabfrage).
   Daten (GetTileData): status, cpu, mem, temp, health (Statusvariablen), firmware: {latest, update} und
   ports: [{port, name, kind ('wan'|'lan'|'usb'), phys (0 Kupfer, 1 SFP, 2 SFP+), link, speed (Mbit/s), duplex (1 halb, 2 voll),
            enable (Port laut Konfiguration aktiv), poe (true nur wenn gemeldet), poePort (PoE schaltbar), device (Omada-Gerät am Port),
            internet, ip, desc, rx, tx (Mbit/s, nur WAN), loadDown, loadUp (%, nur WAN), protected,
            vEnable, vPoe, vInternet (Statusvariablen der Schalter oder null)}] */
(function () {
  'use strict';
  const OT = window.OT;
  const M = v => OT.num(v, 2) + ' Mbit/s';

  const kindText = p => p.kind === 'wan' ? OT.T('WAN') : (p.kind === 'usb' ? OT.T('USB') : OT.T('LAN'));
  // Beschriftung unter der Nummer: Gerät am Port, sonst Beschreibung bzw. Name des WAN-Ports, sonst Typ
  const portLabel = p => p.device || p.desc || (p.kind === 'wan' ? p.name : '') || kindText(p);
  const inactive = p => p.enable === false;

  // Beschreibung für die gemeinsame Port-Anzeige (ports.js); Gateways melden keine LAGs
  const desc = p => ({
    port: p.port, kind: p.kind, phys: p.phys, link: p.link === null ? null : !!p.link, speed: p.speed, duplex: p.duplex, internet: p.internet, lag: null,
    enable: typeof p.enable === 'boolean' ? p.enable : null, off: inactive(p)
  });

  // Details für Port-Fenster und Tooltip
  function details(p) {
    const rows = OT.ports.facts(desc(p));
    const load = v => typeof v === 'number' ? ' · ' + OT.num(v, 0) + ' %' : '';
    if (p.device) rows.push(['neutral', OT.T('Device'), p.device]);
    if (p.kind === 'wan') {
      if (p.desc) rows.push(['neutral', OT.T('Description'), p.desc]);
      if (typeof p.internet === 'boolean') rows.push([p.internet ? 'ok' : (p.link ? 'error' : ''), OT.T('Internet'), p.internet ? OT.T('Online') : OT.T('Offline')]);
      if (p.ip) rows.push(['neutral', OT.T('IP address'), p.ip]);
      if (typeof p.rx === 'number') rows.push(['neutral', OT.T('Download'), M(p.rx) + load(p.loadDown)]);
      if (typeof p.tx === 'number') rows.push(['neutral', OT.T('Upload'), M(p.tx) + load(p.loadUp)]);
    }
    if (p.poe || p.poePort) rows.push([p.poe ? 'on' : '', OT.T('PoE'), p.poe ? OT.T('On') : OT.T('Off')]);
    return { head: OT.F('Port %d', p.port) + ' · ' + (p.name || kindText(p)), rows: rows };
  }
  const findPort = port => (OT.data.ports || []).find(x => String(x.port) === port);
  OT.ports.tip = port => {
    const p = findPort(port);
    return p ? details(p) : null;
  };
  OT.handlers.port = el => {
    const p = findPort(el.dataset.port);
    if (!p) return;
    const info = details(p);
    OT.sheet('<div class="sheethead">' + OT.esc(info.head) + '</div>' + OT.ports.factsHtml(info.rows) + actions(p));
  };

  // Aktionen im Port-Fenster wie beim Switch. Schalter nur mit Statusvariable (vEnable, vPoe, vInternet),
  // ausgeführt wird deren Aktion; PoE-Neustart ohne Variable, nicht an geschützten Ports.
  function actions(p) {
    const label = p.device || p.desc || p.name || kindText(p);
    const hint = text => '<div class="muted hint">' + OT.icon('lock') + ' ' + OT.esc(OT.T(text)) + '</div>';
    let html = '';
    if (p.vInternet) {
      const online = !!p.vInternet.value;
      const blocked = online && p.protected;
      html += '<button class="tool' + (online ? ' danger' : '') + '"' + ((p.vInternet.action && !blocked) ? '' : ' disabled') + OT.vact(p.vInternet, !online) +
        ' data-confirm="' + OT.esc(OT.F(online ? 'Disconnect the internet connection at port %d (%s)?' : 'Connect the internet connection at port %d (%s)?', p.port, label)) + '">' +
        OT.icon('globe') + ' ' + OT.esc(OT.T(online ? 'Disconnect' : 'Connect')) + '</button>';
    }
    if (p.vEnable) {
      const active = !!p.vEnable.value;
      const wanActive = active && p.kind === 'wan' && p.link;
      const blocked = active && (p.protected || wanActive);
      html += '<button class="tool' + (active ? ' danger' : '') + '"' + ((p.vEnable.action && !blocked) ? '' : ' disabled') + OT.vact(p.vEnable, !active) +
        ' data-confirm="' + OT.esc(OT.F(active ? 'Disable port %d (%s)? Connected devices lose their connection.' : 'Enable port %d (%s)?', p.port, label)) + '">' +
        OT.icon('network-wired') + ' ' + OT.esc(OT.T(active ? 'Disable port' : 'Enable port')) + '</button>';
      if (active && p.protected) html += hint('Protected: connection to the controller or entered as protected port');
      else if (wanActive) html += hint('Active WAN port: disconnect the internet connection instead');
    }
    if (p.vPoe) {
      const on = !!p.vPoe.value;
      html += '<button class="tool"' + (p.vPoe.action ? '' : ' disabled') + OT.vact(p.vPoe, !on) +
        ' data-confirm="' + OT.esc(OT.F(on ? 'Switch PoE off at port %d (%s)?' : 'Switch PoE on at port %d (%s)?', p.port, label)) + '">' +
        OT.icon('bolt') + ' ' + OT.esc(OT.T(on ? 'Switch PoE off' : 'Switch PoE on')) + '</button>';
    }
    if (p.poePort && p.poe && !p.protected) {
      html += '<button class="tool" data-act="TilePoeRecovery" data-value="' + OT.esc(String(p.port)) +
        '" data-confirm="' + OT.esc(OT.F('Restart PoE at port %d (%s)? The connected device is switched off briefly.', p.port, label)) + '">' +
        OT.icon('rotate') + ' ' + OT.esc(OT.T('Restart PoE')) + '</button>';
    }
    return html ? '<div class="acts">' + html + '</div>' : '';
  }

  function portTile(p) {
    const off = inactive(p);
    const d = desc(p);
    const speed = OT.esc(OT.speed(p.speed, true));
    let pw = '';
    if (off) {
      pw = OT.icon('ban') + OT.esc(OT.T('Off'));
    } else if (p.link) {
      // WAN mit Link: Internet-Zustand als Symbol (rot nur bei Link ohne Internet), dazu die Geschwindigkeit
      pw = (p.kind === 'wan' ? '<span class="' + (p.internet ? 'ok' : 'error') + '">' + OT.icon('globe') + '</span>' : '') + speed;
    }
    if (p.poe && !off) pw = OT.icon('bolt') + pw;
    return '<button class="' + OT.ports.classes(d) + (p.poe ? ' poe' : '') + '" data-tip="' + p.port + '" data-on="port" data-port="' + p.port + '">' + OT.ports.jack(d) +
      '<span class="num">' + p.port + '</span><span class="pname">' + OT.esc(portLabel(p)) + '</span><span class="pw">' + pw + '</span></button>';
  }

  // Zeile einer WAN-Verbindung: Internet-Zustand, Adresse, Raten mit Auslastung
  function wanRow(p) {
    const side = [];
    // Kompakt nur die Zahlen in Mbit/s, ohne Auslastung
    const short = OT.size === 'compact';
    const rate = (v, load) => short ? OT.esc(OT.num(v, 1)) : OT.esc(M(v)) + (typeof load === 'number' ? ' (' + OT.esc(OT.num(load, 0)) + ' %)' : '');
    if (typeof p.rx === 'number') side.push('↓ ' + rate(p.rx, p.loadDown));
    if (typeof p.tx === 'number') side.push('↑ ' + rate(p.tx, p.loadUp));
    const l2 = [OT.F('Port %d', p.port)];
    if (inactive(p)) l2.push(OT.T('Port inactive'));
    else if (p.link === null) l2.push(OT.T('Link state not available'));
    else if (!p.link) l2.push(OT.T('No link'));
    else {
      if (p.ip) l2.push(p.ip);
      l2.push(...OT.ports.line(desc(p)));
    }
    const state = OT.ports.state(desc(p));
    return '<li class="row click' + (p.link ? '' : ' off') + '"' + (short ? ' data-tip="' + p.port + '"' : '') + ' data-on="port" data-port="' + p.port + '">' + OT.ports.dot(state === 'inactive' ? '' : state) +
      '<div class="main"><span class="l1">' + OT.esc(p.desc || p.name) + '</span><span class="l2">' + OT.esc(l2.join(' · ')) + '</span></div>' +
      '<div class="side">' + (p.link ? side.join('<span class="muted">·</span>') : '') + '</div></li>';
  }

  // Zeile eines LAN-Ports (nur verbundene oder deaktivierte Ports)
  function lanRow(p) {
    const off = inactive(p);
    const side = [];
    if (p.poe && !off) side.push(OT.icon('bolt') + OT.esc(OT.T('PoE on')));
    const d = desc(p);
    const state = OT.ports.state(d);
    const l2 = [OT.F('Port %d', p.port)].concat(OT.ports.line(d));
    if (off) l2.push(OT.T('Port inactive'));
    return '<li class="row click' + ((p.link && !off) ? '' : ' off') + '"' + (OT.size === 'compact' ? ' data-tip="' + p.port + '"' : '') + ' data-on="port" data-port="' + p.port + '">' + OT.ports.dot(state === 'inactive' ? '' : state) +
      '<div class="main"><span class="l1">' + OT.esc(p.device || p.name) + '</span><span class="l2">' + OT.esc(l2.join(' · ')) + '</span></div>' +
      '<div class="side">' + side.join('<span class="muted">·</span>') + '</div></li>';
  }

  // Neustart und Firmware-Update als Aktionen in der Überschrift der WAN-Gruppe (spart eine Zeile)
  function controls(d) {
    let html = '<button class="tool" data-act="TileReboot" data-value="true" data-confirm="' + OT.esc(OT.T('Reboot the gateway? The internet connection is interrupted.')) + '">' + OT.icon('rotate') + ' ' + OT.esc(OT.T('Reboot')) + '</button>';
    if (d.firmware && d.firmware.update && !(d.status && d.status.value === 6)) {
      html += '<button class="tool" title="' + OT.esc(OT.F('Firmware update available: %s', d.firmware.latest || '')) + '" data-act="TileFirmwareUpdate" data-value="true" data-confirm="' +
        OT.esc(OT.F('Update the firmware to %s? The device restarts and is unavailable for a few minutes.', d.firmware.latest || '')) + '">' + OT.icon('download') + ' ' + OT.esc(OT.T('Update firmware')) + '</button>';
    }
    return html;
  }

  OT.render = (d, size) => {
    const ports = Array.isArray(d.ports) ? d.ports : [];
    if (ports.length === 0) {
      return '<div class="empty">' + OT.esc(OT.T('No port data yet')) + '</div>';
    }
    const wans = ports.filter(p => p.kind === 'wan');
    const online = wans.filter(p => p.internet).length;
    if (size === 'mini') {
      return '<div class="kpi' + (online === 0 ? ' alert' : '') + '"><div class="big">' + online + '/' + wans.length + '</div><div class="sub">' + OT.esc(OT.T('WAN online')) + '</div></div>';
    }
    const used = ports.filter(p => p.kind !== 'usb');
    const up = used.filter(p => p.link && !inactive(p)).length;
    let head = '<div class="head">' + OT.badge(d.status) +
      '<span class="badge' + (online === 0 ? ' error' : '') + '" title="' + OT.esc(OT.T('WAN online')) + '">' + OT.icon('globe') + online + '/' + wans.length + (size === 'compact' ? '' : ' ' + OT.esc(OT.T('WAN online'))) + '</span>' +
      '<span class="badge" title="' + OT.esc(OT.T('Ports up')) + '">' + up + '/' + used.length + (size === 'compact' ? '' : ' ' + OT.esc(OT.T('Ports up'))) + '</span>';
    if (size !== 'compact') {
      if (d.temp) head += OT.badge(d.temp);
      if (d.cpu) head += '<span class="badge">' + OT.esc(OT.T('CPU')) + ' ' + OT.esc(OT.vtext(d.cpu)) + '</span>';
      if (d.mem) head += '<span class="badge">' + OT.esc(OT.T('Memory')) + ' ' + OT.esc(OT.vtext(d.mem)) + '</span>';
      if (d.health) head += '<span class="badge" title="' + OT.esc(d.health.name) + '">' + OT.icon('heart-pulse') + OT.esc(OT.vtext(d.health)) + '</span>';
    }
    head += '</div>';
    const lans = ports.filter(p => p.kind === 'lan' && (p.link || inactive(p)));
    if (size === 'compact') {
      // Abweichung vom Switch: Gateways haben bis zu 12 Ports plus USB, im 3×2-Raster wären die Ports unlesbar klein.
      // Kompakt daher nur die WAN-Verbindungen und die belegten LAN-Ports als Liste.
      return head + '<ul class="list">' + wans.map(wanRow).join('') + lans.map(lanRow).join('') + '</ul>';
    }
    // Wie beim Switch: Das Frontpanel braucht die volle Breite, Kennzahlen stehen als Kennzeichen in der Kopfzeile.
    return head + '<div class="panel gw">' + ports.map(portTile).join('') + '</div>' +
      '<div class="group"><div class="ghead"><span>' + OT.esc(OT.T('WAN')) + '</span>' + controls(d) + '</div><ul class="list">' + wans.map(wanRow).join('') + '</ul></div>' +
      '<div class="group grow"><div class="ghead"><span>' + OT.esc(OT.T('LAN')) + '</span></div><ul class="list">' +
      (lans.length ? lans.map(lanRow).join('') : '<li class="empty">' + OT.esc(OT.T(ports.some(p => p.kind === 'lan' && p.link === null) ? 'Link state not available' : 'No link')) + '</li>') + '</ul></div>';
  };
})();
