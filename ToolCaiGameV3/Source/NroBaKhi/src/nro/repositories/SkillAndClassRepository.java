package nro.repositories;

import java.io.DataOutputStream;
import java.io.FileOutputStream;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import nro.consts.ConstPlayer;
import nro.models.intrinsic.Intrinsic;
import nro.models.player.NPoint;
import nro.models.player.system.Template.*;
import nro.models.radar.OptionCard;
import nro.models.radar.RadarCard;
import nro.models.skill.NClass;
import nro.models.skill.Skill;
import nro.repositories.interfaces.ISkillAndClassRepository;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;

/**
 * Repository phụ trách truy vấn dữ liệu các bảng kỹ năng & hệ thống:
 * part, array_head_2_frames, nclass, skill_template, power_limit,
 * caption, intrinsic, notify, img_by_name, radar
 * 
 * @author NgocRongBaKhi
 */
public class SkillAndClassRepository implements ISkillAndClassRepository {

    public static final List<ArrHead2Frames> ARR_HEAD_2_FRAMES = new ArrayList<>();
    public static final Map<Byte, String> NCLASS_NAMES = new HashMap<>();
    public static final List<NClass> NCLASS = new ArrayList<>();
    public static final Map<Integer, PowerLimit> POWER_LIMITS = new HashMap<>();
    public static final List<CaptionTemplate> CAPTIONS = new ArrayList<>();
    public static final List<Intrinsic> INTRINSICS = new ArrayList<>();
    public static final List<Intrinsic> INTRINSIC_TD = new ArrayList<>();
    public static final List<Intrinsic> INTRINSIC_NM = new ArrayList<>();
    public static final List<Intrinsic> INTRINSIC_XD = new ArrayList<>();
    public static volatile List<String> NOTIFY = java.util.Collections.emptyList();
    public static final Map<String, Byte> IMAGES_BY_NAME = new HashMap<>();
    public static final List<RadarCard> RADAR_TEMPLATE = new ArrayList<>();

    public static byte getNFrameImageByName(String name) {
        return IMAGES_BY_NAME.getOrDefault(name, (byte) 0);
    }

    private static final SkillAndClassRepository INSTANCE = new SkillAndClassRepository();

    public static SkillAndClassRepository gI() {
        return INSTANCE;
    }

    /**
     * Nạp toàn bộ dữ liệu kỹ năng và hệ thống từ CSDL vào Manager
     */
    public void loadAll(Connection con) throws Exception {
        loadParts(con);
        loadArrayHead2Frames(con);
        loadNClasses(con);
        loadSkillTemplates(con);
        loadPowerLimits(con);
        loadCaptions(con);
        loadIntrinsics(con);
        loadNotifies(con);
        loadImagesByName(con);
        loadRadars(con);
    }

