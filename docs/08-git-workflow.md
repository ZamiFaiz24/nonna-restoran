# Git Workflow

Panduan alur kerja Git untuk project Nonna Trattoria.

## 1. Branch Selalu dari `main` Terbaru

Sebelum membuat branch, sinkronkan `main` terlebih dahulu:

```bash
git checkout main
git pull
git checkout -b feature/nama-singkat
```

Jangan membuat branch dari branch fitur lain.

## 2. Penamaan Branch

Gunakan prefix sesuai jenis perubahan dan nama singkat yang jelas:

| Prefix | Contoh | Kegunaan |
| --- | --- | --- |
| `feature/` | `feature/payment-gateway` | Fitur baru |
| `fix/` | `fix/bill-modal-reload` | Perbaikan bug |
| `refactor/` | `refactor/css-admin-cleanup` | Perapian kode tanpa mengubah perilaku |
| `docs/` | `docs/m5-status-sync` | Perubahan dokumentasi |

## 3. Satu Branch, Satu Tujuan

- Satu branch hanya untuk satu tujuan atau satu masalah.
- Sebelum membuat PR, periksa tab **Files changed**.
- Jika ada file di luar tujuan branch, hentikan proses PR dan keluarkan file tersebut dari branch (kembalikan, pindahkan ke branch lain, atau batalkan commit terkait).

## 4. Commit per Langkah Logis

- Commit setiap langkah logis, jangan menumpuk semua perubahan dalam satu commit besar.
- Gunakan format **Conventional Commits**:
  - `feat(scope): ...`
  - `fix(scope): ...`
  - `refactor(scope): ...`
  - `docs(scope): ...`
  - `style(scope): ...`
  - `test(scope): ...`
- Contoh: `feat(billing): tambah pembayaran split tagihan meja`

## 5. Sebelum Membuat PR

Pastikan semua pemeriksaan berikut lulus:

- [ ] `php artisan test` lulus.
- [ ] `vendor/bin/pint --test` lulus untuk file PHP yang disentuh.
- [ ] Tes manual di browser/HP untuk perubahan UI atau alur.
- [ ] Tidak ada file di luar tujuan branch.
- [ ] Tidak ada file build atau `.env` yang ikut ter-commit.

## 6. Merge ke `main`

- Selalu gunakan **Create a merge commit**, bukan squash atau rebase ke `main` yang sudah dipublish.
- Jangan menulis ulang histori `main` yang sudah dibagikan.

## 7. Setelah Merge

Bersihkan branch lokal setelah PR di-merge:

```bash
git checkout main
git pull
git branch -d <branch>
```

## 8. Jangan Membuat Branch dari Branch Fitur Lain

Branch baru harus selalu berangkat dari `main` terbaru. Jika tidak sengaja membuat branch dari branch fitur lain, pindahkan perubahan ke branch baru yang dibuat dari `main`, atau gunakan prosedur rebase di bagian 12 dengan hati-hati.

## 9. File yang Tidak Boleh Di-commit

Jangan commit:

- File hasil build di `public/build`.
- File `.env` yang berisi konfigurasi lokal dan rahasia aplikasi.

## 10. Koneksi GitHub

- Jalur utama: **SSH** melalui `ssh.github.com:443` dengan `AddressFamily inet` di `~/.ssh/config`.
- HTTPS sebagai jalur cadangan.

Contoh konfigurasi `~/.ssh/config`:

```sshconfig
Host github.com
    HostName ssh.github.com
    Port 443
    User git
    AddressFamily inet
```

## 11. Perintah Rutin

```bash
# Sinkronisasi main
git checkout main
git pull

# Cek status working tree
git status

# Cek branch lokal
git branch

# Hapus branch lokal yang sudah di-merge
git branch -d <branch>
```

## 12. Catatan Rebase

Jika branch tidak sengaja dibuat dari branch lain dan branch tersebut sudah dipublish, pindahkan branch ke atas `main` dengan hati-hati:

```bash
git rebase --onto main <base> <branch>
```

Contoh: branch `feature/foo` dibuat dari `feature/bar`, maka `<base>` adalah `feature/bar` dan `<branch>` adalah `feature/foo`. Pastikan perubahan sudah dipahami dan koordinasikan sebelum menulis ulang histori branch yang sudah dipublish.
