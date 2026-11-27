package nro.repositories;

import java.sql.ResultSet;
import java.util.Date;
import nro.data.LocalResultSet;
import nro.models.player.Player;
import nro.models.player.system.Template.AchievementQuest;
import nro.models.task.BadgesTask;
import nro.models.task.ClanTask;
import nro.models.task.SideTask;
import nro.models.task.TaskMain;
import nro.models.task.TaskPlayer;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.JSONValue;

/**
 * Sub-DAO chuyên trách nạp và tuần tự hóa (serialize) dữ liệu Nhiệm vụ & Thành tựu của người chơi:
 * - data_task: Nhiệm vụ chính
 * - data_side_task: Nhiệm vụ hàng ngày
 * - data_clan_task: Nhiệm vụ bang hội
 * - dataTaskBadges: Nhiệm vụ danh hiệu
 * - data_achievement: Thành tựu
 */
public class PlayerTaskDAO {

    public static String serializeTask(TaskPlayer tp) {
        JSONArray arr = new JSONArray();
        if (tp != null && tp.taskMain != null) {
            arr.add(tp.taskMain.id);
            arr.add(tp.taskMain.index);
            if (tp.taskMain.subTasks != null && tp.taskMain.index < tp.taskMain.subTasks.size()) {
                arr.add(tp.taskMain.subTasks.get(tp.taskMain.index).count);
            } else {
                arr.add(0);
            }
            arr.add(tp.taskMain.lastTime);
        } else {
            arr.add(0);
            arr.add(0);
            arr.add(0);
            arr.add(System.currentTimeMillis());
        }
        return arr.toJSONString();
    }

    public static String serializeSideTask(SideTask st) {
        JSONArray arr = new JSONArray();
        if (st != null && st.template != null) {
            arr.add(st.template.id);
            arr.add(st.receivedTime);
            arr.add(st.count);
            arr.add(st.maxCount);
            arr.add(st.leftTask);
            arr.add(st.level);
        } else {
            arr.add(-1);
            arr.add(System.currentTimeMillis());
            arr.add(0);
            arr.add(0);
            arr.add(20);
            arr.add(0);
        }
        return arr.toJSONString();
    }

    public static String serializeClanTask(ClanTask ct) {
        JSONArray arr = new JSONArray();
        if (ct != null && ct.template != null) {
            arr.add(ct.template.id);
            arr.add(ct.receivedTime);
            arr.add(ct.count);
            arr.add(ct.maxCount);
            arr.add(ct.leftTask);
            arr.add(ct.level);
        } else {
            arr.add(-1);
            arr.add(System.currentTimeMillis());
            arr.add(0);
            arr.add(0);
            arr.add(20);
            arr.add(0);
        }
        return arr.toJSONString();
    }

    public static String serializeAchievements(Player player) {
        JSONArray dataArray = new JSONArray();
        if (player != null && player.achievement != null) {
            for (AchievementQuest aq : player.achievement.getAchievementList()) {
                JSONArray a = new JSONArray();
                a.add(aq.completed);
                a.add(aq.isRecieve);
                dataArray.add(a.toJSONString());
            }
        }
        return dataArray.toJSONString();
    }

    public static String serializeBadges(Player player) {
        if (player == null || player.dataTaskBadges == null) {
            return "[]";
        }
        return JSONValue.toJSONString(player.dataTaskBadges);
    }

    public static void loadMainTask(Player player, String jsonTask) {
        if (jsonTask == null || jsonTask.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonTask);
            if (dataArray != null && !dataArray.isEmpty()) {
                TaskMain taskMain = TaskRepository.gI().getTaskMainById(Byte.parseByte(String.valueOf(dataArray.get(0))), player.gender);
                if (taskMain != null) {
                    taskMain.index = Byte.parseByte(String.valueOf(dataArray.get(1)));
                    taskMain.subTasks.get(taskMain.index).count = Short.parseShort(String.valueOf(dataArray.get(2)));
                    if (dataArray.size() > 3) {
                        taskMain.lastTime = Long.parseLong(String.valueOf(dataArray.get(3)));
                    } else {
                        taskMain.lastTime = System.currentTimeMillis();
                    }
                    player.playerTask.taskMain = taskMain;
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerTaskDAO.class, e, "Lỗi nạp data_task player=" + player.name);
        }
    }

