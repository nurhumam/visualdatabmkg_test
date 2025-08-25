<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>chat-BMKG-PT</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div id="chat-container">
        <div id="chat-header">
            <img src="https://cdn-icons-png.flaticon.com/512/4140/4140048.png" alt="BMKG" style="width:38px;height:38px;">
            chat-BMKG-PT
        </div>
        <div id="chat-messages"></div>
        <form id="chat-form" autocomplete="off">
            <input id="chat-input" type="text" placeholder="Tanyakan iklim mana saja..." autocomplete="off" required />
            <button id="send-btn" type="submit">Kirim</button>
        </form>
    </div>
    <script>
    const chatMessages = document.getElementById('chat-messages');
    const chatForm = document.getElementById('chat-form');
    const chatInput = document.getElementById('chat-input');
    let myChart;

    function addMessage(text, sender = 'user') {
        const msgDiv = document.createElement('div');
        msgDiv.className = 'message ' + sender;
        const bubble = document.createElement('div');
        bubble.className = 'bubble';
        bubble.innerHTML = text;
        msgDiv.appendChild(bubble);
        chatMessages.appendChild(msgDiv);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function addChart(labels, data, label) {
        // Tambahkan narasi sebelum grafik
        const narasi = document.createElement('div');
        narasi.className = 'bubble';
        narasi.style.background = '#e0eafc';
        narasi.style.color = '#2b5876';
        narasi.style.fontWeight = 'bold';
        narasi.style.marginBottom = '4px';
        narasi.innerHTML = label;
        chatMessages.appendChild(narasi);

        // Tambahkan chart baru tanpa menghapus chart lama
        const canvas = document.createElement('canvas');
        // Beri id unik agar tidak bentrok
        canvas.id = 'myChart-' + Math.random().toString(36).substr(2, 9);
        canvas.style.marginTop = '8px';
        chatMessages.appendChild(canvas);
        const ctx = canvas.getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: data,
                    borderColor: 'rgba(75, 192, 192, 1)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    fill: true,
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
        // Tambahkan narasi setelah grafik
        const narasiBawah = document.createElement('div');
        narasiBawah.className = 'bubble';
        narasiBawah.style.background = '#e0eafc';
        narasiBawah.style.color = '#2b5876';
        narasiBawah.style.fontWeight = 'normal';
        narasiBawah.style.marginTop = '4px';
        chatMessages.appendChild(narasiBawah);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function addPenjelasan(text) {
        const penjelasanDiv = document.createElement('div');
        penjelasanDiv.className = 'bubble';
        penjelasanDiv.style.background = '#e6f7e6';
        penjelasanDiv.style.color = '#1b4d1b';
        penjelasanDiv.style.fontStyle = 'italic';
        penjelasanDiv.innerHTML = text;
        chatMessages.appendChild(penjelasanDiv);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    chatForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        let userInput = chatInput.value.trim();
        if (!userInput) return;
        addMessage(userInput, 'user');
        chatInput.value = '';
        addMessage('Sedang mencari data...', 'bot');


        // Ekstrak tahun (4 digit) dari input
        let tahun = 2020;
        let tahunMatch = userInput.match(/(20\d{2})/);
        if (tahunMatch) tahun = parseInt(tahunMatch[1]);

        // Ekstrak semua kecamatan dari input (pisahkan dengan 'dan', ',', 'atau')
        let inputLower = userInput.toLowerCase();
        // Hapus kata tahun dan angka tahun agar tidak ikut jadi kecamatan
        let inputNoTahun = inputLower.replace(/(pada\s+)?tahun\s*20\d{2}/g, '').replace(/20\d{2}/g, '');
        // Ambil setelah kata 'kecamatan' atau typo 'kacamatan' (bisa lebih dari satu)
        let kecMatches = [];
        let regexKec = /kec[ae]matan\s+([a-zA-Z\s]+)/gi;
        let m;
        while ((m = regexKec.exec(inputNoTahun)) !== null) {
            kecMatches.push(m[1].trim());
        }
        // Jika tidak ada, ambil setelah 'wilayah', 'untuk', atau ambil semua kata yang bukan stopword
        if (kecMatches.length === 0) {
            let afterWilayah = inputNoTahun.match(/(?:wilayah|untuk)\s+([a-zA-Z\s,dan]+)/i);
            if (afterWilayah && afterWilayah[1]) {
                kecMatches = afterWilayah[1].split(/,|dan|atau/).map(s=>s.trim()).filter(Boolean);
            } else {
                // Ambil semua kata yang bukan stopword
                let stopwords = ['tampilkan','data','grafik','info','informasi','cari','lihat','tolong','mohon','please','wilayah','kecamatan','kacamatan','untuk','pada','tahun','dan','atau'];
                kecMatches = inputNoTahun.split(/,|dan|atau|\s+/).map(s=>s.trim()).filter(s=>s && !stopwords.includes(s));
            }
        }
        // Hilangkan duplikat dan kosong
        kecMatches = Array.from(new Set(kecMatches)).filter(Boolean);
        if (kecMatches.length === 0) {
            kecMatches = ['']; // agar error handling tetap jalan
        }

        try {
            // Remove loading
            chatMessages.querySelectorAll('.message.bot .bubble').forEach(b => {
                if (b.innerText === 'Sedang mencari data...') b.parentElement.remove();
            });
            let found = false;
            for (let wilayah of kecMatches) {
                if (!wilayah) continue;
                const res = await fetch(`api.php?kecamatan=${encodeURIComponent(wilayah)}&tahun=${tahun}`);
                const data = await res.json();
                if (data.error) {
                    addMessage(data.error, 'bot');
                    continue;
                }
                found = true;
                if (data.labels && data.labels.length > 0 && data.data && data.data.length > 0) {
                    addChart(data.labels, data.data, `Data untuk ${data.kecamatan} (${data.tahun})`);
                    // Penjelasan musim otomatis
                    let musimHujan = [], musimKemarau = [];
                    let bulanHujan = [], bulanKemarau = [];
                    let bulanNama = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                    data.data.forEach((val, idx) => {
                        if (val > 150) {
                            musimHujan.push(idx);
                            bulanHujan.push(bulanNama[idx]||`Bulan ${idx+1}`);
                        } else {
                            musimKemarau.push(idx);
                            bulanKemarau.push(bulanNama[idx]||`Bulan ${idx+1}`);
                        }
                    });
                    // Penjelasan lebih natural
                    let teks = `<b>${data.kecamatan}</b> memiliki `;
                    if (musimKemarau.length > 0 && musimHujan.length > 0) {
                        teks += `musim kemarau selama <b>${musimKemarau.length} bulan</b> (${bulanKemarau.map(b=>`<b>${b}</b>`).join(", ")}) dan musim hujan selama <b>${musimHujan.length} bulan</b> (${bulanHujan.map(b=>`<b>${b}</b>`).join(", ")}).`;
                    } else if (musimKemarau.length > 0) {
                        teks += `hanya mengalami musim kemarau selama <b>${musimKemarau.length} bulan</b> (${bulanKemarau.map(b=>`<b>${b}</b>`).join(", ")}).`;
                    } else if (musimHujan.length > 0) {
                        teks += `hanya mengalami musim hujan selama <b>${musimHujan.length} bulan</b> (${bulanHujan.map(b=>`<b>${b}</b>`).join(", ")}).`;
                    } else {
                        teks += `tidak memiliki data musim hujan maupun kemarau yang terdeteksi.`;
                    }
                    // Info tambahan jika musim berturut-turut
                    function isConsecutive(arr) {
                        for (let i = 1; i < arr.length; i++) if (arr[i] !== arr[i-1]+1) return false;
                        return true;
                    }
                    if (musimKemarau.length > 1) {
                        let idxs = musimKemarau;
                        if (isConsecutive(idxs)) {
                            teks += ` Musim kemarau terjadi berturut-turut dari <b>${bulanKemarau[0]}</b> hingga <b>${bulanKemarau[bulanKemarau.length-1]}</b>.`;
                        }
                    }
                    if (musimHujan.length > 1) {
                        let idxs = musimHujan;
                        if (isConsecutive(idxs)) {
                            teks += ` Musim hujan terjadi berturut-turut dari <b>${bulanHujan[0]}</b> hingga <b>${bulanHujan[bulanHujan.length-1]}</b>.`;
                        }
                    }
                    addPenjelasan(teks);

                    // Penjelasan tambahan: rata-rata, bulan terbasah, terkering, summary
                    if (data.data && data.data.length > 0) {
                        let total = 0;
                        let max = -Infinity, min = Infinity;
                        let idxMax = 0, idxMin = 0;
                        data.data.forEach((val, idx) => {
                            total += val;
                            if (val > max) { max = val; idxMax = idx; }
                            if (val < min) { min = val; idxMin = idx; }
                        });
                        let rata2 = (total / data.data.length).toFixed(2);
                        let bulanNama = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                        let bulanBasah = bulanNama[idxMax] || `Bulan ${idxMax+1}`;
                        let bulanKering = bulanNama[idxMin] || `Bulan ${idxMin+1}`;
                        let narasi = `<b>Rangkuman Data:</b><br>`;
                        narasi += `Rata-rata curah hujan per bulan: <b>${rata2} mm</b>.<br>`;
                        narasi += `Bulan <b>terbasah</b>: <b>${bulanBasah}</b> (${max} mm).<br>`;
                        narasi += `Bulan <b>terkering</b>: <b>${bulanKering}</b> (${min} mm).<br>`;
                        if (max > 500) {
                            narasi += `Wilayah ini pernah mengalami curah hujan sangat tinggi (>500 mm) pada bulan <b>${bulanBasah}</b>.`;
                        } else if (min < 10) {
                            narasi += `Wilayah ini pernah mengalami bulan sangat kering (&lt;10 mm) pada bulan <b>${bulanKering}</b>.`;
                        }
                        addPenjelasan(narasi);
                    }
                } else {
                    addMessage('Data tidak ditemukan.', 'bot');
                }
            }
            if (!found) {
                addMessage('Data tidak ditemukan.', 'bot');
            }
        } catch (err) {
            chatMessages.querySelectorAll('.message.bot .bubble').forEach(b => {
                if (b.innerText === 'Sedang mencari data...') b.parentElement.remove();
            });
            addMessage('Terjadi kesalahan saat mengambil data.', 'bot');
        }
    });
    </script>
</body>
</html>