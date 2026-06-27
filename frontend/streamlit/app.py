import base64
import json
import os
from typing import Any, Dict, Optional
from wsgiref import headers

import requests
import streamlit as st
from urllib3.exceptions import InsecureRequestWarning

requests.packages.urllib3.disable_warnings(category=InsecureRequestWarning)

DEFAULT_API_BASE_URL = os.getenv(
    "POLYGLOTTE_API_BASE_URL",
    "http://127.0.0.1/PolyglotteAI/public/index.php",
).strip().rstrip("/")
OLD_DEFAULT_API_BASE_URL = "http://127.0.0.1:8000"
DEFAULT_API_TIMEOUT_SECONDS = int(os.getenv("POLYGLOTTE_API_TIMEOUT_SECONDS", "20"))
TUTOR_API_TIMEOUT_SECONDS = int(os.getenv("POLYGLOTTE_TUTOR_TIMEOUT_SECONDS", "120"))

# ─────────────────────────────────────────────
st.set_page_config(page_title="Polyglotte AI", page_icon="🌍", layout="wide")

# ─────────────────────────────────────────────
# HELPERS
# ─────────────────────────────────────────────

def get_api_base_url() -> str:
    return st.session_state.get("api_base_url", DEFAULT_API_BASE_URL).strip().rstrip("/")


def api_request(
    method: str,
    path: str,
    payload: Optional[Dict[str, Any]] = None,
    token: Optional[str] = None,
    timeout: int = DEFAULT_API_TIMEOUT_SECONDS,
) -> Dict[str, Any]:
    url = f"{get_api_base_url()}{path}"
    headers = {"Content-Type": "application/json", "Accept": "application/json"}
    if token:
        # headers["Authorization"] = f"Bearer {token}"
        headers["X-Authorization"] = f"Bearer {token}"
    try:
        response = requests.request(
            method=method, url=url, headers=headers,
            data=json.dumps(payload) if payload is not None else None,
            timeout=timeout, verify=False,
        )
        try:
            data = response.json()
        except Exception:
            data = {"raw": response.text}
        return {"status_code": response.status_code, "data": data, "error": None}
    except requests.exceptions.ConnectionError:
        return {"status_code": None, "data": {}, "error": "🔌 Impossible de joindre l'API — serveur Symfony démarré ?"}
    except requests.exceptions.Timeout:
        return {"status_code": None, "data": {}, "error": "⏱️ Timeout — l'API met trop de temps à répondre."}
    except Exception as e:
        return {"status_code": None, "data": {}, "error": f"❌ Erreur inattendue : {e}"}


HTTP_MESSAGES: Dict[int, str] = {
    200: "Succès", 201: "Ressource créée",
    400: "Requête invalide (400) — vérifiez les champs envoyés",
    401: "Non autorisé (401) — email ou mot de passe incorrect",
    403: "Accès refusé (403)",
    404: "Endpoint introuvable (404) — vérifiez l'URL de l'API",
    405: "Méthode HTTP non autorisée (405)",
    409: "Conflit (409) — cet email est peut-être déjà utilisé",
    422: "Données invalides (422) — vérifiez les champs requis",
    500: "Erreur serveur Symfony (500) — consultez les logs",
}


def show_feedback(result: Dict[str, Any]) -> None:
    if result.get("error"):
        st.error(result["error"])
        return
    code = result["status_code"]
    msg  = HTTP_MESSAGES.get(code, f"Réponse HTTP {code}")
    if code is not None and code < 300:
        st.success(msg)
    elif code in (400, 401, 403, 404, 405, 409, 422, 500):
        st.error(msg)
        api_data = result.get("data", {})
        if isinstance(api_data, dict):
            for key in ("message", "error", "detail", "title", "violations"):
                val = api_data.get(key)
                if val:
                    if isinstance(val, list):
                        for v in val:
                            st.info(v.get("message", str(v)) if isinstance(v, dict) else str(v))
                    else:
                        st.info(str(val))
                    break
    else:
        st.warning(msg)
    with st.expander("📦 Réponse brute JSON", expanded=code not in (200, 201)):
        st.json(result["data"])


# ─────────────────────────────────────────────
# SESSION STATE
# ─────────────────────────────────────────────
defaults = {
    "token":        "",
    "api_base_url": DEFAULT_API_BASE_URL,
    "user_email":   "",
    "user_fullname": "",
    "tutor_history": [],
    "reg_counter":  0,    # vider les champs inscription après succès
    "login_counter": 0,   # vider les champs login après succès
    "auth_view":    "login",  # "login" | "register"  — vue active dans la page auth
}
for k, v in defaults.items():
    if k not in st.session_state:
        st.session_state[k] = v

