#!/usr/bin/env python3
"""Gate Shopify theme traps that silently 404 a storefront:
- section/block/preset schema names > 25 chars
- range setting units other than px/%/s (or absent)
- invalid JSON in config/templates/locales and {% schema %} blocks
Usage: validate-shopify.py [theme-dir]  (default: shopify)
"""
import json, re, sys
from pathlib import Path

root = Path(sys.argv[1] if len(sys.argv) > 1 else "shopify")
errors = []

def load_json(text, where):
    text = re.sub(r"/\*.*?\*/", "", text, flags=re.S)  # Shopify allows comments
    try:
        return json.loads(text)
    except json.JSONDecodeError as e:
        errors.append(f"{where}: invalid JSON ({e})")
        return None

def check_settings(settings, where):
    for s in settings or []:
        if isinstance(s, dict) and s.get("type") == "range" and "unit" in s:
            if s["unit"] not in ("px", "%", "s"):
                errors.append(f"{where}: range '{s.get('id')}' unit '{s['unit']}' not allowed (px/%/s or omit)")

def check_name(name, where, kind):
    if name and len(name) > 25:
        errors.append(f"{where}: {kind} name '{name}' is {len(name)} chars (max 25)")

for p in sorted(root.rglob("*.json")):
    data = load_json(p.read_text(errors="replace"), str(p))
    if p.name == "settings_schema.json" and isinstance(data, list):
        for group in data:
            if isinstance(group, dict):
                check_settings(group.get("settings"), str(p))

for p in sorted((root / "sections").glob("*.liquid")):
    m = re.search(r"\{%-?\s*schema\s*-?%\}(.*?)\{%-?\s*endschema\s*-?%\}", p.read_text(errors="replace"), re.S)
    if not m:
        continue
    schema = load_json(m.group(1), str(p))
    if not isinstance(schema, dict):
        continue
    check_name(schema.get("name"), str(p), "section")
    check_settings(schema.get("settings"), str(p))
    for b in schema.get("blocks") or []:
        if isinstance(b, dict):
            check_name(b.get("name"), str(p), "block")
            check_settings(b.get("settings"), str(p))
    for preset in schema.get("presets") or []:
        if isinstance(preset, dict):
            check_name(preset.get("name"), str(p), "preset")

if errors:
    print("\n".join(errors)); sys.exit(1)
print(f"Shopify theme validation OK ({root})")
