# 🌍 PolyglotteAI

<div align="center">

# PolyglotteAI

### **Your AI-Powered Language Learning Platform**

*An open-source AI tutor that teaches, translates, corrects, and helps users master any language through intelligent conversations, personalized exercises, and long-term learning memory.*

![Symfony](https://img.shields.io/badge/Symfony-8-black)
![PHP](https://img.shields.io/badge/PHP-8.4+-777BB4)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1)
![Docker](https://img.shields.io/badge/Docker-Ready-2496ED)
![OpenAI](https://img.shields.io/badge/OpenAI-GPT-412991)
![License](https://img.shields.io/badge/License-MIT-green)

⭐ **Learn smarter. Practice naturally. Speak confidently.**

</div>

---

# 📖 Overview

**PolyglotteAI** is an open-source AI-powered language learning platform designed to provide a complete and personalized learning experience.

Unlike traditional translation applications, PolyglotteAI behaves like a real language teacher capable of understanding each learner's level, correcting mistakes, explaining grammar, generating exercises, translating naturally, maintaining conversation history, and adapting lessons over time.

The platform combines the power of modern Large Language Models (LLMs), speech recognition, voice synthesis, and long-term memory to create an immersive learning experience.

Whether you're learning English, French, Spanish, Arabic, German, Japanese, or any other language, PolyglotteAI becomes your personal AI tutor.

---

# ✨ Features

## 🌍 Multilingual Learning

* Learn any language
* AI-powered conversations
* Natural translations
* Grammar explanations
* Vocabulary enrichment
* Cultural examples
* Context-aware responses

---

## ✍️ Intelligent Corrections

* Grammar correction
* Sentence rewriting
* Vocabulary suggestions
* Style improvements
* Native-like phrasing
* Detailed explanations

---

## 🎓 Personalized AI Teacher

* Adaptive learning
* Personalized exercises
* Automatic level detection
* Progressive learning path
* Interactive conversations
* Continuous feedback

---

## 🧠 Long-Term Learning Memory

PolyglotteAI remembers:

* Learning level
* Conversation history
* Frequently repeated mistakes
* Learned vocabulary
* User preferences
* Learning progress

This allows the AI to continuously personalize future lessons.

---

## 🎤 Voice Learning

* Speech-to-Text
* Text-to-Speech
* Voice conversations
* Pronunciation practice
* Listening exercises

---

## 📊 Progress Tracking

Monitor your learning journey through:

* Learning statistics
* Performance analytics
* Vocabulary growth
* Grammar improvement
* Personalized recommendations
* Achievement milestones

---

# 🚀 Why PolyglotteAI?

Most language applications focus only on translation.

PolyglotteAI goes much further.

It acts as a complete AI language teacher capable of:

* Teaching grammar
* Correcting mistakes
* Explaining rules
* Creating exercises
* Holding conversations
* Tracking progress
* Remembering every learner

The objective is to make language learning more natural, interactive, and personalized than ever before.

---

# 🏗 Architecture

```text
                         User

                  Text / Voice Input
                         │
                         ▼
              Speech Recognition
                   (Whisper)
                         │
                         ▼
               Language Detection
                         │
                         ▼
                  PolyglotteAI Core
               (Symfony 8 Backend)
                         │
      ┌──────────────────┼──────────────────┐
      │                  │                  │
      ▼                  ▼                  ▼
 Translation      Grammar Correction   Conversation
      │                  │                  │
      └──────────────────┼──────────────────┘
                         ▼
                Exercise Generator
                         │
                         ▼
                 Learning Memory
                      (MySQL)
                         │
                         ▼
                 Text & Voice Response
```

---

# 🛠 Technology Stack

## Backend

* Symfony 8
* PHP 8.4+
* Doctrine ORM
* REST API

## Artificial Intelligence

* OpenAI GPT
* Whisper
* Ollama (optional)
* Google Gemini (planned)
* OpenRouter (planned)

## Database

* MySQL 8
* Doctrine ORM

## Frontend

* Streamlit
* Gradio
* React (planned)

## Voice

* Whisper
* ElevenLabs
* Coqui TTS
* Google TTS

## DevOps

* Docker
* GitHub Actions
* Railway
* Render
* VPS Deployment

---

# 📦 Installation

Clone the repository

```bash
git clone https://github.com/fatimaDR/Polyglotte-AI.git

cd Polyglotte-AI
```

Install PHP dependencies

```bash
composer install
```

Configure your environment

```bash
cp .env .env.local
```

Configure your database

```env
DATABASE_URL="mysql://user:password@127.0.0.1:3306/polyglotte_ai?serverVersion=8.0"
```

Create the database

```bash
php bin/console doctrine:database:create

php bin/console doctrine:migrations:migrate
```

Start the development server

```bash
symfony server:start
```

---

# 📚 Example Workflow

1. User enters text or speaks.
2. Audio is converted to text.
3. Language is automatically detected.
4. The AI analyzes the sentence.
5. Grammar mistakes are corrected.
6. The AI explains every correction.
7. Personalized exercises are generated.
8. Learning progress is stored.
9. A natural text and voice response is returned.

---

# 📁 Project Structure

```text
src/
│
├── AI/
├── Controller/
├── DTO/
├── Entity/
├── Event/
├── Memory/
├── Repository/
├── Security/
├── Service/
├── Translation/
├── Voice/
└── Utils/

config/

migrations/

public/

templates/

tests/

docker/

docs/
```

---

# 🔌 REST API Example

### Request

```http
POST /api/chat
```

```json
{
    "message": "Can you correct my English sentence?",
    "language": "English",
    "level": "Intermediate"
}
```

### Response

```json
{
    "correction": "...",
    "translation": "...",
    "explanation": "...",
    "exercise": "...",
    "progress": "updated"
}
```

---

# 🎯 Roadmap

## Phase 1

* AI Language Tutor
* Grammar Correction
* Contextual Translation
* Voice Conversations
* Learning Memory

## Phase 2

* OCR Translation
* PDF Translation
* Vocabulary Builder
* Pronunciation Evaluation
* Learning Dashboard

## Phase 3

* Mobile Application
* Teacher Dashboard
* Student Dashboard
* AI Learning Analytics
* Multiplayer Learning Sessions

---

# 🤝 Contributing

Contributions are welcome!

If you would like to improve PolyglotteAI:

1. Fork the repository.
2. Create a feature branch.
3. Commit your changes.
4. Submit a Pull Request.

Please follow the project's coding standards and include tests whenever possible.

---

# 📄 License

This project is licensed under the **MIT License**.

---

# ❤️ Our Mission

Language learning should feel like interacting with a real teacher—not a machine.

PolyglotteAI combines conversational AI, personalized learning, grammar correction, contextual translation, voice interaction, and long-term memory to deliver a modern learning experience powered by Artificial Intelligence.

Our mission is simple:

> **Making language education accessible, intelligent, and personalized for everyone.**

---

<div align="center">

### ⭐ Star this repository if you find it useful!

**Built with ❤️ by Fatima DRIOUCH.**

</div>
