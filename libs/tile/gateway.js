/* Omada – Kachel des Gateways: Frontpanel mit WAN/LAN je Port, WAN-Verbindungen mit Raten und Auslastung.
   Klick auf einen Port öffnet ein Fenster mit den Details (keine Schaltaktionen).
   Daten (GetTileData): status, cpu, mem, temp, health (Statusvariablen), firmware: {latest, update} und
   ports: [{port, name, kind ('wan'|'lan'|'usb'), phys (0 Kupfer, 1 SFP, 2 SFP+), link, speed (Mbit/s), duplex (1 halb, 2 voll),
            enable (Port laut Konfiguration aktiv), poe (true nur wenn gemeldet), device (Omada-Gerät am Port),
            internet, ip, desc, rx, tx (Mbit/s, nur WAN), loadDown, loadUp (%, nur WAN)}] */
(function () {
  'use strict';
  const OT = window.OT;
  const M = v => OT.num(v, 2) + ' Mbit/s';

  // Geschwindigkeit: lang „2,5 Gbit/s“, kurz „2.5G“ (kompakte Kachel)
  function speedText(mbit, short) {
    if (typeof mbit !== 'number' || mbit <= 0) return '';
    if (mbit >= 1000) {
      const g = mbit / 1000;
      return short ? OT.num(g, g % 1 ? 1 : 0) + 'G' : OT.num(g, g % 1 ? 1 : 0) + ' Gbit/s';
    }
    return short ? mbit + 'M' : mbit + ' Mbit/s';
  }
  const physText = p => ['', 'SFP', 'SFP+'][p.phys] || '';
  const kindText = p => p.kind === 'wan' ? OT.T('WAN') : (p.kind === 'usb' ? OT.T('USB') : OT.T('LAN'));
  // Beschriftung unter der Nummer: Gerät am Port, sonst Beschreibung bzw. Name des WAN-Ports, sonst Typ
  const portLabel = p => p.device || p.desc || (p.kind === 'wan' ? p.name : '') || kindText(p);
  const inactive = p => p.enable === false;

  OT.handlers.port = el => {
    const p = (OT.data.ports || []).find(x => String(x.port) === el.dataset.port);
    if (!p) return;
    const fact = (k, v) => v ? '<span>' + OT.esc(k) + '</span><span>' + v + '</span>' : '';
    let html = '<div class="sheethead">' + OT.esc(OT.F('Port %d', p.port)) + ' · ' + OT.esc(p.name || kindText(p)) + '</div><div class="facts">';
    html += fact(OT.T('Type'), OT.esc(kindText(p) + (physText(p) ? ' · ' + physText(p) : '')));
    if (inactive(p)) {
      html += fact(OT.T('Port active'), OT.esc(OT.T('Off')));
    } else if (p.kind !== 'usb') {
      html += fact(OT.T('Link'), '<span class="dot' + (p.link ? ' ok' : '') + '"></span> ' + OT.esc(p.link ? OT.T('Connected') : OT.T('No link')));
    }
    if (p.link) html += fact(OT.T('Speed'), OT.esc(speedText(p.speed) + (p.duplex === 1 ? ' ' + OT.T('half duplex') : '')));
    if (p.device) html += fact(OT.T('Device'), OT.esc(p.device));
    if (p.kind === 'wan') {
      if (p.desc) html += fact(OT.T('Description'), OT.esc(p.desc));
      if (typeof p.internet === 'boolean') html += fact(OT.T('Internet'), '<span class="dot' + (p.internet ? ' ok' : ' error') + '"></span> ' + OT.esc(p.internet ? OT.T('Online') : OT.T('Offline')));
      if (p.ip) html += fact(OT.T('IP address'), OT.esc(p.ip));
      if (typeof p.rx === 'number') html += fact(OT.T('Download'), OT.esc(M(p.rx)) + (typeof p.loadDown === 'number' ? ' · ' + OT.esc(OT.num(p.loadDown, 0)) + ' %' : ''));
      if (typeof p.tx === 'number') html += fact(OT.T('Upload'), OT.esc(M(p.tx)) + (typeof p.loadUp === 'number' ? ' · ' + OT.esc(OT.num(p.loadUp, 0)) + ' %' : ''));
    }
    if (p.poe) html += fact('PoE', OT.icon('bolt') + ' ' + OT.esc(OT.T('PoE on')));
    OT.sheet(html + '</div>');
  };

  function portTile(p, size) {
    const off = inactive(p);
    const cls = ['port', p.kind, p.phys ? 'sfp' : '', (p.link && !off) ? 'ok' : '', off ? 'inactive' : '', p.poe ? 'poe' : ''].join(' ');
    let pw = '';
    if (off) {
      pw = OT.icon('ban') + OT.esc(OT.T('Off'));
    } else if (p.kind === 'wan') {
      // WAN mit Link: Internet-Zustand als Symbol (rot nur bei Link ohne Internet), dazu die Geschwindigkeit
      if (p.link) pw = '<span class="' + (p.internet ? 'ok' : 'error') + '">' + OT.icon('globe') + '</span>' + OT.esc(speedText(p.speed, true));
    } else if (p.link) {
      pw = OT.esc(speedText(p.speed, true));
    }
    if (p.poe && !off) pw = OT.icon('bolt') + pw;
    const title = OT.F('Port %d', p.port) + ' · ' + kindText(p) + (physText(p) ? ' ' + physText(p) : '') + (p.device ? ' · ' + p.device : '') +
      (off ? ' – ' + OT.T('Port inactive') : (p.link || p.kind === 'usb' ? '' : ' – ' + OT.T('No link')));
    const tag = '<span class="kind">' + OT.esc(p.kind === 'usb' ? OT.T('USB') : (p.kind === 'wan' ? OT.T('WAN') : (physText(p) || OT.T('LAN')))) + '</span>';
    return '<button class="' + cls + '" title="' + OT.esc(title) + '" data-on="port" data-port="' + p.port + '">' + tag +
      (p.kind === 'usb' ? '<span class="jack usb">' + OT.icon('plug') + '</span>' : '<span class="jack"></span>') +
      '<span class="num">' + p.port + '</span>' + (size === 'compact' ? '' : '<span class="pname">' + OT.esc(portLabel(p)) + '</span>') + '<span class="pw">' + pw + '</span></button>';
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
    if (!p.link) l2.push(OT.T('No link'));
    else {
      if (p.ip) l2.push(p.ip);
      if (p.speed) l2.push(speedText(p.speed));
    }
    return '<li class="row click' + (p.link ? '' : ' off') + '" data-on="port" data-port="' + p.port + '"><span class="dot' + (p.internet ? ' ok' : (p.link ? ' error' : '')) + '"></span>' +
      '<div class="main"><span class="l1">' + OT.esc(p.desc || p.name) + '</span><span class="l2">' + OT.esc(l2.join(' · ')) + '</span></div>' +
      '<div class="side">' + (p.link ? side.join('<span class="muted">·</span>') : '') + '</div></li>';
  }

  // Zeile eines LAN-Ports (nur verbundene oder deaktivierte Ports)
  function lanRow(p) {
    const off = inactive(p);
    const side = [];
    if (p.poe && !off) side.push(OT.icon('bolt') + OT.esc(OT.T('PoE on')));
    if (p.link && !off) side.push(OT.esc(speedText(p.speed) + (p.duplex === 1 ? ' ' + OT.T('half duplex') : '')));
    return '<li class="row click' + ((p.link && !off) ? '' : ' off') + '" data-on="port" data-port="' + p.port + '"><span class="dot' + ((p.link && !off) ? ' ok' : '') + '"></span>' +
      '<div class="main"><span class="l1">' + OT.esc(p.device || p.name) + '</span><span class="l2">' + OT.esc(OT.F('Port %d', p.port) + (physText(p) ? ' · ' + physText(p) : '') + (off ? ' · ' + OT.T('Port inactive') : '')) + '</span></div>' +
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
    return head + '<div class="panel gw">' + ports.map(p => portTile(p, size)).join('') + '</div>' +
      '<div class="group"><div class="ghead"><span>' + OT.esc(OT.T('WAN')) + '</span>' + controls(d) + '</div><ul class="list">' + wans.map(wanRow).join('') + '</ul></div>' +
      '<div class="group grow"><div class="ghead"><span>' + OT.esc(OT.T('LAN')) + '</span></div><ul class="list">' +
      (lans.length ? lans.map(lanRow).join('') : '<li class="empty">' + OT.esc(OT.T('No link')) + '</li>') + '</ul></div>';
  };
})();
