# SEO, AEO and GEO: Get Started page

**Live page:** https://dev.jhnuman.com/ (the Get Started page, set as the site's homepage)
**Template:** [`theme/bloom/page-get-started.php`](bloom/page-get-started.php), with `functions.php`, `header.php` and `footer.php`

Everything below is what the page actually outputs. You can check any of it with right-click → **View Page Source**.

---

## 1. SEO: what's on the page and why

### Title, meta description, canonical

```html
<title>Get started with Bloom Home Services | Home care in Bloomfield</title>
<meta name="description" content="Get started with Bloom Home Services: book a free 20-minute intro call or ask us to call you back. Services usually start within 1–2 weeks. Call 1800 160 401.">
<link rel="canonical" href="https://dev.jhnuman.com/" />
```

- **Title (62 characters):** what the page is for, the business name and the main location, short enough that Google shows it in full (about 60 characters).
- **Meta description (158 characters):** says what happens next (a free 20-minute call), how fast services start, and the phone number, so the search result itself answers the question and gets the click.
- **Canonical:** one URL for the page, so tracking links like `?utm_source=` don't split it into duplicates.
- Editors can change both without code: the page **Excerpt** becomes the meta description, and a `seo_title` custom field overrides the title.

### Indexing

- No `noindex`; the page is open to search engines and AI crawlers.
- `robots.txt` blocks only `/wp-admin/` and lists the sitemap: `https://dev.jhnuman.com/wp-sitemap.xml`.

### Heading structure

```
H1  Get started with Bloom Home Services
H2    How it works
H2    Ask us to call you
H2    Common questions
H3      How much does Bloom cost?
H3      Do you work with Support at Home funding?
H3      Which areas do you cover?
H3      How soon can services start?
H3      What services do you provide?
```

One H1 that matches the search intent, and no skipped levels. Search engines, screen readers and AI tools all use this outline to understand the page.

### Speed and no layout jumping (mobile first)

| What | On the page | Why |
|---|---|---|
| Hero image | `<picture>` with AVIF and WebP at 480, 800 and 1200px. A phone downloads `hero-480.avif`: **3.2 KB** | Smallest file the screen needs |
| Hero loads first | `<link rel="preload" as="image" … fetchpriority="high">` in the `<head>` | It is the Largest Contentful Paint (LCP) element, so it starts downloading immediately |
| No layout jump | `<img … width="800" height="600">` | The browser reserves the space before the image arrives (CLS 0) |
| Image description | `alt="Illustration of a carer visiting a client at home"` | Screen readers and image search |
| CSS | The whole stylesheet (about 4 KB) inlined in `<style id="bloom-css">` | No CSS file to wait for before the page shows |
| JavaScript | One small deferred file (`bloom-intake.js`, under 1 KB) for the form. **No jQuery** | Nothing blocks the page from showing |
| Fonts | System fonts only, **no web fonts** | No font download, no text flashing |
| Removed WordPress extras | Block-library CSS, global styles and the emoji script | They were loaded on every page but not used |
| Server | Gzip compression; images, CSS and JS cached for 7 days | Faster repeat visits |

### Easy for older visitors

- **Click-to-call** in the header on every page: `<a class="btn btn-call" href="tel:1800160401">Call 1800 160 401</a>`. It appears again under the intro and in the footer.
- **Text size** 20px (`font-size: 1.25rem`), line height 1.6.
- **Large buttons:** at least 52px tall ("Ask us to call you", "Call 1800 160 401", "Send").
- **Strong contrast:** dark green `#1d4d3a` on white is 9.7:1 (WCAG AA needs 4.5:1). Yellow focus outline for keyboard users.
- **Form:** every field has a visible label; errors are shown next to the field in words, and what the visitor typed is kept.
- **Skip to content** link for keyboard and screen-reader users.

---

## 2. AEO (answer engine optimisation): what's on the page and why

