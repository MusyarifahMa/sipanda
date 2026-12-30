"""Offline approval PDF renderer. Run ONLY inside a job-owned directory.
Local QA is not an OS sandbox. Production must supply a resource-limited,
network-denied wrapper running this script with only its job directory mounted.
No application or database credentials are needed.
"""
from __future__ import annotations

import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import unicodedata

from pypdf import PdfReader, PdfWriter
from pypdf.generic import ArrayObject, DictionaryObject, IndirectObject
from reportlab.graphics.barcode.qr import QrCodeWidget
from reportlab.graphics.shapes import Drawing
from reportlab.graphics import renderPDF
from reportlab.lib.colors import HexColor
from reportlab.lib.pagesizes import A4
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfgen import canvas

INPUT_MAX = 20_000_000
OUTPUT_MAX = 50_000_000
MAX_PAGES = 200
KEYS = {"extension", "source_sha256", "title", "number", "version", "actor", "role", "approved_at", "reference", "verification_url"}
FORBIDDEN_KEYS = {"/AA", "/OpenAction", "/JavaScript", "/JS", "/EmbeddedFiles", "/EF", "/AF",
                  "/RichMediaContent", "/RichMediaSettings", "/XFA", "/AcroForm", "/Launch", "/Collection"}
FORBIDDEN_ACTIONS = {"/JavaScript", "/Launch", "/SubmitForm", "/ImportData", "/GoToR",
                     "/GoToE", "/Rendition", "/Movie", "/Sound", "/RichMediaExecute"}

def fail(message: str) -> None:
    raise ValueError(message)

def bounded(path: Path, maximum: int) -> None:
    if path.is_symlink() or not path.is_file() or not 0 < path.stat().st_size <= maximum:
        fail("file missing, link or size limit")

def digest(path: Path) -> str:
    with path.open("rb") as f:
        return hashlib.file_digest(f, "sha256").hexdigest()

def load_manifest(root: Path) -> dict:
    path = root / "manifest.json"
    bounded(path, 16384)
    data = json.loads(path.read_text(encoding="utf-8"))
    if not isinstance(data, dict) or set(data) != KEYS:
        fail("manifest fields")
    if data["extension"] not in {"pdf", "docx", "xlsx"}:
        fail("extension")
    for key in ("title", "number", "actor", "role", "approved_at"):
        if not isinstance(data[key], str) or len(data[key]) > 255:
            fail("metadata limit")
        data[key] = " ".join(unicodedata.normalize("NFC", data[key]).split())
        if any(unicodedata.category(c).startswith("C") for c in data[key]):
            fail("control character")
    if not data["title"] or not data["actor"] or data["role"] not in {"Administrator", "Kepala Cabang"}:
        fail("required metadata")
    if type(data["version"]) is not int or not 1 <= data["version"] <= 2**32 - 1:
        fail("version")
    if not re.fullmatch(r"[a-f0-9]{64}", data["source_sha256"]):
        fail("source digest")
    if not re.fullmatch(r"[a-f0-9]{48}", data["reference"]):
        fail("reference")
    url = data["verification_url"]
    if not isinstance(url, str) or len(url.encode("utf-8")) > 512 or not re.fullmatch(r"https?://[^\s?#]+/approval-verification/" + data["reference"], url):
        fail("verification URL")
    return data

def office_pdf(root: Path, source: Path, soffice: Path) -> Path:
    if not soffice.is_absolute() or not soffice.is_file():
        fail("converter missing")
    profile, result = root / "lo-profile", root / "converted"
    user = profile / "user"
    user.mkdir(parents=True, exist_ok=False)
    result.mkdir(exist_ok=False)
    # Very high macro security in a new per-job profile. This is defence in
    # depth, not a substitute for OS isolation/no egress in production.
    (user / "registrymodifications.xcu").write_text(
        '<?xml version="1.0" encoding="UTF-8"?>'
        '<oor:items xmlns:oor="http://openoffice.org/2001/registry">'
        '<item oor:path="/org.openoffice.Office.Common/Security/Scripting">'
        '<prop oor:name="MacroSecurityLevel" oor:op="fuse"><value>3</value></prop>'
        '</item></oor:items>', encoding="utf-8")
    subprocess.run(
        [str(soffice), "-env:UserInstallation=" + profile.as_uri(),
         "--headless", "--nologo", "--nodefault", "--norestore",
         "--convert-to", "pdf", "--outdir", str(result), str(source)],
        cwd=root, stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL, timeout=100, check=True,
    )
    path = result / "input.pdf"
    bounded(path, OUTPUT_MAX)
    return path

