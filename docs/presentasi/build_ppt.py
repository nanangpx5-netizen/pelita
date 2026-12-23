#!/usr/bin/env python3
"""
build_ppt.py - Generator deck presentasi PELITA PST BPS Kabupaten Jember.

Jalankan: python docs/presentasi/build_ppt.py
Output : docs/presentasi/PELITA_PST_Presentasi.pptx (12 slide, 16:9)

Konten diverifikasi dari kode sumber PELITA: public/, admin/, classes/, sql/,
scripts/, tests/run.php, docs/MODUL_PST.md, dan TECHNICAL_SPEC.md.
"""

from pathlib import Path

from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import MSO_ANCHOR, PP_ALIGN
from pptx.util import Inches, Pt

# ---------------------------------------------------------------------------
# Palet & konfigurasi BPS
# ---------------------------------------------------------------------------
NAVY = RGBColor(0x00, 0x33, 0x66)
BLUE = RGBColor(0x1F, 0x4E, 0x78)
ORANGE = RGBColor(0xE8, 0x77, 0x22)
BG = RGBColor(0xF8, 0xFA, 0xFC)
WHITE = RGBColor(0xFF, 0xFF, 0xFF)
SLATE = RGBColor(0x33, 0x41, 0x55)
MUTED = RGBColor(0x64, 0x74, 0x8B)
LINE = RGBColor(0xE2, 0xE8, 0xF0)
SOFT_BLUE = RGBColor(0xE8, 0xF0, 0xF9)
SOFT_ORANGE = RGBColor(0xFD, 0xF0, 0xE6)
SOFT_GREEN = RGBColor(0xE9, 0xF7, 0xEF)
GREEN = RGBColor(0x1E, 0x8E, 0x4C)
RED = RGBColor(0xC0, 0x39, 0x2B)

SLIDE_W = Inches(13.333)
SLIDE_H = Inches(7.5)

OUTPUT = Path(__file__).with_name("PELITA_PST_Presentasi.pptx")

TOTAL_SLIDES = 14


# ---------------------------------------------------------------------------
# Helper
# ---------------------------------------------------------------------------
def new_deck() -> Presentation:
    prs = Presentation()
    prs.slide_width = SLIDE_W
    prs.slide_height = SLIDE_H
    return prs


def blank_slide(prs: Presentation):
    return prs.slides.add_slide(prs.slide_layouts[6])


def paint_bg(slide, color=BG) -> None:
    fill = slide.background.fill
    fill.solid()
    fill.fore_color.rgb = color


def add_rect(slide, x, y, w, h, color, shape=MSO_SHAPE.RECTANGLE, line_color=None):
    shp = slide.shapes.add_shape(shape, Inches(x), Inches(y), Inches(w), Inches(h))
    shp.fill.solid()
    shp.fill.fore_color.rgb = color
    if line_color is None:
        shp.line.fill.background()
    else:
        shp.line.color.rgb = line_color
        shp.line.width = Pt(1)
    try:
        shp.shadow.inherit = False
    except Exception:
        pass
    return shp


def add_text(slide, x, y, w, h, text, size=18, color=SLATE, bold=False,
             align=PP_ALIGN.LEFT, anchor=MSO_ANCHOR.TOP, italic=False):
    box = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    tf = box.text_frame
    tf.word_wrap = True
    tf.vertical_anchor = anchor
    tf.margin_left = tf.margin_right = Inches(0.02)
    tf.margin_top = tf.margin_bottom = Inches(0.02)
    p = tf.paragraphs[0]
    p.alignment = align
    run = p.add_run()
    run.text = text
    run.font.size = Pt(size)
    run.font.bold = bold
    run.font.italic = italic
    run.font.color.rgb = color
    run.font.name = "Calibri"
    return box


def add_bullets(slide, x, y, w, h, items, size=17, color=SLATE, spacing=10):
    box = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    tf = box.text_frame
    tf.word_wrap = True
    tf.margin_left = tf.margin_right = Inches(0.02)

    for i, item in enumerate(items):
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.space_after = Pt(spacing)
        p.line_spacing = 1.05
        run = p.add_run()
        run.text = "•  " + item
        run.font.size = Pt(size)
        run.font.color.rgb = color
        run.font.name = "Calibri"
    return box


