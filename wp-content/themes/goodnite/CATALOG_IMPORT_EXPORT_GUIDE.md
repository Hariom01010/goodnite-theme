# Goodnite India — Product Catalog Import & Export Guide (Client Handover)

This guide explains how your team can update prices, edit mattress details, add new mattresses, and export backups using Microsoft Excel or Google Sheets — directly inside WordPress.

You do **not** need WooCommerce's complex 170+ column meta CSV format, custom code, or any external tools.

---

## Where to Find the Tool

1. Log in to **WordPress Admin**.
2. In the left sidebar, click **Products → Goodnite Import / Export**.

You will see three tabs:
- **1. Import Spreadsheet** — Upload an Excel (`.xlsx`) or CSV (`.csv`) file and preview changes before importing.
- **2. Export & Template** — Download your live website catalog or grab a blank starter template.
- **3. Handover Guide** — Built-in quick reference inside WordPress.

---

## How to Update Existing Prices or Mattress Details

1. Go to **Products → Goodnite Import / Export → 2. Export & Template**.
2. Click **Download Excel (.xlsx)** (or CSV).
3. Open the downloaded file in Microsoft Excel or Google Sheets.
4. Edit the values you want to change (for example, `Price (INR)`, `Starting Price (INR)`, `Comfort Feel`, `Layer 1..10`, `Tech Card 1..6`, or `FAQ 1..5`).
   - **Important:** Do **not** change the `Product ID` column (e.g. `kayler`, `dream-maker`) on existing mattresses — that keeps your product URLs, photos, and videos linked.
5. Save the file as `.xlsx` (or `.csv`).
6. Go to **1. Import Spreadsheet**, choose your file, keep all three checkboxes checked:
   - `Update existing mattresses matched by Product ID / slug`
   - `Preserve existing product photos, icons, and technology videos`
   - `Remove old variations no longer listed in the uploaded sheet`
7. Click **Preview & Validate File**.
8. Review the summary table (products, variation counts, starting prices, and any notices).
9. Click **Run Import Now** and keep the browser tab open until the progress bar reaches **100%**.

---

## How to Add a Brand-New Mattress

1. Either export your current catalog and copy rows from a similar mattress, **or** go to **2. Export & Template** and click **Starter Template (.xlsx)** (which includes a `Field Guide` tab).
2. Give your new mattress a unique `Product Name` (e.g. `Cloud Rest`) and lowercase `Product ID` slug (e.g. `cloud-rest`).
3. Add one row for every size/height/pillow-top/firmness/colour combination you sell:
   - Required columns per row: `Product Name`, `Collection`, `Status`, `Bed Type`, `Length (in)`, `Width (in)`, `Height (in)`, `Height`, `Pillow Top`, `Price (INR)`.
   - Optional variation attributes (only fill when offered on that mattress): `Firmness Option`, `Colour`, `Product SKU`.
   - Product-wide sections (`Comfort Feel`, `Feature Pill 1..4`, `Mattress Material`, `Cover Material`, `Layer 1..10`, `Tech Card 1..6`, `FAQ 1..5`, `Recommended Products`): fill on the product's rows (or copy down cleanly).
4. Set `Status` to:
   - **`In catalogue`** to publish the mattress live on the storefront.
   - **`Coming Soon`** to keep it saved as a **Draft** until you are ready to launch.
5. Upload via **1. Import Spreadsheet → Preview & Validate File → Run Import Now**.
6. Once imported, open the new product under **Products → All Products** to upload its gallery photos, construction diagram, and technology MP4 videos into the WordPress Media Library.

---

## Important Rules & Safety Guarantees

- **Photos & Videos Are Never Lost on Re-Import:** Your `.xlsx` data sheet does not contain images or MP4 videos. Re-importing a price or specification update leaves all WordPress featured images, gallery images, feature icons, construction images, and technology videos intact.
- **`"Needs confirmation"` Placeholders:** If a cell still says `Needs confirmation`, the importer will flag it as a notice in the preview and will **not** overwrite existing finalized copy on the website.
- **Collection Names:** Use `Dreamer Series`, `Love Series`, or `Signature Series` (they automatically map to your Dreamer, Love, and Signature WooCommerce categories).
- **Custom Size Calculator:** Set `Custom Size Rate per sq. inch (INR)` (e.g. `12.55` for standard and `13.26` for Pillow Top rows); the product page calculator updates automatically.
