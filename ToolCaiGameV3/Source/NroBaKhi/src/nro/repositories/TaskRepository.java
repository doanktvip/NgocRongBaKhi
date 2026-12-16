package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import nro.consts.ConstNpc;
import nro.consts.ConstPlayer;
import nro.consts.ConstTask;
import nro.models.item.Item;
import nro.models.player.badges.BagesTemplate;
import nro.models.player.system.Template.AchievementTemplate;
import nro.models.player.system.Template.TaskKOLTemplate;
import nro.models.task.BadgesTask;
import nro.models.task.BadgesTaskTemplate;
import nro.models.task.ClanTaskTemplate;
import nro.models.task.SideTaskTemplate;
import nro.models.task.SubTaskMain;
import nro.models.task.TaskMain;
import nro.repositories.interfaces.ITaskRepository;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;

/**
 * Repository phụ trách truy vấn dữ liệu các bảng nhiệm vụ & danh hiệu:
 * task_main_template, task_sub_template, side_task_template,
 * clan_task_template, task_badges_template, task_kol_template,
 * data_badges, achievement_template
 * 
 * @author NgocRongBaKhi
 */
public class TaskRepository implements ITaskRepository {

    public static final List<TaskMain> TASKS = new ArrayList<>();
    public static final List<SideTaskTemplate> SIDE_TASKS_TEMPLATE = new ArrayList<>();
    public static final List<ClanTaskTemplate> CLAN_TASKS_TEMPLATE = new ArrayList<>();
    public static final List<BadgesTaskTemplate> TASKS_BADGES_TEMPLATE = new ArrayList<>();
    public static final List<BagesTemplate> BAGES_TEMPLATES = new ArrayList<>();
    public static final Map<Integer, TaskKOLTemplate> TASK_KOL_TEMPLATES = new HashMap<>();
    public static final List<AchievementTemplate> ACHIEVEMENT_TEMPLATE = new ArrayList<>();

    private static final TaskRepository INSTANCE = new TaskRepository();

    public static TaskRepository gI() {
        return INSTANCE;
    }

    public SideTaskTemplate getSideTaskTemplateById(int id) {
        if (id >= 0 && id < SIDE_TASKS_TEMPLATE.size()) {
            return SIDE_TASKS_TEMPLATE.get(id);
        }
        return null;
    }

    public ClanTaskTemplate getClanTaskTemplateById(int id) {
        if (id >= 0 && id < CLAN_TASKS_TEMPLATE.size()) {
            return CLAN_TASKS_TEMPLATE.get(id);
        }
        return null;
    }

    public TaskMain getTaskMainById(int id, byte gender) {
        for (TaskMain tm : TASKS) {
            if (tm.id == id) {
                TaskMain newTaskMain = new TaskMain(tm);
                newTaskMain.detail = transformName(gender, newTaskMain.detail);
                for (SubTaskMain stm : newTaskMain.subTasks) {
                    stm.mapId = (short) transformMapId(gender, stm.mapId);
                    stm.npcId = (byte) transformNpcId(gender, stm.npcId);
                    stm.notify = transformName(gender, stm.notify);
                    stm.name = transformName(gender, stm.name);
                }
                return newTaskMain;
            }
        }
        return null;
    }

    public void createDefaultBadgesTasks(List<BadgesTask> list) {
        if (list == null) {
            return;
        }
        list.clear();
        for (BadgesTaskTemplate btt : TASKS_BADGES_TEMPLATE) {
            BadgesTask data = new BadgesTask();
            data.id = btt.id;
            data.count = 0;
            data.countMax = btt.count;
            data.idBadgesReward = btt.idbadgesReward;
            list.add(data);
        }
    }

    private int transformMapId(byte gender, int id) {
        if (id == ConstTask.MAP_NHA) {
            return (short) (gender + 21);
        } else if (id == ConstTask.MAP_200) {
            return gender == ConstPlayer.TRAI_DAT
                    ? 1 : (gender == ConstPlayer.NAMEC
                            ? 8 : 15);
        } else if (id == ConstTask.MAP_VACH_NUI) {
            return gender == ConstPlayer.TRAI_DAT
                    ? 39 : (gender == ConstPlayer.NAMEC
                            ? 40 : 41);
        } else if (id == ConstTask.MAP_TTVT) {
            return gender == ConstPlayer.TRAI_DAT
                    ? 24 : (gender == ConstPlayer.NAMEC
                            ? 25 : 26);
        } else if (id == ConstTask.MAP_QUAI_BAY_600) {
            return gender == ConstPlayer.TRAI_DAT
                    ? 3 : (gender == ConstPlayer.NAMEC
                            ? 11 : 17);
        } else if (id == ConstTask.MAP_LANG) {
            return gender == ConstPlayer.TRAI_DAT
                    ? 0 : (gender == ConstPlayer.NAMEC
                            ? 7 : 14);
        } else if (id == ConstTask.MAP_QUY_LAO) {
            return gender == ConstPlayer.TRAI_DAT
                    ? 5 : (gender == ConstPlayer.NAMEC
                            ? 13 : 20);
        }
        return id;
    }

