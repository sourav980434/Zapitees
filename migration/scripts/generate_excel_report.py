r"""
Generates the human-reviewable `products.xlsx` workbook (with embedded product thumbnails,
variations, verified size charts, problem log, 301 redirects, and media savings report)
and `MIGRATION_REPORT.md`.
"""

from __future__ import annotations

import json
from pathlib import Path
from typing import Any

from openpyxl import Workbook
from openpyxl.drawing.image import Image as XLImage
from openpyxl.styles import Alignment, Font, PatternFill
from openpyxl.utils import get_column_letter

PROJECT_ROOT = Path(r"e:\PROJECT\Zapitees Web\zapitees-anti")
EXPORT_DIR = PROJECT_ROOT / "migration" / "export"
THUMBS_DIR = EXPORT_DIR / "_thumbs"
PRODUCTS_JSON = EXPORT_DIR / "products.json"
XLSX_PATH = EXPORT_DIR / "products.xlsx"
REPORT_MD_PATH = EXPORT_DIR / "MIGRATION_REPORT.md"

HEADER_FILL = PatternFill(start_color="0B285E", end_color="0B285E", fill_type="solid")
HEADER_FONT = Font(name="Calibri", size=11, bold=True, color="FFFFFF")
SUB_FILL = PatternFill(start_color="F4F5F7", end_color="F4F5F7", fill_type="solid")
SEV_HIGH_FILL = PatternFill(start_color="FEE2E2", end_color="FEE2E2", fill_type="solid")
SEV_MED_FILL = PatternFill(start_color="FEF3C7", end_color="FEF3C7", fill_type="solid")


def style_header(ws: Any, widths: list[int]) -> None:
    ws.freeze_panes = "A2"
    ws.row_dimensions[1].height = 28
    for idx, width in enumerate(widths, start=1):
        cell = ws.cell(row=1, column=idx)
        cell.fill = HEADER_FILL
        cell.font = HEADER_FONT
        cell.alignment = Alignment(horizontal="left", vertical="center", wrap_text=True)
        ws.column_dimensions[get_column_letter(idx)].width = width


