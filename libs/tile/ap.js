/* Omada – Kachel der Access Points: Zustand, Funkbänder (Auslastung, Clients), Raten, LED/Ortung/Neustart
   und die WLAN-Clients des Access Points.
   Daten (GetTileData): status, cpu, mem, clients, led, locate (Statusvariablen), upload, download (Mbit/s),
   bands [{name, util, clients}], list [{name, mac, band, ssid, rssi, signal, rate, uptime, guest}] */
(function () {
  'use strict';
  const OT = window.OT;
  const MB = v => OT.num(v, 1) + ' Mbit/s';

  // Online-Zeit kurz: 45 s, 12 min, 3 h, 2 d
  function since(s) {
    if (typeof s !== 'number') return '';
    if (s < 60) return s + ' s';
    if (s < 3600) return Math.floor(s / 60) + ' min';
    if (s < 86400) return Math.floor(s / 3600) + ' h';
    return Math.floor(s / 86400) + ' d';
  }

  // Signalbalken aus signalLevel (0–100 %)
  function signal(c) {
    const lvl = typeof c.signal === 'number' ? c.signal : null;
    const bars = lvl === null ? 0 : Math.max(1, Math.min(4, Math.ceil(lvl / 25)));
    let html = '<span class="sig" title="' + OT.esc((lvl !== null ? lvl + ' %' : '') + (typeof c.rssi === 'number' ? ' · ' + c.rssi + ' dBm' : '')) + '">';
    for (let i = 1; i <= 4; i++) html += '<i class="' + (i <= bars ? 'on' : '') + '" style="height:' + (i * 25) + '%"></i>';
    return html + '</span>';
  }

  function bandCard(b) {
    const util = typeof b.util === 'number' ? b.util : null;
    return '<div class="band"><div class="bhead"><span class="bname">' + OT.esc(b.name) + '</span><span class="muted">' +
      (typeof b.clients === 'number' ? OT.icon('wifi') + ' ' + b.clients : '') + '</span></div>' +
      '<div class="bar" title="' + OT.esc(OT.T('Utilization')) + '"><i style="width:' + (util ?? 0) + '%' + (util >= 70 ? ';background:var(--warn)' : '') + '"></i></div>' +
      '<div class="muted bsub">' + OT.esc(OT.T('Utilization')) + ' ' + (util !== null ? util + ' %' : '–') + '</div></div>';
  }

  function controls(d) {
    let html = '<div class="ctrls">';
    if (d.led) {
      html += '<span class="muted">' + OT.icon('lightbulb') + ' ' + OT.esc(OT.T('LED')) + '</span><span class="seg">' +
        [[0, 'Off'], [1, 'On'], [2, 'Site setting']].map(([v, t]) => '<button class="' + (d.led.value === v ? 'on' : '') + '"' + (d.led.action ? '' : ' disabled') +
          ' data-act="' + OT.esc(d.led.ident) + '" data-value="' + v + '">' + OT.esc(OT.T(t)) + '</button>').join('') + '</span>';
    }
    if (d.locate) {
      const on = !!d.locate.value;
      html += '<button class="tool' + (on ? ' active' : '') + '"' + (d.locate.action ? '' : ' disabled') + ' data-act="' + OT.esc(d.locate.ident) + '" data-value="' + OT.val(!on) + '">' +
        OT.icon('circle-dot') + ' ' + OT.esc(OT.T('Locate')) + '</button>';
    }
    html += '<button class="tool" data-act="TileReboot" data-value="true" data-confirm="' + OT.esc(OT.T('Reboot the access point?')) + '">' + OT.icon('rotate') + ' ' + OT.esc(OT.T('Reboot')) + '</button>';
    // Firmware-Update (nur wenn verfügbar), mit Sicherheitsabfrage
    if (d.firmware && d.firmware.update && !(d.status && d.status.value === 6)) {
      html += '<button class="tool" title="' + OT.esc(OT.F('Firmware update available: %s', d.firmware.latest || '')) + '" data-act="TileFirmwareUpdate" data-value="true" data-confirm="' +
        OT.esc(OT.F('Update the firmware to %s? The device restarts and is unavailable for a few minutes.', d.firmware.latest || '')) + '">' + OT.icon('download') + ' ' + OT.esc(OT.T('Update firmware')) + '</button>';
    }
    return html + '</div>';
  }

  function clientRow(c) {
    const l2 = [c.band, c.ssid, c.guest ? OT.T('Guest') : ''].filter(Boolean).join(' · ');
    const side = [typeof c.rate === 'number' ? OT.esc(MB(c.rate)) : '', OT.esc(since(c.uptime))].filter(Boolean).join('<span class="muted">·</span>');
    return '<li class="row">' + signal(c) + '<div class="main"><span class="l1">' + OT.esc(c.name) + '</span><span class="l2">' + OT.esc(l2) + '</span></div>' +
      '<div class="side">' + side + '</div></li>';
  }

  OT.render = (d, size) => {
    const bands = Array.isArray(d.bands) ? d.bands : [];
    const list = Array.isArray(d.list) ? d.list : [];
    if (!d.status && bands.length === 0) {
      return '<div class="empty">' + OT.esc(OT.T('No data yet')) + '</div>';
    }
    const count = d.clients ? d.clients.value : list.length;
    if (size === 'mini') {
      return '<div class="kpi"><div class="big">' + count + '</div><div class="sub">' + OT.esc(OT.T('Clients')) +
        (bands.length ? ' · ' + bands.map(b => OT.esc(b.name) + ' ' + (typeof b.util === 'number' ? b.util + ' %' : '–')).join(' / ') : '') + '</div></div>';
    }
    let head = '<div class="head">' + OT.badge(d.status) + '<span class="badge">' + OT.icon('wifi') + ' ' + count + ' ' + OT.esc(OT.T('Clients')) + '</span>';
    if (typeof d.download === 'number') head += '<span class="badge" title="' + OT.esc(OT.T('Download')) + '">↓ ' + OT.esc(MB(d.download)) + '</span>';
    if (typeof d.upload === 'number' && size !== 'compact') head += '<span class="badge" title="' + OT.esc(OT.T('Upload')) + '">↑ ' + OT.esc(MB(d.upload)) + '</span>';
    if (size !== 'compact') {
      if (d.cpu) head += '<span class="badge">' + OT.esc(OT.T('CPU')) + ' ' + OT.esc(OT.vtext(d.cpu)) + '</span>';
      if (d.mem) head += '<span class="badge">' + OT.esc(OT.T('Memory')) + ' ' + OT.esc(OT.vtext(d.mem)) + '</span>';
    }
    head += '</div>';
    let html = head + '<div class="bands">' + bands.map(bandCard).join('') + '</div>';
    if (size === 'wide' || size === 'full') {
      html += controls(d);
      html += list.length ? '<ul class="list">' + list.map(clientRow).join('') + '</ul>' : '<div class="empty">' + OT.esc(OT.T('No clients')) + '</div>';
    }
    return html;
  };
})();