def scan_graph(value, *, skip_page_annots=False) -> None:
    # Bound reachable graph traversal and reject known interactive payloads.
    # No claim of a complete sanitizer; all parsers remain untrusted workloads.
    stack = [(value, 0)]
    seen = set()
    budget = 0
    while stack:
        obj, depth = stack.pop()
        budget += 1
        if budget > 150_000 or depth > 96:
            fail("PDF graph bound")
        if isinstance(obj, IndirectObject):
            key = (obj.idnum, obj.generation, id(obj.pdf))
            if key in seen:
                continue
            seen.add(key)
            obj = obj.get_object()
        if isinstance(obj, DictionaryObject):
            if any(k in obj for k in FORBIDDEN_KEYS) or str(obj.get("/S", "")) in FORBIDDEN_ACTIONS:
                fail("active PDF content")
            for key in obj.keys():
                # Parent chains are traversed separately through the page list.
                if key in {"/Parent", "/P"}:
                    continue
                if skip_page_annots and key == "/Annots":
                    continue
                stack.append((obj.raw_get(key), depth + 1))
        elif isinstance(obj, ArrayObject):
            if len(obj) > 150_000:
                fail("PDF array bound")
            stack.extend((item, depth + 1) for item in obj)

def open_pdf(path: Path, limit: int, source: bool = True) -> PdfReader:
    bounded(path, limit)
    reader = PdfReader(path, strict=True, root_object_recovery_limit=256, xref_stream_maximum_entries=150_000)
    if reader.is_encrypted:
        fail("encrypted PDF")
    root = reader.root_object
    if any(k in root for k in FORBIDDEN_KEYS) or "/Names" in root and any(k in root["/Names"] for k in FORBIDDEN_KEYS):
        fail("interactive PDF catalog")
    if not 1 <= len(reader.pages) <= MAX_PAGES + (0 if source else 1):
        fail("page count")
    for page in reader.pages:
        # Link annotations may be removed without altering visible document content.
        # Reject widgets, comments, signatures and other annotations rather than
        # silently losing their potentially important visible appearance.
        for ref in page.get("/Annots", []) or []:
            obj = ref.get_object()
            if not source or str(obj.get("/Subtype")) != "/Link":
                fail("non-link annotation")
            if "/AP" in obj:
                fail("visible annotation appearance")
        width, height = float(page.mediabox.width), float(page.mediabox.height)
        if not 0 < width <= 14400 or not 0 < height <= 14400:
            fail("page dimension")
        scan_graph(page, skip_page_annots=source)
    return reader

def chunks(text: str, font_name: str, size: float, width: float) -> list[str]:
    result, current = [], ""
    for ch in text:
        if current and pdfmetrics.stringWidth(current + ch, font_name, size) > width:
            result.append(current)
            current = ch
        else:
            current += ch
    result.append(current or "—")
    return result

