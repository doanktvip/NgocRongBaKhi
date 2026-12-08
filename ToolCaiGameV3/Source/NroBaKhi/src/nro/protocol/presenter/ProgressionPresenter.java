package nro.protocol.presenter;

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
}
