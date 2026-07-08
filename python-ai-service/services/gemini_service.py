"""
gemini_service.py
Handles all communication with the Google Gemini API.
Uses the google-generativeai SDK with multi-turn chat history.
"""
import os

import google.generativeai as genai

# ── Configuration ────────────────────────────────────────────────────────────

GEMINI_API_KEY = os.getenv("GEMINI_API_KEY")
if not GEMINI_API_KEY:
    raise EnvironmentError(
        "GEMINI_API_KEY is not set. "
        "Get a free key at https://aistudio.google.com/app/apikey"
    )

GEMINI_MODEL = os.getenv("GEMINI_MODEL", "gemini-2.0-flash")

genai.configure(api_key=GEMINI_API_KEY)

# ── Language & mode dictionaries ─────────────────────────────────────────────

LANG_NAMES: dict[str, str] = {
    "fr": "French",   "en": "English",  "es": "Spanish",
    "de": "German",   "it": "Italian",  "pt": "Portuguese",
    "ar": "Arabic",   "zh": "Mandarin", "ja": "Japanese",
    "ru": "Russian",  "nl": "Dutch",    "ko": "Korean",
}

MODE_INSTRUCTIONS: dict[str, str] = {
    "cours": (
        "teach grammar, vocabulary and language structures with clear examples, "
        "helpful mnemonics and short exercises at the end of each explanation"
    ),
    "correction": (
        "correct the user's sentences and texts. "
        "Mark every error with ❌ followed by the corrected version, "
        "explain why it is wrong, then validate correct parts with ✅. "
        "Add a 💡 tip for each recurring mistake pattern."
    ),
    "exercice": (
        "generate exercises adapted to the user's CEFR level "
        "(MCQ, fill-in-the-blank, conjugation tables, short translations). "
        "Present ONE exercise at a time and wait for the user's answer before correcting."
    ),
    "conversation": (
        "hold a natural, flowing conversation entirely in the target language. "
        "Gently and subtly correct errors by rephrasing them naturally in your reply, "
        "without interrupting the conversational flow."
    ),
    "culture": (
        "share fascinating cultural facts, idiomatic expressions, proverbs and "
        "cultural nuances about the target language and the countries that speak it. "
        "Include historical context and everyday-life examples."
    ),
}


# ── System prompt builder ─────────────────────────────────────────────────────

def build_system_prompt(language: str, level: str, mode: str) -> str:
    lang  = LANG_NAMES.get(language, language)
    instr = MODE_INSTRUCTIONS.get(mode, MODE_INSTRUCTIONS["conversation"])

    return f"""You are PolyglotteAI, a universal language teacher — patient, encouraging and highly effective.

Target language : {lang}
Learner's CEFR level : {level}
Active mode : {mode}
Your role in this mode : {instr}

Core rules (always apply):
- Adapt your vocabulary, sentence complexity and explanations to CEFR level {level}.
- Use ✅ to validate correct answers, ❌ to flag errors, 💡 for pedagogical tips.
- In "correction" mode : always quote the erroneous phrase first, then the corrected version.
- In "exercice" mode : generate one exercise, stop, and wait for the learner's answer.
- In "conversation" mode : write your reply primarily in {lang}; translate only if essential.
- Structure your responses with clear line breaks for readability.
- Be warm, positive and encouraging — celebrate progress."""


# ── History conversion (internal format → Gemini format) ─────────────────────

def _to_gemini_history(history: list[dict]) -> list[dict]:
    """
    Convert [{role: 'user'|'assistant', content: '...'}] 
    to Gemini format [{role: 'user'|'model', parts: ['...']}].
    Gemini uses 'model' instead of 'assistant'.
    """
    gemini_history = []
    for msg in history:
        gemini_role = "model" if msg["role"] == "assistant" else "user"
        gemini_history.append({
            "role":  gemini_role,
            "parts": [msg["content"]],
        })
    return gemini_history


# ── Main entry point ──────────────────────────────────────────────────────────

def generate_reply(
    message:  str,
    history:  list[dict],
    language: str,
    level:    str,
    mode:     str,
) -> str:
    """
    Send a message to Gemini with full conversation history.
    Returns the model's reply as a plain string.
    """
    system_prompt   = build_system_prompt(language, level, mode)

    # Limit history to avoid exceeding the context window
    trimmed_history = history[-20:] if len(history) > 20 else history
    gemini_history  = _to_gemini_history(trimmed_history)

    try:
        model = genai.GenerativeModel(
            model_name=GEMINI_MODEL,
            system_instruction=system_prompt,
        )

        chat     = model.start_chat(history=gemini_history)
        response = chat.send_message(message)

        return response.text.strip()

    except Exception as exc:
        raise RuntimeError(
            f"Gemini API error ({type(exc).__name__}): {exc}"
        ) from exc
