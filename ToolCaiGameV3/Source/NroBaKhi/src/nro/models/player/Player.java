package nro.models.player;

import nro.services.PlayerAppearanceService;
import java.time.LocalDateTime;
import nro.utils.Functions;
import nro.models.npc.NonInteractiveNPC;
import nro.models.radar.Card;
import nro.models.radar.RadarCard;
import nro.services.RadarService;
import nro.models.map.timed_map.MajinBuuService;
import nro.models.skill.PlayerSkill;
import nro.models.task.SideTask;
import nro.models.task.ClanTask;
import nro.models.task.TaskMain;
import nro.server.Manager;
import nro.services.IntrinsicService;
import java.util.List;
import nro.models.clan.Clan;
import nro.models.intrinsic.IntrinsicPlayer;
import nro.models.item.Item;
import nro.models.item.ItemTime;
import nro.models.npc.MagicTree;
import nro.consts.ConstPlayer;
import nro.consts.ConstTask;
import nro.models.npc.MabuEgg;
import nro.models.mob.MobMe;
import nro.data.DataGame;
import nro.models.clan.ClanMember;
import nro.consts.ConstAchievement;
import nro.models.map.Zone;
import nro.interfaces.IPVP;
import nro.systems.matches.TYPE_LOSE_PVP;
import nro.models.skill.Skill;
import nro.services.Service;
import nro.network.MySession;
import nro.models.task.TaskPlayer;
import nro.models.map.timed_map.TimedMapManager;
import nro.network.Message;
import nro.server.Client;
import nro.services.EffectSkillService;
import nro.services.FriendAndEnemyService;
import nro.services.map.MapService;
import nro.services.PetService;
import nro.services.PlayerService;
import nro.services.TaskService;
import nro.services.map.ChangeMapService;
import nro.systems.combine.Combine;
import nro.consts.ConstDailyGift;
import nro.utils.Logger;
import nro.utils.Util;
import java.util.ArrayList;
import lombok.Getter;
import lombok.Setter;
import nro.models.map.timed_map.BlackBallWarService;
import nro.systems.matches.giai_dau.The23rdMartialArtCongressManager;
import nro.models.map.ItemMap;
import nro.models.map.MaBuHold;
import nro.models.map.timed_map.MajinBuu14H;
import nro.services.dungeon.SuperDivineWaterService;
import nro.systems.matches.dai_hoi_vo_thuat.The23rdMartialArtCongress;
import nro.services.daily_giftcode.DailyGiftData;
import nro.services.daily_giftcode.DailyGiftService;
import nro.services.InventoryService;
import nro.services.dungeon.NgocRongNamecService;
import nro.server.Maintenance;
import nro.services.shenron.Shenron_Event;
import java.util.Calendar;
import java.util.Date;
import java.util.HashMap;
import java.util.Iterator;
import java.util.Map;
import java.util.concurrent.Executors;
import nro.systems.minigame.ChonAiDay_Gem;
import nro.systems.minigame.ChonAiDay_Gold;
import nro.models.npc.DuaHauEgg;
import nro.models.player.badges.Badges;
import nro.models.player.badges.BadgesData;
import nro.services.ItemTimeService;
import nro.models.task.BadgesTask;
import nro.services.BadgesTaskService;

/**
 *
 * @author By Mr Blue
 *
 */
public class Player implements Runnable {

    // =========================================================================
    // PHẦN 1: THÔNG TIN CƠ BẢN NHÂN VẬT (ÁNH XẠ 1:1 VỚI BẢNG PLAYER CSDL MYSQL)
    // =========================================================================
    @Setter
    @Getter
    public MySession session;               // Phiên kết nối mạng Socket của nhân vật
    public long id;                         // ID nhân vật (Khóa chính bảng player)
    public String name;                     // Tên nhân vật
    public byte gender;                     // Giới tính/Hành tinh (0: Trái Đất, 1: Namếc, 2: Xayda)
    public boolean isNewMember;             // Cờ đánh dấu thành viên mới
    public short head;                      // ID ngoại hình phần đầu (tóc)
    public short body;                      // ID ngoại hình phần thân (áo)
    public short leg;                       // ID ngoại hình phần chân (quần)
    public boolean haveTennisSpaceShip;     // Sở hữu tàu vũ trụ Tennis (true/false)
    public String notify = null;            // Thông báo hiển thị cho người chơi (cột notify)
    public Date firstTimeLogin;             // Thời gian đăng nhập đầu tiên (cột firstTimeLogin)

    // --- Bang hội & Thành viên ---
    public Clan clan;                       // Bang hội nhân vật đang tham gia
    public ClanMember clanMember;           // Thông tin thành viên trong bang
    public String nameClan;                 // Tên bang hội hiển thị
    public long lastClanCheckIn = 0;        // Thời gian điểm danh bang hội gần nhất
    public LocalDateTime lastCheckIn;       // Mốc điểm danh

    // --- Bảo mật tài khoản & Mã bảo vệ ---
    public int mbv = 0;                     // Mã bảo vệ (0 là chưa đặt)
    public boolean baovetaikhoan;           // Trạng thái kích hoạt khóa bảo vệ tài khoản
    public long mbvtime;                    // Thời gian hiệu lực / mở khóa mã bảo vệ

    // =========================================================================
    // PHẦN 2: CÁC ĐỐI TƯỢNG MIỀN / CẤU TRÚC JSON (DOMAIN AGGREGATES & ENTITIES)
    // =========================================================================
    public Location location;               // Tọa độ vị trí (x, y) - data_location
    public NPoint nPoint;                   // Chỉ số sinh mệnh (HP, MP, Dame, Giáp, Chí mạng, Sức mạnh) - data_point
    public Inventory inventory;             // Túi đồ, rương, vàng ngọc, trang bị - data_inventory & items_*
    public PlayerSkill playerSkill;         // Bộ kỹ năng chiến đấu & phím tắt - skills & skills_shortcut
    public TaskPlayer playerTask;           // Hệ thống nhiệm vụ chính, nhiệm vụ ngày, bang - data_task & data_side_task
    public IntrinsicPlayer playerIntrinsic; // Nội tại nhân vật - data_intrinsic
    public MagicTree magicTree;             // Cây đậu thần - data_magic_tree
    public Charms charms;                   // Bùa chú nâng cấp - data_charm
    public ItemTime itemTime;               // Thời gian hiệu lực các loại bùa / vật phẩm sử dụng - data_item_time
    public RewardBlackBall rewardBlackBall; // Phần thưởng Ngọc Rồng Đen - data_black_ball
    public Pet pet;                         // Đệ tử đi theo - pet
    public NewPet newPet;                   // Thú cưng đi theo mới (NewPet)
    public MobMe mobMe;                     // Quái theo sau (kỹ năng đẻ trứng)
    public MabuEgg mabuEgg;                 // Trứng Ma Bư ấp nở - data_mabu_egg
    public DuaHauEgg DuaHauEgg;             // Trứng dưa hấu sự kiện - data_duahau_egg
    public List<Friend> friends;            // Danh sách bạn bè - friends
    public List<Enemy> enemies;             // Danh sách kẻ thù - enemies
    public List<Card> Cards = new ArrayList<>(); // Bộ thẻ bài Radar - data_card
    public Achievement achievement;         // Thành tựu người chơi - data_achievement
    public GiftCode giftCode;               // Lịch sử nhận GiftCode - giftcode
    public SuperRank superRank;             // Dữ liệu Đấu Trường Siêu Hạng - rank
    public Badges badges;                   // Danh hiệu nhân vật
    public List<BadgesData> dataBadges = new ArrayList<>(); // Dữ liệu danh hiệu đã mở
    public List<BadgesTask> dataTaskBadges = new ArrayList<>(); // Dữ liệu tiến độ nhiệm vụ danh hiệu - dataTaskBadges
    public List<DailyGiftData> dailyGiftData = new ArrayList<>(); // Dữ liệu điểm danh nhận quà hàng ngày - dailyGift
    public ItemEvent itemEvent;             // Dữ liệu sự kiện vật phẩm (TVGS, Hoa Hồng, Bánh)

