#!/usr/bin/env python3
"""Build the plugin zip from the committed files (git archive).

    python bin/build.py github   -> dist/dark-mode-stats.zip        (with GitHub updater)
    python bin/build.py wporg    -> dist/dark-mode-stats-wporg.zip  (for WordPress.org)
    python bin/build.py notes    -> prints this version's changelog from readme.txt

Options:
    --tag vX.Y.Z   fail unless the tag matches the plugin version (used by CI)

Files marked export-ignore in .gitattributes (CI, scripts, README.md) are left out.
The WordPress.org build also drops the GitHub updater and the "Update URI" header,
which the plugin directory does not allow.
"""
import io
import os
import re
import subprocess
import sys
import zipfile

SLUG = "dark-mode-stats"
MAIN = f"{SLUG}/{SLUG}.php"
UPDATER = f"{SLUG}/includes/class-dark-mode-stats-github-updater.php"
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def git_archive():
    data = subprocess.run(
        ["git", "archive", "--format=zip", f"--prefix={SLUG}/", "HEAD"],
        cwd=ROOT, check=True, capture_output=True,
    ).stdout
    return zipfile.ZipFile(io.BytesIO(data))


def header(text, name):
    m = re.search(rf"^[ \t/*#@]*{re.escape(name)}:\s*(.+)$", text, re.M | re.I)
    return m.group(1).strip() if m else ""


def changelog(readme, version):
    m = re.search(rf"^= {re.escape(version)} =\n(.*?)(?=^= |^== |\Z)", readme, re.M | re.S)
    return m.group(1).strip() if m else ""


def main():
    args = sys.argv[1:]
    mode = args[0] if args else "github"
    tag = args[args.index("--tag") + 1] if "--tag" in args else ""

    src = git_archive()
    main_php = src.read(MAIN).decode("utf-8")
    readme = src.read(f"{SLUG}/readme.txt").decode("utf-8")
    version = header(main_php, "Version")

    if mode == "notes":
        print(changelog(readme, version) or f"Dark Mode Stats {version}")
        return

    errors = []
    if header(readme, "Stable tag") != version:
        errors.append(f"readme Stable tag {header(readme, 'Stable tag')!r} != Version {version!r}")
    if f"'DARK_MODE_STATS_VERSION', '{version}'" not in main_php:
        errors.append("DARK_MODE_STATS_VERSION does not match the Version header")
    if tag and tag.lstrip("vV") != version:
        errors.append(f"tag {tag!r} != Version {version!r}")
    if not changelog(readme, version):
        errors.append(f"no '= {version} =' entry in the readme changelog")
    if errors:
        sys.exit("build failed:\n  " + "\n  ".join(errors))

    os.makedirs(os.path.join(ROOT, "dist"), exist_ok=True)
    out = os.path.join(ROOT, "dist", f"{SLUG}.zip" if mode == "github" else f"{SLUG}-wporg.zip")
    with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as dst:
        for info in src.infolist():
            if info.is_dir():
                continue
            data = src.read(info.filename)
            if mode == "wporg":
                if info.filename == UPDATER:
                    continue
                if info.filename == MAIN:
                    data = re.sub(rb"^ \* Update URI:.*\n", b"", data, flags=re.M)
            dst.writestr(info.filename, data)
    names = zipfile.ZipFile(out).namelist()
    print(f"{out}: version {version}, {len(names)} files")


if __name__ == "__main__":
    main()
