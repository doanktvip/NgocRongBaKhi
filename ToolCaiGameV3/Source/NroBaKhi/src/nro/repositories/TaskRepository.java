package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import nro.models.item.Item;
import nro.models.player.badges.BagesTemplate;
import nro.models.player.system.Template.AchievementTemplate;
import nro.models.player.system.Template.TaskKOLTemplate;
import nro.models.task.BadgesTaskTemplate;
import nro.models.task.ClanTaskTemplate;
import nro.models.task.SideTaskTemplate;
import nro.models.task.SubTaskMain;
import nro.models.task.TaskMain;
import nro.repositories.interfaces.ITaskRepository;
import nro.server.Manager;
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

    private static final TaskRepository INSTANCE = new TaskRepository();

    public static TaskRepository gI() {
        return INSTANCE;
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
     * Nạp toàn bộ dữ liệu nhiệm vụ từ CSDL vào Manager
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
        String sql = "SELECT task_main_template.id, task_main_template.name, detail, "
                + "task_sub_template.name AS 'sub_name', max_count, notify, npc_id, map "
                + "FROM task_main_template JOIN task_sub_template ON task_main_template.id = "
                + "task_sub_template.task_main_id ORDER BY task_main_template.id ASC, task_sub_template.step ASC";

        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            Manager.TASKS.clear();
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
                    Manager.TASKS.add(task);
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
            Logger.success(Logger.PURPLE + "Successfully loaded task (" + Manager.TASKS.size() + ")\n");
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
            Manager.SIDE_TASKS_TEMPLATE.clear();
            while (rs.next()) {
                SideTaskTemplate sideTask = new SideTaskTemplate();
                sideTask.id = rs.getInt("id");
                sideTask.name = rs.getString("name");
                sideTask.count[0] = parseRange(rs.getString("max_count_lv1"));
                sideTask.count[1] = parseRange(rs.getString("max_count_lv2"));
                sideTask.count[2] = parseRange(rs.getString("max_count_lv3"));
                sideTask.count[3] = parseRange(rs.getString("max_count_lv4"));
                sideTask.count[4] = parseRange(rs.getString("max_count_lv5"));
                Manager.SIDE_TASKS_TEMPLATE.add(sideTask);
            }
            Logger.success(Logger.RED + "Successfully loaded side task (" + Manager.SIDE_TASKS_TEMPLATE.size() + ")\n");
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
            Manager.CLAN_TASKS_TEMPLATE.clear();
            while (rs.next()) {
                ClanTaskTemplate clanTask = new ClanTaskTemplate();
                clanTask.id = rs.getInt("id");
                clanTask.name = rs.getString("name");
                clanTask.count[0] = parseRange(rs.getString("max_count_lv1"));
                clanTask.count[1] = parseRange(rs.getString("max_count_lv2"));
                clanTask.count[2] = parseRange(rs.getString("max_count_lv3"));
                clanTask.count[3] = parseRange(rs.getString("max_count_lv4"));
                clanTask.count[4] = parseRange(rs.getString("max_count_lv5"));
                Manager.CLAN_TASKS_TEMPLATE.add(clanTask);
            }
            Logger.success(Logger.RED + "Successfully loaded clan task (" + Manager.CLAN_TASKS_TEMPLATE.size() + ")\n");
        }
    }

    /**
     * Nạp mẫu nhiệm vụ danh hiệu (task_badges_template)
     */
    public void loadBadgesTasks(Connection con) throws SQLException {
        String sql = "SELECT id, name, maxCount, idBadgesReward FROM task_badges_template";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            Manager.TASKS_BADGES_TEMPLATE.clear();
            while (rs.next()) {
                BadgesTaskTemplate badgesTaskTemplate = new BadgesTaskTemplate();
                badgesTaskTemplate.id = rs.getInt("id");
                badgesTaskTemplate.name = rs.getString("name");
                badgesTaskTemplate.count = rs.getInt("maxCount");
                badgesTaskTemplate.idbadgesReward = rs.getInt("idBadgesReward");
                Manager.TASKS_BADGES_TEMPLATE.add(badgesTaskTemplate);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded task badges (" + Manager.TASKS_BADGES_TEMPLATE.size() + ")\n");
        }
    }

    /**
     * Nạp dữ liệu danh hiệu và chỉ số (data_badges - 4 cột chuẩn trong nrobakhi.sql: id, idEffect, idItem, name)
     */
    public void loadDataBadges(Connection con) throws SQLException {
        String sql = "SELECT id, idEffect, idItem, name FROM data_badges";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            Manager.BAGES_TEMPLATES.clear();
            while (rs.next()) {
                BagesTemplate template = new BagesTemplate();
                template.id = rs.getInt("id");
                template.idEffect = rs.getInt("idEffect");
                template.idItem = rs.getInt("idItem");
                template.NAME = rs.getString("name");
                Manager.BAGES_TEMPLATES.add(template);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded badges template (" + Manager.BAGES_TEMPLATES.size() + ")\n");
        }
    }

    /**
     * Nạp nhiệm vụ KOL (task_kol_template)
     */
    public void loadKolTasks(Connection con) throws SQLException {
        String sql = "SELECT id, info, max_count FROM task_kol_template ORDER BY id";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            Manager.TASK_KOL_TEMPLATES.clear();
            while (rs.next()) {
                TaskKOLTemplate kol = new TaskKOLTemplate();
                kol.id = rs.getInt("id");
                kol.info = rs.getString("info");
                kol.maxCount = rs.getInt("max_count");
                Manager.TASK_KOL_TEMPLATES.put(kol.id, kol);
            }
            Logger.success(Logger.RED + "Successfully loaded task kol template (" + Manager.TASK_KOL_TEMPLATES.size() + ")\n");
        }
    }

    /**
     * Nạp danh sách thành tựu (achievement_template)
     */
    public void loadAchievements(Connection con) throws SQLException {
        String sql = "SELECT info1, info2, money, max_count FROM achievement_template";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            Manager.ACHIEVEMENT_TEMPLATE.clear();
            while (rs.next()) {
                Manager.ACHIEVEMENT_TEMPLATE.add(new AchievementTemplate(
                        rs.getString("info1"),
                        rs.getString("info2"),
                        rs.getInt("money"),
                        rs.getLong("max_count")
                ));
            }
            Logger.success(Logger.PURPLE + "Successfully loaded achievement (" + Manager.ACHIEVEMENT_TEMPLATE.size() + ")\n");
        }
    }
}
