from dotenv import load_dotenv
load_dotenv()

import os

from fastapi import FastAPI, HTTPException
from pydantic import BaseModel

from services.gemini_service import generate_reply
from services.whisper_service import transcribe_audio
from services.tts_service import synthesize_speech

# ── Read environment ────────────────────────────────────────────────────────
GEMINI_MODEL = os.getenv("GEMINI_MODEL", "gemini-2.0-flash")

app = FastAPI(title="PolyglotteAI Microservice", version="1.0.0")


# ── Request schemas ─────────────────────────────────────────────────────────

class ChatRequest(BaseModel):
    message:  str
    history:  list[dict]        # [{"role": "user"|"assistant", "content": "..."}]
    language: str = "fr"
    level:    str = "B1"
    mode:     str = "conversation"  # cours | correction | exercice | conversation | culture


class TranscribeRequest(BaseModel):
    audio_b64: str
    language:  str = "fr"


class TTSRequest(BaseModel):
    text:     str
    language: str = "fr"
    engine:   str = "gtts"      # gtts | elevenlabs | coqui


# ── Routes ──────────────────────────────────────────────────────────────────

@app.get("/health")
async def health():
    return {
        "status":   "ok",
        "provider": "gemini",
        "model":    GEMINI_MODEL,
    }


@app.post("/chat")
async def chat(req: ChatRequest):
    try:
        reply = generate_reply(
            message=req.message,
            history=req.history,
            language=req.language,
            level=req.level,
            mode=req.mode,
        )
        return {"reply": reply}
    except Exception as exc:
        raise HTTPException(status_code=500, detail=str(exc))


@app.post("/transcribe")
async def transcribe(req: TranscribeRequest):
    try:
        text = transcribe_audio(req.audio_b64, req.language)
        return {"text": text}
    except Exception as exc:
        raise HTTPException(status_code=500, detail=str(exc))


@app.post("/tts")
async def tts(req: TTSRequest):
    try:
        audio_b64 = synthesize_speech(req.text, req.language, req.engine)
        return {"audio_b64": audio_b64}
    except Exception as exc:
        raise HTTPException(status_code=500, detail=str(exc))
