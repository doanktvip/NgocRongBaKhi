# KOL_TASK_CONTRACT.md — Quy Ước Tích Hợp Game Server (NroBaKhi) Cho Nhiệm Vụ KOL Theo Tháng

> **Phạm vi:** Tài liệu đặc tả giao tiếp giữa DB (`nrobakhi_common`, `nrobakhi_sv1`) và Java Server (`NroBaKhi`) cho giai đoạn triển khai Java sau này.

## 1. Dữ liệu cấu hình (`nrobakhi_common`)
- **`task_kol_template`** (10 mốc chạy song song `PARALLEL`):
  - `id`, `sort_order`, `info`, `objective_type` (`COMPLETE_TASK` | `KILL_MOB` | `CLEAR_DUNGEON` | `KILL_BOSS` | `PVP_WIN`), `params_json`, `max_count`, `normal_rewards_json`, `vip_rewards_json`, `is_active`.
- **`kol_monthly_boxes`** (12 tháng `1..12`):
  - Quy đổi token `MONTHLY_BOX_NORMAL` → `normal_box_item_id`, `MONTHLY_BOX_VIP` → `vip_box_item_id` theo tháng hiện tại (`LocalDate.now().getMonthValue()`):
    - T1 `202/203`, T2 `204/205`, T3 `206/207`, T4 `208/225`, T5 `430/431`, T6 `580/581`, T7 `1723/1755`, T8 `1605/1606`, T9 `1695/1696`, T10 `196/197`, T11 `198/199`, T12 `200/201`.
- **`task_badges_template`** (`id = 9`, `id_item = 1297`):
  - `name = 'Hoàn thành 30 nhiệm vụ KOL'`, `maxCount = 30`. Cộng dồn xuyên tháng (không reset khi sang tháng mới).

## 2. Dữ liệu tiến độ người chơi (`nrobakhi_sv1.player.kol_task_data`)
```json
{
  "season": "2026-12",
  "has_normal_pass": false,
  "has_vip_pass": false,
  "progress": { "1": 12, "2": 4500 },
  "completed": [3],
  "claimed_normal": [],
  "claimed_vip": []
}
```
- **Reset theo tháng (`YYYY-MM`):** Khi người chơi login hoặc mở menu KOL mà `season != currentSeason` (`YearMonth.now().toString()`), reset toàn bộ object về mùa mới (`has_normal_pass = false`, `has_vip_pass = false`, `progress = {}`, `completed = []`, `claimed_normal = []`, `claimed_vip = []`).
- **Mở khóa 2 loại vé:**
  - Dùng `#1835` (*Vé Nhiệm Vụ KOL*): kiểm tra `!has_normal_pass` → đặt `has_normal_pass = true` và trừ 1 vé.
  - Dùng `#1825` (*Vé Nhiệm Vụ KOL Vip*): kiểm tra `!has_vip_pass` → đặt `has_vip_pass = true` và trừ 1 vé (nhận bù được mọi mốc đã hoàn thành trong `completed` mà chưa có trong `claimed_vip`).
- **Tính tiến độ & cộng dồn Danh hiệu `#1297`:**
  - Mỗi sự kiện khớp `objective_type` + `params_json` tăng `progress[taskId]` (tối đa `max_count`).
  - Lần đầu tiên `progress[taskId] >= max_count` và `taskId` chưa nằm trong `completed`: thêm `taskId` vào `completed` và tăng tiến độ danh hiệu KOL (`id = 9`, `id_item = 1297`) lên `+1` (tối đa 30, cộng dồn xuyên tháng).
- **Nhận quà:**
  - Nhánh Thường: yêu cầu `has_normal_pass == true`, `taskId ∈ completed`, `taskId ∉ claimed_normal`, đủ ô trống hành trang → phát item trong `normal_rewards_json` (giải token `MONTHLY_BOX_NORMAL`), thêm `taskId` vào `claimed_normal`.
  - Nhánh VIP: yêu cầu `has_vip_pass == true`, `taskId ∈ completed`, `taskId ∉ claimed_vip`, đủ ô trống hành trang → phát item trong `vip_rewards_json` (giải token `MONTHLY_BOX_VIP`), thêm `taskId` vào `claimed_vip`.
