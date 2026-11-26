import hashlib
import hmac
import io
import os
import secrets
import uuid
from datetime import datetime, timezone
from pathlib import Path

from fastapi import Depends, FastAPI, File, Header, HTTPException, UploadFile
from PIL import Image, ImageOps
from reportlab.lib.pagesizes import A4
from reportlab.pdfgen import canvas
from sqlalchemy import create_engine, text

from .config import settings


app = FastAPI(
    title="Paz y Salvos - Servicio de evidencias",
    version="1.0.0",
)

engine = create_engine(settings.database_url, pool_pre_ping=True)
storage_root = Path(settings.storage_root)
storage_root.mkdir(parents=True, exist_ok=True)


def require_service_token(authorization: str = Header(..., alias="Authorization")):
    scheme, _, token = authorization.partition(" ")
    if scheme.lower() != "bearer" or not hmac.compare_digest(
        token, settings.service_token
    ):
        raise HTTPException(status_code=401, detail="Token de servicio invalido")


@app.get("/health")
def health():
    return {"status": "ok"}


@app.post("/evidence/{paz_y_salvo_id}", dependencies=[Depends(require_service_token)])
async def upload_evidence(
    paz_y_salvo_id: int,
    uploaded_by: int,
    file: UploadFile = File(...),
):
    if file.content_type not in {"image/jpeg", "image/png", "image/webp"}:
        raise HTTPException(status_code=400, detail="Formato de imagen no permitido")

    body = await file.read()
    if len(body) > 20 * 1024 * 1024:
        raise HTTPException(status_code=413, detail="La imagen supera 20 MB")

    try:
        image = Image.open(io.BytesIO(body))
        image = ImageOps.exif_transpose(image)
        image.thumbnail((1600, 1600), Image.Resampling.LANCZOS)
        if image.mode not in {"RGB", "L"}:
            image = image.convert("RGB")

        output = io.BytesIO()
        image.save(output, format="JPEG", quality=82, optimize=True)
    except Exception as exc:
        raise HTTPException(status_code=400, detail="La imagen esta dañada") from exc

    optimized = output.getvalue()
    digest = hashlib.sha256(optimized).hexdigest()
    relative_key = f"evidence/{paz_y_salvo_id}/{uuid.uuid4().hex}.jpg"
    target = storage_root / relative_key
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_bytes(optimized)

    with engine.begin() as connection:
        exists = connection.execute(
            text("SELECT 1 FROM paz_y_salvos WHERE id = :id"),
            {"id": paz_y_salvo_id},
        ).first()
        if not exists:
            target.unlink(missing_ok=True)
            raise HTTPException(status_code=404, detail="Paz y salvo no encontrado")

        connection.execute(
            text("""
                INSERT INTO evidencias_fotograficas
                    (paz_y_salvo_id, subido_por_id, storage_key,
                     nombre_original, mime_type, tamano_bytes, sha256)
                VALUES
                    (:paz, :user, :key, :name, 'image/jpeg', :size, :sha)
            """),
            {
                "paz": paz_y_salvo_id,
                "user": uploaded_by,
                "key": relative_key,
                "name": file.filename,
                "size": len(optimized),
                "sha": digest,
            },
        )

    return {
        "storage_key": relative_key,
        "sha256": digest,
        "tamano_bytes": len(optimized),
    }


@app.post("/signature/{paz_y_salvo_id}", dependencies=[Depends(require_service_token)])
async def upload_signature(
    paz_y_salvo_id: int,
    file: UploadFile = File(...),
):
    if file.content_type not in {"image/jpeg", "image/png", "image/webp"}:
        raise HTTPException(status_code=400, detail="Formato de firma no permitido")

    body = await file.read()
    if len(body) > 5 * 1024 * 1024:
        raise HTTPException(status_code=413, detail="La firma supera 5 MB")

    digest = hashlib.sha256(body).hexdigest()
    relative_key = f"signatures/{paz_y_salvo_id}/{uuid.uuid4().hex}.png"
    target = storage_root / relative_key
    target.parent.mkdir(parents=True, exist_ok=True)

    try:
        image = Image.open(io.BytesIO(body))
        image = ImageOps.exif_transpose(image)
        if image.mode not in {"RGBA", "RGB"}:
            image = image.convert("RGBA")
        image.save(target, format="PNG", optimize=True)
    except Exception as exc:
        raise HTTPException(status_code=400, detail="La firma esta dañada") from exc

    digest = hashlib.sha256(target.read_bytes()).hexdigest()
    return {"storage_key": relative_key, "sha256": digest}


