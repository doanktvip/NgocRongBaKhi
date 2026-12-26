#!/usr/bin/env python3
"""
Auto-generator for ai_agent/generated/ (NgocRongBaKhi).
Scans live NroBaKhi (Java 21) and WebBaKhi (PHP 8.x MVC) source code
so AI Agent maps are always 100% accurate without wasting tokens.
Pure Python 3 stdlib — zero external dependencies.
"""
import datetime
import os
import re
import sys

SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
AI_DIR = os.path.dirname(SCRIPT_DIR)
REPO_ROOT = os.path.dirname(AI_DIR)
GEN_DIR = os.path.join(AI_DIR, "generated")

if len(sys.argv) > 1 and os.path.isdir(sys.argv[1]):
    REPO_ROOT = os.path.abspath(sys.argv[1])
if len(sys.argv) > 2:
    GEN_DIR = os.path.abspath(sys.argv[2])

os.makedirs(GEN_DIR, exist_ok=True)
NOW = datetime.datetime.now().strftime("%Y-%m-%d %H:%M:%S")


def write_md(filename: str, content: str) -> None:
    path = os.path.join(GEN_DIR, filename)
    with open(path, "w", encoding="utf-8", newline="\n") as f:
        f.write(content)
    print(f"[OK] {path} ({os.path.getsize(path)} B)")


def generate_java_map() -> None:
    java_root = os.path.join(REPO_ROOT, "ToolCaiGameV3", "Source", "NroBaKhi")
    src_dir = os.path.join(java_root, "src")
    lib_dir = os.path.join(java_root, "lib")
    if not os.path.isdir(src_dir):
        print(f"[SKIP] Java src not found: {src_dir}")
        return

    java_files = []
    pkg_counts = {}
    large_files = []

    for dp, dn, fns in os.walk(src_dir):
        dn.sort()
        for f in sorted(fns):
            if not f.endswith(".java"):
                continue
            full = os.path.join(dp, f)
            rel = os.path.relpath(full, src_dir).replace("\\", "/")
            with open(full, encoding="utf-8", errors="ignore") as fh:
                lines = fh.readlines()
            n_lines = len(lines)
            java_files.append((rel, n_lines))
            pkg = os.path.dirname(rel).replace("/", ".") or "(default)"
            pkg_counts.setdefault(pkg, []).append((f, n_lines))
            if n_lines >= 500:
                large_files.append((n_lines, rel, lines))

    jars = sorted(j for j in os.listdir(lib_dir) if j.endswith(".jar")) if os.path.isdir(lib_dir) else []

    # Extract LocalAdminApi endpoints
    admin_api = os.path.join(src_dir, "nro", "server", "admin", "LocalAdminApi.java")
    endpoints = []
    if os.path.isfile(admin_api):
        txt = open(admin_api, encoding="utf-8", errors="ignore").read()
        for m in re.finditer(r'case\s+"(/api/admin/[^"]+)"\s*->\s*([^;]+);', txt):
            endpoints.append(("POST", m.group(1), m.group(2).strip()))
        if '"/api/admin/health"' in txt:
            endpoints.insert(0, ("GET", "/api/admin/health", "AdminServerHandler.health()"))

    out = [
        f"# java_map.md — Bản Đồ Tự Động `NroBaKhi` (Auto-Generated)",
        f"",
        f"> **Cập nhật tự động:** `{NOW}` | **Tổng số file Java:** `{len(java_files)}` | **JARs trong `lib/`:** `{len(jars)}`",
        f"> Không sửa tay file này. Chạy `ai_agent/scripts/refresh_context.bat` (hoặc `python ai_agent/scripts/refresh_context.py`) để cập nhật lại.",
        f"",
        f"## 1. Danh Sách `.jar` Thực Tế Trong `NroBaKhi/lib/` ({len(jars)} files)",
        "- " + ", ".join(f"`{j}`" for j in jars) if jars else "- *(Không tìm thấy)*",
        "",
        f"## 2. Endpoint `LocalAdminApi.java` ({len(endpoints)} routes)",
        "| Method | Endpoint | Handler |",
        "| :--- | :--- | :--- |",
    ]
    for meth, ep, h in endpoints:
        out.append(f"| `{meth}` | `{ep}` | `{h}` |")

    out.extend([
        "",
        f"## 3. Phân Bố Package (`src/nro/` — {len(pkg_counts)} packages)",
        "| Package | Số file | File lớn nhất (dòng) |",
        "| :--- | :---: | :--- |",
    ])
    for pkg in sorted(pkg_counts.keys()):
        items = pkg_counts[pkg]
        top = max(items, key=lambda x: x[1])
        out.append(f"| `{pkg}` | {len(items)} | `{top[0]}` ({top[1]}) |")

    # Large files (>500 lines) with method line index
    out.extend([
        "",
        f"## 4. Chỉ Mục Hàm Cho Các File Java Lớn (≥ 500 dòng — {len(large_files)} files)",
        "> Dùng bảng này để đọc đúng `StartLine..EndLine`, không đọc toàn bộ file.",
        "",
    ])
    method_pat = re.compile(
        r"^\s*(?:public|protected|private)\s+(?:static\s+)?(?:synchronized\s+)?(?:final\s+)?"
        r"[\w<>\[\], ?]+\s+([a-zA-Z_][a-zA-Z0-9_]*)\s*\([^;]*$"
    )
    large_files.sort(reverse=True)
    for n_lines, rel, lines in large_files[:30]:
        out.append(f"### `{rel}` ({n_lines} dòng)")
        methods = []
        for idx, line in enumerate(lines, 1):
            m = method_pat.match(line)
            if m:
                name = m.group(1)
                if name not in ("if", "for", "while", "switch", "catch", "return", "new"):
                    methods.append(f"`{name}` (L{idx})")
        if methods:
            out.append("- " + ", ".join(methods[:40]) + (" ..." if len(methods) > 40 else ""))
        else:
            out.append("- *(Chủ yếu là hằng số / dữ liệu tĩnh — dùng `grep` theo tên hằng số)*")
        out.append("")

    write_md("java_map.md", "\n".join(out))


