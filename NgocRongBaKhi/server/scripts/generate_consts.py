#!/usr/bin/env python3
"""
Tự động sinh 10 file hằng số Java trong `src/nro/consts/generated/`
từ file dump chuẩn `sql/nrobakhi_common.sql` (Single Source of Truth).

Chạy từ thư mục `ToolCaiGameV3/Source/NroBaKhi/`:
    python scripts/generate_consts.py
"""

from __future__ import annotations

import re
import sys
import unicodedata
from collections import Counter, defaultdict
from pathlib import Path
from typing import Any

ROOT_DIR = Path(__file__).resolve().parent.parent
SQL_PATH = ROOT_DIR.parent / "database" / "schema" / "nrobakhi_common.sql"
OUT_DIR = ROOT_DIR / "src" / "main" / "java" / "nro" / "consts" / "generated"

# Thứ tự hiển thị nhóm trong ItemId.java: Đồ mặc (0..15, 31) rồi Hành trang (16..30)
ITEM_TYPE_ORDER: list[int] = [
    0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 31,
    16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30,
]

ITEM_TYPE_LABELS: dict[int, str] = {
    0: "Áo",
    1: "Quần",
    2: "Găng",
    3: "Giày",
    4: "Rada",
    5: "Cải trang",
    6: "Avatar",
    7: "Giáp tập luyện",
    8: "Đeo lưng",
    9: "Thú cưỡi",
    10: "Linh thú",
    11: "Pet theo sau",
    12: "Sách tuyệt kỹ",
    13: "Danh hiệu",
    14: "Ngọc bội",
    15: "Chân thiên tử",
    31: "Bóng mờ",
    16: "Vĩnh viễn",
    17: "Tiêu hao",
    18: "Hộp quà / Rương",
    19: "Hệ thống (Vàng, Ngọc)",
    20: "Bùa",
    21: "Đá và Sao pha lê",
    22: "Ngọc rồng (1–7s)",
    23: "Sách võ công",
    24: "Thẻ sưu tập",
    25: "Tiền tệ tích lũy",
    26: "Vé và Thẻ dịch vụ",
    27: "Nguyên liệu",
    28: "Nhiệm vụ",
    29: "Sự kiện",
    30: "Cờ PK",
}

JAVA_KEYWORDS = {
    "ABSTRACT", "ASSERT", "BOOLEAN", "BREAK", "BYTE", "CASE", "CATCH", "CHAR",
    "CLASS", "CONST", "CONTINUE", "DEFAULT", "DO", "DOUBLE", "ELSE", "ENUM",
    "EXTENDS", "FINAL", "FINALLY", "FLOAT", "FOR", "GOTO", "IF", "IMPLEMENTS",
    "IMPORT", "INSTANCEOF", "INT", "INTERFACE", "LONG", "NATIVE", "NEW",
    "PACKAGE", "PRIVATE", "PROTECTED", "PUBLIC", "RETURN", "SHORT", "STATIC",
    "STRICTFP", "SUPER", "SWITCH", "SYNCHRONIZED", "THIS", "THROW", "THROWS",
    "TRANSIENT", "TRY", "VOID", "VOLATILE", "WHILE",
}


def to_const_name(raw: str, fallback_prefix: str = "ID") -> str:
    """Chuyển chuỗi tiếng Việt / tên mã thành UPPER_SNAKE_CASE hợp lệ trong Java."""
    s = raw.replace("đ", "d").replace("Đ", "D")
    s = s.replace("+", " PLUS ").replace("%", " PERCENT ")
    s = unicodedata.normalize("NFD", s)
    s = "".join(ch for ch in s if unicodedata.category(ch) != "Mn")
    s = re.sub(r"[^A-Za-z0-9]+", "_", s).strip("_").upper()
    s = re.sub(r"_+", "_", s)
    if not s:
        return fallback_prefix
    if s[0].isdigit():
        s = f"{fallback_prefix}_{s}"
    if s in JAVA_KEYWORDS:
        s = f"{s}_CONST"
    return s


