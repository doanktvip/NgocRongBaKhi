package nro.services;

import nro.consts.ConstAchievement;
import nro.consts.ConstMob;
import nro.consts.ConstNpc;
import nro.consts.ConstTask;
import nro.consts.ConstTaskBadges;
import nro.models.boss.Boss;
import nro.models.item.Item;
import nro.models.map.ItemMap;
import nro.models.map.Zone;
import nro.models.mob.Mob;
import nro.models.npc.Npc;
import nro.models.player.Inventory;
import nro.models.player.Player;
import nro.models.task.ClanTaskTemplate;
import nro.models.task.SideTaskTemplate;
import nro.models.task.TaskMain;
import nro.network.Message;
import nro.protocol.presenter.ProgressionPresenter;
import nro.repositories.TaskRepository;
import nro.utils.Logger;
import nro.consts.ConstOption;
import nro.models.clan.ClanMember;
import nro.server.Client;
import nro.server.Manager;
import nro.utils.Util;

/**
 * Điều phối nhiệm vụ chính (qua MainTaskEngine theo CSDL mới),
 * nhiệm vụ phụ Bò Mộng (SideTask) và nhiệm vụ bang hội (ClanTask).
 */
public class TaskService {

    private boolean canNhanCayThong = true;

    private TaskService() {
    }

    private static final class Holder {
        private static final TaskService INSTANCE = new TaskService();
    }

    public static TaskService gI() {
        return Holder.INSTANCE;
    }

    // ======================== MAIN TASK (DB MỚI) ========================

    public TaskMain getTaskMainById(Player player, int id) {
        if (player == null) {
            return null;
        }
        TaskMain tm = TaskRepository.gI().getTaskMainById(id, player.gender);
        return tm != null ? tm : player.playerTask.taskMain;
    }

    public void sendTaskMain(Player player) {
        ProgressionPresenter.sendTaskMain(player);
    }

    public void sendNextTaskMain(Player player) {
        MainTaskEngine.completeCurrentStep(player);
    }

    public void sendUpdateCountSubTask(Player player) {
        ProgressionPresenter.sendUpdateCountSubTask(player);
    }