    private int transformNpcId(byte gender, int id) {
        if (id == ConstTask.NPC_NHA) {
            return gender == ConstPlayer.TRAI_DAT
                    ? ConstNpc.ONG_GOHAN : (gender == ConstPlayer.NAMEC
                            ? ConstNpc.ONG_MOORI : ConstNpc.ONG_PARAGUS);
        } else if (id == ConstTask.NPC_TTVT) {
            return gender == ConstPlayer.TRAI_DAT
                    ? ConstNpc.DR_DRIEF : (gender == ConstPlayer.NAMEC
                            ? ConstNpc.CARGO : ConstNpc.CUI);
        } else if (id == ConstTask.NPC_SHOP_LANG) {
            return gender == ConstPlayer.TRAI_DAT
                    ? ConstNpc.BUNMA : (gender == ConstPlayer.NAMEC
                            ? ConstNpc.DENDE : ConstNpc.APPULE);
        } else if (id == ConstTask.NPC_QUY_LAO) {
            return gender == ConstPlayer.TRAI_DAT
                    ? ConstNpc.QUY_LAO_KAME : (gender == ConstPlayer.NAMEC
                            ? ConstNpc.TRUONG_LAO_GURU : ConstNpc.VUA_VEGETA);
        }
        return id;
    }

    private String transformName(byte gender, String text) {
        if (text == null) {
            return "";
        }
        text = text.replaceAll(ConstTask.TEN_QUAI_1000, gender == ConstPlayer.XAYDA
                ? "thằn lằn mẹ" : (gender == ConstPlayer.TRAI_DAT
                        ? "phi long mẹ" : "quỷ bay mẹ"));
        text = text.replaceAll(ConstTask.TEN_MAP_600, gender == ConstPlayer.TRAI_DAT
                ? "Rừng nấm" : (gender == ConstPlayer.NAMEC
                        ? "Thung lũng Namếc" : "Rừng nguyên sinh"));
        text = text.replaceAll(ConstTask.TEN_NPC_QUY_LAO, gender == ConstPlayer.TRAI_DAT
                ? "Quy Lão Kame" : (gender == ConstPlayer.NAMEC
                        ? "Trưởng lão Guru" : "Vua Vegeta"));
        text = text.replaceAll(ConstTask.TEN_MAP_QUY_LAO, gender == ConstPlayer.TRAI_DAT
                ? "Đảo Kamê" : (gender == ConstPlayer.NAMEC
                        ? "Đảo Guru" : "Vách núi đen"));
        text = text.replaceAll(ConstTask.TEN_QUAI_3000, gender == ConstPlayer.TRAI_DAT
                ? "ốc mượn hồn" : (gender == ConstPlayer.NAMEC
                        ? "ốc sên" : "heo Xayda mẹ"));
        //----------------------------------------------------------------------
        text = text.replaceAll(ConstTask.TEN_LANG, gender == ConstPlayer.TRAI_DAT
                ? "Làng Aru" : (gender == ConstPlayer.NAMEC
                        ? "Làng Mori" : "Làng Kakarot"));
        text = text.replaceAll(ConstTask.TEN_NPC_NHA, gender == ConstPlayer.TRAI_DAT
                ? "ông Gôhan" : (gender == ConstPlayer.NAMEC
                        ? "ông Moori" : "ông Paragus"));
        text = text.replaceAll(ConstTask.TEN_QUAI_200, gender == ConstPlayer.TRAI_DAT
                ? "khủng long" : (gender == ConstPlayer.NAMEC
                        ? "lợn lòi" : "quỷ đất"));
        text = text.replaceAll(ConstTask.TEN_MAP_200, gender == ConstPlayer.TRAI_DAT
                ? "Đồi hoa cúc" : (gender == ConstPlayer.NAMEC
                        ? "Đồi nấm tím" : "Đồi hoang"));
        text = text.replaceAll(ConstTask.TEN_VACH_NUI, gender == ConstPlayer.TRAI_DAT
                ? "Vách núi Aru" : (gender == ConstPlayer.NAMEC
                        ? "Vách núi Moori" : "Vách núi Kakarot"));
        text = text.replaceAll(ConstTask.TEN_MAP_500, gender == ConstPlayer.TRAI_DAT
                ? "Thung lũng tre" : (gender == ConstPlayer.NAMEC
                        ? "Thị trấn Moori" : "Làng Plant"));
        text = text.replaceAll(ConstTask.TEN_NPC_TTVT, gender == ConstPlayer.TRAI_DAT
                ? "Dr. Brief" : (gender == ConstPlayer.NAMEC
                        ? "Cargo" : "Cui"));
        text = text.replaceAll(ConstTask.TEN_QUAI_BAY_600, gender == ConstPlayer.TRAI_DAT
                ? "thằn lằn bay" : (gender == ConstPlayer.NAMEC
                        ? "phi long" : "quỷ bay"));
        text = text.replaceAll(ConstTask.TEN_NPC_SHOP_LANG, gender == ConstPlayer.TRAI_DAT
                ? "Bunma" : (gender == ConstPlayer.NAMEC
                        ? "Dende" : "Appule"));
        return text;
    }

