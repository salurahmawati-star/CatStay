import io
import os
import logging
from pathlib import Path
from uuid import uuid4
from PIL import Image, UnidentifiedImageError
from fastapi import UploadFile
from fastapi.responses import FileResponse
from .security import fail

ROOT=Path(os.getenv("STORAGE_ROOT","storage")).resolve()
Image.MAX_IMAGE_PIXELS=25_000_000

def resolve_path(path):
    if not path:
        return None
    candidate=(ROOT/path).resolve()
    return candidate if candidate.is_relative_to(ROOT) else None

def delete_file(path):
    try:
        candidate=resolve_path(path)
        if candidate and candidate.is_file():
            candidate.unlink()
    except OSError:
        logging.warning("Gagal membersihkan file lama.")

def save_file(file:UploadFile,directory,max_mb=5,pdf=False):
    limit=max_mb*1024*1024
    content=file.file.read(limit+1)
    if not content or len(content)>limit:
        fail(422,f"Ukuran file maksimal {max_mb} MB.")
    if pdf and content.startswith(b"%PDF-"):
        ext="pdf"
    else:
        try:
            with Image.open(io.BytesIO(content)) as img:
                if img.format not in ("JPEG","PNG") or img.width*img.height>25_000_000:
                    fail(422,"Format atau resolusi gambar tidak valid.")
                ext="jpg" if img.format=="JPEG" else "png"
                img.verify()
            with Image.open(io.BytesIO(content)) as img:
                img.load()
        except (UnidentifiedImageError,OSError,ValueError,Image.DecompressionBombError):
            fail(422,"File harus berupa gambar JPG/PNG"+(" atau PDF." if pdf else "."))
    path=f"{directory}/{uuid4().hex}.{ext}"
    dest=resolve_path(path)
    dest.parent.mkdir(parents=True,exist_ok=True)
    dest.write_bytes(content)
    return path

def show_file(path):
    file=resolve_path(path)
    if not file or not file.is_file():
        fail(404,"File tidak ditemukan.")
    types={".jpg":"image/jpeg",".jpeg":"image/jpeg",".png":"image/png",".pdf":"application/pdf"}
    media=types.get(file.suffix.lower(),"application/octet-stream")
    return FileResponse(file,media_type=media,headers={"Cache-Control":"private, no-store","X-Content-Type-Options":"nosniff"},
                        filename=file.name,content_disposition_type="attachment" if media=="application/pdf" else "inline")