    public void sendNextSubTask(Player player) {
        if (player.playerTask != null && player.playerTask.taskMain != null) {
            player.playerTask.taskMain.lastTime = System.currentTimeMillis();
        }
        Message msg = null;
        try {
            msg = new Message(41);
            player.sendMessage(msg);
        } catch (Exception ignored) {
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendInfoCurrentTask(Player player) {
        if (player == null || player.playerTask == null || player.playerTask.taskMain == null) {
            return;
        }
        TaskMain task = player.playerTask.taskMain;
        if (task.subTasks == null || task.index < 0 || task.index >= task.subTasks.size()) {
            return;
        }
        Service.gI().sendThongBao(player, "Nhiệm vụ hiện tại của bạn là "
                + task.subTasks.get(task.index).name);
    }

    public boolean checkDoneTaskTalkNpc(Player player, Npc npc) {
        if (player == null || npc == null || player.isBoss || player.isBot || player.isPet) {
            return false;
        }
        return MainTaskEngine.onTalkNpc(player, npc.tempId);
    }

    public void checkDoneTaskJoinClan(Player player) {
        if (player != null && !player.isBoss && !player.isBot && !player.isPet) {
            MainTaskEngine.onSimpleObjective(player, "JOIN_CLAN", 1);
        }
    }

    public void checkDoneTaskGetItemBox(Player player) {
        if (player != null && !player.isBoss && !player.isBot && !player.isPet) {
            MainTaskEngine.onSimpleObjective(player, "OPEN_BOX", 1);
        }
    }

    public void checkDoneTaskPower(Player player, long power) {
        if (player != null && !player.isBoss && !player.isBot && !player.isPet) {
            MainTaskEngine.onPowerChanged(player);
        }
    }

    public void checkDoneTaskUseTiemNang(Player player) {
        if (player != null && !player.isBoss && !player.isBot && !player.isPet) {
            MainTaskEngine.onSimpleObjective(player, "USE_POTENTIAL", 1);
        }
    }

    public void checkDoneTaskUseItem(Player player, Item item) {
        if (player != null && player.isPl() && item != null && item.isNotNullItem()) {
            MainTaskEngine.onSimpleObjective(player, "USE_ITEM", 1);
        }
    }

    public void checkDoneTaskGoToMap(Player player, Zone zoneJoin) {
        if (player != null && player.isPl() && zoneJoin != null && zoneJoin.map != null) {
            if (MainTaskEngine.onEnterMap(player, zoneJoin.map.mapId)) {
                return;
            }
            MainTaskEngine.onPowerChanged(player);
        }
    }

    public void checkDoneTaskPickItem(Player player, ItemMap item) {
        if (player == null || player.isBoss || player.isBot || player.isPet || item == null || item.itemTemplate == null) {
            return;
        }
        if (item.itemTemplate.id == 77) {
            AchievementService.gI().checkDoneTask(player, ConstAchievement.TRUM_NHAT_NGOC);
        }
        if (MainTaskEngine.onCollectItem(player, item.itemTemplate.id, Math.max(1, item.quantity))) {
            Service.gI().sendFlagBag(player);
        }
    }

    public void checkDoneTaskFind7Stars(Player player) {
        if (player != null && !player.isBoss && !player.isBot && !player.isPet) {
            MainTaskEngine.onCollectItem(player, 14, 1);
        }
    }

    public void checkDoneTaskNangCS(Player player) {
        if (player != null && !player.isBoss && !player.isBot && !player.isPet) {
            MainTaskEngine.onSimpleObjective(player, "REACH_DAMAGE", 1);
        }
    }

    public void checkDoneTaskConfirmMenuNpc(Player player, Npc npc, byte select) {
        if (player == null || npc == null || player.isBoss || player.isBot || player.isPet) {
            return;
        }
        if (npc.tempId == ConstNpc.DAU_THAN
                && (player.idMark.getIndexMenu() == ConstNpc.MAGIC_TREE_NON_UPGRADE_LEFT_PEA
                        || player.idMark.getIndexMenu() == ConstNpc.MAGIC_TREE_NON_UPGRADE_FULL_PEA)
                && select == 0) {
            MainTaskEngine.onSimpleObjective(player, "HARVEST_BEAN", 1);
            return;
        }
        MainTaskEngine.onTalkNpc(player, npc.tempId);
    }

    public void checkDoneTaskKillBoss(Player player, Boss boss) {
        if (player != null && !player.isBot && !player.isBoss && !player.isPet && boss != null) {
            AchievementService.gI().checkDoneTask(player, ConstAchievement.TRUM_KET_LIEU_BOSS);
            MainTaskEngine.onKillBoss(player, boss);
        }
    }

    public void checkDoneTaskKillMob(Player player, Mob mob) {
        if (player != null && !player.isBoss && !player.isBot && !player.isPet && mob != null) {
            MainTaskEngine.onKillMob(player, mob);
        }
    }

    public int getIdTask(Player player) {
        if (player == null || (player.isPet && !player.isBot) || player.isBoss
                || player.playerTask == null || player.playerTask.taskMain == null) {
            return -1;
        }
        return ConstTask.taskKey(player.playerTask.taskMain.id, player.playerTask.taskMain.index);
    }

        //========================SIDE TASK========================
    public SideTaskTemplate getSideTaskTemplateById(int id) {
        return TaskRepository.gI().getSideTaskTemplateById(id);
    }

    public void changeSideTask(Player player, byte level) {
        player.playerTask.sideTask.renew();
        if (player.playerTask.sideTask.leftTask > 0) {
            player.playerTask.sideTask.reset();
            SideTaskTemplate temp = Manager.SIDE_TASKS_TEMPLATE.get(Util.nextInt(0, Manager.SIDE_TASKS_TEMPLATE.size() - 1));
            player.playerTask.sideTask.template = temp;
            player.playerTask.sideTask.maxCount = Util.nextInt(temp.count[level][0], temp.count[level][1]);
            player.playerTask.sideTask.leftTask--;
            player.playerTask.sideTask.level = level;
            player.playerTask.sideTask.receivedTime = System.currentTimeMillis();
            Service.gI().sendThongBao(player, "Bạn nhận được nhiệm vụ: " + player.playerTask.sideTask.getName());
        } else {
            Service.gI().sendThongBao(player,
                    "Bạn đã nhận hết nhiệm vụ hôm nay. Hãy chờ tới ngày mai rồi nhận tiếp");
        }
    }

    public void removeSideTask(Player player) {
        Service.gI().sendThongBao(player, "Bạn vừa hủy bỏ nhiệm vụ " + player.playerTask.sideTask.getName());
        player.playerTask.sideTask.reset();
    }

    public void paySideTask(Player player) {
        if (player.playerTask.sideTask.template != null) {
            if (player.playerTask.sideTask.isDone()) {
                int goldReward = 0;
                int ngocBi = 708;
                int cayThong = -1;
                switch (player.playerTask.sideTask.level) {
                    case ConstTask.EASY:
                        BadgesTaskService.updateCountBagesTask(player, ConstTaskBadges.NONG_DAN_CHAM_CHI, 1);
                        goldReward = ConstTask.GOLD_EASY;
                        ngocBi = 708;
                        break;
                    case ConstTask.NORMAL:
                        BadgesTaskService.updateCountBagesTask(player, ConstTaskBadges.NONG_DAN_CHAM_CHI, 1);
                        goldReward = ConstTask.GOLD_NORMAL;
                        ngocBi = 707;
                        break;
                    case ConstTask.HARD:
                        BadgesTaskService.updateCountBagesTask(player, ConstTaskBadges.NONG_DAN_CHAM_CHI, 1);
                        goldReward = ConstTask.GOLD_HARD;
                        ngocBi = 706;
                        break;
                    case ConstTask.VERY_HARD:
                        BadgesTaskService.updateCountBagesTask(player, ConstTaskBadges.NONG_DAN_CHAM_CHI, 1);
                        goldReward = ConstTask.GOLD_VERY_HARD;
                        ngocBi = 705;
                        break;
                    case ConstTask.HELL:
                        BadgesTaskService.updateCountBagesTask(player, ConstTaskBadges.NONG_DAN_CHAM_CHI, 1);
                        goldReward = ConstTask.GOLD_HELL;
                        ngocBi = 704;
                        if (player.playerTask.sideTask.leftTask < 15) {
                            cayThong = 822;
                        }
                        break;
                }

                if (InventoryService.gI().getCountEmptyBag(player) > 1) {
                    if (cayThong != -1 && canNhanCayThong) {
                        canNhanCayThong = false;
                        Item cT = ItemService.gI().createNewItem((short) cayThong);
                        if (Util.isTrue(1, 2)) {
                            cT.itemOptions.add(new Item.ItemOption(Util.nextInt(11, 13), 100));
                        }
                        cT.itemOptions.add(new Item.ItemOption(24, 0));
                        cT.itemOptions.add(new Item.ItemOption(110, Util.nextInt(118, 126)));
                        cT.itemOptions.add(new Item.ItemOption(110, Util.nextInt(110, 113)));
                        cT.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, 30));
                        BadgesTaskService.updateCountBagesTask(player, ConstTaskBadges.NONG_DAN_CHAM_CHI, 1);
                        InventoryService.gI().addItemBag(player, cT);
                        Service.gI().sendThongBao(player, "Bạn nhận được " + cT.template.name);
                    } else {
                        Item bi = ItemService.gI().createNewItem((short) ngocBi);
                        bi.itemOptions.add(new Item.ItemOption(ConstOption.HSD_NGAY, 30));
                        InventoryService.gI().addItemBag(player, bi);
                        BadgesTaskService.updateCountBagesTask(player, ConstTaskBadges.NONG_DAN_CHAM_CHI, 1);
                        Service.gI().sendThongBao(player, "Bạn nhận được " + bi.template.name);
                    }
                    InventoryService.gI().sendItemBags(player);
                    player.inventory.addGold(goldReward);
                    BadgesTaskService.updateCountBagesTask(player, ConstTaskBadges.NONG_DAN_CHAM_CHI, 1);
                    Service.gI().sendMoney(player);
                    Service.gI().sendThongBao(player, "Bạn nhận được "
                            + Util.numberToMoney(goldReward) + " vàng");
                    player.playerTask.sideTask.reset();
                } else {
                    Service.gI().sendThongBao(player, "Hành trang không đủ chỗ trống.");
                }
            } else {
                Service.gI().sendThongBao(player, "Bạn chưa hoàn thành nhiệm vụ");
            }
        }
    }

