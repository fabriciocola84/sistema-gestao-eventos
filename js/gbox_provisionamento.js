function carregarGboxProvisionamento() {
    const btn = document.getElementById('btnAtualizarGbox');
    if (btn) {
        btn.disabled = true;
        btn.innerText = "🔎 Buscando...";
        btn.classList.add('piscando');
    }

    fetch('pages/ajax_gbox_pendentes.php')
        .then(res => res.text())
        .then(html => {
            const alvo = document.getElementById('listaGboxProvisionamento');
if (alvo) {
    alvo.innerHTML = html;

// Reaplica visual conforme status real do G-box
document.querySelectorAll('.btnLocalizar').forEach(btn => {
    const ip = btn.dataset.ip;

    fetch(`http://${ip}/status`)
        .then(res => res.json())
        .then(data => {
            if (data.led === "on") {
                btn.innerText = "🔎 Localizando...";
                btn.classList.add("piscando");
            } else {
                btn.innerText = "🔦 Localizar";
                btn.classList.remove("piscando");
            }
        })
        .catch(() => {
            btn.innerText = "🔦 Localizar";
            btn.classList.remove("piscando");
        });
});
}
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerText = "🔄 Atualizar G-box";
                btn.classList.remove('piscando');
            }
        });
}

document.addEventListener("DOMContentLoaded", () => {
    carregarGboxProvisionamento();
    setInterval(carregarGboxProvisionamento, 15000);
});

const estadoLocalizador = {};

function aplicarEstadoLocalizacao(ip, btn) {
    btn.innerText = "🔎 Localizando...";
    btn.classList.add("piscando");
    btn.disabled = false;


    const timeout = setTimeout(() => {
        fetch(`http://${ip}/led/off`).catch(() => {});
        btn.innerText = "🔦 Localizar";
        btn.classList.remove("piscando");
        delete estadoLocalizador[ip];
    }, 300000); // 5 minutos

    estadoLocalizador[ip] = { timeout };
}

document.addEventListener("click", function (e) {
    if (e.target && e.target.classList.contains("btnLocalizar")) {
        const btn = e.target;
        const ip = btn.dataset.ip;

        if (estadoLocalizador[ip]) {
            clearTimeout(estadoLocalizador[ip].timeout);
            fetch(`http://${ip}/led/off`).catch(() => {});
            btn.innerText = "🔦 Localizar";
            btn.classList.remove("piscando");
            btn.disabled = false;
            delete estadoLocalizador[ip];
            return;
        }

        fetch(`http://${ip}/led/on`).catch(() => {});
        aplicarEstadoLocalizacao(ip, btn);
    }
});
