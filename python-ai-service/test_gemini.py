"""
test_gemini.py
Vérifie que la clé Gemini API fonctionne et trouve un modèle disponible.

Usage :
  cd python-ai-service
  python test_gemini.py
"""
import os
import sys
import time

# ── 1. Charger le .env ───────────────────────────────────────────────────────
try:
    from dotenv import load_dotenv
    load_dotenv()
    print("📄 Fichier .env chargé.")
except ImportError:
    sys.exit("❌ Run: pip install python-dotenv")

# ── 2. Vérifier google-generativeai ──────────────────────────────────────────
try:
    import google.generativeai as genai
except ImportError:
    sys.exit("❌ Run: pip install google-generativeai==0.8.3")

# ── 3. Lire et vérifier la clé ───────────────────────────────────────────────
api_key = os.getenv("GEMINI_API_KEY")
if not api_key:
    sys.exit(
        "❌ GEMINI_API_KEY introuvable.\n"
        "   Ajoute-la dans python-ai-service/.env :\n"
        "   GEMINI_API_KEY=ta_cle_ici\n"
        "   Obtiens-la sur : https://aistudio.google.com/app/apikey"
    )

print(f"🔑 Clé trouvée : {api_key[:15]}…")
genai.configure(api_key=api_key)

# ── 4. Lister les modèles disponibles ────────────────────────────────────────
print("\n📋 Modèles disponibles :")
available_models = []
try:
    for m in genai.list_models():
        if "generateContent" in m.supported_generation_methods:
            # Extraire juste le nom court (sans "models/")
            short_name = m.name.replace("models/", "")
            available_models.append(short_name)
            print(f"   - {short_name}")
except Exception as e:
    sys.exit(f"❌ Impossible de lister les modèles : {e}")

# ── 5. Choisir le modèle ─────────────────────────────────────────────────────
# Ordre de préférence — du plus léger au plus puissant
PREFERRED_MODELS = [
    "gemini-2.5-flash-lite",
    "gemini-2.5-flash",
    "gemini-3-flash-preview",
    "gemini-3.1-flash-lite",
    "gemini-3.1-flash-lite-preview",
    "gemini-2.0-flash-lite",
    "gemini-2.0-flash",
    "gemini-flash-lite-latest",
    "gemini-flash-latest",
]

# Utilise le modèle du .env si défini, sinon cherche automatiquement
env_model  = os.getenv("GEMINI_MODEL", "")
model_name = None

if env_model and env_model in available_models:
    model_name = env_model
    print(f"\n🎯 Modèle .env utilisé : {model_name}")
else:
    print(f"\n🔍 Modèle .env '{env_model}' indisponible — recherche automatique…")
    for candidate in PREFERRED_MODELS:
        if candidate in available_models:
            model_name = candidate
            print(f"✅ Modèle sélectionné : {model_name}")
            break

if not model_name:
    # Dernier recours — prendre le premier disponible
    model_name = available_models[0] if available_models else None

if not model_name:
    sys.exit("❌ Aucun modèle compatible trouvé.")

# ── 6. Tester la génération ───────────────────────────────────────────────────
print(f"\n🤖 Test avec le modèle : {model_name}")
print("⏳ Envoi de la requête…")

MAX_RETRIES = 3

for attempt in range(1, MAX_RETRIES + 1):
    try:
        model    = genai.GenerativeModel(model_name)
        response = model.generate_content("Say hello in French in one sentence.")

        print(f"\n💬 Réponse : {response.text.strip()}")
        print("\n✅ Gemini API fonctionne correctement !")
        print(f"\n👉 Ajoute dans python-ai-service/.env :")
        print(f"   GEMINI_MODEL={model_name}")
        break

    except Exception as e:
        error_str = str(e)

        # Quota dépassé sur ce modèle
        if "429" in error_str or "quota" in error_str.lower():
            print(f"\n⚠️  Quota épuisé sur '{model_name}'.")

            if attempt < MAX_RETRIES:
                # Essayer le modèle suivant dans la liste
                current_idx = PREFERRED_MODELS.index(model_name) \
                    if model_name in PREFERRED_MODELS else -1

                next_model = None
                for candidate in PREFERRED_MODELS[current_idx + 1:]:
                    if candidate in available_models:
                        next_model = candidate
                        break

                if next_model:
                    print(f"🔄 Essai avec '{next_model}'…")
                    model_name = next_model
                    time.sleep(2)
                    continue
                else:
                    print("\n❌ Tous les modèles sont en quota épuisé.")
                    print("\n💡 Solutions :")
                    print("   1. Attends minuit UTC (reset quotidien)")
                    print("   2. Crée un nouveau projet sur :")
                    print("      https://aistudio.google.com/app/apikey")
                    print("      → 'Create API key in new project'")
                    print("   3. Active la facturation Google Cloud")
                    break
            else:
                print("❌ Tentatives épuisées.")
                break

        # Autre erreur (auth, réseau, etc.)
        else:
            print(f"\n❌ Erreur : {error_str}")
            print("\n💡 Vérifie :")
            print("   1. La clé est correcte sur https://aistudio.google.com/app/apikey")
            print("   2. Ta connexion internet")
            break