    public void checkDoneSideTaskKillMob(Player player, Mob mob) {
        if (player.playerTask != null && player.playerTask.sideTask.template != null) {
            if ((player.playerTask.sideTask.template.id == 0 && mob.tempId == ConstMob.KHUNG_LONG)
                    || (player.playerTask.sideTask.template.id == 1 && mob.tempId == ConstMob.LON_LOI)
                    || (player.playerTask.sideTask.template.id == 2 && mob.tempId == ConstMob.QUY_DAT)
                    || (player.playerTask.sideTask.template.id == 3 && mob.tempId == ConstMob.KHUNG_LONG_ME)
                    || (player.playerTask.sideTask.template.id == 4 && mob.tempId == ConstMob.LON_LOI_ME)
                    || (player.playerTask.sideTask.template.id == 5 && mob.tempId == ConstMob.QUY_DAT_ME)
                    || (player.playerTask.sideTask.template.id == 6 && mob.tempId == ConstMob.THAN_LAN_BAY)
                    || (player.playerTask.sideTask.template.id == 7 && mob.tempId == ConstMob.PHI_LONG)
                    || (player.playerTask.sideTask.template.id == 8 && mob.tempId == ConstMob.QUY_BAY)
                    || (player.playerTask.sideTask.template.id == 9 && mob.tempId == ConstMob.THAN_LAN_ME)
                    || (player.playerTask.sideTask.template.id == 10 && mob.tempId == ConstMob.PHI_LONG_ME)
                    || (player.playerTask.sideTask.template.id == 11 && mob.tempId == ConstMob.QUY_BAY_ME)
                    || (player.playerTask.sideTask.template.id == 12 && mob.tempId == ConstMob.HEO_RUNG)
                    || (player.playerTask.sideTask.template.id == 13 && mob.tempId == ConstMob.HEO_DA_XANH)
                    || (player.playerTask.sideTask.template.id == 14 && mob.tempId == ConstMob.HEO_XAYDA)
                    || (player.playerTask.sideTask.template.id == 15 && mob.tempId == ConstMob.OC_MUON_HON)
                    || (player.playerTask.sideTask.template.id == 16 && mob.tempId == ConstMob.OC_SEN)
                    || (player.playerTask.sideTask.template.id == 17 && mob.tempId == ConstMob.HEO_XAYDA_ME)
                    || (player.playerTask.sideTask.template.id == 18 && mob.tempId == ConstMob.KHONG_TAC)
                    || (player.playerTask.sideTask.template.id == 19 && mob.tempId == ConstMob.QUY_DAU_TO)
                    || (player.playerTask.sideTask.template.id == 20 && mob.tempId == ConstMob.QUY_DIA_NGUC)
                    || (player.playerTask.sideTask.template.id == 21 && mob.tempId == ConstMob.HEO_RUNG_ME)
                    || (player.playerTask.sideTask.template.id == 22 && mob.tempId == ConstMob.HEO_XANH_ME)
                    || (player.playerTask.sideTask.template.id == 23 && mob.tempId == ConstMob.ALIEN)
                    || (player.playerTask.sideTask.template.id == 24 && mob.tempId == ConstMob.TAMBOURINE)
                    || (player.playerTask.sideTask.template.id == 25 && mob.tempId == ConstMob.DRUM)
                    || (player.playerTask.sideTask.template.id == 26 && mob.tempId == ConstMob.AKKUMAN)
                    || (player.playerTask.sideTask.template.id == 27 && mob.tempId == ConstMob.NAPPA)
                    || (player.playerTask.sideTask.template.id == 28 && mob.tempId == ConstMob.SOLDIER)
                    || (player.playerTask.sideTask.template.id == 29 && mob.tempId == ConstMob.APPULE)
                    || (player.playerTask.sideTask.template.id == 30 && mob.tempId == ConstMob.RASPBERRY)
                    || (player.playerTask.sideTask.template.id == 31 && mob.tempId == ConstMob.THAN_LAN_XANH)
                    || (player.playerTask.sideTask.template.id == 32 && mob.tempId == ConstMob.QUY_DAU_NHON)
                    || (player.playerTask.sideTask.template.id == 33 && mob.tempId == ConstMob.QUY_DAU_VANG)
                    || (player.playerTask.sideTask.template.id == 34 && mob.tempId == ConstMob.QUY_DA_TIM)
                    || (player.playerTask.sideTask.template.id == 35 && mob.tempId == ConstMob.QUY_GIA)
                    || (player.playerTask.sideTask.template.id == 36 && mob.tempId == ConstMob.CA_SAU)
                    || (player.playerTask.sideTask.template.id == 37 && mob.tempId == ConstMob.DOI_DA_XANH)
                    || (player.playerTask.sideTask.template.id == 38 && mob.tempId == ConstMob.QUY_CHIM)
                    || (player.playerTask.sideTask.template.id == 39 && mob.tempId == ConstMob.LINH_DAU_TROC)
                    || (player.playerTask.sideTask.template.id == 40 && mob.tempId == ConstMob.LINH_TAI_DAI)
                    || (player.playerTask.sideTask.template.id == 41 && mob.tempId == ConstMob.LINH_VU_TRU)
                    || (player.playerTask.sideTask.template.id == 42 && mob.tempId == ConstMob.KHI_LONG_DEN)
                    || (player.playerTask.sideTask.template.id == 43 && mob.tempId == ConstMob.KHI_GIAP_SAT)
                    || (player.playerTask.sideTask.template.id == 44 && mob.tempId == ConstMob.KHI_LONG_DO)
                    || (player.playerTask.sideTask.template.id == 45 && mob.tempId == ConstMob.KHI_LONG_VANG)
                    || (player.playerTask.sideTask.template.id == 46 && mob.tempId == ConstMob.XEN_CON_CAP_1)
                    || (player.playerTask.sideTask.template.id == 47 && mob.tempId == ConstMob.XEN_CON_CAP_2)
                    || (player.playerTask.sideTask.template.id == 48 && mob.tempId == ConstMob.XEN_CON_CAP_3)
                    || (player.playerTask.sideTask.template.id == 49 && mob.tempId == ConstMob.XEN_CON_CAP_4)
                    || (player.playerTask.sideTask.template.id == 50 && mob.tempId == ConstMob.XEN_CON_CAP_5)
                    || (player.playerTask.sideTask.template.id == 51 && mob.tempId == ConstMob.XEN_CON_CAP_6)
                    || (player.playerTask.sideTask.template.id == 52 && mob.tempId == ConstMob.XEN_CON_CAP_7)
                    || (player.playerTask.sideTask.template.id == 53 && mob.tempId == ConstMob.XEN_CON_CAP_8)
                    || (player.playerTask.sideTask.template.id == 54 && mob.tempId == ConstMob.TAI_TIM)
                    || (player.playerTask.sideTask.template.id == 55 && mob.tempId == ConstMob.ABO)
                    || (player.playerTask.sideTask.template.id == 56 && mob.tempId == ConstMob.KADO)
                    || (player.playerTask.sideTask.template.id == 57 && mob.tempId == ConstMob.DA_XANH)) {
                player.playerTask.sideTask.count++;
                notifyProcessSideTask(player);
            }
        }
    }

