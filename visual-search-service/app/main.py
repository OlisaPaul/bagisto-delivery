from io import BytesIO

import torch
from fastapi import FastAPI, File, HTTPException, UploadFile
from PIL import Image
from transformers import CLIPModel, CLIPProcessor


app = FastAPI(title="Bagisto Visual Search")

MODEL_NAME = "openai/clip-vit-base-patch32"
processor = CLIPProcessor.from_pretrained(MODEL_NAME)
model = CLIPModel.from_pretrained(MODEL_NAME)
model.eval()


@app.get("/health")
async def health():
    return {"status": "ok"}


@app.post("/embed")
async def embed(image: UploadFile = File(...)):
    if not image.content_type or not image.content_type.startswith("image/"):
        raise HTTPException(status_code=422, detail="Only image uploads are supported.")

    image_bytes = await image.read()

    if not image_bytes:
        raise HTTPException(status_code=422, detail="Empty image upload.")

    try:
        pil_image = Image.open(BytesIO(image_bytes)).convert("RGB")
    except Exception as exc:
        raise HTTPException(status_code=422, detail="Invalid image file.") from exc

    crops = build_image_variants(pil_image)
    embeddings = {
        name: embed_variant(crop)
        for name, crop in crops.items()
    }

    return {"embeddings": embeddings}


def embed_variant(image: Image.Image) -> list[float]:
    inputs = processor(images=image, return_tensors="pt")

    with torch.no_grad():
        image_features = model.get_image_features(**inputs)
        normalized = image_features / image_features.norm(p=2, dim=-1, keepdim=True)

    return normalized[0].cpu().tolist()


def build_image_variants(image: Image.Image) -> dict[str, Image.Image]:
    width, height = image.size

    return {
        "full": image,
        "hair_center": crop_region(image, 0.15, 0.05, 0.70, 0.70),
        "hair_left": crop_region(image, 0.00, 0.05, 0.60, 0.70),
        "hair_right": crop_region(image, 0.40, 0.05, 0.60, 0.70),
    }


def crop_region(image: Image.Image, left_ratio: float, top_ratio: float, width_ratio: float, height_ratio: float) -> Image.Image:
    width, height = image.size

    left = int(width * left_ratio)
    top = int(height * top_ratio)
    crop_width = max(int(width * width_ratio), 1)
    crop_height = max(int(height * height_ratio), 1)
    right = min(left + crop_width, width)
    bottom = min(top + crop_height, height)

    if right <= left or bottom <= top:
        return image

    return image.crop((left, top, right, bottom))
