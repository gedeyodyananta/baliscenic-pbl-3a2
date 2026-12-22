# Homepage wireframe generator

Run the commands from this directory while the local Bali Scenic app is running. The default source is http://127.0.0.1:8775/. Set BALI_WIREFRAME_URL to select a different local homepage URL.

```text
npm ci
npx playwright install chromium
npx vite --host 127.0.0.1 --port 8777 --strictPort
```

In a second terminal in this directory, run the following commands in order.

```text
node measure.cjs
node run.cjs
node compare.cjs
```

The scripts measure the rendered homepage, reopen the native scene in Excalidraw, produce the 2× PNG, and check the exported geometry and grayscale pixels. The final script crops the full export along the measured section boundaries and writes the comparison. The current capture is scoped to the desktop homepage.

## Academic batch

Use an isolated local application with synthetic records. Prepare a customer account and an administrator account, plus booking records covering unpaid, verified, and other distinct detail states. The route and fixture record selections are in pages.psv. The browser blocks outbound requests except those on the local host and the listed font and static asset CDNs. The batch opens pages and signs in using the normal UI. It does not submit bookings, payments, reviews, or administrative changes.

Set BALI_BATCH_URL if the fixture server is not at http://127.0.0.1:8784. Supply BALI_ADMIN_USER, BALI_ADMIN_PASSWORD, BALI_CUSTOMER_USER and BALI_CUSTOMER_PASSWORD through your local environment. Do not place credentials in the manifest. With the Vite viewer running as described above, run the following in this directory.

```text
node batch.cjs
node index-report.cjs
```

BALI_BATCH_FILTER accepts comma-separated page slugs for retries. BALI_BATCH_OUTPUT optionally sets the export directory. The batch writes matching prototype and wireframe PNGs, native scenes, and a verification record for each group. The index command checks the final PNG dimensions and generates the Indonesian report captions.
