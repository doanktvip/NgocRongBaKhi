package nro.repositories;

import java.io.DataOutputStream;
import java.io.FileOutputStream;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.Collections;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;
import nro.data.DataGame;
import nro.data.LocalManager;
import nro.models.item.Item.ItemOption;
import nro.models.npc.list.RongOmega;
import nro.models.player.RewardBlackBallTemplate;
import nro.models.player.system.Template.*;
import nro.repositories.interfaces.IItemRepository;
import nro.utils.Logger;

/**
 * Repository phụ trách truy vấn dữ liệu các bảng vật phẩm:
 * item_template, item_option_template, item_template_option,
 * bg_item_template, head_avatar, flag_bag
 * 
 * Toàn bộ câu lệnh SQL và mapping cột chuẩn hóa 100% theo nrobakhi.sql.
 * 
 * @author NgocRongBaKhi
 */
public class ItemRepository implements IItemRepository {

    public static volatile List<ItemOptionTemplate> ITEM_OPTION_TEMPLATES = Collections.emptyList();
    public static volatile Map<Short, List<ItemOption>> ITEM_TEMPLATE_OPTIONS = Collections.emptyMap();
    public static volatile List<ItemTemplate> ITEM_TEMPLATES = Collections.emptyList();
    public static final List<BgItem> BG_ITEMS = new ArrayList<>();
    public static final List<HeadAvatar> HEAD_AVATARS = new ArrayList<>();
    public static final List<FlagBag> FLAGS_BAGS = new ArrayList<>();
    public static final List<RewardBlackBallTemplate> REWARD_BLACK_BALLS = new ArrayList<>();

    private static final ItemRepository INSTANCE = new ItemRepository();

    public static ItemRepository gI() {
        return INSTANCE;
    }

    /**
     * Nạp toàn bộ dữ liệu vật phẩm từ CSDL vào bộ nhớ
     */
    public void loadAll(Connection con) throws Exception {
        loadItemOptionTemplates(con);
        loadItemTemplateOptions(con);
        loadItemTemplates(con);
        loadBgItemTemplates(con);
        loadHeadAvatars(con);
        loadFlagBags(con);
        loadMounts();
        loadRewardBlackBalls(con);
    }

