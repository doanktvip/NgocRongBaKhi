# .ai/INDEX.md — Bản Đồ Ngữ Cảnh Vibecoding (Local-Only)

> Thư mục `.ai/` được bỏ qua trong `.gitignore` — **chỉ dùng nội bộ trên máy local, không đẩy lên GitHub**.
> Đọc đúng file theo từng loại task để tiết kiệm ngữ cảnh và không quét lại toàn bộ dự án.

## 1. Tra cứu nhanh theo loại task

| Loại công việc | Đọc trước | Ghi nhận sau khi xong |
| :--- | :--- | :--- |
| **Web Portal / Admin (`WebBaKhi` — PHP 8.x MVC)** | [WEBBAKHI_CONTEXT.md](./context/WEBBAKHI_CONTEXT.md) | [task_memory.md](./tracking/task_memory.md) |
| **Server Game (`NroBaKhi` — Java 21)** | [codebase_map.md](./context/codebase_map.md), [GAME_CONSTANTS_INDEX.md](./context/GAME_CONSTANTS_INDEX.md), [WORKFLOW_RECIPES.md](./context/WORKFLOW_RECIPES.md) | [task_memory.md](./tracking/task_memory.md) |
| **Schema SQL / JSON Columns** | [db_json_schema.md](./context/db_json_schema.md) | [SQL_PATCHES.md](./tracking/SQL_PATCHES.md) |
| **Sửa nhanh / Lệnh build & check** | [DEV_CHEAT_SHEET.md](./context/DEV_CHEAT_SHEET.md) | — |
| **Quy tắc kỹ thuật phụ trợ** | [AGENTS.md](./rules/AGENTS.md), [gemini_toolcaigame.md](./rules/gemini_toolcaigame.md) | — |
| **Tồn đọng refactor & audit** | [PENDING_REFACTOR_ISSUES.md](./tracking/PENDING_REFACTOR_ISSUES.md), [final_audit_and_polish.md](./tracking/final_audit_and_polish.md) | — |

## 2. Cấu trúc thư mục `.ai/`

```text
.ai/
├── INDEX.md                        # Mục lục trung tâm (file này)
├── context/                        # Tài liệu kiến trúc & tra cứu tĩnh
│   ├── WEBBAKHI_CONTEXT.md         # Kiến trúc WebBaKhi (PHP MVC, Topup/SePay, CSP, DoD)
│   ├── codebase_map.md             # Bản đồ 543 file Java & PHP
│   ├── db_json_schema.md           # Đặc tả bảng SQL & index cột JSON
│   ├── GAME_CONSTANTS_INDEX.md     # ID Item, Option, Boss, Map, NPC
│   ├── DEV_CHEAT_SHEET.md          # Lệnh nhanh dev
│   └── WORKFLOW_RECIPES.md         # Checklist thêm tính năng game
├── tracking/                       # Lịch sử tiến độ & bản vá DB
│   ├── task_memory.md              # Bộ nhớ công việc liên phiên
│   ├── SQL_PATCHES.md              # Sổ theo dõi SQL migrations & rollback
│   ├── PENDING_REFACTOR_ISSUES.md  # Danh sách issue chờ refactor
│   └── final_audit_and_polish.md   # Báo cáo audit
└── rules/                          # Quy tắc phụ trợ
    ├── AGENTS.md
    └── gemini_toolcaigame.md
```
