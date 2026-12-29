// app.js - Dashboard: centang tugas = Selesai, langsung tersimpan ke database
document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll("tr[data-id]").forEach(tr => {
        const cb = tr.querySelector(".check");
        const tandai = () => tr.classList.toggle("selesai-row", cb.checked);
        tandai();

        cb.addEventListener("change", async () => {
            cb.disabled = true;
            try {
                const r = await fetch("ubah_status_tugas.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ id: tr.dataset.id, selesai: cb.checked })
                });
                const h = await r.json();
                if (!h.ok) throw new Error();
                const st = tr.querySelector(".status");
                st.textContent = "";
                const dot = document.createElement("i");
                dot.className = "dot " + h.kelas;
                st.append(dot, h.status);
                tandai();
            } catch (e) {
                cb.checked = !cb.checked;
                alert("Gagal menyimpan perubahan.");
            }
            cb.disabled = false;
        });
    });
});