if st.session_state.get("api_base_url") == OLD_DEFAULT_API_BASE_URL:
    st.session_state["api_base_url"] = DEFAULT_API_BASE_URL

is_connected = bool(st.session_state["token"])

# ─────────────────────────────────────────────
# SIDEBAR
# ─────────────────────────────────────────────
with st.sidebar:
    st.markdown("## 🌍 PolyglotteAI")
    st.divider()

    if not is_connected:
        st.text_input("API Base URL", key="api_base_url", help=f"Ex: {DEFAULT_API_BASE_URL}")
        st.divider()
        st.warning("Non connecté")
    else:
        st.success(f"✅ {st.session_state['user_fullname']}")
        st.caption(f"📧 {st.session_state['user_email']}")
        st.divider()
        if st.button("🚪 Se déconnecter", use_container_width=True):
            with st.spinner("Déconnexion…"):
                api_request("POST", "/api/logout", token=st.session_state["token"])
            for k in ("token", "user_email", "user_fullname", "tutor_history"):
                st.session_state[k] = [] if k == "tutor_history" else ""
            st.session_state["login_counter"] += 1
            st.rerun()

# ═══════════════════════════════════════════════════════════
# PAGE AUTH  (visible uniquement si non connecté)
# ═══════════════════════════════════════════════════════════
if not is_connected:

    st.markdown("<br>", unsafe_allow_html=True)
    _, col_center, _ = st.columns([1, 1.4, 1])

    with col_center:
        st.markdown("# 🌍 PolyglotteAI")
        st.markdown("*Votre assistant linguistique intelligent*")
        st.markdown("<br>", unsafe_allow_html=True)

        # ── Switcher Login / Inscription ──
        tab_login, tab_register = st.tabs(["🔐 Connexion", "✨ Créer un compte"])

        # ── CONNEXION ──
        with tab_login:
            lc = st.session_state["login_counter"]
            login_email    = st.text_input("Email",         key=f"login_email_{lc}",    placeholder="marie@exemple.com")
            login_password = st.text_input("Mot de passe",  key=f"login_password_{lc}", placeholder="••••••••", type="password")

            st.markdown("<br>", unsafe_allow_html=True)

            if st.button("Se connecter", use_container_width=True, key="btn_login"):
                if not login_email or not login_password:
                    st.warning("Email et mot de passe requis.")
                else:
                    with st.spinner("Connexion en cours…"):
                        result = api_request(
                            "POST", "/api/login",
                            payload={"email": login_email.strip(), "password": login_password},
                            timeout=DEFAULT_API_TIMEOUT_SECONDS,
                        )

                    if result["status_code"] == 200 and isinstance(result["data"], dict):
                        token = (
                            result["data"].get("token")
                            or result["data"].get("data", {}).get("token", "")
                        )
                        if token:
                            api_data = result["data"]
                            fname = api_data.get("fname") or api_data.get("first_name") or ""
                            lname = api_data.get("lname") or api_data.get("last_name") or ""
                            st.session_state["token"]        = token
                            st.session_state["user_email"]   = login_email.strip()
                            st.session_state["user_fullname"] = f"{fname} {lname}".strip() or login_email.strip()
                            st.session_state["login_counter"] += 1  # vide les champs
                            st.rerun()  # → redirige vers page Tutor
                        else:
                            st.error("Token introuvable dans la réponse — vérifiez le format JSON de votre API.")
                            st.json(result["data"])
                    else:
                        show_feedback(result)

        # ── INSCRIPTION ──
        with tab_register:
            rc = st.session_state["reg_counter"]
            reg_fname    = st.text_input("Prénom",        key=f"reg_fname_{rc}",    placeholder="Marie")
            reg_lname    = st.text_input("Nom",           key=f"reg_lname_{rc}",    placeholder="Dupont")
            reg_email    = st.text_input("Email",         key=f"reg_email_{rc}",    placeholder="marie@exemple.com")
            reg_password = st.text_input("Mot de passe",  key=f"reg_password_{rc}", placeholder="••••••••", type="password")

            st.markdown("<br>", unsafe_allow_html=True)

            if st.button("Créer mon compte", use_container_width=True, key="btn_register"):
                fields = {"Prénom": reg_fname, "Nom": reg_lname, "Email": reg_email, "Mot de passe": reg_password}
                missing = [f for f, v in fields.items() if not v or not v.strip()]
                if missing:
                    st.warning(f"Champs manquants : {', '.join(missing)}")
                else:
                    with st.spinner("Création du compte…"):
                        result = api_request(
                            "POST", "/api/register",
                            payload={
                                "email":    reg_email.strip(),
                                "password": reg_password,
                                "fname":    reg_fname.strip(),
                                "lname":    reg_lname.strip(),
                            },
                            timeout=DEFAULT_API_TIMEOUT_SECONDS,
                        )
                    show_feedback(result)
                    if result["status_code"] in (200, 201):
                        st.session_state["reg_counter"] += 1  # vide les champs
                        st.rerun()

    st.stop()  # ← ne pas afficher la page Tutor si non connecté


