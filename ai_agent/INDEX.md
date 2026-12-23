# ai_agent/INDEX.md — Bản Đồ Ngữ Cảnh Trung Tâm (NgocRongBaKhi)

> Đọc đúng file theo từng loại task để tiết kiệm token và tránh quét lại toàn bộ dự án.
> **Cấm đọc mặc định** thư mục `tracking/archive/` và **bắt buộc dùng `grep`** cho các file tra cứu lớn (`GAME_CONSTANTS_INDEX.md`, `db_json_schema.md`, `codebase_map.md`).

## 1. Tra cứu nhanh theo loại task

| Loại công việc | Đọc trực tiếp | Tra cứu bằng `grep` | Cập nhật sau khi xong |
| :--- | :--- | :--- | :--- |
| **Mọi phiên mới** | [CURRENT_STATE.md](./tracking/CURRENT_STATE.md) | — | [CURRENT_STATE.md](./tracking/CURRENT_STATE.md) (3–5 dòng) |
| **Web Portal / Admin (`WebBaKhi`)** | [WEBBAKHI_CONTEXT.md](./context/WEBBAKHI_CONTEXT.md) | [db_json_schema.md](./context/db_json_schema.md) | [CURRENT_STATE.md](./tracking/CURRENT_STATE.md) |
| **Server Game (`NroBaKhi`)** | [JAVA_SERVER_CONTEXT.md](./context/JAVA_SERVER_CONTEXT.md) | [codebase_map.md](./context/codebase_map.md), [GAME_CONSTANTS_INDEX.md](./context/GAME_CONSTANTS_INDEX.md), [WORKFLOW_RECIPES.md](./context/WORKFLOW_RECIPES.md) | [CURRENT_STATE.md](./tracking/CURRENT_STATE.md) |
| **Schema SQL / Migration** | [SQL_PATCHES.md](./tracking/SQL_PATCHES.md) | [db_json_schema.md](./context/db_json_schema.md) | [SQL_PATCHES.md](./tracking/SQL_PATCHES.md) |
| **Lệnh test nhanh trong game** | [DEV_CHEAT_SHEET.md](./context/DEV_CHEAT_SHEET.md) | — | — |
| **Nợ kỹ thuật đang mở** | [PENDING_REFACTOR_ISSUES.md](./tracking/PENDING_REFACTOR_ISSUES.md) | — | — |

## 2. Cấu trúc thư mục `ai_agent/`

```text
ai_agent/
├── INDEX.md                             # Mục lục điều hướng (file này)
├── context/                             # Tài liệu kiến trúc & tra cứu tĩnh
│   ├── WEBBAKHI_CONTEXT.md              # Kiến trúc WebBaKhi (PHP 8.x MVC, Topup, Sync, CSP, DoD)
│   ├── JAVA_SERVER_CONTEXT.md           # Kiến trúc NroBaKhi (Java 21, LocalAdminApi, 14 JARs, God Classes)
│   ├── codebase_map.md                  # Bản đồ file Java & khoảng dòng (grep only)
│   ├── db_json_schema.md                # Đặc tả bảng SQL & 39 cột mảng JSON (grep only)
│   ├── GAME_CONSTANTS_INDEX.md          # ID Item, Option, Boss, Map, NPC (grep only)
│   ├── WORKFLOW_RECIPES.md              # Checklist thêm Boss/NPC/UseItem/Hot-Reload
│   └── DEV_CHEAT_SHEET.md               # Lệnh chat Admin & Pet để test nhanh
└── tracking/                            # Trạng thái hiện hành & lịch sử lưu trữ
    ├── CURRENT_STATE.md                 # Trạng thái hiện tại + 5-10 task gần nhất (<= 120 dòng)
    ├── SQL_PATCHES.md                   # Chỉ giữ bản vá SQL chưa gộp vào nrobakhi_common.sql
    ├── PENDING_REFACTOR_ISSUES.md       # Danh sách file chờ refactor
    └── archive/                         # Lịch sử cũ (CẤM đọc mặc định, chỉ grep khi cần)
        ├── task_memory_2026_12.md
        ├── sql_patches_2026_12.md
        └── final_audit_and_polish_2026_12.md
```