    // =========================================================================
    // PHẦN 3: TRẠNG THÁI VẬN HÀNH RUNTIME TRONG RAM (GAME LOOP & VOLATILE)
    // =========================================================================
    public boolean isPlayer;                // Là nhân vật người chơi thật
    public boolean isPet;                   // Là đệ tử
    public boolean isNewPet;                // Là Pet loại mới 1
    public boolean isNewPet1;               // Là Pet loại mới 2
    public boolean isBoss;                  // Là Boss
    public boolean isBot;                   // Là Bot giả lập
    public boolean isCopy;                  // Là phân thân sao chép
    public boolean isOffline = false;       // Cờ đánh dấu người chơi đang ở trạng thái offline
    public byte type = 0;                   // Loại đối tượng
    public byte typePk;                     // Kiểu PK (cờ, đồ sát, thách đấu)
    public byte cFlag;                      // Cờ hiệu PK (0-8)
    public IPVP pvp;                        // Phiên giao đấu PVP
    public byte maxTime = 30;               // Thời gian tối đa trong một số phiên
    public int deltaTime;                   // Độ trễ điều phối vòng lặp update

    // --- Vị trí & Di chuyển ---
    public Zone zone;                       // Khu vực hiện tại nhân vật đang đứng
    public int mapIdBeforeLogout;           // Map ID lưu lại trước khi logout để phục hồi
    public Zone mapBeforeCapsule;           // Map trước khi sử dụng capsule bay
    public List<Zone> mapCapsule;           // Danh sách map trong capsule
    public int xSend, ySend;                // Tọa độ gửi cho client
    public boolean isFly;                   // Cờ trạng thái nhân vật đang bay
    public long timeChangeZone;             // Thời điểm đổi khu vực gần nhất
    public boolean thongBaoChangeMap;       // Cờ bật thông báo đổi map
    public String textThongBaoChangeMap;    // Nội dung thông báo đổi map
    public boolean changeMapVIP;            // Cờ chuyển map VIP

    // --- Sống / Chết & Hồi sinh ---
    public boolean justRevived;             // Cờ vừa được hồi sinh
    public long lastTimeRevived;            // Mốc thời gian hồi sinh gần nhất
    public boolean lostByDeath;             // Thua do bị tiêu diệt
    public boolean thongBaoThua;            // Cờ thông báo thua cuộc
    public String textThongBaoThua;         // Nội dung thông báo thua cuộc
    public long totalDamageTaken;           // Tổng sát thương phải nhận

    // --- Hiệu ứng, Hợp thể & Nâng cấp ---
    public Map<Integer, Long> activeEffects = new HashMap<>(); // Danh sách ID hiệu ứng và thời hạn hết
    public SetClothes setClothes;           // Bộ đồ kích hoạt set kích hoạt (SKH)
    public EffectSkill effectSkill;         // Hiệu ứng kỹ năng (thôi miên, trói, choáng)
    public EffectSkin effectSkin;           // Hiệu ứng cải trang
    public Fusion fusion;                   // Trạng thái hợp thể (bông tai porata / lưỡng long nhất thể)
    public Combine combineNew;              // Thao tác kết hợp / đập đồ / nâng cấp bà Hạt Mít
    public IDMark idMark;                   // Quản lý cờ menu tương tác, shop, nạp dữ liệu
    public NewSkill newSkill;               // Kỹ năng mới mở rộng
    public Satellite satellite;             // Vệ tinh hỗ trợ
    public DropItem dropItem;               // Xử lý rơi vật phẩm của nhân vật
    public PlayerEvent event;               // Quản lý sự kiện riêng của người chơi
    public LearnSkill LearnSkill;           // Học kỹ năng
    public List<Integer> BoughtSkill = new ArrayList<>(); // Danh sách ID skill đã mua
    public Item itemLoa = null;             // Vật phẩm loa phóng thanh

    // --- Thời gian hồi & Chống Spam ---
    public long lastTimeEatPea;             // Thời gian hồi ăn đậu thần
    public long lastUseOptionTime;          // Thời điểm sử dụng chức năng gần nhất (chống click spam)
    public String captcha = "";             // Mã captcha bảo vệ
    public boolean doesNotAttack;           // Trạng thái bị khóa không thể tấn công
    public long lastTimePlayerNotAttack;    // Mốc thời gian bắt đầu bị khóa đánh
    public int timeNotAttack = 1800000;     // Thời lượng khóa đánh (mặc định 30 phút)
    public String lastChatMessage;          // Tin nhắn chat gần nhất

    // --- Kẻ thù tạm thời & Cơ chế giải phóng ---
    public List<Player> temporaryEnemies = new ArrayList<>(); // Kẻ thù tạm thời trong phiên PK
    public boolean beforeDispose;           // Cờ dọn dẹp bộ nhớ trước khi hủy thực thể
    public Player menuPlayer;               // Nhân vật đang tương tác menu cùng
    public String originalName;             // Tên gốc ban đầu của nhân vật (trước khi đổi tên/hóa thân)

    // =========================================================================
    // PHẦN 4: HỆ THỐNG VIP & LUYỆN TẬP TỰ ĐỘNG (AUTO TRAINING & OFFLINE)
    // =========================================================================
    public byte vip;                        // Cấp độ VIP (0: thường, 1-3: VIP)
    public long timevip;                    // Thời hạn VIP
    public int vipPurchaseCount;            // Số lần gia hạn VIP
    public boolean nhanVangNangVIP;         // Đã nhận vàng thưởng nâng cấp VIP chưa
    public boolean nhanDeTuNangVIP;         // Đã nhận đệ tử nâng cấp VIP chưa
    public boolean nhanSKHVIP;              // Đã nhận set kích hoạt VIP chưa
    public int timesPerDayCuuSat;           // Số lần cừu sát trong ngày
    public long lastTimeCuuSat;             // Thời điểm cừu sát gần nhất

    // --- Luyện tập Offline & Tự động ---
    public Traning traning;                 // Bộ điều phối luyện tập
    public int levelLuyenTap;               // Cấp độ luyện tập
    public boolean isThachDau;              // Đang trong trạng thái thách đấu luyện tập
    public int tnsmLuyenTap;                // Tiềm năng sức mạnh tích lũy khi luyện tập
    public boolean dangKyTapTuDong;         // Cờ đăng ký tập tự động (Auto Train)
    public long lastTimeOffline;            // Mốc thời gian bắt đầu offline
    public int mapIdDangTapTuDong;          // Map đăng ký tập tự động
    public int lastMapOffline;              // Map trước khi offline
    public int lastZoneOffline;             // Khu vực trước khi offline
    public int lastXOffline;                // Tọa độ X trước khi offline
    public String thongBaoTapTuDong;        // Thông báo kết quả tập tự động
    public boolean teleTapTuDong;           // Dịch chuyển đến bãi tập tự động
    public int autoTrainState = 0;          // Trạng thái máy luyện tập tự động

    // =========================================================================
    // PHẦN 5: MINI GAMES, PHÓ BẢN & ĐẤU TRƯỜNG (DUNGEONS & CHALLENGES)
    // =========================================================================
    // --- Bản Đồ Kho Báu (BDKB) ---
    public int timesPerDayBDKB = 0;         // Số lượt đi BDKB trong ngày
    public long lastTimeJoinBDKB;           // Mốc thời gian tham gia BDKB gần nhất
    public long lastTimeOpenBDKBSession;    // Mốc thời gian mở phiên BDKB
    public int levelBDKBDone;               // Cấp độ BDKB cao nhất đã hoàn thành
    public long timeBDKBDone;               // Thời gian hoàn thành BDKB
    public long lastTimeUpdateTopBDKB;      // Thời gian cập nhật BXH BDKB

    // --- Con Đường Rắn Độc (CDRD) ---
    public boolean joinCDRD;                // Cờ tham gia CDRD
    public long lastTimeJoinCDRD;           // Thời điểm tham gia CDRD gần nhất
    public boolean talkToThuongDe;          // Đã đối thoại với Thượng Đế
    public boolean talkToThanMeo;           // Đã đối thoại với Thần Mèo
    public int levelCDRDDone;               // Cấp độ CDRD cao nhất hoàn thành
    public long timeCDRDDone;               // Thời gian hoàn thành CDRD
    public long lastTimeUpdateTopCDRD;      // Cập nhật BXH CDRD