@app.post("/pdf/{paz_y_salvo_id}", dependencies=[Depends(require_service_token)])
def generate_pdf(paz_y_salvo_id: int):
    with engine.connect() as connection:
        row = connection.execute(
            text("""
                SELECT p.*, c.nombre_completo, c.numero_documento,
                       c.cargo, s.nombre AS sede
                FROM paz_y_salvos p
                JOIN colaboradores c ON c.id = p.colaborador_id
                JOIN sedes s ON s.id = p.sede_id
                WHERE p.id = :id
            """),
            {"id": paz_y_salvo_id},
        ).mappings().first()

        evidence_rows = connection.execute(
            text("""
                SELECT storage_key
                FROM evidencias_fotograficas
                WHERE paz_y_salvo_id = :id
                ORDER BY id
            """),
            {"id": paz_y_salvo_id},
        ).fetchall()

    if not row:
        raise HTTPException(status_code=404, detail="Paz y salvo no encontrado")

    relative_key = f"pdf/paz-y-salvo-{paz_y_salvo_id}.pdf"
    target = storage_root / relative_key
    target.parent.mkdir(parents=True, exist_ok=True)

    pdf_buffer = io.BytesIO()
    pdf = canvas.Canvas(pdf_buffer, pagesize=A4)
    width, height = A4

    pdf.setTitle(f"Paz y salvo {paz_y_salvo_id}")
    pdf.setFont("Helvetica-Bold", 16)
    pdf.drawString(40, height - 50, "CONSTANCIA DE PAZ Y SALVO")
    pdf.setFont("Helvetica", 11)

    lines = [
        f"Sede: {row['sede']}",
        f"Colaborador: {row['nombre_completo']}",
        f"Identificacion: {row['numero_documento']}",
        f"Cargo: {row['cargo'] or 'No informado'}",
        f"Marca: {row['marca'] or 'No informado'}",
        f"Modelo: {row['modelo'] or 'No informado'}",
        f"Serial: {row['serial'] or 'No informado'}",
        f"Estado fisico: {row['estado_fisico'] or 'No informado'}",
        f"Descripcion: {row['descripcion_equipo'] or 'No informado'}",
        f"Estado: {row['estado']}",
    ]

    y = height - 90
    for line in lines:
        pdf.drawString(40, y, line[:105])
        y -= 22

    signature_key = row["firma_storage_key"]
    if signature_key:
        signature_path = storage_root / signature_key
        if signature_path.exists():
            pdf.drawImage(
                str(signature_path),
                40,
                y - 90,
                width=220,
                height=80,
                preserveAspectRatio=True,
                mask="auto",
            )
            y -= 110

    pdf.setFont("Helvetica", 9)
    pdf.drawString(
        40,
        y,
        f"Generado el {datetime.now(timezone.utc).isoformat()}",
    )

    for evidence in evidence_rows:
        evidence_path = storage_root / evidence.storage_key
        if evidence_path.exists():
            pdf.showPage()
            pdf.setFont("Helvetica-Bold", 12)
            pdf.drawString(40, height - 50, "EVIDENCIA FOTOGRAFICA")
            pdf.drawImage(
                str(evidence_path),
                40,
                120,
                width=width - 80,
                height=height - 180,
                preserveAspectRatio=True,
                anchor="c",
            )

    pdf.save()
    pdf_bytes = pdf_buffer.getvalue()
    target.write_bytes(pdf_bytes)
    digest = hashlib.sha256(pdf_bytes).hexdigest()

    with engine.begin() as connection:
        connection.execute(
            text("""
                UPDATE paz_y_salvos
                SET pdf_storage_key = :key,
                    pdf_sha256 = :sha,
                    pdf_generado_en = now()
                WHERE id = :id
            """),
            {"key": relative_key, "sha": digest, "id": paz_y_salvo_id},
        )

    return {"storage_key": relative_key, "sha256": digest}