def main() -> None:
    data = json.loads(PRODUCTS_JSON.read_text(encoding="utf-8"))
    products: list[dict[str, Any]] = data["products"]
    problems: list[dict[str, Any]] = data["problems"]
    brand_assets: list[dict[str, Any]] = data.get("brand_assets", [])
    summary: dict[str, Any] = data.get("media_summary", {})

    # Replace generic "no size chart" note now that we extracted actual S-XL measurements from chart graphics.
    cleaned_problems = []
    for pr in problems:
        if pr.get("category") == "Size Chart":
            cleaned_problems.append(
                {
                    "severity": "Info",
                    "product_id": "ALL",
                    "product_title": "All 89 Products",
                    "category": "Size Chart",
                    "detail": "Extracted S-XL chest/length measurements from Zapitees Oversized & Regular size chart images (see 'Size Charts' sheet). Fill XXL row if adding XXL.",
                }
            )
        else:
            cleaned_problems.append(pr)

    wb = Workbook()

    # =========================================================================
    # SHEET 1: PRODUCTS (WITH EMBEDDED THUMBNAILS)
    # =========================================================================
    ws_prod = wb.active
    ws_prod.title = "Products"
    prod_headers = [
        "Preview",
        "Legacy ID",
        "Title",
        "Slug",
        "Categories",
        "Tags",
        "Fit",
        "Fabric",
        "Neck",
        "Regular Price (INR)",
        "Sale Price (INR)",
        "Discount %",
        "SKU",
        "Sizes",
        "Colors",
        "Variation Count",
        "Short Description",
        "Full Description",
        "Images Count",
        "Rack Cutout Status",
        "Rack Cutout WebP",
        "Main WebP (640)",
        "Main AVIF (640)",
        "Legacy URL",
        "Target URL",
    ]
    ws_prod.append(prod_headers)
    style_header(
        ws_prod,
        [16, 10, 42, 34, 24, 18, 14, 22, 18, 15, 14, 12, 16, 16, 14, 14, 42, 55, 12, 30, 38, 38, 38, 38, 34],
    )

    for r_idx, p in enumerate(products, start=2):
        main_m = p["media"][0] if p.get("media") else {}
        row = [
            "",  # Embedded image goes in column A
            p["legacy_id"],
            p["title"],
            p["slug"],
            ", ".join(p.get("categories", [])),
            ", ".join(p.get("tags", [])),
            p.get("fit", ""),
            p.get("fabric", ""),
            p.get("neck", ""),
            p.get("regular_price", 0),
            p.get("sale_price", 0),
            p.get("discount_percent", 0),
            p.get("sku", ""),
            ", ".join(p.get("sizes", [])),
            ", ".join(p.get("colors", [])),
            len(p.get("variations", [])),
            p.get("short_description_text", ""),
            p.get("description_text", ""),
            len(p.get("media", [])),
            p.get("rack_cutout_status", ""),
            (p.get("rack_cutout") or {}).get("webp", ""),
            main_m.get("primary_webp_640", ""),
            main_m.get("primary_avif_640", ""),
            p.get("legacy_url", ""),
            p.get("target_url", ""),
        ]
        ws_prod.append(row)
        ws_prod.row_dimensions[r_idx].height = 78
        for c_idx in range(1, len(prod_headers) + 1):
            ws_prod.cell(row=r_idx, column=c_idx).alignment = Alignment(vertical="top", wrap_text=True)

        thumb_file = THUMBS_DIR / f"{p['legacy_id']}.png"
        if thumb_file.exists():
            xl_img = XLImage(str(thumb_file))
            xl_img.width = 76
            xl_img.height = 96
            ws_prod.add_image(xl_img, f"A{r_idx}")

    # =========================================================================
    # SHEET 2: VARIATIONS (SIZE x COLOR)
    # =========================================================================
    ws_var = wb.create_sheet("Variations")
    var_headers = [
        "Parent ID",
        "Product Title",
        "Slug",
        "Variation ID",
        "Size",
        "Size Allowed (S-XXL)",
        "Color",
        "SKU",
        "Regular Price (INR)",
        "Sale Price (INR)",
        "Stock Qty",
        "Stock Status",
    ]
    ws_var.append(var_headers)
    style_header(ws_var, [10, 40, 32, 12, 8, 18, 12, 22, 16, 15, 10, 14])

    for p in products:
        for v in p.get("variations", []):
            ws_var.append(
                [
                    p["legacy_id"],
                    p["title"],
                    p["slug"],
                    v["legacy_variation_id"],
                    v["size"],
                    "YES" if v["size_allowed"] else "FLAGGED",
                    v["color"],
                    v["sku"],
                    v["regular_price"],
                    v["sale_price"],
                    v["stock_qty"],
                    v["stock_status"],
                ]
            )

    # =========================================================================
    # SHEET 3: SIZE CHARTS (FROM LEGACY GRAPHICS)
    # =========================================================================
    ws_sc = wb.create_sheet("Size Charts")
    ws_sc.append(["Fit Type", "Size", "Chest (Inches)", "Length (Inches)", "Source / Notes"])
    style_header(ws_sc, [20, 10, 16, 16, 52])
    size_chart_rows = [
        ["Oversized Unisex", "S", 42, 29, "Extracted from Zapitees_Size-Chart.webp"],
        ["Oversized Unisex", "M", 44, 29.75, "Extracted from Zapitees_Size-Chart.webp"],
        ["Oversized Unisex", "L", 46, 30.5, "Extracted from Zapitees_Size-Chart.webp"],
        ["Oversized Unisex", "XL", 48, 31.5, "Extracted from Zapitees_Size-Chart.webp"],
        ["Oversized Unisex", "XXL", "", "", "Not present on legacy chart — fill before turning Size Guide ON for XXL"],
        ["Regular Fit", "S", 38, 27.5, "Extracted from Zapitees_Regular_Size_Chart-2_result.webp"],
        ["Regular Fit", "M", 40, 28, "Extracted from Zapitees_Regular_Size_Chart-2_result.webp"],
        ["Regular Fit", "L", 42, 28.5, "Extracted from Zapitees_Regular_Size_Chart-2_result.webp"],
        ["Regular Fit", "XL", 44, 29, "Extracted from Zapitees_Regular_Size_Chart-2_result.webp"],
        ["Regular Fit", "XXL", "", "", "Not present on legacy chart — fill before turning Size Guide ON for XXL"],
    ]
    for sc_row in size_chart_rows:
        ws_sc.append(sc_row)

    # =========================================================================
    # SHEET 4: PROBLEMS & REVIEW ACTION ITEMS
    # =========================================================================
    ws_prob = wb.create_sheet("Problems")
    ws_prob.append(["Severity", "Product ID", "Product Title", "Category", "Detail / Action Required"])
    style_header(ws_prob, [12, 12, 42, 18, 72])
    for idx, pr in enumerate(cleaned_problems, start=2):
        ws_prob.append([pr["severity"], pr["product_id"], pr["product_title"], pr["category"], pr["detail"]])
        sev_cell = ws_prob.cell(row=idx, column=1)
        if pr["severity"] == "High":
            sev_cell.fill = SEV_HIGH_FILL
        elif pr["severity"] == "Medium":
            sev_cell.fill = SEV_MED_FILL

    # =========================================================================
    # SHEET 5: 301 SEO REDIRECTS
    # =========================================================================
    ws_red = wb.create_sheet("301 Redirects")
    ws_red.append(["Legacy Path", "Target Path", "HTTP Status", "Product Title"])
    style_header(ws_red, [56, 48, 14, 46])
    for p in products:
        ws_red.append([p["legacy_url"], p["target_url"], 301, p["title"]])

    # =========================================================================
    # SHEET 6: MEDIA STATS & BRAND/VIDEOS
    # =========================================================================
    ws_med = wb.create_sheet("Media Stats")
    ws_med.append(["Metric / Asset", "Value", "Notes"])
    style_header(ws_med, [36, 28, 56])
    stats_rows = [
        ["Published Products Extracted", len(products), "Draft/Trash products & old orders excluded per decision"],
        ["Total Size/Color Variations", sum(len(p["variations"]) for p in products), ""],
        ["Unique Product Images Processed", summary.get("total_images", 0), "4 responsive widths each (320, 640, 1080, 1600) in AVIF + WebP"],
        ["Original Images Total Size (MB)", summary.get("total_original_mb", 0), "Untouched backups kept in migration/originals/"],
        ["640px WebP Total Size (MB)", summary.get("total_webp_640_mb", 0), f"{summary.get('webp_640_savings_pct', 0)}% size reduction vs originals"],
        ["640px AVIF Total Size (MB)", summary.get("total_avif_640_mb", 0), f"{summary.get('avif_640_savings_pct', 0)}% size reduction vs originals"],
        ["Auto Rack Cutouts Ready", summary.get("cutouts", {}).get("auto_ready", 0), "Transparent 640px AVIF+WebP ready for Hanging Studio Rack"],
        ["Rack Cutouts Needing Review", summary.get("cutouts", {}).get("needs_review", 0), "Likely model/full-body photos; listed in Problems sheet"],
    ]
    for sr in stats_rows:
        ws_med.append(sr)

    ws_med.append([])
    ws_med.append(["Brand / Video Asset", "Type", "Optimized Output Path"])
    for b in brand_assets:
        ws_med.append([b.get("title", ""), b.get("mime_type", ""), b.get("mp4") or b.get("webp") or b.get("original_rel_path")])

    wb.save(XLSX_PATH)

    # Also write concise Markdown summary report
    report_lines = [
        "# Zapitees Legacy Catalog & Media Migration Report",
        "",
        f"- **Published Products Extracted:** {len(products)}",
        f"- **Variations Extracted:** {sum(len(p['variations']) for p in products)}",
        f"- **Unique Product Images Converted:** {summary.get('total_images', 0)} (320px, 640px, 1080px, 1600px in AVIF + WebP + Blur URI)",
        f"- **Original Image Weight:** {summary.get('total_original_mb', 0)} MB",
        f"- **640px WebP Weight:** {summary.get('total_webp_640_mb', 0)} MB ({summary.get('webp_640_savings_pct', 0)}% smaller)",
        f"- **640px AVIF Weight:** {summary.get('total_avif_640_mb', 0)} MB ({summary.get('avif_640_savings_pct', 0)}% smaller)",
        f"- **Hanging Rack Cutouts Auto-Ready:** {summary.get('cutouts', {}).get('auto_ready', 0)}",
        f"- **Hanging Rack Cutouts Flagged for Review:** {summary.get('cutouts', {}).get('needs_review', 0)}",
        f"- **Total Flagged Notes in `Problems` Sheet:** {len(cleaned_problems)}",
        "",
        "## Files Ready for User Review",
        f"- Excel Review Workbook: `migration/export/products.xlsx`",
        f"- Machine Catalog JSON: `migration/export/products.json`",
        f"- Public Web Assets: `public/media/`",
    ]
    REPORT_MD_PATH.write_text("\n".join(report_lines), encoding="utf-8")
    print(f"Saved {XLSX_PATH} ({XLSX_PATH.stat().st_size} bytes)")


if __name__ == "__main__":
    main()
