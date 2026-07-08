"""
tts_service.py
Text-to-Speech dispatcher supporting three engines:
  - gTTS       : free, Google-powered, requires internet
  - ElevenLabs : freemium, HD natural voices, requires API key
  - Coqui TTS  : 100% local, open-source, no internet needed
"""
import base64
import io
import os
import tempfile


# ── Language maps ─────────────────────────────────────────────────────────────

# gTTS language codes (BCP-47)
GTTS_LANG_MAP: dict[str, str] = {
    "fr": "fr",     "en": "en",     "es": "es",
    "de": "de",     "it": "it",     "pt": "pt",
    "ar": "ar",     "zh": "zh-TW",  "ja": "ja",
    "ru": "ru",     "nl": "nl",     "ko": "ko",
}

# ElevenLabs voice IDs (update with your own voice IDs if needed)
ELEVENLABS_VOICES: dict[str, str] = {
    "fr": "ThT5KcBeYPX3keUQqHPh",   # French female
    "en": "21m00Tcm4TlvDq8ikWAM",   # English — Rachel
    "es": "AZnzlk1XvdvUeBnXmlld",   # Spanish — Domi
    "de": "GBv7mTt0atIp3Br8iCZE",   # German  — Thomas
    "it": "LcfcDJNUP1GQjkzn1xUU",   # Italian — Emily
    "pt": "pNInz6obpgDQGcFmaJgB",   # Portuguese — Adam
}
ELEVENLABS_DEFAULT_VOICE = ELEVENLABS_VOICES["en"]

# Coqui TTS model names per language
COQUI_MODELS: dict[str, str] = {
    "fr": "tts_models/fr/mai/tacotron2-DDC",
    "en": "tts_models/en/ljspeech/tacotron2-DDC",
    "de": "tts_models/de/thorsten/tacotron2-DDC",
    "es": "tts_models/es/mai/tacotron2-DDC",
}
COQUI_DEFAULT_MODEL = COQUI_MODELS["en"]


# ── Dispatcher ────────────────────────────────────────────────────────────────

def synthesize_speech(text: str, language: str, engine: str = "gtts") -> str:
    """
    Convert text to speech and return a base64-encoded MP3 string.
    engine: 'gtts' | 'elevenlabs' | 'coqui'
    """
    engine = engine.lower().strip()

    if engine == "elevenlabs":
        return _tts_elevenlabs(text, language)
    elif engine == "coqui":
        return _tts_coqui(text, language)
    else:
        return _tts_gtts(text, language)


# ── gTTS ──────────────────────────────────────────────────────────────────────

def _tts_gtts(text: str, language: str) -> str:
    from gtts import gTTS

    lang = GTTS_LANG_MAP.get(language, "fr")
    tts  = gTTS(text=text, lang=lang, slow=False)

    buf = io.BytesIO()
    tts.write_to_fp(buf)
    return base64.b64encode(buf.getvalue()).decode("utf-8")


# ── ElevenLabs ────────────────────────────────────────────────────────────────

def _tts_elevenlabs(text: str, language: str) -> str:
    from elevenlabs.client import ElevenLabs

    api_key = os.getenv("ELEVENLABS_API_KEY")
    if not api_key:
        raise EnvironmentError(
            "ELEVENLABS_API_KEY is not set. "
            "Falling back to gTTS is recommended."
        )

    client   = ElevenLabs(api_key=api_key)
    voice_id = ELEVENLABS_VOICES.get(language, ELEVENLABS_DEFAULT_VOICE)

    audio_generator = client.generate(
        text=text,
        voice=voice_id,
        model="eleven_multilingual_v2",
    )

    buf = io.BytesIO()
    for chunk in audio_generator:
        buf.write(chunk)

    return base64.b64encode(buf.getvalue()).decode("utf-8")


# ── Coqui TTS ─────────────────────────────────────────────────────────────────

def _tts_coqui(text: str, language: str) -> str:
    from TTS.api import TTS as CoquiTTS

    model_name = COQUI_MODELS.get(language, COQUI_DEFAULT_MODEL)
    tts_engine = CoquiTTS(model_name=model_name, progress_bar=False)

    tmp_path: str | None = None
    try:
        with tempfile.NamedTemporaryFile(suffix=".wav", delete=False) as tmp:
            tmp_path = tmp.name

        tts_engine.tts_to_file(text=text, file_path=tmp_path)

        with open(tmp_path, "rb") as f:
            return base64.b64encode(f.read()).decode("utf-8")

    except Exception as exc:
        raise RuntimeError(f"[Coqui TTS] Synthesis failed: {exc}") from exc

    finally:
        if tmp_path and os.path.exists(tmp_path):
            os.unlink(tmp_path)
