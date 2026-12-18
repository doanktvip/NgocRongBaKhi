package nro.services;

import java.util.ArrayList;
import java.util.List;
import nro.models.boss.Boss;
import nro.models.mob.Mob;
import nro.models.player.Player;
import nro.models.task.SubTaskMain;
import nro.models.task.TaskMain;
import nro.models.task.TaskReward;
import nro.repositories.TaskRepository;
import nro.shared.event.InMemoryEventBus;
import nro.shared.event.TaskCompletedEvent;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;

/**
 * Engine xử lý nhiệm vụ chính tuyến theo dữ liệu DB mới:
 * task_main_template_new, task_sub_template_new, task_reward_new, planet_terms.
 *
 * Dùng trực tiếp từ TaskService.java để tránh hardcode ID nhiệm vụ.
 */
public final class MainTaskEngine {

    private MainTaskEngine() {
    }

    public static SubTaskMain getCurrentSubTask(Player player) {
        if (player == null || player.playerTask == null || player.playerTask.taskMain == null) {
            return null;
        }
        TaskMain task = player.playerTask.taskMain;
        if (task.subTasks == null || task.index < 0 || task.index >= task.subTasks.size()) {
            return null;
        }
        return task.subTasks.get(task.index);
    }

    /**
     * Trao toàn bộ phần thưởng cấu hình trong task_reward_new (POWER, POTENTIAL, GOLD, GEM, RUBY).
     */
    public static void grantTaskRewards(Player player, TaskMain task) {
        if (player == null || task == null || task.rewards == null || task.rewards.isEmpty()) {
            return;
        }
        boolean moneyChanged = false;
        for (TaskReward reward : task.rewards) {
            if (reward == null || reward.rewardType == null || reward.amount <= 0) {
                continue;
            }
            switch (reward.rewardType) {
                case "POWER" -> Service.gI().addSMTN(player, (byte) 0, reward.amount, false);
                case "POTENTIAL" -> Service.gI().addSMTN(player, (byte) 1, reward.amount, false);
                case "GOLD" -> {
                    player.inventory.gold = Math.min(
                            player.inventory.getLimitGold(),
                            player.inventory.gold + reward.amount
                    );
                    moneyChanged = true;
                }
                case "GEM" -> {
                    player.inventory.gem = (int) Math.min(
                            Integer.MAX_VALUE,
                            (long) player.inventory.gem + reward.amount
                    );
                    moneyChanged = true;
                }
                case "RUBY" -> {
                    player.inventory.ruby = (int) Math.min(
                            Integer.MAX_VALUE,
                            (long) player.inventory.ruby + reward.amount
                    );
                    moneyChanged = true;
                }
                default -> {
                }
            }
        }
        if (moneyChanged) {
            Service.gI().sendMoney(player);
        }
        String summary = TaskReward.formatSummary(task.rewards);
        if (!summary.isEmpty()) {
            Service.gI().sendThongBao(player, "Thưởng hoàn thành nhiệm vụ: " + summary);
        }
    }

    /**
     * Cộng tiến trình cho bước hiện tại; hỗ trợ tự động chuyển bước / chuyển task & trao thưởng.
     */
    public static boolean addProgress(Player player, int amount) {
        SubTaskMain sub = getCurrentSubTask(player);
        if (sub == null || amount <= 0) {
            return false;
        }
        if ("WAIT_UPDATE".equals(sub.objectiveType)) {
            return false;
        }
        int nextCount = Math.min(sub.maxCount, sub.count + amount);
        sub.count = (short) nextCount;

        if (sub.count >= sub.maxCount) {
            completeCurrentStep(player);
        } else {
            TaskService.gI().sendUpdateCountSubTask(player);
        }
        return true;
    }

