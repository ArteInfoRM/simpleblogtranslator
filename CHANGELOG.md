# Changelog

All notable changes to **SimpleBlog Translator** are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Versioning follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.1.8] - 2026-12-23

### Changed

- Update the model picker to GPT-6.2 Sol, GPT-6.3 Astra, Claude Sonnet 5.6, Opus 5.6 and Fable 5.2. Preserve saved selections, recommend Sonnet 5.6 and show applicable Anthropic retention notices.
- Add independent IQIT Elementor body translation with local layout reconstruction and validation before saving.

## [1.1.7] - 2026-11-01

### Added

- Added GPT-6.1 Terra (`gpt-6.1-terra`) to the curated OpenAI model selector.

---

## [1.1.6] - 2026-10-09

### Added

- Added GPT-6.1 Sol, Claude Sonnet 5.5, and Claude Haiku 5.5 to the curated AI model selector.

### Changed

- Offer GPT-6 Sol, GPT-5.6, Claude Sonnet 5, Opus 5, Opus 4.8, Sonnet 4.6, and Haiku 4.5 only when already selected in the shop, preserving all previous legacy selections.
- Use Claude Haiku 5.5 as the Anthropic fallback when no model is configured; keep GPT-6 Luna as the OpenAI default.
- Increase output limits for both providers to 16,000 tokens for translation and 4,096 tokens for SEO regeneration.
- Document that the API connection test checks model catalog access rather than generating content.

### Fixed

- Reject responses stopped by token limits, context exhaustion, or provider refusal/filtering before their content is used. Reject non-text OpenAI response content.
- Align module Apache access rules with the packaging template and use Apache 2.4 authorization syntax.

---

## [1.1.5] — 2026-09-25

### Added

- Added GPT-6 Luna and Sol, Claude Fable 5.1, and Claude Opus 5.5 to the AI model selector.

### Changed

- Defaulted new OpenAI configurations to GPT-6 Luna and kept known older models available only when already selected.
- Validated configured provider and model before translation, SEO regeneration, and API connection tests.
- Raised the SEO regeneration output ceiling to leave room for reasoning tokens in newer models.

### Fixed

- Extracted Claude text blocks by type so adaptive-thinking blocks do not interrupt translation or SEO regeneration.
- Expanded the Anthropic model connection check to include up to 1,000 accessible models.

---

## [1.1.4] — 2026-09-08

### Added

- Added GPT-6 Astra and Claude Opus 5 to the curated AI model selector.

---

## [1.1.3] — 2026-07-13

### Changed
- Aligned the curated OpenAI and Anthropic model selector with Art Blog Creator, including GPT-5.6 and Claude 5 entries.
- Defaulted new OpenAI configurations and connection-test fallbacks to `gpt-5.4-mini`.
- Removed the unused temperature configuration and API parameter.
- Added a branded configuration header with documentation, API test, and Blog Translator actions.

### Security
- Validated the selected model against the provider-specific allowlist before persisting the configuration.

---

## [1.1.2] — 2026-06-08

### Fixed
- Addressed PrestaShop validator warnings for directory guards, Smarty escaping, translation array syntax, and formatting.
- Fixed OpenAI translation failures with newer GPT models by using `max_completion_tokens`, omitting unsupported temperature parameters, and surfacing the provider error in AJAX responses.

---

## [1.1.1] — 2026-06-08

### Changed
- Model selector aligned with the current text-generation models used by Art Blog Creator: added `gpt-5.5`, `gpt-5.5-pro`, `claude-opus-4-8`, and `claude-opus-4-7`.

---

## [1.1.0] — 2026-03-27

### Added
- **Anthropic API support** — translate with Claude Haiku, Sonnet and Opus alongside OpenAI models
- **Provider selector** in configuration (OpenAI / Anthropic)
- **Anthropic API Key** field (masked, preserved on re-save)
- **API Connection Test** button — calls `/v1/models` on the saved provider (zero token cost) and reports which models are accessible for the key
- **Model compatibility filter** — the Model dropdown dynamically hides models incompatible with the selected provider
- `copyright.tpl` credits panel on configuration page (consistent with other Tecnoacquisti modules)
- `shop_base_url` Smarty variable passed to admin templates

### Changed
- Module description updated to mention both OpenAI and Anthropic
- Model list extended with full date-suffixed Anthropic IDs (`claude-haiku-4-5-20251001`, `claude-sonnet-4-5-20250929`, `claude-opus-4-5-20251101`) and Claude 4.6 aliases
- API error messages now include the raw provider error text (surfaced in AJAX response via `$lastApiError`)
- Anthropic temperature clamped to 1.0 (API maximum)
- Form legend renamed from "OpenAI API Configuration" to "AI API Configuration"
- Default fallback model for Anthropic provider changed to `claude-haiku-4-5-20251001`

### Fixed
- Generic "AI API error on field" message replaced by the actual provider error (e.g. model not found, quota exceeded)

---

## [1.0.0] — 2026-01-15

### Added
- Initial release
- Translate SimpleBlog articles via OpenAI Chat Completions API
- Supported fields: `title`, `meta_title`, `meta_description`, `short_content`, `content` (optional)
- AI-powered SEO meta regeneration (`meta_title` + `meta_description`) for any language
- Bulk translation queue with real-time progress bar, per-article log and Stop button
- Source language selector, title search, active filter, sort order and per-page options
- Select all / deselect all controls
- Translated language badges displayed inline on article rows
- Customisable system prompt with `[from_lang]` / `[to_lang]` placeholders
- Temperature and Debug Mode settings
- Automatic tab placement under the SimpleBlog parent menu entry
- `fixTabParent` hook to correct tab position without reinstalling
- PrestaShop 1.7.8 → 9.x compatibility
