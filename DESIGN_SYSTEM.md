# 🎨 Design System: Altarkhis UI/UX (Aropay Warm Cream Edition)

Dokumen ini adalah pedoman utama (*Design System*) untuk pengembangan antarmuka (UI/UX) dan template HTML pada proyek **Altarkhis** (Sistem Perizinan & Perpulangan Santri IHBS). Style ini mengadopsi estetika modern fintech/dashboard (seperti referensi Aropay) yang elegan, hangat, dan profesional.

---

## 1. Warna & Palet (Color Palette)
- **Background Utama**: Cream Hangat (`#f5f3ee` / `#faf8f5`)
- **Kartu Gelap (Dark Cards / Gradient)**: 
  `bg-gradient-to-br from-slate-900 via-slate-800 to-zinc-950` dengan teks putih (`text-white`).
- **Kartu Terang (Light Cards)**: 
  Putih bersih (`#ffffff`) dengan `shadow-sm`, `border border-slate-100/60`, dan `rounded-3xl`.
- **Aksen & Status**:
  - Primary / Aksi: Slate Gelap / Hitam Pekat (`#0f172a`) atau Aksen Emerald (`#10b981`), Amber (`#f59e0b`), Indigo (`#0ea5e9`).

## 2. Tombol & Pill (Border Radius 30px)
- Sesuai spesifikasi utama, **seluruh tombol dan pill aksi** wajib menggunakan radius lengkung penuh:
  `border-radius: 30px;` (Tailwind: `rounded-[30px]`).
- Contoh kelas Tailwind: `px-6 py-3 rounded-[30px] font-medium transition-all duration-200 shadow-sm`.

## 3. Ikon (Lucide Icons)
- Dilarang menggunakan emoji pada elemen UI.
- Gunakan pustaka **Lucide Icons**:
  - CDN di `<head>`: `<script src="https://unpkg.com/lucide@latest"></script>`
  - Inisialisasi JS: `<script>lucide.createIcons();</script>`
  - Tag HTML: `<i data-lucide="shield-check" class="w-5 h-5 text-emerald-500"></i>`

## 4. Gambar & Avatar (Unsplash Images)
- Dilarang menggunakan emoji atau placeholder teks polos untuk foto profil / ilustrasi.
- Gunakan foto berkualitas tinggi dari **Unsplash**:
  - Avatar Santri/User: `https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80`
  - Ilustrasi / Cover: `https://images.unsplash.com/photo-1579389083078-4e7018379f7e?w=600&auto=format&fit=crop&q=80`

---