def proof_page(path: Path, m: dict, font_path: Path) -> None:
    if not font_path.is_absolute() or not font_path.is_file():
        fail("font missing")
    font = TTFont("ApprovalText", str(font_path))
    pdfmetrics.registerFont(font)
    for value in (m["title"], m["number"], m["actor"], m["role"], m["approved_at"]):
        if any(ord(ch) not in font.face.charToGlyph for ch in value):
            fail("font cannot represent metadata")
    c = canvas.Canvas(str(path), pagesize=A4, pageCompression=1)
    c.setTitle("Bukti Persetujuan Elektronik SIPANDA")
    width, height = A4
    green, ink, gray = HexColor("#00652C"), HexColor("#181D17"), HexColor("#4F5A51")
    c.setFillColor(green)
    c.rect(0, height-110, width, 110, fill=1, stroke=0)
    c.setFillColor(HexColor("#FFFFFF"))
    c.setFont("ApprovalText", 18)
    c.drawString(36, height-47, "DISETUJUI SECARA ELEKTRONIK")
    c.setFont("ApprovalText", 11)
    c.drawString(36, height-69, "SIPANDA  |  e-Approval Datel Cilacap")
    y = height - 140
    for label, value in (
        ("Judul", m["title"]), ("Nomor dokumen", m["number"] or "—"),
        ("Versi pengajuan", str(m["version"])), ("Pemberi persetujuan", m["actor"]),
        ("Role saat menyetujui", m["role"]), ("Tanggal dan waktu persetujuan", m["approved_at"]),
        ("Referensi verifikasi", m["reference"]), ("SHA256 berkas asli", m["source_sha256"]),
    ):
        c.setFillColor(gray); c.setFont("ApprovalText", 9)
        c.drawString(36, y, label)
        y -= 15
        c.setFillColor(ink); c.setFont("ApprovalText", 10)
        for line in chunks(value, "ApprovalText", 10, width - 72):
            c.drawString(36, y, line)
            y -= 12
        y -= 12
    if y < 220:
        fail("proof metadata does not fit")
    qr = QrCodeWidget(m["verification_url"], barLevel="M")
    x1, y1, x2, y2 = qr.getBounds()
    qr_size = 136
    drawing = Drawing(qr_size, qr_size, transform=[qr_size/(x2-x1), 0, 0, qr_size/(y2-y1), 0, 0])
    drawing.add(qr)
    renderPDF.draw(drawing, c, 36, 78)
    c.setFillColor(ink); c.setFont("ApprovalText", 10)
    for i, line in enumerate((
        "Pindai QR untuk membuka catatan persetujuan.",
        "Login SIPANDA diperlukan.",
        "Bandingkan SHA256 PDF final pada halaman verifikasi.",
        "Bukti internal; bukan TTE tersertifikasi.",
    )):
        c.drawString(190, 187 - i*16, line)
    c.setStrokeColor(HexColor("#C9D2CA")); c.line(36, 64, width-36, 64)
    c.setFillColor(gray); c.setFont("ApprovalText", 9)
    c.drawString(36, 45, "Halaman bukti persetujuan ditambahkan tanpa mengubah berkas pengajuan asli.")
    c.showPage()
    c.save()

def render(root: Path, soffice: Path, font: Path) -> None:
    m = load_manifest(root)
    source = root / ("input." + m["extension"])
    bounded(source, INPUT_MAX)
    if digest(source) != m["source_sha256"]:
        fail("source hash")
    pdf = source if m["extension"] == "pdf" else office_pdf(root, source, soffice)
    reader = open_pdf(pdf, OUTPUT_MAX)
    proof = root / "proof.pdf"
    output = root / "final.pdf"
    if proof.exists() or output.exists():
        fail("refuse overwrite")
    proof_page(proof, m, font)
    page = open_pdf(proof, OUTPUT_MAX)
    writer = PdfWriter()
    for item in reader.pages:
        writer.add_page(item, excluded_keys=("/Annots", "/Metadata", "/PieceInfo"))
    writer.add_page(page.pages[0])
    writer.add_metadata({"/Title": "SIPANDA - PDF final", "/Producer": "SIPANDA approval artifact"})
    with output.open("xb") as f:
        writer.write(f)
    final = open_pdf(output, OUTPUT_MAX, source=False)
    if len(final.pages) != len(reader.pages) + 1 or m["reference"] not in final.pages[-1].extract_text():
        fail("output verification")
    if digest(source) != m["source_sha256"]:
        fail("source modified")

def main() -> int:
    p = argparse.ArgumentParser()
    p.add_argument("--soffice", required=True, type=Path)
    p.add_argument("--font", required=True, type=Path)
    args = p.parse_args()
    try:
        render(Path.cwd(), args.soffice, args.font)
        return 0
    except Exception:
        # Caller records a bounded generic code; no user metadata/paths on stderr.
        return 1

if __name__ == "__main__":
    sys.exit(main())