    // --- Khí Gas Hủy Diệt ---
    public int levelKhiGasDone;             // Cấp độ Khí Gas hoàn thành
    public long timeKhiGasDone;             // Thời gian hoàn thành Khí Gas
    public long lastTimeUpdateTopKhiGas;    // Cập nhật BXH Khí Gas
    public long destronGas70CompletionCount;// Số lần vượt Khí Gas cấp 70 (KOL)

    // --- Doanh Trại Độc Nhãn ---
    public long lastTimeJoinDT;             // Thời điểm tham gia Doanh Trại gần nhất

    // --- Rương Gỗ & Đại Hội Võ Thuật 23 ---
    public int levelWoodChest;              // Cấp độ mở rương gỗ
    public long goldChallenge;              // Vàng đặt cược thách đấu
    public long rubyChallenge;              // Hồng ngọc đặt cược
    public long lastTimeRewardWoodChest;    // Thời điểm nhận thưởng rương gỗ gần nhất
    public List<Item> itemsWoodChest = new ArrayList<>(); // Danh sách vật phẩm trong rương gỗ
    public int indexWoodChest;              // Chỉ mục ô rương gỗ đang mở
    public List<String> textRuongGo = new ArrayList<>(); // Nội dung ghi chú rương gỗ
    public long lastTimePKDHVT23;           // Thời điểm PK tại ĐHVT 23 gần nhất
    public boolean isPKDHVT;                // Cờ đang trong trận ĐHVT
    public long martialArtsTournamentWins;  // Số lần vô địch ĐHVT (KOL)

    // --- Võ Đài Sinh Tử (VDST) ---
    public long lastTimePKVoDaiSinhTu;      // Thời điểm PK Võ Đài Sinh Tử gần nhất
    public boolean haveRewardVDST;          // Có phần thưởng VDST đang chờ nhận
    public int thoiVangVoDaiSinhTu;         // Số thỏi vàng thưởng VDST
    public long timePKVDST;                 // Thời gian trận đấu VDST

    // --- Siêu Thần Thủy (STT) & Pocolo ---
    public boolean callBossPocolo;          // Cờ gọi Boss Piccolo
    public Zone zoneSieuThanhThuy;          // Vùng đấu Siêu Thần Thủy
    public boolean winSTT;                  // Thắng trận Siêu Thần Thủy
    public long lastTimeWinSTT;             // Mốc thời gian thắng STT gần nhất
    public long lastTimeUpdateSTT;          // Mốc cập nhật STT

    // --- Map Ma Bư 14H / 2H ---
    public MajinBuu14H maBu2H;              // Phiên map Ma Bư 14H
    public boolean isUntargetable = false;  // Không thể bị chọn làm mục tiêu
    public boolean isMabuHold;              // Bị Ma Bư trói/giữ
    public MaBuHold maBuHold;               // Đối tượng giữ của Ma Bư
    public int precentMabuHold;             // Tỷ lệ thoát khỏi Ma Bư giữ
    public boolean isPhuHoMapMabu;          // Cờ hưởng bùa hộ mệnh map Ma Bư
    public FightMabu fightMabu;             // Chiến đấu Ma Bư
    public List<Zone> mapMaBu;              // Danh sách khu vực map Ma Bư

    // --- Sự Kiện Gọi Rồng Thần (Shenron) ---
    public long lastTimeShenronAppeared;    // Mốc thời gian Rồng Thần xuất hiện gần nhất
    public boolean isShenronAppear;         // Cờ Rồng Thần đang xuất hiện
    public Shenron_Event shenronEvent;      // Bộ xử lý sự kiện Rồng Thần

    // --- Ngọc Rồng Sao Đen (Black Ball War) ---
    public List<Zone> mapBlackBall;         // Danh sách zone map Ngọc Rồng Sao Đen

    // --- Ngọc Rồng Namếc ---
    public short idNRNM = -1;               // ID Ngọc Rồng Namếc đang nhặt
    public short idGo = -1;                 // ID chỉ hướng di chuyển
    public long lastTimePickNRNM;           // Mốc thời gian nhặt NRNM gần nhất

    // =========================================================================
    // PHẦN 6: SỰ KIỆN, NHIỆM VỤ KOL & CÁC BIẾN TÍCH LŨY (EVENTS & STATS)
    // =========================================================================
    // --- Nhiệm vụ KOL ---
    public int kolQuestStage;               // Giai đoạn tiến độ nhiệm vụ KOL
    public int kolVIPQuestStage;            // Giai đoạn tiến độ nhiệm vụ KOL VIP
    public long dailySuperHardQuestCompletionCount; // Số lần hoàn thành nhiệm vụ siêu khó trong ngày
    public long bossBabyDefeatParticipationCount;   // Số lần tham gia tiêu diệt Boss Baby
    public long monsterKillCountAutoTrain;          // Số lượng quái tiêu diệt trong chế độ luyện tập

    // --- Điểm Tích Lũy Sự Kiện ---
    public int point_sukien;                // Điểm sự kiện chung
    public int point_sukien1;               // Điểm sự kiện phân loại 1
    public int point_sukien2;               // Điểm sự kiện phân loại 2
    public int point_vuahung;               // Điểm sự kiện Vua Hùng
    public int point_maydam;                // Điểm máy đấm
    public long total_damage_maydam;        // Tổng sát thương tích lũy máy đấm
    public int thachdauwhis = 0;            // Thách đấu Whis
    public int DuaHau;                      // Điểm dưa hấu
    public long thoiGianBatDauTrong;        // Thời gian bắt đầu trồng dưa
    public int soLuongDuaTrongHomNay;       // Số lượng dưa đã trồng trong ngày
    public int rewardEggs;                  // Trứng thưởng
    private long duaHauStartTime;           // Thời điểm bắt đầu dưa hấu
    public int mamcay;                      // Mầm cây
    public long timemamcay;                 // Thời gian mầm cây
    public int tayThong;                    // Cây thông Noel

    // --- Điểm Phân Loại Sự Kiện (Event Points 1-6) ---
    public int eventPointType1;             // Điểm sự kiện loại 1
    public int eventPointType2;             // Điểm sự kiện loại 2
    public int eventPointType3;             // Điểm sự kiện loại 3
    public int eventPointType4;             // Điểm sự kiện loại 4
    public int eventPointType5;             // Điểm sự kiện loại 5
    public int eventPointType6;             // Điểm sự kiện loại 6
    public boolean checkDailyReward;        // Đã nhận thưởng ngày chưa
    public boolean checkTopReward1;         // Đã nhận thưởng Top 1 chưa
    public boolean checkTopReward2;         // Đã nhận thưởng Top 2 chưa
    public boolean checkTopReward3;         // Đã nhận thưởng Top 3 chưa

    // --- Con Số May Mắn & Vàng/Ngọc Mini Game ---
    public int gemNormar;                   // Ngọc thường minigame
    public int gemVIP;                      // Ngọc VIP minigame
    public int goldNormar;                  // Vàng thường minigame
    public int goldVIP;                     // Vàng VIP minigame
    public int id_CSMM_Gold;                // ID phiên con số may mắn vàng

    // --- Bình Chọn Hạt Mít & Người Chơi ---
    public int binhChonHatMit;              // Điểm bình chọn bà Hạt Mít
    public int binhChonPlayer;              // Điểm bình chọn người chơi
    public Zone zoneBinhChon;               // Vùng diễn ra bình chọn

    // --- Nhận Thỏi Vàng ---
    public boolean danhanthoivang;          // Đã nhận thỏi vàng miễn phí chưa
    public long lastRewardGoldBarTime;      // Thời gian nhận thỏi vàng gần nhất

    // --- Giao Dịch Qua Web (WVP) ---
    public List<Item> itemsTradeWVP = new ArrayList<>(); // Danh sách item giao dịch WVP
    public long goldTradeWVP;               // Vàng giao dịch WVP
    public boolean tradeWVP;                // Cờ đang giao dịch WVP
    public long plIdWVP;                    // ID đối tác giao dịch WVP

