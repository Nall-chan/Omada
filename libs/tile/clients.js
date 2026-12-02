/* Omada – Kachel der Clients: Zähler, Anwesenheit der überwachten Clients, Online-Liste mit Verbindung und Signal,
   Sperren/Neu verbinden je Client und gesperrte Clients zum Entsperren.
   Daten (GetTileData): counts {Online, Wireless, Wired, Guests} (Statusvariablen), tracked (Statusvariablen + mac),
   online [{name, mac, wireless, device, port, band, ssid, signal, rssi, uptime, guest, blockable}], blocked [{name, mac}] */
(function () {
  'use strict';
  const OT = window.OT;
  // Die Liste mit Filterleiste braucht etwas mehr Platz als die Kennzahl
  OT.miniHeight = 180;

  function since(s) {
    if (typeof s !== 'number') return '';
    if (s < 60) return s + ' s';
    if (s < 3600) return Math.floor(s / 60) + ' min';
    if (s < 86400) return Math.floor(s / 3600) + ' h';
    return Math.floor(s / 86400) + ' d';
  }

  function signal(c) {
    if (!c.wireless) return '<span class="ico">' + OT.icon('network-wired') + '</span>';
    const lvl = typeof c.signal === 'number' ? c.signal : null;
    const bars = lvl === null ? 0 : Math.max(1, Math.min(4, Math.ceil(lvl / 25)));
    let html = '<span class="sig" title="' + OT.esc((lvl !== null ? lvl + ' %' : '') + (typeof c.rssi === 'number' ? ' · ' + c.rssi + ' dBm' : '')) + '">';
    for (let i = 1; i <= 4; i++) html += '<i class="' + (i <= bars ? 'on' : '') + '" style="height:' + (i * 25) + '%"></i>';
    return html + '</span>';
  }

  // Filter der Liste (im Browser gemerkt)
  const filterKey = 'omada.' + OT.cfg.instance + '.filter';
  let filter = 'all';
  try { filter = localStorage.getItem(filterKey) || 'all'; } catch (e) { /* ohne Speicher */ }
  OT.handlers.filter = el => {
    filter = el.dataset.f;
    try { localStorage.setItem(filterKey, filter); } catch (e) { /* ohne Speicher */ }
    OT.draw();
  };

  // Schnellfilter (Freitext): Name, MAC, AP/Switch, SSID; nicht gespeichert
  let search = '';
  const matches = c => {
    if (!search) return true;
    const s = search.toLowerCase();
    return [c.name, c.mac, c.device, c.ssid].some(x => String(x || '').toLowerCase().includes(s));
  };
  // Suche: neu zeichnen und den Fokus im Suchfeld behalten
  OT.afterRender = root => {
    const input = root.querySelector('[data-search]');
    if (!input) return;
    input.addEventListener('input', () => {
      search = input.value;
      const pos = input.selectionStart;
      OT.draw();
      const again = document.querySelector('[data-search]');
      if (again) {
        again.focus();
        again.setSelectionRange(pos, pos);
      }
    });
  };

  function clientRow(c, size) {
    const conn = c.wireless
      ? [c.device, c.band, c.ssid].filter(Boolean).join(' · ')
      : [c.device, typeof c.port === 'number' ? OT.F('Port %d', c.port) : ''].filter(Boolean).join(' · ');
    let btns = '';
    if (size === 'wide' || size === 'full') {
      if (c.wireless) {
        btns += '<button class="btn" title="' + OT.esc(OT.T('Reconnect')) + '" data-act="TileReconnect" data-value="' + OT.val(c.mac) + '" data-confirm="' + OT.esc(OT.F('Reconnect %s?', c.name)) + '">' + OT.icon('rotate') + '</button>';
      }
      if (c.blockable) {
        btns += '<button class="btn danger" title="' + OT.esc(OT.T('Block')) + '" data-act="TileBlock" data-value="' + OT.val(c.mac) + '" data-confirm="' + OT.esc(OT.F('Block %s?', c.name)) + '">' + OT.icon('ban') + '</button>';
      }
    }
    return '<li class="row">' + signal(c) + '<div class="main"><span class="l1">' + OT.esc(c.name) + (c.guest ? ' <span class="badge">' + OT.esc(OT.T('Guest')) + '</span>' : '') + '</span>' +
      '<span class="l2">' + OT.esc(conn) + '</span></div><div class="side">' + OT.esc(since(c.uptime)) + btns + '</div></li>';
  }

  function blockedRow(c) {
    return '<li class="row off"><span class="ico">' + OT.icon('ban') + '</span><div class="main"><span class="l1">' + OT.esc(c.name) + '</span><span class="l2">' + OT.esc(c.mac) + '</span></div>' +
      '<div class="side"><button class="tool" data-act="TileUnblock" data-value="' + OT.val(c.mac) + '" data-confirm="' + OT.esc(OT.F('Unblock %s?', c.name)) + '">' + OT.esc(OT.T('Unblock')) + '</button></div></li>';
  }

  function presence(tracked) {
    if (!Array.isArray(tracked) || tracked.length === 0) return '';
    return '<div class="chips">' + tracked.map(v => '<span class="chip' + (v.value ? ' on' : '') + '" title="' + OT.esc(OT.vtext(v)) + '"><span class="dot' + (v.value ? ' on' : '') + '"></span>' + OT.esc(v.name) + '</span>').join('') + '</div>';
  }

  OT.render = (d, size) => {
    const counts = d.counts || {};
    const online = Array.isArray(d.online) ? d.online : [];
    const blocked = Array.isArray(d.blocked) ? d.blocked : [];
    const total = counts.Online ? counts.Online.value : online.length;
    if (size === 'mini') {
      return '<div class="kpi"><div class="big">' + total + '</div><div class="sub">' + OT.esc(OT.T('Clients online')) + '</div></div>';
    }
    let head = '<div class="head"><span class="badge">' + total + ' ' + OT.esc(OT.T('Clients online')) + '</span>';
    if (counts.Wireless) head += '<span class="badge">' + OT.icon('wifi') + ' ' + counts.Wireless.value + '</span>';
    if (counts.Wired) head += '<span class="badge">' + OT.icon('network-wired') + ' ' + counts.Wired.value + '</span>';
    head += '</div>';
    let html = head + presence(d.tracked);
    const tabs = [['all', OT.T('Clients online')], ['wireless', OT.T('Wireless')], ['wired', OT.T('Wired')]];
    if (blocked.length) tabs.push(['blocked', OT.T('Blocked') + ' (' + blocked.length + ')']);
    if (!tabs.some(t => t[0] === filter)) filter = 'all';
    if (size !== 'compact') {
      html += '<div class="filterbar"><div class="seg">' + tabs.map(([k, t]) => '<button class="' + (filter === k ? 'on' : '') + '" data-on="filter" data-f="' + k + '">' + OT.esc(t) + '</button>').join('') + '</div>' +
        '<input type="search" data-search placeholder="' + OT.esc(OT.T('Search')) + '" value="' + OT.esc(search) + '"></div>';
    }
    let rows;
    if (filter === 'blocked' && size !== 'compact') {
      rows = blocked.filter(matches).map(blockedRow);
    } else {
      const list = ((size === 'compact' || filter === 'all') ? online : online.filter(c => (filter === 'wireless') === c.wireless)).filter(c => size === 'compact' || matches(c));
      rows = list.map(c => clientRow(c, size));
    }
    html += rows.length ? '<ul class="list">' + rows.join('') + '</ul>' : '<div class="empty">' + OT.esc(OT.T('No clients')) + '</div>';
    return html;
  };
})();
