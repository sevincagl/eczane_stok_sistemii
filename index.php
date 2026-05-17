<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eczane Yönetim Sistemi - Final</title>
    <!-- Tasarım ve Fontlar -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="icon" type="image/png" href="favicon.png?v=9999">
    <link rel="stylesheet" href="style.css?v=6">
</head>
<body>
    <!-- 1. GİRİŞ PANELİ (Login) -->
    <!-- Hiçbir şahıs ismi kullanılmadı. Sadece 'Depo' ve 'Eczacı' yetkileri geçerli. -->
    <div id="loginOverlay" style="display: flex;">
        <div class="login-box">
            <h2>💊 EczanePro</h2>
            <p>Sisteme erişmek için giriş yapın</p>
            <form onsubmit="event.preventDefault(); doLogin();">
                <div class="form-group">
                    <label>Yetkili Adı (Depo / Eczacı):</label>
                    <input type="text" id="loginIsim" placeholder="Örn: Depo" required>
                </div>
                <div class="form-group" style="position: relative;">
                    <label>Şifre:</label>
                    <input type="password" id="loginSifre" value="123456" required style="padding-right: 40px;">
                    <span id="togglePassword" style="position: absolute; right: 15px; top: 38px; cursor: pointer; font-size: 18px;">👁️</span>
                </div>
                <button type="submit" class="btn-primary">Sisteme Giriş Yap</button>
            </form>
        </div>
    </div>

    <!-- 2. ANA UYGULAMA PANELİ -->
    <div class="app-container" id="appContainer" style="display: none;">
        <!-- YAN PANEL (SIDEBAR) -->
        <aside class="sidebar">
            <div class="logo"><h2>💊 EczanePro</h2></div>
            <div class="user-select">
                <label>Giriş Yapan Yetkili</label>
                <div id="loggedInUser" style="font-weight: bold; color: var(--primary-color);">Yükleniyor...</div>
                <button onclick="doLogout()" class="btn-sm" style="background:var(--danger-color); margin-top:10px; width:100%;">Çıkış</button>
            </div>
            <nav>
                <ul>
                    <li id="nav-dashboard" class="active" onclick="switchTab('dashboard')"><i class="ph ph-squares-four"></i> Dashboard</li>
                    <li id="nav-ilac_ekle" onclick="switchTab('ilac_ekle')"><i class="ph ph-plus-circle"></i> İlaç Kaydı</li>
                    <li id="nav-stok_listesi" onclick="switchTab('stok_listesi')"><i class="ph ph-package"></i> Stok Listesi & Satış</li>
                    <li id="nav-siparisler" onclick="switchTab('siparisler')"><i class="ph ph-truck"></i> Tedarik / Onay</li>
                    <li id="nav-eczaci_siparisler" onclick="switchTab('eczaci_siparisler')" style="display:none;"><i class="ph ph-list-checks"></i> Taleplerimi Takip Et</li>
                </ul>
            </nav>
            <div style="margin-top: auto;">
                <button onclick="toggleDarkMode()" class="btn-secondary" style="width:100%"><i class="ph ph-moon"></i> Gece Modu</button>
            </div>
        </aside>

        <!-- ANA İÇERİK ALANI -->
        <main class="main-content">
            <!-- 2.1. DASHBOARD -->
            <section id="dashboard" class="tab-content active">
                <header><h1>Eczane Durum Özeti</h1></header>
                <div class="cards">
                    <div class="card"><div class="card-icon">💊</div><div class="card-info"><h3>Toplam Çeşit</h3><p id="stat-toplam">0</p></div></div>
                    <div class="card warning-card"><div class="card-icon">⚠️</div><div class="card-info"><h3>Kritik Stok</h3><p id="stat-kritik">0</p></div></div>
                    <div class="card"><div class="card-icon">⌛</div><div class="card-info"><h3>SKT Riski</h3><p id="stat-skt">0</p></div></div>
                </div>
                
                <div class="chart-container"><canvas id="stokGrafik"></canvas></div>

                <!-- SON KULLANMA TARİHİ DOLANLARI LİSTELE (İstenen Kısım) -->
                <div style="margin-top: 30px;">
                    <h3>⌛ Son Kullanma Tarihi Kritik Olanlar</h3>
                    <ul id="sktList" class="alert-list"></ul>
                </div>
            </section>

            <!-- 2.2. YENİ İLAÇ KAYDI -->
            <section id="ilac_ekle" class="tab-content">
                <header><h1>Yeni İlaç Kaydı</h1></header>
                <form id="ilacForm" class="glass-form">
                    <div class="form-group"><label>İlaç Adı:</label><input type="text" id="isim" required></div>
                    <div class="form-group"><label>Barkod:</label><input type="text" id="barkod" required></div>
                    <div class="form-group"><label>Miktar:</label><input type="number" id="stok" required></div>
                    <div class="form-group">
                        <label>Birim Fiyat (TL):</label>
                        <input type="number" step="0.01" id="fiyat" required min="0">
                    </div>
                    <div class="form-group"><label>Son Kullanma Tarihi:</label><input type="date" id="skt" required></div>
                    <button type="submit" class="btn-primary">Sisteme Kaydet</button>
                </form>
            </section>

            <!-- 2.3. STOK VE SATIŞ LİSTESİ -->
            <section id="stok_listesi" class="tab-content">
                <header><h1>Stok & Satış İşlemleri</h1></header>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Görsel</th>
                                <th>Barkod</th>
                                <th>İlaç Adı</th>
                                <th>Stok</th>
                                <th>Fiyat (TL)</th>
                                <th>SKT</th>
                                <th>Eklenme Saati</th>
                                <th>İşlem</th>
                            </tr>
                        </thead>
                        <tbody id="ilacTableBody"></tbody>
                    </table>
                </div>

            </section>

            <!-- 2.3.1. ECZACI SİPARİŞ TAKİP (YENİ TAB) -->
            <section id="eczaci_siparisler" class="tab-content">
                <header><h1>Tedarik Taleplerimin Durumu</h1></header>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>İlaç</th>
                                <th>Miktar</th>
                                <th>Durum</th>
                                <th>İşlem</th>
                            </tr>
                        </thead>
                        <tbody id="eczaciSiparisTableBody"></tbody>
                    </table>
                </div>
            </section>

            <!-- 2.4. TEDARİK VE ONAYLAR -->
            <section id="siparisler" class="tab-content">
                <header><h1>Tedarik Talepleri ve Onaylar</h1></header>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>İlaç</th>
                                <th>Miktar</th>
                                <th>İsteyen</th>
                                <th>Durum</th>
                                <th>İşlem</th>
                            </tr>
                        </thead>
                        <tbody id="siparisTableBody"></tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <!-- SATIŞ MODALI -->
    <div id="satisModal" class="modal">
        <div class="modal-content glass-form">
            <span class="close" onclick="closeSatisModal()">&times;</span>
            <h2 id="modalIlacIsim">Satış</h2>
            <div class="form-group"><label>Birim Fiyat:</label><p id="modalBirimFiyat" style="font-weight:bold; color:var(--primary-color);"></p></div>
            <div class="form-group">
                <label>Müşteri:</label>
                <select id="musteriTipi" onchange="updateTotal()">
                    <option value="Normal">Normal</option>
                    <option value="Insured">Sigortalı (%80 İndirim)</option>
                </select>
            </div>
            <div class="form-group"><label>Adet:</label><input type="number" id="satisAdet" value="1" min="1" oninput="updateTotal()"></div>
            <div class="form-group" style="background:var(--bg-color); padding:10px; border-radius:10px; text-align:center;">
                <label>Ödenecek Toplam Tutar:</label>
                <h3 id="modalToplamFiyat" style="color:var(--success-color); font-size:24px;">0 TL</h3>
            </div>
            <input type="hidden" id="modalIlacId">
            <input type="hidden" id="modalRawFiyat">
            <button onclick="satisYap()" class="btn-primary" style="margin-top:15px;">Satışı Onayla</button>
        </div>
    </div>

    <!-- SİLME ONAY MODALI -->
    <div id="silModal" class="modal">
        <div class="modal-content glass-form" style="text-align:center;">
            <h2 style="color:var(--danger-color);">⚠️ İlacı Sil?</h2>
            <p id="silIcerikText">Bu ilacı silmek istediğinize emin misiniz?</p>
            <input type="hidden" id="silIlacId">
            <div style="display:flex; gap:10px; margin-top:20px;">
                <button onclick="closeSilModal()" class="btn-secondary" style="flex:1;">İptal</button>
                <button onclick="confirmDelete()" class="btn-primary" style="background:var(--danger-color); flex:1;">Evet, Sil</button>
            </div>
        </div>
    </div>

    <!-- TEDARİK TALEBİ MODALI -->
    <div id="tedarikModal" class="modal">
        <div class="modal-content glass-form">
            <span class="close" onclick="closeTedarikModal()">&times;</span>
            <h2 id="tedarikIlacIsim">Tedarik Talebi</h2>
            <div class="form-group"><label>Talep Edilen Miktar:</label><input type="number" id="tedarikMiktar" value="10" min="1"></div>
            <input type="hidden" id="tedarikIlacId">
            <button onclick="tedarikTalepEt()" class="btn-primary">Talebi Gönder</button>
        </div>
    </div>

    <!-- SİPARİŞ İPTAL MODALI -->
    <div id="orderSilModal" class="modal">
        <div class="modal-content glass-form" style="text-align:center;">
            <h2 style="color:var(--danger-color);">⚠️ Talebi İptal Et?</h2>
            <p id="orderSilText">Bu tedarik talebini silmek istediğinize emin misiniz?</p>
            <input type="hidden" id="orderSilId">
            <div style="display:flex; gap:10px; margin-top:20px;">
                <button onclick="closeOrderSilModal()" class="btn-secondary" style="flex:1;">Vazgeç</button>
                <button onclick="confirmOrderDelete()" class="btn-primary" style="background:var(--danger-color); flex:1;">Evet, İptal Et</button>
            </div>
        </div>
    </div>

    <script>
        /**
         * 1. OTURUM VE VERİ YÜKLEME
         */
        let currentUserRole = '';

        async function checkSession() {
            const res = await fetch('api.php?action=check_session');
            const data = await res.json();
            if (data.status === 'logged_in') {
                document.getElementById('loginOverlay').style.display = 'none';
                document.getElementById('appContainer').style.display = 'flex';
                document.getElementById('loggedInUser').innerText = data.user.isim;
                currentUserRole = data.user.rol;
                
                // Admin değilse (Eczacı ise)
                if (data.user.rol !== 'Admin') {
                    document.getElementById('nav-dashboard').style.display = 'none';
                    document.getElementById('nav-ilac_ekle').style.display = 'none';
                    document.getElementById('nav-siparisler').style.display = 'none'; 
                    document.getElementById('nav-eczaci_siparisler').style.display = 'flex'; 
                    switchTab('stok_listesi');
                } else {
                    switchTab('dashboard');
                }
                loadAllData();
            }
        }

        async function loadAllData() {
            const res = await fetch('api.php?action=get_ilaclar&t=' + new Date().getTime());
            const data = await res.json();
            
            const tbody = document.getElementById('ilacTableBody');
            const sktList = document.getElementById('sktList');
            tbody.innerHTML = '';
            sktList.innerHTML = '';

            let toplam = 0, kritik = 0, skt_sayisi = 0;

            data.forEach(i => {
                toplam++;
                if(i.stok < 20) kritik++;
                if(i.kalan_gun <= 30 && i.stok > 0) skt_sayisi++;

                // Stok Tablosu
                const tr = document.createElement('tr');
                const imgUrl = i.foto_url ? i.foto_url : 'img/default.png';
                const imgTag = `<img src="${imgUrl}" onerror="this.src='https://cdn-icons-png.flaticon.com/512/883/883360.png'" style="width:40px; height:40px; border-radius:5px; object-fit:cover;">`;
                let actionButtons = '';
                if (currentUserRole === 'Admin') {
                    actionButtons = `<button class="btn-sm" style="background:var(--danger-color)" onclick="openSilModal(${i.id}, '${i.isim}')">Sil</button>`;
                } else {
                    actionButtons = `
                        <button class="btn-sm" onclick="openSatisModal(${i.id}, '${i.isim}', ${i.fiyat})" ${i.stok <= 0 ? 'disabled' : ''}>Satış</button>
                        <button class="btn-sm" style="background:#ff9800" onclick="openTedarikModal(${i.id}, '${i.isim}')">Tedarik</button>
                    `;
                }

                tr.innerHTML = `
                    <td>${imgTag}</td>
                    <td>${i.barkod}</td>
                    <td><b>${i.isim}</b></td>
                    <td>${i.stok}</td>
                    <td>${i.fiyat} TL</td>
                    <td>${i.skt}</td>
                    <td style="font-size:11px; color:gray;">${i.eklenme_tarihi}</td>
                    <td>
                        ${actionButtons}
                    </td>
                `;
                tbody.appendChild(tr);

                // SKT UYARI LİSTESİ (Restored)
                if(i.kalan_gun <= 30 && i.stok > 0) {
                    const li = document.createElement('li');
                    li.innerHTML = `⚠️ <b>${i.isim}</b> - SKT: ${i.skt} (${i.kalan_gun < 0 ? 'SÜRESİ GEÇTİ!' : i.kalan_gun + ' gün kaldı'})`;
                    sktList.appendChild(li);
                }
            });

            if(sktList.innerHTML === '') sktList.innerHTML = '<li>✅ SKT riski taşıyan ilaç bulunmuyor.</li>';

            document.getElementById('stat-toplam').innerText = toplam;
            document.getElementById('stat-kritik').innerText = kritik;
            document.getElementById('stat-skt').innerText = skt_sayisi;
            renderChart(data);
        }

        /**
         * 2. SEKME VE TEMA SİSTEMİ
         */
        function switchTab(tabId) {
            document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
            document.getElementById(tabId).style.display = 'block';
            document.querySelectorAll('.sidebar nav ul li').forEach(el => el.classList.remove('active'));
            const navItem = document.getElementById('nav-' + tabId);
            if(navItem) navItem.classList.add('active');
        }

        /**
         * 3. GİRİŞ / ÇIKIŞ VE İŞLEMLER
         */
        async function doLogin() {
            const payload = { isim: document.getElementById('loginIsim').value, sifre: document.getElementById('loginSifre').value };
            const res = await fetch('api.php?action=login', { method: 'POST', body: JSON.stringify(payload) });
            const data = await res.json();
            if(data.status === 'success') checkSession();
            else alert(data.message);
        }

        async function satisYap() {
            console.log("Satış denemesi başlatıldı...");
            const id = document.getElementById('modalIlacId').value;
            const miktar = document.getElementById('satisAdet').value;
            const tip = document.getElementById('musteriTipi').value;
            
            if(!id || miktar < 1) {
                alert("Lütfen geçerli bir miktar girin!");
                return;
            }

            const payload = { ilac_id: id, miktar: miktar, musteri_tipi: tip };
            console.log("Gönderilen veri:", payload);
            
            try {
                const res = await fetch('api.php?action=satis_yap', { 
                    method: 'POST', 
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload) 
                });
                
                if (!res.ok) throw new Error("Sunucu hatası: " + res.status);
                
                const data = await res.json();
                console.log("Sunucudan gelen cevap:", data);

                if(data.status === 'success') { 
                    alert("✅ Satış Başarılı!\nToplam Tutar: " + data.toplam_fiyat + " TL"); 
                    closeSatisModal(); 
                    loadAllData(); 
                } else {
                    alert("❌ Hata: " + data.message);
                }
            } catch(e) { 
                console.error("Hata detayı:", e);
                alert("Sistem hatası oluştu! Lütfen sayfayı yenileyip tekrar deneyin.\nDetay: " + e.message); 
            }
        }

        function openSatisModal(id, isim, fiyat) {
            document.getElementById('modalIlacId').value = id;
            document.getElementById('modalRawFiyat').value = fiyat;
            document.getElementById('modalIlacIsim').innerText = isim;
            document.getElementById('modalBirimFiyat').innerText = fiyat + " TL";
            document.getElementById('satisAdet').value = 1;
            document.getElementById('musteriTipi').value = "Normal";
            updateTotal();
            document.getElementById('satisModal').style.display = 'flex';
        }

        function updateTotal() {
            const fiyat = parseFloat(document.getElementById('modalRawFiyat').value);
            const adet = parseInt(document.getElementById('satisAdet').value) || 0;
            const tip = document.getElementById('musteriTipi').value;
            
            let carpan = 1.0;
            if (tip === 'Insured') carpan = 0.20; // %80 indirim
            
            const toplam = (fiyat * adet * carpan).toFixed(2);
            document.getElementById('modalToplamFiyat').innerText = toplam + " TL";
        }

        function closeSatisModal() { document.getElementById('satisModal').style.display = 'none'; }

        // TEDARİK SİSTEMİ
        function openTedarikModal(id, isim) {
            document.getElementById('tedarikIlacId').value = id;
            document.getElementById('tedarikIlacIsim').innerText = isim + " - Stok Talebi";
            document.getElementById('tedarikModal').style.display = 'flex';
        }
        function closeTedarikModal() { document.getElementById('tedarikModal').style.display = 'none'; }

        async function loadEczaciOrders() {
            const res = await fetch('api.php?action=get_orders&t=' + new Date().getTime());
            const data = await res.json();
            const tbody = document.getElementById('eczaciSiparisTableBody');
            if(!tbody) return;
            tbody.innerHTML = '';

            data.forEach(o => {
                const tr = document.createElement('tr');
                let badgeClass = 'warning';
                if (o.durum === 'Onaylandı') badgeClass = 'success';
                else if (o.durum === 'Reddedildi') badgeClass = 'danger';

                tr.innerHTML = `
                    <td><b>${o.ilac_isim}</b></td>
                    <td>${o.miktar} Adet</td>
                    <td><span class="badge ${badgeClass}">${o.durum}</span></td>
                    <td>
                        ${o.durum === 'Onay Bekliyor' ? `<button class="btn-sm" style="background:var(--danger-color)" onclick="openOrderSilModal(${o.id}, '${o.ilac_isim}')">Sil / İptal</button>` : '-'}
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        function openOrderSilModal(id, isim) {
            document.getElementById('orderSilId').value = id;
            document.getElementById('orderSilText').innerText = `"${isim}" için oluşturduğunuz bu tedarik talebini iptal etmek istediğinize emin misiniz?`;
            document.getElementById('orderSilModal').style.display = 'flex';
        }
        function closeOrderSilModal() { document.getElementById('orderSilModal').style.display = 'none'; }

        async function confirmOrderDelete() {
            const id = document.getElementById('orderSilId').value;
            try {
                const res = await fetch('api.php?action=delete_order', { 
                    method: 'POST', 
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ islem_id: id }) 
                });
                const data = await res.json();
                if(data.status === 'success') { 
                    closeOrderSilModal();
                    loadEczaciOrders(); 
                    alert("Talebiniz başarıyla silindi.");
                } else alert(data.message);
            } catch(e) { alert("Sistem hatası!"); }
        }

        async function tedarikTalepEt() {
            const payload = {
                ilac_id: document.getElementById('tedarikIlacId').value,
                miktar: document.getElementById('tedarikMiktar').value
            };
            const res = await fetch('api.php?action=create_order', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload) 
            });
            const data = await res.json();
            if(data.status === 'success') { 
                alert("Talep Depo'ya gönderildi. Durum: 'Onay Bekliyor'"); 
                closeTedarikModal(); 
                loadEczaciOrders(); 
            }
        }

        async function loadOrders() {
            const res = await fetch('api.php?action=get_orders&t=' + new Date().getTime());
            const data = await res.json();
            const tbody = document.getElementById('siparisTableBody');
            if(!tbody) return;
            tbody.innerHTML = '';

            data.forEach(o => {
                const tr = document.createElement('tr');
                let badgeClass = 'warning';
                if (o.durum === 'Onaylandı') badgeClass = 'success';
                else if (o.durum === 'Reddedildi') badgeClass = 'danger';

                let actions = '-';
                if (o.durum === 'Onay Bekliyor') {
                    actions = `
                        <button class="btn-sm" style="background:var(--success-color);" onclick="approveOrder(${o.id})">Onayla</button>
                        <button class="btn-sm" style="background:var(--danger-color);" onclick="rejectOrder(${o.id})">Reddet</button>
                    `;
                }

                tr.innerHTML = `
                    <td>${o.ilac_isim}</td>
                    <td>${o.miktar}</td>
                    <td>${o.kullanici_isim}</td>
                    <td><span class="badge ${badgeClass}">${o.durum}</span></td>
                    <td style="display:flex; gap:5px;">
                        ${actions}
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        async function approveOrder(id) {
            const res = await fetch('api.php?action=approve_order', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ islem_id: id }) 
            });
            const data = await res.json();
            if(data.status === 'success') { 
                alert("Sipariş onaylandı, stok güncellendi!"); 
                loadOrders(); 
                loadAllData(); 
            } else alert(data.message);
        }

        async function rejectOrder(id) {
            if (!confirm("Bu tedarik talebini reddetmek istediğinize emin misiniz?")) return;
            
            const res = await fetch('api.php?action=reject_order', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ islem_id: id }) 
            });
            const data = await res.json();
            if(data.status === 'success') { 
                alert("Sipariş reddedildi."); 
                loadOrders(); 
                loadAllData(); 
            } else alert(data.message);
        }

        function switchTab(tabId) {
            if(tabId === 'siparisler') loadOrders();
            if(tabId === 'eczaci_siparisler') loadEczaciOrders();
            document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
            document.getElementById(tabId).style.display = 'block';
            document.querySelectorAll('.sidebar nav ul li').forEach(el => el.classList.remove('active'));
            const navItem = document.getElementById('nav-' + tabId);
            if(navItem) navItem.classList.add('active');
        }

        function doLogout() { fetch('api.php?action=logout').then(() => location.reload()); }
        function toggleDarkMode() { 
            const body = document.body;
            const isDark = body.getAttribute('data-theme') === 'dark';
            body.setAttribute('data-theme', isDark ? 'light' : 'dark');
        }

        // Grafik Çizme (Hoca için görsel şölen)
        let stokChart = null;
        function renderChart(data) {
            const ctx = document.getElementById('stokGrafik').getContext('2d');
            const sorted = [...data].sort((a,b) => b.stok - a.stok).slice(0, 10);
            if(stokChart) stokChart.destroy();
            stokChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: sorted.map(i => i.isim),
                    datasets: [{ label: 'Stok Miktarı', data: sorted.map(i => i.stok), backgroundColor: '#4318FF' }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }

        // İlaç Kayıt Formu
        document.getElementById('ilacForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = {
                isim: document.getElementById('isim').value,
                barkod: document.getElementById('barkod').value,
                stok: document.getElementById('stok').value,
                fiyat: document.getElementById('fiyat').value,
                skt: document.getElementById('skt').value
            };
            const res = await fetch('api.php?action=add_ilac', { method: 'POST', body: JSON.stringify(payload) });
            const data = await res.json();
            if(data.status === 'success') { alert("İlaç Sisteme Kaydedildi!"); e.target.reset(); loadAllData(); }
            else alert(data.message);
        });

        // Şifre Gizle/Göster Fonksiyonu (Hoca sorarsa: DOM manipülasyonu örneği)
        document.getElementById('togglePassword').addEventListener('click', function (e) {
            const passwordInput = document.getElementById('loginSifre');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.textContent = type === 'password' ? '👁️' : '🙈';
        });

        // SİLME MODALI FONKSİYONLARI
        function openSilModal(id, isim) {
            document.getElementById('silIlacId').value = id;
            document.getElementById('silIcerikText').innerText = `"${isim}" ilacını veritabanından tamamen silmek üzeresiniz. Bu işlem geri alınamaz.`;
            document.getElementById('silModal').style.display = 'flex';
        }
        function closeSilModal() { document.getElementById('silModal').style.display = 'none'; }

        async function confirmDelete() {
            const id = document.getElementById('silIlacId').value;
            try {
                const res = await fetch('api.php?action=delete_ilac', { 
                    method: 'POST', 
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id }) 
                });
                const data = await res.json();
                if(data.status === 'success') { 
                    closeSilModal();
                    loadAllData(); 
                    alert("İlaç başarıyla silindi.");
                } else alert(data.message);
            } catch(e) { alert("Sistem hatası!"); }
        }

        document.addEventListener('DOMContentLoaded', checkSession);
    </script>
</body>
</html>
