package nro.protocol.presenter;

import java.io.IOException;
import java.util.List;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.network.Message;

/**
 * Presenter đóng gói và gửi các gói tin Vòng quay may mắn (cmd -127).
 */
public final class LuckyRoundPresenter {

    private LuckyRoundPresenter() {
    }

    public static void sendOpenCrackBallUI(Player pl, byte type, int price, boolean isVip) {
        Message msg = null;
        try {
            msg = new Message(-127);
            msg.writer().writeByte(0);
            msg.writer().writeByte(7);
            for (int i = 0; i < 7; i++) {
                msg.writer().writeShort(isVip ? 419 : 419 + i);
            }
            msg.writer().writeByte(type);
            msg.writer().writeInt(price);
            msg.writer().writeShort(-1);
            pl.sendMessage(msg);
        } catch (IOException e) {
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendReward(Player player, List<Item> items) {
        Message msg = null;
        try {
            msg = new Message(-127);
            msg.writer().writeByte(1);
            msg.writer().writeByte(items.size());
            for (Item item : items) {
                msg.writer().writeShort(item.template.iconID);
            }
            player.sendMessage(msg);
        } catch (IOException e) {
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
