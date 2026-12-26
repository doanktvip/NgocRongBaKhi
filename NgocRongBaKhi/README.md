# NgocRongBaKhi Monorepo

Kho mã nguồn thống nhất cho hệ sinh thái **Ngọc Rồng Bá Khí** gồm Java Game Server, PHP Web Portal/Admin, Unity Client và lược đồ CSDL.

## Cấu trúc thư mục

```text
NgocRongBaKhi/
├── server/      # Java 21 Game Server (NroBaKhi) & scripts sinh const
├── web/         # PHP 8.x MVC Web Portal & Admin (WebBaKhi)
├── client/      # Unity C# Client
├── database/
│   ├── schema/      # Dump chuẩn gốc (nrobakhi_common.sql, nrobakhi_sv1.sql)
│   └── migrations/  # Migration tăng dần theo ngày (YYYY_MM_DD_NN_<mo_ta>.sql)
├── ops/         # Script triển khai, cấu hình vận hành
├── ai_agent/    # Ngữ cảnh, bản đồ mã nguồn tự sinh & nhật ký trạng thái
├── GEMINI.md    # Bộ quy tắc thực thi cho AI Agent
└── .gitignore   # Quy tắc chặn build/secret/asset nặng
```

## Yêu cầu môi trường

- **Java Server:** JDK 21
- **Web Portal:** PHP 8.x + Composer + Node.js (kiểm tra cú pháp JS)
- **Cơ sở dữ liệu:** MySQL 8.x / MariaDB 10.x (`utf8mb4_unicode_ci`)
- **Công cụ hỗ trợ:** Python 3.10+
- **Client:** Unity Editor (phiên bản tương thích dự án `client/`)

## Lệnh chạy & kiểm chứng nhanh

### 1. Java Server (`server/`)
```cmd
cd /d server && compile_check.bat
python scripts/generate_consts.py
```

### 2. Web Portal (`web/`)
```cmd
cd /d web
composer analyse
composer test
node --check public/assets/js/pages/<ten_file>.js
```

### 3. Cơ sở dữ liệu (`database/`)
- Schema gốc nằm tại `database/schema/nrobakhi_common.sql` và `database/schema/nrobakhi_sv1.sql` (**không sửa tay**).
- Mọi thay đổi schema/dữ liệu tạo file migration idempotent mới trong `database/migrations/` (xem `database/migrations/README.md`) và ghi nhận vào `ai_agent/tracking/SQL_PATCHES.md`.

### 4. Ngữ cảnh AI Agent (`ai_agent/`)
```cmd
python ai_agent/scripts/refresh_context.py
```
