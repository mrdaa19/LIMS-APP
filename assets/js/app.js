let state = { user: null, modules: [], tree: [], petugas: [], parameterCatalog: [], activeReqId: null };const statusBadge = {
  0: '<span class="badge bg-secondary">Draft</span>',
  1: '<span class="badge bg-primary">Diajukan</span>',
  2: '<span class="badge bg-warning text-dark">Diproses</span>',
  3: '<span class="badge bg-success">Selesai</span>'
};
const rp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
})[char]);

document.addEventListener('input', (event) => {
  const input = event.target;
  if (!(input instanceof HTMLInputElement) || !/nohp/i.test(input.name)) return;
  input.value = input.value.replace(/[^0-9]/g, '');
});

async function api(url, opts = {}) {
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json' },
    ...opts
  });
  if (res.status === 401) location.href = 'index.html';
  return res.json();
}

async function init() {
  const me = await api('api/auth.php?action=me');
  if (!me.success) return;
  state.user = me.data.user;
  state.modules = me.data.modules;
  document.getElementById('userInfo').innerHTML = `<strong>${state.user.userName}</strong><br>${state.user.userLevelTitle || ''}`;

  // Tempatkan modul Klinik tepat di bawah Dashboard pada sidebar.
  const klinikIdx = state.modules.findIndex(m => m.modUrl === 'klinik');
  if (klinikIdx > -1) {
    const [klinikMod] = state.modules.splice(klinikIdx, 1);
    const dashIdx = state.modules.findIndex(m => m.modUrl === 'dashboard');
    state.modules.splice(dashIdx > -1 ? dashIdx + 1 : 0, 0, klinikMod);
  }

  const menu = document.getElementById('sidebarMenu');
  const klinikSub = [
    ['klinik-permintaan-baru', 'Permohonan Baru'],
    ['klinik-pasien', 'Data Pasien'],
    ['klinik-hasil', 'Antrean Hasil'],
    ['klinik-pembayaran', 'Kasir'],
    ['klinik-jadwal', 'Jadwal Sampling'],
    ['klinik-sampel', 'Manajemen Sampel'],
    ['klinik-master', 'Master']
  ];
  menu.innerHTML = state.modules.map((m, i) => {
    const link = (route, title, cls) => `<a href="#" class="nav-link text-dark ${cls || ''}" data-route="${route}" onclick="navigate('${route}', this)">${title}</a>`;
    if (m.modUrl === 'klinik') {
      return `<li class="nav-item">
        ${link('klinik', m.modTitle, i === 0 ? 'active' : '')}
        <ul id="klinikSubmenu" class="nav flex-column ms-3 border-start ps-2 small d-none">
          ${klinikSub.map(([route, title]) => `<li class="nav-item">${link(route, title, 'py-1')}</li>`).join('')}
        </ul>
      </li>`;
    }
    return `<li class="nav-item">${link(m.modUrl, m.modTitle, i === 0 ? 'active' : '')}</li>`;
  }).join('');

  if (state.modules.length) {
    let savedRoute = sessionStorage.getItem('lims-active-route');
    // Rute detail yang butuh data tidak boleh dibuka langsung saat refresh.
    if (savedRoute === 'klinik-pasien-detail') savedRoute = 'klinik-pasien';
    const canOpenSavedRoute = state.modules.some(m => m.modUrl === savedRoute)
      || (savedRoute === 'parameter-katalog' && state.modules.some(m => m.modUrl === 'master-parameter'))
      || (String(savedRoute).startsWith('klinik') && state.modules.some(m => m.modUrl === 'klinik'));
    navigate(canOpenSavedRoute ? savedRoute : state.modules[0].modUrl);
  }
}

async function logout() {
  sessionStorage.removeItem('lims-active-route');
  await api('api/auth.php?action=logout');
  location.href = 'index.html';
}

function navigate(route, el = null) {
  document.querySelectorAll('.app-view').forEach(v => v.classList.add('d-none'));
  const target = document.getElementById('view-' + route);
  if (target) target.classList.remove('d-none');
  if (target) sessionStorage.setItem('lims-active-route', route);
  const menuRoute = route === 'parameter-katalog' ? 'master-parameter'
    : (String(route).startsWith('klinik') ? 'klinik' : route);
  const activeLink = el
    || [...document.querySelectorAll('#sidebarMenu .nav-link')].find(a => a.dataset.route === route)
    || [...document.querySelectorAll('#sidebarMenu .nav-link')].find(a => a.dataset.route === menuRoute);
  if (activeLink) {
    document.querySelectorAll('#sidebarMenu .nav-link').forEach(a => a.classList.remove('active'));
    activeLink.classList.add('active');
  }
  // Tampilkan sub-menu Klinik hanya saat salah satu rute Klinik aktif.
  const klinikSubmenu = document.getElementById('klinikSubmenu');
  if (klinikSubmenu) klinikSubmenu.classList.toggle('d-none', !String(route).startsWith('klinik'));
  if (route === 'dashboard') loadDashboard();
  if (route === 'master-parameter') loadMaster();
  if (route === 'parameter-katalog') loadParameterCatalog();
  if (route === 'permintaan-baru') loadOrderForm();
  if (route === 'antrean-pengujian') loadLabQueue();
  if (route === 'pembayaran-lhu') loadBilling();
  if (route === 'manajemen-user') loadUsers();
  if (route === 'klinik') loadKlinik();
  if (route === 'klinik-pasien') loadKlinikPasien();
  if (route === 'klinik-pasien-detail') { /* diisi oleh klinikPasienDetail */ }
  if (route === 'klinik-permintaan-baru') klinikInitForm();
  if (route === 'klinik-master') loadKlinikMaster();
  if (route === 'klinik-hasil') loadKlinikHasilQueue();
  if (route === 'klinik-pembayaran') loadKlinikPembayaran();
  if (route === 'klinik-jadwal') loadKlinikJadwal();
  if (route === 'klinik-sampel') loadKlinikSampelList();
}

async function loadDashboard() {
  const [st, ord] = await Promise.all([api('api/permintaan.php?action=stats'), api('api/permintaan.php')]);
  const map = Object.fromEntries((st.data.byStatus || []).map(x => [x.permintaanStatus, x.total]));
  document.getElementById('statsCards').innerHTML = `
    <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Diajukan</small><h3 class="fw-bold text-primary mb-0">${map[1] || 0}</h3></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Diproses Lab</small><h3 class="fw-bold text-warning mb-0">${map[2] || 0}</h3></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Selesai (LHU)</small><h3 class="fw-bold text-success mb-0">${map[3] || 0}</h3></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Pendapatan Lunas</small><h4 class="fw-bold mb-0">${rp(st.data.totalPaidRevenue)}</h4></div></div>
  `;
  document.getElementById('recentOrdersBody').innerHTML = (ord.data || []).slice(0, 10).map(o => `
    <tr>
      <td class="fw-semibold">${o.permintaanNomor}</td><td>${o.permintaanTgl}</td><td>${o.permintaanNamaPelanggan}</td>
      <td>${o.jumlahSampel} Sampel / ${o.jumlahParameter} Param</td><td>${rp(o.totalBiaya)}</td>
      <td>${statusBadge[o.permintaanStatus]}</td>
      <td>${o.permintaanPaymentStatus == 1 ? '<span class="badge bg-success">Lunas</span>' : '<span class="badge bg-danger">Belum</span>'}</td>
    </tr>
  `).join('');

  // Ringkasan Klinik digabung ke Dashboard bila user punya akses modul Klinik.
  const hasKlinik = (state.modules || []).some(m => m.modUrl === 'klinik');
  const section = document.getElementById('dashKlinikSection');
  if (section) section.classList.toggle('d-none', !hasKlinik);
  if (hasKlinik) loadDashboardKlinik();
}

