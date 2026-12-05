# SEO, AEO and GEO: examples from the live page

What each point in [SEO-AEO.md](SEO-AEO.md) looks like on https://dev.jhnuman.com/ (the Get Started page, set as the homepage). Copied from the page source; long URLs shortened to `…/`.

To check any of these yourself: open the page, right-click → **View Page Source**, and search (Ctrl/Cmd + F) for the text shown.

---

## SEO

### Title and meta description

```html
<title>Get started with Bloom Home Services | Home care in Bloomfield</title>
<meta name="description" content="Get started with Bloom Home Services: book a free 20-minute intro call or ask us to call you back. Services usually start within 1–2 weeks. Call 1800 160 401.">
<link rel="canonical" href="https://dev.jhnuman.com/" />
```

- **Title** (62 characters): what the page is, who it's for and where. Set it per page with a `seo_title` custom field; without one, the Get Started template builds it from the page title (`bloom_document_title()` in `functions.php`).
- **Meta description** (158 characters, under Google's ~160 cut-off): the page excerpt if there is one; otherwise the template's own description (`bloom_meta_description_text()` in `functions.php`).
- **Canonical:** added by WordPress, so copies of the page (with `?utm=` etc.) count as one page.

### Heading structure

```
H1  Get started with Bloom Home Services
H2    How it works
H2    Ask us to call you          (the [bloom_intake] form)
H2    Common questions
H3      How much does Bloom cost?
H3      Do you work with Support at Home funding?
H3      Which areas do you cover?
H3      How soon can services start?
H3      What services do you provide?
```

One H1, and no levels skipped. Search engines and screen readers both use this outline.

### Fast hero, no layout jump

```html
<link rel="preload" as="image" type="image/avif"
      imagesrcset="…/hero-480.avif 480w, …/hero-800.avif 800w, …/hero-1200.avif 1200w"
      imagesizes="(min-width: 48rem) 50vw, 100vw" fetchpriority="high">

<picture>
  <source type="image/avif" srcset="…/hero-480.avif 480w, …/hero-800.avif 800w, …/hero-1200.avif 1200w" sizes="(min-width: 48rem) 50vw, 100vw">
  <source type="image/webp" srcset="…/hero-480.webp 480w, …/hero-800.webp 800w, …/hero-1200.webp 1200w" sizes="(min-width: 48rem) 50vw, 100vw">
  <img src="…/hero-800.webp" width="800" height="600" fetchpriority="high" decoding="async"
       alt="Illustration of a carer visiting a client at home">
</picture>
```

- **`preload` + `fetchpriority="high"`:** the browser starts downloading the hero before it reads the rest of the page. This is the Largest Contentful Paint (LCP) image.
- **AVIF, then WebP:** a phone downloads the 480px AVIF, about 3 KB.
- **`width` / `height`:** the browser reserves the space before the image arrives, so nothing jumps (Cumulative Layout Shift 0).
- **`alt` text:** describes the image for screen readers and image search.

### Small and fast page

- `<style id="bloom-css">…</style>` in the `<head>`: the whole stylesheet (about 4 KB) is inline, so there is no CSS file to wait for.
- No jQuery and no web fonts: the page loads one small deferred script (`bloom-intake.js`) for the form.
- WordPress's block styles and emoji script are removed (`bloom_assets()` in `functions.php`).

### Easy for older visitors

```html
<a class="btn btn-call" href="tel:1800160401">Call 1800 160 401</a>
```

- Click-to-call in the header on every page. Tapping it opens the phone's dialler.
- Body text is 20px (`font-size: 1.25rem` in `style.css`); buttons are at least 48px tall.
- Dark green `#1d4d3a` on white: contrast 9.7:1 (WCAG AA needs 4.5:1).

See [screenshots/mobile.png](screenshots/mobile.png).

---

## AEO (answer engine optimisation)

### The intro answers the question directly

The first paragraph under the H1:

> To get started with Bloom, book a free 20-minute intro call or ask us to call you back. A Care Adviser checks your needs and funding, then we agree a care plan together. Services usually start within 1–2 weeks.

It answers "How do I get started with Bloom?" in three sentences that make sense on their own, so Google's AI Overviews, ChatGPT or Perplexity can quote it as the answer.

### FAQ answers that stand alone

> **Which areas do you cover?**
> Bloomfield North, Bloomfield South and Riverside. We don't currently service any other areas.

Each answer works without the question or the rest of the page. The FAQ is always visible, not hidden in a click-to-open accordion, so crawlers and visitors read the same text.

---

## GEO (generative engine optimisation)

### Structured data (JSON-LD)

One `<script type="application/ld+json">` in the `<head>` with three linked items: `LocalBusiness`, `WebPage` and `FAQPage`.

**LocalBusiness:** who, where, when, and which areas:

```json
{
  "@type": "LocalBusiness",
  "@id": "https://dev.jhnuman.com/#business",
  "name": "Bloom Home Services",
  "description": "Home care that helps older people live safely and independently at home.",
  "telephone": "1800 160 401",
  "address": { "@type": "PostalAddress", "streetAddress": "10 Example Street",
               "addressLocality": "Bloomfield", "addressRegion": "NSW",
               "postalCode": "2000", "addressCountry": "AU" },
  "areaServed": [ { "@type": "Place", "name": "Bloomfield North" },
                  { "@type": "Place", "name": "Bloomfield South" },
                  { "@type": "Place", "name": "Riverside" } ],
  "openingHoursSpecification": { "@type": "OpeningHoursSpecification",
      "dayOfWeek": ["Monday","Tuesday","Wednesday","Thursday","Friday"],
      "opens": "08:30", "closes": "17:00" }
}
```

**FAQPage:** one entry per visible question, for example:

```json
{
  "@type": "Question",
  "name": "Which areas do you cover?",
  "acceptedAnswer": { "@type": "Answer",
    "text": "Bloomfield North, Bloomfield South and Riverside. We don’t currently service any other areas." }
}
```

**WebPage** links the two: `"about"` points to the business, `"mainEntity"` points to the FAQ.

To check it: paste the page URL into https://search.google.com/test/rich-results or https://validator.schema.org/.

### One source for the FAQ and its schema

`page-get-started.php` has one `$faqs` array. The visible FAQ and the `FAQPage` JSON-LD are both built from it, so if someone edits an answer, the structured data changes with it.

### Facts match the knowledge base

Areas, phone, hours, "free 20-minute intro call", "1–2 weeks", the services and what we don't provide are all taken word for word from `ai-agent/knowledge.md`. The same facts appear in the intro, the FAQ, the JSON-LD and the AI assistant, so AI tools get one consistent answer wherever they look.

---

## What I deliberately did not do

**No prices.** The FAQ says:

> **How much does Bloom cost?**
> Costs depend on your care plan, so we don't quote prices online. A Care Adviser explains the costs on your free intro call.

A made-up price range would be repeated by AI tools as fact.

**No `HowTo` schema** for the "How it works" steps: Google stopped showing HowTo rich results in 2023, so it would add weight without benefit.

---

## How I would measure AI citations

| What | How | Example |
|---|---|---|
| Prompt checks, monthly | Ask the same prompts in ChatGPT, Perplexity and Google (AI Overview), and log whether the page is cited or linked | "How do I get started with Bloom Home Services?", "home care in Bloomfield North", "Does Bloom Home Services take Support at Home funding?" |
| AI referrals | GA4 → Reports → Acquisition → Traffic acquisition, filter session source | source matches `chatgpt.com`, `perplexity.ai`, `gemini.google.com`, `copilot.microsoft.com` |
| Search impressions | Search Console → Performance, filter by this page | impressions and clicks on "get started" and area queries |
| AI crawler visits | Server access logs (cPanel → Metrics → Raw Access) | `grep -E "GPTBot|OAI-SearchBot|PerplexityBot|ClaudeBot|Google-Extended" access.log` |