    public void checkDoneSideTaskPickItem(Player player, ItemMap item) {
        if (player.playerTask != null && player.playerTask.sideTask != null && player.playerTask.sideTask.template != null) {
            if ((player.playerTask.sideTask.template.id == 58 && item.itemTemplate.type == 9)) {
                player.playerTask.sideTask.count += item.quantity;
                notifyProcessSideTask(player);
            }
        }
    }

    private void notifyProcessSideTask(Player player) {
        int percentDone = player.playerTask.sideTask.getPercentProcess();
        boolean notify = false;
        if (percentDone != 100) {
            if (!player.playerTask.sideTask.notify90 && percentDone >= 90) {
                player.playerTask.sideTask.notify90 = true;
                notify = true;
            } else if (!player.playerTask.sideTask.notify80 && percentDone >= 80) {
                player.playerTask.sideTask.notify80 = true;
                notify = true;
            } else if (!player.playerTask.sideTask.notify70 && percentDone >= 70) {
                player.playerTask.sideTask.notify70 = true;
                notify = true;
            } else if (!player.playerTask.sideTask.notify60 && percentDone >= 60) {
                player.playerTask.sideTask.notify60 = true;
                notify = true;
            } else if (!player.playerTask.sideTask.notify50 && percentDone >= 50) {
                player.playerTask.sideTask.notify50 = true;
                notify = true;
            } else if (!player.playerTask.sideTask.notify40 && percentDone >= 40) {
                player.playerTask.sideTask.notify40 = true;
                notify = true;
            } else if (!player.playerTask.sideTask.notify30 && percentDone >= 30) {
                player.playerTask.sideTask.notify30 = true;
                notify = true;
            } else if (!player.playerTask.sideTask.notify20 && percentDone >= 20) {
                player.playerTask.sideTask.notify20 = true;
                notify = true;
            } else if (!player.playerTask.sideTask.notify10 && percentDone >= 10) {
                player.playerTask.sideTask.notify10 = true;
                notify = true;
            } else if (!player.playerTask.sideTask.notify0 && percentDone >= 0) {
                player.playerTask.sideTask.notify0 = true;
                notify = true;
            }
            if (notify) {
                Service.gI().sendThongBao(player, "Nhiệm vụ: "
                        + player.playerTask.sideTask.getName() + " đã hoàn thành: "
                        + player.playerTask.sideTask.count + "/" + player.playerTask.sideTask.maxCount + " ("
                        + percentDone + "%)");
            }
        } else {
            Service.gI().sendThongBao(player, "Chúc mừng bạn đã hoàn thành nhiệm vụ, "
                    + "bây giờ hãy quay về Bò Mộng trả nhiệm vụ.");
        }
    }