def add_header(slide, kicker, title):
    add_rect(slide, 0, 0, 13.333, 0.09, NAVY)
    add_text(slide, 0.7, 0.32, 11.9, 0.35, kicker.upper(), size=11, color=ORANGE, bold=True)
    add_text(slide, 0.7, 0.65, 11.9, 0.75, title, size=29, color=NAVY, bold=True)
    add_rect(slide, 0.7, 1.45, 1.4, 0.05, ORANGE)


def add_footer(slide, number: int):
    add_rect(slide, 0.7, 7.02, 11.93, 0.012, LINE)
    add_text(slide, 0.7, 7.1, 8.0, 0.28, "PELITA - PST BPS Kabupaten Jember", size=9, color=MUTED)
    add_text(slide, 10.9, 7.1, 1.73, 0.28, f"{number} / {TOTAL_SLIDES}", size=9, color=MUTED, align=PP_ALIGN.RIGHT)


def add_card(slide, x, y, w, h, title, body_items, accent=NAVY, fill=WHITE, title_size=16, body_size=12.5):
    add_rect(slide, x, y, w, h, fill, shape=MSO_SHAPE.ROUNDED_RECTANGLE, line_color=LINE)
    add_rect(slide, x, y + 0.14, 0.07, h - 0.28, accent)
    add_text(slide, x + 0.22, y + 0.12, w - 0.38, 0.38, title, size=title_size, color=accent, bold=True)
    if body_items:
        add_bullets(slide, x + 0.22, y + 0.55, w - 0.4, h - 0.65, body_items, size=body_size, spacing=4)


def add_chip(slide, x, y, w, text, color=NAVY, fill=SOFT_BLUE, size=12):
    add_rect(slide, x, y, w, 0.4, fill, shape=MSO_SHAPE.ROUNDED_RECTANGLE)
    add_text(slide, x, y + 0.06, w, 0.28, text, size=size, color=color, bold=True, align=PP_ALIGN.CENTER)


# ---------------------------------------------------------------------------
# Slide builder
# ---------------------------------------------------------------------------
def slide_title(prs):
    slide = blank_slide(prs)
    paint_bg(slide, NAVY)

    add_rect(slide, 0, 0, 13.333, 7.5, NAVY)
    add_rect(slide, 9.6, -1.6, 5.6, 5.6, BLUE, shape=MSO_SHAPE.OVAL)
    add_rect(slide, 11.2, 4.6, 4.2, 4.2, ORANGE, shape=MSO_SHAPE.OVAL)
    add_rect(slide, 0.85, 2.0, 1.6, 0.08, ORANGE)

    add_text(slide, 0.85, 1.45, 10.8, 0.4, "BPS KABUPATEN JEMBER  |  PELAYANAN STATISTIK TERPADU", size=13, color=WHITE, bold=True)
    add_text(slide, 0.85, 2.25, 11.0, 1.5, "PELITA", size=66, color=WHITE, bold=True)
    add_text(slide, 0.85, 3.55, 10.6, 0.9,
             "Sistem Operasional Pelayanan Statistik Terpadu\nFront-Office dan Back-Office PST Jember",
             size=22, color=WHITE)
    add_text(slide, 0.85, 5.55, 11.2, 0.5,
             "Pelayanan & Lihat Tamu  •  Versi aplikasi 2.1.0  •  2026/2027",
             size=14, color=RGBColor(0xCB, 0xD5, 0xE1))
    add_text(slide, 0.85, 6.55, 8.0, 0.35, "pelita.bpsjember.my.id", size=13, color=ORANGE, bold=True)
    return slide


def slide_problem(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "Latar belakang", "Tantangan Sebelum PELITA")

    add_card(slide, 0.7, 1.85, 5.75, 4.7, "Pencatatan terpisah", [
        "Buku tamu, tiket, dan piket tersebar di Excel dan Word",
        "Bukti konsultasi sulit ditelusuri",
        "Rekap SLA dikerjakan manual",
        "Status SKM dan surat OPD tidak terpusat",
    ], accent=RED, fill=WHITE, body_size=14)

    add_rect(slide, 6.55, 3.75, 0.85, 0.85, ORANGE, shape=MSO_SHAPE.RIGHT_ARROW)

    add_card(slide, 7.55, 1.85, 5.1, 4.7, "Dengan PELITA", [
        "Satu basis data MySQL / SQLite",
        "Tiket multi-kanal dengan SLA otomatis",
        "Jadwal piket P1/P2 dan verifikasi",
        "Konsultasi, surat OPD, dan MPH terpadu",
        "139/139 asersi uji PASS",
    ], accent=GREEN, fill=WHITE, body_size=14)

    add_footer(slide, number)