    /**
     * Hoàn tất bước hiện tại; nếu là bước cuối cùng thì trao thưởng từ task_reward_new
     * và chuyển sang nhiệm vụ kế tiếp đang bật trong TaskRepository.TASKS.
     */
    public static void completeCurrentStep(Player player) {
        if (player == null || player.playerTask == null || player.playerTask.taskMain == null) {
            return;
        }
        TaskMain task = player.playerTask.taskMain;
        if (task.subTasks == null || task.subTasks.isEmpty()) {
            return;
        }

        int oldTaskId = task.id;
        int oldTaskIndex = task.index;
        SubTaskMain completedSub = getCurrentSubTask(player);
        if (completedSub != null && completedSub.notify != null && !completedSub.notify.isEmpty()) {
            Service.gI().sendThongBao(player, completedSub.notify);
        }

        task.index++;
        if (task.index < task.subTasks.size()) {
            task.subTasks.get(task.index).count = 0;
            TaskService.gI().sendTaskMain(player);
            // Tự động qua ngay nếu bước tiếp theo là REACH_POWER và người chơi đã đủ sức mạnh
            onPowerChanged(player);
            return;
        }

        // Hoàn thành toàn bộ nhiệm vụ hiện tại -> trao thưởng từ task_reward_new
        grantTaskRewards(player, task);

        TaskMain nextTask = findNextActiveTask(task.id, player.gender);
        if (nextTask != null) {
            nextTask.lastTime = System.currentTimeMillis();
            player.playerTask.taskMain = nextTask;
            TaskService.gI().sendTaskMain(player);
            if (!nextTask.subTasks.isEmpty()) {
                Service.gI().sendThongBao(player, "Nhiệm vụ tiếp theo của bạn là " + nextTask.subTasks.get(0).name);
            }
            InMemoryEventBus.gI().publishAsync(new TaskCompletedEvent(
                    player.id,
                    oldTaskId,
                    oldTaskIndex,
                    System.currentTimeMillis()));
            // Tự động qua ngay nếu nhiệm vụ mới yêu cầu REACH_POWER và người chơi đã vượt mốc
            onPowerChanged(player);
        } else {
            task.index = Math.max(0, task.subTasks.size() - 1);
            Service.gI().sendThongBao(player, "Bạn đã hoàn thành toàn bộ nhiệm vụ hiện tại!");
            TaskService.gI().sendUpdateCountSubTask(player);
        }
    }

    private static TaskMain findNextActiveTask(int currentTaskId, byte gender) {
        int nextId = Integer.MAX_VALUE;
        for (TaskMain tm : TaskRepository.TASKS) {
            if (tm.isActive && tm.id > currentTaskId && tm.id < nextId) {
                nextId = tm.id;
            }
        }
        if (nextId == Integer.MAX_VALUE) {
            return null;
        }
        return TaskRepository.gI().getTaskMainById(nextId, gender);
    }

    // ==================== EVENT HANDLERS ====================

    public static boolean onKillMob(Player player, Mob mob) {
        if (player == null || mob == null) {
            return false;
        }
        SubTaskMain sub = getCurrentSubTask(player);
        if (sub == null || !"KILL_MOB".equals(sub.objectiveType)) {
            return false;
        }
        if (!matchesIntOrArray(sub.parseByPlanet(), "mob_id", player.gender, mob.tempId)) {
            return false;
        }
        if (sub.mapId >= 0 && (player.zone == null || player.zone.map == null || player.zone.map.mapId != sub.mapId)) {
            return false;
        }
        return applyWithClanShare(player, sub, 1);
    }

    public static boolean onKillBoss(Player player, Boss boss) {
        if (player == null || boss == null) {
            return false;
        }
        SubTaskMain sub = getCurrentSubTask(player);
        if (sub == null || !"KILL_BOSS".equals(sub.objectiveType)) {
            return false;
        }
        if (!matchesIntOrArray(sub.parseByPlanet(), "boss_id", player.gender, (int) boss.id)) {
            return false;
        }
        return addProgress(player, 1);
    }

    public static boolean onEnterMap(Player player, int mapId) {
        SubTaskMain sub = getCurrentSubTask(player);
        if (sub == null || !"ENTER_MAP".equals(sub.objectiveType)) {
            return false;
        }
        if (sub.mapId >= 0 && sub.mapId != mapId) {
            return false;
        }
        return addProgress(player, 1);
    }

    public static boolean onTalkNpc(Player player, int npcId) {
        SubTaskMain sub = getCurrentSubTask(player);
        if (sub == null || !"TALK_NPC".equals(sub.objectiveType)) {
            return false;
        }
        if (sub.npcId >= 0 && sub.npcId != npcId) {
            return false;
        }
        return addProgress(player, 1);
    }