    //========================CLAN TASK========================
    public ClanTaskTemplate getClanTaskTemplateById(int id) {
        return TaskRepository.gI().getClanTaskTemplateById(id);
    }

    public void changeClanTask(Npc npc, Player player, byte level) {
        player.playerTask.clanTask.renew();
        if (player.playerTask.clanTask.leftTask > 0) {
            player.playerTask.clanTask.reset();
            ClanTaskTemplate temp = Manager.CLAN_TASKS_TEMPLATE.get(Util.nextInt(0, Manager.CLAN_TASKS_TEMPLATE.size() - 1));
            player.playerTask.clanTask.template = temp;
            player.playerTask.clanTask.maxCount = Util.nextInt(temp.count[level][0], temp.count[level][1]);
            player.playerTask.clanTask.level = level;
            player.playerTask.clanTask.receivedTime = System.currentTimeMillis();
            npc.createOtherMenu(player, ConstNpc.MENU_CLAN_TASK, "Nhiệm vụ hiện tại: " + player.playerTask.clanTask.getName() + ". Đã hạ được " + player.playerTask.clanTask.count, "OK", "Hủy bỏ\nNhiệm vụ\nnày");
        } else {
            npc.createOtherMenu(player, ConstNpc.MENU_CLAN_TASK, "Đã hết nhiệm vụ cho hôm nay, hãy chờ đến ngày mai", "OK", "Từ chối");
        }
    }