    // --- Biến Trạng Thái Khác ---
    public boolean isMayDoSucManh = false;  // Máy dò sức mạnh
    public boolean powerReduced = false;    // Đã bị giảm sức mạnh
    public boolean hasReducedPower = false; // Đã từng giảm sức mạnh ở tương lai
    public long originalPower = -1;         // Sức mạnh ban đầu trước khi giảm
    public boolean receivedKilis = false;   // Đã nhận năng lượng Kilis
    public int typeChibi;                   // Loại biến hình Chibi
    public long lastTimeChibi;              // Thời điểm biến hình Chibi
    public long lastTimeUpdateChibi;        // Cập nhật trạng thái Chibi
    public long lastPkCommesonTime;         // Thời gian PK Commeson
    public long timeChangeMap144;           // Thời điểm chuyển map 144
    public int timeGohome;                  // Thời gian về nhà
    public long lastUpdateGohomeTime;       // Cập nhật thời gian về nhà
    public boolean goHome;                  // Cờ trạng thái về nhà
    public boolean canReward;               // Cờ có thể nhận thưởng
    public boolean haveReward;              // Cờ có phần thưởng chờ
    public long lastTimeChangeBadges;       // Thời điểm đổi danh hiệu gần nhất
    public long lastChallengeGauTuongCuopTime; // Thách đấu Gấu Tướng Cướp
    public long lastChallengeGauTuopCuopTime;  // Thách đấu Gấu Tướng Cướp (tương thích)

    public Player() {
        LearnSkill = new LearnSkill();
        lastUseOptionTime = System.currentTimeMillis();
        location = new Location();
        nPoint = new NPoint(this);
        inventory = new Inventory();
        playerSkill = new PlayerSkill(this);
        setClothes = new SetClothes(this);
        effectSkill = new EffectSkill(this);
        fusion = new Fusion(this);
        playerIntrinsic = new IntrinsicPlayer();
        rewardBlackBall = new RewardBlackBall(this);
        fightMabu = new FightMabu(this);
        idMark = new IDMark();
        this.idMark = new IDMark();
        combineNew = new Combine();
        playerTask = new TaskPlayer();
        friends = new ArrayList<>();
        enemies = new ArrayList<>();
        itemTime = new ItemTime(this);
        charms = new Charms(this);
        effectSkin = new EffectSkin(this);
        newSkill = new NewSkill(this);
        satellite = new Satellite();
        achievement = new Achievement(this);
        giftCode = new GiftCode();
        traning = new Traning();
        itemEvent = new ItemEvent(this);
        superRank = new SuperRank(this);
        dropItem = new DropItem(this);
        event = new PlayerEvent(this);
        badges = new Badges();
    }

    // =========================================================================
    // [REFACTOR DDD/FACTORY METHOD] KHỞI TẠO THỰC THỂ PLAYER MỚI TẠO
    // Chuyển toàn bộ quyền điều phối khởi tạo các đối tượng miền (Location, NPoint, 
    // Inventory, Skills, Charms, Task, MagicTree, Intrinsic) về cho Player quản lý
    // =========================================================================
    public static Player createDefaultPlayer(int userId, String name, byte gender, int head) {
        Player player = new Player();
        player.id = userId;                         // ID người chơi (khóa chính liên kết bảng account)
        player.name = name;                         // Tên hiển thị nhân vật trong game
        player.gender = gender;                     // Giới tính/Hành tinh (0: Trái Đất, 1: Namếc, 2: Xayda)
        player.head = (short) head;                 // ID ngoại hình phần đầu (tóc) ban đầu
        player.haveTennisSpaceShip = false;         // Cờ sở hữu tàu Tennis (mặc định false)

        // Vị trí xuất hiện mặc định theo hành tinh (Trái đất: 39, Namếc: 40, Xayda: 41)
        player.location.x = 100;                    // Tọa độ x ban đầu tại map nhà
        player.location.y = 384;                    // Tọa độ y ban đầu tại map nhà
        player.mapIdBeforeLogout = 39 + gender;     // Map ID nhà gốc để load khi vào game (39: Trái Đất, 40: Namếc, 41: Xayda)

        // Khởi tạo chỉ số cơ bản
        player.nPoint.initDefaultNewPlayer();       // Thiết lập HP/MP=100, Dame=10, Sức mạnh/Tiềm năng=2000

        // Xong
        player.inventory.initDefaultNewPlayer();    // Tự đóng gói: Vàng/Ngọc/Ruby=0, limitGold=2 tỷ, 15 ô body, 20 ô bag, 20 ô box, 40 ô cải trang phẳng

        // Cây đậu thần cấp 1, 5 hạt đậu
        long now = System.currentTimeMillis();
        player.magicTree = new MagicTree(player, (byte) 1, (byte) 5, now, false, now); // Cây đậu cấp 1, có sẵn 5 hạt đậu

        // Bùa mặc định thời hạn bắt đầu từ thời điểm tạo
        player.charms.initDefaultCharms(now);       // Khởi tạo 10 mốc thời gian bùa bằng mốc hiện tại

        // Kỹ năng ban đầu theo hành tinh & phím tắt
        player.playerSkill.initDefaultSkills(gender); // Chiêu 1 lv1, các chiêu còn lại lv0, phím tắt 0

        // Nhiệm vụ chính đầu tiên & nhiệm vụ phụ
        TaskMain taskMain = TaskService.gI().getTaskMainById(player, (Manager.TEST ? 28 : 0)); // Lấy template nhiệm vụ đầu tiên
        if (taskMain != null) {
            player.playerTask.taskMain = taskMain;  // Gán nhiệm vụ chính
        }
        player.playerTask.sideTask = new SideTask(); // Khởi tạo nhiệm vụ hàng ngày
        player.playerTask.sideTask.leftTask = 20;   // 20 lượt nhận nhiệm vụ phụ mỗi ngày
        player.playerTask.clanTask = new ClanTask(); // Khởi tạo nhiệm vụ bang hội

        // Nội tại khởi tạo mặc định (chưa mở, 0 lần mở)
        player.playerIntrinsic.intrinsic = IntrinsicService.gI().getIntrinsicById(0); // Nội tại id 0 (chưa kích hoạt)
        player.playerIntrinsic.countOpen = 0;       // Số lần mở nội tại bằng vàng trong ngày: 0

        return player;
    }

    //--------------------------------------------------------------------------
    public boolean isDie() {
        if (this.nPoint != null && this.nPoint.hp <= 0) {
            if (this.zone != null && MapService.gI().isMapTuongLai(this.zone.map.mapId) && !this.hasReducedPower) {
                if (this.originalPower == -1) {
                    this.originalPower = this.nPoint.power;
                }
                long reducedPower = (long) (this.originalPower * 0.99);
                this.nPoint.power = reducedPower;
                this.hasReducedPower = true;
            }
            return true;
        }
        return false;
    }

    public void sendMessage(Message msg) {
        if (this.session != null) {
            session.sendMessage(msg);
        }
    }

    public boolean isPl() {
        return isPlayer && !isBot && !isPet && !isBoss && !isNewPet && !isNewPet1 && !(this instanceof NonInteractiveNPC);
    }

    @Override
    public void run() {
        Functions.sleep(500);
        while (!Maintenance.isRunning && session != null && session.isConnected() && this.name != null) {
            long st = System.currentTimeMillis();
            update();
            Functions.sleep(Math.max(1000 - (System.currentTimeMillis() - st), 10));
        }
    }

    public void start() {
        Thread.ofVirtual().name("Update player " + this.name).start(this);
    }

