#!/usr/bin/env python3
"""Safely repair the certificate presentation in a NASRICT Laravel project."""
from __future__ import annotations

import argparse
import datetime as dt
import re
import shutil
import sys
from pathlib import Path

def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--project", required=True, help="Laravel project folder")
    args = parser.parse_args()

    project = Path(args.project).expanduser().resolve()
    target = project / "public" / "nasrict-interface.html"
    css_file = Path(__file__).with_name("certificate-layout.css")

    if not project.is_dir():
        print(f"STOP: Project folder does not exist: {project}")
        return 2
    if not target.is_file() or not css_file.is_file():
        print("STOP: Missing public/nasrict-interface.html or certificate-layout.css.")
        return 2

    original = target.read_text(encoding="utf-8")
    css = css_file.read_text(encoding="utf-8").strip()

    # Require a single named block from the previous certificate patch.
    pattern = re.compile(
        r'(<style\s+id=["\']nasrict-certificate-reference-layout["\']\s*>).*?(</style>)',
        re.I | re.S
    )
    found = list(pattern.finditer(original))
    if len(found) != 1:
        print(f"STOP: Expected one certificate layout block; found {len(found)}.")
        return 3

    start_marker = "  // Qoraal kasta oo hal sadar ah si otomaatig ah ayuu isu yareeyaa haddii uu dheeraado."
    replacement_marker = "  // Certificate text sizes are controlled by the proportional reference CSS."
    end_marker = "  $('edit-cert').onclick="
    font_block_present = original.count(start_marker) == 1
    font_block_already_fixed = (
        original.count(start_marker) == 0
        and original.count(replacement_marker) == 1
        and "$('print-cert').onclick=()=>window.print();" in original
    )
    if (not font_block_present and not font_block_already_fixed) or original.count(end_marker) < 1:
        print("STOP: Could not safely identify the certificate font sizing block.")
        return 3

    # Create a complete backup outside the Git worktree.
    stamp = dt.datetime.now().strftime("%Y%m%d-%H%M%S")
    backup_dir = project.parent / f"{project.name}-certificate-layout-backup-{stamp}"
    backup_file = backup_dir / "public" / "nasrict-interface.html"
    backup_file.parent.mkdir(parents=True, exist_ok=False)
    shutil.copy2(target, backup_file)

    # Replace exactly the CSS block.
    match = found[0]
    updated = (
        original[:match.start(1)]
        + match.group(1) + "\n" + css + "\n" + match.group(2)
        + original[match.end(2):]
    )

    # Re-find offsets after CSS length changed. This also supports safe re-runs.
    start = updated.find(start_marker)
    end = updated.find(end_marker, start + len(start_marker)) if start >= 0 else -1
    if start >= 0:
        if end < 0 or updated.find(start_marker, start + 1) >= 0:
            print("STOP: Could not safely re-locate font auto-fit code. Original kept.")
            return 4
        # Disable JS font shrinking. Typography now scales from the layout width.
        updated = (
            updated[:start]
            + replacement_marker + "\n"
              "  $('print-cert').onclick=()=>window.print();\n"
            + updated[end:]
        )
    elif updated.count(replacement_marker) != 1 or "$('print-cert').onclick=()=>window.print();" not in updated:
        print("STOP: Font sizing block is not in a known safe state. Original kept.")
        return 4

    # Match the legal notice wording shown in the user's approved reference image.
    old_notice = "Iib, hibo, dhaxal, wareejin ama isbeddel ku yimaadda dhisme ama dhul waa in lagu wargeliyaa hay’adda awoodda u leh si diiwaanka loo cusboonaysiiyo."
    reference_notice = "Haddii, hibo, dhaxal, wareejin ama isbeddel ku yimaadda dhisme ama dhul waa in lagu wargeliyaa hay’adda awoodda u leh si diiwaanka loo cusboonaysiiyo."
    if updated.count(old_notice) == 1:
        updated = updated.replace(old_notice, reference_notice, 1)
    elif updated.count(reference_notice) != 1:
        print("STOP: Could not safely identify the legal notice text to match the supplied reference.")
        print("Original HTML was not changed.")
        return 5

    # Correct the Code 128 run-width calculation for lowercase space-width symbols.
    old_barcode_width = "const width=(ch.toUpperCase().charCodeAt(0)-(ch===ch.toUpperCase()?64:96))*module;"
    new_barcode_width = "const width=(ch.charCodeAt(0)-(ch===ch.toUpperCase()?64:96))*module;"
    if updated.count(old_barcode_width) == 1:
        updated = updated.replace(old_barcode_width, new_barcode_width, 1)
    elif updated.count(new_barcode_width) != 1:
        print("STOP: Could not safely identify the Code 128 width calculation.")
        print("Original HTML was not changed.")
        return 5

    # Guard against accidental changes to data/API behaviour.
    required = [
        'id="nasrict-certificate-reference-layout"',
        "api/locations/public",
        "function openLetter(id)",
        "function renderNasrictBarcode",
        "Haddii, hibo, dhaxal, wareejin ama isbeddel ku yimaadda dhisme ama dhul",
        "ch.charCodeAt(0)-(ch===ch.toUpperCase()?64:96)",
        "const persistGeo=",
        "const persist="
    ]
    missing = [token for token in required if token not in updated]
    if missing:
        print("STOP: Safety check failed, missing: " + ", ".join(missing))
        print("Original HTML was not changed.")
        return 5

    # Commit atomically to the one intended file.
    temp = target.with_suffix(target.suffix + ".tmp")
    temp.write_text(updated, encoding="utf-8")
    temp.replace(target)

    print("CERTIFICATE LAYOUT REPAIR INSTALLED")
    print(f"Updated: {target}")
    print(f"Backup: {backup_file}")
    print("Changed: certificate layout CSS, reference legal notice, Code 128 width and font auto-fit.")
    print("Preserved: certificate record fields, labels, photos, QR/barcode generator, edit/delete actions, Neon locations API and local data logic.")
    print("No database migrations or database writes were run.")
    return 0

if __name__ == "__main__":
    sys.exit(main())
