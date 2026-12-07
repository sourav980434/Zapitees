r"""
Media Optimization, EXIF Stripping, Responsive AVIF+WebP Encoding, Video Compression,
and AI Background-Removed Hanging Rack Cutout Pipeline for Zapitees.
"""

from __future__ import annotations

import argparse
import base64
import io
import json
import subprocess
import sys
from concurrent.futures import ThreadPoolExecutor, as_completed
from pathlib import Path
from typing import Any

import numpy as np
from PIL import Image, ImageFilter, ImageOps

PROJECT_ROOT = Path(r"e:\PROJECT\Zapitees Web\zapitees-anti")
MIGRATION_DIR = PROJECT_ROOT / "migration"
EXPORT_DIR = MIGRATION_DIR / "export"
PUBLIC_MEDIA_DIR = PROJECT_ROOT / "public" / "media"
RAW_JSON_PATH = EXPORT_DIR / "raw_extracted.json"
FINAL_JSON_PATH = EXPORT_DIR / "products.json"

SCRATCH_PYLIBS = Path(r"C:\Users\RMDPL\.gemini\antigravity\brain\fef4dfa4-e2db-4b5d-b237-dfe3c30f3ebe\scratch\pylibs")
WIDTH_TIERS = [320, 640, 1080, 1600]
QUALITY = 80


def find_ffmpeg() -> str | None:
    if SCRATCH_PYLIBS.exists():
        sys.path.insert(0, str(SCRATCH_PYLIBS))
        try:
            import imageio_ffmpeg  # type: ignore

            return imageio_ffmpeg.get_ffmpeg_exe()
        except Exception:
            pass
    return None


def encode_blur_placeholder(img: Image.Image) -> str:
    tiny = img.convert("RGB")
    tiny.thumbnail((24, 36), Image.Resampling.LANCZOS)
    tiny = tiny.filter(ImageFilter.GaussianBlur(radius=1.2))
    buf = io.BytesIO()
    tiny.save(buf, format="WEBP", quality=55, method=4)
    return "data:image/webp;base64," + base64.b64encode(buf.getvalue()).decode("ascii")


def process_single_image(product: dict[str, Any], media: dict[str, Any]) -> tuple[str, int, dict[str, Any]]:
    orig_path = PROJECT_ROOT / media["original_rel_path"]
    out_dir = PUBLIC_MEDIA_DIR / "products" / product["media_slug"]
    out_dir.mkdir(parents=True, exist_ok=True)

    stem = f"{media['index']:02d}-main" if media["index"] == 1 else f"{media['index']:02d}"
    orig_bytes = orig_path.stat().st_size

    with Image.open(orig_path) as raw_img:
        oriented = ImageOps.exif_transpose(raw_img)
        has_alpha = oriented.mode in ("RGBA", "LA") or (oriented.mode == "P" and "transparency" in oriented.info)
        clean_img = oriented.convert("RGBA" if has_alpha else "RGB")
        orig_w, orig_h = clean_img.size

        blur_uri = encode_blur_placeholder(clean_img)
        variants_map: dict[str, dict[str, Any]] = {}
        total_out_bytes_webp = 0
        total_out_bytes_avif = 0

        for target_w in WIDTH_TIERS:
            webp_name = f"{stem}-{target_w}.webp"
            avif_name = f"{stem}-{target_w}.avif"
            webp_path = out_dir / webp_name
            avif_path = out_dir / avif_name

            if webp_path.exists() and webp_path.stat().st_size > 0 and avif_path.exists() and avif_path.stat().st_size > 0:
                with Image.open(webp_path) as existing_w:
                    rw, rh = existing_w.size
            else:
                if orig_w <= target_w:
                    resized = clean_img.copy()
                else:
                    target_h = max(1, int(round(orig_h * (target_w / orig_w))))
                    resized = clean_img.resize((target_w, target_h), Image.Resampling.LANCZOS)

                rw, rh = resized.size
                if not (webp_path.exists() and webp_path.stat().st_size > 0):
                    resized.save(webp_path, format="WEBP", quality=QUALITY, method=4)
                if not (avif_path.exists() and avif_path.stat().st_size > 0):
                    resized.save(avif_path, format="AVIF", quality=QUALITY, speed=8)

            wb = webp_path.stat().st_size
            ab = avif_path.stat().st_size
            total_out_bytes_webp += wb
            total_out_bytes_avif += ab

            variants_map[str(target_w)] = {
                "width": rw,
                "height": rh,
                "webp": str(webp_path.relative_to(PROJECT_ROOT / "public")).replace("\\", "/"),
                "avif": str(avif_path.relative_to(PROJECT_ROOT / "public")).replace("\\", "/"),
                "webp_bytes": wb,
                "avif_bytes": ab,
            }

        # Tiny admin/Excel preview PNG cache inside migration/export/_thumbs (not uploaded to hosting)
        thumb_dir = EXPORT_DIR / "_thumbs"
        thumb_dir.mkdir(parents=True, exist_ok=True)
        thumb_path = thumb_dir / f"{product['legacy_id']}.png"
        if media["index"] == 1 and not thumb_path.exists():
            thumb = clean_img.convert("RGB")
            thumb.thumbnail((110, 110), Image.Resampling.LANCZOS)
            thumb.save(thumb_path, format="PNG", optimize=True)

    result = {
        **media,
        "width": orig_w,
        "height": orig_h,
        "blur_data_uri": blur_uri,
        "responsive": variants_map,
        "primary_webp_640": variants_map["640"]["webp"],
        "primary_avif_640": variants_map["640"]["avif"],
        "primary_webp_1080": variants_map["1080"]["webp"],
        "primary_avif_1080": variants_map["1080"]["avif"],
        "stats": {
            "original_bytes": orig_bytes,
            "webp_640_bytes": variants_map["640"]["webp_bytes"],
            "avif_640_bytes": variants_map["640"]["avif_bytes"],
            "all_webp_bytes": total_out_bytes_webp,
            "all_avif_bytes": total_out_bytes_avif,
        },
    }
    return product["media_slug"], media["index"], result