def slide_ecosystem(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "Posisi ekosistem", "PELITA dalam Ekosistem Layanan Statistik")

    boxes = [
        ("PST BPS RI", "pst.bps.go.id", ["SSO & Silastik", "Data Mikro", "Layanan nasional"], NAVY, SOFT_BLUE),
        ("HaloPST Jatim", "halopst.web.bps.go.id", ["Pencarian Data", "Chat AI AIDA", "Telekonsultasi"], BLUE, SOFT_BLUE),
        ("PELITA Jember", "pelita.bpsjember.my.id", ["Front-office kantor", "Back-office PST", "Piket, SLA, MPH"], ORANGE, SOFT_ORANGE),
    ]

    x = 0.7
    for i, (title, url, items, accent, fill) in enumerate(boxes):
        add_card(slide, x, 2.0, 3.75, 3.0, title, items, accent=accent, fill=fill, title_size=17, body_size=13)
        add_text(slide, x + 0.22, 4.55, 3.35, 0.3, url, size=11, color=MUTED, italic=True)
        if i < 2:
            add_rect(slide, x + 3.86, 3.2, 0.55, 0.55, ORANGE, shape=MSO_SHAPE.RIGHT_ARROW)
        x += 4.4

    add_text(slide, 0.7, 5.35, 11.9, 0.7,
             "PELITA tidak menduplikasi layanan pusat/provinsi. Kanal resmi tetap ditautkan sebagai Quick Links.",
             size=15, color=SLATE, italic=True)

    add_footer(slide, number)


def slide_modules(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "Arsitektur & modul", "Enam Paket Pengembangan (P0-P6)")

    add_card(slide, 0.7, 1.9, 3.85, 4.55, "P0-P2 Operasional PST", [
        "Pegawai, piket P1/P2",
        "Tiket multi-kanal + SLA",
        "Konsultasi + cetak bukti",
        "Surat OPD dan arsip",
        "Verifikasi & MPH/CSV",
    ], accent=NAVY, body_size=13.5)

    add_card(slide, 4.75, 1.9, 3.85, 4.55, "P3-P4 Humas & PPID", [
        "Log DM, email, PPID, SP4N",
        "Wadah jawaban & FAQ",
        "Kalender konten Humas",
        "PPID UU KIP + SLA",
        "Halo KIP & simulasi SAQ",
    ], accent=BLUE, body_size=13.5)

    add_card(slide, 8.8, 1.9, 3.85, 4.55, "P5-P6 PEKPPP & POTIK", [
        "PEKPPP 58 item, 6 aspek",
        "POTIK 2 lokus",
        "33 butir IPotik per lokus",
        "Kalkulator skor 0-4",
        "QC tanggal TTD laporan",
    ], accent=ORANGE, body_size=13.5)

    add_footer(slide, number)


def slide_front_office(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "Front-office", "Layanan untuk Pengunjung")

    items = [
        ("Buku Tamu", ["Tujuan kunjungan", "Data pengunjung", "Nomor antrian"]),
        ("Antrian Layanan", ["5 jenis layanan", "Kuota harian", "Format KODE-URUT-YYMMDD"]),
        ("Survei Kepuasan", ["Kurang / Puas / Sangat", "Indeks kepuasan", "Umpan balik"]),
        ("Piket Hari Ini", ["P1 Utama", "P2 Backup/Online", "Pesan saat libur"]),
        ("Quick Links", ["Portal PST BPS RI", "HaloPST Jatim", "SKD 3509"]),
    ]

    x = 0.7
    for title, bullets in items:
        add_card(slide, x, 1.95, 2.25, 3.55, title, bullets, accent=ORANGE if title == "Piket Hari Ini" else NAVY,
                 title_size=14, body_size=11.5)
        x += 2.4

    add_chip(slide, 0.7, 5.85, 2.6, "QR akses online", color=NAVY, fill=SOFT_BLUE)
    add_chip(slide, 3.45, 5.85, 2.6, "Dukungan mobile", color=NAVY, fill=SOFT_BLUE)
    add_chip(slide, 6.2, 5.85, 3.1, "Tailwind CSS responsif", color=NAVY, fill=SOFT_BLUE)
    add_chip(slide, 9.45, 5.85, 3.2, "CSRF + sanitasi output", color=GREEN, fill=SOFT_GREEN)

    add_footer(slide, number)