    public void update() {
        if (!this.beforeDispose) {
            try {
                if (this.zone != null || (!this.isPl() && this.zone == null)) {
                    if (itemTime != null) {
                        itemTime.update();
                    }
                    if (magicTree != null) {
                        magicTree.update();
                    }
                    if (this.zone != null && hasEffect(this, 7143)) {
                        activeEffects.entrySet().removeIf(entry -> System.currentTimeMillis() >= entry.getValue());
                        this.spreadEffectToNearbyPlayers();
                    }
                    if (this.isPl() && this.zone != null && this.zone.map.mapId == this.gender + 21 && (TaskService.gI().getIdTask(this) == ConstTask.TASK_0_0 || TaskService.gI().getIdTask(this) == ConstTask.TASK_0_1)) {
                        this.playerTask.taskMain.index = 2;
                        TaskService.gI().sendTaskMain(this);
                    }
                }
                if ((this.zone != null && !MapService.gI().isHome(this.zone.map.mapId)) || (!this.isPl() && this.zone == null)) {
                    if (isPl() && idMark != null && idMark.isBan() && Util.canDoWithTime(idMark.getLastTimeBan(), 5000)) {
                        Client.gI().kickSession(session);
                        return;
                    }
                    if (nPoint != null) {
                        nPoint.update();
                    }
                    if (fusion != null) {
                        fusion.update();
                    }
                    if (effectSkill != null) {
                        effectSkill.update();
                    }
                    if (mobMe != null) {
                        mobMe.update();
                    }
                    if (effectSkin != null) {
                        effectSkin.update();
                    }
                    if (pet != null) {
                        pet.update();
                    }
                    if (event != null) {
                        event.update();
                    }
                    if (newPet != null) {
                        newPet.update();
                    }
                    if (satellite != null) {
                        satellite.update();
                    }
                    if (this.isPl() && !this.isBot && !this.isDie() && this.effectSkill != null && !this.effectSkill.isChibi && Util.canDoWithTime(lastTimeChibi, 1000)) {
                        if (Util.isTrue(20, 100) && !MapService.gI().isMapBlackBallWar(this.zone.map.mapId)) {
                            EffectSkillService.gI().setChibi(this, 600000);
                        }
                        lastTimeChibi = System.currentTimeMillis();
                    }
                    if (this.isPl() && !this.isBot && !this.isDie() && this.effectSkill != null && this.effectSkill.isChibi && Util.canDoWithTime(lastTimeUpdateChibi, 1000)) {
                        if (this.typeChibi == 1) {
                            if (this.nPoint.mp < this.nPoint.mpMax) {
                                if (this.nPoint.mpMax - this.nPoint.mp < this.nPoint.mpMax / 10) {
                                    this.nPoint.mp = this.nPoint.mpMax;
                                } else {
                                    this.nPoint.mp += this.nPoint.mpMax / 10;
                                }
                            }
                            PlayerService.gI().sendInfoMp(this);
                        } else if (this.typeChibi == 3) {
                            if (this.nPoint.hp < this.nPoint.hpMax) {
                                if (this.nPoint.hpMax - this.nPoint.hp < this.nPoint.hpMax / 10) {
                                    this.nPoint.hp = this.nPoint.hpMax;
                                } else {
                                    this.nPoint.hp += this.nPoint.hpMax / 10;
                                }
                            }
                            PlayerService.gI().sendInfoHp(this);
                        }
                        lastTimeUpdateChibi = System.currentTimeMillis();
                    }
                    if (this.isPl() && this.achievement != null) {
                        this.achievement.done(ConstAchievement.HOAT_DONG_CHAM_CHI, 1000);
                    }
                    if (this.isPl()) {
                        if (TimedMapManager.gI().checkAndKickIfClosed(this)) {
                            return;
                        }
                        TaskService.gI().sendUpdateCountSubTask(this);
                        autoSendBadges();
                        BadgesTaskService.updateDoneTask(this);
                        sendTextTimeDaiLyGift();
                    }
                    if (this.isPl() && this.effectSkill != null && this.effectSkill.isMabuHold) {
                        this.nPoint.subHP(this.nPoint.hpMax / 100);
                        if (Util.isTrue(1, 10)) {
                            Service.gI().chat(this, "Cứu tôi với");
                        }
                        PlayerService.gI().sendInfoHp(this);
                        if (this.precentMabuHold > 15) {
                            EffectSkillService.gI().removeMabuHold(this);
                        }
                        if (this.nPoint.hp <= 0) {
                            EffectSkillService.gI().removeMabuHold(this);
                            setDie();
                        }
                    }

                    if (this.zone != null && this.effectSkin != null && this.effectSkin.xHPKI > 1 && !MapService.gI().isMapBlackBallWar(this.zone.map.mapId)) {
                        this.effectSkin.xHPKI = 1;
                        this.nPoint.calPoint();
                        Service.gI().point(this);
                    }

                    if (this.zone != null && this.effectSkin != null && this.effectSkin.xDame > 1 && !MapService.gI().isMapBlackBallWar(this.zone.map.mapId)) {
                        this.effectSkin.xDame = 1;
                        this.nPoint.calPoint();
                        Service.gI().point(this);
                    }

                    if (this.isPl() && this.zone != null) {
                        fixBlackBallWar();
                    }

                    if (this.zone != null && this.zone.map.mapId == (21 + this.gender)) {
                        if (this.mabuEgg != null) {
                            this.mabuEgg.sendMabuEgg();
                        }
                    }
                    if (this.zone != null && this.zone.map.mapId == (21 + this.gender)) {
                        if (this.DuaHauEgg != null) {
                            this.DuaHauEgg.sendDuaHauEgg();
                        }
                    }

                    if (this.isPhuHoMapMabu && this.zone != null && !MapService.gI().isMapMabu2H(this.zone.map.mapId)) {
                        this.isPhuHoMapMabu = false;
                        this.nPoint.calPoint();
                        Service.gI().point(this);
                        Service.gI().Send_Info_NV(this);
                        Service.gI().Send_Caitrang(this);
                    }

                    if (this.isPl() && this.clan != null && this.clan.ConDuongRanDoc != null
                            && this.joinCDRD && this.clan.ConDuongRanDoc.allMobsDead
                            && this.talkToThanMeo && this.zone.map.mapId == 47
                            && Util.canDoWithTime(timeChangeMap144, 5000)) {
                        ChangeMapService.gI().changeMapYardrat(this, this.clan.ConDuongRanDoc.getMapById(144), 300 + Util.nextInt(-100, 100), 312);
                        this.timeChangeMap144 = System.currentTimeMillis();
                    }
                    if (this.isPl() && this.zone != null && !MapService.gI().isMapMaBu(this.zone.map.mapId) && (this.cFlag == 9 || this.cFlag == 10)) {
                        Service.gI().changeFlag(this, 0);
                    }
                    if (this.isPl()) {
                        autoSendBadges();
                        BadgesTaskService.updateDoneTask(this);
                    }

                    if (this.isPl() && this.superRank != null) {
                        if (Util.isAfterMidnight(this.superRank.lastRewardTime)) {
                            this.superRank.reward();
                        }
                    }

                    if (this.isPl() && this.zone != null && MapService.gI().isMapMaBu(this.zone.map.mapId) && this.cFlag != 9 && this.cFlag != 10) {
                        Service.gI().changeFlag(this, Util.nextInt(9, 10));
                    }
                    if (dropItem != null) {
                        dropItem.update();
                    }
                    MajinBuuService.gI().update(this);
                    SuperDivineWaterService.gI().update(this);
                    if (!isBoss && this.idMark != null && this.idMark.isGotoFuture() && Util.canDoWithTime(this.idMark.getLastTimeGoToFuture(), 60000)) {
                        ChangeMapService.gI().changeMapBySpaceShip(this, 102, -1, Util.nextInt(60, 200));
                        this.idMark.setGotoFuture(false);
                    }
                }
            } catch (Exception e) {
                Logger.logException(Player.class, e, "Lỗi tại player: " + this.name);
            }
        }
    }

    public void autoSendBadges() {
        Iterator<BadgesData> iterator = dataBadges.iterator();
        while (iterator.hasNext()) {
            BadgesData data = iterator.next();
            if (System.currentTimeMillis() >= data.timeofUseBadges) {
                iterator.remove();
            } else if (data.isUse) {
                badges.idBadges = data.idBadGes;
            }
        }

        if (badges.idBadges != -1 && Util.canDoWithTime(badges.lastTimeSendBadges, 10000)) {
            Service.gI().sendBadgesPlayer(this, 5, badges.idBadges);
            badges.lastTimeSendBadges = System.currentTimeMillis();
            this.nPoint.update();
            Service.gI().point(this);
        }
    }

    public static final short[][] idOutfitFusion = PlayerAppearanceService.idOutfitFusion;
    public static final short[][] idOutfitGod = PlayerAppearanceService.idOutfitGod;
    public static final short[][][] idOutfitHalloween = PlayerAppearanceService.idOutfitHalloween;
    public static final short[][] idOutfitMafuba = PlayerAppearanceService.idOutfitMafuba;