def sanitize_comment(text: str) -> str:
    return re.sub(r"\s+", " ", str(text or "")).strip()


def parse_create_table_columns(sql_text: str) -> dict[str, list[str]]:
    """Trích xuất danh sách cột theo đúng thứ tự từ các lệnh CREATE TABLE."""
    cols_by_table: dict[str, list[str]] = {}
    pattern = re.compile(
        r"CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([a-zA-Z0-9_]+)`?\s*\((.*?)\)\s*ENGINE=",
        re.IGNORECASE | re.DOTALL,
    )
    for m in pattern.finditer(sql_text):
        table = m.group(1)
        body = m.group(2)
        cols: list[str] = []
        for line in body.splitlines():
            line = line.strip()
            if not line or not line.startswith("`"):
                continue
            cm = re.match(r"`([^`]+)`", line)
            if cm:
                cols.append(cm.group(1))
        cols_by_table[table] = cols
    return cols_by_table


def parse_sql_values(values_str: str) -> list[list[Any]]:
    """Parse chuỗi sau `VALUES` thành danh sách tuple/list giá trị Python."""
    rows: list[list[Any]] = []
    n = len(values_str)
    i = 0

    while i < n:
        while i < n and values_str[i] in " \t\r\n,":
            i += 1
        if i >= n or values_str[i] == ";":
            break
        if values_str[i] != "(":
            i += 1
            continue
        i += 1  # skip '('
        row: list[Any] = []
        while i < n:
            while i < n and values_str[i] in " \t\r\n":
                i += 1
            if i >= n:
                break
            ch = values_str[i]
            if ch == "'":
                i += 1
                chars: list[str] = []
                while i < n:
                    c = values_str[i]
                    if c == "\\" and i + 1 < n:
                        nxt = values_str[i + 1]
                        escape_map = {"n": "\n", "r": "\r", "t": "\t", "'": "'", '"': '"', "\\": "\\", "0": "\0"}
                        chars.append(escape_map.get(nxt, nxt))
                        i += 2
                        continue
                    if c == "'" and i + 1 < n and values_str[i + 1] == "'":
                        chars.append("'")
                        i += 2
                        continue
                    if c == "'":
                        i += 1
                        break
                    chars.append(c)
                    i += 1
                row.append("".join(chars))
            else:
                start = i
                while i < n and values_str[i] not in ",)":
                    i += 1
                token = values_str[start:i].strip()
                if token.upper() == "NULL":
                    row.append(None)
                else:
                    try:
                        row.append(int(token))
                    except ValueError:
                        try:
                            row.append(float(token))
                        except ValueError:
                            row.append(token)
            while i < n and values_str[i] in " \t\r\n":
                i += 1
            if i < n and values_str[i] == ",":
                i += 1
                continue
            if i < n and values_str[i] == ")":
                i += 1
                break
        rows.append(row)
    return rows


