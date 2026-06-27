# Frontend Streamlit (separe)

Ce dossier contient le frontend Streamlit separe du backend Symfony.

## 1) Installation

```bash
cd frontend/streamlit
pip install -r requirements.txt
```

## 2) Lancement

```bash
streamlit run app.py --server.port 8501 --server.address 127.0.0.1 --server.headless true --browser.gatherUsageStats false
```

## 3) Backend cible

Par defaut, le frontend appelle:

`http://localhost/PolyglotteAI/public/index.php`

Tu peux modifier cette URL dans la sidebar de l'application.

Tu peux aussi la definir avant le lancement:

```bash
set POLYGLOTTE_API_BASE_URL=http://127.0.0.1/PolyglotteAI/public/index.php
set POLYGLOTTE_API_TIMEOUT_SECONDS=20
set POLYGLOTTE_TUTOR_TIMEOUT_SECONDS=120
```