    public String percentGold(int type) {
        try {
            if (type == 0) {
                double denominator = ChonAiDay_Gold.gI().goldNormar;
                if (denominator != 0) {
                    double percent = ((double) this.goldNormar / denominator) * 100;
                    return String.valueOf(Math.ceil(percent));
                } else {
                    return "0";
                }
            } else if (type == 1) {
                double denominator = ChonAiDay_Gold.gI().goldVip;
                if (denominator != 0) {
                    double percent = ((double) this.goldVIP / denominator) * 100;
                    return String.valueOf(Math.ceil(percent));
                } else {
                    return "0";
                }
            }
        } catch (ArithmeticException e) {
            return "0";
        }
        return "0";
    }

    public String percentGem(int type) {
        try {
            if (type == 0) {
                double denominator3 = ChonAiDay_Gem.gI().gemNormar;
                if (denominator3 != 0) {
                    double percent = ((double) this.gemNormar / denominator3) * 100;
                    return String.valueOf(Math.ceil(percent));
                } else {
                    return "0";
                }
            } else if (type == 1) {
                double denominator3 = ChonAiDay_Gem.gI().gemVip;
                if (denominator3 != 0) {
                    double percent = ((double) this.gemVIP / denominator3) * 100;
                    return String.valueOf(Math.ceil(percent));
                } else {
                    return "0";
                }
            } else {
                return "0";
            }
        } catch (ArithmeticException | NullPointerException e) {
            // Xử lý nếu có lỗi
            return "0";
        }
    }

    public int getHat() {
        return PlayerAppearanceService.gI().getHat(this);
    }

    public byte getAura() {
        return PlayerAppearanceService.gI().getAura(this);
    }

    public byte getEffFront() {
        return PlayerAppearanceService.gI().getEffFront(this);
    }

    public short getHead() {
        return PlayerAppearanceService.gI().getHead(this);
    }

    public short getBody() {
        return PlayerAppearanceService.gI().getBody(this);
    }

    public short getLeg() {
        return PlayerAppearanceService.gI().getLeg(this);
    }

    public short getFlagBag() {
        return PlayerAppearanceService.gI().getFlagBag(this);
    }

    public short getMount() {
        return PlayerAppearanceService.gI().getMount(this);
    }

    public synchronized int injured(Player plAtt, long damage, boolean piercing, boolean isMobAttack) {
        return PlayerCombatHandler.injured(this, plAtt, damage, piercing, isMobAttack);
    }

    public void setTemporaryEnemies(Player pl) {
        if (!temporaryEnemies.contains(pl)) {
            temporaryEnemies.add(pl);
        }
    }

    protected void setBom(Player plAtt) {
        setDie(plAtt);
    }

    public void setDie() {
        this.setDie(null);
    }

    protected void setDie(Player plAtt) {
        if (this.isPl()) {
            long vangtru = this.nPoint.power / 1000000;
            if (vangtru > 32000) {
                vangtru = 32000;
            }
            int vang = (int) vangtru - Util.nextInt(10, 100);

            if (this.inventory.gold >= vang && vang >= 1) {
                this.inventory.gold -= vang;
                Service.gI().sendMoney(this);
                vang = vang * 95 / 100;
                if (vang < 10000) {
                    Service.gI().dropItemMap(this.zone, new ItemMap(zone, 189, vang, this.location.x, this.location.y, this.id));
                } else if (vang < 20000) {
                    Service.gI().dropItemMap(this.zone, new ItemMap(zone, 188, vang, this.location.x, this.location.y, this.id));
                } else {
                    Service.gI().dropItemMap(this.zone, new ItemMap(zone, 190, vang, this.location.x, this.location.y, this.id));
                }
            }
        }
        int mapid = this.zone.map.mapId;
        double PhanTramSucManhBiTru = 0.0;
        if (MapService.gI().isMapTuongLai(mapid)) {
            PhanTramSucManhBiTru = 0.001;
        } else if (MapService.gI().isMapCold(mapid)) {
            PhanTramSucManhBiTru = 0.001;
        }
        if (PhanTramSucManhBiTru > 0) {
            int dieukien = (int) (this.nPoint.power * PhanTramSucManhBiTru);
            dieukien = dieukien < 1 ? 1 : dieukien;
            if (this.nPoint.power >= dieukien) {
                this.nPoint.power -= dieukien;
                Service.gI().point(this);
            }
        }
        if (this.effectSkin.xHPKI > 1) {
            this.effectSkin.xHPKI = 1;
            Service.gI().point(this);
        }
        if (this.effectSkin.xDame > 1) {
            this.effectSkin.xDame = 1;
            Service.gI().point(this);
        }
        this.playerSkill.prepareQCKK = false;
        this.playerSkill.prepareLaze = false;
        this.playerSkill.prepareTuSat = false;
        this.effectSkill.removeSkillEffectWhenDie();
        nPoint.setHp(0);
        nPoint.setMp(0);
        if (this.mobMe != null) {
            this.mobMe.mobMeDie();
            this.mobMe.dispose();
            this.mobMe = null;
        }
        Service.gI().charDie(this);
        if (!this.isPet && !this.isBot && !this.isNewPet && !this.isNewPet1 && !this.isBoss && plAtt != null && !plAtt.isPet && !plAtt.isNewPet && !plAtt.isNewPet1 && !plAtt.isBoss) {
            if (!plAtt.itemTime.isUseAnDanh) {
                FriendAndEnemyService.gI().addEnemy(this, plAtt);
            }
        }
        this.typePk = 0;
        if (this.pvp != null && this.zone.map.mapId != 140) {
            this.pvp.lose(this, TYPE_LOSE_PVP.DEAD);
        }
        BlackBallWarService.gI().dropBlackBall(this);
        NgocRongNamecService.gI().dropNamekBall(this);
    }

    public void setClanMember() {
        if (this.clanMember != null) {
            this.clanMember.powerPoint = this.nPoint.power;
            this.clanMember.head = this.getHead();
            this.clanMember.body = this.getBody();
            this.clanMember.leg = this.getLeg();
        }
    }

    public boolean isAdmin() {
        return this.session != null && this.session.isAdmin;
    }

    public void setJustRevivaled() {
        this.justRevived = true;
        this.lastTimeRevived = System.currentTimeMillis();
    }

    public boolean isActive() {
        return (this.isPl() && this.session != null && this.session.actived) || (this.isPet && ((Pet) this).master.session != null && ((Pet) this).master.session.actived);
    }