def extract_table_rows(
    sql_text: str,
    target_tables: set[str],
    create_cols: dict[str, list[str]],
) -> dict[str, list[dict[str, Any]]]:
    """Đọc toàn bộ bản ghi của các bảng mục tiêu từ các lệnh INSERT INTO."""
    result: dict[str, list[dict[str, Any]]] = {t: [] for t in target_tables}
    header_re = re.compile(
        r"INSERT\s+INTO\s+`?([a-zA-Z0-9_]+)`?\s*(?:\(([^)]*)\))?\s*VALUES\s*",
        re.IGNORECASE,
    )

    pos = 0
    n = len(sql_text)
    while pos < n:
        m = header_re.search(sql_text, pos)
        if not m:
            break
        table = m.group(1)
        col_list_raw = m.group(2)
        val_start = m.end()

        # Tìm dấu `;` kết thúc câu INSERT (bỏ qua `;` nằm trong chuỗi nháy đơn)
        i = val_start
        in_str = False
        while i < n:
            c = sql_text[i]
            if in_str:
                if c == "\\" and i + 1 < n:
                    i += 2
                    continue
                if c == "'" and i + 1 < n and sql_text[i + 1] == "'":
                    i += 2
                    continue
                if c == "'":
                    in_str = False
            else:
                if c == "'":
                    in_str = True
                elif c == ";":
                    break
            i += 1
        stmt_end = i + 1
        pos = stmt_end

        if table not in target_tables:
            continue

        if col_list_raw:
            cols = [c.strip().strip("`").lower() for c in col_list_raw.split(",") if c.strip()]
        else:
            cols = [c.lower() for c in create_cols.get(table, [])]

        raw_rows = parse_sql_values(sql_text[val_start:stmt_end])
        for vals in raw_rows:
            if len(vals) != len(cols):
                continue
            result[table].append(dict(zip(cols, vals)))

    return result


def resolve_unique_names(
    entries: list[tuple[int, str, str]],
    fallback_prefix: str = "ID",
) -> list[tuple[str, int, str]]:
    """
    Gán tên hằng số duy nhất cho danh sách (id, raw_name, comment).
    Nếu một tên cơ sở xuất hiện > 1 lần, mọi bản ghi trùng đều gắn hậu tố `_<id>`.
    """
    bases = [to_const_name(raw_name, fallback_prefix) for _, raw_name, _ in entries]
    counts = Counter(bases)
    used: set[str] = set()
    resolved: list[tuple[str, int, str]] = []

    for (rec_id, _, comment), base in zip(entries, bases):
        if counts[base] > 1:
            suffix = f"M{abs(rec_id)}" if rec_id < 0 else str(rec_id)
            name = f"{base}_{suffix}"
        else:
            name = base
        while name in used:
            suffix = f"M{abs(rec_id)}" if rec_id < 0 else str(rec_id)
            name = f"{name}_{suffix}"
        used.add(name)
        resolved.append((name, rec_id, comment))
    return resolved


def write_java_file(path: Path, content: str) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(content, encoding="utf-8", newline="\n")


def render_int_class(
    class_name: str,
    table_name: str,
    constants: list[tuple[str, int, str]],
) -> str:
    lines = [
        "package nro.consts.generated;",
        "",
        "/**",
        f" * AUTO-GENERATED FROM `nrobakhi_common.sql` (bảng `{table_name}`) — CẤM SỬA TAY.",
        f" * Tổng số hằng số: {len(constants)}. Chạy lại `python scripts/generate_consts.py` khi cập nhật DB.",
        " */",
        f"public final class {class_name} {{",
        "",
        f"    private {class_name}() {{",
        "    }",
        "",
    ]
    for const_name, val, comment in constants:
        lines.append(f"    public static final int {const_name} = {val}; // {sanitize_comment(comment)}")
    lines.append("}")
    lines.append("")
    return "\n".join(lines)


