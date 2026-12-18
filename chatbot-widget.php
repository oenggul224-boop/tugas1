<?php
?>
<div class="cb">

    <div id="cb-panel" class="panel cb-panel" role="dialog" aria-label="Asisten Pengaduan">
        <div class="panel-head"><h2>Asisten Pengaduan</h2></div>
        <div id="cb-log" class="cb-log" aria-live="polite"></div>
        <div class="cb-foot">
            <input id="cb-input" type="text" maxlength="200" class="input" placeholder="Tulis pertanyaan..." aria-label="Pertanyaan">
            <button id="cb-send" type="button" class="btn btn-primary">Kirim</button>
        </div>
    </div>

    <button id="cb-toggle" type="button" class="btn btn-primary cb-toggle"><span class="dot"></span>Tanya asisten</button>

</div>

<script>
(function () {
    const panel  = document.getElementById('cb-panel');
    const log    = document.getElementById('cb-log');
    const input  = document.getElementById('cb-input');
    const sapaan = 'Halo! Ketik "menu" untuk melihat contoh pertanyaan.';

    function tambah(teks, dari) {
        const d = document.createElement('div');
        d.className = 'msg ' + (dari === 'saya' ? 'saya' : 'bot');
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
        const buka = !panel.classList.contains('open');
        panel.classList.toggle('open', buka);
        if (buka) {
            if (!log.hasChildNodes()) tambah(sapaan, 'bot');
            input.focus();
        }
    });
})();
</script>