def generate_web_map() -> None:
    web_root = os.path.join(REPO_ROOT, "ToolCaiGameV3", "Source", "WebBaKhi")
    app_dir = os.path.join(web_root, "app")
    if not os.path.isdir(app_dir):
        print(f"[SKIP] WebBaKhi app not found: {app_dir}")
        return

    layers = {}
    total_php = 0
    for dp, dn, fns in os.walk(app_dir):
        dn.sort()
        rel_dir = os.path.relpath(dp, app_dir).replace("\\", "/")
        for f in sorted(fns):
            if f.endswith(".php"):
                total_php += 1
                layers.setdefault(rel_dir, []).append(f[:-4])

    tests_dir = os.path.join(web_root, "tests", "Unit")
    unit_tests = sorted(f[:-4] for f in os.listdir(tests_dir) if f.endswith(".php")) if os.path.isdir(tests_dir) else []

    js_dir = os.path.join(web_root, "public", "assets", "js")
    js_count = 0
    if os.path.isdir(js_dir):
        for _, _, fns in os.walk(js_dir):
            js_count += sum(1 for f in fns if f.endswith(".js"))

    # Parse GameSyncQueue::MODULES
    sync_file = os.path.join(app_dir, "Services", "Admin", "GameSyncQueue.php")
    sync_modules = []
    if os.path.isfile(sync_file):
        stxt = open(sync_file, encoding="utf-8", errors="ignore").read()
        for m in re.finditer(r"'([a-z0-9_]+)'\s*=>\s*\[\s*'label'\s*=>\s*'([^']+)'[^]]*'endpoint'\s*=>\s*'([^']+)'", stxt, re.S):
            sync_modules.append((m.group(1), m.group(2), m.group(3)))

    # Parse routes/web.php
    routes_file = os.path.join(web_root, "routes", "web.php")
    routes = []
    if os.path.isfile(routes_file):
        rtxt = open(routes_file, encoding="utf-8", errors="ignore").read()
        for m in re.finditer(r"Router::(get|post|put|delete)\(\s*'([^']+)'\s*,\s*\[([^,\]]+)::class\s*,\s*'([^']+)'\]", rtxt):
            routes.append((m.group(1).upper(), m.group(2), f"{m.group(3)}::{m.group(4)}"))

    out = [
        f"# web_map.md — Bản Đồ Tự Động `WebBaKhi` (Auto-Generated)",
        f"",
        f"> **Cập nhật tự động:** `{NOW}` | **File PHP trong `app/`:** `{total_php}` | **Unit Tests:** `{len(unit_tests)}` | **File JS:** `{js_count}`",
        f"> Không sửa tay file này. Chạy `ai_agent/scripts/refresh_context.bat` để cập nhật lại.",
        f"",
        f"## 1. Các Tầng Lớp Trong `app/`",
    ]
    for layer in sorted(layers.keys()):
        out.append(f"- **`app/{layer}` ({len(layers[layer])}):** " + ", ".join(f"`{c}`" for c in layers[layer]))

    out.extend([
        "",
        f"## 2. Thứ Tự Module Đồng Bộ (`GameSyncQueue::MODULES` — {len(sync_modules)} modules)",
        "| Key | Nhãn | Endpoint Java |",
        "| :--- | :--- | :--- |",
    ])
    for k, lbl, ep in sync_modules:
        out.append(f"| `{k}` | {lbl} | `{ep}` |")

    out.extend([
        "",
        f"## 3. Unit Test Suites (`tests/Unit/` — {len(unit_tests)} suites)",
        "- " + ", ".join(f"`{t}`" for t in unit_tests),
        "",
        f"## 4. Danh Sách Route (`routes/web.php` — {len(routes)} routes)",
        "| Method | Path (trong group tương ứng) | Controller::Action |",
        "| :--- | :--- | :--- |",
    ])
    for meth, path, action in routes:
        out.append(f"| `{meth}` | `{path}` | `{action}` |")

    write_md("web_map.md", "\n".join(out))


