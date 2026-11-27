package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;
import java.util.concurrent.CopyOnWriteArrayList;
import nro.data.LocalManager;
import nro.models.clan.Clan;
import nro.models.clan.ClanMember;
import nro.repositories.interfaces.IClanRepository;
import nro.utils.Logger;
import nro.utils.Util;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;

/**
 * Repository chuyên trách quản lý dữ liệu bảng `clan` trong MySQL.
 * Toàn bộ câu lệnh SQL và mapping cột chuẩn hóa 100% theo nrobakhi.sql:
 * id, NAME, NAME_2, slogan, img_id, power_point, LEVEL, max_member,
 * capsule_clan, create_time, thongTinLeader, members, dungeon_data
 * 
 * @author NgocRongBaKhi
 */
public class ClanRepository implements IClanRepository {

    private static final ClanRepository INSTANCE = new ClanRepository();
    public static final List<Clan> CLANS = new CopyOnWriteArrayList<>();

    public static ClanRepository gI() {
        return INSTANCE;
    }

    public static List<Clan> getClans() {
        return CLANS;
    }

    public Clan getClanById(int id) {
        for (Clan clan : CLANS) {
            if (clan.id == id) {
                return clan;
            }
        }
        return null;
    }

    public void addClan(Clan clan) {
        CLANS.add(clan);
    }

