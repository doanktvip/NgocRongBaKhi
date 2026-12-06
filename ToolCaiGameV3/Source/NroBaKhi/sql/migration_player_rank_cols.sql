-- Migration: Thêm cột số hóa & composite index cho BXH trên bảng `player` (nrobakhi_sv1)
-- Mục đích: Loại bỏ Full Table Scan + JSON_EXTRACT khi truy vấn BXH Sức mạnh và BXH Nhiệm vụ.

ALTER TABLE `player`
  ADD COLUMN `total_power` bigint(20) NOT NULL DEFAULT 0 AFTER `power_updated_at`,
  ADD COLUMN `task_id` int(11) NOT NULL DEFAULT 0 AFTER `total_power`,
  ADD COLUMN `sub_task` int(11) NOT NULL DEFAULT 0 AFTER `task_id`,
  ADD COLUMN `task_time` bigint(20) NOT NULL DEFAULT 0 AFTER `sub_task`,
  ADD KEY `idx_player_power_rank` (`total_power` DESC, `power_updated_at` ASC, `id` ASC) USING BTREE,
  ADD KEY `idx_player_task_rank` (`task_id` DESC, `sub_task` DESC, `task_time` ASC, `id` ASC) USING BTREE;

-- Backfill dữ liệu hiện có từ JSON (bao gồm sức mạnh bản thân + sức mạnh đệ tử nếu có)
UPDATE `player`
SET
  `total_power` = COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(`data_point`, '$[1]')) AS UNSIGNED), 0)
    + CASE
        WHEN `pet` IS NOT NULL AND `pet` <> '' AND `pet` <> '[]' AND `pet` <> 'null'
        THEN COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(JSON_UNQUOTE(JSON_EXTRACT(`pet`, '$[1]')), '$[1]')) AS UNSIGNED), 0)
        ELSE 0
      END,
  `task_id`   = COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(`data_task`, '$[0]')) AS UNSIGNED), 0),
  `sub_task`  = COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(`data_task`, '$[1]')) AS UNSIGNED), 0),
  `task_time` = COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(`data_task`, '$[3]')) AS UNSIGNED), 0);