MODEL_ONLY_PRODUCT_IDS = {3542, 4650, 4659, 4670, 4678, 4686}
SLOT4_HANGING_PRODUCT_IDS = {3957, 3967, 3982, 3991, 4007, 4030, 4113, 4329}


def clean_hanger_gap(orig: Image.Image, cutout: Image.Image) -> Image.Image:
    """Clear uniform backdrop trapped inside wooden hanger openings when studio backdrop is solid."""
    arr_orig = np.array(orig, dtype=np.int16)
    h, w, _ = arr_orig.shape
    y0, y1 = int(h * 0.06), int(h * 0.14)
    samples = np.concatenate([arr_orig[y0:y1, :28].reshape(-1, 3), arr_orig[y0:y1, -28:].reshape(-1, 3)], axis=0)
    if samples.std(axis=0).max() >= 18:
        return cutout

    bg_med = np.median(samples, axis=0)
    carr = np.array(cutout)
    ch, cw, _ = carr.shape
    y_limit = int(ch * 0.38)
    x_left, x_right = int(cw * 0.26), int(cw * 0.74)
    region = carr[:y_limit, x_left:x_right, :3].astype(np.float32)
    dist = np.linalg.norm(region - bg_med, axis=2)
    carr[:y_limit, x_left:x_right, 3] = np.where(dist < 42, 0, carr[:y_limit, x_left:x_right, 3])
    return Image.fromarray(carr)