    public void sendNewPet() {
        if (isPl() && inventory != null && inventory.itemsBody.get(7) != null) {
            Item it = inventory.itemsBody.get(7);
            if (it != null && it.isNotNullItem() && newPet == null) {
                if (it.template.head > 0 && it.template.body > 0 && it.template.leg > 0) {
                    PetService.Pet2(this, it.template.head, it.template.body, it.template.leg);
                    Service.gI().point(this);
                    return;
                }
                switch (it.template.id) {
                    case 892 -> {
                        PetService.Pet2(this, 882, 883, 884);
                        Service.gI().point(this);
                    }
                    case 893 -> {
                        PetService.Pet2(this, 885, 886, 887);
                        Service.gI().point(this);
                    }
                    case 908 -> {
                        PetService.Pet2(this, 891, 892, 893);
                        Service.gI().point(this);
                    }
                    case 909 -> {
                        PetService.Pet2(this, 894, 895, 896);
                        Service.gI().point(this);
                    }
                    case 910 -> {
                        PetService.Pet2(this, 897, 898, 899);
                        Service.gI().point(this);
                    }
                    case 916 -> {
                        PetService.Pet2(this, 925, 926, 927);
                        Service.gI().point(this);
                    }
                    case 917 -> {
                        PetService.Pet2(this, 928, 929, 930);
                        Service.gI().point(this);
                    }
                    case 918 -> {
                        PetService.Pet2(this, 931, 932, 933);
                        Service.gI().point(this);
                    }
                    case 919 -> {
                        PetService.Pet2(this, 934, 935, 936);
                        Service.gI().point(this);
                    }
                    case 936 -> {
                        PetService.Pet2(this, 718, 719, 720);
                        Service.gI().point(this);
                    }
                    case 942 -> {
                        PetService.Pet2(this, 966, 967, 968);
                        Service.gI().point(this);
                    }
                    case 943 -> {
                        PetService.Pet2(this, 969, 970, 971);
                        Service.gI().point(this);
                    }
                    case 944 -> {
                        PetService.Pet2(this, 972, 973, 974);
                        Service.gI().point(this);
                    }
                    case 967 -> {
                        PetService.Pet2(this, 1050, 1051, 1052);
                        Service.gI().point(this);
                    }
                    case 1008 -> {
                        PetService.Pet2(this, 1074, 1075, 1076);
                        Service.gI().point(this);
                    }
                    case 1039 -> {
                        PetService.Pet2(this, 1089, 1090, 1091);
                        Service.gI().point(this);
                    }
                    case 1040 -> {
                        PetService.Pet2(this, 1092, 1093, 1094);
                        Service.gI().point(this);
                    }
                    case 1046 -> {
                        PetService.Pet2(this, -1, -1, -1);
                        Service.gI().point(this);
                    }
                    case 1107 -> {
                        PetService.Pet2(this, 1155, 1156, 1157);
                        Service.gI().point(this);
                    }
                    case 1114 -> {
                        PetService.Pet2(this, 1158, 1159, 1160);
                        Service.gI().point(this);
                    }
                    case 1188 -> {
                        PetService.Pet2(this, 1183, 1184, 1185);
                        Service.gI().point(this);
                    }
                    case 1202 -> {
                        PetService.Pet2(this, 1201, 1202, 1203);
                        Service.gI().point(this);
                    }
                    case 1203 -> {
                        PetService.Pet2(this, 1201, 1202, 1203);
                        Service.gI().point(this);
                    }
                    case 1207 -> {
                        PetService.Pet2(this, 1077, 1078, 1079);
                        Service.gI().point(this);
                    }
                    case 1224 -> {
                        PetService.Pet2(this, 1227, 1228, 1229);
                        Service.gI().point(this);
                    }
                    case 1225 -> {
                        PetService.Pet2(this, 1233, 1234, 1235);
                        Service.gI().point(this);
                    }
                    case 1226 -> {
                        PetService.Pet2(this, 1230, 1231, 1232);
                        Service.gI().point(this);
                    }
                    case 1243 -> {
                        PetService.Pet2(this, 1245, 1246, 1247);
                        Service.gI().point(this);
                    }
                    case 1244 -> {
                        PetService.Pet2(this, 1248, 1249, 1250);
                        Service.gI().point(this);
                    }
                    case 1256 -> {
                        PetService.Pet2(this, 1267, 1268, 1269);
                        Service.gI().point(this);
                    }
                    case 1318 -> {
                        PetService.Pet2(this, 1299, 1300, 1301);
                        Service.gI().point(this);
                    }
                    case 1347 -> {
                        PetService.Pet2(this, 1302, 1303, 1304);
                        Service.gI().point(this);
                    }
                    case 1414 -> {
                        PetService.Pet2(this, 1341, 1342, 1343);
                        Service.gI().point(this);
                    }
                    case 1435 -> {
                        PetService.Pet2(this, 1347, 1348, 1349);
                        Service.gI().point(this);
                    }
                    case 1452 -> {
                        PetService.Pet2(this, 1365, 1366, 1367);
                        Service.gI().point(this);
                    }
                    case 1458 -> {
                        PetService.Pet2(this, 1368, 1369, 1370);
                        Service.gI().point(this);
                    }
                    case 1482 -> {
                        PetService.Pet2(this, 1398, 1399, 1400);
                        Service.gI().point(this);
                    }
                    case 1497 -> {
                        PetService.Pet2(this, 1401, 1402, 1403);
                        Service.gI().point(this);
                    }
                    case 1550 -> {
                        PetService.Pet2(this, 1428, 1429, 1430);
                        Service.gI().point(this);
                    }
                    case 1551 -> {
                        PetService.Pet2(this, 1425, 1426, 1427);
                        Service.gI().point(this);
                    }
                    case 1564 -> {
                        PetService.Pet2(this, 1437, 1438, 1439);
                        Service.gI().point(this);
                    }
                    case 1568 -> {
                        PetService.Pet2(this, 1443, 1444, 1445);
                        Service.gI().point(this);
                    }
                    case 1573 -> {
                        PetService.Pet2(this, 1446, 1447, 1448);
                        Service.gI().point(this);
                    }
                    case 1596 -> {
                        PetService.Pet2(this, 1473, 1474, 1475);
                        Service.gI().point(this);
                    }
                    case 1597 -> {
                        PetService.Pet2(this, 1473, 1474, 1475);
                        Service.gI().point(this);
                    }
                    case 1611 -> {
                        PetService.Pet2(this, 1488, 1494, 1495);
                        Service.gI().point(this);
                    }
                    case 1620 -> {
                        PetService.Pet2(this, 1496, 1497, 1498);
                        Service.gI().point(this);
                    }
                    case 1621 -> {
                        PetService.Pet2(this, 1496, 1497, 1498);
                        Service.gI().point(this);
                    }
                    case 1622 -> {
                        PetService.Pet2(this, 1488, 1489, 1490);
                        Service.gI().point(this);
                    }
                    case 1629 -> {
                        PetService.Pet2(this, 1505, 1506, 1507);
                        Service.gI().point(this);
                    }
                    case 1630 -> {
                        PetService.Pet2(this, 1508, 1509, 1510);
                        Service.gI().point(this);
                    }
                    case 1631 -> {
                        PetService.Pet2(this, 1513, 1516, 1517);
                        Service.gI().point(this);
                    }
                    case 1633 -> {
                        PetService.Pet2(this, 1523, 1524, 1525);
                        Service.gI().point(this);
                    }
                    case 1654 -> {
                        PetService.Pet2(this, 1526, 1529, 1530);
                        Service.gI().point(this);
                    }
                    case 1668 -> {
                        PetService.Pet2(this, 1550, 1551, 1552);
                        Service.gI().point(this);
                    }
                    case 1682 -> {
                        PetService.Pet2(this, 1558, 1559, 1560);
                        Service.gI().point(this);
                    }
                    case 1683 -> {
                        PetService.Pet2(this, 1561, 1562, 1563);
                        Service.gI().point(this);
                    }
                    case 1686 -> {
                        PetService.Pet2(this, 1572, 1573, 1574);
                        Service.gI().point(this);
                    }
                    case 1750 -> {
                        PetService.Pet2(this, 1464, 1465, 1466);
                        Service.gI().point(this);
                    }
                    case 1765 -> {
                        PetService.Pet2(this, 1662, 1663, 1664);
                        Service.gI().point(this);
                    }
                    case 1729 -> {
                        PetService.Pet2(this, 1621, 1622, 1623);
                        Service.gI().point(this);
                    }
                    case 1727 -> {
                        PetService.Pet2(this, 1616, 1617, 1618);
                        Service.gI().point(this);
                    }
                    case 1789 -> {
                        PetService.Pet2(this, 1724, 1725, 1726);
                        Service.gI().point(this);
                    }
                    case 1766 -> {
                        PetService.Pet2(this, 1665, 1666, 1667);
                        Service.gI().point(this);
                    }
                    case 1767 -> {
                        PetService.Pet2(this, 1668, 1669, 1670);
                        Service.gI().point(this);
                    }
                    case 1768 -> {
                        PetService.Pet2(this, 1671, 1672, 1673);
                        Service.gI().point(this);
                    }
                    case 1769 -> {
                        PetService.Pet2(this, 1674, 1675, 1676);
                        Service.gI().point(this);
                    }
                    case 1770 -> {
                        PetService.Pet2(this, 1677, 1678, 1679);
                        Service.gI().point(this);
                    }
                    case 1771 -> {
                        PetService.Pet2(this, 1680, 1681, 1682);
                        Service.gI().point(this);
                    }
                    case 1900 -> {
                        PetService.Pet2(this, 1968, 1969, 1970);
                        Service.gI().point(this);
                    }
                }
            }
        }
    }

