package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import nro.models.player.badges.BagesTemplate;
import nro.models.player.system.Template.AchievementTemplate;
import nro.models.player.system.Template.TaskKOLTemplate;
import nro.models.task.BadgesTask;
import nro.models.task.BadgesTaskTemplate;
import nro.models.task.ClanTaskTemplate;
import nro.models.task.SideTaskTemplate;
import nro.models.task.SubTaskMain;
import nro.models.task.TaskMain;
import nro.models.task.TaskReward;
import nro.repositories.interfaces.ITaskRepository;
import nro.utils.Logger;

/**
 * Repository phụ trách truy vấn dữ liệu các bảng nhiệm vụ & danh hiệu:
 * planet_terms, task_main_template_new, task_sub_template_new, task_reward_new,
 * side_task_template, clan_task_template, task_badges_template (id_item -> item_template),
 * task_kol_template, achievement_template.
 *
 * @author NgocRongBaKhi
 */
public class TaskRepository implements ITaskRepository {

    public static final Map<Integer, Map<String, String>> PLANET_TERMS = new HashMap<>();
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
                newTaskMain.name = transformName(gender, newTaskMain.name);
                String detailText = transformName(gender, newTaskMain.detail);
                String rewardText = TaskReward.formatSummary(newTaskMain.rewards);
                if (!rewardText.isEmpty()) {
                    detailText = detailText.isEmpty()
                            ? ("Thưởng: " + rewardText + ".")
                            : (detailText + "\nThưởng: " + rewardText + ".");
                }
                newTaskMain.detail = detailText;
                for (SubTaskMain stm : newTaskMain.subTasks) {
                    stm.mapId = (short) stm.resolveIntParam("map_id", gender, -1);
                    stm.npcId = (byte) stm.resolveIntParam("npc_id", gender, -1);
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

    private String transformName(byte gender, String text) {
        if (text == null) {
            return "";
        }
        Map<String, String> terms = PLANET_TERMS.get((int) gender);
        if (terms != null && !terms.isEmpty()) {
            for (Map.Entry<String, String> entry : terms.entrySet()) {
                String token = entry.getKey();
                if (token == null || token.isEmpty()) {
                    continue;
                }
                String placeholder = token.startsWith("{") ? token : ("{" + token + "}");
                if (text.contains(placeholder)) {
                    text = text.replace(placeholder, entry.getValue());
                }
            }
        }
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
    @Override
    public void loadAll(Connection con) throws Exception {
        loadPlanetTerms(con);
        loadMainTasks(con);
        loadSideTasks(con);
        loadClanTasks(con);
        loadBadgesTasks(con);
        loadDataBadges(con);
        loadKolTasks(con);
        loadAchievements(con);
    }

    /**
     * Nạp từ điển thay thế theo hành tinh (planet_terms)
     */
    public void loadPlanetTerms(Connection con) throws SQLException {
        String sql = "SELECT planet, token, value FROM planet_terms ORDER BY planet ASC, token ASC";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            PLANET_TERMS.clear();
            int total = 0;
            while (rs.next()) {
                int planet = rs.getInt("planet");
                String token = rs.getString("token");
                String value = rs.getString("value");
                PLANET_TERMS
                        .computeIfAbsent(planet, k -> new HashMap<>())
                        .put(token, value != null ? value : "");
                total++;
            }
            Logger.success(Logger.PURPLE + "Successfully loaded planet terms (" + total + ")\n");
        }
    }

    /**
     * Nạp phần thưởng nhiệm vụ chính (task_reward_new: POWER, POTENTIAL, GOLD, GEM, RUBY)
     */
    private Map<Integer, List<TaskReward>> loadMainTaskRewards(Connection con) throws SQLException {
        Map<Integer, List<TaskReward>> rewardMap = new HashMap<>();
        String sql = "SELECT task_main_id, reward_type, amount "
                + "FROM task_reward_new "
                + "ORDER BY task_main_id ASC, FIELD(reward_type, 'POWER', 'POTENTIAL', 'GOLD', 'GEM', 'RUBY') ASC, id ASC";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                int mainId = rs.getInt("task_main_id");
                String type = rs.getString("reward_type");
                long amount = rs.getLong("amount");
                rewardMap
                        .computeIfAbsent(mainId, k -> new ArrayList<>())
                        .add(new TaskReward(type, amount));
            }
        }
        return rewardMap;
    }

    /**
     * Nạp chuỗi nhiệm vụ chính tuyến từ bộ bảng mới:
     * task_main_template_new + task_sub_template_new + task_reward_new
     */
    public void loadMainTasks(Connection con) throws SQLException {
        Map<Integer, List<TaskReward>> rewardsByMain = loadMainTaskRewards(con);

        String sql = "SELECT m.id, m.code, m.name, m.detail, m.is_active, "
                + "s.step, s.name AS sub_name, s.notify, s.objective_type, s.max_count, s.by_planet "
                + "FROM task_main_template_new m "
                + "LEFT JOIN task_sub_template_new s ON m.id = s.task_main_id "
                + "WHERE m.is_active = 1 "
                + "ORDER BY m.id ASC, s.step ASC";

        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            TASKS.clear();
            int taskId = Integer.MIN_VALUE;
            TaskMain task = null;
            while (rs.next()) {
                int id = rs.getInt("id");
                if (id != taskId) {
                    taskId = id;
                    task = new TaskMain();
                    task.id = taskId;
                    task.code = rs.getString("code");
                    task.name = rs.getString("name");
                    task.detail = rs.getString("detail");
                    task.isActive = rs.getInt("is_active") == 1;
                    task.rewards = rewardsByMain.getOrDefault(taskId, new ArrayList<>());
                    TASKS.add(task);
                }
                Object stepObj = rs.getObject("step");
                if (stepObj != null && task != null) {
                    SubTaskMain subTask = new SubTaskMain();
                    subTask.step = ((Number) stepObj).intValue();
                    subTask.name = rs.getString("sub_name");
                    subTask.notify = rs.getString("notify");
                    subTask.objectiveType = rs.getString("objective_type");
                    long maxLong = rs.getLong("max_count");
                    subTask.maxCountLong = maxLong;
                    subTask.maxCount = (short) Math.min(maxLong, Short.MAX_VALUE);
                    subTask.byPlanetJson = rs.getString("by_planet");
                    task.subTasks.add(subTask);
                }
            }
            Logger.success(Logger.PURPLE + "Successfully loaded new main tasks (" + TASKS.size() + ")\n");
        }
    }

    /**
     * Nạp nhiệm vụ phụ Bò Mộng
     */
    public void loadSideTasks(Connection con) throws SQLException {
        String sql = "SELECT id, name, max_count_lv1, max_count_lv2, max_count_lv3, max_count_lv4, max_count_lv5 "
                + "FROM side_task_template ORDER BY id ASC";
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
                + "FROM clan_task_template ORDER BY id ASC";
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
     * Nạp mẫu nhiệm vụ danh hiệu (task_badges_template.id_item -> item_template.part)
     */
    public void loadBadgesTasks(Connection con) throws SQLException {
        String sql = "SELECT t.id, t.name, t.maxCount, i.part AS id_effect "
                + "FROM task_badges_template t "
                + "JOIN item_template i ON i.id = t.id_item "
                + "WHERE i.type = 13 AND i.part > 0 "
                + "ORDER BY t.id ASC";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            TASKS_BADGES_TEMPLATE.clear();
            while (rs.next()) {
                BadgesTaskTemplate badgesTaskTemplate = new BadgesTaskTemplate();
                badgesTaskTemplate.id = rs.getInt("id");
                badgesTaskTemplate.name = rs.getString("name");
                badgesTaskTemplate.count = rs.getInt("maxCount");
                badgesTaskTemplate.idbadgesReward = rs.getInt("id_effect");
                TASKS_BADGES_TEMPLATE.add(badgesTaskTemplate);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded task badges (" + TASKS_BADGES_TEMPLATE.size() + ")\n");
        }
    }

    /**
     * Nạp danh hiệu thẳng từ item_template (không còn dùng bảng data_badges)
     */
    public void loadDataBadges(Connection con) throws SQLException {
        String sql = "SELECT id, part, name FROM item_template WHERE type = 13 AND part > 0 ORDER BY id ASC";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            BAGES_TEMPLATES.clear();
            int idx = 1;
            while (rs.next()) {
                BagesTemplate template = new BagesTemplate();
                template.id = idx++;
                template.idEffect = rs.getInt("part");
                template.idItem = rs.getInt("id");
                template.NAME = rs.getString("name");
                BAGES_TEMPLATES.add(template);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded badges template from item_template (" + BAGES_TEMPLATES.size() + ")\n");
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
                kol.max_count = rs.getInt("max_count");
                TASK_KOL_TEMPLATES.put(kol.id, kol);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded KOL task (" + TASK_KOL_TEMPLATES.size() + ")\n");
        }
    }

    /**
     * Nạp thành tựu (achievement_template)
     */
    public void loadAchievements(Connection con) throws SQLException {
        String sql = "SELECT id, info1, info2, money, max_count FROM achievement_template ORDER BY id";
        try (PreparedStatement ps = con.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            ACHIEVEMENT_TEMPLATE.clear();
            while (rs.next()) {
                AchievementTemplate ach = new AchievementTemplate();
                ach.info1 = rs.getString("info1");
                ach.info2 = rs.getString("info2");
                ach.money = rs.getInt("money");
                ach.maxCount = rs.getLong("max_count");
                ACHIEVEMENT_TEMPLATE.add(ach);
            }
            Logger.success(Logger.PURPLE + "Successfully loaded achievement (" + ACHIEVEMENT_TEMPLATE.size() + ")\n");
        }
    }
}