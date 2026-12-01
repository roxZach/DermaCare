"""
DermaCare AI Engine (FastAPI).

Run:  uvicorn app.main:app --host 127.0.0.1 --port 8001
Docs: http://127.0.0.1:8001/docs

Endpoints used by the Laravel application:
  GET  /health            status of the model and chatbot
  POST /quality           image quality check only
  POST /analyze           quality check + preprocessing + classification + risk level
  POST /gradcam           Grad-CAM explanation heatmap (base64 PNG)
  POST /model/upload      upload a trained .pt file
  POST /model/reload      load a model file
  POST /chatbot/rebuild   (re)build the FAQ index
  POST /chatbot/ask       answer a question
"""
import hmac
import urllib.request
from pathlib import Path

from fastapi import FastAPI, File, HTTPException, Request, UploadFile
from fastapi.responses import JSONResponse
from pydantic import BaseModel

from . import config
from .chatbot import FaqChatbot
from .model import DEVICE, LesionClassifier, read_image, to_bgr
from .quality import check_quality

app = FastAPI(title="DermaCare AI Engine", version="1.0")
classifier = LesionClassifier()
chatbot = FaqChatbot(engine=config.CHATBOT_ENGINE)

MAX_IMAGE_BYTES = 15 * 1024 * 1024
OPEN_PATHS = {"/", "/health"}


@app.middleware("http")
async def require_api_key(request: Request, call_next):
    """When DC_API_KEY is set (public cloud deployment), only callers with the key may use the engine."""
    if config.API_KEY and request.url.path not in OPEN_PATHS:
        sent = request.headers.get("x-api-key", "")
        if not hmac.compare_digest(sent, config.API_KEY):
            return JSONResponse({"detail": "Invalid or missing API key."}, status_code=401)
    return await call_next(request)


def _download_model_if_needed():
    """Fetch the trained model from DC_MODEL_URL when the models folder has no .pt file."""
    if not config.MODEL_URL or any(config.MODELS_DIR.glob("*.pt")) or any(config.MODELS_DIR.glob("*.pth")):
        return
    name = Path(config.MODEL_URL.split("?")[0]).name or "model.pt"
    if not name.endswith((".pt", ".pth")):
        name = "downloaded_model.pt"
    target = config.MODELS_DIR / name
    print(f"[AI Engine] Downloading model from DC_MODEL_URL to {target} ...")
    req = urllib.request.Request(config.MODEL_URL)
    if config.MODEL_URL_TOKEN:
        req.add_header("Authorization", f"Bearer {config.MODEL_URL_TOKEN}")
    tmp = target.with_suffix(".part")
    with urllib.request.urlopen(req, timeout=600) as r, open(tmp, "wb") as f:
        while chunk := r.read(1 << 20):
            f.write(chunk)
    tmp.replace(target)
    print(f"[AI Engine] Model downloaded ({target.stat().st_size // (1 << 20)} MB)")


@app.get("/")
def root():
    return {"service": "DermaCare AI Engine", "docs": "/docs", "health": "/health"}


@app.on_event("startup")
def startup():
    try:
        _download_model_if_needed()
    except Exception as e:
        print(f"[AI Engine] Could not download the model from DC_MODEL_URL: {e}")
    try:
        info = classifier.load(config.MODEL_FILE)
        print(f"[AI Engine] Loaded model {info['file']} ({info['architecture']}) on {DEVICE}")
    except FileNotFoundError:
        print("[AI Engine] No trained model found in models/. Lesion analysis is disabled until you add one.")
    except Exception as e:  # corrupt or incompatible file
        print(f"[AI Engine] Could not load model: {e}")
    if chatbot.load_saved():
        print(f"[AI Engine] Chatbot index loaded: {chatbot.info()}")


async def _read(file: UploadFile):
    data = await file.read()
    if len(data) > MAX_IMAGE_BYTES:
        raise HTTPException(413, "Image is too large.")
    try:
        return read_image(data)
    except Exception:
        raise HTTPException(400, "The file is not a valid image.")


def _require_model():
    if not classifier.loaded:
        raise HTTPException(503, "No trained model is loaded in the AI Engine. Train a model (ai-service/training) "
                                 "and upload/activate it from Admin > AI model versions.")


@app.get("/health")
def health():
    return {"status": "ok", "device": str(DEVICE), "model": classifier.info(), "chatbot": chatbot.info()}


@app.post("/quality")
async def quality(file: UploadFile = File(...)):
    img = await _read(file)
    return {"quality": check_quality(to_bgr(img))}


@app.post("/analyze")
async def analyze(file: UploadFile = File(...)):
    img = await _read(file)
    q = check_quality(to_bgr(img))
    if not q["ok"]:
        # Alternative flow 4a: image rejected, nothing is classified
        return {"quality": q, "predicted_class": None}
    _require_model()
    return {"quality": q, **classifier.predict(img)}


@app.post("/gradcam")
async def gradcam(file: UploadFile = File(...)):
    _require_model()
    img = await _read(file)
    return classifier.gradcam(img)


@app.post("/model/upload")
async def model_upload(file: UploadFile = File(...)):
    name = Path(file.filename or "model.pt").name
    if not name.endswith((".pt", ".pth")):
        raise HTTPException(400, "Only .pt / .pth files are accepted.")
    (config.MODELS_DIR / name).write_bytes(await file.read())
    return {"saved": name}


class ReloadRequest(BaseModel):
    file_name: str


@app.post("/model/reload")
def model_reload(req: ReloadRequest):
    try:
        return {"model": classifier.load(req.file_name)}
    except FileNotFoundError:
        raise HTTPException(404, f"Model file {req.file_name} was not found in the AI Engine's models folder.")
    except Exception as e:
        raise HTTPException(400, f"Could not load the model: {e}")


class Faq(BaseModel):
    id: int | None = None
    question: str
    answer: str
    paraphrases: list[str] = []


class RebuildRequest(BaseModel):
    faqs: list[Faq]


@app.post("/chatbot/rebuild")
def chatbot_rebuild(req: RebuildRequest):
    return chatbot.build([f.model_dump() for f in req.faqs])


class AskRequest(BaseModel):
    question: str


@app.post("/chatbot/ask")
def chatbot_ask(req: AskRequest):
    try:
        return chatbot.ask(req.question)
    except LookupError:
        raise HTTPException(409, "index_empty")
