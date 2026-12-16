# Contributing Guide — siKarir Web

## Teknologi Proyek
Proyek ini dibangun menggunakan **Laravel (PHP)**, **Blade Template**, **JavaScript**, **CSS/Tailwind**, dan **MySQL** dengan **Git** serta **GitHub** sebagai version control system.

## Penamaan Branch
Format: `<type>/<deskripsi-singkat>`, menggunakan huruf kecil dan tanda hubung (hyphen).
Prefix yang digunakan: `feature/`, `fix/`, `hotfix/`, `refactor/`, `docs/`, `test/`, `chore/`
- Benar: `feature/123-verifikasi-mitra`, `docs/contributing-guide`
- Salah: `Faiq_TambahFitur`, `newbranch`

## Commit Message
Format: `<type>(<scope>): <subject>`
Gunakan *imperative mood* (`add`, `fix`, `update`, bukan `added`), maksimal 50 karakter, dan tanpa diakhiri tanda titik.
- Benar: `feat(mitra): add registration verification flow`
- Salah: `update`, `fix bug`, `no_telp_mitra`

## Pull Request
- Judul PR mengikuti format Conventional Commits
- Ukuran PR maksimal 400 baris perubahan dan fokus pada satu tujuan
- Mengisi deskripsi PR yang mencakup ringkasan perubahan, tipe perubahan, checklist pengujian, dan referensi issue

## Code Review
- Minimal 1 reviewer dari anggota tim sebelum PR di-merge ke `main`
- Reviewer memberikan respons maksimal dalam 24 jam kerja
- Gunakan label komentar: `blocking`, `nit`, `question`, `praise`
- Author wajib melakukan self-review dan dilarang melakukan merge tanpa approval

## Workflow
1. Pull branch `main` terbaru (`git pull origin main`)
2. Buat branch baru sesuai tugas (`git checkout -b <type>/<deskripsi>`)
3. Lakukan commit kecil secara bertahap sesuai standar
4. Push branch ke GitHub (`git push -u origin <nama-branch>`)
5. Buat Pull Request (PR) ke branch `main`
6. Lakukan proses Code Review dan minta approval anggota tim
7. Lakukan *Squash and merge* setelah disetujui
8. Hapus branch yang sudah selesai di-merge
