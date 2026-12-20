'use strict';
const $ = (id) => document.getElementById(id);
const esc = (value) =>
  String(value ?? '').replace(
    /[&<>"']/g,
    (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c],
  );
const icon = (n) => '<svg aria-hidden="true" class="ico"><use href="/assets/icons.svg#' + n + '"/></svg>';
const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);
const umur = (n) =>
  n < 12 ? n + ' bln' : Math.floor(n / 12) + ' th' + (n % 12 ? ' ' + (n % 12) + ' bln' : '');
const tanggal = (s) =>
  new Date(s.slice(0, 10) + 'T12:00:00').toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
const jam = (s) => s.slice(11, 16);
const now = () =>
  new Date().toLocaleTimeString('id-ID', {
    timeZone: 'Asia/Jakarta',
    hour: '2-digit',
    minute: '2-digit',
  });
const button = (act, label, cls = '', id = '') =>
  `<button type="button" class="${cls}" data-act="${act}" data-id="${id}">${label}</button>`;
const badge = (s) =>
  `<span class="badge ${s}">${s === 'darurat' ? icon('siren') : '<i></i>'}${cap(s)}</span>`;
const options = (values, chosen) =>
  values.map((s) => `<option value="${s}" ${s === chosen ? 'selected' : ''}>${cap(s)}</option>`).join('');
const urgencies = ['rendah', 'sedang', 'darurat'];
const statuses = ['menunggu', 'diperiksa', 'selesai', 'batal'];
const titles = { antrean: 'Antrean klinik', hewan: 'Data pasien', kunjungan: 'Riwayat kunjungan' };
const dlg = $('dialog');
let token = '',
  tab = 'antrean',
  rows = [],
  pets = [],
  chosen = null,
  active = null,
  seq = 0,
  notice,
  modalSeq = 0;

// Animasi membaca fokus dan status login. Tidak ada karakter sandi yang diteruskan.
const loginBox = $('login');
const loginForm = $('loginForm');
const submitLogin = loginForm.querySelector('[type="submit"]');
const submitText = 'Masuk ' + icon('arrow-right');
const lowMotion = matchMedia('(prefers-reduced-motion: reduce)');
let poseTimer;
function setPose(pose) {
  clearTimeout(poseTimer);
  loginBox.dataset.pose = pose;
}
function poseForInput(input) {
  if ($('pass').type === 'text') return 'hide';
  return input.name === 'username' ? 'name' : input.name === 'password' ? 'peek' : 'idle';
}
function resetLoginUI() {
  setPose('idle');
  submitLogin.innerHTML = submitText;
  loginForm.querySelector('.error').textContent = '';
  for (const input of loginForm.querySelectorAll('input')) input.removeAttribute('aria-invalid');
}
loginForm.addEventListener('focusin', (e) => {
  if (!submitLogin.disabled && e.target.matches('input')) setPose(poseForInput(e.target));
});
loginForm.addEventListener('focusout', (e) => {
  if (
    !submitLogin.disabled &&
    loginBox.dataset.pose !== 'error' &&
    !e.relatedTarget?.matches('[data-act=eye]')
  ) {
    setPose($('pass').type === 'text' ? 'hide' : 'idle');
  }
});
loginForm.addEventListener('input', (e) => {
  if (submitLogin.disabled) return;
  resetLoginUI();
  setPose(poseForInput(e.target));
  if (!lowMotion.matches) {
    const ear = loginBox.querySelector('.ear.left');
    ear
      .getAnimations()
      .filter((a) => a.id === 'twitch')
      .forEach((a) => a.cancel());
    ear.animate([{ rotate: '0deg' }, { rotate: '8deg' }, { rotate: '0deg' }], {
      id: 'twitch',
      duration: 285,
    });
  }
});
async function enterClinic(data) {
  setPose('success');
  submitLogin.innerHTML = icon('check') + 'Berhasil masuk';
  if (!lowMotion.matches) await new Promise((done) => setTimeout(done, 830));
  signedIn(data);
  resetLoginUI();
}
function failedLogin(e) {
  submitLogin.innerHTML = submitText;
  if (e.status !== 401) return;
  setPose('error');
  for (const input of loginForm.querySelectorAll('input')) input.setAttribute('aria-invalid', 'true');
  poseTimer = setTimeout(() => setPose(poseForInput(document.activeElement)), 1750);
}