def generate_rack_cutouts(products: list[dict[str, Any]], problems: list[dict[str, Any]]) -> dict[str, Any]:
    """Generate transparent AI cutouts using each product's dedicated hanging/flat gallery shot."""
    from rembg import new_session, remove  # type: ignore

    print("Loading rembg u2net session...", flush=True)
    session = new_session("u2net")
    ready_count = 0
    review_count = 0

    for idx, prod in enumerate(products, start=1):
        if idx % 10 == 0 or idx == 1:
            print(f"[cutouts] {idx}/{len(products)} ...", flush=True)

        pid = int(prod["legacy_id"])
        media_list = prod.get("media", [])
        if not media_list:
            prod["rack_cutout"] = None
            prod["rack_cutout_status"] = "Missing Source Image"
            continue

        if pid in MODEL_ONLY_PRODUCT_IDS:
            prod["rack_cutout"] = None
            prod["rack_cutout_status"] = "Needs Manual Rack Image (Model-Only Photos)"
            review_count += 1
            problems.append(
                {
                    "severity": "Medium",
                    "product_id": pid,
                    "product_title": prod["title"],
                    "category": "Rack Cutout",
                    "detail": "All legacy gallery photos show models wearing this tee. Upload a flat/hanging Rack Image or artwork mockup in Admin.",
                }
            )
            continue

        if pid in SLOT4_HANGING_PRODUCT_IDS and len(media_list) >= 4:
            target_media = media_list[3]
        elif len(media_list) >= 2:
            target_media = media_list[1]
        else:
            target_media = media_list[0]

        src_path = PROJECT_ROOT / target_media["original_rel_path"]
        out_dir = PUBLIC_MEDIA_DIR / "products" / prod["media_slug"]
        out_dir.mkdir(parents=True, exist_ok=True)
        cut_webp = out_dir / "rack-cutout-640.webp"
        cut_avif = out_dir / "rack-cutout-640.avif"

        with Image.open(src_path) as raw_img:
            oriented = ImageOps.exif_transpose(raw_img).convert("RGB")
            inference_img = oriented.copy()
            inference_img.thumbnail((800, 1080), Image.Resampling.LANCZOS)
            cutout = remove(inference_img, session=session).convert("RGBA")
            cutout = clean_hanger_gap(inference_img, cutout)

        alpha = np.array(cutout.split()[-1])
        non_empty = np.where(alpha > 24)
        if len(non_empty[0]) == 0 or len(non_empty[1]) == 0:
            prod["rack_cutout"] = None
            prod["rack_cutout_status"] = "Cutout Failed (Empty Alpha)"
            review_count += 1
            problems.append(
                {
                    "severity": "Medium",
                    "product_id": pid,
                    "product_title": prod["title"],
                    "category": "Rack Cutout",
                    "detail": "Auto background removal returned empty foreground; upload clean Rack Image manually.",
                }
            )
            continue

        top, bottom = int(non_empty[0].min()), int(non_empty[0].max())
        left, right = int(non_empty[1].min()), int(non_empty[1].max())
        cropped = cutout.crop((left, top, right + 1, bottom + 1))

        target_w = min(640, cropped.width)
        target_h = max(1, int(round(cropped.height * (target_w / cropped.width))))
        final_cut = cropped.resize((target_w, target_h), Image.Resampling.LANCZOS)

        final_cut.save(cut_webp, format="WEBP", quality=85, method=4)
        final_cut.save(cut_avif, format="AVIF", quality=82, speed=8)

        fg_ratio = float((alpha > 128).sum()) / float(alpha.size)
        status = f"Auto Cutout Ready (Slot {target_media['index']})"
        ready_count += 1

        prod["rack_cutout"] = {
            "webp": str(cut_webp.relative_to(PROJECT_ROOT / "public")).replace("\\", "/"),
            "avif": str(cut_avif.relative_to(PROJECT_ROOT / "public")).replace("\\", "/"),
            "source_slot": target_media["index"],
            "width": final_cut.width,
            "height": final_cut.height,
            "fg_ratio": round(fg_ratio, 3),
        }
        prod["rack_cutout_status"] = status

    return {"auto_ready": ready_count, "needs_review": review_count}


def process_brand_and_videos(brand_assets: list[dict[str, Any]]) -> list[dict[str, Any]]:
    brand_dir = PUBLIC_MEDIA_DIR / "brand"
    video_dir = PUBLIC_MEDIA_DIR / "videos"
    brand_dir.mkdir(parents=True, exist_ok=True)
    video_dir.mkdir(parents=True, exist_ok=True)
    ffmpeg_exe = find_ffmpeg()

    processed: list[dict[str, Any]] = []
    for asset in brand_assets:
        src = PROJECT_ROOT / asset["original_rel_path"]
        if not src.exists():
            continue

        mime = asset.get("mime_type", "")
        slug_name = Path(src.name).stem.lower().replace(" ", "-")
        if mime.startswith("image/"):
            with Image.open(src) as img:
                clean = ImageOps.exif_transpose(img).convert("RGBA")
                out_webp = brand_dir / f"{slug_name}.webp"
                out_png = brand_dir / f"{slug_name}.png"
                clean.save(out_webp, format="WEBP", quality=90, method=4)
                clean.save(out_png, format="PNG", optimize=True)
                processed.append(
                    {
                        **asset,
                        "webp": str(out_webp.relative_to(PROJECT_ROOT / "public")).replace("\\", "/"),
                        "png": str(out_png.relative_to(PROJECT_ROOT / "public")).replace("\\", "/"),
                    }
                )
        elif mime.startswith("video/") and ffmpeg_exe:
            out_mp4 = video_dir / f"{slug_name}.mp4"
            out_webm = video_dir / f"{slug_name}.webm"
            poster_webp = video_dir / f"{slug_name}-poster.webp"

            # Compressed web H.264 MP4 + faststart
            subprocess.run(
                [
                    ffmpeg_exe,
                    "-y",
                    "-i",
                    str(src),
                    "-vf",
                    "scale='min(1080,iw)':-2",
                    "-c:v",
                    "libx264",
                    "-preset",
                    "fast",
                    "-crf",
                    "26",
                    "-movflags",
                    "+faststart",
                    "-c:a",
                    "aac",
                    "-b:a",
                    "96k",
                    str(out_mp4),
                ],
                stdout=subprocess.DEVNULL,
                stderr=subprocess.DEVNULL,
                check=False,
            )

            # Fast web VP9 WebM
            subprocess.run(
                [
                    ffmpeg_exe,
                    "-y",
                    "-i",
                    str(src),
                    "-vf",
                    "scale='min(1080,iw)':-2",
                    "-c:v",
                    "libvpx-vp9",
                    "-crf",
                    "34",
                    "-b:v",
                    "0",
                    "-deadline",
                    "realtime",
                    "-cpu-used",
                    "4",
                    "-c:a",
                    "libopus",
                    "-b:a",
                    "64k",
                    str(out_webm),
                ],
                stdout=subprocess.DEVNULL,
                stderr=subprocess.DEVNULL,
                check=False,
            )

            # Poster frame at 0.8s -> WebP
            tmp_poster = video_dir / f"{slug_name}-poster.png"
            subprocess.run(
                [ffmpeg_exe, "-y", "-ss", "0.8", "-i", str(src), "-frames:v", "1", str(tmp_poster)],
                stdout=subprocess.DEVNULL,
                stderr=subprocess.DEVNULL,
                check=False,
            )
            if tmp_poster.exists():
                with Image.open(tmp_poster) as pimg:
                    pimg.convert("RGB").save(poster_webp, format="WEBP", quality=80)
                tmp_poster.unlink(missing_ok=True)

            processed.append(
                {
                    **asset,
                    "mp4": str(out_mp4.relative_to(PROJECT_ROOT / "public")).replace("\\", "/") if out_mp4.exists() else None,
                    "webm": str(out_webm.relative_to(PROJECT_ROOT / "public")).replace("\\", "/") if out_webm.exists() else None,
                    "poster_webp": str(poster_webp.relative_to(PROJECT_ROOT / "public")).replace("\\", "/") if poster_webp.exists() else None,
                    "mp4_bytes": out_mp4.stat().st_size if out_mp4.exists() else 0,
                    "webm_bytes": out_webm.stat().st_size if out_webm.exists() else 0,
                }
            )

    return processed