    public void removeClanTask(Player player) {
        Service.gI().sendThongBao(player, "Đã hủy nhiệm vụ bang.");
        player.playerTask.clanTask.leftTask--;
        player.playerTask.clanTask.reset();
    }

    public void payClanTask(Player player) {
        if (player.playerTask.clanTask.template != null) {
            if (player.playerTask.clanTask.isDone()) {
                int capsuleClan = (player.playerTask.clanTask.level + 1) * 10;
                player.playerTask.clanTask.leftTask--;
                player.playerTask.clanTask.reset();
                Service.gI().sendThongBao(player, "Bạn vừa nhận được "
                        + Util.numberToMoney(capsuleClan) + " capsule bang.");
                if (player.clan != null) {
                    player.clan.capsuleClan += capsuleClan;
                    for (ClanMember cm : player.clan.getMembers()) {
                        if (cm.id == player.id) {
                            cm.memberPoint += capsuleClan;
                            cm.clanPoint += capsuleClan;
                            break;
                        }
                    }
                    for (ClanMember cm : player.clan.getMembers()) {
                        Player pl = Client.gI().getPlayer(cm.id);
                        if (pl != null) {
                            ClanService.gI().sendMyClan(player);
                        }
                    }
                }
            } else {
                Service.gI().sendThongBao(player, "Bạn chưa hoàn thành nhiệm vụ");
            }
        }
    }