    /**
     * Nạp bảng part và xuất ra file binary data/update_data/part
     */
    public void loadParts(Connection con) throws Exception {
        String sql = "SELECT id, type, data FROM part ORDER BY id";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            List<Part> parts = new ArrayList<>();
            while (rs.next()) {
                Part part = new Part();
                part.id = rs.getShort("id");
                part.type = rs.getByte("type");
                JSONArray dataArray = (JSONArray) JSONValue.parse(rs.getString("data").replaceAll("\\\"", ""));
                if (dataArray != null) {
                    for (int j = 0; j < dataArray.size(); j++) {
                        JSONArray pd = (JSONArray) JSONValue.parse(String.valueOf(dataArray.get(j)));
                        part.partDetails.add(new PartDetail(
                                Short.parseShort(String.valueOf(pd.get(0))),
                                Byte.parseByte(String.valueOf(pd.get(1))),
                                Byte.parseByte(String.valueOf(pd.get(2)))
                        ));
                        pd.clear();
                    }
                    dataArray.clear();
                }
                parts.add(part);
            }
            try (DataOutputStream dos = new DataOutputStream(new FileOutputStream("data/update_data/part"))) {
                dos.writeShort(parts.size());
                for (Part part : parts) {
                    dos.writeByte(part.type);
                    for (PartDetail partDetail : part.partDetails) {
                        dos.writeShort(partDetail.iconId);
                        dos.writeByte(partDetail.dx);
                        dos.writeByte(partDetail.dy);
                    }
                }
                dos.flush();
            }
            Logger.success(Logger.PURPLE + "Successfully loaded part (" + parts.size() + ")\n");
        }
    }

    /**
     * Nạp bảng array_head_2_frames
     */
    public void loadArrayHead2Frames(Connection con) throws SQLException {
        String sql = "SELECT data FROM array_head_2_frames";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            ARR_HEAD_2_FRAMES.clear();
            while (rs.next()) {
                ArrHead2Frames arrHead2Frames = new ArrHead2Frames();
                JSONArray dataArray = (JSONArray) JSONValue.parse(rs.getString("data"));
                if (dataArray != null) {
                    for (int i = 0; i < dataArray.size(); i++) {
                        arrHead2Frames.frames.add(Integer.valueOf(dataArray.get(i).toString()));
                    }
                }
                ARR_HEAD_2_FRAMES.add(arrHead2Frames);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded arr head 2 frames (" + ARR_HEAD_2_FRAMES.size() + ")\n");
        }
    }

    /**
     * Nạp bảng nclass
     */
    public void loadNClasses(Connection con) throws SQLException {
        String sql = "SELECT id, name FROM nclass ORDER BY id";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            NCLASS_NAMES.clear();
            while (rs.next()) {
                NCLASS_NAMES.put(rs.getByte("id"), rs.getString("name"));
            }
            Logger.success(Logger.PURPLE + "Successfully loaded nclass (" + NCLASS_NAMES.size() + ")\n");
        }
    }

    /**
     * Nạp bảng skill_template và danh sách kỹ năng con
     */
    public void loadSkillTemplates(Connection con) throws SQLException {
        String sql = "SELECT nclass_id, slot, id, name, max_point, mana_use_type, type, icon_id, dam_info, skills "
                + "FROM skill_template ORDER BY nclass_id, slot";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            NCLASS.clear();
            byte nClassId = -1;
            NClass nClass = null;
            while (rs.next()) {
                byte id = rs.getByte("nclass_id");
                if (id != nClassId) {
                    nClassId = id;
                    nClass = new NClass();
                    nClass.name = NCLASS_NAMES.getOrDefault(nClassId,
                            id == ConstPlayer.TRAI_DAT ? "Trái Đất" : id == ConstPlayer.NAMEC ? "Namếc" : "Xayda");
                    nClass.classId = nClassId;
                    NCLASS.add(nClass);
                }
                SkillTemplate skillTemplate = new SkillTemplate();
                skillTemplate.classId = nClassId;
                skillTemplate.id = rs.getByte("id");
                skillTemplate.name = rs.getString("name");
                skillTemplate.maxPoint = rs.getByte("max_point");
                skillTemplate.manaUseType = rs.getByte("mana_use_type");
                skillTemplate.type = rs.getByte("type");
                skillTemplate.iconId = rs.getShort("icon_id");
                skillTemplate.damInfo = rs.getString("dam_info");
                if (nClass != null) {
                    nClass.skillTemplatess.add(skillTemplate);
                }

                JSONArray dataArray = (JSONArray) JSONValue.parse(
                        rs.getString("skills")
                                .replaceAll("\\[\"", "[")
                                .replaceAll("\"\\[", "[")
                                .replaceAll("\"\\]", "]")
                                .replaceAll("\\]\"", "]")
                                .replaceAll("\\}\",\"\\{", "},{")
                );
                if (dataArray != null) {
                    for (int j = 0; j < dataArray.size(); j++) {
                        JSONObject dts = (JSONObject) JSONValue.parse(String.valueOf(dataArray.get(j)));
                        Skill skill = new Skill();
                        skill.template = skillTemplate;
                        skill.skillId = Short.parseShort(String.valueOf(dts.get("id")));
                        skill.point = Byte.parseByte(String.valueOf(dts.get("point")));
                        skill.powRequire = Long.parseLong(String.valueOf(dts.get("power_require")));
                        skill.manaUse = Integer.parseInt(String.valueOf(dts.get("mana_use")));
                        skill.coolDown = Integer.parseInt(String.valueOf(dts.get("cool_down")));
                        skill.dx = Integer.parseInt(String.valueOf(dts.get("dx")));
                        skill.dy = Integer.parseInt(String.valueOf(dts.get("dy")));
                        skill.maxFight = Integer.parseInt(String.valueOf(dts.get("max_fight")));
                        skill.damage = Short.parseShort(String.valueOf(dts.get("damage")));
                        skill.price = Short.parseShort(String.valueOf(dts.get("price")));
                        skill.moreInfo = String.valueOf(dts.get("info"));
                        skillTemplate.skillss.add(skill);
                    }
                }
            }
            Logger.success(Logger.PURPLE + "Successfully loaded skill (" + NCLASS.size() + ")\n");
        }
    }

    /**
     * Nạp bảng power_limit
     */
    public void loadPowerLimits(Connection con) throws SQLException {
        String sql = "SELECT id, power, hp, mp, damage, defense, critical FROM power_limit ORDER BY id";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            POWER_LIMITS.clear();
            while (rs.next()) {
                PowerLimit powerLimit = new PowerLimit();
                powerLimit.id = rs.getInt("id");
                powerLimit.power = rs.getLong("power");
                powerLimit.hp = rs.getInt("hp");
                powerLimit.mp = rs.getInt("mp");
                powerLimit.damage = rs.getInt("damage");
                powerLimit.defense = rs.getShort("defense");
                powerLimit.critical = rs.getByte("critical");
                POWER_LIMITS.put(powerLimit.id, powerLimit);
            }
            if (!POWER_LIMITS.isEmpty()) {
                NPoint.MAX_LIMIT = (byte) (POWER_LIMITS.size() - 1);
            }
            Logger.success(Logger.RED + "Successfully loaded power limit (" + POWER_LIMITS.size() + ", max limit: " + NPoint.MAX_LIMIT + ")\n");
        }
    }

    /**
     * Nạp bảng caption
     */
    public void loadCaptions(Connection con) throws SQLException {
        String sql = "SELECT id, power, earth, saiya, namek FROM caption ORDER BY power ASC";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            CAPTIONS.clear();
            while (rs.next()) {
                CaptionTemplate caption = new CaptionTemplate();
                caption.id = rs.getInt("id");
                caption.power = rs.getLong("power");
                caption.earth = rs.getString("earth");
                caption.saiya = rs.getString("saiya");
                caption.namek = rs.getString("namek");
                CAPTIONS.add(caption);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded caption (" + CAPTIONS.size() + ")\n");
        }
    }

    /**
     * Nạp bảng intrinsic (nội tại - 6 cột chuẩn trong nrobakhi.sql: id, name, param_from, param_to, icon, gender)
     */
    public void loadIntrinsics(Connection con) throws SQLException {
        String sql = "SELECT id, name, param_from, param_to, icon, gender FROM intrinsic";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            INTRINSICS.clear();
            INTRINSIC_TD.clear();
            INTRINSIC_NM.clear();
            INTRINSIC_XD.clear();
            while (rs.next()) {
                Intrinsic intrinsic = new Intrinsic();
                intrinsic.id = rs.getByte("id");
                intrinsic.name = rs.getString("name");
                intrinsic.paramFrom1 = rs.getShort("param_from");
                intrinsic.paramTo1 = rs.getShort("param_to");
                intrinsic.paramFrom2 = 0;
                intrinsic.paramTo2 = 0;
                intrinsic.icon = rs.getShort("icon");
                intrinsic.gender = rs.getByte("gender");
                switch (intrinsic.gender) {
                    case ConstPlayer.TRAI_DAT -> INTRINSIC_TD.add(intrinsic);
                    case ConstPlayer.NAMEC -> INTRINSIC_NM.add(intrinsic);
                    case ConstPlayer.XAYDA -> INTRINSIC_XD.add(intrinsic);
                    default -> {
                        INTRINSIC_TD.add(intrinsic);
                        INTRINSIC_NM.add(intrinsic);
                        INTRINSIC_XD.add(intrinsic);
                    }
                }
                INTRINSICS.add(intrinsic);
            }
            Logger.success(Logger.RED + "Successfully loaded intrinsic (" + INTRINSICS.size() + ")\n");
        }
    }

    /**
     * Nạp bảng notify
     */
    public void loadNotifies(Connection con) throws SQLException {
        String sql = "SELECT name, text FROM notify ORDER BY id DESC";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            List<String> next = new ArrayList<>();
            while (rs.next()) {
                next.add(rs.getString("name") + "<>" + rs.getString("text"));
            }
            List<String> immutable = List.copyOf(next);
            NOTIFY = immutable;
            nro.server.Manager.NOTIFY = immutable;
            Logger.success(Logger.PURPLE + "Successfully loaded notify (" + NOTIFY.size() + ")\n");
        }
    }

    public int reloadNotifies(Connection con) throws SQLException {
        loadNotifies(con);
        return NOTIFY.size();
    }

    /**
     * Nạp bảng img_by_name
     */
    public void loadImagesByName(Connection con) throws SQLException {
        String sql = "SELECT name, n_frame FROM img_by_name";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            IMAGES_BY_NAME.clear();
            while (rs.next()) {
                IMAGES_BY_NAME.put(rs.getString("name"), rs.getByte("n_frame"));
            }
            Logger.success(Logger.RED + "Successfully loaded images by name (" + IMAGES_BY_NAME.size() + ")\n");
        }
    }

    /**
     * Nạp bảng radar
     */
    public void loadRadars(Connection con) throws SQLException {
        String sql = "SELECT id, iconId, rank, max, type, mob_id, name, info, body, options, `require`, require_level, aura_id FROM radar";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            RADAR_TEMPLATE.clear();
            while (rs.next()) {
                RadarCard rd = new RadarCard();
                rd.Id = rs.getShort("id");
                rd.IconId = rs.getShort("iconId");
                rd.Rank = rs.getByte("rank");
                rd.Max = rs.getByte("max");
                rd.Type = rs.getByte("type");
                rd.Template = rs.getShort("mob_id");
                rd.Name = rs.getString("name");
                rd.Info = rs.getString("info");

                JSONArray arr = (JSONArray) JSONValue.parse(rs.getString("body"));
                if (arr != null) {
                    for (int i = 0; i < arr.size(); i++) {
                        JSONObject ob = (JSONObject) arr.get(i);
                        if (ob != null) {
                            rd.Head = Short.parseShort(ob.get("head").toString());
                            rd.Body = Short.parseShort(ob.get("body").toString());
                            rd.Leg = Short.parseShort(ob.get("leg").toString());
                            rd.Bag = Short.parseShort(ob.get("bag").toString());
                        }
                    }
                }
                rd.Options.clear();
                arr = (JSONArray) JSONValue.parse(rs.getString("options"));
                if (arr != null) {
                    for (int i = 0; i < arr.size(); i++) {
                        JSONObject ob = (JSONObject) arr.get(i);
                        if (ob != null) {
                            rd.Options.add(new OptionCard(
                                     Integer.parseInt(ob.get("id").toString()),
                                     Short.parseShort(ob.get("param").toString()),
                                     Byte.parseByte(ob.get("activeCard").toString())
                             ));
                        }
                    }
                }
                rd.Require = rs.getShort("require");
                rd.RequireLevel = rs.getShort("require_level");
                rd.AuraId = rs.getShort("aura_id");
                RADAR_TEMPLATE.add(rd);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded radar template (" + RADAR_TEMPLATE.size() + ")\n");
        }
    }
}
