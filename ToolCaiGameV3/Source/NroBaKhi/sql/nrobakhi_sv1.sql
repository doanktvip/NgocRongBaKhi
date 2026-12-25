-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 25, 2026 lúc 12:56 PM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `nrobakhi_sv1`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `clan`
--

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
  `dungeon_data` text NOT NULL DEFAULT '{"doanhtrai":{"last_time_open":0},"bdkb":{"times_today":0,"level_done":0,"time_done":0},"khigas":{"times_today":0,"level_done":0,"time_done":0},"cdrd":{"times_today":0,"level_done":0,"time_done":0}}' COMMENT 'JSON dữ liệu 4 phó bản (Doanh Trại 24h, BDKB, Khí Gas, CDRD)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

--
-- Đang đổ dữ liệu cho bảng `clan`
--

INSERT INTO `clan` (`id`, `NAME`, `NAME_2`, `slogan`, `img_id`, `power_point`, `LEVEL`, `max_member`, `capsule_clan`, `create_time`, `thongTinLeader`, `members`, `dungeon_data`) VALUES
(0, 'sssss', '', '', 0, 0, 1, 10, 0, '2026-12-01 14:24:35', '[1000,admin,64,57,58]', '[{\"role\":0,\"receive_donate\":0,\"member_point\":0,\"body\":57,\"join_time\":1796135075,\"leg\":58,\"head\":64,\"ask_pea_time\":0,\"name\":\"admin\",\"clan_point\":0,\"id\":1000,\"donate\":0,\"power\":9829}]', '{\"bdkb\":{\"times_today\":0,\"time_done\":0,\"level_done\":0},\"doanhtrai\":{\"last_time_open\":0},\"khigas\":{\"times_today\":0,\"time_done\":0,\"level_done\":0},\"cdrd\":{\"times_today\":0,\"time_done\":0,\"level_done\":0}}');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `history_transaction`
--