    /**
     * Helper phân tách chuỗi dải số dạng "min-max"
     */
    private int[] parseRange(String raw) {
        if (raw == null || raw.trim().isEmpty()) {
            return new int[]{0, 0};
        }
        String[] parts = raw.split("-");
        if (parts.length >= 2) {
            try {
                return new int[]{Integer.parseInt(parts[0].trim()), Integer.parseInt(parts[1].trim())};
            } catch (NumberFormatException e) {
                Logger.warning("Lỗi parse range: " + raw);
            }
        } else if (parts.length == 1) {
            try {
                int val = Integer.parseInt(parts[0].trim());
                return new int[]{val, val};
            } catch (NumberFormatException e) {
                Logger.warning("Lỗi parse single range: " + raw);
            }
        }
        return new int[]{0, 0};
    }

    /**
     * Nạp toàn bộ dữ liệu nhiệm vụ từ CSDL vào bộ nhớ
     */
    public void loadAll(Connection con) throws Exception {
        loadMainTasks(con);
        loadSideTasks(con);
        loadClanTasks(con);
        loadBadgesTasks(con);
        loadDataBadges(con);
        loadKolTasks(con);
        loadAchievements(con);
    }

    /**
     * Nạp chuỗi nhiệm vụ chính tuyến và các bước con (chuẩn theo step ASC)
     */
    public void loadMainTasks(Connection con) throws SQLException {
        String sql = "SELECT task_main_template.id, task_main_template.name, detail, next_task_id, "
                + "task_sub_template.name AS 'sub_name', max_count, notify, npc_id, map "
                + "FROM task_main_template JOIN task_sub_template ON task_main_template.id = "
                + "task_sub_template.task_main_id ORDER BY task_main_template.id ASC, task_sub_template.step ASC";

        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            TASKS.clear();
            int taskId = -1;
            TaskMain task = null;
            while (rs.next()) {
                int id = rs.getInt("id");
                if (id != taskId) {
                    taskId = id;
                    task = new TaskMain();
                    task.id = taskId;
                    task.name = rs.getString("name");
                    task.detail = rs.getString("detail");
                    Object nextObj = rs.getObject("next_task_id");
                    task.nextTaskId = nextObj != null ? ((Number) nextObj).intValue() : null;
                    TASKS.add(task);
                }
                SubTaskMain subTask = new SubTaskMain();
                subTask.name = rs.getString("sub_name");
                subTask.maxCount = rs.getShort("max_count");
                subTask.notify = rs.getString("notify");
                subTask.npcId = rs.getByte("npc_id");
                subTask.mapId = rs.getShort("map");
                if (task != null) {
                    task.subTasks.add(subTask);
                }
            }
            Logger.success(Logger.PURPLE + "Successfully loaded task (" + TASKS.size() + ")\n");
        }
    }

    /**
     * Nạp nhiệm vụ phụ Bò Mộng
     */
    public void loadSideTasks(Connection con) throws SQLException {
        String sql = "SELECT id, name, max_count_lv1, max_count_lv2, max_count_lv3, max_count_lv4, max_count_lv5 "
                + "FROM side_task_template";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            SIDE_TASKS_TEMPLATE.clear();
            while (rs.next()) {
                SideTaskTemplate sideTask = new SideTaskTemplate();
                sideTask.id = rs.getInt("id");
                sideTask.name = rs.getString("name");
                sideTask.count[0] = parseRange(rs.getString("max_count_lv1"));
                sideTask.count[1] = parseRange(rs.getString("max_count_lv2"));
                sideTask.count[2] = parseRange(rs.getString("max_count_lv3"));
                sideTask.count[3] = parseRange(rs.getString("max_count_lv4"));
                sideTask.count[4] = parseRange(rs.getString("max_count_lv5"));
                SIDE_TASKS_TEMPLATE.add(sideTask);
            }
            Logger.success(Logger.RED + "Successfully loaded side task (" + SIDE_TASKS_TEMPLATE.size() + ")\n");
        }
    }

    /**
     * Nạp nhiệm vụ bang hội hàng ngày
     */
    public void loadClanTasks(Connection con) throws SQLException {
        String sql = "SELECT id, name, max_count_lv1, max_count_lv2, max_count_lv3, max_count_lv4, max_count_lv5 "
                + "FROM clan_task_template";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            CLAN_TASKS_TEMPLATE.clear();
            while (rs.next()) {
                ClanTaskTemplate clanTask = new ClanTaskTemplate();
                clanTask.id = rs.getInt("id");
                clanTask.name = rs.getString("name");
                clanTask.count[0] = parseRange(rs.getString("max_count_lv1"));
                clanTask.count[1] = parseRange(rs.getString("max_count_lv2"));
                clanTask.count[2] = parseRange(rs.getString("max_count_lv3"));
                clanTask.count[3] = parseRange(rs.getString("max_count_lv4"));
                clanTask.count[4] = parseRange(rs.getString("max_count_lv5"));
                CLAN_TASKS_TEMPLATE.add(clanTask);
            }
            Logger.success(Logger.RED + "Successfully loaded clan task (" + CLAN_TASKS_TEMPLATE.size() + ")\n");
        }
    }

    /**
     * Nạp mẫu nhiệm vụ danh hiệu (task_badges_template)
     */
    public void loadBadgesTasks(Connection con) throws SQLException {
        String sql = "SELECT id, name, maxCount, idBadgesReward FROM task_badges_template";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            TASKS_BADGES_TEMPLATE.clear();
            while (rs.next()) {
                BadgesTaskTemplate badgesTaskTemplate = new BadgesTaskTemplate();
                badgesTaskTemplate.id = rs.getInt("id");
                badgesTaskTemplate.name = rs.getString("name");
                badgesTaskTemplate.count = rs.getInt("maxCount");
                badgesTaskTemplate.idbadgesReward = rs.getInt("idBadgesReward");
                TASKS_BADGES_TEMPLATE.add(badgesTaskTemplate);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded task badges (" + TASKS_BADGES_TEMPLATE.size() + ")\n");
        }
    }

    /**
     * Nạp dữ liệu danh hiệu và chỉ số (data_badges - 4 cột chuẩn trong nrobakhi.sql: id, idEffect, idItem, name)
     */
    public void loadDataBadges(Connection con) throws SQLException {
        String sql = "SELECT id, idEffect, idItem, name FROM data_badges";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            BAGES_TEMPLATES.clear();
            while (rs.next()) {
                BagesTemplate template = new BagesTemplate();
                template.id = rs.getInt("id");
                template.idEffect = rs.getInt("idEffect");
                template.idItem = rs.getInt("idItem");
                template.NAME = rs.getString("name");
                BAGES_TEMPLATES.add(template);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded badges template (" + BAGES_TEMPLATES.size() + ")\n");
        }
    }

    /**
     * Nạp nhiệm vụ KOL (task_kol_template)
     */
    public void loadKolTasks(Connection con) throws SQLException {
        String sql = "SELECT id, info, max_count FROM task_kol_template ORDER BY id";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            TASK_KOL_TEMPLATES.clear();
            while (rs.next()) {
                TaskKOLTemplate kol = new TaskKOLTemplate();
                kol.id = rs.getInt("id");
                kol.info = rs.getString("info");
                kol.maxCount = rs.getInt("max_count");
                TASK_KOL_TEMPLATES.put(kol.id, kol);
            }
            Logger.success(Logger.RED + "Successfully loaded task kol template (" + TASK_KOL_TEMPLATES.size() + ")\n");
        }
    }

    /**
     * Nạp danh sách thành tựu (achievement_template)
     */
    public void loadAchievements(Connection con) throws SQLException {
        String sql = "SELECT info1, info2, money, max_count FROM achievement_template";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            ACHIEVEMENT_TEMPLATE.clear();
            while (rs.next()) {
                ACHIEVEMENT_TEMPLATE.add(new AchievementTemplate(
                        rs.getString("info1"),
                        rs.getString("info2"),
                        rs.getInt("money"),
                        rs.getLong("max_count")
                ));
            }
            Logger.success(Logger.PURPLE + "Successfully loaded achievement (" + ACHIEVEMENT_TEMPLATE.size() + ")\n");
        }
    }
}