Answer engines (Google AI Overviews, ChatGPT, Perplexity) quote short passages that answer a question completely on their own. The page is written so the right passage is easy to find and safe to quote.

### The intro answers "How do I get started with Bloom?"

The first paragraph after the H1:

> To get started with Bloom, book a free 20-minute intro call or ask us to call you back. A Care Adviser checks your needs and funding, then we agree a care plan together. Services usually start within 1–2 weeks.

Three plain sentences: what to do, what happens next, how long it takes.

### "How it works": the same answer as numbered steps

1. Book a free 20-minute intro call, or ask us to call you back.
2. A Care Adviser checks your needs and funding.
3. We agree a care plan together.
4. Services usually start within 1–2 weeks.

A numbered list (`<ol>`) is easy for answer engines to lift as a step-by-step answer.

### Common questions: five self-contained answers

| Question (H3) | Answer on the page |
|---|---|
| How much does Bloom cost? | Costs depend on your care plan, so we don't quote prices online. A Care Adviser explains the costs on your free intro call. |
| Do you work with Support at Home funding? | Yes. We work with clients on government-funded home care (Support at Home) and with private-pay clients. |
| Which areas do you cover? | Bloomfield North, Bloomfield South and Riverside. We don't currently service any other areas. |
| How soon can services start? | Services usually start within 1–2 weeks of agreeing your care plan. |
| What services do you provide? | Domestic help, personal care, meal preparation and delivered meals, transport to appointments, and light garden and home maintenance. We don't provide nursing procedures, medication changes or 24-hour live-in care. |

- The questions are written the way people ask them.
- Each answer makes sense without the question or the rest of the page.
- The answers are **always visible**, not hidden in click-to-open accordions, so visitors and crawlers read the same text.
- Answers also say what Bloom **doesn't** do (other areas, nursing, live-in care), so an AI tool doesn't guess.

---

## 3. GEO (generative engine optimisation): what's on the page and why

GEO is about AI tools understanding **who the business is and which facts are true**, so they cite it correctly.

### Structured data (JSON-LD)

One `<script type="application/ld+json">` in the `<head>`, with three linked items. This is the full block as the page outputs it:

```json
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "LocalBusiness",
      "@id": "https://dev.jhnuman.com/#business",
      "name": "Bloom Home Services",
      "description": "Home care that helps older people live safely and independently at home.",
      "url": "https://dev.jhnuman.com/",
      "telephone": "1800 160 401",
      "address": {
        "@type": "PostalAddress",
        "streetAddress": "10 Example Street",
        "addressLocality": "Bloomfield",
        "addressRegion": "NSW",
        "postalCode": "2000",
        "addressCountry": "AU"
      },
      "areaServed": [
        {
          "@type": "Place",
          "name": "Bloomfield North"
        },
        {
          "@type": "Place",
          "name": "Bloomfield South"
        },
        {
          "@type": "Place",
          "name": "Riverside"
        }
      ],
      "openingHoursSpecification": {
        "@type": "OpeningHoursSpecification",
        "dayOfWeek": [
          "Monday",
          "Tuesday",
          "Wednesday",
          "Thursday",
          "Friday"
        ],
        "opens": "08:30",
        "closes": "17:00"
      }
    },
    {
      "@type": "WebPage",
      "@id": "https://dev.jhnuman.com/#webpage",
      "url": "https://dev.jhnuman.com/",
      "name": "Get started with Bloom Home Services | Home care in Bloomfield",
      "about": {
        "@id": "https://dev.jhnuman.com/#business"
      },
      "mainEntity": {
        "@id": "https://dev.jhnuman.com/#faq"
      }
    },
    {
      "@type": "FAQPage",
      "@id": "https://dev.jhnuman.com/#faq",
      "mainEntity": [
        {
          "@type": "Question",
          "name": "How much does Bloom cost?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Costs depend on your care plan, so we don’t quote prices online. A Care Adviser explains the costs on your free intro call."
          }
        },
        {
          "@type": "Question",
          "name": "Do you work with Support at Home funding?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Yes. We work with clients on government-funded home care (Support at Home) and with private-pay clients."
          }
        },
        {
          "@type": "Question",
          "name": "Which areas do you cover?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Bloomfield North, Bloomfield South and Riverside. We don’t currently service any other areas."
          }
        },
        {
          "@type": "Question",
          "name": "How soon can services start?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Services usually start within 1–2 weeks of agreeing your care plan."
          }
        },
        {
          "@type": "Question",
          "name": "What services do you provide?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Domestic help, personal care, meal preparation and delivered meals, transport to appointments, and light garden and home maintenance. We don’t provide nursing procedures, medication changes or 24-hour live-in care."
          }
        }
      ]
    }
  ]
}
```

