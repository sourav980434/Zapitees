r"""
Read-only extractor for Zapitees legacy WooCommerce catalog.
Reads from local MySQL database `zapitees_legacy` and copies source assets
without modifying anything inside F:\Zapitees or zapitees_wp.
"""

from __future__ import annotations

import hashlib
import html
import json
import re
import shutil
import urllib.parse
from pathlib import Path
from typing import Any

import mysql.connector
from bs4 import BeautifulSoup

WP_UPLOADS_DIR = Path(r"F:\Zapitees\wp-content\uploads")
PROJECT_ROOT = Path(r"e:\PROJECT\Zapitees Web\zapitees-anti")
MIGRATION_DIR = PROJECT_ROOT / "migration"
ORIGINALS_PRODUCTS_DIR = MIGRATION_DIR / "originals" / "products"
ORIGINALS_BRAND_DIR = MIGRATION_DIR / "originals" / "brand"
EXPORT_DIR = MIGRATION_DIR / "export"
LOGS_DIR = MIGRATION_DIR / "logs"

ALLOWED_SIZES = {"S", "M", "L", "XL", "XXL"}
SIZE_ORDER = {"S": 1, "M": 2, "L": 3, "XL": 4, "XXL": 5}

DB_CONFIG = {
    "host": "127.0.0.1",
    "user": "root",
    "password": "",
    "database": "zapitees_legacy",
}

SHORTCODE_RE = re.compile(r"\[/?[a-zA-Z0-9_-]+(?:\s+[^\]]*)?\]")


def sha256_file(path: Path) -> str:
    h = hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(65536), b""):
            h.update(chunk)
    return h.hexdigest()


def safe_slug(text: str, max_len: int = 64) -> str:
    slug = re.sub(r"[^a-z0-9]+", "-", text.lower()).strip("-")
    if len(slug) > max_len:
        slug = slug[:max_len].rstrip("-")
    return slug or "item"


def make_media_slug(pid: int, title: str, legacy_slug: str) -> str:
    decoded = urllib.parse.unquote(legacy_slug)
    clean_ascii = re.sub(r"%[0-9a-fA-F]{2}", "-", legacy_slug)
    base = safe_slug(re.sub(r"[^a-zA-Z0-9\s-]", "", title) or clean_ascii, max_len=58)
    if "%" in legacy_slug or decoded != legacy_slug:
        return f"{base}-{pid}"
    return f"{base}-{pid}" if len(base) < 6 else base


def normalize_size(raw: str | None) -> str:
    if not raw:
        return ""
    return raw.strip().upper()


def clean_wp_html(raw_html: str | None) -> tuple[str, str]:
    """Strip WordPress/Elementor shortcodes, tracking attributes, and inline upload thumbs."""
    if not raw_html:
        return "", ""

    text = html.unescape(raw_html)
    text = SHORTCODE_RE.sub("", text)
    soup = BeautifulSoup(text, "lxml")

    for tag in soup(["script", "style", "svg", "noscript"]):
        tag.decompose()

    # Remove redundant embedded product images inside body paragraphs.
    for img in soup.find_all("img"):
        src = img.get("src", "")
        if "wp-content/uploads" in src or not src:
            img.decompose()

    # Strip Elementor/ChatGPT editor attributes and unwrap empty paragraphs.
    for tag in soup.find_all(True):
        allowed_attrs = {"href", "target", "rel"} if tag.name == "a" else set()
        tag.attrs = {k: v for k, v in tag.attrs.items() if k in allowed_attrs}

    for p in soup.find_all("p"):
        if not p.get_text(strip=True):
            p.decompose()

    body = soup.body if soup.body else soup
    cleaned_html = "".join(str(c) for c in body.contents).strip()
    plain_lines = [line.strip() for line in body.get_text("\n").splitlines() if line.strip()]
    plain_text = "\n".join(plain_lines)
    return cleaned_html, plain_text


def parse_garment_specs(short_plain: str, full_plain: str) -> dict[str, str]:
    combined = f"{short_plain}\n{full_plain}"
    specs: dict[str, str] = {}
    patterns = {
        "fabric": r"(?:Fabric|Material)\s*:\s*([^\n]+)",
        "fit": r"(?:Fit)\s*:\s*([^\n]+)",
        "neck": r"(?:Neck)\s*:\s*([^\n]+)",
        "print": r"(?:Print)\s*:\s*([^\n]+)",
        "gsm": r"(\d{3}\s*GSM)",
    }
    for key, pat in patterns.items():
        m = re.search(pat, combined, re.IGNORECASE)
        if m:
            specs[key] = m.group(1).strip()
    return specs