# ═══════════════════════════════════════════════════════════
# PAGE TUTOR  (visible uniquement si connecté)
# ═══════════════════════════════════════════════════════════
st.title("🧠 Tutor IA — PolyglotteAI")
st.caption(f"Connecté en tant que **{st.session_state['user_fullname']}** · {st.session_state['user_email']}")
st.divider()

language = st.selectbox(
    "Langue cible",
    options=["fr", "en", "es", "de", "it", "ar"],
    format_func=lambda x: {
        "fr": "🇫🇷 Français", "en": "🇬🇧 Anglais", "es": "🇪🇸 Espagnol",
        "de": "🇩🇪 Allemand", "it": "🇮🇹 Italien",  "ar": "🇸🇦 Arabe",
    }[x],
)

mode = st.radio("Mode d'entrée", ["💬 Texte", "🎙️ Audio (upload)"], horizontal=True)

payload_tutor: Dict[str, Any] = {"language": language}
ready = False

if mode == "💬 Texte":
    text = st.text_area("Votre message", height=160, placeholder="Ex: I goes to school yesterday.")
    if text and text.strip():
        payload_tutor["text"] = text.strip()
        ready = True
else:
    audio_file = st.file_uploader("Fichier audio", type=["wav", "mp3", "m4a", "ogg"])
    if audio_file is not None:
        audio_bytes = audio_file.read()
        payload_tutor["audio"] = base64.b64encode(audio_bytes).decode("utf-8")
        st.info(f"🎵 Fichier chargé : **{audio_file.name}** ({len(audio_bytes)//1024} Ko)")
        ready = True

if st.button("🚀 Envoyer à PolyglotteAI", use_container_width=True, disabled=not ready):
    st.warning(f"TOKEN PRESENT = {bool(st.session_state.get('token'))}")

    # st.json({
    #     "token_length": len(st.session_state.get("token", "")),
    #     "token_preview": st.session_state.get("token", "")[:50] + "...",
    # })

    with st.spinner("Analyse en cours…"):
        result = api_request(
            "POST", "/api/tutor/interact",
            payload=payload_tutor,
            token=st.session_state["token"],
            timeout=TUTOR_API_TIMEOUT_SECONDS,
        )
    st.json({
        "status_code": result["status_code"],
        "response": result["data"]
    })

    show_feedback(result)

    if result["status_code"] == 401:
        for k in ("token", "user_email", "user_fullname", "tutor_history"):
            st.session_state[k] = [] if k == "tutor_history" else ""
        st.session_state["login_counter"] += 1
        st.rerun()

    if result["status_code"] == 200:
        data   = result["data"] if isinstance(result["data"], dict) else {}
        output = data.get("output", data)

        text_response  = output.get("text")
        audio_response = output.get("audio")

        st.session_state["tutor_history"].insert(0, {
            "input":    payload_tutor.get("text", "🎙️ audio"),
            "response": text_response or "(audio uniquement)",
            "lang":     language,
        })

        if text_response:
            st.markdown("### 💡 Réponse texte")
            st.write(text_response)

        if audio_response:
            st.markdown("### 🔊 Réponse audio")
            try:
                st.audio(base64.b64decode(audio_response))
            except Exception:
                st.warning("Audio reçu mais illisible par le navigateur.")

if st.session_state["tutor_history"]:
    st.divider()
    st.markdown("### 🕓 Historique de la session")
    for i, entry in enumerate(st.session_state["tutor_history"]):
        flag = {"fr":"🇫🇷","en":"🇬🇧","es":"🇪🇸","de":"🇩🇪","it":"🇮🇹","ar":"🇸🇦"}.get(entry["lang"], "🌍")
        label = str(entry["input"])
        label = (label[:55] + "…") if len(label) > 55 else label
        with st.expander(f"{flag} [{i+1}] {label}"):
            st.markdown(f"**Entrée :** {entry['input']}")
            st.markdown(f"**Réponse :** {entry['response']}")

    if st.button("🗑️ Effacer l'historique"):
        st.session_state["tutor_history"] = []
        st.rerun()