def slide_sla_flow(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "Alur tiket & SLA", "Dari Permohonan Menjadi Bukti Selesai")

    stages = [
        ("1. Masuk", "Kanal dicatat\nKode PST-YYMMDD-XXX", NAVY),
        ("2. Proses", "PIC + tim teknis\nRespon awal", BLUE),
        ("3. Selesai", "Tanggal selesai\nSKM diminta", GREEN),
        ("4. Verifikasi", "Ketua / Koordinator\nTerverifikasi", ORANGE),
    ]

    x = 0.75
    for i, (title, body, color) in enumerate(stages):
        add_rect(slide, x, 2.05, 2.6, 1.55, WHITE, shape=MSO_SHAPE.ROUNDED_RECTANGLE, line_color=LINE)
        add_rect(slide, x, 2.05, 2.6, 0.12, color)
        add_text(slide, x + 0.15, 2.28, 2.3, 0.35, title, size=15, color=color, bold=True)
        add_text(slide, x + 0.15, 2.68, 2.3, 0.8, body, size=11.5, color=SLATE)
        if i < 3:
            add_rect(slide, x + 2.7, 2.6, 0.5, 0.5, ORANGE, shape=MSO_SHAPE.RIGHT_ARROW)
        x += 3.05

    add_card(slide, 0.7, 4.15, 5.8, 2.0, "Aturan SLA", [
        "Respon awal: +1 hari kerja",
        "Eskalasi tim teknis: +2 hari kerja",
        "Surat OPD: +5 hari kerja (dapat disesuaikan)",
    ], accent=NAVY, body_size=13)

    add_card(slide, 6.8, 4.15, 5.85, 2.0, "Indikator SLA", [
        "Aman: sisa lebih dari 1 hari",
        "Mendekati batas: sisa 1 hari atau kurang",
        "Lewat SLA: batas terlewati, masuk prioritas",
    ], accent=ORANGE, body_size=13)

    add_footer(slide, number)


def slide_konsultasi_surat(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "P1 - Bukti & surat", "Konsultasi hingga Surat OPD")

    add_card(slide, 0.7, 1.9, 5.8, 4.6, "Catatan Konsultasi", [
        "Identitas konsumen & kanal (Tatap Muka, Halo PST, WhatsApp, Telekonsultasi, Email)",
        "Uraian layanan, tindak lanjut, tujuan pelayanan",
        "Lampiran JPG/PNG/PDF maks 5 MB",
        "Validasi MIME asli & nama file acak",
        "Kode KNS-YYMMDD-XXX",
        "Cetak laporan siap PDF",
    ], accent=BLUE, body_size=13)

    add_card(slide, 6.8, 1.9, 5.85, 4.6, "Surat Permintaan Data", [
        "Nomor surat masuk & instansi pengirim",
        "Tanggal surat, diterima, dan batas SLA",
        "Daftar indikator & tim teknis",
        "PIC dari pool pegawai PST",
        "Arsip PDF masuk dan balasan",
        "Status: Masuk, Diproses, Dibalas, Selesai",
    ], accent=ORANGE, body_size=13)

    add_footer(slide, number)


def slide_monitoring(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "P2 - Monitoring & pelaporan", "Dashboard SLA, Verifikasi, dan MPH")

    add_card(slide, 0.7, 1.9, 6.0, 2.15, "Dashboard PST & SLA", [
        "Petugas piket hari ini (P1/P2)",
        "Tiket aktif, mendekati, lewat SLA",
        "Menunggu verifikasi tiket & piket",
        "Tabel prioritas maksimal 8 item",
    ], accent=NAVY, body_size=13)

    add_card(slide, 6.95, 1.9, 5.7, 2.15, "Rekap MPH Bulanan", [
        "Filter bulan & tahun 2026-2027",
        "P1, P2, tiket PIC, selesai, lewat SLA",
        "Konsultasi & surat OPD per anggota",
        "Verifikasi Ketua/Koordinator",
    ], accent=BLUE, body_size=13)

    add_card(slide, 0.7, 4.35, 11.95, 1.95, "Ekspor CSV Aman - mph-pst-YYYY-MM.csv", [
        "BOM UTF-8 agar karakter Indonesia terbaca benar di Excel",
        "Formula injection dinetralkan: =CMD(), +1+1, @SUM() diawali tanda kutip",
        "Konten: rekap anggota, total, dan ringkasan SLA",
    ], accent=GREEN, body_size=13)

    add_footer(slide, number)


