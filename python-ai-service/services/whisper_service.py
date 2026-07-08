"""
whisper_service.py
Import lazy — Whisper se charge uniquement lors du premier appel.
FastAPI démarre même si Whisper n'est pas installé.
"""
import base64
import os
import tempfile

WHISPER_MODEL_SIZE = os.getenv("WHISPER_MODEL", "small")
SUPPORTED_LANGUAGES = {
    "fr", "en", "es", "de", "it", "pt",
    "ar", "zh", "ja", "ru", "nl", "ko",
}

_model = None


def get_model():
    global _model
    if _model is None:
        try:
            import whisper  # ← import lazy ici, pas au démarrage
            print(f"[Whisper] Chargement du modèle '{WHISPER_MODEL_SIZE}'…")
            _model = whisper.load_model(WHISPER_MODEL_SIZE)
            print("[Whisper] Modèle prêt.")
        except ImportError:
            raise RuntimeError(
                "Whisper n'est pas installé.\n"
                "Run: pip install openai-whisper"
            )
    return _model


def transcribe_audio(audio_b64: str, language: str = "fr") -> str:
    audio_bytes = base64.b64decode(audio_b64)
    lang_code   = language if language in SUPPORTED_LANGUAGES else None
    tmp_path    = None

    try:
        with tempfile.NamedTemporaryFile(suffix=".webm", delete=False) as tmp:
            tmp.write(audio_bytes)
            tmp_path = tmp.name

        model  = get_model()
        result = model.transcribe(tmp_path, language=lang_code, fp16=False)
        return result["text"].strip()

    except Exception as exc:
        raise RuntimeError(f"[Whisper] Transcription échouée : {exc}") from exc

    finally:
        if tmp_path and os.path.exists(tmp_path):
            os.unlink(tmp_path)


def transcribe_audio_api(audio_b64: str, language: str = "fr") -> str:
    """Fallback cloud — OpenAI Whisper API."""
    from openai import OpenAI

    api_key = os.getenv("OPENAI_API_KEY")
    if not api_key:
        raise EnvironmentError("OPENAI_API_KEY non définie.")

    client      = OpenAI(api_key=api_key)
    audio_bytes = base64.b64decode(audio_b64)
    lang_code   = language if language in SUPPORTED_LANGUAGES else None
    tmp_path    = None

    try:
        with tempfile.NamedTemporaryFile(suffix=".webm", delete=False) as tmp:
            tmp.write(audio_bytes)
            tmp_path = tmp.name

        with open(tmp_path, "rb") as f:
            result = client.audio.transcriptions.create(
                model="whisper-1", file=f, language=lang_code
            )
        return result.text.strip()

    finally:
        if tmp_path and os.path.exists(tmp_path):
            os.unlink(tmp_path)