-- =============================================================================
-- NGOC RONG BA KHI - CƠ SỞ DỮ LIỆU TOÀN DIỆN MASTER (DATABASE FULL SCHEMA)
-- Phiên bản: Chuẩn hóa 100% theo Item & Part AWN Version (2.434 Item, 1.944 Part)
-- Tổng số bảng: 45 Bảng Cốt Lõi (Đầy đủ Server Java & Web Admin, đã tối ưu chuẩn hóa)
-- Tổng số bản ghi dữ liệu: 12,649 hàng
-- Quy chuẩn: UTF-8 không BOM, Mỗi bản ghi 1 hàng riêng biệt
-- =============================================================================

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- -----------------------------------------------------------------------------
-- [31/45] BẢNG: `shop_ky_gui` (0 bản ghi)
-- -----------------------------------------------------------------------------

DROP TABLE IF EXISTS `shop_ky_gui`;
CREATE TABLE `shop_ky_gui` (
  `id` int(11) NOT NULL,
  `player_id` int(11) NOT NULL,
  `tab` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `thoi_vang` int(11) NOT NULL COMMENT 'Giá bán bằng Thỏi Vàng (Item 457)',
  `quantity` int(11) NOT NULL,
  `itemOption` text NOT NULL,
  `isUpTop` int(11) NOT NULL,
  `isBuy` int(11) NOT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;

-- -----------------------------------------------------------------------------
-- [32/45] BẢNG: `shop_reload_request` (0 bản ghi)
-- -----------------------------------------------------------------------------

DROP TABLE IF EXISTS `shop_reload_request`;
CREATE TABLE `shop_reload_request` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `loaded_at` datetime DEFAULT NULL,
  `shop_count` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- [36/45] BẢNG: `giftcode_reload_request` (0 bản ghi)
-- -----------------------------------------------------------------------------

DROP TABLE IF EXISTS `giftcode_reload_request`;
CREATE TABLE `giftcode_reload_request` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `loaded_at` datetime DEFAULT NULL,
  `code_count` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- [38/45] BẢNG: `clan` (0 bản ghi)
-- -----------------------------------------------------------------------------

DROP TABLE IF EXISTS `clan`;
CREATE TABLE `clan` (
  `id` int(11) NOT NULL,
  `NAME` varchar(255) NOT NULL,
  `NAME_2` varchar(4) NOT NULL,
  `slogan` varchar(255) NOT NULL DEFAULT '',
  `img_id` int(11) NOT NULL DEFAULT 0,
  `power_point` bigint(20) NOT NULL DEFAULT 0,
  `LEVEL` int(11) NOT NULL DEFAULT 1,
  `max_member` smallint(6) NOT NULL DEFAULT 10,
  `capsule_clan` int(11) NOT NULL DEFAULT 0 COMMENT 'Tổng Quỹ Capsule Bang',
  `create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `thongTinLeader` varchar(255) NOT NULL DEFAULT '[0,"admin",102,103,104]',
  `members` text NOT NULL COMMENT 'JSON danh sách thành viên (id, name, head, body, leg, role, capsule_clan_point, join_time, power)',
  `dungeon_data` text NOT NULL DEFAULT '{"doanhtrai":{"last_time_open":0},"bdkb":{"times_today":0,"level_done":0,"time_done":0},"khigas":{"times_today":0,"level_done":0,"time_done":0},"cdrd":{"times_today":0,"level_done":0,"time_done":0}}' COMMENT 'JSON dữ liệu 4 phó bản (Doanh Trại 24h, BDKB, Khí Gas, CDRD)',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

-- -----------------------------------------------------------------------------
-- [39/45] BẢNG: `player` (0 bản ghi)
-- -----------------------------------------------------------------------------

DROP TABLE IF EXISTS `player`;
CREATE TABLE `player` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_id` int(11) DEFAULT NULL,
  `name` varchar(20) NOT NULL,
  `head` int(11) NOT NULL DEFAULT 102 COMMENT 'Đầu mặc định khi tạo nhân vật',
  `gender` tinyint(2) NOT NULL DEFAULT 0 COMMENT '0: Trái Đất, 1: Namếc, 2: Xayda',
  `clan_id` int(11) NOT NULL DEFAULT -1 COMMENT 'ID bang hội (-1 nếu chưa vào bang)',
  `rank` int(11) NOT NULL DEFAULT 0 COMMENT 'Thứ hạng Siêu Hạng (bản sao cache)',
  `create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `firstTimeLogin` timestamp NOT NULL DEFAULT current_timestamp(),
  `power_updated_at` bigint(20) NOT NULL DEFAULT 0 COMMENT 'Mốc thời gian (ms) đạt tổng sức mạnh hiện tại',

  /* 1. TỌA ĐỘ, CHỈ SỐ & TIỀN TỆ MỞ RỘNG */
  `data_location` varchar(255) NOT NULL DEFAULT '[0,0,0]' COMMENT 'Tọa độ [map_id, x, y]',
  `data_point` text NOT NULL COMMENT 'Chỉ số 14 phần tử [limitPower, power, tiemNang, stamina, maxStamina, hpg, mpg, dameg, defg, critg, critdragon, nangDong, hp, mp]',
  `data_inventory` text NOT NULL COMMENT 'Tiền tệ [gold, gem, ruby, coupon, diem_san_boss]',

  /* 2. RƯƠNG ĐỒ & TỦ ĐỒ THỜI TRANG 7 TAB (VANITY WARDROBE) */
  `items_body` text NOT NULL COMMENT '15 ô trang bị',
  `items_bag` text NOT NULL COMMENT 'Hành trang túi đồ',
  `items_box` text NOT NULL COMMENT 'Rương chứa đồ chính',
  `items_box_caitrang` text NOT NULL COMMENT 'Tủ thời trang 7 Tab x 10 ô: [Cải trang, Avatar, Đeo lưng, Thú cưỡi, Linh thú, Pet theo sau, Danh hiệu]',
  `items_box_lucky_round` text NOT NULL COMMENT 'Rương quay thượng đế',
  `items_daban` text NOT NULL COMMENT 'Đồ đã bán (mua lại)',

  /* 3. KỸ NĂNG, ĐỆ TỬ & HỖ TRỢ */
  `skills` text NOT NULL COMMENT 'Danh sách chiêu thức',
  `skills_shortcut` text NOT NULL COMMENT 'Phím tắt chiêu thức',
  `data_intrinsic` text NOT NULL COMMENT 'Nội tại nhân vật',
  `data_charm` text NOT NULL COMMENT 'Bùa chú Hạt Mít',
  `data_item_time` text NOT NULL COMMENT 'Thời gian bùa, nước phép, bình hút',
  `pet` text NOT NULL COMMENT 'Dữ liệu đệ tử',
  `data_magic_tree` text NOT NULL COMMENT 'Cây đậu thần',
  `data_mabu_egg` text NOT NULL COMMENT 'Trứng Mabu',
  `data_duahau_egg` text NOT NULL COMMENT 'Trứng dưa hấu / Pet đặc biệt',
  `data_black_ball` text NOT NULL COMMENT '[s1,s2,s3,s4,s5,s6,s7]',

  /* 4. NHIỆM VỤ & THÀNH TÍCH (DANH HIỆU) */
  `data_task` text NOT NULL COMMENT 'Nhiệm vụ chính tuyến',
  `data_side_task` text NOT NULL COMMENT 'Nhiệm vụ phụ Bò Mộng',
  `data_clan_task` varchar(255) NOT NULL DEFAULT '[]' COMMENT 'Nhiệm vụ bang hội',
  `data_achievement` text NOT NULL COMMENT 'Thành tích nhận ngọc',
  `dataTaskBadges` text DEFAULT '[]' COMMENT 'Tiến trình nhiệm vụ mở khóa mua Danh hiệu',
  `nhiem_vu_kol` text NOT NULL COMMENT 'Nhiệm vụ KOL / Streamer',

  /* 5. HOẠT ĐỘNG, SỰ KIỆN & PHÓ BẢN CÁ NHÂN */
  `data_card` text NOT NULL COMMENT 'Bộ sưu tập thẻ bài Radar',
  `data_luyentap` text NOT NULL COMMENT 'Dữ liệu ủy thác luyện tập Offline',
  `vodaisinhtu` varchar(1000) NOT NULL DEFAULT '[false,0,0,0]' COMMENT 'Võ đài sinh tử cá nhân',
  `ruonggo` varchar(255) NOT NULL DEFAULT '[0,50000000,100,0,0]' COMMENT 'Cấp độ rương gỗ',

  /* 6. QUAN HỆ & BẢO MẬT */
  `friends` text NOT NULL COMMENT 'Danh sách bạn bè',
  `enemies` text NOT NULL COMMENT 'Danh sách kẻ thù',
  `baovetaikhoan` varchar(1000) NOT NULL DEFAULT '[]' COMMENT 'Mã PIN / Khóa rương',
  `captcha` varchar(1000) NOT NULL DEFAULT '[]' COMMENT 'Captcha chống auto',
  `giftcode` text NOT NULL COMMENT 'Lịch sử các mã giftcode đã nhập',
  `notify` text DEFAULT NULL COMMENT 'Thông báo riêng gửi tới nhân vật',
  `have_tennis_space_ship` tinyint(1) DEFAULT 0 COMMENT 'Tàu Tennis bay tự do liên hành tinh',

  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `account_id` (`account_id`) USING BTREE,
  UNIQUE KEY `uk_player_name` (`name`) USING BTREE,
  KEY `clan_id` (`clan_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=1000 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

-- -----------------------------------------------------------------------------
-- [40/45] BẢNG: `super_rank` (3 bản ghi)
-- -----------------------------------------------------------------------------

DROP TABLE IF EXISTS `super_rank`;
CREATE TABLE `super_rank` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `player_id` int(11) NOT NULL COMMENT 'ID nhân vật (liên kết player.id)',
  `name` varchar(255) NOT NULL COMMENT 'Tên nhân vật',
  `rank` int(11) NOT NULL COMMENT 'Thứ hạng hiện tại trên BXH Siêu Hạng',
  `last_pk_time` bigint(20) NOT NULL DEFAULT 0 COMMENT 'Lần PK gần nhất (kiểm tra chu kỳ qua 01:00 để cấp vé mới)',
  `last_reward_time` bigint(20) NOT NULL DEFAULT 0 COMMENT 'Lần nhận quà Top kết toán 23:00',
  `ticket` int(11) NOT NULL DEFAULT 1 COMMENT 'Mặc định 1 vé/ngày, thắng hoàn vé, thua mất vé',
  `win_streak` int(11) NOT NULL DEFAULT 0 COMMENT 'Chuỗi thắng liên tiếp trong ngày',
  `win` int(11) NOT NULL DEFAULT 0 COMMENT 'Tổng số trận thắng',
  `lose` int(11) NOT NULL DEFAULT 0 COMMENT 'Tổng số trận thua',
  `history` text NOT NULL COMMENT 'Lịch sử thi đấu (JSON)',
  `info` text NOT NULL COMMENT 'Snapshot chỉ số và ngoại trang làm Bot khi offline (JSON)',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `player_id` (`player_id`) USING BTREE,
  KEY `rank` (`rank`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=1000 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

-- -----------------------------------------------------------------------------
-- [41/45] BẢNG: `history_transaction` (0 bản ghi)
-- -----------------------------------------------------------------------------

DROP TABLE IF EXISTS `history_transaction`;
CREATE TABLE `history_transaction` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `player_1` varchar(255) NOT NULL,
  `player_2` varchar(255) NOT NULL,
  `item_player_1` text NOT NULL,
  `item_player_2` text NOT NULL,
  `bag_1_before_tran` text NOT NULL,
  `bag_2_before_tran` text NOT NULL,
  `bag_1_after_tran` text NOT NULL,
  `bag_2_after_tran` text NOT NULL,
  `time_tran` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`) USING BTREE,
  KEY `time_tran` (`time_tran`) USING BTREE   -- Giúp hàm tự động dọn rác 3 ngày chạy mượt, không khóa bảng
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;


/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;