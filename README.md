# Sentiment Desk

Sentiment Desk is a small customer-feedback triage demo for **Harbor Desk**. It turns sample customer comments into negative, mixed, or positive labels, stores each scoring result, and makes the reasoning path visible: use a deterministic keyword baseline first, then ask an optional LLM for a second opinion only when the baseline is mixed.

## Architecture

```mermaid
flowchart LR
    C[Comment] --> K[KeywordScorer\npositive / negative word lists]
    K -->|clear signal| S[SentimentScore\nlabel · score · source]
    K -->|mixed / near zero| L[LlmClient interface]
    L -->|GEMINI_API_KEY set| G[Gemini API\n12-second timeout]
    L -->|no key| F[FakeLlmClient]
    G --> S
    F --> S
    S --> D[(SQLite)]
    D --> V[Laravel + Inertia + Vue inbox]
    V -->|Run score| C
```

`KeywordScorer` is deterministic and always runs first. Confident keyword results are persisted immediately without a network request. Mixed results are passed through `App\Services\Llm\LlmClient`; the provider can fail or time out without interrupting the request, in which case the keyword result is saved instead. The inbox is a guest-accessible demo UI and uses synthetic sample comments only.

## Run locally

Requirements: PHP 8.3+, Composer, Node.js 22+, and npm.

```bash
composer install
copy .env.example .env # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run dev
```

In a second terminal, run the Laravel server:

```bash
php artisan serve
```

Open <http://localhost:8000>. The seeder adds six fictional comments: two shipping complaints, two positive product comments, and two mixed comments. Re-running the seed is safe. No account or demo credentials are needed.

### Run without an API key

The default setup needs no external service. Leave `GEMINI_API_KEY` empty in `.env`; Laravel binds `FakeLlmClient` and all comments remain scoreable. Clear positive or negative keyword signals are classified locally. If a comment is mixed, the fake adapter returns a deterministic mixed confirmation. To enable Gemini for mixed comments, set `GEMINI_API_KEY` and optionally `GEMINI_MODEL` (default `gemini-2.5-flash`), then restart the app. Gemini calls have a 12-second timeout and failures fall back to the keyword score.

## Tests and AI behavior

```bash
php artisan test
composer lint:check
composer types:check
npm run check
npm run types:check
npm run build
```

Pest verifies the concrete behavior rather than a network response: six seeded comments split into two negative, two positive, and two mixed; “late and damaged” is negative from the keyword scorer; a guest can POST a score and receives HTTP 200; clear keyword results do not call the fake; mixed feedback is sent to a test-bound `FakeLlmClient`; and provider failure preserves the keyword fallback. The Gemini adapter is tested with a mocked HTTP response; requests have a 12-second timeout. No real API key is needed to run tests.

## Stack

- Laravel 13, PHP 8.3+
- Vue 3 + Inertia
- SQLite for local development
- Pest + Larastan for tests and static analysis
- Optional Gemini API for mixed sentiment confirmation
