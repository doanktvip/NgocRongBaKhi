package nro.protocol.presenter;

import java.util.List;
import java.util.function.Function;
import nro.models.player.system.Template.AchievementTemplate;
import nro.models.intrinsic.Intrinsic;
import nro.models.player.Player;
import nro.models.task.SubTaskMain;
import nro.network.Message;
import nro.utils.Logger;

/**
 * Presenter đóng gói và gửi các gói tin Nhiệm vụ / Tiến trình (cmd 40, 43).
 */
public final class ProgressionPresenter {

    private ProgressionPresenter() {
    }

    public static void sendTaskMain(Player player) {
        if (player == null || player.playerTask == null || player.playerTask.taskMain == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(40);
            msg.writer().writeShort(player.playerTask.taskMain.id);
            msg.writer().writeByte(player.playerTask.taskMain.index);
            msg.writer().writeUTF(player.playerTask.taskMain.name);
            msg.writer().writeUTF(player.playerTask.taskMain.detail);
            msg.writer().writeByte(player.playerTask.taskMain.subTasks.size());
            for (SubTaskMain stm : player.playerTask.taskMain.subTasks) {
                msg.writer().writeUTF(stm.name);
                msg.writer().writeByte(stm.npcId);
                msg.writer().writeShort(stm.mapId);
                if (stm.notify.isEmpty()) {
                    msg.writer().writeUTF("");
                } else {
                    msg.writer().writeUTF(stm.notify);
                }
            }
            msg.writer().writeShort(player.playerTask.taskMain.subTasks.get(player.playerTask.taskMain.index).count);
            for (SubTaskMain stm : player.playerTask.taskMain.subTasks) {
                msg.writer().writeShort(stm.maxCount);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(ProgressionPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendUpdateCountSubTask(Player player) {
        if (player == null || player.playerTask == null || player.playerTask.taskMain == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(43);
            msg.writer().writeShort(player.playerTask.taskMain.subTasks.get(player.playerTask.taskMain.index).count);
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(ProgressionPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendInfoIntrinsic(Player player) {
        if (player == null || player.playerIntrinsic == null || player.playerIntrinsic.intrinsic == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(112);
            msg.writer().writeByte(0);
            msg.writer().writeShort(player.playerIntrinsic.intrinsic.icon);
            msg.writer().writeUTF(player.playerIntrinsic.intrinsic.getName());
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(ProgressionPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void showAllIntrinsic(Player player, List<Intrinsic> listIntrinsic) {
        if (player == null || listIntrinsic == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(112);
            msg.writer().writeByte(1);
            msg.writer().writeByte(1);
            msg.writer().writeUTF("Nội tại");
            msg.writer().writeByte(listIntrinsic.size() - 1);
            for (int i = 1; i < listIntrinsic.size(); i++) {
                msg.writer().writeShort(listIntrinsic.get(i).icon);
                msg.writer().writeUTF(listIntrinsic.get(i).getDescription());
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(ProgressionPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void openAchievementUI(Player player, List<AchievementTemplate> templates, Function<Integer, String> info2Provider) {
        if (player == null || templates == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-76);
            msg.writer().writeByte(0);
            msg.writer().writeByte(templates.size());
            for (int i = 0; i < templates.size(); i++) {
                AchievementTemplate at = templates.get(i);
                msg.writer().writeUTF(at.info1);
                msg.writer().writeUTF(info2Provider.apply(i));
                msg.writer().writeShort(at.money);
                msg.writer().writeBoolean(player.achievement.isFinish(i, at.maxCount));
                msg.writer().writeBoolean(player.achievement.isRecieve(i));
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(ProgressionPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void confirmAchievement(Player player, byte select) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-76);
            msg.writer().writeByte(1);
            msg.writer().writeByte(select);
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(ProgressionPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