    public static void loadSideTask(Player player, String jsonSideTask) {
        if (jsonSideTask == null || jsonSideTask.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonSideTask);
            if (dataArray != null && dataArray.size() >= 6) {
                String format = "dd-MM-yyyy";
                long receivedTime = Long.parseLong(String.valueOf(dataArray.get(1)));
                Date date = new Date(receivedTime);
                if (TimeUtil.formatTime(date, format).equals(TimeUtil.formatTime(new Date(), format))) {
                    player.playerTask.sideTask.template = TaskRepository.gI().getSideTaskTemplateById(Integer.parseInt(String.valueOf(dataArray.get(0))));
                    player.playerTask.sideTask.count = Integer.parseInt(String.valueOf(dataArray.get(2)));
                    player.playerTask.sideTask.maxCount = Integer.parseInt(String.valueOf(dataArray.get(3)));
                    player.playerTask.sideTask.leftTask = Integer.parseInt(String.valueOf(dataArray.get(4)));
                    player.playerTask.sideTask.level = Integer.parseInt(String.valueOf(dataArray.get(5)));
                    player.playerTask.sideTask.receivedTime = receivedTime;
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerTaskDAO.class, e, "Lỗi nạp data_side_task player=" + player.name);
        }
    }

    public static void loadClanTask(Player player, String jsonClanTask) {
        if (jsonClanTask == null || jsonClanTask.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonClanTask);
            if (dataArray != null && dataArray.size() >= 6) {
                String format = "dd-MM-yyyy";
                long receivedTime = Long.parseLong(String.valueOf(dataArray.get(1)));
                Date date = new Date(receivedTime);
                if (TimeUtil.formatTime(date, format).equals(TimeUtil.formatTime(new Date(), format))) {
                    player.playerTask.clanTask.template = TaskRepository.gI().getClanTaskTemplateById(Integer.parseInt(String.valueOf(dataArray.get(0))));
                    player.playerTask.clanTask.count = Integer.parseInt(String.valueOf(dataArray.get(2)));
                    player.playerTask.clanTask.maxCount = Integer.parseInt(String.valueOf(dataArray.get(3)));
                    player.playerTask.clanTask.leftTask = Integer.parseInt(String.valueOf(dataArray.get(4)));
                    player.playerTask.clanTask.level = Integer.parseInt(String.valueOf(dataArray.get(5)));
                    player.playerTask.clanTask.receivedTime = receivedTime;
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerTaskDAO.class, e, "Lỗi nạp data_clan_task player=" + player.name);
        }
    }

    public static void loadAchievements(Player player, String jsonAchievement) {
        if (jsonAchievement == null || jsonAchievement.isEmpty() || TaskRepository.ACHIEVEMENT_TEMPLATE == null) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonAchievement);
            for (int i = 0; i < TaskRepository.ACHIEVEMENT_TEMPLATE.size(); i++) {
                AchievementQuest aq;
                if (dataArray != null && i < dataArray.size()) {
                    JSONArray data = (JSONArray) JSONValue.parse(dataArray.get(i).toString());
                    aq = new AchievementQuest(Long.parseLong(data.get(0).toString()), Boolean.parseBoolean(data.get(1).toString()));
                } else {
                    aq = new AchievementQuest(0, false);
                }
                player.achievement.add(aq);
            }
        } catch (Exception e) {
            Logger.logException(PlayerTaskDAO.class, e, "Lỗi nạp data_achievement player=" + player.name);
        }
    }

    public static void loadBadgesTask(Player player, String jsonBadgesTask) {
        if (jsonBadgesTask == null || jsonBadgesTask.isEmpty()) {
            TaskRepository.gI().createDefaultBadgesTasks(player.dataTaskBadges);
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonBadgesTask);
            if (dataArray != null) {
                for (int i = 0; i < dataArray.size(); i++) {
                    JSONObject obj = (JSONObject) dataArray.get(i);
                    BadgesTask data = new BadgesTask();
                    data.id = Integer.parseInt(obj.get("id").toString());
                    data.count = Integer.parseInt(obj.get("count").toString());
                    data.countMax = Integer.parseInt(obj.get("countMax").toString());
                    data.idBadgesReward = Integer.parseInt(obj.get("idBadgesReward").toString());
                    player.dataTaskBadges.add(data);
                }
            }
        } catch (Exception ex) {
            TaskRepository.gI().createDefaultBadgesTasks(player.dataTaskBadges);
        }
    }

    /**
     * Nạp toàn bộ dữ liệu Nhiệm vụ & Thành tựu từ ResultSet
     */
    public static void loadTasks(Player player, ResultSet rs) throws Exception {
        loadMainTask(player, rs.getString("data_task"));
        loadSideTask(player, rs.getString("data_side_task"));
        loadClanTask(player, rs.getString("data_clan_task"));
        loadAchievements(player, rs.getString("data_achievement"));
        loadBadgesTask(player, rs.getString("dataTaskBadges"));
    }

    public static void loadTasks(Player player, LocalResultSet rs) throws Exception {
        loadMainTask(player, rs.getString("data_task"));
        loadSideTask(player, rs.getString("data_side_task"));
        loadClanTask(player, rs.getString("data_clan_task"));
        loadAchievements(player, rs.getString("data_achievement"));
        loadBadgesTask(player, rs.getString("dataTaskBadges"));
    }
}