def resolve_unscaled_original(rel_path: str) -> Path | None:
    if not rel_path:
        return None
    candidate = WP_UPLOADS_DIR / rel_path.lstrip("/\\")
    if not candidate.exists():
        return None
    # Prefer true full-res file when WordPress linked a -scaled variant.
    stem = candidate.stem
    if stem.endswith("-scaled"):
        unscaled = candidate.with_name(stem[: -len("-scaled")] + candidate.suffix)
        if unscaled.exists() and unscaled.stat().st_size >= candidate.stat().st_size:
            return unscaled
    return candidate


def main() -> None:
    for d in (ORIGINALS_PRODUCTS_DIR, ORIGINALS_BRAND_DIR, EXPORT_DIR, LOGS_DIR):
        d.mkdir(parents=True, exist_ok=True)

    conn = mysql.connector.connect(**DB_CONFIG)
    cur = conn.cursor(dictionary=True)

    # 1. Load attachment map (`attachment_id -> rel_path & title`)
    cur.execute(
        """
        SELECT p.ID, p.post_title, p.post_mime_type, pm.meta_value AS rel_path
        FROM 10_posts p
        LEFT JOIN 10_postmeta pm ON pm.post_id = p.ID AND pm.meta_key = '_wp_attached_file'
        WHERE p.post_type = 'attachment'
        """
    )
    attachments: dict[int, dict[str, Any]] = {int(r["ID"]): r for r in cur.fetchall()}

    # 2. Load published products
    cur.execute(
        """
        SELECT ID, post_title, post_name, post_content, post_excerpt, post_date, post_modified
        FROM 10_posts
        WHERE post_type = 'product' AND post_status = 'publish'
        ORDER BY ID ASC
        """
    )
    products_rows = cur.fetchall()

    # 3. Load postmeta for products and published variations cleanly
    cur.execute(
        """
        SELECT pm.post_id, pm.meta_key, pm.meta_value
        FROM 10_postmeta pm
        JOIN 10_posts p ON p.ID = pm.post_id
        WHERE (p.post_type = 'product' AND p.post_status = 'publish')
           OR (p.post_type = 'product_variation' AND p.post_status = 'publish')
        """
    )
    meta_by_post: dict[int, dict[str, str]] = {}
    for row in cur.fetchall():
        pid = int(row["post_id"])
        meta_by_post.setdefault(pid, {})[row["meta_key"]] = row["meta_value"] or ""

    # 4. Load categories and tags
    cur.execute(
        """
        SELECT tr.object_id AS product_id, tt.taxonomy, t.name, t.slug
        FROM 10_term_relationships tr
        JOIN 10_term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
        JOIN 10_terms t ON t.term_id = tt.term_id
        JOIN 10_posts p ON p.ID = tr.object_id
        WHERE p.post_type = 'product' AND p.post_status = 'publish'
          AND tt.taxonomy IN ('product_cat', 'product_tag', 'pa_size', 'pa_color')
        """
    )
    tax_by_product: dict[int, dict[str, list[dict[str, str]]]] = {}
    for row in cur.fetchall():
        pid = int(row["product_id"])
        tax_by_product.setdefault(pid, {}).setdefault(row["taxonomy"], []).append(
            {"name": html.unescape(row["name"]), "slug": row["slug"]}
        )

    # 5. Load published variations
    cur.execute(
        """
        SELECT ID, post_parent, post_title, menu_order
        FROM 10_posts
        WHERE post_type = 'product_variation' AND post_status = 'publish'
        ORDER BY post_parent ASC, menu_order ASC, ID ASC
        """
    )
    variations_by_parent: dict[int, list[dict[str, Any]]] = {}
    for row in cur.fetchall():
        variations_by_parent.setdefault(int(row["post_parent"]), []).append(row)

    problems: list[dict[str, Any]] = []
    missing_files_log: list[str] = []
    dedup_stats = {"copied": 0, "deduped_within_product": 0, "global_hash_reuse": 0}
    seen_global_hashes: dict[str, str] = {}
    seen_slugs: set[str] = set()
    seen_media_slugs: set[str] = set()
    extracted_products: list[dict[str, Any]] = []

    for prod in products_rows:
        pid = int(prod["ID"])
        title = html.unescape(prod["post_title"]).strip()
        raw_slug = prod["post_name"].strip() or safe_slug(title)
        slug = safe_slug(urllib.parse.unquote(raw_slug), max_len=90)
        if slug == "item":
            slug = safe_slug(title, max_len=70) + f"-{pid}"
        if slug in seen_slugs:
            slug = f"{slug}-{pid}"
        seen_slugs.add(slug)

        media_slug = make_media_slug(pid, title, raw_slug)
        if media_slug in seen_media_slugs:
            media_slug = f"{media_slug}-{pid}"
        seen_media_slugs.add(media_slug)
        if raw_slug != slug or "%" in raw_slug:
            problems.append(
                {
                    "severity": "Info",
                    "product_id": pid,
                    "product_title": title,
                    "category": "SEO / Slug",
                    "detail": f"Legacy URL slug normalized from '{raw_slug}' to clean slug '{slug}' with automatic 301 redirect.",
                }
            )
        pmeta = meta_by_post.get(pid, {})
        ptax = tax_by_product.get(pid, {})

        short_html, short_plain = clean_wp_html(prod["post_excerpt"])
        full_html, full_plain = clean_wp_html(prod["post_content"])
        specs = parse_garment_specs(short_plain, full_plain)

        if not full_plain:
            problems.append(
                {
                    "severity": "Medium",
                    "product_id": pid,
                    "product_title": title,
                    "category": "Description",
                    "detail": "Full product description is empty after cleaning.",
                }
            )
        if not short_plain:
            problems.append(
                {
                    "severity": "Low",
                    "product_id": pid,
                    "product_title": title,
                    "category": "Description",
                    "detail": "Short description is empty.",
                }
            )

        # Collect main + gallery + variation images while deduplicating by SHA-256 per product
        raw_att_ids: list[tuple[str, int]] = []
        thumb_id = pmeta.get("_thumbnail_id", "").strip()
        if thumb_id.isdigit() and int(thumb_id) > 0:
            raw_att_ids.append(("main", int(thumb_id)))

        gallery_raw = pmeta.get("_product_image_gallery", "").strip()
        for gid in gallery_raw.split(","):
            gid = gid.strip()
            if gid.isdigit() and int(gid) > 0:
                raw_att_ids.append(("gallery", int(gid)))

        # Process variations
        raw_vars = variations_by_parent.get(pid, [])
        parsed_vars: list[dict[str, Any]] = []
        size_set: set[str] = set()
        color_set: set[str] = set()

        for v in raw_vars:
            vid = int(v["ID"])
            vmeta = meta_by_post.get(vid, {})
            v_size = normalize_size(vmeta.get("attribute_pa_size"))
            v_color = (vmeta.get("attribute_pa_color") or "").strip().title() or "Default"
            v_sku = (vmeta.get("_sku") or pmeta.get("_sku") or f"ZT-{pid}-{v_size or vid}").strip()
            reg_p = float(vmeta.get("_regular_price") or pmeta.get("_regular_price") or 0)
            sale_p = float(vmeta.get("_sale_price") or pmeta.get("_sale_price") or 0)
            eff_p = float(vmeta.get("_price") or pmeta.get("_price") or 0)
            if reg_p == 0 and eff_p > 0:
                reg_p = eff_p
            if sale_p == 0:
                sale_p = eff_p if (0 < eff_p < reg_p) else reg_p

            stock_qty_raw = vmeta.get("_stock", "")
            stock_qty = int(float(stock_qty_raw)) if stock_qty_raw not in ("", None) else 25
            stock_status = vmeta.get("_stock_status", "instock") or "instock"

            size_valid = v_size in ALLOWED_SIZES
            if v_size and not size_valid:
                problems.append(
                    {
                        "severity": "High",
                        "product_id": pid,
                        "product_title": title,
                        "category": "Size",
                        "detail": f"Variation #{vid} has disallowed size '{v_size}' (only S,M,L,XL,XXL allowed).",
                    }
                )

            if v_size:
                size_set.add(v_size)
            color_set.add(v_color)

            v_thumb = vmeta.get("_thumbnail_id", "").strip()
            v_thumb_int = int(v_thumb) if (v_thumb.isdigit() and int(v_thumb) > 0) else None
            if v_thumb_int is not None:
                raw_att_ids.append((f"variant_{safe_slug(v_color)}", v_thumb_int))

            parsed_vars.append(
                {
                    "legacy_variation_id": vid,
                    "size": v_size,
                    "size_allowed": size_valid,
                    "color": v_color,
                    "sku": v_sku,
                    "regular_price": reg_p,
                    "sale_price": sale_p,
                    "stock_qty": stock_qty,
                    "stock_status": stock_status,
                    "legacy_thumb_id": v_thumb_int,
                }
            )

        if "XXL" not in size_set:
            problems.append(
                {
                    "severity": "Info",
                    "product_id": pid,
                    "product_title": title,
                    "category": "Size",
                    "detail": f"Sizes found: {', '.join(sorted(size_set, key=lambda x: SIZE_ORDER.get(x, 99)))}. XXL variation not present in legacy data.",
                }
            )

        # Copy unique images to migration/originals/products/<media_slug>/
        prod_orig_dir = ORIGINALS_PRODUCTS_DIR / media_slug
        prod_orig_dir.mkdir(parents=True, exist_ok=True)
        product_hashes: set[str] = set()
        media_items: list[dict[str, Any]] = []
        img_index = 1

        for role, att_id in raw_att_ids:
            att = attachments.get(att_id)
            if not att or not att.get("rel_path"):
                missing_files_log.append(f"Product {pid} ({media_slug}): attachment {att_id} has no _wp_attached_file")
                continue

            src_path = resolve_unscaled_original(att["rel_path"])
            if src_path is None:
                msg = f"Product {pid} ({media_slug}): file missing on disk -> {att['rel_path']}"
                missing_files_log.append(msg)
                problems.append(
                    {
                        "severity": "High",
                        "product_id": pid,
                        "product_title": title,
                        "category": "Media",
                        "detail": msg,
                    }
                )
                continue

            file_hash = sha256_file(src_path)
            if file_hash in product_hashes:
                dedup_stats["deduped_within_product"] += 1
                continue
            product_hashes.add(file_hash)

            if file_hash in seen_global_hashes:
                dedup_stats["global_hash_reuse"] += 1
            seen_global_hashes.setdefault(file_hash, f"{media_slug}/{src_path.name}")

            ext = src_path.suffix.lower() or ".webp"
            orig_filename = "01-main" + ext if img_index == 1 and role == "main" else f"{img_index:02d}{ext}"
            dest_path = prod_orig_dir / orig_filename
            if not dest_path.exists():
                shutil.copy2(src_path, dest_path)
                dedup_stats["copied"] += 1

            media_items.append(
                {
                    "index": img_index,
                    "role": role,
                    "legacy_attachment_id": att_id,
                    "source_rel_path": att["rel_path"],
                    "sha256": file_hash,
                    "original_rel_path": str(dest_path.relative_to(PROJECT_ROOT)).replace("\\", "/"),
                    "bytes": dest_path.stat().st_size,
                }
            )
            img_index += 1

        if not media_items:
            problems.append(
                {
                    "severity": "High",
                    "product_id": pid,
                    "product_title": title,
                    "category": "Media",
                    "detail": "Zero product images resolved.",
                }
            )

        # Compute summary pricing
        reg_prices = [v["regular_price"] for v in parsed_vars if v["regular_price"] > 0]
        sale_prices = [v["sale_price"] for v in parsed_vars if v["sale_price"] > 0]
        base_reg = min(reg_prices) if reg_prices else float(pmeta.get("_regular_price") or pmeta.get("_price") or 0)
        base_sale = min(sale_prices) if sale_prices else float(pmeta.get("_sale_price") or pmeta.get("_price") or base_reg)
        if base_reg <= 0:
            problems.append(
                {
                    "severity": "High",
                    "product_id": pid,
                    "product_title": title,
                    "category": "Price",
                    "detail": "Product has zero or missing regular price.",
                }
            )

        discount_pct = int(round(((base_reg - base_sale) / base_reg) * 100)) if base_reg > 0 and base_sale < base_reg else 0
        raw_sku = (pmeta.get("_sku") or "").strip()
        if not raw_sku:
            problems.append(
                {
                    "severity": "Medium",
                    "product_id": pid,
                    "product_title": title,
                    "category": "SKU",
                    "detail": f"Parent SKU empty in WooCommerce; fallback SKU ZT-{pid} generated.",
                }
            )

        cats = [c["name"] for c in ptax.get("product_cat", [])]
        tags = [t["name"] for t in ptax.get("product_tag", [])]
        fit_val = specs.get("fit") or ("Oversized" if any("oversized" in c.lower() for c in cats) or "oversized" in title.lower() else "Regular Fit")

        extracted_products.append(
            {
                "legacy_id": pid,
                "title": title,
                "slug": slug,
                "media_slug": media_slug,
                "legacy_url": f"/product/{raw_slug}/",
                "target_url": f"/products/{slug}",
                "sku": raw_sku or f"ZT-{pid}",
                "regular_price": base_reg,
                "sale_price": base_sale,
                "discount_percent": discount_pct,
                "categories": cats,
                "tags": tags,
                "fit": fit_val,
                "fabric": specs.get("fabric", "100% Pure Cotton"),
                "neck": specs.get("neck", "Classic Round Neck"),
                "gsm": specs.get("gsm", ""),
                "short_description_html": short_html,
                "short_description_text": short_plain,
                "description_html": full_html,
                "description_text": full_plain,
                "sizes": sorted(size_set, key=lambda x: SIZE_ORDER.get(x, 99)),
                "colors": sorted(color_set),
                "variations": parsed_vars,
                "media": media_items,
            }
        )

    # Copy brand logos & videos cleanly
    cur.execute(
        """
        SELECT p.ID, p.post_title, p.post_mime_type, pm.meta_value AS rel_path
        FROM 10_posts p
        JOIN 10_postmeta pm ON pm.post_id = p.ID AND pm.meta_key = '_wp_attached_file'
        WHERE p.post_type = 'attachment'
          AND (p.post_mime_type LIKE 'video/%' OR p.post_title LIKE '%logo%' OR pm.meta_value LIKE '%Logo%' OR pm.meta_value LIKE '%logo%')
        """
    )
    brand_assets: list[dict[str, Any]] = []
    for row in cur.fetchall():
        src = resolve_unscaled_original(row["rel_path"])
        if src is None:
            continue
        dest = ORIGINALS_BRAND_DIR / src.name
        if not dest.exists():
            shutil.copy2(src, dest)
        brand_assets.append(
            {
                "legacy_id": int(row["ID"]),
                "title": row["post_title"],
                "mime_type": row["post_mime_type"],
                "original_rel_path": str(dest.relative_to(PROJECT_ROOT)).replace("\\", "/"),
                "bytes": dest.stat().st_size,
            }
        )

    cur.close()
    conn.close()

    # Global note on missing size measurements
    problems.append(
        {
            "severity": "Info",
            "product_id": "ALL",
            "product_title": "All 89 Products",
            "category": "Size Chart",
            "detail": "Legacy database has no chest/length measurements. PDP Size Guide module stays OFF until measurements are entered.",
        }
    )

    output = {
        "source": "zapitees_legacy (Jun 23 2026 SQL dump)",
        "published_product_count": len(extracted_products),
        "variation_count": sum(len(p["variations"]) for p in extracted_products),
        "unique_media_count": sum(len(p["media"]) for p in extracted_products),
        "dedup_stats": dedup_stats,
        "brand_assets": brand_assets,
        "problems": problems,
        "products": extracted_products,
    }

    (EXPORT_DIR / "raw_extracted.json").write_text(json.dumps(output, indent=2, ensure_ascii=False), encoding="utf-8")
    (LOGS_DIR / "missing_files.log").write_text("\n".join(missing_files_log) or "No missing files.", encoding="utf-8")

    print(
        json.dumps(
            {
                "products": output["published_product_count"],
                "variations": output["variation_count"],
                "media_items": output["unique_media_count"],
                "brand_assets": len(brand_assets),
                "problems": len(problems),
                "dedup": dedup_stats,
                "missing_files": len(missing_files_log),
            },
            indent=2,
        )
    )


if __name__ == "__main__":
    main()
