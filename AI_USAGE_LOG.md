# AI Usage Log — Adiyat Shaik (24141060)

> **Important:** Every file listed below was built with AI assistance, and **I (Adiyat Shaik, not the AI) must be able to explain every line of every file listed**.

## Landing Page Simplification (`landing-simplify`)
- **What was generated:** Single-screen light-theme landing page ([landing.blade.php](resources/views/landing.blade.php)) and layout ([layouts/landing.blade.php](resources/views/layouts/landing.blade.php)), Tailwind light-theme tokens and `Unbounded` display font in `tailwind.config.js`, cleaned `resources/css/app.css`, and landing page tests in `tests/Feature/ExampleTest.php`; removed unused dark-theme partials and `public/images/landing/hero-telemetry-map.png`.
- **What I must explain:** How `LandingController::index()` renders `landing.blade.php` via `LandingLayout`, how `@auth` / `@else` toggles between `Dashboard` and `Login`/`Register` in the top bar, how the responsive two-column hero and overlapping CSS/SVG cards avoid horizontal overflow at 375px, and why the old dark-theme tokens were safe to remove.