def render_item_id_class(rows: list[dict[str, Any]]) -> tuple[str, int]:
    """Sinh `ItemId.java`: bỏ `type == 99`, nhóm theo `type` (0..15, 31, 16..30), trong nhóm sort theo `id`."""
    valid_rows = [
        r for r in rows
        if r.get("id") is not None
        and r.get("type") is not None
        and int(r["type"]) != 99
        and sanitize_comment(str(r.get("name") or "")) != ""
    ]
    valid_rows.sort(key=lambda r: int(r["id"]))

    # Resolve tên duy nhất trên toàn bảng item_template (giữ ổn định hậu tố `_<id>`)
    entries = [
        (int(r["id"]), str(r["name"]), f"type={int(r['type'])} - {sanitize_comment(str(r['name']))}")
        for r in valid_rows
    ]
    resolved = resolve_unique_names(entries, fallback_prefix="ITEM")
    name_by_id = {rec_id: (const_name, comment) for const_name, rec_id, comment in resolved}

    grouped: dict[int, list[dict[str, Any]]] = defaultdict(list)
    for r in valid_rows:
        grouped[int(r["type"])].append(r)

    ordered_types = [t for t in ITEM_TYPE_ORDER if t in grouped]
    extra_types = sorted(t for t in grouped if t not in ITEM_TYPE_ORDER)
    all_types = ordered_types + extra_types

    lines = [
        "package nro.consts.generated;",
        "",
        "/**",
        " * AUTO-GENERATED FROM `nrobakhi_common.sql` (bảng `item_template`) — CẤM SỬA TAY.",
        f" * Tổng số hằng số: {len(valid_rows)} (đã loại bỏ item type=99). Chạy lại `python scripts/generate_consts.py` khi cập nhật DB.",
        " */",
        "public final class ItemId {",
        "",
        "    private ItemId() {",
        "    }",
    ]

    for t in all_types:
        label = ITEM_TYPE_LABELS.get(t, f"Loại {t}")
        lines.append("")
        lines.append(f"    // ==================== TYPE {t}: {label} ====================")
        for r in sorted(grouped[t], key=lambda item: int(item["id"])):
            rec_id = int(r["id"])
            const_name, comment = name_by_id[rec_id]
            lines.append(f"    public static final int {const_name} = {rec_id}; // {comment}")

    lines.append("}")
    lines.append("")
    return "\n".join(lines), len(valid_rows)


def render_event_id_class(rows: list[dict[str, Any]]) -> tuple[str, int]:
    valid = [r for r in rows if r.get("name") and str(r["name"]).strip()]
    valid.sort(key=lambda r: int(r["id"]))

    lines = [
        "package nro.consts.generated;",
        "",
        "/**",
        " * AUTO-GENERATED FROM `nrobakhi_common.sql` (bảng `event`) — CẤM SỬA TAY.",
        f" * Tổng số sự kiện: {len(valid)}. Chạy lại `python scripts/generate_consts.py` khi cập nhật DB.",
        " */",
        "public final class EventId {",
        "",
        "    private EventId() {",
        "    }",
        "",
    ]
    used: set[str] = set()
    for r in valid:
        eid = int(r["id"])
        code = str(r["name"]).strip()
        title = sanitize_comment(str(r.get("title") or code))
        const_name = to_const_name(code, fallback_prefix="EVENT")
        if const_name in used:
            const_name = f"{const_name}_{eid}"
        used.add(const_name)
        lines.append(f'    public static final String {const_name} = "{code}"; // #{eid} - {title}')

    lines.append("}")
    lines.append("")
    return "\n".join(lines), len(valid)