    public void checkDoneClanTaskKillMob(Player player, Mob mob) {
        if (player.playerTask != null && player.playerTask.clanTask.template != null) {
            if ((player.playerTask.clanTask.template.id == 0 && mob.tempId == ConstMob.KHUNG_LONG)
                    || (player.playerTask.clanTask.template.id == 1 && mob.tempId == ConstMob.LON_LOI)
                    || (player.playerTask.clanTask.template.id == 2 && mob.tempId == ConstMob.QUY_DAT)
                    || (player.playerTask.clanTask.template.id == 3 && mob.tempId == ConstMob.KHUNG_LONG_ME)
                    || (player.playerTask.clanTask.template.id == 4 && mob.tempId == ConstMob.LON_LOI_ME)
                    || (player.playerTask.clanTask.template.id == 5 && mob.tempId == ConstMob.QUY_DAT_ME)
                    || (player.playerTask.clanTask.template.id == 6 && mob.tempId == ConstMob.THAN_LAN_BAY)
                    || (player.playerTask.clanTask.template.id == 7 && mob.tempId == ConstMob.PHI_LONG)
                    || (player.playerTask.clanTask.template.id == 8 && mob.tempId == ConstMob.QUY_BAY)
                    || (player.playerTask.clanTask.template.id == 9 && mob.tempId == ConstMob.THAN_LAN_ME)
                    || (player.playerTask.clanTask.template.id == 10 && mob.tempId == ConstMob.PHI_LONG_ME)
                    || (player.playerTask.clanTask.template.id == 11 && mob.tempId == ConstMob.QUY_BAY_ME)
                    || (player.playerTask.clanTask.template.id == 12 && mob.tempId == ConstMob.HEO_RUNG)
                    || (player.playerTask.clanTask.template.id == 13 && mob.tempId == ConstMob.HEO_DA_XANH)
                    || (player.playerTask.clanTask.template.id == 14 && mob.tempId == ConstMob.HEO_XAYDA)
                    || (player.playerTask.clanTask.template.id == 15 && mob.tempId == ConstMob.OC_MUON_HON)
                    || (player.playerTask.clanTask.template.id == 16 && mob.tempId == ConstMob.OC_SEN)
                    || (player.playerTask.clanTask.template.id == 17 && mob.tempId == ConstMob.HEO_XAYDA_ME)
                    || (player.playerTask.clanTask.template.id == 18 && mob.tempId == ConstMob.KHONG_TAC)
                    || (player.playerTask.clanTask.template.id == 19 && mob.tempId == ConstMob.QUY_DAU_TO)
                    || (player.playerTask.clanTask.template.id == 20 && mob.tempId == ConstMob.QUY_DIA_NGUC)
                    || (player.playerTask.clanTask.template.id == 21 && mob.tempId == ConstMob.HEO_RUNG_ME)
                    || (player.playerTask.clanTask.template.id == 22 && mob.tempId == ConstMob.HEO_XANH_ME)
                    || (player.playerTask.clanTask.template.id == 23 && mob.tempId == ConstMob.ALIEN)
                    || (player.playerTask.clanTask.template.id == 24 && mob.tempId == ConstMob.TAMBOURINE)
                    || (player.playerTask.clanTask.template.id == 25 && mob.tempId == ConstMob.DRUM)
                    || (player.playerTask.clanTask.template.id == 26 && mob.tempId == ConstMob.AKKUMAN)
                    || (player.playerTask.clanTask.template.id == 27 && mob.tempId == ConstMob.NAPPA)
                    || (player.playerTask.clanTask.template.id == 28 && mob.tempId == ConstMob.SOLDIER)
                    || (player.playerTask.clanTask.template.id == 29 && mob.tempId == ConstMob.APPULE)
                    || (player.playerTask.clanTask.template.id == 30 && mob.tempId == ConstMob.RASPBERRY)
                    || (player.playerTask.clanTask.template.id == 31 && mob.tempId == ConstMob.THAN_LAN_XANH)
                    || (player.playerTask.clanTask.template.id == 32 && mob.tempId == ConstMob.QUY_DAU_NHON)
                    || (player.playerTask.clanTask.template.id == 33 && mob.tempId == ConstMob.QUY_DAU_VANG)
                    || (player.playerTask.clanTask.template.id == 34 && mob.tempId == ConstMob.QUY_DA_TIM)
                    || (player.playerTask.clanTask.template.id == 35 && mob.tempId == ConstMob.QUY_GIA)
                    || (player.playerTask.clanTask.template.id == 36 && mob.tempId == ConstMob.CA_SAU)
                    || (player.playerTask.clanTask.template.id == 37 && mob.tempId == ConstMob.DOI_DA_XANH)
                    || (player.playerTask.clanTask.template.id == 38 && mob.tempId == ConstMob.QUY_CHIM)
                    || (player.playerTask.clanTask.template.id == 39 && mob.tempId == ConstMob.LINH_DAU_TROC)
                    || (player.playerTask.clanTask.template.id == 40 && mob.tempId == ConstMob.LINH_TAI_DAI)
                    || (player.playerTask.clanTask.template.id == 41 && mob.tempId == ConstMob.LINH_VU_TRU)
                    || (player.playerTask.clanTask.template.id == 42 && mob.tempId == ConstMob.KHI_LONG_DEN)
                    || (player.playerTask.clanTask.template.id == 43 && mob.tempId == ConstMob.KHI_GIAP_SAT)
                    || (player.playerTask.clanTask.template.id == 44 && mob.tempId == ConstMob.KHI_LONG_DO)
                    || (player.playerTask.clanTask.template.id == 45 && mob.tempId == ConstMob.KHI_LONG_VANG)
                    || (player.playerTask.clanTask.template.id == 46 && mob.tempId == ConstMob.XEN_CON_CAP_1)
                    || (player.playerTask.clanTask.template.id == 47 && mob.tempId == ConstMob.XEN_CON_CAP_2)
                    || (player.playerTask.clanTask.template.id == 48 && mob.tempId == ConstMob.XEN_CON_CAP_3)
                    || (player.playerTask.clanTask.template.id == 49 && mob.tempId == ConstMob.XEN_CON_CAP_4)
                    || (player.playerTask.clanTask.template.id == 50 && mob.tempId == ConstMob.XEN_CON_CAP_5)
                    || (player.playerTask.clanTask.template.id == 51 && mob.tempId == ConstMob.XEN_CON_CAP_6)
                    || (player.playerTask.clanTask.template.id == 52 && mob.tempId == ConstMob.XEN_CON_CAP_7)
                    || (player.playerTask.clanTask.template.id == 53 && mob.tempId == ConstMob.XEN_CON_CAP_8)
                    || (player.playerTask.clanTask.template.id == 54 && mob.tempId == ConstMob.TAI_TIM)
                    || (player.playerTask.clanTask.template.id == 55 && mob.tempId == ConstMob.ABO)
                    || (player.playerTask.clanTask.template.id == 56 && mob.tempId == ConstMob.KADO)
                    || (player.playerTask.clanTask.template.id == 57 && mob.tempId == ConstMob.DA_XANH)) {
                player.playerTask.clanTask.count++;
                notifyProcessClanTask(player);
            }
        }
    }