def generate_db_tables() -> None:
    sql_candidates = []
    search_root = os.path.join(REPO_ROOT, "ToolCaiGameV3")
    if os.path.isdir(search_root):
        for dp, dn, fns in os.walk(search_root):
            dn[:] = [d for d in dn if d not in ("vendor", "node_modules", ".git", "storage")]
            for f in sorted(fns):
                if f.endswith(".sql") and ("common" in f.lower() or "nrobakhi" in f.lower()):
                    sql_candidates.append(os.path.join(dp, f))

    out = [
        f"# db_tables.md — Danh Sách Bảng Tự Động Từ SQL Dump (Auto-Generated)",
        f"",
        f"> **Cập nhật tự động:** `{NOW}`",
        f"> Chi tiết index `[0]..[N]` của 39 cột mảng JSON trong bảng `player` & `clan` xem tại `ai_agent/context/db_json_schema.md`.",
        f"",
    ]

    if not sql_candidates:
        out.append("*(Chưa tìm thấy file `.sql` dump trong `ToolCaiGameV3/` — khi có file `nrobakhi_common.sql`, chạy lại `refresh_context.bat` để tự trích xuất danh sách bảng & cột.)*")
        write_md("db_tables.md", "\n".join(out))
        return

    tbl_pat = re.compile(r"CREATE TABLE(?:\s+IF NOT EXISTS)?\s+`?([a-zA-Z0-9_]+)`?\s*\((.*?)\)\s*ENGINE", re.S | re.I)
    col_pat = re.compile(r"^\s*`([a-zA-Z0-9_]+)`\s+([^\s,]+)", re.M)

    for sql_path in sql_candidates[:4]:
        rel = os.path.relpath(sql_path, REPO_ROOT).replace("\\", "/")
        txt = open(sql_path, encoding="utf-8", errors="ignore").read()
        matches = list(tbl_pat.finditer(txt))
        out.append(f"## File `{rel}` ({len(matches)} bảng)")
        out.append("")
        for m in matches:
            tname = m.group(1)
            cols = [f"`{cm.group(1)}` ({cm.group(2)})" for cm in col_pat.finditer(m.group(2))]
            out.append(f"- **`{tname}`** ({len(cols)} cột): " + ", ".join(cols))
        out.append("")

    write_md("db_tables.md", "\n".join(out))


if __name__ == "__main__":
    generate_java_map()
    generate_web_map()
    generate_db_tables()
