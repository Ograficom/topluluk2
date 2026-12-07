# Shop address catalog

Source: https://github.com/melihozkara/il-ilce-mahalle-sokak-veritabani at commit 316dbeedf32cae72006114ec1ec5a24a5d546ef1 (README: 06.10.2026, 81 provinces, 973 districts, 73,398 neighborhood records). Only existing JSONL province/district/neighborhood files are used, not the scraper or street dataset.

Run `php artisan shop:import-addresses` once after deploy. It downloads the pinned dataset from GitHub, checks parent IDs and counts, then atomically replaces storage/app/private/shop-addresses.json. Alternatively use `--source=/path/to/local/upstream-checkout` with the same revision. Keep this file on persistent storage. Until the import succeeds, delivery address selection is unavailable; general profile remains usable. Existing free-text addresses are preserved but need neighborhood selection on the next edit. The data verifies administrative hierarchy, not actual residence or deliverability.

No customer data is sent to GitHub. To update the snapshot, review the upstream revision and counts before changing the pinned revision.