function toast(msg) {
  $('toast').textContent = msg;
  $('toast').hidden = false;
  clearTimeout(notice);
  notice = setTimeout(() => ($('toast').hidden = true), 3600);
}
function signedOut() {
  token = '';
  rows = [];
  pets = [];
  chosen = active = null;
  seq++;
  modalSeq++;
  dlg.close();
  dlg.innerHTML = '';
  $('list').innerHTML = '';
  $('loginForm').reset();
  resetLoginUI();
  $('app').hidden = true;
  $('login').hidden = false;
}
async function api(route, method = 'GET', data) {
  const headers = { 'X-CSRF-Token': token };
  if (route === 'ai/ringkas') headers.Prefer = 'respond-async';
  if (data) headers['Content-Type'] = 'application/json';
  let r;
  try {
    r = await fetch('/api/' + route, {
      method,
      headers,
      body: data ? JSON.stringify(data) : undefined,
      cache: 'no-store',
    });
  } catch {
    throw Error('Tidak dapat menghubungi server. Periksa koneksi lokal.');
  }
  const json = await r.json().catch(() => ({ error: 'Respons server tidak dapat dibaca.' }));
  if (r.status === 401 && route !== 'login') signedOut();
  if (!r.ok || json.error) {
    const err = new Error(json.error || 'Permintaan gagal.');
    err.status = r.status;
    throw err;
  }
  return json;
}
function signedIn(data) {
  token = data.csrf;
  $('staff').textContent = data.petugas.nama;
  $('initial').textContent = data.petugas.nama
    .split(' ')
    .map((x) => x[0])
    .join('')
    .slice(0, 2);
  $('login').hidden = true;
  $('app').hidden = false;
  changeTab('antrean');
}
function avatar(h) {
  let kind = {
    kucing: 'cat',
    anjing: 'dog',
    kelinci: 'rabbit',
    burung: 'bird',
    ikan: 'fish',
    'kura-kura': 'turtle',
  }[h.jenis.toLowerCase()];
  if (typeof kind !== 'string') kind = 'paw-print';
  return `<span class="avatar ${kind}">${icon(kind)}</span>`;
}
function petLabel(h, owner = false) {
  return `<span class="pet">${avatar(h)}<span><strong>${esc(h.nama)}</strong><small>${esc(h.jenis)} · ${umur(h.umur_bulan)}</small>${owner ? '<small>' + esc(h.pemilik) + ' · ' + esc(h.hp) + '</small>' : ''}</span></span>`;
}
function match(h, q) {
  let phone = q.replace(/[ ()-]/g, '').replace(/^\+?62/, '0');
  return (
    [h.nama, h.pemilik, h.jenis].some((s) => s.toLowerCase().includes(q)) ||
    (/^\d+$/.test(phone) && h.hp.includes(phone))
  );
}
function changeTab(next) {
  tab = next;
  document.querySelectorAll('[data-tab]').forEach((b) => {
    b.classList.toggle('selected', b.dataset.tab === tab);
    b.setAttribute('aria-pressed', String(b.dataset.tab === tab));
  });
  $('title').textContent = titles[tab];
  $('listTitle').textContent = {
    antrean: 'Antrean aktif',
    hewan: 'Daftar pasien',
    kunjungan: 'Semua kunjungan',
  }[tab];
  $('search').value = '';
  $('filter').hidden = tab === 'hewan';
  $('filter').innerHTML =
    '<option value="">Semua status</option>' +
    options(tab === 'antrean' ? [...statuses.slice(0, 2), 'darurat'] : statuses);
  $('add').innerHTML = icon('plus') + (tab === 'hewan' ? 'Tambah pasien' : 'Daftar kunjungan');
  $('stats').hidden = tab !== 'antrean';
  $('stats').innerHTML = '';
  $('list').innerHTML = '<p class="empty">Memuat data…</p>';
  rows = [];
  load();
}
async function load() {
  const ticket = ++seq;
  try {
    const res = await api(tab);
    if (ticket !== seq) return;
    const updated =
      !$('list').querySelector('table,.empty strong') ||
      (tab === 'antrean' && !$('stats').childElementCount) ||
      JSON.stringify(rows) !== JSON.stringify(res.data);
    rows = res.data;
    $('warning').textContent = '';
    $('sync').textContent = 'Diperbarui ' + now() + ' WIB';
    $('date').innerHTML =
      icon('calendar-days') +
      new Date().toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
      });
    if (updated) render();
  } catch (e) {
    if (ticket === seq) $('warning').textContent = e.message;
  }
}
function render() {
  const isPet = tab === 'hewan',
    queue = tab === 'antrean';
  if (queue) {
    const stats = [
      ['menunggu', 'clock-3'],
      ['diperiksa', 'stethoscope'],
      ['darurat', 'siren'],
    ];
    if (!$('stats').childElementCount) {
      $('stats').innerHTML = stats
        .map(
          ([s, i]) =>
            `<button type="button" data-act="stat" data-filter="${s}" title="Filter ${s}">
          <span class="statIcon ${s}">${icon(i)}</span>
          <span><small>${cap(s)}</small><b></b></span>
        </button>`,
        )
        .join('');
    }
    for (const card of $('stats').children) {
      const s = card.dataset.filter;
      card.setAttribute('aria-pressed', String($('filter').value === s));
      card.querySelector('b').textContent = rows.filter((v) => v.status === s || v.urgensi === s).length;
    }
  }
  let q = $('search').value.trim().toLowerCase(),
    f = $('filter').value;
  const data = rows.filter(
    (h) => match(h, q) && (!f || h.status === f || (queue && f === 'darurat' && h.urgensi === f)),
  );
  $('count').textContent = data.length + ' dari ' + rows.length + (isPet ? ' pasien' : ' kunjungan');
  if (!data.length) {
    $('list').innerHTML =
      '<div class="empty">' +
      icon('inbox') +
      '<strong>' +
      (q || f ? 'Tidak ada hasil yang cocok' : queue ? 'Antrean kosong' : 'Belum ada data') +
      '</strong>' +
      (q || f
        ? 'Coba nama atau nomor HP lain.'
        : queue
          ? 'Daftarkan kunjungan saat pasien datang.'
          : 'Mulai dengan pendaftaran pasien.') +
      '</div>';
    return;
  }
  const headers = isPet
    ? ['Pasien', 'Pemilik', 'Nomor HP', 'Kunjungan terakhir', '']
    : ['Pasien', 'Pemilik', 'Keluhan', 'Kedatangan', 'Urgensi', 'Status', ''];
  const body = data
    .map((h) => {
      const action = isPet ? 'history' : 'detail';
      return `<tr class="${h.urgensi === 'darurat' && queue ? 'urgent' : ''}" data-act="${action}" data-id="${h.id}">
    <td>${button(action, petLabel(h), 'linkPet', h.id)}</td>
    <td>${esc(h.pemilik)}${isPet ? '' : '<small>' + esc(h.hp) + '</small>'}</td>
    ${
      isPet
        ? `<td>${esc(h.hp)}</td><td>${h.terakhir ? tanggal(h.terakhir) : 'Belum berkunjung'}</td>`
        : `<td><div class="clamp">${esc(h.ringkasan || h.keluhan)}</div></td><td>${jam(h.datang)} WIB<small>${tanggal(h.datang)}</small></td>
    <td>${badge(h.urgensi)}</td><td>${badge(h.status)}</td>`
    }
    <td>${icon('chevron-right')}</td></tr>`;
    })
    .join('');
  $('list').innerHTML =
    '<div class="scroll"><table><thead><tr>' +
    headers.map((h) => '<th>' + h + '</th>').join('') +
    '</tr></thead><tbody>' +
    body +
    '</tbody></table></div>';
}
function modal(title, body) {
  modalSeq++;
  dlg.innerHTML = `<div class="modalHead"><h2 id="dialogTitle">${title}</h2><button type="button" class="icon" aria-label="Tutup" data-act="close">${icon('x')}</button></div><div class="modalBody">${body}<p class="error" role="alert" id="formError"></p></div>`;
  if (!dlg.open) dlg.showModal();
  if ($('complaint')) $('complaint').focus({ preventScroll: true });
  dlg.scrollTop = 0;
}
function choices() {
  const q = $('find').value.trim().toLowerCase();
  const found = pets.filter((h) => match(h, q));
  $('choices').innerHTML =
    found
      .slice(0, 30)
      .map((h) => button('choose', petLabel(h, true) + icon('chevron-right'), 'choice', h.id))
      .join('') || '<p class="empty">Pasien tidak ditemukan.</p>';
  if (found.length > 30)
    $('choices').insertAdjacentHTML('beforeend', '<small>Menampilkan 30 hasil. Persempit pencarian.</small>');
}
async function pick() {
  const res = await api('hewan');
  pets = res.data;
  modal(
    'Daftar kunjungan',
    `<label>Cari pasien<div class="search">${icon('search')}<input id="find" type="search" placeholder="Nama hewan atau nomor HP pemilik"></div></label>
    ${button('create', icon('plus') + 'Tambah pasien baru', 'soft wide')}<div id="choices"></div>`,
  );
  choices();
  $('find').focus();
}
function newPet() {
  modal(
    'Tambah pasien',
    `<form id="petForm">
    <div class="grid"><label>Nama hewan<input name="nama" required maxlength="80" placeholder="Milo"></label>
    <label>Jenis hewan<input required name="jenis" list="jenis" maxlength="40" placeholder="Kucing"><datalist id="jenis"><option>Kucing</option><option>Anjing</option><option>Kelinci</option><option>Burung</option></datalist></label></div>
    <div class="grid"><label>Umur (tahun)<input type="number" min="0" max="200" required name="tahun" placeholder="0"></label><label>Sisa bulan<input type="number" required min="0" max="11" name="bulan" value="0"></label></div>
    <label>Nama pemilik<input required name="pemilik" maxlength="100" placeholder="Nama lengkap"></label>
    <label>Nomor HP pemilik<input required type="tel" name="hp" maxlength="30" placeholder="08… atau +62…"></label>
    <button class="primary wide">Simpan pasien ${icon('arrow-right')}</button></form>`,
  );
}
function register(h) {
  chosen = h;
  modal(
    'Kunjungan baru',
    `<div class="choice">${petLabel(h, true)}${button('pick', 'Ganti', 'plain')}</div>
    <form id="visitForm"><label>Keluhan pemilik<textarea name="keluhan" id="complaint" required maxlength="2000" rows="4" placeholder="Ceritakan keluhan dan sejak kapan terjadi…"></textarea></label>
    <div class="hint"><small>Hindari nama dan nomor HP dalam keluhan.</small><small id="counter">0 / 2000</small></div>
    ${button('ai', icon('sparkles') + 'Ringkas dengan AI', 'ai')}
    <div id="advice" aria-live="polite"></div>
    <fieldset><legend>Urgensi pilihan petugas</legend><div class="levels">${urgencies.map((u) => `<label class="${u}"><input type="radio" name="urgensi" value="${u}" required>${cap(u)}</label>`).join('')}</div></fieldset>
    <small>Hanya darurat yang didahulukan. Petugas menentukan urgensi akhir.</small>
    <button class="primary wide">${icon('clipboard-plus')}Masukkan ke antrean</button></form>`,
  );
}
async function getAI(b) {
  const input = $('complaint');
  const k = input.value.trim();
  const ticket = modalSeq;
  const advice = $('advice');
  const stale = () => ticket !== modalSeq || !dlg.open || input.value.trim() !== k;
  $('formError').textContent = '';
  if (!k) {
    input.focus();
    throw Error('Tulis keluhan sebelum meminta saran.');
  }
  const start = Date.now();
  advice.dataset.state = 'waiting';
  advice.textContent = 'Menyiapkan saran dari OmniRoute. Pendaftaran manual tetap tersedia.';
  b.setAttribute('aria-busy', 'true');
  b.disabled = true;
  b.innerHTML = icon('refresh-cw') + 'Meringkas…';
  try {
    let r = await api('ai/ringkas', 'POST', { keluhan: k, hewan_id: chosen.id });
    while (r.proses) {
      await new Promise((done) => setTimeout(done, 850));
      if (stale()) return;
      const seconds = Math.floor((Date.now() - start) / 1000);
      if (seconds >= 5) {
        b.innerHTML = icon('refresh-cw') + 'Menunggu AI · ' + seconds + ' dtk';
        if (!advice.querySelector('strong')) {
          advice.innerHTML =
            '<strong>AI masih memproses</strong>Anda dapat memilih urgensi dan menyimpan manual sekarang.';
        }
      }
      r = await api('ai/ringkas/' + r.proses);
    }
    if (stale()) return;
    advice.dataset.state = 'ready';
    advice.innerHTML = `<strong>${icon('sparkles')}Saran AI · ${cap(r.urgensi)}</strong><p>${esc(r.ringkasan)}</p>
      ${r.sebagian ? '<small class="partial">Ada detail yang tidak dikenali. Bandingkan dengan keluhan asli.</small>' : ''}
      ${r.tersimpan_di_sesi ? '<small>Saran yang sama dari sesi ini. Tidak ada permintaan AI tambahan.</small>' : ''}
      <label class="approve"><input type="checkbox" name="pakai"> Saya sudah memeriksa dan ingin menyimpan ringkasan ini.</label>`;
  } catch (e) {
    if (!stale()) {
      advice.dataset.state = 'error';
      advice.innerHTML =
        '<strong>' + icon('triangle-alert') + 'Saran AI belum tersedia</strong>' + esc(e.message);
    }
  } finally {
    b.removeAttribute('aria-busy');
    b.innerHTML = icon('sparkles') + 'Ringkas dengan AI';
    b.disabled = false;
  }
}
function notes(v) {
  return (
    `<div class="tags">${badge(v.urgensi)}${badge(v.status)}</div><small>${tanggal(v.datang)} · ${jam(v.datang)} WIB</small><p class="wrap">${esc(v.keluhan)}</p>` +
    (v.ringkasan
      ? `<div class="summary">${icon('sparkles')} Ringkasan AI yang disetujui<p>${esc(v.ringkasan)}</p></div>`
      : '')
  );
}
async function historyPet(id) {
  const r = await api('hewan/' + id + '/riwayat');
  chosen = r.hewan;
  modal(
    'Riwayat pasien',
    `<div class="choice">${petLabel(chosen, true)}</div>
    ${button('register', icon('plus') + 'Daftar kunjungan', 'primary wide')}
    ${r.data.map((v) => '<section class="note">' + notes(v) + '</section>').join('') || '<p class="empty">Belum ada kunjungan.</p>'}`,
  );
}
async function detail(id) {
  const v = (active = await api('kunjungan/' + id));
  const ended = ['selesai', 'batal'].includes(v.status);
  modal(
    'Detail kunjungan',
    `<div class="choice">${petLabel(v, true)}${button('history', 'Riwayat', 'plain', v.hewan_id)}</div>
    ${notes(v)}
    ${
      ended
        ? '<small>Kunjungan ini sudah ditutup dan tetap ada dalam riwayat.</small>'
        : `
    <form id="editForm">
    <div class="grid"><label>Urgensi<select name="urgensi">${options(urgencies, v.urgensi)}</select></label>
    <label>Status<select name="status">${options(statuses.slice(0, 3), v.status)}</select></label></div>
    <button class="primary wide">${icon('check')}Simpan perubahan</button>
    ${button('cancel', icon('ban') + 'Batalkan kunjungan', 'danger wide')}</form>`
    }`,
  );
}
async function update(data) {
  await api('kunjungan/' + active.id, 'PATCH', { ...data, versi: active.versi });
  dlg.close();
  toast('Kunjungan diperbarui.');
  await load();
}
function error(e) {
  if (dlg.open) $('formError').textContent = e.message;
  else if (!$('login').hidden) $('loginForm').querySelector('.error').textContent = e.message;
  else toast(e.message);
}
document.addEventListener('submit', async (event) => {
  event.preventDefault();
  const f = event.target,
    a = Object.fromEntries(new FormData(f)),
    b = event.submitter || f.querySelector('button:not([type=button])');
  if (b.disabled) return;
  b.disabled = true;
  if (dlg.open) $('formError').textContent = '';
  try {
    if (f.id === 'loginForm') {
      f.querySelector('.error').textContent = '';
      submitLogin.textContent = 'Memeriksa akun…';
      const r = await api('login', 'POST', a);
      f.reset();
      $('pass').type = 'password';
      const eye = f.querySelector('[data-act=eye]');
      eye.innerHTML = icon('eye');
      eye.setAttribute('aria-label', 'Tampilkan kata sandi');
      f.querySelector('.error').textContent = '';
      await enterClinic(r);
    } else if (f.id === 'petForm') {
      const { tahun, bulan, ...fields } = a;
      const pet = await api('hewan', 'POST', {
        ...fields,
        umur_bulan: Number(tahun) * 12 + Number(bulan),
      });
      toast('Pasien disimpan.');
      load();
      register(pet);
    } else if (f.id === 'visitForm') {
      const useSummary = !!a.pakai;
      b.textContent = 'Menyimpan kunjungan…';
      await api('kunjungan', 'POST', {
        hewan_id: chosen.id,
        keluhan: a.keluhan,
        urgensi: a.urgensi,
        pakai_ringkasan: useSummary,
      });
      dlg.close();
      changeTab('antrean');
      toast('Kunjungan masuk antrean.');
    } else if (f.id === 'editForm') {
      if (
        a.status === 'selesai' &&
        !confirm('Tutup kunjungan ini sebagai selesai? Data tetap ada dalam riwayat.')
      )
        return;
      await update(a);
    }
  } catch (e) {
    if (f.id === 'loginForm') failedLogin(e);
    if (f.id === 'visitForm') b.innerHTML = icon('clipboard-plus') + 'Masukkan ke antrean';
    error(e);
  } finally {
    b.disabled = false;
  }
});
document.addEventListener('click', async (event) => {
  const b = event.target.closest('[data-tab],[data-act]');
  if (!b) return;
  if (b.dataset.tab) return changeTab(b.dataset.tab);
  const id = Number(b.dataset.id);
  try {
    switch (b.dataset.act) {
      case 'eye': {
        const show = $('pass').type === 'password';
        $('pass').type = show ? 'text' : 'password';
        if (!submitLogin.disabled) setPose(poseForInput($('pass')));
        b.innerHTML = icon(show ? 'eye-off' : 'eye');
        b.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        break;
      }
      case 'logout':
        await api('logout', 'POST');
        signedOut();
        break;
      case 'stat':
        $('filter').value = $('filter').value === b.dataset.filter ? '' : b.dataset.filter;
        render();
        break;
      case 'reload':
        b.disabled = true;
        b.setAttribute('aria-busy', 'true');
        try {
          await load();
          if (!$('warning').textContent) toast('Data sudah diperbarui.');
        } finally {
          b.disabled = false;
          b.removeAttribute('aria-busy');
        }
        break;
      case 'new':
        if (tab === 'hewan') newPet();
        else await pick();
        break;
      case 'pick':
        await pick();
        break;
      case 'create':
        newPet();
        break;
      case 'choose':
        register(pets.find((h) => h.id === id));
        break;
      case 'register':
        register(chosen);
        break;
      case 'detail':
        await detail(id);
        break;
      case 'history':
        await historyPet(id);
        break;
      case 'close':
        dlg.close();
        break;
      case 'cancel':
        if (confirm('Tandai kunjungan ' + active.nama + ' sebagai batal? Riwayat tetap tersimpan.'))
          await update({ status: 'batal' });
        break;
      case 'ai':
        await getAI(b);
        break;
    }
  } catch (e) {
    error(e);
  }
});
dlg.addEventListener('close', () => {
  modalSeq++;
});
document.addEventListener('input', (e) => {
  if (e.target.id === 'find') choices();
  if (e.target.id === 'complaint') {
    $('advice').textContent = '';
    $('formError').textContent = '';
    $('counter').textContent = e.target.value.length + ' / 2000';
  }
  if (e.target.id === 'search') render();
});
$('filter').onchange = render;
document
  .querySelectorAll('[data-i]')
  .forEach((s) => s.replaceWith(document.createRange().createContextualFragment(icon(s.dataset.i))));
document.querySelector('[data-act=eye]').innerHTML = icon('eye');
api('sesi')
  .then(signedIn)
  .catch(() => signedOut());
setInterval(() => {
  if (token && !dlg.open && !document.hidden && !$('list').contains(document.activeElement)) load();
}, 20000);