async function loadDashboardKlinik() {
  const [st, list] = await Promise.all([api('api/klinik.php?type=stats'), api('api/klinik.php?type=permintaan')]);
  if (st.success && st.data) {
    const map = Object.fromEntries((st.data.byStatus || []).map(x => [x.permintaanStatus, x.total]));
    document.getElementById('dashKlinikStatsCards').innerHTML = `
      <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Total Permohonan Klinik</small><h3 class="fw-bold text-primary mb-0">${st.data.totalPermintaan || 0}</h3></div></div>
      <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Total Pasien</small><h3 class="fw-bold text-info mb-0">${st.data.totalPasien || 0}</h3></div></div>
      <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Diproses</small><h3 class="fw-bold text-warning mb-0">${map[2] || 0}</h3></div></div>
      <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Pendapatan Klinik (Lunas)</small><h4 class="fw-bold mb-0">${rp(st.data.totalPaidRevenue)}</h4></div></div>
    `;
  }
  document.getElementById('dashKlinikBody').innerHTML = (list.data || []).slice(0, 5).map(o => `
    <tr>
      <td class="fw-semibold">${escapeHtml(o.permintaanNoRegister || '-')}</td>
      <td>${String(o.permintaanTgl || '').substring(0, 10)}</td>
      <td>${escapeHtml(o.pasienNama)}</td>
      <td>${o.jumlahPemeriksaan} pemeriksaan</td>
      <td>${rp(o.totalBiaya)}</td>
      <td>${klinikStatusBadge[o.permintaanStatus] || '-'}</td>
      <td>${o.permintaanPaymentStatus == 1 ? '<span class="badge bg-success">Lunas</span>' : '<span class="badge bg-danger">Belum</span>'}</td>
      <td class="text-nowrap">
        <button class="btn btn-outline-primary btn-sm" onclick="klinikPreview(${o.permintaanId})">Detail</button>
        <button class="btn btn-outline-warning btn-sm" onclick="klinikPermintaanEdit(${o.permintaanId})">Edit</button>
        <button class="btn btn-outline-danger btn-sm" onclick="klinikPermintaanDelete(${o.permintaanId})">Hapus</button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="8" class="text-center text-muted py-3">Belum ada permohonan klinik.</td></tr>';
}

async function loadMaster() {
  const res = await api('api/master.php?type=tree');
  state.tree = res.data || [];
  document.getElementById('masterTreeContainer').innerHTML = state.tree.map(pkt => `
    <div class="col-md-6">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-${pkt.paketWarna} text-white fw-bold"><i class="${pkt.paketIcon}"></i> ${pkt.paketNama}</div>
        <div class="card-body">
          ${pkt.categories.map(k => `
            <h6 class="fw-bold mt-2">${k.katParamNama}</h6>
            <table class="table table-sm table-bordered small">
              <thead><tr><th>Parameter</th><th>Satuan</th><th>Baku Mutu</th><th>Tarif</th></tr></thead>
              <tbody>${k.parameters.map(p => `<tr><td>${p.paramNama}</td><td>${p.paramSatuan || '-'}</td><td>${p.paramBakuMutu || '-'}</td><td>${rp(p.paramHarga)}</td></tr>`).join('')}</tbody>
            </table>
          `).join('')}
        </div>
      </div>
    </div>
  `).join('');
}

async function loadParameterCatalog() {
  const res = await api('api/master.php?type=parameter-katalog');
  if (!res.success) { alert(res.message); return; }
  state.parameterCatalog = res.data || [];
  document.getElementById('parameterCatalogBody').innerHTML = state.parameterCatalog.map((p, index) => `
    <tr>
      <td class="fw-semibold">${escapeHtml(p.paramNama)}</td><td>${escapeHtml(p.paramSatuan || '-')}</td>
      <td>${escapeHtml(p.paramBakuMutu || '-')}</td><td>${escapeHtml(p.paramMetode || '-')}</td>
      <td>${rp(p.paramHarga)}</td><td><span class="badge ${p.paramSourceType === 'mandiri' ? 'bg-success' : 'bg-secondary'}">${p.paramSourceType === 'mandiri' ? 'Di luar paket' : `Paket: ${escapeHtml(p.paket)}`}</span></td>
      <td class="text-nowrap">
        <button class="btn btn-outline-primary btn-sm" onclick="editCatalogParameter(${index})">Edit</button>
        <button class="btn btn-outline-danger btn-sm" onclick="deleteCatalogParameter('${p.paramSourceType}', ${p.paramSourceId})">Hapus</button>
      </td>
    </tr>
  `).join('');
}

function editCatalogParameter(index) {
  const parameter = state.parameterCatalog[index];
  if (!parameter) return;
  const modal = new bootstrap.Modal(document.getElementById('dynamicModal'));
  const form = document.getElementById('dynamicForm');
  document.getElementById('dynamicModalTitle').textContent = 'Edit Parameter';
  document.getElementById('dynamicModalBody').innerHTML = `
    <div class="mb-2"><label class="form-label small">Nama Parameter *</label><input name="paramNama" class="form-control" value="${escapeHtml(parameter.paramNama)}" required></div>
    <div class="row g-2 mb-2">
      <div class="col"><label class="form-label small">Satuan</label><input name="paramSatuan" class="form-control" value="${escapeHtml(parameter.paramSatuan || '')}"></div>
      <div class="col"><label class="form-label small">Tarif (Rp)</label><input type="number" name="paramHarga" class="form-control" min="0" step="0.01" value="${Number(parameter.paramHarga) || 0}" required></div>
    </div>
    <div class="mb-2"><label class="form-label small">Baku Mutu</label><input name="paramBakuMutu" class="form-control" value="${escapeHtml(parameter.paramBakuMutu || '')}"></div>
    <div class="mb-2"><label class="form-label small">Metode Uji</label><input name="paramMetode" class="form-control" value="${escapeHtml(parameter.paramMetode || '')}"></div>
  `;
  form.onsubmit = async (event) => {
    event.preventDefault();
    const payload = Object.fromEntries(new FormData(form));
    const res = await api(`api/master.php?type=parameter-katalog&id=${parameter.paramSourceId}&sourceType=${parameter.paramSourceType}`, {
      method: 'PUT',
      body: JSON.stringify(payload)
    });
    if (res.success) {
      modal.hide();
      await loadParameterCatalog();
      await loadMaster();
    } else alert(res.message);
  };
  modal.show();
}

async function deleteCatalogParameter(sourceType, sourceId) {
  if (!confirm('Hapus parameter ini dari katalog? Parameter tidak akan tersedia untuk pilihan baru.')) return;
  const res = await api(`api/master.php?type=parameter-katalog&id=${sourceId}&sourceType=${sourceType}`, { method: 'DELETE' });
  if (res.success) {
    await loadParameterCatalog();
    await loadMaster();
  } else alert(res.message);
}

function openMasterModal(type) {
  const modal = new bootstrap.Modal(document.getElementById('dynamicModal'));
  const body = document.getElementById('dynamicModalBody');
  document.getElementById('dynamicModalTitle').textContent = 'Tambah ' + type.toUpperCase();

  if (type === 'paket') {
    body.innerHTML = `
      <div class="mb-2"><label class="form-label small">Nama Paket</label><input name="paketNama" class="form-control" required></div>
      <div class="mb-2"><label class="form-label small">Icon Tabler</label><input name="paketIcon" class="form-control" value="ti ti-flask"></div>
      <div class="mb-2"><label class="form-label small">Warna</label><select name="paketWarna" class="form-select"><option value="primary">Biru</option><option value="success">Hijau</option><option value="info">Cyan</option></select></div>
    `;
  } else if (type === 'kategori') {
    body.innerHTML = `
      <div class="mb-2"><label class="form-label small">Paket</label><select name="katParamPaketId" class="form-select">${state.tree.map(p => `<option value="${p.paketId}">${p.paketNama}</option>`).join('')}</select></div>
      <div class="mb-2"><label class="form-label small">Nama Kategori</label><input name="katParamNama" class="form-control" required></div>
    `;
  } else {
    const kats = state.tree.flatMap(p => p.categories.map(k => ({ id: k.katParamId, label: `${p.paketNama} - ${k.katParamNama}` })));
    if (!kats.length) {
      alert('Tambahkan paket dan kategori terlebih dahulu.');
      return;
    }
    body.innerHTML = `
      <div class="mb-2"><label class="form-label small">Kategori</label><select name="paramKatParamId" class="form-select">${kats.map(k => `<option value="${k.id}">${k.label}</option>`).join('')}</select></div>
      <div class="mb-2"><label class="form-label small">Cari Parameter</label><input type="search" class="form-control" oninput="filterParameterOptions(this)" placeholder="Ketik nama parameter"></div>
      <div class="d-flex justify-content-between align-items-center mb-1">
        <label class="form-label small mb-0">Pilih satu atau beberapa parameter</label>
        <small class="text-muted" data-selected-count>0 dipilih</small>
      </div>
      <div class="border rounded p-2" data-parameter-options style="max-height: 260px; overflow-y: auto">
        <div class="small text-muted">Memuat daftar parameter...</div>
      </div>
    `;
    loadParameterOptions(body);
  }

  document.getElementById('dynamicForm').onsubmit = async (e) => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target));
    if (type === 'parameter') {
      payload.paramSources = [...e.target.querySelectorAll('.param-source-check:checked')].map(input => ({
        paramSourceId: Number(input.value),
        paramSourceType: input.dataset.sourceType
      }));
      if (!payload.paramSources.length) {
        alert('Pilih minimal satu parameter.');
        return;
      }
    }
    const res = await api(`api/master.php?type=${type}`, { method: 'POST', body: JSON.stringify(payload) });
    if (res.success) {
      modal.hide();
      await loadMaster();
      if (type === 'parameter') await loadParameterCatalog();
    } else alert(res.message);
  };
  modal.show();
}

async function loadParameterOptions(body) {
  const res = await api('api/master.php?type=parameter-katalog');
  if (!res.success) { alert(res.message); return; }
  const options = body.querySelector('[data-parameter-options]');
  options.innerHTML = (res.data || []).map(p => `
    <label class="catalog-param-option d-flex align-items-start gap-2 border-bottom py-2" data-search="${escapeHtml(`${p.paramNama} ${p.paramSatuan || ''} ${p.paket || ''}`.toLocaleLowerCase('id'))}">
      <input type="checkbox" class="form-check-input param-source-check m-0 mt-1 flex-shrink-0" value="${p.paramSourceId}" data-source-type="${p.paramSourceType}">
      <span class="small"><strong>${escapeHtml(p.paramNama)}</strong> (${escapeHtml(p.paramSatuan || 'tanpa satuan')}) - ${rp(p.paramHarga)}${p.paket ? ` <span class="text-muted">· ${escapeHtml(p.paket)}</span>` : ' <span class="text-success">· Di luar paket</span>'}</span>
    </label>
  `).join('') || '<div class="small text-muted">Belum ada data parameter. Tambahkan melalui halaman Data Parameter.</div>';
  options.addEventListener('change', () => {
    const count = options.querySelectorAll('.param-source-check:checked').length;
    body.querySelector('[data-selected-count]').textContent = `${count} dipilih`;
  });
}

function filterParameterOptions(input) {
  const query = input.value.trim().toLocaleLowerCase('id');
  const options = input.closest('#dynamicModalBody').querySelector('[data-parameter-options]');
  options.querySelectorAll('.catalog-param-option').forEach(option => {
    option.classList.toggle('d-none', !option.dataset.search.includes(query));
  });
}

document.getElementById('parameterKatalogForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = Object.fromEntries(new FormData(e.target));
  const res = await api('api/master.php?type=parameter', { method: 'POST', body: JSON.stringify(payload) });
  if (res.success) {
    e.target.reset();
    e.target.elements.paramHarga.value = '0';
    await loadParameterCatalog();
  } else alert(res.message);
});

async function loadOrderForm() {
  const [tr, pt] = await Promise.all([api('api/master.php?type=tree'), api('api/users.php?type=petugas')]);
  state.tree = tr.data || [];
  state.petugas = pt.data || [];
  // Isi otomatis dari pasien klinik yang dikirim lewat "Buat Permintaan Umum" (bila ada).
  try {
    const raw = sessionStorage.getItem('lims-prefill-pelanggan');
    if (raw) {
      sessionStorage.removeItem('lims-prefill-pelanggan');
      const p = JSON.parse(raw);
      const form = document.getElementById('orderForm');
      if (form && p) {
        if (p.permintaanNamaPelanggan) form.permintaanNamaPelanggan.value = p.permintaanNamaPelanggan;
        if (p.permintaanNoRm) form.permintaanNoRm.value = p.permintaanNoRm;
        if (p.permintaanNoHp) form.permintaanNoHp.value = p.permintaanNoHp;
        if (p.permintaanAlamat) form.permintaanAlamat.value = p.permintaanAlamat;
      }
    }
  } catch (e) { /* abaikan data prefill yang rusak */ }
  const box = document.getElementById('samplesContainer');
  box.innerHTML = '';
  addSampleBlock();
}

function addSampleBlock() {
  const idx = document.querySelectorAll('.sample-item').length + 1;
  const paramHtml = state.tree.map(pkt => `
    <div class="mb-2"><strong class="small text-${pkt.paketWarna}">${pkt.paketNama}:</strong>
      <div class="d-flex flex-wrap gap-3 mt-1">
        ${pkt.categories.flatMap(k => k.parameters).map(p => `
          <label class="form-check-label small">
            <input type="checkbox" class="form-check-input param-chk" value="${p.paramId}" data-harga="${p.paramHarga}" onchange="calcOrderTotal()">
            ${p.paramNama} (${rp(p.paramHarga)})
          </label>
        `).join('')}
      </div>
    </div>
  `).join('');

  const div = document.createElement('div');
  div.className = 'sample-item border rounded p-3 mb-3 bg-light';
  div.innerHTML = `
    <div class="d-flex justify-content-between mb-2"><strong>Titik Sampel #${idx}</strong></div>
    <div class="row g-2 mb-2">
      <div class="col-md-3"><input class="form-control form-control-sm s-lokasi" placeholder="Lokasi Titik Sampel" required></div>
      <div class="col-md-3"><input class="form-control form-control-sm s-jenis" placeholder="Jenis (Air Bersih/Limbah)" required></div>
      <div class="col-md-2"><input class="form-control form-control-sm s-wadah" placeholder="Wadah (Botol Kaca)"></div>
      <div class="col-md-2"><input class="form-control form-control-sm s-volume" placeholder="Volume (500 mL)"></div>
      <div class="col-md-2"><select class="form-select form-select-sm s-petugas"><option value="">Petugas Sampling</option>${state.petugas.map(u => `<option value="${u.userId}">${u.userName}</option>`).join('')}</select></div>
    </div>
    <div class="bg-white p-2 rounded border">${paramHtml}</div>
  `;
  document.getElementById('samplesContainer').appendChild(div);
}

function calcOrderTotal() {
  let total = 0;
  document.querySelectorAll('.param-chk:checked').forEach(c => total += Number(c.dataset.harga || 0));
  document.getElementById('orderTotalText').textContent = rp(total);
}

document.getElementById('orderForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = Object.fromEntries(new FormData(e.target));
  fd.samples = [...document.querySelectorAll('.sample-item')].map(el => ({
    sampelLokasi: el.querySelector('.s-lokasi').value,
    sampelJenis: el.querySelector('.s-jenis').value,
    sampelWadah: el.querySelector('.s-wadah').value,
    sampelVolume: el.querySelector('.s-volume').value,
    sampelPetugasSamplingId: el.querySelector('.s-petugas').value,
    paramIds: [...el.querySelectorAll('.param-chk:checked')].map(c => Number(c.value))
  }));
  const res = await api('api/permintaan.php', { method: 'POST', body: JSON.stringify(fd) });
  alert(res.message);
  if (res.success) { e.target.reset(); navigate('dashboard'); }
});

async function loadLabQueue() {
  const res = await api('api/hasil.php');
  document.getElementById('labQueueBody').innerHTML = (res.data || []).map(r => `
    <tr>
      <td class="fw-semibold">${r.permintaanNomor}</td><td>${r.permintaanTgl}</td>
      <td>${r.terisiParam}/${r.totalParam} Terisi (${r.finalParam} Final)</td>
      <td>${statusBadge[r.permintaanStatus]}</td>
      <td><button class="btn btn-primary btn-sm" onclick="openHasilModal(${r.permintaanId}, '${r.permintaanNomor}')">Input Hasil</button></td>
    </tr>
  `).join('');
}

async function openHasilModal(reqId, nomor) {
  state.activeReqId = reqId;
  document.getElementById('hasilModalTitle').textContent = 'Input Hasil Uji - ' + nomor;
  const res = await api(`api/hasil.php?permintaanId=${reqId}`);
  document.getElementById('hasilFormBody').innerHTML = (res.data || []).map(d => `
    <tr data-detail-id="${d.detailId}">
      <td>${d.sampelNomor}<br><small class="text-muted">${d.sampelLokasi || ''}</small></td>
      <td>${d.paramNama}</td><td>${d.detailSatuan || '-'}</td><td>${d.detailBakuMutu || '-'}</td>
      <td><input class="form-control form-control-sm h-metode" value="${d.hasilMetode || ''}"></td>
      <td><input class="form-control form-control-sm h-nilai" value="${d.hasilNilai || ''}" placeholder="Nilai uji"></td>
    </tr>
  `).join('');
  new bootstrap.Modal(document.getElementById('hasilModal')).show();
}

async function saveHasil(finalizeOrder) {
  const results = [...document.querySelectorAll('#hasilFormBody tr')].map(tr => ({
    permintaanDetailId: Number(tr.dataset.detailId),
    hasilMetode: tr.querySelector('.h-metode').value,
    hasilNilai: tr.querySelector('.h-nilai').value
  }));
  const res = await api('api/hasil.php', {
    method: 'POST',
    body: JSON.stringify({ permintaanId: state.activeReqId, finalizeOrder, results })
  });
  alert(res.message);
  if (res.success) {
    bootstrap.Modal.getInstance(document.getElementById('hasilModal')).hide();
    loadLabQueue();
  }
}

async function loadBilling() {
  const res = await api('api/permintaan.php');
  document.getElementById('billingBody').innerHTML = (res.data || []).map(o => `
    <tr>
      <td class="fw-semibold">${o.permintaanNomor}</td><td>${o.permintaanNamaPelanggan}</td><td>${rp(o.totalBiaya)}</td>
      <td>${statusBadge[o.permintaanStatus]}</td>
      <td>${o.permintaanPaymentStatus == 1 ? `<span class="badge bg-success">Lunas (${o.permintaanPaymentMethod || 'Tunai'})</span>` : '<span class="badge bg-danger">Belum Bayar</span>'}</td>
      <td class="d-flex gap-1">
        ${o.permintaanPaymentStatus == 0 ? `<button class="btn btn-outline-success btn-sm" onclick="markPaid(${o.permintaanId})">Lunasi</button>` : ''}
        <button class="btn btn-primary btn-sm" ${o.permintaanStatus != 3 ? 'disabled' : ''} onclick="previewLhu(${o.permintaanId})">LHU</button>
      </td>
    </tr>
  `).join('');
}

async function markPaid(id) {
  const method = prompt('Metode pembayaran (Tunai / Transfer / QRIS):', 'Tunai');
  if (!method) return;
  const res = await api(`api/permintaan.php?action=payment&id=${id}`, {
    method: 'PUT',
    body: JSON.stringify({ permintaanPaymentStatus: 1, permintaanPaymentMethod: method })
  });
  if (res.success) loadBilling();
}

async function previewLhu(id) {
  const res = await api(`api/permintaan.php?id=${id}`);
  if (!res.success) return;
  const o = res.data;
  document.getElementById('printArea').innerHTML = `
    <div class="p-3">
      <div class="text-center border-bottom pb-2 mb-3">
        <h4 class="fw-bold mb-0">LAPORAN HASIL UJI LABORATORIUM</h4>
        <small>Nomor LHU: ${o.permintaanNomor}</small>
      </div>
      <table class="table table-borderless table-sm small mb-3">
        <tr><td width="160">Pelanggan</td><td>: <strong>${o.permintaanNamaPelanggan}</strong></td><td width="160">Tanggal Order</td><td>: ${o.permintaanTgl}</td></tr>
        <tr><td>Alamat</td><td>: ${o.permintaanAlamat || '-'}</td><td>Tanggal Selesai</td><td>: ${o.permintaanTglDiperiksa || '-'}</td></tr>
        <tr><td>Acuan Baku Mutu</td><td>: ${o.permintaanBakuMutu || '-'}</td><td>Analis Penguji</td><td>: ${o.namaPetugasPengujian || '-'}</td></tr>
      </table>
      ${o.samples.map(s => `
        <h6 class="fw-bold mt-3">Sampel: ${s.sampelNomor} - ${s.sampelJenis || ''} (${s.sampelLokasi || '-'})</h6>
        <table class="table table-bordered table-sm small">
          <thead class="table-light"><tr><th>Parameter</th><th>Hasil Uji</th><th>Satuan</th><th>Baku Mutu</th><th>Metode</th></tr></thead>
          <tbody>${s.details.map(d => `<tr><td>${d.paramNama}</td><td class="fw-bold">${d.hasilNilai || '-'}</td><td>${d.detailSatuan || '-'}</td><td>${d.detailBakuMutu || '-'}</td><td>${d.hasilMetode || '-'}</td></tr>`).join('')}</tbody>
        </table>
      `).join('')}
      <div class="text-end mt-4 small">
        <p class="mb-5">Penanggung Jawab Teknis,</p>
        <strong>${o.namaPetugasPengujian || 'Kepala Laboratorium'}</strong><br>NIP. ${o.nipPetugasPengujian || '-'}
      </div>
    </div>
  `;
  new bootstrap.Modal(document.getElementById('lhuModal')).show();
}

async function loadUsers() {
  const [res, meta] = await Promise.all([api('api/users.php'), api('api/users.php?type=meta')]);
  if (!res.success) { alert(res.message); return; }
  const metaRes = meta.success ? meta.data : { levels: [], modules: [] };
  const levelOptions = (u) => metaRes.levels.map(l => `<option value="${l.userLevelId}" ${Number(l.userLevelId) === Number(u.userLevId) ? 'selected' : ''}>${l.userLevelTitle}</option>`).join('');
  document.getElementById('usersBody').innerHTML = (res.data || []).map(u => `
    <tr>
      <td><input class="form-control form-control-sm up-name" value="${escapeHtml(u.userName)}"></td>
      <td><input class="form-control form-control-sm up-nip" value="${escapeHtml(u.userNip || '')}" placeholder="NIP">
          <input class="form-control form-control-sm up-jabatan mt-1" value="${escapeHtml(u.userJabatan || '')}" placeholder="Jabatan"></td>
      <td><input class="form-control form-control-sm up-username" value="${escapeHtml(u.userUsername)}">
          <input type="password" class="form-control form-control-sm up-password mt-1" placeholder="Kosongkan bila tidak diubah"></td>
      <td><select class="form-select form-select-sm up-level">${levelOptions(u)}</select></td>
      <td>
        <div class="border rounded p-2 small" style="max-height:110px;overflow:auto">
          ${metaRes.modules.map(m => `<label class="d-block"><input type="checkbox" class="up-mod" value="${m.modId}" ${u.modIds.includes(Number(m.modId)) ? 'checked' : ''}> ${escapeHtml(m.modTitle)}</label>`).join('')}
        </div>
      </td>
      <td class="text-nowrap">
        <button class="btn btn-primary btn-sm" onclick="saveUserRow(${u.userId}, this)">Simpan</button>
        <button class="btn btn-outline-danger btn-sm" onclick="deleteUser(${u.userId})">Hapus</button>
      </td>
    </tr>
  `).join('');
}

async function saveUserRow(id, btn) {
  const row = btn.closest('tr');
  const payload = {
    userName: row.querySelector('.up-name').value,
    userNip: row.querySelector('.up-nip').value,
    userJabatan: row.querySelector('.up-jabatan').value,
    userUsername: row.querySelector('.up-username').value,
    userPassword: row.querySelector('.up-password').value,
    userLevId: row.querySelector('.up-level').value,
    userStatus: 1,
    modIds: [...row.querySelectorAll('.up-mod:checked')].map(c => Number(c.value))
  };
  const res = await api(`api/users.php?id=${id}`, { method: 'PUT', body: JSON.stringify(payload) });
  alert(res.message);
  if (res.success) loadUsers();
}

async function openUserModal() {
  const meta = await api('api/users.php?type=meta');
  const modal = new bootstrap.Modal(document.getElementById('dynamicModal'));
  document.getElementById('dynamicModalTitle').textContent = 'Tambah User Baru';
  document.getElementById('dynamicModalBody').innerHTML = `
    <div class="mb-2"><label class="form-label small">Nama Lengkap</label><input name="userName" class="form-control" required></div>
    <div class="row g-2 mb-2">
      <div class="col"><label class="form-label small">NIP</label><input name="userNip" class="form-control"></div>
      <div class="col"><label class="form-label small">Jabatan</label><input name="userJabatan" class="form-control"></div>
    </div>
    <div class="row g-2 mb-2">
      <div class="col"><label class="form-label small">Username</label><input name="userUsername" class="form-control" required></div>
      <div class="col"><label class="form-label small">Password</label><input type="password" name="userPassword" class="form-control" required></div>
    </div>
    <div class="mb-2"><label class="form-label small">Level</label><select name="userLevId" class="form-select">${meta.data.levels.map(l => `<option value="${l.userLevelId}">${l.userLevelTitle}</option>`).join('')}</select></div>
    <label class="form-label small">Hak Akses Modul:</label>
    <div class="border rounded p-2">${meta.data.modules.map(m => `<label class="d-block small"><input type="checkbox" class="u-mod" value="${m.modId}" checked> ${m.modTitle}</label>`).join('')}</div>
  `;
  document.getElementById('dynamicForm').onsubmit = async (e) => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target));
    payload.modIds = [...document.querySelectorAll('.u-mod:checked')].map(c => Number(c.value));
    const res = await api('api/users.php', { method: 'POST', body: JSON.stringify(payload) });
    if (res.success) { modal.hide(); loadUsers(); } else alert(res.message);
  };
  modal.show();
}

async function deleteUser(id) {
  if (!confirm('Hapus user ini?')) return;
  const res = await api(`api/users.php?id=${id}`, { method: 'DELETE' });
  if (res.success) loadUsers(); else alert(res.message);
}

// =================== MODUL KLINIK ===================
const klinikStatusBadge = {
  0: '<span class="badge bg-secondary">Draft</span>',
  1: '<span class="badge bg-primary">Diajukan</span>',
  2: '<span class="badge bg-warning text-dark">Diproses</span>',
  3: '<span class="badge bg-success">Selesai</span>'
};

function klinikUmurText(p) {
  if (!p) return '-';
  const parts = [];
  if (Number(p.pasienUmurTahun)) parts.push(`${p.pasienUmurTahun} th`);
  if (Number(p.pasienUmurBulan)) parts.push(`${p.pasienUmurBulan} bl`);
  if (Number(p.pasienUmurHari)) parts.push(`${p.pasienUmurHari} hr`);
  return parts.join(' ') || '-';
}

async function loadKlinik() {
  const [st, list] = await Promise.all([api('api/klinik.php?type=stats'), api('api/klinik.php?type=permintaan')]);
  if (st.success) {
    const map = Object.fromEntries((st.data.byStatus || []).map(x => [x.permintaanStatus, x.total]));
    document.getElementById('klinikStatsCards').innerHTML = `
      <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Total Permohonan</small><h3 class="fw-bold text-primary mb-0">${st.data.totalPermintaan || 0}</h3></div></div>
      <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Total Pasien</small><h3 class="fw-bold text-info mb-0">${st.data.totalPasien || 0}</h3></div></div>
      <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Diproses</small><h3 class="fw-bold text-warning mb-0">${map[2] || 0}</h3></div></div>
      <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted">Pendapatan Lunas</small><h4 class="fw-bold mb-0">${rp(st.data.totalPaidRevenue)}</h4></div></div>
    `;
  }
  document.getElementById('klinikPermintaanBody').innerHTML = (list.data || []).map(o => `
    <tr>
      <td class="fw-semibold">${escapeHtml(o.permintaanNoRegister || '-')}</td>
      <td>${String(o.permintaanTgl || '').substring(0, 10)}</td>
      <td>${escapeHtml(o.pasienNama)}<br><small class="text-muted">RM: ${escapeHtml(o.pasienNoRm || '-')}</small></td>
      <td>${o.jumlahPemeriksaan} pemeriksaan</td>
      <td>${rp(o.totalBiaya)}</td>
      <td>${klinikStatusBadge[o.permintaanStatus] || '-'}</td>
      <td>${o.permintaanPaymentStatus == 1 ? '<span class="badge bg-success">Lunas</span>' : '<span class="badge bg-danger">Belum</span>'}</td>
      <td class="text-nowrap">
        <button class="btn btn-outline-primary btn-sm" onclick="klinikPreview(${o.permintaanId})">Detail</button>
        <button class="btn btn-outline-success btn-sm" ${Number(o.permintaanStatus) === 3 ? '' : 'disabled'} onclick="klinikPreviewLhu(${o.permintaanId})">LHU</button>
        <button class="btn btn-outline-warning btn-sm" onclick="klinikPermintaanEdit(${o.permintaanId})">Edit</button>
        <button class="btn btn-outline-danger btn-sm" onclick="klinikPermintaanDelete(${o.permintaanId})">Hapus</button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="8" class="text-center text-muted py-3">Belum ada permohonan klinik.</td></tr>';
}

// ---- Pasien ----
async function loadKlinikPasien() {
  const q = document.getElementById('klinikPasienSearch')?.value?.trim() || '';
  const res = await api('api/klinik.php?type=pasien' + (q ? `&q=${encodeURIComponent(q)}` : ''));
  if (!res.success) { alert(res.message); return; }
  state.klinikPasien = res.data || [];
  document.getElementById('klinikPasienBody').innerHTML = state.klinikPasien.map(p => `
    <tr>
      <td>${escapeHtml(p.pasienNoRm || '-')}</td>
      <td class="fw-semibold">${escapeHtml(p.pasienNama)}</td>
      <td>${klinikUmurText(p)}</td>
      <td>${escapeHtml(p.pasienJenisKelamin || '-')}</td>
      <td>${escapeHtml(p.pasienNoHp || '-')}</td>
      <td>${p.pasienWaliNama ? `${escapeHtml(p.pasienWaliNama)} <small class="text-muted">(${escapeHtml(p.pasienWaliHubungan || '-')})</small>` : '-'}</td>
      <td class="text-nowrap">
        <button class="btn btn-outline-secondary btn-sm" onclick="klinikPasienDetail(${p.pasienId})">Riwayat</button>
        <button class="btn btn-outline-primary btn-sm" onclick="klinikPasienForm(${p.pasienId})">Edit</button>
        <button class="btn btn-outline-danger btn-sm" onclick="klinikPasienDelete(${p.pasienId})">Hapus</button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="7" class="text-center text-muted py-3">Belum ada data pasien.</td></tr>';
}

function klinikHitungUmur(tanggalLahir, tanggalAcuan = new Date()) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(tanggalLahir || '')) return null;
  const [tahunLahir, bulanLahir, hariLahir] = tanggalLahir.split('-').map(Number);
  const lahir = new Date(Date.UTC(tahunLahir, bulanLahir - 1, hariLahir));
  if (lahir.getUTCFullYear() !== tahunLahir || lahir.getUTCMonth() !== bulanLahir - 1 || lahir.getUTCDate() !== hariLahir) return null;

  const sekarang = new Date(Date.UTC(tanggalAcuan.getFullYear(), tanggalAcuan.getMonth(), tanggalAcuan.getDate()));
  if (lahir > sekarang) return null;

  let totalBulan = (sekarang.getUTCFullYear() - tahunLahir) * 12 + sekarang.getUTCMonth() - (bulanLahir - 1);
  const bulanUmur = new Date(Date.UTC(tahunLahir, bulanLahir - 1 + totalBulan, 1));
  const hariMaksimum = new Date(Date.UTC(bulanUmur.getUTCFullYear(), bulanUmur.getUTCMonth() + 1, 0)).getUTCDate();
  bulanUmur.setUTCDate(Math.min(hariLahir, hariMaksimum));
  if (bulanUmur > sekarang) totalBulan -= 1;

  const tanggalPatokan = new Date(Date.UTC(tahunLahir, bulanLahir - 1 + totalBulan, 1));
  const hariPatokanMaksimum = new Date(Date.UTC(tanggalPatokan.getUTCFullYear(), tanggalPatokan.getUTCMonth() + 1, 0)).getUTCDate();
  tanggalPatokan.setUTCDate(Math.min(hariLahir, hariPatokanMaksimum));
  return {
    tahun: Math.floor(totalBulan / 12),
    bulan: totalBulan % 12,
    hari: Math.floor((sekarang - tanggalPatokan) / 86400000),
  };
}

function klinikPasienForm(id = 0) {
  const pasien = id ? (state.klinikPasien || []).find(p => Number(p.pasienId) === Number(id)) : null;
  const modal = new bootstrap.Modal(document.getElementById('dynamicModal'));
  const hariIni = new Date();
  const tanggalMaksimum = `${hariIni.getFullYear()}-${String(hariIni.getMonth() + 1).padStart(2, '0')}-${String(hariIni.getDate()).padStart(2, '0')}`;
  document.getElementById('dynamicModalTitle').textContent = pasien ? 'Edit Pasien' : 'Tambah Pasien Klinik';
  document.getElementById('dynamicModalBody').innerHTML = `
    ${pasien ? '' : `<div class="d-flex justify-content-end mb-2">
      <button type="button" class="btn btn-outline-secondary btn-sm" onclick="klinikAmbilDariPelanggan()"><i class="ti ti-download" aria-hidden="true"></i> Ambil dari Pelanggan Umum</button>
    </div>`}
    <div class="row g-2 mb-2">
      <div class="col-8"><label class="form-label small">Nama Pasien *</label><input name="pasienNama" class="form-control" value="${escapeHtml(pasien?.pasienNama || '')}" required></div>
      <div class="col-4"><label class="form-label small">No. RM</label><input name="pasienNoRm" class="form-control" placeholder="Kosongkan = otomatis" value="${escapeHtml(pasien?.pasienNoRm || '')}"></div>
    </div>
    <div class="row g-2 mb-2">
      <div class="col-4"><label class="form-label small">Tgl. Lahir</label><input type="date" name="pasienTglLahir" max="${tanggalMaksimum}" class="form-control" value="${escapeHtml(pasien?.pasienTglLahir || '')}"></div>
      <div class="col-2"><label class="form-label small">Umur (Th)</label><input type="number" min="0" name="pasienUmurTahun" class="form-control" value="${Number(pasien?.pasienUmurTahun) || 0}"></div>
      <div class="col-2"><label class="form-label small">Bulan</label><input type="number" min="0" name="pasienUmurBulan" class="form-control" value="${Number(pasien?.pasienUmurBulan) || 0}"></div>
      <div class="col-2"><label class="form-label small">Hari</label><input type="number" min="0" name="pasienUmurHari" class="form-control" value="${Number(pasien?.pasienUmurHari) || 0}"></div>
      <div class="col-2"><label class="form-label small">JK</label><select name="pasienJenisKelamin" class="form-select"><option value="">-</option><option value="L" ${pasien?.pasienJenisKelamin === 'L' ? 'selected' : ''}>L</option><option value="P" ${pasien?.pasienJenisKelamin === 'P' ? 'selected' : ''}>P</option></select></div>
    </div>
    <div class="row g-2 mb-2">
      <div class="col-8"><label class="form-label small">Alamat</label><input name="pasienAlamat" class="form-control" value="${escapeHtml(pasien?.pasienAlamat || '')}"></div>
      <div class="col-4"><label class="form-label small">No. HP</label><input type="tel" inputmode="numeric" pattern="[0-9]*" title="Masukkan angka saja" autocomplete="tel" name="pasienNoHp" class="form-control" value="${escapeHtml(pasien?.pasienNoHp || '')}"></div>
    </div>
    <div class="border rounded p-2 mb-1 bg-light">
      <div class="small fw-semibold mb-1">Wali Pasien <span class="text-muted">(untuk anak / lanjut usia)</span></div>
      <div class="row g-2">
        <div class="col-5"><input name="pasienWaliNama" class="form-control form-control-sm" placeholder="Nama wali" value="${escapeHtml(pasien?.pasienWaliNama || '')}"></div>
        <div class="col-3"><input name="pasienWaliHubungan" class="form-control form-control-sm" placeholder="Hubungan" value="${escapeHtml(pasien?.pasienWaliHubungan || '')}"></div>
        <div class="col-4"><input type="tel" inputmode="numeric" pattern="[0-9]*" title="Masukkan angka saja" autocomplete="tel" name="pasienWaliNoHp" class="form-control form-control-sm" placeholder="No. HP wali" value="${escapeHtml(pasien?.pasienWaliNoHp || '')}"></div>
      </div>
    </div>
  `;
  const tanggalLahirInput = document.querySelector('#dynamicModalBody [name="pasienTglLahir"]');
  const umurTahunInput = document.querySelector('#dynamicModalBody [name="pasienUmurTahun"]');
  const umurBulanInput = document.querySelector('#dynamicModalBody [name="pasienUmurBulan"]');
  const umurHariInput = document.querySelector('#dynamicModalBody [name="pasienUmurHari"]');
  const perbaruiUmur = () => {
    const umur = klinikHitungUmur(tanggalLahirInput.value);
    umurTahunInput.value = umur?.tahun ?? '';
    umurBulanInput.value = umur?.bulan ?? '';
    umurHariInput.value = umur?.hari ?? '';
  };
  tanggalLahirInput.addEventListener('input', perbaruiUmur);
  if (tanggalLahirInput.value) perbaruiUmur();
  document.getElementById('dynamicForm').onsubmit = async (e) => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target));
    const url = id ? `api/klinik.php?type=pasien&id=${id}` : 'api/klinik.php?type=pasien';
    const res = await api(url, { method: id ? 'PUT' : 'POST', body: JSON.stringify(payload) });
    if (res.success) {
      modal.hide();
      if (!id && res.data?.pasienNoRm) alert('Pasien tersimpan dengan No. RM: ' + res.data.pasienNoRm);
      if (document.getElementById('view-klinik-pasien').classList.contains('d-none') === false) loadKlinikPasien();
      if (state.klinikMaster) loadKlinikMaster();
      klinikRefreshPasienSelect(res.data?.pasienId);
    } else alert(res.message);
  };
  modal.show();
}

async function klinikPasienDelete(id) {
  if (!confirm('Nonaktifkan pasien ini? Data riwayat permohonan tetap tersimpan.')) return;
  const res = await api(`api/klinik.php?type=pasien&id=${id}`, { method: 'DELETE' });
  if (res.success) loadKlinikPasien(); else alert(res.message);
}

// Tarik data pelanggan dari modul Permintaan Uji umum ke form pasien klinik.
async function klinikAmbilDariPelanggan() {
  const q = prompt('Cari nama pelanggan atau No. RM dari Permintaan Uji umum:', '');
  if (q === null) return;
  const res = await api(`api/klinik.php?type=pelanggan&q=${encodeURIComponent(q.trim())}`);
  if (!res.success) { alert(res.message); return; }
  const list = res.data || [];
  if (!list.length) { alert('Pelanggan tidak ditemukan.'); return; }
  let pilih = list[0];
  if (list.length > 1) {
    const label = list.map((p, i) => `${i + 1}. ${p.nama} (RM: ${p.noRm || '-'})`).join('\n');
    const jawab = prompt(`Pilih nomor pelanggan:\n${label}`, '1');
    if (jawab === null) return;
    pilih = list[Number(jawab) - 1];
    if (!pilih) { alert('Pilihan tidak valid.'); return; }
  }
  const body = document.getElementById('dynamicModalBody');
  if (!body) return;
  body.querySelector('[name="pasienNama"]').value = pilih.nama || '';
  body.querySelector('[name="pasienNoRm"]').value = pilih.noRm || '';
  body.querySelector('[name="pasienNoHp"]').value = String(pilih.noHp || '').replace(/[^0-9]/g, '');
  body.querySelector('[name="pasienAlamat"]').value = pilih.alamat || '';
}
// ---- Master ----
async function loadKlinikMaster() {
  const res = await api('api/klinik.php?type=master');
  if (!res.success) { alert(res.message); return; }
  state.klinikMaster = res.data;
  const render = (elId, items, entity, nameKey, extra) => {
    document.getElementById(elId).innerHTML = items.map(it => `
      <li class="list-group-item d-flex justify-content-between align-items-center">
        <span>${escapeHtml(it[nameKey])}${extra(it) ? ` <small class="text-muted">${escapeHtml(extra(it))}</small>` : ''}</span>
        <span class="text-nowrap">
          <button class="btn btn-outline-primary btn-sm py-0" onclick="klinikMasterForm('${entity}', ${it[entity === 'dokter' ? 'dokterId' : entity === 'tindakan' ? 'tindakanId' : 'lokasiId']})">Edit</button>
          <button class="btn btn-outline-danger btn-sm py-0" onclick="klinikMasterDelete('${entity}', ${it[entity === 'dokter' ? 'dokterId' : entity === 'tindakan' ? 'tindakanId' : 'lokasiId']})">×</button>
        </span>
      </li>
    `).join('') || '<li class="list-group-item text-muted">Belum ada data.</li>';
  };
  render('klinikMasterDokter', res.data.dokter, 'dokter', 'dokterNama', it => it.dokterSpesialisasi);
  render('klinikMasterTindakan', res.data.tindakan, 'tindakan', 'tindakanNama', it => it.tindakanKeterangan);
  render('klinikMasterLokasi', res.data.lokasi, 'lokasi', 'lokasiNama', it => it.lokasiKeterangan);
}

function klinikMasterForm(entity, id = 0) {
  const cfg = {
    dokter: { title: 'Dokter Pengirim', items: state.klinikMaster?.dokter || [], pk: 'dokterId', name: 'dokterNama', fields: [['dokterNama', 'Nama Dokter'], ['dokterSpesialisasi', 'Spesialisasi'], ['dokterNoHp', 'No. HP']] },
    tindakan: { title: 'Tindakan Medis Khusus', items: state.klinikMaster?.tindakan || [], pk: 'tindakanId', name: 'tindakanNama', fields: [['tindakanNama', 'Nama Tindakan'], ['tindakanKeterangan', 'Keterangan']] },
    lokasi: { title: 'Lokasi Pengambilan Sampel', items: state.klinikMaster?.lokasi || [], pk: 'lokasiId', name: 'lokasiNama', fields: [['lokasiNama', 'Nama Lokasi'], ['lokasiKeterangan', 'Keterangan']] }
  }[entity];
  if (!cfg) return;
  const item = id ? cfg.items.find(x => Number(x[cfg.pk]) === Number(id)) : null;
  const modal = new bootstrap.Modal(document.getElementById('dynamicModal'));
  document.getElementById('dynamicModalTitle').textContent = (item ? 'Edit ' : 'Tambah ') + cfg.title;
  document.getElementById('dynamicModalBody').innerHTML = cfg.fields.map(([name, label]) => `
    <div class="mb-2"><label class="form-label small">${label}</label>
    <input ${/nohp/i.test(name) ? 'type="tel" inputmode="numeric" pattern="[0-9]*" title="Masukkan angka saja" autocomplete="tel"' : 'type="text"'} name="${name}" class="form-control" value="${escapeHtml(item?.[name] || '')}" ${name === cfg.name ? 'required' : ''}></div>
  `).join('');
  document.getElementById('dynamicForm').onsubmit = async (e) => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target));
    const url = `api/klinik.php?type=master&entity=${entity}` + (id ? `&id=${id}` : '');
    const res = await api(url, { method: id ? 'PUT' : 'POST', body: JSON.stringify(payload) });
    if (res.success) { modal.hide(); loadKlinikMaster(); } else alert(res.message);
  };
  modal.show();
}

async function klinikMasterDelete(entity, id) {
  if (!confirm('Nonaktifkan data master ini?')) return;
  const res = await api(`api/klinik.php?type=master&entity=${entity}&id=${id}`, { method: 'DELETE' });
  if (res.success) loadKlinikMaster(); else alert(res.message);
}

// ---- Permohonan Baru ----
function klinikSetFormMode(isEdit) {
  const title = document.getElementById('klinikFormTitle');
  const btn = document.getElementById('klinikSubmitBtn');
  if (title) title.textContent = isEdit ? 'Edit Permohonan Uji Klinik' : 'Tambah Permohonan Uji Klinik';
  if (btn) btn.textContent = isEdit ? 'Simpan Perubahan' : 'Simpan Permohonan';
}

async function klinikInitForm() {
  state.klinikEditId = null;
  document.getElementById('klinikForm')?.reset();
  klinikSetFormMode(false);
  const [res, cat] = await Promise.all([api('api/klinik.php?type=master'), api('api/master.php?type=parameter-katalog')]);
  if (!res.success) { alert(res.message); return; }
  state.klinikMaster = res.data;
  state.parameterCatalog = cat.success ? (cat.data || []) : [];
  klinikFillPasienSelect();
  klinikFillSelect('klinikDokterSelect', res.data.dokter, 'dokter', '');
  klinikFillSelect('klinikLokasiSelect', res.data.lokasi, 'lokasi', '');
  klinikFillSelect('klinikTindakanSelect', res.data.tindakan, 'tindakan', '');
  const petugasOpts = (res.data.petugas || []).map(u => `<option value="${u.userId}">${escapeHtml(u.userName)}</option>`).join('');
  document.getElementById('klinikPetugasRegistrasi').innerHTML = `<option value="">-</option>${petugasOpts}`;
  document.getElementById('klinikPetugasPenerima').innerHTML = `<option value="">-</option>${petugasOpts}`;
  const container = document.getElementById('klinikItemsContainer');
  container.innerHTML = '';
  klinikAddItemRow();
  klinikAddItemRow();
}

function klinikFillSelect(elId, items, entity, placeholder) {
  const el = document.getElementById(elId);
  if (!el) return;
  el.innerHTML = `<option value="">${placeholder || '- Pilih -'}</option>` + (items || []).map(it => {
    const name = it[`${entity}Nama`] || it[`${entity}Keterangan`];
    const val = it[`${entity}Id`];
    return `<option value="${val}">${escapeHtml(name)}</option>`;
  }).join('');
}

async function klinikFillPasienSelect(selectedId = 0) {
  const res = await api('api/klinik.php?type=pasien');
  const el = document.getElementById('klinikPasienSelect');
  if (!el) return;
  state.klinikPasien = res.data || [];
  el.onchange = klinikIsiNoHpPasien;
  el.innerHTML = '<option value="">- Pilih Pasien -</option>' + state.klinikPasien.map(p =>
    `<option value="${p.pasienId}" ${Number(selectedId) === Number(p.pasienId) ? 'selected' : ''}>${escapeHtml(p.pasienNama)} (RM: ${escapeHtml(p.pasienNoRm || '-')})</option>`
  ).join('');
  if (selectedId) klinikIsiNoHpPasien();
}

function klinikIsiNoHpPasien() {
  const pasienId = Number(document.getElementById('klinikPasienSelect')?.value);
  const pasien = (state.klinikPasien || []).find(item => Number(item.pasienId) === pasienId);
  const noHpInput = document.querySelector('#klinikForm [name="permintaanNoHpPasien"]');
  if (noHpInput) noHpInput.value = String(pasien?.pasienNoHp || '').replace(/[^0-9]/g, '');
}

function klinikRefreshPasienSelect(selectedId = 0) {
  if (document.getElementById('klinikPasienSelect')) klinikFillPasienSelect(selectedId);
}

function klinikAddItemRow(data = null) {
  const container = document.getElementById('klinikItemsContainer');
  const catalog = state.parameterCatalog || [];
  const options = catalog.map((p, i) => `<option value="${i}">${escapeHtml(p.paramNama)} (${rp(p.paramHarga)})</option>`).join('');
  const div = document.createElement('div');
  div.className = 'klinik-item-row row g-2 align-items-end mb-2 border rounded p-2 bg-light';
  div.innerHTML = `
    <div class="col-12 col-md-4"><label class="form-label small mb-0">Pilih dari Katalog</label>
      <select class="form-select form-select-sm ki-katalog" onchange="handleKatalogChange(this)"><option value="">- Manual / Ketik sendiri -</option>${options}</select></div>
    <div class="col-12 col-md-4"><label class="form-label small mb-0">Nama Pemeriksaan *</label><input class="form-control form-control-sm ki-nama" placeholder="Ketik nama pemeriksaan" required></div>
    <div class="col-6 col-md-1"><label class="form-label small mb-0">Satuan</label><input class="form-control form-control-sm ki-satuan" placeholder="mg/L"></div>
    <div class="col-6 col-md-1"><label class="form-label small mb-0">Tarif</label><input type="number" min="0" class="form-control form-control-sm ki-harga" value="0"></div>
    <div class="col-6 col-md-1"><label class="form-label small mb-0">Baku Mutu</label><input class="form-control form-control-sm ki-baku" placeholder="opsional"></div>
    <div class="col-6 col-md-1 text-end"><button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="klinikRemoveItemRow(this)">×</button></div>
  `;
  if (data) {
    div.querySelector('.ki-nama').value = data.nama || '';
    div.querySelector('.ki-satuan').value = data.satuan || '';
    div.querySelector('.ki-harga').value = Number(data.harga) || 0;
    div.querySelector('.ki-baku').value = data.baku || '';
    if (data.paramId) div.dataset.paramId = data.paramId;
  }
  div.querySelector('.ki-harga').addEventListener('input', klinikCalcTotal);
  container.appendChild(div);
}

// Menangani pilihan pada dropdown katalog: isi otomatis atau kosongkan untuk input manual.
function handleKatalogChange(selectElement) {
  const rowDiv = selectElement.closest('.klinik-item-row');
  const namaInput = rowDiv.querySelector('.ki-nama');
  const satuanInput = rowDiv.querySelector('.ki-satuan');
  const hargaInput = rowDiv.querySelector('.ki-harga');
  const bakuInput = rowDiv.querySelector('.ki-baku');
  const value = selectElement.value;

  if (value === '') {
    // Manual / Ketik sendiri: kosongkan & biarkan petugas mengisi sendiri.
    namaInput.value = '';
    satuanInput.value = '';
    hargaInput.value = '0';
    bakuInput.value = '';
    delete rowDiv.dataset.paramId;
  } else {
    const p = (state.parameterCatalog || [])[Number(value)];
    if (!p) return;
    namaInput.value = p.paramNama;
    satuanInput.value = p.paramSatuan || '';
    hargaInput.value = Number(p.paramHarga) || 0;
    bakuInput.value = p.paramBakuMutu || '';
    rowDiv.dataset.paramId = p.paramSourceId;
  }
  klinikCalcTotal();
}

function klinikRemoveItemRow(btn) {
  btn.closest('.klinik-item-row').remove();
  klinikCalcTotal();
}

function klinikCalcTotal() {
  const form = document.querySelector('[data-klinik-scope]');
  if (!form) return;
  let total = 0;
  form.querySelectorAll('.klinik-item-row').forEach(row => {
    total += Number(row.querySelector('.ki-harga')?.value || 0);
  });
  const el = form.querySelector('[data-klinik-total]');
  if (el) el.textContent = rp(total);
}

document.getElementById('klinikForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = Object.fromEntries(new FormData(e.target));
  const items = [...document.querySelectorAll('.klinik-item-row')].map(row => ({
    detailParamId: row.dataset.paramId || null,
    detailNamaPemeriksaan: row.querySelector('.ki-nama').value,
    detailSatuan: row.querySelector('.ki-satuan').value,
    detailHarga: row.querySelector('.ki-harga').value,
    detailBakuMutu: row.querySelector('.ki-baku').value
  })).filter(it => it.detailNamaPemeriksaan.trim() !== '');
  if (!items.length) { alert('Tambahkan minimal satu pemeriksaan.'); return; }
  fd.items = items;
  const editId = state.klinikEditId;
  const url = editId ? `api/klinik.php?type=permintaan&action=edit&id=${editId}` : 'api/klinik.php?type=permintaan';
  const res = await api(url, { method: editId ? 'PUT' : 'POST', body: JSON.stringify(fd) });
  alert(res.message);
  if (res.success) { state.klinikEditId = null; e.target.reset(); navigate('klinik'); }
});

// Isi form permohonan untuk mode edit.
async function klinikPermintaanEdit(id) {
  const [res, master, cat] = await Promise.all([
    api(`api/klinik.php?type=permintaan&id=${id}`),
    api('api/klinik.php?type=master'),
    api('api/master.php?type=parameter-katalog')
  ]);
  if (!res.success) { alert(res.message); return; }
  const o = res.data;
  state.klinikMaster = master.success ? master.data : state.klinikMaster;
  state.parameterCatalog = cat.success ? (cat.data || []) : [];
  state.klinikEditId = id;

  // Tampilkan view form langsung (tanpa memicu klinikInitForm yang mereset isian).
  document.querySelectorAll('.app-view').forEach(v => v.classList.add('d-none'));
  document.getElementById('view-klinik-permintaan-baru')?.classList.remove('d-none');
  sessionStorage.setItem('lims-active-route', 'klinik-permintaan-baru');
  document.querySelectorAll('#sidebarMenu .nav-link').forEach(a => a.classList.remove('active'));
  const klinikNav = [...document.querySelectorAll('#sidebarMenu .nav-link')].find(a => a.dataset.route === 'klinik');
  if (klinikNav) klinikNav.classList.add('active');
  klinikSetFormMode(true);

  const form = document.getElementById('klinikForm');
  form.reset();
  await klinikFillPasienSelect(o.permintaanPasienId);
  if (state.klinikMaster) {
    klinikFillSelect('klinikDokterSelect', state.klinikMaster.dokter || [], 'dokter', '');
    klinikFillSelect('klinikLokasiSelect', state.klinikMaster.lokasi || [], 'lokasi', '');
    klinikFillSelect('klinikTindakanSelect', state.klinikMaster.tindakan || [], 'tindakan', '');
    const petugasOpts = (state.klinikMaster.petugas || []).map(u => `<option value="${u.userId}">${escapeHtml(u.userName)}</option>`).join('');
    document.getElementById('klinikPetugasRegistrasi').innerHTML = `<option value="">-</option>${petugasOpts}`;
    document.getElementById('klinikPetugasPenerima').innerHTML = `<option value="">-</option>${petugasOpts}`;
  }
  form.permintaanNoHpPasien.value = o.permintaanNoHpPasien || '';
  form.permintaanTglSampling.value = o.permintaanTglSampling ? String(o.permintaanTglSampling).substring(0, 10) : '';
  form.permintaanDokterId.value = o.permintaanDokterId || '';
  document.getElementById('klinikDokterSelect').value = o.permintaanDokterId || '';
  form.permintaanDokterNama.value = o.permintaanDokterNama || '';
  form.permintaanLokasiId.value = o.permintaanLokasiId || '';
  document.getElementById('klinikLokasiSelect').value = o.permintaanLokasiId || '';
  form.permintaanLokasiNama.value = o.permintaanLokasiNama || '';
  document.getElementById('klinikTindakanSelect').value = o.permintaanTindakanId || '';
  form.permintaanJenisSpesimen.value = o.permintaanJenisSpesimen || '';
  form.permintaanVolumeSpesimen.value = o.permintaanVolumeSpesimen || '';
  form.permintaanDiagnosa.value = o.permintaanDiagnosa || '';
  form.permintaanPetugasRegistrasiId.value = o.permintaanPetugasRegistrasiId || '';
  form.permintaanPetugasPenerimaId.value = o.permintaanPetugasPenerimaId || '';

  const container = document.getElementById('klinikItemsContainer');
  container.innerHTML = '';
  (o.details || []).forEach(d => {
    klinikAddItemRow({ nama: d.detailNamaPemeriksaan, satuan: d.detailSatuan, harga: d.detailHarga, baku: d.detailBakuMutu, paramId: d.detailParamId });
  });
  if (!(o.details || []).length) klinikAddItemRow();
  klinikCalcTotal();
}

async function klinikPermintaanDelete(id) {
  if (!confirm('Hapus permohonan klinik ini? Hanya permohonan berstatus Draft/Diajukan yang dapat dihapus.')) return;
  const res = await api(`api/klinik.php?type=permintaan&id=${id}`, { method: 'DELETE' });
  alert(res.message);
  if (res.success) {
    const onDash = !document.getElementById('view-dashboard').classList.contains('d-none');
    if (onDash) loadDashboardKlinik(); else loadKlinik();
  }
}

// ---- Kasir Pembayaran Klinik ----
async function loadKlinikPembayaran() {
  const res = await api('api/klinik.php?type=permintaan');
  document.getElementById('klinikBillingBody').innerHTML = (res.data || []).map(o => `
    <tr>
      <td class="fw-semibold">${escapeHtml(o.permintaanNoRegister || '-')}</td>
      <td>${escapeHtml(o.pasienNama)}<br><small class="text-muted">RM: ${escapeHtml(o.pasienNoRm || '-')}</small></td>
      <td>${rp(o.totalBiaya)}</td>
      <td>${klinikStatusBadge[o.permintaanStatus] || '-'}</td>
      <td>${o.permintaanPaymentStatus == 1 ? `<span class="badge bg-success">Lunas (${escapeHtml(o.permintaanPaymentMethod || 'Tunai')})</span>` : '<span class="badge bg-danger">Belum Bayar</span>'}</td>
      <td class="text-nowrap">
        ${o.permintaanPaymentStatus == 0 ? `<button class="btn btn-outline-success btn-sm" onclick="klinikMarkPaid(${o.permintaanId})">Lunasi</button>` : ''}
        <button class="btn btn-outline-success btn-sm" ${Number(o.permintaanStatus) === 3 ? '' : 'disabled'} onclick="klinikPreviewLhu(${o.permintaanId})">LHU</button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada permohonan klinik.</td></tr>';
}

async function klinikMarkPaid(id) {
  const method = prompt('Metode pembayaran (Tunai / Transfer / QRIS):', 'Tunai');
  if (!method) return;
  const res = await api(`api/klinik.php?type=permintaan&action=payment&id=${id}`, {
    method: 'PUT',
    body: JSON.stringify({ permintaanPaymentStatus: 1, permintaanPaymentMethod: method })
  });
  alert(res.message);
  if (res.success) loadKlinikPembayaran();
}

// ---- Jadwal Pengambilan Sampel ----
async function loadKlinikJadwal() {
  const res = await api('api/klinik.php?type=permintaan');
  document.getElementById('klinikJadwalBody').innerHTML = (res.data || []).map(o => `
    <tr data-permintaan-id="${o.permintaanId}">
      <td class="fw-semibold">${escapeHtml(o.permintaanNoRegister || '-')}<br><small class="text-muted">${escapeHtml(o.pasienNama)}</small></td>
      <td>${escapeHtml(o.pasienNoRm || '-')}</td>
      <td>${escapeHtml(o.permintaanJenisSpesimen || '-')}${o.permintaanVolumeSpesimen ? ` <small class="text-muted">(${escapeHtml(o.permintaanVolumeSpesimen)})</small>` : ''}</td>
      <td><input type="date" class="form-control form-control-sm kj-tgl" value="${o.permintaanTglSampling ? String(o.permintaanTglSampling).substring(0, 10) : ''}"></td>
      <td>${klinikStatusBadge[o.permintaanStatus] || '-'}</td>
      <td class="text-nowrap"><button class="btn btn-outline-primary btn-sm" onclick="klinikSaveJadwal(this)">Simpan</button></td>
    </tr>
  `).join('') || '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada permohonan klinik.</td></tr>';
}

async function klinikSaveJadwal(btn) {
  const row = btn.closest('tr');
  const id = Number(row.dataset.permintaanId);
  const tglSampling = row.querySelector('.kj-tgl')?.value || '';
  const res = await api(`api/klinik.php?type=permintaan&action=schedule&id=${id}`, {
    method: 'PUT',
    body: JSON.stringify({ permintaanTglSampling: tglSampling })
  });
  alert(res.message);
  if (res.success) loadKlinikJadwal();
}

// ---- Manajemen Sampel Klinik ----
const klinikSampelStatus = {
  0: '<span class="badge bg-secondary">Diterima</span>',
  1: '<span class="badge bg-warning text-dark">Diproses</span>',
  2: '<span class="badge bg-success">Selesai</span>',
  3: '<span class="badge bg-danger">Ditolak</span>'
};

async function loadKlinikSampelList() {
  const res = await api('api/klinik.php?type=permintaan');
  document.getElementById('klinikSampelListBody').innerHTML = (res.data || []).map(o => `
    <tr>
      <td class="fw-semibold">${escapeHtml(o.permintaanNoRegister || '-')}<br><small class="text-muted">${escapeHtml(o.pasienNama)}</small></td>
      <td>${escapeHtml(o.pasienNoRm || '-')}</td>
      <td>${escapeHtml(o.permintaanJenisSpesimen || '-')}</td>
      <td>${klinikStatusBadge[o.permintaanStatus] || '-'}</td>
      <td class="text-nowrap"><button class="btn btn-outline-primary btn-sm" onclick="klinikKelolaSampel(${o.permintaanId}, '${escapeHtml(o.permintaanNoRegister || '')}')">Kelola Sampel</button></td>
    </tr>
  `).join('') || '<tr><td colspan="5" class="text-center text-muted py-3">Belum ada permohonan klinik.</td></tr>';
}

async function klinikKelolaSampel(permintaanId, nomor) {
  state.activeKlinikSampelId = permintaanId;
  document.getElementById('klinikSampelModalTitle').textContent = 'Sampel - ' + (nomor || '');
  ['ksJenis', 'ksWadah', 'ksVolume', 'ksTgl'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('ksStatus').value = '0';
  new bootstrap.Modal(document.getElementById('klinikSampelModal')).show();
  loadKlinikSampel();
}

async function loadKlinikSampel() {
  const res = await api(`api/klinik.php?type=sampel&id=${state.activeKlinikSampelId}`);
  document.getElementById('klinikSampelBody').innerHTML = (res.data || []).map(s => `
    <tr data-sampel-id="${s.sampelId}">
      <td class="fw-semibold">${escapeHtml(s.sampelNomor || '-')}</td>
      <td>${escapeHtml(s.sampelJenis || '-')}</td>
      <td>${escapeHtml(s.sampelWadah || '-')}</td>
      <td>${escapeHtml(s.sampelVolume || '-')}</td>
      <td>${s.sampelTglAmbil ? String(s.sampelTglAmbil).substring(0, 10) : '-'}</td>
      <td><select class="form-select form-select-sm ks-status">${[0, 1, 2, 3].map(v => `<option value="${v}" ${Number(s.sampelStatus) === v ? 'selected' : ''}>${['Diterima', 'Diproses', 'Selesai', 'Ditolak'][v]}</option>`).join('')}</select></td>
      <td class="text-nowrap">
        <button class="btn btn-outline-primary btn-sm" onclick="klinikUpdateSampel(this)">Simpan</button>
        <button class="btn btn-outline-danger btn-sm" onclick="klinikDeleteSampel(${s.sampelId})">×</button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="7" class="text-center text-muted py-3">Belum ada sampel.</td></tr>';
}

async function klinikSaveSampel() {
  const payload = {
    sampelPermintaanId: state.activeKlinikSampelId,
    sampelJenis: document.getElementById('ksJenis').value,
    sampelWadah: document.getElementById('ksWadah').value,
    sampelVolume: document.getElementById('ksVolume').value,
    sampelTglAmbil: document.getElementById('ksTgl').value,
    sampelStatus: document.getElementById('ksStatus').value
  };
  const res = await api('api/klinik.php?type=sampel', { method: 'POST', body: JSON.stringify(payload) });
  if (!res.success) { alert(res.message); return; }
  ['ksJenis', 'ksWadah', 'ksVolume', 'ksTgl'].forEach(id => document.getElementById(id).value = '');
  loadKlinikSampel();
}

async function klinikUpdateSampel(btn) {
  const row = btn.closest('tr');
  const id = Number(row.dataset.sampelId);
  const status = row.querySelector('.ks-status')?.value ?? '0';
  const res = await api(`api/klinik.php?type=sampel&id=${id}`, {
    method: 'PUT',
    body: JSON.stringify({ sampelStatus: status })
  });
  if (!res.success) alert(res.message);
}

async function klinikDeleteSampel(id) {
  if (!confirm('Hapus sampel ini?')) return;
  const res = await api(`api/klinik.php?type=sampel&id=${id}`, { method: 'DELETE' });
  if (res.success) loadKlinikSampel(); else alert(res.message);
}

// ---- Hasil Pemeriksaan ----
async function loadKlinikHasilQueue() {  const res = await api('api/klinik.php?type=permintaan');
  document.getElementById('klinikHasilQueueBody').innerHTML = (res.data || []).map(r => `
    <tr>
      <td class="fw-semibold">${escapeHtml(r.permintaanNoRegister || '-')}</td>
      <td>${escapeHtml(r.pasienNama)}</td>
      <td>${r.finalPemeriksaan || 0}/${r.jumlahPemeriksaan || 0} Final</td>
      <td>${klinikStatusBadge[r.permintaanStatus] || '-'}</td>
      <td><button class="btn btn-primary btn-sm" onclick="klinikOpenHasil(${r.permintaanId})">Input Hasil</button></td>
    </tr>
  `).join('') || '<tr><td colspan="5" class="text-center text-muted py-3">Belum ada antrean.</td></tr>';
}

async function klinikOpenHasil(id) {
  state.activeKlinikId = id;
  const res = await api(`api/klinik.php?type=permintaan&id=${id}`);
  if (!res.success) { alert(res.message); return; }
  document.getElementById('klinikHasilModalTitle').textContent = 'Input Hasil - ' + (res.data.permintaanNoRegister || '');
  document.getElementById('klinikHasilFormBody').innerHTML = (res.data.details || []).map(d => `
    <tr data-detail-id="${d.detailId}">
      <td>${escapeHtml(d.detailNamaPemeriksaan)}</td>
      <td>${escapeHtml(d.detailSatuan || '-')}</td>
      <td><input class="form-control form-control-sm kh-metode" value="${escapeHtml(d.detailMetodeHasil || d.detailMetode || '')}"></td>
      <td><input class="form-control form-control-sm kh-nilai" value="${escapeHtml(d.detailHasil || '')}"></td>
    </tr>
  `).join('') || '<tr><td colspan="4" class="text-muted">Tidak ada pemeriksaan.</td></tr>';
  new bootstrap.Modal(document.getElementById('klinikHasilModal')).show();
}

async function klinikSaveHasil(finalizeOrder) {
  const results = [...document.querySelectorAll('#klinikHasilFormBody tr')].map(tr => ({
    detailId: Number(tr.dataset.detailId),
    detailMetodeHasil: tr.querySelector('.kh-metode')?.value || '',
    detailHasil: tr.querySelector('.kh-nilai')?.value || ''
  })).filter(r => r.detailId);
  const res = await api(`api/klinik.php?type=permintaan&action=hasil&id=${state.activeKlinikId}`, {
    method: 'PUT',
    body: JSON.stringify({ finalizeOrder, results })
  });
  alert(res.message);
  if (res.success) {
    bootstrap.Modal.getInstance(document.getElementById('klinikHasilModal')).hide();
    loadKlinikHasilQueue();
  }
}

async function klinikPreview(id) {
  const res = await api(`api/klinik.php?type=permintaan&id=${id}`);
  if (!res.success) { alert(res.message); return; }
  const o = res.data;
  document.getElementById('printArea').innerHTML = `
    <div class="p-3">
      <div class="text-center border-bottom pb-2 mb-3">
        <h4 class="fw-bold mb-0">FORMULIR PERMOHONAN UJI KLINIK</h4>
        <small>No. Register: ${escapeHtml(o.permintaanNoRegister || '-')}</small>
      </div>
      <table class="table table-borderless table-sm small mb-3">
        <tr><td width="160">Nama Pasien</td><td>: <strong>${escapeHtml(o.pasienNama)}</strong></td><td width="160">No. RM</td><td>: ${escapeHtml(o.pasienNoRm || '-')}</td></tr>
        <tr><td>Umur</td><td>: ${klinikUmurText(o)}</td><td>Jenis Kelamin</td><td>: ${escapeHtml(o.pasienJenisKelamin || '-')}</td></tr>
        <tr><td>Wali Pasien</td><td>: ${escapeHtml(o.pasienWaliNama || '-')} ${o.pasienWaliHubungan ? `(${escapeHtml(o.pasienWaliHubungan)})` : ''}</td><td>Tanggal</td><td>: ${String(o.permintaanTgl || '').substring(0, 10)}</td></tr>
        <tr><td>Dokter Pengirim</td><td>: ${escapeHtml(o.permintaanDokterNama || '-')}</td><td>Lokasi Sampel</td><td>: ${escapeHtml(o.permintaanLokasiNama || '-')}</td></tr>
        <tr><td>Jenis Spesimen</td><td>: ${escapeHtml(o.permintaanJenisSpesimen || '-')}</td><td>Volume</td><td>: ${escapeHtml(o.permintaanVolumeSpesimen || '-')}</td></tr>
        <tr><td>Diagnosa</td><td colspan="3">: ${escapeHtml(o.permintaanDiagnosa || '-')}</td></tr>
      </table>
      <table class="table table-bordered table-sm small">
        <thead class="table-light"><tr><th>No</th><th>Pemeriksaan</th><th>Satuan</th><th>Baku Mutu</th><th>Hasil</th><th>Tarif</th></tr></thead>
        <tbody>${(o.details || []).map((d, i) => `<tr><td>${i + 1}</td><td>${escapeHtml(d.detailNamaPemeriksaan)}</td><td>${escapeHtml(d.detailSatuan || '-')}</td><td>${escapeHtml(d.detailBakuMutu || '-')}</td><td class="fw-bold">${escapeHtml(d.detailHasil || '-')}</td><td>${rp(d.detailHarga)}</td></tr>`).join('')}</tbody>
        <tfoot><tr><th colspan="5" class="text-end">Total</th><th>${rp(o.totalBiaya)}</th></tr></tfoot>
      </table>
      <div class="text-end mt-4 small">
        <p class="mb-5">Petugas Registrasi,</p>
        <strong>${escapeHtml(o.namaPetugasRegistrasi || '-')}</strong>
      </div>
    </div>
  `;
  new bootstrap.Modal(document.getElementById('lhuModal')).show();
}

// Cetak Laporan Hasil Uji (LHU) resmi khusus klinik (setelah hasil difinalisasi).
async function klinikPreviewLhu(id) {
  const res = await api(`api/klinik.php?type=permintaan&id=${id}`);
  if (!res.success) { alert(res.message); return; }
  const o = res.data;
  document.getElementById('printArea').innerHTML = `
    <div class="p-3">
      <div class="text-center border-bottom pb-2 mb-3">
        <h4 class="fw-bold mb-0">LAPORAN HASIL UJI KLINIK</h4>
        <small>Nomor LHU: ${escapeHtml(o.permintaanNoRegister || '-')}</small>
      </div>
      <table class="table table-borderless table-sm small mb-3">
        <tr><td width="160">Nama Pasien</td><td>: <strong>${escapeHtml(o.pasienNama)}</strong></td><td width="160">No. RM</td><td>: ${escapeHtml(o.pasienNoRm || '-')}</td></tr>
        <tr><td>Umur</td><td>: ${klinikUmurText(o)}</td><td>Jenis Kelamin</td><td>: ${escapeHtml(o.pasienJenisKelamin || '-')}</td></tr>
        <tr><td>Wali Pasien</td><td>: ${escapeHtml(o.pasienWaliNama || '-')} ${o.pasienWaliHubungan ? `(${escapeHtml(o.pasienWaliHubungan)})` : ''}</td><td>Tanggal Permohonan</td><td>: ${String(o.permintaanTgl || '').substring(0, 10)}</td></tr>
        <tr><td>Dokter Pengirim</td><td>: ${escapeHtml(o.permintaanDokterNama || '-')}</td><td>Lokasi Sampel</td><td>: ${escapeHtml(o.permintaanLokasiNama || '-')}</td></tr>
        <tr><td>Jenis Spesimen</td><td>: ${escapeHtml(o.permintaanJenisSpesimen || '-')}</td><td>Volume</td><td>: ${escapeHtml(o.permintaanVolumeSpesimen || '-')}</td></tr>
        <tr><td>Diagnosa</td><td colspan="3">: ${escapeHtml(o.permintaanDiagnosa || '-')}</td></tr>
      </table>
      <table class="table table-bordered table-sm small">
        <thead class="table-light"><tr><th>No</th><th>Pemeriksaan</th><th>Metode</th><th>Hasil</th><th>Satuan</th><th>Baku Mutu</th></tr></thead>
        <tbody>${(o.details || []).map((d, i) => `<tr>
          <td>${i + 1}</td>
          <td>${escapeHtml(d.detailNamaPemeriksaan)}</td>
          <td>${escapeHtml(d.detailMetodeHasil || d.detailMetode || '-')}</td>
          <td class="fw-bold">${escapeHtml(d.detailHasil || '-')}</td>
          <td>${escapeHtml(d.detailSatuan || '-')}</td>
          <td>${escapeHtml(d.detailBakuMutu || '-')}</td>
        </tr>`).join('') || '<tr><td colspan="6" class="text-muted">Tidak ada pemeriksaan.</td></tr>'}</tbody>
      </table>
      <div class="d-flex justify-content-between mt-4 small">
        <div>
          <p class="mb-5">Petugas Registrasi,</p>
          <strong>${escapeHtml(o.namaPetugasRegistrasi || '-')}</strong>
        </div>
        <div class="text-end">
          <p class="mb-5">Penanggung Jawab Teknis,</p>
          <strong>${escapeHtml(o.namaPetugasPenerima || 'Kepala Laboratorium')}</strong>
        </div>
      </div>
    </div>
  `;
  new bootstrap.Modal(document.getElementById('lhuModal')).show();
}

document.getElementById('klinikPasienSearch')?.addEventListener('input', () => {
  clearTimeout(state.klinikSearchTimer);
  state.klinikSearchTimer = setTimeout(loadKlinikPasien, 350);
});

// ---- Detail Pasien (Rekam Medis) ----
async function klinikPasienDetail(pasienId) {
  const res = await api(`api/klinik.php?type=riwayat&id=${pasienId}`);
  if (!res.success) { alert(res.message); return; }
  state.klinikDetail = res.data;
  const p = res.data.pasien;
  document.getElementById('klinikDetailPasien').innerHTML = `
    <div class="row g-2 small">
      <div class="col-12 col-md-4"><span class="text-muted">Nama</span><div class="fw-bold">${escapeHtml(p.pasienNama)}</div></div>
      <div class="col-6 col-md-2"><span class="text-muted">No. RM</span><div>${escapeHtml(p.pasienNoRm || '-')}</div></div>
      <div class="col-6 col-md-2"><span class="text-muted">Umur</span><div>${klinikUmurText(p)}</div></div>
      <div class="col-6 col-md-2"><span class="text-muted">Jenis Kelamin</span><div>${escapeHtml(p.pasienJenisKelamin || '-')}</div></div>
      <div class="col-6 col-md-2"><span class="text-muted">No. HP</span><div>${escapeHtml(p.pasienNoHp || '-')}</div></div>
      <div class="col-12 col-md-4"><span class="text-muted">Alamat</span><div>${escapeHtml(p.pasienAlamat || '-')}</div></div>
      <div class="col-12 col-md-8"><span class="text-muted">Wali Pasien</span><div>${p.pasienWaliNama ? `${escapeHtml(p.pasienWaliNama)} (${escapeHtml(p.pasienWaliHubungan || '-')}) - ${escapeHtml(p.pasienWaliNoHp || '-')}` : '-'}</div></div>
    </div>
  `;
  document.getElementById('klinikDetailRiwayat').innerHTML = (res.data.permintaan || []).map(q => `
    <div class="card border-0 shadow-sm mb-2">
      <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">${escapeHtml(q.permintaanNoRegister || '-')} <small class="text-muted">· ${String(q.permintaanTgl || '').substring(0, 10)}</small></span>
        <span class="d-flex align-items-center gap-2">
          ${klinikStatusBadge[q.permintaanStatus] || ''}
          <button class="btn btn-outline-primary btn-sm py-0" onclick="klinikPreview(${q.permintaanId})">Lihat Formulir</button>
          ${Number(q.permintaanStatus) === 3 ? `<button class="btn btn-outline-success btn-sm py-0" onclick="klinikPreviewLhu(${q.permintaanId})">LHU</button>` : ''}
        </span>
      </div>
      <div class="card-body p-2">
        <table class="table table-sm table-bordered small mb-0">
          <thead class="table-light"><tr><th>Pemeriksaan</th><th>Satuan</th><th>Baku Mutu</th><th>Hasil</th><th>Tarif</th></tr></thead>
          <tbody>${(q.details || []).map(d => `<tr><td>${escapeHtml(d.detailNamaPemeriksaan)}</td><td>${escapeHtml(d.detailSatuan || '-')}</td><td>${escapeHtml(d.detailBakuMutu || '-')}</td><td class="fw-bold">${escapeHtml(d.detailHasil || '-')}</td><td>${rp(d.detailHarga)}</td></tr>`).join('') || '<tr><td colspan="5" class="text-muted">Tidak ada pemeriksaan.</td></tr>'}</tbody>
        </table>
      </div>
    </div>
  `).join('') || '<div class="alert alert-light border">Belum ada riwayat permohonan untuk pasien ini.</div>';
  const btn = document.getElementById('klinikDetailPrintBtn');
  if (btn) btn.dataset.pasienId = pasienId;
  navigate('klinik-pasien-detail', [...document.querySelectorAll('#sidebarMenu .nav-link')].find(a => a.dataset.route === 'klinik'));
}

// Serah-terima data pasien klinik ke form Permintaan Uji umum (cek duplikasi via No. RM).
function klinikSyncPelanggan() {
  const p = state.klinikDetail?.pasien;
  if (!p) { alert('Buka detail pasien terlebih dahulu.'); return; }
  sessionStorage.setItem('lims-prefill-pelanggan', JSON.stringify({
    permintaanNamaPelanggan: p.pasienNama || '',
    permintaanNoRm: p.pasienNoRm || '',
    permintaanNoHp: String(p.pasienNoHp || '').replace(/[^0-9]/g, ''),
    permintaanAlamat: p.pasienAlamat || ''
  }));
  navigate('permintaan-baru');
}

// Cetak label sampel (menggunakan pratinjau cetak yang sudah ada).
function klinikPrintLabel(pasienId = 0) {  const id = pasienId || Number(document.getElementById('klinikDetailPrintBtn')?.dataset.pasienId || 0);
  const data = state.klinikDetail;
  if (!data || (id && Number(data.pasien?.pasienId) !== Number(id))) {
    if (id) { klinikPasienDetail(id); return; }
    alert('Buka detail pasien terlebih dahulu.');
    return;
  }
  const p = data.pasien;
  const latest = (data.permintaan || [])[0];
  document.getElementById('printArea').innerHTML = `
    <div class="p-3 text-center">
      <div class="border rounded p-3 d-inline-block" style="min-width:320px">
        <div class="fw-bold mb-1">LABEL SAMPEL KLINIK</div>
        <hr class="my-2">
        <div class="text-start small">
          <div><strong>No. RM:</strong> ${escapeHtml(p.pasienNoRm || '-')}</div>
          <div><strong>Nama:</strong> ${escapeHtml(p.pasienNama)}</div>
          <div><strong>Umur/JK:</strong> ${klinikUmurText(p)} / ${escapeHtml(p.pasienJenisKelamin || '-')}</div>
          <div><strong>No. Register:</strong> ${escapeHtml(latest?.permintaanNoRegister || '-')}</div>
          <div><strong>Tanggal:</strong> ${latest ? String(latest.permintaanTgl || '').substring(0, 10) : '-'}</div>
        </div>
      </div>
    </div>
  `;
  new bootstrap.Modal(document.getElementById('lhuModal')).show();
}

init();