    public void checkDoneClanTaskPickItem(Player player, ItemMap item) {
        if (player.playerTask != null && player.playerTask.clanTask != null && player.playerTask.clanTask.template != null && item != null && item.itemTemplate != null) {
            if ((player.playerTask.clanTask.template.id == 58 && item.itemTemplate.type == 9)) {
                player.playerTask.clanTask.count += item.quantity;
                notifyProcessClanTask(player);
            }
        }
    }

    private void notifyProcessClanTask(Player player) {
        int percentDone = player.playerTask.clanTask.getPercentProcess();
        boolean notify = false;
        if (percentDone != 100) {
            if (!player.playerTask.clanTask.notify90 && percentDone >= 90) {
                player.playerTask.clanTask.notify90 = true;
                notify = true;
            } else if (!player.playerTask.clanTask.notify80 && percentDone >= 80) {
                player.playerTask.clanTask.notify80 = true;
                notify = true;
            } else if (!player.playerTask.clanTask.notify70 && percentDone >= 70) {
                player.playerTask.clanTask.notify70 = true;
                notify = true;
            } else if (!player.playerTask.clanTask.notify60 && percentDone >= 60) {
                player.playerTask.clanTask.notify60 = true;
                notify = true;
            } else if (!player.playerTask.clanTask.notify50 && percentDone >= 50) {
                player.playerTask.clanTask.notify50 = true;
                notify = true;
            } else if (!player.playerTask.clanTask.notify40 && percentDone >= 40) {
                player.playerTask.clanTask.notify40 = true;
                notify = true;
            } else if (!player.playerTask.clanTask.notify30 && percentDone >= 30) {
                player.playerTask.clanTask.notify30 = true;
                notify = true;
            } else if (!player.playerTask.clanTask.notify20 && percentDone >= 20) {
                player.playerTask.clanTask.notify20 = true;
                notify = true;
            } else if (!player.playerTask.clanTask.notify10 && percentDone >= 10) {
                player.playerTask.clanTask.notify10 = true;
                notify = true;
            } else if (!player.playerTask.clanTask.notify0 && percentDone >= 0) {
                player.playerTask.clanTask.notify0 = true;
                notify = true;
            }
            if (notify) {
                Service.gI().sendThongBao(player, "Nhiệm vụ: "
                        + player.playerTask.clanTask.getName() + " đã hoàn thành: "
                        + player.playerTask.clanTask.count + "/" + player.playerTask.clanTask.maxCount + " ("
                        + percentDone + "%)");
            }
        } else {
            Service.gI().sendThongBao(player, "Tiếp theo hãy về Bang hội báo cáo.");
        }
    }
}