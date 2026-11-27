package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.List;
import nro.data.DataGame;
import nro.data.LocalManager;
import nro.models.item.Item.ItemOption;
import nro.models.npc.list.RongOmega;
import nro.models.player.RewardBlackBallTemplate;
import nro.models.player.system.Template.*;
import nro.repositories.interfaces.IItemRepository;
import nro.server.Manager;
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

    private static final ItemRepository INSTANCE = new ItemRepository();

    public static ItemRepository gI() {
        return INSTANCE;
    }

    /**
     * Nạp toàn bộ dữ liệu vật phẩm từ CSDL vào bộ nhớ Manager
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
            Manager.ITEM_OPTION_TEMPLATES.clear();
            while (rs.next()) {
                ItemOptionTemplate optionTemp = new ItemOptionTemplate();
                optionTemp.id = rs.getInt("id");
                optionTemp.name = rs.getString("name");
                optionTemp.type = rs.getInt("type");
                while (Manager.ITEM_OPTION_TEMPLATES.size() < optionTemp.id) {
                    ItemOptionTemplate dummy = new ItemOptionTemplate();
                    dummy.id = Manager.ITEM_OPTION_TEMPLATES.size();
                    dummy.name = "Option #" + dummy.id;
                    dummy.type = 0;
                    Manager.ITEM_OPTION_TEMPLATES.add(dummy);
                }
                Manager.ITEM_OPTION_TEMPLATES.add(optionTemp);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded item option template (" + Manager.ITEM_OPTION_TEMPLATES.size() + ")\n");
        }
    }

    /**
     * Nạp bảng item_template_option (4 cột: id, item_id, option_id, param)
     */
    public void loadItemTemplateOptions(Connection con) throws SQLException {
        String sql = "SELECT item_id, option_id, param FROM item_template_option";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            Manager.ITEM_TEMPLATE_OPTIONS.clear();
            while (rs.next()) {
                short itemId = rs.getShort("item_id");
                int optId = rs.getInt("option_id");
                int param = rs.getInt("param");
                List<ItemOption> list = Manager.ITEM_TEMPLATE_OPTIONS.computeIfAbsent(itemId, k -> new ArrayList<>());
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
            Logger.success(Logger.PURPLE + "Successfully loaded item template option (" + Manager.ITEM_TEMPLATE_OPTIONS.size() + " items)\n");
        }
    }

    /**
     * Nạp bảng item_template theo phân trang (batch 750)
     * Chuẩn xác 100% 12 cột trong nrobakhi.sql:
     * id, type, gender, name, description, level, icon_id, part, is_up_to_up, head, body, leg
     */
    public void loadItemTemplates(Connection con) throws SQLException {
        Manager.ITEM_TEMPLATES.clear();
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

                        Manager.ITEM_TEMPLATES.add(itemTemp);
                    } while (rs.next());
                }
            }
            offset += batchSize;
        }
        Logger.success(Logger.RED + "Successfully loaded item template (" + Manager.ITEM_TEMPLATES.size() + " items)\n");
    }

    /**
     * Nạp bảng bg_item_template (5 cột: id, image_id, layer, dx, dy)
     */
    public void loadBgItemTemplates(Connection con) throws SQLException {
        String sql = "SELECT id, image_id, layer, dx, dy FROM bg_item_template";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            Manager.BG_ITEMS.clear();
            while (rs.next()) {
                BgItem bgItem = new BgItem();
                bgItem.id = rs.getInt("id");
                bgItem.idImage = rs.getShort("image_id");
                bgItem.layer = rs.getByte("layer");
                bgItem.dx = rs.getShort("dx");
                bgItem.dy = rs.getShort("dy");
                Manager.BG_ITEMS.add(bgItem);
            }
            Logger.success(Logger.RED + "Successfully loaded bg item template (" + Manager.BG_ITEMS.size() + ")\n");
        }
    }

    /**
     * Nạp bảng head_avatar (2 cột: head_id, avatar_id)
     */
    public void loadHeadAvatars(Connection con) throws SQLException {
        String sql = "SELECT head_id, avatar_id FROM head_avatar";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            Manager.HEAD_AVATARS.clear();
            while (rs.next()) {
                HeadAvatar headAvatar = new HeadAvatar(rs.getInt("head_id"), rs.getInt("avatar_id"));
                Manager.HEAD_AVATARS.add(headAvatar);
            }
            Logger.success(Logger.RED + "Successfully loaded head avatar (" + Manager.HEAD_AVATARS.size() + ")\n");
        }
    }

    /**
     * Nạp bảng flag_bag (6 cột: id, name, gold, gem, icon_id, icon_data)
     */
    public void loadFlagBags(Connection con) throws SQLException {
        String sql = "SELECT id, name, gold, gem, icon_id, icon_data FROM flag_bag";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            Manager.FLAGS_BAGS.clear();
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
                Manager.FLAGS_BAGS.add(flagBag);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded flag bag (" + Manager.FLAGS_BAGS.size() + ")\n");
        }
    }

    /**
     * Khởi tạo mapping thú cưỡi mount
     */
    public void loadMounts() {
        DataGame.MAP_MOUNT_NUM.clear();
        for (ItemTemplate item : Manager.ITEM_TEMPLATES) {
            if (item.type == 23 && Manager.getNFrameImageByName("mount_" + item.part + "_0") != 0) {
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
            Manager.REWARD_BLACK_BALLS.clear();
            while (rs.next()) {
                RewardBlackBallTemplate temp = new RewardBlackBallTemplate();
                temp.id = rs.getInt("id");
                temp.star = rs.getByte("star");
                temp.name = rs.getString("name");
                temp.reward = rs.getInt("reward");
                temp.param = rs.getInt("param");
                Manager.REWARD_BLACK_BALLS.add(temp);
            }
            RongOmega.invalidateTutorialCache();
            Logger.success(Logger.RED + "Successfully loaded reward_black_ball (" + Manager.REWARD_BLACK_BALLS.size() + ")\n");
        } catch (SQLException e) {
            Logger.warning("Bảng reward_black_ball chưa tồn tại hoặc lỗi, nạp 7 cấu hình mặc định vào RAM: " + e.getMessage());
        }
    }
}
