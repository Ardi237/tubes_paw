# Papan Kerja Tim

Papan ini menampilkan pembagian fitur, branch, dan perintah Git untuk setiap anggota. Isinya statis sehingga tidak membutuhkan login atau database.

Jalankan dari PowerShell:

```powershell
cd C:\laragon\www\tubes_paw\team_board
py -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe -m streamlit run app.py
```

Alamat lokal akan ditampilkan di terminal, biasanya `http://localhost:8501`.