    public static boolean onPowerChanged(Player player) {
        if (player == null || player.nPoint == null) {
            return false;
        }
        SubTaskMain sub = getCurrentSubTask(player);
        if (sub == null || !"REACH_POWER".equals(sub.objectiveType)) {
            return false;
        }
        long required = sub.resolveLongParam("power", 0L);
        if (required <= 0 || player.nPoint.power < required) {
            return false;
        }
        return addProgress(player, 1);
    }

    public static boolean onCollectItem(Player player, int itemId, int quantity) {
        SubTaskMain sub = getCurrentSubTask(player);
        if (sub == null || !"COLLECT_ITEM".equals(sub.objectiveType)) {
            return false;
        }
        if (!matchesIntOrArray(sub.parseByPlanet(), "item_id", player.gender, itemId)) {
            return false;
        }
        if (sub.mapId >= 0 && (player.zone == null || player.zone.map == null || player.zone.map.mapId != sub.mapId)) {
            return false;
        }
        return addProgress(player, Math.max(1, quantity));
    }

    public static double getCollectItemDropRate(Player player, int itemId) {
        SubTaskMain sub = getCurrentSubTask(player);
        if (sub == null || !"COLLECT_ITEM".equals(sub.objectiveType)) {
            return -1.0;
        }
        if (!matchesIntOrArray(sub.parseByPlanet(), "item_id", player.gender, itemId)) {
            return -1.0;
        }
        return sub.resolveDoubleParam("drop_rate", -1.0);
    }

    public static boolean onClearDungeon(Player player, String dungeonCode, boolean won) {
        if (player == null || dungeonCode == null) {
            return false;
        }
        SubTaskMain sub = getCurrentSubTask(player);
        if (sub == null || !"CLEAR_DUNGEON".equals(sub.objectiveType)) {
            return false;
        }
        JSONObject obj = sub.parseByPlanet();
        if (obj == null) {
            return false;
        }
        Object dVal = obj.get("dungeon");
        if (dVal == null || !dungeonCode.equalsIgnoreCase(dVal.toString())) {
            return false;
        }
        Object reqWin = obj.get("require_win");
        if (reqWin instanceof Boolean b && b && !won) {
            return false;
        }
        return applyWithClanShare(player, sub, 1);
    }

    public static boolean onSimpleObjective(Player player, String objectiveType, int count) {
        SubTaskMain sub = getCurrentSubTask(player);
        if (sub == null || !objectiveType.equals(sub.objectiveType)) {
            return false;
        }
        return addProgress(player, Math.max(1, count));
    }

    // ==================== HELPERS ====================

    private static boolean applyWithClanShare(Player actor, SubTaskMain actorSub, int amount) {
        if (!actorSub.isClanShare() || actor.clan == null || actor.zone == null) {
            return addProgress(actor, amount);
        }
        int taskId = actor.playerTask.taskMain.id;
        int step = actorSub.step;
        List<Player> snapshot;
        synchronized (actor.zone.players) {
            snapshot = new ArrayList<>(actor.zone.players);
        }
        boolean any = false;
        for (Player member : snapshot) {
            if (member == null || member.isDie() || member.clan == null) {
                continue;
            }
            if (member.clan.id != actor.clan.id) {
                continue;
            }
            SubTaskMain mSub = getCurrentSubTask(member);
            if (mSub == null || member.playerTask.taskMain.id != taskId || mSub.step != step) {
                continue;
            }
            if (addProgress(member, amount)) {
                any = true;
            }
        }
        return any;
    }

    private static boolean matchesIntOrArray(JSONObject obj, String key, byte gender, int targetId) {
        if (obj == null) {
            return false;
        }
        Object raw = obj.get(key);
        if (raw == null) {
            return false;
        }
        if (raw instanceof Number n) {
            return n.intValue() == targetId;
        }
        if (raw instanceof JSONArray arr) {
            for (Object item : arr) {
                if (item instanceof Number n && n.intValue() == targetId) {
                    return true;
                }
            }
            return false;
        }
        if (raw instanceof JSONObject perPlanet) {
            Object planetVal = perPlanet.get(String.valueOf(gender));
            if (planetVal instanceof Number pn) {
                return pn.intValue() == targetId;
            }
            if (planetVal instanceof JSONArray arr) {
                for (Object item : arr) {
                    if (item instanceof Number n && n.intValue() == targetId) {
                        return true;
                    }
                }
            }
        }
        return false;
    }
}