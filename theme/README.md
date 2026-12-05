# Bloom theme (Part 4)

A classic theme written from scratch: no page builder, no jQuery, no block CSS on the front end.

- `page-get-started.php`: the Get Started template (hero, intro, steps, `[bloom_intake]` form, FAQ, JSON-LD)
- `functions.php`: setup, inline CSS, meta description on every page (excerpt first, then fallbacks), custom title from the `seo_title` custom field
- `header.php` / `footer.php`: click-to-call header; footer with name, address and phone
- `assets/`: hero image at 480/800/1200px in AVIF and WebP (3–10 KB each)

## Mobile screenshot

Live page at https://dev.jhnuman.com/ on a 390px-wide phone screen (iPhone 14 size).

| Above the fold | Full page |
|---|---|
| <img src="screenshots/mobile.png" alt="Get Started page on mobile, above the fold: header with click-to-call button, H1, intro answer, two large buttons and the hero image" width="300"> | <img src="screenshots/mobile-full.png" alt="Full Get Started page on mobile: hero, how it works, intake form, common questions and footer" width="300"> |

## PageSpeed Insights (mobile)

Mobile: **100** Performance, **100** Accessibility, **100** Best Practices, **100** SEO (report from 6 Dec 2026, https://dev.jhnuman.com/).

<img src="screenshots/pagespeed-mobile.png" alt="PageSpeed Insights mobile report for dev.jhnuman.com: 100 for Performance, Accessibility, Best Practices and SEO" width="600">

## Set up the page

1. Activate the **Bloom** theme and the **Bloom Intake Form** plugin.
2. Create a page "Get started with Bloom Home Services". Template: **Get Started**.
3. Optional: put a custom meta description in the page **Excerpt**, and a custom `<title>` in a custom field `seo_title`. Without an excerpt, the Get Started template uses its own description, other pages use the start of their content, and the blog uses the site tagline.

## Assumptions

- **The address is a placeholder** (10 Example Street, Bloomfield NSW 2000): the knowledge base has no address. Change it in `bloom_business()` in `functions.php`.
- **The hero is an illustration** I made, because the test pack has no photos. A real photo would go through the same AVIF/WebP `srcset` setup.
- **The tel: link uses `1800160401` without +61**, because 1800 numbers can't be dialled from overseas.
- **The page copy and FAQ are in the template**, so the visible FAQ and the FAQ schema always match. Moving them to editable fields (ACF or a block pattern) would be the next step.