- **`LocalBusiness`:** name, description, phone, address, the three areas served (`areaServed`) and opening hours, so the business can be identified and matched to local questions ("home care in Riverside").
- **`FAQPage`:** the five questions and answers, word for word as they appear on the page.
- **`WebPage`:** ties them together. `about` points to the business, `mainEntity` points to the FAQ.
- The `@id` links (`#business`, `#webpage`, `#faq`) make it one connected description instead of three separate ones.

To check it: paste https://dev.jhnuman.com/ into https://search.google.com/test/rich-results or https://validator.schema.org/.

### Consistent facts everywhere

- **Same name, address and phone** in the header, the intro buttons, the footer and the JSON-LD:
  Bloom Home Services · 10 Example Street, Bloomfield NSW 2000 · 1800 160 401 · Monday to Friday, 8:30 am to 5:00 pm.
- **The FAQ and its schema come from one PHP array** (`$faqs` in `page-get-started.php`), so if someone edits an answer, the structured data changes with it and they can't disagree.
- **Every fact comes from the knowledge base** (`ai-agent/knowledge.md`): free 20-minute intro call, 1–2 weeks to start, the three areas, the services and the services not provided, the phone and hours. The website and the AI assistant give the same answers.

---

## 4. What I deliberately did not do, and why

- **No prices.** Costs depend on the care plan, and the knowledge base gives none. A made-up range would be repeated by AI tools as fact, and could mislead older clients and their families. The FAQ says so plainly and points to the free call.
- **No `HowTo` schema** for the "How it works" steps. Google stopped showing HowTo rich results in 2023, so it would add code without any benefit.
- **No review stars (`AggregateRating`).** There are no real reviews to show, and invented ratings break Google's guidelines.
- **No keyword stuffing or hidden text.** The page is written for older visitors first; the same plain text works for search and AI.

---

## 5. How I would measure whether AI tools cite the page

| What | How | Details |
|---|---|---|
| **Prompt checks** | Once a month, ask the same prompts in ChatGPT (search on), Perplexity and Google (AI Overview), and log in a sheet whether the page is cited, linked or quoted | "How do I get started with Bloom Home Services?" · "Home care in Bloomfield North" · "Does Bloom Home Services take Support at Home funding?" · "How soon can Bloom Home Services start?" |
| **Visits from AI tools** | GA4 → Reports → Acquisition → Traffic acquisition, filter "Session source" | `chatgpt.com`, `perplexity.ai`, `gemini.google.com`, `copilot.microsoft.com` |
| **Search impressions** | Search Console → Performance, filter to this page | Impressions and clicks for "get started" and area queries; a rise in impressions without clicks often means an AI Overview is answering from the page |
| **AI crawler visits** | Server access logs (cPanel → Metrics → Raw Access) | `grep -E "GPTBot\|OAI-SearchBot\|PerplexityBot\|ClaudeBot\|Google-Extended" access.log` |
| **Structured data health** | Search Console → Enhancements, and the Rich Results Test after every change | FAQ and LocalBusiness read without errors |
| **Speed** | PageSpeed Insights (mobile) after every change | Mobile screenshot: [screenshots/mobile.png](screenshots/mobile.png) |
