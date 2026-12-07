import streamlit as st


st.set_page_config(
    page_title="Papan Kerja Tim PAW2",
    page_icon="📘",
    layout="wide",
    initial_sidebar_state="collapsed",
)


TEAM = [
    {
        "name": "Ardi Okdianto",
        "role": "Transaction engine dan integrasi",
        "branch": "feature/transaction-engine-ardi",
        "focus": [
            "Penjualan barang dan jasa.",
            "Posting stok dan keuangan dari transaksi.",
            "Pemeriksaan dan penggabungan branch anggota.",
        ],
        "result": "Transaksi tersimpan konsisten dan perubahan stok atau saldo tidak dilakukan langsung dari controller lain.",
    },
    {
        "name": "Zahra Putrifara Zakiya",
        "role": "UI bersama dan papan tim Streamlit",
        "branch": "feature/ui-team-board-zahra",
        "focus": [
            "Layout Blade, navigasi, tabel, form, dan pesan umum.",
            "Menjaga tampilan antarmodul tetap mudah dipahami.",
            "Memelihara papan pembagian kerja Streamlit tanpa login.",
        ],
        "result": "Komponen UI dapat dipakai ulang dan papan tim menampilkan tugas serta alur Git dengan jelas.",
    },
    {
        "name": "Alfon Naufal Lainthang",
        "role": "Produk, pemasok, dan pembelian",
        "branch": "feature/catalog-purchase-alfon",
        "focus": [
            "Produk barang, jasa, dan varian jasa.",
            "Data pemasok dan hubungan barang dengan pemasok.",
            "Form pembelian atau data pendukung pembelian.",
        ],
        "result": "Data produk dan pemasok siap dipakai modul penjualan, pembelian, dan stok.",
    },
    {
        "name": "Muzdalifah Rahmadaniah",
        "role": "Keuangan dan saldo",
        "branch": "feature/finance-muzdalifah",
        "focus": [
            "Akun, jenis akun, dan saldo akun.",
            "Jenis serta kategori transaksi keuangan.",
            "Pemasukan dan pengeluaran manual.",
        ],
        "result": "Pencatatan keuangan mudah ditelusuri dan siap menerima posting dari transaksi penjualan.",
    },
    {
        "name": "Syah Radity",
        "role": "Persediaan, dashboard, dan laporan",
        "branch": "feature/inventory-report-syah",
        "focus": [
            "Riwayat pergerakan stok.",
            "Ringkasan penjualan, stok, dan keuangan.",
            "Laporan yang membaca data tanpa mengubah transaksi.",
        ],
        "result": "Tim dapat melihat kondisi usaha dan menelusuri perubahan stok dari data yang sudah stabil.",
    },
]


def git_commands(branch: str) -> str:
    return f"""# Ambil main terbaru
git switch main
git pull origin main

# Pertama kali memakai branch
git switch --track origin/{branch}

# Jika branch sudah pernah dipakai
git switch {branch}
git pull origin {branch}

# Masukkan main terbaru ke branch aktif
git merge main

# Setelah fitur selesai
git status
git add <file-yang-diubah>
git commit -m \"feat(modul): ringkasan perubahan\"
git push -u origin {branch}"""


st.title("Papan Kerja Tim PAW2")
st.write(
    "Panduan singkat untuk melihat pemilik fitur, branch, dan cara mengirim pekerjaan. "
    "Papan ini hanya menampilkan informasi; tidak memakai login atau database."
)
st.markdown("[Buka repository GitHub](https://github.com/Ardi237/tubes_paw)")

summary_cols = st.columns([1, 1, 2], gap="large", border=True)
summary_cols[0].metric("Anggota", "5")
summary_cols[1].metric("Branch kerja", "5")
summary_cols[2].metric("Aturan utama", "Kerja di branch sendiri")

with st.container(border=True):
    st.subheader("Aturan yang sama untuk semua")
    st.markdown(
        """
        - Ambil perubahan terbaru dari `main` sebelum mulai.
        - Setelah masuk branch sendiri, jalankan `git merge main` agar perubahan terbaru ikut masuk.
        - Bebas menentukan susunan controller, service, Blade, dan cara pengujian di dalam modul sendiri.
        - Jangan mengubah stok, saldo, migration lama, atau file milik anggota lain tanpa koordinasi.
        - Setelah selesai, push ke branch sendiri dan kirim nama branch serta cara menguji kepada Ardi.
        """
    )

st.header("Pembagian kerja")
for index in range(0, len(TEAM), 2):
    members = TEAM[index : index + 2]
    if len(members) == 1:
        columns = [st.columns([1, 2, 1], gap="large")[1]]
    else:
        columns = st.columns(2, gap="large")
    for column, member in zip(columns, members):
        with column:
            with st.container(border=True):
                st.subheader(member["name"])
                st.caption(member["role"])
                st.markdown(f"**Branch:** `{member['branch']}`")
                st.markdown("**Fokus:**")
                for item in member["focus"]:
                    st.markdown(f"- {item}")
                st.markdown(f"**Hasil yang diharapkan:** {member['result']}")
                st.markdown("**Perintah Git:**")
                st.code(git_commands(member["branch"]), language="powershell")

st.header("Saat menyerahkan fitur")
with st.container(border=True):
    st.markdown(
        """
        Kirim empat hal kepada Ardi:

        1. nama branch;
        2. ringkasan fitur yang selesai;
        3. migration atau dependency yang ditambahkan; dan
        4. cara menguji beserta screenshot halaman.

        Ardi meninjau dan menggabungkan branch ke `main`. Anggota tidak perlu merge sendiri.
        """
    )

