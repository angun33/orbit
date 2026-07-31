# Research: provider-agnostic AI library for PHP

**Ticket:** GitHub issue #5 — *Research a provider-agnostic AI library for PHP*
**Context:** Fresh Tempest app (Tempest 3.x, PHP ^8.5). The future AI phase will summarise unstructured notes about friends into life summaries and extract structured facts. Goal: avoid lock-in to a single AI provider.
**Date:** 2026-07-31

---

## TL;DR / Recommendation

Adopt **LLPhant** ([theodo-group/llphant](https://github.com/LLPhant/LLPhant) → [LLPhant/LLPhant](https://github.com/LLPhant/LLPhant)) when the AI phase starts.

It is the only multi-provider PHP library that has reached a stable **1.0 release** (v1.0.1, 2026-07-26), is genuinely **framework-agnostic** (no Laravel/Symfony hard dependency, so it fits Tempest), covers exactly the providers we care about (OpenAI, Anthropic, Ollama/local, and any OpenAI-compatible endpoint), and is actively maintained. For the strict fact-extraction step it is worth pairing it with [cognesy/instructor-php](https://github.com/cognesy/instructor-php), which is purpose-built for validated, schema-typed extraction and explicitly supports PHP 8.5.

Both libraries are proven and current; the selection below weighs maintenance, provider breadth, framework fit, and the extraction-heavy workload.

---

## Candidate comparison

| Library | Provider coverage | Framework fit | Async | Maintenance (last release / activity) | PHP | Verdict |
|---|---|---|---|---|---|---|
| **LLPhant** | OpenAI, Anthropic, Mistral, Ollama, LM Studio, Atlas Cloud, OpenAI-compatible (LocalAI etc.), Gemini via OpenAI-compatible config | Framework-agnostic (works with Symfony & Laravel, no hard dep) | No (sync) | **v1.0.1 2026-07-26**, v1.0.0 2026-07-06; 1.7k stars, 440k+ downloads | ^8.1 | ✅ **Adopt** |
| **cognesy/instructor-php** | OpenAI, Anthropic, Azure, Gemini, Groq, Mistral, Ollama, Cohere; unified LLM API via "Polyglot" | Framework-agnostic | Sync + streaming | v2.5.2 2026-07-21; 326 stars, 127k downloads | ^8.3–^8.5 | ✅ Best for extraction |
| **soukicz/llm** | Anthropic, OpenAI, Gemini, OpenAI-compatible (Ollama, llama-server, OpenRouter), Bedrock (separate pkg) | Framework-agnostic | **Async by default** (Guzzle promises) | v0.5.0 2025-11-05, repo active 2026-07-29; 44 stars, 17k downloads | >=8.3 | ⚠️ Async option, tiny community |
| **Symfony AI** (successor of php-llm/llm-chain) | OpenAI, Anthropic, Azure, Gemini, VertexAI, more | Symfony component ecosystem | Streaming/parallel via components | v0.12.0 2026-07-21; 1.2k stars (symfony/ai) | >=8.2 | ⚠️ Young 0.x, Symfony-oriented |
| **Prism** | OpenAI, Anthropic, Gemini, Mistral, Ollama, OpenRouter, Groq, Azure, xAI, DeepSeek, Bedrock | **Laravel-only** (`laravel/framework` required) | No (SSE streaming) | v0.100.1 2026-03-20; 2.4k stars, 5.5M downloads | ^8.2 | ❌ Not usable in Tempest |
| **php-llm/llm-chain** | (historic) OpenAI/Azure, Anthropic/AWS, Llama, Gemini, DeepSeek, Mistral | Symfony-oriented | Parallel calls via cURL | **Archived 2025-07-16** → moved to Symfony AI | ^8.2 | ❌ Archived |
| **echo (uxmal/echo)** | — | — | — | GitHub 404, no Packagist package | — | ❌ Does not exist |
| **Tempest built-in AI** | — | — | — | No AI/LLM package or docs section; ships `tempest/mcp` + PSR-18 http-client instead | — | ⚠️ No official integration |

---

## LLPhant (recommended)

- **Repo / docs:** [github.com/LLPhant/LLPhant](https://github.com/LLPhant/LLPhant) · [llphant.readthedocs.io](https://llphant.readthedocs.io/) · [packagist.org/packages/theodo-group/llphant](https://packagist.org/packages/theodo-group/llphant)
- **Providers:** OpenAI, Anthropic, Mistral, Ollama, LM Studio, Atlas Cloud, and OpenAI-API-compatible services such as LocalAI — [README](https://github.com/LLPhant/LLPhant). Gemini is reachable through the OpenAI-compatible `GeminiOpenAIConfig` (see the `src/` listing: [LLPhant/src](https://github.com/LLPhant/LLPhant/tree/main/src)).
- **PHP:** `^8.1.0` — [composer.json](https://github.com/LLPhant/LLPhant/blob/main/composer.json) (compatible with Tempest's PHP 8.5).
- **Framework fit:** framework-agnostic; runtime deps are `openai-php/client`, `guzzlehttp/guzzle`, and PSR interfaces (no framework) — [composer.json](https://github.com/LLPhant/LLPhant/blob/main/composer.json). Sponsored by AGO and Theodo ([README](https://github.com/LLPhant/LLPhant)).
- **Maintenance:** first stable release **v1.0.0 (2026-07-06)**, followed by **v1.0.1 (2026-07-26)**; 0.11.x series ran through May 2026 — [GitHub releases](https://github.com/LLPhant/LLPhant/releases). 1.7k stars, ~571 commits, 440k+ downloads ([GitHub](https://github.com/LLPhant/LLPhant), [Packagist](https://packagist.org/packages/theodo-group/llphant)).
- **Features relevant to us:** chat + tools/function calling, embeddings, vector stores (ChromaDB, Qdrant, Pinecone, Redis, OpenSearch, Elasticsearch, Doctrine), question-answering/RAG, image input — [docs](https://llphant.readthedocs.io/).
- **Known limitations:**
  - **Synchronous only** — no async. Acceptable here: AI calls are per-request jobs (summaries, extraction), not high-concurrency fan-out.
  - **No first-class JSON-schema structured output.** There is no structured-output/JSON-schema API in `src/` ([LLPhant/src](https://github.com/LLPhant/LLPhant/tree/main/src)). Getting strict, schema-typed facts is where **instructor-php** is the better fit.

---

## Runner-ups

- **cognesy/instructor-php** — purpose-built for *validated, schema-typed extraction* ("Instructor") plus a unified LLM API ("Polyglot": OpenAI chat-completions & responses, Anthropic, Gemini, Ollama, custom drivers). Providers: Anthropic, Azure OpenAI, Cohere, Gemini, Groq, Mistral, Ollama, OpenAI ([README](https://github.com/cognesy/instructor-php)). v2.5.2 (2026-07-21), PHP `^8.3|^8.4|^8.5` ([Packagist](https://packagist.org/packages/cognesy/instructor-php)). **Choose this if strict fact extraction is the dominant need**; otherwise pair it with LLPhant.
- **soukicz/llm** — the async-native option: clients are asynchronous by default via Guzzle promises, with an agent orchestrator, JSON-schema structured output across Anthropic/OpenAI/Gemini, streaming, caching, and cost tracking ([docs](https://soukicz.github.io/php-llm/)). But it is 0.x with a very small community (44 stars, 17k downloads; v0.5.0 from 2025-11-05, repo still active — [Packagist](https://packagist.org/packages/soukicz/llm), [GitHub](https://github.com/soukicz/php-llm)). Solid fallback if async becomes a hard requirement.
- **Symfony AI** — the official continuation of php-llm/llm-chain: "a set of components that integrate AI capabilities into PHP applications" ([symfony/ai](https://github.com/symfony/ai)), split into `symfony/ai-agent` and `symfony/ai-chat` (v0.12.0, 2026-07-21, PHP >=8.2 — [Packagist](https://packagist.org/packages/symfony/ai-agent)). Platform component covers OpenAI, Anthropic, Azure, Gemini, VertexAI, and more ([README](https://github.com/symfony/ai)). Still 0.x and Symfony-ecosystem-oriented.
- **Prism** — the most popular and ergonomic option (5.5M downloads, 2.4k stars, fluent API, structured output, SSE streaming — [GitHub](https://github.com/prism-php/prism)), but it **hard-requires `laravel/framework`** ([Packagist](https://packagist.org/packages/prism-php/prism)) and a framework-agnostic rewrite was discussed but not delivered ([discussion #441](https://github.com/prism-php/prism/discussions/441)). **Not usable in a Tempest app.**
- **php-llm/llm-chain** — archived by the owner on **2025-07-16**; the README redirects: "PHP LLM becomes Symfony AI" ([github.com/php-llm/llm-chain](https://github.com/php-llm/llm-chain)). Do not adopt.

---

## Notes on the other options named in the ticket

- **echo (uxmal/echo)** — **could not be verified as existing.** `github.com/uxmal/echo` returns 404 (GitHub API confirms no such repo and no matching repo under the `uxmal` user), and no `echo` LLM package exists on Packagist (searches for `echo llm`, `uxmal`, `echo-php/echo` all come back empty). Treat this as a stale or mistaken reference; the closest real things by name are Prism's old deprecated package `echolabsdev/prism` ([Packagist](https://packagist.org/packages/echolabsdev/prism)) — which is Prism, still Laravel-only — so nothing behind the name is viable for Tempest anyway.
- **Tempest built-in AI** — **no built-in or official AI/LLM integration exists.** The framework's split packages contain no `ai`/`llm` package ([tempest-framework/packages listing](https://github.com/tempestphp/tempest-framework/tree/3.x/packages)), no Tempest package on Packagist is AI-related (Packagist search `tempest`, 15 results), and the docs have no AI section. Tempest does ship a **Model Context Protocol package (`tempest/mcp`)** and a PSR-18 `tempest/http-client`, which are useful building blocks for MCP tools and HTTP calls but are not a provider abstraction ([packages listing](https://github.com/tempestphp/tempest-framework/tree/3.x/packages)). This is consistent with the ticket's expectation — the decision is ours to make via a third-party library.

---

## Source list (primary sources)

- LLPhant repo: <https://github.com/LLPhant/LLPhant> · docs: <https://llphant.readthedocs.io/> · Packagist: <https://packagist.org/packages/theodo-group/llphant> · releases: <https://github.com/LLPhant/LLPhant/releases>
- php-llm/llm-chain (archived): <https://github.com/php-llm/llm-chain>
- Symfony AI: <https://github.com/symfony/ai> · symfony/ai-agent on Packagist: <https://packagist.org/packages/symfony/ai-agent> · symfony/ai-chat: <https://packagist.org/packages/symfony/ai-chat>
- Prism: <https://github.com/prism-php/prism> · Packagist: <https://packagist.org/packages/prism-php/prism> · framework-agnostic discussion: <https://github.com/prism-php/prism/discussions/441>
- soukicz/llm: <https://github.com/soukicz/php-llm> · docs: <https://soukicz.github.io/php-llm/> · Packagist: <https://packagist.org/packages/soukicz/llm>
- instructor-php: <https://github.com/cognesy/instructor-php> · Packagist: <https://packagist.org/packages/cognesy/instructor-php>
- Tempest framework packages: <https://github.com/tempestphp/tempest-framework/tree/3.x/packages> · Packagist: <https://packagist.org/packages/tempest/framework>
- PHP AI & LLM ecosystem listing (php-llm/ecosystem): <https://github.com/php-llm/ecosystem>
- uxmal/echo: <https://github.com/uxmal/echo> (404) · Packagist search: <https://packagist.org/search.json?q=echo+llm>
