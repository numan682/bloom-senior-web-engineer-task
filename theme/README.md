# Bloom theme (Part 4)

A classic theme written from scratch: no page builder, no jQuery, no block CSS on the front end.

- `page-get-started.php`: the Get Started template (hero, intro, steps, `[bloom_intake]` form, FAQ, JSON-LD)
- `functions.php`: setup, inline CSS, meta description from the excerpt, custom title from the `seo_title` custom field
- `header.php` / `footer.php`: click-to-call header; footer with name, address and phone
- `assets/`: hero image at 480/800/1200px in AVIF and WebP (3–10 KB each)

## Set up the page

1. Activate the **Bloom** theme and the **Bloom Intake Form** plugin.
2. Create a page "Get started with Bloom Home Services". Template: **Get Started**.
3. Put the meta description in the page **Excerpt**, and add a custom field `seo_title`.

## Assumptions

- **The address is a placeholder** (10 Example Street, Bloomfield NSW 2000): the knowledge base has no address. Change it in `bloom_business()` in `functions.php`.
- **The hero is an illustration** I made, because the test pack has no photos. A real photo would go through the same AVIF/WebP `srcset` setup.
- **The tel: link uses `1800160401` without +61**, because 1800 numbers can't be dialled from overseas.
- **The page copy and FAQ are in the template**, so the visible FAQ and the FAQ schema always match. Moving them to editable fields (ACF or a block pattern) would be the next step.