def slide_humas_ppid(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "P3-P4 Humas & PPID", "Humas, PPID, dan Halo KIP")

    add_card(slide, 0.7, 1.9, 5.85, 4.6, "Humas", [
        "8 kanal: DM, email, PPID, SP4N-LAPOR!",
        "SLA 2 jam kerja (medsos)",
        "SLA 1 hari kerja (email/PPID/SP4N)",
        "Jawaban final + tombol salin",
        "Teruskan ke PST (kanal Humas-PPID)",
        "Bank FAQ + kalender konten 20 slot",
    ], accent=ORANGE, body_size=13)

    add_card(slide, 6.85, 1.9, 5.8, 4.6, "PPID & Halo KIP", [
        "Registrasi +3 hari kerja",
        "Jawaban +10 hari kerja",
        "Perpanjangan +7 (maks 17 hari)",
        "Klasifikasi DIP / DIK / Belum",
        "75 item bukti dukung Halo KIP",
        "Simulasi SAQ target 80,00",
    ], accent=NAVY, body_size=13)

    add_footer(slide, number)


def slide_pekppp_potik(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "P5-P6 PEKPPP & POTIK", "Kesiapan Pelayanan Publik dan Pojok Statistik")

    add_card(slide, 0.7, 1.9, 5.85, 4.6, "PEKPPP - 58 Item", [
        "6 aspek: kebijakan, SDM, sarpras, SIPP, pengaduan, inovasi",
        "Status: Belum Ada / Draf / Terverifikasi",
        "Skor kesiapan F-01/F-02",
        "Catatan verifikator per item",
        "Formulir F-03 rencana tindak lanjut",
    ], accent=BLUE, body_size=13)

    add_card(slide, 6.85, 1.9, 5.8, 4.6, "POTIK - 2 Lokus", [
        "UM Jember (UMJ) & ITS Mandala (ITSM)",
        "33 butir x 2 lokus = 66 baris",
        "IPotik 0,00-4,00 per aspek & total",
        "Zona: Hijau >= 2,67; Kuning >= 1,34",
        "Log kegiatan, PSV, dan QC",
        "TTD laporan >= tanggal kegiatan",
    ], accent=ORANGE, body_size=13)

    add_footer(slide, number)


def slide_security(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "Keamanan & keandalan", "Dibangun dengan Praktik Aman")

    add_card(slide, 0.7, 1.9, 5.85, 4.6, "Keamanan", [
        "PDO prepared statements untuk semua query input",
        "CSRF token pada setiap form mutasi",
        "Sanitasi output htmlspecialchars",
        "Autentikasi sesi + password bcrypt",
        "Validasi ekstensi, MIME, ukuran upload",
        "Nama file acak & pembatasan folder uploads",
        "Netralisasi CSV formula injection",
    ], accent=NAVY, body_size=13)

    add_card(slide, 6.85, 1.9, 5.8, 4.6, "Keandalan", [
        "Mendukung MySQL dan SQLite",
        "Migrasi idempotent (cek kolom/tabel)",
        "Import piket 2027 idempotent (upsert)",
        "SLA melewati akhir pekan",
        "Skrip backup & restore",
        "252 dari 252 asersi uji PASS",
    ], accent=GREEN, body_size=13)

    add_footer(slide, number)


def slide_admin_map(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "Back-office", "Peta Menu Admin PELITA - 4 Grup")

    groups = [
        ("Front-Office", ["Dashboard", "Buku Tamu", "Antrian", "Kepuasan (SKM)"], NAVY),
        ("Operasional Tim", ["Jadwal Piket", "Log Permohonan", "Catatan Konsultasi", "Surat OPD", "Humas & Kalender"], BLUE),
        ("Kepatuhan & Evaluasi", ["PPID (UU KIP)", "Checklist Halo KIP", "PEKPPP (58 Item)", "POTIK (2 Lokus)"], ORANGE),
        ("Kinerja & Sistem", ["Rekap MPH & SLA", "Sinkronisasi", "Verifikasi Ketua/Koordinator"], GREEN),
    ]

    x = 0.7
    for title, items, accent in groups:
        add_card(slide, x, 1.9, 2.9, 4.6, title, items, accent=accent, title_size=14, body_size=12)
        x += 3.05

    add_footer(slide, number)


