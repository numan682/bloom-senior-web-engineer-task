# SEO, AEO and GEO: Get Started page

Live page: https://dev.jhnuman.com/
PageSpeed Insights (mobile): **100** Performance, **100** Accessibility, **100** Best Practices, **100** SEO ([screenshot](screenshots/pagespeed-mobile.png))

## SEO
- Title: "Get started with Bloom Home Services | Home care in Bloomfield"
- Meta description: "Get started with Bloom Home Services: book a free 20-minute intro call or ask us to call you back. Services usually start within 1–2 weeks. Call 1800 160 401."
- One H1, then H2 sections and H3 questions.
- Fast on mobile: 3 KB AVIF hero (preloaded, fixed size, no layout jump), inline CSS, no jQuery, no web fonts.
- Older visitors: 20px text, large buttons, strong contrast, click-to-call "Call 1800 160 401" in the header.

## AEO
- The intro answers "How do I get started with Bloom?" in three sentences: book a free 20-minute intro call or a callback, a Care Adviser checks needs and funding, services start within 1–2 weeks.
- Five short FAQ answers (cost, funding, areas, start time, services), always visible.

## GEO
- JSON-LD: `LocalBusiness` (phone, address, hours, areas served: Bloomfield North, Bloomfield South, Riverside), `WebPage` and `FAQPage`.
- The FAQ and its schema come from the same list, and every fact matches the knowledge base.

## Not done
No prices. Costs depend on the care plan, and a made-up price would be repeated by AI tools as fact.

## Measuring AI citations
- Monthly, ask ChatGPT, Perplexity and Google the same questions (e.g. "How do I get started with Bloom Home Services?") and note if the page is cited.
- GA4 visits from chatgpt.com and perplexity.ai.
- Visits from GPTBot and PerplexityBot in the server logs.
