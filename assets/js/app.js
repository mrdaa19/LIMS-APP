let state = { user: null, modules: [], tree: [], petugas: [], parameterCatalog: [], activeReqId: null };
const statusBadge = {
  0: '<span class="badge bg-secondary">Draft</span>',
  1: '<span class="badge bg-primary">Diajukan</span>',
  2: '<span class="badge bg-warning text-dark">Diproses</span>',
  3: '<span class="badge bg-success">Selesai</span>'
};
const rp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
})[char]);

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

  const menu = document.getElementById('sidebarMenu');
  menu.innerHTML = state.modules.map((m, i) => `
    <li class="nav-item">
      <a href="#" class="nav-link text-dark ${i === 0 ? 'active' : ''}" data-route="${m.modUrl}" onclick="navigate('${m.modUrl}', this)">${m.modTitle}</a>
    </li>
  `).join('');

  if (state.modules.length) {
    const savedRoute = sessionStorage.getItem('lims-active-route');
    const canOpenSavedRoute = state.modules.some(m => m.modUrl === savedRoute)
      || (savedRoute === 'parameter-katalog' && state.modules.some(m => m.modUrl === 'master-parameter'));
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
  const menuRoute = route === 'parameter-katalog' ? 'master-parameter' : route;
  const activeLink = el || [...document.querySelectorAll('#sidebarMenu .nav-link')].find(a => a.dataset.route === menuRoute);
  if (activeLink) {
    document.querySelectorAll('#sidebarMenu .nav-link').forEach(a => a.classList.remove('active'));
    activeLink.classList.add('active');
  }
  if (route === 'dashboard') loadDashboard();
  if (route === 'master-parameter') loadMaster();
  if (route === 'parameter-katalog') loadParameterCatalog();
  if (route === 'permintaan-baru') loadOrderForm();
  if (route === 'antrean-pengujian') loadLabQueue();
  if (route === 'pembayaran-lhu') loadBilling();
  if (route === 'manajemen-user') loadUsers();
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
  const res = await api('api/users.php');
  document.getElementById('usersBody').innerHTML = (res.data || []).map(u => `
    <tr>
      <td>${u.userName}</td><td>${u.userNip || '-'}<br><small class="text-muted">${u.userJabatan || ''}</small></td>
      <td>${u.userUsername}</td><td>${u.userLevelTitle || '-'}</td><td>${u.modIds.length} Modul</td>
      <td><button class="btn btn-outline-danger btn-sm" onclick="deleteUser(${u.userId})">Hapus</button></td>
    </tr>
  `).join('');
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

init();