def slide_implementation(prs, number):
    slide = blank_slide(prs)
    paint_bg(slide)
    add_header(slide, "Rencana implementasi", "Adopsi Tim PST 2027")

    steps = [
        ("Jan 2027", "Sosialisasi & pemetaan peran", "SK Tim PST + roster 42 pegawai"),
        ("Feb-Mar", "Pelatihan P1/P2 & admin", "Modul piket, tiket, konsultasi, surat"),
        ("Apr 2027", "Pilot go-live penuh", "Seluruh kanal menggunakan tiket"),
        ("Jun 2027", "Evaluasi triwulan I", "Review SLA, MPH, dan kepuasan"),
        ("Des 2027", "Evaluasi tahunan", "Perbaikan pedoman & SOP"),
    ]

    y = 1.95
    for i, (period, title, desc) in enumerate(steps):
        add_rect(slide, 0.7, y, 1.55, 0.62, NAVY if i % 2 == 0 else BLUE, shape=MSO_SHAPE.ROUNDED_RECTANGLE)
        add_text(slide, 0.7, y + 0.15, 1.55, 0.3, period, size=13, color=WHITE, bold=True, align=PP_ALIGN.CENTER)
        add_text(slide, 2.5, y + 0.02, 3.5, 0.3, title, size=14, color=SLATE, bold=True)
        add_text(slide, 2.5, y + 0.3, 9.3, 0.3, desc, size=11.5, color=MUTED)
        y += 0.86

    add_footer(slide, number)


def slide_closing(prs):
    slide = blank_slide(prs)
    paint_bg(slide, NAVY)
    add_rect(slide, 0, 0, 13.333, 7.5, NAVY)
    add_rect(slide, 9.8, -1.2, 4.6, 4.6, BLUE, shape=MSO_SHAPE.OVAL)
    add_rect(slide, -1.6, 6.7, 3.6, 3.6, ORANGE, shape=MSO_SHAPE.OVAL)

    add_text(slide, 0.9, 1.6, 11.0, 0.4, "TERIMA KASIH", size=14, color=ORANGE, bold=True)
    add_text(slide, 0.9, 2.1, 11.0, 1.3, "PELITA", size=60, color=WHITE, bold=True)
    add_text(slide, 0.9, 3.45, 10.8, 0.9,
             "Menerangi Pelayanan, Memandu Pembangunan",
             size=22, color=WHITE)
    add_text(slide, 0.9, 4.55, 10.8, 0.4,
             "BPS Kabupaten Jember  •  Jl. Cendrawasih No. 20, Jember 68121",
             size=13, color=RGBColor(0xCB, 0xD5, 0xE1))
    add_text(slide, 0.9, 5.0, 10.8, 0.4,
             "bps3509@bps.go.id  •  (0331) 487642",
             size=13, color=RGBColor(0xCB, 0xD5, 0xE1))
    add_text(slide, 0.9, 5.9, 10.8, 0.4, "pelita.bpsjember.my.id", size=16, color=ORANGE, bold=True)
    return slide


# ---------------------------------------------------------------------------
# Main
# ---------------------------------------------------------------------------
def build() -> Path:
    prs = new_deck()
    slide_title(prs)
    slide_problem(prs, 2)
    slide_ecosystem(prs, 3)
    slide_modules(prs, 4)
    slide_front_office(prs, 5)
    slide_sla_flow(prs, 6)
    slide_konsultasi_surat(prs, 7)
    slide_monitoring(prs, 8)
    slide_humas_ppid(prs, 9)
    slide_pekppp_potik(prs, 10)
    slide_security(prs, 11)
    slide_admin_map(prs, 12)
    slide_implementation(prs, 13)
    slide_closing(prs)

    prs.save(OUTPUT)
    return OUTPUT


if __name__ == "__main__":
    path = build()
    print(f"OK: {path} ({len(Presentation(str(path)).slides)} slide)")