DROP TABLE IF EXISTS `history_transaction`;
CREATE TABLE `history_transaction` (
  `id` int(11) NOT NULL,
  `player_1` varchar(255) NOT NULL,
  `player_2` varchar(255) NOT NULL,
  `item_player_1` text NOT NULL,
  `item_player_2` text NOT NULL,
  `bag_1_before_tran` text NOT NULL,
  `bag_2_before_tran` text NOT NULL,
  `bag_1_after_tran` text NOT NULL,
  `bag_2_after_tran` text NOT NULL,
  `time_tran` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `player`
--

DROP TABLE IF EXISTS `player`;
CREATE TABLE `player` (
  `id` int(11) NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `name` varchar(20) NOT NULL,
  `head` int(11) NOT NULL DEFAULT 102 COMMENT 'Đầu mặc định khi tạo nhân vật',
  `gender` tinyint(2) NOT NULL DEFAULT 0 COMMENT '0: Trái Đất, 1: Namếc, 2: Xayda',
  `clan_id` int(11) NOT NULL DEFAULT -1 COMMENT 'ID bang hội (-1 nếu chưa vào bang)',
  `create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `firstTimeLogin` timestamp NOT NULL DEFAULT current_timestamp(),
  `power_updated_at` bigint(20) NOT NULL DEFAULT 0,
  `total_power` bigint(20) NOT NULL DEFAULT 0,
  `task_id` int(11) NOT NULL DEFAULT 0,
  `sub_task` int(11) NOT NULL DEFAULT 0,
  `task_time` bigint(20) NOT NULL DEFAULT 0,
  `data_location` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Tọa độ [map_id, x, y]' CHECK (json_valid(`data_location`)),
  `data_point` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Chỉ số 14 phần tử nhân vật' CHECK (json_valid(`data_point`)),
  `data_inventory` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Tiền tệ [gold, gem, ruby, capsule_bang, diem_nap, diem_san_boss]' CHECK (json_valid(`data_inventory`)),
  `items_body` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT '15 ô trang bị' CHECK (json_valid(`items_body`)),
  `items_bag` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Hành trang túi đồ' CHECK (json_valid(`items_bag`)),
  `items_box` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Rương chứa đồ chính' CHECK (json_valid(`items_box`)),
  `items_box_caitrang` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Tủ thời trang 7 Tab x 10 ô' CHECK (json_valid(`items_box_caitrang`)),
  `items_box_lucky_round` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Rương quay thượng đế' CHECK (json_valid(`items_box_lucky_round`)),
  `items_daban` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Đồ đã bán (mua lại)' CHECK (json_valid(`items_daban`)),
  `skills` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Danh sách chiêu thức' CHECK (json_valid(`skills`)),
  `skills_shortcut` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Phím tắt chiêu thức' CHECK (json_valid(`skills_shortcut`)),
  `data_intrinsic` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Nội tại nhân vật' CHECK (json_valid(`data_intrinsic`)),
  `data_charm` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Bùa chú Hạt Mít' CHECK (json_valid(`data_charm`)),
  `data_item_time` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Thời gian bùa, nước phép, bình hút' CHECK (json_valid(`data_item_time`)),
  `pet` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Dữ liệu đệ tử' CHECK (json_valid(`pet`)),
  `data_magic_tree` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Cây đậu thần' CHECK (json_valid(`data_magic_tree`)),
  `data_mabu_egg` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Trứng Mabu' CHECK (json_valid(`data_mabu_egg`)),
  `data_duahau_egg` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Trứng dưa hấu / Pet đặc biệt' CHECK (json_valid(`data_duahau_egg`)),
  `data_black_ball` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT '[s1,s2,s3,s4,s5,s6,s7]' CHECK (json_valid(`data_black_ball`)),
  `data_side_task` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Nhiệm vụ phụ Bò Mộng' CHECK (json_valid(`data_side_task`)),
  `data_clan_task` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Nhiệm vụ bang hội' CHECK (json_valid(`data_clan_task`)),
  `data_achievement` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Thành tích nhận ngọc' CHECK (json_valid(`data_achievement`)),
  `dataTaskBadges` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Tiến trình nhiệm vụ mở khóa mua Danh hiệu' CHECK (`dataTaskBadges` is null or json_valid(`dataTaskBadges`)),
  `kol_task_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Tiến độ Nhiệm vụ KOL theo tháng (JSON)' CHECK (`kol_task_data` is null or json_valid(`kol_task_data`)),
  `data_card` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Bộ sưu tập thẻ bài Radar' CHECK (json_valid(`data_card`)),
  `data_luyentap` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Dữ liệu ủy thác luyện tập Offline' CHECK (json_valid(`data_luyentap`)),
  `vodaisinhtu` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Võ đài sinh tử cá nhân' CHECK (json_valid(`vodaisinhtu`)),
  `ruonggo` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Cấp độ rương gỗ' CHECK (json_valid(`ruonggo`)),
  `friends` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Danh sách bạn bè' CHECK (json_valid(`friends`)),
  `enemies` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Danh sách kẻ thù' CHECK (json_valid(`enemies`)),
  `baovetaikhoan` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Mã PIN / Khóa rương' CHECK (json_valid(`baovetaikhoan`)),
  `giftcode` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Lịch sử các mã giftcode đã nhập' CHECK (json_valid(`giftcode`)),
  `notify` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Thông báo riêng gửi tới nhân vật' CHECK (`notify` is null or json_valid(`notify`)),
  `have_tennis_space_ship` tinyint(1) DEFAULT 0 COMMENT 'Tàu Tennis bay tự do liên hành tinh'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

--
-- Đang đổ dữ liệu cho bảng `player`
--

INSERT INTO `player` (`id`, `account_id`, `name`, `head`, `gender`, `clan_id`, `create_time`, `firstTimeLogin`, `power_updated_at`, `total_power`, `task_id`, `sub_task`, `task_time`, `data_location`, `data_point`, `data_inventory`, `items_body`, `items_bag`, `items_box`, `items_box_caitrang`, `items_box_lucky_round`, `items_daban`, `skills`, `skills_shortcut`, `data_intrinsic`, `data_charm`, `data_item_time`, `pet`, `data_magic_tree`, `data_mabu_egg`, `data_duahau_egg`, `data_black_ball`, `data_side_task`, `data_clan_task`, `data_achievement`, `dataTaskBadges`, `kol_task_data`, `data_card`, `data_luyentap`, `vodaisinhtu`, `ruonggo`, `friends`, `enemies`, `baovetaikhoan`, `giftcode`, `notify`, `have_tennis_space_ship`) VALUES
(1004, 1, 'admin', 64, 0, -1, '2026-12-08 15:48:03', '2026-12-17 14:13:51', 1796813090832, 2105, 17, 0, 1796744887981, '[1,1060,184]', '[0,2105,2105,1000,1000,100,100,10,0,0,0,0,100,47]', '[0,38,0,0,0]', '[\"[-1,0,\\\"[]\\\",1797516831256]\",\"[-1,0,\\\"[]\\\",1797516831256]\",\"[-1,0,\\\"[]\\\",1797516831256]\",\"[-1,0,\\\"[]\\\",1797516831256]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\"]', '[\"[457,100000,\\\"[\\\\\\\"[37,0]\\\\\\\"]\\\",1796803151216]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\"]', '[\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831257]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\"]', '[\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831258]\",\"[-1,0,\\\"[]\\\",1797516831259]\",\"[-1,0,\\\"[]\\\",1797516831259]\"]', '[]', '[]', '[\"[0,1,1796813090831,0]\",\"[1,0,0,0]\",\"[6,0,0,0]\",\"[9,0,0,0]\",\"[10,0,0,0]\",\"[20,0,0,0]\",\"[22,0,0,0]\",\"[19,0,0,0]\"]', '[0,-1,-1,-1,-1,-1,-1,-1,-1,-1]', '[0,0,0]', '[1796744883541,1796744883541,1796744883541,1796744883541,1796744883541,1796744883541,1796744883541,1796744883541,1796744883541,1796744883541]', '[0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0]', '[]', '[1,5,0,1796744883541,1796744883541]', '[]', '[]', '[0,0,0,0,0,0,0]', '[-1,1797516871803,0,0,20,0]', '[-1,1797516871803,0,0,20,0]', '[\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[200,false]\",\"[0,false]\",\"[0,false]\",\"[2685000,false]\",\"[0,false]\",\"[0,false]\",\"[10000000,false]\",\"[0,false]\",\"[3,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\"]', '[{\"id\":\"1\",\"count\":\"0\",\"countMax\":\"1000000\",\"idBadgesReward\":\"218\"},{\"id\":\"2\",\"count\":\"0\",\"countMax\":\"100\",\"idBadgesReward\":\"219\"},{\"id\":\"3\",\"count\":\"0\",\"countMax\":\"300\",\"idBadgesReward\":\"220\"},{\"id\":\"4\",\"count\":\"0\",\"countMax\":\"5\",\"idBadgesReward\":\"221\"},{\"id\":\"5\",\"count\":\"0\",\"countMax\":\"1\",\"idBadgesReward\":\"222\"},{\"id\":\"6\",\"count\":\"0\",\"countMax\":\"10\",\"idBadgesReward\":\"223\"},{\"id\":\"7\",\"count\":\"0\",\"countMax\":\"20\",\"idBadgesReward\":\"1286\"},{\"id\":\"8\",\"count\":\"0\",\"countMax\":\"5\",\"idBadgesReward\":\"1287\"},{\"id\":\"9\",\"count\":\"0\",\"countMax\":\"500\",\"idBadgesReward\":\"224\"},{\"id\":\"10\",\"count\":\"0\",\"countMax\":\"30\",\"idBadgesReward\":\"225\"},{\"id\":\"11\",\"count\":\"0\",\"countMax\":\"30\",\"idBadgesReward\":\"1300\"},{\"id\":\"12\",\"count\":\"0\",\"countMax\":\"10\",\"idBadgesReward\":\"240\"},{\"id\":\"13\",\"count\":\"0\",\"countMax\":\"20\",\"idBadgesReward\":\"242\"},{\"id\":\"14\",\"count\":\"0\",\"countMax\":\"30\",\"idBadgesReward\":\"243\"},{\"id\":\"15\",\"count\":\"0\",\"countMax\":\"500\",\"idBadgesReward\":\"247\"},{\"id\":\"16\",\"count\":\"0\",\"countMax\":\"2000000\",\"idBadgesReward\":\"253\"},{\"id\":\"17\",\"count\":\"0\",\"countMax\":\"7\",\"idBadgesReward\":\"256\"},{\"id\":\"18\",\"count\":\"0\",\"countMax\":\"1\",\"idBadgesReward\":\"226\"}]', NULL, '[]', '[0,false,-1,1334,1797516871803,0,0,0,0,0]', '[false,0,0,0]', '[0,50000000,100,1796744883629,0]', '[]', '[]', '[0,false,1796744883781]', '[]', NULL, 0),
(1005, 2, 'admin123', 29, 1, -1, '2026-12-08 15:58:27', '2026-12-08 15:58:27', 0, 2000, 0, 3, 1796745513801, '[22,446,336]', '[0,2000,2000,1000,1000,100,100,10,0,0,0,0,100,95]', '[0,0,0,0,0]', '[\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\",\"[-1,0,\\\"[]\\\",1796745507665]\"]', '[\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507667]\"]', '[\"[-1,0,\\\"[]\\\",1796745507667]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\",\"[-1,0,\\\"[]\\\",1796745507668]\"]', '[\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507669]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\",\"[-1,0,\\\"[]\\\",1796745507670]\"]', '[]', '[]', '[\"[2,1,0,0]\",\"[3,0,0,0]\",\"[7,0,0,0]\",\"[11,0,0,0]\",\"[12,0,0,0]\",\"[17,0,0,0]\",\"[18,0,0,0]\",\"[19,0,0,0]\"]', '[2,-1,-1,-1,-1,-1,-1,-1,-1,-1]', '[0,0,0]', '[1796745507622,1796745507622,1796745507622,1796745507622,1796745507622,1796745507622,1796745507622,1796745507622,1796745507622,1796745507622]', '[0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0]', '[]', '[1,5,0,1796745507622,1796745507622]', '[]', '[]', '[0,0,0,0,0,0,0]', '[-1,1796745520346,0,0,20,0]', '[-1,1796745520347,0,0,20,0]', '[\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[17,false]\",\"[0,false]\",\"[0,false]\",\"[2000,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\",\"[0,false]\"]', '[]', NULL, '[]', '[0,false,-1,0,1796745520347,0,0,0,0,0]', '[false,0,0,0]', '[0,50000000,100,1796745507623,0]', '[]', '[]', '[0,false,1796745507671]', '[]', NULL, 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `shop_ky_gui`
--

DROP TABLE IF EXISTS `shop_ky_gui`;
CREATE TABLE `shop_ky_gui` (
  `id` int(11) NOT NULL,
  `player_id` int(11) NOT NULL,
  `tab` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `thoi_vang` int(11) NOT NULL COMMENT 'Giá bán bằng Thỏi Vàng (Item 457)',
  `quantity` int(11) NOT NULL,
  `itemOption` mediumtext NOT NULL,
  `isUpTop` int(11) NOT NULL,
  `isBuy` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `super_rank`
--

DROP TABLE IF EXISTS `super_rank`;
CREATE TABLE `super_rank` (
  `id` int(11) NOT NULL,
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
  `info` text NOT NULL COMMENT 'Snapshot chỉ số và ngoại trang làm Bot khi offline (JSON)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

--
-- Đang đổ dữ liệu cho bảng `super_rank`
--

INSERT INTO `super_rank` (`id`, `player_id`, `name`, `rank`, `last_pk_time`, `last_reward_time`, `ticket`, `win_streak`, `win`, `lose`, `history`, `info`) VALUES
(1000, 1000, 'admin', 1, 1796717967600, 1796717967953, 3, 0, 0, 0, '[]', '{\"head\":64,\"def\":0,\"hp\":100,\"dame\":17,\"body\":1107,\"leg\":58}'),
(1001, 1001, 'doan', 2, 1796129992895, 1796129992944, 3, 0, 0, 0, '[]', '{\"head\":64,\"def\":0,\"hp\":100,\"dame\":10,\"body\":57,\"leg\":58}'),
(1002, 1002, 'cfasdfasdf', 3, 1796296768782, 1796296768799, 3, 0, 0, 0, '[]', '{\"head\":31,\"def\":0,\"hp\":100,\"dame\":10,\"body\":57,\"leg\":58}'),
(1003, 1003, 'sadfasdf', 4, 1796296825711, 1796296825717, 3, 0, 0, 0, '[]', '{\"head\":6,\"def\":0,\"hp\":100,\"dame\":10,\"body\":57,\"leg\":58}'),
(1004, 1004, 'admin', 5, 1797516831276, 1797516831525, 3, 0, 0, 0, '[]', '{\"head\":64,\"def\":0,\"hp\":100,\"dame\":10,\"body\":57,\"leg\":58}'),
(1005, 1005, 'admin123', 6, 1796745507674, 1796745507683, 3, 0, 0, 0, '[]', '{\"head\":29,\"def\":0,\"hp\":100,\"dame\":10,\"body\":59,\"leg\":60}');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `clan`
--
ALTER TABLE `clan`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- Chỉ mục cho bảng `history_transaction`
--
ALTER TABLE `history_transaction`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `time_tran` (`time_tran`) USING BTREE;

--
-- Chỉ mục cho bảng `player`
--
ALTER TABLE `player`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `uk_player_name` (`name`) USING BTREE,
  ADD UNIQUE KEY `account_id` (`account_id`) USING BTREE,
  ADD KEY `clan_id` (`clan_id`) USING BTREE,
  ADD KEY `idx_player_power_rank` (`total_power`,`power_updated_at`,`id`) USING BTREE,
  ADD KEY `idx_player_task_rank` (`task_id`,`sub_task`,`task_time`,`id`) USING BTREE;

--
-- Chỉ mục cho bảng `shop_ky_gui`
--
ALTER TABLE `shop_ky_gui`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- Chỉ mục cho bảng `super_rank`
--
ALTER TABLE `super_rank`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `player_id` (`player_id`) USING BTREE,
  ADD KEY `rank` (`rank`) USING BTREE;

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `history_transaction`
--
ALTER TABLE `history_transaction`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `player`
--
ALTER TABLE `player`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1006;

--
-- AUTO_INCREMENT cho bảng `super_rank`
--
ALTER TABLE `super_rank`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1006;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