def run_images_stage(data: dict[str, Any]) -> None:
    products: list[dict[str, Any]] = data["products"]
    media_lookup: dict[tuple[str, int], dict[str, Any]] = {}
    tasks = []
    with ThreadPoolExecutor(max_workers=6) as pool:
        for prod in products:
            for m in prod.get("media", []):
                tasks.append(pool.submit(process_single_image, prod, m))
        done = 0
        total = len(tasks)
        for fut in as_completed(tasks):
            mslug, idx, encoded = fut.result()
            media_lookup[(mslug, idx)] = encoded
            done += 1
            if done % 25 == 0 or done == total:
                print(f"[images] {done}/{total} done", flush=True)

    total_orig_bytes = 0
    total_webp_640 = 0
    total_avif_640 = 0
    for prod in products:
        new_media = []
        for m in prod.get("media", []):
            enc = media_lookup[(prod["media_slug"], m["index"])]
            new_media.append(enc)
            total_orig_bytes += enc["stats"]["original_bytes"]
            total_webp_640 += enc["stats"]["webp_640_bytes"]
            total_avif_640 += enc["stats"]["avif_640_bytes"]
        prod["media"] = new_media

    data.setdefault("media_summary", {}).update(
        {
            "total_images": sum(len(p["media"]) for p in products),
            "total_original_mb": round(total_orig_bytes / (1024 * 1024), 2),
            "total_webp_640_mb": round(total_webp_640 / (1024 * 1024), 2),
            "total_avif_640_mb": round(total_avif_640 / (1024 * 1024), 2),
            "webp_640_savings_pct": round((1 - (total_webp_640 / max(1, total_orig_bytes))) * 100, 1),
            "avif_640_savings_pct": round((1 - (total_avif_640 / max(1, total_orig_bytes))) * 100, 1),
        }
    )


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--stage", choices=["images", "cutouts", "videos", "all"], default="all")
    args = parser.parse_args()

    source_path = FINAL_JSON_PATH if (args.stage != "images" and FINAL_JSON_PATH.exists()) else RAW_JSON_PATH
    data = json.loads(source_path.read_text(encoding="utf-8"))

    if args.stage in ("images", "all"):
        run_images_stage(data)

    if args.stage in ("cutouts", "all"):
        # Avoid duplicating cutout problem entries if re-run
        data["problems"] = [p for p in data["problems"] if p.get("category") != "Rack Cutout"]
        cutout_stats = generate_rack_cutouts(data["products"], data["problems"])
        data.setdefault("media_summary", {})["cutouts"] = cutout_stats

    if args.stage in ("videos", "all"):
        data["brand_assets"] = process_brand_and_videos(data.get("brand_assets", []))

    FINAL_JSON_PATH.write_text(json.dumps(data, indent=2, ensure_ascii=False), encoding="utf-8")
    print(json.dumps({"stage": args.stage, **data.get("media_summary", {})}, indent=2), flush=True)


if __name__ == "__main__":
    main()