    private void fixBlackBallWar() {
        int x = this.location.x;
        int y = this.location.y;
        switch (this.zone.map.mapId) {
            case 85, 86, 87, 88, 89, 90, 91 -> {
                if (this.isPl()) {
                    if (x < 24 || x > this.zone.map.mapWidth - 24 || y < 0 || y > this.zone.map.mapHeight - 24) {
                        if (MapService.gI().getWaypointPlayerIn(this) == null) {
                            Service.gI().resetPoint(this, x, this.zone.map.yPhysicInTop(this.location.x, 100));
                            this.nPoint.hp -= this.nPoint.hpMax / 10;
                            PlayerService.gI().sendInfoHp(this);
                            return;
                        }
                    }
                    int yTop = this.zone.map.yPhysicInTop(this.location.x, this.location.y);
                    if (yTop >= this.zone.map.mapHeight - 24) {
                        Service.gI().resetPoint(this, x, this.zone.map.yPhysicInTop(this.location.x, 100));
                        this.nPoint.hp -= this.nPoint.hpMax / 10;
                        PlayerService.gI().sendInfoHp(this);
                    }
                }
            }
        }
    }

    public void move(int _toX, int _toY) {
        if (_toX != this.location.x) {
            this.location.x = _toX;
        }
        if (_toY != this.location.y) {
            this.location.y = _toY;
        }
        MapService.gI().sendPlayerMove(this);
    }

    public long getDuaHauStartTime() {
        return duaHauStartTime;
    }

    public void setDuaHauStartTime(long duaHauStartTime) {
        this.duaHauStartTime = duaHauStartTime;
    }

    public void dispose() {
        if (itemsTradeWVP != null) {
            if (!itemsTradeWVP.isEmpty()) {
                for (Item item : itemsTradeWVP) {
                    InventoryService.gI().addItemBag(this, item);
                }
            }
            itemsTradeWVP.clear();
            itemsTradeWVP = null;
        }
        if (pet != null) {
            pet.dispose();
            pet = null;
        }
        if (newPet != null) {
            newPet.dispose();
            newPet = null;
        }
        if (mapBlackBall != null) {
            mapBlackBall.clear();
            mapBlackBall = null;
        }
        zone = null;
        mapBeforeCapsule = null;
        if (mapMaBu != null) {
            mapMaBu.clear();
            mapMaBu = null;
        }
        mapBeforeCapsule = null;
        if (mapCapsule != null) {
            mapCapsule.clear();
            mapCapsule = null;
        }
        if (mobMe != null) {
            mobMe.dispose();
            mobMe = null;
        }
        location = null;
        if (setClothes != null) {
            setClothes.dispose();
            setClothes = null;
        }
        if (effectSkill != null) {
            effectSkill.dispose();
            effectSkill = null;
        }
        if (mabuEgg != null) {
            mabuEgg.dispose();
            mabuEgg = null;
        }
        if (DuaHauEgg != null) {
            DuaHauEgg.dispose();
            DuaHauEgg = null;
        }
        if (playerTask != null) {
            playerTask.dispose();
            playerTask = null;
        }
        if (itemTime != null) {
            itemTime.dispose();
            itemTime = null;
        }
        if (fusion != null) {
            fusion.dispose();
            fusion = null;
        }
        if (magicTree != null) {
            magicTree.dispose();
            magicTree = null;
        }
        if (playerIntrinsic != null) {
            playerIntrinsic.dispose();
            playerIntrinsic = null;
        }
        if (inventory != null) {
            inventory.dispose();
            inventory = null;
        }
        if (playerSkill != null) {
            playerSkill.dispose();
            playerSkill = null;
        }
        if (combineNew != null) {
            combineNew.dispose();
            combineNew = null;
        }
        if (idMark != null) {
            idMark.dispose();
            idMark = null;
        }
        if (charms != null) {
            charms.dispose();
            charms = null;
        }
        if (effectSkin != null) {
            effectSkin.dispose();
            effectSkin = null;
        }
        if (nPoint != null) {
            nPoint.dispose();
            nPoint = null;
        }
        if (rewardBlackBall != null) {
            rewardBlackBall.dispose();
            rewardBlackBall = null;
        }
        if (pvp != null) {
            pvp.dispose();
            pvp = null;
        }
        if (superRank != null) {
            superRank.dispose();
            superRank = null;
        }
        if (dropItem != null) {
            dropItem.dispose();
            dropItem = null;
        }
        if (satellite != null) {
            satellite = null;
        }
        if (achievement != null) {
            achievement.dispose();
            achievement = null;
        }
        if (giftCode != null) {
            giftCode.dispose();
            giftCode = null;
        }
        if (traning != null) {
            traning = null;
        }
        if (mapCapsule != null) {
            mapCapsule.clear();
            mapCapsule = null;
        }
        if (Cards != null) {
            Cards.clear();
            Cards = null;
        }
        if (itemsWoodChest != null) {
            itemsWoodChest.clear();
            itemsWoodChest = null;
        }
        if (friends != null) {
            friends.clear();
            friends = null;
        }
        if (enemies != null) {
            enemies.clear();
            enemies = null;
        }
        if (temporaryEnemies != null) {
            temporaryEnemies.clear();
            temporaryEnemies = null;
        }
        itemsWoodChest = null;
        Cards = null;
        itemEvent = null;
        maBu2H = null;
        maBuHold = null;
        zoneSieuThanhThuy = null;
        thongBaoTapTuDong = null;
        notify = null;
        clan = null;
        clanMember = null;
        friends = null;
        enemies = null;
        session = null;
        newSkill = null;
        name = null;
        textThongBaoChangeMap = null;
        textThongBaoThua = null;
    }

    public String getLastChatMessage() {
        return lastChatMessage;  // Trả về tin nhắn cuối cùng
    }

    public void setLastChatMessage(String message) {
        this.lastChatMessage = message;  // Cập nhật tin nhắn cuối cùng
    }

    public boolean hasEffect(Player player, int effectId) {
        Long effectEndTime = player.activeEffects.get(effectId);
        return effectEndTime != null && System.currentTimeMillis() < effectEndTime;
    }

    public void spreadEffectToNearbyPlayers() {
        if (hasEffect(this, 7143)) {
            try {
                List<Player> playersMap = this.zone.getNotBosses();
                for (Player targetPlayer : playersMap) {
                    if (targetPlayer != null && !targetPlayer.isDie() && targetPlayer != this
                            && !hasEffect(targetPlayer, 7143) && Util.getDistance(this, targetPlayer) <= 200) {

                        long effectDuration = 10000; // Hiệu ứng kéo dài 10 giây
                        long effectEndTime = System.currentTimeMillis() + effectDuration;
                        targetPlayer.activeEffects.put(7143, effectEndTime);
                        ItemTimeService.gI().sendItemTime(targetPlayer, 7143, (int) (effectDuration / 1000));
                        Service.gI().chat(targetPlayer, "Bạn đã bị lây hiệu ứng từ " + this.name + "!");

                        System.out.println("[DEBUG] Hiệu ứng lan sang: " + targetPlayer.name);
                    }
                }
            } catch (Exception e) {
                e.printStackTrace();
            }
        } else {
            System.out.println("[DEBUG] Không có hiệu ứng 7143, không lan ra cho người chơi khác.");
        }
    }

    public long lastTimeSendTextTime;

    public void sendTextTimeDaiLyGift() {
        if (Util.canDoWithTime(lastTimeSendTextTime, 300000)) {
            if (DailyGiftService.checkDailyGift(this, ConstDailyGift.NHAN_BUA_MIEN_PHI)) {
                ItemTimeService.gI().sendTextTime(this, itemTime.TEXT_NHAN_BUA_MIEN_PHI, "Nhận ngẫu nhiên bùa 1h mỗi ngày tại Bà Hạt Mít ở vách núi", 30);
            }
            lastTimeSendTextTime = System.currentTimeMillis();
        }
    }

    public Player(String name) {
        this.name = name;
        this.originalName = name;
    }

    public void setName(String newName) {
        this.name = newName;
    }

    public void resetName() {
        if (originalName == null) {
            return;
        }
        this.name = this.originalName;
    }

    public boolean isMabuPet(Player player) {
        return player.pet != null && player.pet.typePet == 1;
    }

}