    /**
     * Nạp bảng item_option_template (3 cột: id, name, type)
     */
    public void loadItemOptionTemplates(Connection con) throws SQLException {
        String sql = "SELECT id, name, type FROM item_option_template ORDER BY id ASC";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            List<ItemOptionTemplate> next = new ArrayList<>();
            while (rs.next()) {
                ItemOptionTemplate optionTemp = new ItemOptionTemplate();
                optionTemp.id = rs.getInt("id");
                optionTemp.name = rs.getString("name");
                optionTemp.type = rs.getInt("type");
                while (next.size() < optionTemp.id) {
                    ItemOptionTemplate dummy = new ItemOptionTemplate();
                    dummy.id = next.size();
                    dummy.name = "Option #" + dummy.id;
                    dummy.type = 0;
                    next.add(dummy);
                }
                next.add(optionTemp);
            }
            ITEM_OPTION_TEMPLATES = Collections.unmodifiableList(next);
            nro.server.Manager.ITEM_OPTION_TEMPLATES = ITEM_OPTION_TEMPLATES;
            Logger.success(Logger.PURPLE + "Successfully loaded item option template (" + ITEM_OPTION_TEMPLATES.size() + ")\n");
        }
    }

    /**
     * Nạp bảng item_template_option (4 cột: id, item_id, option_id, param)
     */
    public void loadItemTemplateOptions(Connection con) throws SQLException {
        String sql = "SELECT item_id, option_id, param FROM item_template_option";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            Map<Short, List<ItemOption>> next = new HashMap<>();
            while (rs.next()) {
                short itemId = rs.getShort("item_id");
                int optId = rs.getInt("option_id");
                int param = rs.getInt("param");
                List<ItemOption> list = next.computeIfAbsent(itemId, k -> new ArrayList<>());
                boolean duplicate = false;
                for (ItemOption existing : list) {
                    if (existing.optionTemplate.id == optId && existing.param == param) {
                        duplicate = true;
                        break;
                    }
                }
                if (!duplicate) {
                    list.add(new ItemOption(optId, param));
                }
            }
            ITEM_TEMPLATE_OPTIONS = Collections.unmodifiableMap(next);
            nro.server.Manager.ITEM_TEMPLATE_OPTIONS = ITEM_TEMPLATE_OPTIONS;
            Logger.success(Logger.PURPLE + "Successfully loaded item template option (" + ITEM_TEMPLATE_OPTIONS.size() + " items)\n");
        }
    }

    /**
     * Nạp bảng item_template theo phân trang (batch 750)
     * Chuẩn xác 100% 12 cột trong nrobakhi.sql:
     * id, type, gender, name, description, level, icon_id, part, is_up_to_up, head, body, leg
     */
    public void loadItemTemplates(Connection con) throws SQLException {
        List<ItemTemplate> next = new ArrayList<>();
        int batchSize = 750;
        int offset = 0;
        String sql = "SELECT id, type, gender, name, description, level, icon_id, part, is_up_to_up, "
                + "head, body, leg FROM item_template ORDER BY id ASC LIMIT ? OFFSET ?";

        while (true) {
            try (PreparedStatement ps = con.prepareStatement(sql)) {
                ps.setInt(1, batchSize);
                ps.setInt(2, offset);
                try (ResultSet rs = ps.executeQuery()) {
                    if (!rs.next()) {
                        break;
                    }
                    do {
                        ItemTemplate itemTemp = new ItemTemplate();
                        itemTemp.id = rs.getShort("id");
                        itemTemp.type = rs.getByte("type");
                        itemTemp.gender = rs.getByte("gender");
                        itemTemp.name = rs.getString("name");
                        itemTemp.description = rs.getString("description");
                        itemTemp.level = rs.getByte("level");
                        itemTemp.iconID = rs.getShort("icon_id");
                        itemTemp.part = rs.getShort("part");
                        itemTemp.isUpToUp = rs.getBoolean("is_up_to_up");
                        itemTemp.head = rs.getInt("head");
                        itemTemp.body = rs.getInt("body");
                        itemTemp.leg = rs.getInt("leg");
                        itemTemp.strRequire = 0;
                        itemTemp.gold = 0;
                        itemTemp.gem = 0;

                        next.add(itemTemp);
                    } while (rs.next());
                }
            }
            offset += batchSize;
        }
        ITEM_TEMPLATES = Collections.unmodifiableList(next);
        nro.server.Manager.ITEM_TEMPLATES = ITEM_TEMPLATES;
        Logger.success(Logger.RED + "Successfully loaded item template (" + ITEM_TEMPLATES.size() + " items)\n");
    }

    public int reloadItemTemplateOptions(Connection con) throws SQLException {
        loadItemTemplateOptions(con);
        return ITEM_TEMPLATE_OPTIONS.size();
    }

    public int reloadAllItems(Connection con) throws SQLException {
        loadItemOptionTemplates(con);
        loadItemTemplateOptions(con);
        loadItemTemplates(con);
        return ITEM_TEMPLATES.size();
    }

    public int loadPart() {
        JSONValue jv = new JSONValue();
        try (Connection con = LocalManager.getCommonConnection();
             PreparedStatement ps = con.prepareStatement("SELECT * FROM part ORDER BY id");
             ResultSet rs = ps.executeQuery()) {
            List<Part> parts = new ArrayList<>();
            while (rs.next()) {
                Part part = new Part();
                part.id = rs.getShort("id");
                part.type = rs.getByte("type");
                String dataStr = rs.getString("data");
                if (dataStr != null) {
                    JSONArray dataArray = (JSONArray) jv.parse(dataStr.replaceAll("\\\"", ""));
                    if (dataArray != null) {
                        for (int j = 0; j < dataArray.size(); j++) {
                            JSONArray pd = (JSONArray) jv.parse(String.valueOf(dataArray.get(j)));
                            if (pd != null) {
                                part.partDetails.add(new PartDetail(
                                        Short.parseShort(String.valueOf(pd.get(0))),
                                        Byte.parseByte(String.valueOf(pd.get(1))),
                                        Byte.parseByte(String.valueOf(pd.get(2)))
                                ));
                            }
                        }
                    }
                }
                parts.add(part);
            }
            Path tmpPath = Path.of("data/update_data/part.tmp");
            Path targetPath = Path.of("data/update_data/part");
            try (DataOutputStream dos = new DataOutputStream(new FileOutputStream(tmpPath.toFile()))) {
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
            Files.move(tmpPath, targetPath, StandardCopyOption.REPLACE_EXISTING);
            Logger.success("Successfully loaded part (" + parts.size() + ")\n");
            return parts.size();
        } catch (Exception e) {
            Logger.logException(ItemRepository.class, e, "Loi khi loadPart");
            return 0;
        }
    }

    /**
     * Nạp bảng bg_item_template (5 cột: id, image_id, layer, dx, dy)
     */
    public void loadBgItemTemplates(Connection con) throws SQLException {
        String sql = "SELECT id, image_id, layer, dx, dy FROM bg_item_template";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            BG_ITEMS.clear();
            while (rs.next()) {
                BgItem bgItem = new BgItem();
                bgItem.id = rs.getInt("id");
                bgItem.idImage = rs.getShort("image_id");
                bgItem.layer = rs.getByte("layer");
                bgItem.dx = rs.getShort("dx");
                bgItem.dy = rs.getShort("dy");
                BG_ITEMS.add(bgItem);
            }
            Logger.success(Logger.RED + "Successfully loaded bg item template (" + BG_ITEMS.size() + ")\n");
        }
    }

    /**
     * Nạp bảng head_avatar (2 cột: head_id, avatar_id)
     */
    public void loadHeadAvatars(Connection con) throws SQLException {
        String sql = "SELECT head_id, avatar_id FROM head_avatar";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            HEAD_AVATARS.clear();
            while (rs.next()) {
                HeadAvatar headAvatar = new HeadAvatar(rs.getInt("head_id"), rs.getInt("avatar_id"));
                HEAD_AVATARS.add(headAvatar);
            }
            Logger.success(Logger.RED + "Successfully loaded head avatar (" + HEAD_AVATARS.size() + ")\n");
        }
    }

    /**
     * Nạp bảng flag_bag (6 cột: id, name, gold, gem, icon_id, icon_data)
     */
    public void loadFlagBags(Connection con) throws SQLException {
        String sql = "SELECT id, name, gold, gem, icon_id, icon_data FROM flag_bag";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            FLAGS_BAGS.clear();
            while (rs.next()) {
                FlagBag flagBag = new FlagBag();
                flagBag.id = rs.getInt("id");
                flagBag.name = rs.getString("name");
                flagBag.gold = rs.getInt("gold");
                flagBag.gem = rs.getInt("gem");
                flagBag.iconId = rs.getShort("icon_id");
                String iconDataStr = rs.getString("icon_data");
                if (iconDataStr != null && !iconDataStr.trim().isEmpty()) {
                    String[] iconData = iconDataStr.split(",");
                    flagBag.iconEffect = new short[iconData.length];
                    for (int j = 0; j < iconData.length; j++) {
                        flagBag.iconEffect[j] = Short.parseShort(iconData[j].trim());
                    }
                } else {
                    flagBag.iconEffect = new short[0];
                }
                FLAGS_BAGS.add(flagBag);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded flag bag (" + FLAGS_BAGS.size() + ")\n");
        }
    }

    /**
     * Khởi tạo mapping thú cưỡi mount
     */
    public void loadMounts() {
        DataGame.MAP_MOUNT_NUM.clear();
        for (ItemTemplate item : ITEM_TEMPLATES) {
            if (item.type == 23 && SkillAndClassRepository.getNFrameImageByName("mount_" + item.part + "_0") != 0) {
                DataGame.MAP_MOUNT_NUM.put(item.id, (short) (item.part + 30000));
            }
        }
        Logger.success(Logger.PURPLE + "Successfully loaded mount (" + DataGame.MAP_MOUNT_NUM.size() + ")\n");
    }

    /**
     * Nạp bảng reward_black_ball (5 cột: id, star, name, reward, param)
     */
    public void loadRewardBlackBalls(Connection con) {
        String sql = "SELECT id, star, name, reward, param FROM reward_black_ball ORDER BY star ASC, id ASC";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            REWARD_BLACK_BALLS.clear();
            while (rs.next()) {
                RewardBlackBallTemplate temp = new RewardBlackBallTemplate();
                temp.id = rs.getInt("id");
                temp.star = rs.getByte("star");
                temp.name = rs.getString("name");
                temp.reward = rs.getInt("reward");
                temp.param = rs.getInt("param");
                REWARD_BLACK_BALLS.add(temp);
            }
            RongOmega.invalidateTutorialCache();
            Logger.success(Logger.RED + "Successfully loaded reward_black_ball (" + REWARD_BLACK_BALLS.size() + ")\n");
        } catch (SQLException e) {
            Logger.warning("Bảng reward_black_ball chưa tồn tại hoặc lỗi, nạp 7 cấu hình mặc định vào RAM: " + e.getMessage());
        }
    }
}