    /**
     * Nạp toàn bộ danh sách bang hội khi khởi động Server
     * Chuẩn xác 100% theo 13 cột trong nrobakhi.sql
     */
    public void loadAll(Connection con) throws SQLException {
        String sql = "SELECT id, NAME, NAME_2, slogan, img_id, power_point, LEVEL, max_member, "
                   + "capsule_clan, create_time, thongTinLeader, members, dungeon_data FROM clan";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            CLANS.clear();
            while (rs.next()) {
                Clan clan = new Clan();
                clan.id = rs.getInt("id");
                clan.name = rs.getString("NAME");
                clan.name2 = rs.getString("NAME_2");
                clan.slogan = rs.getString("slogan");
                clan.imgId = rs.getByte("img_id");
                clan.powerPoint = rs.getLong("power_point");
                clan.maxMember = rs.getByte("max_member");
                clan.capsuleClan = rs.getInt("capsule_clan");
                clan.level = rs.getByte("LEVEL");
                if (clan.level < 1) {
                    clan.level = 1;
                }
                java.sql.Timestamp createTimeTs = rs.getTimestamp("create_time");
                clan.createTime = createTimeTs != null ? (int) (createTimeTs.getTime() / 1000) : (int) (System.currentTimeMillis() / 1000);
                clan.thongTinLeader = rs.getString("thongTinLeader");
                
                // Nạp danh sách thành viên members JSON
                String membersStr = rs.getString("members");
                if (membersStr != null && !membersStr.isEmpty()) {
                    JSONArray dataArray = (JSONArray) JSONValue.parse(membersStr);
                    if (dataArray != null) {
                        for (int i = 0; i < dataArray.size(); i++) {
                            Object item = dataArray.get(i);
                            JSONObject dataObject = null;
                            if (item instanceof JSONObject) {
                                dataObject = (JSONObject) item;
                            } else if (item != null) {
                                dataObject = (JSONObject) JSONValue.parse(String.valueOf(item));
                            }
                            if (dataObject != null) {
                                ClanMember cm = new ClanMember();
                                cm.clan = clan;
                                cm.id = Integer.parseInt(String.valueOf(dataObject.get("id")));
                                cm.name = String.valueOf(dataObject.get("name"));
                                cm.head = Short.parseShort(String.valueOf(dataObject.get("head")));
                                cm.body = Short.parseShort(String.valueOf(dataObject.get("body")));
                                cm.leg = Short.parseShort(String.valueOf(dataObject.get("leg")));
                                cm.role = Byte.parseByte(String.valueOf(dataObject.get("role")));
                                cm.donate = dataObject.get("donate") != null ? Integer.parseInt(String.valueOf(dataObject.get("donate"))) : 0;
                                cm.receiveDonate = dataObject.get("receive_donate") != null ? Integer.parseInt(String.valueOf(dataObject.get("receive_donate"))) : 0;
                                cm.memberPoint = dataObject.get("member_point") != null ? Integer.parseInt(String.valueOf(dataObject.get("member_point"))) : 0;
                                cm.clanPoint = dataObject.get("clan_point") != null ? Integer.parseInt(String.valueOf(dataObject.get("clan_point"))) : 0;
                                cm.joinTime = dataObject.get("join_time") != null ? Integer.parseInt(String.valueOf(dataObject.get("join_time"))) : 0;
                                cm.timeAskPea = dataObject.get("ask_pea_time") != null ? Long.parseLong(String.valueOf(dataObject.get("ask_pea_time"))) : 0;
                                try {
                                    cm.powerPoint = Long.parseLong(String.valueOf(dataObject.get("power")));
                                } catch (Exception e) {
                                    Logger.logException(ClanRepository.class, e, "Lỗi parse power member id=" + cm.id + " clan=" + clan.id);
                                }
                                clan.addClanMember(cm);
                            }
                        }
                    }
                }
                
                // Nạp dữ liệu 4 phó bản dungeon_data JSON trong nrobakhi.sql:
                // {"doanhtrai":{"last_time_open":0},"bdkb":{"times_today":0,"level_done":0,"time_done":0},"khigas":{"times_today":0,"level_done":0,"time_done":0},"cdrd":{"times_today":0,"level_done":0,"time_done":0}}
                String dungeonDataStr = rs.getString("dungeon_data");
                if (dungeonDataStr != null && !dungeonDataStr.isEmpty()) {
                    try {
                        JSONObject dObj = (JSONObject) JSONValue.parse(dungeonDataStr);
                        if (dObj != null) {
                            JSONObject dt = (JSONObject) dObj.get("doanhtrai");
                            if (dt != null && dt.get("last_time_open") != null) {
                                clan.lastTimeOpenDoanhTrai = Long.parseLong(dt.get("last_time_open").toString());
                                if (clan.lastTimeOpenDoanhTrai > 0 && !Util.canDoWithTime(clan.lastTimeOpenDoanhTrai, nro.models.map.phoban.RedRibbonHQ.TIME_RESET_DOANH_TRAI)) {
                                    clan.haveGoneDoanhTrai = true;
                                }
                            }
                            JSONObject bdkb = (JSONObject) dObj.get("bdkb");
                            if (bdkb != null) {
                                clan.levelDoneBanDoKhoBau = bdkb.get("level_done") != null ? Integer.parseInt(bdkb.get("level_done").toString()) : 0;
                                clan.thoiGianHoanThanhBDKB = bdkb.get("time_done") != null ? Long.parseLong(bdkb.get("time_done").toString()) : 0;
                                clan.timesPerDayBDKB = bdkb.get("times_today") != null ? Integer.parseInt(bdkb.get("times_today").toString()) : 0;
                            }
                            JSONObject khigas = (JSONObject) dObj.get("khigas");
                            if (khigas != null) {
                                clan.levelDoneKhiGas = khigas.get("level_done") != null ? Integer.parseInt(khigas.get("level_done").toString()) : 0;
                                clan.thoiGianHoanThanhKhiGas = khigas.get("time_done") != null ? Long.parseLong(khigas.get("time_done").toString()) : 0;
                                clan.timesPerDayKGHD = khigas.get("times_today") != null ? Integer.parseInt(khigas.get("times_today").toString()) : 0;
                            }
                            JSONObject cdrd = (JSONObject) dObj.get("cdrd");
                            if (cdrd != null) {
                                clan.levelDoneCDRD = cdrd.get("level_done") != null ? Integer.parseInt(cdrd.get("level_done").toString()) : 0;
                                clan.thoiGianHoanThanhCDRD = cdrd.get("time_done") != null ? Long.parseLong(cdrd.get("time_done").toString()) : 0;
                                clan.timesPerDayCDRD = cdrd.get("times_today") != null ? Integer.parseInt(cdrd.get("times_today").toString()) : 0;
                            }
                        }
                    } catch (Exception e) {
                        Logger.logException(ClanRepository.class, e, "Lỗi parse dungeon_data clan id=" + clan.id);
                    }
                }
                
                CLANS.add(clan);
            }

            try (PreparedStatement psNext = con.prepareStatement("SELECT id FROM clan ORDER BY id DESC LIMIT 1");
                 ResultSet rsNext = psNext.executeQuery()) {
                if (rsNext.first()) {
                    Clan.NEXT_ID = rsNext.getInt("id") + 1;
                }
            }
            Logger.success(Logger.RED + "Successfully loaded clan (" + CLANS.size() + "), clan next id: " + Clan.NEXT_ID + "\n");
        }
    }

    /**
     * Thêm mới bang hội vào database chuẩn 100% cột trong nrobakhi.sql
     */
    public void insertClan(Clan clan, String member, String thongTinLeader) {
        String sql = "INSERT INTO clan (id, NAME, NAME_2, slogan, img_id, power_point, LEVEL, max_member, capsule_clan, thongTinLeader, members, dungeon_data) "
                   + "VALUES (?,?,?,?,?,?,?,?,?,?,?,?)";
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement(sql)) {
            ps.setInt(1, clan.id);
            ps.setString(2, clan.name);
            ps.setString(3, clan.name2);
            ps.setString(4, clan.slogan);
            ps.setInt(5, clan.imgId);
            ps.setLong(6, clan.powerPoint);
            ps.setInt(7, clan.level);
            ps.setByte(8, clan.maxMember);
            ps.setInt(9, clan.capsuleClan);
            ps.setString(10, thongTinLeader != null ? thongTinLeader : "");
            ps.setString(11, member);
            ps.setString(12, buildDungeonDataJson(clan));
            ps.executeUpdate();
        } catch (Exception e) {
            Logger.logException(ClanRepository.class, e, "Lỗi insert clan id=" + clan.id);
        }
    }

    public void insertClan(Clan clan, String member, String top, String topBanDoKhoBau, String thongTinLeader) {
        insertClan(clan, member, thongTinLeader);
    }

    /**
     * Cập nhật thông tin bang hội chuẩn 100% cột trong nrobakhi.sql
     */
    public void updateClan(Clan clan, String member, String thongTinLeader) {
        String sql = "UPDATE clan SET slogan = ?, img_id = ?, power_point = ?, max_member = ?, capsule_clan = ?, "
                   + "LEVEL = ?, members = ?, NAME_2 = ?, thongTinLeader = ?, dungeon_data = ? WHERE id = ? LIMIT 1";
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement(sql)) {
            ps.setString(1, clan.slogan);
            ps.setInt(2, clan.imgId);
            ps.setLong(3, clan.powerPoint);
            ps.setByte(4, clan.maxMember);
            ps.setInt(5, clan.capsuleClan);
            ps.setInt(6, clan.level);
            ps.setString(7, member);
            ps.setString(8, clan.name2);
            ps.setString(9, thongTinLeader != null ? thongTinLeader : "");
            ps.setString(10, buildDungeonDataJson(clan));
            ps.setInt(11, clan.id);
            ps.executeUpdate();
        } catch (Exception e) {
            Logger.logException(ClanRepository.class, e, "Lỗi update clan id=" + clan.id);
        }
    }

    public void updateClan(Clan clan, String member, String topBanDoKhoBau, String thongTinLeader) {
        updateClan(clan, member, thongTinLeader);
    }

    /**
     * Lưu hàng loạt bang hội khi tắt server
     */
    public void saveAllClans(List<Clan> clans) {
        String sql = "UPDATE clan SET slogan = ?, img_id = ?, power_point = ?, max_member = ?, capsule_clan = ?, LEVEL = ?, members = ?, NAME_2 = ?, thongTinLeader = ?, dungeon_data = ? WHERE id = ? LIMIT 1";
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement(sql)) {
            for (Clan clan : clans) {
                JSONArray dataArray = new JSONArray();
                for (ClanMember cm : clan.members) {
                    JSONObject dataObject = new JSONObject();
                    dataObject.put("id", cm.id);
                    dataObject.put("name", cm.name);
                    dataObject.put("head", cm.head);
                    dataObject.put("body", cm.body);
                    dataObject.put("leg", cm.leg);
                    dataObject.put("role", cm.role);
                    dataObject.put("donate", cm.donate);
                    dataObject.put("receive_donate", cm.receiveDonate);
                    dataObject.put("member_point", cm.memberPoint);
                    dataObject.put("clan_point", cm.clanPoint);
                    dataObject.put("join_time", cm.joinTime);
                    dataObject.put("ask_pea_time", cm.timeAskPea);
                    dataObject.put("power", cm.powerPoint);
                    dataArray.add(dataObject);
                }

                String member = dataArray.toJSONString();
                dataArray.clear();

                ps.setString(1, clan.slogan);
                ps.setInt(2, clan.imgId);
                ps.setLong(3, clan.powerPoint);
                ps.setByte(4, clan.maxMember);
                ps.setInt(5, clan.capsuleClan);
                ps.setInt(6, clan.level);
                ps.setString(7, member);
                ps.setString(8, clan.name2);
                ps.setString(9, clan.thongTinLeader != null ? clan.thongTinLeader : "");
                ps.setString(10, buildDungeonDataJson(clan));
                ps.setInt(11, clan.id);
                ps.addBatch();
            }
            ps.executeBatch();
        } catch (Exception e) {
            Logger.logException(ClanRepository.class, e, "Lỗi batch update clans khi tắt server");
        }
    }

    /**
     * Xóa bang hội
     */
    public void deleteClan(int clanId) {
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("DELETE FROM clan WHERE id = ?")) {
            ps.setInt(1, clanId);
            ps.executeUpdate();
        } catch (Exception e) {
            Logger.logException(ClanRepository.class, e, "Lỗi delete clan id=" + clanId);
        }
    }

    /**
     * Cập nhật thời điểm mở Doanh Trại Độc Nhãn vào JSON dungeon_data
     */
    public void updateLastTimeOpenDoanhTrai(int clanId, long lastTime) {
        for (Clan c : CLANS) {
            if (c.id == clanId) {
                c.lastTimeOpenDoanhTrai = lastTime;
                updateDungeonData(clanId, buildDungeonDataJson(c));
                break;
            }
        }
    }

    /**
     * Cập nhật thành tích Bản Đồ Kho Báu vào JSON dungeon_data
     */
    public void updateThanhTichBDKB(int clanId, String topBanDoKhoBau) {
        for (Clan c : CLANS) {
            if (c.id == clanId) {
                updateDungeonData(clanId, buildDungeonDataJson(c));
                break;
            }
        }
    }

    /**
     * Cập nhật cột dungeon_data
     */
    public void updateDungeonData(int clanId, String dungeonDataJson) {
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE clan SET dungeon_data = ? WHERE id = ? LIMIT 1")) {
            ps.setString(1, dungeonDataJson);
            ps.setInt(2, clanId);
            ps.executeUpdate();
        } catch (Exception e) {
            Logger.logException(ClanRepository.class, e, "Lỗi update dungeon_data clan id=" + clanId);
        }
    }

    /**
     * Cập nhật thông tin trưởng bang
     */
    public void updateThongTinLeader(int clanId, String thongTinLeader) {
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE clan SET thongTinLeader = ? WHERE id = ? LIMIT 1")) {
            ps.setString(1, thongTinLeader);
            ps.setInt(2, clanId);
            ps.executeUpdate();
        } catch (Exception e) {
            Logger.logException(ClanRepository.class, e, "Lỗi update thongTinLeader clan id=" + clanId);
        }
    }

    /**
     * Xóa liên kết bang hội của thành viên khi rời/bị kích khỏi bang
     */
    public void removeMemberFromClan(int playerId) {
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE player SET clan_id = -1 WHERE id = ?")) {
            ps.setInt(1, playerId);
            ps.executeUpdate();
        } catch (Exception ex) {
            Logger.logException(ClanRepository.class, ex, "Lỗi xóa thành viên khỏi clan playerId=" + playerId);
        }
    }

    /**
     * Helper tạo chuỗi JSON dungeon_data khớp định dạng chuẩn trong nrobakhi.sql:
     * {"doanhtrai":{"last_time_open":0},"bdkb":{"times_today":0,"level_done":0,"time_done":0},"khigas":{"times_today":0,"level_done":0,"time_done":0},"cdrd":{"times_today":0,"level_done":0,"time_done":0}}
     */
    private String buildDungeonDataJson(Clan clan) {
        JSONObject root = new JSONObject();

        JSONObject dt = new JSONObject();
        dt.put("last_time_open", clan.lastTimeOpenDoanhTrai);
        root.put("doanhtrai", dt);

        JSONObject bdkb = new JSONObject();
        bdkb.put("times_today", clan.timesPerDayBDKB);
        bdkb.put("level_done", clan.levelDoneBanDoKhoBau);
        bdkb.put("time_done", clan.thoiGianHoanThanhBDKB);
        root.put("bdkb", bdkb);

        JSONObject khigas = new JSONObject();
        khigas.put("times_today", clan.timesPerDayKGHD);
        khigas.put("level_done", clan.levelDoneKhiGas);
        khigas.put("time_done", clan.thoiGianHoanThanhKhiGas);
        root.put("khigas", khigas);

        JSONObject cdrd = new JSONObject();
        cdrd.put("times_today", clan.timesPerDayCDRD);
        cdrd.put("level_done", clan.levelDoneCDRD);
        cdrd.put("time_done", clan.thoiGianHoanThanhCDRD);
        root.put("cdrd", cdrd);

        return root.toJSONString();
    }
}
