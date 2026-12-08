# AI-Powered CV Analyzer & RAG

A local-first CV screening app. Upload PDF/DOCX CVs, let a local LLM extract
skills and experience, retrieve the most relevant CV chunks from a vector
store, and score each candidate 0–100 against a job description.

**Stack:** Laravel 12 + PHP · Ollama (Qwen3:4b) · Nomic Embedding · Qdrant ·
MySQL · Redis · Laravel Queue · RAG

## How it works

1. A CV file is parsed (PDF/DOCX/TXT) and normalized.
2. The text is split into section-tagged, overlapping chunks.
3. Each chunk is embedded with `nomic-embed-text` and stored in Qdrant
   (the collection is auto-created on first use).
4. On scoring, the job requirement is embedded and used to retrieve the top-K
   relevant CV chunks.
5. Those chunks + the job requirement are sent to Qwen3, which returns a
   strict JSON scorecard (skills, experience, impact, seniority, education,
   quality).
6. Scores, matched/missing skills, strengths, gaps, and recommendations are
   persisted and ranked.

Scoring runs in a queued job (`ProcessCVJob`), so uploads return immediately.

## Scoring model

Final score is a weighted sum out of 100 (tunable in `config/scoring.php`):

| Criterion | Weight |
| --- | --- |
| Skills match | 30 |
| Relevant experience | 25 |
| Project impact | 15 |
| Seniority & scope | 10 |
| Education & certifications | 10 |
| CV quality & clarity | 10 |

Verdicts: `strong_match` (80+), `match` (65+), `weak_match` (45+), `reject`.

## Prerequisites

- Docker Desktop (running)
- Ollama installed on the **host** (Windows), with the models pulled:

```bash
ollama pull qwen3:4b
ollama pull nomic-embed-text
```

Because the app runs in a container but Ollama runs on the host, Ollama must
listen on all interfaces. On Windows set the environment variable and restart
the Ollama app:

```powershell
setx OLLAMA_HOST "0.0.0.0:11434"
```

The app reaches Ollama via `host.docker.internal`.

## Run with Docker

```bash
docker compose up --build -d
```

Open **http://localhost:8080** in Firefox.

| Service | Internal address | Host port |
| --- | --- | --- |
| App (Apache) | — | 8080 |
| Worker (queue) | — | — |
| MySQL | `mysql:3306` | — |
| Redis | `redis:6379` | — |
| Qdrant | `qdrant:6333` | — |
| Ollama | host | 11434 |

On first start the app runs migrations and seeds two sample job postings.
Uploaded files and data live in named volumes.

Useful commands:

```bash
docker compose logs -f app worker
docker compose down            # stop (keeps volumes)
docker compose down -v         # stop and wipe all data
```

## Workflow to test

1. Open http://localhost:8080 → **Health** should show MySQL, Redis, Ollama
   and Qdrant all green.
2. **Jobs** → create a job (or use a seeded sample).
3. **Upload** → pick the job, attach a PDF/DOCX CV.
4. The worker parses, embeds, retrieves, and scores. Refresh the CV page.
5. Open the CV and the job ranking to see the score, matched/missing skills,
   strengths, gaps, and recommendations.

## Local development (without Docker)

```bash
composer install
npm install && npm run build
cp .env.example .env          # set DB/Redis/Ollama/Qdrant for your host
php artisan key:generate
php artisan migrate --seed
composer run dev              # server + queue worker + vite
```

## CLI

```bash
php artisan ai:check                       # verify MySQL, Redis, Ollama, Qdrant
php artisan qdrant:create-collection       # create the vector collection
php artisan cv:score resume.pdf --job=1    # score a CV from the command line
```

## Tests

```bash
php artisan test
```

## API

| Method | Endpoint | Purpose |
| --- | --- | --- |
| POST | `/api/v1/jobs` | Create a job posting |
| GET | `/api/v1/jobs/{job}/ranking` | Candidate ranking |
| POST | `/api/v1/cvs/{cv}/score` | Re-queue a CV for scoring |
| GET | `/api/v1/cvs/{cv}` | CV + score detail |
| POST | `/api/v1/vectors/store` | Store a test vector |
| POST | `/api/v1/vectors/search` | Search vectors |
