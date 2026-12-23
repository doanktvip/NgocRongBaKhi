# ai_agent/INDEX.md — Bản Đồ Ngữ Cảnh Trung Tâm (NgocRongBaKhi)

> Kiến trúc 2 lớp: **Luật viết tay gọn nhẹ** (`context/`, `tracking/`) + **Bản đồ tự động sinh từ code thật** (`generated/` qua `scripts/refresh_context.bat`).

## 1. Tra cứu nhanh theo loại task

| Loại công việc | Đọc trực tiếp | Tra cứu bằng `grep` | Cập nhật sau khi xong |
| :--- | :--- | :--- | :--- |
| **Mọi phiên mới** | [CURRENT_STATE.md](./tracking/CURRENT_STATE.md) | — | [CURRENT_STATE.md](./tracking/CURRENT_STATE.md) (3–5 dòng) |
| **Web (`WebBaKhi`)** | [WEBBAKHI_CONTEXT.md](./context/WEBBAKHI_CONTEXT.md) | [web_map.md](./generated/web_map.md), [db_tables.md](./generated/db_tables.md) | `scripts/refresh_context.py` (nếu đổi route/file) |
| **Server (`NroBaKhi`)** | [JAVA_SERVER_CONTEXT.md](./context/JAVA_SERVER_CONTEXT.md) | [java_map.md](./generated/java_map.md), [GAME_CONSTANTS_INDEX.md](./context/GAME_CONSTANTS_INDEX.md), [WORKFLOW_RECIPES.md](./context/WORKFLOW_RECIPES.md) | `scripts/refresh_context.py` (nếu đổi class/hàm lớn) |
| **SQL / JSON Schema** | [SQL_PATCHES.md](./tracking/SQL_PATCHES.md) | [db_tables.md](./generated/db_tables.md), [db_json_schema.md](./context/db_json_schema.md) | [SQL_PATCHES.md](./tracking/SQL_PATCHES.md) |
| **Lệnh test nhanh trong game** | [DEV_CHEAT_SHEET.md](./context/DEV_CHEAT_SHEET.md) | — | — |

## 2. Cấu trúc thư mục `ai_agent/`

```text
ai_agent/
├── INDEX.md                             # Mục lục điều hướng
├── scripts/
│   ├── refresh_context.py               # Script Python tự quét code sinh bản đồ (< 1s)
│   └── refresh_context.bat              # Bấm đúp trên Windows để làm mới ai_agent/generated/
├── generated/                           # BẢN ĐỒ TỰ ĐỘNG SINH (100% khớp code hiện tại)
│   ├── java_map.md                      # 655 file Java, 9 JARs, 15 endpoint LocalAdminApi, chỉ mục hàm
│   ├── web_map.md                       # Toàn bộ Controller/Service/Repo/Route/SyncModules/Tests
│   └── db_tables.md                     # Bảng & cột trích xuất trực tiếp từ SQL dump
├── context/                             # Luật & tài liệu tĩnh ít thay đổi
│   ├── WEBBAKHI_CONTEXT.md
│   ├── JAVA_SERVER_CONTEXT.md
│   ├── WORKFLOW_RECIPES.md
│   ├── DEV_CHEAT_SHEET.md
│   ├── GAME_CONSTANTS_INDEX.md          # (grep only)
│   └── db_json_schema.md                # (grep only — 39 cột mảng JSON)
└── tracking/
    ├── CURRENT_STATE.md                 # Trạng thái hiện hành (<= 120 dòng)
    ├── SQL_PATCHES.md                   # Chỉ giữ bản vá SQL chưa gộp
    └── archive/                         # Lịch sử cũ (CẤM đọc mặc định)
```
