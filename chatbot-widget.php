<?php

?>
<div style="position:fixed;bottom:20px;right:20px;width:320px;max-width:calc(100vw - 40px);z-index:1050">

    <div id="cb-panel" class="card shadow mb-2" style="display:none">

        <div class="card-header bg-primary text-white py-2">
            Asisten Pengaduan
        </div>

        <div id="cb-log" class="card-body" style="height:280px;overflow-y:auto;font-size:14px"></div>

        <div class="card-footer d-flex gap-2">
            <input id="cb-input" type="text" maxlength="200"
                   class="form-control form-control-sm"
                   placeholder="Tulis pertanyaan...">
            <button id="cb-send" type="button" class="btn btn-sm btn-primary">Kirim</button>
        </div>

    </div>

    <button id="cb-toggle" type="button" class="btn btn-primary w-100">
        Tanya Asisten
    </button>

</div>

<script>
(function () {
    const panel  = document.getElementById('cb-panel');
    const log    = document.getElementById('cb-log');
    const input  = document.getElementById('cb-input');
    const sapaan = 'Halo! Ketik "menu" untuk melihat contoh pertanyaan.';

    function tambah(teks, dari) {
        const d = document.createElement('div');
        d.className = 'mb-2 p-2 rounded ' + (dari === 'saya' ? 'bg-primary text-white ms-4' : 'bg-light me-4');
        d.style.whiteSpace = 'pre-line';
        d.textContent = teks;              // textContent mencegah XSS
        log.appendChild(d);
        log.scrollTop = log.scrollHeight;
        return d;
    }

    async function kirim() {
        const pesan = input.value.trim();
        if (!pesan) return;

        tambah(pesan, 'saya');
        input.value = '';
        const balasan = tambah('...', 'bot');

        try {
            const r = await fetch('chatbot.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({pesan: pesan})
            });
            const j = await r.json();
            balasan.textContent = j.jawaban;
        } catch (e) {
            balasan.textContent = 'Terjadi kesalahan koneksi.';
        }
        log.scrollTop = log.scrollHeight;
    }

    document.getElementById('cb-send').addEventListener('click', kirim);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') kirim();
    });

    document.getElementById('cb-toggle').addEventListener('click', function () {
        const buka = panel.style.display === 'none';
        panel.style.display = buka ? 'block' : 'none';
        if (buka) {
            if (!log.hasChildNodes()) tambah(sapaan, 'bot');
            input.focus();
        }
    });
})();
</script>