def main() -> int:
    if not SQL_PATH.is_file():
        print(f"[ERROR] Không tìm thấy file SQL: {SQL_PATH}", file=sys.stderr)
        return 1

    sql_text = SQL_PATH.read_text(encoding="utf-8")
    create_cols = parse_create_table_columns(sql_text)
    target_tables = {
        "item_option_template",
        "item_template",
        "map_template",
        "npc_template",
        "mob_template",
        "boss_template",
        "skill_template",
        "task_badges_template",
        "achievement_template",
        "event",
    }
    data = extract_table_rows(sql_text, target_tables, create_cols)

    # 1. OptionId
    opt_rows = sorted(data["item_option_template"], key=lambda r: int(r["id"]))
    opt_consts = resolve_unique_names(
        [(int(r["id"]), str(r["name"]), str(r["name"])) for r in opt_rows],
        fallback_prefix="OPT",
    )
    write_java_file(OUT_DIR / "OptionId.java", render_int_class("OptionId", "item_option_template", opt_consts))

    # 2. ItemId (bỏ type=99, gom nhóm theo type)
    item_content, item_count = render_item_id_class(data["item_template"])
    write_java_file(OUT_DIR / "ItemId.java", item_content)

    # 3. MapId
    map_rows = sorted(data["map_template"], key=lambda r: int(r["id"]))
    map_consts = resolve_unique_names(
        [(int(r["id"]), str(r["name"]), str(r["name"])) for r in map_rows],
        fallback_prefix="MAP",
    )
    write_java_file(OUT_DIR / "MapId.java", render_int_class("MapId", "map_template", map_consts))

    # 4. NpcId
    npc_rows = sorted(data["npc_template"], key=lambda r: int(r["id"]))
    npc_consts = resolve_unique_names(
        [(int(r["id"]), str(r["name"]), str(r["name"])) for r in npc_rows],
        fallback_prefix="NPC",
    )
    write_java_file(OUT_DIR / "NpcId.java", render_int_class("NpcId", "npc_template", npc_consts))

    # 5. MobId
    mob_rows = sorted(data["mob_template"], key=lambda r: int(r["id"]))
    mob_consts = resolve_unique_names(
        [(int(r["id"]), str(r["name"]), str(r["name"])) for r in mob_rows],
        fallback_prefix="MOB",
    )
    write_java_file(OUT_DIR / "MobId.java", render_int_class("MobId", "mob_template", mob_consts))

    # 6. BossId (dùng cột `code` làm tên hằng)
    boss_rows = sorted(data["boss_template"], key=lambda r: int(r["id"]))
    boss_consts = resolve_unique_names(
        [(int(r["id"]), str(r["code"]), str(r["name"])) for r in boss_rows],
        fallback_prefix="BOSS",
    )
    write_java_file(OUT_DIR / "BossId.java", render_int_class("BossId", "boss_template", boss_consts))

    # 7. SkillId (lọc trùng theo id — skill_template có thể lặp id theo nclass_id, vd id=19)
    seen_skill_ids: set[int] = set()
    skill_rows = []
    for r in sorted(data["skill_template"], key=lambda r: int(r["id"])):
        sid = int(r["id"])
        if sid not in seen_skill_ids:
            seen_skill_ids.add(sid)
            skill_rows.append(r)
    skill_consts = resolve_unique_names(
        [(int(r["id"]), str(r["name"]), str(r["name"])) for r in skill_rows],
        fallback_prefix="SKILL",
    )
    write_java_file(OUT_DIR / "SkillId.java", render_int_class("SkillId", "skill_template", skill_consts))

    # 8. BadgeId
    badge_rows = sorted(data["task_badges_template"], key=lambda r: int(r["id"]))
    badge_consts = resolve_unique_names(
        [(int(r["id"]), str(r["name"]), f"item={int(r['id_item'])} - {r['name']}") for r in badge_rows],
        fallback_prefix="BADGE",
    )
    write_java_file(OUT_DIR / "BadgeId.java", render_int_class("BadgeId", "task_badges_template", badge_consts))

    # 9. AchievementId
    ach_rows = sorted(data["achievement_template"], key=lambda r: int(r["id"]))
    ach_consts = resolve_unique_names(
        [(int(r["id"]), str(r["info1"]), str(r["info1"])) for r in ach_rows],
        fallback_prefix="ACH",
    )
    write_java_file(OUT_DIR / "AchievementId.java", render_int_class("AchievementId", "achievement_template", ach_consts))

    # 10. EventId
    event_content, event_count = render_event_id_class(data["event"])
    write_java_file(OUT_DIR / "EventId.java", event_content)

    print(
        "[OK] Generated 10 const files: "
        f"OptionId={len(opt_consts)}, ItemId={item_count}, MapId={len(map_consts)}, "
        f"NpcId={len(npc_consts)}, MobId={len(mob_consts)}, BossId={len(boss_consts)}, "
        f"SkillId={len(skill_consts)}, BadgeId={len(badge_consts)}, "
        f"AchievementId={len(ach_consts)}, EventId={event_count}"
    )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
