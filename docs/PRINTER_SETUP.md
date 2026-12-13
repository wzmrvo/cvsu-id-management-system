# HID FARGO HDP6600 Printer Setup & Test Checklist

> **Important:** Hardware printing against a physical HID FARGO HDP6600 has **not** been executed in this environment. Complete this checklist on the staff workstation before production use.

## 1. Offline Driver & Utility Installation
1. On an internet-connected PC, download the **HID FARGO HDP6600 Windows Driver** and **FARGO Workbench** from `hidglobal.com/drivers`.
2. Copy the installer to a USB flash drive and install it offline on the Windows 10/11 staff workstation.
3. Connect the HDP6600 via **USB 2.0** or local **Ethernet (100 Mbps)** and confirm it appears in **Windows Printers & Scanners** (default name in `.env`: `PRINTER_NAME="HID FARGO HDP6600"`).

## 2. Driver & Card Size Configuration
1. Open **Printing Preferences** for the HID FARGO HDP6600:
   - Card Size: **CR-80** (`85.60 mm × 53.98 mm` / `53.98 mm × 85.60 mm` portrait).
   - Orientation: **Portrait** (matches `CardTemplate` v1).
   - Confirm whether **Dual-Sided (Duplex)** and **LMX Lamination** modules are physically installed on the unit. If single-sided only, print Front first, flip card manually, and print Back.
2. Check margins, full-bleed edge-to-edge settings, and **Color Assist** in FARGO Workbench.

## 3. Browser Print Path (`BrowserPrintDriver`)
1. Open the generated CR80 PDF or print preview in Chrome/Edge.
2. In the OS print dialog:
   - Printer: **HID FARGO HDP6600**
   - Scale: **100% (Actual Size)** — never "Fit to Page"
   - Margins: **None**
   - Headers & Footers: **Unchecked**
3. Optional: Launch Chrome with `--kiosk-printing` on a dedicated desk workstation to skip the print dialog.
4. After physical output, click **Printed OK** (or **Failed / Spoiled** with a reason) in the Registrar portal.

## 4. Local Print Agent Path (`tools/print-agent/agent.mjs`)
1. Create a `PrintAgent` record in the database (Admin generates token; `token_hash` is stored as SHA-256).
2. Confirm **SumatraPDF.exe** installation path and license on the workstation (or configure `PRINT_CMD`).
3. Test with `--dry-run` first:
   ```powershell
   $env:SERVER_URL="http://cvsu-id-management-system.test"
   $env:AGENT_TOKEN="<plain-token>"
   node tools/print-agent/agent.mjs --dry-run
   ```
4. Verify the PDF lands in `dry-run-output/` with exact CR80 dimensions before running live.

## 5. Questions to Confirm with HID / Supplier
- Is the unit equipped with the **dual-sided flipper** and **LMX lamination** module?
- Which exact PVC / Composite PVC card stock and HDP film/ribbon part numbers are stocked?
- Are driver and firmware versions matched per HID's concurrency requirement?
